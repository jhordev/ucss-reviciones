<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single row: the Gmail account (or any SMTP account) used to send the teacher reports.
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

        // History of every teacher report sent (or attempted) by email.
        Schema::create('review_report_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('review_stage_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->string('teacher_name');
            $table->string('course_label');
            $table->string('recipient_email');
            $table->string('sender_email');
            $table->string('subject');
            $table->text('body');
            $table->string('attachment_name');
            $table->string('status', 20)->index();
            $table->text('error')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->useCurrent()->index();
            $table->timestamps();

            $table->index(['review_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_report_emails');
        Schema::dropIfExists('mail_settings');
    }
};
