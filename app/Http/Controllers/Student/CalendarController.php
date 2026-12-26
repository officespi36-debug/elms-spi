<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\StudentCalendarService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Student/Calendar/Index', ['items' => StudentCalendarService::items($request->user())]);
    }

    /** The whole calendar, or one item of it, as a file for the student's phone or Google Calendar. */
    public function export(Request $request)
    {
        $items = collect(StudentCalendarService::items($request->user()));
        if ($request->filled('item')) {
            $items = $items->where('key', (string) $request->query('item'))->values();
            abort_if($items->isEmpty(), 404);
        }

        return response(StudentCalendarService::file($items->all(), $request->query('lang') !== 'en'), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="spilms-calendar.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
