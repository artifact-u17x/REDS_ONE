<?php
namespace App\Jobs;

use App\Models\RedsModel;
use App\Models\Garden;
use App\Jobs\RuntimeJobs\RModelJob;

use Brick\Geo\IO\GeoJSONReader;
//use Brick\Geo\Engine\PDOEngine;
use Brick\Geo\Engine\GEOSEngine;
use Illuminate\Support\Facades\Log;

class SparrowSuitabilityJob_slow extends RModelJob
{
    protected $impact = false;

    protected $geometryEngine;

    protected $gridSize = 2; // Define the grid size (2m x 2m)
    protected $maxRoofHedgeDistance = 'NA'; // Define the maximum distance to a roof or hedge
    protected $defaultHedgeDistance = 50; // Define a defuault distance to a hedge for difference calculations
    protected $defaultBuildingDistance = 20; // Define a default distance to a building for difference calculations
    protected $xCoords;
    protected $yCoords;
    protected $cellDataExists; // a two-dimensional boolean array to store whether data is available for each grid cell for each version
    protected $cellData;       // the input data for each cell to be output with the model results. This could be the difference between the input for plan and existing
    protected $currentTime;

    // Define feature types used by model
    //delete protected $featureTypes = ["hedge", "grass", "tree", "roof", "artificial-surface", "bush", "water"];
    protected $modelFeatureTypes = ["hedge", "grass", "tree", "roof", "artificial-surface", "bush"]; //note that water is left out of here

    // This mapping from the model's feature types to the garden's feature types. Boundary will be ignored
    protected $gardenModelFeatureTypesMap = ["building" => "roof", "lawn" => "grass", "bushes" => "bush", "trees" => "tree", "cultivated-bed" => "bush", "hedge" => "hedge", "artificial-surface" => "artificial-surface", "water" => "water"];

    private function logTime($happening) {
        $elapsedTime = microtime(true) - $this->currentTime;
        Log::info($elapsedTime . " seconds to " . $happening);
    }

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
        $this->redsModelId = 1; // Sparrow suitability model
        
        parent::__construct();

