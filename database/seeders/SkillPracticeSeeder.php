<?php

namespace Database\Seeders;

use App\Models\Major;
use App\Services\SkillPracticeService;
use Illuminate\Database\Seeder;

class SkillPracticeSeeder extends Seeder
{
    public function run(): void
    {
        $majors = [
            ['code' => 'IT', 'name' => 'Information Technology', 'name_kh' => 'ព័ត៌មានវិទ្យា', 'icon' => 'laptop', 'color' => '#3b82f6', 'sort_order' => 1],
            ['code' => 'SW', 'name' => 'Social Work', 'name_kh' => 'សង្គមកិច្ចវិទ្យា', 'icon' => 'users', 'color' => '#a855f7', 'sort_order' => 2],
            ['code' => 'AG', 'name' => 'Agronomy', 'name_kh' => 'ក្សេត្រសាស្ត្រ', 'icon' => 'sprout', 'color' => '#22c55e', 'sort_order' => 3],
            ['code' => 'Eng', 'name' => 'English Literature', 'name_kh' => 'ភាសាអង់គ្លេស', 'icon' => 'book-open', 'color' => '#f59e0b', 'sort_order' => 4],
            ['code' => 'TUM', 'name' => 'Tourism Management', 'name_kh' => 'គ្រប់គ្រងទេសចរណ៍', 'icon' => 'plane', 'color' => '#f97316', 'sort_order' => 5],
        ];
        foreach ($majors as $major) {
            Major::query()->updateOrCreate(['code' => $major['code']], $major + ['is_active' => true]);
        }

        // The exercises themselves are kept in resources/skill-practice.
        SkillPracticeService::createSchema();
        SkillPracticeService::saveCatalogue();
    }
}
