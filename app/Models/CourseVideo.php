<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseVideo extends Model
{
    /** Sample rows that opening the teacher's content page used to add; nobody uploaded them. */
    public const SAMPLES = [
        'https://res.cloudinary.com/demo/video/upload/v1700000001/intro_c.mp4',
        'https://res.cloudinary.com/demo/video/upload/v1700000002/variables_c.mp4',
        'https://res.cloudinary.com/demo/video/upload/v1700000003/loops_c.mp4',
        'https://res.cloudinary.com/demo/video/upload/v1700000004/pointers_c.mp4',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('real', fn ($query) => $query->where(
            fn ($q) => $q->whereNull('course_videos.cloudinary_url')->orWhereNotIn('course_videos.cloudinary_url', self::SAMPLES)
        ));
    }

    protected $fillable = [
        'course_id',
        'lesson_id',
        'title',
        'cloudinary_url',
        'video_path',
        'duration',
        'duration_seconds',
        'file_size',
        'status',
        'transcode_progress',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'transcode_progress' => 'integer',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }
}
