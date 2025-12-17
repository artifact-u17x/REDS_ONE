<?php
namespace App\Jobs;

use App\Models\RedsModel;
use App\Models\Garden;
use App\Jobs\RuntimeJobs\RModelJob;
use App\Traits\MapCellulisationFunctions;
use App\Traits\ThirdPartyDataFunctions;

use Illuminate\Support\Facades\Log;

class SparrowSuitabilityJob extends RModelJob
{
    use MapCellulisationFunctions, ThirdPartyDataFunctions;

    protected $impact = false;

    protected $gridSize = 2; // Define the grid size (2m x 2m)
    protected $gridArea = 4; // Define the grid area (2m x 2m). Used by the mapCellulisation functions
    protected $maxRoofHedgeDistance = 'NA'; // Define the maximum distance to a roof or hedge
    protected $defaultHedgeDistance = 50; // Define a default distance to a hedge for difference calculations
    protected $defaultBuildingDistance = 20; // Define a default distance to a building for difference calculations
    protected $xCoords;
    protected $yCoords;
    protected $cellDataExists; // a two-dimensional boolean array to store whether data is available for each grid cell for each version
    protected $cellData;       // the input data for each cell to be output with the model results. This could be the difference between the input for plan and existing

    // Define feature types used by model
    //delete protected $featureTypes = ["hedge", "grass", "tree", "roof", "artificial-surface", "bush", "water"];
    protected $modelFeatureTypes = ["hedge", "grass", "tree", "roof", "artificial-surface", "bush"]; //note that water is left out of here

    // This mapping from the model's feature types to the garden's feature types. Boundary will be ignored
    protected $gardenModelFeatureTypesMap = ["building" => "roof", "lawn" => "grass", "bushes" => "bush", "trees" => "tree", "cultivated-bed" => "bush", "hedge" => "hedge", "artificial-surface" => "artificial-surface", "water" => "water"];

    public $timeout = 300; // 5 minutes. Sparrows is a long running job

