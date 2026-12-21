<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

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
