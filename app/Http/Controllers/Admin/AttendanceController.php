<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/** Attendance of the institution, or of the faculty the administrator works for. */
class AttendanceController extends Controller
{
    private const LOW = 80; // percent

    public function index(): Response
    {
        if (! Schema::hasTable('attendance_records')) {
            return Inertia::render('Admin/Attendance/Index', ['total' => AttendanceRecord::summary([]), 'limit' => self::LOW, 'courses' => [], 'low' => []]);
        }

        // Course is narrowed to the administrator's faculty by AdminScope.
        $courses = Course::with('teacher:id,name')->get(['id', 'title', 'title_kh', 'teacher_id'])->keyBy('id');
        $rows = DB::table('attendance_records as r')
            ->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
            ->whereIn('s.course_id', $courses->keys())
            ->groupBy('s.course_id', 'r.student_id', 'r.status')
            ->get(['s.course_id', 'r.student_id', 'r.status', DB::raw('COUNT(*) as number')]);
        $held = DB::table('attendance_sessions')->whereIn('course_id', $courses->keys())
            ->groupBy('course_id')->get(['course_id', DB::raw('COUNT(*) as number'), DB::raw('MAX(held_on) as latest')])->keyBy('course_id');
        $sum = fn ($group) => AttendanceRecord::summary($group->groupBy('status')->map->sum('number'));

        $low = $rows->groupBy(fn ($row) => $row->course_id.'-'.$row->student_id)
            ->map(fn ($group) => ['course_id' => $group->first()->course_id, 'student_id' => $group->first()->student_id] + $sum($group))
            ->filter(fn (array $row) => $row['rate'] !== null && $row['rate'] < self::LOW)
            ->sortBy('rate')->take(100);
        $names = User::whereIn('id', $low->pluck('student_id'))->get(['id', 'name', 'student_code'])->keyBy('id');

        return Inertia::render('Admin/Attendance/Index', [
            'total' => $sum($rows),
            'limit' => self::LOW,
            'courses' => $held->map(fn ($row, $id) => [
                'id' => $id,
                'title' => $courses[$id]->title,
                'title_kh' => $courses[$id]->title_kh,
                'teacher' => $courses[$id]->teacher?->name,
                'classes' => (int) $row->number,
                'latest' => substr((string) $row->latest, 0, 10),
            ] + $sum($rows->where('course_id', $id)))->sortBy('rate')->values(),
            'low' => $low->filter(fn (array $row) => isset($names[$row['student_id']]))->map(fn (array $row) => [
                'key' => $row['course_id'].'-'.$row['student_id'],
                'name' => $names[$row['student_id']]->name,
                'code' => $names[$row['student_id']]->student_code,
                'course' => $courses[$row['course_id']]->title,
                'absent' => $row['absent'],
                'rate' => $row['rate'],
            ])->values(),
        ]);
    }
}
