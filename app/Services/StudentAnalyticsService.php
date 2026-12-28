<?php

namespace App\Services;

use App\Models\LearningActivity;
use App\Models\LearningGoal;
use App\Models\StudyDaily;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Facades\Schema;

/**
 * Learning Analytics: one year of the student's own records, day by day. The page filters them itself,
 * so changing the period or the course needs no new request.
 */
class StudentAnalyticsService
{
    private const DAYS = 366;

    /** @return array<string, mixed> */
    public function page(User $student): array
    {
        StudyAdviceService::ready();
        $facts = StudentLearningFacts::of($student);
        $from = now(LocalTime::TIMEZONE)->subDays(self::DAYS - 1)->toDateString();
        $courses = $facts['courses'];

        return [
            'today' => now(LocalTime::TIMEZONE)->toDateString(),
            'from' => $from,
            'courses' => $courses->map(fn (array $c) => [
                'id' => $c['id'], 'km' => $c['km'], 'en' => $c['en'], 'done' => $c['done'], 'total' => $c['total'], 'last_on' => $c['last_on'],
                'href' => "/student/my-courses/{$c['id']}/overview",
            ]),
            'days' => $this->days($student, $from),
            'lessons' => $courses->flatMap(fn (array $c) => $c['lessons']->where('done', true)
                ->map(fn (array $l) => ['on' => $l['done_on'], 'course_id' => $c['id'], 'km' => $l['km'], 'en' => $l['en']]))->sortBy('on')->values(),
            'results' => $facts['results']->map(fn (array $r) => array_diff_key($r, ['again' => 1, 'at' => 1, 'program' => 1, 'tool' => 1]))->values(),
            'goals' => LearningGoal::where('user_id', $student->id)->pluck('target', 'kind'),
            'limits' => LearningGoal::KINDS,
        ];
    }

    /**
     * Measured study time: a row per day, kind and course, in seconds. The lesson player and the study timer
     * both see the same lesson, so the larger of the two counts, not the sum. Time known without a course
     * is in rows whose course is null.
     *
     * @return list<array{on: string, kind: string, course_id: ?int, seconds: int}>
     */
    private function days(User $student, string $from): array
    {
        $rows = [];
        $timed = [];
        if (Schema::hasTable('learning_activities')) {
            $activities = LearningActivity::where('user_id', $student->id)->where('activity_date', '>=', $from)
                ->selectRaw('activity_date, activity_type, course_id, SUM(duration_seconds) AS seconds')->groupBy('activity_date', 'activity_type', 'course_id')->toBase()->get();
            foreach ($activities as $row) {
                $on = substr((string) $row->activity_date, 0, 10);
                $kind = in_array($row->activity_type, ['lesson', 'document', 'quiz', 'assignment'], true) ? $row->activity_type : 'practice';
                $rows[] = ['on' => $on, 'kind' => $kind, 'course_id' => $row->course_id ? (int) $row->course_id : null, 'seconds' => (int) $row->seconds];
                $timed["{$on} {$kind}"] = ($timed["{$on} {$kind}"] ?? 0) + (int) $row->seconds;
            }
        }
        foreach (StudyDaily::where('user_id', $student->id)->where('study_date', '>=', $from)->toBase()->get(['study_date', 'kind', 'seconds']) as $row) {
            $on = substr((string) $row->study_date, 0, 10);
            $more = (int) $row->seconds - ($timed["{$on} {$row->kind}"] ?? 0);
            if ($more > 0) {
                $rows[] = ['on' => $on, 'kind' => $row->kind, 'course_id' => null, 'seconds' => $more];
            }
        }

        return array_values(array_filter($rows, fn (array $row) => $row['seconds'] > 0));
    }
}
