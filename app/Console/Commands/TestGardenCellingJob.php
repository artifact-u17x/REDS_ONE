<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\GardenCellingJob;

class TestGardenCellingJob extends Command
{
    // The name and signature of the console command
    protected $signature = 'job:test-garden-celling-job {gardenCellingId}';

    // The console command description
    protected $description = 'Test garden celling job by running it synchronously';

    // Execute the console command
    public function handle()
    {
        // Retrieve the arguments
        $gardenCellingId = $this->argument('gardenCellingId');

        // Create an instance of the job
        $job = new GardenCellingJob($gardenCellingId);
        $job->handle();

        $this->info('Garden celling job executed successfully.');
    }
}