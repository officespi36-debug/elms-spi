<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The first questions of each role: four for students, three for teachers and administrators. The rules that
 * use an answer know the option keys, so an administrator changes the words and hides options, not the keys.
 */
final class OnboardingQuestions
{
    public const SETTING = 'onboarding_questions';

    /** Fewer would leave nothing to choose. */
    public const LEAST_OPTIONS = 2;

    private const ALL = [
        'student' => [
            'program' => ['តើអ្នកចង់សិក្សាជំនាញអ្វី?', 'What do you want to study?', 'បន្ទប់អនុវត្តរបស់អ្នកនឹងបង្ហាញតាមជំនាញនេះ', 'Your practice labs follow this program'],
            'goal' => ['តើគោលដៅសំខាន់បំផុតរបស់អ្នកគឺអ្វី?', 'What is your main goal?', 'យើងនឹងណែនាំអ្វីដែលគួរធ្វើមុនគេ', 'It decides what we suggest first', [
                'job' => ['ត្រៀមខ្លួនសម្រាប់ការងារ', 'Get ready for a job', 'briefcase'],
                'grades' => ['រៀនឲ្យបានពិន្ទុល្អ', 'Get good marks', 'score'],
                'project' => ['បង្កើតគម្រោងដោយខ្លួនឯង', 'Build my own projects', 'bulb'],
                'basics' => ['ពង្រឹងចំណេះដឹងមូលដ្ឋាន', 'Strengthen the basics', 'library'],
            ]],
            'level' => ['តើអ្នកចេះជំនាញនេះកម្រិតណា?', 'How much do you know already?', 'យើងនឹងជ្រើសមេរៀន និងលំហាត់តាមកម្រិតនេះ', 'Lessons and exercises are chosen for this level', [
                'beginner' => ['ទើបចាប់ផ្តើម', 'Just starting', 'lesson', 'មិនទាន់ធ្លាប់រៀន ឬធ្លាប់តិចតួច', 'Little or no experience'],
                'middle' => ['ចេះមូលដ្ឋានហើយ', 'I know the basics', 'practice', 'ធ្វើលំហាត់ងាយៗបាន', 'I can do simple exercises'],
                'advanced' => ['ចេះច្បាស់', 'Confident', 'badge', 'ធ្វើការងារពិបាកដោយខ្លួនឯងបាន', 'I can do hard work on my own'],
            ]],
            'hours' => ['តើអ្នកអាចរៀនប៉ុន្មានម៉ោងក្នុងមួយសប្តាហ៍?', 'How many hours can you study each week?', 'ចំនួននេះក្លាយជាគោលដៅប្រចាំសប្តាហ៍របស់អ្នក', 'This becomes your weekly goal', [
                '2' => ['2 ម៉ោង', '2 hours', 'schedule'],
                '4' => ['4 ម៉ោង', '4 hours', 'schedule'],
                '7' => ['7 ម៉ោង', '7 hours', 'schedule'],
                '10' => ['10 ម៉ោង', '10 hours', 'schedule'],
            ]],
        ],
        'teacher' => [
            'program' => ['តើអ្នកបង្រៀនជំនាញអ្វី?', 'Which programs do you teach?', 'ជ្រើសបានច្រើន។ ការិយាល័យជាអ្នកចាត់តាំងជាផ្លូវការ', 'You can choose several. The office makes the official assignment'],
            'goal' => ['តើអ្នកចង់ផ្តោតលើការបង្រៀនបែបណា?', 'What is the focus of your teaching?', 'ជ្រើសបានច្រើន', 'You can choose several', [
                'theory' => ['ទ្រឹស្តី', 'Theory', 'library'],
                'practice' => ['ការអនុវត្ត', 'Practice', 'lab'],
                'project' => ['គម្រោង', 'Projects', 'briefcase'],
                'assessment' => ['ការវាយតម្លៃ', 'Assessment', 'exam'],
            ]],
            'help' => ['តើអ្នកចង់ឲ្យ SPI-LMS ជួយអ្វី?', 'What should SPI-LMS help with?', 'ជ្រើសបានច្រើន', 'You can choose several', [
                'plan' => ['រៀបចំផែនការបង្រៀន', 'Lesson plans', 'schedule'],
                'content' => ['មាតិកាមេរៀន', 'Course content', 'lesson'],
                'quiz' => ['កម្រងសំណួរ', 'Quizzes', 'quiz'],
                'lab' => ['បន្ទប់អនុវត្ត', 'Practice labs', 'lab'],
                'assignment' => ['កិច្ចការ', 'Assignments', 'assignment'],
            ]],
        ],
        'admin' => [
            'program' => ['តើសាលាបើកជំនាញណាខ្លះ?', 'Which programs does the school use?', 'បន្ទប់អនុវត្តនៃជំនាញដែលមិនបានជ្រើស នឹងត្រូវបិទ', 'Labs of the other programs are closed'],
            'feature' => ['តើសាលាប្រើមុខងារណាខ្លះ?', 'Which features does the school use?', 'មុខងារដែលមិនបានជ្រើស នឹងបិទសម្រាប់អ្នកប្រើទាំងអស់', 'The others are switched off for everyone', [
                'ai_learning' => ['AI សម្រាប់និស្សិត', 'AI for students', 'ai'],
                'ai_teaching' => ['AI សម្រាប់គ្រូ', 'AI for teachers', 'brain'],
                'labs' => ['បន្ទប់អនុវត្ត', 'Practice labs', 'lab'],
            ]],
            'goal' => ['តើអ្នកចង់គ្រប់គ្រងអ្វីមុនគេ?', 'What do you want to manage first?', 'ជ្រើសបានច្រើន', 'You can choose several', [
                'courses' => ['វគ្គសិក្សា និងគ្រូ', 'Courses and teachers', 'courses'],
                'progress' => ['វឌ្ឍនភាពនិស្សិត', 'Student progress', 'progress'],
                'enrollment' => ['ការចុះឈ្មោះ', 'Enrollment', 'id-card'],
                'security' => ['សុវត្ថិភាពគណនី', 'Account security', 'gear'],
            ]],
        ],
    ];

