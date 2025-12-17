<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Models\GardenCelling;
use App\Http\Controllers\GardenController;

class CellulariseMapsForDailyBuild extends Command
{
    // The name and signature of the console command
    protected $signature = 'garden:cellularise-for-daily-model-build';

    // The console command description
    protected $description = 'Build cells for gardens based on filters';

    // Execute the console command
    public function handle()
    {
        $updateAtFrom = now()->subDay()->format('Y-m-d H:i:s');  // Calculate the date and time for "now - 24 hours"
        $latestGardenCelling = GardenCelling::where('daily_build', 1)
            ->orderBy('created_at', 'desc')
            ->first();
        if ($latestGardenCelling) {
            $updateAtFrom = $latestGardenCelling->created_at->format('Y-m-d H:i:s'); // but if it exists, use the created_at of the most recent daily build
        }

        // Populate a request object with data 
        $request = new Request();
        $filter = "updated_at_from={$updateAtFrom}";
        if ($filter) {
            parse_str($filter, $queryParams); // Convert query string to array
            $request->merge($queryParams); // Add query parameters to the request
        }

        $controller = new GardenController();
        $response = $controller->build_cells($request, 1);  // Call the build_cells method in the GardenController

        $this->info('Build cells process initiated.');
        return 0;
    }
}