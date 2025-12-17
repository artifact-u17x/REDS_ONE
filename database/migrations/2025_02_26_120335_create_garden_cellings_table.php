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
        Schema::create('garden_cellings', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->uuid('guid')->unique();
            $table->bigInteger('user_id');
            $table->string('status', 16)->default('pending');
            $table->text('notes')->nullable();
        });

        Schema::create('garden_celling_garden', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('garden_celling_id')->unsigned();
            $table->bigInteger('garden_id')->unsigned();

            $table->foreign('garden_celling_id')->references('id')->on('garden_cellings')->onDelete('cascade');
            $table->foreign('garden_id')->references('id')->on('gardens')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('garden_celling_garden');
        Schema::dropIfExists('garden_cellings');
    }
};
