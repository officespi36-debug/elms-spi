<?php

namespace App\Services;

use App\Models\Course;
use App\Models\DiscussionComment;
use App\Models\DiscussionThread;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\StudentQuestion;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Questions, course topics and support requests, as the student, the teacher and the office see them.
 * All sides read the same rows through this class, so they always agree.
 */
class DiscussionDesk
{
    public const TICKET_CATEGORIES = ['Payment', 'Account', 'Course Access', 'Bug', 'General'];

    public function __construct(private DiscussionEngagementService $engagement)
    {
    }

    // ---------------------------------------------------------------- questions

    public function question(StudentQuestion $q, array $voted = []): array
    {
        // The title is the first line of the text.
        [$title, $detail] = array_pad(preg_split("/\r\n|\n|\r/", (string) $q->question_text, 2), 2, '');
        $answered = trim((string) $q->final_answer) !== '';

        return [
            'id'          => (int) $q->id,
            'code'        => $q->question_code,
            'title'       => trim($title),
            'detail'      => trim($detail),
            'student'     => $q->student?->name ?: $q->student_name,
            'student_kh'  => $q->student?->name_kh ?: ($q->student?->name ?: $q->student_name),
            'course_id'   => $q->course_id ? (int) $q->course_id : null,
            'course'      => $q->course?->title ?: $q->course_name,
            'course_kh'   => $q->course?->title_kh ?: ($q->course?->title ?: $q->course_name),
            'lesson'      => $q->lesson?->title,
            'lesson_kh'   => $q->lesson?->kh_title ?: $q->lesson?->title,
            'lesson_href' => $q->lesson_id && $q->course_id ? "/student/courses/{$q->course_id}/lessons/{$q->lesson_id}" : null,
            'state'       => $answered ? ($q->status === 'solved' ? 'solved' : 'answered') : 'waiting',
            'urgent'      => in_array($q->priority, ['high', 'urgent'], true),
            'answer'      => $answered ? $q->final_answer : null,
            'answered_by' => $answered ? $q->answered_by : null,
            'shared'      => (bool) $q->is_faq,
            'helpful'     => (int) $q->helpful_votes,
            'is_helpful'  => isset($voted[(int) $q->id]),
            'views'       => (int) $q->views_count,
            'asked_at'    => $q->created_at?->toIso8601String(),
            'answered_at' => $answered ? $q->updated_at?->toIso8601String() : null,
        ];
    }

    /** @param Collection<int, StudentQuestion> $rows */
    public function questions(Collection $rows, User $viewer): array
    {
        $voted = $this->engagement->votedQuestionIds((int) $viewer->id, $rows->pluck('id')->all());

        return $rows->map(fn ($q) => $this->question($q, $voted))->values()->all();
    }

    // ---------------------------------------------------------------- topics

