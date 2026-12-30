<?php

namespace App\Services;

use App\Models\User;

/**
 * What the E-LMS answers by itself, without a language model: questions about the student's own records and
 * about this site, and, when no model can be reached, the passages of the lessons that fit the question.
 * Nothing in here leaves the server.
 */
class ElmsAiService
{
    public const PROVIDER = 'elms';

    /** Pages of the student site, so that the model can say where something is. */
    private const PAGES = [
        'My courses and lessons' => ['វគ្គសិក្សារបស់ខ្ញុំ', '/student/my-courses/enrolled'],
        'Find and join a course' => ['រកវគ្គសិក្សា', '/student/browse'],
        'Assignments: read, hand in, see feedback' => ['កិច្ចការសិក្សា', '/student/assignments'],
        'Quizzes and exams' => ['កម្រងសំណួរ និងការប្រឡង', '/student/quizzes/practice'],
        'My results' => ['លទ្ធផលរបស់ខ្ញុំ', '/student/quizzes/scores'],
        'Calendar, timetable, deadlines' => ['ប្រតិទិន និងកាលវិភាគ', '/student/calendar'],
        'Attendance and correction requests' => ['វត្តមានសិក្សា', '/student/attendance'],
        'Digital library' => ['បណ្ណាល័យឌីជីថល', '/student/content'],
        'Skill practice' => ['អនុវត្តជំនាញ', '/student/skill-practice'],
        'Virtual practice hub (labs)' => ['មជ្ឈមណ្ឌលអនុវត្ត', '/student/practice-lab'],
        'Project portfolio' => ['សំណុំស្នាដៃគម្រោង', '/student/portfolio'],
        'AI recommendations and study plan' => ['ការណែនាំពី AI', '/student/ai-path/recommended'],
        'Learning analytics and personal goals' => ['ការវិភាគការសិក្សា', '/student/progress/learning-time'],
        'Certificates' => ['សមិទ្ធផល និងវិញ្ញាបនបត្រ', '/student/certificates/my-certificates'],
        'Questions to teachers and discussions' => ['សារ និងការពិភាក្សា', '/student/discussions'],
        'Help and support' => ['ជំនួយ និងការគាំទ្រ', '/student/discussions/tickets'],
        'Profile and student card' => ['ព័ត៌មានផ្ទាល់ខ្លួន', '/student/profile'],
        'Settings (password, language, theme, notices, signed-in devices)' => ['ការកំណត់', '/student/settings'],
        'Offline learning' => ['រៀនក្រៅបណ្តាញ', '/student/offline'],
    ];

    /** Questions the student's records answer. Others, such as "explain", belong to the model. */
    private const OWN = ['overview', 'courses', 'continue', 'deadlines', 'quiz', 'assignment', 'progress', 'certificates', 'goals', 'plan', 'profile_info', 'announcements'];

    /** How this site works. The words must also say what the student wants to do here, see HOW_TO. */
    private const SITE = ['enroll', 'teacher', 'password', 'tuition', 'idcard', 'language', 'settings'];

    private const HOW_TO = '/\b(change|switch|reset|forgot|pay|enrol|enroll|join|ask|contact|edit|update|print|find|where|see|view)\b|ប្តូរ|ប្ដូរ|ភ្លេច|បង់|ចុះឈ្មោះ|សួរ|ទាក់ទង|កែ|បោះពុម្ព|មើល|រកវគ្គ|នៅឯណា|នៅទីណា/u';

    /** Study questions, which belong to the model even when they name something of this site. */
    private const STUDY = '/\b(code|program|function|write|solve|sql|html|css|php|java|javascript|python|loop|explain|mean|translate|say|essay|sentence|grammar)\b|កូដ|សរសេរ|ដោះស្រាយ|ពន្យល់|មានន័យ|បកប្រែ|និយាយ|ប្រយោគ|វេយ្យាករណ៍/u';

