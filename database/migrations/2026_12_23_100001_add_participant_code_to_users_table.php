<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('participant_code', 6)->nullable()->unique()->after('role');
        });

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('CREATE SEQUENCE IF NOT EXISTS participant_code_seq START 1 INCREMENT 1');

            DB::statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION assign_participant_code()
                RETURNS TRIGGER AS $$
                BEGIN
                    IF NEW.role = 'peserta' AND (NEW.participant_code IS NULL OR NEW.participant_code = '') THEN
                        NEW.participant_code := LPAD(nextval('participant_code_seq')::text, 6, '0');
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;
            SQL);

            DB::statement('DROP TRIGGER IF EXISTS trg_assign_participant_code ON users');
            DB::statement(<<<'SQL'
                CREATE TRIGGER trg_assign_participant_code
                BEFORE INSERT OR UPDATE OF role, participant_code ON users
                FOR EACH ROW
                EXECUTE FUNCTION assign_participant_code();
            SQL);
        } elseif ($driver === 'sqlite') {
            Schema::create('participant_sequences', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->unsignedBigInteger('last_number')->default(0);
            });

            DB::table('participant_sequences')->insert(['id' => 1, 'last_number' => 0]);

            // SQLite cannot mutate NEW columns in BEFORE triggers, so update after write.
            DB::statement(<<<'SQL'
                CREATE TRIGGER trg_assign_participant_code_insert
                AFTER INSERT ON users
                WHEN NEW.role = 'peserta' AND (NEW.participant_code IS NULL OR NEW.participant_code = '')
                BEGIN
                    UPDATE participant_sequences SET last_number = last_number + 1 WHERE id = 1;
                    UPDATE users
                    SET participant_code = printf('%06d', (SELECT last_number FROM participant_sequences WHERE id = 1))
                    WHERE id = NEW.id;
                END;
            SQL);

            DB::statement(<<<'SQL'
                CREATE TRIGGER trg_assign_participant_code_update
                AFTER UPDATE OF role, participant_code ON users
                WHEN NEW.role = 'peserta' AND (NEW.participant_code IS NULL OR NEW.participant_code = '')
                BEGIN
                    UPDATE participant_sequences SET last_number = last_number + 1 WHERE id = 1;
                    UPDATE users
                    SET participant_code = printf('%06d', (SELECT last_number FROM participant_sequences WHERE id = 1))
                    WHERE id = NEW.id;
                END;
            SQL);
        }

        // Backfill existing peserta accounts that predate the trigger.
        $existing = DB::table('users')
            ->where('role', 'peserta')
            ->whereNull('participant_code')
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($existing as $id) {
            DB::table('users')->where('id', $id)->update(['role' => 'peserta']);
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_assign_participant_code ON users');
            DB::statement('DROP FUNCTION IF EXISTS assign_participant_code()');
            DB::statement('DROP SEQUENCE IF EXISTS participant_code_seq');
        } elseif ($driver === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS trg_assign_participant_code_insert');
            DB::statement('DROP TRIGGER IF EXISTS trg_assign_participant_code_update');
            Schema::dropIfExists('participant_sequences');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['participant_code']);
            $table->dropColumn('participant_code');
        });
    }
};
