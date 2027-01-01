<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RunsAfterResponse;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuthLog;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Models\User;
use App\Services\TelegramSecurityPipeline;
use App\Services\SignInCodeService;
use App\Services\TelegramService;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TelegramAuthController extends Controller
{
    use RunsAfterResponse;

    /**
     * True when the current webhook request carried the secret token that was registered with
     * Telegram (X-Telegram-Bot-Api-Secret-Token). Actions that grant access to an account (QR
     * login approval, linking an account by shared contact) require it.
     */
    private bool $webhookVerified = false;

    /**
     * Persist QR session to both Cache and DB Setting (Survives server restarts)
     */
    private function saveQrSession(string $token, array $data, int $minutes = 15): void
    {
        $expiresAt = now()->addMinutes($minutes);
        $data['expires_at'] = $expiresAt->timestamp;

        Cache::put('tg_qr_' . $token, $data, $expiresAt);

        try {
            Setting::set('tg_qr_' . $token, $data);
        } catch (\Throwable $e) {
            Log::warning("Could not persist QR session to Setting: " . $e->getMessage());
        }
    }

    /**
     * Retrieve a QR session by its exact token (never another browser's session).
     */
    private function getQrSession(string $token = ''): ?array
    {
        if ($token === '' || !preg_match('/^[A-Za-z0-9]{32}$/', $token)) {
            return null;
        }

        $session = Cache::get('tg_qr_' . $token);
        if (!$session) {
            try {
                $session = Setting::get('tg_qr_' . $token);
            } catch (\Throwable $e) {}
        }

        if ($session && isset($session['expires_at']) && now()->timestamp > $session['expires_at']) {
            return null;
        }

        return is_array($session) ? $session : null;
    }

    /**
     * Identifies the browser session that created a QR login, so only that browser can be
     * logged in when the QR is approved.
     */
    private function qrOwnerKey(Request $request): ?string
    {
        return $request->hasSession() ? hash('sha256', $request->session()->getId()) : null;
    }

    private function phoneDigitsMatch(?string $phoneA, ?string $phoneB): bool
    {
        $a = preg_replace('/[^0-9]/', '', (string) $phoneA);
        $b = preg_replace('/[^0-9]/', '', (string) $phoneB);
        if (strlen($a) < 8 || strlen($b) < 8) {
            return false;
        }

        return substr($a, -8) === substr($b, -8);
    }

    /**
     * Ask the sender to share their own phone number with Telegram's "Share Phone" button.
     * A typed number is only a claim; Telegram's shared contact proves the number is theirs.
     */
    private function askToShareOwnPhone(int|string $chatId, string $botToken, string $reason = 'claim')
    {
        $text = match ($reason) {
            'not_own' => "⚠️ <b>សូមចែករំលែកលេខទូរស័ព្ទរបស់អ្នកផ្ទាល់</b>\n\n" .
                         "លេខដែលបានចែករំលែកមិនមែនជាលេខនៃគណនី Telegram នេះទេ។\n" .
                         "👉 សូមចុចប៊ូតុង <b>«📱 ចែករំលែកលេខទូរស័ព្ទ (Share Phone)»</b> ខាងក្រោម។",
            'unavailable' => "⚠️ <b>មុខងារភ្ជាប់គណនីមិនអាចប្រើបានបណ្តោះអាសន្ន</b>\n\n" .
                             "សូមទាក់ទងរដ្ឋបាលសាលា ឬព្យាយាមម្តងទៀតនៅពេលក្រោយ។",
            default => "🔐 <b>ដើម្បីសុវត្ថិភាព សូមបញ្ជាក់លេខទូរស័ព្ទរបស់អ្នក</b>\n\n" .
                       "យើងមិនអាចភ្ជាប់គណនី ឬផ្ញើលេខកូដ OTP តាមលេខដែលវាយបញ្ចូលបានទេ។\n" .
                       "👉 សូមចុចប៊ូតុង <b>«📱 ចែករំលែកលេខទូរស័ព្ទ (Share Phone)»</b> ខាងក្រោម " .
                       "ប្រព័ន្ធនឹងភ្ជាប់គណនី និងផ្ញើលេខកូដ OTP មកទីនេះភ្លាមៗ។",
        };

        try {
            Http::withoutVerifying()->timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode([
                    'keyboard' => [[['text' => '📱 ចែករំលែកលេខទូរស័ព្ទ (Share Phone)', 'request_contact' => true]]],
                    'resize_keyboard' => true,
                    'one_time_keyboard' => true,
                ]),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Telegram share-phone prompt failed: ' . $e->getMessage());
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Initialize a Telegram QR Login Session
     */
    public function initQrSession(Request $request)
    {
        $token = Str::random(32);
        $botUsername = config('services.telegram.bot_username') ?: 'elms_verification_bot';

        // Detect device, browser, IP and location
        $userAgent = $request->header('User-Agent', '');
        $ip = $request->header('CF-Connecting-IP') 
            ?: $request->header('X-Forwarded-For') 
            ?: $request->ip() 
            ?: '127.0.0.1';
        if (str_contains($ip, ',')) {
            $ip = trim(explode(',', $ip)[0]);
        }

        $device = 'Windows';
        if (str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS')) {
            $device = 'macOS';
        } elseif (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) {
            $device = 'iOS Device';
        } elseif (str_contains($userAgent, 'Android')) {
            $device = 'Android Device';
        } elseif (str_contains($userAgent, 'Linux')) {
            $device = 'Linux';
        }

        $browser = $this->getBrowserName($userAgent);
        if (preg_match('/Chrome\/([0-9]+)/', $userAgent, $m)) {
            $browser = 'Chrome ' . $m[1];
        } elseif (preg_match('/Version\/([0-9]+).*Safari/', $userAgent, $m)) {
            $browser = 'Safari ' . $m[1];
        } elseif (preg_match('/Firefox\/([0-9]+)/', $userAgent, $m)) {
            $browser = 'Firefox ' . $m[1];
        } elseif (preg_match('/Edg\/([0-9]+)/', $userAgent, $m)) {
            $browser = 'Edge ' . $m[1];
        }

        $location = 'Cambodia';
        $country = $request->header('CF-IPCountry');
        $city = $request->header('CF-IPCity');
        if ($city && $country) {
            $location = "{$city}, {$country}";
        } elseif ($country) {
            $location = $country === 'KH' ? 'Cambodia' : $country;
        }

        $this->saveQrSession($token, [
            'token' => $token,
            'status' => 'pending',
            'created_at' => now()->timestamp,
            'device' => $device,
            'browser' => $browser,
            'ip' => $ip,
            'location' => $location,
            'owner' => $this->qrOwnerKey($request),
        ], 15);

        // Remove QR sessions that were never used (they expire after 15 minutes) and the old
        // "latest pending" pointer, after the response has been sent.
        $this->afterResponse(function () {
            Setting::where('key', 'like', 'tg_qr_%')->where('updated_at', '<', now()->subHour())->delete();
            Setting::where('key', 'tg_latest_pending_qr_token')->delete();
            Cache::forget('tg_latest_pending_qr_token');
        });

        // Direct confirmation sheet for scanning (Option 1)
        $deepLink = "https://spilms.tech/auth/telegram/confirm-sheet?token={$token}";
        $botLink = "https://t.me/{$botUsername}?start=login_{$token}";

        return response()->json([
            'success' => true,
            'token' => $token,
            'bot_username' => $botUsername,
            'deep_link' => $deepLink,
            'bot_link' => $botLink,
            'expires_in' => 900,
        ]);
    }

    /**
     * Check Status of Telegram QR Login Session
     */
    public function checkQrStatus(Request $request)
    {
        $token = trim($request->query('token', ''));
        if (empty($token)) {
            return response()->json(['status' => 'invalid'], 400);
        }

        $session = $this->getQrSession($token);
        if (!$session) {
            return response()->json(['status' => 'expired']);
        }

        if (($session['status'] ?? '') === 'approved' && !empty($session['user_id'])) {
            // Only the browser that created this QR code is logged in. Any other caller (for
            // example the phone's confirm page, which also polls) only learns that it was approved.
            $owner = $this->qrOwnerKey($request);
            if (empty($session['owner']) || $owner === null || !hash_equals($session['owner'], $owner)) {
                return response()->json(['status' => 'approved']);
            }

            $user = User::find($session['user_id']);
            if ($user && ($why = SignInCodeService::refusal($user))) {
                return response()->json(['status' => 'refused', 'message' => $why]);
            }
            if ($user) {
                Auth::login($user, true);
                $request->session()->regenerate();
                Cache::forget('tg_qr_' . $token);
                try {
                    Setting::where('key', 'tg_qr_' . $token)->delete();
                } catch (\Throwable $e) {}

                $redirectUrl = match ($user->role) {
                    'admin' => '/admin/dashboard',
                    'teacher' => '/teacher/dashboard',
                    default => '/student/dashboard',
                };

                return response()->json([
                    'status' => 'approved',
                    'redirect' => $redirectUrl,
                    'person' => \App\Support\SignedIn::person($user),
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'role' => $user->role,
                        'avatar' => $user->avatar,
                    ],
                ]);
            }
        }

        return response()->json(['status' => 'pending']);
    }

    /**
     * Handle incoming Telegram OAuth callback (POST JSON / GET redirect)
     */
    public function handleCallback(Request $request, TelegramService $telegramService)
    {
        if (Auth::check()) {
            $user = Auth::user();
            $redirectUrl = match ($user->role) {
                'admin' => '/admin/dashboard',
                'teacher' => '/teacher/dashboard',
                default => '/student/dashboard',
            };
            if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => "ស្វាគមន៍ {$user->name}! Login ជោគជ័យ។",
                    'redirect' => $redirectUrl,
                    'person' => \App\Support\SignedIn::person($user),
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'role' => $user->role,
                        'avatar' => $user->avatar,
                    ],
                ]);
            }
            return redirect()->to($redirectUrl);
        }

        // Handle explicit error or decline return from Telegram
        if ($request->has('error') || $request->query('status') === 'declined' || $request->query('error') === 'declined' || $request->query('error') === 'cancelled') {
            return redirect('/login?status=declined');
        }

        $data = $request->isMethod('post') ? $request->all() : $request->query();

        // 1. Check if required Telegram OAuth ID is present
        if (empty($data['id'])) {
            if ($request->wantsJson() || $request->isMethod('post')) {
                return response()->json([
                    'success' => false,
                    'message' => 'ទិន្នន័យ Telegram មិនត្រឹមត្រូវ (Missing Telegram User ID)',
                ], 422);
            }
            // When Telegram returns with URL fragment (#tgAuthResult=...), render callback processor
            return response()->view('auth.telegram-callback');
        }

        $ip = $request->ip();
        $userAgent = $request->userAgent() ?? '';
        $device = str_contains(strtolower($userAgent), 'mobile') ? 'Mobile' : 'Desktop';
        $browser = $this->getBrowserName($userAgent);

        // 2. Signature verification: the data must be signed by Telegram for our bot and be
        // recent. There is no fallback - an unsigned or wrongly signed id is never accepted.
        $isValid = !empty($telegramService->getBotToken())
            && !empty($data['hash'])
            && is_numeric($data['id'])
            && !empty($data['auth_date'])
            && (time() - (int) $data['auth_date']) < 86400
            && (int) $data['auth_date'] <= time() + 300
            && $telegramService->verifyTelegramAuth($data);

        if (!$isValid) {
            Log::warning('Telegram login rejected: missing, invalid or expired signature', [
                'telegram_id' => $data['id'] ?? null,
                'has_hash' => !empty($data['hash']),
                'auth_date' => $data['auth_date'] ?? null,
            ]);
        }

        if (!$isValid) {
            AuthLog::create([
                'email' => $data['username'] ?? ('tg_' . ($data['id'] ?? 'unknown')),
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'device' => $device,
                'browser' => $browser,
                'status' => 'failed',
            ]);

            $errMsg = 'ការផ្ទៀងផ្ទាត់ហត្ថលេខា Telegram (Hash) មិនត្រឹមត្រូវទេ។';

            if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $errMsg,
                ], 401);
            }

            return redirect()->route('login')->withErrors(['email' => $errMsg]);
        }

        // 3. User Resolution: Find or Register User
        $telegramId = (string) $data['id'];
        $telegramUsername = $data['username'] ?? null;
        $firstName = $data['first_name'] ?? 'Telegram';
        $lastName = $data['last_name'] ?? '';
        $fullName = trim($firstName . ' ' . $lastName);
        $photoUrl = $data['photo_url'] ?? null;

        $user = User::where('telegram_id', $telegramId)->first();

        // If not found by telegram_id, try matching by telegram_username or email if exists
        if (!$user && $telegramUsername) {
            $user = User::where('telegram_username', $telegramUsername)
                ->orWhere('email', "{$telegramUsername}@telegram.spi-elms.edu.kh")
                ->first();
        }

        if ($user) {
            // Unlink any other user who was previously attached to this telegram_id
            User::where('id', '!=', $user->id)
                ->where(function ($q) use ($telegramId) {
                    $q->where('telegram_id', $telegramId)
                      ->orWhere('telegram_chat_id', $telegramId);
                })
                ->update([
                    'telegram_id' => null,
                    'telegram_chat_id' => null,
                ]);

            // Update Telegram profile info
            $updateData = [
                'telegram_id' => $telegramId,
                'telegram_chat_id' => $telegramId,
            ];
            if ($telegramUsername) {
                $updateData['telegram_username'] = $telegramUsername;
            }
            if ($photoUrl) {
                $updateData['telegram_photo_url'] = $photoUrl;
                if (empty($user->avatar)) {
                    $updateData['avatar'] = $photoUrl;
                }
            }
            $user->update($updateData);
        } else {
            // Create a new Student account
            $email = $telegramUsername
                ? "{$telegramUsername}@telegram.spi-elms.edu.kh"
                : "tg_{$telegramId}@telegram.spi-elms.edu.kh";

            // Ensure unique email
            $counter = 1;
            $baseEmail = $email;
            while (User::where('email', $email)->exists()) {
                $email = str_replace('@', "_{$counter}@", $baseEmail);
                $counter++;
            }

            // Generate unique student code
            $studentCode = 'STU' . date('y') . rand(1000, 9999);
            while (User::where('student_code', $studentCode)->exists()) {
                $studentCode = 'STU' . date('y') . rand(1000, 9999);
            }

            $user = User::create([
                'name' => $fullName,
                'name_kh' => $fullName,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => 'student',
                'student_code' => $studentCode,
                'study_type' => 'on_campus',
                'telegram_id' => $telegramId,
                'telegram_chat_id' => $telegramId,
                'telegram_username' => $telegramUsername,
                'telegram_photo_url' => $photoUrl,
                'avatar' => $photoUrl,
                'email_verified_at' => now(),
                'is_active' => true,
                'status' => 'active',
            ]);
        }

        // 4. Account Status Verification
        if ($user->is_active === false || $user->status === 'inactive') {
            $errMsg = 'គណនីរបស់អ្នកត្រូវបានបិទដំណើរការ។';
            if ($request->wantsJson() || $request->isMethod('post')) {
                return response()->json(['success' => false, 'message' => $errMsg], 403);
            }
            return redirect()->route('login')->withErrors(['email' => $errMsg]);
        }

        if ($user->status === 'suspended') {
            $errMsg = 'គណនីរបស់អ្នកត្រូវបានព្យួរជាបណ្តោះអាសន្ន។';
            if ($request->wantsJson() || $request->isMethod('post')) {
                return response()->json(['success' => false, 'message' => $errMsg], 403);
            }
            return redirect()->route('login')->withErrors(['email' => $errMsg]);
        }

        // 5. Successful Authentication
        $user->update([
            'login_attempts' => 0,
            'locked_until' => null,
        ]);

        // Auth log, Telegram alerts, security e-mail and JWT session run after the response has been sent.
        $this->afterResponse(fn () => $this->recordTelegramLogin($user, $telegramId, $telegramUsername, $ip, $userAgent, $device, $browser));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        Auth::login($user, true);

        $redirectUrl = match ($user->role) {
            'admin' => '/admin/dashboard',
            'teacher' => '/teacher/dashboard',
            default => '/student/dashboard',
        };

        if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => "ស្វាគមន៍ {$user->name}! Login ជោគជ័យ។",
                'redirect' => $redirectUrl,
                'person' => \App\Support\SignedIn::person($user),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'avatar' => $user->avatar,
                ],
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    /**
     * Login log, admin/user Telegram alerts, security e-mail and JWT session for a Telegram login.
     * Runs after the response has been sent (see RunsAfterResponse).
     */
    private function recordTelegramLogin(User $user, string $telegramId, ?string $telegramUsername, ?string $ip, string $userAgent, string $device, string $browser): void
    {
        $ip = $ip ?: '127.0.0.1';

        try {
            AuthLog::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'device' => $device,
                'browser' => $browser,
                'status' => 'success',
            ]);
        } catch (\Throwable $e) {
            Log::warning('AuthLog create failed for Telegram Login: ' . $e->getMessage());
        }

        // Security notification via Telegram
        try {
            $tg = app(TelegramService::class);
            $adminGroupChatId = config('services.telegram.admin_chat_id') ?: env('TELEGRAM_ADMIN_CHAT_ID') ?: config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID') ?: '-5560385465';

            $cleanUsername = ltrim($telegramUsername ?? '', '@');
            $tgUsernameStr = ($cleanUsername ? "@{$cleanUsername}" : "@tg_{$telegramId}") . " · {$telegramId}";

            // 1. Group Notification
            $tg->sendAdminLoginAlert('🔵', 'TELEGRAM', $user, [['✈️', 'Telegram', $tgUsernameStr]], $ip, "{$device} ({$browser})", 'Telegram Login Widget', $adminGroupChatId);

            // 2. Direct User Personal Alert
            if (!empty($telegramId) && (string)$telegramId !== (string)$adminGroupChatId) {
                $alert = $tg->formatLoginAlertMessage(
                    $user->name_kh ?: ($user->name ?: 'Telegram User'),
                    now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A'),
                    "{$device} ({$browser})",
                    (string) $ip,
                    'Telegram Login'
                );
                $tg->sendDirectMessage($telegramId, $alert['text'], 'HTML', $alert['reply_markup']);
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram login notify failed: ' . $e->getMessage());
        }

        // Email Security Alert if email exists
        try {
            if (!empty($user->email)) {
                $loginDetails = [
                    'ip' => $ip,
                    'device' => $device,
                    'browser' => $browser,
                    'time' => now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A'),
                    'location' => 'Cambodia',
                ];
                (new \App\Http\Controllers\Auth\AuthenticatedSessionController())->sendSecurityAlertEmail($user, $loginDetails);
            }
        } catch (\Throwable $mailEx) {
            Log::warning('Telegram login email alert notice: ' . $mailEx->getMessage());
        }

        // Generate JWT Token safely if configured
        try {
            if (config('jwt.secret')) {
                $token = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($user);
                $payload = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->getPayload();

                \App\Models\JwtSession::create([
                    'user_id' => $user->id,
                    'token' => $token,
                    'expires_at' => Carbon::createFromTimestamp($payload->get('exp')),
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('JWT token creation exception: ' . $e->getMessage());
        }
    }

    /**
     * Handle incoming Telegram bot webhook updates (/start, /dashboard, /support commands & inline button clicks)
     */
    public function handleWebhook(Request $request, TelegramService $telegramService)
    {
        try {
            // Validate Telegram Webhook Secret Token header if configured
            $expectedSecret = config('services.telegram.webhook_secret');
            if (!empty($expectedSecret)) {
                $providedSecret = $request->header('X-Telegram-Bot-Api-Secret-Token')
                    ?? $request->server('HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN')
                    ?? $request->server('REDIRECT_HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN')
                    ?? $request->header('x-telegram-bot-api-secret-token')
                    ?? $request->input('secret_token')
                    ?? $request->query('secret_token');

                if (!empty($providedSecret) && !hash_equals($expectedSecret, (string) $providedSecret)) {
                    Log::warning("Telegram Webhook: Unauthorized request - Secret token mismatch.");
                    $this->registerWebhookAgain($telegramService);
                    return response()->json(['error' => 'Unauthorized'], 403);
                }

                // Requests without the secret are still answered (bot commands keep working), but
                // they cannot approve QR logins or link accounts.
                $this->webhookVerified = !empty($providedSecret);
                if (!$this->webhookVerified) {
                    Log::warning('Telegram Webhook: request without secret token; account actions disabled for it. The webhook is registered again.');
                    $this->registerWebhookAgain($telegramService);
                }
            }

            $update = $request->all();
            $botToken = $telegramService->getBotToken();

            if (!$botToken) {
                return response()->json(['ok' => true]);
            }

            // Validate incoming update through 5-Layer Security Pipeline
            if (!TelegramSecurityPipeline::validate($update)) {
                Log::warning("Telegram webhook: blocked unauthorized/suspicious update.");
                return response()->json(['ok' => true]);
            }

            // 1. Handle Inline Button Callback Queries
            if (!empty($update['callback_query'])) {
                return $this->handleCallbackQuery($update['callback_query'], $botToken);
            }

            // 2. Handle Text Messages and Commands
            if (!empty($update['message'])) {
                return $this->handleTextMessage($update['message'], $telegramService, $botToken);
            }

            return response()->json(['ok' => true]);
        } catch (\Throwable $e) {
            Log::error("Telegram Webhook Error: " . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['ok' => true]);
        }
    }

    private function getSupportContent(): array
    {
        $text = TelegramService::card(
            '💬 ជំនួយបច្ចេកទេស',
            [
                TelegramService::line('📧', 'Email', '<code>info@spilms.tech</code>'),
                TelegramService::line('🌐', 'គេហទំព័រ', 'spilms.tech'),
                TelegramService::line('⏰', 'ម៉ោងបម្រើការ', 'ច័ន្ទ - សៅរ៍ · ៨:០០ ព្រឹក - ៥:០០ ល្ងាច'),
            ],
            'ជួបបញ្ហា Login ឬត្រូវការជំនួយ? សូមទាក់ទងមកយើងខ្ញុំ៖',
            '✨ <i>ក្រុមការងាររបស់យើងរីករាយជួយអ្នកជានិច្ច!</i>',
            '🏛 E-LMS'
        );

        $keyboard = [
            'inline_keyboard' => [[
                TelegramService::button('✉️ ផ្ញើ Email', ['url' => 'https://mail.google.com/mail/?view=cm&fs=1&to=info@spilms.tech'], 'primary'),
                TelegramService::button('🌐 spilms.tech', ['url' => TelegramService::SITE], 'success'),
            ]],
        ];

        return [$text, $keyboard];
    }

    private function handleCallbackQuery(array $callbackQuery, string $botToken)
    {
        if (isset($callbackQuery['message']['chat']['id'])) {
            $chatId = $callbackQuery['message']['chat']['id'];
            $cbData = $callbackQuery['data'] ?? '';
            $cbId = $callbackQuery['id'] ?? null;

            if ($cbId) {
                Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/answerCallbackQuery", [
                    'callback_query_id' => $cbId,
                ]);
            }

            if ($cbData === 'support') {
                [$supportText, $supportKeyboard] = $this->getSupportContent();
                Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $supportText,
                    'parse_mode' => 'HTML',
                    'reply_markup' => json_encode($supportKeyboard)
                ]);
            } elseif (str_starts_with($cbData, 'ban_user_')) {
                $targetUserId = substr($cbData, 9);
                if (!empty($targetUserId)) {
                    Cache::forever("tg_banned_{$targetUserId}", true);

                    $adminChatId = config('services.telegram.admin_chat_id') ?? config('services.telegram.chat_id') ?? $chatId;
                    app(TelegramService::class)->banChatMember($targetUserId, $adminChatId);

                    if ($cbId) {
                        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/answerCallbackQuery", [
                            'callback_query_id' => $cbId,
                            'text' => "⛔ បាន Block និង Ban User ID {$targetUserId} រួចរាល់!",
                            'show_alert' => true,
                        ]);
                    }

                    Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => "✅ <b>ប្រតិបត្តិការជោគជ័យ៖</b> User ID <code>{$targetUserId}</code> ត្រូវបាន Block និង Ban ចេញពី Group រួចរាល់!",
                        'parse_mode' => 'HTML',
                    ]);
                }
            } elseif (str_starts_with($cbData, 'ban_ip_')) {
                $targetIp = str_replace('-', '.', substr($cbData, 7));
                if (!empty($targetIp)) {
                    Cache::forever("blacklisted_ip_{$targetIp}", true);

                    if ($cbId) {
                        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/answerCallbackQuery", [
                            'callback_query_id' => $cbId,
                            'text' => "🛡️ បាន Blacklist IP {$targetIp} រួចរាល់!",
                            'show_alert' => true,
                        ]);
                    }

                    Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => "🛡️ <b>FIREWALL BLACKLIST៖</b> IP <code>{$targetIp}</code> ត្រូវបានដាក់ចូលក្នុង Blacklist រួចរាល់!",
                        'parse_mode' => 'HTML',
                    ]);
                }
            } elseif ($cbData === 'login_is_me') {
                if ($cbId) {
                    Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/answerCallbackQuery", [
                        'callback_query_id' => $cbId,
                        'text' => '✅ អរគុណសម្រាប់ការបញ្ជាក់! គណនីរបស់អ្នកមានសុវត្ថិភាពល្អ។',
                        'show_alert' => false,
                    ]);
                }
                if (isset($callbackQuery['message']['message_id'])) {
                    // Swap only the buttons, so the message keeps its formatting.
                    Http::withoutVerifying()->timeout(8)->post("https://api.telegram.org/bot{$botToken}/editMessageReplyMarkup", [
                        'chat_id' => $chatId,
                        'message_id' => $callbackQuery['message']['message_id'],
                        'reply_markup' => [
                            'inline_keyboard' => [
                                [TelegramService::button('✅ បានបញ្ជាក់ថាជាខ្ញុំ', ['callback_data' => 'already_confirmed'], 'success')],
                                [TelegramService::openSiteButton()],
                            ],
                        ],
                    ]);
                }
            } elseif ($cbData === 'login_not_me') {
                if ($cbId) {
                    Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/answerCallbackQuery", [
                        'callback_query_id' => $cbId,
                        'text' => '🚨 ការព្រមានសុវត្ថិភាព! សូមពិនិត្យការណែនាំខាងក្រោម។',
                        'show_alert' => true,
                    ]);
                }

                $securityGuidance = "🚨 <b>ការណែនាំសុវត្ថិភាពបន្ទាន់</b>\n\n" .
                                    "ប្រសិនបើសកម្មភាព Login ខាងលើមិនមែនជាលោកអ្នកទេ សូមអនុវត្តដូចខាងក្រោមជាបន្ទាន់៖\n\n" .
                                    "<blockquote>" .
                                    "1. 🔑 <b>ផ្លាស់ប្តូរពាក្យសម្ងាត់៖</b> ចូលទៅកាន់ spilms.tech រួចជ្រើសរើស <i>«ភ្លេចពាក្យសម្ងាត់»</i> ដើម្បីប្តូរពាក្យសម្ងាត់ថ្មីភ្លាមៗ\n" .
                                    "2. 🛡️ <b>ទាក់ទងអ្នកគ្រប់គ្រង៖</b> ផ្ញើ Email ទៅកាន់ <code>info@spilms.tech</code>\n" .
                                    "3. 📱 <b>កាត់ផ្តាច់ Session៖</b> ចុច /unlink ដើម្បីផ្តាច់គណនីពី Telegram នេះជាបណ្តោះអាសន្ន" .
                                    "</blockquote>\n\n" .
                                    "<i>ក្រុមការងារសុវត្ថិភាព E-LMS រង់ចាំជួយការពារគណនីរបស់អ្នកជានិច្ច! ✨</i>";

                $guidanceKeyboard = [
                    'inline_keyboard' => [
                        [
                            ['text' => '🔒 ផ្លាស់ប្តូរពាក្យសម្ងាត់', 'url' => 'https://spilms.tech/forgot-password']
                        ],
                        [
                            ['text' => '✉️ ផ្នែកជំនួយបច្ចេកទេស', 'callback_data' => 'support']
                        ]
                    ]
                ];

                app(TelegramService::class)->sendDirectMessage($chatId, $securityGuidance, 'HTML', $guidanceKeyboard);
            } elseif (str_starts_with($cbData, 'approve_qr_')) {
                $qrToken = substr($cbData, 11);
                $this->approveQrSession($qrToken, $chatId, $callbackQuery['from'] ?? [], $botToken);
            }
        }

        return response()->json(['ok' => true]);
    }

    private function handleTextMessage(array $message, TelegramService $telegramService, string $botToken)
    {
        if (!isset($message['chat']['id'])) {
            return response()->json(['ok' => true]);
        }

        $chatId = $message['chat']['id'];
        $rawText = trim($message['text'] ?? '');
        $text = strtolower($rawText);
        $senderName = $message['from']['first_name'] ?? 'Student';
        $telegramUsername = $message['from']['username'] ?? null;
        $chatType = $message['chat']['type'] ?? 'private';
        $isGroup = in_array($chatType, ['group', 'supergroup', 'channel']);

        // In Group Chat: Handle group commands (/status, /help, /audit, /ping, /test, /start, etc.)
        if ($isGroup) {
            $cleanCmd = preg_replace('/@\w+/i', '', $text);
            if (in_array($cleanCmd, ['/status', '/ping', '/test', '/audit', '/help', '/start', '/info'])) {
                $groupReply = "🛡️ <b>[E-LMS SECURITY BOT — ONLINE]</b>\n" .
                              "━━━━━━━━━━━━━━━━━━━━━\n" .
                              "🏛️ <b>E-LMS</b>\n" .
                              "✅ <b>ស្ថានភាពប្រព័ន្ធ៖</b> សកម្ម ១០០% (Active & Protected)\n" .
                              "👥 <b>Group ID៖</b> <code>{$chatId}</code>\n" .
                              "⏰ <b>កាលបរិច្ឆេទ៖</b> " . now()->format('d-M-Y h:i:s A') . "\n\n" .
                              "👉 <b>មុខងារក្នុងគ្រុប៖</b>\n" .
                              "• ទទួលការជូនដំណឹងសុវត្ថិភាពភ្លាមៗ (Real-time Login Alerts)\n" .
                              "• តាមដានលេខកូដ OTP Dispatched\n" .
                              "• ចាប់ និងរាយការណ៍ការវាយប្រហារ (Intrusion & Threat Detection)\n\n" .
                              "💡 <i>ដើម្បីគ្រប់គ្រង ឬឆាតជាមួយ Bot ដោយផ្ទាល់ សូមចុចប៊ូតុងខាងក្រោម៖</i>";

                $inlineKeyboard = [
                    'inline_keyboard' => [
                        [
                            ['text' => '🚀 បើក E-LMS WebApp', 'url' => 'https://spilms.tech']
                        ],
                        [
                            ['text' => '💬 ឆាតទៅកាន់ Bot ផ្ទាល់ (@elms_verification_bot)', 'url' => 'https://t.me/elms_verification_bot']
                        ]
                    ]
                ];

                $telegramService->sendDirectMessage($chatId, $groupReply, 'HTML', $inlineKeyboard);
                return response()->json(['ok' => true]);
            }

            return response()->json(['ok' => true]);
        }

        // Handle native phone number contact sharing
        if (isset($message['contact']['phone_number'])) {
            // Telegram lets people share anyone's contact card. Only the sender's own contact
            // (contact.user_id == from.id, in a private chat) proves that the phone is theirs.
            $isOwnContact = !empty($message['contact']['user_id'])
                && (string) $message['contact']['user_id'] === (string) ($message['from']['id'] ?? '')
                && (string) $chatId === (string) $message['contact']['user_id']
                && ($message['chat']['type'] ?? 'private') === 'private';
            if (!$isOwnContact) {
                return $this->askToShareOwnPhone($chatId, $botToken, 'not_own');
            }
            if (!$this->webhookVerified) {
                return $this->askToShareOwnPhone($chatId, $botToken, 'unavailable');
            }

            $contactPhone = trim($message['contact']['phone_number']);
            $cleanDigits = preg_replace('/[^0-9]/', '', $contactPhone);
            $linkedUser = SignInCodeService::accountByPhone('+' . $cleanDigits);

            return $this->handleStartOrLinkCommand($chatId, $contactPhone, false, $senderName, $telegramUsername, $linkedUser, $telegramService, $botToken, true);
        }

        $linkedUser = User::where('telegram_id', (string) $chatId)
            ->orWhere('telegram_chat_id', (string) $chatId)
            ->when(!empty($telegramUsername), function ($q) use ($telegramUsername) {
                $q->orWhere('telegram_username', $telegramUsername);
            })
            ->with(['major.department.faculty'])
            ->first();

        if (str_starts_with($text, '/courses') || str_contains($text, 'វគ្គសិក្សា') || $text === 'courses') {
            return $this->handleCoursesCommand($chatId, $linkedUser, $botToken);
        }

        if (str_starts_with($text, '/deadlines') || str_contains($text, 'កាលបរិច្ឆេទ') || $text === 'deadlines' || $text === 'homework') {
            return $this->handleDeadlinesCommand($chatId, $botToken);
        }

        if (str_starts_with($text, '/announcements') || str_contains($text, 'ដំណឹង') || $text === 'announcements') {
            return $this->handleAnnouncementsCommand($chatId, $botToken);
        }

        if (str_starts_with($text, '/me') || str_starts_with($text, '/profile') || str_starts_with($text, '/id') || str_starts_with($text, '/chatid') || str_starts_with($text, '/myid') || str_contains($text, 'គណនី')) {
            return $this->handleProfileCommand($chatId, $linkedUser, $botToken);
        }

        if (str_starts_with($text, '/unlink') || str_starts_with($text, '/logout')) {
            User::where('telegram_id', (string) $chatId)
                ->orWhere('telegram_chat_id', (string) $chatId)
                ->update([
                    'telegram_id' => null,
                    'telegram_chat_id' => null,
                ]);

            $unlinkText = TelegramService::card(
                '🔓 បានផ្តាច់គណនីរួចរាល់',
                ['✅ Telegram នេះលែងភ្ជាប់ជាមួយគណនី E-LMS ហើយ'],
                null,
                '👉 ដើម្បីភ្ជាប់ម្តងទៀត សូមចុច <b>«📱 ចែករំលែកលេខទូរស័ព្ទ»</b> ខាងក្រោម'
            );
            $this->sendBotReply($botToken, $chatId, $unlinkText, $this->mainKeyboard());

            return response()->json(['ok' => true]);
        }

        $isStartCmd = str_starts_with($text, '/start') || str_starts_with($text, '/login') || $text === 'login';
        $isOtpCmd = str_starts_with($text, '/otp') || str_contains($text, 'otp') || str_contains($text, 'កូដ') || str_contains($text, 'code');
        $cleanDigits = preg_replace('/[^0-9]/', '', $rawText);
        $looksLikeIdentifier = str_contains($rawText, '@')
            || (strlen($cleanDigits) >= 8 && strlen($cleanDigits) <= 15)
            || preg_match('/^(stu|tch|adm|usr)[0-9]+/i', $rawText);

        if ($isStartCmd || $isOtpCmd || $looksLikeIdentifier) {
            return $this->handleStartOrLinkCommand($chatId, $rawText, $isStartCmd, $senderName, $telegramUsername, $linkedUser, $telegramService, $botToken);
        }

        if (str_starts_with($text, '/support') || str_starts_with($text, '/help') || str_contains($text, 'ជំនួយ') || $text === 'support' || $text === 'help') {
            [$supportText, $supportKeyboard] = $this->getSupportContent();
            $this->sendBotReply($botToken, $chatId, $supportText, $supportKeyboard);

            return response()->json(['ok' => true]);
        }

        if (str_starts_with($text, '/dashboard')) {
            $dashboardText = TelegramService::card('📊 Dashboard', [], 'ចុចប៊ូតុងខាងក្រោម ដើម្បីបើក Dashboard របស់អ្នក');
            $this->sendBotReply($botToken, $chatId, $dashboardText, ['inline_keyboard' => [[
                TelegramService::button('📊 បើក Dashboard', ['web_app' => ['url' => TelegramService::SITE . TelegramService::dashboardPath($linkedUser?->role)]], 'primary'),
                TelegramService::button('🔑 Login', ['url' => TelegramService::SITE . '/login'], 'success'),
            ]]]);

            return response()->json(['ok' => true]);
        }

        // Default fallback for any unhandled text in private chat: handle as start or account link/help
        return $this->handleStartOrLinkCommand($chatId, $rawText, false, $senderName, $telegramUsername, $linkedUser, $telegramService, $botToken);
    }

    /**
     * Send a bot reply. If Telegram cannot parse the HTML (a stray "<" or "&"), send it again as
     * plain text, so the user always gets an answer.
     */
    private function sendBotReply(string $botToken, int|string $chatId, string $html, ?array $replyMarkup = null): void
    {
        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $payload = ['chat_id' => $chatId, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true];
        if ($replyMarkup) {
            $payload['reply_markup'] = $replyMarkup;
        }

        try {
            $response = Http::withoutVerifying()->timeout(10)->post($url, $payload);
            if ($response->successful()) {
                return;
            }
            if (str_contains($response->body(), "can't parse entities")) {
                unset($payload['parse_mode']);
                $payload['text'] = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                Http::withoutVerifying()->timeout(10)->post($url, $payload);
                return;
            }
            Log::warning('Telegram bot reply failed: HTTP ' . $response->status() . ' ' . substr($response->body(), 0, 200));
        } catch (\Throwable $e) {
            Log::warning('Telegram bot reply failed: ' . $e->getMessage());
        }
    }

    /** The persistent bottom keyboard: get OTP, share phone, open the WebApp, my account. */
    private function mainKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    TelegramService::button('🔑 ទទួលលេខកូដ OTP', [], 'primary'),
                    TelegramService::button('📱 ចែករំលែកលេខទូរស័ព្ទ (Share Phone)', ['request_contact' => true], 'success'),
                ],
                [
                    TelegramService::button('🚀 បើក E-LMS (WebApp)', ['web_app' => ['url' => TelegramService::SITE]], 'primary'),
                    ['text' => '👤 គណនីខ្ញុំ'],
                ],
            ],
            'resize_keyboard' => true,
            'is_persistent' => true,
        ];
    }

    /** Profile page for a role (there is no plain /profile page). */
    private function profilePath(?string $role): string
    {
        return match ($role) {
            'teacher' => '/teacher/profile',
            'admin' => '/admin/dashboard',
            default => '/student/profile',
        };
    }

    /** Reply for a chat that is not linked to any account yet. */
    private function sendNotLinked(string $botToken, int|string $chatId): \Illuminate\Http\JsonResponse
    {
        $text = TelegramService::card(
            '🔗 មិនទាន់ភ្ជាប់គណនី',
            [TelegramService::line('🆔', 'Chat ID', '<code>' . TelegramService::e($chatId) . '</code>') . ' · <i>ចុចដើម្បី Copy</i>'],
            'Telegram នេះមិនទាន់ភ្ជាប់ជាមួយគណនី <b>E-LMS</b> នៅឡើយទេ',
            "👉 ចុច <b>«📱 ចែករំលែកលេខទូរស័ព្ទ»</b> ខាងក្រោម ដើម្បីភ្ជាប់គណនីភ្លាមៗ\n💡 ឬបញ្ចូល Chat ID ខាងលើ នៅទំព័រ Login លើ spilms.tech ដើម្បីទទួលលេខកូដ OTP"
        );
        $this->sendBotReply($botToken, $chatId, $text, $this->mainKeyboard());

        return response()->json(['ok' => true]);
    }

    private function handleCoursesCommand(int|string $chatId, ?User $linkedUser, string $botToken)
    {
        if (!$linkedUser) {
            return $this->sendNotLinked($botToken, $chatId);
        }

        $dashboard = TelegramService::button('📊 Dashboard', ['web_app' => ['url' => TelegramService::SITE . TelegramService::dashboardPath($linkedUser->role)]], 'primary');

        if ($linkedUser->role === 'teacher') {
            $courses = Course::where('teacher_id', $linkedUser->id)->latest()->take(5)->get();
            $lines = $courses->map(fn ($c) => '📖 <b>' . TelegramService::e($c->title) . '</b> · <code>' . TelegramService::e($c->level ?? 'General') . '</code> · <i>' . TelegramService::e(strtoupper($c->status ?? 'active')) . '</i>')->all();
            $text = TelegramService::card(
                '📚 មុខវិជ្ជាដែលខ្ញុំបង្រៀន',
                $lines ?: ['ℹ️ មិនទាន់មានមុខវិជ្ជាបង្រៀននៅក្នុងប្រព័ន្ធនៅឡើយទេ'],
                null,
                $lines ? '💡 <i>ចុច Dashboard ដើម្បីគ្រប់គ្រងមុខវិជ្ជា</i>' : null
            );
            $this->sendBotReply($botToken, $chatId, $text, ['inline_keyboard' => [[$dashboard]]]);

            return response()->json(['ok' => true]);
        }

        $enrollments = Enrollment::where('student_id', $linkedUser->id)->with('course')->latest()->take(5)->get();
        $lines = $enrollments->map(fn ($e) => '📖 <b>' . TelegramService::e($e->course ? $e->course->title : 'General Subject') . '</b> · <i>' . TelegramService::e(strtoupper($e->status ?? 'active')) . '</i>')->all();

        if ($lines) {
            $text = TelegramService::card('📚 វគ្គសិក្សារបស់ខ្ញុំ', $lines, null, '💡 <i>ចុចប៊ូតុងខាងក្រោម ដើម្បីបន្តការសិក្សា</i>');
            $buttons = [TelegramService::button('🎓 ចូលរៀនឥឡូវ', ['web_app' => ['url' => TelegramService::SITE . '/student/my-courses']], 'success'), $dashboard];
        } else {
            $text = TelegramService::card('📚 វគ្គសិក្សារបស់ខ្ញុំ', ['ℹ️ អ្នកមិនទាន់បានចុះឈ្មោះចូលរៀនមុខវិជ្ជាណាមួយនៅឡើយទេ'], null, '👉 ស្វែងរកវគ្គសិក្សាថ្មីនៅលើ <b>E-LMS</b>');
            $buttons = [TelegramService::button('🔎 ស្វែងរកវគ្គសិក្សា', ['web_app' => ['url' => TelegramService::SITE . '/student/browse']], 'success'), $dashboard];
        }
        $this->sendBotReply($botToken, $chatId, $text, ['inline_keyboard' => [$buttons]]);

        return response()->json(['ok' => true]);
    }

    private function handleDeadlinesCommand(int|string $chatId, string $botToken)
    {
        $upcomingDeadlines = Deadline::with('course')
            ->where('due_at', '>=', now())
            ->orderBy('due_at', 'asc')
            ->take(5)
            ->get();

        $lines = [];
        foreach ($upcomingDeadlines as $d) {
            if ($lines) {
                $lines[] = '';
            }
            $lines[] = '📝 <b>' . TelegramService::e($d->title) . '</b>';
            $lines[] = '📚 <i>' . TelegramService::e($d->course ? $d->course->title : 'General Course') . '</i> · ⏳ <b>' . TelegramService::e(LocalTime::fromUtc($d->due_at)?->format('d-M-Y h:i A') ?? 'N/A') . '</b>';
        }

        $text = $lines
            ? TelegramService::card('⏰ កិច្ចការ និងការប្រឡងខាងមុខ', $lines, null, '⚡ <i>សូមបញ្ចប់ និងដាក់ស្នើឲ្យបានទាន់ពេលវេលា!</i>')
            : TelegramService::card('⏰ កិច្ចការ និងការប្រឡងខាងមុខ', ['✅ គ្មានកិច្ចការ ឬការប្រឡងដែលជិតផុតកំណត់ទេ'], null, '✨ <i>អបអរសាទរ! សូមបន្តការសិក្សាឲ្យល្អ</i>');

        $this->sendBotReply($botToken, $chatId, $text, ['inline_keyboard' => [[
            TelegramService::button('🗓 មើលប្រតិទិន', ['web_app' => ['url' => TelegramService::SITE . '/student/calendar']], 'primary'),
            TelegramService::button('📝 ធ្វើកិច្ចការ', ['web_app' => ['url' => TelegramService::SITE . '/student/assignments']], 'success'),
        ]]]);

        return response()->json(['ok' => true]);
    }

    private function handleAnnouncementsCommand(int|string $chatId, string $botToken)
    {
        $announcements = Announcement::latest()->take(3)->get();

        $lines = [];
        foreach ($announcements as $a) {
            if ($lines) {
                $lines[] = '';
            }
            $body = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($a->body_kh ?: $a->body_en))));
            $lines[] = '📌 <b>' . TelegramService::e($a->title_kh ?: $a->title_en) . '</b>';
            if ($body !== '') {
                $lines[] = TelegramService::e(mb_strlen($body) > 120 ? mb_substr($body, 0, 120) . '…' : $body);
            }
            $lines[] = '🗓 <i>' . ($a->created_at ? $a->created_at->format('d-M-Y') : 'Recent') . '</i>';
        }

        $text = TelegramService::card('📢 សេចក្តីជូនដំណឹងចុងក្រោយ', $lines ?: ['ℹ️ មិនទាន់មានសេចក្តីជូនដំណឹងថ្មីនៅឡើយទេ']);

        $this->sendBotReply($botToken, $chatId, $text, ['inline_keyboard' => [[
            TelegramService::button('📖 អានទាំងអស់', ['web_app' => ['url' => TelegramService::SITE . '/student/notifications?tab=announcements']], 'primary'),
            TelegramService::button('🚀 បើក E-LMS', ['url' => TelegramService::SITE], 'success'),
        ]]]);

        return response()->json(['ok' => true]);
    }

    private function handleProfileCommand(int|string $chatId, ?User $linkedUser, string $botToken)
    {
        if (!$linkedUser) {
            return $this->sendNotLinked($botToken, $chatId);
        }

        $e = fn ($value) => TelegramService::e($value);
        $roleName = match ($linkedUser->role) {
            'teacher' => '👨‍🏫 សាស្ត្រាចារ្យ (Teacher)',
            'admin' => '🛡 Administrator',
            default => '🎓 និស្សិត (Student)',
        };

        $lines = [TelegramService::line('👤', 'ឈ្មោះ', $e($linkedUser->name ?: 'N/A'))];
        if (!empty($linkedUser->name_kh)) {
            $lines[] = TelegramService::line('🇰🇭', 'ឈ្មោះខ្មែរ', $e($linkedUser->name_kh));
        }
        $lines[] = TelegramService::line('🆔', 'អត្តលេខ', '<code>' . $e($linkedUser->student_code ?? 'ID-' . $linkedUser->id) . '</code>');
        if (!empty($linkedUser->email)) {
            $lines[] = TelegramService::line('📧', 'Email', $e($linkedUser->email));
        }
        if (!empty($linkedUser->phone)) {
            $lines[] = TelegramService::line('📱', 'ទូរស័ព្ទ', '<code>' . $e($linkedUser->phone) . '</code>');
        }
        if ($linkedUser->major) {
            $lines[] = TelegramService::line('📚', 'ជំនាញ', $e($linkedUser->major->name));
            if ($linkedUser->major->department) {
                $lines[] = TelegramService::line('🏢', 'ដេប៉ាតឺម៉ង់', $e($linkedUser->major->department->name));
            }
        }
        $lines[] = TelegramService::line('🔰', 'តួនាទី', $e($roleName));
        $lines[] = TelegramService::line('⚡', 'ស្ថានភាព', $linkedUser->status === 'active' || empty($linkedUser->status) ? '🟢 សកម្ម (Active)' : '🟡 ' . $e(ucfirst($linkedUser->status)));
        $lines[] = TelegramService::line('💬', 'Chat ID', '<code>' . $e($chatId) . '</code>');

        $text = TelegramService::card('🪪 កាតគណនីឌីជីថល', $lines, null, null, '🏛 E-LMS');

        $this->sendBotReply($botToken, $chatId, $text, ['inline_keyboard' => [[
            TelegramService::button('👤 បើក Profile', ['web_app' => ['url' => TelegramService::SITE . $this->profilePath($linkedUser->role)]], 'primary'),
            TelegramService::button('📊 Dashboard', ['web_app' => ['url' => TelegramService::SITE . TelegramService::dashboardPath($linkedUser->role)]], 'success'),
        ]]]);

        return response()->json(['ok' => true]);
    }

    private function handleStartOrLinkCommand(
        int|string $chatId,
        string $rawText,
        bool $isStartCmd,
        string $senderName,
        ?string $telegramUsername,
        ?User $linkedUser,
        TelegramService $telegramService,
        string $botToken,
        bool $phoneVerified = false
    ) {
        // $phoneVerified: $rawText is the sender's own phone, shared with Telegram's contact button
        // through a verified webhook. Anything typed is only a claim.
        $deepLinkParam = null;
        if ($isStartCmd) {
            $parts = explode(' ', $rawText);
            $deepLinkParam = $parts[1] ?? null;
        } else {
            $deepLinkParam = $rawText;
        }

        // 🚀 Check if there is an explicit active QR Token to approve from deep link
        $qrTokenToApprove = null;
        if (!empty($deepLinkParam) && (str_starts_with($deepLinkParam, 'login_') || str_starts_with($deepLinkParam, 'qr_'))) {
            $qrTokenToApprove = str_replace(['login_', 'qr_'], '', $deepLinkParam);
        }

        if ($qrTokenToApprove) {
            return $this->askToConfirmSignIn($qrTokenToApprove, $chatId, $botToken);
        }

        // 🚀 Comprehensive Phone & OTP Parameter Detection
        $extractedDigits = preg_replace('/[^0-9]/', '', $rawText);
        $otpDigits = '';
        $isExplicitOtpRequest = false;

        if (!empty($deepLinkParam) && str_starts_with($deepLinkParam, 'otp_')) {
            $otpDigits = preg_replace('/[^0-9]/', '', substr($deepLinkParam, 4));
            $isExplicitOtpRequest = true;
        } elseif (!empty($deepLinkParam) && preg_match('/^[0-9+ ]{8,16}$/', trim($deepLinkParam))) {
            $otpDigits = preg_replace('/[^0-9]/', '', $deepLinkParam);
            $isExplicitOtpRequest = true;
        } elseif (strlen($extractedDigits) >= 8 && strlen($extractedDigits) <= 15) {
            $otpDigits = $extractedDigits;
            $isExplicitOtpRequest = true;
        } elseif (str_contains(strtolower($rawText), 'otp') || str_contains($rawText, 'កូដ') || str_contains(strtolower($rawText), 'code')) {
            $isExplicitOtpRequest = true;
        }

        // The code asked for this very chat: Telegram itself says who the chat belongs to.
        if ($this->webhookVerified && $otpDigits === (string) $chatId && ($code = Cache::get('otp_chat_' . $chatId))) {
            $message = $telegramService->formatOtpMessage($senderName, (string) $code, 5);
            $this->sendBotReply($botToken, $chatId, $message['text'], $message['reply_markup']);

            return response()->json(['ok' => true]);
        }

        // A phone number typed by the sender (or in an otp_<phone> deep link) is only a claim.
        // It is trusted only when Telegram verified it (shared contact) or when it is the phone of
        // the account this chat is already linked to. Otherwise nothing is linked and no OTP is
        // revealed; the sender is asked to share their own phone instead.
        // (The old "latest pending OTP from the website" fallback is gone: it handed another
        // person's OTP to whoever messaged the bot within 5 minutes.)
        $phoneFromClaim = !empty($otpDigits);
        if ($phoneFromClaim && !$phoneVerified && !($linkedUser && $this->phoneDigitsMatch($linkedUser->phone, $otpDigits))) {
            return $this->askToShareOwnPhone($chatId, $botToken);
        }

        // If no explicit phone in message, use the phone already linked to this chat
        if (empty($otpDigits)) {
            $knownPhone = Setting::get('tg_phone_' . $chatId)
                ?: $linkedUser?->phone;

            if (!empty($knownPhone)) {
                $otpDigits = preg_replace('/[^0-9]/', '', $knownPhone);
            }
        }

        // 1. Try resolving active OTP from cache across all phone representations
        $foundOtp = null;
        if (!empty($otpDigits)) {
            $clean0 = '0' . ltrim($otpDigits, '0');
            $clean855 = '855' . ltrim($otpDigits, '0');
            $foundOtp = Cache::get('otp_phone_' . $otpDigits)
                ?: Cache::get('otp_phone_' . $clean0)
                ?: Cache::get('otp_phone_' . $clean855)
                ?: Cache::get('otp_phone_' . \App\Services\PlasGateService::formatCambodianPhone($otpDigits));
        }

        // 2. Resolve user in database matching phone number
        $matchedUser = null;
        if (!empty($otpDigits)) {
            $matchedUser = SignInCodeService::accountByPhone($otpDigits);
        }

        if (!$matchedUser && $linkedUser) {
            $matchedUser = $linkedUser;
        }

        if (!$foundOtp && $matchedUser && !empty($matchedUser->otp_code) && !empty($matchedUser->otp_expires_at)) {
            try {
                if (Carbon::parse($matchedUser->otp_expires_at)->isFuture()) {
                    $foundOtp = $matchedUser->otp_code;
                }
            } catch (\Throwable $e) {}
        }

        // 3. Link this Telegram account with the phone number and user
        if (!empty($otpDigits)) {
            $localFmt = '0' . ltrim($otpDigits, '0');
            $intlFmt = '855' . ltrim($otpDigits, '0');
            try {
                Setting::set('phone_tg_' . $otpDigits, (string) $chatId);
                Setting::set('phone_tg_' . $localFmt, (string) $chatId);
                Setting::set('phone_tg_' . $intlFmt, (string) $chatId);
                Setting::set('tg_phone_' . $chatId, $localFmt);
            } catch (\Throwable $e) {}
        }

        if ($matchedUser) {
            User::where('id', '!=', $matchedUser->id)
                ->where(function ($q) use ($chatId) {
                    $q->where('telegram_id', (string) $chatId)
                      ->orWhere('telegram_chat_id', (string) $chatId);
                })
                ->update([
                    'telegram_id' => null,
                    'telegram_chat_id' => null,
                ]);

            $matchedUser->update([
                'telegram_id' => (string) $chatId,
                'telegram_chat_id' => (string) $chatId,
                'telegram_username' => $telegramUsername ?: $matchedUser->telegram_username,
            ]);
            $linkedUser = $matchedUser;
        }

        // 4. If an active OTP is found OR this was an explicit OTP request, return immediate response
        if ($foundOtp || $isExplicitOtpRequest || str_starts_with($deepLinkParam ?? '', 'otp_')) {
            $phoneDisplay = !empty($otpDigits) ? ('0' . ltrim($otpDigits, '0')) : ($matchedUser?->phone ?? 'ទូរស័ព្ទរបស់អ្នក');
            $greetingName = $matchedUser?->name_kh ?: ($matchedUser?->name ?: $senderName);

            if ($foundOtp) {
                $otpData = $telegramService->formatOtpMessage($greetingName, $foundOtp, 5);
                $otpMsg = $otpData['text'];
                $inlineKeyboard = $otpData['reply_markup'];
            } else {
                $otpMsg = TelegramService::card(
                    '🔑 មិនទាន់មានលេខកូដ OTP',
                    [
                        TelegramService::line('📱', 'លេខទូរស័ព្ទ', '<code>' . TelegramService::e($phoneDisplay) . '</code>'),
                        '⚠️ <i>មិនមានលេខកូដសកម្ម ឬកូដមុនបានផុតកំណត់</i>',
                    ],
                    'សួស្តី <b>' . TelegramService::e($greetingName) . '</b> 👋',
                    '👉 សូមចុច <b>«ផ្ញើលេខកូដ OTP»</b> នៅលើ spilms.tech ប្រព័ន្ធនឹងផ្ញើកូដមកទីនេះភ្លាមៗ!'
                );

                $inlineKeyboard = [
                    'inline_keyboard' => [[TelegramService::openSiteButton('🚀 ត្រឡប់ទៅ spilms.tech', '/login')]],
                ];
            }

            Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $otpMsg,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($inlineKeyboard)
            ]);

            return response()->json(['ok' => true]);
        }

        // No account is looked up from a /start parameter (id, student code, e-mail, phone): that
        // was only a claim and let anyone link someone else's account to their Telegram.
        if ($linkedUser && !$phoneVerified && !in_array((string) $chatId, [(string) $linkedUser->telegram_id, (string) $linkedUser->telegram_chat_id], true)
            && !($telegramUsername && $linkedUser->telegram_username === $telegramUsername)) {
            $linkedUser = null;
        }

        if (!$linkedUser) {
            $linkedUser = User::where('telegram_id', (string) $chatId)
                ->orWhere('telegram_chat_id', (string) $chatId)
                ->when(!empty($telegramUsername), function ($q) use ($telegramUsername) {
                    $q->orWhere('telegram_username', $telegramUsername);
                })
                ->with(['major.department.faculty'])
                ->first();
        }

        if ($linkedUser) {
            // Unlink any other user who was previously attached to this telegram_id
            User::where('id', '!=', $linkedUser->id)
                ->where(function ($q) use ($chatId) {
                    $q->where('telegram_id', (string) $chatId)
                      ->orWhere('telegram_chat_id', (string) $chatId);
                })
                ->update([
                    'telegram_id' => null,
                    'telegram_chat_id' => null,
                ]);

            $updateFields = [
                'telegram_id'      => (string) $chatId,
                'telegram_chat_id' => (string) $chatId,
            ];
            if ($telegramUsername) {
                $updateFields['telegram_username'] = $telegramUsername;
            }
            $linkedUser->update($updateFields);

            $phoneDigits = preg_replace('/[^0-9]/', '', $linkedUser->phone ?? '');
            $foundCode = null;
            if (!empty($phoneDigits)) {
                $foundCode = Cache::get('otp_phone_' . $phoneDigits)
                    ?: Cache::get('otp_phone_0' . ltrim($phoneDigits, '0'))
                    ?: Cache::get('otp_phone_855' . ltrim($phoneDigits, '0'))
                    ?: (strlen($phoneDigits) >= 8 ? Cache::get('otp_phone_' . substr($phoneDigits, -8)) : null);
            }
            if (!$foundCode && !empty($linkedUser->otp_code) && !empty($linkedUser->otp_expires_at)) {
                try {
                    if (Carbon::parse($linkedUser->otp_expires_at)->isFuture()) {
                        $foundCode = $linkedUser->otp_code;
                    }
                } catch (\Throwable $e) {}
            }


            if (!empty($phoneDigits)) {
                try {
                    Setting::set('phone_tg_' . $phoneDigits, (string) $chatId);
                    Setting::set('phone_tg_0' . ltrim($phoneDigits, '0'), (string) $chatId);
                    Setting::set('phone_tg_855' . ltrim($phoneDigits, '0'), (string) $chatId);
                    if (strlen($phoneDigits) >= 8) {
                        Setting::set('phone_tg_' . substr($phoneDigits, -8), (string) $chatId);
                    }
                } catch (\Throwable $e) {}
            }

            $lines = [
                TelegramService::line('👤', 'គណនី', TelegramService::e($linkedUser->name ?: 'N/A')),
                TelegramService::line('🆔', 'Chat ID', '<code>' . TelegramService::e($chatId) . '</code>'),
                TelegramService::line('🎓', 'តួនាទី', TelegramService::e(strtoupper($linkedUser->role ?: 'student'))),
            ];
            if ($foundCode) {
                $lines[] = TelegramService::line('🔐', 'លេខកូដ OTP', '<code>' . TelegramService::e($foundCode) . '</code>') . ' · <i>5 នាទី</i>';
            }

            $welcomeText = TelegramService::card(
                '✅ ភ្ជាប់គណនីរួចរាល់!',
                $lines,
                'សួស្តី <b>' . TelegramService::e($linkedUser->name_kh ?: $linkedUser->name) . "</b> 👋\nTelegram របស់អ្នកបានភ្ជាប់ជាមួយ <b>E-LMS</b> ហើយ",
                '💡 ចុច <b>«🔑 ទទួលលេខកូដ OTP»</b> ខាងក្រោម ដើម្បីទទួលលេខកូដ ៦ ខ្ទង់'
            );
        } else {
            $welcomeText = TelegramService::card(
                '👋 សូមស្វាគមន៍មកកាន់ E-LMS!',
                [TelegramService::line('🆔', 'Chat ID', '<code>' . TelegramService::e($chatId) . '</code>') . ' · <i>ចុចដើម្បី Copy</i>'],
                'សួស្តី <b>' . TelegramService::e($senderName) . '</b> 👋',
                '💡 ដើម្បីភ្ជាប់គណនី ឬទទួលលេខកូដ OTP សូមចុច <b>«📱 ចែករំលែកលេខទូរស័ព្ទ»</b> ខាងក្រោម'
            );
        }

        // A message carries either the bottom keyboard or buttons under it, never both. The bottom
        // keyboard is persistent, so it is sent once per chat; after that a linked user's welcome
        // gets the "start learning / dashboard" buttons under it instead.
        $keyboardFlag = 'tg_kb_' . $chatId;
        $keyboardSent = false;
        try {
            $keyboardSent = (bool) Setting::get($keyboardFlag);
        } catch (\Throwable $e) {}

        if ($linkedUser && $keyboardSent) {
            $dashboard = TelegramService::button('📊 Dashboard', ['web_app' => ['url' => TelegramService::SITE . TelegramService::dashboardPath($linkedUser->role)]], 'primary');
            $replyMarkup = [
                'inline_keyboard' => [
                    in_array($linkedUser->role, ['admin', 'teacher'], true)
                        ? [$dashboard]
                        : [TelegramService::button('🎓 ចូលរៀនឥឡូវ', ['web_app' => ['url' => TelegramService::SITE . '/student/my-courses']], 'success'), $dashboard],
                ],
            ];
        } else {
            $replyMarkup = $this->mainKeyboard();
            try {
                Setting::set($keyboardFlag, '1');
            } catch (\Throwable $e) {}
        }

        $this->sendBotReply($botToken, $chatId, $welcomeText, $replyMarkup);

        return response()->json(['ok' => true]);
    }

    /**
     * Approve Telegram QR Code Login Session
     */
    private function approveQrSession(string $qrToken, int|string $chatId, array $from, string $botToken): bool
    {
        // Only Telegram itself (webhook with our secret) may approve a QR login for a chat.
        if (!$this->webhookVerified) {
            return false;
        }

        $qrSession = $this->getQrSession($qrToken);
        if (!$qrSession || ($qrSession['status'] ?? '') !== 'pending') {
            return false;
        }

        $senderName = $from['first_name'] ?? 'Student';
        $telegramUsername = $from['username'] ?? null;

        $user = User::where('telegram_id', (string) $chatId)
            ->orWhere('telegram_chat_id', (string) $chatId)
            ->first();

        if (!$user && !empty($telegramUsername)) {
            $user = User::where('telegram_username', $telegramUsername)->first();
        }

        if ($user && ($why = SignInCodeService::refusal($user))) {
            $this->sendBotReply($botToken, $chatId, TelegramService::card('🚫 មិនអាចចូលបានទេ', [], TelegramService::e($why)));

            return false;
        }

        if (!$user) {
            do {
                $studentCode = 'STU' . date('y') . random_int(1000, 9999);
            } while (User::where('student_code', $studentCode)->exists());

            $user = User::create([
                'name' => $senderName ?: 'Telegram User',
                'name_kh' => $senderName ?: 'Telegram User',
                'student_code' => $studentCode,
                'study_type' => 'on_campus',
                'email_verified_at' => now(),
                'is_active' => true,
                'email' => 'tg_' . $chatId . '@spilms.tech',
                'password' => Hash::make(Str::random(32)),
                'role' => 'student',
                'telegram_id' => (string) $chatId,
                'telegram_chat_id' => (string) $chatId,
                'telegram_username' => $telegramUsername,
                'status' => 'active',
            ]);
        } else {
            $user->update([
                'telegram_id' => (string) $chatId,
                'telegram_chat_id' => (string) $chatId,
                'telegram_username' => $telegramUsername ?: $user->telegram_username,
            ]);
        }

        $this->takeTelegramPhoto($user, $chatId, $botToken);

        $qrSession['status'] = 'approved';
        $qrSession['user_id'] = $user->id;
        $qrSession['user'] = [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'avatar' => $user->avatar,
        ];
        $this->saveQrSession($qrToken, $qrSession, 15);

        $reply = $this->qrLoginSuccessMessage($user);

        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $reply['text'],
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($reply['reply_markup'])
        ]);

        return true;
    }

    /** Without a picture of their own, the person gets the one from their Telegram profile (when it is public). */
    private function takeTelegramPhoto(User $user, int|string $chatId, string $botToken): void
    {
        if ($user->avatar || !\App\Services\AvatarStore::available()) {
            return;
        }
        try {
            $ask = fn (string $method, array $with) => Http::withoutVerifying()->connectTimeout(2)->timeout(4)
                ->get("https://api.telegram.org/bot{$botToken}/{$method}", $with)->json('result');
            $sizes = $ask('getUserProfilePhotos', ['user_id' => $chatId, 'limit' => 1])['photos'][0] ?? [];
            $size = collect($sizes)->first(fn ($one) => $one['width'] >= 256) ?? end($sizes);
            $path = $size ? ($ask('getFile', ['file_id' => $size['file_id']])['file_path'] ?? null) : null;
            if (!$path) {
                return;
            }
            // The address holds the bot's key, so the picture is kept here and never linked.
            $bytes = Http::withoutVerifying()->connectTimeout(2)->timeout(5)->get("https://api.telegram.org/file/bot{$botToken}/{$path}");
            if ($bytes->successful() && ($url = \App\Services\AvatarStore::saveBytes($user, $bytes->body()))) {
                $user->update(['avatar' => $url]);
            }
        } catch (\Throwable $e) {
            Log::info('Telegram profile photo not taken: ' . get_class($e));
        }
    }

    /**
     * Start in the bot only asks. The person sees which computer wants to sign in and presses the button;
     * otherwise a link sent by somebody else would sign that person's browser in with one tap.
     */
    private function askToConfirmSignIn(string $token, int|string $chatId, string $botToken): \Illuminate\Http\JsonResponse
    {
        $session = $this->getQrSession($token);
        $e = fn ($value) => TelegramService::e($value);

        if (!$this->webhookVerified) {
            $this->sendBotReply($botToken, $chatId, TelegramService::card('⏳ សូមចុច Start ម្តងទៀត', [], 'ការតភ្ជាប់ទើបតែត្រូវបានធ្វើឲ្យថ្មី។ សូមត្រឡប់ទៅ spilms.tech រួចចុច «បើក Telegram» ម្តងទៀត។'));
        } elseif (!$session || ($session['status'] ?? '') !== 'pending') {
            $this->sendBotReply($botToken, $chatId, TelegramService::card('⌛ តំណនេះផុតកំណត់ហើយ', [], 'សូមត្រឡប់ទៅ spilms.tech រួចចុច «បន្តតាមរយៈ Telegram» ម្តងទៀត។'));
        } else {
            $text = TelegramService::card('🔐 តើអ្នកកំពុងចូល E-LMS មែនទេ?', [
                TelegramService::line('💻', 'ឧបករណ៍', $e(($session['device'] ?? '') . ' · ' . ($session['browser'] ?? ''))),
                TelegramService::line('🌐', 'IP', '<code>' . $e($session['ip'] ?? '') . '</code>'),
            ], null, '⚠️ <i>បើអ្នកមិនបានបើកទំព័រចូលដោយខ្លួនឯងទេ សូមកុំចុច។</i>');
            $this->sendBotReply($botToken, $chatId, $text, ['inline_keyboard' => [[
                TelegramService::button('✅ បាទ/ចាស ចូល', ['callback_data' => 'approve_qr_' . $token], 'success'),
            ]]]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Telegram sends our secret with every message only when the address was registered with it. When
     * it does not, the address is registered again (at most once an hour) and the next message counts.
     */
    private function registerWebhookAgain(TelegramService $telegramService): void
    {
        if (app()->isProduction() && Cache::add('tg_webhook_registered_again', true, 3600)) {
            $this->afterResponse(fn () => $telegramService->setupWebhook(TelegramService::SITE . '/api/telegram/webhook', null, false));
        }
    }

    /**
     * "QR login succeeded" message sent to the phone after a QR login is approved.
     */
    private function qrLoginSuccessMessage(User $user): array
    {
        $text = TelegramService::card(
            '✅ Login តាម Telegram ជោគជ័យ!',
            [
                TelegramService::line('👤', 'គណនី', TelegramService::e($user->name ?: 'User')),
                TelegramService::line('🎓', 'តួនាទី', TelegramService::e(strtoupper($user->role ?: 'student'))),
                TelegramService::line('⏰', 'ម៉ោង', now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A')),
            ],
            'សួស្តី <b>' . TelegramService::e($user->name_kh ?: $user->name) . "</b> 👋\nកុំព្យូទ័ររបស់អ្នកបានចូល <b>spilms.tech</b> រួចរាល់ហើយ",
            '👉 <i>សូមមើលទៅអេក្រង់កុំព្យូទ័រ ដើម្បីបន្តការសិក្សា!</i>'
        );

        return [
            'text' => $text,
            'reply_markup' => [
                'inline_keyboard' => [[
                    TelegramService::button('🚀 បើក Dashboard', ['web_app' => ['url' => TelegramService::SITE . TelegramService::dashboardPath($user->role)]], 'success'),
                ]],
            ],
        ];
    }

    /**
     * @param string|null $userAgent
     * @return string
     */
    private function getBrowserName(?string $userAgent = null): string
    {
        $agent = $userAgent ?? '';
        if (str_contains($agent, 'Chrome'))
            return 'Chrome';
        if (str_contains($agent, 'Firefox'))
            return 'Firefox';
        if (str_contains($agent, 'Safari'))
            return 'Safari';
        if (str_contains($agent, 'Edge'))
            return 'Edge';
        return 'Unknown';
    }

    /**
     * Display Telegram Confirmation Bottom Sheet (Option 1)
     */
    public function showConfirmSheet(Request $request)
    {
        $token = trim($request->query('token', ''));
        $session = $this->getQrSession($token);

        $device = $session['device'] ?? 'Windows';
        $browser = $session['browser'] ?? 'Chrome 152';
        $ip = $session['ip'] ?? ($request->ip() ?: '36.37.147.32');
        $location = $session['location'] ?? 'Cambodia';

        // Only the account signed in on this phone's browser is shown (never other users' data).
        $currentUser = Auth::user();
        $availableAccounts = $currentUser ? [[
            'id' => $currentUser->id,
            'name' => $currentUser->name,
            'email' => $currentUser->email,
            'student_code' => $currentUser->student_code,
            'phone' => $currentUser->phone,
            'avatar' => $currentUser->avatar ?: $currentUser->telegram_photo_url,
            'role' => $currentUser->role,
        ]] : [];

        return view('auth.telegram-confirm-sheet', [
            'token' => $token,
            'device' => $device,
            'browser' => $browser,
            'ip' => $ip,
            'location' => $location,
            'session' => $session,
            'currentUser' => $currentUser ? [
                'id' => $currentUser->id,
                'name' => $currentUser->name,
                'email' => $currentUser->email,
                'student_code' => $currentUser->student_code,
                'phone' => $currentUser->phone,
                'avatar' => $currentUser->avatar ?: $currentUser->telegram_photo_url,
                'role' => $currentUser->role,
            ] : null,
            'availableAccounts' => $availableAccounts,
            'botUsername' => config('services.telegram.bot_username') ?: 'elms_verification_bot',
        ]);
    }

    /**
     * Quick account lookup for Switch Account modal
     */
    public function lookupAccount(Request $request)
    {
        // Disabled: it returned the name, e-mail, phone and student code of any account for a
        // typed identifier, and a chosen account could then be approved without proof. The QR
        // login is now confirmed in Telegram (or by the account signed in on this phone).
        return response()->json([
            'success' => false,
            'message' => 'ដើម្បីសុវត្ថិភាព សូមចុច «Log In» ហើយបញ្ជាក់ការចូលនៅក្នុង Telegram។',
        ], 403);
    }

    /**
     * Submit confirmation from the Telegram Confirm Sheet (Option 1)
     */
    public function submitConfirmSheet(Request $request, TelegramService $telegramService)
    {
        $token = trim($request->input('token', ''));
        $session = $this->getQrSession($token);

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code ផុតកំណត់ ឬមិនត្រឹមត្រូវ សូម Refresh ទំព័រ Login ម្តងទៀត',
            ], 410);
        }

        if (($session['status'] ?? '') !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'QR Code នេះត្រូវបានប្រើរួចហើយ សូម Refresh ទំព័រ Login ម្តងទៀត',
            ], 409);
        }

        // Approval needs proof of who is approving: Telegram-signed WebApp data, or the account
        // signed in on this phone's browser (this route is CSRF-protected). A user id, student
        // code, phone, e-mail or unsigned "user" object sent by the page is not proof and is ignored.

        // 1. Telegram WebApp initData (signed by Telegram for our bot)
        $initData = $request->input('init_data');
        $botToken = $telegramService->getBotToken();
        $tgUser = null;

        if (!empty($initData) && is_string($initData) && !empty($botToken)) {
            $parsed = $this->validateTelegramWebAppData($initData, $botToken);
            if ($parsed && !empty($parsed['id'])) {
                $tgUser = $parsed;
            }
        }

        // 2. Account signed in on this browser
        if (!$tgUser && Auth::check()) {
            $authUser = Auth::user();
            $session['status'] = 'approved';
            $session['user_id'] = $authUser->id;
            $session['user'] = [
                'id' => $authUser->id,
                'name' => $authUser->name,
                'role' => $authUser->role,
                'avatar' => $authUser->avatar,
            ];
            $this->saveQrSession($token, $session, 15);

            return response()->json([
                'success' => true,
                'message' => 'Login ជោគជ័យ! កុំព្យូទ័ររបស់អ្នកបានចូលប្រព័ន្ធរួចរាល់។',
            ]);
        }

        // 3. Otherwise confirm in the Telegram app (the bot approves it through the verified webhook)
        if (!$tgUser || empty($tgUser['id'])) {
            $botUsername = config('services.telegram.bot_username') ?: 'elms_verification_bot';
            return response()->json([
                'success' => false,
                'open_telegram' => true,
                'telegram_url' => "https://t.me/{$botUsername}?start=login_{$token}",
                'tg_deep_link' => "tg://resolve?domain={$botUsername}&start=login_{$token}",
                'message' => 'សូមបើក Telegram App ដើម្បីបញ្ជាក់ការចូលប្រើប្រាស់។',
            ]);
        }

        $telegramId = (string) $tgUser['id'];
        $telegramUsername = $tgUser['username'] ?? null;
        $firstName = $tgUser['first_name'] ?? 'Telegram';
        $lastName = $tgUser['last_name'] ?? '';
        $fullName = trim($firstName . ' ' . $lastName) ?: 'Telegram User';
        $photoUrl = $tgUser['photo_url'] ?? null;

        $user = User::where('telegram_id', $telegramId)->first();
        if (!$user && $telegramUsername) {
            $user = User::where('telegram_username', $telegramUsername)
                ->orWhere('email', "{$telegramUsername}@telegram.spi-elms.edu.kh")
                ->first();
        }

        if ($user) {
            $updateData = [
                'telegram_id' => $telegramId,
                'telegram_chat_id' => $telegramId,
            ];
            if ($telegramUsername) {
                $updateData['telegram_username'] = $telegramUsername;
            }
            if ($photoUrl) {
                $updateData['telegram_photo_url'] = $photoUrl;
                if (empty($user->avatar)) {
                    $updateData['avatar'] = $photoUrl;
                }
            }
            $user->update($updateData);
        } else {
            $email = $telegramUsername
                ? "{$telegramUsername}@telegram.spi-elms.edu.kh"
                : "tg_{$telegramId}@telegram.spi-elms.edu.kh";

            $counter = 1;
            $baseEmail = $email;
            while (User::where('email', $email)->exists()) {
                $email = str_replace('@', "_{$counter}@", $baseEmail);
                $counter++;
            }

            $studentCode = 'STU' . date('y') . rand(1000, 9999);
            while (User::where('student_code', $studentCode)->exists()) {
                $studentCode = 'STU' . date('y') . rand(1000, 9999);
            }

            $user = User::create([
                'name' => $fullName,
                'name_kh' => $fullName,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => 'student',
                'student_code' => $studentCode,
                'study_type' => 'on_campus',
                'telegram_id' => $telegramId,
                'telegram_chat_id' => $telegramId,
                'telegram_username' => $telegramUsername,
                'telegram_photo_url' => $photoUrl,
                'avatar' => $photoUrl,
                'email_verified_at' => now(),
            ]);
        }

        // Approve QR session in Cache and DB Setting so computer logs in instantly
        $session['status'] = 'approved';
        $session['user_id'] = $user->id;
        $session['user'] = [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'avatar' => $user->avatar,
        ];
        $this->saveQrSession($token, $session, 15);

        // Send Telegram confirmation notification (after the response, so the phone does not wait for it)
        if (!empty($botToken)) {
            $reply = $this->qrLoginSuccessMessage($user);

            $this->afterResponse(function () use ($botToken, $telegramId, $reply) {
                try {
                    Http::withoutVerifying()->timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                        'chat_id' => $telegramId,
                        'text' => $reply['text'],
                        'parse_mode' => 'HTML',
                        'reply_markup' => $reply['reply_markup'],
                    ]);
                } catch (\Throwable $e) {
                    Log::warning("Could not send Telegram confirmation msg: " . $e->getMessage());
                }
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Login ជោគជ័យ!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
        ]);
    }

    /**
     * Validate Telegram WebApp initData HMAC
     */
    private function validateTelegramWebAppData(string $initData, string $botToken): ?array
    {
        parse_str($initData, $data);
        if (empty($data['hash'])) {
            return null;
        }

        $hash = $data['hash'];
        unset($data['hash']);

        ksort($data);
        $dataCheckArr = [];
        foreach ($data as $key => $val) {
            $dataCheckArr[] = "{$key}={$val}";
        }
        $dataCheckString = implode("\n", $dataCheckArr);

        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $computedHash = hash_hmac('sha256', $dataCheckString, $secretKey);

        if (is_string($hash) && hash_equals($computedHash, $hash)) {
            // Signed data older than a day (or from the future) is not accepted.
            $authDate = (int) ($data['auth_date'] ?? 0);
            if ($authDate <= 0 || (time() - $authDate) > 86400 || $authDate > time() + 300) {
                return null;
            }
            if (!empty($data['user']) && is_string($data['user'])) {
                $user = json_decode($data['user'], true);
                return is_array($user) ? $user : null;
            }
            return $data;
        }

        return null;
    }
}
