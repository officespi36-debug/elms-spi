<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\JwtSession;
use App\Models\Setting;
use App\Models\User;
use App\Models\Faculty;
use App\Support\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use App\Models\RoleChange;
use App\Services\EmergencyAlertService;
use Illuminate\Support\Facades\Cache;

class AuthLogController extends Controller
{
    private const PERMISSIONS = [
        'View Dashboard', 'Manage Users', 'Create Courses', 'View Courses', 'Create Quiz', 'Take Quiz',
        'Upload Content', 'Download Content', 'Issue Certificate', 'Send Notifications', 'View All Analytics',
        'View Own Analytics', 'System Settings', 'Configure AI Rules', 'Manage Payments',
        'Use Practice Lab', 'Use AI Assistant',
        // For administrators
        'Manage Academic Structure', 'Approve Courses', 'Manage Enrollment', 'Manage Support',
    ];

    /** Shown for the built-in roles until an administrator saves the matrix. */
    private const USUAL = [
        'Teacher' => [
            'View Dashboard', 'Create Courses', 'View Courses', 'Create Quiz',
            'Upload Content', 'Download Content', 'Send Notifications', 'View Own Analytics',
        ],
        'Student' => [
            'View Dashboard', 'View Courses', 'Take Quiz', 'Download Content', 'View Own Analytics',
            'Use Practice Lab', 'Use AI Assistant',
        ],
    ];

    /**
     * Every number on the Authentication Module pages comes from the
     * database: auth_logs, jwt_sessions, users and the saved policy settings.
     *
     * (This controller used to call ensureSampleDataExists() on every page
     * view, which inserted fake failed logins until there were 65, created
     * sessions until there were 6, and suspended real users until 14 were
     * locked. That generator is gone; migration
     * 2026_12_15_090000_remove_fabricated_auth_module_data removes what it wrote.)
     */
    private const SUMMARY_CACHE_KEY = 'auth_module_summary_stats_v2';
    private const OVERVIEW_CACHE_KEY = 'auth_module_overview_analytics_v1';

    /** Users who cannot sign in right now because of failed attempts, a lockout or suspension. */
    private function lockedUsersQuery()
    {
        return User::where(function ($q) {
            $q->where('login_attempts', '>=', (int) Setting::get('max_failed_attempts', 5))
              ->orWhere('locked_until', '>', now())
              ->orWhere('status', 'suspended');
        });
    }

    /**
     * Security posture from the saved policy settings (Security Policies page).
     *
     * @return array{score:int, rules_enforced:int, total_rules:int, password_pct:int, admin_2fa:bool, token_expiry_mins:int, revoke_on_logout:bool}
     */
    private function postureSummary(): array
    {
        $passwordRules = [
            (int) Setting::get('min_password_length', 8) >= 8,
            (bool) Setting::get('require_uppercase', true),
            (bool) Setting::get('require_lowercase', true),
            (bool) Setting::get('require_number', true),
            (bool) Setting::get('require_special_char', true),
        ];
        $revokeOnLogout = (bool) Setting::get('revoke_on_logout', true);
        $admin2fa = (bool) Setting::get('require_2fa_admin', true);

        $rules = array_merge($passwordRules, [
            (int) Setting::get('max_failed_attempts', 5) <= 5,
            $revokeOnLogout,
            (bool) Setting::get('auto_logout_inactivity', true),
            $admin2fa,
            (bool) Setting::get('https_ssl_enforced', true),
            (bool) Setting::get('csrf_protection', true),
            (bool) Setting::get('xss_protection', true),
        ]);

        $enforced = count(array_filter($rules));
        $total = count($rules);

        return [
            'score'             => (int) round($enforced / $total * 100),
            'rules_enforced'    => $enforced,
            'total_rules'       => $total,
            'password_pct'      => (int) round(count(array_filter($passwordRules)) / count($passwordRules) * 100),
            'admin_2fa'         => $admin2fa,
            'token_expiry_mins' => (int) Setting::get('access_token_expiry_mins', 15),
            'revoke_on_logout'  => $revokeOnLogout,
        ];
    }

    private function getSummaryStats(): array
    {
        return Cache::remember(self::SUMMARY_CACHE_KEY, 30, function () {
            $customRoles = Setting::get('custom_roles', []);
            $customRoles = is_array($customRoles) ? $customRoles : [];
            $activeCustomRoles = count(array_filter($customRoles, fn ($r) => ($r['status'] ?? 'Active') === 'Active'));

            $activeSessions = JwtSession::where('is_revoked', false)->where('expires_at', '>', now());
            $activeSessionsCount = (clone $activeSessions)->count();
            $activeSessionUsers = (clone $activeSessions)->distinct()->count('user_id');

            $todayStart = now()->startOfDay();
            $failedToday = AuthLog::where('status', 'failed')->where('created_at', '>=', $todayStart)->count();
            $failedYesterday = AuthLog::where('status', 'failed')
                ->where('created_at', '>=', $todayStart->copy()->subDay())
                ->where('created_at', '<', $todayStart)
                ->count();
            $failedTotal = AuthLog::where('status', 'failed')->count();

            $lockedUsersCount = $this->lockedUsersQuery()->count();

            $threatLevel = 'Low';
            if ($failedToday > 10 || $lockedUsersCount > 5) {
                $threatLevel = 'Critical';
            } elseif ($failedToday > 5 || $lockedUsersCount > 2) {
                $threatLevel = 'High';
            } elseif ($failedToday > 0 || $lockedUsersCount > 0) {
                $threatLevel = 'Medium';
            }

            $posture = $this->postureSummary();

            return [
                'total_roles'             => 3 + count($customRoles),
                'active_roles'            => 3 + $activeCustomRoles,
                'active_sessions_count'   => $activeSessionsCount,
                'active_session_users'    => $activeSessionUsers,
                'failed_logins_today'     => $failedToday,
                'failed_logins_yesterday' => $failedYesterday,
                'failed_logins_total'     => $failedTotal,
                'locked_accounts_count'   => $lockedUsersCount,
                'threat_level'            => $threatLevel,
                'posture_score'           => $posture['score'],
                'rules_enforced'          => $posture['rules_enforced'],
                'total_rules'             => $posture['total_rules'],
                'token_expiry_mins'       => $posture['token_expiry_mins'],
            ];
        });
    }

