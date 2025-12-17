<?php
namespace App\Console\Commands;

use App\Jobs\HumanLifeSavedJob;
use Illuminate\Console\Command;
use App\Jobs\SparrowSuitabilityJob;

class SeedModelJobs extends Command
{
    // The name and signature of the console command
    // Run with
    //     docker exec -it klams_app-php-1 php artisan job:seed-model-jobs <gardenId> <impact>   
    //
    protected $signature = 'job:seed-model-jobs {gardenId} {impact}';

    // The console command description
    protected $description = 'Seed the jobs table in order to test queue workers';

    // Execute the console command
    public function handle()
    {
        // Retrieve the arguments
        $gardenId = $this->argument('gardenId');
        $impact = false;
        if($this->argument('impact') !== 'false') {
            $impact = true;
        }

        for ($i = 0; $i < 10; $i++) {
            $job = new SparrowSuitabilityJob($gardenId, $impact);
            dispatch($job);
            //$job = new HumanLifeSavedJob($gardenId, $impact);
            //dispatch($job);
            //$job = new SparrowSuitabilityJob($gardenId, $impact);
            //dispatch($job);
        }

        $this->info('Jobs seeded with model sessions.');
    }
}