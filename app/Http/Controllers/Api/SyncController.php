<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\QuizSittingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function progress(Request $request)
    {
        $data = $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
            'percent'   => 'required|integer|min:0|max:100',
            'seconds'   => 'required|integer|min:0',
            'client_at' => 'required|integer',
        ]);

        $existing = LessonProgress::firstOrNew([
            'user_id' => $request->user()->id, 'lesson_id' => $data['lesson_id'],
        ]);

        // Conflict resolution: keep the greatest watch position; completion only via official API.
        $isCompleted = !empty($existing->completed_at);
        $existing->percent = $isCompleted
            ? 100
            : min(99, max((int) ($existing->percent ?? 0), (int) $data['percent']));
        $existing->watch_percent = max((float) ($existing->watch_percent ?? 0), (float) $data['percent']);
        $existing->seconds_watched = max((int) ($existing->seconds_watched ?? 0), (int) $data['seconds']);
        $existing->status = $isCompleted ? 'completed' : 'in_progress';
        $existing->client_updated_at = Carbon::createFromTimestampMs($data['client_at']);
        $existing->save();

        return response()->json(['synced' => true]);
    }

    public function quizAttempt(Request $request)
    {
        $data = $request->validate([
            'quiz_id' => 'required|exists:quizzes,id',
            'answers' => 'required|array',
            'client_uuid' => 'required|uuid',
            'started_at' => 'required|integer',
        ]);

        // R6: dedupe — បើ sync ម្តងទៀត មិនបង្កើតស្ទួន
        if (QuizAttempt::where('client_uuid', $data['client_uuid'])->exists()) {
            return response()->json(['synced' => true, 'duplicate' => true]);
        }

        // The same rules as on the website: enrolled, published, within the time and the number of tries.
        $user = $request->user();
        $quiz = Quiz::findOrFail($data['quiz_id']);
        $sittings = app(QuizSittingService::class);
        abort_unless($quiz->type !== 'assignment' && $quiz->status === 'published' && QuizSittingService::isEnrolled($user, $quiz), 403);
        $sitting = $sittings->start($user, $quiz);
        abort_unless($sitting, 403, 'This quiz cannot be taken now.');
        $sitting->update(['client_uuid' => $data['client_uuid']]);
        $attempt = $sittings->handIn($user, $quiz, $data['client_uuid'], $data['answers']);

        return response()->json(['synced' => true, 'score' => $attempt->score, 'passed' => $attempt->passed]);
    }
}
