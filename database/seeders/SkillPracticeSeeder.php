<?php

namespace Database\Seeders;

use App\Models\Major;
use App\Models\SkillExercise;
use App\Models\SkillExerciseItem;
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

        foreach ($majors as $majorData) {
            Major::query()->updateOrCreate(
                ['code' => $majorData['code']],
                $majorData + ['is_active' => true]
            );
        }

        $this->seedExercise('IT', 'sql-join-group-by', 'SQL JOIN និង GROUP BY', 'code',
            'សាកល្បងសំណួរជ្រើសរើស និងសរសេរខ្សែសង្វាក់ SQL', 'medium', 15, 50,
            [
                ['prompt' => 'SQL JOIN មួយណាភ្ជាប់អត្រីប៊ូតស្ទើរតែទាំងអស់ពីតារាងខាងឆ្វេង?', 'payload' => ['options' => ['INNER JOIN', 'LEFT JOIN', 'RIGHT JOIN', 'CROSS JOIN']], 'answer' => ['value' => 'LEFT JOIN'], 'hint' => 'គិតពីតារាងខាងឆ្វេង', 'explanation' => 'LEFT JOIN រក្សាកំណត់ត្រាទាំងអស់ពីតារាងខាងឆ្វេង។'],
                [
                    'prompt' => 'តារាង students(id, name) និង scores(student_id, score) មានទិន្នន័យសាកល្បង។ សរសេរ SELECT JOIN ដែលបង្ហាញឈ្មោះសិស្ស និងពិន្ទុរបស់ពួកគេ។',
                    'payload' => [
                        'placeholder' => 'SELECT students.name, scores.score FROM students JOIN scores ON scores.student_id = students.id',
                        'runner' => [
                            'tables' => [
                                [
                                    'name' => 'students',
                                    'columns' => [['name' => 'id', 'type' => 'INTEGER'], ['name' => 'name', 'type' => 'TEXT']],
                                    'rows' => [['id' => 1, 'name' => 'Dara'], ['id' => 2, 'name' => 'Sophea'], ['id' => 3, 'name' => 'Vanna']],
                                ],
                                [
                                    'name' => 'scores',
                                    'columns' => [['name' => 'student_id', 'type' => 'INTEGER'], ['name' => 'score', 'type' => 'INTEGER']],
                                    'rows' => [['student_id' => 1, 'score' => 88], ['student_id' => 2, 'score' => 72]],
                                ],
                            ],
                            'expected_columns' => ['name', 'score'],
                            'expected_rows' => [['name' => 'Dara', 'score' => 88], ['name' => 'Sophea', 'score' => 72]],
                        ],
                    ],
                    'answer' => ['runner' => true],
                    'hint' => 'ភ្ជាប់ scores.student_id ទៅ students.id ហើយជ្រើសរើស name និង score។',
                    'explanation' => 'JOIN ភ្ជាប់ rows តាម foreign key។ ក្នុងករណីនេះ scores.student_id ត្រូវនឹង students.id។',
                ],
            ]);

        $this->seedExercise('SW', 'ethical-case-study', 'ករណីសិក្សាសីលធម៌ការងារសង្គម', 'scenario',
            'វិភាគអតិថិជន និងរក្សាការសម្ងាត់ដោយសុវត្ថិភាព', 'medium', 15, 50,
            [
                ['prompt' => 'អតិថិជនស្នើសុំមិនប្រាប់ព័ត៌មានឱ្យគ្រួសារដឹង។ អ្នកគួរធ្វើអ្វី?', 'payload' => ['options' => ['ចែករំលែកភ្លាម', 'ពន្យល់សិទ្ធិឯកជនភាព និងលើកករណីផុតបន្ទុក', 'មិនអនុវត្តច្បាប់ទាំងស្រុង', 'លួចសារព័ត៌មាន']], 'answer' => ['value' => 'ពន្យល់សិទ្ធិឯកជនភាព និងលើកករណីផុតបន្ទុក'], 'hint' => 'ករណីការពារកុមារ/សុខភាពអាចមានលើកលែង', 'explanation' => 'ត្រូវពន្យល់សិទ្ធិឯកជនភាព និងធ្វើតាមគោលការការពារដែលផ្អែកលើសុវត្ថិភាព។'],
            ]);

        $this->seedExercise('AG', 'rice-pest-image-id', 'សម្គាល់សត្វល្អិតស្លឹកស្រូវ', 'image_id',
            'សម្គាល់ជំងឺ និងសត្វល្អិតពីបញ្ជីករណី', 'easy', 10, 40,
            [
                ['prompt' => 'ស្លឹកស្រូវមានប្រឡាយស្បែកស និងស្លឹកស្ងួត តើជាសញ្ញាអ្វី?', 'payload' => ['options' => ['ល្អិតទឹកដោះ', 'ដំបៅស្លឹក', 'អស់ជាតិទឹក', 'ជំងឺពងស']], 'answer' => ['value' => 'ដំបៅស្លឹក'], 'hint' => 'ពិនិត្យលើសញ្ញាជំងឺចម្លង', 'explanation' => 'សញ្ញាលើស្លឹកអាចជាប់ខ្ជាប់នឹងជំងឺ និងតម្រូវការតាមដានវាល។'],
            ]);

        $this->seedExercise('Eng', 'present-tense-fill', 'Present Perfect និង Past Simple', 'fill_blank',
            'ជ្រើសរើសកាលវេលាដែលត្រឹមត្រូវក្នុងប្រយោគ', 'easy', 10, 30,
            [
                ['prompt' => 'I ___ Phnom Penh twice. (visit)', 'payload' => ['placeholder' => 'have visited'], 'answer' => ['text' => 'have visited'], 'hint' => 'ចំនួនដងដែលជាប់នឹងពេលបច្ចុប្បន្ន', 'explanation' => 'Present Perfect ប្រើ have/has + past participle។'],
            ]);

        $this->seedExercise('TUM', 'tour-itinerary-order', 'រៀបលំដាប់កម្មវិធីទេសចរណ៍', 'matching',
            'តម្រៀបកំណត់ត្រាអញ្ជើញភ្ញៀវ ៣ ថ្ងៃ', 'medium', 20, 60,
            [
                ['prompt' => 'ភ្ជាប់លំដាប់សកម្មភាពមួយជាមួយថ្ងៃដែលសមស្រប:', 'payload' => ['pairs' => [['ដំណើរទៅភ្នំបាខែង', 'ថ្ងៃទី ១'], ['ទស្សនាអង្គរវត្ត', 'ថ្ងៃទី ២'], ['ញ៉ាំអាហារល្ងាចតាមបណ្ដោយទន្លេ', 'ថ្ងៃទី ៣']]], 'answer' => ['pairs' => [['ដំណើរទៅភ្នំបាខែង', 'ថ្ងៃទី ១'], ['ទស្សនាអង្គរវត្ត', 'ថ្ងៃទី ២'], ['ញ៉ាំអាហារល្ងាចតាមបណ្ដោយទន្លេ', 'ថ្ងៃទី ៣']]], 'hint' => 'ចាប់ផ្តើមដោយការមកដល់មុន', 'explanation' => 'កាលវិភាគគួរតែឆ្លងកាត់ការធ្វើដំណើរនិងពេលសម្រាកសមរម្យ។'],
            ]);
    }

    private function seedExercise(
        string $majorCode,
        string $slug,
        string $title,
        string $type,
        string $description,
        string $difficulty,
        int $minutes,
        int $xp,
        array $items
    ): void {
        $major = Major::query()->where('code', $majorCode)->firstOrFail();
        $exercise = SkillExercise::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'major_id' => $major->id,
                'title' => $title,
                'description' => $description,
                'exercise_type' => $type,
                'difficulty' => $difficulty,
                'estimated_minutes' => $minutes,
                'xp_reward' => $xp,
                'passing_percent' => 60,
                'is_published' => true,
            ]
        );

        foreach ($items as $index => $item) {
            SkillExerciseItem::query()->updateOrCreate(
                ['exercise_id' => $exercise->id, 'item_order' => $index + 1],
                [
                    'prompt' => $item['prompt'],
                    'payload_json' => $item['payload'],
                    'answer_json' => $item['answer'],
                    'hint_text' => $item['hint'] ?? null,
                    'explanation_text' => $item['explanation'] ?? null,
                    'points' => 10,
                ]
            );
        }
    }
}
