<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A reviewer can send with their Google account (personal or institutional) by signing
 * in with Google instead of an app password: the reports go out through the Gmail API
 * with a refresh token limited to sending mail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            $table->string('driver', 10)->default('smtp')->after('user_id');
            $table->text('google_refresh_token')->nullable()->after('password');
            $table->text('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            $table->dropColumn(['driver', 'google_refresh_token']);
        });
    }
};
