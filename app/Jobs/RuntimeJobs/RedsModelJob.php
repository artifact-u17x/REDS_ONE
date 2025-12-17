<?php

namespace App\Jobs\RuntimeJobs;

use App\Models\RedsModelSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use PDOException;

abstract class RedsModelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $jobGuid;
    protected $folderPath;
    protected $gardenId;
    protected $redsModelId;
    protected $session;
    protected $mapData;  // a snap shot of the map at the time of the session 
    protected $inputParameters; // the input parameters for the model, as a json string
    protected $currentTime;


    protected $heartbeatPid = null; // Track the child process PID
    protected $pdo = null; // Track the PDO connection
    protected $heartbeatInterval = 1; // in seconds

    public function __construct()
    {
        $this->jobGuid = Str::uuid();
        $this->session = RedsModelSession::create([
            'guid' => $this->jobGuid,
            'garden_id' => $this->gardenId,
            'reds_model_id' => $this->redsModelId,
            'map_data' => $this->mapData,
            'input_parameters' => $this->inputParameters,
            'status' => 'pending',
            'last_heartbeat_at' => now(),
        ]);
    }

    protected function start() {

        $this->updateStatus('processing');
        $this->startHeartbeat();
        $this->createFolderPath(); // moved from the constructor as this might run on another box to the queue worker
    }

    private function createFolderPath() {

        $this->folderPath = storage_path('app/models/data/' . $this->jobGuid) . '/';
        mkdir($this->folderPath, 0777, true);
        chmod($this->folderPath, 0777);  // Explicitly set the permissions to 0777, the above doesn't do (stupid php)
    }

    /**
     * Start the heartbeat worker to update the model every 500ms.
     */
    private function startHeartbeat()
    {
        DB::disconnect('pgsql');

        // Start a separate thread to send heartbeats while the task runs
        $heartbeatThread = function() {

            pcntl_signal(SIGTERM, function() {
                exit(0); // Gracefully stop the heartbeat process on SIGTERM
            });

            try {
                // create a new PDO connection to the database
                // if we use the main connection or any objects connected to it
                // these go down when the thread closes causing all kinds of db mayhem
                $dsn = sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s',
                    config('database.connections.pgsql.host'),
                    config('database.connections.pgsql.port'),
                    config('database.connections.pgsql.database')
                );
                $username = config('database.connections.pgsql.username');
                $password = config('database.connections.pgsql.password');
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ];

                $this->pdo = new PDO($dsn, $username, $password, $options);

                while (true) {
                    $stmt = $this->pdo->prepare('UPDATE reds_model_sessions SET last_heartbeat_at = NOW() WHERE guid = :guid');
                    $stmt->execute(['guid' => $this->jobGuid]);

                    sleep($this->heartbeatInterval); 
                    pcntl_signal_dispatch(); // Check for signals to handle them
                }
            } catch (PDOException $e) {
                Log::error('Heartbeat update failed: ' . $e->getMessage());
                exit(1); // Exit the heartbeat process if the heartbeat fails
            }
        };

        $this->heartbeatPid = pcntl_fork();
        if ($this->heartbeatPid == -1) {
            throw new \Exception('Could not fork process for heartbeat');
        } 
        elseif ($this->heartbeatPid === 0) {
            $heartbeatThread();
            exit(0);  
        }

        DB::reconnect('pgsql');
    }

    /**
     * Stop the heartbeat worker.
     */
    protected function stopHeartbeat()
    {
        if($this->pdo) {
            $this->pdo = null;
        }
        
        if ($this->heartbeatPid !== null) {
            posix_kill($this->heartbeatPid, SIGTERM); // Send SIGTERM to stop the child process
            pcntl_waitpid($this->heartbeatPid, $status); // Wait for the child process to exit
        }
    }

    protected function logTime($happening) {
        $elapsedTime = microtime(true) - $this->currentTime;
        Log::info($elapsedTime . " seconds to " . $happening);
    }

     /**
     * Complete the job
     * This must always be called
     *
     * @return void
     */
    protected function complete($resultValue, string $resultsMap)
    {
        //$resultMapSize = strlen($resultsMap);
        //$this->logTime("The byte size of resultsMap is: " . $resultMapSize);
        $zippedResultsMap = gzencode($resultsMap, 9, FORCE_DEFLATE);
        $cleanedZippedResultsMap = base64_encode($zippedResultsMap);
        //$zippedResultsMapSize = strlen($cleanedZippedResultsMap);
        //$this->logTime("The byte size of zippedResultsMap is: " . $zippedResultsMapSize);

        $this->session->update([
            'result_value' => $resultValue,
            'result_map' => $cleanedZippedResultsMap, // $resultsMap, 
            'status' => 'completed',
        ]);

        // Delete the input and output files (the entire folder)
        // note that the folder is not deleted if there is an exception before here, as this is useful for debugging (though we will need a cleanup mechanism)
        deleteFolderAndContents($this->folderPath); 
    }

    protected function updateNotes(string $notes)
    {
        $this->session->update(['notes' => $notes]);
    }

    protected function updateStatus(string $status)
    {
        $this->session->update(['status' => $status]);
    }

}