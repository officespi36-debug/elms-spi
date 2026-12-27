<?php

use App\Services\PracticeWorkService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        PracticeWorkService::createSchema();
    }

    public function down(): void
    {
        foreach (['portfolio_reviews', 'portfolio_files', 'portfolio_projects', 'lab_submissions', 'lab_runs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
