<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('majors', function (Blueprint $table) {
            if (!Schema::hasColumn('majors', 'icon')) {
                $table->string('icon', 50)->nullable()->after('name_kh');
            }
            if (!Schema::hasColumn('majors', 'color')) {
                $table->string('color', 20)->nullable()->after('icon');
            }
            if (!Schema::hasColumn('majors', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('color');
            }
        });

        Schema::create('skill_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('exercise_type', 30);
            $table->string('difficulty', 20)->default('easy');
            $table->unsignedInteger('estimated_minutes')->default(10);
            $table->unsignedInteger('xp_reward')->default(30);
            $table->unsignedInteger('passing_percent')->default(60);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('skill_exercise_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained('skill_exercises')->cascadeOnDelete();
            $table->unsignedInteger('item_order')->default(1);
            $table->text('prompt');
            $table->string('media_url', 500)->nullable();
            $table->json('payload_json');
            $table->json('answer_json');
            $table->text('hint_text')->nullable();
            $table->text('explanation_text')->nullable();
            $table->unsignedInteger('points')->default(10);
            $table->timestamps();
        });

        Schema::create('skill_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained('skill_exercises')->cascadeOnDelete();
            $table->string('status', 20)->default('in_progress');
            $table->json('answers_json')->nullable();
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('max_score')->default(100);
            $table->decimal('percent', 5, 2)->default(0);
            $table->unsignedInteger('xp_earned')->default(0);
            $table->unsignedInteger('hints_used')->default(0);
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'exercise_id']);
        });

        Schema::create('student_skill_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('major_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('completed_count')->default(0);
            $table->decimal('avg_percent', 5, 2)->default(0);
            $table->unsignedInteger('total_xp')->default(0);
            $table->unsignedInteger('current_streak_days')->default(0);
            $table->timestamp('last_practiced_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'major_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_skill_stats');
        Schema::dropIfExists('skill_attempts');
        Schema::dropIfExists('skill_exercise_items');
        Schema::dropIfExists('skill_exercises');
    }
};
