<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-student engagement for the Discussions module.
 *
 * Before this, "Helpful" votes were remembered only in the session, thread
 * likes could be clicked without limit, and views were never recorded.
 * Each table holds one row per (item, user) so a student can vote, like or
 * be counted as a viewer only once; the counters on student_questions and
 * discussion_threads move only when a row is actually inserted or deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_question_votes')) {
            Schema::create('student_question_votes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('question_id')->constrained('student_questions')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['question_id', 'user_id']);
                $table->index('user_id');
            });
        }

        if (!Schema::hasTable('discussion_thread_likes')) {
            Schema::create('discussion_thread_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('thread_id')->constrained('discussion_threads')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['thread_id', 'user_id']);
                $table->index('user_id');
            });
        }

        if (!Schema::hasTable('discussion_views')) {
            Schema::create('discussion_views', function (Blueprint $table) {
                $table->id();
                // 'question' (student_questions) or 'thread' (discussion_threads)
                $table->string('viewable_type', 20);
                $table->unsignedBigInteger('viewable_id');
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['viewable_type', 'viewable_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('discussion_views');
        Schema::dropIfExists('discussion_thread_likes');
        Schema::dropIfExists('student_question_votes');
    }
};
