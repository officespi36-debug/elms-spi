<?php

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

        $item = SkillExerciseItem::query()
            ->where('item_order', 2)
            ->whereHas('exercise', fn ($query) => $query->where('slug', 'sql-join-group-by'))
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

    public function down(): void
    {
        if (!Schema::hasTable('skill_exercises') || !Schema::hasTable('skill_exercise_items')) {
            return;
        }

        $item = SkillExerciseItem::query()
            ->where('item_order', 2)
            ->whereHas('exercise', fn ($query) => $query->where('slug', 'sql-join-group-by'))
            ->first();
        if (!$item) {
            return;
        }

        $item->prompt = 'សរសេរក្នុងទម្រង់ JSON៖ ជម្រើសស្តាំត្រូវបញ្ចូល៖';
        $item->payload_json = ['placeholder' => 'LEFT JOIN users ON users.id = orders.user_id'];
        $item->answer_json = ['text' => 'join'];
        $item->hint_text = 'រកមើលលក្ខណៈភ្ជាប់តារាង';
        $item->explanation_text = 'JOIN ត្រូវភ្ជាប់លើ foreign key និង primary key។';
        $item->save();
    }
};