    /**
     * Charts and panels of the Overview Hub, computed from auth_logs.
     */
    private function overviewAnalytics(): array
    {
        return Cache::remember(self::OVERVIEW_CACHE_KEY, 60, function () {
            $now = now();

            // ── Login trends: successful vs blocked (failed + locked) ──
            $since = $now->copy()->subMonths(5)->startOfMonth();
            $rows = AuthLog::query()
                ->where('created_at', '>=', $since)
                ->whereIn('status', ['success', 'failed', 'locked'])
                ->toBase()
                ->get(['created_at', 'status']);

            $daily = ['labels' => [], 'success' => array_fill(0, 6, 0), 'blocked' => array_fill(0, 6, 0)];
            $dayStart = $now->copy()->startOfDay();
            for ($i = 0; $i < 6; $i++) {
                $daily['labels'][] = $dayStart->copy()->addHours($i * 4)->format('H:i');
            }

            $weekly = ['labels' => [], 'success' => array_fill(0, 7, 0), 'blocked' => array_fill(0, 7, 0)];
            $weekStart = $now->copy()->startOfDay()->subDays(6);
            for ($i = 0; $i < 7; $i++) {
                $weekly['labels'][] = $weekStart->copy()->addDays($i)->format('D j');
            }

            $monthly = ['labels' => [], 'success' => array_fill(0, 6, 0), 'blocked' => array_fill(0, 6, 0)];
            for ($i = 0; $i < 6; $i++) {
                $monthly['labels'][] = $since->copy()->addMonths($i)->format('M');
            }

            foreach ($rows as $row) {
                $at = \Carbon\Carbon::parse($row->created_at);
                $series = $row->status === 'success' ? 'success' : 'blocked';

                $m = ($at->year - $since->year) * 12 + ($at->month - $since->month);
                if ($m >= 0 && $m < 6) {
                    $monthly[$series][$m]++;
                }
                if ($at->greaterThanOrEqualTo($weekStart)) {
                    $d = (int) floor($weekStart->diffInDays($at->copy()->startOfDay(), true));
                    if ($d >= 0 && $d < 7) {
                        $weekly[$series][$d]++;
                    }
                }
                if ($at->greaterThanOrEqualTo($dayStart)) {
                    $h = intdiv((int) $at->format('G'), 4);
                    if ($h >= 0 && $h < 6) {
                        $daily[$series][$h]++;
                    }
                }
            }

            // ── Threat vectors: failed/locked attempts in the last 30 days ──
            $attempts = AuthLog::query()
                ->where('created_at', '>=', $now->copy()->subDays(30))
                ->whereIn('status', ['failed', 'locked'])
                ->toBase()
                ->get(['ip_address', 'user_id', 'status']);

            $failedPerIp = $attempts->where('status', 'failed')->countBy(fn ($r) => (string) $r->ip_address);
            $vectors = ['brute' => 0, 'unknown' => 0, 'password' => 0, 'locked' => 0];
            foreach ($attempts as $r) {
                if ($r->status === 'locked') {
                    $vectors['locked']++;
                } elseif (($failedPerIp[(string) $r->ip_address] ?? 0) >= 5) {
                    $vectors['brute']++;
                } elseif ($r->user_id === null) {
                    $vectors['unknown']++;
                } else {
                    $vectors['password']++;
                }
            }

            // ── Honeypot trap hits (same source as the Security Audit page) ──
            $decoyHits = 0;
            $logFile = storage_path('logs/telegram_forensics.log');
            if (is_readable($logFile)) {
                $decoyHits = count(file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []);
            }

            return [
                'trends'       => ['daily' => $daily, 'weekly' => $weekly, 'monthly' => $monthly],
                'vectors'      => $vectors,
                'vector_total' => array_sum($vectors),
                'decoy_hits'   => $decoyHits,
            ];
        });
    }

    public function index(Request $request)
    {
        $blockedIps = Setting::get('blocked_ips', []);
        $blockedIps = is_array($blockedIps) ? $blockedIps : [];
        $summary = $this->getSummaryStats();
        $posture = $this->postureSummary();

        $recentFailedLogs = AuthLog::where('status', 'failed')
            ->latest()
            ->limit(5)
            ->get();

        // How often each of these IPs failed in the last 30 days (to flag brute force).
        $ips = $recentFailedLogs->pluck('ip_address')->filter()->unique()->values()->all();
        $failedPerIp = empty($ips) ? collect() : AuthLog::where('status', 'failed')
            ->where('created_at', '>=', now()->subDays(30))
            ->whereIn('ip_address', $ips)
            ->selectRaw('ip_address, count(*) as attempts')
            ->groupBy('ip_address')
            ->pluck('attempts', 'ip_address');
        $recentFailedLogs->each(function ($log) use ($failedPerIp) {
            $log->setAttribute('ip_failed_count', (int) ($failedPerIp[$log->ip_address] ?? 0));
        });

        $lockedAccounts = $this->lockedUsersQuery()
            ->select('id', 'name', 'email', 'role', 'login_attempts', 'locked_until', 'status')
            ->limit(6)
            ->get();

        return Inertia::render('Admin/AuthenticationModule/Index', [
            'summaryStats' => $summary,
            'overview' => [
                'total_roles'           => $summary['total_roles'],
                'total_permissions'     => count(self::PERMISSIONS),
                'active_sessions_now'   => $summary['active_sessions_count'],
                'login_history_today'   => AuthLog::where('created_at', '>=', now()->startOfDay())->count(),
                'failed_attempts_today' => $summary['failed_logins_today'],
                'banned_ips_count'      => count($blockedIps),
                'security_score'        => $posture['score'],
                'locked_accounts'       => $summary['locked_accounts_count'],
                'rules_enforced'        => $posture['rules_enforced'],
                'total_rules'           => $posture['total_rules'],
                'password_pct'          => $posture['password_pct'],
                'admin_2fa'             => $posture['admin_2fa'],
                'token_expiry_mins'     => $posture['token_expiry_mins'],
                'revoke_on_logout'      => $posture['revoke_on_logout'],
            ],
            'analytics'        => $this->overviewAnalytics(),
            'recentFailedLogs' => $recentFailedLogs,
            'lockedAccounts'   => $lockedAccounts,
        ]);
    }

