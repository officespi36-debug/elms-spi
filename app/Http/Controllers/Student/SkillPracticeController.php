<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Major;
use App\Models\SkillAttempt;
use App\Models\SkillExercise;
use App\Models\StudentSkillStat;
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

        $selectedCode = (string) $request->query('major', '');
        $studentMajorCode = $user->major?->code ?: 'IT';
        if ($selectedCode === '' || !$majors->contains('code', $selectedCode)) {
            $selectedCode = $majors->contains('code', $studentMajorCode) ? $studentMajorCode : 'IT';
        }

        $selectedMajor = $majors->firstWhere('code', $selectedCode) ?: $majors->first();
        $difficulty = (string) $request->query('difficulty', 'all');
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $exerciseQuery = SkillExercise::query()
            ->with(['major:id,code,name,name_kh'])
            ->where('is_published', true)
            ->where('major_id', $selectedMajor?->id);

        if (in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            $exerciseQuery->where('difficulty', $difficulty);
        }
        if ($search !== '') {
            $exerciseQuery->where('title', 'like', "%{$search}%");
        }

        $attempts = SkillAttempt::query()
            ->where('student_id', $user->id)
            ->whereIn('exercise_id', (clone $exerciseQuery)->pluck('id'))
            ->get()
            ->keyBy('exercise_id');

        $exercises = $exerciseQuery->latest()->get()->map(function (SkillExercise $exercise) use ($attempts, $status) {
            $attempt = $attempts->get($exercise->id);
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
                'score' => $attempt ? (float) $attempt->percent : null,
            ];
        })->filter(fn (array $exercise) => $status === 'all' || $exercise['status'] === $status)->values();

        $majorCards = $majors->map(function (Major $major) use ($user) {
            $exerciseIds = SkillExercise::query()->where('major_id', $major->id)->where('is_published', true)->pluck('id');
            $completed = SkillAttempt::query()
                ->where('student_id', $user->id)
                ->whereIn('exercise_id', $exerciseIds)
                ->where('status', 'completed')
                ->count();
            $total = $exerciseIds->count();
            $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;
            return [
                'id' => $major->id,
                'code' => $major->code,
                'name' => $major->name_kh ?: $major->name,
                'icon' => $major->icon ?: 'book-open',
                'color' => $major->color ?: '#3b82f6',
                'progress' => $progress,
                'total' => $total,
            ];
        });

        $completedAttempts = SkillAttempt::query()
            ->where('student_id', $user->id)
            ->where('status', 'completed');

        $average = (float) (clone $completedAttempts)->avg('percent');
        $xp = (int) (clone $completedAttempts)->sum('xp_earned');
        $completedCount = (int) (clone $completedAttempts)->count();

        $stats = StudentSkillStat::query()
            ->where('student_id', $user->id)
            ->orderByDesc('last_practiced_at')
            ->get();

        $lastPractice = $stats->first()?->last_practiced_at;
        $streak = $stats->max('current_streak_days') ?: ($lastPractice && $lastPractice->isToday() ? 1 : 0);

        return Inertia::render('Student/SkillPractice/Index', [
            'majors' => $majorCards,
            'studentMajorCode' => $studentMajorCode,
            'selectedMajorCode' => $selectedMajor?->code,
            'exercises' => $exercises,
            'summary' => [
                'completed' => $completedCount,
                'average' => round($average, 1),
                'xp' => $xp,
                'streak' => (int) $streak,
            ],
            'filters' => [
                'search' => $search,
                'difficulty' => $difficulty,
                'status' => $status,
            ],
        ]);
    }

    public function show(Request $request, SkillExercise $exercise)
    {
        $exercise->load(['major:id,code,name,name_kh', 'items']);
        $attempt = SkillAttempt::query()->firstOrCreate(
            [
                'student_id' => $request->user()->id,
                'exercise_id' => $exercise->id,
                'status' => 'in_progress',
            ],
            [
                'answers_json' => [],
                'started_at' => now(),
            ]
        );

        $items = $exercise->items->map(fn ($item) => [
            'id' => $item->id,
            'order' => $item->item_order,
            'prompt' => $item->prompt,
            'media_url' => $item->media_url,
            'payload' => $item->payload_json,
            'hint' => $item->hint_text,
            'explanation' => $item->explanation_text,
            'points' => $item->points,
        ]);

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
            'items' => $items,
            'attempt' => [
                'id' => $attempt->id,
                'answers' => $attempt->answers_json ?: [],
                'hintsUsed' => $attempt->hints_used,
                'status' => $attempt->status,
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

        $attempt->update([
            'answers_json' => $validated['answers'],
            'hints_used' => $validated['hints_used'] ?? $attempt->hints_used,
            'time_spent_seconds' => $validated['time_spent_seconds'] ?? $attempt->time_spent_seconds,
        ]);

        return response()->json(['saved' => true]);
    }

    public function submit(Request $request, SkillAttempt $attempt)
    {
        abort_unless($attempt->student_id === $request->user()->id, 403);
        abort_if($attempt->status === 'completed', 409, 'លំហាត់នេះបានបញ្ជូនរួចរាល់ហើយ');

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $exercise = $attempt->exercise()->with('items')->firstOrFail();
        $earnedPoints = 0;
        $maxScore = 0;
        $results = [];

        foreach ($exercise->items as $item) {
            $maxScore += (int) $item->points;
            $answer = $validated['answers'][$item->id] ?? null;
            $correct = $this->isCorrectAnswer($item->answer_json, $answer);
            if ($correct) {
                $earnedPoints += (int) $item->points;
            }
            $results[$item->id] = [
                'correct' => $correct,
                'explanation' => $item->explanation_text,
            ];
        }

        $percent = $maxScore > 0 ? round(($earnedPoints / $maxScore) * 100, 2) : 0;
        $xpEarned = $percent >= $exercise->passing_percent
            ? (int) $exercise->xp_reward
            : (int) round(((float) $exercise->xp_reward) * ($percent / 100));

        DB::transaction(function () use ($attempt, $exercise, $validated, $earnedPoints, $maxScore, $percent, $xpEarned) {
            $attempt->update([
                'status' => 'completed',
                'answers_json' => $validated['answers'],
                'score' => $earnedPoints,
                'max_score' => $maxScore,
                'percent' => $percent,
                'xp_earned' => $xpEarned,
                'time_spent_seconds' => $validated['time_spent_seconds'] ?? $attempt->time_spent_seconds,
                'completed_at' => now(),
            ]);

            $stat = StudentSkillStat::query()->firstOrNew([
                'student_id' => $attempt->student_id,
                'major_id' => $exercise->major_id,
            ]);

            $previousCount = (int) $stat->completed_count;
            $previousAverage = (float) $stat->avg_percent;
            $newCount = $previousCount + 1;
            $stat->completed_count = $newCount;
            $stat->avg_percent = $previousCount === 0
                ? $percent
                : round((($previousAverage * $previousCount) + $percent) / $newCount, 2);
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
        });

        return response()->json([
            'completed' => true,
            'score' => $earnedPoints,
            'maxScore' => $maxScore,
            'percent' => $percent,
            'xpEarned' => $xpEarned,
            'passed' => $percent >= $exercise->passing_percent,
            'results' => $results,
        ]);
    }

    private function isCorrectAnswer(array $answerJson, mixed $answer): bool
    {
        if (array_key_exists('value', $answerJson)) {
            return is_string($answer) && trim(strtolower($answer)) === trim(strtolower((string) $answerJson['value']));
        }
        if (array_key_exists('text', $answerJson)) {
            return is_string($answer) && trim(strtolower($answer)) === trim(strtolower((string) $answerJson['text']));
        }
        if (array_key_exists('pairs', $answerJson) && is_array($answer)) {
            $expected = collect($answerJson['pairs'])->map(fn ($pair) => implode('|', $pair))->sort()->values()->all();
            $actual = collect($answer)->map(function ($value, $key) {
                return trim(strtolower((string) $key)) . '|' . trim(strtolower((string) $value));
            })->sort()->values()->all();
            $normalizedExpected = collect($expected)->map(fn ($pair) => trim(strtolower($pair)))->sort()->values()->all();
            return $normalizedExpected === $actual;
        }
        return false;
    }
}
