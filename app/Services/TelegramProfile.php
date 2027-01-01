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

    public function bring(User $user): void
    {
        $chat = $user->telegram_chat_id ?: $user->telegram_id;
        $token = $this->telegram->getBotToken();
        $unnamed = self::isPlaceholder($user->name);
        $faceless = ! $user->avatar && AvatarStore::available();
        // Telegram is asked at most once an hour for the same person.
        if (! $chat || ! $token || (! $unnamed && ! $faceless) || ! Cache::add("telegram_profile_{$user->id}", 1, 3600)) {
            return;
        }

        try {
            $ask = fn (string $method, array $with) => Http::withoutVerifying()->connectTimeout(2)->timeout(4)
                ->get("https://api.telegram.org/bot{$token}/{$method}", $with)->json('result');
            if ($unnamed) {
                $person = $ask('getChat', ['chat_id' => $chat]);
                $name = mb_substr(trim(($person['first_name'] ?? '').' '.($person['last_name'] ?? '')), 0, 120);
                if ($name !== '') {
                    $user->update(['name' => $name] + (! $user->name_kh || self::isPlaceholder($user->name_kh) ? ['name_kh' => $name] : []));
                }
            }
            if (! $faceless) {
                return;
            }
            $sizes = $ask('getUserProfilePhotos', ['user_id' => $chat, 'limit' => 1])['photos'][0] ?? [];
            $size = collect($sizes)->first(fn ($one) => $one['width'] >= 256) ?? end($sizes);
            $path = $size ? ($ask('getFile', ['file_id' => $size['file_id']])['file_path'] ?? null) : null;
            if (! $path) {
                return;
            }
            // The address holds the bot's key, so the picture is kept here and never linked.
            $bytes = Http::withoutVerifying()->connectTimeout(2)->timeout(5)->get("https://api.telegram.org/file/bot{$token}/{$path}");
            if ($bytes->successful() && ($url = AvatarStore::saveBytes($user, $bytes->body()))) {
                $user->update(['avatar' => $url]);
            }
        } catch (\Throwable $e) {
            Log::info('Telegram profile not taken: '.get_class($e));
        }
    }
}
