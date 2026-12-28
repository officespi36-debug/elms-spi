<?php

use App\Services\AiTutorChatService;
use App\Services\StudyAdviceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        StudyAdviceService::createSchema();
        AiTutorChatService::addSources();
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_goals');
        Schema::dropIfExists('study_advice');
        if (Schema::hasColumn('ai_messages', 'sources')) {
            Schema::table('ai_messages', fn (Blueprint $table) => $table->dropColumn('sources'));
        }
    }
};
