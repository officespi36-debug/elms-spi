<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Every way to sign in. Nothing here reaches a real person: the keys are emptied and Telegram is a stand-in. */
class SignInMethodsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'hook-secret';

    private const CHAT = 700111222;

    /** @var array<int, array{0: string, 1: string}> what the bot sent by itself */
    private array $direct = [];

    private int $emailStatus = 200;

    private array $telegramChat = [];

    private ?string $telegramPhoto = null;

    private bool $telegramPhotoListed = true;

    /** @var array<string, array<string, mixed>> */
    private array $oauth = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['RESEND_API_KEY', 'PLASGATE_PRIVATE_KEY', 'PLASGATE_SECRET_KEY', 'TELEGRAM_GATEWAY_TOKEN', 'TELEGRAM_BOT_TOKEN'] as $key) {
            $_ENV[$key] = $_SERVER[$key] = '';
            putenv($key.'=');
        }
        config([
            'services.resend.key' => 'test-key', 'services.plasgate.private_key' => '', 'services.plasgate.secret_key' => '',
            'services.telegram_gateway.token' => '', 'services.telegram.webhook_secret' => self::SECRET,
            'services.telegram.bot_username' => 'test_bot',
        ]);

        $this->partialMock(TelegramService::class, function ($mock) {
            $mock->shouldReceive('getBotToken')->andReturn('1:test');
            $mock->shouldReceive('getBotUsername')->andReturn('test_bot');
            $mock->shouldReceive('sendMessage', 'sendAdminLoginAlert', 'editMessageText', 'expireOtpMessage', 'notifyNewStudentRegistration')->andReturn(true);
            $keep = function ($chat, $text) {
                $this->direct[] = [(string) $chat, $text];

                return true;
            };
            $mock->shouldReceive('sendDirectMessage')->andReturnUsing($keep);
            $mock->shouldReceive('sendDirectMessageWithId')->andReturnUsing(fn ($chat, $text) => $keep($chat, $text) ? 5 : null);
            $mock->shouldReceive('sendPasswordResetOtp')->andReturnUsing(fn ($user, $code) => $keep($user->telegram_chat_id, $code));
        });

        Http::preventStrayRequests();
        Http::fake(function ($request) {
            foreach ($this->oauth as $address => $answer) {
                if (str_starts_with($request->url(), $address)) {
                    return Http::response($answer);
                }
            }

            return match (true) {
                str_contains($request->url(), 'api.resend.com') => Http::response(['id' => 'x'], $this->emailStatus),
                str_contains($request->url(), 'getChat') => Http::response(['ok' => true, 'result' => $this->telegramChat + ['first_name' => 'Sok', 'last_name' => 'Dara']]),
                $this->telegramPhoto && str_contains($request->url(), 'getUserProfilePhotos') => Http::response(['ok' => true, 'result' => ['photos' => $this->telegramPhotoListed ? [[['file_id' => 'f', 'width' => 320]]] : []]]),
                $this->telegramPhoto && str_contains($request->url(), 'getFile') => Http::response(['ok' => true, 'result' => ['file_path' => 'photos/f.png']]),
                $this->telegramPhoto && str_contains($request->url(), '/file/bot') => Http::response($this->telegramPhoto),
                str_contains($request->url(), 'api.telegram.org') => Http::response(['ok' => true, 'result' => ['message_id' => 1]]),
                default => Http::response([], 404),
            };
        });
    }

    private function person(array $with = []): User
    {
        return User::factory()->createOne($with + ['role' => 'student', 'is_active' => true, 'status' => 'active']);
    }

    /** The six digits in the last email sent to this address. */
    private function emailedCode(string $to): ?string
    {
        $mail = Http::recorded(fn ($r) => str_contains($r->url(), 'resend.com') && in_array($to, (array) $r['to'], true) && str_contains((string) ($r['text'] ?? ''), 'Your code'))->last();

        return $mail && preg_match('/Your code: (\d{6})/', $mail[0]['text'], $m) ? $m[1] : null;
    }

    private function bot(array $update, ?string $secret = self::SECRET)
    {
        $from = ['id' => self::CHAT, 'first_name' => 'Sok', 'username' => 'sok_test'];
        $chat = ['id' => self::CHAT, 'type' => 'private'];
        $body = isset($update['data'])
            ? ['callback_query' => ['id' => '1', 'from' => $from, 'message' => ['chat' => $chat], 'data' => $update['data']]]
            : ['message' => $update + ['from' => $from, 'chat' => $chat]];

        return $this->postJson('/api/telegram/webhook', $body, $secret ? ['X-Telegram-Bot-Api-Secret-Token' => $secret] : []);
    }

    /** What the bot answered last in the chat. */
    private function botAnswer(): string
    {
        $last = Http::recorded(fn ($r) => str_ends_with($r->url(), '/sendMessage'))->last();

        return $last ? $last[0]['text'].' '.json_encode($last[0]['reply_markup'] ?? null, JSON_UNESCAPED_UNICODE) : '';
    }

    public function test_an_email_code_signs_a_new_person_in(): void
    {
        $this->postJson('/auth/email-otp/send', ['email' => 'New.Person@example.com'])->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('users', ['email' => 'new.person@example.com']);

        $code = $this->emailedCode('new.person@example.com');
        $this->assertNotNull($code);
        $this->postJson('/auth/email-otp/verify', ['email' => 'new.person@example.com', 'otp' => $code])->assertOk()->assertJson(['success' => true]);
        $this->assertAuthenticatedAs(User::where('email', 'new.person@example.com')->first());
    }

    public function test_the_page_is_told_when_the_email_could_not_be_sent(): void
    {
        $this->emailStatus = 403;
        $this->postJson('/auth/email-otp/send', ['email' => 'a@example.com'])->assertStatus(503)->assertJson(['success' => false]);
    }

    public function test_codes_cannot_be_guessed_or_asked_for_without_end(): void
    {
        $user = $this->person();
        $this->postJson('/auth/email-otp/send', ['email' => $user->email])->assertOk();
        $code = $this->emailedCode($user->email);
        $wrong = $code === '111111' ? '222222' : '111111';
        for ($i = 0; $i < 6; $i++) {
            $this->assertNotSame(200, $this->postJson('/auth/email-otp/verify', ['email' => $user->email, 'otp' => $wrong])->status());
        }
        $this->postJson('/auth/email-otp/verify', ['email' => $user->email, 'otp' => $code])->assertStatus(429);
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/auth/email-otp/send', ['email' => 'many@example.com'])->assertOk();
        }
        $this->postJson('/auth/email-otp/send', ['email' => 'many@example.com'])->assertStatus(429);
    }

    public function test_a_blocked_account_stays_out_whatever_the_way(): void
    {
        $user = $this->person(['status' => 'suspended', 'phone' => '012345678', 'telegram_chat_id' => (string) self::CHAT, 'telegram_id' => (string) self::CHAT]);
        $this->postJson('/auth/email-otp/send', ['email' => $user->email])->assertStatus(403);
        $this->postJson('/auth/phone-otp/send', ['phone' => '012 345 678'])->assertStatus(403);

        $token = $this->postJson('/auth/telegram/qr-init')->assertOk()->json('token');
        $this->bot(['data' => 'approve_qr_'.$token])->assertOk();
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertOk();
        $this->assertGuest();
        $this->assertSame('suspended', $user->refresh()->status);
    }

    public function test_telegram_asks_first_and_then_signs_this_browser_in(): void
    {
        $start = $this->postJson('/auth/telegram/qr-init')->assertOk();
        $token = $start->json('token');
        $this->assertSame('https://t.me/test_bot?start=login_'.$token, $start->json('bot_link'));
        // The same browser all the way: only the one that asked is signed in.
        $name = config('session.cookie');
        $this->withCredentials()->withCookie($name, $start->getCookie($name)->getValue());
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertJson(['status' => 'pending']);

        $this->bot(['text' => '/start login_'.$token])->assertOk();
        $this->assertStringContainsString('approve_qr_'.$token, $this->botAnswer());
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertJson(['status' => 'pending']);

        $this->bot(['data' => 'approve_qr_'.$token])->assertOk();
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertJson(['status' => 'approved', 'redirect' => '/welcome']);
        $this->assertAuthenticatedAs(User::where('telegram_chat_id', (string) self::CHAT)->first());
    }

    public function test_a_chat_linked_to_somebody_else_can_open_its_own_account_and_stays_there(): void
    {
        $other = $this->person(['name' => 'mengy', 'name_kh' => 'khun', 'email' => 'khunmeng@example.com', 'phone' => '0964000111',
            'telegram_id' => (string) self::CHAT, 'telegram_chat_id' => (string) self::CHAT, 'telegram_username' => 'sok_test']);
        \App\Models\Setting::set('tg_phone_'.self::CHAT, '0964000111');
        \App\Models\Setting::set('phone_tg_0964000111', (string) self::CHAT);
        $ask = function () {
            $start = $this->postJson('/auth/telegram/qr-init')->assertOk();
            $name = config('session.cookie');
            $this->withCredentials()->withCookie($name, $start->getCookie($name)->getValue());
            $this->bot(['text' => '/start login_'.$start->json('token')])->assertOk();

            return $start->json('token');
        };

        // The bot says whose account would open, and offers the person's own.
        $token = $ask();
        foreach (['khun', 'kh******@example.com', 'approve_qr_'.$token, 'approve_own_'.$token] as $part) {
            $this->assertStringContainsString($part, $this->botAnswer());
        }
        $this->bot(['data' => 'approve_own_'.$token])->assertOk();
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertJson(['status' => 'approved', 'person' => ['name' => 'Sok']]);
        $own = User::where('telegram_chat_id', (string) self::CHAT)->sole();
        $this->assertNotSame($other->id, $own->id);
        $this->assertAuthenticatedAs($own);
        $this->assertNull($other->refresh()->telegram_id);

        // Neither /start, nor the phone of the other account, nor its phone code brings the old link back.
        $this->bot(['text' => '/start'])->assertOk();
        $this->bot(['contact' => ['phone_number' => '855964000111', 'user_id' => self::CHAT]])->assertOk();
        $this->bot(['text' => '/start'])->assertOk();
        $this->assertSame($own->id, User::where('telegram_chat_id', (string) self::CHAT)->sole()->id);
        \Illuminate\Support\Facades\Cache::put('otp_phone_0964000111', '123456', 300);
        $this->post('/logout');
        $this->postJson('/auth/phone-otp/verify', ['phone' => '0964000111', 'otp' => '123456'])->assertOk();
        $this->assertAuthenticatedAs($other);
        $this->assertSame($own->id, User::where('telegram_chat_id', (string) self::CHAT)->sole()->id);

        // The next time there is nothing to choose. (The bot takes five messages in five seconds.)
        $this->travel(6)->seconds();
        $this->post('/logout');
        $token = $ask();
        $this->assertStringNotContainsString('approve_own_', $this->botAnswer());
        $this->bot(['data' => 'approve_qr_'.$token])->assertOk();
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertJson(['status' => 'approved']);
        $this->assertAuthenticatedAs($own->refresh());
    }

    public function test_after_unlink_the_old_phone_does_not_link_again_and_the_own_account_is_found(): void
    {
        $own = $this->person(['email' => 'tg_'.self::CHAT.'@spilms.tech']);
        $other = $this->person(['phone' => '0964000111', 'telegram_id' => (string) self::CHAT, 'telegram_chat_id' => (string) self::CHAT, 'telegram_username' => 'sok_test']);
        \App\Models\Setting::set('tg_phone_'.self::CHAT, '0964000111');
        $this->bot(['text' => '/unlink'])->assertOk();
        $this->bot(['text' => '/start'])->assertOk();
        $this->assertNull($other->refresh()->telegram_chat_id);

        // The account made earlier opens again instead of failing on its address.
        $token = $this->postJson('/auth/telegram/qr-init')->json('token');
        $this->bot(['data' => 'approve_qr_'.$token])->assertOk();
        $this->assertSame((string) self::CHAT, (string) $own->refresh()->telegram_chat_id);

        // Sharing the phone on purpose still links the account that has it.
        $this->bot(['contact' => ['phone_number' => '855964000111', 'user_id' => self::CHAT]])->assertOk();
        $this->assertSame((string) self::CHAT, (string) $other->refresh()->telegram_chat_id);
    }

    public function test_a_message_that_is_not_from_telegram_signs_nobody_in(): void
    {
        $token = $this->postJson('/auth/telegram/qr-init')->json('token');
        $this->bot(['data' => 'approve_qr_'.$token], 'wrong')->assertStatus(403);
        $this->bot(['data' => 'approve_qr_'.$token], null);
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertJson(['status' => 'pending']);
        $this->getJson('/auth/telegram/qr-status?token=nothing')->assertJson(['status' => 'expired']);
    }

    public function test_a_phone_code_goes_to_the_linked_telegram_chat(): void
    {
        $user = $this->person(['phone' => '+855 12 345 678', 'telegram_chat_id' => (string) self::CHAT]);
        $this->postJson('/auth/phone-otp/send', ['phone' => '012 345 678'])->assertOk()->assertJson(['has_telegram_dm' => true]);
        $this->assertSame((string) self::CHAT, end($this->direct)[0]);
        preg_match('/<code>(\d{6})<\/code>/', end($this->direct)[1], $m);
        $this->postJson('/auth/phone-otp/verify', ['phone' => '012345678', 'otp' => $m[1]])->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_phone_without_telegram_gets_its_code_from_the_bot_after_sharing_the_number(): void
    {
        $sent = $this->postJson('/auth/phone-otp/send', ['phone' => '012 345 679'])->assertOk()->assertJson(['has_telegram_dm' => false, 'sms_delivered' => false]);
        $this->assertSame('https://t.me/test_bot?start=otp_012345679', $sent->json('bot_otp_link'));

        $this->bot(['text' => '/start otp_012345679'])->assertOk();
        $this->assertDoesNotMatchRegularExpression('/<code>\d{6}<\/code>/', $this->botAnswer());

        $this->bot(['contact' => ['phone_number' => '85512345679', 'user_id' => self::CHAT]])->assertOk();
        $said = $this->botAnswer().implode(' ', array_column($this->direct, 1));
        $this->assertMatchesRegularExpression('/<code>\d{6}<\/code>/', $said);
        preg_match('/<code>(\d{6})<\/code>/', $said, $m);
        $this->postJson('/auth/phone-otp/verify', ['phone' => '012 345 679', 'otp' => $m[1]])->assertOk();
        $this->assertAuthenticated();
        $this->assertSame('012345679', auth()->user()->phone);
    }

    public function test_github_and_google_sign_in(): void
    {
        $this->oauth = [
            'https://github.com/login/oauth/access_token' => ['access_token' => 'gh'],
            'https://api.github.com/user/emails' => [['email' => 'dev@example.com', 'primary' => true, 'verified' => true]],
            'https://api.github.com/user' => ['id' => 99, 'login' => 'dev', 'name' => 'Dev', 'email' => null, 'avatar_url' => 'https://avatars.example/dev.png'],
        ];
        parse_str(parse_url($this->get('/auth/github/redirect')->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->get('/auth/github/callback?'.http_build_query(['code' => 'c', 'state' => $query['state']]))
            ->assertOk()->assertInertia(fn ($page) => $page->component('Auth/SignedIn')->where('to', '/welcome')->where('person.photo', 'https://avatars.example/dev.png'));
        // Once the first questions are answered or put off, the dashboard opens directly.
        $this->post('/welcome/later');
        $this->assertSame('/student/dashboard', \App\Support\SignedIn::home(auth()->user()));
        $this->assertSame('dev@example.com', auth()->user()?->email);

        $this->post('/logout');
        $this->get('/auth/github/callback?code=c&state=forged')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_google_shows_the_person_with_their_own_picture(): void
    {
        $part = fn (array $x) => rtrim(strtr(base64_encode(json_encode($x)), '+/', '-_'), '=');
        $google = 'https://lh3.googleusercontent.com/a/one=s96-c';
        $signIn = function () use ($part, $google) {
            $this->oauth = ['https://oauth2.googleapis.com/token' => ['access_token' => 'g', 'id_token' => $part([]).'.'.$part(['email' => 'g@example.com', 'name' => 'Gina', 'sub' => '42', 'picture' => $google, 'email_verified' => true]).'.x']];
            parse_str(parse_url($this->get('/auth/google/redirect')->headers->get('Location'), PHP_URL_QUERY), $query);

            return $this->get('/auth/google/callback?'.http_build_query(['code' => 'c', 'state' => $query['state'] ?? '']));
        };
        $signIn()->assertOk()->assertInertia(fn ($page) => $page->component('Auth/SignedIn')->where('person.photo', $google)->where('person.name', 'Gina'));

        // A picture uploaded here is not replaced by the next sign-in.
        $user = auth()->user();
        $user->update(['avatar' => '/user/'.$user->id.'/avatar?v=1']);
        $this->post('/logout');
        $signIn()->assertOk();
        $this->assertSame('/user/'.$user->id.'/avatar?v=1', $user->refresh()->avatar);
    }

    public function test_telegram_brings_the_profile_picture(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->telegramPhoto = $png;
        $token = $this->postJson('/auth/telegram/qr-init')->json('token');
        $this->bot(['data' => 'approve_qr_'.$token])->assertOk();
        $user = User::where('telegram_chat_id', (string) self::CHAT)->first();
        $this->assertStringStartsWith('/user/'.$user->id.'/avatar', (string) $user->avatar);
        $this->assertSame($png, $this->get($user->avatar)->assertOk()->getContent());
    }

    public function test_the_picture_in_the_chat_is_used_and_shown_without_a_name(): void
    {
        $this->telegramPhoto = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->telegramPhotoListed = false;
        $this->telegramChat = ['first_name' => '🌸', 'last_name' => '', 'photo' => ['big_file_id' => 'b']];
        $user = $this->person(['name' => 'Telegram User 1', 'name_kh' => 'Telegram User 1', 'telegram_chat_id' => '601']);
        $this->actingAs($user)->get('/welcome')->assertOk()
            ->assertInertia(fn ($page) => $page->where('person.name', '')->where('person.photo', $user->refresh()->avatar_url));
        $this->assertStringStartsWith('/user/'.$user->id.'/avatar', (string) $user->avatar);
    }

    public function test_a_number_given_as_a_name_becomes_the_telegram_name(): void
    {
        $user = $this->person(['name' => 'Telegram User 4981', 'name_kh' => 'Telegram User 4981', 'telegram_chat_id' => (string) self::CHAT]);
        $this->actingAs($user)->get('/welcome')->assertOk()->assertInertia(fn ($page) => $page->where('person.name', 'Sok Dara')->where('person.name_kh', 'Sok Dara'));
        $this->assertSame('Sok Dara', $user->refresh()->name);

        $named = $this->person(['name' => 'Own Name', 'name_kh' => 'ឈ្មោះខ្លួន', 'telegram_chat_id' => '77']);
        app(\App\Services\TelegramProfile::class)->bring($named);
        $this->assertSame('Own Name', $named->refresh()->name);
    }

    public function test_the_username_is_taken_when_there_is_one_and_not_missed_when_there_is_none(): void
    {
        $with = fn (int $chat) => $this->person(['name' => 'Telegram User 1', 'name_kh' => 'Telegram User 1', 'telegram_chat_id' => (string) $chat]);
        $profile = app(\App\Services\TelegramProfile::class);

        $profile->bring($none = $with(501));
        $this->assertSame(['name' => 'Sok Dara', 'name_kh' => 'Sok Dara', 'photo' => $none->avatar_url, 'username' => null], \App\Support\SignedIn::person($none->refresh()));

        $this->telegramChat = ['username' => 'sok_dara'];
        $profile->bring($some = $with(502));
        $this->assertSame('sok_dara', \App\Support\SignedIn::person($some->refresh())['username']);

        $this->assertSame('sok_dara', $profile::nameOf(['first_name' => '.', 'username' => 'sok_dara']));
        $this->assertSame('សុខ', $profile::nameOf(['first_name' => 'សុខ']));
        $this->assertNull($profile::nameOf(['first_name' => '🌸']));
    }

    public function test_a_username_that_changed_hands_does_not_open_the_old_account(): void
    {
        $owner = $this->person(['telegram_username' => 'sok_test', 'telegram_id' => '777', 'telegram_chat_id' => '777']);
        $token = $this->postJson('/auth/telegram/qr-init')->json('token');
        $this->bot(['data' => 'approve_qr_'.$token])->assertOk();
        $this->getJson('/auth/telegram/qr-status?token='.$token)->assertJson(['status' => 'approved']);
        $this->assertNotSame($owner->id, auth()->id());
        $this->assertSame('777', $owner->refresh()->telegram_id);
    }

    public function test_sign_up_then_password(): void
    {
        $department = Department::create(['faculty_id' => Faculty::create(['name' => 'F'])->id, 'name' => 'D']);
        $major = Major::create(['department_id' => $department->id, 'name' => 'IT', 'name_kh' => 'IT', 'code' => 'IT', 'is_active' => true]);
        $this->post('/register', [
            'name' => 'New Student', 'name_kh' => 'ថ្មី', 'email' => 'signup@example.com', 'phone' => '012888999', 'role' => 'student',
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'major_id' => $major->id, 'terms' => true,
        ])->assertSessionHasNoErrors()->assertInertia(fn ($page) => $page->component('Auth/SignedIn')->where('isNew', true)->where('person.name_kh', 'ថ្មី'));
        $this->assertDatabaseHas('users', ['email' => 'signup@example.com', 'role' => 'student']);
        auth()->logout();
        $this->post('/login', ['email' => 'signup@example.com', 'password' => 'long-enough-1', 'turnstile_token' => 'x'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_a_forgotten_password_is_replaced_with_an_emailed_code(): void
    {
        $user = $this->person(['student_code' => 'STU269999']);
        $this->post('/forgot-password', ['email' => 'STU269999', 'channel' => 'telegram'])->assertSessionHasNoErrors()->assertSessionHas('channel', 'email');
        $this->assertStringNotContainsString($user->email, session('status'));
        $code = $this->emailedCode($user->email);
        $this->assertNotNull($code);

        $this->post('/verify-reset-otp', ['email' => 'STU269999', 'code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/verify-reset-otp', ['email' => 'STU269999', 'code' => $code])->assertSessionHasNoErrors();
        $this->post('/reset-password', ['email' => 'STU269999', 'code' => $code, 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('brand-new-1', $user->refresh()->password));
    }

    public function test_a_reset_code_that_was_not_sent_is_not_announced(): void
    {
        $this->emailStatus = 500;
        $user = $this->person(['phone' => null]);
        $this->post('/forgot-password', ['email' => $user->email, 'channel' => 'email'])->assertSessionHasErrors('email');
    }
}
