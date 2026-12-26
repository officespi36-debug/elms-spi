<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Collection;

/** Which semester a student took a course in, from the school's own semesters, courses and enrolments. */
class StudyTermService
{
    private ?Collection $semesters = null;

    /** @return array{key: string, year: string, number: int}|null */
    public function of(Enrollment $enrollment, Course $course): ?array
    {
        $semester = $course->semester_id ? $this->semesters()->firstWhere('id', $course->semester_id) : null;
        if ($semester && $term = $this->fromSemester($semester)) {
            return $term;
        }
        // The course says the year; the semester is the course's own, else the one of the enrolment.
        if ($term = $this->term((string) $course->academic_year, (string) ($course->semester ?: $enrollment->semester))) {
            return $term;
        }
        $day = ($enrollment->enrolled_at ?? $enrollment->created_at);
        $semester = $day ? $this->on(LocalTime::fromUtc($day)->format('Y-m-d')) : null;

        return $semester ? $this->fromSemester($semester) : null;
    }

    /** "Semester 2" while it runs; what a new enrolment gets when nobody chose. */
    public function current(): ?string
    {
        $semester = $this->on(now(LocalTime::TIMEZONE)->format('Y-m-d'));

        return $semester && ($term = $this->fromSemester($semester)) ? "Semester {$term['number']}" : null;
    }

    /**
     * What the student may choose on the results page.
     *
     * @return array{terms: list<array<string, mixed>>, courses: list<array<string, mixed>>}
     */
    public function choices(User $student): array
    {
        $courses = StudentRecords::enrollments($student, null)
            ->filter(fn ($e) => $e->status !== null && ! in_array($e->status, ['pending_payment', 'cancelled'], true))
            ->load('course:id,title,title_kh,academic_year,semester,semester_id')
            ->filter(fn ($e) => $e->course !== null)->unique('course_id')
            ->map(fn ($e) => ['id' => $e->course_id, 'title' => $e->course->title, 'title_km' => $e->course->title_kh, 'term' => $this->of($e, $e->course)]);

        return [
            'terms' => $courses->pluck('term')->filter()->unique('key')->sortByDesc('key')->values()->all(),
            'courses' => $courses->sortBy('title')->map(fn ($c) => array_replace($c, ['term' => $c['term']['key'] ?? null]))->values()->all(),
        ];
    }

    private function semesters(): Collection
    {
        return $this->semesters ??= Semester::get();
    }

    private function on(string $day): ?Semester
    {
        return $this->semesters()->first(fn ($s) => $s->start_date && $s->end_date && substr((string) $s->start_date, 0, 10) <= $day && substr((string) $s->end_date, 0, 10) >= $day);
    }

    private function fromSemester(Semester $semester): ?array
    {
        return $this->term("{$semester->parent_year} {$semester->name} {$semester->code}", (string) $semester->semester_num);
    }

    private function term(string $year, string $semester): ?array
    {
        if (! preg_match('/(\d{4})\D+(\d{4})/u', $year, $y) || ! preg_match('/\d/', $semester, $n)) {
            return null;
        }

        return ['key' => "{$y[1]}-{$y[2]}-{$n[0]}", 'year' => "{$y[1]}–{$y[2]}", 'number' => (int) $n[0]];
    }
}
