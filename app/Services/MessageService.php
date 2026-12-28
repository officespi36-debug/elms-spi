<?php

namespace App\Services;

use App\Models\ChatConversation as Conversation;
use App\Models\ChatMessage;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ReportedContent;
use App\Models\User;
use App\Support\TeacherNames;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Messages between a student and a teacher, and in the class of a course.
 *
 * Membership is read from the enrolments each time, never stored: who leaves a course can still read
 * their direct messages but can no longer write, and no longer sees the class.
 */
class MessageService
{
    public const REASONS = ['harassment', 'spam', 'cheating', 'inappropriate', 'other'];

    private const PAGE = 40;

    public static function createSchema(): void
    {
        if (! Schema::hasTable('chat_conversations')) {
            Schema::create('chat_conversations', function (Blueprint $table) {
                $table->id();
                $table->string('slot', 60)->unique(); // direct:student:teacher or class:course
                $table->string('kind', 10);
                $table->foreignId('student_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('last_message_id')->nullable();
                $table->timestamp('last_message_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->text('body');
                $table->timestamp('removed_at')->nullable();
                $table->unsignedBigInteger('removed_by')->nullable();
                $table->timestamps();
                $table->index(['conversation_id', 'id']);
            });
        }
        if (! Schema::hasTable('chat_reads')) {
            Schema::create('chat_reads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('last_read_id')->default(0);
                $table->unique(['conversation_id', 'user_id']);
            });
        }
        if (! Schema::hasColumn('reported_contents', 'chat_message_id')) {
            Schema::table('reported_contents', function (Blueprint $table) {
                $table->unsignedBigInteger('chat_message_id')->nullable()->index();
                $table->unsignedBigInteger('reporter_id')->nullable()->index();
            });
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('chat', fn () => Schema::hasTable('chat_reads') && Schema::hasColumn('reported_contents', 'chat_message_id'), fn () => self::createSchema());
    }

    // ---- Membership

    /** The courses in which this person studies or teaches. @return Collection<int, Course> */
    private function courses(User $user): Collection
    {
        $query = Course::where('status', 'published')->whereNotNull('teacher_id')->orderBy('title');
        $query = $user->role === 'teacher'
            ? $query->where('teacher_id', $user->id)
            : $query->whereIn('id', Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])->select('course_id'));
        $courses = $query->get(['id', 'title', 'title_kh', 'teacher_id']);
        TeacherNames::on($courses);

        return $courses;
    }

    /** @param Collection<int, Course>|null $courses of this user, when already read */
    private function mayWrite(User $user, Conversation $talk, ?Collection $courses = null, ?Collection $students = null): bool
    {
        $courses ??= $this->courses($user);
        if ($talk->kind === Conversation::CLASSROOM) {
            return $courses->contains('id', $talk->course_id);
        }
        if ($user->role !== 'teacher') {
            return $courses->contains('teacher_id', $talk->teacher_id);
        }

        return $students !== null ? $students->contains($talk->student_id)
            : Enrollment::where('student_id', $talk->student_id)->whereIn('course_id', $courses->pluck('id'))->whereIn('status', ['active', 'completed'])->exists();
    }

    /** @param Collection<int, Course> $courses */
    private function mine(User $user, Collection $courses): Builder
    {
        return Conversation::where(fn ($q) => $q
            ->where(fn ($q) => $q->where('kind', Conversation::DIRECT)->where($user->role === 'teacher' ? 'teacher_id' : 'student_id', $user->id))
            ->orWhere(fn ($q) => $q->where('kind', Conversation::CLASSROOM)->whereIn('course_id', $courses->pluck('id'))));
    }

    /** The conversation, when this person belongs to it. */
    public function find(User $user, int $id): Conversation
    {
        self::ready();
        $talk = Conversation::findOrFail($id);
        $belongs = $talk->kind === Conversation::DIRECT
            ? (int) $user->id === ($user->role === 'teacher' ? $talk->teacher_id : $talk->student_id)
            : $this->mayWrite($user, $talk);
        abort_unless($belongs, 403, 'អ្នកមិនមែនជាសមាជិកនៃការសន្ទនានេះទេ។ (You are not a member of this conversation.)');

        return $talk;
    }

