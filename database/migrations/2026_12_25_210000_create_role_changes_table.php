<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('role_changes')) {
            return;
        }

        // Who changed which permission, and why. Kept apart from auth_logs, which an administrator can clear.
        Schema::create('role_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor', 255); // the name at the time, kept when the account is deleted
            $table->string('role', 255);
            $table->string('action', 20);
            $table->json('added')->nullable();
            $table->json('removed')->nullable();
            $table->string('detail', 255)->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_changes');
    }
};
