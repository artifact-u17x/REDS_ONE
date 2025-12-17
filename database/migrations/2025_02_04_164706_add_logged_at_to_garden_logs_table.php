<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('garden_logs', function (Blueprint $table) {
            $table->timestamp('logged_at')->nullable()->after('updated_at');
            $table->index('logged_at'); // Add index to the logged_at column
        });
    }

    public function down(): void
    {
        Schema::table('garden_logs', function (Blueprint $table) {
            $table->dropIndex(['logged_at']); // Drop the index if the migration is rolled back
            $table->dropColumn('logged_at');
        });
    }
};