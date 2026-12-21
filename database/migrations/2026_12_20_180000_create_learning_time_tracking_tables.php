<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('learning_sessions')) {
            Schema::create('learning_sessions', function (Blueprint $table) {
                $table->id();
                $table->uuid('session_key')->unique();
                $table->string('tab_key', 64);
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
                $table->foreignId('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
                $table->string('activity_type', 24);
                $table->string('status', 16)->default('active');
                // Unique nullable ownership prevents two tabs for one student from accruing time.
                $table->foreignId('active_user_id')->nullable()->constrained('users')->nullOnDelete()->unique();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('last_heartbeat_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status', 'last_heartbeat_at'], 'learning_sessions_user_status_heartbeat_idx');
                $table->index(['user_id', 'course_id', 'started_at'], 'learning_sessions_user_course_started_idx');
            });
        }

        if (!Schema::hasTable('learning_activities')) {
            Schema::create('learning_activities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('session_id')->constrained('learning_sessions')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
                $table->foreignId('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
                $table->string('activity_type', 24);
                $table->date('activity_date');
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->timestamp('last_recorded_at')->nullable();
                $table->timestamps();

                $table->unique(['session_id', 'activity_date'], 'learning_activities_session_date_unique');
                $table->index(['user_id', 'activity_date', 'activity_type'], 'learning_activities_user_date_type_idx');
                $table->index(['user_id', 'course_id', 'activity_date'], 'learning_activities_user_course_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_activities');
        Schema::dropIfExists('learning_sessions');
    }
};
