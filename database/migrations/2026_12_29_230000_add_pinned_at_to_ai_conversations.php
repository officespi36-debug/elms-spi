<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_conversations') && ! Schema::hasColumn('ai_conversations', 'pinned_at')) {
            // Set while the student keeps a chat at the top of the list.
            Schema::table('ai_conversations', fn (Blueprint $table) => $table->timestamp('pinned_at')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('ai_conversations', fn (Blueprint $table) => $table->dropColumn('pinned_at'));
    }
};
