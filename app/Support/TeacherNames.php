<?php

namespace App\Support;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** The teacher's name and picture for a list of courses, without asking the database on every page. */
class TeacherNames
{
    /** A changed name shows after this long. */
    private const SECONDS = 300;

    /** @param iterable<Course|null> $courses */
    public static function on(iterable $courses): void
    {
        $courses = collect($courses)->filter();
        $ids = $courses->pluck('teacher_id')->filter()->unique()->sort()->values();
        // Arrays: the cache does not restore objects.
        $rows = $ids->isEmpty() ? [] : Cache::remember('teacher_faces:'.$ids->implode(','), self::SECONDS,
            fn () => User::whereIn('id', $ids)->get(['id', 'name', 'name_kh', 'avatar'])->mapWithKeys(fn ($user) => [$user->id => $user->getAttributes()])->all());
        $teachers = array_map(fn (array $row) => (new User)->newFromBuilder($row), $rows);

        foreach ($courses as $course) {
            $course->setRelation('teacher', $teachers[$course->teacher_id] ?? null);
        }
    }
}
