<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files that must survive a new release: Render's disk is emptied on every deploy, so files kept
 * there are lost. Each file is saved in the database in parts, because the database refuses a
 * single value larger than its packet size (1 MB on XAMPP).
 *
 * Whoever serves a file must first check that the person may see it.
 */
class StoredFiles
{
    private const PART = 512 * 1024;

    private const IMAGES = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];

    public static function createTable(): void
    {
        if (Schema::hasTable('stored_files')) {
            return;
        }
        Schema::create('stored_files', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 80); // what the file belongs to, e.g. "payment-slip:12"
            $table->unsignedSmallInteger('part');
            $table->string('name');
            $table->string('mime', 100);
            $table->mediumText('data'); // base64 of this part
            $table->timestamps();
            $table->unique(['slot', 'part']);
        });
    }

    /** "migrate" can fail during a deploy, so a missing table or column is also added on first use. */
    public static function ensure(string $name, callable $exists, callable $create): void
    {
        if (Cache::get("schema.{$name}")) {
            return;
        }
        try {
            $create();
        } catch (\Throwable $e) {
            // Another request may have added it at the same moment.
            throw_unless($exists(), $e);
        }
        // Every release starts with an empty cache, so this is asked once per release.
        Cache::forever("schema.{$name}", true);
    }

    /** Call before opening a transaction: creating a table would end the transaction in MySQL. */
    public static function ready(): void
    {
        self::ensure('stored_files', fn () => Schema::hasTable('stored_files'), fn () => self::createTable());
    }

    /** The picture type read from the file's bytes, not from its name; null for anything else. */
    public static function imageType(UploadedFile $file): ?string
    {
        $info = @getimagesize($file->getRealPath());

        return $info ? (self::IMAGES[$info[2]] ?? null) : null;
    }

    public static function put(string $slot, UploadedFile $file, string $mime = 'application/octet-stream'): void
    {
        // Read piece by piece, so that a large file never sits in memory as a whole.
        $source = fopen($file->getRealPath(), 'rb');
        throw_unless($source, new \RuntimeException('The uploaded file could not be read.'));
        try {
            DB::transaction(function () use ($slot, $file, $mime, $source) {
                rewind($source);
                // In MySQL, deleting a row that is not there locks the gap for its neighbours too: two people saving at once stopped each other.
                if (DB::table('stored_files')->where('slot', $slot)->exists()) {
                    self::delete($slot);
                }
                for ($part = 0; ($chunk = (string) stream_get_contents($source, self::PART)) !== '' || $part === 0; $part++) {
                    DB::table('stored_files')->insert([
                        'slot' => $slot,
                        'part' => $part,
                        'name' => mb_substr($file->getClientOriginalName(), 0, 200),
                        'mime' => $mime,
                        'data' => base64_encode($chunk),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }, 3);
        } finally {
            fclose($source);
        }
    }

    public static function delete(string $slot): void
    {
        DB::table('stored_files')->where('slot', $slot)->delete();
    }

    /** Pictures open in the page; everything else is only ever downloaded. */
    public static function response(string $slot): Response
    {
        self::ready();
        $parts = DB::table('stored_files')->where('slot', $slot)->orderBy('part')->get(['name', 'mime', 'data']);
        abort_if($parts->isEmpty(), 404);

        $mime = $parts[0]->mime;
        $image = in_array($mime, self::IMAGES, true);
        $response = response($parts->map(fn ($part) => base64_decode($part->data))->implode(''), 200, [
            'Content-Type' => $image ? $mime : 'application/octet-stream',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
        if (!$image) {
            $name = str_replace(['/', '\\', '%'], '-', $parts[0]->name);
            $plain = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name);
            $response->headers->set('Content-Disposition', $response->headers->makeDisposition('attachment', $name, $plain));
        }

        return $response;
    }

    /** A picture whose address changes with it, so the browser may keep it for a week. */
    public static function picture(string $slot): Response
    {
        $response = self::response($slot);
        $response->headers->set('Cache-Control', 'private, max-age=604800, immutable');

        return $response;
    }

    /**
     * The same file sent in pieces, for files too large to hold in memory. Pictures and PDFs may open
     * in the page when asked for; everything else is only ever downloaded.
     */
    public static function stream(string $slot, string $name, bool $inline = false): StreamedResponse
    {
        self::ready();
        $first = DB::table('stored_files')->where('slot', $slot)->where('part', 0)->first(['mime', 'data']);
        abort_if(!$first, 404);
        $parts = DB::table('stored_files')->where('slot', $slot)->count();

        $opens = $inline && in_array($first->mime, [...self::IMAGES, 'application/pdf'], true);
        $name = str_replace(['/', '\\', '%'], '-', $name);

        return response()->stream(function () use ($slot, $first, $parts) {
            echo base64_decode($first->data);
            for ($from = 1; $from < $parts; $from += 4) {
                $next = DB::table('stored_files')->where('slot', $slot)->whereBetween('part', [$from, $from + 3])->orderBy('part')->pluck('data');
                foreach ($next as $data) {
                    echo base64_decode($data);
                }
                flush();
            }
        }, 200, [
            'Content-Type' => $opens ? $first->mime : 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition($opens ? 'inline' : 'attachment', $name, preg_replace('/[^A-Za-z0-9._ -]/', '_', $name)),
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
