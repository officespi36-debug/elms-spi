<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What a teacher answered about a portfolio project. */
class PortfolioReview extends Model
{
    protected $fillable = ['project_id', 'reviewer_id', 'decision', 'comment'];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