    public function rolesPermissions()
    {
        $customRoles = Setting::get('custom_roles', []);

        $rolesPermissions = [
            [
                'role'        => 'Admin',
                'role_code'   => 'ROLE_ADMIN',
                'description' => 'Full security control over system settings, user access, payment verification, audit logs, and security policies.',
                'user_count'  => User::where('role', 'admin')->count(),
                'status'      => 'Active',
                'permissions' => self::PERMISSIONS, // always everything, so nobody can lock the system
            ],
            [
                'role'        => 'Teacher',
                'role_code'   => 'ROLE_TEACHER',
                'description' => 'Instructor access to manage assigned courses, structure modules/lessons, grade quizzes, and view analytics.',
                'user_count'  => User::where('role', 'teacher')->count(),
                'status'      => 'Active',
                'permissions' => $this->permissionsOf('Teacher'),
            ],
            [
                'role'        => 'Student',
                'role_code'   => 'ROLE_STUDENT',
                'description' => 'Learner access to browse catalog, enroll in courses, attempt quizzes, submit payments, and claim certificates.',
                'user_count'  => User::where('role', 'student')->count(),
                'status'      => 'Active',
                'permissions' => $this->permissionsOf('Student'),
            ]
        ];

        $roleHolders = array_count_values(array_filter(array_column($this->adminAccess(), 'role')));
        foreach ($customRoles as $cr) {
            $rolesPermissions[] = [
                'role'        => $cr['name'],
                'role_code'   => $cr['code'] ?? strtoupper('ROLE_' . $cr['name']),
                'description' => $cr['description'] ?? 'Custom system role.',
                'user_count'  => $roleHolders[$cr['name']] ?? 0,
                'status'      => $cr['status'] ?? 'Active',
                'permissions' => $this->permissionsOf($cr['name'], $cr['permissions'] ?? []),
            ];
        }

        return Inertia::render('Admin/AuthenticationModule/RolesPermissions', [
            'rolesPermissions' => $rolesPermissions,
            'allPermissions'   => self::PERMISSIONS,
            'admins'           => $this->adminAccessList(),
            'faculties'        => Faculty::orderBy('name')->get(['id', 'name', 'name_kh']),
            'history'          => RoleChange::recent(),
            'summaryStats'     => $this->getSummaryStats(),
        ]);
    }

    public function activeSessions()
    {
        $activeSessions = JwtSession::with('user:id,name,email,role,avatar')
            ->where('is_revoked', false)
            ->where('expires_at', '>', now())
            ->latest()
            ->get();

        $roleBreakdown = [
            'admin'   => $activeSessions->where('user.role', 'admin')->count(),
            'teacher' => $activeSessions->where('user.role', 'teacher')->count(),
            'student' => $activeSessions->where('user.role', 'student')->count(),
        ];

        return Inertia::render('Admin/AuthenticationModule/ActiveSessions', [
            'activeSessions' => $activeSessions,
            'roleBreakdown'  => $roleBreakdown,
            'summaryStats'   => $this->getSummaryStats(),
        ]);
    }

    public function loginHistory(Request $request)
    {
        $logs = AuthLog::with('user:id,name,email,role,avatar')
            ->latest()
            ->take(150)
            ->get();

        // Same rule as the "Locked Accounts" card, so the list and the count agree.
        $lockedUsers = $this->lockedUsersQuery()
        ->select('id', 'name', 'email', 'role', 'login_attempts', 'locked_until', 'status', 'updated_at', 'avatar')
        ->orderByDesc('login_attempts')
        ->get();

        $blockedIps = Setting::get('blocked_ips', []);

        // Dynamically compute suspicious IP activities from real failed login logs
        $suspiciousRows = AuthLog::where('status', 'failed')
            ->selectRaw('ip_address, count(*) as attempts, max(created_at) as last_seen, max(location) as location')
            ->groupBy('ip_address')
            ->orderByDesc('attempts')
            ->take(10)
            ->get();

        $suspiciousList = [];
        foreach ($suspiciousRows as $idx => $row) {
            $ip = $row->ip_address ?: 'Unknown IP';
            $attempts = (int) $row->attempts;
            $suspiciousList[] = [
                'id'       => $idx + 1,
                'ip'       => $ip,
                'time'     => $row->last_seen ? \Carbon\Carbon::parse($row->last_seen)->format('h:i A - M d') : 'Recent',
                'attempts' => $attempts,
                'location' => $row->location ?: '🌍 Unknown Network',
                'level'    => $attempts >= 10 ? 'high' : ($attempts >= 5 ? 'medium' : 'low'),
            ];
        }

        $summary = $this->getSummaryStats();

        return Inertia::render('Admin/AuthenticationModule/LoginHistory', [
            'historyCounts'  => [
                'total'        => AuthLog::count(),
                'success'      => AuthLog::where('status', 'success')->count(),
                'failed_today' => $summary['failed_logins_today'],
            ],
            'logs'           => $logs,
            'lockedUsers'    => $lockedUsers,
            'blockedIps'     => $blockedIps,
            'suspiciousList' => $suspiciousList,
            'summaryStats'   => $this->getSummaryStats(),
            'initialFilter'  => $request->query('filter', $request->query('status', 'all')),
        ]);
    }

