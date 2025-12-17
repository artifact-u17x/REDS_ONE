<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDailyBuildToGardenCellingsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('garden_cellings', function (Blueprint $table) {
            $table->tinyInteger('daily_build')->default(0); 
        });

        Schema::table('garden_cellings', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('garden_cellings', function (Blueprint $table) {
            $table->dropColumn('daily_build');
        });
    }
}