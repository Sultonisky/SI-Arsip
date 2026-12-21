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
        if (! Schema::hasColumn('google_drive_connections', 'refresh_token')) {
            Schema::table('google_drive_connections', function (Blueprint $table) {
                $table->text('refresh_token')->nullable()->after('id');
            });
        }

        if (! Schema::hasColumn('google_drive_connections', 'connected_by')) {
            Schema::table('google_drive_connections', function (Blueprint $table) {
                $table->foreignId('connected_by')->nullable()->after('refresh_token')->constrained('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('google_drive_connections', 'connected_by')) {
            Schema::table('google_drive_connections', function (Blueprint $table) {
                $table->dropConstrainedForeignId('connected_by');
            });
        }

        if (Schema::hasColumn('google_drive_connections', 'refresh_token')) {
            Schema::table('google_drive_connections', function (Blueprint $table) {
                $table->dropColumn('refresh_token');
            });
        }
    }
};
