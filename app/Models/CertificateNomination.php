<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A teacher proposes a student for the certificate of a course; the administration decides. */
class CertificateNomination extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = ['student_id', 'course_id', 'nominated_by', 'note', 'score', 'facts', 'status', 'answer', 'reviewed_by', 'reviewed_at', 'nominated_at'];

    protected $casts = ['facts' => 'array', 'score' => 'integer', 'nominated_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nominated_by');
    }
}
