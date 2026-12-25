<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The practice lab and the AI assistant now have permissions of their own. Student permissions saved
 * before that do not list them, so they are added once: nobody loses a page they could open.
 */
return new class extends Migration
{
    private const ADDED = ['Use Practice Lab', 'Use AI Assistant'];

    public function up(): void
    {
        $this->change(fn (array $saved) => array_values(array_unique([...$saved, ...self::ADDED])));
    }

    public function down(): void
    {
        $this->change(fn (array $saved) => array_values(array_diff($saved, self::ADDED)));
    }

    private function change(Closure $with): void
    {
        $saved = Schema::hasTable('settings') ? Setting::get('role_permissions_Student') : null;
        if (is_array($saved)) {
            Setting::set('role_permissions_Student', $with($saved));
            Cache::forget('settings.role_permissions_student');
        }
    }
};
