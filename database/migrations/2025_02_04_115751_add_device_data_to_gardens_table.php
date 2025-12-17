<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->json('device_data')->nullable()->after('source');
        });

        DB::statement('CREATE INDEX idx_device_data_device_type ON gardens ((device_data->>\'deviceType\'))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_device_data_device_type');

        Schema::table('gardens', function (Blueprint $table) {
            $table->dropColumn('device_data');
        });
    }
};