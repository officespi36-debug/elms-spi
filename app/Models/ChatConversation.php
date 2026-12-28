<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Between one student and one teacher ("direct"), or for everybody in one course ("class"). */
class ChatConversation extends Model
{
    public const DIRECT = 'direct';

    public const CLASSROOM = 'class';

    protected $fillable = ['slot', 'kind', 'student_id', 'teacher_id', 'course_id', 'last_message_id', 'last_message_at'];

    protected $casts = ['last_message_at' => 'datetime', 'student_id' => 'integer', 'teacher_id' => 'integer', 'course_id' => 'integer'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'last_message_id');
    }
}
