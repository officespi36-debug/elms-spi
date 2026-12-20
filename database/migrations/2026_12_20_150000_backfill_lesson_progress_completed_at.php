<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lesson_progress')) {
            return;
        }

        $columns = Schema::getColumnListing('lesson_progress');
        $timestampSource = in_array('client_updated_at', $columns, true)
            ? 'COALESCE(client_updated_at, updated_at, CURRENT_TIMESTAMP)'
            : 'COALESCE(updated_at, CURRENT_TIMESTAMP)';

        DB::table('lesson_progress')
            ->whereNull('completed_at')
            ->where('percent', '>=', 100)
            ->update([
                'completed_at' => DB::raw($timestampSource),
            ]);
    }

    public function down(): void
    {
        // Data backfill is intentionally irreversible.
    }
};
