<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyResultValueInModelSessionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reds_model_sessions', function (Blueprint $table) {
            $table->decimal('result_value', 15, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reds_model_sessions', function (Blueprint $table) {
            $table->decimal('result_value', 8, 2)->nullable()->change();
        });
    }
}