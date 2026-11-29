<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscussionThread extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'lesson_id',
        'title',
        'course_name',
        'module_name',
        'author_name',
        'author_role',
        'replies_count',
        'likes_count',
        'views_count',
        'status',
        'is_pinned',
        'is_locked',
        'is_solved',
        'is_hot',
        'toxic_score',
        'tags',
        'last_activity_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_pinned' => 'boolean',
        'is_locked' => 'boolean',
        'is_solved' => 'boolean',
        'is_hot' => 'boolean',
        'last_activity_at' => 'datetime',
    ];

    public function comments()
    {
        return $this->hasMany(DiscussionComment::class, 'thread_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }
}
