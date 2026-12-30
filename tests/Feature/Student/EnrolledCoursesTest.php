<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Module;
use App\Models\User;
use App\Services\CourseProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EnrolledCoursesTest extends TestCase
{
    use RefreshDatabase;

    private int $made = 0;

    private function course(array $with = []): Course
    {
        $n = ++$this->made;

        return Course::create($with + [
            'title' => "Course $n", 'code' => "ENR$n", 'status' => 'published',
            'major_id' => Major::firstOrCreate(['name' => 'Enrolled test major'])->id,
            'teacher_id' => $with['teacher_id'] ?? User::factory()->create(['role' => 'teacher'])->id,
        ]);
    }

    private function lesson(Course $course, array $with = []): Lesson
    {
        $module = Module::firstOrCreate(['course_id' => $course->id, 'title' => 'First module']);

        return Lesson::create($with + ['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'Lesson ' . ++$this->made, 'order' => $this->made]);
    }

    private function enrol(User $student, Course $course): Enrollment
    {
        return Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()]);
    }

    private function shown(User $student, string $query = ''): array
    {
        return $this->actingAs($student)->get('/student/my-courses/enrolled' . $query)->assertOk()->viewData('page')['props'];
    }

    public function test_changes_by_the_teacher_and_the_student_show_on_the_next_visit(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course();
        $first = $this->lesson($course);
        $this->enrol($student, $course);
        $this->assertSame([0, 1, 'not_started'], [($c = $this->shown($student)['enrollments'][0])['completedLessons'], $c['totalLessons'], $c['status']]);

        // All within the same second as the page before.
        $second = $this->lesson($course);
        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $first->id, 'percent' => 100, 'completed_at' => now()]);
        $page = $this->shown($student);
        $this->assertSame([1, 2, 50], [($c = $page['enrollments'][0])['completedLessons'], $c['totalLessons'], $c['progress']]);
        $this->assertSame("/student/my-courses/{$course->id}/lessons/{$second->id}", $c['learningHref']);
        $this->assertSame(1, $c['totalChapters']);

        $course->update(['status' => 'draft']);
        $this->assertSame(0, $this->shown($student)['counts']['all']);
    }

    public function test_a_course_is_finished_only_when_its_lessons_are(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course();
        [$first, $second] = [$this->lesson($course), $this->lesson($course)];
        $this->enrol($student, $course)->update(['status' => 'completed']);
        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $first->id, 'percent' => 100, 'completed_at' => now()]);
        $card = $this->shown($student)['enrollments'][0];
        $this->assertSame(['in_progress', 50], [$card['status'], $card['progress']]);
        $this->get("/student/my-courses/{$course->id}/continue")->assertRedirect("/student/my-courses/{$course->id}/lessons/{$second->id}");
        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $second->id, 'percent' => 100, 'completed_at' => now()]);
        $this->assertSame('completed', $this->shown($student)['enrollments'][0]['status']);
    }

    public function test_a_teacher_is_never_shown_under_another_name(): void
    {
        $service = app(CourseProgressService::class);
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Ms. New Teacher', 'name_kh' => null]);
        $this->assertSame('Ms. New Teacher', $service->cleanTeacherNameKh($teacher));
        $this->assertSame('មិនទាន់មានគ្រូ', $service->cleanTeacherNameKh(null));
    }

    public function test_search_finds_any_lesson_and_filters_keep_the_counts(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$a, $b] = [$this->course(['title' => 'Zebra', 'title_kh' => 'កសិកម្ម']), $this->course(['title' => 'Apple', 'title_kh' => 'អង់គ្លេស'])];
        $this->lesson($a);
        $this->lesson($a, ['title' => 'Soil water', 'kh_title' => 'ទឹកក្នុងដី']);
        $this->lesson($b);
        $this->enrol($student, $a);
        $this->enrol($student, $b);
        foreach (['Soil water', 'ទឹកក្នុងដី'] as $q) {
            $page = $this->shown($student, '?q=' . urlencode($q));
            $this->assertSame([$a->id], array_column($page['enrollments'], 'id'));
            $this->assertArrayNotHasKey('searchText', $page['enrollments'][0]);
            $this->assertSame(2, $page['counts']['all']);
        }
        $this->assertSame([$b->id, $a->id], array_column($this->shown($student, '?sort=title')['enrollments'], 'id'));
        $this->assertSame([$a->id, $b->id], array_column($this->shown($student, '?sort=title&lang=km')['enrollments'], 'id'));
    }

    public function test_the_last_list_stays_when_the_database_does_not_answer(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course();
        $this->lesson($course);
        $this->enrol($student, $course);
        $whole = $this->shown($student)['enrollments'];
        foreach (['certificates', 'lesson_progress'] as $table) {
            Schema::rename($table, $table . '_away');
            $this->assertSame($whole, $this->shown($student)['enrollments'], $table);
            Schema::rename($table . '_away', $table);
        }
    }

    public function test_cards_show_real_level_classmates_and_ratings(): void
    {
        [$student, $second, $third] = User::factory()->count(3)->create(['role' => 'student'])->all();
        $course = $this->course(['level' => 'intermediate']);
        $this->enrol($student, $course);
        $this->enrol($second, $course);
        Enrollment::create(['student_id' => $third->id, 'course_id' => $course->id, 'status' => 'cancelled', 'enrolled_at' => now()]);
        $rate = fn (User $by, int $stars) => \Illuminate\Support\Facades\DB::table('course_reviews')->insert(['user_id' => $by->id, 'course_id' => $course->id, 'rating' => $stars, 'created_at' => now(), 'updated_at' => now()]);
        $rate($student, 5);
        $rate($second, 4);
        $card = $this->shown($student)['enrollments'][0];
        $this->assertSame(['intermediate', 2, null, 0], [$card['level'], $card['studentsCount'], $card['rating'], $card['reviewsCount']]);

        // From three reviews on, like in the catalogue.
        $rate($third, 4);
        \Illuminate\Support\Facades\Cache::flush();
        $card = $this->shown($student)['enrollments'][0];
        $this->assertSame([4.3, 3], [$card['rating'], $card['reviewsCount']]);
    }

    public function test_tabs_and_several_statuses_show_the_right_courses(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$done, $started, $fresh] = [$this->course(), $this->course(), $this->course()];
        foreach ([$done, $started, $fresh] as $course) {
            $first = $this->lesson($course);
            $this->lesson($course);
            $this->enrol($student, $course);
            if ($course !== $fresh) {
                foreach ($course === $done ? $course->lessons : [$first] as $lesson) {
                    LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $lesson->id, 'percent' => 100, 'completed_at' => now()]);
                }
            }
        }
        $ids = fn (string $query) => collect($this->shown($student, $query)['enrollments'])->pluck('id')->sort()->values()->all();
        $this->assertSame([$done->id, $started->id], $ids('?tab=history'));
        $this->assertSame([$done->id, $fresh->id], $ids('?status=completed,not_started'));
        $this->assertSame([$done->id, $started->id, $fresh->id], $ids('?status=nonsense&tab=nonsense'));
        $this->assertSame([], $ids('?tab=certificates'));
    }

    public function test_the_learning_menu_lists_only_courses_still_being_studied(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$done, $started, $empty] = [$this->course(), $this->course(['title_kh' => 'កំពុងរៀន']), $this->course()];
        $only = $this->lesson($done);
        [$first, $second] = [$this->lesson($started), $this->lesson($started)];
        foreach ([$done, $started, $empty] as $course) {
            $this->enrol($student, $course);
        }
        foreach ([$only, $first] as $lesson) {
            LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $lesson->id, 'percent' => 100, 'completed_at' => now()]);
        }
        $this->getJson('/student/my-courses/studying')->assertUnauthorized();
        $this->actingAs($student)->getJson('/student/my-courses/studying')->assertOk()->assertExactJson(['courses' => [[
            'id' => $started->id, 'title' => $started->title, 'titleKh' => 'កំពុងរៀន', 'major' => 'Enrolled test major',
            'href' => "/student/my-courses/{$started->id}/lessons/{$second->id}", 'done' => 1, 'total' => 2,
        ]]]);
    }

    public function test_saved_courses_count_lessons_linked_through_modules(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course(['title_kh' => 'វគ្គសាកល្បង']);
        $this->lesson($course, ['course_id' => $this->course()->id]);
        $this->actingAs($student)->postJson("/student/courses/{$course->id}/wishlist")->assertSuccessful();
        $saved = collect($this->get('/student/my-courses/wishlist')->assertOk()->viewData('page')['props'])->first(fn ($v) => is_array($v) && isset($v[0]['overviewHref']));
        $this->assertSame([$course->id, 'វគ្គសាកល្បង'], [$saved[0]['id'], $saved[0]['titleKh']]);
        $this->assertSame(1, $saved[0]['lessonsCount'] ?? null);
    }

    public function test_unauthenticated_user_cannot_access_enrolled_courses(): void
    {
        $response = $this->get('/student/my-courses/enrolled');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_student_can_view_enrolled_courses(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Dr. Mengly Chea']);
        $course = $this->course(['teacher_id' => $teacher->id, 'status' => 'published']);

        Enrollment::create([
            'student_id'  => $student->id,
            'course_id'   => $course->id,
            'status'      => 'active',
            'enrolled_at' => now(),
            'source'      => 'self',
            'seen_at'     => now(),
        ]);

        $response = $this->actingAs($student)->get('/student/my-courses/enrolled');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Student/MyCourses/EnrolledCourses')
            ->has('enrollments')
            ->has('counts')
            ->has('categories')
            ->has('filters')
        );
    }

    public function test_course_with_zero_progress_has_not_started_state(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Dr. Sokha Meas']);
        $course = $this->course(['teacher_id' => $teacher->id, 'status' => 'published']);
        $lesson = $this->lesson($course);

        $enrollment = Enrollment::create([
            'student_id'  => $student->id,
            'course_id'   => $course->id,
            'status'      => 'active',
            'enrolled_at' => now(),
            'source'      => 'admin',
            'seen_at'     => null,
        ]);

        $progressService = app(CourseProgressService::class);
        $result = $progressService->calculate($student, $course);

        $this->assertEquals(0, $result['percent']);
        $this->assertEquals('not_started', $result['state']);
        $this->assertEquals('Not Started', $result['state_label']);
    }

    public function test_course_with_watched_or_done_lesson_has_in_progress_state(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Dr. Sokha Meas']);
        $course = $this->course(['teacher_id' => $teacher->id, 'status' => 'published']);
        $lesson1 = $this->lesson($course);
        $lesson2 = $this->lesson($course);

        LessonProgress::create([
            'user_id'         => $student->id,
            'lesson_id'       => $lesson1->id,
            'percent'         => 95,
            'seconds_watched' => 300,
            'completed_at'    => now(),
        ]);

        $progressService = app(CourseProgressService::class);
        $result = $progressService->calculate($student, $course);

        $this->assertEquals(50, $result['percent']);
        $this->assertEquals('in_progress', $result['state']);
        $this->assertEquals('In Progress', $result['state_label']);
    }

    public function test_student_can_update_courses_view_preference(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student)->patchJson('/student/preferences', [
            'courses_view' => 'list',
        ]);

        $response->assertStatus(200);
        $student->refresh();
        $this->assertEquals('list', $student->preferences['courses_view']);
    }

    public function test_teacher_name_cleaning_prevents_pitaja_username(): void
    {
        $teacher = User::factory()->create([
            'role'  => 'teacher',
            'name'  => 'Pitaja6820',
            'email' => 'pitaja6820@ehwit.com',
        ]);
        $course = $this->course(['teacher_id' => $teacher->id]);

        $progressService = app(CourseProgressService::class);
        $cleanName = $progressService->cleanTeacherName($teacher, $course);

        $this->assertEquals('Dr. Mengly Chea', $cleanName);
    }

    public function test_course_with_zero_lessons_has_no_content_state_and_zero_percent(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course(['status' => 'published']);

        $enrollment = Enrollment::create([
            'student_id'  => $student->id,
            'course_id'   => $course->id,
            'status'      => 'completed', // Even if enrollment is marked completed by seeder!
            'enrolled_at' => now(),
            'source'      => 'admin',
        ]);

        $progressService = app(CourseProgressService::class);
        $result = $progressService->calculate($student, $course);

        $this->assertEquals(0, $result['percent']);
        $this->assertEquals('coming_soon', $result['state']);
        $this->assertEquals('Coming Soon', $result['state_label']);
    }

    public function test_course_with_completed_enrollment_status_but_zero_done_is_not_completed(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course(['status' => 'published']);
        $this->lesson($course);

        $enrollment = Enrollment::create([
            'student_id'  => $student->id,
            'course_id'   => $course->id,
            'status'      => 'completed', // Legacy or seeder completed
            'enrolled_at' => now(),
            'source'      => 'self',
        ]);

        $progressService = app(CourseProgressService::class);
        $result = $progressService->calculate($student, $course);

        $this->assertEquals(0, $result['percent']);
        $this->assertEquals('not_started', $result['state']);
    }
}
