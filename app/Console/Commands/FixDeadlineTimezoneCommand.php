<?php

namespace App\Console\Commands;

use App\Support\LocalTime;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time repair for rows saved before deadlines and class times were stored in UTC.
 * Their Cambodia wall-clock time sits in the column as if it were UTC, 7 hours late.
 *
 * Lists the rows and changes nothing unless --apply is given. Every changed row is first
 * copied to a backup table, so a second run skips it and --rollback can restore it.
 */
class FixDeadlineTimezoneCommand extends Command
{
    private const BACKUP = 'deadline_timezone_backups';

    private const COLUMNS = [
        'deadlines' => ['due_at'],
        'teacher_schedules' => ['start_at', 'end_at'],
    ];

    protected $signature = 'deadlines:fix-timezone
        {--before= : When the new code went live, in Cambodia time ("2026-12-18 10:30"). Later rows are already correct}
        {--deadline=* : Also fix this deadline id, after checking it by hand}
        {--schedule=* : Also fix this schedule id, after checking it by hand}
        {--apply : Write the changes}
        {--rollback : Restore the rows changed by --apply}';

    protected $description = 'Move deadlines and class times saved as Cambodia time to UTC (lists only, unless --apply)';

    public function handle(): int
    {
        if ($this->option('rollback')) {
            return $this->rollback();
        }
        if ($this->option('apply') && !$this->option('before')) {
            $this->error('--apply needs --before, so rows saved by the new code are not moved twice.');

            return self::FAILURE;
        }

        $before = $this->option('before')
            ? LocalTime::toUtc($this->option('before'), '')->format('Y-m-d H:i:s')
            : now()->format('Y-m-d H:i:s');

        $fixes = [];
        $lines = [];
        foreach (self::COLUMNS as $table => $columns) {
            $done = Schema::hasTable(self::BACKUP)
                ? DB::table(self::BACKUP)->where('table_name', $table)->pluck('row_id')->all()
                : [];
            $checked = $this->option($table === 'deadlines' ? 'deadline' : 'schedule');

            foreach (DB::table($table)->where('created_at', '<', $before)->whereNotIn('id', $done)->orderBy('id')->get() as $row) {
                $zone = $row->timezone ?? LocalTime::TIMEZONE;
                $old = $new = [];
                foreach ($columns as $column) {
                    $old[$column] = $row->$column;
                    $new[$column] = LocalTime::toUtc($row->$column, '', $zone)->format('Y-m-d H:i:s');
                }

                $action = in_array((string) $row->id, $checked, true) ? 'fix (checked)' : $this->decide($table, $row, $zone);
                if (str_starts_with($action, 'fix')) {
                    $fixes[] = [$table, $row->id, $old, $new];
                }
                $first = $columns[0];
                $lines[] = [$table, $row->id, mb_strimwidth($row->title, 0, 32, '…'), $this->shown($old[$first]), str_starts_with($action, 'skip') ? '' : $this->shown($new[$first]), $action];
            }
        }

        $this->table(['Table', 'ID', 'Title', 'Students see now', 'After fix', 'Action'], $lines);
        $this->info(count($fixes) . ' to fix, ' . (count($lines) - count($fixes)) . ' left alone.');

        if (!$this->option('apply')) {
            $this->comment('Nothing was changed. Add --apply and --before to write.');

            return self::SUCCESS;
        }

        $this->createBackupTable();
        DB::transaction(function () use ($fixes) {
            foreach ($fixes as [$table, $id, $old, $new]) {
                DB::table(self::BACKUP)->insert([
                    'table_name' => $table,
                    'row_id' => $id,
                    'old_values' => json_encode($old),
                    'new_values' => json_encode($new),
                    'created_at' => now(),
                ]);
                // Matching the old value leaves a row alone if a teacher has just changed it.
                if (DB::table($table)->where('id', $id)->where($old)->update($new) !== 1) {
                    throw new \RuntimeException("{$table} {$id} changed while this ran. Nothing was saved; run it again.");
                }
            }
        });
        $this->info('Saved. Undo with: php artisan deadlines:fix-timezone --rollback');

        return self::SUCCESS;
    }

    private function decide(string $table, object $row, string $zone): string
    {
        if ($zone === 'UTC') {
            return 'skip: typed as UTC';
        }
        // Only AssignmentSeeder sets linked_id. It rewrites its rows on every deploy, at 16:59 UTC
        // with the new code, so one still at 23:59 is a leftover.
        if ($table === 'deadlines' && $row->linked_id !== null) {
            return str_ends_with($row->due_at, '23:59:00') ? 'fix (seeded)' : 'skip: seeded, already correct';
        }
        // The old edit form showed 06:59 for 23:59, so saving it could change the time itself.
        if ($row->updated_at !== $row->created_at) {
            return 'CHECK: edited or extended, ask the teacher';
        }

        return 'fix';
    }

    private function shown(string $utc): string
    {
        return LocalTime::fromUtc(new \DateTime($utc, new \DateTimeZone('UTC')))->format('Y-m-d H:i');
    }

    private function createBackupTable(): void
    {
        if (Schema::hasTable(self::BACKUP)) {
            return;
        }
        Schema::create(self::BACKUP, function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 64);
            $table->unsignedBigInteger('row_id');
            $table->text('old_values');
            $table->text('new_values');
            $table->timestamp('created_at')->nullable();
            $table->unique(['table_name', 'row_id']);
        });
    }

    private function rollback(): int
    {
        if (!Schema::hasTable(self::BACKUP)) {
            $this->info('Nothing to roll back.');

            return self::SUCCESS;
        }

        DB::transaction(function () {
            $restored = $skipped = 0;
            foreach (DB::table(self::BACKUP)->orderBy('id')->get() as $backup) {
                $ok = DB::table($backup->table_name)
                    ->where('id', $backup->row_id)
                    ->where(json_decode($backup->new_values, true))
                    ->update(json_decode($backup->old_values, true));
                $ok ? $restored++ : $skipped++;
                DB::table(self::BACKUP)->where('id', $backup->id)->delete();
            }
            $this->info("{$restored} restored, {$skipped} left alone because they were changed or deleted since.");
        });

        return self::SUCCESS;
    }
}
