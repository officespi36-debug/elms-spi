<?php

use App\Models\CourseGradeRule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        CourseGradeRule::createSchema();
    }

    public function down(): void
    {
        Schema::dropIfExists('course_grade_rules');
    }
};
