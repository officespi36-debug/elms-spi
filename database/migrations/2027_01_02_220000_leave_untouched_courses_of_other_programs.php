<?php

use App\Services\EnrollmentService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /** The first repair kept courses recorded as joined by the student, so programs stayed mixed on the Dashboard. */
    public function up(): void
    {
        $count = app(EnrollmentService::class)->leaveOtherPrograms(ownChoice: true);
        Log::info("Untouched enrolments in courses of other programs cancelled: {$count}");
    }

    public function down(): void
    {
        // Nothing was deleted; a student joins again from the catalogue.
    }
};
