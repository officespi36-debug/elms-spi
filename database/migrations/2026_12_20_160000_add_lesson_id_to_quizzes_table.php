<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('quizzes') || Schema::hasColumn('quizzes', 'lesson_id')) {
            return;
        }

        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->after('module_id')->constrained('lessons')->nullOnDelete();
            $table->index(['lesson_id', 'status']);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('quizzes') || !Schema::hasColumn('quizzes', 'lesson_id')) {
            return;
        }

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropIndex(['lesson_id', 'status']);
            $table->dropConstrainedForeignId('lesson_id');
        });
    }
};
