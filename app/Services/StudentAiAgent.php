<?php

namespace App\Services;

use App\Http\Controllers\Student\DashboardController;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The student portal's built-in "AI Support" agent.
 *
 * It recognises the common student questions in Khmer and English, looks up the student's own data
 * (the same data the dashboard shows, plus certificates, payments and suggested courses) and answers
 * at once, without calling an outside AI service. answer() returns null for a question it does not
 * recognise (for example "explain photosynthesis"); the caller then hands that to the AI tutor model.
 */
class StudentAiAgent
{
    /**
     * Keywords per intent, lower case. ASCII keywords match whole words; Khmer keywords match
     * anywhere (Khmer is written without spaces between words). The intent whose matched keywords
     * are longest in total wins, so specific phrases beat single words.
     */
    private const INTENTS = [
        'explain'       => ['explain', 'define', 'definition', 'ពន្យល់', 'គឺជាអ្វី', 'មានន័យថា', 'និយមន័យ'],
        'greeting'      => ['hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening', 'សួស្តី', 'សួស្ដី', 'ជំរាបសួរ', 'ជម្រាបសួរ'],
        'thanks'        => ['thank', 'thanks', 'thank you', 'អរគុណ'],
        'capabilities'  => ['what can you do', 'what can you help', 'how can you help', 'ជួយអ្វីខ្លះ', 'ធ្វើអ្វីបាន', 'អាចជួយអ្វី'],
        'overview'      => ['summary', 'summarise', 'summarize', 'overview', 'how am i doing', 'my status', 'សង្ខេប', 'ទិដ្ឋភាពទូទៅ', 'ស្ថានភាពសិក្សា', 'ស្ថានភាពរបស់ខ្ញុំ'],
        'courses'       => ['my courses', 'enrolled courses', 'how many courses', 'courses am i', 'វគ្គរបស់ខ្ញុំ', 'វគ្គដែលខ្ញុំ', 'វគ្គសិក្សារបស់ខ្ញុំ', 'ចុះឈ្មោះប៉ុន្មាន'],
        'continue'      => ['continue', 'next lesson', 'resume', 'what should i study', 'what to study', 'បន្តមេរៀន', 'បន្តរៀន', 'មេរៀនបន្ទាប់', 'រៀនអ្វីបន្ទាប់', 'គួររៀនអ្វី'],
        'deadlines'     => ['deadline', 'deadlines', 'due', 'upcoming', 'schedule', 'calendar', 'exam', 'exams', 'ផុតកំណត់', 'កាលវិភាគ', 'ប្រតិទិន', 'ខាងមុខ', 'អ្វីខ្លះខាងមុខ', 'ប្រឡង', 'ត្រូវធ្វើ'],
        'quiz'          => ['quiz', 'quizzes', 'test', 'tests', 'score', 'scores', 'grade', 'grades', 'result', 'results', 'marks', 'តេស្ត', 'ពិន្ទុ', 'លទ្ធផល', 'និទ្ទេស'],
        'assignment'    => ['assignment', 'assignments', 'homework', 'submit', 'កិច្ចការ', 'ដាក់កិច្ចការ', 'លំហាត់ផ្ទះ'],
        'progress'      => ['progress', 'study time', 'learning time', 'how long', 'hours', 'វឌ្ឍនភាព', 'ម៉ោងសិក្សា', 'ពេលវេលាសិក្សា', 'រៀនបានប៉ុន្មាន'],
        'certificates'  => ['certificate', 'certificates', 'វិញ្ញាបនបត្រ'],
        'goals'         => ['goal', 'goals', 'todo', 'to-do', 'today', 'គោលដៅ', 'ថ្ងៃនេះ'],
        'plan'          => ['study plan', 'plan', 'organize', 'organise', 'ផែនការ', 'រៀបចំការសិក្សា', 'រៀបចំផែនការ'],
        'enroll'        => ['enroll', 'enrol', 'register', 'join a course', 'find course', 'find courses', 'suit my major', 'recommend', 'new course', 'browse', 'ចុះឈ្មោះ', 'ស្វែងរកវគ្គ', 'សមស្រប', 'សមស្របនឹងជំនាញ', 'ណែនាំវគ្គ', 'វគ្គថ្មី'],
        'teacher'       => ['teacher', 'teachers', 'instructor', 'classmate', 'classmates', 'discussion', 'discuss', 'គ្រូ', 'មិត្តរួមថ្នាក់', 'ពិភាក្សា'],
        'password'      => ['password', 'log in', 'login', 'sign in', 'forgot', 'ពាក្យសម្ងាត់', 'ចូលគណនី', 'ភ្លេច'],
        'tuition'       => ['tuition', 'fee', 'fees', 'payment', 'payments', 'pay', 'invoice', 'invoices', 'receipt', 'ថ្លៃសិក្សា', 'បង់ប្រាក់', 'បង់ថ្លៃ', 'វិក្កយបត្រ', 'បង្កាន់ដៃ'],
        'idcard'        => ['id card', 'student id', 'student card', 'កាតនិស្សិត', 'អត្តសញ្ញាណប័ណ្ណ'],
        'language'      => ['language', 'khmer', 'english', 'ភាសា'],
        'settings'      => ['setting', 'settings', 'profile', 'account', 'dark mode', 'theme', 'ការកំណត់', 'ព័ត៌មានផ្ទាល់ខ្លួន', 'គណនី'],
        'profile_info'  => ['my major', 'which semester', 'who am i', 'ជំនាញរបស់ខ្ញុំ', 'អត្តលេខ', 'ឆមាសអ្វី'],
        'announcements' => ['announcement', 'announcements', 'notification', 'notifications', 'news', 'សេចក្តីជូនដំណឹង', 'ការជូនដំណឹង', 'ដំណឹង'],
    ];

