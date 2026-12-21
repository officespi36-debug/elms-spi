<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Major;
use App\Models\SkillAttempt;
use App\Models\SkillExercise;
use App\Models\SkillExerciseItem;
use App\Models\StudentSkillStat;
use App\Services\SkillSqlRunner;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SkillPracticeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $majors = Major::query()
            ->where('is_active', true)
            ->whereIn('code', ['IT', 'SW', 'AG', 'Eng', 'TUM'])
            ->orderBy('sort_order')
            ->get();

        $studentMajorCode = $user->major?->code ?: 'IT';
        $selectedCode = (string) $request->query('major', '');
        if (!$majors->contains('code', $selectedCode)) {
            $selectedCode = $majors->contains('code', $studentMajorCode) ? $studentMajorCode : (string) $majors->first()?->code;
        }
        $selectedMajor = $majors->firstWhere('code', $selectedCode);

        $difficulty = (string) $request->query('difficulty', 'all');
        if (!in_array($difficulty, ['all', 'easy', 'medium', 'hard'], true)) {
            $difficulty = 'all';
        }
        $status = (string) $request->query('status', 'all');
        if (!in_array($status, ['all', 'not_started', 'in_progress', 'completed'], true)) {
            $status = 'all';
        }
        $search = trim((string) $request->query('search', ''));

        $exerciseQuery = SkillExercise::query()
            ->where('is_published', true)
            ->when($selectedMajor, fn ($query) => $query->where('major_id', $selectedMajor->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($difficulty !== 'all', fn ($query) => $query->where('difficulty', $difficulty))
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%' . mb_strtolower($search) . '%';
                $query->where(function ($nested) use ($needle) {
                    $nested->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$needle]);
                });
            });

        $exerciseIds = (clone $exerciseQuery)->pluck('id');
        $latestAttempts = SkillAttempt::query()
            ->where('student_id', $user->id)
            ->whereIn('exercise_id', $exerciseIds)
            ->orderByDesc('id')
            ->get()
            ->unique('exercise_id')
            ->keyBy('exercise_id');

        $exercises = $exerciseQuery->orderByDesc('id')->get()->map(function (SkillExercise $exercise) use ($latestAttempts) {
            $attempt = $latestAttempts->get($exercise->id);
            $exerciseStatus = $attempt?->status === 'completed'
                ? 'completed'
                : ($attempt ? 'in_progress' : 'not_started');

            return [
                'id' => $exercise->id,
                'slug' => $exercise->slug,
                'title' => $exercise->title,
                'description' => $exercise->description,
                'type' => $exercise->exercise_type,
                'difficulty' => $exercise->difficulty,
                'minutes' => $exercise->estimated_minutes,
                'xp' => $exercise->xp_reward,
                'status' => $exerciseStatus,
                'score' => $attempt?->status === 'completed' ? (float) $attempt->percent : null,
            ];
        })->filter(fn (array $exercise) => $status === 'all' || $exercise['status'] === $status)->values();

        $majorCards = $majors->map(function (Major $major) use ($user) {
            $exerciseIds = SkillExercise::query()
                ->where('major_id', $major->id)
                ->where('is_published', true)
                ->pluck('id');
            $completed = SkillAttempt::query()
                ->where('student_id', $user->id)
                ->whereIn('exercise_id', $exerciseIds)
                ->where('status', 'completed')
                ->distinct('exercise_id')
                ->count('exercise_id');
            $total = $exerciseIds->count();

            return [
                'id' => $major->id,
                'code' => $major->code,
                'name' => $major->name_kh ?: $major->name,
                'nameEn' => $major->name,
                'nameKh' => $major->name_kh ?: $major->name,
                'icon' => $major->icon ?: 'book-open',
                'color' => $major->color ?: '#3b82f6',
                'progress' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                'total' => $total,
                'completed' => $completed,
            ];
        });

        $completedAttempts = SkillAttempt::query()
            ->where('student_id', $user->id)
            ->where('status', 'completed');
        $completedCount = (int) (clone $completedAttempts)->distinct('exercise_id')->count('exercise_id');
        $average = (float) (clone $completedAttempts)->avg('percent');
        $xp = (int) (clone $completedAttempts)->sum('xp_earned');
        $totalExercises = SkillExercise::query()->where('is_published', true)->count();

        $latestStat = StudentSkillStat::query()
            ->where('student_id', $user->id)
            ->orderByDesc('last_practiced_at')
            ->first();
        $lastPractice = $latestStat?->last_practiced_at;
        $streak = $lastPractice && $lastPractice->greaterThanOrEqualTo(now()->subDay()->startOfDay())
            ? (int) $latestStat->current_streak_days
            : 0;

        $resultSummary = $this->resultSummary($user->id);
        $results = SkillAttempt::query()
            ->where('student_id', $user->id)
            ->where('status', 'completed')
            ->with(['exercise:id,major_id,title,difficulty,passing_percent', 'exercise.major:id,code,name,name_kh'])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (SkillAttempt $attempt) => [
                'id' => $attempt->id,
                'title' => $attempt->exercise?->title ?? 'លំហាត់ដែលបានលុប',
                'major' => $attempt->exercise?->major?->code ?? '',
                'difficulty' => $attempt->exercise?->difficulty ?? 'easy',
                'score' => (float) $attempt->percent,
                'passed' => $attempt->exercise && (float) $attempt->percent >= (float) $attempt->exercise->passing_percent,
                'xp' => (int) $attempt->xp_earned,
                'completedAt' => $attempt->completed_at?->format('Y-m-d H:i'),
            ]);

        return Inertia::render('Student/SkillPractice/Index', [
            'majors' => $majorCards,
            'studentMajorCode' => $studentMajorCode,
            'selectedMajorCode' => $selectedMajor?->code,
            'exercises' => $exercises,
            'results' => $results,
            'activeTab' => $request->query('tab') === 'results' ? 'results' : 'practice',
            'summary' => [
                'completed' => $completedCount,
                'total' => $totalExercises,
                'average' => round($average, 1),
                'xp' => $xp,
                'streak' => $streak,
            ],
            'resultSummary' => $resultSummary,
            'filters' => [
                'search' => $search,
                'difficulty' => $difficulty,
                'status' => $status,
            ],
        ]);
    }

    public function show(Request $request, SkillExercise $exercise)
    {
        $attempt = DB::transaction(function () use ($request, $exercise) {
            $lockedExercise = SkillExercise::query()
                ->whereKey($exercise->id)
                ->where('is_published', true)
                ->lockForUpdate()
                ->firstOrFail();

            $attempt = SkillAttempt::query()
                ->where('student_id', $request->user()->id)
                ->where('exercise_id', $lockedExercise->id)
                ->where('status', 'in_progress')
                ->orderByDesc('id')
                ->first();

            return $attempt ?: SkillAttempt::query()->create([
                'student_id' => $request->user()->id,
                'exercise_id' => $lockedExercise->id,
                'status' => 'in_progress',
                'answers_json' => [],
                'started_at' => now(),
            ]);
        });

        $exercise->load(['major:id,code,name,name_kh', 'items']);

        return Inertia::render('Student/SkillPractice/Player', [
            'exercise' => [
                'id' => $exercise->id,
                'slug' => $exercise->slug,
                'title' => $exercise->title,
                'description' => $exercise->description,
                'type' => $exercise->exercise_type,
                'difficulty' => $exercise->difficulty,
                'minutes' => $exercise->estimated_minutes,
                'xp' => $exercise->xp_reward,
                'passingPercent' => $exercise->passing_percent,
                'major' => [
                    'code' => $exercise->major->code,
                    'name' => $exercise->major->name_kh ?: $exercise->major->name,
                ],
            ],
            'items' => $exercise->items->map(function ($item) {
                $payload = $item->payload_json ?: [];
                $payload['run_enabled'] = is_array($payload['runner'] ?? null);
                unset($payload['runner']);

                return [
                    'id' => $item->id,
                    'order' => $item->item_order,
                    'prompt' => $item->prompt,
                    'media_url' => $item->media_url,
                    'payload' => $payload,
                    'hint' => $item->hint_text,
                    'points' => $item->points,
                ];
            }),
            'attempt' => [
                'id' => $attempt->id,
                'answers' => $attempt->answers_json ?: [],
                'hintsUsed' => $attempt->hints_used,
                'status' => $attempt->status,
                'startedAt' => $attempt->started_at?->toIso8601String(),
                'timeSpentSeconds' => (int) $attempt->time_spent_seconds,
            ],
        ]);
    }

    public function autosave(Request $request, SkillAttempt $attempt)
    {
        abort_unless($attempt->student_id === $request->user()->id, 403);
        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'hints_used' => ['nullable', 'integer', 'min:0'],
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $saved = DB::transaction(function () use ($attempt, $validated) {
            $lockedAttempt = SkillAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            abort_if($lockedAttempt->status !== 'in_progress', 409, 'លំហាត់នេះបានបញ្ជូនរួចរាល់ហើយ');

            $lockedAttempt->update([
                'answers_json' => $validated['answers'],
                'hints_used' => $validated['hints_used'] ?? $lockedAttempt->hints_used,
                'time_spent_seconds' => $validated['time_spent_seconds'] ?? $lockedAttempt->time_spent_seconds,
            ]);

            return true;
        });

        return response()->json(['saved' => $saved]);
    }

    public function run(Request $request, SkillAttempt $attempt, SkillSqlRunner $runner)
    {
        abort_unless($attempt->student_id === $request->user()->id, 403);
        abort_if($attempt->status !== 'in_progress', 409, 'លំហាត់នេះបានបញ្ជូនរួចរាល់ហើយ');
        $validated = $request->validate([
            'item_id' => ['required', 'integer'],
            'code' => ['required', 'string', 'max:8000'],
        ]);

        $exercise = $attempt->exercise()->where('is_published', true)->firstOrFail();
        abort_unless($exercise->exercise_type === 'code', 422, 'លំហាត់នេះមិនមាន SQL runner ទេ។');
        $item = SkillExerciseItem::query()
            ->whereKey($validated['item_id'])
            ->where('exercise_id', $exercise->id)
            ->firstOrFail();
        $runnerConfig = $item->payload_json['runner'] ?? null;
        abort_unless(is_array($runnerConfig), 422, 'សំណួរនេះមិនមាន SQL runner ទេ។');

        try {
            return response()->json($runner->run($validated['code'], $runnerConfig));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'SQL error: ' . $e->getMessage()], 422);
        }
    }

    public function submit(Request $request, SkillAttempt $attempt)
    {
        abort_unless($attempt->student_id === $request->user()->id, 403);
        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'hints_used' => ['nullable', 'integer', 'min:0'],
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $result = DB::transaction(function () use ($attempt, $validated) {
            $lockedAttempt = SkillAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            abort_if($lockedAttempt->status !== 'in_progress', 409, 'លំហាត់នេះបានបញ្ជូនរួចរាល់ហើយ');

            $exercise = $lockedAttempt->exercise()->where('is_published', true)->with('items')->firstOrFail();
            $earnedPoints = 0;
            $maxScore = 0;
            $itemResults = [];

            foreach ($exercise->items as $item) {
                $points = max(0, (int) $item->points);
                $maxScore += $points;
                $correct = $this->isCorrectAnswer($item->answer_json ?: [], $validated['answers'][$item->id] ?? null, $item->payload_json ?: []);
                if ($correct) {
                    $earnedPoints += $points;
                }
                $itemResults[$item->id] = [
                    'correct' => $correct,
                    'explanation' => $item->explanation_text,
                ];
            }

            $percent = $maxScore > 0 ? round(($earnedPoints / $maxScore) * 100, 2) : 0;
            $xpEarned = $percent >= (int) $exercise->passing_percent
                ? (int) $exercise->xp_reward
                : (int) round(((float) $exercise->xp_reward) * ($percent / 100));
            $lockedAttempt->update([
                'status' => 'completed',
                'answers_json' => $validated['answers'],
                'score' => $earnedPoints,
                'max_score' => $maxScore,
                'percent' => $percent,
                'xp_earned' => $xpEarned,
                'hints_used' => $validated['hints_used'] ?? $lockedAttempt->hints_used,
                'time_spent_seconds' => $validated['time_spent_seconds'] ?? $lockedAttempt->time_spent_seconds,
                'completed_at' => now(),
            ]);

            DB::table('student_skill_stats')->upsert([[
                'student_id' => $lockedAttempt->student_id,
                'major_id' => $exercise->major_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]], ['student_id', 'major_id'], ['updated_at']);

            $stat = StudentSkillStat::query()
                ->where('student_id', $lockedAttempt->student_id)
                ->where('major_id', $exercise->major_id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousCount = (int) $stat->completed_count;
            $stat->completed_count = $previousCount + 1;
            $stat->avg_percent = $previousCount === 0
                ? $percent
                : round((((float) $stat->avg_percent * $previousCount) + $percent) / ($previousCount + 1), 2);
            $stat->total_xp = (int) $stat->total_xp + $xpEarned;

            $last = $stat->last_practiced_at ? Carbon::parse($stat->last_practiced_at) : null;
            $today = now()->startOfDay();
            if (!$last) {
                $stat->current_streak_days = 1;
            } elseif ($last->copy()->startOfDay()->equalTo($today)) {
                $stat->current_streak_days = max(1, (int) $stat->current_streak_days);
            } elseif ($last->copy()->startOfDay()->equalTo($today->copy()->subDay())) {
                $stat->current_streak_days = (int) $stat->current_streak_days + 1;
            } else {
                $stat->current_streak_days = 1;
            }
            $stat->last_practiced_at = now();
            $stat->save();

            return [
                'completed' => true,
                'score' => $earnedPoints,
                'maxScore' => $maxScore,
                'percent' => $percent,
                'xpEarned' => $xpEarned,
                'passed' => $percent >= (int) $exercise->passing_percent,
                'results' => $itemResults,
            ];
        });

        return response()->json($result);
    }

    private function resultSummary(int $studentId): array
    {
        $completed = SkillAttempt::query()
            ->where('student_id', $studentId)
            ->where('status', 'completed');
        $count = (int) (clone $completed)->count();
        $passed = (int) DB::table('skill_attempts')
            ->join('skill_exercises', 'skill_exercises.id', '=', 'skill_attempts.exercise_id')
            ->where('skill_attempts.student_id', $studentId)
            ->where('skill_attempts.status', 'completed')
            ->whereColumn('skill_attempts.percent', '>=', 'skill_exercises.passing_percent')
            ->count();

        return [
            'completed' => $count,
            'average' => round((float) (clone $completed)->avg('percent'), 1),
            'xp' => (int) (clone $completed)->sum('xp_earned'),
            'passRate' => $count > 0 ? round(($passed / $count) * 100, 1) : 0,
        ];
    }

    private function isCorrectAnswer(array $answerJson, mixed $answer, array $payload = []): bool
    {
        $normalize = fn (mixed $value) => rtrim(preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $value))) ?? '', '; ');

        if (isset($payload['runner']) && is_array($payload['runner']) && is_string($answer)) {
            try {
                return (bool) app(SkillSqlRunner::class)->run($answer, $payload['runner'])['passed'];
            } catch (\Throwable) {
                return false;
            }
        }

        if (isset($answerJson['accepted']) && is_array($answerJson['accepted']) && is_string($answer)) {
            $accepted = array_map($normalize, $answerJson['accepted']);
            return in_array($normalize($answer), $accepted, true);
        }
        if (array_key_exists('value', $answerJson)) {
            return is_string($answer) && $normalize($answer) === $normalize($answerJson['value']);
        }
        if (array_key_exists('text', $answerJson)) {
            return is_string($answer) && $normalize($answer) === $normalize($answerJson['text']);
        }
        if (isset($answerJson['pairs']) && is_array($answerJson['pairs']) && is_array($answer)) {
            $expected = collect($answerJson['pairs'])
                ->map(fn ($pair) => $normalize($pair[0] ?? '') . '|' . $normalize($pair[1] ?? ''))
                ->sort()->values()->all();
            $actual = collect($answer)
                ->map(fn ($value, $key) => $normalize($key) . '|' . $normalize($value))
                ->sort()->values()->all();

            return $expected === $actual;
        }

        return false;
    }
}
