<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\Setting;
use App\Services\AiTutorChatService;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

/** How many questions a student may ask the AI in a day, and how many were asked. */
class AiUsageController extends Controller
{
    private const DAYS = 7;

    public function index(AiTutorChatService $chat): Response
    {
        $chat->ensureTablesExist();
        $limit = $chat->getDailyQuotaLimit();

        // Answers since the start of each day, in one question to the database; a day is the difference with the next.
        $starts = array_map(AiTutorChatService::dayStart(...), range(0, self::DAYS - 1));
        $since = AiTutorChatService::aiAnswers()->toBase()->where('created_at', '>=', end($starts))
            ->selectRaw(implode(', ', array_map(fn (int $i) => "SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS d{$i}", array_keys($starts))), $starts)
            ->first();
        $days = array_map(fn (int $i) => [
            'date' => $starts[$i]->copy()->setTimezone(DashboardAnalyticsService::TIMEZONE)->toDateString(),
            'answers' => (int) $since->{"d{$i}"} - ($i ? (int) $since->{'d'.($i - 1)} : 0),
        ], array_keys($starts));

        $today = AiTutorChatService::aiAnswers()->toBase()->where('ai_messages.created_at', '>=', $starts[0])
            ->join('ai_conversations', 'ai_conversations.id', '=', 'ai_messages.conversation_id')
            ->groupBy('ai_conversations.user_id')->selectRaw('COUNT(*) AS answers')->pluck('answers');

        return Inertia::render('Admin/AiUsage/Index', [
            'limit' => $limit,
            'days' => array_reverse($days),
            'spent' => AiTutorChatService::allowanceSpent(),
            'share' => (int) round($chat->allowanceShare() * 100),
            'paid' => match (true) {
                $chat->openAiKey() !== '' => 'on',
                Cache::has('openai_refused') => Cache::get('openai_refused'), // 'key' or 'credit'
                default => 'off',
            },
            'students' => $today->count(),
            'reached' => $today->filter(fn ($n) => $n >= $limit)->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $limit = (int) $request->validate(['limit' => ['required', 'integer', 'min:10', 'max:500']], [
            'limit.*' => 'សូមសរសេរចំនួនពី 10 ដល់ 500 (Write a number from 10 to 500)',
        ])['limit'];
        Setting::set(AiTutorChatService::QUOTA_SETTING, $limit);

        AuthLog::create([
            'user_id' => $request->user()->id,
            'email' => $request->user()->email,
            'ip_address' => $request->ip(),
            'status' => 'audit',
            'device' => 'AI Usage',
            'browser' => "AI questions a day for each student: {$limit}",
        ]);

        return back();
    }
}
