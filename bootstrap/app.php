<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        // Outermost, so its timing includes the session read/write done by StartSession.
        $middleware->prepend(\App\Http\Middleware\ServerTiming::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->encryptCookies(except: [
            'elms_lang',
        ]);
        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
        $middleware->alias([
            'throttle' => \App\Http\Middleware\ThrottleEachRoute::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
            'feature.access' => \App\Http\Middleware\EnsureFeatureAccess::class,
            'admin.guard' => \App\Http\Middleware\GuardAdmin::class,
            'first.questions' => \App\Http\Middleware\AskFirstQuestions::class,
            'own.program' => \App\Http\Middleware\EnsureOwnProgramLab::class,
            'keep.program' => \App\Http\Middleware\KeepOwnProgram::class,
            'own.course' => \App\Http\Middleware\EnsureOwnCourse::class,
        ]);
        $middleware->preventRequestForgery(except: [
            // POST auth/telegram is protected by Telegram's signature. The QR routes under
            // auth/telegram/* (qr-init, confirm-sheet/submit) need the CSRF token; their pages send it.
            'auth/telegram',
            'api/auth/telegram',
            'api/auth/telegram/*',
            'api/telegram/*',
            'api/telegram-webhook',
            'api/webhook/telegram',
            'telegram/*',
            'telegram-webhook',
            'webhook/telegram',
            'auth/clerk',
            'auth/clerk/*',
            'auth/google',
            'auth/google/*',
            'auth/email-otp/*',
            'auth/email-otp',
            'api/auth/email-otp/*',
            'api/auth/email-otp',
            'auth/phone-otp/*',
            'auth/phone-otp',
            'api/auth/phone-otp/*',
            'api/auth/phone-otp',
            'api/auth/multi-account/*',
            'api/auth/multi-account',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || (($request->is('teacher/submissions/*') || $request->is('teacher/assignments/*') || $request->is('teacher/quizzes/*') || $request->is('teacher/questions/*') || $request->is('teacher/quiz-attempts*') || $request->is('teacher/messages/*', 'teacher/ai/*', 'teacher/practice-work/*', 'teacher/sensors', 'teacher/sensors/*')) && $request->expectsJson())
                || (($request->is('student/messages/*', 'student/certificates/check', 'student/my-courses/studying', 'student/courses/*/path') || $request->is('student/assignments/*') || $request->is('student/quiz/*') || $request->is('student/ai/*') || $request->is('student/ai-path/*') || $request->is('student/practice-lab/*') || $request->is('student/portfolio', 'student/portfolio/*', 'student/skill-practice/*') || $request->is('student/goals', 'student/progress/goals/*') || $request->is('student/goals/*')) && $request->expectsJson()),
        );
    })->create();
