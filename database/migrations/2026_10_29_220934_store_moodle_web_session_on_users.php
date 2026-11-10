<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The reviewer signs in through the Moodle web login (/login/index.php), so the
     * system keeps the session cookies (encrypted) instead of a web service token.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('moodle_token', 'moodle_session');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('moodle_session', 'moodle_token');
        });
    }
};
