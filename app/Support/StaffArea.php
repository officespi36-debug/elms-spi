<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Quizzes, assignments and results are the same pages for a teacher and for an administrator.
 * A teacher works on their own courses; an administrator on every course they may see
 * (AdminScope keeps an administrator of one faculty inside that faculty).
 */
final class StaffArea
{
    public static function isAdmin(Request $request): bool
    {
        return $request->user()->role === 'admin' && $request->is('admin/*');
    }

    public static function courses(Request $request): Builder
    {
        return Course::query()->when(! self::isAdmin($request), fn ($q) => $q->where('teacher_id', $request->user()->id));
    }

    /** The assessment page of the person who asks. */
    public static function page(Request $request, string $query): string
    {
        return (self::isAdmin($request) ? '/admin/quizzes?' : '/teacher/assessment?').$query;
    }
}
