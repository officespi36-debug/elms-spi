<?php

// Writes local.env.json: a signed-in session of the seed student for the local checks, and a chat of another student.
// It only works on this computer's own database, and the file it writes is not kept in git.

use App\Models\AiConversation;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$host = (string) config('database.connections.'.config('database.default').'.host');
if (! in_array($host, ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Refused: the database is not on this computer ({$host}).\n");
    exit(1);
}

$user = User::where('email', 'student@elms.com')->first();
$other = User::where('role', 'student')->where('email', '!=', 'student@elms.com')->first();
if (! $user || ! $other) {
    fwrite(STDERR, "The local database needs student@elms.com and one more student.\n");
    exit(1);
}
$chat = AiConversation::firstOrCreate(['user_id' => $other->id, 'title' => 'SECRET'], ['last_message_at' => now()]);

$session = app('session')->driver();
$session->setId(Str::random(40));
$session->start();
$session->put(Auth::guard('web')->getName(), $user->id);
$session->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword()));
$session->save();
$name = config('session.cookie');
$cookie = rawurlencode(encrypt(CookieValuePrefix::create($name, app('encrypter')->getKey()).$session->getId(), false));

$values = ['base' => 'http://127.0.0.1:'.($argv[1] ?? '8181'), 'session' => "{$name}={$cookie}", 'other' => (string) $chat->id];
file_put_contents(__DIR__.'/local.env.json', json_encode([
    'name' => 'local',
    'values' => array_map(fn ($key) => ['key' => $key, 'value' => $values[$key], 'enabled' => true], array_keys($values)),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Ready.\n";
