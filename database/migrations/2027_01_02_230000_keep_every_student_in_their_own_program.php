<?php

use App\Services\EnrollmentService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /** The two repairs before went by who made the enrolment and missed some; this one goes by real work only. */
    public function up(): void
    {
        $count = app(EnrollmentService::class)->leaveOtherPrograms(before: EnrollmentService::ASKED_SINCE);
        Log::info("Old untouched enrolments in courses of other programs cancelled: {$count}");
    }

    public function down(): void
    {
        // Nothing was deleted; a student joins again from the catalogue.
    }
};
