<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_content_states')) {
            return;
        }

        Schema::create('student_content_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('content_key', 64);
            $table->timestamp('viewed_at')->nullable();
            $table->boolean('is_bookmarked')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'content_key']);
            $table->index(['user_id', 'is_bookmarked']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_content_states');
    }
};