    /** Topics of these courses (null: of every course), pinned and latest first, each with its replies. */
    public function topics(?array $courseIds, User $viewer, bool $withGeneral = true): array
    {
        $rows = DiscussionThread::query()
            ->when($courseIds !== null, fn ($q) => $q->where(fn ($q) => $q->whereIn('course_id', $courseIds)->when($withGeneral, fn ($q) => $q->orWhereNull('course_id'))))
            ->with(['comments' => fn ($q) => $q->orderBy('created_at')->orderBy('id'), 'course:id,title,title_kh,teacher_id'])
            ->orderByDesc('is_pinned')->orderByDesc('last_activity_at')->orderByDesc('id')
            ->limit(100)->get();

        $liked = $this->engagement->likedThreadIds((int) $viewer->id, $rows->pluck('id')->all());
        $people = User::whereIn('id', $rows->pluck('user_id')->concat($rows->flatMap->comments->pluck('user_id'))->filter()->unique())
            ->get(['id', 'name', 'name_kh', 'role'])->keyBy('id');
        $person = fn ($row) => [
            'name'    => $people[$row->user_id]->name ?? $row->author_name,
            'name_kh' => ($people[$row->user_id]->name_kh ?? null) ?: ($people[$row->user_id]->name ?? $row->author_name),
            'teacher' => in_array($people[$row->user_id]->role ?? $row->author_role, ['teacher', 'admin'], true),
            'me'      => $row->user_id && (int) $row->user_id === (int) $viewer->id,
        ];

        return $rows->map(function (DiscussionThread $t) use ($liked, $person, $viewer) {
            // The first message is the topic itself.
            $first = $t->comments->first();
            $teaches = $viewer->role === 'teacher' && (int) $t->course?->teacher_id === (int) $viewer->id;
            $author = $person($t);

            return [
                'id'         => (int) $t->id,
                'title'      => $t->title,
                'body'       => $first?->content,
                'course_id'  => $t->course_id ? (int) $t->course_id : null,
                'course'     => $t->course?->title ?: $t->course_name,
                'course_kh'  => $t->course?->title_kh ?: ($t->course?->title ?: $t->course_name),
                'author'     => $author,
                'replies'    => $t->comments->skip(1)->map(fn (DiscussionComment $c) => [
                    'id' => (int) $c->id, 'text' => $c->content, 'at' => $c->created_at?->toIso8601String(),
                ] + $person($c))->values()->all(),
                'likes'      => (int) $t->likes_count,
                'liked'      => isset($liked[(int) $t->id]),
                'views'      => (int) $t->views_count,
                'solved'     => $t->is_solved || $t->status === 'solved',
                'locked'     => (bool) $t->is_locked,
                'pinned'     => (bool) $t->is_pinned,
                'can_solve'  => $author['me'] || $teaches,
                // Others' answers are never removed together with a topic by a student.
                'can_delete' => $teaches || ($author['me'] && $t->comments->every(fn ($c) => (int) $c->user_id === (int) $viewer->id)),
                'at'         => $t->created_at?->toIso8601String(),
                'active_at'  => ($t->last_activity_at ?? $t->created_at)?->toIso8601String(),
            ];
        })->all();
    }

    public function openTopic(User $user, Course $course, string $title, string $body): DiscussionThread
    {
        return DB::transaction(function () use ($user, $course, $title, $body) {
            $thread = DiscussionThread::create([
                'user_id' => $user->id, 'course_id' => $course->id, 'title' => $title,
                'course_name' => $course->title, 'module_name' => 'General',
                'author_name' => $user->name, 'author_role' => $user->role ?: 'student',
                'replies_count' => 0, 'likes_count' => 0, 'views_count' => 0, 'status' => 'open',
                'tags' => [], 'last_activity_at' => now(),
            ]);
            $this->addComment($thread, $user, $body);

            return $thread;
        });
    }

    /** Adds a reply and tells the author of the topic about it. */
    public function reply(DiscussionThread $thread, User $user, string $text): void
    {
        DB::transaction(function () use ($thread, $user, $text) {
            $this->addComment($thread, $user, $text);
            $thread->increment('replies_count', 1, ['last_activity_at' => now()]);
        });

        $author = $thread->user_id && (int) $thread->user_id !== (int) $user->id ? User::find($thread->user_id) : null;
        if ($author && $author->role !== 'teacher') {
            $this->tell($author, 'ចម្លើយថ្មីក្នុងប្រធានបទ', 'New reply in your topic', $thread->title.' — '.$text, "/student/discussions/course-discussions?open={$thread->id}");
        }
    }

    private function addComment(DiscussionThread $thread, User $user, string $text): void
    {
        DiscussionComment::create([
            'thread_id' => $thread->id, 'user_id' => $user->id, 'author_name' => $user->name,
            'author_role' => $user->role ?: 'student', 'content' => $text, 'likes_count' => 0,
            'is_best_answer' => false, 'is_teacher_answer' => $user->role === 'teacher', 'toxic_score' => 0,
        ]);
    }

