<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Which account a Telegram chat opens. Only the person moves that link, never a message that merely mentions a phone. */
final class TelegramAccounts
{
    public static function linked(int|string $chat): ?User
    {
        return User::where('telegram_id', (string) $chat)->orWhere('telegram_chat_id', (string) $chat)->first();
    }

    /** The account that was made for this chat itself and that no other chat has taken. */
    public static function own(int|string $chat): ?User
    {
        return User::whereIn('email', ["tg_{$chat}@spilms.tech", "tg_{$chat}@telegram.spi-elms.edu.kh"])->orderBy('id')->get()
            ->first(fn (User $user) => in_array((string) ($user->telegram_chat_id ?: $user->telegram_id), ['', (string) $chat], true));
    }

    public static function isOwn(User $user, int|string $chat): bool
    {
        return preg_match('/^tg_'.preg_quote((string) $chat, '/').'(_\d+)?@/', (string) $user->email) === 1;
    }

    /** The person said that this account is not theirs, so their phone or username must not bring it back. */
    public static function isDeclined(User $user, int|string $chat): bool
    {
        return in_array($user->id, array_map('intval', (array) Setting::get(self::declinedKey($chat), [])), true);
    }

    /** Takes this chat off the account and remembers that it was the wrong one. */
    public static function decline(User $user, int|string $chat): void
    {
        $declined = (array) Setting::get(self::declinedKey($chat), []);
        self::release($chat);
        Setting::set(self::declinedKey($chat), array_values(array_unique([...array_map('intval', $declined), $user->id])));
    }

    /** Takes this chat off every account, together with the phone and the username that would link it again. */
    public static function release(int|string $chat): void
    {
        $users = User::where('telegram_id', (string) $chat)->orWhere('telegram_chat_id', (string) $chat)->get();
        foreach ([Setting::get("tg_phone_{$chat}"), ...$users->pluck('phone')] as $phone) {
            $digits = preg_replace('/[^0-9]/', '', (string) $phone);
            $local = ltrim(preg_replace('/^855/', '', $digits), '0');
            foreach (array_filter(array_unique([$digits, $local ? "0{$local}" : '', $local ? "855{$local}" : '', $local, substr($digits, -8)])) as $form) {
                if ((string) Setting::get("phone_tg_{$form}") === (string) $chat) {
                    Setting::set("phone_tg_{$form}", '');
                }
            }
        }
        Setting::set("tg_phone_{$chat}", '');
        Setting::set(self::declinedKey($chat), []);
        $users->each->update(['telegram_id' => null, 'telegram_chat_id' => null, 'telegram_username' => null]);
    }

    /** The chat's own account: the one it had before, or a new one with the name from Telegram. */
    public static function openOwn(int|string $chat, ?string $name, ?string $username): User
    {
        $link = ['telegram_id' => (string) $chat, 'telegram_chat_id' => (string) $chat];
        if ($user = self::own($chat)) {
            $user->update($link + ['telegram_username' => $username ?: $user->telegram_username]);

            return $user;
        }
        do {
            $code = 'STU'.date('y').random_int(1000, 9999);
        } while (User::where('student_code', $code)->exists());
        for ($email = "tg_{$chat}@spilms.tech", $next = 1; User::where('email', $email)->exists(); $next++) {
            $email = "tg_{$chat}_{$next}@spilms.tech";
        }

        return User::create($link + [
            'name' => $name ?: 'Telegram User', 'name_kh' => $name ?: 'Telegram User', 'telegram_username' => $username,
            'student_code' => $code, 'study_type' => 'on_campus', 'role' => 'student', 'status' => 'active', 'is_active' => true,
            'email' => $email, 'email_verified_at' => now(), 'password' => Hash::make(Str::random(32)),
        ]);
    }

    private static function declinedKey(int|string $chat): string
    {
        return "tg_not_mine_{$chat}";
    }
}
