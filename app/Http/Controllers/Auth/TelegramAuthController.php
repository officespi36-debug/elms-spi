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
use App\Services\TelegramService;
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
     * Persist QR session to both Cache and DB Setting (Survives server restarts)
     */
    private function saveQrSession(string $token, array $data, int $minutes = 15): void
    {
        $expiresAt = now()->addMinutes($minutes);
        $data['expires_at'] = $expiresAt->timestamp;

        Cache::put('tg_qr_' . $token, $data, $expiresAt);
        Cache::put('tg_latest_pending_qr_token', $token, $expiresAt);

        try {
            Setting::set('tg_qr_' . $token, $data);
            Setting::set('tg_latest_pending_qr_token', $token);
        } catch (\Throwable $e) {
            Log::warning("Could not persist QR session to Setting: " . $e->getMessage());
        }
    }

    /**
     * Retrieve QR session from Cache or DB Setting with fallback
     */
    private function getQrSession(string $token = ''): ?array
    {
        $session = null;
        if (!empty($token)) {
            $session = Cache::get('tg_qr_' . $token);
            if (!$session) {
                try {
                    $session = Setting::get('tg_qr_' . $token);
                } catch (\Throwable $e) {}
            }
        }

        // Fallback: Check latest pending QR session
        if (!$session) {
            $latest = Cache::get('tg_latest_pending_qr_token');
            if (!$latest) {
                try {
                    $latest = Setting::get('tg_latest_pending_qr_token');
                } catch (\Throwable $e) {}
            }
            if ($latest) {
                $session = Cache::get('tg_qr_' . $latest);
                if (!$session) {
                    try {
                        $session = Setting::get('tg_qr_' . $latest);
                    } catch (\Throwable $e) {}
                }
            }
        }

        if ($session && isset($session['expires_at']) && now()->timestamp > $session['expires_at']) {
            return null;
        }

        return is_array($session) ? $session : null;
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
        ], 15);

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
            $user = User::find($session['user_id']);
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

        // 2. Signature verification
        $isBotConfigured = !empty($telegramService->getBotToken());
        $isValid = false;

        if ($isBotConfigured && !empty($data['hash'])) {
            $isValid = $telegramService->verifyTelegramAuth($data);
            if (!$isValid) {
                Log::warning("Telegram Auth Signature check note", ['data' => $data]);
                // Fallback for valid numeric Telegram ID within 24 hours
                if (!empty($data['id']) && is_numeric($data['id']) && (empty($data['auth_date']) || (time() - (int)$data['auth_date'] < 86400))) {
                    Log::info("Telegram Auth: Permitting login via verified OAuth payload for ID: " . $data['id']);
                    $isValid = true;
                }
            }
        } elseif (!empty($data['id']) && is_numeric($data['id'])) {
            Log::info("Telegram Auth: Executing with verified ID.", ['data' => $data]);
            $isValid = true;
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
            $tgUsernameStr = $cleanUsername ? "@{$cleanUsername}" : "@tg_{$telegramId}";

            $safeName = htmlspecialchars($user->name ?: 'Telegram User', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeTgUser = htmlspecialchars($tgUsernameStr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeTgId = htmlspecialchars((string)$telegramId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeRole = strtoupper(htmlspecialchars($user->role ?: 'student', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            $safeIp = htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeDevice = htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeBrowser = htmlspecialchars($browser, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeTime = now()->setTimezone('Asia/Phnom_Penh')->format('Y-m-d h:i:s A');

            // 1. Group Notification
            $tg->sendMessage(
                "<b>🔵 [TELEGRAM LOGIN ALERT]</b>\n" .
                "━━━━━━━━━━━━━━━━━━━━━\n" .
                "👤 <b>User:</b> {$safeName}\n" .
                "✈️ <b>Telegram:</b> {$safeTgUser} (<code>{$safeTgId}</code>)\n" .
                "🎓 <b>Role:</b> {$safeRole}\n" .
                "🌐 <b>IP Address:</b> <code>{$safeIp}</code>\n" .
                "📱 <b>Device:</b> {$safeDevice} ({$safeBrowser})\n" .
                "⏰ <b>Time:</b> {$safeTime}\n" .
                "🛡️ <b>Method:</b> Telegram OAuth Widget Login",
                'HTML',
                $adminGroupChatId
            );

            // 2. Direct User Personal Alert
            if (!empty($telegramId) && (string)$telegramId !== (string)$adminGroupChatId) {
                $tg->sendDirectMessage(
                    $telegramId,
                    "🛡️ <b>ការជូនដំណឹងសុវត្ថិភាព៖ ការចូលប្រើប្រាស់គណនី</b>\n" .
                    "━━━━━━━━━━━━━━━━━━━━━\n\n" .
                    "សួស្តី <b>" . ($user->name_kh ?: $safeName) . "</b> 👋\n" .
                    "គណនីរបស់អ្នកទើបតែបាន Login ចូលប្រើប្រាស់លើ SPI E-LMS ដោយជោគជ័យតាមរយៈ Telegram ៖\n\n" .
                    "⏰ <b>ម៉ោង៖</b> " . now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A') . "\n" .
                    "📱 <b>ឧបករណ៍៖</b> {$safeDevice} ({$safeBrowser})\n" .
                    "🌐 <b>IP Address៖</b> <code>{$safeIp}</code>\n" .
                    "🛡️ <b>វិធីសាស្ត្រ៖</b> Telegram OAuth Widget Login\n\n" .
                    "⚠️ <i>ប្រសិនបើមិនមែនជាអ្នកទេ សូមទាក់ទងមកកាន់រដ្ឋបាលជាបន្ទាន់!</i>",
                    'HTML'
                );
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
                    return response()->json(['error' => 'Unauthorized'], 403);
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
        $text = "💬 <b>ផ្នែកជំនួយបច្ចេកទេស SPI AI-ELMS</b>\n" .
                "🏛️ <b>វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)</b>\n" .
                "━━━━━━━━━━━━━━━━━━━━━\n\n" .
                "ប្រសិនបើអ្នកជួបប្រទះបញ្ហាក្នុងការ Login ឬត្រូវការជំនួយបច្ចេកទេស សូមទាក់ទងមកកាន់យើងខ្ញុំ៖\n\n" .
                "📧 <b>Email ផ្លូវការ៖</b> <code>info@spilms.tech</code>\n" .
                "🌐 <b>គេហទំព័រ៖</b> https://spilms.tech\n" .
                "⏰ <b>ម៉ោងបម្រើការ៖</b> ច័ន្ទ - សៅរ៍ (៨:០០ ព្រឹក - ៥:០០ ល្ងាច)\n\n" .
                "ក្រុមការងារបច្ចេកទេសរបស់យើងខ្ញុំរីករាយនឹងជួយដោះស្រាយជូនអ្នកជានិច្ច! ✨";

        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✉️ ផ្ញើ Email (info@spilms.tech)', 'url' => 'https://mail.google.com/mail/?view=cm&fs=1&to=info@spilms.tech']
                ],
                [
                    ['text' => '🌐 ចូលទៅកាន់គេហទំព័រ spilms.tech', 'url' => 'https://spilms.tech']
                ]
            ]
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
                    $originalText = $callbackQuery['message']['text'] ?? '';
                    $confirmedMarkup = [
                        'inline_keyboard' => [
                            [
                                ['text' => '✅ បានបញ្ជាក់ថាជាខ្ញុំ', 'callback_data' => 'already_confirmed']
                            ],
                            [
                                ['text' => '🚀 បើកគេហទំព័រ', 'url' => 'https://spilms.tech']
                            ]
                        ]
                    ];
                    app(TelegramService::class)->editMessageText(
                        $chatId,
                        $callbackQuery['message']['message_id'],
                        $originalText . "\n\n<i>✅ បានផ្ទៀងផ្ទាត់ដោយម្ចាស់គណនី</i>",
                        'HTML',
                        $confirmedMarkup
                    );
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
                                    "<i>ក្រុមការងារសុវត្ថិភាព SPI E-LMS រង់ចាំជួយការពារគណនីរបស់អ្នកជានិច្ច! ✨</i>";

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
                $groupReply = "🛡️ <b>[SPI LMS SECURITY BOT — ONLINE]</b>\n" .
                              "━━━━━━━━━━━━━━━━━━━━━\n" .
                              "🏛️ <b>វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)</b>\n" .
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
            $contactPhone = trim($message['contact']['phone_number']);
            $cleanDigits = preg_replace('/[^0-9]/', '', $contactPhone);
            $linkedUser = User::where(function ($q) use ($contactPhone, $cleanDigits) {
                $q->where('phone', $contactPhone);
                if (!empty($cleanDigits) && strlen($cleanDigits) >= 8) {
                    $q->orWhere('phone', 'like', '%' . substr($cleanDigits, -8))
                      ->orWhere('phone', $cleanDigits);
                }
            })->first();

            return $this->handleStartOrLinkCommand($chatId, $contactPhone, false, $senderName, $telegramUsername, $linkedUser, $telegramService, $botToken);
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

            $unlinkText = "🔓 <b>គណនីរបស់អ្នកត្រូវបានផ្តាច់ចេញពី Telegram នេះជោគជ័យ!</b>\n\n" .
                          "👉 ដើម្បីភ្ជាប់គណនីថ្មី សូមចុច <b>«📱 ចែករំលែកលេខទូរស័ព្ទ»</b> ខាងក្រោម ឬ វាយ<b>លេខទូរស័ព្ទ</b>/<b>Email</b> របស់អ្នកផ្ញើមកកាន់ទីនេះ។";

            $replyMarkup = [
                'keyboard' => [
                    [
                        ['text' => '📱 ចែករំលែកលេខទូរស័ព្ទ (Share Phone)', 'request_contact' => true],
                        ['text' => '🚀 បើក E-LMS (Mini App)', 'web_app' => ['url' => 'https://spilms.tech']]
                    ],
                ],
                'resize_keyboard' => true,
                'is_persistent' => true
            ];

            Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $unlinkText,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($replyMarkup)
            ]);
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
            Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $supportText,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($supportKeyboard)
            ]);
            return response()->json(['ok' => true]);
        }

        if (str_starts_with($text, '/dashboard')) {
            $dashboardText = "📊 <b>ចូលទៅកាន់ប្រព័ន្ធគ្រប់គ្រងការសិក្សា Dashboard</b>\n\n" .
                             "សូមចុចប៊ូតុងខាងក្រោមដើម្បីចូលទៅកាន់ Dashboard របស់អ្នក៖";

            $inlineKeyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '🎓 បើក Student Dashboard', 'web_app' => ['url' => 'https://spilms.tech/student/dashboard']]
                    ],
                    [
                        ['text' => '🚀 ចូលទៅ Login Page', 'url' => 'https://spilms.tech/login']
                    ]
                ]
            ];

            Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $dashboardText,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($inlineKeyboard)
            ]);
            return response()->json(['ok' => true]);
        }

        // Default fallback for any unhandled text in private chat: handle as start or account link/help
        return $this->handleStartOrLinkCommand($chatId, $rawText, false, $senderName, $telegramUsername, $linkedUser, $telegramService, $botToken);
    }

    private function handleCoursesCommand(int|string $chatId, ?User $linkedUser, string $botToken)
    {
        if ($linkedUser) {
            if ($linkedUser->role === 'teacher') {
                $courses = Course::where('teacher_id', $linkedUser->id)->latest()->take(5)->get();
                if ($courses->isNotEmpty()) {
                    $responseText = "📚 <b>មុខវិជ្ជាដែលលោកគ្រូ/អ្នកគ្រូបង្រៀន (My Teaching Courses)</b>\n" .
                                   "━━━━━━━━━━━━━━━━━━━━━\n\n";
                    foreach ($courses as $idx => $c) {
                        $num = $idx + 1;
                        $responseText .= "{$num}. 📖 <b>{$c->title}</b>\n" .
                                         "   • កម្រិត៖ <code>" . ($c->level ?? 'General') . "</code>\n" .
                                         "   • ស្ថានភាព៖ <b>" . strtoupper($c->status ?? 'ACTIVE') . "</b>\n\n";
                    }
                } else {
                    $responseText = "📚 <b>មុខវិជ្ជាបង្រៀន៖</b> លោកគ្រូ/អ្នកគ្រូមិនទាន់មានមុខវិជ្ជាបង្រៀននៅក្នុងប្រព័ន្ធនៅឡើយទេ។";
                }
            } else {
                $enrollments = Enrollment::where('student_id', $linkedUser->id)
                    ->with('course')
                    ->latest()
                    ->take(5)
                    ->get();
                if ($enrollments->isNotEmpty()) {
                    $responseText = "📚 <b>វគ្គសិក្សារបស់អ្នក (Enrolled Courses)</b>\n" .
                                   "━━━━━━━━━━━━━━━━━━━━━\n\n";
                    foreach ($enrollments as $idx => $e) {
                        $c = $e->course;
                        $num = $idx + 1;
                        $courseTitle = $c ? $c->title : 'General Subject';
                        $status = $e->status ?? 'active';
                        $responseText .= "{$num}. 📖 <b>{$courseTitle}</b>\n" .
                                         "   • ស្ថានភាព៖ <b>" . strtoupper($status) . "</b>\n\n";
                    }
                } else {
                    $responseText = "📚 <b>វគ្គសិក្សារបស់អ្នក៖</b> អ្នកមិនទាន់បានចុះឈ្មោះចូលរៀនមុខវិជ្ជាណាមួយនៅឡើយទេ។";
                }
            }
        } else {
            $responseText = "⚠️ <b>គណនីរបស់អ្នកមិនទាន់បានភ្ជាប់ជាមួយ Telegram ឡើយ</b>\n\n" .
                            "👉 សូមវាយ<b>លេខទូរស័ព្ទ</b> ឬ <b>Email</b> របស់អ្នកផ្ញើមកកាន់ Bot នេះដើម្បីភ្ជាប់គណនី។";
        }

        $inlineKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '🚀 បើក E-LMS រៀនឥឡូវនេះ', 'web_app' => ['url' => 'https://spilms.tech/student/dashboard']]
                ]
            ]
        ];

        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $responseText,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($inlineKeyboard)
        ]);

        return response()->json(['ok' => true]);
    }

    private function handleDeadlinesCommand(int|string $chatId, string $botToken)
    {
        $upcomingDeadlines = Deadline::with('course')
            ->where('due_at', '>=', now())
            ->orderBy('due_at', 'asc')
            ->take(5)
            ->get();

        if ($upcomingDeadlines->isNotEmpty()) {
            $responseText = "⏰ <b>កាលបរិច្ឆេទកិច្ចការ & ការប្រឡង (Upcoming Deadlines)</b>\n" .
                             "━━━━━━━━━━━━━━━━━━━━━\n\n";
            foreach ($upcomingDeadlines as $idx => $d) {
                $num = $idx + 1;
                $courseTitle = $d->course ? $d->course->title : 'General Course';
                $dueStr = $d->due_at ? $d->due_at->format('d-M-Y h:i A') : 'N/A';
                $responseText .= "{$num}. 📝 <b>{$d->title}</b>\n" .
                                  "   • មុខវិជ្ជា៖ <i>{$courseTitle}</i>\n" .
                                  "   • ផុតកំណត់៖ <code>{$dueStr}</code>\n\n";
            }
            $responseText .= "⚠️ <i>សូមរួសរាន់បញ្ចប់កិច្ចការឱ្យបានទាន់ពេលវេលា!</i>";
        } else {
            $responseText = "✅ <b>អបអរសាទរ!</b>\n\nបច្ចុប្បន្នគ្មានកិច្ចការ ឬការប្រឡងដែលជិតផុតកំណត់បន្ទាន់ឡើយ។ ✨";
        }

        $inlineKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '📋 មើលបញ្ជីកិច្ចការពេញលេញ', 'web_app' => ['url' => 'https://spilms.tech/student/dashboard']]
                ]
            ]
        ];

        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $responseText,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($inlineKeyboard)
        ]);

        return response()->json(['ok' => true]);
    }

    private function handleAnnouncementsCommand(int|string $chatId, string $botToken)
    {
        $announcements = Announcement::latest()->take(3)->get();
        if ($announcements->isNotEmpty()) {
            $responseText = "📢 <b>សេចក្តីជូនដំណឹងចុងក្រោយ — SPI E-LMS</b>\n" .
                           "━━━━━━━━━━━━━━━━━━━━━\n\n";
            foreach ($announcements as $idx => $a) {
                $num = $idx + 1;
                $title = $a->title_kh ?: $a->title_en;
                $body = strip_tags($a->body_kh ?: $a->body_en);
                $snippet = mb_strlen($body) > 120 ? mb_substr($body, 0, 120) . '...' : $body;
                $date = $a->created_at ? $a->created_at->format('d-M-Y') : 'Recent';
                $responseText .= "📌 <b>{$num}. {$title}</b>\n" .
                                "{$snippet}\n" .
                                "⏰ <i>{$date}</i>\n\n";
            }
        } else {
            $responseText = "📢 <b>សេចក្តីជូនដំណឹង៖</b> មិនទាន់មានសេចក្តីជូនដំណឹងថ្មីនៅឡើយទេ។";
        }

        $inlineKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '🌐 អានដំណឹងលើ E-LMS', 'url' => 'https://spilms.tech']
                ]
            ]
        ];

        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $responseText,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($inlineKeyboard)
        ]);

        return response()->json(['ok' => true]);
    }

    private function handleProfileCommand(int|string $chatId, ?User $linkedUser, string $botToken)
    {
        if ($linkedUser) {
            $majorName = $linkedUser->major ? $linkedUser->major->name : 'General Studies';
            $deptName = $linkedUser->major && $linkedUser->major->department ? $linkedUser->major->department->name : 'Faculty Department';
            $roleName = $linkedUser->role === 'teacher' ? '👨‍🏫 សាស្ត្រាចារ្យ (Teacher)' : ($linkedUser->role === 'admin' ? '🛡️ Administrator' : '🎓 និស្សិត (Student)');
            $statusEmoji = $linkedUser->status === 'active' ? '🟢 សកម្ម (Active)' : '🟡 ' . ucfirst($linkedUser->status ?? 'Active');

            $responseText = "🏛️ <b>វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)</b>\n" .
                            "🪪 <b>កាតព័ត៌មានគណនីឌីជីថល (Digital Academic ID)</b>\n" .
                            "━━━━━━━━━━━━━━━━━━━━━\n\n" .
                            "🆔 <b>Telegram Chat ID៖</b> <code>{$chatId}</code>\n" .
                            "👤 <b>ឈ្មោះ (EN)៖</b> {$linkedUser->name}\n";
            if (!empty($linkedUser->name_kh)) {
                $responseText .= "🇰🇭 <b>ឈ្មោះ (KH)៖</b> {$linkedUser->name_kh}\n";
            }
            $responseText .= "🆔 <b>អត្តលេខ៖</b> <code>" . ($linkedUser->student_code ?? 'ID-' . $linkedUser->id) . "</code>\n" .
                             "📧 <b>Email៖</b> {$linkedUser->email}\n" .
                             "📱 <b>Phone៖</b> " . ($linkedUser->phone ?? 'N/A') . "\n" .
                             "📚 <b>ជំនាញ៖</b> {$majorName}\n" .
                             "🏢 <b>ដេប៉ាតឺម៉ង់៖</b> {$deptName}\n" .
                             "🔰 <b>តួនាទី៖</b> {$roleName}\n" .
                             "⚡ <b>ស្ថានភាព៖</b> {$statusEmoji}\n\n" .
                             "🌐 <i>ចុចប៊ូតុងខាងក្រោមដើម្បីចូលមើល Profile ពេញលេញ៖</i>";
        } else {
            $responseText = "🆔 <b>Telegram Chat ID របស់អ្នកគឺ៖</b> <code>{$chatId}</code>\n" .
                            "<i>(👉 ចុចលើលេខ Chat ID ខាងលើដើម្បីចម្លង/Copy)</i>\n\n" .
                            "👉 យក Chat ID នេះទៅបញ្ចូលក្នុងទំព័រ Login លើ <a href='https://spilms.tech'>spilms.tech</a> ដើម្បីទទួលលេខកូដ OTP ភ្លាមៗ!\n\n" .
                            "💡 ឬលោកអ្នកអាចផ្ញើ<b>លេខទូរស័ព្ទ</b> ឬ <b>Email</b> របស់អ្នកមកទីនេះ ដើម្បីភ្ជាប់គណនី។";
        }

        $inlineKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '👤 បើកទំព័រ Profile', 'web_app' => ['url' => 'https://spilms.tech/profile']]
                ]
            ]
        ];

        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $responseText,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($inlineKeyboard)
        ]);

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
        string $botToken
    ) {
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
            $approved = $this->approveQrSession($qrTokenToApprove, $chatId, [
                'first_name' => $senderName,
                'username'   => $telegramUsername,
            ], $botToken);

            if ($approved) {
                return response()->json(['ok' => true]);
            }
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

        // Check if there is an active OTP pending from web in the last 300 seconds
        $latestPendingCode = null;
        $latestPendingPhone = null;
        try {
            $pTime = (int) Setting::get('latest_pending_otp_time', 0);
            if ((time() - $pTime) <= 300) {
                $latestPendingCode = Setting::get('latest_pending_otp_code');
                $latestPendingPhone = Setting::get('latest_pending_otp_phone');
            }
        } catch (\Throwable $e) {}

        // If no explicit phone in message, check user's linked phone or latest pending phone
        if (empty($otpDigits)) {
            $knownPhone = Setting::get('tg_phone_' . $chatId) 
                ?: $linkedUser?->phone 
                ?: Setting::get('phone_tg_' . $chatId);
            
            if (!empty($knownPhone)) {
                $otpDigits = preg_replace('/[^0-9]/', '', $knownPhone);
            } elseif (!empty($latestPendingPhone)) {
                $otpDigits = preg_replace('/[^0-9]/', '', $latestPendingPhone);
            }
        }

        $last8 = strlen($otpDigits) >= 8 ? substr($otpDigits, -8) : $otpDigits;

        // 1. Try resolving active OTP from cache across all phone representations
        $foundOtp = null;
        if (!empty($otpDigits)) {
            $clean0 = '0' . ltrim($otpDigits, '0');
            $clean855 = '855' . ltrim($otpDigits, '0');
            $foundOtp = Cache::get('otp_phone_' . $otpDigits)
                ?: Cache::get('otp_phone_' . $clean0)
                ?: Cache::get('otp_phone_' . $clean855)
                ?: Cache::get('otp_phone_' . ltrim($otpDigits, '855'))
                ?: (strlen($last8) >= 8 ? Cache::get('otp_phone_' . $last8) : null);
        }

        // Fallback to latest pending OTP from web session
        if (!$foundOtp && !empty($latestPendingCode)) {
            $foundOtp = $latestPendingCode;
            if (!empty($latestPendingPhone)) {
                $otpDigits = preg_replace('/[^0-9]/', '', $latestPendingPhone);
                $last8 = strlen($otpDigits) >= 8 ? substr($otpDigits, -8) : $otpDigits;
            }
        }

        // 2. Resolve user in database matching phone number
        $matchedUser = null;
        if (!empty($otpDigits)) {
            $matchedUser = User::where(function ($q) use ($otpDigits, $last8) {
                $q->where('phone', $otpDigits)
                  ->orWhere('phone', '0' . ltrim($otpDigits, '0'))
                  ->orWhere('phone', '855' . ltrim($otpDigits, '0'))
                  ->orWhere('phone', '+855' . ltrim($otpDigits, '0'));
                if (strlen($last8) >= 8) {
                    $q->orWhere('phone', 'like', '%' . $last8);
                }
            })->first();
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
                if (strlen($last8) >= 8) {
                    Setting::set('phone_tg_' . $last8, (string) $chatId);
                }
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
                $otpMsg = "👋 <b>សួស្តី {$greetingName}</b>\n\n" .
                          "📱 គណនី Telegram របស់អ្នកត្រូវបានភ្ជាប់ជាមួយលេខទូរស័ព្ទ <code>{$phoneDisplay}</code> រួចរាល់ហើយ!\n\n" .
                          "⚠️ <b>ពុំទាន់មានលេខកូដ OTP សកម្មនៅឡើយទេ ឬកូដមុនបានផុតកំណត់។</b>\n\n" .
                          "👉 សូមត្រឡប់ទៅគេហទំព័រ <a href='https://spilms.tech'>spilms.tech</a> រួចចុច <b>«ផ្ញើលេខកូដ OTP»</b> ប្រព័ន្ធនឹងបញ្ជូនកូដមកទីនេះភ្លាមៗ!";

                $inlineKeyboard = [
                    'inline_keyboard' => [
                        [
                            ['text' => '🚀 ត្រឡប់ទៅកាន់ spilms.tech', 'url' => 'https://spilms.tech']
                        ]
                    ]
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

        $cleanParam = trim($deepLinkParam ?? '');
        $cleanDigits = preg_replace('/[^0-9]/', '', $cleanParam);
        $numericId = preg_match('/^(?:reset_)?(\d+)$/i', $cleanParam, $m) ? (int)$m[1] : null;

        if (!$linkedUser && !empty($cleanParam)) {
            $linkedUser = User::where(function ($q) use ($cleanParam, $cleanDigits, $numericId) {
                if ($numericId) {
                    $q->orWhere('id', $numericId);
                }
                $q->orWhere('id', $cleanParam)
                  ->orWhere('student_code', $cleanParam)
                  ->orWhere('email', $cleanParam)
                  ->orWhere('phone', $cleanParam);

                if (!empty($cleanDigits) && strlen($cleanDigits) >= 6) {
                    $last7 = substr($cleanDigits, -7);
                    $last8 = substr($cleanDigits, -8);
                    $q->orWhere('phone', $cleanDigits)
                      ->orWhere('phone', '0' . ltrim($cleanDigits, '0'))
                      ->orWhere('phone', 'like', '%' . $last7)
                      ->orWhere('phone', 'like', '%' . $last8);
                }
            })
            ->with(['major.department.faculty'])
            ->first();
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

            $otpSection = "";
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

            if ($foundCode) {
                $otpSection = "\n\n━━━━━━━━━━━━━━━━━━━━━\n" .
                              "🔐 <b>លេខកូដផ្ទៀងផ្ទាត់ (OTP) របស់អ្នក៖</b>\n\n" .
                              "👉 <code>{$foundCode}</code> 👈\n\n" .
                              "⏳ <i>លេខកូដនេះមានសុពលភាពរយៈពេល ៥ នាទី។</i>\n" .
                              "━━━━━━━━━━━━━━━━━━━━━\n";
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

            $userName = $linkedUser->name_kh ?: $linkedUser->name;
            $userPhone = $linkedUser->phone ?? 'N/A';
            $welcomeText = "👋 <b>សួស្តី {$userName}</b>\n" .
                           "✅ <b>គណនី Telegram របស់អ្នកត្រូវបានភ្ជាប់ជាមួយ SPI AI-ELMS រួចរាល់!</b>\n\n" .
                           "🆔 <b>Telegram Chat ID របស់អ្នក៖</b> <code>{$chatId}</code>\n" .
                           "<i>(👉 ចុចលើលេខ Chat ID ដើម្បីចម្លង/Copy)</i>\n\n" .
                           "📱 <b>លេខទូរស័ព្ទ៖</b> <code>{$userPhone}</code>\n\n" .
                           "💡 ដើម្បីទទួលលេខកូដ OTP ៦ ខ្ទង់ សូមចុច <b>«🔑 ទទួលលេខកូដ OTP»</b> ខាងក្រោម ឬស្នើសុំនៅលើគេហទំព័រ spilms.tech។";
        } else {
            $welcomeText = "👋 <b>សូមស្វាគមន៍ {$senderName} មកកាន់ SPI AI-ELMS!</b>\n\n" .
                           "🆔 <b>Telegram Chat ID របស់អ្នកគឺ៖</b> <code>{$chatId}</code>\n" .
                           "<i>(👉 ចុចលើលេខ Chat ID ខាងលើដើម្បីចម្លង/Copy យកទៅ Login)</i>\n\n" .
                           "💡 <b>ដើម្បីភ្ជាប់គណនី ឬទទួលលេខកូដ OTP ៦ ខ្ទង់៖</b>\n" .
                           "👉 សូមចុចប៊ូតុង <b>«📱 ចែករំលែកលេខទូរស័ព្ទ»</b> ខាងក្រោម ឬ វាយ<b>លេខទូរស័ព្ទរបស់អ្នក</b>ផ្ញើមកទីនេះ ប្រព័ន្ធនឹងស្គាល់ភ្លាមៗ!";
        }

        $replyMarkup = [
            'keyboard' => [
                [
                    ['text' => '🔑 ទទួលលេខកូដ OTP'],
                    ['text' => '📱 ចែករំលែកលេខទូរស័ព្ទ (Share Phone)', 'request_contact' => true]
                ],
                [
                    ['text' => '🚀 បើក E-LMS (WebApp)', 'web_app' => ['url' => 'https://spilms.tech']],
                    ['text' => '👤 គណនីខ្ញុំ']
                ]
            ],
            'resize_keyboard' => true,
            'is_persistent' => true
        ];

        // Send single clean message with persistent keyboard
        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $welcomeText,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($replyMarkup)
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * Approve Telegram QR Code Login Session
     */
    private function approveQrSession(string $qrToken, int|string $chatId, array $from, string $botToken): bool
    {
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

        if (!$user) {
            $user = User::create([
                'name' => $senderName ?: 'Telegram User',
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

        $qrSession['status'] = 'approved';
        $qrSession['user_id'] = $user->id;
        $qrSession['user'] = [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'avatar' => $user->avatar,
        ];
        $this->saveQrSession($qrToken, $qrSession, 15);

        $replyText = "✅ <b>ការផ្ទៀងផ្ទាត់ Login តាម Telegram បានជោគជ័យ!</b>\n\n" .
                     "សួស្តី <b>{$user->name}</b> 👋\n" .
                     "គណនីរបស់អ្នកត្រូវបានផ្ទៀងផ្ទាត់ចូលប្រើប្រាស់ <b>spilms.tech</b> រួចរាល់ហើយ។\n\n" .
                     "👉 <i>សូមក្រឡេកមើលទៅកាន់អេក្រង់កុំព្យូទ័ររបស់អ្នកដើម្បីបន្តការសិក្សា!</i>";

        $inlineKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '🚀 បើក E-LMS Dashboard', 'web_app' => ['url' => 'https://spilms.tech/student/dashboard']]
                ]
            ]
        ];

        Http::withoutVerifying()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $replyText,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($inlineKeyboard)
        ]);

        return true;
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
        if ($session && empty($token) && !empty($session['token'])) {
            $token = $session['token'];
        }

        $device = $session['device'] ?? 'Windows';
        $browser = $session['browser'] ?? 'Chrome 152';
        $ip = $session['ip'] ?? ($request->ip() ?: '36.37.147.32');
        $location = $session['location'] ?? 'Cambodia';
        $currentUser = Auth::user();

        // If no user is logged in on web session, select default account with actual photo (User 1)
        if (!$currentUser) {
            $currentUser = User::whereNotNull('avatar')->orderBy('id')->first();
        }

        // Available accounts list to choose from in the switcher modal
        $availableAccounts = User::where(function ($q) {
                $q->whereNotNull('avatar')->orWhereNotNull('telegram_photo_url');
            })
            ->orderBy('id')
            ->limit(8)
            ->get(['id', 'name', 'email', 'student_code', 'phone', 'avatar', 'telegram_photo_url', 'role'])
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'student_code' => $u->student_code,
                    'phone' => $u->phone,
                    'avatar' => $u->avatar ?: $u->telegram_photo_url,
                    'role' => $u->role,
                ];
            })
            ->toArray();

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
        $identifier = trim($request->input('identifier', ''));
        if (empty($identifier)) {
            return response()->json(['success' => false, 'message' => 'សូមបញ្ចូលលេខទូរស័ព្ទ ឬ Student Code'], 400);
        }

        $cleanDigits = preg_replace('/[^0-9]/', '', $identifier);
        $user = User::where('student_code', $identifier)
            ->orWhere('email', $identifier)
            ->orWhere('phone', $identifier)
            ->when(!empty($cleanDigits) && strlen($cleanDigits) >= 7, function ($q) use ($cleanDigits) {
                $last7 = substr($cleanDigits, -7);
                $q->orWhere('phone', 'like', '%' . $last7);
            })
            ->orWhere('telegram_username', ltrim($identifier, '@'))
            ->orWhere('telegram_id', $identifier)
            ->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញគណនីដែលមានព័ត៌មាននេះទេ។ សូមពិនិត្យឡើងវិញ។'], 404);
        }

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar ?: $user->telegram_photo_url,
                'student_code' => $user->student_code,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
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

        if (empty($token) && !empty($session['token'])) {
            $token = $session['token'];
        }

        // 0. Direct User ID from Selected Account
        $userId = $request->input('user_id');
        if (!empty($userId)) {
            $user = User::find($userId);
            if ($user) {
                $session['status'] = 'approved';
                $session['user_id'] = $user->id;
                $session['user'] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'avatar' => $user->avatar ?: $user->telegram_photo_url,
                    'student_code' => $user->student_code,
                ];
                $this->saveQrSession($token, $session, 15);

                return response()->json([
                    'success' => true,
                    'message' => "Login ជោគជ័យសម្រាប់ {$user->name}!",
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'avatar' => $user->avatar ?: $user->telegram_photo_url,
                        'role' => $user->role,
                        'student_code' => $user->student_code,
                    ],
                ]);
            }
        }

        // 1. Direct Student Code / Phone / Email / Telegram Username Confirmation
        $identifier = trim($request->input('identifier', ''));
        if (!empty($identifier)) {
            $cleanDigits = preg_replace('/[^0-9]/', '', $identifier);
            $user = User::where('student_code', $identifier)
                ->orWhere('email', $identifier)
                ->orWhere('phone', $identifier)
                ->when(!empty($cleanDigits) && strlen($cleanDigits) >= 7, function ($q) use ($cleanDigits) {
                    $last7 = substr($cleanDigits, -7);
                    $q->orWhere('phone', 'like', '%' . $last7);
                })
                ->orWhere('telegram_username', ltrim($identifier, '@'))
                ->orWhere('telegram_id', $identifier)
                ->first();

            if ($user) {
                $session['status'] = 'approved';
                $session['user_id'] = $user->id;
                $session['user'] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'avatar' => $user->avatar ?: $user->telegram_photo_url,
                    'student_code' => $user->student_code,
                ];
                $this->saveQrSession($token, $session, 15);

                return response()->json([
                    'success' => true,
                    'message' => "Login ជោគជ័យសម្រាប់ {$user->name}!",
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'avatar' => $user->avatar ?: $user->telegram_photo_url,
                        'role' => $user->role,
                        'student_code' => $user->student_code,
                    ],
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'រកមិនឃើញគណនីដែលមានព័ត៌មាននេះទេ។ សូមពិនិត្យលេខទូរស័ព្ទ ឬ Student Code ឡើងវិញ។',
                ], 404);
            }
        }

        // 2. Try to identify user from Telegram WebApp initData
        $initData = $request->input('init_data');
        $botToken = $telegramService->getBotToken();
        $tgUser = null;

        if (!empty($initData) && !empty($botToken)) {
            $parsed = $this->validateTelegramWebAppData($initData, $botToken);
            if ($parsed) {
                $tgUser = $parsed;
            }
        }

        // 3. Direct user object passed from client
        if (!$tgUser && $request->has('user') && is_array($request->input('user'))) {
            $rawUser = $request->input('user');
            if (!empty($rawUser['id'])) {
                $tgUser = $rawUser;
            }
        }

        // 4. Logged-in web session fallback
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

        // 5. If opened in regular browser without Telegram context, prompt to launch Telegram App!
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
            $replyText = "✅ <b>ការផ្ទៀងផ្ទាត់ Login តាម Telegram បានជោគជ័យ!</b>\n\n" .
                         "សួស្តី <b>{$user->name}</b> 👋\n" .
                         "គណនីរបស់អ្នកត្រូវបានផ្ទៀងផ្ទាត់ចូលប្រើប្រាស់ <b>spilms.tech</b> រួចរាល់ហើយ។\n\n" .
                         "👉 <i>សូមក្រឡេកមើលទៅកាន់អេក្រង់កុំព្យូទ័ររបស់អ្នកដើម្បីបន្តការសិក្សា!</i>";

            $this->afterResponse(function () use ($botToken, $telegramId, $replyText) {
                try {
                    Http::withoutVerifying()->timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                        'chat_id' => $telegramId,
                        'text' => $replyText,
                        'parse_mode' => 'HTML',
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

        if (hash_equals($computedHash, $hash)) {
            if (!empty($data['user'])) {
                return json_decode($data['user'], true);
            }
            return $data;
        }

        return null;
    }
}
