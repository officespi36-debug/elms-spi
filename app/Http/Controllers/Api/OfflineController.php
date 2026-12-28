<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\CourseController;
use App\Models\Lesson;
use App\Services\OfflineLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lessons kept on a device, and the progress made with them while there was no internet. */
class OfflineController extends Controller
{
    public function __construct(private OfflineLearningService $offline)
    {
    }

    public function courses(Request $request): JsonResponse
    {
        return response()->json(['user' => (int) $request->user()->id, 'courses' => $this->offline->courses($request->user())]);
    }

    public function lesson(Request $request, Lesson $lesson): JsonResponse
    {
        return response()->json($this->offline->lesson($request->user(), $lesson));
    }

    /**
     * Progress made offline goes through the same rules as on the lesson page. Sending it twice changes
     * nothing: watched time only grows, and a finished lesson stays finished.
     */
    public function sync(Request $request, Lesson $lesson): JsonResponse
    {
        $data = $request->validate([
            'user' => ['required', 'integer'],
            'seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'done' => ['required', 'boolean'],
        ]);
        // Another person may have signed in on this device since.
        abort_unless((int) $data['user'] === (int) $request->user()->id, 409, 'វឌ្ឍនភាពនេះជារបស់គណនីផ្សេង (This progress belongs to another account)');

        $page = app(CourseController::class);
        $seconds = (int) $data['seconds'];
        if ($seconds > 0) {
            $saved = app()->call([$page, 'saveProgress'], ['request' => $request, 'lesson' => $lesson]);
            if ($saved->getStatusCode() >= 400) {
                return $this->refused($saved);
            }
        }
        if (! $data['done']) {
            return response()->json(['state' => 'saved']);
        }
        $finished = app()->call([$page, 'completeLesson'], ['request' => $request, 'lesson' => $lesson]);

        return $finished->getStatusCode() >= 400 ? $this->refused($finished) : response()->json(['state' => 'done']);
    }

    private function refused(JsonResponse $answer): JsonResponse
    {
        $why = $answer->getData(true);

        return response()->json(['state' => 'refused', 'reason' => $why['reason'] ?? 'មេរៀននេះមិនបើកសម្រាប់អ្នកទៀតទេ។ (This lesson is no longer open to you.)', 'key' => $why['reason_key'] ?? 'closed']);
    }
}