    public function __construct(private StudentAiAgent $agent) {}

    /** The answer in Markdown, or null when the question is not about the student's own records. */
    public function answer(User $student, string $question, string $lang): ?string
    {
        if (! $this->isOwn($question)) {
            return null;
        }
        $found = $this->agent->answer($student, $question, $lang);
        if (! $found || $found['reply'] === '') {
            return null;
        }
        $links = array_map(fn (array $a) => "[{$a['label']}]({$a['href']})", $found['actions']);

        return $found['reply'].($links ? "\n\n".implode(' · ', $links) : '');
    }

    public function isOwn(string $question): bool
    {
        $text = trim(mb_strtolower($question));
        if (preg_match('/^(hi|hello|hey|good (morning|afternoon|evening)|thanks?|thank you|សួស្តី|សួស្ដី|ជំរាបសួរ|ជម្រាបសួរ|អរគុណ)(\s*(ai|there|spilms|បង|ច្រើន|ណា|very much|so much))*[\s!.។]*$/u', $text)) {
            return true;
        }
        $intent = $this->agent->detectIntent($question);
        if ($intent === 'capabilities') {
            return true;
        }

        // "My quiz score" is about the student; "write a quiz program for me" is not.
        if (mb_strlen($text) > 90 || preg_match(self::STUDY, $text) === 1) {
            return false;
        }

        return (in_array($intent, self::SITE, true) && preg_match(self::HOW_TO, $text) === 1)
            || (in_array($intent, self::OWN, true)
                && preg_match('/\b(my|am i|do i|did i|have i|should i|i have|where)\b|របស់ខ្ញុំ|ខ្ញុំមាន|ខ្ញុំបាន|ខ្ញុំត្រូវ|ខ្ញុំគួរ|ខ្ញុំរៀន|នៅឯណា|នៅទីណា|ឲ្យខ្ញុំ|អោយខ្ញុំ/u', $text) === 1);
    }

    /**
     * The lesson passages themselves, for when no model answers. Each is quoted and numbered as a source.
     *
     * @param  list<array<string, mixed>>  $passages
     */
    public function fromLessons(array $passages, string $lang): ?string
    {
        if (! $passages) {
            return null;
        }
        $en = $lang === 'en';
        $name = fn (array $p) => $p[$lang] ?: $p['en'];
        $best = array_shift($passages);
        // The lesson's own lines, without its heading marks and without anything that looks like a source number.
        $lines = array_filter(array_map(fn (string $line) => trim(str_replace(['[', ']'], ['(', ')'], $line), " #*->\t"), explode("\n", $best['text'])));
        $quote = explode("\n", mb_strimwidth(implode("\n", $lines), 0, 500, '…', 'UTF-8'));
        $parts = [
            $en ? "I cannot write a full answer right now. This is what your lesson **{$name($best)}** says [{$best['no']}]:" : "ពេលនេះខ្ញុំមិនអាចសរសេរចម្លើយពេញលេញបានទេ។ នេះជាអ្វីដែលមេរៀន **{$name($best)}** បានសរសេរ [{$best['no']}]៖",
            implode("\n", array_map(fn (string $line) => "> - {$line}", $quote)),
        ];
        if ($passages) {
            $parts[] = ($en ? 'See also: ' : 'មើលបន្ថែម៖ ').implode(', ', array_map(fn (array $p) => "{$name($p)} [{$p['no']}]", array_slice($passages, 0, 3)));
        }

        return implode("\n\n", $parts);
    }

    /** What the model is told about this site. */
    public static function siteGuide(): string
    {
        $lines = [];
        foreach (self::PAGES as $en => [$km, $href]) {
            $lines[] = "- {$en} ({$km}): {$href}";
        }

        return "\n\nPages of this site. When the student asks where to do something here, name the page and link it in Markdown with exactly this address; never invent another page:\n".implode("\n", $lines);
    }
}
