<?php

namespace App\Support;

use App\Models\LabProject;
use App\Models\LabRun;
use App\Models\LabSubmission;
use App\Models\Major;
use App\Models\User;
use App\Services\PracticeWorkService;
use Illuminate\Support\Facades\Cache;

/**
 * The five programs of the school. A program can have several majors in the database; the labs, the skill
 * exercises and the first questions all go by program. The keys are the ones of LabTools.
 */
final class Programs
{
    private const PEERS = 'majors.programs';

    public const ALL = [
        'IT' => ['km' => 'ព័ត៌មានវិទ្យា', 'en' => 'Information Technology', 'image' => 'code', 'about' => ['km' => 'កូដ បណ្តាញ និងម៉ាស៊ីនមេ', 'en' => 'Code, networks and servers']],
        'SW' => ['km' => 'សង្គមកិច្ច', 'en' => 'Social Work', 'image' => 'social', 'about' => ['km' => 'ការងារករណី និងការសម្ភាសន៍', 'en' => 'Case work and interviews']],
        'TUM' => ['km' => 'ទេសចរណ៍', 'en' => 'Tourism', 'image' => 'tourism', 'about' => ['km' => 'សណ្ឋាគារ ដំណើរកម្សាន្ត និងមគ្គុទ្ទេសក៍', 'en' => 'Hotels, tours and guiding']],
        'AG' => ['km' => 'កសិកម្ម', 'en' => 'Agriculture', 'image' => 'agriculture', 'about' => ['km' => 'ដំណាំ ដី ទឹក និងអាកាសធាតុ', 'en' => 'Crops, soil, water and weather']],
        'ENG' => ['km' => 'អក្សរសាស្ត្រអង់គ្លេស', 'en' => 'English Literature', 'image' => 'english', 'about' => ['km' => 'ស្តាប់ និយាយ អាន និងសរសេរ', 'en' => 'Listen, speak, read and write']],
    ];

    /** @return array{key: string, km: string, en: string, slug: string} */
    public static function card(string $program): array
    {
        return ['key' => $program, 'km' => self::ALL[$program]['km'], 'en' => self::ALL[$program]['en'], 'slug' => LabTools::PROGRAMS[$program]];
    }

    /** The program of the major on the person's own record, never one sent by the browser. */
    public static function of(?User $user): ?string
    {
        if (! $user?->major_id) {
            return null;
        }

        return Cache::remember(self::cacheKey($user->major_id), 600, fn () => ['key' => self::ofMajor(Major::find($user->major_id))])['key'];
    }

    public static function ofMajor(?Major $major): ?string
    {
        $key = SkillCatalogue::programOf($major);

        return $key ? strtoupper($key) : null;
    }

    /** @return list<int> */
    public static function majorIds(string $program): array
    {
        return Major::orderBy('id')->get(['id', 'code', 'name'])->filter(fn (Major $major) => self::ofMajor($major) === $program)->pluck('id')->all();
    }

    /** A program can have several majors: these are the ones that belong with this one, itself included. @return list<int> */
    public static function peers(int $major): array
    {
        $programs = Cache::memo()->remember(self::PEERS, 600, fn () => Major::get(['id', 'code', 'name'])
            ->mapWithKeys(fn (Major $row) => [$row->id => self::ofMajor($row)])->filter()->all());

        return isset($programs[$major]) ? array_keys($programs, $programs[$major], true) : [$major];
    }

    /** Assignments of a course open for students of its program, and for students without a major. */
    public static function opens(?int $studentMajor, ?int $courseMajor): bool
    {
        return ! $studentMajor || ($courseMajor && ($studentMajor === $courseMajor || in_array($courseMajor, self::peers($studentMajor), true)));
    }

    /** The major a new student of a program gets: the active one with the most published courses. */
    public static function majorFor(string $program): ?Major
    {
        return Major::whereKey(self::majorIds($program))->where('is_active', true)
            ->withCount(['courses' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('courses_count')->orderBy('id')->first();
    }

    /** @return list<string> the programs the school has a major for and an administrator left open */
    public static function choices(): array
    {
        $taught = Major::where('is_active', true)->get(['id', 'code', 'name'])->map(fn (Major $major) => self::ofMajor($major))->filter()->unique()->all();

        return array_values(array_intersect(array_keys(self::ALL), $taught, InstitutionSetup::get()['programs']));
    }

    /** A student with a program uses its labs only, and keeps the ones of an earlier program that hold own work. */
    public static function mayPractise(User $user, string $program): bool
    {
        $own = $user->role === 'student' ? self::of($user) : null;
        if (! $own || $own === $program) {
            return true;
        }
        PracticeWorkService::ready();
        $codes = array_column(array_filter(LabTools::all(), fn (array $lab) => $lab['program'] === $program), 'code');

        return LabRun::where('user_id', $user->id)->whereIn('tool', $codes)->exists()
            || LabSubmission::where('user_id', $user->id)->whereIn('tool', $codes)->exists()
            || LabProject::where('user_id', $user->id)->where(fn ($q) => $q->whereIn('tool', $codes)
                ->when($program === 'IT', fn ($q) => $q->orWhere('language', '!=', LabProject::WORKSHEET)))->exists();
    }

    public static function forget(int $major): void
    {
        Cache::forget(self::cacheKey($major));
        Cache::memo()->forget(self::PEERS);
    }

    private static function cacheKey(int $major): string
    {
        return "major.{$major}.program";
    }
}
