<?php

/* This one is for OpenOS Vector map files, which do not have a file extension
 * We only have examples for Exeter, so this is not used in the codebase
 * 
 * They are also no better than the OpenOS GML files, just different!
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
 * Make sure the OpenOS GML files are extracted and accessible to the container
 * 
 *      D:\Websites\KLAMS\klams_app\storage\app\temp\openos_data
 * 
 * Use this command to run the script:
 *      php artisan osvectormap-buildings:import-gml /path/to/parent/folder --table=osvectormap-buildings
 * 
 *      docker exec -it klams_app-php-1 php artisan vectormap-buildings:import-gml "/var/www/klams/klams_app/storage/app/temp/openos_data" --table=osvectormap_buildings
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class ImportOsVectorMapBuildingsGML extends Command
{
    protected $signature = 'osvectormap-buildings:import-gml {folder : Path to the parent folder containing subfolders of GML files} {--table=buildings}';
    protected $description = 'Import all GML building files from a folder into the PostGIS database, converting CRS to EPSG:3857';

    public function handle()
    {

        set_time_limit(0);  // Its a long process

        $folderPath = $this->argument('folder');
        $targetTable = $this->option('table');

        if (!File::exists($folderPath)) {
            $this->error("Folder {$folderPath} does not exist.");
            return 1;
        }

        $gmlFiles = collect(File::allFiles($folderPath))
            ->filter(fn($file) => strtolower($file->getExtension()) === ''); //no extension

        if ($gmlFiles->isEmpty()) {
            $this->error("No GML files found in {$folderPath} or its subfolders.");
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

        // begin by removing all existing data from the target table
        if (DB::getSchemaBuilder()->hasTable($targetTable)) {
            $this->info("Removing all existing data from the '{$targetTable}' table...");
            DB::table($targetTable)->truncate();
        } else {
            $this->warn("Table '{$targetTable}' does not exist. Skipping data removal.");
        }

        $this->info("Starting import of {$gmlFiles->count()} GML files into '{$targetTable}' table...");

        foreach ($gmlFiles as $file) {
            $this->info("Importing: " . $file->getRealPath());

            // Check if the layer "Building" exists in the GML file
            $ogrInfoProcess = Process::fromShellCommandline(sprintf(
                'ogrinfo "%s" -al -where "featureDescription = \'Building Polygon\'"',
                $file->getRealPath()
            ));

            $ogrInfoProcess->run();

            if (!$ogrInfoProcess->isSuccessful()) {
                $this->error("Failed to read GML file: " . $file->getFilename());
                throw new ProcessFailedException($ogrInfoProcess);
            }

            if (!str_contains($ogrInfoProcess->getOutput(), 'Area')) {
                $this->warn("Skipping file: " . $file->getFilename() . " (Layer 'Building' not found)");
                continue;
            }

            // import the GML file into the PostgreSQL database
            // removed -nlt PROMOTE_TO_MULTI 
            $process = Process::fromShellCommandline(sprintf(
                'ogr2ogr -f "PostgreSQL" "%s" "%s" -nln %s -append ' .
                    '-lco GEOMETRY_NAME=geom -lco FID=gid -lco SPATIAL_INDEX=YES ' .
                    '-s_srs "+proj=tmerc +lat_0=49 +lon_0=-2 +k=0.9996012717 ' .
                    '+x_0=400000 +y_0=-100000 +ellps=airy +datum=OSGB36 +units=m +no_defs ' .
                    '+nadgrids=/var/www/klams/klams_app/tools/OSTN15_NTv2_OSGBtoETRS.gsb" -t_srs EPSG:3857 ' .
                    '-where "featureDescription = \'Building Polygon\'"',
                $pgConnStr,
                $file->getRealPath(),
                $targetTable
            ));

            $process->setTimeout(null); //NO is the first huge one to time out

            $process->run();

            if (!$process->isSuccessful()) {
                $this->error("Failed importing " . $file->getFilename());
                throw new ProcessFailedException($process);
            }

            $this->info("✅ Imported: " . $file->getFilename());
        }

        // Analyze the table after import for better performance
        DB::statement("ANALYZE {$targetTable}");

        $this->info('✅ All GML files imported successfully!');
        return 0;
    }
}