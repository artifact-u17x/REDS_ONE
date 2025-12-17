<?php

namespace App\Jobs\RuntimeJobs;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use phpseclib3\Net\SSH2;


class RModelJob extends RedsModelJob
{
    protected $scriptFile;
    protected $inputFile;    
    protected $outputFile;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        parent::__construct();
    }  
    
    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {

            /* noting that there is a 60 second timeout on the job */
            /* if these are longer we need a new mechanism 
             or just increase the timeout and the retry_at for the queue */

            $modelScriptFolder = 'models/scripts/';

            // retrieve the files from S3
            
            if (!Storage::disk('s3')->exists($modelScriptFolder . $this->scriptFile)) {
                throw new \Exception("Script file not found in S3: $modelScriptFolder . $this->scriptFile");
            } 
            else {

                // download all the script files in the model script folder
                $scriptFolder = dirname($modelScriptFolder . $this->scriptFile);     // Get the directory path of the script file
                $files = Storage::disk('s3')->files($scriptFolder);                  // List all files in the script directory on S3

                foreach ($files as $file) {
                    $content = Storage::disk('s3')->get($file);
                    Storage::put($file, $content);
                }

                $scriptContent = Storage::disk('s3')->get('models/scripts/' . $this->scriptFile);
                Storage::put($modelScriptFolder . $this->scriptFile, $scriptContent);
/*
                $localFilePath = Storage::path($modelScriptFolder . $this->scriptFile);
                chmod($localFilePath, 0777);

                $localFolderPath = dirname(Storage::path($modelScriptFolder . $this->scriptFile));
                chmod($localFolderPath, 0777);
*/
            }
        
            $containerScriptPath = '/app/' . $modelScriptFolder;
            $containerDataPath = '/app/models/data/';
/*
            $localFilePath = Storage::path($modelScriptFolder . $this->scriptFile);
            if (!file_exists($localFilePath)) {
                Log::info("Local script file does not exist: " . $localFilePath);
                throw new \Exception("Local script file not found: " . $localFilePath);
            } else {
                Log::info("Local script file exists: " . $localFilePath);
            }
*/
            $command = "Rscript " . $containerScriptPath . $this->scriptFile . " " 
                . $containerDataPath . $this->jobGuid . '/' . $this->inputFile . " " 
                . $containerDataPath . $this->jobGuid . '/' . $this->outputFile;
            Log::info($command);

            $ssh = new SSH2('r');
            if (!$ssh->login('modeluser', 'modeluser')) {
                throw new \Exception('Login failed');
            }

            $output = $ssh->exec($command);
            Log::info($output);
        
        } catch (\Throwable $e) {
            $contextualException = new \Exception('RModelJob failed during SSH execution', 0, $e); // Add context to the exception and rethrow it
            Log::error($contextualException->getMessage(), ['exception' => $contextualException]);
            throw $contextualException;
        }
    }
}
