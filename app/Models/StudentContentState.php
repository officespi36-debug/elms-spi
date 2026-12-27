<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentContentState extends Model
{
    protected $table = 'student_content_states';

    protected $fillable = [
        'user_id',
        'content_key',
        'viewed_at',
        'downloaded_at',
        'is_bookmarked',
    ];

    protected $casts = [
        'viewed_at'     => 'datetime',
        'downloaded_at' => 'datetime',
        'is_bookmarked' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
