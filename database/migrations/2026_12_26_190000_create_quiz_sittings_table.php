<?php

use App\Services\QuizSittingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        QuizSittingService::createSchema();
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_sittings');
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropColumn(['feedback', 'graded_at']));
    }
};
