<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_messages') && ! Schema::hasColumn('ai_messages', 'replaced_at')) {
            // Set when the student edits a question: it and what followed leave the chat but still count for the day.
            Schema::table('ai_messages', fn (Blueprint $table) => $table->timestamp('replaced_at')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('ai_messages', fn (Blueprint $table) => $table->dropColumn('replaced_at'));
    }
};
