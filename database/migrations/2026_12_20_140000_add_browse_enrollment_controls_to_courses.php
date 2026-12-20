<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('courses')) {
            return;
        }

        Schema::table('courses', function (Blueprint $table) {
            if (!Schema::hasColumn('courses', 'is_open')) {
                $table->boolean('is_open')->default(true);
            }
            if (!Schema::hasColumn('courses', 'max_students')) {
                $table->unsignedInteger('max_students')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('courses')) {
            return;
        }

        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'is_open')) {
                $table->dropColumn('is_open');
            }
            if (Schema::hasColumn('courses', 'max_students')) {
                $table->dropColumn('max_students');
            }
        });
    }
};
