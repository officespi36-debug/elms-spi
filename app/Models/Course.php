<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int|null $major_id
 * @property int|null $teacher_id
 * @property string $title
 * @property string|null $code
 * @property string|null $description
 * @property string|null $learning_mode
 * @property string|null $level
 * @property bool $is_paid
 * @property float|null $price
 * @property bool $is_open
 * @property int|null $max_students
 * @property string $status
 * @property string|null $thumbnail
 * @property \Illuminate\Support\Carbon|null $submitted_at
 * @property \Illuminate\Support\Carbon|null $reviewed_at
 * @property string|null $rejection_note
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Major|null $major
 * @property-read User|null $teacher
 */
class Course extends Model
{
    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('browse_catalog_state_v1');
        });

        static::deleted(function () {
            Cache::forget('browse_catalog_state_v1');
        });
    }

    protected $fillable = [
        'major_id', 'subject_id', 'teacher_id', 'title', 'title_kh', 'code', 'description', 'description_kh',
        'academic_year', 'semester', 'semester_id', 'learning_mode', 'level', 'is_paid', 'price', 'status', 'thumbnail', 'is_open', 'max_students',
        'submitted_at', 'reviewed_at', 'rejection_note'
    ];

    protected $casts = [
        'is_paid' => 'boolean',
        'is_open' => 'boolean',
        'price' => 'decimal:2',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function modules()
    {
        return $this->hasMany(Module::class)->orderBy('order');
    }

    public function chapters()
    {
        return $this->hasManyThrough(Chapter::class, Module::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function videos()
    {
        return $this->hasMany(CourseVideo::class);
    }

    public function materials()
    {
        return $this->hasMany(CourseMaterial::class);
    }

    public function aiContents()
    {
        return $this->hasMany(AiGeneratedContent::class);
    }

    public function labIntegrations()
    {
        return $this->hasMany(LabIntegration::class);
    }

    public function approvalHistories()
    {
        return $this->hasMany(CourseApprovalHistory::class)->latest();
    }

    public function wishlists()
    {
        return $this->hasMany(CourseWishlist::class);
    }

    public function reviews()
    {
        return $this->hasMany(CourseReview::class);
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'course_skills');
    }
}
