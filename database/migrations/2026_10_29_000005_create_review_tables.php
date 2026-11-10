<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('review_stage_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('learning_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('learning_unit_name')->nullable();
            $table->text('learning_outcome')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->unsignedSmallInteger('enrolled_students')->nullable();
            $table->text('general_observation')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('compliance_percentage', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'review_stage_id']);
        });

        Schema::create('review_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->restrictOnDelete();
            $table->string('criterion_code', 30);
            $table->string('criterion_name');
            $table->text('criterion_description');
            $table->string('category_name');
            $table->decimal('weight', 5, 2);
            $table->json('scale_snapshot');
            $table->decimal('automatic_value', 6, 2)->nullable();
            $table->json('automatic_details')->nullable();
            $table->decimal('manual_value', 6, 2)->nullable();
            $table->decimal('final_value', 6, 2)->nullable();
            $table->string('source', 20)->nullable();
            $table->text('comment')->nullable();
            $table->text('justification')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('evaluated_at')->nullable();
            $table->timestamps();

            $table->unique(['review_id', 'criterion_id']);
        });

        Schema::create('observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('review_id')->constrained()->restrictOnDelete();
            $table->foreignId('criterion_id')->nullable()->constrained('criteria')->nullOnDelete();
            $table->unsignedTinyInteger('week_number')->nullable();
            $table->text('description');
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_in_review_id')->nullable()->constrained('reviews')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('observation_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('observation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_id')->nullable()->constrained()->nullOnDelete();
            $table->string('previous_status', 30);
            $table->string('new_status', 30);
            $table->text('comment')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('evidences', function (Blueprint $table) {
            $table->id();
            $table->morphs('evidenceable');
            $table->string('type', 30);
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('url', 2048)->nullable();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('week_number')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidences');
        Schema::dropIfExists('observation_follow_ups');
        Schema::dropIfExists('observations');
        Schema::dropIfExists('review_items');
        Schema::dropIfExists('reviews');
    }
};
