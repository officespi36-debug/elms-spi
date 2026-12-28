<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\LessonProgress;
use App\Models\Payment;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** What a student did lately: lessons, quizzes, assignments, payments and certificates. */
class ProfileHistoryService
{
    private const LATEST = 15;

    /** @return list<array<string, mixed>> newest first */
    public static function rows(User $student): array
    {
        // The key changes whenever the student studies, takes a quiz or enrols, so new work shows at once.
        $generation = Cache::get(DashboardAnalyticsService::dashboardGenerationKey($student->id)) ?? '0';

        return Cache::remember("student_profile_history_{$student->id}_{$generation}", 120, fn () => self::read($student));
    }

    private static function read(User $student): array
    {
        $course = 'course:id,title,title_kh';
        $title = fn ($c) => $c ? ['km' => $c->title_kh ?: $c->title, 'en' => $c->title] : null;
        $rows = collect();

        LessonProgress::where('user_id', $student->id)->with(["lesson.{$course}", "lesson.module.{$course}"])->latest('updated_at')->take(self::LATEST)->get()
            ->each(fn ($row) => $row->lesson && $rows->push([
                'id' => "lesson-{$row->id}", 'kind' => 'lesson', 'state' => $row->completed_at ? 'done' : 'open',
                'title' => ['km' => $row->lesson->kh_title ?: $row->lesson->title, 'en' => $row->lesson->title],
                'course' => $title($row->lesson->course ?? $row->lesson->module?->course), 'note' => $row->completed_at ? null : ((int) $row->percent).'%',
                'at' => ($row->completed_at ?? $row->updated_at),
            ]));
        QuizAttempt::where('user_id', $student->id)->whereNotNull('submitted_at')->with("quiz.{$course}")->latest('submitted_at')->take(self::LATEST)->get()
            ->each(fn ($row) => $row->quiz && $rows->push([
                'id' => "quiz-{$row->id}", 'kind' => 'quiz', 'state' => $row->score === null ? 'waiting' : ($row->passed ? 'done' : 'again'),
                'title' => ['km' => $row->quiz->title, 'en' => $row->quiz->title], 'course' => $title($row->quiz->course),
                'note' => $row->score === null ? null : round((float) $row->score).'%', 'at' => $row->submitted_at,
            ]));
        AssignmentSubmission::where('user_id', $student->id)->with(['quiz:id,title', $course])->latest('submitted_at')->take(self::LATEST)->get()
            ->each(function ($row) use ($rows, $title) {
                $name = $row->title ?: ($row->quiz?->title ?: 'Assignment');
                $marked = $row->status === 'graded' || $row->score !== null;
                $rows->push([
                    'id' => "work-{$row->id}", 'kind' => 'assignment', 'state' => $marked ? 'done' : 'waiting', 'title' => ['km' => $name, 'en' => $name],
                    'course' => $title($row->course), 'note' => $row->score === null ? null : (string) (float) $row->score, 'at' => $marked ? ($row->graded_at ?? $row->submitted_at) : $row->submitted_at,
                ]);
            });
        Payment::where('student_id', $student->id)->with($course)->latest()->take(self::LATEST)->get()
            ->each(fn ($row) => $rows->push([
                'id' => "payment-{$row->id}", 'kind' => 'payment', 'state' => in_array(strtolower((string) $row->status), ['verified', 'completed', 'paid', 'approved'], true) ? 'done' : (in_array(strtolower((string) $row->status), ['rejected', 'failed', 'cancelled'], true) ? 'again' : 'waiting'),
                'title' => $title($row->course) ?? ['km' => 'ការបង់ប្រាក់', 'en' => 'Payment'], 'course' => null,
                'note' => '$'.number_format((float) $row->amount, 2), 'at' => $row->verified_at ?? $row->created_at,
            ]));
        Certificate::where('student_id', $student->id)->with($course)->latest('issued_at')->take(self::LATEST)->get()
            ->each(fn ($row) => $rows->push([
                'id' => "certificate-{$row->id}", 'kind' => 'certificate', 'state' => 'done', 'title' => $title($row->course) ?? ['km' => 'វិញ្ញាបនបត្រ', 'en' => 'Certificate'],
                'course' => null, 'note' => $row->certificate_number, 'at' => $row->issued_at ?? $row->created_at,
            ]));

        return $rows->map(fn ($row) => ['at' => $row['at'] ? \Illuminate\Support\Carbon::parse($row['at'])->toIso8601String() : ''] + $row)
            ->sortByDesc('at')->take(40)->values()->all();
    }
}
