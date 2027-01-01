<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** The name and public picture a person has in Telegram, for an account that was made without them. */
final class TelegramProfile
{
    public function __construct(private TelegramService $telegram) {}

    /** "Telegram User 4981" and "User 5678" are numbers we gave, not names. */
    public static function isPlaceholder(?string $name): bool
    {
        return preg_match('/^(Telegram User|User)( \d+)?$/', trim((string) $name)) === 1;
    }

    /** The name a person wrote in Telegram; the @username when that holds no letters. Not everyone has a username. */
    public static function nameOf(array $person): ?string
    {
        $name = mb_substr(trim(($person['first_name'] ?? '').' '.($person['last_name'] ?? '')), 0, 120);
        // Some accounts are named with a dot, an emoji or an invisible letter only.
        $visible = preg_match('/[\p{L}\p{N}]/u', preg_replace('/[\x{115F}\x{1160}\x{3164}\x{FFA0}]/u', '', $name)) === 1;

        return $visible ? $name : (trim((string) ($person['username'] ?? '')) ?: null);
    }

    public function bring(User $user): void
    {
        $chat = $user->telegram_chat_id ?: $user->telegram_id;
        $token = $this->telegram->getBotToken();
        $unnamed = self::isPlaceholder($user->name);
        $faceless = ! $user->avatar && AvatarStore::available();
        $known = ! $unnamed && ! $faceless;
        // Telegram is asked at most once an hour, and once a week when only the optional username is missing.
        if (! $chat || ! $token || ($known && $user->telegram_username) || ! Cache::add("telegram_profile_{$user->id}", 1, $known ? 604800 : 3600)) {
            return;
        }

        try {
            $ask = fn (string $method, array $with) => Http::withoutVerifying()->connectTimeout(2)->timeout(4)
                ->get("https://api.telegram.org/bot{$token}/{$method}", $with)->json('result');
            $person = (array) $ask('getChat', ['chat_id' => $chat]);
            if ($unnamed || ! $user->telegram_username) {
                $name = $unnamed ? self::nameOf($person) : null;
                $user->update(array_filter([
                    'telegram_username' => $user->telegram_username ?: ($person['username'] ?? null),
                    'name' => $name,
                    'name_kh' => ! $user->name_kh || self::isPlaceholder($user->name_kh) ? $name : null,
                ]));
            }
            if (! $faceless) {
                return;
            }
            $sizes = $ask('getUserProfilePhotos', ['user_id' => $chat, 'limit' => 1])['photos'][0] ?? [];
            $size = collect($sizes)->first(fn ($one) => $one['width'] >= 256) ?? end($sizes);
            // The list is empty for some people whose picture is still in their chat.
            $file = $size['file_id'] ?? $person['photo']['big_file_id'] ?? null;
            $path = $file ? ($ask('getFile', ['file_id' => $file])['file_path'] ?? null) : null;
            if (! $path) {
                return;
            }
            // The address holds the bot's key, so the picture is kept here and never linked.
            $bytes = Http::withoutVerifying()->connectTimeout(2)->timeout(5)->get("https://api.telegram.org/file/bot{$token}/{$path}");
            if ($bytes->successful() && ($url = AvatarStore::saveBytes($user, $bytes->body()))) {
                $user->update(['avatar' => $url]);
            }
        } catch (\Throwable $e) {
            // Telegram did not answer: the next page may ask again in a minute, not in an hour.
            Cache::put("telegram_profile_{$user->id}", 1, 60);
            Log::info('Telegram profile not taken: '.get_class($e));
        }
    }
}
