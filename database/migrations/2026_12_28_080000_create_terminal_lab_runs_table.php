<?php

use App\Services\TerminalLabService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        TerminalLabService::createSchema();
    }

    public function down(): void
    {
        Schema::dropIfExists('terminal_lab_runs');
    }
};
