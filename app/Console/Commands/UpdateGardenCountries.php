<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Traits\ThirdPartyDataFunctions;

class UpdateGardenCountries extends Command
{
    use ThirdPartyDataFunctions;

    // The name and signature of the console command
    // Run with
    //     docker exec -it klams_app-php-1 php artisan gardens:update-countries   
    //
    protected $signature = 'gardens:update-countries';

    // The console command description
    protected $description = 'Updates the countries of all gardens';

    // Execute the console command
    public function handle()
    {
        // Retrieve all gardens
        $gardens = \App\Models\Garden::all();
        foreach ($gardens as $garden) {

            $mapData = $garden->map_data;
            $country = $this->getCountry($mapData);

            $garden->timestamps = false; // Temporarily disable timestamps
            
            $garden->country = $country;
            $garden->save();
        }
 
        $this->info('Garden countries updated successfully.');
    }
}

