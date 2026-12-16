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

        Schema::create('user_avatars', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('mime', 32);
            $table->mediumText('data'); // base64 of the image (resized to 256 px in the browser)
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_avatars');
    }
};
