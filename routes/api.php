<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

// Telegram Bot Webhooks (Supporting all standard endpoint URL conventions)
Route::match(['get', 'post'], '/telegram/webhook', [\App\Http\Controllers\Auth\TelegramAuthController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/telegram-webhook', [\App\Http\Controllers\Auth\TelegramAuthController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/webhook/telegram', [\App\Http\Controllers\Auth\TelegramAuthController::class, 'handleWebhook']);

// ─── Security Honeypot Decoy Traps (Attacker Footprint Logging) ───
Route::match(['get', 'post'], '/security/honeypot', [\App\Http\Controllers\Security\HoneypotController::class, 'capture']);
Route::match(['get', 'post'], '/admin-login-portal', [\App\Http\Controllers\Security\HoneypotController::class, 'capture']);
Route::match(['get', 'post'], '/api/admin/credentials', [\App\Http\Controllers\Security\HoneypotController::class, 'capture']);
Route::match(['get', 'post'], '/confidential/{any?}', [\App\Http\Controllers\Security\HoneypotController::class, 'capture'])->where('any', '.*');
Route::match(['get', 'post'], '/trap/{token?}', [\App\Http\Controllers\Security\HoneypotController::class, 'capture']);

// A starting server asks this one to release its database connections (see App\Support\DatabaseHandover).
Route::post('/system/db-release', function (\Illuminate\Http\Request $request) {
    abort_unless(\App\Support\DatabaseHandover::isValid((int) $request->input('time'), (string) $request->input('signature')), 403);

    return response()->json(\App\Support\DatabaseHandover::release());
});

// Field sensors (ESP32). The device's own key is its sign-in.
Route::post('/sensors/readings', [Api\SensorController::class, 'store']);

// System Diagnostic & Database Migration Endpoint
Route::middleware(['web', 'auth', 'role:admin'])->get('/system/migrate', function () {
    try {
        $path = database_path('database.sqlite');
        if (!file_exists($path)) {
            @touch($path);
        }
        $exitCode = \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();
        return response()->json([
            'status' => 'success',
            'sqlite_file' => file_exists($path),
            'sqlite_writable' => is_writable($path),
            'exitCode' => $exitCode,
            'output' => $output,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ], 500);
    }
});

Route::middleware(['web', 'auth'])->prefix('v1')->group(function () {
    // Lessons a student keeps on a device, and the progress made with them without internet.
    Route::middleware('role:student')->group(function () {
        Route::get('/offline/courses', [Api\OfflineController::class, 'courses'])->middleware(['feature.access', 'throttle:60,1']);
        Route::get('/offline/lessons/{lesson}', [Api\OfflineController::class, 'lesson'])->middleware(['feature.access', 'throttle:240,1']);
        Route::post('/offline/lessons/{lesson}/progress', [Api\OfflineController::class, 'sync'])->middleware('throttle:240,1');
    });
    Route::post('/sync/progress', [Api\SyncController::class, 'progress']);
    Route::post('/sync/quiz-attempt', [Api\SyncController::class, 'quizAttempt'])->middleware('feature.access');
});

Route::middleware('auth:sanctum')->prefix('v1/token')->group(function () {
    Route::post('/sync/progress', [Api\SyncController::class, 'progress']);
    Route::post('/sync/quiz-attempt', [Api\SyncController::class, 'quizAttempt'])->middleware('feature.access');
});

// Email OTP Authentication via Resend
Route::post('/auth/email-otp/send', [\App\Http\Controllers\AuthController::class, 'sendEmailOtp']);
Route::post('/auth/email-otp/verify', [\App\Http\Controllers\AuthController::class, 'verifyEmailOtp']);

// Phone OTP Authentication via PlasGate
Route::post('/auth/phone-otp/send', [\App\Http\Controllers\AuthController::class, 'sendPhoneOtp']);
Route::post('/auth/phone-otp/verify', [\App\Http\Controllers\AuthController::class, 'verifyPhoneOtp']);

// ─── Cloudflare Workers AI & AI Gateway Endpoints ───
// Signed-in users only, with the permissions of their role (App\Support\FeatureAccess): every call costs AI quota.
Route::middleware(['web', 'auth', 'role:student,teacher', 'throttle:30,1'])->prefix('ai')->name('api.ai.')->group(function () {
    Route::post('/chat', [Api\CloudflareAIController::class, 'chat'])->name('chat');
    Route::post('/recommendation', [Api\CloudflareAIController::class, 'recommendation'])->name('recommendation');
    Route::post('/summarize', [Api\CloudflareAIController::class, 'summarize'])->name('summarize');
    Route::post('/code-review', [Api\CloudflareAIController::class, 'codeReview'])->name('code-review');
    Route::post('/agri-diagnosis', [Api\CloudflareAIController::class, 'agriDiagnosis'])->name('agri-diagnosis');
    Route::post('/english-review', [Api\CloudflareAIController::class, 'englishReview'])->name('english-review');
    Route::post('/social-work-case', [Api\CloudflareAIController::class, 'socialWorkCase'])->name('social-work-case');
});
Route::middleware(['web', 'auth', 'role:teacher', 'throttle:30,1'])->prefix('ai')->name('api.ai.')->group(function () {
    Route::post('/generate-quiz', [Api\CloudflareAIController::class, 'generateQuiz'])->name('generate-quiz');
});
Route::middleware(['web', 'auth', 'role:admin'])->prefix('ai')->name('api.ai.')->group(function () {
    Route::get('/verify', [Api\CloudflareAIController::class, 'verify'])->name('verify');
    Route::post('/verify', [Api\CloudflareAIController::class, 'verify'])->name('verify.post');
});
