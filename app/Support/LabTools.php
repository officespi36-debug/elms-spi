<?php

namespace App\Support;

use App\Models\LabProject;
use App\Models\Setting;

/**
 * The 50 tools of the Virtual Practice Hub. What each one does is in resources/js/lab/tools; the tools with an
 * address here open the IT lab instead. An administrator can close a tool under AI Governance > Virtual Labs.
 */
class LabTools
{
    public const CLOSED = 'lab_tools_closed';

    /** Program => the lab page it belongs to. */
    public const PROGRAMS = ['AG' => 'agronomy', 'SW' => 'social-work', 'ENG' => 'english', 'TUM' => 'tourism', 'IT' => 'it'];

    /** Code => [program, Khmer name, English name, address of its own page]. */
    private const TOOLS = [
        'AG-L01' => ['AG', 'ការលូតលាស់ដំណាំ', 'Crop Growth Simulator'],
        'AG-L02' => ['AG', 'ពិសោធន៍ដី', 'Soil Analysis Lab'],
        'AG-L03' => ['AG', 'ទឹក និងការស្រោចស្រព', 'Water & Irrigation Simulator'],
        'AG-L04' => ['AG', 'សង្កេតសុខភាពដំណាំ', 'Plant Health Observation'],
        'AG-L05' => ['AG', 'គណនាថ្លៃកសិដ្ឋាន', 'Farm Budget Planner'],
        'AG-L06' => ['AG', 'អាកាសធាតុ និងផែនការតាមរដូវ', 'Weather & Seasonal Planning'],
        'AG-L07' => ['AG', 'ក្រោយប្រមូលផល និងស្តុក', 'Post-Harvest & Inventory'],
        'AG-L08' => ['AG', 'សុវត្ថិភាពកសិដ្ឋាន', 'Farm Safety Scenario'],
        'SW-L01' => ['SW', 'គ្រប់គ្រងករណី', 'Case Management Simulator'],
        'SW-L02' => ['SW', 'វាយតម្លៃតម្រូវការ និងផែនការ', 'Assessment & Intervention Planning'],
        'SW-L03' => ['SW', 'ស្ទង់តម្រូវការសហគមន៍', 'Community Needs Survey'],
        'SW-L04' => ['SW', 'សន្ទនាគាំទ្រ', 'Counseling Communication Role-play'],
        'SW-L05' => ['SW', 'បញ្ជូនបន្តទៅសេវា', 'Referral & Service Mapping'],
        'SW-L06' => ['SW', 'កំណត់ហេតុចុះអនុវត្ត', 'Fieldwork Journal & Reflection'],
        'SW-L07' => ['SW', 'ក្រមសីលធម៌ និងការការពារ', 'Ethics & Safeguarding Scenario'],
        'SW-L08' => ['SW', 'ផែនការគម្រោងសង្គម', 'Social Project Planning'],
        'ENG-L01' => ['ENG', 'ការស្តាប់', 'Listening Comprehension'],
        'ENG-L02' => ['ENG', 'ការនិយាយ និងបញ្ចេញសំឡេង', 'Speaking & Pronunciation'],
        'ENG-L03' => ['ENG', 'វេយ្យាករណ៍', 'Grammar Trainer'],
        'ENG-L04' => ['ENG', 'ពាក្យសព្ទ និងបណ្ណចងចាំ', 'Vocabulary & Flashcards'],
        'ENG-L05' => ['ENG', 'ការអាន', 'Reading Comprehension'],
        'ENG-L06' => ['ENG', 'ការសរសេរ', 'Writing Workshop'],
        'ENG-L07' => ['ENG', 'សន្ទនាជាក់ស្តែង', 'Conversation Role-play'],
        'ENG-L08' => ['ENG', 'តេស្តជំនាញភាសា', 'Language Skills Practice Test'],
        'TUM-L01' => ['TUM', 'កក់បន្ទប់គំរូ', 'Reservation Simulator'],
        'TUM-L02' => ['TUM', 'ផែនការដំណើរទេសចរណ៍', 'Tour Itinerary Planner'],
        'TUM-L03' => ['TUM', 'សេវាកម្មទទួលភ្ញៀវ', 'Front Desk Role-play'],
        'TUM-L04' => ['TUM', 'ប្រតិបត្តិការសណ្ឋាគារ', 'Hospitality Operations'],
        'TUM-L05' => ['TUM', 'បទបង្ហាញមគ្គុទ្ទេសក៍', 'Tour Guide Presentation'],
        'TUM-L06' => ['TUM', 'គណនាកញ្ចប់ទេសចរណ៍', 'Tour Package Costing'],
        'TUM-L07' => ['TUM', 'ដោះស្រាយបណ្តឹងភ្ញៀវ', 'Complaint & Service Recovery'],
        'TUM-L08' => ['TUM', 'ទេសចរណ៍ប្រកបដោយចីរភាព', 'Sustainable Tourism Scenario'],
        'LAB-01' => ['IT', 'កម្មវិធីសរសេរកូដ', 'Code Editor', '/student/practice-lab/it?tool=javascript'],
        'LAB-02' => ['IT', 'មើលគេហទំព័រសាកល្បង', 'Web Preview'],
        'LAB-03' => ['IT', 'Terminal ក្លែងធ្វើ', 'Terminal Simulator'],
        'LAB-04' => ['IT', 'Terminal ដាច់ដោយឡែក', 'Isolated Terminal', '/student/practice-lab/it?tool=python'],
        'LAB-05' => ['IT', 'អនុវត្ត SQL', 'SQL Playground', '/student/practice-lab/it?tool=sql'],
        'LAB-06' => ['IT', 'រចនា ERD', 'ERD Designer', '/student/practice-lab/it?tool=mermaid'],
        'LAB-07' => ['IT', 'រចនា UML / DFD', 'UML / DFD Designer', '/student/practice-lab/it?tool=mermaid&diagram=1'],
        'LAB-08' => ['IT', 'បង្ហាញដំណើរការ Algorithm', 'Algorithm Visualizer'],
        'LAB-09' => ['IT', 'អនុវត្ត API', 'API Client Lab'],
        'LAB-10' => ['IT', 'Git និងការគ្រប់គ្រងកំណែ', 'Git & Version Control'],
        'LAB-11' => ['IT', 'បណ្តាញក្លែងធ្វើ', 'Network Simulator'],
        'LAB-12' => ['IT', 'ការពារសុវត្ថិភាពប្រព័ន្ធ', 'Cybersecurity Defensive Lab'],
        'LAB-13' => ['IT', 'សៀវភៅវិទ្យាសាស្ត្រទិន្នន័យ', 'Data Science Notebook'],
        'LAB-14' => ['IT', 'សាកល្បង AI/ML', 'AI/ML Playground'],
        'LAB-15' => ['IT', 'តេស្តកម្មវិធី', 'Software Testing Lab'],
        'LAB-16' => ['IT', 'រចនា UI/UX', 'UI/UX Prototyping'],
        'LAB-17' => ['IT', 'DevOps ក្លែងធ្វើ', 'DevOps Simulator'],
        'LAB-18' => ['IT', 'គោលគំនិត IoT / OS', 'IoT / OS Concepts'],
    ];

