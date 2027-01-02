<?php

use App\Services\EnrollmentService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        $count = app(EnrollmentService::class)->leaveOtherPrograms();
        Log::info("Enrolments in courses of other programs cancelled: {$count}");
    }

    public function down(): void
    {
        // Nothing was deleted; a student joins again from the catalogue.
    }
};
