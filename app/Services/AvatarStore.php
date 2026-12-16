<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

    public static function available(): bool
    {
        try {
            return Schema::hasTable('user_avatars');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Save the uploaded picture for the user and return the URL to store in users.avatar,
     * or null when the file is not a JPEG/PNG/WebP/GIF image (the caller then keeps the old one).
     */
    public static function save(User $user, UploadedFile $file): ?string
    {
        $bytes = @file_get_contents($file->getRealPath());
        $info = $bytes !== false ? @getimagesizefromstring($bytes) : false;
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
