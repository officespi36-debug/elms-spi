<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Settings: language, theme and notices (saved through /student/preferences), the password and the signed-in devices. */
class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Student/Settings/Index', [
            'learning' => app(\App\Services\OnboardingService::class)->summary($user),
            'notices' => AccountService::notices($user),
            // Somebody who always signs in with Google or Telegram may never have chosen a password.
            'social' => (bool) ($user->google_id || $user->clerk_id || $user->telegram_id),
            'email' => $user->email,
            'devices' => Inertia::defer(fn () => $this->devices($request, $user)),
            'logins' => Inertia::defer(fn () => $user->authLogs()->where('status', '!=', 'audit')->latest('id')->limit(10)->get()->map(fn ($row) => [
                'id' => $row->id, 'ok' => strtolower((string) $row->status) !== 'failed', 'device' => $this->device((string) $row->user_agent),
                'place' => $this->place($row->ip_address), 'at' => $row->created_at?->toIso8601String(),
            ])),
        ]);
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:200', 'regex:/\p{L}/u', 'regex:/[0-9]/', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'សូមបំពេញពាក្យសម្ងាត់បច្ចុប្បន្ន។ (Write your current password.)',
            'password.confirmed' => 'ពាក្យសម្ងាត់ទាំងពីរមិនដូចគ្នាទេ។ (The two passwords are not the same.)',
            'password.different' => 'ពាក្យសម្ងាត់ថ្មីត្រូវខុសពីពាក្យសម្ងាត់ចាស់។ (The new password must differ from the old one.)',
            'password.*' => 'ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច 8 តួ មានអក្សរ និងលេខ។ (A password needs at least 8 characters, with a letter and a number.)',
        ]);
        $this->confirm($user, 'current_password', (string) $request->input('current_password'));
        $user->forceFill(['password' => Hash::make($request->input('password'))])->save();
        $this->signOut($request, $user);

        return back()->with('success', 'បានប្តូរពាក្យសម្ងាត់ ហើយបានចាកចេញពីឧបករណ៍ផ្សេងទៀត។ (The password is changed, and your other devices are signed out.)');
    }

    /** Signs out one device, or all the others. */
    public function signOutDevice(Request $request)
    {
        $data = $request->validate(['device' => ['nullable', 'string', 'size:40']]);
        $this->signOut($request, $request->user(), $data['device'] ?? null);

        return back()->with('success', empty($data['device'])
            ? 'បានចាកចេញពីឧបករណ៍ផ្សេងទៀតទាំងអស់។ (Your other devices are signed out.)'
            : 'បានចាកចេញពីឧបករណ៍នោះ។ (That device is signed out.)');
    }

    private function confirm(User $user, string $field, string $password): void
    {
        Hash::check($password, (string) $user->password)
            || throw ValidationException::withMessages([$field => 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវ។ (The current password is not right.)']);
    }

    private function signOut(Request $request, User $user, ?string $device = null): void
    {
        $ids = DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->pluck('id')
            ->filter(fn ($id) => $device === null || sha1($id) === $device);
        DB::table('sessions')->whereIn('id', $ids)->delete();
        // "Remember me" on those devices must not sign them in again.
        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }

    /** The real session ids never leave the server: whoever has one is signed in. */
    private function devices(Request $request, User $user): array
    {
        return DB::table('sessions')->where('user_id', $user->id)->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->orderByDesc('last_activity')->limit(20)->get(['id', 'ip_address', 'user_agent', 'last_activity'])->map(fn ($row) => [
                'key' => sha1($row->id), 'here' => $row->id === $request->session()->getId(), 'device' => $this->device((string) $row->user_agent),
                'place' => $this->place($row->ip_address), 'at' => Carbon::createFromTimestamp($row->last_activity)->toIso8601String(),
            ])->sortByDesc('here')->values()->all();
    }

    /** @return array{system: string, browser: string, phone: bool} */
    private function device(string $agent): array
    {
        $first = function (array $names) use ($agent) {
            foreach ($names as $pattern => $name) {
                if (preg_match("/{$pattern}/i", $agent)) {
                    return $name;
                }
            }

            return '';
        };

        return [
            'system' => $first(['iphone' => 'iPhone', 'ipad' => 'iPad', 'android' => 'Android', 'windows' => 'Windows', 'macintosh|mac os' => 'Mac', 'cros' => 'Chromebook', 'linux' => 'Linux']),
            'browser' => $first(['edg' => 'Edge', 'opr|opera' => 'Opera', 'samsungbrowser' => 'Samsung Internet', 'firefox|fxios' => 'Firefox', 'chrome|crios' => 'Chrome', 'safari' => 'Safari']),
            'phone' => (bool) preg_match('/mobile|android|iphone|ipad/i', $agent),
        ];
    }

    /** Enough of the address to recognise a network, not all of it. */
    private function place(?string $ip): string
    {
        return match (true) {
            ! $ip => '',
            substr_count($ip, '.') === 3 => preg_replace('/\.\d+\.\d+$/', '.•.•', $ip),
            default => substr($ip, 0, 9).'…',
        };
    }
}
