<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('syllabi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('file_path');
            $table->string('original_name');
            $table->text('notes')->nullable();
            $table->boolean('is_current')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['course_id', 'version']);
        });

        Schema::create('learning_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('syllabus_id')->constrained('syllabi')->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('name');
            $table->text('learning_outcome')->nullable();
            $table->unsignedTinyInteger('start_week');
            $table->unsignedTinyInteger('end_week');
            $table->timestamps();

            $table->unique(['syllabus_id', 'number']);
        });

        Schema::create('weekly_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('syllabus_id')->constrained('syllabi')->cascadeOnDelete();
            $table->foreignId('learning_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->string('topic');
            $table->text('planned_activities')->nullable();
            $table->text('expected_resources')->nullable();
            $table->timestamps();

            $table->unique(['syllabus_id', 'week_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_contents');
        Schema::dropIfExists('learning_units');
        Schema::dropIfExists('syllabi');
    }
};
