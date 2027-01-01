<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseMaterial extends Model
{
    /** Sample rows that opening the teacher's content page used to add; nobody uploaded them. */
    public const SAMPLES = [
        '/storage/pdfs/c_handout.pdf',
        '/storage/pdfs/pointers_worksheet.pdf',
        '/storage/slides/lecture_01.pptx',
        '/storage/slides/lecture_02.pdf',
        '/storage/notes/cheatsheet.docx',
        '/storage/notes/templates.zip',
        '/files/syllabus.pdf',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('real', fn ($query) => $query->where(
            fn ($q) => $q->whereNull('course_materials.file_url')->orWhereNotIn('course_materials.file_url', self::SAMPLES)
        ));
    }

    protected $fillable = [
        'course_id',
        'lesson_id',
        'title',
        'type',
        'file_url',
        'file_path',
        'file_size',
        'file_name',
        'slide_count',
        'download_count',
        'self_paced_only',
        'status',
    ];

    protected $casts = [
        'slide_count' => 'integer',
        'download_count' => 'integer',
        'self_paced_only' => 'boolean',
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
