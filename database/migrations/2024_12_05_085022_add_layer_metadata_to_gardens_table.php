<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->dropColumn('sparrow_sightings');
            $table->json('layer_metadata')->nullable()->after('map_data');
        });
    }

    public function down(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->json('sparrow_sightings')->nullable()->after('map_data');
            $table->dropColumn('layer_metadata');
        });
    }
};