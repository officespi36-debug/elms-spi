<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('assignment_submissions')) {
            return;
        }

        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('assignment_submissions', 'link_url')) {
                $table->text('link_url')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('assignment_submissions', 'teacher_message')) {
                $table->text('teacher_message')->nullable()->after('feedback');
            }
        });

        $tourismCourseId = null;
        if (Schema::hasTable('courses')) {
            $tourismCourseId = DB::table('courses')
                ->where(function ($query) {
                    $query->where('title', 'like', '%Tourism%')
                        ->orWhere('title', 'like', '%Hotel%')
                        ->orWhere('title', 'like', '%Front%')
                        ->orWhere('title', 'like', '%Restaurant%');
                })
                ->where('status', 'published')
                ->value('id');
        }

        if ($tourismCourseId && Schema::hasTable('quizzes')) {
            $titles = [
                'Front Office Guest Service Standard Operating Procedures',
                'Restaurant Customer Complaint Resolution & Service Recovery',
                'Tourism Marketing Strategy & Eco-Tour Package Design',
                'Front Desk Night Audit & Room Revenue Reconciliation',
            ];

            DB::table('quizzes')
                ->where('type', 'assignment')
                ->whereIn('title', $titles)
                ->update(['course_id' => $tourismCourseId]);

            if (Schema::hasTable('assignment_submissions')) {
                DB::table('assignment_submissions')
                    ->whereIn('title', $titles)
                    ->update(['course_id' => $tourismCourseId]);
            }
            if (Schema::hasTable('deadlines')) {
                DB::table('deadlines')
                    ->whereIn('title', $titles)
                    ->update(['course_id' => $tourismCourseId]);
            }
        }

        if (Schema::hasTable('quizzes') && Schema::hasTable('courses')) {
            $teacherId = Schema::hasTable('users') ? DB::table('users')->where('role', 'teacher')->value('id') : null;
            $teacherId = $teacherId ?: (Schema::hasTable('users') ? DB::table('users')->where('role', 'admin')->value('id') : null);

            if ($teacherId) {
                $courses = DB::table('courses')->where('status', 'published')->get(['id','title','major_id']);
                foreach ($courses as $course) {
                    $title = strtolower((string) $course->title);
                    if (str_contains($title, 'english')) {
                        DB::table('quizzes')
                            ->where('course_id', $course->id)
                            ->whereIn('title', ['លំហាត់ Loop និង Array', 'សរសេរកម្មវិធីគណនា និង Pointer'])
                            ->delete();
                    } elseif (str_contains($title, 'vue') || str_contains($title, 'web') || str_contains($title, 'c programming')) {
                        DB::table('quizzes')
                            ->where('course_id', $course->id)
                            ->whereIn('title', [
                                'Front Office Guest Service Standard Operating Procedures',
                                'Restaurant Customer Complaint Resolution & Service Recovery',
                                'Tourism Marketing Strategy & Eco-Tour Package Design',
                                'Front Desk Night Audit & Room Revenue Reconciliation',
                            ])
                            ->delete();
                    }
                    if (str_contains($title, 'vue') || str_contains($title, 'laravel') || str_contains($title, 'web')) {
                        $titles = ['បង្កើតទំព័រប្រព័ន្ធគ្រប់គ្រងដោយ Vue និង Laravel', 'ភ្ជាប់ API និងការធ្វើ Authentication'];
                    } elseif (str_contains($title, 'c programming')) {
                        $titles = ['លំហាត់ Loop និង Array', 'សរសេរកម្មវិធីគណនា និង Pointer'];
                    } elseif (str_contains($title, 'tourism') || str_contains($title, 'hospitality')) {
                        $titles = ['Front Office Guest Service Standard Operating Procedures', 'Tourism Marketing Strategy & Eco-Tour Package Design'];
                    } elseif (str_contains($title, 'english')) {
                        $titles = ['ប្រឡងសម្រង់ Grammar និង Writing', 'រៀបចំបទសន្ទនាអង់គ្លេស'];
                    } elseif (str_contains($title, 'plant')) {
                        $titles = ['រៀបចំផែនការដាំដំណាំ និងគ្រប់គ្រងសត្វល្អិត', 'រាយការណ៍លទ្ធផលស្រាវជ្រាវកសិកម្ម'];
                    } elseif (str_contains($title, 'social')) {
                        $titles = ['គម្រោងជួយសហគមន៍ក្នុងតំបន់', 'របាយការណ៍ការអភិវឌ្ឍសហគមន៍'];
                    } else {
                        $titles = ['កិច្ចការសម្រាប់ ' . $course->title, 'ប្រទាលសង្ខេបមុខវិជ្ជា ' . $course->title];
                    }

                    foreach ($titles as $index => $assignmentTitle) {
                        $exists = DB::table('quizzes')
                            ->where('course_id', $course->id)
                            ->where('title', $assignmentTitle)
                            ->where('type', 'assignment')
                            ->exists();
                        if ($exists) {
                            continue;
                        }

                        $quizId = DB::table('quizzes')->insertGetId([
                            'course_id' => $course->id,
                            'title' => $assignmentTitle,
                            'type' => 'assignment',
                            'time_limit_minutes' => null,
                            'passing_score' => 100,
                            'max_attempts' => 3,
                            'status' => 'published',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        if (Schema::hasTable('deadlines')) {
                            $dueOffset = $index === 0 ? 5 : -2;
                            DB::table('deadlines')->updateOrInsert(
                                ['course_id' => $course->id, 'linked_type' => 'quiz', 'linked_id' => $quizId],
                                [
                                    'teacher_id' => $teacherId,
                                    'title' => $assignmentTitle,
                                    'deadline_type' => 'soft',
                                    'due_at' => Carbon::now()->addDays($dueOffset)->endOfDay(),
                                    'grace_days' => 2,
                                    'penalty_percent' => 5,
                                    'applicable_to' => 'all',
                                    'show_countdown' => true,
                                    'auto_reminder_24h' => true,
                                    'auto_reminder_1h' => true,
                                    'auto_lock' => false,
                                    'message_kh' => 'សូមអានសេចក្តីណែនាំ ហើយប្រគល់ឯកសារ ការភ្ជាប់ Link ឬអត្ថបទចម្លើយមុនកាលបរិច្ឆេទកំណត់។',
                                    'message_en' => 'Please submit your file, link, or text answer before the deadline.',
                                    'status' => 'active',
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]
                            );
                        }
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('assignment_submissions')) {
            return;
        }

        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_submissions', 'link_url')) {
                $table->dropColumn('link_url');
            }
            if (Schema::hasColumn('assignment_submissions', 'teacher_message')) {
                $table->dropColumn('teacher_message');
            }
        });
    }
};
