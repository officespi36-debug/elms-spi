<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AssignmentSeeder used to give every student a graded submission (88) that nobody handed in,
 * and put the C programming tasks on English courses. StudentDashboardSeeder gave quiz marks (92, 88)
 * for quizzes that have no questions. This finds exactly those rows.
 * It only lists them, unless --apply is given. Everything it changes can be put back.
 */
class RemoveDemoSubmissionsCommand extends Command
{
    protected $signature = 'assignments:remove-demo {--apply : Save the change} {--marks-only : Leave the misplaced C tasks as they are} {--rollback : Put everything back}';

    protected $description = 'List or remove the marks that the old seeders invented';

    private const BACKUP = 'demo_submission_backups';
    private const NOTES = 'ចម្លើយបន្ថែមសម្រាប់កិច្ចការនេះ។';
    private const FEEDBACK = 'ការរៀបចំបានល្អ។ សូមបន្ថែមការពន្យល់ និងឧទាហរណ៍បន្ថែមលើចំណុចសំខាន់ៗ។';
    private const C_TASKS = ['លំហាត់ Loop និង Array', 'សរសេរកម្មវិធីគណនា និង Pointer'];

    public function handle(): int
    {
        if ($this->option('rollback')) {
            return $this->rollback();
        }

        $seeded = DB::table('assignment_submissions')->where('notes', self::NOTES)->where('feedback', self::FEEDBACK)->get();
        // A file, a link, a teacher's message or another mark means a person worked on it.
        [$demo, $touched] = $seeded->partition(fn ($s) => empty($s->file_path) && empty($s->link_url)
            && empty($s->teacher_message) && $s->status === 'graded' && (float) $s->score === 88.0);

        $misplaced = $this->option('marks-only') ? collect() : DB::table('quizzes')->join('courses', 'courses.id', '=', 'quizzes.course_id')
            ->where('quizzes.type', 'assignment')->whereIn('quizzes.title', self::C_TASKS)
            ->where('courses.title', 'like', '%English%')
            ->where(fn ($q) => $q->where('quizzes.status', 'published')->orWhereNull('quizzes.status'))
            ->get(['quizzes.id', 'quizzes.status', 'quizzes.title', 'courses.title as course'])
            ->filter(fn ($quiz) => DB::table('assignment_submissions')->where('quiz_id', $quiz->id)
                ->whereNotIn('id', $demo->pluck('id'))->doesntExist());

        $this->info("Invented submissions: {$demo->count()} (of " . DB::table('assignment_submissions')->count() . ' in all), students: ' . $demo->pluck('user_id')->unique()->count());
        $this->table(['Task', 'Rows'], $demo->countBy('title')->map(fn ($n, $title) => [$title, $n])->values()->all());
        if ($touched->isNotEmpty()) {
            $this->warn('Left alone, a person may have worked on these: ' . $touched->pluck('id')->implode(', '));
        }
        $this->info('C tasks on English courses, to be hidden: ' . ($misplaced->map(fn ($q) => "{$q->id} {$q->title} ({$q->course})")->implode('; ') ?: 'none'));

        $attempts = DB::table('quiz_attempts')->get()->filter(fn ($a) => $this->isInvented($a))->values();
        $this->info("Invented quiz marks: {$attempts->count()} (of " . DB::table('quiz_attempts')->count() . ' in all), students: ' . $attempts->pluck('user_id')->unique()->count());

        if (!$this->option('apply')) {
            $this->comment('Nothing was changed. Save with: php artisan assignments:remove-demo --apply');

            return self::SUCCESS;
        }
        if ($demo->isEmpty() && $attempts->isEmpty() && $misplaced->isEmpty()) {
            return self::SUCCESS;
        }

        // Outside the transaction: MySQL commits when a table is created.
        if (!Schema::hasTable(self::BACKUP)) {
            Schema::create(self::BACKUP, function (Blueprint $table) {
                $table->id();
                $table->string('table_name', 64);
                $table->unsignedBigInteger('row_id');
                $table->longText('data');
                $table->timestamp('created_at')->nullable();
            });
        }

        DB::transaction(function () use ($demo, $misplaced, $attempts) {
            $keep = fn (string $table, object $row) => DB::table(self::BACKUP)->insert([
                'table_name' => $table, 'row_id' => $row->id, 'data' => json_encode($row, JSON_UNESCAPED_UNICODE), 'created_at' => now(),
            ]);
            foreach ($demo as $row) {
                $keep('assignment_submissions', $row);
                // Matching the mark and time leaves a row alone if a teacher has just changed it.
                $gone = DB::table('assignment_submissions')->where('id', $row->id)
                    ->where('score', $row->score)->where('updated_at', $row->updated_at)->delete();
                if ($gone !== 1) {
                    throw new \RuntimeException("Submission {$row->id} changed while this ran. Nothing was saved; run it again.");
                }
            }
            foreach ($attempts as $row) {
                $keep('quiz_attempts', $row);
                DB::table('quiz_attempts')->where('id', $row->id)->delete();
            }
            foreach ($misplaced as $quiz) {
                $keep('quizzes', $quiz);
                DB::table('quizzes')->where('id', $quiz->id)->update(['status' => 'draft']);
            }
        });
        $this->info('Saved. Undo with: php artisan assignments:remove-demo --rollback');

        return self::SUCCESS;
    }

    /** The seeder's own answer sheet: real answers are keyed by question number and never hold a score. */
    private function isInvented(object $attempt): bool
    {
        $answers = json_decode((string) $attempt->answers, true);
        $answers = is_string($answers) ? json_decode($answers, true) : $answers;

        return is_array($answers) && array_diff_key($answers, ['score' => 0]) == ['q1' => 'A', 'q2' => 'B', 'q3' => 'C']
            && (float) ($answers['score'] ?? -1) === (float) $attempt->score
            && DB::table('questions')->where('quiz_id', $attempt->quiz_id)->where('created_at', '<=', $attempt->submitted_at)->doesntExist();
    }

    private function rollback(): int
    {
        if (!Schema::hasTable(self::BACKUP)) {
            $this->info('Nothing to put back.');

            return self::SUCCESS;
        }

        $back = 0;
        $kept = 0;
        DB::transaction(function () use (&$back, &$kept) {
            foreach (DB::table(self::BACKUP)->orderBy('id')->get() as $saved) {
                $row = json_decode($saved->data, true);
                if ($saved->table_name === 'quizzes') {
                    DB::table('quizzes')->where('id', $row['id'])->where('status', 'draft')->update(['status' => $row['status']]);
                    $back++;
                } elseif ($saved->table_name === 'quiz_attempts') {
                    DB::table('quiz_attempts')->insert($row);
                    $back++;
                } elseif (DB::table('assignment_submissions')->where('user_id', $row['user_id'])->where('quiz_id', $row['quiz_id'])->exists()) {
                    // The student has handed in real work since then.
                    $kept++;
                } else {
                    DB::table('assignment_submissions')->insert($row);
                    $back++;
                }
                DB::table(self::BACKUP)->where('id', $saved->id)->delete();
            }
        });
        $this->info("Put back: {$back}. Real work kept instead: {$kept}.");

        return self::SUCCESS;
    }
}
