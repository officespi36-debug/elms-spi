<?php

namespace App\Services;

use App\Models\StudyAdvice;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\SkillCatalogue;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * AI Recommendations: finds the student's gaps in their own scores and lessons, proposes what to do,
 * keeps the accepted proposals in a day-by-day plan and notices when they are done.
 *
 * What is proposed follows fixed rules over real records, so every reason can be checked. The AI only
 * writes the summary, and only when the student asks for it.
 */
class StudyAdviceService
{
    private const SHOWN = 8;

    private const PER_DAY = 2;

    private const QUIET_DAYS = 7;

    private const NOTE = 'note';

    public function __construct(private AiTutorChatService $ai) {}

    public static function createSchema(): void
    {
        if (! Schema::hasTable('study_advice')) {
            Schema::create('study_advice', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('key', 60); // what is proposed, e.g. "quiz:12"
                $table->string('status', 12);
                $table->date('plan_on')->nullable();
                $table->json('card')->nullable(); // the proposal as the student saw it
                $table->timestamp('answered_at')->nullable();
                $table->timestamp('done_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'key']);
            });
        }
        if (! Schema::hasTable('learning_goals')) {
            Schema::create('learning_goals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('kind', 12);
                $table->unsignedSmallInteger('target');
                $table->timestamps();
                $table->unique(['user_id', 'kind']);
            });
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('study_advice', fn () => Schema::hasTable('learning_goals'), fn () => self::createSchema());
    }

    /** @return array<string, mixed> */
    public function page(User $student): array
    {
        self::ready();
        $facts = StudentLearningFacts::of($student);
        $answers = StudyAdvice::where('user_id', $student->id)->orderBy('id')->get()->keyBy('key');
        $note = $answers->pull(self::NOTE);
        $proposals = $this->proposals($facts);
        $this->notice($answers, $facts);
        $dismissed = $answers->where('status', StudyAdvice::DISMISSED);

        return [
            'gaps' => $this->gaps($facts),
            'target' => StudentLearningFacts::target(),
            'proposals' => $proposals->reject(fn (array $card) => $answers->has($card['key']) && $answers[$card['key']]->status !== StudyAdvice::DONE)->take(self::SHOWN)->values(),
            'dismissed' => $proposals->filter(fn (array $card) => $dismissed->has($card['key']))->values(),
            'plan' => $answers->where('status', StudyAdvice::ACCEPTED)->sortBy('plan_on')->map(fn (StudyAdvice $row) => $this->planned($row, $proposals))->values(),
            'done' => $answers->where('status', StudyAdvice::DONE)->sortByDesc('done_at')->take(20)
                ->map(fn (StudyAdvice $row) => $row->card + ['id' => $row->id, 'done_at' => $row->done_at?->toIso8601String()])->values(),
            'note' => $note ? $note->card + ['at' => $note->answered_at?->toIso8601String()] : null,
            'today' => now(LocalTime::TIMEZONE)->toDateString(),
            'has_courses' => $facts['courses']->isNotEmpty(),
        ];
    }

    /** Accepts, dismisses or takes back an answer. The card comes from the rules, not from the browser. */
    public function answer(User $student, string $key, string $status): void
    {
        self::ready();
        if ($status === 'open') {
            StudyAdvice::where('user_id', $student->id)->where('key', $key)->where('key', '!=', self::NOTE)->delete();

            return;
        }
        $card = $this->proposals(StudentLearningFacts::of($student))->firstWhere('key', $key);
        abort_unless($card, 404, 'ការណែនាំនេះលែងមានទៀតហើយ (This recommendation is no longer current).');
        $accepted = $status === StudyAdvice::ACCEPTED;
        StudyAdvice::updateOrCreate(['user_id' => $student->id, 'key' => $key], [
            'status' => $status, 'card' => $card, 'answered_at' => now(), 'done_at' => null,
            'plan_on' => $accepted ? $this->freeDay($student) : null,
        ]);
    }

    public function move(User $student, int $id, string $day): void
    {
        self::ready();
        StudyAdvice::where('user_id', $student->id)->where('status', StudyAdvice::ACCEPTED)->findOrFail($id)->update(['plan_on' => $day]);
    }

