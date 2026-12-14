<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Remove the fake data that AuthLogController::ensureSampleDataExists()
 * wrote into the real database each time an admin opened the
 * Authentication Module (the generator itself has been deleted).
 *
 * Only rows carrying the generator's exact signatures are touched:
 *
 *  1. auth_logs: the 65-row filler (email admin_N@elms.edu.kh, device
 *     "Automated Scanner", browser "Bot CLI") and the six hard-coded
 *     sample rows (fixed IP + device + browser + location). The real login
 *     flow never writes these device/browser names or a location.
 *  2. jwt_sessions: tokens starting "jwt_token_" / "jwt_live_". Real
 *     sessions store a JWT issued by JWTAuth ("eyJ...").
 *  3. users: the generator "locked" accounts by setting login_attempts to
 *     5–7, locked_until to +2 days and status to 'suspended'. The real login
 *     flow resets login_attempts to 0 when it locks an account, so a stored
 *     value of 5 or more can only come from the generator. Their status is
 *     restored to 'active' only when is_active is still true: an admin
 *     suspension (UserController) always sets is_active = false, and those
 *     are left alone.
 *
 * Not reversible: the removed rows were fabricated.
 */
return new class extends Migration
{
    public function up(): void
    {
        $removedLogs = 0;
        $removedSessions = 0;
        $restoredUsers = 0;
        $clearedCounters = 0;

        if (Schema::hasTable('auth_logs')) {
            $removedLogs += DB::table('auth_logs')
                ->whereNull('user_id')
                ->where('device', 'Automated Scanner')
                ->where('browser', 'Bot CLI')
                ->where('email', 'like', 'admin%@elms.edu.kh')
                ->delete();

            if (Schema::hasColumn('auth_logs', 'location')) {
                $samples = [
                    ['192.168.1.10', 'Windows Desktop', 'Chrome 125', 'Phnom Penh, Cambodia'],
                    ['110.74.218.45', 'MacBook Pro', 'Safari 17', 'Siem Reap, Cambodia'],
                    ['175.100.20.12', 'iPhone 15 Pro', 'Mobile Safari', 'Battambang, Cambodia'],
                    ['45.22.178.99', 'Automated Bot', 'Script Terminal', 'Moscow, Russia'],
                    ['103.45.22.11', 'Proxy Node', 'cURL CLI', 'Beijing, China'],
                ];
                foreach ($samples as [$ip, $device, $browser, $location]) {
                    $removedLogs += DB::table('auth_logs')
                        ->where('ip_address', $ip)
                        ->where('device', $device)
                        ->where('browser', $browser)
                        ->where('location', $location)
                        ->delete();
                }
            }
        }

        if (Schema::hasTable('jwt_sessions')) {
            $removedSessions = DB::table('jwt_sessions')
                ->where(function ($q) {
                    $q->where('token', 'like', 'jwt_token_%')
                      ->orWhere('token', 'like', 'jwt_live_%');
                })
                ->delete();
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'login_attempts')) {
            $restore = DB::table('users')
                ->where('login_attempts', '>=', 5)
                ->where('status', 'suspended');
            if (Schema::hasColumn('users', 'is_active')) {
                $restore->where(function ($q) {
                    $q->whereNull('is_active')->orWhere('is_active', true);
                });
            }
            $restoredUsers = $restore->update(['status' => 'active']);

            $clearedCounters = DB::table('users')
                ->where('login_attempts', '>=', 5)
                ->update(['login_attempts' => 0, 'locked_until' => null]);
        }

        foreach (['auth_module_summary_stats', 'auth_module_summary_stats_v2', 'auth_module_overview_analytics_v1', 'auth_sample_data_ensured'] as $key) {
            try {
                cache()->forget($key);
            } catch (\Throwable $e) {
                // cache store not reachable during migrate: entries expire within a minute anyway
            }
        }

        Log::info('Removed fabricated Authentication Module data', [
            'auth_logs_removed'     => $removedLogs,
            'jwt_sessions_removed'  => $removedSessions,
            'users_unsuspended'     => $restoredUsers,
            'users_counter_cleared' => $clearedCounters,
        ]);
    }

    public function down(): void
    {
        // Nothing to restore: the removed rows were fabricated.
    }
};
