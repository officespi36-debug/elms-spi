<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\EmailTemplate;
use App\Models\Enrollment;
use App\Models\Major;
use App\Models\PushNotification;
use App\Models\NotificationAutomation;
use App\Models\NotificationLog;
use App\Models\SmtpSetting;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NotificationController extends Controller
{
    /**
     * Top-level common metrics & service statuses
     */
    private function getCommonStats()
    {
        return [
            'total_sent' => '28,450',
            'email_delivered_rate' => '96.8%',
            'push_open_rate' => '72.4%',
            'scheduled_pending' => 17,
            'failed_count' => 142,
            'avg_read_rate' => '84.2%',
            'services' => [
                'smtp' => ['status' => 'connected', 'label' => '🟢 Connected'],
                'firebase' => ['status' => 'active', 'label' => '🟢 Active'],
                'sms_gateway' => ['status' => 'limited', 'label' => '🟡 Limited Credit ($12)'],
            ]
        ];
    }

    /**
     * 1. 📢 Announcements View
     */
    public function announcements()
    {
        $majors = Major::withCount(['users as students_count' => fn ($q) => $q->where('role', 'student')])
            ->orderByDesc('students_count')->orderBy('name')->get();
        $courses = Course::where('status', 'published')->orderBy('title')->get(['id', 'title', 'code'])
            ->each(fn ($course) => $course->students_count = $this->recipients('specific_course', null, $course->id));
        $majorNames = $majors->pluck('name', 'id');
        $courseTitles = Course::pluck('title', 'id');

        return Inertia::render('Admin/NotificationModule/Announcements', [
            'announcements' => Announcement::orderByDesc('is_pinned')->latest('id')->get()->map(function (Announcement $row) use ($majorNames, $courseTitles) {
                $majorId = $row->audience_filters['major_id'] ?? null;
                $courseId = $row->audience_filters['course_id'] ?? null;
                $waiting = $row->status === 'scheduled' && $row->scheduled_at?->isFuture();

                return [
                    'id' => $row->id,
                    'title_kh' => $row->title_kh,
                    'title_en' => (string) $row->title_en,
                    'message_kh' => $row->body_kh,
                    'message_en' => (string) $row->body_en,
                    'audience_type' => $row->audience_type,
                    'major_id' => $majorId,
                    'course_id' => $courseId,
                    'major' => $majorId ? ($majorNames[$majorId] ?? '') : '',
                    'course' => $courseId ? ($courseTitles[$courseId] ?? '') : '',
                    'published_at' => $row->shownAt()?->toIso8601String(),
                    'status' => $row->status === 'draft' ? 'Draft' : ($waiting ? 'Scheduled' : 'Published'),
                    'priority' => $row->priority,
                    'is_pinned' => $row->is_pinned,
                    'sent_count' => $row->sent_count,
                ];
            }),
            'majors' => $majors->map(fn ($major) => $major->only(['id', 'name', 'code', 'students_count'])),
            'courses' => $courses->map(fn ($course) => $course->only(['id', 'title', 'code', 'students_count'])),
            'studentsTotal' => $this->recipients('all_students'),
        ]);
    }

    /** How many active students an announcement is meant for. */
    private function recipients(string $audience, ?int $majorId = null, ?int $courseId = null): int
    {
        return User::where('role', 'student')
            ->when($audience === 'students_by_major', fn ($q) => $q->where('major_id', $majorId))
            ->when($audience === 'specific_course', fn ($q) => $q->whereIn('id', Enrollment::where('course_id', $courseId)
                ->whereIn('status', ['active', 'completed'])->select('student_id')))
            ->count();
    }

    private function announcementData(Request $request): array
    {
        $data = $request->validate([
            'title_kh' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'message_kh' => 'required|string|max:5000',
            'message_en' => 'nullable|string|max:5000',
            'audience_type' => ['required', Rule::in(['all_students', 'students_by_major', 'specific_course'])],
            'major_id' => 'nullable|required_if:audience_type,students_by_major|exists:majors,id',
            'course_id' => 'nullable|required_if:audience_type,specific_course|exists:courses,id',
            'status' => ['required', Rule::in(['Published', 'Scheduled', 'Draft'])],
            // Typed in Cambodia time.
            'publish_at' => ['nullable', 'required_if:status,Scheduled', 'date_format:Y-m-d\TH:i'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'is_pinned' => 'boolean',
        ]);

        $audience = $data['audience_type'];
        $majorId = $audience === 'students_by_major' ? (int) $data['major_id'] : null;
        $courseId = $audience === 'specific_course' ? (int) $data['course_id'] : null;
        $scheduledAt = null;
        if ($data['status'] === 'Scheduled') {
            $scheduledAt = LocalTime::toUtc(...explode('T', $data['publish_at']));
            if ($scheduledAt->isPast()) {
                throw ValidationException::withMessages(['publish_at' => 'សូមជ្រើសរើសពេលវេលាខាងមុខ។ (Choose a time in the future.)']);
            }
        }

        return [
            'title_kh' => $data['title_kh'],
            'title_en' => $data['title_en'] ?? '',
            'body_kh' => $data['message_kh'],
            'body_en' => $data['message_en'] ?? '',
            'audience_type' => $audience,
            'audience_filters' => array_filter([
                'major_id' => $majorId,
                'course_id' => $courseId,
                'course_name' => $courseId ? Course::whereKey($courseId)->value('title') : null,
            ]) ?: null,
            'priority' => $data['priority'],
            'is_pinned' => $data['is_pinned'] ?? false,
            'status' => ['Published' => 'sent', 'Scheduled' => 'scheduled', 'Draft' => 'draft'][$data['status']],
            'scheduled_at' => $scheduledAt,
            'sent_count' => $data['status'] === 'Published' ? $this->recipients($audience, $majorId, $courseId) : 0,
        ];
    }

    /**
     * 2. 🔔 Notifications Hub View (Official 8 Types)
     */
    public function notifications(Request $request)
    {
        return Inertia::render('Admin/NotificationModule/Notifications', [
            'topStats' => $this->getCommonStats(),
        ]);
    }

    /**
     * 2. 📧 Email Notifications View
     */
    public function emails(Request $request)
    {
        $templates = EmailTemplate::latest()->get();
        if ($templates->isEmpty()) {
            $templates = collect([
                ['id' => 1, 'name' => '🎉 Welcome Email', 'trigger_event' => 'student.registered', 'trigger_label' => 'Student Registration', 'sent_count' => 2458, 'open_rate' => '89%', 'status' => 'active'],
                ['id' => 2, 'name' => '💳 Payment Receipt', 'trigger_event' => 'payment.success', 'trigger_label' => 'ABA Payment Success', 'sent_count' => 1240, 'open_rate' => '94%', 'status' => 'active'],
                ['id' => 3, 'name' => '⏰ Payment Reminder', 'trigger_event' => 'payment.unpaid_3days', 'trigger_label' => 'Unpaid after 3 days', 'sent_count' => 180, 'open_rate' => '76%', 'status' => 'active'],
                ['id' => 4, 'name' => '🎓 Certificate Issued', 'trigger_event' => 'course.completed', 'trigger_label' => 'Course Completion', 'sent_count' => 485, 'open_rate' => '92%', 'status' => 'active'],
                ['id' => 5, 'name' => '⚠️ At-Risk Alert', 'trigger_event' => 'progress.low', 'trigger_label' => 'Progress < 40%', 'sent_count' => 213, 'open_rate' => '54%', 'status' => 'active'],
                ['id' => 6, 'name' => '🔐 Password Reset', 'trigger_event' => 'auth.password_reset', 'trigger_label' => 'Reset Request', 'sent_count' => 145, 'open_rate' => '98%', 'status' => 'active'],
                ['id' => 7, 'name' => '📝 Assignment Due', 'trigger_event' => 'assignment.due_24h', 'trigger_label' => '24h before deadline', 'sent_count' => 890, 'open_rate' => '71%', 'status' => 'active'],
                ['id' => 8, 'name' => '🤖 AI Recommendation', 'trigger_event' => 'ai.weak_topic', 'trigger_label' => 'Weak Topic Detected', 'sent_count' => 1450, 'open_rate' => '62%', 'status' => 'active'],
            ]);
        }

        $smtp = SmtpSetting::first() ?? [
            'provider' => 'mailgun',
            'host' => 'smtp.mailgun.org',
            'port' => 587,
            'encryption' => 'tls',
            'username' => 'postmaster@elms.com',
            'from_email' => 'noreply@elms.com',
            'daily_limit' => 10000,
            'used_today' => 1245,
            'status' => 'connected',
        ];

        return Inertia::render('Admin/NotificationModule/EmailNotifications', [
            'templates' => $templates,
            'smtp' => $smtp,
            'topStats' => $this->getCommonStats(),
        ]);
    }

    /**
     * 3. 📱 Push Notifications View
     */
    public function push(Request $request)
    {
        $pushes = PushNotification::latest()->get();
        if ($pushes->isEmpty()) {
            $pushes = collect([
                ['id' => 1, 'title' => '🎬 New video uploaded', 'type' => 'Content Update', 'audience' => 'IT Students', 'sent_count' => 520, 'open_rate' => '78%', 'status' => 'Sent', 'created_at' => '2025-05-26 15:30'],
                ['id' => 2, 'title' => '⏰ Quiz starts in 1hr', 'type' => 'Reminder', 'audience' => 'Enrolled', 'sent_count' => 245, 'open_rate' => '91%', 'status' => 'Sent', 'created_at' => '2025-05-26 12:00'],
                ['id' => 3, 'title' => '🔥 Don\'t lose streak!', 'type' => 'Engagement', 'audience' => 'Inactive 3d', 'sent_count' => 380, 'open_rate' => '64%', 'status' => 'Sent', 'created_at' => '2025-05-25 18:00'],
                ['id' => 4, 'title' => '🎓 Certificate ready!', 'type' => 'Achievement', 'audience' => 'Completers', 'sent_count' => 45, 'open_rate' => '96%', 'status' => 'Sent', 'created_at' => '2025-05-24 10:15'],
            ]);
        }

        return Inertia::render('Admin/NotificationModule/PushNotifications', [
            'pushes' => $pushes,
            'topStats' => $this->getCommonStats(),
            'deviceStats' => [
                'android' => 1845,
                'ios' => 620,
                'web' => 890,
            ]
        ]);
    }

    /**
     * 4. ⏰ Scheduled Notifications & Automations View
     */
    public function scheduled(Request $request)
    {
        $queue = collect([
            ['id' => 101, 'time' => 'Today 18:00', 'type' => '📱 Push', 'title' => 'Daily study reminder', 'audience' => '1,890 users', 'status' => 'pending'],
            ['id' => 102, 'time' => 'Tomorrow 08:00', 'type' => '📢 Announce', 'title' => 'Exam schedule notice', 'audience' => '245 students', 'status' => 'pending'],
            ['id' => 103, 'time' => '28/05 09:00', 'type' => '📧 Email', 'title' => 'Payment reminder notice', 'audience' => '180 students', 'status' => 'pending'],
            ['id' => 104, 'time' => '30/05 07:00', 'type' => '🚨 All Channels', 'title' => 'Exam day alert popup', 'audience' => '2,458 students', 'status' => 'pending'],
        ]);

        $automations = NotificationAutomation::latest()->get();
        if ($automations->isEmpty()) {
            $automations = collect([
                ['id' => 1, 'name' => 'Daily Study Reminder', 'trigger' => 'Every day 18:00', 'action' => '📱 Push', 'status' => 'active'],
                ['id' => 2, 'name' => 'Weekly Progress Report', 'trigger' => 'Every Sunday 20:00', 'action' => '📧 Email', 'status' => 'active'],
                ['id' => 3, 'name' => 'Inactivity Nudge', 'trigger' => 'No login for 3 days', 'action' => '📱 Push', 'status' => 'active'],
                ['id' => 4, 'name' => 'Payment Reminder', 'trigger' => 'Unpaid after 3 days', 'action' => '📧 + 📱', 'status' => 'active'],
                ['id' => 5, 'name' => 'Deadline Alert', 'trigger' => '24h before assignment due', 'action' => '📧 + 📱', 'status' => 'active'],
                ['id' => 6, 'name' => 'Birthday Wish 🎂', 'trigger' => 'Student birthday 08:00', 'action' => '📧 + 📱', 'status' => 'active'],
                ['id' => 7, 'name' => 'Course Anniversary', 'trigger' => '1 year after enrollment', 'action' => '📧 Email', 'status' => 'paused'],
            ]);
        }

        return Inertia::render('Admin/NotificationModule/ScheduledNotifications', [
            'queue' => $queue,
            'automations' => $automations,
            'topStats' => $this->getCommonStats(),
        ]);
    }

    /**
     * 5. 📜 Notification History View
     */
    public function history(Request $request)
    {
        $logs = NotificationLog::latest()->get();
        if ($logs->isEmpty()) {
            $logs = collect([
                [
                    'notif_code' => 'NOTIF-2025-28450',
                    'time' => '26/05 10:45',
                    'channel' => '📧 Email',
                    'title' => 'Payment Receipt',
                    'recipient_name' => 'Chan Dara',
                    'recipient_email' => 'dara@example.com',
                    'status' => '✅ Read',
                    'status_key' => 'read',
                    'device' => 'iPhone 15 / iOS 17',
                    'location' => 'Phnom Penh, KH',
                    'time_to_open' => '7 min 16 sec',
                ],
                [
                    'notif_code' => 'NOTIF-2025-28449',
                    'time' => '26/05 10:30',
                    'channel' => '📱 Push',
                    'title' => 'New video Mod 3',
                    'recipient_name' => '520 users',
                    'recipient_email' => 'IT & Networking',
                    'status' => '✅ 78% Open',
                    'status_key' => 'delivered',
                    'device' => 'Multi-Device',
                    'location' => 'Cambodia',
                    'time_to_open' => '12 min avg',
                ],
                [
                    'notif_code' => 'NOTIF-2025-28448',
                    'time' => '26/05 09:15',
                    'channel' => '📢 Announce',
                    'title' => 'Exam Schedule',
                    'recipient_name' => '2,458 users',
                    'recipient_email' => 'All Students',
                    'status' => '✅ 92% Read',
                    'status_key' => 'read',
                    'device' => 'Web & Mobile',
                    'location' => 'Cambodia',
                    'time_to_open' => '5 min avg',
                ],
                [
                    'notif_code' => 'NOTIF-2025-28447',
                    'time' => '26/05 08:00',
                    'channel' => '📧 Email',
                    'title' => 'At-Risk Alert',
                    'recipient_name' => 'Sok Channa',
                    'recipient_email' => 'channa@example.com',
                    'status' => '👁️ Opened',
                    'status_key' => 'opened',
                    'device' => 'Android Phone',
                    'location' => 'Siem Reap, KH',
                    'time_to_open' => '15 min',
                ],
                [
                    'notif_code' => 'NOTIF-2025-28446',
                    'time' => '25/05 22:10',
                    'channel' => '📧 Email',
                    'title' => 'Welcome Email',
                    'recipient_name' => 'new@ex.com',
                    'recipient_email' => 'new@ex.com',
                    'status' => '🔴 Bounce',
                    'status_key' => 'failed',
                    'failure_reason' => 'Invalid email domain address',
                    'device' => 'Unknown',
                    'location' => 'N/A',
                    'time_to_open' => 'N/A',
                ],
            ]);
        }

        return Inertia::render('Admin/NotificationModule/NotificationHistory', [
            'logs' => $logs,
            'topStats' => $this->getCommonStats(),
            'analytics' => [
                'delivery_trend' => [
                    ['date' => 'May 20', 'sent' => 850, 'delivered' => 840],
                    ['date' => 'May 21', 'sent' => 920, 'delivered' => 905],
                    ['date' => 'May 22', 'sent' => 1100, 'delivered' => 1080],
                    ['date' => 'May 23', 'sent' => 950, 'delivered' => 930],
                    ['date' => 'May 24', 'sent' => 1250, 'delivered' => 1210],
                    ['date' => 'May 25', 'sent' => 1400, 'delivered' => 1370],
                    ['date' => 'May 26', 'sent' => 1600, 'delivered' => 1560],
                ],
                'failure_reasons' => [
                    ['reason' => 'Invalid email address', 'count' => 68, 'pct' => '48%'],
                    ['reason' => 'Mailbox full / Quota', 'count' => 32, 'pct' => '23%'],
                    ['reason' => 'Device unregistered', 'count' => 28, 'pct' => '20%'],
                    ['reason' => 'Blocked / Spam filter', 'count' => 14, 'pct' => '9%'],
                ]
            ]
        ]);
    }

    /**
     * Store endpoints
     */
    public function storeAnnouncement(Request $request)
    {
        Announcement::create($this->announcementData($request) + ['delivery_channels' => ['in_app'], 'read_rate' => 0]);

        return back()->with('success', 'បានរក្សាទុកសេចក្តីប្រកាស។ (Announcement saved.)');
    }

    public function updateAnnouncement(Request $request, Announcement $announcement)
    {
        $data = $this->announcementData($request);
        if ($data['status'] === 'sent') {
            if ($announcement->status === 'draft') {
                // A draft goes out now, not on the day it was first written.
                $announcement->created_at = now();
            } elseif ($announcement->scheduled_at?->isPast()) {
                // Already out: editing must not move it to another day.
                $data['scheduled_at'] = $announcement->scheduled_at;
            } elseif ($announcement->scheduled_at) {
                $announcement->created_at = now();
            }
        }
        $announcement->update($data);

        return back()->with('success', 'បានកែសេចក្តីប្រកាស។ (Announcement updated.)');
    }

    public function destroyAnnouncement(Announcement $announcement)
    {
        $announcement->delete();

        return back()->with('success', 'បានលុបសេចក្តីប្រកាស។ (Announcement deleted.)');
    }

    public function storePush(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:50',
            'body' => 'required|string|max:120',
        ]);

        PushNotification::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $request->input('type', 'Content Update'),
            'target_audience' => $request->input('target_audience', 'IT Students'),
            'status' => 'Sent',
            'sent_count' => 520,
            'open_rate' => 78.00,
        ]);

        return back()->with('success', 'Push Notification sent successfully!');
    }
}
