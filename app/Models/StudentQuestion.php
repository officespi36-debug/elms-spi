<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'course_id',
        'lesson_id',
        'question_code',
        'question_text',
        'course_name',
        'chapter_name',
        'student_name',
        'student_year',
        'views_count',
        'status',
        'priority',
        'sla_overdue',
        'ai_draft_answer',
        'ai_confidence',
        'final_answer',
        'attachment_url',
        'answered_by',
        'helpful_votes',
        'is_faq',
    ];

    protected $casts = [
        'sla_overdue' => 'boolean',
        'is_faq' => 'boolean',
    ];

    // The defaults are closures so they read the question's own row. An array
    // default is built on the blank model Laravel uses for eager loading, so
    // course_name was always null there and every general question showed a
    // made-up course title.
    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id')->withDefault(
            function (Course $course, self $question) {
                $course->title = $question->course_name ?: 'General';
            }
        );
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id')->withDefault(
            function (User $user, self $question) {
                $user->name = $question->student_name ?: 'Student';
            }
        );
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }
}
