<?php

namespace App\Http\Controllers;

use App\Services\AvatarStore;
use Symfony\Component\HttpFoundation\Response;

class AvatarController extends Controller
{
    /**
     * Serve a profile picture stored in the database. The URL carries ?v=<time of upload>, so the
     * picture can be cached for a long time: a new upload gets a new URL.
     */
    public function show(int $user): Response
    {
        $avatar = AvatarStore::find($user);
        if (!$avatar) {
            abort(404);
        }
        [$mime, $bytes, $updated] = $avatar;

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'Last-Modified' => gmdate('D, d M Y H:i:s', $updated) . ' GMT',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
