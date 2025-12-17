<?php
namespace App\Jobs;

use App\Models\RedsModel;
use App\Models\Garden;
use App\Jobs\RuntimeJobs\RedsModelJob;
use App\Classes\VisualCentroid;

use Brick\Geo\IO\GeoJSONReader;
use Brick\Geo\IO\GeoJSONWriter;
use Brick\Geo\Polygon;
use Brick\Geo\LineString;
//use Brick\Geo\Engine\PDOEngine;
use Brick\Geo\Engine\GEOSEngine;
use Illuminate\Support\Facades\Log;
use proj4php\Proj4php;
use proj4php\Proj;

class HumanLifeSavedJob extends RedsModelJob
{
    protected $impact = false;

    protected $geometryEngine;
    protected $geoJSONReader;
    protected $geoJSONWriter;
    

    // Define the minutes of life saved per m2 per year
    protected $featureTypeLifeSavedRate = ["building" => 0, "lawn" => 4.49, "bushes" => 4.49, "trees" => 6.91, "cultivated-bed" => 0, "hedge" => 4.49, "artificial-surface" => 0, "water" => 0];

    /**
     * Create a new job instance.
     */
    public function __construct($gardenId, $impact)
    {
        Log::info("Starting job");
        $this->currentTime = microtime(true);

        $this->gardenId = $gardenId;
        $this->mapData = Garden::find($gardenId)->map_data; // a snapshot of the of the map at the time of the session
        $this->impact = $impact;
        $this->inputParameters = json_encode(['impact' => $impact,]); // the input parameters for the model, as a json string, so that it can be run again
        $this->redsModelId = 2; // Human life saved model // Run seeder with docker exec -it klams_app-php-1 php artisan db:seed --class=RedsModelSeeder
        
        parent::__construct();

        $this->logTime("construct job");
    }
    
    public function handle(): void
    {
        try {

            $this->logTime("starting job running");
            $this->start();
            $this->createGeometryEngine();
            $this->logTime("create geometry engine");
            if($this->impact) {
                $this->calculateLifeSavedChanges();
            }
            else {
                $this->calculateLifeSaved();
            }
            $this->logTime("convert output data");
        }
        catch (\Throwable $e) {
            $this->updateNotes((string)$e);
            $this->updateStatus('failed');
            throw $e;
        }
        finally {
            $this->stopHeartbeat();
        }
    }

    private function createGeometryEngine()
    {
        // First attempt used PostGIS via the PDOEngine, but it was too slow. Installed GEOS on the container
        // as per https://farmos.discourse.group/t/is-there-any-best-way-for-installing-geos-php/1929
        $this->geometryEngine = new GEOSEngine();
        $this->geoJSONReader = new GeoJSONReader();
        $this->geoJSONWriter = new GeoJSONWriter();
    }

    private function calculateArea($geometry) {

        $geoJSON = json_encode($geometry);
        $polygon = $this->geoJSONReader->read($geoJSON);
        return $this->geometryEngine->area($polygon);
    }

    private function calculateLifeSaved() {

        $overallLifeSaved = 0;
        $geoJson['type'] = 'FeatureCollection';

        // Get the map data from the Garden object
        $garden = Garden::find($this->gardenId);
        $mapData = $garden->map_data;

        $data = json_decode($mapData, true);
        $features = $data['features'];

        $featureTypes = array_keys($this->featureTypeLifeSavedRate);

        foreach ($features as $feature) {
            $patchData = [];
            $type = $feature['properties']['type'];
            if (in_array($type, $featureTypes)
                    && $feature['properties']['garden-version'] === 'existing') {

                $area = $this->calculateArea($feature['geometry']);
                $lifeSaved = $area * $this->featureTypeLifeSavedRate[$type];
                $overallLifeSaved += $lifeSaved;

                $polygon = $feature['geometry']['coordinates'];            
                $visualCentroid = VisualCentroid::getVisualCentroid($polygon);

                $patchData[$type] = $area;

                $feature = [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [$visualCentroid['x'], $visualCentroid['y']]
                    ],
                    'properties' => [
                        'minutes_saved' => (float)$lifeSaved,
                        'cell_data' => $patchData,
                    ]
                ];

                $geoJson['features'][] = $feature;

            }
        }

