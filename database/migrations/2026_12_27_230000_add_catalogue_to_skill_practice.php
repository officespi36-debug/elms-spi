<?php

use App\Services\SkillPracticeService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SkillPracticeService::createSchema();
        SkillPracticeService::saveCatalogue();
    }

    public function down(): void
    {
        Schema::table('skill_exercises', fn (Blueprint $table) => $table->dropColumn(['program', 'title_en', 'description_en', 'content_hash']));
        Schema::table('skill_exercise_items', fn (Blueprint $table) => $table->dropColumn(['prompt_en', 'hints_json', 'explanation_en']));
        Schema::table('skill_attempts', fn (Blueprint $table) => $table->dropColumn(['hints_json', 'results_json', 'content_hash']));
    }
};
