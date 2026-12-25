<?php

// Prints a session cookie of the seeded student for the browser tests. Works only on a developer's own database.

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Auth;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = config('database.connections.'.config('database.default'));
if (PHP_SAPI !== 'cli' || ! $app->environment('local', 'testing') || ! in_array($database['host'] ?? '127.0.0.1', ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "The browser tests run only on a local database.\n");
    exit(1);
}

$student = User::where('email', 'student@elms.com')->where('role', 'student')->firstOrFail();
$guard = Auth::guard('web');
$session = app('session')->driver();
$session->setId(null);
$session->start();
$session->put($guard->getName(), $student->id);
$session->put('password_hash_web', $guard->hashPasswordForCookie($student->getAuthPassword()));
$session->save();

$name = config('session.cookie');
echo json_encode([
    'name' => $name,
    'value' => rawurlencode(encrypt(CookieValuePrefix::create($name, app('encrypter')->getKey()).$session->getId(), false)),
]);
