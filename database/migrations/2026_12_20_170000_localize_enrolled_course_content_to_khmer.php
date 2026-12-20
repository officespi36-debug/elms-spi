<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lessons') && Schema::hasColumn('lessons', 'kh_title')) {
            $lessonTitles = [
                'Unit 1: Introduction & Principles' => 'មេរៀនទី១៖ ការណែនាំ និងគោលការណ៍គ្រឹះ',
                'Unit 2: Core Methodologies' => 'មេរៀនទី២៖ វិធីសាស្ត្រស្នូល',
                'Unit 3: Practical Laboratory Case' => 'មេរៀនទី៣៖ ករណីសិក្សាអនុវត្តជាក់ស្តែង',
            ];

            foreach ($lessonTitles as $titleEn => $titleKh) {
                DB::table('lessons')
                    ->where('title', $titleEn)
                    ->where(function ($q) use ($titleEn) {
                        $q->whereNull('kh_title')
                            ->orWhere('kh_title', '')
                            ->orWhere('kh_title', $titleEn);
                    })
                    ->update(['kh_title' => $titleKh]);
            }
        }

        if (Schema::hasTable('modules') && Schema::hasColumn('modules', 'kh_title')) {
            $moduleTitles = [
                'Module 1: Fundamental Concepts' => 'ម៉ូឌុល ១៖ គោលគំនិតមូលដ្ឋាន',
            ];

            foreach ($moduleTitles as $titleEn => $titleKh) {
                DB::table('modules')
                    ->where('title', $titleEn)
                    ->where(function ($q) use ($titleEn) {
                        $q->whereNull('kh_title')
                            ->orWhere('kh_title', '')
                            ->orWhere('kh_title', $titleEn);
                    })
                    ->update(['kh_title' => $titleKh]);
            }
        }

        if (Schema::hasTable('subjects') && Schema::hasColumn('subjects', 'name_kh')) {
            DB::table('subjects')
                ->where(function ($q) {
                    $q->where('code', 'SUB-IT-102')
                        ->orWhere('name', 'C Programming');
                })
                ->where(function ($q) {
                    $q->whereNull('name_kh')
                        ->orWhere('name_kh', '')
                        ->orWhere('name_kh', 'C Programming')
                        ->orWhere('name_kh', 'ភាសា C Programming');
                })
                ->update(['name_kh' => 'ការសរសេរកម្មវិធីភាសាស៊ី']);
        }

        if (Schema::hasTable('courses') && Schema::hasColumn('courses', 'title_kh')) {
            $courseTitles = [
                'CRS-IT-WD101' => [
                    'old' => 'ការអភិវឌ្ឍគេហទំព័រជាមួយ Vue និង Laravel',
                    'new' => 'ការអភិវឌ្ឍគេហទំព័រជាមួយវូ និងឡារ៉ាវែល',
                ],
                'CRS-IT-CP101' => [
                    'old' => 'មូលដ្ឋានគ្រឹះនៃការសរសេរកូដ C',
                    'new' => 'មូលដ្ឋានគ្រឹះនៃការសរសេរកម្មវិធីភាសាស៊ី',
                ],
            ];

            foreach ($courseTitles as $code => $titles) {
                DB::table('courses')
                    ->where('code', $code)
                    ->where(function ($q) use ($titles) {
                        $q->whereNull('title_kh')
                            ->orWhere('title_kh', '')
                            ->orWhere('title_kh', $titles['old']);
                    })
                    ->update(['title_kh' => $titles['new']]);
            }
        }
    }

    public function down(): void
    {
        // Khmer translations are intentionally retained.
    }
};
