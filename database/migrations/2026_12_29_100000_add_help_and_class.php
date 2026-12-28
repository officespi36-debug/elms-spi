<?php

use App\Services\AccountService;
use App\Services\HelpService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        HelpService::createTable();
        AccountService::ready();
    }

    public function down(): void
    {
        Schema::dropIfExists('help_faqs');
    }
};
