<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each reviewer sends the teacher reports with their own email account,
 * so the mail settings belong to a user instead of being a single global row.
 * The table was created empty the same day, so it is rebuilt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('mail_settings');

        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('host')->default('smtp.gmail.com');
            $table->unsignedSmallInteger('port')->default(587);
            $table->string('encryption', 10)->default('tls');
            $table->string('username');
            $table->text('password');
            $table->string('from_name');
            $table->string('reply_to')->nullable();
            $table->string('subject_template');
            $table->text('body_template');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');

        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            $table->string('host')->default('smtp.gmail.com');
            $table->unsignedSmallInteger('port')->default(587);
            $table->string('encryption', 10)->default('tls');
            $table->string('username');
            $table->text('password');
            $table->string('from_name');
            $table->string('reply_to')->nullable();
            $table->string('subject_template');
            $table->text('body_template');
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }
};
