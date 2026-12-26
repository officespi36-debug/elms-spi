<?php

use App\Services\TimetableService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        TimetableService::createSchema();
    }

    public function down(): void
    {
        Schema::table('teacher_schedules', fn (Blueprint $table) => $table->dropColumn(['repeat_until', 'created_by', 'published_at']));
    }
};
