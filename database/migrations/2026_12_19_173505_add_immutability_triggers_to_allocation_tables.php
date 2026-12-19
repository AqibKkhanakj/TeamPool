<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = [
        'allocation_runs',
        'allocation_lines',
    ];

    /**
     * @var list<string>
     */
    private array $events = [
        'update',
        'delete',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        foreach ($this->tables as $table) {
            foreach ($this->events as $event) {
                DB::unprepared($this->createStatement($table, $event, $sqlite));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->dropStatements() as $statement) {
            DB::unprepared($statement);
        }
    }

    /**
     * @return literal-string
     */
    private function createStatement(string $table, string $event, bool $sqlite): string
    {
        return match ([$table, $event, $sqlite]) {
            ['allocation_runs', 'update', true] => <<<'SQL'
                CREATE TRIGGER allocation_runs_prevent_update
                BEFORE UPDATE ON allocation_runs
                BEGIN
                    SELECT RAISE(ABORT, 'Allocation records are immutable.');
                END;
            SQL,
            ['allocation_runs', 'delete', true] => <<<'SQL'
                CREATE TRIGGER allocation_runs_prevent_delete
                BEFORE DELETE ON allocation_runs
                BEGIN
                    SELECT RAISE(ABORT, 'Allocation records are immutable.');
                END;
            SQL,
            ['allocation_lines', 'update', true] => <<<'SQL'
                CREATE TRIGGER allocation_lines_prevent_update
                BEFORE UPDATE ON allocation_lines
                BEGIN
                    SELECT RAISE(ABORT, 'Allocation records are immutable.');
                END;
            SQL,
            ['allocation_lines', 'delete', true] => <<<'SQL'
                CREATE TRIGGER allocation_lines_prevent_delete
                BEFORE DELETE ON allocation_lines
                BEGIN
                    SELECT RAISE(ABORT, 'Allocation records are immutable.');
                END;
            SQL,
            ['allocation_runs', 'update', false] => <<<'SQL'
                CREATE TRIGGER allocation_runs_prevent_update
                BEFORE UPDATE ON allocation_runs
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation records are immutable.';
            SQL,
            ['allocation_runs', 'delete', false] => <<<'SQL'
                CREATE TRIGGER allocation_runs_prevent_delete
                BEFORE DELETE ON allocation_runs
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation records are immutable.';
            SQL,
            ['allocation_lines', 'update', false] => <<<'SQL'
                CREATE TRIGGER allocation_lines_prevent_update
                BEFORE UPDATE ON allocation_lines
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation records are immutable.';
            SQL,
            ['allocation_lines', 'delete', false] => <<<'SQL'
                CREATE TRIGGER allocation_lines_prevent_delete
                BEFORE DELETE ON allocation_lines
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation records are immutable.';
            SQL,
            default => throw new InvalidArgumentException('Unsupported allocation immutability trigger.'),
        };
    }

    /**
     * @return list<literal-string>
     */
    private function dropStatements(): array
    {
        return [
            'DROP TRIGGER IF EXISTS allocation_runs_prevent_update',
            'DROP TRIGGER IF EXISTS allocation_runs_prevent_delete',
            'DROP TRIGGER IF EXISTS allocation_lines_prevent_update',
            'DROP TRIGGER IF EXISTS allocation_lines_prevent_delete',
        ];
    }
};