    public function failedAttempts()
    {
        return redirect()->route('admin.auth.history', ['filter' => 'failed']);
    }

    public function securityPolicies()
    {
        $policies = [
            // Section 1: Password Policy
            'min_password_length'         => (int) Setting::get('min_password_length', 8),
            'require_uppercase'           => (bool) Setting::get('require_uppercase', true),
            'require_lowercase'           => (bool) Setting::get('require_lowercase', true),
            'require_number'              => (bool) Setting::get('require_number', true),
            'require_special_char'        => (bool) Setting::get('require_special_char', true),
            'password_expiry_days'        => (int) Setting::get('password_expiry_days', 90),
            'prevent_reuse_count'         => (int) Setting::get('prevent_reuse_count', 5),
            'password_strength_indicator' => (bool) Setting::get('password_strength_indicator', true),

            // Section 2: JWT Token Policy
            'access_token_expiry_mins'    => (int) Setting::get('access_token_expiry_mins', 15),
            'refresh_token_expiry_days'   => (int) Setting::get('refresh_token_expiry_days', 7),
            'token_algorithm'             => Setting::get('token_algorithm', 'HS256'),
            'auto_refresh_token'          => (bool) Setting::get('auto_refresh_token', true),
            'revoke_on_logout'            => (bool) Setting::get('revoke_on_logout', true),

            // Section 3: Session Policy
            'session_expiration_hours'    => (int) Setting::get('session_expiration_hours', 24),
            'remember_me_days'            => (int) Setting::get('remember_me_days', 30),
            'max_concurrent_sessions'     => (int) Setting::get('max_concurrent_sessions', 3),
            'force_single_session'        => (bool) Setting::get('force_single_session', false),
            'auto_logout_inactivity'      => (bool) Setting::get('auto_logout_inactivity', true),

            // Section 4: Login Protection
            'max_failed_attempts'         => (int) Setting::get('max_failed_attempts', 5),
            'lockout_duration_mins'       => (int) Setting::get('lockout_duration_mins', 30),
            'captcha_after_attempts'      => (int) Setting::get('captcha_after_attempts', 3),
            'require_2fa_admin'           => (bool) Setting::get('require_2fa_admin', true),
            'require_2fa_teacher'         => (bool) Setting::get('require_2fa_teacher', false),
            'require_2fa_student'         => (bool) Setting::get('require_2fa_student', false),

            // Section 5: Data Security
            'password_hashing'            => Setting::get('password_hashing', 'bcrypt (cost: 12)'),
            'https_ssl_enforced'          => (bool) Setting::get('https_ssl_enforced', true),
            'api_rate_limiting'           => Setting::get('api_rate_limiting', '100 req/min per IP'),
            'csrf_protection'             => (bool) Setting::get('csrf_protection', true),
            'xss_protection'              => (bool) Setting::get('xss_protection', true),
            'sql_injection_guard'         => (bool) Setting::get('sql_injection_guard', true),

            // Overall Level & IP Whitelist
            'security_level'              => Setting::get('security_level', 'Strong'),
            'ip_whitelist'                => Setting::get('ip_whitelist', ['192.168.1.1', '127.0.0.1']),
        ];

        return Inertia::render('Admin/AuthenticationModule/SecurityPolicies', [
            'securityPolicies' => $policies,
            'summaryStats'     => $this->getSummaryStats(),
        ]);
    }

    private function invalidateAuthCache(): void
    {
        Cache::forget(self::SUMMARY_CACHE_KEY);
        Cache::forget(self::OVERVIEW_CACHE_KEY);
    }

