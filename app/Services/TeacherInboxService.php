<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\CertificateNomination;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentQuestion;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** What waits for a teacher: work to grade and questions to answer, in their own courses only. */
class TeacherInboxService
{
    private const LATEST = 10;

    public static function forget(int $teacherId): void
    {
        Cache::forget("teacher.{$teacherId}.inbox");
    }

    /** Questions nobody answered yet; the badge and the questions page both count these. */
    public static function openQuestions(array $courseIds): \Illuminate\Database\Eloquent\Builder
    {
        return StudentQuestion::whereIn('course_id', $courseIds)->where(fn ($q) => $q->whereNull('final_answer')->orWhere('final_answer', ''));
    }

    /** @return array{pending_grading: int, pending_quizzes: int, pending_practice: int, open_questions: int, unread_messages: int, items: list<array<string, mixed>>} */
    public static function for(int $teacherId): array
    {
        return Cache::remember("teacher.{$teacherId}.inbox", 60, function () use ($teacherId) {
            $courses = Course::where('teacher_id', $teacherId)->pluck('title', 'id');
            if ($courses->isEmpty()) {
                return ['pending_grading' => 0, 'pending_quizzes' => 0, 'pending_practice' => 0, 'open_questions' => 0, 'unread_messages' => 0, 'items' => []];
            }
            $courseIds = $courses->keys()->all();

            // The same rows as the grading page counts, so the badge and the page agree.
            $assignmentIds = Quiz::whereIn('course_id', $courseIds)->where('type', 'assignment')->pluck('course_id', 'id');
            $submissions = AssignmentSubmission::whereIn('quiz_id', $assignmentIds->keys())->waiting();
            $quizIds = Quiz::whereIn('course_id', $courseIds)->where('type', '!=', 'assignment')->pluck('course_id', 'id');
            $written = QuizSittingService::waiting(QuizAttempt::whereIn('quiz_id', $quizIds->keys()));
            $questions = self::openQuestions($courseIds);
            PracticeWorkService::ready();
            $labs = PracticeWorkService::waitingLabs($courseIds);
            $projects = PracticeWorkService::waitingProjects($courseIds);

            $talks = collect(app(MessageService::class)->news(User::findOrFail($teacherId)));
            CertificateAwardService::ready();
            $returned = CertificateNomination::whereIn('course_id', $courseIds)->where('status', CertificateNomination::REJECTED)
                ->where('reviewed_at', '>=', now()->subDays(30))->with('student:id,name')->latest('reviewed_at')->take(self::LATEST)->get();

            $items = (clone $submissions)->with('user:id,name')->latest('submitted_at')->take(self::LATEST)->get()
                ->map(fn ($row) => [
                    'id' => 'submission-'.$row->id,
                    'type' => 'assignment',
                    'student' => $row->user?->name,
                    'subject' => $row->title,
                    'course' => $courses[$assignmentIds[$row->quiz_id]] ?? null,
                    'at' => ($row->submitted_at ?? $row->created_at)?->toIso8601String(),
                    'link' => "/teacher/assessment?tab=assignments&assignment={$row->quiz_id}",
                ])
                ->concat((clone $written)->with(['user:id,name', 'quiz:id,title'])->latest('submitted_at')->take(self::LATEST)->get()
                    ->map(fn ($row) => [
                        'id' => 'quiz-'.$row->id,
                        'type' => 'quiz',
                        'student' => $row->user?->name,
                        'subject' => $row->quiz?->title,
                        'course' => $courses[$quizIds[$row->quiz_id]] ?? null,
                        'at' => $row->submitted_at->toIso8601String(),
                        'link' => "/teacher/assessment?tab=results&quiz={$row->quiz_id}",
                    ]))
                ->concat((clone $questions)->with('student:id,name')->latest()->take(self::LATEST)->get()
                    ->map(fn ($row) => [
                        'id' => 'question-'.$row->id,
                        'type' => 'question',
                        'student' => $row->student?->name,
                        'subject' => trim(strtok((string) $row->question_text, "\r\n")),
                        'course' => $courses[$row->course_id] ?? null,
                        'at' => $row->created_at?->toIso8601String(),
                        'link' => "/teacher/discussions?tab=questions&open={$row->id}",
                    ]))
                ->concat((clone $labs)->with('user:id,name')->latest('submitted_at')->take(self::LATEST)->get(['id', 'user_id', 'course_id', 'title', 'submitted_at'])
                    ->map(fn ($row) => [
                        'id' => 'lab-'.$row->id.'-'.$row->submitted_at?->timestamp,
                        'type' => 'lab',
                        'student' => $row->user?->name,
                        'subject' => $row->title,
                        'course' => $courses[$row->course_id] ?? null,
                        'at' => $row->submitted_at?->toIso8601String(),
                        'link' => "/teacher/practice-work?tab=labs&open={$row->id}",
                    ]))
                ->concat((clone $projects)->with('user:id,name')->latest('submitted_at')->take(self::LATEST)->get(['id', 'user_id', 'course_id', 'title', 'submitted_at'])
                    ->map(fn ($row) => [
                        'id' => 'project-'.$row->id.'-'.$row->submitted_at?->timestamp,
                        'type' => 'project',
                        'student' => $row->user?->name,
                        'subject' => $row->title,
                        'course' => $courses[$row->course_id] ?? null,
                        'at' => $row->submitted_at?->toIso8601String(),
                        'link' => "/teacher/practice-work?tab=projects&open={$row->id}",
                    ]))
                ->concat($talks->map(fn ($talk) => [
                    'id' => "chat-{$talk['id']}-{$talk['last']['id']}",
                    'type' => 'message',
                    'student' => $talk['last']['by'],
                    'subject' => $talk['last']['text'],
                    'course' => $talk['kind'] === 'class' ? $talk['title']['en'] : null,
                    'at' => $talk['last']['at'],
                    'link' => "/teacher/messages?c={$talk['id']}",
                ]))
                ->concat($returned->map(fn ($row) => [
                    'id' => 'nomination-'.$row->id.'-'.$row->reviewed_at->timestamp,
                    'type' => 'certificate',
                    'student' => $row->student?->name,
                    'subject' => $row->answer,
                    'course' => $courses[$row->course_id] ?? null,
                    'at' => $row->reviewed_at->toIso8601String(),
                    'link' => '/teacher/certificates',
                ]))
                ->sortByDesc('at')->take(self::LATEST)->values()->all();

            return [
                'pending_grading' => $submissions->count(),
                'pending_quizzes' => $written->count(),
                'pending_practice' => $labs->count() + $projects->count(),
                'open_questions' => $questions->count(),
                'unread_messages' => $talks->sum('unread'),
                'items' => $items,
            ];
        });
    }
}