    /** Labs to start with, and labs that need practice; the others are in between. Chosen by us, for suggestions only. */
    private const EASY = ['AG-L01', 'AG-L04', 'AG-L08', 'SW-L03', 'SW-L04', 'SW-L06', 'ENG-L01', 'ENG-L03', 'ENG-L04', 'TUM-L01', 'TUM-L03', 'TUM-L08', 'LAB-01', 'LAB-02', 'LAB-03', 'LAB-04'];
    private const HARD = ['AG-L05', 'AG-L07', 'SW-L02', 'SW-L08', 'ENG-L06', 'ENG-L08', 'TUM-L04', 'TUM-L06', 'LAB-07', 'LAB-09', 'LAB-12', 'LAB-13', 'LAB-14', 'LAB-15', 'LAB-17'];

    /** The labs in the student's menu, with the shorter names used there. The other programs show their first six. */
    private const MENU = ['IT' => [
        'LAB-01' => ['សរសេរកម្មវិធី', 'Programming Lab'],
        'LAB-05' => ['មូលដ្ឋានទិន្នន័យ និង SQL', 'Database & SQL Lab'],
        'LAB-02' => ['បង្កើតគេហទំព័រ', 'Web Development Lab'],
        'LAB-11' => ['បណ្តាញកុំព្យូទ័រ', 'Computer Networking Lab'],
        'LAB-03' => ['Linux Terminal', 'Linux Terminal Lab', '/student/practice-lab/terminal'],
        'LAB-13' => ['Python និងទិន្នន័យ', 'Python & Data Lab'],
        'LAB-14' => ['ពិសោធន៍ AI', 'AI Lab'],
    ]];

