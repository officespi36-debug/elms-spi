<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** No code reads these: skill totals are counted from skill_attempts, and the site has no job batches. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('student_skill_stats');
        Schema::dropIfExists('job_batches');
    }

    public function down(): void
    {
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

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });
    }
};
