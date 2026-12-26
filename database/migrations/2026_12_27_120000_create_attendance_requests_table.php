<?php

use App\Services\AttendanceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        AttendanceService::createSchema();
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_requests');
    }
};
