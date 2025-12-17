<?php
namespace App\Console\Commands;

use App\Jobs\HumanLifeSavedJob;
use Illuminate\Console\Command;
use App\Jobs\SparrowSuitabilityJob;

class TestModelJob extends Command
{
    // The name and signature of the console command
    // Run with
    //     docker exec -it klams_app-php-1 php artisan job:test-model-job <gardenId> <impact>   
    //
    protected $signature = 'job:test-model-job {gardenId} {impact}';

    // The console command description
    protected $description = 'Test a model job by running it synchronously';

    // Execute the console command
    public function handle()
    {
        // Retrieve the arguments
        $gardenId = $this->argument('gardenId');
        $impact = false;
        if($this->argument('impact') !== 'false') {
            $impact = true;
        }

        // Create an instance of the job
        $job = new SparrowSuitabilityJob($gardenId, $impact);
        //$job = new HumanLifeSavedJob($gardenId, $impact);

        // Call the handle method to run the job synchronously
        $job->handle();

        $this->info('Model job executed successfully.');
    }
}