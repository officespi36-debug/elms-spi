<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Drop two tables that no code reads or writes: certificate_auto_rules (the
 * Certificates page shows fixed rules from CertificateController instead)
 * and vtt_subtitles. Neither has a model, and no table references them.
 *
 * A table is dropped only while it is empty, so no data can be lost; if
 * rows are found it is kept and a warning is logged.
 */
return new class extends Migration
{
    private const TABLES = ['certificate_auto_rules', 'vtt_subtitles'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->count();
            if ($rows > 0) {
                Log::warning("Kept table {$table}: it is unused by the app but holds {$rows} row(s).");
                continue;
            }

            Schema::drop($table);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('certificate_auto_rules')) {
            Schema::create('certificate_auto_rules', function (Blueprint $t) {
                $t->id();
                $t->boolean('auto_issue_enabled')->default(true);
                $t->boolean('require_progress_100')->default(true);
                $t->boolean('require_post_test_passed')->default(true);
                $t->boolean('require_assignments_passed')->default(true);
                $t->boolean('require_payment_verified')->default(true);
                $t->boolean('require_no_violations')->default(true);
                $t->unsignedBigInteger('default_template_id')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('vtt_subtitles') && Schema::hasTable('lessons')) {
            Schema::create('vtt_subtitles', function (Blueprint $t) {
                $t->id();
                $t->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $t->string('language_code', 10)->default('kh');
                $t->longText('vtt_content')->nullable();
                $t->json('cues_data')->nullable();
                $t->boolean('is_ai_translated')->default(false);
                $t->timestamps();
            });
        }
    }
};
