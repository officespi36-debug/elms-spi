<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AssessmentService;
use App\Services\AvailableQuizService;
use App\Services\CertificateService;
use App\Services\CourseProgressService;
use App\Services\DashboardAnalyticsService;
use App\Services\GradingService;
use App\Services\QuizResultService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class QuizController extends Controller
{
    public function practice(Request $request)
    {
        return Inertia::render('Student/Quizzes/Practice', app(AvailableQuizService::class)->getAvailableQuizzesData($request->user()));
    }

    public function assignments(Request $request)
    {
        $status = $request->query('status', 'all');
        $course = $request->query('course', 'all');
        $dateRange = $request->query('date_range', 'all');
        $search = $request->query('search', '');
        $page = (int) $request->query('page', 1);

        $data = app(AssessmentService::class)->getAssessmentsData(
            $request->user(),
            $status,
            $course,
            $dateRange,
            $search,
            $page
        );

        return Inertia::render('Student/Quizzes/Assignments', [
            'analytics' => $data,
            'filters'   => [
                'status'     => $status,
                'course'     => $course,
                'date_range' => $dateRange,
                'search'     => $search,
                'page'       => $page,
            ],
        ]);
    }

    public function submitAssignment(Request $request, Quiz $quiz)
    {
        $user = $request->user();

        $validated = $request->validate([
            'notes' => 'nullable|string|max:2000',
            'file'  => 'nullable|file|max:10240',
        ]);

        $existing = AssignmentSubmission::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->first();

        $filePath = $existing?->file_path;
        $fileName = $existing?->file_name;
        $fileSize = $existing?->file_size;

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $originalName = $uploaded->getClientOriginalName();
            $sizeBytes = (int) $uploaded->getSize();
            $ext = strtolower($uploaded->getClientOriginalExtension() ?: 'bin');
            $safeBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'assignment';
            $storedName = $user->id . '_' . $quiz->id . '_' . time() . '_' . $safeBase . '.' . $ext;

            $destDir = public_path('uploads/assignments');
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $uploaded->move($destDir, $storedName);

            $filePath = '/uploads/assignments/' . $storedName;
            $fileName = $originalName;
            $fileSize = $sizeBytes >= 1048576
                ? round($sizeBytes / 1048576, 1) . ' MB'
                : max(1, (int) round($sizeBytes / 1024)) . ' KB';
        }

        $submission = AssignmentSubmission::updateOrCreate(
            [
                'user_id' => $user->id,
                'quiz_id' => $quiz->id,
            ],
            [
                'course_id'    => $quiz->course_id,
                'title'        => $quiz->title,
                'notes'        => $validated['notes'] ?? $existing?->notes,
                'file_path'    => $filePath,
                'file_name'    => $fileName,
                'file_size'    => $fileSize,
                'status'       => 'submitted',
                'submitted_at' => now(),
            ]
        );

        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'success'    => true,
                'message'    => 'Assignment submitted successfully.',
                'submission' => $submission,
            ]);
        }

        return back()->with('success', 'កិច្ចការត្រូវបានដាក់ស្នើដោយជោគជ័យ! (Assignment submitted successfully.)');
    }

    public function scores(Request $request)
    {
        $filters = [
            'status' => $request->string('status', 'all')->toString(),
            'course' => $request->string('course', 'all')->toString(),
            'search' => $request->string('search')->toString(),
        ];

        return Inertia::render('Student/Quizzes/Scores', [
            'analytics' => app(QuizResultService::class)->getQuizResultsData(
                $request->user(), $filters['status'], $filters['course'], $filters['search'], $request->integer('page', 1)
            ),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Quiz $quiz)
    {
        $quiz->load([
            'course:id,title,title_kh',
            'module:id,title',
            'questions' => function ($q) {
                $q->select('id', 'quiz_id', 'type', 'question', 'options', 'points')
                  ->inRandomOrder();
            },
        ]);

        $attempts = QuizAttempt::where('user_id', $request->user()->id)
            ->where('quiz_id', $quiz->id)
            ->count();

        abort_if(
            $quiz->max_attempts !== null && (int) $quiz->max_attempts > 0 && $attempts >= (int) $quiz->max_attempts,
            403,
            'Maximum quiz attempt limit reached.'
        );

        return Inertia::render('Student/Quizzes/Show', [
            'quiz'           => $quiz,
            'attempts_used'  => $attempts,
            'attempt_number' => $attempts + 1,
            'opened_at'      => now()->toIso8601String(),
        ]);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $user = $request->user();

        $data = $request->validate([
            'answers'     => 'present|array',
            'client_uuid' => 'required|string',
            'started_at'  => 'nullable',
        ]);

        // Deduplicate by client_uuid
        if (!empty($data['client_uuid'])) {
            $existingAttempt = QuizAttempt::where('client_uuid', $data['client_uuid'])->first();
            if ($existingAttempt) {
                return response()->json([
                    'score'     => (float) $existingAttempt->score,
                    'passed'    => (bool) $existingAttempt->passed,
                    'duplicate' => true,
                ]);
            }
        }

        $attemptsCount = QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->count();

        abort_if(
            $quiz->max_attempts !== null && (int) $quiz->max_attempts > 0 && $attemptsCount >= (int) $quiz->max_attempts,
            403,
            'Maximum quiz attempt limit reached.'
        );

        // Without questions there is nothing to grade, and the try would be lost.
        abort_if($quiz->questions()->doesntExist(), 422, 'This quiz has no questions yet.');

        [$score, $passed, $breakdown] = app(GradingService::class)->grade($quiz, $data['answers']);

        $startedAt = now();
        if (!empty($data['started_at'])) {
            if (is_numeric($data['started_at'])) {
                $num = (int) $data['started_at'];
                $startedAt = $num > 9999999999
                    ? Carbon::createFromTimestampMs($num)
                    : Carbon::createFromTimestamp($num);
            } else {
                try {
                    $startedAt = Carbon::parse($data['started_at']);
                } catch (\Throwable $e) {
                    $startedAt = now();
                }
            }
        }

        $submittedAt = now();

        $attempt = QuizAttempt::create([
            'user_id'        => $user->id,
            'quiz_id'        => $quiz->id,
            'answers'        => $data['answers'],
            'score'          => $score,
            'passed'         => $passed,
            'client_uuid'    => $data['client_uuid'] ?? (string) Str::uuid(),
            'attempt_number' => $attemptsCount + 1,
            'started_at'     => $startedAt,
            'submitted_at'   => $submittedAt,
        ]);

        // Record individual question answers for fine-grained weak topic analytics
        if (!empty($breakdown) && is_array($breakdown)) {
            foreach ($breakdown as $qId => $info) {
                $userAns = $data['answers'][$qId] ?? $data['answers'][(string) $qId] ?? null;
                $isCorr = (bool) ($info['correct'] ?? false);
                $pts = (float) ($info['points'] ?? 0);

                \App\Models\QuizAttemptAnswer::create([
                    'attempt_id'      => $attempt->id,
                    'question_id'     => (int) $qId,
                    'selected_answer' => is_array($userAns) ? $userAns : ($userAns !== null ? [$userAns] : null),
                    'is_correct'      => $isCorr,
                    'points_earned'   => $isCorr ? $pts : 0,
                    'answered_at'     => $submittedAt,
                ]);

                // Update topic_mastery cache if question is linked to a topic
                $questionObj = \App\Models\Question::find($qId);
                if ($questionObj && $questionObj->topic_id) {
                    $mastery = \App\Models\TopicMastery::firstOrNew([
                        'user_id'  => $user->id,
                        'topic_id' => $questionObj->topic_id,
                    ]);
                    $mastery->answered_count = ($mastery->answered_count ?? 0) + 1;
                    if ($isCorr) {
                        $mastery->correct_count = ($mastery->correct_count ?? 0) + 1;
                    }
                    $mastery->score = $mastery->answered_count > 0
                        ? round(($mastery->correct_count / $mastery->answered_count) * 100, 2)
                        : 0;
                    $mastery->last_attempt_at = $submittedAt;
                    $mastery->save();
                }
            }
        }

        // Record quiz study time & invalidate user analytics cache
        $analyticsService = app(DashboardAnalyticsService::class);
        $kind = str_contains(strtolower((string) $quiz->type), 'practice') ? 'practice' : 'quiz';
        $elapsedSeconds = max(15, (int) abs($submittedAt->diffInSeconds($startedAt)));
        $analyticsService->recordDailyDelta($user->id, $kind, $elapsedSeconds);
        $analyticsService->invalidateUserCache($user->id);

        // Issue certificate if passed and course lessons are 100% completed
        $certificateIssued = false;
        if ($passed && $quiz->course_id) {
            $course = $quiz->course ?: Course::with(['modules.lessons', 'lessons'])->find($quiz->course_id);
            if ($course) {
                $course->loadMissing(['modules.lessons', 'lessons']);
                $progressInfo = app(CourseProgressService::class)->calculate($user, $course);
                $allLessonsCompleted = ($progressInfo['lessons_total'] > 0 && $progressInfo['lessons_done'] >= $progressInfo['lessons_total']);

                if ($allLessonsCompleted) {
                    Enrollment::where('student_id', $user->id)
                        ->where('course_id', $course->id)
                        ->update(['status' => 'completed']);

                    try {
                        $grade = $score >= 90 ? 'A+' : ($score >= 80 ? 'A' : ($score >= 70 ? 'B+' : 'B'));
                        app(CertificateService::class)->issue($user, $course, null, $grade, (int) round($score));
                        $certificateIssued = true;
                    } catch (\Throwable $e) {
                        // Non-blocking if certificate PDF template is missing
                    }
                }
            }
        }

        return response()->json([
            'score'              => $score,
            'passed'             => $passed,
            'breakdown'          => $breakdown,
            'attempt_id'         => $attempt->id,
            'attempt_number'     => $attempt->attempt_number,
            'certificate_issued' => $certificateIssued,
        ]);
    }
}
