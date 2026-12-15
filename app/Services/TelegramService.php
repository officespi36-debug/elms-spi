<?php

namespace App\Services;

use App\Models\User;
use App\Models\Announcement;
use App\Models\Deadline;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    protected ?string $botToken;
    protected ?string $botUsername;
    protected ?string $chatId;

    public function __construct()
    {
        $this->botToken = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN') ?: '9048704504:AAFq_GM2b4yBPnpuSzr9niSmCq_sEwZ9s3M';
        $this->botUsername = config('services.telegram.bot_username') ?: env('TELEGRAM_BOT_USERNAME') ?: 'elms_verification_bot';
        $this->chatId = config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID') ?: config('services.telegram.admin_chat_id') ?: '-5560385465';
    }

    public function getBotToken(): ?string
    {
        return $this->botToken ?: '9048704504:AAFq_GM2b4yBPnpuSzr9niSmCq_sEwZ9s3M';
    }

    public function getBotUsername(): string
    {
        return $this->botUsername ?: 'elms_verification_bot';
    }

    /**
     * Verify Telegram OAuth Login Widget Hash (HMAC-SHA-256)
     */
    public function verifyTelegramAuth(array $authData): bool
    {
        if (empty($authData['hash'])) {
            return false;
        }

        $checkHash = (string) $authData['hash'];
        $botToken = $this->botToken ?: '9048704504:AAFq_GM2b4yBPnpuSzr9niSmCq_sEwZ9s3M';

        if (empty($botToken)) {
            Log::warning("Telegram Auth Verification: Bot token is not configured.");
            return false;
        }

        // 1. Gather all user data attributes (exclude hash)
        $dataCheckArr = [];
        $allowedKeys = ['id', 'first_name', 'last_name', 'username', 'photo_url', 'auth_date'];
        
        foreach ($authData as $key => $value) {
            if ($key !== 'hash' && in_array($key, $allowedKeys, true) && $value !== null && $value !== '') {
                $dataCheckArr[] = $key . '=' . $value;
            }
        }

        // 2. Sort key-value pairs alphabetically
        sort($dataCheckArr);
        $dataCheckString = implode("\n", $dataCheckArr);

        // 3. Secret key = raw SHA256 of bot token
        $secretKey = hash('sha256', $botToken, true);

        // 4. Compute HMAC-SHA256 signature
        $calculatedHash = hash_hmac('sha256', $dataCheckString, $secretKey);

        // 5. Compare signatures safely
        if (!hash_equals($calculatedHash, $checkHash)) {
            Log::warning("Telegram Auth Verification: Invalid hash signature.", [
                'expected' => $calculatedHash,
                'received' => $checkHash,
            ]);
            return false;
        }

        // 6. Check auth timestamp validity (valid within 24 hours)
        if (isset($authData['auth_date']) && (time() - (int) $authData['auth_date'] > 86400)) {
            Log::warning("Telegram Auth Verification: Auth session expired (> 24 hours).");
            return false;
        }

        return true;
    }

    /**
     * Send a direct text/HTML message to a specific Telegram Chat ID with multi-tier auto-failover
     */
    public function sendDirectMessage(string|int $chatId, string $text, string $parseMode = 'HTML', ?array $replyMarkup = null): bool
    {
        $token = $this->botToken ?: '9048704504:AAFq_GM2b4yBPnpuSzr9niSmCq_sEwZ9s3M';
        if (empty($chatId)) {
            return false;
        }

        $payload = [
            'chat_id'                  => (string) $chatId,
            'text'                     => $text,
            'parse_mode'               => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if (!empty($replyMarkup)) {
            $payload['reply_markup'] = $replyMarkup;
        }

        $url = "https://api.telegram.org/bot{$token}/sendMessage";
        $jsonPayload = json_encode($payload);

        // 1. Primary Attempt: Standard HTTPS via IPv4 with JSON payload
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_FRESH_CONNECT  => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                CURLOPT_POSTFIELDS     => $jsonPayload,
            ]);

            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (!$err && $code === 200) {
                return true;
            }

            // If Telegram failed due to unparseable HTML tags/entities, retry as plain text
            if ($code === 400 && str_contains((string)$body, "can't parse entities")) {
                $plainPayload = $payload;
                unset($plainPayload['parse_mode']);
                $plainPayload['text'] = strip_tags($text);
                $chPlain = curl_init($url);
                curl_setopt_array($chPlain, [
                    CURLOPT_POST           => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json',
                        'Accept: application/json',
                    ],
                    CURLOPT_POSTFIELDS     => json_encode($plainPayload),
                ]);
                $plainBody = curl_exec($chPlain);
                $plainCode = curl_getinfo($chPlain, CURLINFO_HTTP_CODE);
                curl_close($chPlain);
                if ($plainCode === 200) {
                    return true;
                }
            }

            Log::warning("Telegram Direct Send Primary Failed for {$chatId}: HTTP {$code}, Error: {$err}, Body: " . substr((string)$body, 0, 150));
        } catch (\Throwable $e) {
            Log::warning("Telegram Direct Send Exception for {$chatId}: " . $e->getMessage());
        }

        // 2. Secondary Attempt: Laravel Http Client
        try {
            $res = Http::withoutVerifying()
                ->timeout(8)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ])
                ->post($url, $payload);

            if ($res->successful()) {
                return true;
            }
        } catch (\Throwable $e) {}

        // 3. Tertiary Attempt: Direct multi-IP list (Prioritizing best SEA datacenter IP)
        $workingIp = \Illuminate\Support\Facades\Cache::get('tg_working_ip', '149.154.167.220');
        $allIps = ['149.154.167.220', '149.154.166.110', '149.154.165.120', '149.154.167.199'];
        $ips = $workingIp ? array_unique(array_merge([$workingIp], $allIps)) : $allIps;

        foreach ($ips as $ip) {
            try {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_FRESH_CONNECT  => true,
                    CURLOPT_FORBID_REUSE   => true,
                    CURLOPT_TIMEOUT        => 6,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_RESOLVE        => ["api.telegram.org:443:{$ip}"],
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json',
                        'Accept: application/json',
                    ],
                    CURLOPT_POSTFIELDS     => $jsonPayload,
                ]);

                $body = curl_exec($ch);
                $err = curl_error($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if (!$err && $code === 200) {
                    \Illuminate\Support\Facades\Cache::forever('tg_working_ip', $ip);
                    return true;
                }
            } catch (\Throwable $e) {}
        }

        Log::error("Telegram Direct Message Error across all IPs for chat {$chatId}");
        return false;
    }

    public const SITE = 'https://spilms.tech';

    public const DIVIDER = '━━━━━━━━━━━━━━━━━━';

    /** Escape a value for Telegram HTML parse mode. */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * One detail line inside a card: "🕒 ម៉ោង៖ <b>value</b>".
     * $valueHtml must already be escaped; it is made bold unless it carries its own tags.
     */
    public static function line(string $icon, string $label, string $valueHtml, string $separator = '៖'): string
    {
        $value = str_contains($valueHtml, '<') ? $valueHtml : "<b>{$valueHtml}</b>";

        return "{$icon} {$label}{$separator} {$value}";
    }

    /**
     * Card-style message: bold title (and optional subtitle), a divider, an optional intro,
     * the details in a quote block, then an optional footer. All parts must already be escaped.
     */
    public static function card(string $title, array $lines = [], ?string $intro = null, ?string $footer = null, ?string $subtitle = null): string
    {
        $text = "<b>{$title}</b>";
        if ($subtitle) {
            $text .= "\n<b>{$subtitle}</b>";
        }
        $text .= "\n" . self::DIVIDER;
        if ($intro) {
            $text .= "\n{$intro}";
        }
        if ($lines) {
            $text .= "\n\n<blockquote>" . implode("\n", $lines) . "</blockquote>";
        }
        if ($footer) {
            $text .= "\n\n{$footer}";
        }

        return $text;
    }

    /**
     * Keyboard button with a colour: 'primary' (blue), 'success' (green) or 'danger' (red).
     * $action is the button's action, e.g. ['url' => ...], ['callback_data' => ...], ['web_app' => [...]].
     */
    public static function button(string $text, array $action = [], ?string $style = null): array
    {
        $button = ['text' => $text] + $action;
        if ($style) {
            $button['style'] = $style;
        }

        return $button;
    }

    /** Blue "open the site" button. */
    public static function openSiteButton(string $text = '🚀 បើក SPI E-LMS', string $path = ''): array
    {
        return self::button($text, ['url' => self::SITE . $path], 'primary');
    }

    /** Dashboard path for a user's role. */
    public static function dashboardPath(?string $role): string
    {
        return match ($role) {
            'admin' => '/admin/dashboard',
            'teacher' => '/teacher/dashboard',
            default => '/student/dashboard',
        };
    }

    /**
     * Format the OTP message for Telegram (HTML parse mode)
     */
    public function formatOtpMessage(string $name, string $otp, int $validMinutes = 5): array
    {
        $text = self::card(
            '🔐 លេខកូដផ្ទៀងផ្ទាត់ OTP',
            [
                self::line('🔑', 'លេខកូដ', '<code>' . self::e($otp) . '</code>'),
                self::line('⏳', 'សុពលភាព', "{$validMinutes} នាទី") . ' · <i>ចុចលើលេខដើម្បី Copy</i>',
            ],
            'សួស្តី <b>' . self::e($name) . "</b> 👋\nនេះជាលេខកូដសម្រាប់ចូលប្រើ <b>SPI E-LMS</b>",
            '⚠️ <i>សូមកុំចែករំលែកលេខកូដនេះទៅកាន់អ្នកដទៃ</i>'
        );

        return [
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => [[self::openSiteButton()]]],
        ];
    }

    /**
     * Format the "your account just logged in" alert sent to the account owner (HTML parse mode)
     */
    public function formatLoginAlertMessage(string $name, string $time, string $device, string $ip, string $method): array
    {
        $text = self::card(
            '🛡 ការជូនដំណឹងសុវត្ថិភាព',
            [
                self::line('🕒', 'ម៉ោង', self::e($time)),
                self::line('💻', 'ឧបករណ៍', self::e($device)),
                self::line('🌐', 'IP', '<code>' . self::e($ip) . '</code>'),
                self::line('🔑', 'វិធីសាស្ត្រ', self::e($method)),
            ],
            'សួស្តី <b>' . self::e($name) . "</b> 👋\nគណនីរបស់អ្នកទើបតែបាន Login ចូលប្រើ <b>SPI E-LMS</b>",
            '⚠️ <i>ប្រសិនបើមិនមែនជាអ្នកទេ សូមចុច «មិនមែនខ្ញុំ» ភ្លាម។</i>'
        );

        return [
            'text' => $text,
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        self::button('✅ ជាខ្ញុំ', ['callback_data' => 'login_is_me'], 'success'),
                        self::button('🚫 មិនមែនខ្ញុំ', ['callback_data' => 'login_not_me'], 'danger'),
                    ],
                    [self::openSiteButton()],
                ],
            ],
        ];
    }

    /**
     * Format a login alert for the admin group. Values are raw; they are escaped here.
     * $extra holds rows placed after the user name, as [icon, label, value] (e.g. e-mail, phone).
     */
    public function formatAdminLoginAlert(string $icon, string $provider, User $user, array $extra, ?string $ip, string $device, string $method): array
    {
        $lines = [self::line('👤', 'User', self::e($user->name ?: 'User'), ':')];
        foreach ($extra as [$rowIcon, $label, $value]) {
            $lines[] = self::line($rowIcon, $label, self::e($value ?: 'N/A'), ':');
        }
        $lines[] = self::line('🎓', 'Role', self::e(strtoupper($user->role ?: 'user')), ':');
        $lines[] = self::line('🌐', 'IP', '<code>' . self::e($ip ?: 'N/A') . '</code>', ':');
        $lines[] = self::line('📱', 'Device', self::e($device), ':');
        $lines[] = self::line('⏰', 'Time', self::e(now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A')), ':');

        return [
            'text' => self::card("{$icon} {$provider} LOGIN · ចូលប្រើជោគជ័យ", $lines, null, '🛡 <i>' . self::e($method) . '</i>'),
            'reply_markup' => [
                'inline_keyboard' => [[
                    self::button('🛡 Auth Logs', ['url' => self::SITE . '/admin/auth-logs'], 'primary'),
                    self::button('🌐 spilms.tech', ['url' => self::SITE], 'success'),
                ]],
            ],
        ];
    }

    /** Send an admin login alert (see formatAdminLoginAlert) to the admin group. */
    public function sendAdminLoginAlert(string $icon, string $provider, User $user, array $extra, ?string $ip, string $device, string $method, string|int|null $chatId = null): bool
    {
        $alert = $this->formatAdminLoginAlert($icon, $provider, $user, $extra, $ip, $device, $method);

        return $this->sendMessage($alert['text'], 'HTML', $chatId, $alert['reply_markup']);
    }

    /**
     * Send direct message and return the Telegram message_id (for future editing/expiration)
     */
    public function sendDirectMessageWithId(string|int $chatId, string $text, string $parseMode = 'HTML', ?array $replyMarkup = null): ?int
    {
        $token = $this->botToken ?: '9048704504:AAFq_GM2b4yBPnpuSzr9niSmCq_sEwZ9s3M';
        if (empty($chatId)) {
            return null;
        }

        $payload = [
            'chat_id'                  => (string) $chatId,
            'text'                     => $text,
            'parse_mode'               => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if (!empty($replyMarkup)) {
            $payload['reply_markup'] = $replyMarkup;
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(8)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ])
                ->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);

            if ($response->successful() && $response->json('ok')) {
                return (int) $response->json('result.message_id');
            }
        } catch (\Throwable $e) {
            Log::warning("Telegram sendDirectMessageWithId error for {$chatId}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Edit an existing Telegram message (e.g. when OTP expires or is used)
     */
    public function editMessageText(string|int $chatId, int $messageId, string $text, string $parseMode = 'HTML', ?array $replyMarkup = null): bool
    {
        $token = $this->botToken ?: '9048704504:AAFq_GM2b4yBPnpuSzr9niSmCq_sEwZ9s3M';
        if (empty($chatId) || empty($messageId)) {
            return false;
        }

        $payload = [
            'chat_id'                  => (string) $chatId,
            'message_id'               => $messageId,
            'text'                     => $text,
            'parse_mode'               => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(8)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ])
                ->post("https://api.telegram.org/bot{$token}/editMessageText", $payload);

            return $response->successful() && (bool) $response->json('ok');
        } catch (\Throwable $e) {
            Log::warning("Telegram editMessageText error for {$chatId}/{$messageId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Expire an OTP message by editing text to "⌛ លេខកូដនេះផុតកំណត់ហើយ" and removing buttons
     */
    public function expireOtpMessage(string|int $chatId, int $messageId): bool
    {
        $expiredText = self::card(
            '⌛ លេខកូដនេះផុតកំណត់ហើយ',
            ['🔒 លេខកូដ OTP នេះត្រូវបានប្រើរួច ឬផុតកំណត់សុពលភាព'],
            null,
            '💡 <i>ត្រូវការលេខកូដថ្មី? សូមស្នើសុំម្តងទៀតនៅលើ spilms.tech</i>'
        );

        return $this->editMessageText($chatId, $messageId, $expiredText, 'HTML', [
            'inline_keyboard' => [[self::openSiteButton('🔄 ស្នើលេខកូដថ្មី', '/login')]],
        ]);
    }

    /**
     * Send OTP verification code directly to user's Telegram chat
     */
    public function sendPasswordResetOtp(User $user, string $otpCode): bool
    {
        $targetChatId = $user->telegram_id ?? $user->telegram_chat_id ?? null;

        if (empty($targetChatId)) {
            return false;
        }

        $text = self::card(
            '🔐 លេខកូដប្តូរពាក្យសម្ងាត់',
            [
                self::line('🔑', 'លេខកូដ', '<code>' . self::e($otpCode) . '</code>'),
                self::line('⏳', 'សុពលភាព', '5 នាទី') . ' · <i>ចុចលើលេខដើម្បី Copy</i>',
            ],
            'សួស្តី <b>' . self::e($user->name_kh ?: $user->name) . "</b> 👋\nនេះជាលេខកូដសម្រាប់ប្តូរពាក្យសម្ងាត់ <b>SPI E-LMS</b>",
            "⚠️ <i>សូមកុំចែករំលែកលេខកូដនេះទៅកាន់អ្នកដទៃជាដាច់ខាត</i>\n🏛 <i>វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)</i>"
        );

        $keyboard = [
            'inline_keyboard' => [[self::openSiteButton('🔑 បើកទំព័រប្តូរពាក្យសម្ងាត់', '/forgot-password')]],
        ];

        return $this->sendDirectMessage($targetChatId, $text, 'HTML', $keyboard);
    }

    /**
     * Send a general text/HTML message to Telegram channel/group with multi-tier auto-failover
     */
    public function sendMessage(string $text, string $parseMode = 'HTML', string|int|null $chatId = null, ?array $replyMarkup = null): bool
    {
        $target = $chatId 
            ?: (config('services.telegram.admin_chat_id') 
            ?: env('TELEGRAM_ADMIN_CHAT_ID') 
            ?: config('services.telegram.chat_id') 
            ?: env('TELEGRAM_CHAT_ID') 
            ?: \Illuminate\Support\Facades\Cache::get('telegram_admin_chat_id') 
            ?: '-5560385465');

        $token = $this->botToken ?: '9048704504:AAFq_GM2b4yBPnpuSzr9niSmCq_sEwZ9s3M';

        $payload = [
            'chat_id'                  => (string) $target,
            'text'                     => $text,
            'parse_mode'               => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if (!empty($replyMarkup)) {
            $payload['reply_markup'] = $replyMarkup;
        }

        $url ="https://api.telegram.org/bot{$token}/sendMessage";
        $jsonPayload = json_encode($payload);

        // 1. Primary Attempt: Standard HTTPS via IPv4 with JSON payload (fastest and most reliable)
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_FRESH_CONNECT  => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                CURLOPT_POSTFIELDS     => $jsonPayload,
            ]);

            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (!$err && $code === 200) {
                return true;
            }

            // If Telegram failed due to unparseable HTML tags/entities, retry as plain text
            if ($code === 400 && str_contains((string)$body, "can't parse entities")) {
                $plainPayload = $payload;
                unset($plainPayload['parse_mode']);
                $plainPayload['text'] = strip_tags($text);
                $chPlain = curl_init($url);
                curl_setopt_array($chPlain, [
                    CURLOPT_POST           => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json',
                        'Accept: application/json',
                    ],
                    CURLOPT_POSTFIELDS     => json_encode($plainPayload),
                ]);
                $plainBody = curl_exec($chPlain);
                $plainCode = curl_getinfo($chPlain, CURLINFO_HTTP_CODE);
                curl_close($chPlain);
                if ($plainCode === 200) {
                    return true;
                }
            }

            Log::warning("Telegram Send Primary Failed for {$target}: HTTP {$code}, Error: {$err}, Body: " . substr((string)$body, 0, 150));
        } catch (\Throwable $e) {
            Log::warning("Telegram Send Exception for {$target}: " . $e->getMessage());
        }

        // 2. Secondary Attempt: Laravel Http Client with JSON
        try {
            $res = Http::withoutVerifying()
                ->timeout(8)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ])
                ->post($url, $payload);

            if ($res->successful()) {
                return true;
            }
            Log::warning("Telegram Http Client Send Failed for chat {$target}: HTTP " . $res->status() . " Body: " . substr($res->body(), 0, 150));
        } catch (\Throwable $e) {}

        // 3. Tertiary Attempt: Direct multi-IP list (Prioritizing best SEA datacenter IP)
        $workingIp = \Illuminate\Support\Facades\Cache::get('tg_working_ip', '149.154.167.220');
        $allIps = ['149.154.167.220', '149.154.166.110', '149.154.165.120', '149.154.167.199'];
        $ips = $workingIp ? array_unique(array_merge([$workingIp], $allIps)) : $allIps;

        foreach ($ips as $ip) {
            try {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_FRESH_CONNECT  => true,
                    CURLOPT_FORBID_REUSE   => true,
                    CURLOPT_TIMEOUT        => 6,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_RESOLVE        => ["api.telegram.org:443:{$ip}"],
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json',
                        'Accept: application/json',
                    ],
                    CURLOPT_POSTFIELDS     => $jsonPayload,
                ]);

                $body = curl_exec($ch);
                $err = curl_error($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if (!$err && $code === 200) {
                    \Illuminate\Support\Facades\Cache::forever('tg_working_ip', $ip);
                    return true;
                }
            } catch (\Throwable $e) {}
        }

        Log::error("Telegram Notification Error across all endpoints for chat {$target}");
        return false;
    }

    /**
     * Send structured Telegram alert for new Student registration
     */
    public function notifyNewStudentRegistration(User $user, array $paymentDetails = []): bool
    {
        $majorName = $user->major ? $user->major->name : 'N/A';
        $departmentName = $user->major && $user->major->department ? $user->major->department->name : 'N/A';
        $facultyName = $user->major && $user->major->department && $user->major->department->faculty ? $user->major->department->faculty->name : 'N/A';

        $studyTypeLabel = ($user->study_type === 'online') ? '🌐 Online / Distance Learning' : '🏫 On-Campus / Face-to-Face';
        $paymentMethod = $paymentDetails['method'] ?? 'N/A';
        $amount = isset($paymentDetails['amount']) ? '$' . number_format($paymentDetails['amount'], 2) : '$360.00';
        $hasReceipt = !empty($paymentDetails['receipt']) ? '✅ Uploaded' : '❌ Not Uploaded';

        $msg = "<b>🎓 NEW STUDENT REGISTRATION — E.LMS</b>\n";
        $msg .= "----------------------------------------\n";
        $msg .= "🆔 <b>Student ID:</b> <code>{$user->student_code}</code>\n";
        $msg .= "👤 <b>Full Name (EN):</b> {$user->name}\n";
        if (!empty($user->name_kh)) {
            $msg .= "👤 <b>Full Name (KH):</b> {$user->name_kh}\n";
        }
        $msg .= "📧 <b>Email:</b> {$user->email}\n";
        $msg .= "📱 <b>Phone:</b> {$user->phone}\n";
        $msg .= "📚 <b>Major:</b> {$majorName}\n";
        $msg .= "🏢 <b>Department:</b> {$departmentName}\n";
        $msg .= "🏫 <b>Faculty:</b> {$facultyName}\n";
        $msg .= "🎓 <b>Study Type:</b> {$studyTypeLabel}\n";
        $msg .= "----------------------------------------\n";
        $msg .= "💳 <b>Payment Method:</b> {$paymentMethod}\n";
        $msg .= "💰 <b>Amount:</b> {$amount}\n";
        $msg .= "📄 <b>Receipt Uploaded:</b> {$hasReceipt}\n";
        $msg .= "⚙️ <b>Account Status:</b> <code>{$user->status}</code>\n";
        $msg .= "⏰ <b>Time:</b> " . now()->format('Y-m-d H:i:s') . "\n";

        return $this->sendMessage($msg);
    }

    /**
     * Send notification when Admin creates a Teacher Account
     */
    public function notifyTeacherCreated(User $teacher, string $tempPassword): bool
    {
        $majorName = $teacher->major ? $teacher->major->name : 'N/A';
        $departmentName = $teacher->major && $teacher->major->department ? $teacher->major->department->name : 'N/A';

        $msg = "<b>👨‍🏫 NEW TEACHER ACCOUNT CREATED</b>\n";
        $msg .= "----------------------------------------\n";
        $msg .= "👤 <b>Name:</b> {$teacher->name}\n";
        $msg .= "📧 <b>Email:</b> {$teacher->email}\n";
        $msg .= "📱 <b>Phone:</b> {$teacher->phone}\n";
        $msg .= "📚 <b>Assigned Major:</b> {$majorName}\n";
        $msg .= "🏢 <b>Department:</b> {$departmentName}\n";
        $msg .= "🎓 <b>Qualification:</b> " . ($teacher->qualification ?? 'N/A') . "\n";
        $msg .= "💡 <b>Expertise:</b> " . ($teacher->expertise ?? 'N/A') . "\n";
        $msg .= "🔑 <b>Temp Password:</b> <code>{$tempPassword}</code>\n";
        $msg .= "⏰ <b>Created At:</b> " . now()->format('Y-m-d H:i:s') . "\n";

        return $this->sendMessage($msg);
    }

    /**
     * Register Bot Name, Description, Menu Slash Commands, and native WebApp Menu Button with Telegram API
     */
    public function syncBotCommandsAndMenu(): bool
    {
        if (empty($this->botToken)) {
            return false;
        }

        try {
            // 1. Restore official Bot Name
            Http::withoutVerifying()->timeout(5)->post("https://api.telegram.org/bot{$this->botToken}/setMyName", [
                'name' => 'SPI AI-ELMS Auth Bot',
            ]);

            // 2. Restore official Bot Description
            $botDescription = "🏛️ វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)\n" .
                "ប្រព័ន្ធគ្រប់គ្រងការសិក្សាឆ្លាតវៃ SPI AI-ELMS (spilms.tech)\n\n" .
                "🤖 មុខងាររបស់ Bot៖\n" .
                "• 🔐 ផ្ញើលេខកូដផ្ទៀងផ្ទាត់ OTP (Password Reset)\n" .
                "• 🎓 ភ្ជាប់គណនីនិស្សិត និងសាស្ត្រាចារ្យ\n" .
                "• 📚 ពិនិត្យមើលវគ្គសិក្សា (Courses)\n" .
                "• ⏰ ជូនដំណឹងកាលបរិច្ឆេទកិច្ចការ & ប្រឡង (Deadlines)\n" .
                "• 📢 ទទួលដំណឹងសេចក្តីប្រកាសផ្លូវការរបស់សាលា\n" .
                "• 🚀 ដំណើរការ SPI LMS Web Mini App\n\n" .
                "📍 ទំនាក់ទំនង៖ info@spilms.tech | https://spilms.tech";

            Http::withoutVerifying()->timeout(5)->post("https://api.telegram.org/bot{$this->botToken}/setMyDescription", [
                'description' => $botDescription,
            ]);

            // 3. Restore official Bot Short Description
            Http::withoutVerifying()->timeout(5)->post("https://api.telegram.org/bot{$this->botToken}/setMyShortDescription", [
                'short_description' => 'Bot ផ្លូវការរបស់វិទ្យាស្ថាន សន្តប៉ូល (SPI AI-ELMS) សម្រាប់ទទួល OTP, ដំណឹងសាលា និង Mini App។',
            ]);

            // 4. Set slash command list
            $commands = [
                ['command' => 'start', 'description' => '🚀 ចាប់ផ្តើម និងភ្ជាប់គណនី (Start & Connect)'],
                ['command' => 'courses', 'description' => '📚 វគ្គសិក្សារបស់ខ្ញុំ (My Enrolled Courses)'],
                ['command' => 'deadlines', 'description' => '⏰ កាលបរិច្ឆេទកិច្ចការ & ប្រឡង (Upcoming Deadlines)'],
                ['command' => 'announcements', 'description' => '📢 ដំណឹង និងសេចក្តីជូនដំណឹងសាលា (Campus News)'],
                ['command' => 'me', 'description' => '👤 កាតព័ត៌មានគណនី (My Profile & ID)'],
                ['command' => 'help', 'description' => '💬 ជំនួយបច្ចេកទេស និងទំនាក់ទំនង (Technical Support)'],
                ['command' => 'unlink', 'description' => '🔓 ផ្តាច់គណនីចេញពី Telegram (Unlink Account)'],
            ];

            Http::withoutVerifying()->timeout(5)->post("https://api.telegram.org/bot{$this->botToken}/setMyCommands", [
                'commands' => $commands,
            ]);

            // 5. Set native WebApp launcher button next to input bar
            Http::withoutVerifying()->timeout(5)->post("https://api.telegram.org/bot{$this->botToken}/setChatMenuButton", [
                'menu_button' => [
                    'type' => 'web_app',
                    'text' => '🎓 SPI LMS',
                    'web_app' => ['url' => 'https://spilms.tech']
                ]
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning("Telegram syncBotCommandsAndMenu error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Set up Telegram Webhook with secret token for endpoint verification
     */
    public function setupWebhook(string $url, ?string $secretToken = null): array
    {
        if (empty($this->botToken)) {
            return ['ok' => false, 'description' => 'Bot token not configured'];
        }

        $secret = $secretToken ?? config('services.telegram.webhook_secret');
        $payload = [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => true,
        ];

        if (!empty($secret)) {
            $payload['secret_token'] = $secret;
        }

        try {
            $response = Http::withoutVerifying()->timeout(10)->post("https://api.telegram.org/bot{$this->botToken}/setWebhook", $payload);
            return $response->json();
        } catch (\Throwable $e) {
            Log::error("Telegram setupWebhook error: " . $e->getMessage());
            return ['ok' => false, 'description' => $e->getMessage()];
        }
    }

    /**
     * Get current Webhook Information
     */
    public function getWebhookInfo(): array
    {
        if (empty($this->botToken)) {
            return ['ok' => false, 'description' => 'Bot token not configured'];
        }

        try {
            $response = Http::withoutVerifying()->timeout(10)->get("https://api.telegram.org/bot{$this->botToken}/getWebhookInfo");
            return $response->json();
        } catch (\Throwable $e) {
            return ['ok' => false, 'description' => $e->getMessage()];
        }
    }

    /**
     * Delete Webhook (switch back to polling or clean state)
     */
    public function deleteWebhook(): array
    {
        if (empty($this->botToken)) {
            return ['ok' => false, 'description' => 'Bot token not configured'];
        }

        try {
            $response = Http::withoutVerifying()->timeout(10)->post("https://api.telegram.org/bot{$this->botToken}/deleteWebhook", [
                'drop_pending_updates' => true,
            ]);
            return $response->json();
        } catch (\Throwable $e) {
            return ['ok' => false, 'description' => $e->getMessage()];
        }
    }

    /**
     * Returns persistent bottom keyboard for seamless navigation
     */
    public function getPersistentReplyKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '🚀 បើក E-LMS (Mini App)', 'web_app' => ['url' => 'https://spilms.tech']]
                ],
                [
                    ['text' => '📚 វគ្គសិក្សា'],
                    ['text' => '⏰ កាលបរិច្ឆេទ']
                ],
                [
                    ['text' => '📢 ដំណឹងសាលា'],
                    ['text' => '👤 គណនីខ្ញុំ']
                ],
                [
                    ['text' => '💬 ជំនួយការ']
                ]
            ],
            'resize_keyboard' => true,
            'is_persistent' => true
        ];
    }

    /**
     * Audit Administrators in a Telegram Group
     */
    public function getChatAdministrators(string|int|null $chatId = null): array
    {
        $target = $chatId ?? $this->chatId;
        if (empty($this->botToken) || empty($target)) {
            return [];
        }

        try {
            $res = Http::withoutVerifying()->timeout(10)->get("https://api.telegram.org/bot{$this->botToken}/getChatAdministrators", [
                'chat_id' => (string)$target,
            ]);
            return $res->json('result', []);
        } catch (\Throwable $e) {
            Log::error("getChatAdministrators error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Ban / Kick a malicious user or bot from a Telegram Group
     */
    public function banChatMember(int|string $userId, string|int|null $chatId = null, int $untilDate = 0, bool $revokeMessages = true): bool
    {
        $target = $chatId ?? $this->chatId;
        if (empty($this->botToken) || empty($target) || empty($userId)) {
            return false;
        }

        try {
            $payload = [
                'chat_id'         => (string)$target,
                'user_id'         => (int)$userId,
                'revoke_messages' => $revokeMessages,
            ];
            if ($untilDate > 0) {
                $payload['until_date'] = $untilDate;
            }

            $res = Http::withoutVerifying()->timeout(10)->post("https://api.telegram.org/bot{$this->botToken}/banChatMember", $payload);
            return $res->json('ok', false);
        } catch (\Throwable $e) {
            Log::error("banChatMember error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Restrict member permissions (mute, disable link sending, etc.)
     */
    public function restrictChatMember(int|string $userId, array $permissions, string|int|null $chatId = null, int $untilDate = 0): bool
    {
        $target = $chatId ?? $this->chatId;
        if (empty($this->botToken) || empty($target) || empty($userId)) {
            return false;
        }

        try {
            $payload = [
                'chat_id'     => (string)$target,
                'user_id'     => (int)$userId,
                'permissions' => json_encode($permissions),
            ];
            if ($untilDate > 0) {
                $payload['until_date'] = $untilDate;
            }

            $res = Http::withoutVerifying()->timeout(10)->post("https://api.telegram.org/bot{$this->botToken}/restrictChatMember", $payload);
            return $res->json('ok', false);
        } catch (\Throwable $e) {
            Log::error("restrictChatMember error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a spam message from a Telegram Group
     */
    public function deleteMessage(int $messageId, string|int|null $chatId = null): bool
    {
        $target = $chatId ?? $this->chatId;
        if (empty($this->botToken) || empty($target) || empty($messageId)) {
            return false;
        }

        try {
            $res = Http::withoutVerifying()->timeout(5)->post("https://api.telegram.org/bot{$this->botToken}/deleteMessage", [
                'chat_id'    => (string)$target,
                'message_id' => $messageId,
            ]);
            return $res->json('ok', false);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Send campus announcement to Telegram group
     */
    public function notifyAnnouncement(Announcement $announcement): bool
    {
        try {
            $title = $announcement->title_kh ?: $announcement->title_en;
            $body = strip_tags($announcement->body_kh ?: $announcement->body_en);
            $snippet = mb_strlen($body) > 200 ? mb_substr($body, 0, 200) . '...' : $body;
            $urgent = $announcement->priority === 'urgent';

            $msg = self::card(
                $urgent ? '🔴 សេចក្តីជូនដំណឹងបន្ទាន់!' : '📢 សេចក្តីជូនដំណឹងថ្មី!',
                ['📝 ' . self::e(trim($snippet))],
                null,
                '🗓 <i>' . now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A') . "</i>\n🏛 <i>វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)</i>",
                '📌 ' . self::e($title)
            );

            $keyboard = [
                'inline_keyboard' => [[
                    self::openSiteButton('📖 អានលម្អិត', '/student/notifications/announcements'),
                    self::button('🚀 បើក SPI E-LMS', ['url' => self::SITE], 'success'),
                ]],
            ];

            return (bool) $this->sendMessage($msg, 'HTML', $this->chatId, $keyboard);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Send homework/quiz deadline alert
     */
    public function notifyDeadlineCreated(Deadline $deadline): bool
    {
        try {
            $courseName = $deadline->course ? $deadline->course->title : 'General Course';
            $dueFormatted = $deadline->due_at ? $deadline->due_at->format('d-M-Y h:i A') : 'N/A';

            $msg = self::card(
                '⏰ ការរំលឹកកិច្ចការ និងការប្រឡង',
                [
                    self::line('📚', 'មុខវិជ្ជា', self::e($courseName)),
                    self::line('⏳', 'ផុតកំណត់', self::e($dueFormatted)),
                    '⚡ <i>សូមបញ្ចប់ និងដាក់ស្នើឲ្យបានទាន់ពេលវេលា!</i>',
                ],
                null,
                '🏛 <i>វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)</i>',
                '📝 ' . self::e($deadline->title)
            );

            $keyboard = [
                'inline_keyboard' => [[
                    self::openSiteButton('🗓 មើលប្រតិទិន', '/student/calendar'),
                    self::button('📝 ធ្វើកិច្ចការ', ['url' => self::SITE . '/student/quizzes/assignments'], 'success'),
                ]],
            ];

            return (bool) $this->sendMessage($msg, 'HTML', $this->chatId, $keyboard);
        } catch (\Throwable $e) {
            return false;
        }
    }
}



