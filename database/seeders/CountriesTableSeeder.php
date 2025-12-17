<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class CountriesTableSeeder extends Seeder
{
    public function run()
    {
        $filePath = database_path('misc/countries.geojson');
        if (!file_exists($filePath)) {
            throw new \Exception("GeoJSON file not found at: {$filePath}");
        }

        Artisan::call('countries:import-geojson', [
            'file' => $filePath,
            '--table' => 'countries',
        ]);

        $this->command->info('Countries imported successfully.');
    }
}