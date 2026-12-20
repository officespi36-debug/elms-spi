<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lesson_progress')) {
            return;
        }

        if (!Schema::hasColumn('lesson_progress', 'status')) {
            Schema::table('lesson_progress', function (Blueprint $table) {
                $table->string('status', 20)->default('in_progress')->after('lesson_id');
                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasColumn('lesson_progress', 'watch_percent')) {
            Schema::table('lesson_progress', function (Blueprint $table) {
                $table->decimal('watch_percent', 5, 2)->nullable()->after('percent');
            });
        }

        DB::table('lesson_progress')
            ->whereNotNull('completed_at')
            ->update(['status' => 'completed']);

        DB::table('lesson_progress')
            ->whereNull('completed_at')
            ->update(['status' => 'in_progress']);

        DB::table('lesson_progress')
            ->whereNull('watch_percent')
            ->update(['watch_percent' => DB::raw('percent')]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('lesson_progress')) {
            return;
        }

        if (Schema::hasColumn('lesson_progress', 'status')) {
            Schema::table('lesson_progress', function (Blueprint $table) {
                $table->dropIndex(['user_id', 'status']);
                $table->dropColumn('status');
            });
        }

        if (Schema::hasColumn('lesson_progress', 'watch_percent')) {
            Schema::table('lesson_progress', function (Blueprint $table) {
                $table->dropColumn('watch_percent');
            });
        }
    }
};