    /**
     * Create a new job instance.
     */
    public function __construct($gardenId, $impact)
    {
        Log::info("Starting job");
        $this->currentTime = microtime(true);

        $this->gridArea = $this->gridSize * $this->gridSize;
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
            $this->start();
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
            $this->updateNotes((string)$e);
            $this->updateStatus('failed');
            throw $e;
        }
        finally {
            $this->stopHeartbeat();
        }
    }

    public function setFileNames() {

        $this->scriptFile = $this->redsModelId . '/' . RedsModel::find($this->redsModelId)->main_script;
        $this->inputFile = 'input.csv';
        $this->outputFile = 'output.csv'; // also set the output file name
    }

    public function convertInputData()
    {
        // Get the map data from the Garden object
        $garden = Garden::find($this->gardenId);
        $mapData = $garden->map_data;

        $data = json_decode($mapData, true);
        $features = $data['features'];

        $halfGridSize = $this->gridSize / 2;
        // set later on $gridArea = $this->gridArea;

        // Determine the bounding box of the existing map
        $boundingBox = $this->getBoundingBox($features, $this->impact);

        // Create a grid covering the bounding box
        $this->xCoords = range($boundingBox['minX'], $boundingBox['maxX'], $this->gridSize);
        $this->yCoords = range($boundingBox['minY'], $boundingBox['maxY'], $this->gridSize);

        $this->cellData = [];  // a value for each grid cell to be output with the model results
        //$modelInputData = []; // will not contain any rows where there is no data
        $modelInputData = ''; // will not contain any rows where there is no data

        // Define feature types - 2024-10-03 changed base from modelTypes to gardenTypes
        $gardenFeatureTypes = array_keys($this->gardenModelFeatureTypesMap);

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
            $boundaryFeature = null;
            $interestingFeatures = [];
            foreach ($features as $feature) {
                $type = $feature['properties']['type'];
                if(isset($feature['properties']['garden-version']) && $feature['properties']['garden-version'] === $version) {
                    if (in_array($type, $gardenFeatureTypes)) {
                        $polygonsByType[$type][] = $feature['geometry'];
                        $interestingFeatures[] = $feature;
                    }
                    else {
                        if($type === 'boundary') {
                            $boundaryFeature = $feature;
                        }
                    }
                }
            }

            //dd($interestingFeatures);

            // add the OpenOS polygons and to $polygonsByType['building']
            $buildingPolygonsForDistance = $this->addOpenOsBuildingPolygons($mapData, $polygonsByType['building']);
    
            $hedgeGeometries = $this->getPolygonGeometries($polygonsByType['hedge']);
            $buildingGeometries = $this->getPolygonGeometries($buildingPolygonsForDistance); //$polygonsByType['building'] + $openOsBuildings;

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
                    
                    /*
                    usort($interestingFeatures, function($a, $b) use ($cellCenter) {
                        $distanceA = sqrt(pow($a['centroid']['x'] - $cellCenter[0], 2) + pow($a['centroid']['y'] - $cellCenter[1], 2));
                        $distanceB = sqrt(pow($b['centroid']['x'] - $cellCenter[0], 2) + pow($b['centroid']['y'] - $cellCenter[1], 2));
                        return $distanceA <=> $distanceB;
                    });
                    */

                    //if (!empty($interestingFeatures)) {
                    //    echo($interestingFeatures[0]['id']."\n");
                    //}

                    /*
                    foreach ($gardenFeatureTypes as $type) {
                        foreach ($polygonsByType[$type] as $polygon) {
                            $intersection = $this->calculateIntersection($cell, $polygon);
                            $proportions[$type] += $intersection / $gridSizeSquared;

                            // *** there might be a performance improvement by breaking out of the loop if the total intersection is 1
                            // or (quicker) if the calced intersection is 1
                        }
                    }
                        */
                        
                    // 2025-06-16 this is different to the GardenCelling where the boundary area is stored for normalisation 
                    // in the model builder. If the cell is entirely within the boundary, the intersection will be 4m2
                    $gridArea = $this->calculateIntersection($cell, $boundaryFeature['geometry']);

                    $proportions = array_fill_keys($gardenFeatureTypes, 0);
                    if($gridArea > 0) {
                        foreach($interestingFeatures as $feature) {
                            $type = $feature['properties']['type'];
                            $intersection = $this->calculateIntersection($cell, $feature['geometry']);
                            $proportions[$type] += $intersection / $gridArea;
                            if($intersection >= $gridArea) { // if the intersection is the whole cell, then we can break out early
                                break;
                            }
                        }
                    }
                    
                    // If the proportions do not sum to one, normalise them
                    $totalProportion = array_sum($proportions);

                    /* delete - no longer doing this kind of normalising, which was by proportion of the grid cell mapped
                    if ($totalProportion > 0 && $totalProportion < 1) {
                        
                        $scalingFactor = 1.0 / $totalProportion;

                        foreach ($proportions as &$proportion) {
                            $proportion *= $scalingFactor;
                        }
                    }
                    */

                    // Calculate distances to nearest building and bush
                    $cellCenter = [$x + $halfGridSize, $y + $halfGridSize];
                    $cellCenterGeometry = $this->getPointGeometry($cellCenter);
                    $nearestHedgeDistance = $this->calculateNearestDistance($cellCenterGeometry, $hedgeGeometries);
                    $nearestBuildingDistance = $this->calculateNearestDistance($cellCenterGeometry, $buildingGeometries);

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
                            $inputLine[$this->gardenModelFeatureTypesMap[$type]] += number_format($proportions[$type], 3); // map the garden type to the model type. Water isnt in this array so will be ignored 2026-06-16 Note the + sign to allow bushes and artificial surface to be filed under bush
                        }
                    }

                    echo implode(',', $inputLine) . "\n";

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
                        // $modelInputData[] = $inputLine; //add the line for writing to the model input file
                        $modelInputData .= implode(',', $inputLine) . "\n";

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

        // Log::info("Total cells with data: " . count($modelInputData));

        $this->logTime("done calcs");

        /*
        if(count($modelInputData) < 1) {
            throw new \Exception("No data available for the model");
        }
        */

        if (strlen($modelInputData) < 1) {
            throw new \Exception("No data available for the model");
        }

        // Write the output data to a CSV file
        $fullInputFile = $this->folderPath . $this->inputFile;
        $modelInputData = "Hedge,Grass,Tree,Roof,Artificial.Surface,Bush,DistHdg,DistRf\n" . $modelInputData;

        /*
        $csvContent = "Hedge,Grass,Tree,Roof,Artificial.Surface,Bush,DistHdg,DistRf\n";

        foreach ($modelInputData as $row) {
            $csvContent .= implode(',', $row) . "\n";
        }
        */

        file_put_contents($fullInputFile, $modelInputData);

        $this->logTime("written file");
    }

    private function convertOutputData()
    {
        // Read the model results from the output file        
        $fullOutputFile = $this->folderPath . $this->outputFile;
        $modelOutput = file($fullOutputFile , FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); //this will throw an error if the file doesnt exist

        // Remove the header
        array_shift($modelOutput);

        // Separate the model results from the coefficients
        $delimiter = 'above_model_predictions_below_model_coefficients';
        $delimiterIndex = array_search($delimiter, $modelOutput);

        if ($delimiterIndex === false) {
            throw new \Exception("Delimiter '{$delimiter}' not found in model results");
        }

        $completeModelResults = array_slice($modelOutput, 0, $delimiterIndex);
        $modelCoefficients = trim($modelOutput[$delimiterIndex + 1]);

        //dd($completeModelResults);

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

                if($recordFeature) {

                    $centerX = $x + $halfGridSize;
                    $centerY = $y + $halfGridSize;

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

                    $geoJson['features'][] = $feature;

                    $totalIncludedModelResults++;

                }
                $cellIndex++;
            }
        }

        // Average the suitability values
        $overallSuitability = 0;
        if($totalIncludedModelResults > 0) {
            $overallSuitability = ($totalSuitability['plan'] - $totalSuitability['existing']) / (float) $totalIncludedModelResults;
        }

        // Add the model coefficients to the GeoJSON
        $geoJson['modelCoefficients'] = $modelCoefficients;

        // Encode the GeoJSON structure as a JSON string
        $geoJsonString = json_encode($geoJson, JSON_PRETTY_PRINT);

        // store in the session record
        $this->complete($overallSuitability, $geoJsonString);

        //dd($totalIncludedModelResults);
    }


}