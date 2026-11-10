<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Personal Moodle connection of each user. Only the access token issued by
     * Moodle is stored (encrypted); the Moodle password is never stored.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('moodle_username')->nullable()->after('is_active');
            $table->text('moodle_token')->nullable()->after('moodle_username');
            $table->string('moodle_fullname')->nullable()->after('moodle_token');
            $table->dateTime('moodle_connected_at')->nullable()->after('moodle_fullname');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['moodle_username', 'moodle_token', 'moodle_fullname', 'moodle_connected_at']);
        });
    }
};
