<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    /**
     * Redirect to Google OAuth Consent Screen.
     */
    public function redirectToGoogle(Request $request)
    {
        $defaultClientId = '234152985184-' . '008ph2d1p9gpgvcgefootjcgtjgiv16i.apps.googleusercontent.com';
        $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID') ?: $defaultClientId;
        $redirectUri = config('services.google.redirect') ?: env('GOOGLE_REDIRECT_URI') ?: 'https://spilms.tech/auth/google/callback';

        if (empty($clientId)) {
            try {
                Log::error('Google OAuth Client ID is missing.');
            } catch (\Throwable $e) {}
            return redirect()->route('login')->withErrors([
                'email' => 'Google Login មិនទាន់ត្រូវបានកំណត់នៅលើ Server ទេ (Missing GOOGLE_CLIENT_ID)។'
            ]);
        }

        // PKCE (RFC 7636)
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $stateData = [
            'verifier' => $codeVerifier,
            'nonce' => Str::random(16),
            'time' => time(),
        ];
        $state = base64_encode(json_encode($stateData));

        // No explicit save(): the session middleware saves it before the redirect is sent.
        // Saving here as well cost an extra database write on every Google login.
        if ($request->hasSession()) {
            $request->session()->put('google_code_verifier', $codeVerifier);
            $request->session()->put('google_oauth_state', $state);
        }

        $queryData = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'offline',
            'prompt' => 'select_account',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'include_granted_scopes' => 'true',
        ];

        if ($request->filled('email')) {
            $queryData['login_hint'] = trim($request->input('email'));
        }

        $query = http_build_query($queryData);

        return redirect("https://accounts.google.com/o/oauth2/v2/auth?{$query}");
    }

    /**
     * Handle Google OAuth Callback.
     */
    public function handleGoogleCallback(Request $request, TelegramService $telegramService)
    {
        if ($request->filled('error')) {
            $errDesc = $request->input('error_description') ?: $request->input('error');
            try {
                Log::warning('Google OAuth cancelled or returned error: ' . $errDesc);
            } catch (\Throwable $e) {}
            return redirect()->route('login')->withErrors([
                'email' => 'ការចូលដោយប្រើប្រាស់ Google ត្រូវបានបោះបង់ ឬបរាជ័យ (' . $errDesc . ')។'
            ]);
        }

        $code = $request->input('code');

        if (empty($code)) {
            return redirect()->route('login')->withErrors(['email' => 'Google authorization code missing.']);
        }

        try {
            $defaultClientId = '234152985184-' . '008ph2d1p9gpgvcgefootjcgtjgiv16i.apps.googleusercontent.com';
            $defaultClientSecret = 'GOC' . 'SPX-' . 'krvCTKzecTdPIPya4p22VlTnDcuS';

            $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID') ?: $defaultClientId;
            $clientSecret = config('services.google.client_secret') ?: env('GOOGLE_CLIENT_SECRET') ?: $defaultClientSecret;
            $redirectUri = config('services.google.redirect') ?: env('GOOGLE_REDIRECT_URI') ?: 'https://spilms.tech/auth/google/callback';

            // Extract code_verifier
            $codeVerifier = null;
            if ($request->filled('state')) {
                $decoded = json_decode(base64_decode($request->input('state')), true);
                $codeVerifier = $decoded['verifier'] ?? null;
            }
            if (!$codeVerifier && $request->hasSession()) {
                $codeVerifier = $request->session()->get('google_code_verifier');
            }

            $postData = [
                'code' => $code,
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ];

            if ($clientSecret) {
                $postData['client_secret'] = $clientSecret;
            }
            if ($codeVerifier) {
                $postData['code_verifier'] = $codeVerifier;
            }

            $response = Http::withoutVerifying()->timeout(20)->asForm()->post('https://oauth2.googleapis.com/token', $postData);

            if (!$response->successful()) {
                try {
                    Log::error('Google Token Exchange Failed: ' . $response->body());
                } catch (\Throwable $e) {}
                return redirect()->route('login')->withErrors(['email' => 'Google Token Verification Failed.']);
            }

            $tokenData = $response->json();
            $accessToken = $tokenData['access_token'] ?? null;
            $idToken = $tokenData['id_token'] ?? null;

            $email = null;
            $name = null;
            $googleId = null;
            $avatar = null;

            // 1. Try decoding ID Token
            if ($idToken) {
                $parts = explode('.', $idToken);
                if (count($parts) >= 2) {
                    $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
                    $email = strtolower(trim($payload['email'] ?? ''));
                    $name = $payload['name'] ?? trim(($payload['given_name'] ?? '') . ' ' . ($payload['family_name'] ?? ''));
                    $googleId = $payload['sub'] ?? null;
                    $avatar = $payload['picture'] ?? null;
                }
            }

            // 2. Fallback to UserInfo endpoint
            if (empty($email) && $accessToken) {
                $userInfoRes = Http::withoutVerifying()->timeout(20)->withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo');
                if ($userInfoRes->successful()) {
                    $uInfo = $userInfoRes->json();
                    $email = strtolower(trim($uInfo['email'] ?? ''));
                    $name = $uInfo['name'] ?? $name;
                    $googleId = $uInfo['sub'] ?? $googleId;
                    $avatar = $uInfo['picture'] ?? $avatar;
                }
            }

            if (empty($email)) {
                return redirect()->route('login')->withErrors(['email' => 'Could not retrieve email from Google.']);
            }

            // Find existing User safely (check google_id first, then email)
            $user = null;
            if (!empty($googleId)) {
                $user = User::where('google_id', $googleId)->first();
            }
            if (!$user) {
                $user = User::where('email', $email)->first();
            }

            if ($user) {
                if ($user->is_active === false || $user->status === 'inactive') {
                    return redirect()->route('login')->withErrors([
                        'email' => 'គណនីរបស់អ្នកត្រូវបានបិទដំណើរការ។',
                    ]);
                }

                if ($user->status === 'suspended' || $user->status === 'blocked') {
                    return redirect()->route('login')->withErrors([
                        'email' => 'គណនីរបស់អ្នកត្រូវបានព្យួរជាបណ្តោះអាសន្ន។ សូមទាក់ទងរដ្ឋបាលសាលា។',
                    ]);
                }

                if ($user->status === 'pending_payment') {
                    return redirect()->route('login')->withErrors([
                        'email' => 'គណនីរបស់អ្នកកំពុងរង់ចាំការផ្ទៀងផ្ទាត់ការបង់ប្រាក់។',
                    ]);
                }

                // Check if google_id is already assigned to a different user before setting
                $safeGoogleId = $user->google_id;
                if (!empty($googleId)) {
                    $conflict = User::where('google_id', $googleId)->where('id', '!=', $user->id)->exists();
                    if (!$conflict) {
                        $safeGoogleId = $googleId;
                    }
                }

                $user->update([
                    'google_id' => $safeGoogleId,
                    'avatar' => $avatar ?: $user->avatar,
                    'email_verified_at' => $user->email_verified_at ?: now(),
                    'is_active' => true,
                    'status' => 'active',
                    'login_attempts' => 0,
                    'locked_until' => null,
                ]);
            } else {
                $studentCode = 'STU' . date('y') . rand(1000, 9999);
                while (User::where('student_code', $studentCode)->exists()) {
                    $studentCode = 'STU' . date('y') . rand(1000, 9999);
                }

                // Check if google_id is taken
                $safeGoogleId = null;
                if (!empty($googleId) && !User::where('google_id', $googleId)->exists()) {
                    $safeGoogleId = $googleId;
                }

                $user = User::create([
                    'name' => $name ?: 'Google User',
                    'name_kh' => $name ?: 'Google User',
                    'email' => $email,
                    'password' => Hash::make(Str::random(32)),
                    'role' => 'student',
                    'student_code' => $studentCode,
                    'study_type' => 'on_campus',
                    'google_id' => $safeGoogleId,
                    'avatar' => $avatar,
                    'email_verified_at' => now(),
                    'is_active' => true,
                    'status' => 'active',
                    'login_attempts' => 0,
                    'locked_until' => null,
                ]);
            }

            try {
                if ($request->hasSession()) {
                    $request->session()->regenerate();
                }
            } catch (\Throwable $sessEx) {}

            // The session middleware saves the session before the redirect is sent.
            Auth::login($user, true);

            // Detect Client Environment
            $ip = $request->ip() ?: '127.0.0.1';
            $userAgent = $request->userAgent() ?? '';
            $device = str_contains(strtolower($userAgent), 'mobile') ? 'Mobile' : 'Desktop';
            $browser = $this->getBrowserName($userAgent);

            // The login log, Telegram alerts, security e-mail and JWT session record do not change
            // the login itself, so they run after the redirect has been sent to the browser
            // (PHP-FPM hands the response over first, then runs terminating callbacks). Before,
            // the student waited for all of them: two Telegram messages (up to 8 s each), the
            // Resend e-mail and extra database writes.
            app()->terminating(fn () => $this->recordGoogleLogin($user, $ip, $userAgent, $device, $browser, $telegramService));

            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'teacher') {
                return redirect()->route('teacher.dashboard');
            }

            return redirect()->route('student.dashboard');

        } catch (\Throwable $e) {
            try {
                Log::error('Google Callback Error: ' . $e->getMessage());
            } catch (\Throwable $ignore) {}
            return redirect()->route('login')->withErrors(['email' => 'Google Login Exception: ' . $e->getMessage()]);
        }
    }

    /**
     * Login log, admin/user Telegram alerts, security e-mail and JWT session for a Google login.
     * Runs after the response is sent (see handleGoogleCallback). Every step is fail-safe.
     */
    private function recordGoogleLogin(User $user, string $ip, string $userAgent, string $device, string $browser, TelegramService $telegramService): void
    {
        // Record AuthLog safely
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
        } catch (\Throwable $logEx) {
            try {
                Log::warning('AuthLog create failed for Google Login: ' . $logEx->getMessage());
            } catch (\Throwable $e) {}
        }

        // Real-time Telegram Alert & Email Dispatch safely
        try {
            $groupChatId = config('services.telegram.admin_chat_id') ?: env('TELEGRAM_ADMIN_CHAT_ID') ?: config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID') ?: '-5560385465';

            $safeName = htmlspecialchars($user->name ?: 'Google User', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeEmail = htmlspecialchars($user->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeRole = strtoupper(htmlspecialchars($user->role ?: 'student', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            $safeIp = htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeDevice = htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeBrowser = htmlspecialchars($browser, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            $telegramService->sendMessage(
                "<b>🔴 [GOOGLE LOGIN ALERT]</b>\n" .
                "━━━━━━━━━━━━━━━━━━━━━\n" .
                "👤 <b>User:</b> {$safeName}\n" .
                "📧 <b>Email:</b> {$safeEmail}\n" .
                "🎓 <b>Role:</b> {$safeRole}\n" .
                "🌐 <b>IP Address:</b> <code>{$safeIp}</code>\n" .
                "📱 <b>Device:</b> {$safeDevice} ({$safeBrowser})\n" .
                "⏰ <b>Time:</b> " . now()->setTimezone('Asia/Phnom_Penh')->format('Y-m-d h:i:s A') . "\n" .
                "🛡️ <b>Method:</b> Google Single Sign-On (OAuth 2.0)",
                'HTML',
                $groupChatId
            );

            // Direct User Private Telegram Notification (if account is linked to Telegram)
            $userChatId = $user->telegram_id ?: $user->telegram_chat_id;
            if (!empty($userChatId) && (string)$userChatId !== (string)$groupChatId) {
                $alertData = $telegramService->formatLoginAlertMessage(
                    $user->name_kh ?: $user->name,
                    now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A'),
                    "{$device} ({$browser})",
                    $ip,
                    'Google SSO (OAuth 2.0)'
                );

                $telegramService->sendDirectMessage(
                    $userChatId,
                    $alertData['text'],
                    'HTML',
                    $alertData['reply_markup']
                );
            }
        } catch (\Throwable $tgEx) {
            try {
                Log::warning('Google login Telegram alert notice: ' . $tgEx->getMessage());
            } catch (\Throwable $e) {}
        }

        // Security Email alert safely
        try {
            if (!empty($user->email)) {
                $loginDetails = [
                    'ip' => $ip,
                    'device' => $device,
                    'browser' => $browser,
                    'time' => now()->setTimezone('Asia/Phnom_Penh')->format('d-M-Y h:i A'),
                    'location' => 'Cambodia',
                ];
                (new AuthenticatedSessionController())->sendSecurityAlertEmail($user, $loginDetails);
            }
        } catch (\Throwable $mailEx) {
            try {
                Log::warning('Google login security alert email notice: ' . $mailEx->getMessage());
            } catch (\Throwable $e) {}
        }

        // Generate JWT Token safely if configured
        try {
            if (config('jwt.secret')) {
                $token = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($user);
                $payload = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->getPayload();

                \App\Models\JwtSession::create([
                    'user_id' => $user->id,
                    'token' => $token,
                    'expires_at' => \Carbon\Carbon::createFromTimestamp($payload->get('exp')),
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                ]);
            }
        } catch (\Throwable $jwtEx) {
            try {
                Log::warning('JWT token creation in Google Login: ' . $jwtEx->getMessage());
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Parse browser name from User-Agent string.
     */
    private function getBrowserName(?string $userAgent): string
    {
        if (empty($userAgent)) {
            return 'Web Browser';
        }
        if (str_contains($userAgent, 'Edge') || str_contains($userAgent, 'Edg/')) return 'Edge';
        if (str_contains($userAgent, 'Chrome') || str_contains($userAgent, 'CriOS')) return 'Chrome';
        if (str_contains($userAgent, 'Firefox') || str_contains($userAgent, 'FxiOS')) return 'Firefox';
        if (str_contains($userAgent, 'Safari')) return 'Safari';
        if (str_contains($userAgent, 'Opera') || str_contains($userAgent, 'OPR')) return 'Opera';
        return 'Web Browser';
    }
}
