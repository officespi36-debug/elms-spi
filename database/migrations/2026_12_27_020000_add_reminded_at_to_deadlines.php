<?php

use App\Services\TimetableService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        TimetableService::createReminders();
    }

    public function down(): void
    {
        Schema::table('deadlines', fn (Blueprint $table) => $table->dropColumn('reminded_at'));
    }
};
