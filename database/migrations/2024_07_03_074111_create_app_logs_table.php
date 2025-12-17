<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('garden_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('garden_guid')->index();
            $table->string('event');
            $table->json('details')->nullable(); // JSON field for feature_type, draw_method, etc.
            $table->timestamps();
        });

        /* or else cannot write logs without having saved a garden
        Schema::table('garden_logs', function (Blueprint $table) {
            $table->foreign('garden_guid')->references('guid')->on('gardens');
        });
        */
    }

    public function down(): void
    {
        Schema::dropIfExists('garden_logs');
    }
};
