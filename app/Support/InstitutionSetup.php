<?php

namespace App\Support;

use App\Models\Setting;

/** What the school uses: its programs, and the three large features. Everything is on until an administrator chooses. */
final class InstitutionSetup
{
    public const KEY = 'institution_setup';
    public const FEATURES = ['ai_learning', 'ai_teaching', 'labs'];

    /** @return array{done: bool, programs: list<string>, features: list<string>, goals: list<string>} */
    public static function get(): array
    {
        $saved = Setting::cached(self::KEY);

        return (is_array($saved) ? ['done' => true] + $saved : ['done' => false])
            + ['programs' => array_keys(Programs::ALL), 'features' => self::FEATURES, 'goals' => []];
    }

    public static function has(string $feature): bool
    {
        return in_array($feature, self::get()['features'], true);
    }

    /** @return list<string> */
    public static function off(): array
    {
        return array_values(array_diff(self::FEATURES, self::get()['features']));
    }

    /** @param array{programs: list<string>, features: list<string>, goals: list<string>} $choice */
    public static function save(array $choice): void
    {
        Setting::set(self::KEY, $choice);
    }
}
