<?php
namespace App\Jobs;

use App\Models\GardenCelling;
use App\Traits\MapCellulisationFunctions;
use App\Traits\ThirdPartyDataFunctions;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Storage;

class GardenCellingJob implements ShouldQueue 
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use MapCellulisationFunctions, ThirdPartyDataFunctions;

    protected $gardenCelling; 
    //protected $buildFilename;
    protected $fullPath;
    protected $csvHeaderWritten = false;

    protected $gridSize = 2; // Define the grid size (2m x 2m)
    protected $gridArea = 4; // Define the grid area (2m x 2m)
    protected $maxRoofHedgeDistance = 'NA'; // Define the maximum distance to a roof or hedge
    protected $defaultHedgeDistance = 50; // Define a default distance to a hedge for difference calculations
    protected $defaultBuildingDistance = 20; // Define a default distance to a building for difference calculations
    protected $xCoords;
    protected $yCoords;
    protected $currentTime;

    // Define feature types used by model
    protected $modelFeatureTypes = ["building", "lawn", "bushes", "trees", "cultivated-bed", "hedge", "artificial-surface", "water"]; // different to the model processor, this includes all of the habitats 

    // This mapping from the model's feature types to the garden's feature types. Boundary will be ignored
    // different to the model input, all the types remain the same
    protected $gardenModelFeatureTypesMap = ["building" => "building", "lawn" => "lawn", "bushes" => "bushes", "trees" => "trees", "cultivated-bed" => "cultivated-bed", "hedge" => "hedge", "artificial-surface" => "artificial-surface", "water" => "water"];

    public $timeout = 300; // 5 minutes. Sparrows is a long running job

    /**
     * Create a new job instance.
     */
    public function __construct($gardenCellingId)
    {
        Log::info("Starting job");
        $this->currentTime = microtime(true);
        $this->gridArea = $this->gridSize * $this->gridSize;
        $this->gardenCelling = GardenCelling::find($gardenCellingId);        
        // $this->logTime("construct job");
    }
    
    public function handle(): void
    {
        try {
            $this->logTime("starting job running");
            if (!$this->gardenCelling) {
                throw new \Exception("GardenCelling not found");
            }
            $this->updateStatus('processing');
            $this->logTime("create geometry engine");            
            $this->createGeometryEngine();
            $this->logTime("initialise celling file");
            $this->initialiseCellingFile();
            $this->logTime("building data");
            if($this->gardenCelling->gardens->count() < 1) {
                $this->createEmptyCellingFile();    
            }
            else {
                foreach ($this->gardenCelling->gardens as $garden) {
                    $this->cellulariseGardenData($garden);
                }
            }
            $this->logTime("storing celling file");
            $this->storeCellingFile();
            $this->updateStatus('complete');
            $this->logTime("complete");
        }
        catch (\Throwable $e) {
            $this->updateNotes((string)$e);
            $this->updateStatus('failed');
            throw $e;
        }
        finally {
        }
    }

    private function logTime($happening) {
        $elapsedTime = microtime(true) - $this->currentTime;
        $outputString = $elapsedTime . " seconds to " . $happening . "\n";
        Log::info($outputString);
        echo $outputString;
    }

    private function updateStatus($status) {
        if($this->gardenCelling) {
            $this->gardenCelling->status = $status;
            $this->gardenCelling->save();
        }
    }

    protected function updateNotes(string $notes)
    {
        if($this->gardenCelling) {
            $this->gardenCelling->notes = $notes;
            $this->gardenCelling->save();
        }
    }

    private function initialiseCellingFile() {

        $folderPath = storage_path('app/temp/');
        if (!file_exists($folderPath)) {
            mkdir($folderPath, 0777, true);
        }
        chmod($folderPath, 0777);  // Explicitly set the permissions to 0777, the above doesn't do (stupid php)

        $this->fullPath = $folderPath . 'garden-celling-' . $this->gardenCelling->guid . '.csv';
    }

    private function storeCellingFile() {
        
        // zip the file
        $zipFilename = str_replace('.csv', '.zip', $this->fullPath);
        $zip = new \ZipArchive();
        if ($zip->open($zipFilename, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            $zip->addFile($this->fullPath, basename($this->fullPath));
            $zip->close();
        } 
        else {
            throw new \Exception("Failed to create ZIP file: $zipFilename");
        }
        
        // upload to S3
        Storage::disk('s3')->put(
            'garden-cellings/' . basename($zipFilename),
            fopen($zipFilename, 'r') // Use stream to avoid memory issues
        );
        
        // when the file is stored, delete from local storage
        unlink($zipFilename);
        unlink($this->fullPath);
    }

    private function updateCellularisationStatus($garden, $status) {

        $garden->map_cellularisation_status = $status;
        $garden->save();

    }

    private function parseLayerMetadata($gardenLayerMetaData, $layerName) {

        $layerMetadataQuestions = [];
        $layerMetadataAnswers = [];

        // question definitions
        $layerMetadata = json_decode(file_get_contents(base_path('shared/LayerMetadata.json')), true);
        
        foreach ($layerMetadata as $layerData) {
            if (isset($layerData['layer']) && $layerData['layer'] === $layerName) {
                foreach ($layerData['questions'] as $question) {
                    if ($question['type'] !== 'ignore') {
                        $layerMetadataQuestions[] = $question['id'];
                    }
                }
                break;
            }
        }

        //dd($layerMetadataQuestions);

        // answers
        $gardenLayerMetadata = json_decode($gardenLayerMetaData, true);
        
        foreach ($layerMetadataQuestions as $question) {
            $layerMetadataAnswers[$question] = 'NA';
            if(isset($gardenLayerMetadata)) {
                foreach ($gardenLayerMetadata as $layerData) {
                    if (isset($layerData['layer']) && $layerData['layer'] === $layerName) {
                        foreach ($layerData['answers'] as $answer) {
                            if ($answer['id'] === $question) {
                                $layerMetadataAnswers[$question] = $answer['selected_option']['id'] ?? 'NA';
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        //dd($layerMetadataAnswers);

        return (object) [
            'questions' => $layerMetadataQuestions,
            'answers' => $layerMetadataAnswers
        ];

    }

    private function parseFeatureMetadata($features, $layerName) {
        
        // get all the possible ids from several features
        $featureMetadataQuestions = [];
        $answers = [];

        // question definitions
        $featureMetadata = json_decode(file_get_contents(base_path('shared/FeatureMetadata.json')), true);

        foreach ($featureMetadata as $featureData) {
            if (isset($featureData['layer']) && $featureData['layer'] === $layerName) {
                foreach ($featureData['questions'] as $question) {
                    if ($question['type'] !== 'ignore') {
                        $featureMetadataQuestions[] = $question['id'];
                    }
                }
                break;
            }
        }

        $featureMetadataAnswers = [];
        
        foreach ($features as $feature) {

            $featureId = $feature['id'];
            $featureAnswers = [];
            foreach ($featureMetadataQuestions as $question) {
                $featureAnswers[$question] = 'NA';
                if (isset($feature['properties']['metadata'])) {
                    foreach ($feature['properties']['metadata'] as $metadata) {
                        if ($metadata['id'] === $question) {
                            $featureAnswers[$question] = $metadata['selected_option']['id'] ?? 'NA';
                            break;
                        }
                    }
                }
            }
            $featureMetadataAnswers[$featureId] = $featureAnswers;
        }
    
        // dd($featureMetadataAnswers);

        return (object) [
            'questions' => $featureMetadataQuestions, // all the sparrow questions for the garden, even if they were not all asked for each feature
            'answers' => $featureMetadataAnswers  // the answers for each feature
        ];
    }


    public function cellulariseGardenData($garden)
    {
        $mapData = $garden->map_data;

        $layerMetadata = $this->parseLayerMetadata($garden->layer_metadata, 'sparrows'); // Parse the layer metadata
        
        $data = json_decode($mapData, true);
        if(!isset($data) || !isset($data['features']) || count($data['features']) < 1) {
            $this->logTime("no map data for garden " . $garden->guid);
            return;
        }
        $features = $data['features'];

        $halfGridSize = $this->gridSize / 2;
        $gridArea = $this->gridArea;

        // Determine the bounding box of the existing map
        $boundingBox = $this->getBoundingBox($features, true);

        // Create a grid covering the bounding box
        $this->xCoords = range($boundingBox['minX'], $boundingBox['maxX'], $this->gridSize);
        $this->yCoords = range($boundingBox['minY'], $boundingBox['maxY'], $this->gridSize);

        $modelInputData = ''; // will not contain any rows where there is no data
        $inputLine = []; //so that it has scope outside the loop

        // Define feature types - 2024-10-03 changed base from modelTypes to gardenTypes
        $gardenFeatureTypes = array_keys($this->gardenModelFeatureTypesMap);

        // two passes, one for the existing and one for the plan
        foreach (['existing', 'plan'] as $version) {

            // Create a dictionary to store polygons by type
            $polygonsByType = [];
            foreach ($gardenFeatureTypes as $type) {
                $polygonsByType[$type] = [];
            }

            // Group polygons by type. This will ignore any features that are not in the gardenFeatureTypes mapping 
            // (i.e. the boundary 
            $boundaryFeature = null;            
            $interestingFeatures = [];
            $sparrowFeatures = [];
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
                if(isset($feature['properties']['layer']) && $feature['properties']['layer'] === 'sparrows') {

                    // if the sparroe feature area is smaller than 0.01 m2, ignore it
                    if($this->calculatePolygonArea($feature['geometry']) > 0.01) {
                        $sparrowFeatures[] = $feature;
                    }
                    
                }   
            }

            $sparrowFeatureMetaData = $this->parseFeatureMetadata($sparrowFeatures, 'sparrows'); 

            // dd($interestingFeatures);
            // dd($sparrowFeatureMetaData->answers);

            if (count($interestingFeatures) < 1) {
                break; // break out of the loop if there is features for this version
            }

            // add the OpenOS polygons and to $polygonsByType['building']
            $buildingPolygonsForDistance = $this->addOpenOsBuildingPolygons($mapData, $polygonsByType['building']);
    
            // 2025-02-24 Note that hedge DOES NOT include cultivated beds, as it does for the model
            $hedgeGeometries = $this->getPolygonGeometries($polygonsByType['hedge']);
            $buildingGeometries = $this->getPolygonGeometries($buildingPolygonsForDistance); // was $polygonsByType['building']

            // Calculate proportions and distances for each grid cell
            $xCount = 0;
            foreach ($this->xCoords as $x) {
                $yCount = 0;
                foreach ($this->yCoords as $y) {
                   
                    //echo "Cell " . $x . ", " . $y . "\n";

                    $inputLine = [];

                    $inputLine['garden-guid'] = $garden->guid;
                    $inputLine['country'] = $garden->country;
                    $inputLine['realness'] = $garden->realness;
                    $inputLine['version'] = $version;
                    $inputLine['cell-x'] = $xCount;
                    $inputLine['cell-y'] = $yCount;
                    $inputLine['epsg3857-x'] = $x;
                    $inputLine['epsg3857-y'] = $y;
                    foreach ($layerMetadata->questions as $question) {
                        $inputLine[$question] = $layerMetadata->answers[$question];
                    }

                    $cell = [
                        [$x, $y],
                        [$x + $this->gridSize, $y],
                        [$x + $this->gridSize, $y + $this->gridSize],
                        [$x, $y + $this->gridSize],
                        [$x, $y] // Close the polygon
                    ];

                    // calculate proportions of the boundary in the cell
                    // 2025-06-16 this is different to the SparrowSuitabilityJob where the boundary area is 
                    // used for the proportion calculation
                    $boundaryIntersection = $this->calculateIntersection($cell, $boundaryFeature['geometry']);
                    $boundaryProportion = 0;
                    if($boundaryIntersection > 0) {
                        $boundaryProportion = number_format($boundaryIntersection / $gridArea, 3);
                    }
                    $inputLine['boundary'] = $boundaryProportion;

                    // calculate proportions for each habitat type                    
                    $proportions = array_fill_keys($gardenFeatureTypes, 0);
                    if($boundaryProportion > 0) {
                        foreach($interestingFeatures as $feature) {
                            $type = $feature['properties']['type'];
                            $intersection = $this->calculateIntersection($cell, $feature['geometry']);
                            $proportions[$type] += $intersection / $gridArea;
                            if($intersection >= $gridArea) { // if the intersection is the whole cell, then we can break out early
                                break;
                            }
                        }
                    }
                    
                    // not used - we can save the calculation time
                    // $totalProportion = array_sum($proportions); //there is no normalisation

                    // Calculate distances to nearest building and bush
                    $cellCenter = [$x + $halfGridSize, $y + $halfGridSize];
                    $cellCenterGeometry = $this->getPointGeometry($cellCenter);
                    $nearestHedgeDistance = $this->calculateNearestDistance($cellCenterGeometry, $hedgeGeometries);
                    $nearestBuildingDistance = $this->calculateNearestDistance($cellCenterGeometry, $buildingGeometries);

                    $typeProportions = array_fill_keys($this->modelFeatureTypes, '0');
                    foreach ($gardenFeatureTypes as $type) {
                        
                        if($proportions[$type] > 0 ) {  //so as not have number formatted zeros
                            $typeProportions[$this->gardenModelFeatureTypesMap[$type]] = number_format($proportions[$type], 3); // map the garden type to the model type. Water isnt in this array so will be ignored
                        }
                    }

                    $inputLine = array_merge($inputLine, $typeProportions);

                    $inputLine['hedge-distance'] = $nearestHedgeDistance < PHP_INT_MAX ? number_format($nearestHedgeDistance, 3): $this->maxRoofHedgeDistance;
                    $inputLine['building-distance'] = $nearestBuildingDistance < PHP_INT_MAX ? number_format($nearestBuildingDistance, 3): $this->maxRoofHedgeDistance;

                    // sparrows
                    // !!this is entirely horrific!!
                    // for each sparrow features that has an intersection, add a row with the proportion and the feature metadata
                    // if there are no sparrow feaures, add that row with the sparrow proportion as zero and NA for the feature metadata
                    $lineAdded = false;
                    foreach ($sparrowFeatures as $sparrowFeature) {
                        $sparrowIntersection = $this->calculateIntersection($cell, $sparrowFeature['geometry']);
                        if($sparrowIntersection > 0) {
                            $sparrowProportion = number_format($sparrowIntersection / $gridArea, 3);
                            $inputLine['sparrows-proportion'] = $sparrowProportion;
                            foreach ($sparrowFeatureMetaData->questions as $index => $question) {
                                $inputLine[$question] = $sparrowFeatureMetaData->answers[$sparrowFeature['id']][$question];
                            }
                            $modelInputData .= implode(',', $inputLine) . "\n";
                            $lineAdded = true;
                        }
                    }

                    // if not sparrows in this cell, record without the sparrow data
                    if($lineAdded !== true) {
                        $inputLine['sparrows-proportion'] = 0;
                        foreach ($sparrowFeatureMetaData->questions as $index => $question) {
                            $inputLine[$question] = 'NA';
                        }
                        $modelInputData .= implode(',', $inputLine) . "\n"; 
                    }
                    $yCount++;
                }
                $xCount++;
            } // end of loop through cells
        } // end of loop through versions

        //dd($this->cellData);
        //dd($modelInputData);

        // Log::info("Total cells with data: " . count($modelInputData));

        $this->logTime("done calcs");

        if (strlen($modelInputData) > 0) {
        
            if($this->csvHeaderWritten !== true) {
                $csvHeading = implode(',', array_keys($inputLine)) . "\n";  
                file_put_contents($this->fullPath, $csvHeading, FILE_APPEND);
                $this->csvHeaderWritten = true;
            }
           
            file_put_contents($this->fullPath, $modelInputData, FILE_APPEND);
    
            $this->logTime("written garden " . $garden->guid);
        }
        else {
            $this->logTime("no data for garden " . $garden->guid);
        }
        
    }

    public function createEmptyCellingFile()
    {
        // TODO: strip out every $input line in the function above in order to build the actual (current) header by itself
        // noting we will then have two sets of code that will need to be kept in sync

        $inputLine = [];
        $inputLine['no_gardens'] = 'no_gardens';

        $csvHeading = implode(',', array_keys($inputLine)) . "\n";  
        file_put_contents($this->fullPath, $csvHeading, FILE_APPEND);

        $this->logTime("storing empty celling file");
    }


}