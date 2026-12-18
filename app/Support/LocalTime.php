<?php

namespace App\Support;

use App\Services\DashboardAnalyticsService;
use Carbon\Carbon;

/**
 * Deadlines and class schedules are typed and shown in Cambodia time and stored in UTC.
 */
final class LocalTime
{
    public const TIMEZONE = DashboardAnalyticsService::TIMEZONE;

    /**
     * A date and time typed in a form, as the UTC value to store. The ->utc() matters:
     * Eloquent saves a Carbon's own wall-clock time and does not convert the timezone.
     */
    public static function toUtc(string $date, string $time, ?string $timezone = null): Carbon
    {
        return Carbon::parse($date . ' ' . $time, $timezone ?: self::TIMEZONE)->utc();
    }

    /** A stored UTC value, in Cambodia time, ready to format. */
    public static function fromUtc(?\DateTimeInterface $value): ?Carbon
    {
        return $value ? Carbon::instance($value)->timezone(self::TIMEZONE) : null;
    }
}