    /** A short summary by the AI of the same facts the page shows. No name and no other personal detail is sent. */
    public function writeNote(User $student, string $lang): array
    {
        self::ready();
        $facts = StudentLearningFacts::of($student);
        $say = fn (array $row) => $row[$lang] ?: $row['en'];
        $lines = [
            ...$this->gaps($facts)->map(fn (array $gap) => "Area: {$say($gap)}. Average {$gap['score']}%, pass mark {$gap['target']}%. Below the mark: ".(implode('; ', array_map(fn ($row) => "{$say($row)} {$row['score']}%", $gap['weak'])) ?: 'nothing')),
            ...$facts['courses']->map(fn (array $c) => "Course: {$say($c)}. Lessons finished {$c['done']} of {$c['total']}. Last opened: ".($c['last_on'] ?? 'never')),
            ...$this->proposals($facts)->take(self::SHOWN)->map(fn (array $card) => "Proposed: {$say($card)} ({$card['kind']}). Reason: {$say($card['why'])}"),
        ];
        try {
            $answer = $this->ai->generateStructuredOrCustomText(
            'You are a study adviser at Saint Paul Institute. Use ONLY the facts given; never invent scores, dates, lessons or people. '
            .'Write to the student directly: one sentence on what goes well, then the most important gap and why, then two or three concrete next steps chosen from the proposals. '
            .'At most 110 words, plain sentences or a short numbered list, no headings. Write in '.($lang === 'en' ? 'English.' : 'natural Khmer.'),
            'Today: '.now(LocalTime::TIMEZONE)->toDateString()."\n".implode("\n", $lines)
            );
        } catch (\RuntimeException) {
            $answer = ['body' => $this->ownNote($facts, $lang), 'provider' => ElmsAiService::PROVIDER];
        }
        $card = ['html' => $this->ai->renderSafeHtml($answer['body']), 'lang' => $lang, 'provider' => $answer['provider']];
        StudyAdvice::updateOrCreate(['user_id' => $student->id, 'key' => self::NOTE], ['status' => self::NOTE, 'card' => $card, 'answered_at' => now()]);

        return $card + ['at' => now()->toIso8601String()];
    }

    /** The same summary by the E-LMS itself, from the same facts, for when no model can be reached. */
    private function ownNote(array $facts, string $lang): string
    {
        $en = $lang === 'en';
        $say = fn (array $row) => $row[$lang] ?: $row['en'];
        $gaps = $this->gaps($facts);
        $best = $gaps->sortByDesc('score')->first();
        $low = $gaps->first(fn (array $gap) => $gap['score'] < $gap['target'] || $gap['weak']);
        $parts = [];
        if ($best && $best['score'] >= $best['target']) {
            $parts[] = $en ? "You do well in **{$say($best)}**: {$best['score']}% on average." : "អ្នករៀនបានល្អក្នុង **{$say($best)}** ដោយបានពិន្ទុមធ្យម {$best['score']}%។";
        }
        if ($low) {
            $weak = $low['weak'] ? "{$say($low['weak'][0])} ({$low['weak'][0]['score']}%)" : "{$low['score']}%";
            $parts[] = $en ? "The first thing to strengthen is **{$say($low)}**: {$weak}, and the pass mark is {$low['target']}%." : "ចំណុចដែលគួរពង្រឹងមុនគេគឺ **{$say($low)}**៖ {$weak} ខណៈពិន្ទុជាប់គឺ {$low['target']}%។";
        } elseif ($gaps->isNotEmpty()) {
            $parts[] = $en ? 'No score is below its pass mark.' : 'គ្មានពិន្ទុណាទាបជាងពិន្ទុជាប់ទេ។';
        } else {
            $parts[] = $en ? 'You have no scores yet.' : 'អ្នកមិនទាន់មានពិន្ទុនៅឡើយទេ។';
        }
        $next = $this->proposals($facts)->take(3)->values()->map(fn (array $card, int $i) => ($i + 1).". {$say($card)}".($card['course'] ? " ({$say($card['course'])})" : '').": {$say($card['why'])}");
        if ($next->isNotEmpty()) {
            $parts[] = ($en ? 'Next:' : 'ជំហានបន្ទាប់៖')."\n\n".$next->implode("\n");
        }

        return implode("\n\n", $parts);
    }

    // ---- Gaps

