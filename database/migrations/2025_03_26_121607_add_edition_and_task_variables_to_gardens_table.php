<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->string('edition', 16)->nullable();
            $table->string('progress_markers', 512)->nullable();
            $table->text('tasks_completed')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->dropColumn('tasks_completed');
            $table->dropColumn('progress_markers');
            $table->dropColumn('edition');
        });
    }
};
