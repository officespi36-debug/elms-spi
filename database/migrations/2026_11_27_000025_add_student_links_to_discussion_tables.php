<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link discussion module records to real users, courses and lessons so the
     * student panel can resolve authentic data instead of name matching.
     */
    public function up(): void
    {
        if (Schema::hasTable('student_questions')) {
            Schema::table('student_questions', function (Blueprint $table) {
                if (!Schema::hasColumn('student_questions', 'student_id')) {
                    $table->unsignedBigInteger('student_id')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('student_questions', 'course_id')) {
                    $table->unsignedBigInteger('course_id')->nullable()->after('student_id')->index();
                }
                if (!Schema::hasColumn('student_questions', 'lesson_id')) {
                    $table->unsignedBigInteger('lesson_id')->nullable()->after('course_id')->index();
                }
                if (!Schema::hasColumn('student_questions', 'attachment_url')) {
                    $table->string('attachment_url')->nullable()->after('final_answer');
                }
            });
        }

        if (Schema::hasTable('support_tickets')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                if (!Schema::hasColumn('support_tickets', 'student_id')) {
                    $table->unsignedBigInteger('student_id')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('support_tickets', 'resolved_at')) {
                    $table->timestamp('resolved_at')->nullable()->after('status');
                }
            });
        }

        if (Schema::hasTable('discussion_threads')) {
            Schema::table('discussion_threads', function (Blueprint $table) {
                if (!Schema::hasColumn('discussion_threads', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('discussion_threads', 'course_id')) {
                    $table->unsignedBigInteger('course_id')->nullable()->after('user_id')->index();
                }
                if (!Schema::hasColumn('discussion_threads', 'lesson_id')) {
                    $table->unsignedBigInteger('lesson_id')->nullable()->after('course_id')->index();
                }
                if (!Schema::hasColumn('discussion_threads', 'last_activity_at')) {
                    $table->timestamp('last_activity_at')->nullable()->after('tags');
                }
            });
        }

        if (Schema::hasTable('discussion_comments')) {
            Schema::table('discussion_comments', function (Blueprint $table) {
                if (!Schema::hasColumn('discussion_comments', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('thread_id')->index();
                }
            });
        }
    }

    public function down(): void
    {
        // Columns are additive and safe to keep; nothing destructive on rollback.
    }
};