    /** One row per course and per practice program that has a score, the weakest first. Each quiz counts once, with its best score. */
    private function gaps(array $facts): Collection
    {
        $courses = $facts['courses']->keyBy('id');

        return self::best($facts['results'])
            ->groupBy(fn (array $row) => $row['kind'] === 'skill' ? "skill-{$row['program']}" : "course-{$row['course_id']}")
            ->map(function (Collection $rows, string $area) use ($courses) {
                [$type, $id] = explode('-', $area, 2);
                $name = $type === 'skill'
                    ? ['km' => 'អនុវត្តជំនាញ '.SkillCatalogue::PROGRAMS[$id]['name_kh'], 'en' => SkillCatalogue::PROGRAMS[$id]['name'].' practice']
                    : (($course = $courses->get((int) $id)) ? ['km' => $course['km'], 'en' => $course['en']] : null);

                return $name ? $name + [
                    'area' => $area,
                    'kind' => $type,
                    'score' => (int) round($rows->avg('score')),
                    'target' => (int) round($rows->avg('target')),
                    'count' => $rows->count(),
                    'weak' => $rows->filter(fn (array $row) => $row['score'] < $row['target'])->sortBy('score')->take(3)
                        ->map(fn (array $row) => ['km' => $row['km'], 'en' => $row['en'], 'score' => (int) round($row['score']), 'href' => $row['href']])->values()->all(),
                ] : null;
            })->filter()->sortBy(fn (array $gap) => $gap['score'] - $gap['target'])->values();
    }

    /** @return Collection<string, array<string, mixed>> the best try of each quiz, exercise and handed-in work */
    private static function best(Collection $results): Collection
    {
        return $results->sortByDesc('score')->unique('item')->keyBy('item');
    }

    // ---- Proposals

    /** @return Collection<int, array<string, mixed>> the most useful first */
    private function proposals(array $facts): Collection
    {
        $courses = $facts['courses']->keyBy('id');
        $courseOf = fn (?int $id) => ($c = $courses->get($id)) ? ['km' => $c['km'], 'en' => $c['en']] : null;
        $best = self::best($facts['results']);
        $weak = $best->filter(fn (array $row) => $row['score'] < $row['target'])->sortBy(fn (array $row) => $row['score'] - $row['target']);
        $mark = fn (array $row) => ['km' => 'បាន '.round($row['score'])."% ត្រូវការ {$row['target']}%", 'en' => 'You have '.round($row['score'])."%, the mark is {$row['target']}%"];
        $cards = collect();

        foreach ($facts['returned'] as $row) {
            $cards->push(['key' => $row['key'], 'kind' => $row['kind'], 'km' => $row['km'], 'en' => $row['en'], 'href' => $row['href'], 'course' => $courseOf($row['course_id']),
                'why' => ['km' => 'គ្រូសុំឲ្យកែ ហើយប្រគល់ម្តងទៀត', 'en' => 'Your teacher asked for changes'], 'minutes' => null]);
        }
        foreach ($weak as $row) {
            if ($row['kind'] === 'quiz') {
                // The lesson the quiz belongs to first, then the quiz again.
                $quiz = $facts['quizzes'][(int) substr($row['item'], 5)];
                $lesson = $quiz->lesson_id ? collect($courses->get($quiz->course_id)['lessons'] ?? [])->firstWhere('id', $quiz->lesson_id) : null;
                if ($lesson) {
                    $cards->push(self::lessonCard($courses[$quiz->course_id], $lesson, "review:{$lesson['id']}", ['km' => "ពិន្ទុ «{$row['km']}» ".round($row['score']).'%', 'en' => "“{$row['en']}” scored ".round($row['score']).'%']));
                }
            }
            if ($row['again']) {
                $exercise = $row['kind'] === 'skill' ? $facts['exercises'][(int) substr($row['item'], 6)] : null;
                $cards->push(['key' => $row['item'], 'kind' => $row['kind'], 'km' => $row['km'], 'en' => $row['en'], 'href' => $row['href'], 'course' => $courseOf($row['course_id']),
                    'why' => $mark($row), 'minutes' => $exercise?->estimated_minutes]);
            } elseif ($row['kind'] === 'lab') {
                $cards->push(['key' => "again:{$row['tool']}", 'kind' => 'lab', 'km' => $row['km'], 'en' => $row['en'], 'href' => $row['href'], 'course' => $courseOf($row['course_id']), 'why' => $mark($row), 'minutes' => null]);
            }
        }

        $quietSince = now(LocalTime::TIMEZONE)->subDays(self::QUIET_DAYS)->toDateString();
        $lessons = $courses->filter(fn (array $c) => $c['done'] < $c['total'])->map(function (array $course) use ($quietSince) {
            $next = $course['lessons']->firstWhere('done', false);
            $days = $course['last_on'] ? (int) Carbon::parse($course['last_on'])->diffInDays(now(LocalTime::TIMEZONE)->toDateString()) : null;
            $why = match (true) {
                $days === null => ['km' => 'មិនទាន់ចាប់ផ្តើមវគ្គនេះ', 'en' => 'You have not started this course'],
                $course['last_on'] < $quietSince => ['km' => "មិនបានរៀនវគ្គនេះ {$days} ថ្ងៃ", 'en' => "Not opened for {$days} days"],
                default => ['km' => "រៀនបាន {$course['done']}/{$course['total']} មេរៀន", 'en' => "{$course['done']} of {$course['total']} lessons finished"],
            };

            return self::lessonCard($course, $next, "lesson:{$next['id']}", $why) + ['last' => $course['last_on'] ?? ''];
        })->sortByDesc('last')->map(fn (array $card) => array_diff_key($card, ['last' => 1]));

        // A new exercise of the student's own program, the easiest that is still open.
        $level = ['easy' => 0, 'medium' => 1, 'hard' => 2];
        $fresh = $facts['exercises']->where('program', $facts['program'])->reject(fn ($e) => $best->has("skill:{$e->id}"))->sortBy(fn ($e) => $level[$e->difficulty] ?? 3)->take(1)
            ->map(fn ($e) => ['key' => "skill:{$e->id}", 'kind' => 'skill', 'km' => $e->title, 'en' => $e->title_en ?: $e->title, 'href' => "/student/skill-practice/{$e->slug}", 'course' => null,
                'why' => ['km' => 'មិនទាន់ធ្វើ ត្រូវនឹងជំនាញរបស់អ្នក', 'en' => 'New to you, from your own program'], 'minutes' => $e->estimated_minutes]);

        // Work on gaps and lessons in turn, so one long list does not hide the other.
        $steps = collect();
        for ($i = 0; $i < max($cards->count(), $lessons->count()); $i++) {
            $steps->push($cards->get($i), $lessons->values()->get($i));
        }

        return $steps->concat($fresh->values())->filter()->unique('key')->values();
    }

