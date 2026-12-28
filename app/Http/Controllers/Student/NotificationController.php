<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\StudentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The Notifications page and the bell; StudentNotificationService says what is in them. */
class NotificationController extends Controller
{
    private const TABS = ['all', 'unread', 'announcements', 'assignments'];

    public function index(Request $request): Response
    {
        $tab = $request->query('tab');

        return Inertia::render('Student/Notifications/Index', [
            'tab' => in_array($tab, self::TABS, true) ? $tab : 'all',
            'open' => is_string($request->query('open')) ? $request->query('open') : null,
            'items' => fn () => StudentNotificationService::all($request->user())['items'],
        ]);
    }

    public function apiList(Request $request): JsonResponse
    {
        return response()->json(StudentNotificationService::getForUser($request->user()));
    }

    /** Marks one as read, or as unread again. */
    public function apiMarkRead(Request $request): JsonResponse
    {
        $key = $request->input('key') ?? $request->input('id');
        if (is_scalar($key) && $key !== '') {
            $request->boolean('unread')
                ? StudentNotificationService::markUnread($request->user(), $key)
                : StudentNotificationService::markRead($request->user(), $key);
        }

        return response()->json(['success' => true]);
    }

    /** Marks the given ones as read, or all of them. */
    public function apiMarkAllRead(Request $request): JsonResponse
    {
        $keys = array_filter([...(array) $request->input('keys', []), ...(array) $request->input('ids', [])], 'is_scalar');
        StudentNotificationService::markAllRead($request->user(), array_slice($keys, 0, 500));

        return response()->json(['success' => true]);
    }
}
