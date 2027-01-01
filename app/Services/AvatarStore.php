<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Stores profile pictures in the database (table user_avatars) and serves them from
 * /user/{id}/avatar. Render's disk is temporary, so files in public/uploads were lost on every
 * deploy and restart, and the photo fell back to the initial letter.
 */
class AvatarStore
{
    /** Image types a profile picture may be (checked from the file's bytes, not its name). */
    private const TYPES = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp', IMAGETYPE_GIF => 'image/gif'];

    private static bool $ready = false;

    /**
     * True when the user_avatars table can be used. The deploy normally creates it (migration
     * 2026_12_16_090000), but "migrate" can fail during a deploy, so the table is created here
     * when it is missing; otherwise uploads would fall back to the temporary disk.
     */
    public static function available(): bool
    {
        if (self::$ready) {
            return true;
        }
        try {
            if (!Schema::hasTable('user_avatars')) {
                self::createTable();
            }

            return self::$ready = true;
        } catch (\Throwable $e) {
            try {
                // Another request may have created it at the same moment.
                return self::$ready = Schema::hasTable('user_avatars');
            } catch (\Throwable $ignore) {
                Log::warning('Profile picture table unavailable: ' . $e->getMessage());

                return false;
            }
        }
    }

    public static function createTable(): void
    {
        Schema::create('user_avatars', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('mime', 32);
            $table->mediumText('data'); // base64 of the image (resized to 256 px in the browser)
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Save the uploaded picture for the user and return the URL to store in users.avatar,
     * or null when the file is not a JPEG/PNG/WebP/GIF image (the caller then keeps the old one).
     */
    public static function save(User $user, UploadedFile $file): ?string
    {
        $bytes = @file_get_contents($file->getRealPath());

        return $bytes === false ? null : self::saveBytes($user, $bytes);
    }

    /** The same for a picture that is already in memory. */
    public static function saveBytes(User $user, string $bytes): ?string
    {
        $info = @getimagesizefromstring($bytes);
        if (!$info || !isset(self::TYPES[$info[2]])) {
            return null;
        }
        $mime = self::TYPES[$info[2]];

        DB::table('user_avatars')->updateOrInsert(
            ['user_id' => $user->id],
            ['mime' => $mime, 'data' => base64_encode($bytes), 'size' => strlen($bytes), 'updated_at' => now(), 'created_at' => now()]
        );

        return '/user/' . $user->id . '/avatar?v=' . time();
    }

    /** The stored picture as [mime, bytes, updated timestamp], or null. */
    public static function find(int $userId): ?array
    {
        if (!self::available()) {
            return null;
        }
        $row = DB::table('user_avatars')->where('user_id', $userId)->first(['mime', 'data', 'updated_at']);
        if (!$row) {
            return null;
        }
        $bytes = base64_decode((string) $row->data, true);

        return $bytes === false ? null : [$row->mime, $bytes, strtotime((string) $row->updated_at) ?: time()];
    }
}
