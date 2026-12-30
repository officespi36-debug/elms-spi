<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Http\Controllers\Student\DashboardController;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Module;
use App\Models\QuizAttempt;
use App\Models\StudyDaily;
use App\Models\User;
use App\Services\CourseProgressService;
use App\Services\DashboardAnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentDashboardAndEnrolledParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reads_only_existing_enrollments_and_refreshes_after_changes(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $major = Major::create(['name' => 'Dashboard test major']);
        $course = Course::create(['title' => 'Published', 'code' => 'DASH101', 'major_id' => $major->id, 'teacher_id' => $teacher->id, 'status' => 'published']);
        $module = Module::create(['course_id' => $course->id, 'title' => 'Module']);
        $lesson = Lesson::create(['module_id' => $module->id, 'course_id' => $course->id, 'title' => 'First', 'order' => 1, 'duration_seconds' => 600]);
        $dashboard = app(DashboardController::class);
        [$empty] = $dashboard->resolveDashboardPayload($student, true);
        $this->assertSame(0, $empty['stats']['enrolledCount']);
        $this->assertDatabaseMissing('enrollments', ['student_id' => $student->id]);

        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()]);
        $analytics = app(DashboardAnalyticsService::class);
        $analytics->invalidateUserCache($student->id);
        [$initial] = $dashboard->resolveDashboardPayload($student);
        $this->assertSame(1, $initial['stats']['enrolledCount']);
        $this->assertSame(0, $initial['stats']['inProgressCount']);

        $keys = ['teacher_id' => $teacher->id, 'course_id' => $course->id];
        $base = now();
        foreach ([2, 2, 3, 4, 5] as $hours) {
            DB::table('deadlines')->insert($keys + ['title' => "Due $hours", 'due_at' => $base->copy()->addHours($hours)]);
        }
        $session = $keys + [
            'title' => 'First class', 'start_at' => now()->addHour(), 'end_at' => now()->addMinutes(90), 'published_at' => now(),
        ];
        DB::table('teacher_schedules')->insert([$session, $session]);
        // Teacher updates do not necessarily invalidate individual student caches.
        $this->travel(61)->seconds();
        [$scheduled, $stale] = $dashboard->resolveDashboardPayload($student);
        $this->assertFalse($stale);
        $this->assertCount(4, $scheduled['upcomingEvents']);
        $this->assertSame('live', $scheduled['upcomingEvents'][0]['type']);
        $this->assertSame(['First class', 'Due 2', 'Due 3', 'Due 4'], array_column($scheduled['upcomingEvents'], 'title'));

        $progress = LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $lesson->id, 'percent' => 50, 'seconds_watched' => 300]);
        $progress->updated_at = now()->subDays(12);
        $progress->save();
        $analytics->invalidateUserCache($student->id);
        [$active] = $dashboard->resolveDashboardPayload($student);
        $this->assertSame(1, $active['stats']['inProgressCount']);
        $this->assertSame(0, $active['stats']['totalSeconds']);

        $analytics->recordDailyDelta($student->id, 'lesson', 35);
        $analytics->invalidateUserCache($student->id);
        [$updated] = $dashboard->resolveDashboardPayload($student);
        $this->assertSame(35, $updated['stats']['totalSeconds']);
    }

    public function test_dashboard_never_shows_a_failed_query_as_a_zero(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $major = Major::create(['name' => 'Failure test major']);
        $course = Course::create(['title' => 'Open', 'code' => strtoupper(substr(md5('Open'), 0, 8)), 'major_id' => $major->id, 'teacher_id' => $teacher->id, 'status' => 'published']);
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()]);
        $dashboard = app(DashboardController::class);

        // Nothing stored yet: the part is named, and the answer is not kept.
        \Illuminate\Support\Facades\Schema::rename('quiz_attempts', 'quiz_attempts_away');
        [$partly] = $dashboard->resolveDashboardPayload($student);
        $this->assertContains('work', $partly['failedParts']);
        \Illuminate\Support\Facades\Schema::rename('quiz_attempts_away', 'quiz_attempts');

        foreach (['deadlines' => 'deadlines', 'teacher_schedules' => 'deadlines', 'announcements' => 'announcements', 'certificates' => 'certificates', 'student_goals' => 'goals', 'attendance_records' => 'attendance'] as $table => $part) {
            \Illuminate\Support\Facades\Schema::rename($table, $table . '_away');
            [$partly] = $dashboard->resolveDashboardPayload($student);
            $this->assertContains($part, $partly['failedParts'], $table);
            \Illuminate\Support\Facades\Schema::rename($table . '_away', $table);
        }
        [$whole] = $dashboard->resolveDashboardPayload($student);
        $this->assertSame([], $whole['failedParts']);
        $this->assertArrayNotHasKey('dashboardOldAt', $whole);

        // A complete copy exists: it is shown with its time until the database answers again.
        app(DashboardAnalyticsService::class)->invalidateUserCache($student->id);
        foreach (['quiz_attempts', 'enrollments'] as $table) {
            \Illuminate\Support\Facades\Schema::rename($table, $table . '_away');
            [$old] = $dashboard->resolveDashboardPayload($student);
            $this->assertSame($whole['overview'], $old['overview']);
            $this->assertNotNull($old['dashboardOldAt']);
            \Illuminate\Support\Facades\Schema::rename($table . '_away', $table);
        }
        [$again] = $dashboard->resolveDashboardPayload($student);
        $this->assertArrayNotHasKey('dashboardOldAt', $again);
        $this->getJson('/health?check=student-dashboard')->assertOk()->assertJson(['dashboardDatabase' => 'ready']);
    }

    public function test_course_progress_service_states_and_percentages(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);

        $major = Major::create(['name' => 'Progress test major']);
        $courseEmpty = Course::create(['title' => 'Empty Course', 'code' => strtoupper(substr(md5('Empty Course'), 0, 8)), 'major_id' => $major->id, 'teacher_id' => $teacher->id, 'status' => 'published']);
        $courseOne = Course::create(['title' => 'One Lesson', 'code' => strtoupper(substr(md5('One Lesson'), 0, 8)), 'major_id' => $major->id, 'teacher_id' => $teacher->id, 'status' => 'published']);
        $courseTwo = Course::create(['title' => 'Two Lessons', 'code' => strtoupper(substr(md5('Two Lessons'), 0, 8)), 'major_id' => $major->id, 'teacher_id' => $teacher->id, 'status' => 'published']);

        $moduleOne = Module::create(['course_id' => $courseOne->id, 'title' => 'M1']);
        $moduleTwo = Module::create(['course_id' => $courseTwo->id, 'title' => 'M2']);
        $l1 = Lesson::create(['course_id' => $courseOne->id, 'module_id' => $moduleOne->id, 'title' => 'L1', 'order' => 1, 'duration_seconds' => 600]);
        $l2a = Lesson::create(['course_id' => $courseTwo->id, 'module_id' => $moduleTwo->id, 'title' => 'L2A', 'order' => 1, 'duration_seconds' => 600]);
        $l2b = Lesson::create(['course_id' => $courseTwo->id, 'module_id' => $moduleTwo->id, 'title' => 'L2B', 'order' => 2, 'duration_seconds' => 600]);

        $svc = app(CourseProgressService::class);
        $this->assertSame('coming_soon', $svc->calculate($student, $courseEmpty)['state']);
        $this->assertSame('not_started', $svc->calculate($student, $courseTwo)['state']);

        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $l1->id, 'percent' => 100, 'seconds_watched' => 600, 'completed_at' => now()]);
        $resOne = $svc->calculate($student, $courseOne);
        $this->assertSame('completed', $resOne['state']);
        $this->assertSame(100, $resOne['percent']);

        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $l2a->id, 'percent' => 100, 'seconds_watched' => 600, 'completed_at' => now()]);
        $resTwo = $svc->calculate($student, $courseTwo);
        $this->assertSame('in_progress', $resTwo['state']);
        $this->assertSame(50, $resTwo['percent']);
    }

    public function test_watching_90_percent_does_not_mark_lesson_completed(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $major = Major::create(['name' => 'Threshold test major']);
        $course = Course::create(['title' => 'Threshold Course', 'code' => strtoupper(substr(md5('Threshold Course'), 0, 8)), 'major_id' => $major->id, 'teacher_id' => $teacher->id, 'status' => 'published']);
        $module = Module::create(['course_id' => $course->id, 'title' => 'M']);
        $lesson = Lesson::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'Watched Lesson', 'order' => 1, 'duration_seconds' => 600]);

        LessonProgress::create([
            'user_id' => $student->id,
            'lesson_id' => $lesson->id,
            'percent' => 90,
            'seconds_watched' => 540,
        ]);

        $progress = app(CourseProgressService::class)->calculate($student, $course);
        $this->assertSame('in_progress', $progress['state']);
        $this->assertSame(0, $progress['percent'], 'Only finished lessons count.');
        $this->assertSame(0, $progress['lessons_done']);
    }

    public function test_study_daily_clamp_and_analytics_parity(): void
    {
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);
        $analytics = app(DashboardAnalyticsService::class);

        $analytics->recordDailyDelta($studentA->id, 'lesson', 120);
        $today = Carbon::now(DashboardAnalyticsService::TIMEZONE)->toDateString();
        $row = StudyDaily::where('user_id', $studentA->id)->whereDate('study_date', $today)->first();
        $this->assertNotNull($row);
        $this->assertSame(40, $row->seconds);

        $win7 = $analytics->getWindowAnalytics($studentA, 7);
        $seriesSum = collect($win7['series'])->sum('seconds');
        $this->assertSame($win7['totalSeconds'], $seriesSum);
        $this->assertNull($win7['trend']);
        $this->assertFalse($analytics->getQuizPerformance($studentA)['hasData']);
        $this->assertSame(0, $analytics->getWindowAnalytics($studentB, 7)['totalSeconds']);
    }
}
