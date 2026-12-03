<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Teachers no longer sign in: they only receive their reports by email.
 * Their place as users is taken by the campus coordinators (program coordinator of a
 * campus), who see the indicators and reports of the classrooms of their program there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('coordinated_campus_id')->nullable()->after('role')->constrained('campuses')->nullOnDelete();
            $table->foreignId('coordinated_program_id')->nullable()->after('coordinated_campus_id')->constrained('programs')->nullOnDelete();
        });

        // Former teacher accounts keep existing but lose access until an administrator reassigns them.
        DB::table('users')->where('role', 'teacher')->update(['role' => 'coordinator', 'is_active' => false]);

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });

        $this->restoreSqliteUserTrigger();
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coordinated_program_id');
            $table->dropConstrainedForeignId('coordinated_campus_id');
        });
    }

    /**
     * SQLite rebuilds the users table to add foreign keys, which drops its triggers:
     * put back the guard that prevents deleting administrators and reviewers with reviews.
     */
    private function restoreSqliteUserTrigger(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        (require database_path('migrations/2026_11_10_182324_prevent_user_deletion_triggers.php'))->up();
    }
};