        $this->logTime("construct job");
    }
    
    public function handle(): void
    {
        try {

            $this->logTime("starting job running");
            $this->setFileNames();  
            $this->logTime("set file names");      
            $this->createGeometryEngine();
            $this->logTime("create geometry engine");
            $this->convertInputData();
            $this->logTime("convert input data");
            parent::handle(); // run the model script
            $this->logTime("run model script");
            $this->convertOutputData();
            $this->logTime("convert output data");
        }
        catch (\Throwable $e) {
            echo "thown";
            $this->updateNotes((string)$e);
            $this->updateStatus('failed');
            throw $e;
        }
    }

    private function createGeometryEngine()
    {
        // First attempt used PostGIS via the PDOEngine, but it was too slow. Installed GEOS on the container
        // as per https://farmos.discourse.group/t/is-there-any-best-way-for-installing-geos-php/1929
        // $pdo = new PDO('pgsql:host=localhost', 'postgres', '');
        // $this->geometryEngine = new PDOEngine();
        $this->geometryEngine = new GEOSEngine();
    }

    public function setFileNames() {

        $this->scriptFile = $this->redsModelId . '/' . RedsModel::find($this->redsModelId)->main_script;
        $this->inputFile = 'input.csv';
        $this->outputFile = 'output.csv'; // also set the output file name
    }

    //delete
    /*
    private function getGardenTypeFromModelType($modelType) {
        $key = array_search($modelType, $this->gardenModelFeatureTypesMap);
        return $key !== false ? $key : null;
    }
    */

    private function getBoundingBox(array $features): array
    {
        $gardenVersion = ['existing', 'plan'];

        $minX = [];
        $maxX = [];
        $minY = [];
        $maxY = [];
        foreach ($gardenVersion as $version) {
            $minX[$version] = PHP_INT_MAX;
            $maxX[$version] = PHP_INT_MIN;
            $minY[$version] = PHP_INT_MAX;
            $maxY[$version] = PHP_INT_MIN;
        }

        foreach ($features as $feature) {

            // ignore features that are not in the garden list
            if (array_key_exists($feature['properties']['type'], $this->gardenModelFeatureTypesMap)) {

                $version = $feature['properties']['garden-version'];

                foreach ($feature['geometry']['coordinates'][0] as $coord) {
                    $minX[$version] = min($minX[$version], $coord[0]);
                    $maxX[$version] = max($maxX[$version], $coord[0]);
                    $minY[$version] = min($minY[$version], $coord[1]);
                    $maxY[$version] = max($maxY[$version], $coord[1]);
                }
            }
        }

        $minXFinal = $minX['existing'];
        $maxXFinal = $maxX['existing'];
        $minYFinal = $minY['existing'];
        $maxYFinal = $maxY['existing'];

        // if we are assessing the impact, bounding box is the box containing both the existing and plan
        if($this->impact) {
            $minXFinal = min($minXFinal, $minX['plan']);
            $maxXFinal = max($maxXFinal, $maxX['plan']);
            $minYFinal = min($minYFinal, $minY['plan']);
            $maxYFinal = max($maxYFinal, $maxY['plan']);
        }
    
        return [
            'minX' => $minXFinal,
            'maxX' => $maxXFinal,
            'minY' => $minYFinal,
            'maxY' => $maxYFinal,
        ];
    }

    public function convertInputData()
    {
        // Get the map data from the Garden object
        $garden = Garden::find($this->gardenId);
        $mapData = $garden->map_data;

        $data = json_decode($mapData, true);
        $features = $data['features'];

        $halfGridSize = $this->gridSize / 2;
        $gridSizeSquared = $this->gridSize * $this->gridSize;

        // Determine the bounding box of the existing map
        $boundingBox = $this->getBoundingBox($features);

        // Create a grid covering the bounding box
        $this->xCoords = range($boundingBox['minX'], $boundingBox['maxX'], $this->gridSize);
        $this->yCoords = range($boundingBox['minY'], $boundingBox['maxY'], $this->gridSize);

        $this->cellData = [];  // a value for each grid cell to be output with the model results
        $modelInputData = []; // will not contain any rows where there is no data

        // Define feature types - 2024-10-03 changed base from modelTypes to gardenTypes
        $gardenFeatureTypes = array_keys($this->gardenModelFeatureTypesMap);

        //$boundingBoxArea = ($boundingBox['maxX'] - $boundingBox['minX']) * ($boundingBox['maxY'] - $boundingBox['minY']);
        //dd("Bounding box area: " . $boundingBoxArea . " square meters");

        //delete $featureTypes = $this->featureTypes;
        // Garden feature types is a mapping from the model's feature types to the garden's feature types. Boundary will be ignored
        // $typesMap = $this->gardenModelFeatureTypesMap;

        // two passes, one for the existing and one for the plan
        foreach (['existing', 'plan'] as $version) {

            if (!$this->impact && $version === 'plan') {
                break; // break out of the loop if not assessing the impact
            }

            // Create a dictionary to store polygons by type
            $polygonsByType = [];
            foreach ($gardenFeatureTypes as $type) {
                $polygonsByType[$type] = [];
            }

            // Group polygons by type. This will ignore any features that are not in the gardenFeatureTypes mapping (i.e. the boundary and e.g. water
            foreach ($features as $feature) {
                $type = $feature['properties']['type'];
                if (in_array($type, $gardenFeatureTypes)
                        && $feature['properties']['garden-version'] === $version) {
                    $polygonsByType[$type][] = $feature['geometry'];
                }
            }

            // Calculate proportions and distances for each grid cell
            $cellIndex = 0;
            foreach ($this->xCoords as $x) {
                foreach ($this->yCoords as $y) {
                   
                    //echo "Cell " . $x . ", " . $y . "\n";
                    
                    $cell = [
                        [$x, $y],
                        [$x + $this->gridSize, $y],
                        [$x + $this->gridSize, $y + $this->gridSize],
                        [$x, $y + $this->gridSize],
                        [$x, $y] // Close the polygon
                    ];
                    $proportions = array_fill_keys($gardenFeatureTypes, 0);
                
                    foreach ($gardenFeatureTypes as $type) {
                        foreach ($polygonsByType[$type] as $polygon) {
                            $intersection = $this->calculateIntersection($cell, $polygon);
                            $proportions[$type] += $intersection / $gridSizeSquared;
                        }
                    }

                    
                    // If the proportions do not sum to one, normalise them
                    $totalProportion = array_sum($proportions);

                    /* delete - no longer normalising
                    if ($totalProportion > 0 && $totalProportion < 1) {
                        
                        $scalingFactor = 1.0 / $totalProportion;

                        foreach ($proportions as &$proportion) {
                            $proportion *= $scalingFactor;
                        }
                    }
                    */

                    // Calculate distances to nearest building and bush
                    $cellCenter = [$x + $halfGridSize, $y + $halfGridSize];
                    $nearestHedgeDistance = $this->calculateNearestDistance($cellCenter, $polygonsByType['hedge']);
                    $nearestBuildingDistance = $this->calculateNearestDistance($cellCenter, $polygonsByType['building']);

                    // ** TODO discussion - could be a tweak here
                    // beacuse of normalisation, a square marked 100% bush or 100% roof may have a nearest distance of > 0
                    // (the middle of the square is empty). Could force the nearest distance to be 0 in these cases

                    $versionCellData = []; // the type data for this cell
                    $inputLine = array_fill_keys($this->modelFeatureTypes, '0');
                    foreach ($gardenFeatureTypes as $type) {
                        
                        $proportionValue = $proportions[$type];
                        if ($version === 'plan') {
                            $proportionValue -= (float)$this->cellData[$cellIndex][$type];
                        }
                        $versionCellData[$type] = number_format($proportionValue, 3);

                        if($totalProportion > 0 && $type !== 'water') { // a comparison is cheaper than a number_format
                            $inputLine[$this->gardenModelFeatureTypesMap[$type]] = number_format($proportions[$type], 3); // map the garden type to the model type. Water isnt in this array so will be ignored
                        }
                    }

                    $hedgeDistance = $nearestHedgeDistance < PHP_INT_MAX ? $nearestHedgeDistance: $this->defaultHedgeDistance;
                    $buildingDistance = $nearestBuildingDistance < PHP_INT_MAX ? $nearestBuildingDistance: $this->defaultBuildingDistance;
                    if ($version === 'plan') {
                        // subtract the previous versions from this one
                        $hedgeDistance -= (float) $this->cellData[$cellIndex]['hedge-distance'];
                        $buildingDistance -= (float) $this->cellData[$cellIndex]['building-distance'];
                    }
                    $versionCellData['hedge-distance'] = number_format($hedgeDistance, 3);
                    $versionCellData['building-distance'] = number_format($buildingDistance, 3);
                    $this->cellData[$cellIndex] = $versionCellData;

                    $this->cellDataExists[$version][$cellIndex] = false; // no data for this cell
                    if($totalProportion > 0) {
                        $inputLine['hedge-distance'] = $nearestHedgeDistance < PHP_INT_MAX ? number_format($nearestHedgeDistance, 3): $this->maxRoofHedgeDistance;
                        $inputLine['building-distance'] = $nearestBuildingDistance < PHP_INT_MAX ? number_format($nearestBuildingDistance, 3): $this->maxRoofHedgeDistance;
                        $modelInputData[] = $inputLine; //add the line for writing to the model input file

                        $this->cellDataExists[$version][$cellIndex] = true; // data for this cell, so that we know where the result goes
                    }


                    /* delete
                    // Append the row to the output data
                    // If the proportions sum to zero, then the cell is empty and we set all the proportions to NA
                    // Similarly if the nearest distance is still the max, we set it to NA
                    if($totalProportion > 0) {
                        $inputLine = [];
                        foreach ($featureTypes as $value) {
                            if($value == 'water') {
                                continue; // ignore water for now
                            }
                            $gardenType = $this->getGardenTypeFromModelType($value);
                            $inputLine[$gardenType] = number_format($proportions[$value], 3);
                        }
                        $inputLine[$hedgeDistanceKey] = $nearestHedgeDistance < PHP_INT_MAX ? number_format($nearestHedgeDistance, 3): $this->maxRoofHedgeDistance;
                        $inputLine[$roofDistanceKey] = $nearestBuildingDistance < PHP_INT_MAX ? number_format($nearestBuildingDistance, 3): $this->maxRoofHedgeDistance;
                        
                        $modelInputData[] = $inputLine;

                        /* NA is set for missing distances to the model input above, but we cannot use that in difference calculations when building the output
                        /* Convert NA for distances to the default distance * /
                        $inputLine[$hedgeDistanceKey] = ($inputLine[$hedgeDistanceKey] === 'NA' ? $this->defaultHedgeDistance : $inputLine[$hedgeDistanceKey]);
                        $inputLine[$roofDistanceKey] = ($inputLine[$roofDistanceKey] === 'NA' ? $this->defaultRoofDistance : $inputLine[$roofDistanceKey]);

                        $this->cellData[$version][] = $inputLine;
                    }
                    else {
                        $this->cellData[$version][] = null; // no data for this cell
                    }
                    */

                    $cellIndex++;

                }
            } // end of loop through cells
        } // end of loop through versions

        //dd($this->cellData);
        //dd($modelInputData);

        Log::info("Total cells with data: " . count($modelInputData));

        $this->logTime("done calcs");

        if(count($modelInputData) < 1) {
            throw new \Exception("No data available for the model");
        }

        // Write the output data to a CSV file
        $fullInputFile = $this->folderPath . $this->inputFile;
        $csvFile = fopen($fullInputFile , 'w');
        fputcsv($csvFile, ["Hedge", "Grass", "Tree", "Roof", "Artificial.Surface", "Bush", "DistHdg", "DistRf"]);

        foreach ($modelInputData as $row) {
            fputcsv($csvFile, $row);
        }
        fclose($csvFile);

        $this->logTime("written file");
    }

    private function calculateIntersection($cell, $polygon)
    {
        $geoJSONReader = new GeoJSONReader();

        $cellGeoJSON = [
            'type' => 'Polygon',
            'coordinates' => [$cell]
        ];
        $polygonGeoJSON = $polygon;

        $cellPolygon = $geoJSONReader->read(json_encode($cellGeoJSON));
        $featurePolygon = $geoJSONReader->read(json_encode($polygonGeoJSON));

        $intersection = $this->geometryEngine->intersection($cellPolygon, $featurePolygon);
        return $this->geometryEngine->area($intersection);
    }

    private function calculateNearestDistance($point, $polygons)
    {
        $geoJSONReader = new GeoJSONReader();
        $pointGeoJSON = [
            'type' => 'Point',
            'coordinates' => $point
        ];
        $pointGeometry = $geoJSONReader->read(json_encode($pointGeoJSON));

        $minDistance = PHP_INT_MAX;

        foreach ($polygons as $polygon) {
            $polygonGeometry = $geoJSONReader->read(json_encode($polygon));
            $distance = $this->geometryEngine->distance($pointGeometry, $polygonGeometry);
            if ($distance < $minDistance) {
                $minDistance = $distance;
            }
        }

        return $minDistance;
    }

    private function convertOutputData()
    {
        // Read the model results from the output file        
        $fullOutputFile = $this->folderPath . $this->outputFile;
        $completeModelResults = file($fullOutputFile , FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); //this will throw an error if the file doesnt exist

        // Remove the header
        array_shift($completeModelResults);

        // dd($completeModelResults);

        // get the cells which have data
        $cellsWithData['existing'] = array_filter($this->cellDataExists['existing'], function($value) {
            return $value === true;
        });
        $modelResults['existing'] = $completeModelResults;
        $cellsWithData['plan'] = [];
        $modelResults['plan'] = [];

        if($this->impact) {
            $cellsWithData['plan'] = array_filter($this->cellDataExists['plan'], function($value) {
                return $value === true;
            });

            $modelResults['existing'] = array_slice($completeModelResults, 0, count($cellsWithData['existing']));
            $modelResults['plan'] = array_slice($completeModelResults, count($cellsWithData['existing']), count($cellsWithData['plan']));
        }

        $totalModelResults = array_sum(array_map('count', $modelResults));
        $totalInputCellsWithData = array_sum(array_map('count', $cellsWithData));
        if($totalModelResults != $totalInputCellsWithData) {
            throw new \Exception('The number of model results does not match the number of input cells (' . $totalModelResults . ' != ' . $totalInputCellsWithData . ')');
        }

        //dd($modelResults);

        $halfGridSize = $this->gridSize / 2;

        $geoJson['type'] = 'FeatureCollection';

        // Calculate the center coordinates and create point features where there is a suitability value
        $cellIndex = 0;
        $modelResultIndex['existing'] = 0;
        $totalSuitability['existing'] = 0.0;
        $modelResultIndex['plan'] = 0;
        $totalSuitability['plan'] = 0.0;
        $totalIncludedModelResults = 0; //because of NA not all model results are included

        //dd(count($this->xCoords) * count($this->yCoords) );

        foreach ($this->xCoords as $i => $x) {
            foreach ($this->yCoords as $j => $y) {

                $recordFeature = false;

                $resultingSuitability = 0.0;
                $suitability['existing'] = 0.0;
                if($this->cellDataExists['existing'][$cellIndex]) {

                    $suitability['existing'] = $modelResults['existing'][$modelResultIndex['existing']];
                    if(!str_contains($suitability['existing'], 'NA')) { //ignore cells marked NA
                        $resultingSuitability = (float) $suitability['existing'];
                        $totalSuitability['existing'] += (float) $suitability['existing'];                    
                        $recordFeature = true;
                    }
                    $modelResultIndex['existing']++;   
                }

                echo "a";

                if($this->impact) {

                    // each element of output is the difference between plan and existing
                    if($this->cellDataExists['plan'][$cellIndex]) {
                        $suitability['plan'] = $modelResults['plan'][$modelResultIndex['plan']];
                        if(!str_contains($suitability['plan'], 'NA')) { //ignore cells marked NA
                            $resultingSuitability = (float) $suitability['plan'] - (float) $suitability['existing'];
                            $totalSuitability['plan'] += (float) $suitability['plan'];
                            $recordFeature = true; // note that we will still record the feature if there is no plan data, if there is existing data
                        }
                        $modelResultIndex['plan']++;
                    }
                    else {
                        // no plan data, but there might be existing data
                        $resultingSuitability = 0.0 - (float) $suitability['existing']; // if there is no plan data, then the resulting suitability is the negative of the existing suitability, wether we show it or not
                    }
                }

                echo "b";

                if($recordFeature) {

                    $centerX = $x + $halfGridSize;
                    $centerY = $y + $halfGridSize;
                    echo "c";
                    $feature = [
                        'type' => 'Feature',
                        'geometry' => [
                            'type' => 'Point',
                            'coordinates' => [$centerX, $centerY]
                        ],
                        'properties' => [
                            'suitability' => (float)$resultingSuitability,
                            'cell_data' => $this->cellData[$cellIndex],
                        ]
                    ];
                    echo "d";
                    $geoJson['features'][] = $feature;
                    echo "e";
                    $totalIncludedModelResults++;
                    echo "-" . memory_get_usage() . "-f";
                }
                $cellIndex++;
                echo "Cell " . $cellIndex . "\n";
            }
        }

        echo "Total included model results: " . $totalIncludedModelResults . "\n";

        // Average the suitability values
        $overallSuitability = 0;
        if($totalIncludedModelResults > 0) {
            $overallSuitability = ($totalSuitability['plan'] - $totalSuitability['existing']) / (float) $totalIncludedModelResults;
        }

        // Encode the GeoJSON structure as a JSON string
        $geoJsonString = json_encode($geoJson, JSON_PRETTY_PRINT);

        // store in the session record
        $this->complete($overallSuitability, $geoJsonString);

        //dd($totalIncludedModelResults);
    }


}