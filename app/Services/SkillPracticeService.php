<?php

namespace App\Services;

use App\Exceptions\SkillSqlError;
use App\Models\Major;
use App\Models\SkillAttempt;
use App\Models\SkillExercise;
use App\Models\SkillExerciseItem;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\SkillCatalogue;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Exercises, tries, hints, marking and history of Skill Practice. */
class SkillPracticeService
{
    /** After this many finished tries the answers are shown even without a pass. */
    public const ANSWERS_AFTER = 3;

    /** Each hint takes this share of the XP, at most half of it. */
    private const HINT_COST = 0.1;

    private const HISTORY = 100;

    public function __construct(private SkillSqlRunner $sql)
    {
    }

    // ---- Tables and catalogue

    public static function createSchema(): void
    {
        if (! Schema::hasTable('skill_attempts')) {
            (require database_path('migrations/2026_12_21_080000_create_skill_practice_tables.php'))->up();
        }
        $add = function (string $table, string $column, \Closure $columns) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, $columns);
            }
        };
        $add('skill_exercises', 'program', function (Blueprint $table) {
            $table->string('program', 10)->nullable()->index();
            $table->string('title_en')->nullable();
            $table->text('description_en')->nullable();
            $table->string('content_hash', 32)->nullable();
        });
        $add('skill_exercise_items', 'prompt_en', function (Blueprint $table) {
            $table->text('prompt_en')->nullable();
            $table->json('hints_json')->nullable();
            $table->text('explanation_en')->nullable();
        });
        $add('skill_attempts', 'results_json', function (Blueprint $table) {
            $table->json('hints_json')->nullable();
            $table->json('results_json')->nullable();
            $table->string('content_hash', 32)->nullable();
        });
    }

    /** Call before opening a transaction: changing a table would end the transaction in MySQL. */
    public static function ready(): void
    {
        $name = 'skill_practice_' . SkillCatalogue::version();
        if (! Cache::get("schema.{$name}")) {
            Cache::lock('skill_practice_setup', 60)->block(30, fn () => StoredFiles::ensure($name, fn () => false, function () {
                self::createSchema();
                self::saveCatalogue();
            }));
        }
    }

    /** Writes the exercises that are new or changed since they were last saved. */
    public static function saveCatalogue(): void
    {
        $majors = Major::query()->orderBy('id')->get(['id', 'code', 'name']);
        $saved = DB::table('skill_exercises')->pluck('content_hash', 'slug');
        $changed = [];
        foreach (SkillCatalogue::exercises() as $row) {
            $program = $row['exercise']['program'];
            $major = $majors->first(fn (Major $m) => in_array($m->code, SkillCatalogue::PROGRAMS[$program]['codes'], true))
                ?? $majors->first(fn (Major $m) => SkillCatalogue::programOf($m) === $program);
            // Without a major of this kind the school does not teach the program.
            if ($major && ($saved[$row['exercise']['slug']] ?? null) !== $row['exercise']['content_hash']) {
                $changed[$row['exercise']['slug']] = ['exercise' => $row['exercise'] + ['major_id' => $major->id], 'items' => $row['items']];
            }
        }
        if ($changed === []) {
            return;
        }

        DB::transaction(function () use ($changed) {
            $exercises = array_column($changed, 'exercise');
            SkillExercise::query()->upsert(array_values($exercises), ['slug'], array_diff(array_keys(reset($exercises)), ['slug']));
            $ids = DB::table('skill_exercises')->whereIn('slug', array_keys($changed))->pluck('id', 'slug');
            DB::table('skill_exercise_items')->whereIn('exercise_id', $ids)->delete();
            $now = now();
            $items = [];
            foreach ($changed as $slug => $row) {
                foreach ($row['items'] as $item) {
                    $items[] = array_map(fn ($value) => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value, $item)
                        + ['exercise_id' => $ids[$slug], 'created_at' => $now, 'updated_at' => $now];
                }
            }
            DB::table('skill_exercise_items')->insert($items);
        });
    }

    // ---- Catalogue page

    public function catalogue(User $student): array
    {
        self::ready();
        $exercises = $this->published();
        $counts = $this->questionCounts();
        $attempts = $this->attemptsOf($student);
        $mine = $attempts->groupBy('exercise_id');
        $finished = $attempts->where('status', 'completed');

        // A student with a program practises that program; the history keeps everything.
        $own = SkillCatalogue::programOf($student->major);
        $own = $exercises->contains('program', $own) ? $own : null;
        $rows = $exercises->when($own, fn ($all) => $all->where('program', $own)->values())->map(function (SkillExercise $exercise) use ($mine, $counts) {
            $tries = $mine->get($exercise->id, collect());
            $done = $tries->where('status', 'completed');

            return $this->head($exercise) + [
                'questions' => $counts[$exercise->id] ?? 0,
                'tries' => $done->count(),
                'best' => $done->isEmpty() ? null : (int) round((float) $done->max('percent')),
                'passed' => $done->contains(fn (SkillAttempt $a) => $a->percent >= $exercise->passing_percent),
                'open' => $tries->contains(fn (SkillAttempt $a) => $a->status === 'in_progress' && $a->started),
                'last_at' => $tries->max('updated_at')?->toIso8601String(),
            ];
        });
        $byId = $exercises->keyBy('id');

        return [
            'programs' => collect(SkillCatalogue::PROGRAMS)
                ->map(fn (array $program, string $key) => ['key' => $key, 'name' => $program['name'], 'name_kh' => $program['name_kh']])
                ->filter(fn (array $program) => $rows->contains('program', $program['key']))->values(),
            'mine' => SkillCatalogue::programOf($student->major),
            'exercises' => $rows->values(),
            'history' => $this->history($finished->whereIn('exercise_id', $byId->keys()), $byId)->take(self::HISTORY)->values(),
            'summary' => [
                'passed' => $rows->where('passed', true)->count(),
                'total' => $rows->count(),
                'xp' => (int) $finished->sum('xp_earned'),
                'streak' => self::streak($finished),
                'average' => ($tried = $rows->whereNotNull('best'))->isEmpty() ? null : (int) round($tried->avg('best')),
            ],
        ];
    }

    /** The short card on the Dashboard. */
    public function card(User $student): array
    {
        self::ready();
        $major = $student->major;
        $exercises = $this->published()->where('program', SkillCatalogue::programOf($major))->values();
        $attempts = $exercises->isEmpty() ? collect() : $this->attemptsOf($student);
        $mine = $attempts->whereIn('exercise_id', $exercises->modelKeys());
        $passing = $exercises->pluck('passing_percent', 'id');
        $passed = $mine->filter(fn (SkillAttempt $a) => $a->status === 'completed' && $a->percent >= $passing[$a->exercise_id])->pluck('exercise_id')->unique();
        $open = $mine->filter(fn (SkillAttempt $a) => $a->status === 'in_progress' && $a->started)->pluck('exercise_id');
        $next = $exercises->whereIn('id', $open)->first() ?? $exercises->whereNotIn('id', $passed)->first();

        return [
            'majorCode' => $major?->code ?: '',
            'majorName' => $major?->name_kh ?: ($major?->name ?: ''),
            'majorNameEn' => $major?->name ?: '',
            'majorNameKh' => $major?->name_kh ?: ($major?->name ?: ''),
            'remaining' => $exercises->count() - $passed->count(),
            'total' => $exercises->count(),
            'streak' => self::streak($attempts->where('status', 'completed')),
            'newCount' => $exercises->where('created_at', '>=', now()->subDays(7))->whereNotIn('id', $mine->pluck('exercise_id'))->count(),
            'href' => $next ? "/student/skill-practice/{$next->slug}" : '/student/skill-practice',
        ];
    }

    // ---- One exercise

    public function exercise(User $student, SkillExercise $exercise, ?int $reviewId): array
    {
        $items = $exercise->items;
        $attempts = $exercise->attempts()->where('student_id', $student->id)->orderByDesc('id')->get();
        $open = $attempts->firstWhere('status', 'in_progress');
        $finished = $attempts->where('status', 'completed');
        $review = $reviewId ? $finished->firstWhere('id', $reviewId) : null;
        $next = $this->published()->where('program', $exercise->program)->values();
        $at = $next->search(fn (SkillExercise $row) => $row->id === $exercise->id);

        return [
            'exercise' => $this->head($exercise) + ['passing' => $exercise->passing_percent, 'questions' => $items->count()],
            'items' => $items->map(fn (SkillExerciseItem $item) => [
                'no' => $item->item_order,
                'prompt' => ['km' => $item->prompt, 'en' => $item->prompt_en],
                'points' => $item->points,
                'hints' => count($item->hints_json ?? []),
            ] + $item->payload_json)->values(),
            'attempt' => $open ? [
                'id' => $open->id,
                'answers' => (object) ($open->answers_json ?? []),
                'hints' => (object) $this->shownHints($open, $items),
                'seconds' => (int) $open->time_spent_seconds,
            ] : null,
            'history' => $this->history($finished, collect([$exercise->id => $exercise]))->values(),
            'review' => $review ? $this->review($review, $exercise, $finished) : null,
            'next' => $at !== false && $next->count() > 1 ? $this->head($next[($at + 1) % $next->count()]) : null,
            'answersAfter' => self::ANSWERS_AFTER,
        ];
    }

    /** Keeps the answers of the try that is open, or opens one. */
    public function save(User $student, SkillExercise $exercise, array $answers, int $seconds): SkillAttempt
    {
        return $this->withOpenAttempt($student, $exercise, function (SkillAttempt $attempt) use ($exercise, $answers, $seconds) {
            $attempt->update(['answers_json' => $this->clean($answers, $exercise->items), 'time_spent_seconds' => $this->seconds($attempt, $seconds)]);
        }, $seconds);
    }

    /** Shows one more hint of a question and remembers that it was used. */
    public function hint(User $student, SkillExercise $exercise, int $no, int $seconds): array
    {
        $item = $exercise->items->firstWhere('item_order', $no) ?? abort(404);
        $attempt = $this->withOpenAttempt($student, $exercise, function (SkillAttempt $attempt) use ($item, $no) {
            $used = $attempt->hints_json ?? [];
            $used[$no] = min(count($item->hints_json ?? []), ($used[$no] ?? 0) + 1);
            $attempt->update(['hints_json' => $used, 'hints_used' => array_sum($used)]);
        }, $seconds);

        return ['attempt' => $attempt->id, 'hints' => $this->shownHints($attempt, $exercise->items)[$no] ?? []];
    }

    /** Tries one answer without ending the attempt. */
    public function check(SkillExercise $exercise, int $no, mixed $answer): array
    {
        $item = $exercise->items->firstWhere('item_order', $no) ?? abort(404);
        $kind = $item->payload_json['kind'];
        abort_unless(in_array($kind, ['sql', 'program'], true), 422);
        if ($kind === 'program') {
            return ['tests' => $this->tests($item, $answer)];
        }

        try {
            $tables = $item->payload_json['tables'];
            $result = $this->sql->run(is_string($answer) ? $answer : '', $tables);

            return $result + ['difference' => $this->sql->difference($result, $tables, $item->answer_json['sql'], $item->answer_json['ordered'])];
        } catch (SkillSqlError $e) {
            return ['error' => $e->reason, 'detail' => $e->detail];
        }
    }

    /** A query one part at a time, for the simulator. */
    public function steps(SkillExercise $exercise, int $no, string $query): array
    {
        $item = $exercise->items->firstWhere('item_order', $no) ?? abort(404);
        abort_unless($item->payload_json['kind'] === 'sql', 422);
        try {
            return ['steps' => $this->sql->steps($query, $item->payload_json['tables'])];
        } catch (SkillSqlError $e) {
            return ['error' => $e->reason, 'detail' => $e->detail];
        }
    }

    /** Marks the answers and ends the attempt. Sending the same attempt again gives the same result. */
    public function submit(User $student, SkillExercise $exercise, ?int $attemptId, array $answers, int $seconds): array
    {
        $items = $exercise->items;
        $answers = $this->clean($answers, $items);
        $sent = $attemptId ? $exercise->attempts()->where('student_id', $student->id)->find($attemptId) : null;
        if ($sent?->status !== 'completed') {
            abort_if($answers === [], 422);
            $results = [];
            $score = 0;
            foreach ($items as $item) {
                $part = $this->mark($item, $answers[$item->item_order] ?? null);
                $results[$item->item_order] = round($part, 4);
                $score += $item->points * $part;
            }
            $max = (int) $items->sum('points');
            $percent = $max ? round($score / $max * 100, 2) : 0;

            $sent = $this->withOpenAttempt($student, $exercise, function (SkillAttempt $attempt) use ($exercise, $answers, $results, $score, $max, $percent, $seconds) {
                $worth = (int) round($exercise->xp_reward * $percent / 100 * (1 - min(0.5, self::HINT_COST * $attempt->hints_used)));
                // A later try earns only what it adds, so repeating an exercise does not collect XP.
                $before = (int) SkillAttempt::query()->where('student_id', $attempt->student_id)->where('exercise_id', $exercise->id)->sum('xp_earned');
                $attempt->update([
                    'status' => 'completed',
                    'answers_json' => $answers,
                    'results_json' => $results,
                    'content_hash' => $exercise->content_hash,
                    'score' => (int) round($score),
                    'max_score' => $max,
                    'percent' => $percent,
                    'xp_earned' => max(0, $worth - $before),
                    'time_spent_seconds' => $this->seconds($attempt, $seconds),
                    'completed_at' => now(),
                ]);
            }, $seconds);
        }

        $finished = $exercise->attempts()->where('student_id', $student->id)->where('status', 'completed')->orderByDesc('id')->get();

        return [
            'review' => $this->review($sent, $exercise, $finished),
            'history' => $this->history($finished, collect([$exercise->id => $exercise]))->values(),
        ];
    }

    // ---- Marking

    /** How much of a question is right, from 0 to 1. */
    private function mark(SkillExerciseItem $item, mixed $answer): float
    {
        $right = $item->answer_json;

        return match ($item->payload_json['kind']) {
            'choice' => $answer === $right['value'] ? 1 : 0,
            'text' => is_string($answer) && in_array(self::plain($answer), array_map(self::plain(...), $right['accepted']), true) ? 1 : 0,
            'match' => is_array($answer) ? count(array_intersect_assoc($right['pairs'], $answer)) / count($right['pairs']) : 0,
            'order' => is_array($answer) ? count(array_intersect_assoc($right['order'], $answer)) / count($right['order']) : 0,
            'sql' => is_string($answer) && array_key_exists('difference', $result = $this->check($item->exercise, $item->item_order, $answer)) && $result['difference'] === null ? 1 : 0,
            'program' => ($tests = $this->tests($item, $answer)) ? count(array_filter($tests)) / count($tests) : 0,
        };
    }

    /** The program runs in the student's browser; what it printed for each input is compared here. @return list<bool> */
    private function tests(SkillExerciseItem $item, mixed $answer): array
    {
        $plain = fn (mixed $text) => rtrim((string) preg_replace('/[ \t]+$/m', '', str_replace("\r\n", "\n", is_string($text) ? $text : '')));
        $outputs = is_array($answer) && is_array($answer['outputs'] ?? null) ? $answer['outputs'] : [];

        return array_map(fn (string $right, int $at) => $plain($outputs[$at] ?? '') === $plain($right), $item->answer_json['outputs'], array_keys($item->answer_json['outputs']));
    }

    /** Small and capital letters, extra spaces, curly quotes, Khmer digits and a final full stop do not matter. */
    private static function plain(string $text): string
    {
        $text = strtr($text, ['’' => "'", '‘' => "'", "\u{200B}" => '', '០' => '0', '១' => '1', '២' => '2', '៣' => '3', '៤' => '4', '៥' => '5', '៦' => '6', '៧' => '7', '៨' => '8', '៩' => '9']);

        return rtrim((string) preg_replace('/\s+/u', ' ', mb_strtolower(trim($text))), ' .។');
    }

    /** Only answers to questions of this exercise, in the shape the question needs. */
    private function clean(array $answers, Collection $items): array
    {
        $clean = [];
        foreach ($items as $item) {
            $answer = $answers[$item->item_order] ?? null;
            $kind = $item->payload_json['kind'];
            $texts = fn (mixed $values) => array_map(fn (string $text) => mb_substr($text, 0, 20000), array_filter(is_array($values) ? array_slice($values, 0, 20, true) : [], 'is_string'));
            $kept = match ($kind) {
                'match', 'order' => $texts($answer),
                'program' => is_array($answer) && is_string($answer['code'] ?? null)
                    ? ['code' => mb_substr($answer['code'], 0, 20000), 'outputs' => array_values($texts($answer['outputs'] ?? []))] : null,
                default => is_string($answer) ? mb_substr($answer, 0, 8000) : null,
            };
            if ($kept !== null && $kept !== [] && (! is_string($kept) || trim($kept) !== '')) {
                $clean[$item->item_order] = $kept;
            }
        }

        return $clean;
    }

    // ---- What the pages show

    private function head(SkillExercise $exercise): array
    {
        return [
            'slug' => $exercise->slug,
            'program' => $exercise->program,
            'title' => ['km' => $exercise->title, 'en' => $exercise->title_en],
            'about' => ['km' => $exercise->description, 'en' => $exercise->description_en],
            'level' => $exercise->difficulty,
            'minutes' => $exercise->estimated_minutes,
            'xp' => $exercise->xp_reward,
        ];
    }

    /** Finished tries, newest first, each with its number for that exercise. */
    private function history(Collection $finished, Collection $exercises): Collection
    {
        $numbers = [];

        return $finished->sortBy('id')->map(function (SkillAttempt $attempt) use (&$numbers, $exercises) {
            $exercise = $exercises[$attempt->exercise_id];

            return [
                'id' => $attempt->id,
                'number' => $numbers[$attempt->exercise_id] = ($numbers[$attempt->exercise_id] ?? 0) + 1,
                'slug' => $exercise->slug,
                'title' => ['km' => $exercise->title, 'en' => $exercise->title_en],
                'program' => $exercise->program,
                'level' => $exercise->difficulty,
                'percent' => (int) round((float) $attempt->percent),
                'passed' => $attempt->percent >= $exercise->passing_percent,
                'xp' => (int) $attempt->xp_earned,
                'hints' => (int) $attempt->hints_used,
                'seconds' => (int) $attempt->time_spent_seconds,
                'at' => $attempt->completed_at?->toIso8601String(),
            ];
        })->reverse();
    }

    /** One finished try with the feedback for each question. */
    private function review(SkillAttempt $attempt, SkillExercise $exercise, Collection $finished): array
    {
        $row = $this->history($finished, collect([$exercise->id => $exercise]))->firstWhere('id', $attempt->id);
        // Answers belong to the questions as they were; after a change only the score is still true.
        $same = $attempt->results_json !== null && $attempt->content_hash === $exercise->content_hash;
        $answersShown = $finished->contains(fn (SkillAttempt $a) => $a->percent >= $exercise->passing_percent) || $finished->count() >= self::ANSWERS_AFTER;

        return $row + [
            'answersShown' => $answersShown,
            'items' => $same ? $exercise->items->map(function (SkillExerciseItem $item) use ($attempt, $answersShown) {
                $part = (float) ($attempt->results_json[$item->item_order] ?? 0);
                $open = $part >= 1 || $answersShown;

                return [
                    'no' => $item->item_order,
                    'part' => $part,
                    'answer' => $attempt->answers_json[$item->item_order] ?? null,
                    'right' => $answersShown ? $this->rightAnswer($item) : null,
                    'why' => $open ? ['km' => $item->explanation_text, 'en' => $item->explanation_en] : null,
                    'hint' => $open ? null : ($item->hints_json[0] ?? null),
                ];
            })->values() : null,
        ];
    }

    private function rightAnswer(SkillExerciseItem $item): mixed
    {
        $answer = $item->answer_json;

        return $answer['value'] ?? $answer['accepted'][0] ?? $answer['pairs'] ?? $answer['order'] ?? $answer['sql'] ?? $answer['code'] ?? null;
    }

    /** @return array<int, list<array>> the hints already asked for, by question */
    private function shownHints(SkillAttempt $attempt, Collection $items): array
    {
        $shown = [];
        foreach ($attempt->hints_json ?? [] as $no => $count) {
            $shown[$no] = array_slice($items->firstWhere('item_order', $no)?->hints_json ?? [], 0, $count);
        }

        return $shown;
    }

    /** Days in a row with a finished exercise, in Cambodia time, up to today or yesterday. */
    private static function streak(Collection $finished): int
    {
        $days = $finished->map(fn (SkillAttempt $a) => LocalTime::fromUtc($a->completed_at)?->toDateString())->filter()->flip();
        $day = now(LocalTime::TIMEZONE);
        if (! $days->has($day->toDateString())) {
            $day = $day->subDay();
        }
        for ($count = 0; $days->has($day->toDateString()); $count++) {
            $day = $day->subDay();
        }

        return $count;
    }

    // ---- Rows

    /** @return Collection<int, SkillExercise> easy ones first */
    private function published(): Collection
    {
        $levels = ['easy' => 0, 'medium' => 1, 'hard' => 2];

        return SkillExercise::query()->whereNotNull('program')->where('is_published', true)->orderBy('id')->get()
            ->sortBy(fn (SkillExercise $e) => $levels[$e->difficulty] ?? 3)->values();
    }

    private function questionCounts(): Collection
    {
        return SkillExerciseItem::query()->groupBy('exercise_id')->selectRaw('exercise_id, COUNT(*) AS total')->pluck('total', 'exercise_id');
    }

    /** Without the answers, which can be long. `started` tells a try with work in it from one that was only opened. */
    private function attemptsOf(User $student): Collection
    {
        return SkillAttempt::query()->where('student_id', $student->id)->orderByDesc('id')
            ->get(['id', 'exercise_id', 'status', 'percent', 'xp_earned', 'hints_used', 'time_spent_seconds', 'completed_at', 'updated_at',
                DB::raw("((answers_json IS NOT NULL AND LENGTH(CAST(answers_json AS CHAR(10))) > 2) OR hints_used > 0) AS started")]);
    }

    /** One open try per student and exercise, also when two requests arrive together. */
    private function withOpenAttempt(User $student, SkillExercise $exercise, \Closure $change, int $seconds): SkillAttempt
    {
        return DB::transaction(function () use ($student, $exercise, $change, $seconds) {
            User::query()->whereKey($student->id)->lockForUpdate()->value('id');
            $attempt = $exercise->attempts()->where('student_id', $student->id)->where('status', 'in_progress')->orderByDesc('id')->first()
                ?? $exercise->attempts()->create([
                    'student_id' => $student->id,
                    'status' => 'in_progress',
                    'started_at' => now()->subSeconds(min(3600, max(0, $seconds))),
                ]);
            $change($attempt);

            return $attempt;
        });
    }

    /** The page counts the time; it can never be more than the time since the try began. */
    private function seconds(SkillAttempt $attempt, int $seconds): int
    {
        $passed = $attempt->started_at ? (int) abs(now()->diffInSeconds($attempt->started_at)) + 5 : 0;

        return max((int) $attempt->time_spent_seconds, min(max(0, $seconds), $passed));
    }
}
