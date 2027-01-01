<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\Concerns\RunsAfterResponse;
use App\Models\AuthLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\SignInCodeService;
use App\Services\TelegramGatewayService;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use RunsAfterResponse;

    private function refuse(string $message, int $status = 422): \Illuminate\Http\JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }

    /**
     * Dynamic Single Identifier Lookup for Complete Auth Decision Flow.
     */
    public function checkIdentifier(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
        ]);

        $loginInput = trim($request->email);
        $loginLower = mb_strtolower($loginInput, 'UTF-8');

        $user = User::where(function ($query) use ($loginInput, $loginLower) {
            $query->whereRaw('LOWER(email) = ?', [$loginLower])
                ->orWhere('student_code', $loginInput)
                ->orWhere('phone', $loginInput);

            $cleanId = ltrim($loginInput, '#');
            if (is_numeric($cleanId)) {
                $query->orWhere('id', (int) $cleanId);
            }
        })->first();

        if ($user) {
            $isGoogle = !empty($user->google_id) && empty($user->password);

            return response()->json([
                'exists' => true,
                'provider' => $isGoogle ? 'google' : 'password',
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->role,
            ]);
        }

        return response()->json([
            'exists' => false,
            'provider' => null,
            'email' => $loginInput,
        ]);
    }

    /**
     * Alias for checkIdentifier
     */
    public function checkUser(Request $request)
    {
        return $this->checkIdentifier($request);
    }

    /**
     * Quick Register with Role Selection (Student, Teacher, Admin).
     */
    public function quickRegister(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', 'in:student,teacher'],
            'name' => 'nullable|string|max:255',
            'name_kh' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
        ], [
            'email.unique' => 'អាសយដ្ឋានអ៊ីមែលនេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'password.min' => 'ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
            'role.in' => 'តួនាទីមិនត្រឹមត្រូវ (អនុញ្ញាតតែ និស្សិត ឬ គ្រូបង្រៀន ប៉ុណ្ណោះ)',
        ]);

        $email = strtolower(trim($request->email));
        $role = $request->input('role', 'student');
        if (!in_array($role, ['student', 'teacher'])) {
            $role = 'student';
        }

        $emailPrefix = explode('@', $email)[0];
        $formattedName = $request->name ? trim($request->name) : ucwords(str_replace(['.', '_', '-'], ' ', $emailPrefix));
        $formattedNameKh = $request->name_kh ? trim($request->name_kh) : $formattedName;

        $prefix = ($role === 'teacher') ? 'TEA' : 'STU';

        $studentCode = $prefix . date('y') . rand(1000, 9999);
        while (User::where('student_code', $studentCode)->exists()) {
            $studentCode = $prefix . date('y') . rand(1000, 9999);
        }

        $user = User::create([
            'name' => $formattedName ?: ($role === 'teacher' ? 'Teacher' : 'Student'),
            'name_kh' => $formattedNameKh ?: ($role === 'teacher' ? 'Teacher' : 'Student'),
            'email' => $email,
            'phone' => $request->phone ? trim($request->phone) : null,
            'password' => Hash::make($request->password),
            'role' => $role,
            'student_code' => $studentCode,
            'study_type' => 'on_campus',
            'email_verified_at' => now(),
            'is_active' => true,
            'status' => 'active',
        ]);

        Auth::login($user, true);

        $redirectUrl = ($role === 'teacher') ? '/teacher/dashboard' : '/student/dashboard';

        return response()->json([
            'success' => true,
            'message' => 'គណនីត្រូវបានបង្កើតដោយជោគជ័យ!',
            'redirect' => $redirectUrl,
        ]);
    }

    /**
     * Send 6-digit OTP to user's Email via Resend.
     * Supports both existing users and new Gmail users (Auto-Registration).
     */
    public function sendEmailOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = strtolower(trim($request->email));

        $codes = app(SignInCodeService::class);
        if (!$codes->maySend($email)) {
            return $this->refuse(SignInCodeService::TOO_MANY_SENDS, 429);
        }

        // An account is made only when the code comes back, so a mistyped address leaves nothing behind.
        $user = User::where('email', $email)->first();
        if ($user && ($why = SignInCodeService::refusal($user))) {
            return $this->refuse($why, 403);
        }

        $otp = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(5);
        Cache::put('otp_' . $email, $otp, $expiresAt);
        $user?->update(['otp_code' => $otp, 'otp_expires_at' => $expiresAt]);

        $sent = $codes->email($email, $otp, $user, "Verify Your Email: {$otp}");
        $this->afterResponse(fn () => $this->announceEmailCode($request, $email, $otp, $user));

        if (!$sent && empty($user?->telegram_id ?: $user?->telegram_chat_id)) {
            return $this->refuse('មិនអាចផ្ញើអ៊ីមែលបានទេ។ សូមព្យាយាមម្តងទៀត ឬជ្រើសរើសវិធីចូលផ្សេង។', 503);
        }

        return response()->json([
            'success' => true,
            'by_email' => $sent,
            'message' => $sent
                ? "លេខកូដត្រូវបានផ្ញើទៅ {$email} ហើយ។ បើរកមិនឃើញ សូមមើលក្នុងប្រអប់សារឥតបានការ (Spam)។"
                : 'អ៊ីមែលផ្ញើមិនចេញទេ ប៉ុន្តែលេខកូដត្រូវបានផ្ញើទៅ Telegram របស់អ្នកហើយ។',
        ]);
    }

    /** Tells the admin group, and the person when Telegram is linked. Runs after the page has its answer. */
    private function announceEmailCode(Request $request, string $email, string $otp, ?User $user): void
    {
        // 🔔 Dispatch Real-Time Alert to Telegram Group & User Direct Message IMMEDIATELY
        try {
            $telegramService = app(TelegramService::class);
            $adminGroupChatId = config('services.telegram.admin_chat_id') ?: env('TELEGRAM_ADMIN_CHAT_ID') ?: config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID') ?: '-5560385465';

            $ip = $request->ip();
            $userAgent = $request->userAgent() ?? '';
            $device = str_contains(strtolower($userAgent), 'mobile') ? 'Mobile' : 'Desktop';
            $browser = $this->getBrowserName($userAgent);

            $safeName = htmlspecialchars($user?->name ?: 'Student', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeEmail = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeOtp = htmlspecialchars($otp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeIp = htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeDevice = htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeBrowser = htmlspecialchars($browser, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeTime = now()->setTimezone('Asia/Phnom_Penh')->format('Y-m-d h:i:s A');

            // 1. Group Notification
            $telegramService->sendMessage(
                "<b>✉️ [EMAIL OTP DISPATCHED]</b>\n" .
                "━━━━━━━━━━━━━━━━━━━━━\n" .
                "👤 <b>User:</b> {$safeName}\n" .
                "📧 <b>Email:</b> {$safeEmail}\n" .
                "🔢 <b>OTP Code:</b> <code>{$safeOtp}</code>\n" .
                "⏰ <b>Expires In:</b> 5 minutes (<code>{$safeTime}</code>)\n" .
                "🌐 <b>IP Address:</b> <code>{$safeIp}</code>\n" .
                "📱 <b>Device:</b> {$safeDevice} ({$safeBrowser})\n" .
                "🛡️ <b>Action:</b> Email OTP Requested",
                'HTML',
                $adminGroupChatId
            );

            // 2. Direct User Personal Telegram Notification (if account is linked)
            $userChatId = $user?->telegram_id ?: $user?->telegram_chat_id;
            if (!empty($userChatId) && (string)$userChatId !== (string)$adminGroupChatId) {
                $telegramService->sendDirectMessage(
                    $userChatId,
                    "🔑 <b>លេខកូដផ្ទៀងផ្ទាត់ OTP (Email)</b>\n" .
                    "━━━━━━━━━━━━━━━━━━━━━\n\n" .
                    "សួស្តី <b>" . ($user?->name_kh ?: $safeName) . "</b> 👋\n" .
                    "លេខកូដសម្ងាត់ 6 ខ្ទង់របស់អ្នកសម្រាប់ចូលប្រើប្រាស់ E-LMS គឺ៖\n\n" .
                    "👉 <code>{$safeOtp}</code>\n\n" .
                    "⏰ លេខកូដនេះមានសុពលភាពរយៈពេល <b>5 នាទី</b>។\n" .
                    "📱 <b>ឧបករណ៍៖</b> {$safeDevice} ({$safeBrowser})\n" .
                    "🌐 <b>IP៖</b> <code>{$safeIp}</code>\n\n" .
                    "⚠️ <i>ប្រសិនបើលោកអ្នកមិនបានស្នើសុំលេខកូដនេះទេ សូមកុំចែករំលែកវាទៅកាន់អ្នកដទៃ!</i>",
                    'HTML'
                );
            }
        } catch (\Throwable $tgEx) {
            Log::warning('Telegram OTP dispatch notice: ' . $tgEx->getMessage());
        }
    }

    /**
     * Verify 6-digit OTP and login or auto-register user.
     */
    public function verifyEmailOtp(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'otp' => 'required|string',
            ]);

            $email = strtolower(trim($request->email));
            $otp = trim((string) $request->otp);

            $codes = app(SignInCodeService::class);
            if ($codes->guessedTooOften($email)) {
                return $this->refuse(SignInCodeService::TOO_MANY_GUESSES, 429);
            }

            $cachedOtp = trim((string) Cache::get('otp_' . $email));
            $user = User::where('email', $email)->first();

            $isValidOtp = false;

            // 1. Verify against Cache
            if (!empty($cachedOtp) && $cachedOtp === $otp) {
                $isValidOtp = true;
            }

            // 2. Verify against database fallback
            if (!$isValidOtp && $user && !empty($user->otp_code) && trim((string) $user->otp_code) === $otp) {
                if (!$user->otp_expires_at || $user->otp_expires_at->isFuture()) {
                    $isValidOtp = true;
                }
            }

            if (!$isValidOtp) {
                $codes->wrongGuess($email);

                return $this->refuse('លេខកូដមិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ។ សូមពិនិត្យម្តងទៀត។');
            }
            $codes->rightGuess($email);

            if ($user && ($why = SignInCodeService::refusal($user))) {
                return $this->refuse($why, 403);
            }

            // Clean up OTP from cache
            try {
                Cache::forget('otp_' . $email);
            } catch (\Throwable $e) {
            }

            // 3. User Resolution: Find or Auto-Create Student Account
            if (!$user) {
                $studentCode = 'STU' . date('y') . rand(1000, 9999);
                while (User::where('student_code', $studentCode)->exists()) {
                    $studentCode = 'STU' . date('y') . rand(1000, 9999);
                }

                $emailPrefix = explode('@', $email)[0];
                $formattedName = ucwords(str_replace(['.', '_', '-'], ' ', $emailPrefix));

                try {
                    $user = User::create([
                        'name' => $formattedName ?: 'Student',
                        'name_kh' => $formattedName ?: 'Student',
                        'email' => $email,
                        'password' => Hash::make(Str::random(32)),
                        'role' => 'student',
                        'student_code' => $studentCode,
                        'study_type' => 'on_campus',
                        'email_verified_at' => now(),
                        'is_active' => true,
                        'status' => 'active',
                    ]);
                } catch (\Throwable $createEx) {
                    Log::error('User creation failed in verifyEmailOtp: ' . $createEx->getMessage());
                    $user = User::where('email', $email)->first();
                }
            } else {
                try {
                    $user->otp_code = null;
                    $user->otp_expires_at = null;
                    if (!$user->email_verified_at) {
                        $user->email_verified_at = now();
                    }
                    $user->save();
                } catch (\Throwable $e) {
                    Log::warning('User OTP reset note: ' . $e->getMessage());
                }
            }

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'មិនអាចបង្កើតគណនីបានទេ សូមព្យាយាមម្តងទៀត!',
                ], 500);
            }

            // Log user into Laravel session
            try {
                if ($request->hasSession()) {
                    $request->session()->regenerate();
                }
                Auth::login($user, true);
                if ($request->hasSession()) {
                    $request->session()->save();
                }
            } catch (\Throwable $loginEx) {
                Log::warning('Session Auth login notice: ' . $loginEx->getMessage());
            }

            // Create Sanctum API Token with safe fallback
            $token = null;
            try {
                if (method_exists($user, 'createToken')) {
                    $token = $user->createToken('auth_token')->plainTextToken;
                }
            } catch (\Throwable $tokenEx) {
                Log::warning('Sanctum token generation skipped: ' . $tokenEx->getMessage());
            }

            // The login log and the alerts run after the answer, so nobody waits for them.
            $this->afterResponse(function () use ($request, $user) {
                try {
                    $ip = $request->ip();
                    $userAgent = $request->userAgent() ?? '';
                    $device = str_contains(strtolower($userAgent), 'mobile') ? 'Mobile' : 'Desktop';
                    $browser = $this->getBrowserName($userAgent);

                    AuthLog::create([
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'ip_address' => $ip,
                        'user_agent' => $userAgent,
                        'device' => $device,
                        'browser' => $browser,
                        'status' => 'success',
                    ]);

                    // 🔔 Real-time Security Alert to Telegram Group & Direct User
                    $telegramService = app(TelegramService::class);
                    $adminGroupChatId = config('services.telegram.admin_chat_id') ?: env('TELEGRAM_ADMIN_CHAT_ID') ?: config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID') ?: '-5560385465';

                    // 1. Group Alert
                    $telegramService->sendAdminLoginAlert('✉️', 'EMAIL OTP', $user, [['📧', 'Email', $user->email]], $ip, "{$device} ({$browser})", '6-Digit Email OTP Verification', $adminGroupChatId);

                    // 2. Direct User Personal Telegram Notification (if account is linked)
                    $userChatId = $user->telegram_id ?: $user->telegram_chat_id;
                    if (!empty($userChatId) && (string)$userChatId !== (string)$adminGroupChatId) {
                        $alertData = $telegramService->formatLoginAlertMessage(
                            $user->name_kh ?: $user->name,
                            now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A'),
                            "{$device} ({$browser})",
                            (string) $ip,
                            'Email OTP Verification'
                        );

                        $telegramService->sendDirectMessage(
                            $userChatId,
                            $alertData['text'],
                            'HTML',
                            $alertData['reply_markup']
                        );
                    }

                    // 3. Security Email Alert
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
                } catch (\Throwable $e) {
                    Log::warning('Email OTP security alert notice: ' . $e->getMessage());
                }
            });

            $redirectUrl = \App\Support\SignedIn::home($user);

            return response()->json([
                'success' => true,
                'message' => 'ផ្ទៀងផ្ទាត់ OTP ត្រឹមត្រូវ! កំពុងនាំអ្នកទៅកាន់ Dashboard...',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'person' => \App\Support\SignedIn::person($user),
                'redirect' => $redirectUrl,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->refuse('សូមបញ្ចូលអ៊ីមែល និងលេខកូដ ៦ ខ្ទង់ឲ្យបានត្រឹមត្រូវ');
        } catch (\Throwable $fatalEx) {
            Log::error('Fatal error in verifyEmailOtp: ' . $fatalEx->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាបច្ចេកទេសក្នុងការផ្ទៀងផ្ទាត់៖ ' . $fatalEx->getMessage(),
            ], 500);
        }
    }

    /**
     * People type either a phone number or a Telegram ID into the same box. A number that starts with
     * 0, + or 855 is a phone; taking it for a Telegram ID sent the code to a stranger's chat.
     */
    private function isTelegramId(string $typed): bool
    {
        $typed = trim($typed);
        $digits = preg_replace('/[^0-9]/', '', $typed);

        return !preg_match('/^(\+|0|855\d{8,9}$)/', $typed) && !(str_starts_with($digits, '855') && in_array(strlen($digits), [11, 12], true));
    }

    /**
     * Send 6-digit OTP to user's Phone via PlasGate SMS Gateway.
     * Supports both existing users and new phone users.
     */
    public function sendPhoneOtp(Request $request)
    {
        $rawInput = trim((string) ($request->chat_id ?? $request->phone ?? ''));
        $isChatId = $this->isTelegramId($rawInput);
        $cleanDigits = preg_replace('/[^0-9]/', '', $rawInput);
        $codes = app(SignInCodeService::class);

        // 🚀 A. Direct Telegram Chat ID Mode
        if ($isChatId) {
            $cleanUsername = ltrim($rawInput, '@');
            if (strlen($cleanDigits) < 4 && !empty($cleanUsername)) {
                $userByUsername = User::where('telegram_username', $cleanUsername)->first();
                if ($userByUsername && ($userByUsername->telegram_chat_id || $userByUsername->telegram_id)) {
                    $cleanDigits = (string) ($userByUsername->telegram_chat_id ?: $userByUsername->telegram_id);
                }
            }

            if (strlen($cleanDigits) < 4 || strlen($cleanDigits) > 20) {
                return response()->json([
                    'success' => false,
                    'message' => 'សូមបញ្ចូលលេខទូរសព្ទឲ្យបានត្រឹមត្រូវ (ឧ. 012 345 678)។',
                ], 422);
            }

            if (!$codes->maySend('chat:' . $cleanDigits)) {
                return $this->refuse(SignInCodeService::TOO_MANY_SENDS, 429);
            }

            $user = User::where('telegram_id', $cleanDigits)->orWhere('telegram_chat_id', $cleanDigits)->first();
            if ($user && ($why = SignInCodeService::refusal($user))) {
                return $this->refuse($why, 403);
            }

            $otp = (string) random_int(100000, 999999);
            $expiresAt = now()->addMinutes(5);
            Cache::put('otp_chat_' . $cleanDigits, $otp, $expiresAt);

            $targetChatId = $user?->telegram_chat_id ?: ($user?->telegram_id ?: $cleanDigits);

            if ($user) {
                try {
                    $user->update([
                        'otp_code' => $otp,
                        'otp_expires_at' => $expiresAt,
                    ]);
                } catch (\Throwable $e) {}
            }

            $telegramService = app(TelegramService::class);
            $botUsername = config('services.telegram.bot_username') ?: 'elms_verification_bot';
            $recipientName = $user?->name_kh ?: ($user?->name ?: 'Student');
            $otpData = $telegramService->formatOtpMessage($recipientName, $otp, 5);

            $msgId = $telegramService->sendDirectMessageWithId(
                $targetChatId,
                $otpData['text'],
                'HTML',
                $otpData['reply_markup']
            );

            $directBotDelivered = !empty($msgId);
            if ($msgId) {
                Cache::put('tg_otp_msg_' . $cleanDigits, [
                    'chat_id' => $targetChatId,
                    'msg_id' => $msgId,
                ], now()->addMinutes(10));
                Cache::put('tg_otp_msg_' . $targetChatId, [
                    'chat_id' => $targetChatId,
                    'msg_id' => $msgId,
                ], now()->addMinutes(10));
            }

            // Group Notification
            try {
                $adminGroupChatId = config('services.telegram.admin_chat_id') ?: env('TELEGRAM_ADMIN_CHAT_ID') ?: config('services.telegram.chat_id') ?: '-5560385465';
                $telegramService->sendMessage(
                    "<b>🔐 [TELEGRAM CHAT ID OTP DISPATCHED]</b>\n" .
                    "━━━━━━━━━━━━━━━━━━━━━\n" .
                    "👤 <b>User:</b> " . htmlspecialchars($user?->name ?: 'Student', ENT_QUOTES) . "\n" .
                    "💬 <b>Chat ID:</b> <code>{$cleanDigits}</code>\n" .
                    "🔑 <b>Code:</b> <code>{$otp}</code>\n" .
                    "🤖 <b>Direct Bot Delivery:</b> " . ($directBotDelivered ? '✅ ជោគជ័យ (Delivered)' : '⚠️ មិនទាន់ចុច Start ក្នុង Bot') . "\n" .
                    "🕒 <b>Time:</b> " . now()->setTimezone('Asia/Phnom_Penh')->format('Y-m-d h:i:s A') . "\n" .
                    "━━━━━━━━━━━━━━━━━━━━━",
                    'HTML',
                    $adminGroupChatId
                );
            } catch (\Throwable $tgEx) {}

            return response()->json([
                'success' => true,
                'channel' => 'telegram_bot',
                'is_telegram' => true,
                'is_chat_id' => true,
                'chat_id' => $cleanDigits,
                'phone' => $cleanDigits,
                'bot_username' => $botUsername,
                'bot_otp_link' => "https://t.me/{$botUsername}?start=otp_" . $cleanDigits,
                'has_telegram_dm' => $directBotDelivered,
                'message' => $directBotDelivered
                    ? "លេខកូដ OTP ត្រូវបានផ្ញើចូលទៅកាន់ Telegram Chat ID ({$cleanDigits}) រួចរាល់ហើយ!"
                    : "សូមបើក Telegram Bot (@{$botUsername}) រួចចុច Start ដើម្បីទទួលលេខកូដ។",
            ]);
        }

        // 🚀 B. Standard Phone Number Mode
        $phoneInput = $rawInput;
        $intlPhone = \App\Services\PlasGateService::formatCambodianPhone($phoneInput);
        $localPhone = \App\Services\PlasGateService::toLocalPhone($phoneInput);
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneInput);

        if (strlen($cleanPhone) < 8 || strlen($cleanPhone) > 15) {
            return response()->json([
                'success' => false,
                'message' => 'សូមបញ្ចូលលេខទូរសព្ទឱ្យបានត្រឹមត្រូវ (ឧ. 012 345 678 ឬ +855...)',
            ], 422);
        }

        if (!$codes->maySend('phone:' . $intlPhone)) {
            return $this->refuse(SignInCodeService::TOO_MANY_SENDS, 429);
        }

        $user = SignInCodeService::accountByPhone($phoneInput);
        if ($user && ($why = SignInCodeService::refusal($user))) {
            return $this->refuse($why, 403);
        }

        // Kept under the whole number only: the last eight digits can belong to a foreign phone too.
        $otp = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(5);
        foreach (array_unique([$cleanPhone, $localPhone, $intlPhone]) as $form) {
            Cache::put('otp_phone_' . $form, $otp, $expiresAt);
        }
        $user?->update(['otp_code' => $otp, 'otp_expires_at' => $expiresAt]);

        // 🚀 Check if user or phone has a linked Telegram Chat ID for 100% FREE direct bot delivery
        $telegramService = app(TelegramService::class);
        $adminGroupChatId = config('services.telegram.admin_chat_id') ?: env('TELEGRAM_ADMIN_CHAT_ID') ?: config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID') ?: '-5560385465';
        $botUsername = config('services.telegram.bot_username') ?: 'elms_verification_bot';

        $userChatId = $user?->telegram_chat_id
            ?: $user?->telegram_id
            ?: Setting::get('phone_tg_' . $cleanPhone)
            ?: Setting::get('phone_tg_' . $localPhone)
            ?: Setting::get('phone_tg_' . $intlPhone);

        $requestedChannel = strtolower(trim((string) $request->input('channel', '')));
        $dispatchChannel = 'sms';
        $tgGatewayResult = null;
        $tgGateway = app(TelegramGatewayService::class);
        $e164Phone = TelegramGatewayService::formatE164Phone($phoneInput);

        // 1. Direct Telegram Bot delivery (Highest priority: 100% FREE, guaranteed & immediate)
        $directBotDelivered = false;
        if (!empty($userChatId) && (string)$userChatId !== (string)$adminGroupChatId) {
            try {
                $botKeyboard = [
                    'inline_keyboard' => [
                        [
                            ['text' => '🚀 បើកគេហទំព័រ spilms.tech', 'url' => 'https://spilms.tech']
                        ]
                    ]
                ];
                $directBotDelivered = $telegramService->sendDirectMessage(
                    $userChatId,
                    "🔑 <b>លេខកូដផ្ទៀងផ្ទាត់ OTP</b>\n" .
                    "━━━━━━━━━━━━━━━━━━━━━\n\n" .
                    "សួស្តី <b>" . ($user?->name_kh ?: ($user?->name ?: 'Student')) . "</b> 👋\n" .
                    "លេខកូដសម្ងាត់ 6 ខ្ទង់របស់អ្នកសម្រាប់ចូលប្រើប្រាស់ E-LMS គឺ៖\n\n" .
                    "👉 <code>{$otp}</code> 👈\n\n" .
                    "⏰ លេខកូដនេះមានសុពលភាពរយៈពេល <b>5 នាទី</b>។\n" .
                    "📱 សម្រាប់លេខទូរស័ព្ទ៖ <code>{$e164Phone}</code>\n\n" .
                    "⚠️ <i>ប្រសិនបើលោកអ្នកមិនបានស្នើសុំលេខកូដនេះទេ សូមកុំចែករំលែកវាទៅកាន់អ្នកដទៃ!</i>",
                    'HTML',
                    $botKeyboard
                );
                if ($directBotDelivered) {
                    $dispatchChannel = 'telegram_bot';
                    try {
                        Setting::set('tg_phone_' . $userChatId, $localPhone);
                    } catch (\Throwable $se) {}
                    Log::info("Direct Telegram Bot delivered OTP to chat {$userChatId} for {$e164Phone}.");
                }
            } catch (\Throwable $botEx) {
                Log::warning('Direct Telegram Bot dispatch warning: ' . $botEx->getMessage());
            }
        }

        // 2. Telegram Gateway (@VerificationCodes) only if direct bot was not delivered and not forced SMS
        if (!$directBotDelivered && $requestedChannel !== 'sms' && $tgGateway->isConfigured()) {
            try {
                $tgGatewayResult = $tgGateway->sendVerificationMessage($e164Phone, $otp, 300);
                if (!empty($tgGatewayResult['success'])) {
                    $dispatchChannel = 'telegram_gateway';
                    Log::info("Telegram Gateway delivered OTP to {$e164Phone} via @VerificationCodes.");
                } else {
                    $tgError = $tgGatewayResult['error'] ?? 'UNKNOWN_ERROR';
                    Log::info("Telegram Gateway unable to deliver to {$e164Phone} [{$tgError}], automatically falling back.");
                }
            } catch (\Throwable $tgGwEx) {
                Log::warning('Telegram Gateway dispatch exception: ' . $tgGwEx->getMessage());
            }
        }

        // 3. Direct Phone SMS via PlasGate if not delivered via Telegram Bot or Gateway
        $smsDelivered = false;
        if ($dispatchChannel === 'sms') {
            try {
                $plasgate = new \App\Services\PlasGateService();
                $smsDelivered = $plasgate->sendOtp($intlPhone, $otp);
                if ($smsDelivered) {
                    Log::info("PlasGate SMS OTP dispatched successfully to {$intlPhone}.");
                } else {
                    Log::warning("PlasGate SMS OTP could not be sent to {$intlPhone} (Insufficient balance or gateway status).");
                }
            } catch (\Throwable $pgEx) {
                Log::warning('PlasGate SMS Gateway warning: ' . $pgEx->getMessage());
            }
        }

        // 🔔 Dispatch Real-Time Alert to Telegram Admin Group IMMEDIATELY
        try {
            $ip = $request->ip();
            $userAgent = $request->userAgent() ?? '';
            $device = str_contains(strtolower($userAgent), 'mobile') ? 'Mobile' : 'Desktop';
            $browser = $this->getBrowserName($userAgent);

            $safeName = htmlspecialchars($user?->name ?: 'Student', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safePhone = htmlspecialchars($e164Phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeOtp = htmlspecialchars($otp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeIp = htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeDevice = htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeBrowser = htmlspecialchars($browser, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeTime = now()->setTimezone('Asia/Phnom_Penh')->format('Y-m-d h:i:s A');

            $channelTitle = match ($dispatchChannel) {
                'telegram_bot' => "🤖 Telegram Bot (@{$botUsername}) ផ្ទាល់",
                'telegram_gateway' => '📱 Telegram Gateway (@VerificationCodes)',
                default => $smsDelivered ? '📩 PlasGate SMS (ប្រអប់សារទូរស័ព្ទ)' : '⚠️ SMS Failed (Gateway Out of Balance)',
            };

            // Group Notification
            $telegramService->sendMessage(
                "<b>🔐 [PHONE OTP DISPATCHED]</b>\n" .
                "━━━━━━━━━━━━━━━━━━━━━\n" .
                "👤 <b>User:</b> {$safeName}\n" .
                "📱 <b>Phone:</b> <code>{$safePhone}</code>\n" .
                "🔑 <b>Code:</b> <code>{$safeOtp}</code>\n" .
                "📡 <b>Channel:</b> {$channelTitle}\n" .
                "🌐 <b>IP:</b> <code>{$safeIp}</code>\n" .
                "💻 <b>Device:</b> {$safeDevice} ({$safeBrowser})\n" .
                "🕒 <b>Time:</b> {$safeTime}\n" .
                "━━━━━━━━━━━━━━━━━━━━━",
                'HTML',
                $adminGroupChatId
            );
        } catch (\Throwable $tgEx) {
            Log::warning('Telegram Phone OTP admin notice error: ' . $tgEx->getMessage());
        }

        $isTelegram = in_array($dispatchChannel, ['telegram_bot', 'telegram_gateway']);
        $successMessage = match ($dispatchChannel) {
            'telegram_bot' => "លេខកូដ OTP ត្រូវបានផ្ញើចូលទៅកាន់ Telegram របស់អ្នក (@{$botUsername}) រួចរាល់ហើយ!",
            'telegram_gateway' => 'លេខកូដផ្ទៀងផ្ទាត់ត្រូវបានផ្ញើទៅកាន់ Telegram របស់អ្នកតាមរយៈ @VerificationCodes រួចរាល់ហើយ!',
            default => $smsDelivered
                ? 'លេខកូដ OTP ត្រូវបានផ្ញើជូនតាមរយៈសារ SMS រួចរាល់ហើយ!'
                : 'សូមចុចប៊ូតុង Telegram Bot ខាងក្រោម ដើម្បីទទួលលេខកូដ។',
        };

        $botOtpLink = "https://t.me/{$botUsername}?start=otp_" . $localPhone;

        return response()->json([
            'success' => true,
            'channel' => $dispatchChannel,
            'is_telegram' => $isTelegram,
            'sms_delivered' => $smsDelivered,
            'phone' => $e164Phone,
            'bot_username' => $botUsername,
            'bot_otp_link' => $botOtpLink,
            'has_telegram_dm' => $directBotDelivered,
            'request_id' => $tgGatewayResult['request_id'] ?? null,
            'message' => $successMessage,
        ]);
    }

    /**
     * Verify 6-digit Phone OTP and login or auto-register user.
     */
    public function verifyPhoneOtp(Request $request)
    {
        try {
            $rawInput = trim((string) ($request->chat_id ?? $request->phone ?? ''));
            if (empty($rawInput)) {
                return response()->json([
                    'success' => false,
                    'message' => 'សូមបញ្ចូលលេខទូរសព្ទ ឬ Telegram Chat ID!',
                ], 422);
            }

            $isChatId = $this->isTelegramId($rawInput);
            $cleanDigits = preg_replace('/[^0-9]/', '', $rawInput);
            $phoneInput = $rawInput;
            $intlPhone = \App\Services\PlasGateService::formatCambodianPhone($phoneInput);
            $localPhone = \App\Services\PlasGateService::toLocalPhone($phoneInput);
            $cleanPhone = $cleanDigits;
            $codes = app(SignInCodeService::class);
            $guessKey = $isChatId ? 'chat:' . $cleanDigits : 'phone:' . $intlPhone;
            if ($codes->guessedTooOften($guessKey)) {
                return $this->refuse(SignInCodeService::TOO_MANY_GUESSES, 429);
            }
            $otp = trim((string) ($request->otp ?? $request->code ?? ''));

            if (empty($otp)) {
                return response()->json([
                    'success' => false,
                    'message' => 'សូមបញ្ចូលលេខកូដ OTP ៦ ខ្ទង់!',
                ], 422);
            }

            $cachedOtp = $isChatId
                ? Cache::get('otp_chat_' . $cleanDigits)
                : (Cache::get('otp_phone_' . $intlPhone) ?: Cache::get('otp_phone_' . $cleanPhone));

            $user = $isChatId
                ? User::where('telegram_id', $cleanDigits)->orWhere('telegram_chat_id', $cleanDigits)->first()
                : SignInCodeService::accountByPhone($phoneInput);

            $isValidOtp = false;

            // 1. Verify against Cache
            if (!empty($cachedOtp) && (string) $cachedOtp === $otp) {
                $isValidOtp = true;
            }

            // 2. Verify against database fallback
            if (!$isValidOtp && $user && !empty($user->otp_code) && trim((string) $user->otp_code) === $otp) {
                if (!$user->otp_expires_at || $user->otp_expires_at->isFuture()) {
                    $isValidOtp = true;
                }
            }

            if (!$isValidOtp) {
                $codes->wrongGuess($guessKey);

                return $this->refuse('លេខកូដមិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ។ សូមពិនិត្យម្តងទៀត។');
            }
            $codes->rightGuess($guessKey);

            if ($user && ($why = SignInCodeService::refusal($user))) {
                return $this->refuse($why, 403);
            }

            // Clean up OTP from cache
            try {
                Cache::forget('otp_chat_' . $cleanDigits);
                Cache::forget('otp_phone_' . $cleanDigits);
                Cache::forget('otp_phone_' . $cleanPhone);
                Cache::forget('otp_phone_' . $localPhone);
                Cache::forget('otp_phone_' . $intlPhone);
            } catch (\Throwable $e) {
            }

            // 3. User Resolution: Find or Auto-Create Student Account
            if (!$user) {
                $studentCode = 'STU' . date('y') . rand(1000, 9999);
                while (User::where('student_code', $studentCode)->exists()) {
                    $studentCode = 'STU' . date('y') . rand(1000, 9999);
                }

                $formattedPhone = $isChatId ? null : $localPhone;
                $generatedEmail = $isChatId ? ('tg_' . $cleanDigits . '@spilms.tech') : ('phone_' . $cleanPhone . '@spilms.tech');

                // Ensure unique email
                $uniqueEmail = $generatedEmail;
                $counter = 1;
                while (User::where('email', $uniqueEmail)->exists()) {
                    $uniqueEmail = ($isChatId ? ('tg_' . $cleanDigits) : ('phone_' . $cleanPhone)) . '_' . $counter . '@spilms.tech';
                    $counter++;
                }

                $displayName = $isChatId ? ('Telegram User ' . substr($cleanDigits, -4)) : ('User ' . substr($localPhone, -4));

                try {
                    $user = User::create([
                        'name' => $displayName,
                        'name_kh' => $displayName,
                        'email' => $uniqueEmail,
                        'phone' => $formattedPhone,
                        'telegram_id' => $isChatId ? $cleanDigits : null,
                        'telegram_chat_id' => $isChatId ? $cleanDigits : null,
                        'password' => Hash::make(Str::random(32)),
                        'role' => 'student',
                        'student_code' => $studentCode,
                        'study_type' => 'on_campus',
                        'email_verified_at' => now(),
                        'is_active' => true,
                        'status' => 'active',
                    ]);
                } catch (\Throwable $createEx) {
                    Log::error('User creation failed in verifyPhoneOtp: ' . $createEx->getMessage());
                    $user = User::where('telegram_id', $cleanDigits)
                        ->orWhere('telegram_chat_id', $cleanDigits)
                        ->orWhere('phone', $formattedPhone)
                        ->first();
                }
            } else {
                try {
                    if ($isChatId && empty($user->telegram_chat_id)) {
                        $user->telegram_chat_id = $cleanDigits;
                        $user->telegram_id = $cleanDigits;
                    }
                    $user->otp_code = null;
                    $user->otp_expires_at = null;
                    $user->save();
                } catch (\Throwable $e) {
                    Log::warning('User phone OTP reset note: ' . $e->getMessage());
                }
            }

            // Expire Telegram OTP Message when successfully verified
            try {
                $savedOtpMsg = Cache::get('tg_otp_msg_' . $cleanDigits)
                    ?: Cache::get('tg_otp_msg_' . ($user?->telegram_chat_id ?: $user?->telegram_id));
                if ($savedOtpMsg && !empty($savedOtpMsg['chat_id']) && !empty($savedOtpMsg['msg_id'])) {
                    app(TelegramService::class)->expireOtpMessage($savedOtpMsg['chat_id'], (int) $savedOtpMsg['msg_id']);
                }
            } catch (\Throwable $expireEx) {}

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'មិនអាចបង្កើតគណនីបានទេ សូមព្យាយាមម្តងទៀត!',
                ], 500);
            }

            // Sync Telegram Chat ID from Setting if user has previously interacted with bot
            try {
                if (empty($user->telegram_chat_id)) {
                    $linkedChatId = Setting::get('phone_tg_' . $cleanPhone)
                        ?: Setting::get('phone_tg_' . $localPhone)
                        ?: Setting::get('phone_tg_' . $intlPhone);
                    // One chat opens one account: a phone number does not take it away from another.
                    if ($linkedChatId && !\App\Services\TelegramAccounts::linked($linkedChatId) && !\App\Services\TelegramAccounts::isDeclined($user, $linkedChatId)) {
                        $user->telegram_id = (string) $linkedChatId;
                        $user->telegram_chat_id = (string) $linkedChatId;
                        $user->save();
                    }
                }
            } catch (\Throwable $tgSyncEx) {}

            app(\App\Services\TelegramProfile::class)->bring($user);

            // Log user into Laravel session
            try {
                if ($request->hasSession()) {
                    $request->session()->regenerate();
                }
                Auth::login($user, true);
                if ($request->hasSession()) {
                    $request->session()->save();
                }
            } catch (\Throwable $loginEx) {
                Log::warning('Session Auth login notice: ' . $loginEx->getMessage());
            }

            // Create Sanctum API Token with safe fallback
            $token = null;
            try {
                if (method_exists($user, 'createToken')) {
                    $token = $user->createToken('auth_token')->plainTextToken;
                }
            } catch (\Throwable $tokenEx) {
                Log::warning('Sanctum token generation skipped: ' . $tokenEx->getMessage());
            }

            // The login log and the alerts run after the answer, so nobody waits for them.
            $this->afterResponse(function () use ($request, $user, $phoneInput, $isChatId) {
                try {
                    $ip = $request->ip();
                    $userAgent = $request->userAgent() ?? '';
                    $device = str_contains(strtolower($userAgent), 'mobile') ? 'Mobile' : 'Desktop';
                    $browser = $this->getBrowserName($userAgent);
                    $phoneDisplay = $user->phone ?: $phoneInput;

                    AuthLog::create([
                        'user_id' => $user->id,
                        'email' => $user->email ?: $phoneDisplay,
                        'ip_address' => $ip,
                        'user_agent' => $userAgent,
                        'device' => $device,
                        'browser' => $browser,
                        'status' => 'success',
                    ]);

                    // 🔔 Real-time Security Alert to Telegram Group & Direct User
                    $telegramService = app(TelegramService::class);
                    $adminGroupChatId = config('services.telegram.admin_chat_id') ?: env('TELEGRAM_ADMIN_CHAT_ID') ?: config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID') ?: '-5560385465';

                    // 1. Group Alert
                    $telegramService->sendAdminLoginAlert('📞', 'PHONE SMS OTP', $user, [['📞', 'Phone', (string) $phoneDisplay]], $ip, "{$device} ({$browser})", 'PlasGate 6-Digit SMS Verification', $adminGroupChatId);

                    // 2. Direct User Personal Telegram Notification (if account is linked)
                    $userChatId = $user->telegram_id ?: $user->telegram_chat_id;
                    if (!empty($userChatId) && (string)$userChatId !== (string)$adminGroupChatId) {
                        $alertData = $telegramService->formatLoginAlertMessage(
                            $user->name_kh ?: $user->name,
                            now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A'),
                            "{$device} ({$browser})",
                            (string) $ip,
                            $isChatId ? 'Telegram OTP Verification' : 'Phone SMS OTP Verification'
                        );

                        $telegramService->sendDirectMessage(
                            $userChatId,
                            $alertData['text'],
                            'HTML',
                            $alertData['reply_markup']
                        );
                    }

                    // 3. Security Email Alert if user has an email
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
                } catch (\Throwable $e) {
                    Log::warning('Phone OTP security alert notice: ' . $e->getMessage());
                }
            });

            $redirectUrl = \App\Support\SignedIn::home($user);

            return response()->json([
                'success' => true,
                'message' => 'ផ្ទៀងផ្ទាត់ OTP ត្រឹមត្រូវ! កំពុងនាំអ្នកទៅកាន់ Dashboard...',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'person' => \App\Support\SignedIn::person($user),
                'redirect' => $redirectUrl,
            ]);
        } catch (\Throwable $fatalEx) {
            Log::error('Fatal error in verifyPhoneOtp: ' . $fatalEx->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាបច្ចេកទេសក្នុងការផ្ទៀងផ្ទាត់៖ ' . $fatalEx->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper to detect client browser name from User-Agent string.
     */
    private function getBrowserName(?string $userAgent): string
    {
        if (empty($userAgent)) {
            return 'Web Browser';
        }
        if (str_contains($userAgent, 'Edg/') || str_contains($userAgent, 'Edge/')) {
            return 'Microsoft Edge';
        }
        if (str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera/')) {
            return 'Opera';
        }
        if (str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS/')) {
            return 'Google Chrome';
        }
        if (str_contains($userAgent, 'Firefox/') || str_contains($userAgent, 'FxiOS/')) {
            return 'Mozilla Firefox';
        }
        if (str_contains($userAgent, 'Safari/') && !str_contains($userAgent, 'Chrome/')) {
            return 'Apple Safari';
        }
        return 'Web Browser';
    }
}
