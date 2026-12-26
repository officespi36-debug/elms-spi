<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Student/Attendance/Index', AttendanceService::forStudent($request->user()) + ['maxRequests' => AttendanceService::MAX_REQUESTS]);
    }

    /** Asks the administration to correct one of the student's own records. */
    public function ask(Request $request, int $record): RedirectResponse
    {
        $data = $request->validate([
            'wanted' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'wanted.*' => 'សូមជ្រើសស្ថានភាពត្រឹមត្រូវ។ (Choose the right status.)',
            'reason.*' => 'សូមសរសេរមូលហេតុ ពី 5 ទៅ 500 តួអក្សរ។ (Write a reason of 5 to 500 characters.)',
        ]);
        AttendanceService::ask($request->user(), $record, $data['wanted'], $data['reason']);

        return back()->with('success', 'បានផ្ញើសំណើទៅរដ្ឋបាល។ (Your request was sent.)');
    }

    public function withdraw(Request $request, int $attendanceRequest): RedirectResponse
    {
        return AttendanceService::withdraw($request->user(), $attendanceRequest)
            ? back()->with('success', 'បានដកសំណើវិញ។ (Your request was withdrawn.)')
            : back()->with('error', 'សំណើនេះត្រូវបានសម្រេចរួចហើយ។ (This request has already been decided.)');
    }
}
