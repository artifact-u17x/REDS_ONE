<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reds_model_sessions', function (Blueprint $table) {
            $table->json('map_data')->nullable()->after('garden_id');
            $table->json('input_parameters')->nullable()->after('map_data');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reds_model_sessions', function (Blueprint $table) {
            $table->dropColumn('map_data');
            $table->dropColumn('input_parameters');
        });
    }
};