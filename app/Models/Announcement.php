<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title_kh
 * @property string $title_en
 * @property string $body_kh
 * @property string $body_en
 * @property string|null $audience_type
 * @property array|null $audience_filters
 * @property string|null $priority
 * @property array|null $delivery_channels
 * @property \Illuminate\Support\Carbon|null $scheduled_at
 * @property bool $is_pinned
 * @property int|null $pin_days
 * @property bool $require_ack
 * @property bool $allow_comments
 * @property string|null $status
 * @property int $sent_count
 * @property float $read_rate
 * @property array|null $attachments
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_kh',
        'title_en',
        'body_kh',
        'body_en',
        'audience_type',
        'audience_filters',
        'priority',
        'delivery_channels',
        'scheduled_at',
        'is_pinned',
        'pin_days',
        'require_ack',
        'allow_comments',
        'status',
        'sent_count',
        'read_rate',
        'attachments',
    ];

    protected $casts = [
        'audience_filters' => 'array',
        'delivery_channels' => 'array',
        'attachments' => 'array',
        'is_pinned' => 'boolean',
        'require_ack' => 'boolean',
        'allow_comments' => 'boolean',
        'scheduled_at' => 'datetime',
    ];

    /** Every audience that includes students. The last two are how older rows were saved. */
    public const STUDENT_AUDIENCES = [
        'everyone', 'students', 'all_students', 'students_by_major', 'specific_course', 'course_students', 'course',
        'All Students & Teachers', 'Active Students',
    ];

    /** Published, or scheduled for a time that has come. */
    public function scopeLive(Builder $query): Builder
    {
        return $query
            ->where(fn ($q) => $q->whereNull('status')->orWhereIn('status', ['sent', 'published'])
                ->orWhere(fn ($q) => $q->where('status', 'scheduled')->whereNotNull('scheduled_at')))
            ->where(fn ($q) => $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()));
    }

    /**
     * What this student may read, pinned and newest first. The dashboard, the bell and the
     * announcements page all use this, so they always agree.
     */
    public static function visibleTo(User $user): Collection
    {
        $rows = static::query()->live()
            ->where(fn ($q) => $q->whereNull('audience_type')->orWhereIn('audience_type', self::STUDENT_AUDIENCES))
            ->orderByDesc('is_pinned')
            ->orderByRaw('COALESCE(scheduled_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        $courseIds = $rows->contains(fn (self $row) => !empty($row->audience_filters['course_id']))
            ? Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])->pluck('course_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return $rows
            ->filter(function (self $row) use ($user, $courseIds) {
                $majorId = (int) ($row->audience_filters['major_id'] ?? 0);
                $courseId = (int) ($row->audience_filters['course_id'] ?? 0);

                return (!$majorId || $majorId === (int) $user->major_id)
                    && (!$courseId || in_array($courseId, $courseIds, true));
            })
            ->unique(fn (self $row) => trim((string) ($row->title_en ?: $row->title_kh)) . '|' . trim((string) ($row->body_en ?: $row->body_kh)))
            ->values();
    }

    /** When students could first read it. */
    public function shownAt(): ?\Illuminate\Support\Carbon
    {
        return $this->scheduled_at ?? $this->created_at;
    }
}
