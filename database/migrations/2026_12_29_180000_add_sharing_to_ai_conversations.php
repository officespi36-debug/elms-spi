<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_conversations') || Schema::hasColumn('ai_conversations', 'share_token')) {
            return;
        }
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->string('share_token', 40)->nullable()->unique();
            // The last message the student chose to share; later ones stay private until they share again.
            $table->unsignedBigInteger('shared_to_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn(['share_token', 'shared_to_id']);
        });
    }
};
