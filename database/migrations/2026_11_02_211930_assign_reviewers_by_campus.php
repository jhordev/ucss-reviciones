<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reviewers are assigned to a campus instead of to each course: every reviewer
 * of the campus can work every course of it. Current course assignments are
 * kept as campus assignments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_user', function (Blueprint $table) {
            $table->foreignId('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['campus_id', 'user_id']);
        });

        $now = now();

        DB::table('courses')
            ->whereNotNull('reviewer_id')
            ->select('campus_id', 'reviewer_id')
            ->distinct()
            ->get()
            ->each(fn (object $row) => DB::table('campus_user')->insertOrIgnore([
                'campus_id' => $row->campus_id,
                'user_id' => $row->reviewer_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]));

        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewer_id');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('reviewer_id')->nullable()->after('teacher_id')->constrained('users')->nullOnDelete();
        });

        Schema::dropIfExists('campus_user');
    }
};
