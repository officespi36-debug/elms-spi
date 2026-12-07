<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lessons')) {
            if (!Schema::hasColumn('lessons', 'thumbnail')) {
                Schema::table('lessons', function (Blueprint $table) {
                    $table->text('thumbnail')->nullable()->after('ai_summary');
                });
            } else {
                // Upgrade lessons.thumbnail to TEXT so compressed uploaded thumbnails & long URLs persist reliably in DB
                try {
                    $driver = DB::getDriverName();
                    if ($driver === 'pgsql') {
                        DB::statement('ALTER TABLE lessons ALTER COLUMN thumbnail TYPE TEXT');
                    } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                        DB::statement('ALTER TABLE lessons MODIFY COLUMN thumbnail LONGTEXT NULL');
                    }
                } catch (\Throwable $e) {
                    // SQLite already allows arbitrary text length
                }
            }
        }

        if (!Schema::hasTable('lesson_likes')) {
            Schema::create('lesson_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'lesson_id']);
                $table->index('lesson_id');
            });
        }

        if (!Schema::hasTable('lesson_bookmarks')) {
            Schema::create('lesson_bookmarks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'lesson_id']);
                $table->index('lesson_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_bookmarks');
        Schema::dropIfExists('lesson_likes');
    }
};