        // Encode the GeoJSON structure as a JSON string
        $geoJsonString = json_encode($geoJson, JSON_PRETTY_PRINT);

        // store in the session record
        $this->complete($overallLifeSaved, $geoJsonString);
    }

    // Difference and intersection calculations produce a variety of different geometry types
    // but we are only interested in each individual polygon. Here they are filed to the overlapTemplate or to the nextPlanPolygons
    private function fileGeometryToArray($array, $geometryCollection, $existingType, $planType) {

        if ($geometryCollection->geometryType() === 'Polygon') {

            $array[] = [
                'geometry' => $geometryCollection,
                'existing_type' => $existingType,
                'plan_type' => $planType
            ];
        } 
        elseif ($geometryCollection->geometryType() === 'MultiPolygon' || $geometryCollection->geometryType() === 'GeometryCollection') {
            foreach ($geometryCollection->geometries() as $geometry) {
                if ($geometry->geometryType() === 'Polygon') { // dont fine any linestrings that have snuck into the difference calc
                    $array[] = [
                        'geometry' => $geometry,
                        'existing_type' => $existingType,
                        'plan_type' => $planType
                    ];
                }
            }
        }

        return $array;
    }


    private function calculateLifeSavedChanges() {

        $garden = Garden::find($this->gardenId);
        $mapData = $garden->map_data;

        $data = json_decode($mapData, true);
        $features = $data['features'];

        $featureTypes = array_keys($this->featureTypeLifeSavedRate);

        // sort the map features into existing and plan
        $versionFeatures = [];
        $versionFeatures['exisiting'] = [];
        $versionFeatures['plan'] = [];

        foreach ($features as $feature) {
            $type = $feature['properties']['type'];
            if (in_array($type, $featureTypes) 
                    && isset($feature['properties']['garden-version'])) {
                $version = $feature['properties']['garden-version'];
                $versionFeatures[$version][] = $feature;
            }
        }

        $overlapTemplate = [];
        $planFeatures = $versionFeatures['plan'];

        // run intersections and differences to find a set of polygons for every type block on the map 
        foreach ($versionFeatures['existing'] as $existingFeature) {

            $nextPlanPolygons = [];

            $existingPolygon = $this->geoJSONReader->read(json_encode($existingFeature['geometry']));
            $existingRemainder = $existingPolygon;

            foreach ($planFeatures as $planFeature) {
                $planPolygon = $this->geoJSONReader->read(json_encode($planFeature['geometry']));
                if ($this->geometryEngine->intersects($existingRemainder, $planPolygon)) {
                    
                    $intersection = $this->geometryEngine->intersection($existingRemainder, $planPolygon);
                    $overlapTemplate = $this->fileGeometryToArray($overlapTemplate, $intersection, $existingFeature['properties']['type'], $planFeature['properties']['type']);

                    // calculate the remainder of the plan polygon
                    // so we can use that for the next iteration
                    $planRemainder = $this->geometryEngine->difference($planPolygon, $intersection);
                    if (!$planRemainder->isEmpty()) {
                        // echo "Keeping some of " . $planFeature['properties']['type'] . "\n";
                        $nextPlanPolygons = $this->fileGeometryToArray($nextPlanPolygons, $planRemainder, 'NA', $planFeature['properties']['type']);
                    }
                    
                    $existingRemainder = $this->geometryEngine->difference($existingRemainder, $intersection);
                }
                else {
                    // no overlap so we must keep this plan polygon for the next iteration
                    // echo "Keeping all of " . $planFeature['properties']['type'] . "\n";
                    $nextPlanPolygons[] = [
                        'geometry' => $planPolygon,
                        'existing_type' => 'NA',
                        'plan_type' => $planFeature['properties']['type']
                    ];;
                }
            }

            // convert the plan polygons we are keeping into features for the next iteration
            $planFeatures = [];
            foreach ($nextPlanPolygons as $polygon) {
                $planFeatures[] = [
                    'type' => 'Feature',
                    'geometry' => json_decode($this->geoJSONWriter->write($polygon['geometry'])),
                    'properties' => [
                        'type' => $polygon['plan_type'],
                        'garden-version' => 'plan'
                    ]
                ];
            }

            // if there is anything left of the existing polygon throw that into the template
            if (!$existingRemainder->isEmpty()) {
                $overlapTemplate = $this->fileGeometryToArray($overlapTemplate, $existingRemainder, $existingFeature['properties']['type'], 'NA');
            }
        }

        // having done all the iterations, we need to add the remaining bits of plan patches to the template
        foreach ($nextPlanPolygons as $planPolygon) {
            $overlapTemplate[] = [
                'geometry' => $planPolygon['geometry'],
                'existing_type' => $planPolygon['existing_type'], //'NA'
                'plan_type' => $planPolygon['plan_type']
            ];
        }

        // turn the template geometries into features so we can see what they look like
        // we dont need this for the calculation, but it is useful for debugging
        $templateGeoJson['type'] = 'FeatureCollection';
        foreach ($overlapTemplate as $polygon) {

            $proj4 = new Proj4php();

            // Define the source (EPSG:3857) and target (EPSG:4326) projections
            $srcProj = new Proj('EPSG:3857', $proj4);
            $destProj = new Proj('EPSG:4326', $proj4);

            $newRings = [];
            foreach ($polygon['geometry']->rings() as $ring) {
                $newPoints = [];
                foreach ($ring->points() as $coordinate) {
                    $point = new \proj4php\Point($coordinate->x(), $coordinate->y(), $srcProj);
                    $pointDest = $proj4->transform($destProj, $point);
                    $newPoints[] = \Brick\Geo\Point::xy($pointDest->x, $pointDest->y);
                }
                $newRings[] = LineString::of(...$newPoints);
            }
            $geometry = Polygon::of(...$newRings);

            $feature = [
                'type' => 'Feature',
                'geometry' => json_decode($this->geoJSONWriter->write($geometry)),
                'properties' => [
                    'existing_type' => $polygon['existing_type'],
                    'plan_type' => $polygon['plan_type'],
                ]
            ];
            $templateGeoJson['features'][] = $feature;
        }

        $geoJsonString = json_encode($templateGeoJson, JSON_PRETTY_PRINT);
        $this->updateNotes($geoJsonString); // to view the template copy it from Notes into https://geojson.io/

        // now we do some life saved calculations and build the output GeoJSON
        $overallLifeSavedChange = 0;

        $geoJson['type'] = 'FeatureCollection';
        foreach ($overlapTemplate as $polygon) {
            $patchData = []; 
            $lifeSavedChange = 0;
            $recordChange = true;
            if($polygon['existing_type'] !== $polygon['plan_type']) {

                $area = $this->geometryEngine->area($polygon['geometry']);
                echo "Area: " . $area . "\n";
                if($area < 0.1) { // ignore small areas
                    $recordChange = false;
                }
                else {
                    
                    $planLifeSaved = $area * ($this->featureTypeLifeSavedRate[$polygon['plan_type']] ?? 0);
                    echo "Plan life saved: " . $planLifeSaved . "\n";
                    $existingLifeSaved = $area * ($this->featureTypeLifeSavedRate[$polygon['existing_type']] ?? 0);
                    echo "Existing life saved: " . $existingLifeSaved . "\n";
                    $lifeSavedChange = $planLifeSaved - $existingLifeSaved;
                    echo "Life saved change: " . $lifeSavedChange . "\n";
                    $patchData[$polygon['plan_type']] = $area;
                    $patchData[$polygon['existing_type']] = -1 * $area;
                }
            }

            if($recordChange) {

                $overallLifeSavedChange += $lifeSavedChange;

                $visualCentroid = VisualCentroid::getVisualCentroid($polygon['geometry']->toArray());

                $feature = [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [$visualCentroid['x'], $visualCentroid['y']]
                    ],
                    'properties' => [
                        'minutes_saved' => (float)$lifeSavedChange,
                        'cell_data' => $patchData,
                    ]
                ];

                $geoJson['features'][] = $feature;
            }
       }

        $geoJsonString = json_encode($geoJson, JSON_PRETTY_PRINT);

        echo "Overall life saved change: " . $overallLifeSavedChange . "\n";

        $this->complete($overallLifeSavedChange, $geoJsonString);
    }

}