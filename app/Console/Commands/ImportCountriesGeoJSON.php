<?php

/* Import the country GeoJSON in order to find the country a garden is in
 * 
 */

/* Ensure ogr2ogr is installed and available in the system PATH.
 * You can install it via GDAL. For example, in windows:
 * 1. Download GDAL from https://gdal.org/download.html
 * 2. Install it and add the GDAL bin directory to your system PATH.    
 * For Linux:
 * 1. Install GDAL using your package manager. For example, on Ubuntu:
 * sudo apt-get update
 * sudo apt-get install gdal-bin
 * 2. Ensure the GDAL bin directory is in your PATH.
 * 
 * Make sure the countries.geojson is accessible to the container
 * 
 * Download from here 
 * 
 *      https://raw.githubusercontent.com/datasets/geo-countries/main/data/countries.geojson
 * 
 *      D:\Websites\KLAMS\klams_app\storage\app\temp\openos_data
 * 
 * Use this command to run the script:
 *      php artisan countries:import-geojson /path/to/geojson/file --table=countries
 * 
 *      docker exec -it klams_app-php-1 php artisan countries:import-geojson "/var/www/klams/klams_app/database/misc/countries.geojson" --table=countries
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class ImportCountriesGeoJSON extends Command
{
    protected $signature = 'countries:import-geojson {file : Path to the countries.geojson file} {--table=countries}';
    protected $description = 'Import all geojson countries in a file, converting lat-long to EPSG:3857';

    public function handle()
    {

        set_time_limit(0);  // Its a long process

        $file = $this->argument('file');
        $targetTable = $this->option('table');

        if (!File::exists($file)) {
            $this->error("File {$file} does not exist.");
            return 1;
        }


        // Get database config
        $dbConfig = config('database.connections.pgsql');
        $pgConnStr = sprintf(
            "PG:host=%s port=%s dbname=%s user=%s password=%s",
            $dbConfig['host'],
            $dbConfig['port'] ?? 5432,
            $dbConfig['database'],
            $dbConfig['username'],
            $dbConfig['password']
        );

        // Check if the target table exists before truncating
        if (DB::getSchemaBuilder()->hasTable($targetTable)) {
            $this->info("Removing all existing data from the '{$targetTable}' table...");
            DB::table($targetTable)->truncate();
        } 

        $this->info("Starting import of {$file} GML files into '{$targetTable}' table...");

        // import the GML file into the PostgreSQL database
        // removed -nlt PROMOTE_TO_MULTI 
        $process = Process::fromShellCommandline(sprintf(
            'ogr2ogr -f "PostgreSQL" "%s" "%s" -nln %s -append ' .
                '-lco GEOMETRY_NAME=geom -lco FID=gid -lco SPATIAL_INDEX=YES ' .
                '-t_srs EPSG:3857 ',
            $pgConnStr,
            $file,
            $targetTable
        ));

        $process->setTimeout(null); //NO is the first huge one to time out

        $process->run();

        if (!$process->isSuccessful()) {
            $this->error("Failed importing " . $file);
            throw new ProcessFailedException($process);
        }

        // Analyze the table after import for better performance
        DB::statement("ANALYZE {$targetTable}");

        $this->info("✅ Imported: " . $file);

        return 0;
    }
}