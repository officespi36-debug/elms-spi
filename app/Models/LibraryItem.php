<?php

namespace App\Models;

use App\Services\LibraryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A book or document of the Digital Library that does not belong to one course. */
class LibraryItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'published' => 'boolean',
        'downloadable' => 'boolean',
        'major_id' => 'integer',
        'subject_id' => 'integer',
        'year' => 'integer',
        'downloads' => 'integer',
        'cover_version' => 'integer',
    ];

    /** @param list<int> $majors the programs the student belongs to */
    public function scopeOpenTo(Builder $query, array $majors): void
    {
        $query->where('published', true)->where(fn ($q) => $q
            ->where('access', LibraryService::EVERYONE)
            ->orWhere(fn ($q) => $q->where('access', LibraryService::PROGRAM)->whereIn('major_id', $majors)));
    }

    public function fileSlot(): string
    {
        return "library:{$this->id}";
    }

    public function coverSlot(): string
    {
        return "library-cover:{$this->id}";
    }
}
