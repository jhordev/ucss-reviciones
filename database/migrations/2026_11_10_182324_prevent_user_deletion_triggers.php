<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database-level guard: administrator accounts and accounts that own reviews
 * can never be deleted, whatever the application code does. Their history is
 * preserved; such accounts can only be deactivated.
 */
return new class extends Migration
{
    private const MESSAGE = 'Las cuentas de administrador o con revisiones registradas no se pueden eliminar.';

    public function up(): void
    {
        $this->dropTrigger();

        $message = self::MESSAGE;

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<SQL
                CREATE TRIGGER users_prevent_delete BEFORE DELETE ON users
                FOR EACH ROW
                WHEN OLD.role = 'admin' OR EXISTS (SELECT 1 FROM reviews WHERE reviewer_id = OLD.id)
                BEGIN
                    SELECT RAISE(ABORT, '{$message}');
                END
                SQL);

            return;
        }

        DB::unprepared(<<<SQL
            CREATE TRIGGER users_prevent_delete BEFORE DELETE ON users
            FOR EACH ROW
            BEGIN
                IF OLD.role = 'admin' OR EXISTS (SELECT 1 FROM reviews WHERE reviewer_id = OLD.id) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$message}';
                END IF;
            END
            SQL);
    }

    public function down(): void
    {
        $this->dropTrigger();
    }

    private function dropTrigger(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS users_prevent_delete');
    }
};
