<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AttendanceRequest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Attendance: teachers mark it, students read it and may ask for a correction, administrators decide. */
class AttendanceService
{
    /** How often a student may ask about the same class. */
    public const MAX_REQUESTS = 3;

    /** A student page shows this many classes; the numbers always count all of them. */
    private const SHOWN = 400;

    public static function createSchema(): void
    {
        if (! Schema::hasTable('attendance_records')) {
            (require database_path('migrations/2026_12_25_220000_create_attendance_tables.php'))->up();
        }
        if (! Schema::hasTable('attendance_requests')) {
            Schema::create('attendance_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('record_id')->constrained('attendance_records')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                $table->string('from_status', 10);
                $table->string('wanted', 10);
                $table->string('reason', 500);
                $table->string('status', 10)->default(AttendanceRequest::PENDING)->index();
                $table->string('result', 10)->nullable(); // what the record became
                $table->string('answer', 300)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /** Call before opening a transaction: creating a table would end the transaction in MySQL. */
    public static function ready(): void
    {
        StoredFiles::ensure('attendance_requests', fn () => Schema::hasTable('attendance_requests'), fn () => self::createSchema());
    }

    /** @return array{total: array, courses: list<array>, unconfirmed: int, records: list<array>} */
    public static function forStudent(User $student): array
    {
        self::ready();
        $rows = DB::table('attendance_records as r')
            ->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
            ->join('courses as c', 'c.id', '=', 's.course_id')
            ->leftJoin('users as u', 'u.id', '=', 's.taken_by')
            ->where('r.student_id', $student->id)
            ->orderByDesc('s.held_on')->orderByDesc('s.period')->orderByDesc('r.id')
            ->get(['r.id', 'r.status', 'r.note', 's.course_id', 's.held_on', 's.period', 's.topic', 'c.title', 'c.title_kh', 'u.name as teacher', 'u.name_kh as teacher_kh']);
        $requests = $rows->isEmpty() ? collect() : AttendanceRequest::where('student_id', $student->id)->orderByDesc('id')->get()->groupBy('record_id');
        // The student's courses too, so that one without a register yet says whom it waits for.
        $enrolled = DB::table('enrollments as e')
            ->join('courses as c', 'c.id', '=', 'e.course_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.teacher_id')
            ->where('e.student_id', $student->id)
            ->get(['c.id as course_id', 'c.title', 'c.title_kh', 'e.status', 'u.name as teacher', 'u.name_kh as teacher_kh'])->groupBy('status');
        $marked = $rows->groupBy('course_id');
        $open = ($enrolled->get('active') ?? collect())->unique('course_id')->reject(fn ($row) => $marked->has($row->course_id));

        return [
            'total' => AttendanceRecord::summary($rows->countBy('status')),
            'unconfirmed' => ($enrolled->get('pending_payment') ?? collect())->count(),
            'courses' => $marked->map(fn (Collection $group, $id) => [
                'id' => (int) $id,
                'title' => $group[0]->title,
                'title_kh' => $group[0]->title_kh,
                'classes' => $group->count(),
                'teacher' => $group[0]->teacher,
                'teacher_kh' => $group[0]->teacher_kh,
            ] + AttendanceRecord::summary($group->countBy('status')))->sortBy('title')->values()
                ->concat($open->sortBy('title')->map(fn ($row) => [
                    'id' => (int) $row->course_id,
                    'title' => $row->title,
                    'title_kh' => $row->title_kh,
                    'classes' => 0,
                    'teacher' => $row->teacher,
                    'teacher_kh' => $row->teacher_kh,
                ] + AttendanceRecord::summary([])))->values()->all(),
            'records' => $rows->take(self::SHOWN)->map(fn ($row) => [
                'id' => (int) $row->id,
                'course_id' => (int) $row->course_id,
                'title' => $row->title,
                'title_kh' => $row->title_kh,
                'date' => substr((string) $row->held_on, 0, 10),
                'period' => (int) $row->period,
                'topic' => $row->topic,
                'status' => $row->status,
                'note' => $row->note,
                'teacher' => $row->teacher,
                'teacher_kh' => $row->teacher_kh,
                'requests' => $requests->get($row->id, collect())->map(fn (AttendanceRequest $request) => self::describe($request))->values()->all(),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function describe(AttendanceRequest $request): array
    {
        return $request->only(['id', 'from_status', 'wanted', 'reason', 'status', 'result', 'answer']) + [
            'asked_at' => $request->created_at?->toIso8601String(),
            'reviewed_at' => $request->reviewed_at?->toIso8601String(),
        ];
    }

    public static function ask(User $student, int $recordId, string $wanted, string $reason): void
    {
        self::ready();
        DB::transaction(function () use ($student, $recordId, $wanted, $reason) {
            // Locked, so that two clicks at once cannot ask twice.
            $record = AttendanceRecord::where('student_id', $student->id)->lockForUpdate()->findOrFail($recordId);
            $earlier = AttendanceRequest::where('record_id', $record->id)->get();
            $refuse = fn (string $message) => throw ValidationException::withMessages(['wanted' => $message]);
            if ($earlier->contains('status', AttendanceRequest::PENDING)) {
                $refuse('សំណើមុនកំពុងរង់ចាំពិនិត្យ។ (Your earlier request is still waiting.)');
            }
            if ($earlier->count() >= self::MAX_REQUESTS) {
                $refuse('អ្នកបានស្នើអំពីថ្នាក់នេះគ្រប់ចំនួនហើយ។ (You cannot ask about this class again.)');
            }
            if ($wanted === $record->status) {
                $refuse('ស្ថានភាពនេះដូចនឹងកំណត់ត្រាស្រាប់។ (The record already says this.)');
            }
            AttendanceRequest::create([
                'record_id' => $record->id,
                'student_id' => $student->id,
                'course_id' => $record->session->course_id,
                'from_status' => $record->status,
                'wanted' => $wanted,
                'reason' => $reason,
                'status' => AttendanceRequest::PENDING,
            ]);
        });
        AdminInboxService::forget();
    }

    public static function withdraw(User $student, int $requestId): bool
    {
        self::ready();
        $gone = AttendanceRequest::where('student_id', $student->id)->where('status', AttendanceRequest::PENDING)->whereKey($requestId)->delete() > 0;
        AdminInboxService::forget();

        return $gone;
    }

    /** Null refuses the request, a status is what the record becomes. False when it was decided already. */
    public static function decide(AttendanceRequest $request, User $reviewer, ?string $result, ?string $answer): bool
    {
        $done = DB::transaction(function () use ($request, $reviewer, $result, $answer) {
            $request = AttendanceRequest::whereKey($request->id)->lockForUpdate()->first();
            if ($request?->status !== AttendanceRequest::PENDING) {
                return false;
            }
            if ($result) {
                AttendanceRecord::whereKey($request->record_id)->update(['status' => $result]);
            }
            $request->update([
                'status' => $result ? AttendanceRequest::APPROVED : AttendanceRequest::REJECTED,
                'result' => $result,
                'answer' => $answer,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            return true;
        });
        self::tell([$request->student_id]);

        return $done;
    }

    /** What an administrator decided stays: a register saved again does not undo it. @return list<int> record ids */
    public static function settled(iterable $recordIds): array
    {
        return AttendanceRequest::whereIn('record_id', $recordIds)->where('status', AttendanceRequest::APPROVED)
            ->whereHas('reviewer', fn ($user) => $user->where('role', 'admin'))
            ->pluck('record_id')->map(fn ($id) => (int) $id)->all();
    }

    /** These students see the change on their next page. */
    public static function tell(iterable $studentIds): void
    {
        $dashboards = app(DashboardAnalyticsService::class);
        foreach ($studentIds as $id) {
            $dashboards->invalidateUserCache((int) $id);
            Cache::forget("student_notif_payload_{$id}");
        }
    }
}
