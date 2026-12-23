<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\StudentQuestion;
use Illuminate\Support\Facades\Cache;

/** What waits for a teacher: work to grade and questions to answer, in their own courses only. */
class TeacherInboxService
{
    private const LATEST = 10;

    /** @return array{pending_grading: int, open_questions: int, items: list<array<string, mixed>>} */
    public static function for(int $teacherId): array
    {
        return Cache::remember("teacher.{$teacherId}.inbox", 60, function () use ($teacherId) {
            $courses = Course::where('teacher_id', $teacherId)->pluck('title', 'id');
            if ($courses->isEmpty()) {
                return ['pending_grading' => 0, 'open_questions' => 0, 'items' => []];
            }
            $courseIds = $courses->keys()->all();

            $submissions = AssignmentSubmission::whereIn('course_id', $courseIds)
                ->where('status', 'submitted')
                ->whereNull('score')
                ->whereNull('graded_at');
            $questions = StudentQuestion::whereIn('course_id', $courseIds)
                ->whereIn('status', ['new', 'pending', 'open'])
                ->whereNull('final_answer');

            $items = (clone $submissions)->with('user:id,name')->latest('submitted_at')->take(self::LATEST)->get()
                ->map(fn ($row) => [
                    'id' => 'submission-'.$row->id,
                    'type' => 'assignment',
                    'student' => $row->user?->name,
                    'subject' => $row->title,
                    'course' => $courses[$row->course_id] ?? null,
                    'at' => ($row->submitted_at ?? $row->created_at)?->toIso8601String(),
                    'link' => '/teacher/assessment?tab=assignments',
                ])
                ->concat((clone $questions)->with('student:id,name')->latest()->take(self::LATEST)->get()
                    ->map(fn ($row) => [
                        'id' => 'question-'.$row->id,
                        'type' => 'question',
                        'student' => $row->student?->name,
                        'subject' => $row->question_text,
                        'course' => $courses[$row->course_id] ?? null,
                        'at' => $row->created_at?->toIso8601String(),
                        'link' => '/teacher/discussions?tab=questions',
                    ]))
                ->sortByDesc('at')->take(self::LATEST)->values()->all();

            return [
                'pending_grading' => $submissions->count(),
                'open_questions' => $questions->count(),
                'items' => $items,
            ];
        });
    }
}
