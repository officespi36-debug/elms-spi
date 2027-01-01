<?php

use App\Services\OnboardingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        OnboardingService::createSchema();
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_programs');
        Schema::dropIfExists('onboarding_profiles');
    }
};
