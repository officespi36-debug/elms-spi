<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table) {
                if (Schema::hasColumn('courses', 'status') && !Schema::hasIndex('courses', 'courses_status_browse_idx')) {
                    $table->index('status', 'courses_status_browse_idx');
                }
                if (Schema::hasColumn('courses', 'major_id') && !Schema::hasIndex('courses', 'courses_browse_major_idx')) {
                    $table->index(['status', 'major_id'], 'courses_browse_major_idx');
                }
                if (Schema::hasColumn('courses', 'level') && !Schema::hasIndex('courses', 'courses_browse_level_idx')) {
                    $table->index(['status', 'level'], 'courses_browse_level_idx');
                }
                if (Schema::hasColumn('courses', 'price') && !Schema::hasIndex('courses', 'courses_browse_price_idx')) {
                    $table->index(['status', 'price'], 'courses_browse_price_idx');
                }
                if (Schema::hasColumn('courses', 'created_at') && !Schema::hasIndex('courses', 'courses_browse_newest_idx')) {
                    $table->index(['status', 'created_at'], 'courses_browse_newest_idx');
                }
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                if (Schema::hasColumn('lessons', 'course_id') && !Schema::hasIndex('lessons', 'lessons_course_duration_idx')) {
                    $table->index(['course_id', 'duration_seconds'], 'lessons_course_duration_idx');
                }
                if (Schema::hasColumn('lessons', 'module_id') && !Schema::hasIndex('lessons', 'lessons_module_course_idx')) {
                    $table->index(['module_id', 'course_id'], 'lessons_module_course_idx');
                }
            });
        }

        if (Schema::hasTable('modules')) {
            Schema::table('modules', function (Blueprint $table) {
                if (Schema::hasColumn('modules', 'course_id') && !Schema::hasIndex('modules', 'modules_course_order_idx')) {
                    $table->index(['course_id', 'order'], 'modules_course_order_idx');
                }
            });
        }

        if (Schema::hasTable('enrollments')) {
            Schema::table('enrollments', function (Blueprint $table) {
                if (Schema::hasColumn('enrollments', 'course_id') && Schema::hasColumn('enrollments', 'status') && !Schema::hasIndex('enrollments', 'enrollments_course_status_idx')) {
                    $table->index(['course_id', 'status'], 'enrollments_course_status_idx');
                }
                if (Schema::hasColumn('enrollments', 'student_id') && Schema::hasColumn('enrollments', 'course_id') && !Schema::hasIndex('enrollments', 'enrollments_student_course_idx')) {
                    $table->index(['student_id', 'course_id'], 'enrollments_student_course_idx');
                }
            });
        }

        if (Schema::hasTable('lesson_progress')) {
            Schema::table('lesson_progress', function (Blueprint $table) {
                if (Schema::hasColumn('lesson_progress', 'user_id') && Schema::hasColumn('lesson_progress', 'lesson_id') && !Schema::hasIndex('lesson_progress', 'lesson_progress_user_lesson_idx')) {
                    $table->index(['user_id', 'lesson_id'], 'lesson_progress_user_lesson_idx');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table) {
                foreach ([
                    'courses_status_browse_idx',
                    'courses_browse_major_idx',
                    'courses_browse_level_idx',
                    'courses_browse_price_idx',
                    'courses_browse_newest_idx',
                ] as $index) {
                    if (Schema::hasIndex('courses', $index)) {
                        $table->dropIndex($index);
                    }
                }
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                foreach (['lessons_course_duration_idx', 'lessons_module_course_idx'] as $index) {
                    if (Schema::hasIndex('lessons', $index)) {
                        $table->dropIndex($index);
                    }
                }
            });
        }

        if (Schema::hasTable('modules')) {
            Schema::table('modules', function (Blueprint $table) {
                if (Schema::hasIndex('modules', 'modules_course_order_idx')) {
                    $table->dropIndex('modules_course_order_idx');
                }
            });
        }

        if (Schema::hasTable('enrollments')) {
            Schema::table('enrollments', function (Blueprint $table) {
                foreach (['enrollments_course_status_idx', 'enrollments_student_course_idx'] as $index) {
                    if (Schema::hasIndex('enrollments', $index)) {
                        $table->dropIndex($index);
                    }
                }
            });
        }

        if (Schema::hasTable('lesson_progress')) {
            Schema::table('lesson_progress', function (Blueprint $table) {
                if (Schema::hasIndex('lesson_progress', 'lesson_progress_user_lesson_idx')) {
                    $table->dropIndex('lesson_progress_user_lesson_idx');
                }
            });
        }
    }
};
