<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $records = Schema::hasTable('attendance_records')
            ? AttendanceRecord::where('student_id', $request->user()->id)
                ->with('session.course:id,title,title_kh')
                ->get()
                ->filter(fn (AttendanceRecord $record) => $record->session?->course)
                ->sortByDesc(fn (AttendanceRecord $record) => $record->session->held_on->format('Y-m-d').$record->session->period)
            : collect();

        return Inertia::render('Student/Attendance/Index', [
            'courses' => $records->groupBy('session.course_id')->map(fn ($group) => [
                'id' => $group->first()->session->course_id,
                'title' => $group->first()->session->course->title,
                'title_kh' => $group->first()->session->course->title_kh,
            ] + AttendanceRecord::summary($group->countBy('status')))->values(),
            'total' => AttendanceRecord::summary($records->countBy('status')),
            'records' => $records->take(200)->map(fn (AttendanceRecord $record) => [
                'id' => $record->id,
                'course_id' => $record->session->course_id,
                'title' => $record->session->course->title,
                'title_kh' => $record->session->course->title_kh,
                'date' => $record->session->held_on->format('Y-m-d'),
                'period' => $record->session->period,
                'topic' => $record->session->topic,
                'status' => $record->status,
                'note' => $record->note,
            ])->values(),
        ]);
    }
}