    /** Questions that take one answer; the others take several. */
    private const ONE = ['student.program', 'student.goal', 'student.level', 'student.hours'];

    /** Questions that may be left empty: a school without AI and labs is possible. */
    private const MAY_BE_EMPTY = ['admin.feature'];

    /** Every option, with what an administrator changed. Program options are filled in by the caller. @return array<string, array<string, mixed>> */
    public static function all(string $role): array
    {
        $saved = Setting::cached(self::SETTING);
        $steps = [];
        foreach (self::ALL[$role] ?? [] as $key => $row) {
            $own = is_array($saved) ? ($saved[$role][$key] ?? []) : [];
            $steps[$key] = [
                'key' => $key,
                'km' => ($own['km'] ?? '') ?: $row[0],
                'en' => ($own['en'] ?? '') ?: $row[1],
                'help' => ['km' => $row[2], 'en' => $row[3]],
                'many' => ! in_array("{$role}.{$key}", self::ONE, true),
                'optional' => in_array("{$role}.{$key}", self::MAY_BE_EMPTY, true),
                'options' => array_map(fn (string $id, array $o) => [
                    'key' => $id, 'km' => $o[0], 'en' => $o[1], 'image' => $o[2],
                    'about' => isset($o[3]) ? ['km' => $o[3], 'en' => $o[4]] : null,
                    'shown' => ! in_array($id, $own['hidden'] ?? [], true),
                ], array_map(strval(...), array_keys($row[4] ?? [])), $row[4] ?? []),
            ];
        }

        return $steps;
    }

    /** @return list<string> */
    public static function roles(): array
    {
        return array_keys(self::ALL);
    }

    /** @param list<string> $hidden */
    public static function change(string $role, string $key, string $km, string $en, array $hidden): void
    {
        $saved = Setting::get(self::SETTING);
        $saved = is_array($saved) ? $saved : [];
        $saved[$role][$key] = ['km' => $km, 'en' => $en, 'hidden' => array_values($hidden)];
        Setting::set(self::SETTING, $saved);
    }
}
