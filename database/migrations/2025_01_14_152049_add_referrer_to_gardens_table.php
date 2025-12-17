<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->string('referrer_querystring', 512)->nullable()->after('bottom_menu_buttons_clicked');
            $table->string('source', 32)->nullable()->after('referrer_querystring');
        });
    }

    public function down(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->dropColumn('referrer_querystring');
            $table->dropColumn('source');
        });
    }
};