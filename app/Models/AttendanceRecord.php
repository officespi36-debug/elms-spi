<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How one student attended one class. */
class AttendanceRecord extends Model
{
    public const STATUSES = ['present', 'late', 'excused', 'absent'];

    public $timestamps = false;

    protected $fillable = ['session_id', 'student_id', 'status', 'note'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'session_id');
    }

    /**
     * Came = present or late. An excused absence counts neither for nor against the student.
     *
     * @param iterable<string, int> $counts status => number
     * @return array{present: int, late: int, excused: int, absent: int, rate: int|null}
     */
    public static function summary(iterable $counts): array
    {
        $sum = array_fill_keys(self::STATUSES, 0);
        foreach ($counts as $status => $number) {
            $sum[$status] = (int) $number;
        }
        $counted = $sum['present'] + $sum['late'] + $sum['absent'];

        return $sum + ['rate' => $counted ? (int) round(($sum['present'] + $sum['late']) / $counted * 100) : null];
    }
}