    /**
     * @param int|string $id
     */
    public function revokeSession(int|string $id)
    {
        $session = JwtSession::find($id);
        if ($session) {
            $session->update(['is_revoked' => true]);
        }

        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Session Management',
            'browser'    => "Revoked active session ID: {$id}",
        ]);

        return redirect()->back()->with('success', 'Active session has been revoked successfully.');
    }

    public function revokeAllSessions()
    {
        JwtSession::where('is_revoked', false)->update(['is_revoked' => true]);

        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Session Management',
            'browser'    => 'Force logged out all active sessions system-wide',
        ]);

        return redirect()->back()->with('success', 'All active sessions have been revoked.');
    }

    public function unlockUser(User $user)
    {
        $user->update([
            'login_attempts' => 0,
            'locked_until'   => null,
            'status'         => 'active',
        ]);

        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'User Security Control',
            'browser'    => "Unlocked user account: {$user->email}",
        ]);

        return redirect()->back()->with('success', "User account {$user->name} unlocked successfully.");
    }

    public function unlockAllUsers()
    {
        User::where('login_attempts', '>', 0)
            ->orWhereNotNull('locked_until')
            ->orWhere('status', 'suspended')
            ->update([
                'login_attempts' => 0,
                'locked_until'   => null,
                'status'         => 'active',
            ]);

        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'User Security Control',
            'browser'    => 'Unlocked all locked and suspended user accounts system-wide',
        ]);

        return redirect()->back()->with('success', 'បានដោះសោរគណនីអ្នកប្រើប្រាស់ទាំងអស់ដោយជោគជ័យ!');
    }

    public function blockIp(Request $request)
    {
        $inputIps = $request->input('ip_addresses') ?: $request->input('ip_address');
        $ips = is_array($inputIps) ? $inputIps : [$inputIps];
        $blocked = Setting::get('blocked_ips', []);
        $added = [];

        foreach ($ips as $ip) {
            $cleanIp = trim((string) $ip);
            if (empty($cleanIp) || in_array($cleanIp, ['127.0.0.1', '::1', 'localhost', '0.0.0.0'])) {
                continue;
            }
            if (!in_array($cleanIp, $blocked)) {
                $blocked[] = $cleanIp;
                $added[] = $cleanIp;
            }
        }

        if (!empty($added)) {
            Setting::set('blocked_ips', $blocked);

            AuthLog::create([
                'user_id'    => auth()->id(),
                'email'      => auth()->user()->email ?? 'admin',
                'ip_address' => request()->ip(),
                'status'     => 'audit',
                'device'     => 'Security Firewall',
                'browser'    => 'Added IP(s) to blacklist: ' . implode(', ', $added),
            ]);
        }

        $count = count($added);
        $message = $count > 1
            ? "{$count} IP addresses have been added to blacklist."
            : ($count === 1 ? "IP address {$added[0]} has been added to blacklist." : "IP address is already blocked or protected internal network.");

        return redirect()->back()->with('success', $message);
    }

    /** Gives an administrator a role, a faculty, both, or (with neither) full access again. */
    public function updateAdminAccess(Request $request)
    {
        $customRoles = array_column((array) Setting::get('custom_roles', []), 'name');
        $data = $request->validate([
            'user_id'    => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'admin')],
            'role'       => ['nullable', 'string', Rule::in($customRoles)],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
        ]);
        // So at least one administrator with full access always remains.
        if ((int) $data['user_id'] === (int) $request->user()->id) {
            return back()->withErrors(['user_id' => 'អ្នកមិនអាចប្ដូរសិទ្ធិរបស់ខ្លួនឯងបានទេ (You cannot change your own access).']);
        }

        $access = $this->adminAccess();
        $role = $data['role'] ?? null;
        $faculty = isset($data['faculty_id']) ? (int) $data['faculty_id'] : null;
        unset($access[$data['user_id']]);
        if ($role !== null || $faculty !== null) {
            $access[$data['user_id']] = ['role' => $role, 'faculty_id' => $faculty];
        }
        Setting::set(AdminAccess::KEY, $access);
        RoleChange::record(
            $role ?? 'Admin',
            'assigned',
            detail: mb_substr(User::whereKey($data['user_id'])->value('name').($faculty === null ? '' : ' · '.Faculty::whereKey($faculty)->value('name')), 0, 255),
        );

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => $request->ip(),
            'status'     => 'audit',
            'device'     => 'Administrator Access',
            'browser'    => "Administrator #{$data['user_id']}: role ".($role ?? 'full access').', '.($faculty === null ? 'whole institution' : "faculty #{$faculty}"),
        ]);

        return back()->with('success', 'បានរក្សាទុកសិទ្ធិអ្នកគ្រប់គ្រង (Administrator access saved).');
    }

    /** @return array<int, array{role: ?string, faculty_id: ?int}> */
    private function adminAccess(): array
    {
        return (array) Setting::get(AdminAccess::KEY, []);
    }

    private function adminAccessList(): array
    {
        $access = $this->adminAccess();

        return User::where('role', 'admin')->orderBy('name')->get(['id', 'name', 'email'])
            ->map(fn ($admin) => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $access[$admin->id]['role'] ?? null,
                'faculty_id' => $access[$admin->id]['faculty_id'] ?? null,
            ])->all();
    }

    /** Built-in or custom; the database compares names without case. */
    private function roleNameTaken(string $name, array $customRoles): bool
    {
        $names = ['admin', 'teacher', 'student', ...array_map(fn ($r) => mb_strtolower(trim($r['name'] ?? '')), $customRoles)];

        return in_array(mb_strtolower(trim($name)), $names, true);
    }

    /** Only for a role that exists, and only permissions that exist. */
    private function savePermissions(string $role, mixed $permissions, ?string $reason = null): void
    {
        $customRoles = array_column((array) Setting::get('custom_roles', []), null, 'name');
        if (! in_array($role, ['Teacher', 'Student'], true) && ! isset($customRoles[$role])) {
            return;
        }

        $before = $this->permissionsOf($role, $customRoles[$role]['permissions'] ?? []);
        $after = array_values(array_intersect(self::PERMISSIONS, (array) $permissions));
        Setting::set("role_permissions_{$role}", json_encode($after));
        if (array_diff($before, $after) || array_diff($after, $before)) {
            RoleChange::record($role, 'permissions', $before, $after, reason: $reason);
        }
    }

    /**
     * What the page shows for a role: the saved permissions, or the usual ones while none were saved.
     *
     * @return list<string>
     */
    private function permissionsOf(string $role, array $otherwise = []): array
    {
        $otherwise = self::USUAL[$role] ?? $otherwise;
        $saved = Setting::get("role_permissions_{$role}", $otherwise);

        return is_array($saved) ? array_values($saved) : (json_decode((string) $saved, true) ?? $otherwise);
    }

    public function createRole(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:50',
            'code'        => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
            'status'      => 'required|string|in:Active,Disabled',
            'permissions' => 'nullable|array',
        ]);

        $customRoles = Setting::get('custom_roles', []);
        if ($this->roleNameTaken($validated['name'], $customRoles)) {
            return back()->withErrors(['name' => 'ឈ្មោះតួនាទីនេះមានរួចហើយ (This role name is already in use).']);
        }
        $customRoles[] = [
            'name'        => $validated['name'],
            'code'        => $validated['code'],
            'description' => $validated['description'] ?? '',
            'status'      => $validated['status'],
            'permissions' => $validated['permissions'] ?? [],
        ];

        Setting::set('custom_roles', $customRoles);
        Setting::set("role_permissions_{$validated['name']}", json_encode(array_values(array_intersect(self::PERMISSIONS, $validated['permissions'] ?? []))));
        RoleChange::record($validated['name'], 'created', [], array_intersect(self::PERMISSIONS, $validated['permissions'] ?? []));
        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Role Creation',
            'browser'    => "Created custom role: {$validated['name']}",
        ]);

        return redirect()->back()->with('success', "Role '{$validated['name']}' created successfully.");
    }

    public function updatePolicies(Request $request)
    {
        $input = $request->except(['_token']);

        foreach ($input as $key => $val) {
            Setting::set($key, $val);
        }

        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Security Policy Engine',
            'browser'    => "Updated security policy parameters system-wide",
        ]);

        return redirect()->back()->with('success', 'Security policies updated successfully.');
    }

    public function updatePermissions(Request $request)
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:255']])['reason'] ?? null;
        $matrix = $request->input('matrix');
        if (is_array($matrix) && !empty($matrix)) {
            foreach ($matrix as $roleName => $perms) {
                $this->savePermissions((string) $roleName, $perms, $reason);
            }

            AuthLog::create([
                'user_id'    => auth()->id(),
                'email'      => auth()->user()->email ?? 'admin',
                'ip_address' => request()->ip(),
                'status'     => 'audit',
                'device'     => 'Role & Permission Audit',
                'browser'    => "Updated full RBAC permissions matrix for " . count($matrix) . " roles",
            ]);

            return redirect()->back()->with('success', 'បានរក្សាទុក Role Access Permissions Matrix ដោយជោគជ័យ!');
        }

        $role = $request->input('role');
        $permissions = $request->input('permissions', []);

        $this->savePermissions((string) $role, $permissions, $reason);

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Role & Permission Audit',
            'browser'    => "Updated permissions matrix for role: {$role}",
        ]);

        return redirect()->back()->with('success', "Permissions for {$role} updated successfully.");
    }

    public function deleteRole(Request $request)
    {
        $roleName = $request->input('name');
        if ($roleName) {
            if (in_array($roleName, array_column($this->adminAccess(), 'role'), true)) {
                return back()->with('error', 'តួនាទីនេះកំពុងប្រើដោយអ្នកគ្រប់គ្រង សូមប្ដូរតួនាទីរបស់គេមុន (This role is still assigned to an administrator).');
            }
            $customRoles = Setting::get('custom_roles', []);
            if (in_array($roleName, array_column($customRoles, 'name'), true)) {
                RoleChange::record($roleName, 'deleted', $this->permissionsOf($roleName));
            }
            $customRoles = array_values(array_filter($customRoles, function ($r) use ($roleName) {
                return ($r['name'] ?? '') !== $roleName;
            }));
            Setting::set('custom_roles', $customRoles);
            $this->invalidateAuthCache();

            AuthLog::create([
                'user_id'    => auth()->id(),
                'email'      => auth()->user()->email ?? 'admin',
                'ip_address' => request()->ip(),
                'status'     => 'audit',
                'device'     => 'Role Management',
                'browser'    => "Deleted custom role: {$roleName}",
            ]);
        }

        return redirect()->back()->with('success', "Role '{$roleName}' has been deleted.");
    }

    public function updateRole(Request $request)
    {
        $validated = $request->validate([
            'original_name' => 'nullable|string|max:50',
            'name'          => 'required|string|max:50',
            'code'          => 'required|string|max:50',
            'description'   => 'nullable|string|max:255',
            'status'        => 'required|string|in:Active,Disabled',
        ]);

        $origName = $validated['original_name'] ?? $validated['name'];
        $customRoles = Setting::get('custom_roles', []);
        $renamed = $origName !== $validated['name'];
        if (! in_array($origName, array_column($customRoles, 'name'), true)) {
            return back()->withErrors(['name' => 'តួនាទីដើមមិនអាចកែបានទេ (Built-in roles cannot be edited).']);
        }
        $others = array_filter($customRoles, fn ($r) => ($r['name'] ?? '') !== $origName);
        if ($renamed && $this->roleNameTaken($validated['name'], $others)) {
            return back()->withErrors(['name' => 'ឈ្មោះតួនាទីនេះមានរួចហើយ (This role name is already in use).']);
        }

        foreach ($customRoles as &$r) {
            if (($r['name'] ?? '') === $origName) {
                $r['name'] = $validated['name'];
                $r['code'] = $validated['code'];
                $r['description'] = $validated['description'] ?? '';
                $r['status'] = $validated['status'];
            }
        }
        unset($r);

        if ($renamed) {
            // The permissions and the administrators move along with the name.
            $granted = Setting::get("role_permissions_{$origName}", []);
            Setting::set("role_permissions_{$validated['name']}", json_encode(is_array($granted) ? $granted : []));
            Setting::set(AdminAccess::KEY, array_map(
                fn ($entry) => ($entry['role'] ?? null) === $origName ? ['role' => $validated['name']] + $entry : $entry,
                $this->adminAccess(),
            ));
        }
        Setting::set('custom_roles', $customRoles);
        RoleChange::record($validated['name'], 'updated', detail: ($renamed ? "{$origName} → {$validated['name']} · " : '').$validated['status']);
        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Role Management',
            'browser'    => "Updated role settings for: {$validated['name']}",
        ]);

        return redirect()->back()->with('success', "Role '{$validated['name']}' settings updated successfully.");
    }

    public function unblockIp(Request $request)
    {
        $ip = $request->input('ip_address');
        if ($ip) {
            $blocked = Setting::get('blocked_ips', []);
            $blocked = array_values(array_filter($blocked, function ($item) use ($ip) {
                return $item !== $ip;
            }));
            Setting::set('blocked_ips', $blocked);
        }

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Security Firewall',
            'browser'    => "Removed IP address from blacklist: {$ip}",
        ]);

        return redirect()->back()->with('success', "IP address {$ip} unblocked successfully.");
    }

    public function clearLogs()
    {
        AuthLog::truncate();
        $this->invalidateAuthCache();

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Audit System',
            'browser'    => 'Cleared all system authentication logs',
        ]);

        return redirect()->back()->with('success', 'Authentication audit logs cleared successfully.');
    }

    public function banAllSuspicious(Request $request)
    {
        $ips = array_values(array_filter((array) $request->input('ips', [])));
        if (empty($ips)) {
            // No list sent: use IPs that really failed 5+ times in the last 30 days.
            $ips = AuthLog::where('status', 'failed')
                ->where('created_at', '>=', now()->subDays(30))
                ->whereNotNull('ip_address')
                ->whereNotIn('ip_address', ['127.0.0.1', '::1', 'localhost', '0.0.0.0'])
                ->selectRaw('ip_address, count(*) as attempts')
                ->groupBy('ip_address')
                ->havingRaw('count(*) >= 5')
                ->pluck('ip_address')
                ->all();
        }

        if (empty($ips)) {
            return redirect()->back()->with('success', 'No suspicious IP addresses to blacklist.');
        }

        $blocked = Setting::get('blocked_ips', []);
        foreach ($ips as $ip) {
            if ($ip && !in_array($ip, $blocked)) {
                $blocked[] = $ip;
            }
        }

        Setting::set('blocked_ips', array_values(array_unique($blocked)));

        AuthLog::create([
            'user_id'    => auth()->id(),
            'email'      => auth()->user()->email ?? 'admin',
            'ip_address' => request()->ip(),
            'status'     => 'audit',
            'device'     => 'Security Firewall',
            'browser'    => 'Blacklisted all suspicious IP addresses: ' . implode(', ', $ips),
        ]);

        return redirect()->back()->with('success', 'Suspicious IP addresses blacklisted successfully.');
    }

    /**
     * Cyber Security & Threat Forensics Dashboard View
     */
    public function cyberSecurity(Request $request)
    {
        // 1. Read and parse forensics logs
        $forensicIncidents = [];
        $logFile = storage_path('logs/telegram_forensics.log');
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach (array_reverse($lines) as $line) {
                $decoded = json_decode($line, true);
                if (is_array($decoded)) {
                    $forensicIncidents[] = $decoded;
                }
            }
        }

        // 2. Read attacker txt log
        $rawAttackerLogs = [];
        $attackerLogFile = storage_path('logs/attacker_log.txt');
        if (file_exists($attackerLogFile)) {
            $txtLines = file($attackerLogFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $rawAttackerLogs = array_slice(array_reverse($txtLines), 0, 50);
        }

        // 3. Read Emergency Defense Logs
        $emergencyLogs = [];
        $emergencyLogFile = storage_path('logs/emergency_defense.log');
        if (file_exists($emergencyLogFile)) {
            $eLines = file($emergencyLogFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $emergencyLogs = array_slice(array_reverse($eLines), 0, 30);
        }

        // 4. Collect System Security Status
        $botToken = config('services.telegram.bot_token');
        $botUsername = config('services.telegram.bot_username', 'elms_verification_bot');
        $adminChatId = config('services.telegram.admin_chat_id', '-5560385465');
        $webhookSecret = config('services.telegram.webhook_secret');
        $blockedIps = Setting::get('blocked_ips', []);

        $emergencySettings = [
            'phone'            => Setting::get('emergency_phone', config('services.emergency.phone', '0964618507')),
            'call_enabled'     => (bool) Setting::get('emergency_call_enabled', config('services.emergency.call_enabled', false)),
            'sms_enabled'      => (bool) Setting::get('emergency_sms_enabled', config('services.emergency.sms_enabled', true)),
            'pushover_enabled' => (bool) Setting::get('emergency_pushover_enabled', config('services.emergency.pushover_enabled', false)),
            'auto_defense'     => (bool) Setting::get('emergency_auto_defense', config('services.emergency.auto_isolation', true)),
        ];

        $honeypotTraps = [
            [
                'name'        => 'Fake Admin Login Portal',
                'url'         => url('/admin-login-portal'),
                'description' => 'Bait portal mimicking sensitive administrative interface',
                'hits'        => count(array_filter($forensicIncidents, fn($i) => str_contains($i['payload'] ?? '', 'admin-login-portal'))),
                'risk_level'  => 'CRITICAL',
                'status'      => 'Active & Armed',
            ],
            [
                'name'        => 'Security Honeypot Endpoint',
                'url'         => url('/security/honeypot'),
                'description' => 'Automated crawler & bot lure trap endpoint',
                'hits'        => count(array_filter($forensicIncidents, fn($i) => str_contains($i['payload'] ?? '', 'security/honeypot'))),
                'risk_level'  => 'HIGH',
                'status'      => 'Active & Armed',
            ],
            [
                'name'        => 'Confidential Credentials Decoy',
                'url'         => url('/confidential/system-credentials'),
                'description' => 'Decoy credential file route to intercept directory traversal',
                'hits'        => count(array_filter($forensicIncidents, fn($i) => str_contains($i['payload'] ?? '', 'confidential'))),
                'risk_level'  => 'HIGH',
                'status'      => 'Active & Armed',
            ],
        ];

        return Inertia::render('Admin/AuthenticationModule/CyberSecurity', [
            'summaryStats'      => $this->getSummaryStats(),
            'forensicIncidents' => $forensicIncidents,
            'rawAttackerLogs'   => $rawAttackerLogs,
            'emergencyLogs'     => $emergencyLogs,
            'emergencySettings' => $emergencySettings,
            'honeypotTraps'     => $honeypotTraps,
            'blockedIps'        => $blockedIps,
            'securityStatus'    => [
                'bot_username'       => $botUsername,
                'admin_chat_id'      => $adminChatId,
                'bot_token_set'      => !empty($botToken),
                'webhook_secret_set' => !empty($webhookSecret),
                'total_threats'      => count($forensicIncidents),
                'critical_threats'   => count(array_filter($forensicIncidents, fn($i) => ($i['severity'] ?? '') === 'CRITICAL')),
                'banned_users_count' => count(array_unique(array_column($forensicIncidents, 'user_id'))),
                'blocked_ips_count'  => count($blockedIps),
            ]
        ]);
    }

    /**
     * Update Emergency Alert & Channels Configuration
     */
    public function updateEmergencySettings(Request $request)
    {
        $validated = $request->validate([
            'phone'            => 'nullable|string|max:30',
            'call_enabled'     => 'nullable|boolean',
            'sms_enabled'      => 'nullable|boolean',
            'pushover_enabled' => 'nullable|boolean',
            'auto_defense'     => 'nullable|boolean',
        ]);

        if (isset($validated['phone'])) {
            Setting::set('emergency_phone', trim($validated['phone']));
        }
        if (isset($validated['call_enabled'])) {
            Setting::set('emergency_call_enabled', (bool) $validated['call_enabled']);
        }
        if (isset($validated['sms_enabled'])) {
            Setting::set('emergency_sms_enabled', (bool) $validated['sms_enabled']);
        }
        if (isset($validated['pushover_enabled'])) {
            Setting::set('emergency_pushover_enabled', (bool) $validated['pushover_enabled']);
        }
        if (isset($validated['auto_defense'])) {
            Setting::set('emergency_auto_defense', (bool) $validated['auto_defense']);
        }

        return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពការកំណត់ប្រព័ន្ធប្រកាសអាសន្នបន្ទាន់ដោយជោគជ័យ!');
    }

    /**
     * Test Emergency Voice Call Outbound
     */
    public function testEmergencyCall(Request $request)
    {
        $phone = $request->input('phone') ?: Setting::get('emergency_phone', config('services.emergency.phone', '0964618507'));
        $msg = "This is a test emergency call from Saint Paul Institute Cyber Security Engine. All security channels are operational.";

        $sent = EmergencyAlertService::triggerVoiceCall($phone, $msg);
        return redirect()->back()->with('success', "បានបញ្ជូនការសាកល្បង Call ទៅកាន់លេខទូរស័ព្ទ {$phone} រួចរាល់!");
    }

    /**
     * Test Emergency SMS Outbound
     */
    public function testEmergencySms(Request $request)
    {
        $phone = $request->input('phone') ?: Setting::get('emergency_phone', config('services.emergency.phone', '0964618507'));
        $msg = "🚨 [SPI E-LMS ALARM TEST] នេះជាសារតេស្តប្រព័ន្ធប្រកាសអាសន្នសន្តិសុខទូរស័ព្ទបន្ទាន់។ ប្រព័ន្ធដំណើរការបាន ១០០%!";

        $sent = EmergencyAlertService::sendEmergencySms($phone, $msg);
        return redirect()->back()->with('success', "បានបញ្ជូនសារ SMS តេស្តទៅកាន់លេខទូរស័ព្ទ {$phone} រួចរាល់!");
    }

    /**
     * Ban Telegram User directly from UI
     */
    public function banTelegramUser(Request $request)
    {
        $userId = $request->input('user_id');
        if (empty($userId)) {
            return redirect()->back()->with('error', 'User ID is required.');
        }

        \Illuminate\Support\Facades\Cache::forever("tg_banned_{$userId}", true);
        $adminChatId = config('services.telegram.admin_chat_id');
        if ($adminChatId) {
            app(\App\Services\TelegramService::class)->banChatMember($userId, $adminChatId);
        }

        return redirect()->back()->with('success', "Telegram User ID {$userId} has been banned from the group.");
    }

    /**
     * Clear Forensics and Honeypot Logs
     */
    public function clearForensics(Request $request)
    {
        @file_put_contents(storage_path('logs/telegram_forensics.log'), '');
        @file_put_contents(storage_path('logs/attacker_log.txt'), '');

        return redirect()->back()->with('success', 'Cyber threat logs & forensics cleared successfully.');
    }

    /**
     * Simulate a live security incident to test Telegram alert
     */
    public function simulateAlert(Request $request)
    {
        $fakeAttacker = [
            'id'            => rand(100000000, 999999999),
            'username'      => 'simulated_actor_' . rand(10, 99),
            'first_name'    => 'Test Intruder',
            'language_code' => 'EN',
        ];

        \App\Services\TelegramSecurityPipeline::triggerForensicAlert(
            $fakeAttacker,
            'Simulated Security Exploit (Admin Test)',
            'HIGH',
            "Manual security simulation test triggered from Admin Dashboard at " . now()->toDateTimeString(),
            request()->ip() ?: '127.0.0.1',
            request()->userAgent() ?: 'ELMS-Admin-Simulation'
        );

        return redirect()->back()->with('success', 'Simulated threat alert dispatched to Telegram Admin group successfully!');
    }
}

