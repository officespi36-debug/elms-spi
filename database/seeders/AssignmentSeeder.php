<?php

namespace Database\Seeders;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('role', 'teacher')->first() ?? User::where('role', 'admin')->first();
        $courses = Course::where('status', 'published')->with('major')->get();

        foreach ($courses as $course) {
            $courseTitle = strtolower((string) $course->title);
            if (str_contains($courseTitle, 'english')) {
                Quiz::where('course_id', $course->id)->whereIn('title', ['លំហាត់ Loop និង Array', 'សរសេរកម្មវិធីគណនា និង Pointer'])->delete();
            } elseif (str_contains($courseTitle, 'vue') || str_contains($courseTitle, 'web') || str_contains($courseTitle, 'c programming')) {
                Quiz::where('course_id', $course->id)
                    ->whereIn('title', [
                        'Front Office Guest Service Standard Operating Procedures',
                        'Restaurant Customer Complaint Resolution & Service Recovery',
                        'Tourism Marketing Strategy & Eco-Tour Package Design',
                        'Front Desk Night Audit & Room Revenue Reconciliation',
                    ])
                    ->delete();
            }

            $students = User::where('role', 'student')
                ->where(function ($query) use ($course) {
                    $query->where('major_id', $course->major_id)
                        ->orWhereNull('major_id');
                })
                ->get();

            foreach ($students as $student) {
                Enrollment::firstOrCreate(
                    ['student_id' => $student->id, 'course_id' => $course->id],
                    ['status' => 'active', 'enrolled_at' => now()->subDays(30)]
                );
            }

            [$titleA, $titleB] = $this->assignmentTitles($course);
            $items = [
                ['title' => $titleA, 'due_offset' => 5, 'status_type' => 'pending', 'pass_score' => 100],
                ['title' => $titleB, 'due_offset' => -2, 'status_type' => 'graded', 'pass_score' => 100, 'score' => 88],
            ];

            foreach ($items as $item) {
                $quiz = Quiz::updateOrCreate(
                    ['course_id' => $course->id, 'title' => $item['title'], 'type' => 'assignment'],
                    ['passing_score' => $item['pass_score'], 'time_limit_minutes' => null, 'max_attempts' => 3, 'status' => 'published']
                );

                $dueAt = LocalTime::toUtc(
                    Carbon::now(LocalTime::TIMEZONE)->addDays($item['due_offset'])->toDateString(),
                    '23:59'
                );

                Deadline::updateOrCreate(
                    ['course_id' => $course->id, 'linked_type' => 'quiz', 'linked_id' => $quiz->id],
                    [
                        'teacher_id' => $teacher?->id,
                        'title' => $quiz->title,
                        'deadline_type' => 'soft',
                        'due_at' => $dueAt,
                        'grace_days' => 2,
                        'penalty_percent' => 5,
                        'applicable_to' => 'all',
                        'show_countdown' => true,
                        'auto_reminder_24h' => true,
                        'auto_reminder_1h' => true,
                        'auto_lock' => false,
                        'message_kh' => 'សូមអានសេចក្តីណែនាំ ហើយប្រគល់ឯកសារ ការភ្ជាប់ Link ឬអត្ថបទចម្លើយមុនកាលបរិច្ឆេទកំណត់។',
                        'message_en' => 'Please read the instructions and submit before the deadline.',
                        'status' => 'active',
                    ]
                );

                if ($item['status_type'] === 'graded') {
                    foreach ($students as $student) {
                        AssignmentSubmission::updateOrCreate(
                            ['user_id' => $student->id, 'quiz_id' => $quiz->id],
                            [
                                'course_id' => $course->id,
                                'title' => $quiz->title,
                                'notes' => 'ចម្លើយបន្ថែមសម្រាប់កិច្ចការនេះ។',
                                'score' => $item['score'],
                                'feedback' => 'ការរៀបចំបានល្អ។ សូមបន្ថែមការពន្យល់ និងឧទាហរណ៍បន្ថែមលើចំណុចសំខាន់ៗ។',
                                'status' => 'graded',
                                'submitted_at' => now()->subDays(3),
                                'graded_at' => now()->subDays(1),
                            ]
                        );
                    }
                }
            }
        }
    }

    private function assignmentTitles(Course $course): array
    {
        $title = strtolower((string) $course->title);
        $major = strtolower((string) ($course->major?->name ?? ''));

        if (str_contains($title, 'vue') || str_contains($title, 'laravel') || str_contains($title, 'web')) {
            return ['បង្កើតទំព័រប្រព័ន្ធគ្រប់គ្រងដោយ Vue និង Laravel', 'ភ្ជាប់ API និងការធ្វើ Authentication'];
        }
        if (str_contains($title, 'c programming') || str_contains($major, 'information') || str_contains($major, 'it')) {
            return ['លំហាត់ Loop និង Array', 'សរសេរកម្មវិធីគណនា និង Pointer'];
        }
        if (str_contains($title, 'tourism') || str_contains($title, 'hospitality') || str_contains($major, 'tourism')) {
            return ['Front Office Guest Service Standard Operating Procedures', 'Tourism Marketing Strategy & Eco-Tour Package Design'];
        }
        if (str_contains($title, 'english')) {
            return ['ប្រឡងសម្រង់ Grammar និង Writing', 'រៀបចំបទសន្ទនាអង់គ្លេស'];
        }
        if (str_contains($title, 'plant') || str_contains($major, 'agron')) {
            return ['រៀបចំផែនការដាំដំណាំ និងគ្រប់គ្រងសត្វល្អិត', 'រាយការណ៍លទ្ធផលស្រាវជ្រាវកសិកម្ម'];
        }
        if (str_contains($title, 'social') || str_contains($major, 'social')) {
            return ['គម្រោងជួយសហគមន៍ក្នុងតំបន់', 'របាយការណ៍ការអភិវឌ្ឍសហគមន៍'];
        }

        return ['កិច្ចការសម្រាប់ ' . $course->title, 'ប្រទាលសង្ខេបមុខវិជ្ជា ' . $course->title];
    }
}
