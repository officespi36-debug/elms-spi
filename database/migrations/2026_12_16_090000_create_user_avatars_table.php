<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profile pictures are kept in the database: the Render web service has no persistent disk, so
 * files written to public/uploads disappear on every deploy and every restart.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_avatars')) {
            return;
        }

        \App\Services\AvatarStore::createTable();
    }

    public function down(): void
    {
        Schema::dropIfExists('user_avatars');
    }
};