    private const KM_DAYS = ['Mon' => 'ចន្ទ', 'Tue' => 'អង្គារ', 'Wed' => 'ពុធ', 'Thu' => 'ព្រហស្បតិ៍', 'Fri' => 'សុក្រ', 'Sat' => 'សៅរ៍', 'Sun' => 'អាទិត្យ'];
    private const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];

    private User $user;
    private string $lang = 'km';
    private ?array $data = null;

    /**
     * @return array{intent: string, reply: string, actions: array, suggestions: array}|null
     */
    public function answer(User $user, string $message, string $lang = 'km'): ?array
    {
        $this->user = $user;
        $this->lang = $lang === 'en' ? 'en' : 'km';
        $this->data = null;

        $intent = $this->detectIntent($message);
        if ($intent === 'explain' && preg_match('/មេរៀនមួយ|a lesson/iu', $message)) {
            return $this->answerWhichLesson();
        }
        if ($intent === null || $intent === 'explain') {
            return null;
        }

        try {
            $result = $this->{'answer' . str_replace('_', '', ucwords($intent, '_'))}();
        } catch (\Throwable $e) {
            Log::warning('StudentAiAgent failed: ' . $e->getMessage(), ['intent' => $intent, 'user_id' => $user->id]);
            return null;
        }

        return [
            'intent'      => $intent,
            'reply'       => trim($result['reply']),
            'actions'     => array_values(array_filter($result['actions'] ?? [], fn ($a) => !empty($a['href']))),
            'suggestions' => $result['suggestions'] ?? $this->suggest(['deadlines', 'plan', 'quiz']),
        ];
    }

    public function detectIntent(string $message): ?string
    {
        $text = mb_strtolower(trim($message), 'UTF-8');
        $text = preg_replace('/[?!.,;:()\[\]"“”«»។៖]+/u', ' ', $text);
        $text = ' ' . preg_replace('/\s+/u', ' ', $text) . ' ';

        $best = null;
        $bestScore = 0;
        foreach (self::INTENTS as $intent => $keywords) {
            $score = 0;
            foreach ($keywords as $kw) {
                $hit = preg_match('/^[\x20-\x7E]+$/', $kw)
                    ? preg_match('/(?<![a-z0-9])' . preg_quote($kw, '/') . '(?![a-z0-9])/u', $text) === 1
                    : mb_strpos($text, $kw, 0, 'UTF-8') !== false;
                if ($hit) {
                    $score += mb_strlen($kw, 'UTF-8');
                }
            }
            if ($score > $bestScore) {
                $best = $intent;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * The lesson of the student's own courses that a message names, so that the AI tutor answers about that
     * lesson. Null when no lesson is named.
     *
     * @return array{context_course: string, lesson: string}|null
     */
    public function lessonNamedIn(User $user, string $message): ?array
    {
        $text = mb_strtolower($message, 'UTF-8');
        foreach ($this->studentLessons($user, 200) as $lesson) {
            foreach (array_filter([$lesson->kh_title, $lesson->title]) as $title) {
                if (mb_strlen($title) > 5 && str_contains($text, mb_strtolower($title, 'UTF-8'))
                    && (!str_contains($message, '(') || str_contains($message, $lesson->course_kh ?: $lesson->course) || str_contains($message, $lesson->course))) {
                    return ['context_course' => $lesson->course, 'lesson' => $lesson->title ?: $lesson->kh_title];
                }
            }
        }

        return null;
    }

    /** Lessons of the student's courses, the most recently opened first. */
    private function studentLessons(User $user, int $limit): \Illuminate\Support\Collection
    {
        return DB::table('lessons as l')
            ->leftJoin('modules as m', 'm.id', '=', 'l.module_id')
            ->join('courses as c', fn ($j) => $j->on('c.id', '=', DB::raw('COALESCE(l.course_id, m.course_id)')))
            ->join('enrollments as e', fn ($j) => $j->on('e.course_id', '=', 'c.id')->where('e.student_id', $user->id)->whereIn('e.status', ['active', 'completed']))
            ->leftJoin('lesson_progress as p', fn ($j) => $j->on('p.lesson_id', '=', 'l.id')->where('p.user_id', $user->id))
            ->where('c.status', 'published')
            ->orderByDesc('p.updated_at')->orderBy('l.id')
            ->limit($limit)
            ->get(['l.id', 'l.title', 'l.kh_title', 'c.title as course', 'c.title_kh as course_kh'])
            ->unique('id')->values();
    }

    private function answerWhichLesson(): array
    {
        $lessons = rescue(fn () => $this->studentLessons($this->user, 4), collect());

        return [
            'intent'      => 'explain',
            'reply'       => $lessons->isEmpty()
                ? $this->t('សូមវាយឈ្មោះមេរៀន ឬប្រធានបទដែលចង់ឲ្យពន្យល់។', 'Type the name of the lesson or topic you want explained.')
                : $this->t('តើចង់ឲ្យពន្យល់មេរៀនណា? ជ្រើសខាងក្រោម ឬវាយឈ្មោះប្រធានបទផ្សេង។', 'Which lesson should I explain? Pick one below, or type another topic.'),
            'actions'     => [],
            'suggestions' => $lessons->map(fn ($l) => $this->t('ពន្យល់ ', 'Explain ')
                . $this->t($l->kh_title ?: $l->title, $l->title ?: $l->kh_title)
                . ' (' . $this->t($l->course_kh ?: $l->course, $l->course) . ')')->all(),
        ];
    }

    // ---------------------------------------------------------------- intents

    private function answerGreeting(): array
    {
        $name = $this->studentName();
        return [
            'reply' => $this->t(
                "សួស្តី **{$name}**! ខ្ញុំជា AI Agent របស់ SPILMS។ ខ្ញុំអាចពិនិត្យវគ្គសិក្សា ថ្ងៃផុតកំណត់ ពិន្ទុ និងវឌ្ឍនភាពរបស់អ្នក ហើយជួយរៀបចំផែនការសិក្សាបាន។ តើចង់ឲ្យខ្ញុំជួយអ្វីមុនគេ?",
                "Hello **{$name}**! I'm the SPILMS AI Agent. I can check your courses, deadlines, scores and progress, and help you plan your study. What would you like to start with?"
            ),
            'suggestions' => $this->suggest(['overview', 'deadlines', 'plan']),
        ];
    }

    private function answerThanks(): array
    {
        return [
            'reply' => $this->t('មិនអីទេ! មានអ្វីទៀតសួរខ្ញុំបានគ្រប់ពេល។', "You're welcome! Ask me anything else, any time."),
            'suggestions' => $this->suggest(['continue', 'deadlines', 'plan']),
        ];
    }

    private function answerCapabilities(): array
    {
        return [
            'reply' => $this->t(
                "### ខ្ញុំអាចជួយអ្នកបាន\n- **ពិនិត្យព័ត៌មាន**៖ វគ្គសិក្សា វឌ្ឍនភាព ពិន្ទុ Quiz វិញ្ញាបនបត្រ និងការបង់ថ្លៃសិក្សា\n- **ថ្ងៃផុតកំណត់**៖ Quiz និងកិច្ចការដែលត្រូវធ្វើខាងមុខ\n- **រៀបចំផែនការ**៖ ផែនការសិក្សា ៧ ថ្ងៃ តាមកិច្ចការ និងវគ្គរបស់អ្នក\n- **ណែនាំការប្រើប្រាស់**៖ ចុះឈ្មោះ ដាក់កិច្ចការ ប្តូរពាក្យសម្ងាត់ កាតនិស្សិត\n- **ពន្យល់មេរៀន**៖ សួរសំណួរពីមេរៀនណាមួយ",
                "### Here's what I can do\n- **Check your data**: courses, progress, quiz scores, certificates and tuition payments\n- **Deadlines**: quizzes and assignments coming up\n- **Plan**: a 7-day study plan built from your courses and deadlines\n- **How-to help**: enrolling, submitting work, changing your password, your student ID\n- **Explain lessons**: ask about any lesson topic"
            ),
            'suggestions' => $this->suggest(['overview', 'plan', 'certificates']),
        ];
    }

    private function answerOverview(): array
    {
        $s = $this->data('stats', []);
        $c = $this->data('continueCourse');
        $events = $this->data('upcomingEvents', []);
        $quiz = $this->data('quizPerformance', []);

        $lines = [
            $this->t(
                '- វគ្គសិក្សា៖ **' . $this->n($s['enrolledCount'] ?? 0) . '** វគ្គ · កំពុងរៀន **' . $this->n($s['inProgressCount'] ?? 0) . '** · បញ្ចប់ **' . $this->n($s['completedCount'] ?? 0) . '**',
                '- Courses: **' . ($s['enrolledCount'] ?? 0) . '** enrolled · **' . ($s['inProgressCount'] ?? 0) . '** in progress · **' . ($s['completedCount'] ?? 0) . '** completed'
            ),
            $this->t('- ម៉ោងសិក្សាសរុប៖ **', '- Total study time: **') . $this->duration((int) ($s['totalSeconds'] ?? 0)) . '**' . $this->dailyAverageText(),
        ];
        if (!empty($quiz['hasData'])) {
            $lines[] = $this->t(
                '- ពិន្ទុ Quiz មធ្យម៖ **' . $this->n($quiz['averageScore'] ?? '—') . '** (' . $this->n($quiz['attemptsCount'] ?? 0) . ' ដង)',
                '- Quiz average: **' . ($quiz['averageScore'] ?? '—') . '** (' . ($quiz['attemptsCount'] ?? 0) . ' attempts)'
            );
        }
        $lines[] = $this->t('- វិញ្ញាបនបត្រ៖ **', '- Certificates: **') . $this->n($s['certificatesCount'] ?? 0) . '**';
        if ($c) {
            $lines[] = $this->t('- មេរៀនបន្ទាប់៖ **', '- Next lesson: **') . $this->pick($c, 'lastLesson') . '** — ' . $this->pick($c, 'title') . ' (' . $this->n((int) ($c['progress'] ?? 0)) . '%)';
        }
        if ($events) {
            $first = $events[0];
            $lines[] = $this->t(
                '- ខាងមុខ៖ **' . $this->n(count($events)) . '** កិច្ចការ/Quiz · បន្ទាប់គឺ **' . $this->pick($first, 'title') . '**',
                '- Coming up: **' . count($events) . '** quizzes & deadlines · next is **' . $this->pick($first, 'title') . '**'
            );
        }

        return [
            'reply' => '### ' . $this->t('សង្ខេបការសិក្សារបស់ ', 'Learning summary for ') . $this->studentName() . "\n" . implode("\n", $lines),
            'actions' => [
                $this->action('បន្តរៀន', 'Continue learning', $c['href'] ?? null),
                $this->action('ផ្ទាំងគ្រប់គ្រង', 'Dashboard', '/student/dashboard'),
            ],
            'suggestions' => $this->suggest(['deadlines', 'plan', 'quiz']),
        ];
    }

    private function answerCourses(): array
    {
        $courses = $this->data('dbCourses', []);
        if (!$courses) {
            return $this->noCourses();
        }

        $lines = [];
        foreach (array_slice($courses, 0, 8) as $course) {
            $lines[] = '- **' . $this->pick($course, 'title') . '** — ' . $this->n((int) ($course['progress'] ?? 0)) . '% · '
                . $this->t('មេរៀន ', 'lessons ') . $this->n((int) ($course['lessons_done'] ?? 0)) . '/' . $this->n((int) ($course['lessons_total'] ?? 0))
                . ' · ' . $this->statusLabel($course['status'] ?? '');
        }

        return [
            'reply' => '### ' . $this->t('វគ្គសិក្សារបស់អ្នក (' . $this->n(count($courses)) . ')', 'Your courses (' . count($courses) . ')') . "\n" . implode("\n", $lines),
            'actions' => [
                $this->action('វគ្គរបស់ខ្ញុំ', 'My courses', '/student/my-courses/enrolled'),
                $this->action('បន្តរៀន', 'Continue learning', $this->data('continueCourse')['href'] ?? null),
            ],
            'suggestions' => $this->suggest(['continue', 'progress', 'certificates']),
        ];
    }

    private function answerContinue(): array
    {
        $c = $this->data('continueCourse');
        if (!$c) {
            return $this->noCourses();
        }

        $reply = $this->t(
            'មេរៀនបន្ទាប់របស់អ្នកគឺ **' . $this->pick($c, 'lastLesson') . '** ក្នុងវគ្គ **' . $this->pick($c, 'title') . '**។ អ្នករៀនបាន **' . $this->n((int) ($c['progress'] ?? 0)) . '%** (មេរៀន ' . $this->n((int) ($c['lessons_done'] ?? 0)) . '/' . $this->n((int) ($c['lessons_total'] ?? 0)) . ')' . (!empty($c['last_accessed_km']) ? ' ហើយបានរៀនចុងក្រោយ ' . $this->n($c['last_accessed_km']) : ' ហើយមិនទាន់ចាប់ផ្តើមនៅឡើយ') . '។',
            'Your next lesson is **' . $this->pick($c, 'lastLesson') . '** in **' . $this->pick($c, 'title') . '**. You are **' . (int) ($c['progress'] ?? 0) . '%** through (' . (int) ($c['lessons_done'] ?? 0) . '/' . (int) ($c['lessons_total'] ?? 0) . ' lessons)' . (!empty($c['last_accessed']) ? ', last studied ' . $c['last_accessed'] : ', not started yet') . '.'
        );
        $reply .= "\n\n" . $this->t(
            "- ចុច **បន្តរៀន** ខាងក្រោម\n- មើលវីដេអូ និងអានឯកសារមេរៀន\n- ធ្វើ Quiz ក្រោយមេរៀន ដើម្បីរក្សាវឌ្ឍនភាព",
            "- Press **Continue learning** below\n- Watch the video and read the lesson materials\n- Take the quiz after the lesson to keep your progress"
        );

        return [
            'reply' => $reply,
            'actions' => [
                $this->action('បន្តរៀន', 'Continue learning', $c['href'] ?? null),
                $this->action('ទិដ្ឋភាពវគ្គ', 'Course overview', $c['overviewHref'] ?? null),
            ],
            'suggestions' => $this->suggest(['plan', 'deadlines', 'progress']),
        ];
    }

    private function answerDeadlines(): array
    {
        $events = $this->data('upcomingEvents', []);
        if (!$events) {
            return [
                'reply' => $this->t('អ្នកមិនមាន Quiz ឬកិច្ចការដែលជិតផុតកំណត់ទេនៅពេលនេះ។ ល្អណាស់! អាចបន្តរៀនមេរៀនបន្ទាប់បាន។', "You have no quizzes or assignments coming up right now. Nice! It's a good time to continue your next lesson."),
                'actions' => [
                    $this->action('ប្រតិទិន', 'Calendar', '/student/calendar'),
                    $this->action('បន្តរៀន', 'Continue learning', $this->data('continueCourse')['href'] ?? null),
                ],
                'suggestions' => $this->suggest(['continue', 'plan', 'progress']),
            ];
        }

        return [
            'reply' => '### ' . $this->t('ខាងមុខ (' . $this->n(count($events)) . ')', 'Coming up (' . count($events) . ')') . "\n" . implode("\n", array_map(fn ($e) => $this->eventLine($e), array_slice($events, 0, 8))),
            'actions' => [
                $this->action('ប្រតិទិន', 'Calendar', '/student/calendar'),
                $this->action('ថ្ងៃផុតកំណត់កិច្ចការ', 'Assignment deadlines', '/student/calendar?show=assignment'),
                $this->action('Quiz ខាងមុខ', 'Upcoming quizzes', '/student/calendar?show=quiz'),
            ],
            'suggestions' => $this->suggest(['plan', 'quiz', 'assignment']),
        ];
    }

    private function answerQuiz(): array
    {
        $quiz = $this->data('quizPerformance', []);
        $quizzes = array_values(array_filter($this->data('upcomingEvents', []), fn ($e) => ($e['type'] ?? '') === 'quiz'));

        $parts = [];
        if (!empty($quiz['hasData'])) {
            $parts[] = '### ' . $this->t('ពិន្ទុរបស់អ្នក', 'Your scores');
            $parts[] = $this->t(
                '- មធ្យម **' . $this->n($quiz['averageScore'] ?? '—') . '** · ខ្ពស់បំផុត **' . $this->n($quiz['highestScore'] ?? '—') . '** · ធ្វើបាន ' . $this->n($quiz['attemptsCount'] ?? 0) . ' ដង',
                '- Average **' . ($quiz['averageScore'] ?? '—') . '** · best **' . ($quiz['highestScore'] ?? '—') . '** · ' . ($quiz['attemptsCount'] ?? 0) . ' attempts'
            );
        } else {
            $parts[] = $this->t('អ្នកមិនទាន់បានធ្វើ Quiz ណាមួយនៅឡើយទេ។', "You haven't taken a quiz yet.");
        }
        if ($quizzes) {
            $parts[] = '### ' . $this->t('Quiz ដែលអាចធ្វើបាន', 'Quizzes you can take');
            foreach (array_slice($quizzes, 0, 5) as $e) {
                $parts[] = $this->eventLine($e);
            }
        }
        $parts[] = '### ' . $this->t('របៀបធ្វើ Quiz', 'How to take a quiz');
        $parts[] = $this->t(
            "- ម៉ឺនុយ **ការសិក្សារបស់ខ្ញុំ** → **កម្រងសំណួរ និងប្រឡង**\n- ជ្រើស Quiz ហើយចុច **ចាប់ផ្តើម**\n- ឆ្លើយគ្រប់សំណួរ រួចចុច **ដាក់ស្នើ** ដើម្បីមើលពិន្ទុភ្លាមៗ",
            "- Open **My Learning** → **Quizzes & Exams** in the menu\n- Pick a quiz and press **Start**\n- Answer every question, then **Submit** to see your score right away"
        );

        return [
            'reply' => implode("\n", $parts),
            'actions' => [
                $this->action('ធ្វើ Quiz', 'Take a quiz', $quizzes[0]['href'] ?? '/student/quizzes/practice'),
                $this->action('ពិន្ទុរបស់ខ្ញុំ', 'My scores', '/student/quizzes/scores'),
            ],
            'suggestions' => $this->suggest(['deadlines', 'progress', 'plan']),
        ];
    }

    private function answerAssignment(): array
    {
        $due = array_values(array_filter($this->data('upcomingEvents', []), fn ($e) => ($e['type'] ?? '') !== 'quiz'));

        $parts = [];
        if ($due) {
            $parts[] = '### ' . $this->t('កិច្ចការដែលត្រូវដាក់', 'Work to hand in');
            foreach (array_slice($due, 0, 5) as $e) {
                $parts[] = $this->eventLine($e);
            }
        } else {
            $parts[] = $this->t('អ្នកមិនមានកិច្ចការជិតផុតកំណត់ទេ។', 'You have no assignments due soon.');
        }
        $parts[] = '### ' . $this->t('របៀបដាក់កិច្ចការ', 'How to submit an assignment');
        $parts[] = $this->t(
            "- ម៉ឺនុយ **ការសិក្សារបស់ខ្ញុំ** → **កិច្ចការសិក្សា**\n- បើកកិច្ចការ អានការណែនាំ\n- ភ្ជាប់ឯកសារ ឬសរសេរចម្លើយ រួចចុច **ដាក់ស្នើ** មុនថ្ងៃផុតកំណត់",
            "- Open **My Learning** → **Assignments** in the menu\n- Open the assignment and read the instructions\n- Attach your file or write your answer, then press **Submit** before the deadline"
        );

        return [
            'reply' => implode("\n", $parts),
            'actions' => [
                $this->action('កិច្ចការ', 'Assignments', '/student/assignments'),
                $this->action('ថ្ងៃផុតកំណត់', 'Deadlines', '/student/calendar?show=assignment'),
            ],
            'suggestions' => $this->suggest(['deadlines', 'plan', 'teacher']),
        ];
    }

    private function answerProgress(): array
    {
        $s = $this->data('stats', []);
        $b = $this->data('studyTimeBreakdown', []);
        $courses = $this->data('dbCourses', []);

        $week = 0;
        $bestDay = null;
        foreach (($b['series'] ?? []) as $pt) {
            $sec = (int) ($pt['seconds'] ?? 0);
            $week += $sec;
            if ($sec > 0 && (!$bestDay || $sec > $bestDay['seconds'])) {
                $bestDay = $pt;
            }
        }

        $lines = [
            $this->t('- ម៉ោងសិក្សាសរុប៖ **', '- Total study time: **') . $this->duration((int) ($s['totalSeconds'] ?? 0)) . '**' . $this->dailyAverageText(),
            $this->t('- ៧ ថ្ងៃចុងក្រោយ៖ **', '- Last 7 days: **') . $this->duration($week) . '**'
                . ($bestDay ? $this->t(' (ច្រើនជាងគេថ្ងៃ' . (self::KM_DAYS[$bestDay['label'] ?? ''] ?? '') . ')', ' (most on ' . ($bestDay['label'] ?? '') . ')') : ''),
            $this->t(
                '- មេរៀន ' . $this->n($b['lessonsPct'] ?? 0) . '% · អនុវត្ត ' . $this->n($b['practicePct'] ?? 0) . '% · Quiz ' . $this->n($b['quizPct'] ?? 0) . '%',
                '- Lessons ' . ($b['lessonsPct'] ?? 0) . '% · practice ' . ($b['practicePct'] ?? 0) . '% · quizzes ' . ($b['quizPct'] ?? 0) . '%'
            ),
            $this->t(
                '- វគ្គ៖ បញ្ចប់ **' . $this->n($s['completedCount'] ?? 0) . '** · កំពុងរៀន **' . $this->n($s['inProgressCount'] ?? 0) . '** ក្នុងចំណោម ' . $this->n($s['enrolledCount'] ?? 0),
                '- Courses: **' . ($s['completedCount'] ?? 0) . '** completed · **' . ($s['inProgressCount'] ?? 0) . '** in progress of ' . ($s['enrolledCount'] ?? 0)
            ),
        ];
        if ($courses) {
            $lines[] = '### ' . $this->t('វឌ្ឍនភាពតាមវគ្គ', 'By course');
            foreach (array_slice($courses, 0, 6) as $course) {
                $lines[] = '- ' . $this->pick($course, 'title') . ' — **' . $this->n((int) ($course['progress'] ?? 0)) . '%**';
            }
        }

        return [
            'reply' => '### ' . $this->t('វឌ្ឍនភាពសិក្សារបស់អ្នក', 'Your learning progress') . "\n" . implode("\n", $lines),
            'actions' => [
                $this->action('ម៉ោងសិក្សា', 'Learning time', '/student/progress/learning-time'),
                $this->action('ទិដ្ឋភាពវឌ្ឍនភាព', 'Progress overview', '/student/progress/overview'),
            ],
            'suggestions' => $this->suggest(['plan', 'certificates', 'continue']),
        ];
    }

    private function answerCertificates(): array
    {
        $certs = [];
        try {
            $certs = Certificate::with('course:id,title,title_kh')
                ->where('student_id', $this->user->id)
                ->where(fn ($q) => $q->whereNull('status')->orWhereIn('status', ['valid', 'issued']))
                ->latest('issued_at')
                ->limit(10)
                ->get(['id', 'course_id', 'certificate_number', 'grade', 'issued_at']);
        } catch (\Throwable $e) {
            $certs = collect();
        }

        $parts = [];
        if ($certs->isNotEmpty()) {
            $parts[] = '### ' . $this->t('វិញ្ញាបនបត្ររបស់អ្នក (' . $this->n($certs->count()) . ')', 'Your certificates (' . $certs->count() . ')');
            foreach ($certs as $cert) {
                $title = $this->lang === 'km' ? ($cert->course?->title_kh ?: $cert->course?->title) : ($cert->course?->title ?: $cert->course?->title_kh);
                $parts[] = '- **' . ($title ?: $this->t('វគ្គសិក្សា', 'Course')) . '**'
                    . ($cert->certificate_number ? ' · ' . $cert->certificate_number : '')
                    . ($cert->issued_at ? ' · ' . $this->date($cert->issued_at) : '')
                    . ($cert->grade ? ' · ' . $this->t('និទ្ទេស ', 'grade ') . $cert->grade : '');
            }
        } else {
            $parts[] = $this->t('អ្នកមិនទាន់មានវិញ្ញាបនបត្រនៅឡើយទេ។', "You don't have a certificate yet.");
        }

        $closest = collect($this->data('dbCourses', []))
            ->filter(fn ($c) => ($c['status'] ?? '') !== 'completed' && (int) ($c['progress'] ?? 0) > 0)
            ->sortByDesc(fn ($c) => (int) ($c['progress'] ?? 0))
            ->first();
        if ($closest) {
            $parts[] = $this->t(
                'វិញ្ញាបនបត្របន្ទាប់ដែលជិតបំផុត៖ **' . $this->pick($closest, 'title') . '** (' . $this->n((int) $closest['progress']) . '%)។ បញ្ចប់មេរៀន សំណួរ និងកិច្ចការទាំងអស់ បន្ទាប់មកគ្រូស្នើ ហើយសាលាអនុម័ត។',
                'Your closest next certificate: **' . $this->pick($closest, 'title') . '** (' . (int) $closest['progress'] . '%). Finish every lesson, pass the quizzes and assignments; then your teacher nominates you and the school approves it.'
            );
        }
        $parts[] = $this->t(
            '- ទាញយក៖ ម៉ឺនុយ **សមិទ្ធផល និងវិញ្ញាបនបត្រ** → ចុច **ទាញយក PDF**',
            '- To download: **Achievements & Certificates** → **Download PDF**'
        );

        return [
            'reply' => implode("\n", $parts),
            'actions' => [
                $this->action('វិញ្ញាបនបត្ររបស់ខ្ញុំ', 'My certificates', '/student/certificates/my-certificates'),
                $this->action('លក្ខខណ្ឌវិញ្ញាបនបត្រ', 'Certificate requirements', '/student/certificates/my-certificates?tab=eligibility'),
            ],
            'suggestions' => $this->suggest(['progress', 'continue', 'plan']),
        ];
    }

    private function answerGoals(): array
    {
        $goals = $this->data('todayGoals', []);
        $items = $goals['items'] ?? [];
        $parts = [];

        if ($items) {
            $parts[] = '### ' . $this->t(
                'គោលដៅថ្ងៃនេះ (' . $this->n($goals['completedCount'] ?? 0) . '/' . $this->n($goals['totalCount'] ?? count($items)) . ')',
                "Today's goals (" . ($goals['completedCount'] ?? 0) . '/' . ($goals['totalCount'] ?? count($items)) . ')'
            );
            foreach ($items as $g) {
                $title = $this->lang === 'km' ? ($g['titleKm'] ?? $g['title'] ?? '') : ($g['titleEn'] ?? $g['title'] ?? '');
                $parts[] = '- ' . (!empty($g['completed']) ? $this->t('រួចរាល់ — ', 'Done — ') : $this->t('មិនទាន់ — ', 'To do — ')) . $title;
            }
        } else {
            $parts[] = $this->t('អ្នកមិនទាន់កំណត់គោលដៅថ្ងៃនេះទេ។ អាចបន្ថែមនៅលើផ្ទាំងគ្រប់គ្រង។', "You haven't set any goals for today. You can add them on your dashboard.");
        }

        $c = $this->data('continueCourse');
        $events = $this->data('upcomingEvents', []);
        if ($c || $events) {
            $parts[] = '### ' . $this->t('ណែនាំសម្រាប់ថ្ងៃនេះ', 'Suggested for today');
            if ($c) {
                $parts[] = $this->t('- រៀន **', '- Study **') . $this->pick($c, 'lastLesson') . '** — ' . $this->pick($c, 'title');
            }
            if ($events) {
                $parts[] = $this->t('- រៀបចំ៖ ', '- Prepare: ') . '**' . $this->pick($events[0], 'title') . '** (' . $this->n($this->pick($events[0], 'date')) . ')';
            }
        }

        return [
            'reply' => implode("\n", $parts),
            'actions' => [
                $this->action('ផ្ទាំងគ្រប់គ្រង', 'Dashboard', '/student/dashboard'),
                $this->action('បន្តរៀន', 'Continue learning', $c['href'] ?? null),
            ],
            'suggestions' => $this->suggest(['plan', 'deadlines', 'progress']),
        ];
    }

    /** A 7-day plan: dated deadlines go on the day before they are due, lessons rotate through unfinished courses. */
    private function answerPlan(): array
    {
        $courses = array_values(array_filter($this->data('dbCourses', []), fn ($c) => ($c['status'] ?? '') !== 'completed'));
        $events = $this->data('upcomingEvents', []);
        if (!$courses && !$events) {
            return $this->noCourses();
        }

        // Course the student was last on first, then the ones closest to finishing.
        $continueId = $this->data('continueCourse')['id'] ?? null;
        usort($courses, function ($a, $b) use ($continueId) {
            if (($a['id'] ?? null) === $continueId) return -1;
            if (($b['id'] ?? null) === $continueId) return 1;
            return (int) ($b['progress'] ?? 0) <=> (int) ($a['progress'] ?? 0);
        });

        $tz = DashboardAnalyticsService::TIMEZONE;
        $today = Carbon::now($tz)->startOfDay();
        $slots = array_fill(0, 7, []);
        $undated = [];
        foreach ($events as $e) {
            $due = $this->parseEventDate($e['date'] ?? '', $tz);
            if ($due) {
                $offset = max(0, (int) $today->diffInDays($due->copy()->startOfDay(), false) - 1);
                if ($offset < 7) {
                    $slots[$offset][] = $e;
                }
            } else {
                $undated[] = $e;
            }
        }
        foreach (array_values($undated) as $i => $e) {
            $slots[min(6, 1 + $i * 2)][] = $e;
        }

        $minutes = $this->dailyTargetMinutes();
        $lines = [];
        $timesPlanned = [];
        for ($d = 0; $d < 7; $d++) {
            $day = $today->copy()->addDays($d);
            $tasks = [];
            foreach ($slots[$d] as $e) {
                $tasks[] = $this->t('ធ្វើ ', 'Do ') . '**' . $this->pick($e, 'title') . '**' . ($this->pick($e, 'course') ? ' (' . $this->pick($e, 'course') . ')' : '');
            }
            if ($d === 6) {
                $tasks[] = $this->t('រំលឹកមេរៀនសប្តាហ៍នេះ និងធ្វើ Quiz អនុវត្ត', "Review this week's lessons and take a practice quiz");
            } elseif ($courses) {
                // Each time a course comes round again, move on to its following lesson.
                $course = $courses[$d % count($courses)];
                $key = $course['id'] ?? $d;
                $timesPlanned[$key] = ($timesPlanned[$key] ?? 0) + 1;
                $total = max(1, (int) ($course['lessons_total'] ?? 1));
                $next = (int) ($course['lessons_done'] ?? 0) + $timesPlanned[$key];
                $tasks[] = $this->t('រៀន ', 'Study ') . '**' . $this->pick($course, 'title') . '** — ' . ($next <= $total
                    ? $this->t('មេរៀនទី ' . $this->n($next), 'lesson ' . $next)
                    : $this->t('រំលឹក និងបញ្ចប់វគ្គ', 'review and finish the course'));
            }
            $lines[] = '- **' . $this->dayLabel($day, $d) . '** · ' . $this->n($minutes) . $this->t(' នាទី', ' min') . ' — ' . implode('; ', $tasks);
        }

        $reply = '### ' . $this->t('ផែនការសិក្សា ៧ ថ្ងៃ', '7-day study plan') . "\n" . implode("\n", $lines) . "\n\n"
            . $this->t(
                'ផែនការនេះផ្អែកលើវគ្គដែលអ្នកមិនទាន់បញ្ចប់ និងថ្ងៃផុតកំណត់របស់អ្នក។ កិច្ចការដែលមានថ្ងៃកំណត់ ត្រូវបានដាក់មុនថ្ងៃកំណត់មួយថ្ងៃ។ រៀនម៉ោងដដែលរៀងរាល់ថ្ងៃ នឹងងាយរក្សាទម្លាប់។',
                'This plan is built from your unfinished courses and your deadlines; work with a due date is placed the day before it is due. Studying at the same time each day makes the habit easier to keep.'
            );

        return [
            'reply' => $reply,
            'actions' => [
                $this->action('ចាប់ផ្តើមថ្ងៃនេះ', 'Start today', $this->data('continueCourse')['href'] ?? '/student/my-courses/enrolled'),
                $this->action('ប្រតិទិន', 'Calendar', '/student/calendar'),
            ],
            'suggestions' => $this->suggest(['deadlines', 'progress', 'continue']),
        ];
    }

    private function answerEnroll(): array
    {
        $enrolledIds = array_column($this->data('enrollments', []), 'course_id');
        $suggested = collect();
        $inMajor = false;
        try {
            $base = Course::query()->where('status', 'published')->whereNotIn('id', $enrolledIds ?: [0]);
            if ($this->user->major_id) {
                $suggested = (clone $base)->where('major_id', $this->user->major_id)->latest('id')->limit(5)->get(['id', 'title', 'title_kh', 'code']);
                $inMajor = $suggested->isNotEmpty();
            }
            if ($suggested->isEmpty()) {
                $suggested = $base->latest('id')->limit(5)->get(['id', 'title', 'title_kh', 'code']);
            }
        } catch (\Throwable $e) {
            $suggested = collect();
        }

        $parts = [];
        if ($suggested->isNotEmpty()) {
            if (!$inMajor && $this->user->major_id) {
                $parts[] = $this->t('អ្នកបានចុះឈ្មោះគ្រប់វគ្គក្នុងជំនាញរបស់អ្នករួចហើយ។ វគ្គផ្សេងទៀតដែលអ្នកអាចរៀនបន្ថែម៖', "You're already enrolled in every course of your major. Other courses you can also take:");
            }
            $parts[] = '### ' . ($inMajor ? $this->t('វគ្គក្នុងជំនាញរបស់អ្នក', 'Courses in your major') : $this->t('វគ្គដែលអ្នកអាចចុះឈ្មោះ', 'Courses you can join'));
            foreach ($suggested as $course) {
                $title = $this->lang === 'km' ? ($course->title_kh ?: $course->title) : ($course->title ?: $course->title_kh);
                $parts[] = '- **' . $title . '**' . ($course->code ? ' · ' . $course->code : '');
            }
        } else {
            $parts[] = $this->t('អ្នកបានចុះឈ្មោះគ្រប់វគ្គដែលមានរួចហើយ។', "You're already enrolled in every available course.");
        }
        $parts[] = '### ' . $this->t('របៀបចុះឈ្មោះ', 'How to enroll');
        $parts[] = $this->t(
            "- បើក **ស្វែងរកវគ្គ**\n- ជ្រើសវគ្គ ហើយមើលព័ត៌មានលម្អិត\n- ចុច **ចុះឈ្មោះ** — វគ្គនឹងបង្ហាញក្នុង **វគ្គរបស់ខ្ញុំ** ភ្លាមៗ",
            "- Open **Browse courses**\n- Pick a course and read its details\n- Press **Enroll** — it appears in **My courses** right away"
        );

        $actions = [$this->action('ស្វែងរកវគ្គ', 'Browse courses', '/student/browse')];
        if ($first = $suggested->first()) {
            $actions[] = $this->action('មើលវគ្គនេះ', 'View this course', "/student/courses/{$first->id}/overview");
        }

        return [
            'reply' => implode("\n", $parts),
            'actions' => $actions,
            'suggestions' => $this->suggest(['courses', 'plan', 'continue']),
        ];
    }

    private function answerTeacher(): array
    {
        $teachers = collect($this->data('dbCourses', []))
            ->filter(fn ($c) => !empty($c['teacher']))
            ->unique('teacher')
            ->take(5);

        $parts = [];
        if ($teachers->isNotEmpty()) {
            $parts[] = '### ' . $this->t('គ្រូរបស់អ្នក', 'Your teachers');
            foreach ($teachers as $c) {
                $parts[] = '- **' . $this->pick($c, 'teacher') . '** — ' . $this->pick($c, 'title');
            }
        }
        $parts[] = '### ' . $this->t('របៀបសួរគ្រូ', 'How to ask');
        $parts[] = $this->t(
            "- **សួរសំណួរ**៖ ម៉ឺនុយ **ទំនាក់ទំនង** → **សារ និងការពិភាក្សា** ឬចុចប៊ូតុងខាងក្រោម ជ្រើសវគ្គ ហើយសរសេរសំណួរ\n- **ក្រោមមេរៀន**៖ សរសេរមតិនៅផ្ទាំង **ពិភាក្សា** នៃមេរៀននោះ\n- គ្រូនឹងឆ្លើយ ហើយអ្នកនឹងទទួលការជូនដំណឹង",
            "- **Ask a question**: **Communication** → **Communication**, or the button below; pick the course and write your question\n- **Under a lesson**: comment in the lesson's **Discussion** tab\n- Your teacher replies and you get a notification"
        );

        return [
            'reply' => implode("\n", $parts),
            'actions' => [
                $this->action('សួរសំណួរ', 'Ask a question', '/student/discussions/ask'),
                $this->action('ការពិភាក្សា', 'Discussions', '/student/discussions'),
            ],
            'suggestions' => $this->suggest(['deadlines', 'assignment', 'continue']),
        ];
    }

    private function answerPassword(): array
    {
        return [
            'reply' => '### ' . $this->t('ពាក្យសម្ងាត់ និងការចូលគណនី', 'Password & login') . "\n" . $this->t(
                "- **ប្តូរពាក្យសម្ងាត់**៖ ប្រវត្តិរូប → ផ្ទាំង **សុវត្ថិភាព** → បញ្ចូលពាក្យសម្ងាត់ចាស់ និងថ្មី → **រក្សាទុក**\n- **ភ្លេចពាក្យសម្ងាត់**៖ នៅទំព័រចូលគណនី ចុច **ភ្លេចពាក្យសម្ងាត់?** ហើយអនុវត្តតាមតំណដែលផ្ញើទៅអ៊ីមែល\n- នៅផ្ទាំងសុវត្ថិភាព អ្នកក៏អាចមើលឧបករណ៍ដែលកំពុងចូលគណនី ហើយចាកចេញពីឧបករណ៍ដែលមិនស្គាល់បាន",
                "- **Change password**: Profile → **Security** tab → enter your current and new password → **Save**\n- **Forgot it**: on the login page press **Forgot password?** and follow the link sent to your email\n- The Security tab also lists the devices signed in to your account, so you can sign out of any you don't recognise"
            ),
            'actions' => [$this->action('សុវត្ថិភាពគណនី', 'Account security', '/student/profile?tab=security')],
            'suggestions' => $this->suggest(['settings', 'idcard', 'language']),
        ];
    }

    private function answerTuition(): array
    {
        $pending = collect();
        try {
            $pending = Payment::with('course:id,title,title_kh')
                ->where('student_id', $this->user->id)
                ->where('status', 'pending')
                ->latest('id')
                ->limit(5)
                ->get(['id', 'course_id', 'amount', 'currency', 'status']);
        } catch (\Throwable $e) {
            $pending = collect();
        }

        $parts = [];
        if ($pending->isNotEmpty()) {
            $parts[] = '### ' . $this->t('ការបង់ប្រាក់កំពុងរង់ចាំ (' . $this->n($pending->count()) . ')', 'Pending payments (' . $pending->count() . ')');
            foreach ($pending as $p) {
                $title = $this->lang === 'km' ? ($p->course?->title_kh ?: $p->course?->title) : ($p->course?->title ?: $p->course?->title_kh);
                $parts[] = '- ' . ($title ?: $this->t('ថ្លៃសិក្សា', 'Tuition')) . ' — **' . number_format((float) $p->amount, 2) . ' ' . ($p->currency ?: 'USD') . '**';
            }
        } else {
            $parts[] = $this->t('អ្នកមិនមានការបង់ប្រាក់ដែលកំពុងរង់ចាំទេ។', 'You have no pending payments.');
        }
        $parts[] = '### ' . $this->t('របៀបបង់ថ្លៃសិក្សា', 'How to pay');
        $parts[] = $this->t(
            "- បើក **ការបង់ប្រាក់របស់ខ្ញុំ** ហើយជ្រើសការបង់ប្រាក់\n- បង់តាម ABA រួចភ្ជាប់រូបបង្កាន់ដៃ\n- បន្ទាប់ពីផ្ទៀងផ្ទាត់ អ្នកអាចទាញយកបង្កាន់ដៃនៅ **បង្កាន់ដៃ**",
            "- Open **My payments** and pick the payment\n- Pay with ABA and attach the payment slip\n- Once it is verified, download your receipt from **Receipts**"
        );

        return [
            'reply' => implode("\n", $parts),
            'actions' => [
                $this->action('ការបង់ប្រាក់របស់ខ្ញុំ', 'My payments', '/student/payments/my-payments'),
                $this->action('បង្កាន់ដៃ', 'Receipts', '/student/payments/receipts'),
            ],
            'suggestions' => $this->suggest(['idcard', 'courses', 'settings']),
        ];
    }

    private function answerIdcard(): array
    {
        $p = $this->data('studentProfile', []);
        return [
            'reply' => '### ' . $this->t('កាតនិស្សិតឌីជីថល', 'Digital student ID') . "\n"
                . $this->t('- អត្តលេខ៖ **', '- Student ID: **') . ($p['student_id'] ?? '—') . "**\n"
                . $this->t('- ជំនាញ៖ **', '- Major: **') . ($this->lang === 'km' ? ($p['major'] ?? '—') : ($p['major_en'] ?? '—')) . "**\n"
                . $this->t(
                    "- បើក ប្រវត្តិរូប → ផ្ទាំង **កាតនិស្សិតឌីជីថល** ដើម្បីមើល ទាញយក ឬបោះពុម្ព\n- កាតមាន QR សម្រាប់ផ្ទៀងផ្ទាត់ភាពត្រឹមត្រូវ",
                    "- Open Profile → **Digital ID card** tab to view, download or print it\n- The card has a QR code anyone can scan to verify it"
                ),
            'actions' => [$this->action('កាតនិស្សិត', 'Student ID card', '/student/profile?tab=id-card')],
            'suggestions' => $this->suggest(['profile_info', 'tuition', 'settings']),
        ];
    }

    private function answerLanguage(): array
    {
        return [
            'reply' => $this->t(
                "ចុចលើ **ទង់ជាតិ** នៅរបារខាងលើ (ក្បែររូបប្រវត្តិរូប) ដើម្បីប្តូររវាងភាសាខ្មែរ និងអង់គ្លេសភ្លាមៗ។ ប្រព័ន្ធនឹងចងចាំភាសាដែលអ្នកជ្រើស។",
                "Press the **flag** in the top bar (next to your profile picture) to switch between Khmer and English instantly. Your choice is remembered."
            ),
            'actions' => [],
            'suggestions' => $this->suggest(['settings', 'capabilities', 'overview']),
        ];
    }

    private function answerSettings(): array
    {
        return [
            'reply' => '### ' . $this->t('ប្រវត្តិរូប និងការកំណត់', 'Profile & settings') . "\n" . $this->t(
                "- **ព័ត៌មានផ្ទាល់ខ្លួន**៖ ប្រវត្តិរូប → ផ្ទាំង **ព័ត៌មានផ្ទាល់ខ្លួន** → កែ ហើយ **រក្សាទុក**\n- **រូបប្រវត្តិរូប**៖ ចុចរូបនៅរបារខាងលើ → រូបកាមេរ៉ា\n- **ពាក្យសម្ងាត់**៖ ផ្ទាំង **សុវត្ថិភាព**\n- **Light/Dark Mode**៖ ប៊ូតុង ព្រះអាទិត្យ/ព្រះចន្ទ នៅរបារខាងលើ",
                "- **Personal details**: Profile → **Personal info** tab → edit and **Save**\n- **Profile photo**: press your picture in the top bar, then the camera icon\n- **Password**: the **Security** tab\n- **Light/Dark mode**: the sun/moon button in the top bar"
            ),
            'actions' => [
                $this->action('ព័ត៌មានផ្ទាល់ខ្លួន', 'Personal info', '/student/profile?tab=personal'),
                $this->action('សុវត្ថិភាព', 'Security', '/student/profile?tab=security'),
            ],
            'suggestions' => $this->suggest(['password', 'language', 'idcard']),
        ];
    }

    private function answerProfileInfo(): array
    {
        $p = $this->data('studentProfile', []);
        $term = $this->data('academicTerm', []);
        $s = $this->data('stats', []);

        return [
            'reply' => '### ' . $this->studentName() . "\n"
                . $this->t('- អត្តលេខ៖ **', '- Student ID: **') . ($p['student_id'] ?? '—') . "**\n"
                . $this->t('- ជំនាញ៖ **', '- Major: **') . ($this->lang === 'km' ? ($p['major'] ?? '—') : ($p['major_en'] ?? '—')) . "**\n"
                . $this->t('- ឆមាស៖ **', '- Term: **') . ($term[$this->lang] ?? '—') . "**\n"
                . $this->t('- វគ្គដែលបានចុះឈ្មោះ៖ **', '- Enrolled courses: **') . $this->n($s['enrolledCount'] ?? 0) . '**',
            'actions' => [$this->action('ប្រវត្តិរូប', 'My profile', '/student/profile')],
            'suggestions' => $this->suggest(['idcard', 'courses', 'progress']),
        ];
    }

    private function answerAnnouncements(): array
    {
        $items = $this->data('announcements', []);
        $unread = (int) $this->data('unreadAnnouncementsCount', 0);

        $parts = [];
        if ($items) {
            $parts[] = '### ' . $this->t('សេចក្តីជូនដំណឹងថ្មីៗ', 'Latest announcements') . ($unread ? ' (' . $this->n($unread) . $this->t(' មិនទាន់អាន)', ' unread)') : '');
            foreach (array_slice($items, 0, 5) as $a) {
                $title = $this->lang === 'km' ? ($a['title_kh'] ?? $a['title_en'] ?? '') : ($a['title_en'] ?? $a['title_kh'] ?? '');
                $parts[] = '- ' . (empty($a['is_read']) ? '**' . $title . '**' : $title);
            }
        } else {
            $parts[] = $this->t('មិនមានសេចក្តីជូនដំណឹងថ្មីទេ។ ការជូនដំណឹងពីមេរៀន និង Quiz មាននៅកណ្តឹងនៅរបារខាងលើ។', 'There are no new announcements. Lesson and quiz notifications are under the bell in the top bar.');
        }

        return [
            'reply' => implode("\n", $parts),
            'actions' => [
                $this->action('ការជូនដំណឹង', 'Notifications', '/student/notifications'),
                $this->action('សេចក្តីជូនដំណឹង', 'Announcements', '/student/notifications?tab=announcements'),
            ],
            'suggestions' => $this->suggest(['deadlines', 'overview', 'continue']),
        ];
    }

    private function noCourses(): array
    {
        return [
            'reply' => $this->t(
                'អ្នកមិនទាន់មានវគ្គសិក្សាសកម្មនៅឡើយទេ។ សូមចូលទៅ **ស្វែងរកវគ្គ** ដើម្បីចុះឈ្មោះវគ្គដំបូងរបស់អ្នក។',
                "You don't have an active course yet. Open **Browse courses** to enroll in your first one."
            ),
            'actions' => [$this->action('ស្វែងរកវគ្គ', 'Browse courses', '/student/browse')],
            'suggestions' => $this->suggest(['enroll', 'capabilities', 'idcard']),
        ];
    }

    // ---------------------------------------------------------------- helpers

    /** The student's dashboard data (cached; same numbers the dashboard shows). */
    private function data(string $key, $default = null)
    {
        if ($this->data === null) {
            try {
                [$this->data] = app(DashboardController::class)->resolveDashboardPayload($this->user);
            } catch (\Throwable $e) {
                Log::warning('StudentAiAgent could not load dashboard data: ' . $e->getMessage(), ['user_id' => $this->user->id]);
                $this->data = [];
            }
        }

        return $this->data[$key] ?? $default;
    }

    /** Follow-up questions, in the student's language. */
    private function suggest(array $intents): array
    {
        $q = [
            'overview'     => ['សង្ខេបការសិក្សារបស់ខ្ញុំ', 'Summarise my learning'],
            'deadlines'    => ['តើខ្ញុំមានកិច្ចការអ្វីខ្លះខាងមុខ?', 'What deadlines do I have?'],
            'plan'         => ['រៀបចំផែនការសិក្សា ៧ ថ្ងៃ', 'Make me a 7-day study plan'],
            'quiz'         => ['ពិន្ទុ Quiz របស់ខ្ញុំ', 'Show my quiz scores'],
            'continue'     => ['មេរៀនបន្ទាប់របស់ខ្ញុំ', "What's my next lesson?"],
            'progress'     => ['វឌ្ឍនភាពសិក្សារបស់ខ្ញុំ', 'Show my progress'],
            'certificates' => ['វិញ្ញាបនបត្ររបស់ខ្ញុំ', 'My certificates'],
            'courses'      => ['វគ្គរបស់ខ្ញុំ', 'List my courses'],
            'assignment'   => ['កិច្ចការដែលត្រូវដាក់', 'Assignments to submit'],
            'teacher'      => ['របៀបសួរគ្រូ', 'How do I ask my teacher?'],
            'enroll'       => ['ណែនាំវគ្គថ្មីសម្រាប់ខ្ញុំ', 'Recommend new courses'],
            'settings'     => ['ការកំណត់គណនី', 'Account settings'],
            'password'     => ['ប្តូរពាក្យសម្ងាត់', 'Change my password'],
            'language'     => ['ប្តូរភាសា', 'Change language'],
            'idcard'       => ['កាតនិស្សិតរបស់ខ្ញុំ', 'My student ID card'],
            'tuition'      => ['ថ្លៃសិក្សារបស់ខ្ញុំ', 'My tuition payments'],
            'profile_info' => ['ជំនាញរបស់ខ្ញុំ និងឆមាសអ្វី?', 'My major and semester'],
            'capabilities' => ['អ្នកអាចជួយអ្វីខ្លះ?', 'What can you do?'],
        ];

        return array_values(array_map(fn ($i) => $q[$i][$this->lang === 'km' ? 0 : 1], array_filter($intents, fn ($i) => isset($q[$i]))));
    }

    private function t(string $km, string $en): string
    {
        return $this->lang === 'km' ? $km : $en;
    }

    /** Khmer digits in Khmer replies. */
    private function n($value): string
    {
        $value = (string) $value;
        return $this->lang === 'km' ? strtr($value, ['0' => '០', '1' => '១', '2' => '២', '3' => '៣', '4' => '៤', '5' => '៥', '6' => '៦', '7' => '៧', '8' => '៨', '9' => '៩']) : $value;
    }

    /** "title" / "title_km" / "title_kh" field in the reply language. */
    private function pick(array $row, string $field): string
    {
        $km = $row[$field . '_km'] ?? $row[$field . '_kh'] ?? null;
        return (string) ($this->lang === 'km' ? ($km ?: ($row[$field] ?? '')) : (($row[$field] ?? '') ?: $km));
    }

    private function action(string $km, string $en, ?string $href): array
    {
        return ['label' => $this->t($km, $en), 'href' => $href];
    }

    private function studentName(): string
    {
        return $this->lang === 'km' ? ($this->user->name_kh ?: $this->user->name) : ($this->user->name ?: $this->user->name_kh);
    }

    private function duration(int $seconds): string
    {
        $h = intdiv(max(0, $seconds), 3600);
        $m = intdiv(max(0, $seconds) % 3600, 60);
        return $this->t($this->n($h) . ' ម៉ោង ' . $this->n($m) . ' នាទី', "{$h}h {$m}m");
    }

    private function dailyAverageText(): string
    {
        $avg = $this->dailyAverageHours();
        return $avg > 0 ? $this->t(' · មធ្យម ' . $this->n($avg) . ' ម៉ោង/ថ្ងៃ', " · avg {$avg}h / day") : '';
    }

    private function dailyAverageHours(): float
    {
        $raw = (string) ($this->data('studyTimeBreakdown', [])['dailyAverage'] ?? '');
        if (!preg_match('/([\d.]+)\s*([hm])/', $raw, $m)) {
            return 0.0;
        }

        // Short averages arrive in minutes ("5m / day"), longer ones in hours ("1.5h / day").
        return round($m[2] === 'm' ? (float) $m[1] / 60 : (float) $m[1], 1);
    }

    /** Daily study time for the plan: the student's own average, rounded to 15 minutes, 30–120. */
    private function dailyTargetMinutes(): int
    {
        $avg = $this->dailyAverageHours();
        return $avg > 0 ? (int) min(120, max(30, round($avg * 60 / 15) * 15)) : 45;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'completed'   => $this->t('បញ្ចប់', 'Completed'),
            'in_progress' => $this->t('កំពុងរៀន', 'In progress'),
            default       => $this->t('មិនទាន់ចាប់ផ្តើម', 'Not started'),
        };
    }

    private function eventLine(array $e): string
    {
        $type = match ($e['type'] ?? '') {
            'quiz'       => 'Quiz',
            'assignment' => $this->t('កិច្ចការ', 'Assignment'),
            'class'      => $this->t('ថ្នាក់', 'Class'),
            default      => $this->t('ផុតកំណត់', 'Deadline'),
        };
        $bits = array_filter([$this->pick($e, 'course'), $this->when($e)]);

        return '- **' . $this->pick($e, 'title') . '** (' . $type . ')' . ($bits ? ' — ' . implode(' · ', $bits) : '');
    }

    /** "26 Dec 2026, 23:59" in the student's language. */
    private function when(array $e): string
    {
        try {
            $at = Carbon::createFromFormat('M d, Y h:i A', ($e['date'] ?? '') . ' ' . ($e['time'] ?? ''));
        } catch (\Throwable) {
            return trim($this->pick($e, 'date') . ' ' . $this->pick($e, 'time'));
        }

        return $this->t(
            $this->n($at->day) . ' ' . self::KM_MONTHS[$at->month - 1] . ' ' . $this->n($at->year) . ' ម៉ោង ' . $this->n($at->format('H:i')),
            $at->format('j M Y, H:i')
        );
    }

    private function parseEventDate(string $date, string $tz): ?Carbon
    {
        if (!preg_match('/^[A-Z][a-z]{2} \d{2}, \d{4}$/', $date)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('M d, Y', $date, $tz);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function dayLabel(Carbon $day, int $offset): string
    {
        if ($this->lang === 'km') {
            $name = $offset === 0 ? 'ថ្ងៃនេះ' : ($offset === 1 ? 'ថ្ងៃស្អែក' : 'ថ្ងៃ' . (self::KM_DAYS[$day->format('D')] ?? ''));
            return $name . ' ' . $this->n($day->day) . ' ' . self::KM_MONTHS[$day->month - 1];
        }

        return ($offset === 0 ? 'Today' : ($offset === 1 ? 'Tomorrow' : $day->format('D'))) . ' ' . $day->format('j M');
    }

    private function date($value): string
    {
        $d = Carbon::parse($value);
        return $this->lang === 'km'
            ? $this->n($d->day) . ' ' . self::KM_MONTHS[$d->month - 1] . ' ' . $this->n($d->year)
            : $d->format('j M Y');
    }
}
