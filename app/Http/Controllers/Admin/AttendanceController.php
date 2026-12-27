<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceRequest;
use App\Models\Course;
use App\Models\User;
use App\Services\AttendanceService;
use App\Support\FeatureAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Attendance of the institution, or of the faculty the administrator works for. */
class AttendanceController extends Controller
{
    private const LOW = 80; // percent

    private const DECIDED = 50;

    public function index(Request $request): Response
    {
        AttendanceService::ready();

        // Course is narrowed to the administrator's faculty by AdminScope.
        $courses = Course::with('teacher:id,name')->get(['id', 'title', 'title_kh', 'teacher_id'])->keyBy('id');
        $rows = DB::table('attendance_records as r')
            ->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
            ->whereIn('s.course_id', $courses->keys())
            ->groupBy('s.course_id', 'r.student_id', 'r.status')
            ->get(['s.course_id', 'r.student_id', 'r.status', DB::raw('COUNT(*) as number')]);
        $held = DB::table('attendance_sessions')->whereIn('course_id', $courses->keys())
            ->groupBy('course_id')->get(['course_id', DB::raw('COUNT(*) as number'), DB::raw('MAX(held_on) as latest')])->keyBy('course_id');
        // Courses that students take but whose register nobody has opened yet.
        $students = DB::table('enrollments')->whereIn('course_id', $courses->keys()->diff($held->keys()))->where('status', 'active')
            ->groupBy('course_id')->pluck(DB::raw('COUNT(DISTINCT student_id)'), 'course_id');
        $sum = fn ($group) => AttendanceRecord::summary($group->groupBy('status')->map->sum('number'));

        $low = $rows->groupBy(fn ($row) => $row->course_id.'-'.$row->student_id)
            ->map(fn ($group) => ['course_id' => $group->first()->course_id, 'student_id' => $group->first()->student_id] + $sum($group))
            ->filter(fn (array $row) => $row['rate'] !== null && $row['rate'] < self::LOW)
            ->sortBy('rate')->take(100);
        $names = User::whereIn('id', $low->pluck('student_id'))->get(['id', 'name', 'name_kh', 'student_code'])->keyBy('id');

        return Inertia::render('Admin/Attendance/Index', [
            'requests' => $this->requests(),
            'mayDecide' => FeatureAccess::adminMay($request->user(), 'admin/attendance', false),
            'total' => $sum($rows),
            'unmarked' => $students->map(fn ($number, $id) => [
                'id' => $id,
                'title' => $courses[$id]->title,
                'title_kh' => $courses[$id]->title_kh,
                'teacher' => $courses[$id]->teacher?->name,
                'students' => (int) $number,
            ])->sortByDesc('students')->values(),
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
                'name_kh' => $names[$row['student_id']]->name_kh,
                'code' => $names[$row['student_id']]->student_code,
                'course' => $courses[$row['course_id']]->title,
                'course_kh' => $courses[$row['course_id']]->title_kh,
                'absent' => $row['absent'],
                'rate' => $row['rate'],
            ])->values(),
        ]);
    }

    /** Approves a request with the status the record gets, or refuses it with a reason. */
    public function decide(Request $request, AttendanceRequest $attendanceRequest): RedirectResponse
    {
        $data = $request->validate([
            'approve' => ['required', 'boolean'],
            'result' => ['exclude_unless:approve,true', 'required', Rule::in(AttendanceRecord::STATUSES)],
            'answer' => ['nullable', 'required_if:approve,false', 'string', 'max:300'],
        ], ['answer.required_if' => 'សូមសរសេរមូលហេតុដែលបដិសេធ។ (Write why the request is refused.)']);

        if (isset($data['result']) && $data['result'] === $attendanceRequest->record?->status) {
            throw ValidationException::withMessages(['result' => 'កំណត់ត្រាមានស្ថានភាពនេះស្រាប់។ (The record already says this.)']);
        }

        return AttendanceService::decide($attendanceRequest, $request->user(), $data['result'] ?? null, $data['answer'] ?? null)
            ? back()->with('success', 'បានរក្សាទុកការសម្រេច។ (The decision was saved.)')
            : back()->with('error', 'សំណើនេះត្រូវបានសម្រេចរួចហើយ។ (This request has already been decided.)');
    }

    /** All that wait, oldest first, then the latest decisions. */
    private function requests(): array
    {
        $with = ['student:id,name,name_kh,student_code', 'course:id,title,title_kh', 'reviewer:id,name', 'record.session.teacher:id,name'];
        $waiting = AttendanceRequest::where('status', AttendanceRequest::PENDING)->with($with)->orderBy('id')->limit(200)->get();
        $decided = AttendanceRequest::where('status', '!=', AttendanceRequest::PENDING)->with($with)->latest('reviewed_at')->limit(self::DECIDED)->get();

        return $waiting->concat($decided)->filter(fn (AttendanceRequest $row) => $row->record?->session)->map(fn (AttendanceRequest $row) => AttendanceService::describe($row) + [
            'student' => $row->student?->name,
            'student_kh' => $row->student?->name_kh,
            'code' => $row->student?->student_code,
            'title' => $row->course?->title,
            'title_kh' => $row->course?->title_kh,
            'date' => $row->record->session->held_on->format('Y-m-d'),
            'period' => $row->record->session->period,
            'topic' => $row->record->session->topic,
            'now' => $row->record->status,
            'note' => $row->record->note,
            'teacher' => $row->record->session->teacher?->name,
            'reviewer' => $row->reviewer?->name,
        ])->values()->all();
    }
}
