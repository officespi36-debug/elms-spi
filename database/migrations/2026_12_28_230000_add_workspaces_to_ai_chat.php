<?php

use App\Services\AiWorkspace;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The workspaces of the AI chat (mode and an attached document) and the answers a student keeps.
return new class extends Migration
{
    public function up(): void
    {
        AiWorkspace::ensureColumns();
    }

    public function down(): void
    {
        if (Schema::hasColumn('ai_messages', 'saved_at')) {
            Schema::table('ai_messages', fn (Blueprint $table) => $table->dropColumn('saved_at'));
        }
        if (Schema::hasColumn('ai_conversations', 'mode')) {
            Schema::table('ai_conversations', fn (Blueprint $table) => $table->dropColumn(['mode', 'document_name', 'document']));
        }
    }
};