    private static function lessonCard(array $course, array $lesson, string $key, array $why): array
    {
        return ['key' => $key, 'kind' => 'lesson', 'km' => $lesson['km'], 'en' => $lesson['en'], 'href' => "/student/my-courses/{$course['id']}/lessons/{$lesson['id']}",
            'course' => ['km' => $course['km'], 'en' => $course['en']], 'why' => $why, 'minutes' => $lesson['seconds'] ? max(1, (int) round($lesson['seconds'] / 60)) : null];
    }

    // ---- Plan

    private function planned(StudyAdvice $row, Collection $proposals): array
    {
        // The current reason when it still applies, else the one the student accepted.
        return ($proposals->firstWhere('key', $row->key) ?? $row->card) + ['id' => $row->id, 'plan_on' => $row->plan_on?->toDateString()];
    }

    private function freeDay(User $student): string
    {
        $taken = StudyAdvice::where('user_id', $student->id)->where('status', StudyAdvice::ACCEPTED)->pluck('plan_on')->countBy(fn ($day) => $day?->toDateString());
        $day = now(LocalTime::TIMEZONE);
        while (($taken[$day->toDateString()] ?? 0) >= self::PER_DAY) {
            $day = $day->addDay();
        }

        return $day->toDateString();
    }

    /** Marks accepted proposals as done once the records show it. Only what happened after accepting counts for a repeat. */
    private function notice(Collection $answers, array $facts): void
    {
        $lessons = $facts['courses']->pluck('lessons')->flatten(1)->keyBy('id');
        $returned = $facts['returned']->keyBy('key');
        foreach ($answers->where('status', StudyAdvice::ACCEPTED) as $row) {
            [$kind, $id] = explode(':', $row->key, 2);
            $tried = fn (string $item) => $facts['results']->first(fn (array $r) => $r['item'] === $item && $r['score'] >= $r['target'] && Carbon::parse($r['at'])->gte($row->answered_at));
            $done = match ($kind) {
                'lesson' => (bool) ($lessons->get((int) $id)['done'] ?? false),
                'review' => ($lessons->get((int) $id)['touched'] ?? 0) >= $row->answered_at->getTimestamp(),
                'quiz', 'skill' => (bool) $tried($row->key),
                'assignment', 'lab' => ! $returned->has($row->key),
                'again' => $facts['results']->contains(fn (array $r) => ($r['tool'] ?? null) === $id && $r['score'] >= $r['target'] && Carbon::parse($r['at'])->gte($row->answered_at)),
                default => false,
            };
            if ($done) {
                $row->update(['status' => StudyAdvice::DONE, 'done_at' => now()]);
            }
        }
    }
}