    public function deleteTopic(DiscussionThread $thread): void
    {
        DB::transaction(function () use ($thread) {
            $thread->comments()->delete();
            $thread->delete();
        });
    }

    // ---------------------------------------------------------------- support

    public function ticket(SupportTicket $t): array
    {
        return [
            'id'       => (int) $t->id,
            'code'     => $t->ticket_code,
            'subject'  => $t->subject,
            'category' => $t->category ?: 'General',
            'state'    => match ($t->status) { 'resolved', 'closed' => 'done', 'waiting' => 'answered', default => 'open' },
            'student'  => $t->student?->name ?: $t->student_name,
            'email'    => $t->student_email,
            // The office has opened it since the student last wrote.
            'seen'     => $t->status !== 'new',
            'picture'  => $t->evidence_url ? "/ticket-files/{$t->id}?v={$t->evidence_url}" : null,
            'solved_at' => $t->resolved_at?->toIso8601String(),
            'at'       => $t->created_at?->toIso8601String(),
            'messages' => collect([['by' => 'student', 'name' => $t->student_name, 'text' => $t->message, 'at' => $t->created_at?->toIso8601String()]])
                ->concat(collect($t->timeline ?: [])->map(fn ($m) => isset($m['text']) ? $m : (
                    // Older rows: "💬 Name: message"; their "ticket created" line repeats what is already shown.
                    str_contains((string) ($m['event'] ?? ''), 'Ticket created') ? null
                        : ['by' => 'student', 'name' => null, 'text' => trim((string) ($m['event'] ?? '')), 'at' => null]
                ))->filter())
                ->values()->all(),
        ];
    }

    /** Adds a message and/or changes the state. The row is locked so two people writing at once both count. */
    public function updateTicket(SupportTicket $ticket, User $by, ?string $text, ?string $status = null): void
    {
        $staff = $by->role === 'admin';
        DB::transaction(function () use ($ticket, $by, $text, $status, $staff) {
            $row = SupportTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $timeline = $row->timeline ?: [];
            if ($text !== null && $text !== '') {
                $timeline[] = ['by' => $staff ? 'staff' : 'student', 'name' => $by->name, 'text' => $text, 'at' => now()->toIso8601String()];
                // Whoever wrote last, the other side is next.
                $status ??= $staff ? 'waiting' : 'new';
            }
            $row->update([
                'timeline' => $timeline,
                'status' => $status ?? $row->status,
                'resolved_at' => $status === 'resolved' ? now() : null,
                'assigned_to' => $staff ? $by->name : $row->assigned_to,
            ]);
        });
        AdminInboxService::forget();

        $student = $staff && $ticket->student_id ? User::find($ticket->student_id) : null;
        if ($student) {
            $text
                ? $this->tell($student, 'ចម្លើយពីការិយាល័យជំនួយ', 'Reply from the support office', $ticket->subject.' — '.$text, "/student/discussions/tickets?open={$ticket->id}")
                : ($status === 'resolved' && $this->tell($student, 'ចម្លើយ៖ សំណើជំនួយបានដោះស្រាយ', 'Reply: your support request is solved', $ticket->subject, "/student/discussions/tickets?open={$ticket->id}"));
        }
    }

    // ---------------------------------------------------------------- shared

    /** A line under the student's bell. Both titles are kept, so it follows when the student changes the language. */
    public function tell(User $student, string $km, string $en, string $text, string $url): void
    {
        Notification::create([
            'title' => $km,
            'message' => Str::limit(preg_replace('/\s+/u', ' ', $text), 180)." [url:{$url}] [en:{$en}]",
            'target' => "user:{$student->id}",
        ]);
        Cache::forget("student_notif_payload_{$student->id}");
        Cache::forget("student.{$student->id}.notifications");
    }

    /** @return list<int> */
    public function courseIdsOf(User $student): array
    {
        return Enrollment::where('student_id', $student->id)->whereIn('status', ['active', 'completed'])
            ->whereHas('course', fn ($q) => $q->where('status', 'published'))
            ->pluck('course_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
