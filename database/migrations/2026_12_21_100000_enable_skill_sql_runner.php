<?php

use App\Models\SkillExercise;
use App\Models\SkillExerciseItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('skill_exercises') || !Schema::hasTable('skill_exercise_items')) {
            return;
        }

        $exercise = SkillExercise::query()->where('slug', 'sql-join-group-by')->first();
        if (!$exercise) {
            return;
        }
        $exercise->exercise_type = 'code';
        $exercise->save();

        $item = SkillExerciseItem::query()
            ->where('exercise_id', $exercise->id)
            ->where('item_order', 2)
            ->first();
        if (!$item) {
            return;
        }

        $item->prompt = 'តារាង students(id, name) និង scores(student_id, score) មានទិន្នន័យសាកល្បង។ សរសេរ SELECT JOIN ដែលបង្ហាញឈ្មោះសិស្ស និងពិន្ទុរបស់ពួកគេ។';
        $item->payload_json = [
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
        ];
        $item->answer_json = ['runner' => true];
        $item->hint_text = 'ភ្ជាប់ scores.student_id ទៅ students.id ហើយជ្រើសរើស name និង score។';
        $item->explanation_text = 'JOIN ភ្ជាប់ rows តាម foreign key។ ក្នុងករណីនេះ scores.student_id ត្រូវនឹង students.id។';
        $item->save();
    }

    public function down(): void
    {
        if (!Schema::hasTable('skill_exercises') || !Schema::hasTable('skill_exercise_items')) {
            return;
        }

        $exercise = SkillExercise::query()->where('slug', 'sql-join-group-by')->first();
        if (!$exercise) {
            return;
        }
        $exercise->exercise_type = 'mcq';
        $exercise->save();

        $item = SkillExerciseItem::query()
            ->where('exercise_id', $exercise->id)
            ->where('item_order', 2)
            ->first();
        if (!$item) {
            return;
        }

        $item->prompt = 'សរសេរឈ្មោះ JOIN ដែលរក្សាទុកកំណត់ត្រាទាំងអស់ពីតារាងខាងឆ្វេង៖';
        $item->payload_json = ['placeholder' => 'LEFT JOIN'];
        $item->answer_json = ['accepted' => ['LEFT JOIN']];
        $item->hint_text = 'ពិនិត្យមើលឈ្មោះ JOIN ដែលរក្សាទុកតារាងខាងឆ្វេង';
        $item->explanation_text = 'LEFT JOIN រក្សាទុកកំណត់ត្រាទាំងអស់ពីតារាងខាងឆ្វេង ហើយភ្ជាប់កំណត់ត្រាដែលត្រូវគ្នាពីតារាងខាងស្តាំ។';
        $item->save();
    }
};
