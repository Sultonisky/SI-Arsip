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
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->uuid('request_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('browser', 80)->nullable();
            $table->string('browser_version', 30)->nullable();
            $table->string('platform', 80)->nullable();
            $table->string('platform_version', 40)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->string('referrer_host')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['request_id']);
            $table->dropColumn([
                'request_id',
                'ip_address',
                'user_agent',
                'browser',
                'browser_version',
                'platform',
                'platform_version',
                'device_type',
                'referrer_host',
            ]);
        });
    }
};
