<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rating_scales', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rating_scale_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rating_scale_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->decimal('value', 6, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['rating_scale_id', 'value']);
        });

        Schema::create('criterion_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criterion_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('rating_scale_id')->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description');
            $table->decimal('weight', 5, 2)->default(1);
            $table->string('verification_mode', 20)->default('manual');
            $table->text('compliance_conditions')->nullable();
            $table->text('required_evidence')->nullable();
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('review_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('name');
            $table->unsignedTinyInteger('start_week');
            $table->unsignedTinyInteger('end_week');
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'number']);
        });

        Schema::create('criterion_review_stage', function (Blueprint $table) {
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->foreignId('review_stage_id')->constrained()->cascadeOnDelete();
            $table->primary(['criterion_id', 'review_stage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criterion_review_stage');
        Schema::dropIfExists('review_stages');
        Schema::dropIfExists('criteria');
        Schema::dropIfExists('criterion_categories');
        Schema::dropIfExists('rating_scale_options');
        Schema::dropIfExists('rating_scales');
    }
};
