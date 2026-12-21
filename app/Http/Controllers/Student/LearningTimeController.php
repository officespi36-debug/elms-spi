<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\LearningSessionActionRequest;
use App\Http\Requests\Student\LearningSessionHeartbeatRequest;
use App\Http\Requests\Student\LearningTimeFilterRequest;
use App\Http\Requests\Student\StartLearningSessionRequest;
use App\Services\LearningSessionService;
use App\Services\LearningTimeService;
use Illuminate\Http\JsonResponse;

class LearningTimeController extends Controller
{
    public function __construct(
        private readonly LearningTimeService $learningTime,
        private readonly LearningSessionService $sessions
    ) {
    }

    public function overview(LearningTimeFilterRequest $request): JsonResponse
    {
        $analytics = $this->learningTime->analytics($request->user(), $this->filters($request));
        return $this->success($analytics);
    }

    public function breakdown(LearningTimeFilterRequest $request): JsonResponse
    {
        $analytics = $this->learningTime->analytics($request->user(), $this->filters($request));
        return $this->success(['items' => $analytics['activity_breakdown']]);
    }

    public function daily(LearningTimeFilterRequest $request): JsonResponse
    {
        $analytics = $this->learningTime->analytics($request->user(), $this->filters($request));
        $items = $analytics['daily_records'];
        $page = (int) ($request->validated('page') ?? 1);
        $perPage = min(100, max(1, (int) ($request->validated('per_page') ?? 31)));
        $offset = ($page - 1) * $perPage;
        return $this->success([
            'items' => array_slice($items, $offset, $perPage),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => count($items),
                'last_page' => max(1, (int) ceil(count($items) / $perPage)),
            ],
            'timezone' => $analytics['summary']['timezone'] ?? 'Asia/Phnom_Penh',
        ]);
    }

    public function calendar(LearningTimeFilterRequest $request): JsonResponse
    {
        $analytics = $this->learningTime->analytics($request->user(), $this->filters($request));
        return $this->success([
            'calendar' => $analytics['calendar_heatmap'],
            'daily' => $analytics['daily_records'],
            'timezone' => $analytics['summary']['timezone'] ?? 'Asia/Phnom_Penh',
        ]);
    }

    public function courses(LearningTimeFilterRequest $request): JsonResponse
    {
        $analytics = $this->learningTime->analytics($request->user(), $this->filters($request));
        return $this->success(['items' => $analytics['course_progress']]);
    }

    public function insights(LearningTimeFilterRequest $request): JsonResponse
    {
        $analytics = $this->learningTime->analytics($request->user(), $this->filters($request));
        return $this->success($analytics['insights']);
    }

    public function activities(LearningTimeFilterRequest $request): JsonResponse
    {
        return $this->success($this->learningTime->activities(
            $request->user(),
            $this->filters($request),
            (int) ($request->validated('per_page') ?? 20)
        ));
    }

    public function start(StartLearningSessionRequest $request): JsonResponse
    {
        return $this->success($this->sessions->start($request->user(), $request->validated()));
    }

    public function heartbeat(LearningSessionHeartbeatRequest $request): JsonResponse
    {
        return $this->success($this->sessions->heartbeat($request->user(), $request->validated()));
    }

    public function pause(LearningSessionActionRequest $request): JsonResponse
    {
        return $this->success($this->sessions->pause($request->user(), $request->validated()));
    }

    public function stop(LearningSessionActionRequest $request): JsonResponse
    {
        return $this->success($this->sessions->stop($request->user(), $request->validated()));
    }

    private function filters(LearningTimeFilterRequest $request): array
    {
        $data = $request->validated();
        return [
            'range' => $data['range'] ?? $data['period'] ?? '7d',
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'granularity' => $data['granularity'] ?? 'daily',
            'course_id' => isset($data['course_id']) ? (int) $data['course_id'] : null,
        ];
    }

    private function success(array $data): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $data,
            'meta' => ['timezone' => 'Asia/Phnom_Penh'],
        ]);
    }
}