    /** Opens the conversation with a person or a class, and makes it the first time. */
    public function open(User $user, string $kind, int $id): Conversation
    {
        self::ready();
        $teacher = $user->role === 'teacher';
        $values = $kind === Conversation::CLASSROOM
            ? ['slot' => "class:{$id}", 'kind' => $kind, 'course_id' => $id]
            : ['slot' => $teacher ? "direct:{$id}:{$user->id}" : "direct:{$user->id}:{$id}", 'kind' => Conversation::DIRECT, 'student_id' => $teacher ? $id : $user->id, 'teacher_id' => $teacher ? $user->id : $id];
        $known = Conversation::where('slot', $values['slot'])->first();
        if ($known && $known->kind === Conversation::DIRECT) {
            return $known; // the slot holds this person's own number
        }
        abort_unless($this->mayWrite($user, new Conversation($values)), 403, 'អ្នកមិនមែនជាសមាជិកនៃវគ្គនេះទេ។ (You do not share this course.)');

        return $known ?? Conversation::firstOrCreate(['slot' => $values['slot']], $values);
    }

    // ---- Lists

    /** Everything beside the messages: conversations, people and classes. @return array<string, mixed> */
    public function desk(User $user): array
    {
        self::ready();
        $courses = $this->courses($user);
        $teacher = $user->role === 'teacher';
        $enrolled = Enrollment::whereIn('course_id', $courses->pluck('id'))->whereIn('status', ['active', 'completed'])->get(['student_id', 'course_id'])
            ->unique(fn ($row) => "{$row->course_id}:{$row->student_id}");
        $title = fn (Course $course) => ['km' => $course->title_kh ?: $course->title, 'en' => $course->title];

        if ($teacher) {
            $byStudent = $enrolled->groupBy('student_id');
            $people = User::whereIn('id', $byStudent->keys())->orderBy('name')->get(['id', 'name', 'name_kh', 'avatar', 'student_code', 'role'])
                ->map(fn ($person) => self::person($person) + ['courses' => $byStudent[$person->id]->map(fn ($row) => $title($courses->firstWhere('id', $row->course_id)))->values()->all()]);
        } else {
            $people = User::whereIn('id', $courses->pluck('teacher_id')->unique())->orderBy('name')->get(['id', 'name', 'name_kh', 'avatar', 'student_code', 'role'])
                ->map(fn ($person) => self::person($person) + ['courses' => $courses->where('teacher_id', $person->id)->map($title)->values()->all()]);
        }

        $talks = $this->mine($user, $courses)->whereNotNull('last_message_id')->with(['student:id,name,name_kh,avatar,student_code,role', 'teacher:id,name,name_kh,avatar,student_code,role', 'course:id,title,title_kh', 'lastMessage.author:id,name,name_kh'])
            ->latest('last_message_at')->limit(200)->get();
        $unread = $this->unread($user, $talks->pluck('id'));
        $students = $enrolled->pluck('student_id');

        return [
            'talks' => $talks->map(fn (Conversation $talk) => $this->card($talk, $user, $unread[$talk->id] ?? 0, $this->mayWrite($user, $talk, $courses, $teacher ? $students : null)))->all(),
            'people' => $people->values()->all(),
            'classes' => $courses->map(fn (Course $course) => ['id' => $course->id, 'title' => $title($course), 'members' => $enrolled->where('course_id', $course->id)->count() + 1])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function card(Conversation $talk, User $user, int $unread = 0, bool $write = true): array
    {
        $other = $talk->kind === Conversation::DIRECT ? ($user->role === 'teacher' ? $talk->student : $talk->teacher) : null;
        $last = $talk->lastMessage;

        return [
            'id' => $talk->id,
            'kind' => $talk->kind,
            'with' => $talk->kind === Conversation::DIRECT ? (int) $other?->id : $talk->course_id,
            'title' => $other ? ['km' => $other->name_kh ?: $other->name, 'en' => $other->name] : ['km' => $talk->course?->title_kh ?: $talk->course?->title, 'en' => $talk->course?->title],
            'avatar' => $other?->avatar,
            'write' => $write,
            'unread' => $unread,
            'last' => $last ? [
                'id' => $last->id,
                'me' => $last->user_id === (int) $user->id,
                'by' => $last->author?->name,
                'text' => $last->removed_at ? null : Str::limit((string) preg_replace('/\s+/u', ' ', $last->body), 90),
                'at' => $last->created_at?->toIso8601String(),
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    private static function person(User $person): array
    {
        return ['id' => $person->id, 'name' => ['km' => $person->name_kh ?: $person->name, 'en' => $person->name], 'avatar' => $person->avatar, 'code' => $person->role === 'student' ? $person->student_code : null];
    }

    /** @return array<int, int> conversation => messages of others not read yet */
    private function unread(User $user, Collection $ids): array
    {
        return $ids->isEmpty() ? [] : ChatMessage::whereIn('chat_messages.conversation_id', $ids)->where('chat_messages.user_id', '!=', $user->id)->whereNull('chat_messages.removed_at')
            ->leftJoin('chat_reads', fn ($join) => $join->on('chat_reads.conversation_id', '=', 'chat_messages.conversation_id')->where('chat_reads.user_id', $user->id))
            ->whereRaw('chat_messages.id > coalesce(chat_reads.last_read_id, 0)')
            ->groupBy('chat_messages.conversation_id')->selectRaw('chat_messages.conversation_id as talk, count(*) as total')->pluck('total', 'talk')->map(fn ($n) => (int) $n)->all();
    }

    /** Conversations with something new, for the bell. @return list<array<string, mixed>> */
    public function news(User $user): array
    {
        self::ready();
        $courses = $this->courses($user);
        $talks = $this->mine($user, $courses)->where('last_message_at', '>=', now()->subDays(30))
            ->with(['student:id,name,name_kh', 'teacher:id,name,name_kh', 'course:id,title,title_kh', 'lastMessage.author:id,name,name_kh'])->latest('last_message_at')->limit(30)->get();
        $unread = $this->unread($user, $talks->pluck('id'));

        return $talks->filter(fn ($talk) => isset($unread[$talk->id]))->map(fn ($talk) => $this->card($talk, $user, $unread[$talk->id]))->values()->all();
    }

    // ---- Messages

    /** One page of messages, oldest first. @return array{messages: list<array>, more: bool, seen: int} */
    public function messages(User $user, Conversation $talk, ?int $before = null, ?int $after = null): array
    {
        $rows = ChatMessage::where('conversation_id', $talk->id)->with('author:id,name,name_kh,avatar,role')
            ->when($before, fn ($q) => $q->where('id', '<', $before))->when($after, fn ($q) => $q->where('id', '>', $after))
            ->orderBy('id', $after ? 'asc' : 'desc')->limit(self::PAGE + 1)->get();
        $more = $rows->count() > self::PAGE;
        $rows = $rows->take(self::PAGE)->sortBy('id')->values();
        if (! $before && $rows->isNotEmpty()) {
            $this->read($user, $talk, (int) $rows->last()->id);
        }

        return [
            'messages' => $rows->map(fn ($row) => self::row($row, $user))->all(),
            'more' => $more,
            // How far the other side has read; only between two people.
            'seen' => $talk->kind === Conversation::DIRECT ? (int) DB::table('chat_reads')->where('conversation_id', $talk->id)->where('user_id', '!=', $user->id)->max('last_read_id') : 0,
            // Messages removed since the page was opened.
            'removed' => ChatMessage::where('conversation_id', $talk->id)->where('removed_at', '>=', now()->subHour())->pluck('id')->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function row(ChatMessage $row, User $user): array
    {
        return [
            'id' => $row->id,
            'me' => $row->user_id === (int) $user->id,
            'by' => ['km' => $row->author?->name_kh ?: $row->author?->name, 'en' => $row->author?->name],
            'avatar' => $row->author?->avatar,
            'teacher' => $row->author?->role === 'teacher',
            'text' => $row->removed_at ? null : $row->body,
            'at' => $row->created_at?->toIso8601String(),
        ];
    }

    private function read(User $user, Conversation $talk, int $last): void
    {
        $slot = ['conversation_id' => $talk->id, 'user_id' => $user->id];
        DB::table('chat_reads')->insertOrIgnore($slot + ['last_read_id' => 0]);
        if (DB::table('chat_reads')->where($slot)->where('last_read_id', '<', $last)->update(['last_read_id' => $last])) {
            self::forget((int) $user->id);
        }
    }

    /** @return array<string, mixed> */
    public function send(User $user, Conversation $talk, string $body): array
    {
        abort_unless($this->mayWrite($user, $talk), 403, 'អ្នកលែងនៅក្នុងវគ្គតែមួយហើយ ដូច្នេះមិនអាចផ្ញើបានទេ។ (You no longer share a course, so you cannot write.)');
        $row = DB::transaction(function () use ($user, $talk, $body) {
            $row = ChatMessage::create(['conversation_id' => $talk->id, 'user_id' => $user->id, 'body' => $body]);
            Conversation::whereKey($talk->id)->where(fn ($q) => $q->whereNull('last_message_id')->orWhere('last_message_id', '<', $row->id))
                ->update(['last_message_id' => $row->id, 'last_message_at' => $row->created_at]);

            return $row;
        });
        $this->read($user, $talk, $row->id);
        // The bell of the other side shows it at once; a whole class sees it within half a minute.
        $talk->kind === Conversation::DIRECT
            ? self::forget($user->role === 'teacher' ? $talk->student_id : $talk->teacher_id)
            : TeacherInboxService::forget((int) Course::whereKey($talk->course_id)->value('teacher_id'));

        return self::row($row->setRelation('author', $user), $user);
    }

    private static function forget(int $user): void
    {
        Cache::forget("student_notif_payload_{$user}");
        TeacherInboxService::forget($user);
    }

    /** People remove their own messages; the place stays, the words go. */
    public function remove(User $user, int $id): void
    {
        self::ready();
        ChatMessage::whereKey($id)->where('user_id', $user->id)->firstOrFail()->update(['removed_at' => now(), 'removed_by' => $user->id]);
    }

    // ---- Reports and history

    public function report(User $user, int $id, string $reason, ?string $note): void
    {
        self::ready();
        $message = ChatMessage::with('author:id,name')->findOrFail($id);
        $this->find($user, $message->conversation_id);
        if ($message->user_id === (int) $user->id || $message->removed_at) {
            throw ValidationException::withMessages(['reason' => 'មិនអាចរាយការណ៍សារនេះបានទេ។ (This message cannot be reported.)']);
        }
        if (ReportedContent::where('chat_message_id', $id)->where('reporter_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['reason' => 'អ្នកបានរាយការណ៍សារនេះរួចហើយ។ (You have already reported this message.)']);
        }
        ReportedContent::create([
            'report_code' => 'RPT-'.strtoupper(Str::random(8)), 'reported_by' => $user->name, 'reporter_id' => $user->id, 'reason' => $reason,
            'content_type' => 'message', 'chat_message_id' => $id, 'author_name' => (string) $message->author?->name, 'comment_text' => $message->body.($note ? "\n\n— {$note}" : ''),
            'toxic_score' => 0, 'status' => 'pending',
        ]);
        AdminInboxService::forget();
    }

    /** All own conversations, searched. @return array{rows: list<array>, more: bool} */
    public function history(User $user, string $words, int $page = 1): array
    {
        self::ready();
        $talks = $this->mine($user, $this->courses($user))->with(['student:id,name,name_kh,avatar', 'teacher:id,name,name_kh,avatar', 'course:id,title,title_kh'])->get()->keyBy('id');
        $rows = ChatMessage::whereIn('conversation_id', $talks->keys())->whereNull('removed_at')->with('author:id,name,name_kh,avatar,role')
            ->when($words !== '', fn ($q) => $q->where('body', 'like', '%'.addcslashes($words, '%_\\').'%'))
            ->latest('id')->offset((max(1, $page) - 1) * 30)->limit(31)->get();

        return [
            'more' => $rows->count() > 30,
            'rows' => $rows->take(30)->map(fn ($row) => self::row($row, $user) + ['talk' => $row->conversation_id, 'kind' => $talks[$row->conversation_id]->kind, 'title' => $this->card($talks[$row->conversation_id]->setRelation('lastMessage', null), $user)['title']])->all(),
        ];
    }

    /** What this person reported and what became of it. @return list<array<string, mixed>> */
    public function reports(User $user): array
    {
        self::ready();

        return ReportedContent::where('reporter_id', $user->id)->latest('id')->limit(50)->get()
            ->map(fn ($row) => ['id' => $row->id, 'code' => $row->report_code, 'reason' => $row->reason, 'text' => Str::limit($row->comment_text, 160), 'author' => $row->author_name,
                'state' => $row->status === 'pending' ? 'waiting' : ($row->decision === 'hide' ? 'removed' : 'kept'), 'answer' => $row->admin_note, 'at' => $row->created_at?->toIso8601String()])->all();
    }
}
