<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SignInCodeService;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class PasswordResetLinkController extends Controller
{
    /** The account behind an email, student code, Telegram name or phone number. Never a part of a number. */
    private function account(string $typed): ?User
    {
        $number = ltrim($typed, '#');

        return User::where('email', $typed)
            ->orWhere('student_code', $typed)
            ->orWhere('telegram_username', ltrim($typed, '@'))
            ->orWhere('telegram_id', $typed)
            ->orWhere('telegram_chat_id', $typed)
            ->when(str_starts_with($typed, '#') && ctype_digit($number), fn ($query) => $query->orWhere('id', (int) $number))
            ->first() ?? (str_contains($typed, '@') ? null : SignInCodeService::accountByPhone($typed));
    }

    private function refuse(Request $request, string $field, string $message, int $status)
    {
        return $request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())
            ? response()->json(['success' => false, 'message' => $message], $status)
            : back()->withErrors([$field => $message]);
    }

    /**
     * Display the password reset link request view.
     */
    public function create()
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Handle an incoming password reset link or verification code request.
     */
    public function store(Request $request, TelegramService $telegramService)
    {
        $input = trim($request->input('email') ?? $request->input('identifier') ?? '');

        if (empty($input)) {
            $msg = 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែល, ID, ឬលេខទូរស័ព្ទ។';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['email' => $msg]);
        }

        $user = $this->account($input);

        if (!$user) {
            $msg = 'រកមិនឃើញគណនីដែលប្រើព័ត៌មាននេះទេ!';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }
            return back()->withErrors(['email' => $msg]);
        }

        $codes = app(SignInCodeService::class);
        if (!$codes->maySend('reset:' . $user->id)) {
            return $this->refuse($request, 'email', SignInCodeService::TOO_MANY_SENDS, 429);
        }

        // Generate 6-digit verification code
        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(5);

        // Store code in database and session for validation (valid for 5 minutes)
        try {
            $user->update([
                'otp_code' => $code,
                'otp_expires_at' => $expiresAt,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('OTP database save note: ' . $e->getMessage());
        }

        session([
            'reset_code'       => $code,
            'reset_user_id'    => $user->id,
            'reset_user_email' => $user->email,
            'reset_expires_at' => $expiresAt->timestamp,
        ]);

        $channel = strtolower(trim($request->input('channel') ?? 'telegram'));
        if (!in_array($channel, ['telegram', 'email'])) {
            $channel = 'telegram';
        }

        $telegramTargetId = $user->telegram_chat_id ?? $user->telegram_id ?? null;
        $hasTelegram = !empty($telegramTargetId);
        $botUsername = $telegramService->getBotUsername();
        $linkTelegramUrl = "https://t.me/{$botUsername}?start=" . ($user->phone ? 'otp_' . \App\Services\PlasGateService::toLocalPhone($user->phone) : 'menu');

        // Somebody who only knows the student code must not learn the address from here.
        $shownEmail = strcasecmp($input, (string) $user->email) === 0 ? $user->email : preg_replace('/(?<=^.).*(?=@)/u', '***', (string) $user->email);

        $sentDirectly = false;
        $sentEmail = false;
        $sentSms = false;

        $plasgate = new \App\Services\PlasGateService();
        $hasPhone = !empty($user->phone);

        if ($channel === 'email') {
            $sentEmail = $this->sendOtpEmail($user, $code);
            $statusMsg = "លេខកូដត្រូវបានផ្ញើទៅអ៊ីមែល {$shownEmail} ហើយ។ បើរកមិនឃើញ សូមមើលក្នុងប្រអប់សារឥតបានការ (Spam)។";
        } else {
            // Channel: Telegram
            if ($hasTelegram) {
                $sentDirectly = $telegramService->sendPasswordResetOtp($user, $code);
            }

            // Also backup to Email as redundancy if user has email
            if (!empty($user->email)) {
                $sentEmail = $this->sendOtpEmail($user, $code);
            }

            // Also deliver via PlasGate SMS if user has phone
            if ($hasPhone && $plasgate->isConfigured()) {
                try {
                    $sentSms = $plasgate->sendOtp($user->phone, $code);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('PlasGate Password Reset SMS note: ' . $e->getMessage());
                }
            }

            $statusMsg = match (true) {
                $sentDirectly => "លេខកូដត្រូវបានផ្ញើទៅ Telegram (@{$botUsername}) របស់អ្នកហើយ។",
                $sentEmail => "គណនីនេះមិនទាន់ភ្ជាប់ Telegram ទេ។ លេខកូដត្រូវបានផ្ញើទៅអ៊ីមែល {$shownEmail} ហើយ។",
                default => 'លេខកូដត្រូវបានផ្ញើជាសារទៅទូរសព្ទរបស់អ្នកហើយ។',
            };
        }

        if (!$sentDirectly && !$sentEmail && !$sentSms) {
            return $this->refuse($request, 'email', $channel === 'email'
                ? 'មិនអាចផ្ញើអ៊ីមែលបានទេ។ សូមព្យាយាមម្តងទៀត ឬជ្រើសរើស Telegram។'
                : 'មិនអាចផ្ញើលេខកូដបានទេ។ សូមព្យាយាមម្តងទៀត ឬជ្រើសរើសអ៊ីមែល។', 503);
        }

        // Also broadcast to admin monitoring channel
        $deliveryNotes = [];
        if ($sentDirectly) $deliveryNotes[] = "✅ Direct Telegram ({$telegramTargetId})";
        if ($sentEmail)    $deliveryNotes[] = "✅ Email ({$user->email})";
        if ($sentSms)      $deliveryNotes[] = "✅ SMS ({$user->phone})";
        if (empty($deliveryNotes)) {
            $deliveryNotes[] = "⏳ Pending user clicking /start in Telegram";
        }

        $telegramService->sendMessage(
            "<b>🔑 PASSWORD RESET REQUEST</b>\n" .
            "----------------------------------------\n" .
            "👤 <b>User:</b> {$user->name} ({$user->email})\n" .
            "📱 <b>Channel:</b> " . strtoupper($channel) . "\n" .
            "🔢 <b>Verification Code (OTP):</b> <code>{$code}</code>\n" .
            "✈️ <b>Delivery:</b> " . implode(', ', $deliveryNotes) . "\n" .
            "⏰ <b>Requested At:</b> " . now()->format('Y-m-d H:i:s') . "\n"
        );

        if (!$sentDirectly && $sentEmail) {
            $channel = 'email';
        }

        $payload = [
            'success'           => true,
            'message'           => $statusMsg,
            'status'            => $statusMsg,
            'channel'           => $channel,
            'sent_to_email'     => $sentEmail,
            'sent_to_telegram'  => $sentDirectly,
            'sent_to_sms'       => $sentSms,
            'has_telegram'      => $hasTelegram,
            'link_telegram_url' => $linkTelegramUrl,
            'telegram_url'      => $linkTelegramUrl,
            'telegram_bot_name' => $botUsername,
        ];

        if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
            return response()->json($payload);
        }

        return back()->with($payload);
    }

    /**
     * Send OTP Verification code to user's email via Resend API / Mail
     */
    protected function sendOtpEmail(User $user, string $code): bool
    {
        return !empty($user->email) && app(SignInCodeService::class)->email($user->email, $code, $user, "{$code} is your E-LMS Password Reset Code");
    }

    /**
     * Verify the entered 6-digit OTP code before displaying new password form.
     */
    public function verifyOtp(Request $request)
    {
        $input = trim($request->input('email') ?? $request->input('identifier') ?? '');
        $code = trim($request->input('code') ?? $request->input('otpCode') ?? '');

        if (empty($input) || empty($code)) {
            $msg = 'សូមបញ្ចូលព័ត៌មានគណនី និងលេខកូដ OTP ៦ ខ្ទង់។';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['code' => $msg]);
        }

        $user = $this->account($input);

        if (!$user) {
            $msg = 'រកមិនឃើញគណនីនេះទេ។';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }
            return back()->withErrors(['code' => $msg]);
        }

        $codes = app(SignInCodeService::class);
        if ($codes->guessedTooOften('reset:' . $user->id)) {
            return $this->refuse($request, 'code', SignInCodeService::TOO_MANY_GUESSES, 429);
        }

        $sessionCode = session('reset_code');
        $sessionUserId = session('reset_user_id');
        $sessionExpiresAt = session('reset_expires_at');

        $isValidOtp = false;

        // 1. Check in database
        if (!empty($user->otp_code) && $user->otp_code === $code) {
            if (!$user->otp_expires_at || $user->otp_expires_at->isFuture()) {
                $isValidOtp = true;
            }
        }

        // 2. Check in session fallback
        if (!$isValidOtp && $sessionCode === $code && $sessionUserId == $user->id) {
            if (!$sessionExpiresAt || now()->timestamp <= $sessionExpiresAt) {
                $isValidOtp = true;
            }
        }

        if (!$isValidOtp) {
            $codes->wrongGuess('reset:' . $user->id);
            $msg = 'លេខកូដ OTP មិនត្រឹមត្រូវ ឬផុតសុពលភាព (៥ នាទី)!';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 400);
            }
            return back()->withErrors(['code' => $msg]);
        }

        session(['reset_otp_verified' => true]);

        $successMsg = 'លេខកូដ OTP ត្រូវបានផ្ទៀងផ្ទាត់ត្រឹមត្រូវ!';

        if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return back()->with([
            'success'            => true,
            'status'             => $successMsg,
            'message'            => $successMsg,
            'reset_otp_verified' => true,
        ]);
    }

    /**
     * Reset user password using verification code.
     */
    public function resetPassword(Request $request)
    {
        $input = trim($request->input('email') ?? $request->input('identifier') ?? '');
        $code = trim($request->input('code') ?? $request->input('otpCode') ?? '');
        $password = $request->input('password') ?? $request->input('newPassword') ?? '';
        $passwordConfirmation = $request->input('password_confirmation') ?? $password;

        if (empty($input) || empty($code) || empty($password)) {
            $msg = 'សូមបញ្ចូលព័ត៌មានឱ្យបានគ្រប់ជ្រុងជ្រោយ (អ៊ីមែល/ID, លេខកូដ OTP, និងពាក្យសម្ងាត់ថ្មី)។';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['email' => $msg]);
        }

        if (strlen($password) < 8) {
            $msg = 'ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច 8 តួអក្សរ។';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['password' => $msg]);
        }

        if ($request->has('password_confirmation') && $password !== $passwordConfirmation) {
            $msg = 'ការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាទេ។';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['password' => $msg]);
        }

        $user = $this->account($input);

        if (!$user) {
            $msg = 'រកមិនឃើញគណនីនេះទេ។';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }
            return back()->withErrors(['email' => $msg]);
        }

        $codes = app(SignInCodeService::class);
        if ($codes->guessedTooOften('reset:' . $user->id)) {
            return $this->refuse($request, 'code', SignInCodeService::TOO_MANY_GUESSES, 429);
        }

        $sessionCode = session('reset_code');
        $sessionUserId = session('reset_user_id');
        $sessionExpiresAt = session('reset_expires_at');

        $isValidOtp = false;

        // 1. Check in database
        if (!empty($user->otp_code) && $user->otp_code === $code) {
            if (!$user->otp_expires_at || $user->otp_expires_at->isFuture()) {
                $isValidOtp = true;
            }
        }

        // 2. Check in session fallback
        if (!$isValidOtp && $sessionCode === $code && $sessionUserId == $user->id) {
            if (!$sessionExpiresAt || now()->timestamp <= $sessionExpiresAt) {
                $isValidOtp = true;
            }
        }

        if (!$isValidOtp) {
            $codes->wrongGuess('reset:' . $user->id);
            $msg = 'លេខកូដ OTP មិនត្រឹមត្រូវ ឬផុតសុពលភាព (៥ នាទី)!';
            if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
                return response()->json(['success' => false, 'message' => $msg], 400);
            }
            return back()->withErrors(['code' => $msg]);
        }

        // Update password and clear OTP
        try {
            $user->update([
                'password'       => Hash::make($password),
                'otp_code'       => null,
                'otp_expires_at' => null,
                'locked_until'   => null,
                'login_attempts' => 0,
            ]);
        } catch (\Throwable $e) {
            $user->update([
                'password'       => Hash::make($password),
                'locked_until'   => null,
                'login_attempts' => 0,
            ]);
        }

        $codes->rightGuess('reset:' . $user->id);

        // Clear reset session
        session()->forget(['reset_code', 'reset_user_id', 'reset_user_email', 'reset_expires_at']);

        $successMsg = 'ប្តូរពាក្យសម្ងាត់បានជោគជ័យ។ សូមចូលដោយពាក្យសម្ងាត់ថ្មី។';

        if ($request->is('api/*') || (!$request->header('X-Inertia') && $request->wantsJson())) {
            return response()->json([
                'success'  => true,
                'message'  => $successMsg,
                'redirect' => '/login',
            ]);
        }

        return redirect('/login')->with('success', $successMsg);
    }
}
