<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_sessions')) {
            Schema::create('attendance_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
                $table->date('held_on');
                $table->unsignedTinyInteger('period')->default(1); // more than one class on the same day
                $table->string('topic', 150)->nullable();
                $table->timestamps();
                $table->unique(['course_id', 'held_on', 'period']);
            });
        }

        if (! Schema::hasTable('attendance_records')) {
            Schema::create('attendance_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('session_id')->constrained('attendance_sessions')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->string('status', 10);
                $table->string('note', 150)->nullable();
                $table->unique(['session_id', 'student_id']);
                $table->index('student_id');
            });
        }

        // Which of the practice hub tools a saved piece of work belongs to; empty for the IT lab.
        if (Schema::hasTable('lab_projects') && ! Schema::hasColumn('lab_projects', 'tool')) {
            Schema::table('lab_projects', fn (Blueprint $table) => $table->string('tool', 20)->nullable()->after('language'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sessions');
        if (Schema::hasColumn('lab_projects', 'tool')) {
            Schema::table('lab_projects', fn (Blueprint $table) => $table->dropColumn('tool'));
        }
    }
};
