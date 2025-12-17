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
            $table->string('email_status', 16)->nullable()->after('email');
        });

        Schema::table('gardens', function (Blueprint $table) {
            $table->dropUnique('gardens_email_unique');
        });

        Schema::table('gardens', function (Blueprint $table) {
            $table->index('email');
        });

        DB::table('gardens')
            ->whereNotNull('email')
            ->update(['email_status' => 'confirmed']);

        DB::table('garden_logs')
            ->whereNull('logged_at')
            ->update(['logged_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('gardens', function (Blueprint $table) {
            $table->dropColumn('email_status');
        });

        Schema::table('gardens', function (Blueprint $table) {
            $table->dropIndex(['email']);
        });

        Schema::table('gardens', function (Blueprint $table) {
            $table->unique('email');
        });

    }
};