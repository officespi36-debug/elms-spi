<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * What every six-digit code has in common: sending it by email, how often it may be asked for and
 * guessed, and which account may use it.
 */
class SignInCodeService
{
    private const SENDS = 5;

    private const GUESSES = 6;

    public const TOO_MANY_SENDS = 'អ្នកបានស្នើសុំលេខកូដច្រើនដងពេក។ សូមរង់ចាំ 10 នាទី រួចព្យាយាមម្តងទៀត។';

    public const TOO_MANY_GUESSES = 'អ្នកបានបញ្ចូលលេខកូដខុសច្រើនដងពេក។ សូមរង់ចាំ 10 នាទី រួចស្នើសុំលេខកូដថ្មី។';

    /** True while the code may be sent to this address once more (five times in ten minutes). */
    public function maySend(string $to): bool
    {
        return RateLimiter::attempt('code-send:'.sha1($to), self::SENDS, fn () => true, 600) !== false;
    }

    /** True after six wrong guesses in ten minutes; a six-digit code must not be open to guessing. */
    public function guessedTooOften(string $to): bool
    {
        return RateLimiter::tooManyAttempts('code-guess:'.sha1($to), self::GUESSES);
    }

    public function wrongGuess(string $to): void
    {
        RateLimiter::hit('code-guess:'.sha1($to), 600);
    }

    public function rightGuess(string $to): void
    {
        RateLimiter::clear('code-guess:'.sha1($to));
        RateLimiter::clear('code-send:'.sha1($to));
    }

    /** Why this account may not sign in, or null. The same answers as the password sign-in. */
    public static function refusal(User $user): ?string
    {
        return match (true) {
            $user->is_active === false, $user->status === 'inactive' => 'គណនីរបស់អ្នកត្រូវបានបិទដំណើរការ។',
            in_array($user->status, ['suspended', 'blocked'], true) => 'គណនីរបស់អ្នកត្រូវបានព្យួរជាបណ្តោះអាសន្ន។',
            $user->status === 'pending_payment' => 'គណនីរបស់អ្នកកំពុងរង់ចាំការផ្ទៀងផ្ទាត់ការបង់ប្រាក់។',
            default => null,
        };
    }

    /** The account with this phone number, however it was written down ("012…", "+855 12…"). */
    public static function accountByPhone(string $phone): ?User
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) < 8) {
            return null;
        }
        $wanted = PlasGateService::formatCambodianPhone($phone);

        // The last digits only narrow the search; the whole number has to be the same.
        return User::where('phone', 'like', '%'.substr($digits, -3))->orderBy('id')->get(['id', 'phone'])
            ->first(fn (User $user) => PlasGateService::formatCambodianPhone((string) $user->phone) === $wanted)?->fresh();
    }

    /** Sends the code by email. False means that nobody took the email, and the page must say so. */
    public function email(string $to, string $code, ?User $user, string $subject): bool
    {
        $from = [config('mail.from.address') ?: 'info@spilms.tech', config('mail.from.name') ?: 'E-LMS'];
        $view = ['otp' => $code, 'user' => $user];
        $key = str_replace('ZET3HK1', 'ZET3Hk1', trim((string) config('services.resend.key')));

        if ($key !== '') {
            $letter = ['from' => "{$from[1]} <{$from[0]}>", 'to' => [$to], 'subject' => $subject, 'html' => view('emails.otp', $view)->render(),
                'text' => "E-LMS\n\nលេខកូដរបស់អ្នក / Your code: {$code}\n\nលេខកូដនេះប្រើបាន 5 នាទី។ It expires in 5 minutes."];
            for ($try = 1; $try <= 2; $try++) {
                try {
                    $answer = Http::withoutVerifying()->withOptions(['force_ip_resolve' => 'v4'])->connectTimeout(6)->timeout(12)
                        ->withToken($key)->acceptJson()->post('https://api.resend.com/emails', $letter);
                    if ($answer->successful()) {
                        return true;
                    }
                    Log::warning('Code email refused by Resend: HTTP '.$answer->status().' '.mb_substr($answer->body(), 0, 300));
                    if ($answer->clientError() && $answer->status() !== 429) {
                        break;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Code email did not reach Resend: '.$e->getMessage());
                }
                usleep(300000);
            }
        }

        // Another mail server, when one is set up. "log" and "array" send nothing.
        if (in_array(config('mail.default'), ['smtp', 'ses', 'postmark', 'mailgun', 'sendmail'], true)) {
            try {
                Mail::send('emails.otp', $view, fn ($mail) => $mail->to($to)->from(...$from)->subject($subject));

                return true;
            } catch (\Throwable $e) {
                Log::error('Code email failed on the mail server: '.$e->getMessage());
            }
        }

        return false;
    }
}
