<?php

namespace App\Services;

use App\Models\AttendanceRequest;
use App\Models\CertificateNomination;
use App\Models\Course;
use App\Models\Payment;
use App\Models\ProfileChangeRequest;
use App\Models\ReportedContent;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\FeatureAccess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** What waits for an administrator: courses to approve, payments to check, tickets, reports, attendance requests nominations for certificates and corrections of student records to handle. */
class AdminInboxService
{
    private const LATEST = 5;

    /** @return array{counts: array<string, int>, items: list<array<string, mixed>>} */
    public static function for(User $admin): array
    {
        $access = AdminAccess::of($admin);
        $inbox = Cache::store(config('cache.default'))
            ->remember(self::key($access['faculty_id']), 60, fn () => self::read($access['faculty_id'] === null));

        // Only what this administrator may open.
        $pages = ['courses' => 'admin/course-module/approval', 'payments' => 'admin/payments', 'tickets' => 'admin/discussions/tickets', 'reports' => 'admin/discussions/reports', 'attendance' => 'admin/attendance', 'certificates' => 'admin/certificates', 'corrections' => 'admin/user-management/requests'];
        $open = array_filter($pages, fn ($uri) => FeatureAccess::adminMay($admin, $uri));

        return [
            'counts' => array_intersect_key($inbox['counts'], $open),
            'items' => array_values(array_filter($inbox['items'], fn ($item) => isset($open[$item['type']]))),
        ];
    }

    public static function forget(): void
    {
        foreach ([null, ...DB::table('faculties')->pluck('id')] as $faculty) {
            Cache::store(config('cache.default'))->forget(self::key($faculty));
        }
    }

    private static function key(?int $faculty): string
    {
        return 'admin.inbox.'.($faculty ?? 'all');
    }

    private static function read(bool $wholeInstitution): array
    {
        $courses = Course::whereIn('status', ['pending', 'pending_approval']);
        $payments = Payment::whereIn('status', ['pending', 'verifying']);
        $tickets = SupportTicket::whereNotIn('status', ['resolved', 'closed']);
        // A report has no faculty, so only whole-institution administrators handle them.
        $reports = ReportedContent::where('status', 'pending')->when(! $wholeInstitution, fn ($q) => $q->whereRaw('1 = 0'));

        AttendanceService::ready();
        $attendance = AttendanceRequest::where('status', AttendanceRequest::PENDING);

        CertificateAwardService::ready();
        $certificates = CertificateNomination::where('status', CertificateNomination::PENDING);

        $corrections = ProfileChangeRequest::where('status', 'pending');

        // One question to the database for all the counts.
        $query = DB::query();
        foreach (compact('courses', 'payments', 'tickets', 'reports', 'attendance', 'certificates', 'corrections') as $name => $rows) {
            $query->selectSub((clone $rows)->toBase()->selectRaw('count(*)'), $name);
        }
        $counts = array_map('intval', (array) $query->first());

        $items = collect();
        $add = fn (string $type, $rows, callable $describe) => $counts[$type] === 0 ? null
            : $rows->latest()->take(self::LATEST)->get()->each(fn ($row) => $items->push([
                'id' => $type.'-'.$row->id,
                'type' => $type,
                'at' => $row->created_at?->toIso8601String(),
            ] + $describe($row)));

        $add('courses', $courses->with('teacher:id,name'), fn ($row) => [
            'subject' => $row->title, 'who' => $row->teacher?->name, 'link' => '/admin/course-module/approval',
        ]);
        $add('payments', $payments->with(['student:id,name', 'course:id,title']), fn ($row) => [
            'subject' => $row->course?->title, 'who' => $row->student?->name, 'link' => '/admin/payments?tab=verification',
        ]);
        $add('tickets', $tickets, fn ($row) => [
            'subject' => $row->subject, 'who' => $row->student_name, 'link' => '/admin/discussions/tickets',
        ]);
        $add('reports', $reports, fn ($row) => [
            'subject' => $row->reason, 'who' => $row->reported_by, 'link' => '/admin/discussions/reports',
        ]);
        $add('attendance', $attendance->with(['student:id,name', 'course:id,title']), fn ($row) => [
            'subject' => $row->course?->title, 'who' => $row->student?->name, 'link' => '/admin/attendance',
        ]);
        $add('certificates', $certificates->with(['student:id,name', 'course:id,title']), fn ($row) => [
            'subject' => $row->course?->title, 'who' => $row->student?->name, 'link' => "/admin/certificates?open={$row->id}",
        ]);

        $add('corrections', $corrections->with('user:id,name'), fn ($row) => [
            'subject' => AccountService::shown($row->field_name, $row->field_name === 'id_card' ? $row->old_value : $row->new_value), 'who' => $row->user?->name, 'link' => "/admin/user-management/requests?open={$row->id}",
        ]);

        return ['counts' => $counts, 'items' => $items->sortByDesc('at')->take(12)->values()->all()];
    }
}
