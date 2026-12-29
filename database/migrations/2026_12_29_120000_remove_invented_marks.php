<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/** Takes out the marks that the old seeders invented. A copy of every row stays in demo_submission_backups. */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('assignments:remove-demo', ['--apply' => true, '--marks-only' => true]);
        Log::info('Invented marks removed: '.Artisan::output());
    }

    public function down(): void
    {
        Artisan::call('assignments:remove-demo', ['--rollback' => true]);
    }
};