    /** @return list<array{code: string, km: string, en: string, href: string}> */
    public static function menu(string $program): array
    {
        $open = array_column(array_filter(self::open(), fn (array $tool) => $tool['program'] === $program), null, 'code');
        $names = self::MENU[$program] ?? array_fill_keys(array_slice(array_keys($open), 0, 6), []);

        return array_values(array_map(fn (string $code) => [
            'code' => $code,
            'km' => $names[$code][0] ?? $open[$code]['km'],
            'en' => $names[$code][1] ?? $open[$code]['en'],
            'href' => $names[$code][2] ?? $open[$code]['href'],
        ], array_intersect(array_keys($names), array_keys($open))));
    }

    /** @return list<array{code: string, program: string, km: string, en: string, href: string, level: int, closed: bool, open: bool}> */
    public static function all(): array
    {
        $closed = self::closed();
        $setup = InstitutionSetup::get();
        $programs = in_array('labs', $setup['features'], true) ? $setup['programs'] : [];

        return array_map(fn (string $code) => [
            'code' => $code,
            'program' => self::TOOLS[$code][0],
            'km' => self::TOOLS[$code][1],
            'en' => self::TOOLS[$code][2],
            'href' => self::TOOLS[$code][3] ?? '/student/practice-lab/tools/'.$code,
            'level' => in_array($code, self::EASY, true) ? 0 : (in_array($code, self::HARD, true) ? 2 : 1),
            // Closed by itself; a lab is also shut while the school does not use its program.
            'closed' => in_array($code, $closed, true),
            'open' => ! in_array($code, $closed, true) && in_array(self::TOOLS[$code][0], $programs, true),
        ], array_keys(self::TOOLS));
    }

    /** @return list<array<string, mixed>> what students can use */
    public static function open(): array
    {
        return array_values(array_filter(self::all(), fn (array $tool) => $tool['open']));
    }

    /** @return array<string, mixed>|null */
    public static function find(string $code): ?array
    {
        return array_column(self::all(), null, 'code')[$code] ?? null;
    }

    /** The IT labs share one page; the language tells which lab the work belongs to. */
    public static function ofLanguage(string $language): string
    {
        return ['python' => 'LAB-04', 'sql' => 'LAB-05', 'mermaid' => 'LAB-06'][$language] ?? 'LAB-01';
    }

    /** Where saved work opens again. */
    public static function workHref(?string $tool, string $language, int $project): string
    {
        return '/student/practice-lab/'.($language === LabProject::WORKSHEET ? "tools/{$tool}" : 'it')."?project={$project}";
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::TOOLS);
    }

    /** @return list<string> */
    private static function closed(): array
    {
        $saved = Setting::cached(self::CLOSED);

        return is_array($saved) ? $saved : [];
    }
}
