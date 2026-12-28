<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\StudyAdviceService;
use App\Support\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response;

/** AI Recommendations (STU-015): gaps, proposals, the student's plan. Changes answer with the page's new data. */
class RecommendationController extends Controller
{
    private const NOTES_A_DAY = 10;

    public function __construct(private StudyAdviceService $advice) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Student/AiLearningPath/Recommendations', ['advice' => $this->advice->page($request->user())]);
    }

    public function answer(Request $request): JsonResponse
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:60', 'regex:/^[a-z]+:[A-Za-z0-9-]+$/'], 'status' => ['required', 'in:accepted,dismissed,open']]);
        $this->advice->answer($request->user(), $data['key'], $data['status']);

        return $this->now($request);
    }

    public function move(Request $request, int $advice): JsonResponse
    {
        $today = now(LocalTime::TIMEZONE);
        $data = $request->validate(['day' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$today->addMonths(3)->toDateString()]]);
        $this->advice->move($request->user(), $advice, $data['day']);

        return $this->now($request);
    }

    public function note(Request $request): JsonResponse
    {
        $lang = $request->validate(['lang' => ['required', 'in:km,en']])['lang'];
        $key = 'study-note:'.$request->user()->id;
        abort_if(RateLimiter::tooManyAttempts($key, self::NOTES_A_DAY), 429, 'អ្នកបានសុំ AI សង្ខេបគ្រប់ចំនួនសម្រាប់ថ្ងៃនេះហើយ (Daily limit reached).');
        try {
            $note = $this->advice->writeNote($request->user(), $lang);
        } catch (\RuntimeException) {
            abort(503, 'សេវា AI មិនឆ្លើយតបទេឥឡូវនេះ សូមព្យាយាមម្តងទៀត (The AI service is not answering. Please try again).');
        }
        RateLimiter::hit($key, 86400);

        return response()->json(['note' => $note]);
    }

    private function now(Request $request): JsonResponse
    {
        return response()->json(['advice' => $this->advice->page($request->user())]);
    }
}
