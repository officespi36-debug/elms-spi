<?php

namespace App\Support;

/** The same rules as resources/js/composables/videoLink.ts: what the lesson player can play. */
class VideoLink
{
    /** @return array{provider: string, url: string}|null */
    public static function parse(?string $address): ?array
    {
        $address = trim((string) $address);
        if ($address === '') {
            return null;
        }
        if (preg_match('#^((www|m)\.)?(youtube|youtu\.be|vimeo|player\.vimeo)#i', $address)) {
            $address = 'https://' . $address;
        }
        // A video kept with the site itself.
        if (preg_match('#^/(?!/)[^\s?\#]+\.(mp4|webm|m4v)$#i', $address)) {
            return ['provider' => 'mp4', 'url' => $address];
        }
        $parts = parse_url($address);
        if (!$parts || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }
        $host = preg_replace('/^(www|m|music)\./', '', strtolower($parts['host']));
        $path = array_values(array_filter(explode('/', $parts['path'] ?? ''), fn ($part) => $part !== ''));
        parse_str($parts['query'] ?? '', $query);

        if (in_array($host, ['youtu.be', 'youtube.com', 'youtube-nocookie.com'], true)) {
            $id = $host === 'youtu.be'
                ? ($path[0] ?? '')
                : (is_string($query['v'] ?? null) ? $query['v'] : (in_array($path[0] ?? '', ['embed', 'shorts', 'live', 'v'], true) ? ($path[1] ?? '') : ''));

            return preg_match('/^[\w-]{11}$/', $id) ? ['provider' => 'youtube', 'url' => "https://www.youtube.com/watch?v={$id}"] : null;
        }
        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            foreach ($path as $part) {
                if (preg_match('/^\d{5,}$/', $part)) {
                    return ['provider' => 'vimeo', 'url' => $address];
                }
            }

            return null;
        }

        return strtolower($parts['scheme']) === 'https' && preg_match('/\.(mp4|webm|m4v)$/i', $parts['path'] ?? '')
            ? ['provider' => 'mp4', 'url' => $address]
            : null;
    }
}
