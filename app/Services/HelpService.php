<?php

namespace App\Services;

use App\Models\HelpFaq;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The questions students ask most, kept by the office. */
class HelpService
{
    public static function ready(): void
    {
        StoredFiles::ensure('help_faqs', fn () => Schema::hasTable('help_faqs'), fn () => self::createTable());
    }

    public static function createTable(): void
    {
        if (Schema::hasTable('help_faqs')) {
            return;
        }
        Schema::create('help_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('category', 40)->default('General');
            $table->string('question_km', 250);
            $table->string('question_en', 250)->nullable();
            $table->text('answer_km');
            $table->text('answer_en')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('published')->default(true);
            $table->timestamps();
        });
        foreach (self::first() as $i => [$category, $qKm, $qEn, $aKm, $aEn]) {
            HelpFaq::create(['category' => $category, 'question_km' => $qKm, 'question_en' => $qEn, 'answer_km' => $aKm, 'answer_en' => $aEn, 'position' => $i + 1]);
        }
    }

    /** @return list<array<string, mixed>> */
    public static function rows(bool $all = false): array
    {
        self::ready();

        return HelpFaq::when(! $all, fn ($q) => $q->where('published', true))->orderBy('position')->orderBy('id')->get()->map(fn (HelpFaq $row) => [
            'id' => $row->id, 'category' => $row->category, 'published' => $row->published,
            'question' => ['km' => $row->question_km, 'en' => $row->question_en ?: $row->question_km],
            'answer' => ['km' => $row->answer_km, 'en' => $row->answer_en ?: $row->answer_km],
        ])->all();
    }

    /** What the system itself does today; the office changes the words or adds its own. */
    private static function first(): array
    {
        return [
            ['Account', 'ខ្ញុំភ្លេចពាក្យសម្ងាត់ តើត្រូវធ្វើដូចម្តេច?', 'I forgot my password. What do I do?', 'នៅទំព័រចូលគណនី សូមចុច «ភ្លេចពាក្យសម្ងាត់» រួចធ្វើតាមការណែនាំ។', 'On the sign-in page choose “Forgot password” and follow the steps.'],
            ['Account', 'តើប្តូរពាក្យសម្ងាត់ ភាសា ឬពណ៌ផ្ទៃនៅឯណា?', 'Where do I change my password, language or theme?', 'បើក «គណនី និងជំនួយ» រួច «ការកំណត់»។', 'Open “Account & Help”, then “Settings”.'],
            ['Account', 'ឈ្មោះ លេខនិស្សិត ឬជំនាញរបស់ខ្ញុំខុស តើកែដូចម្តេច?', 'My name, student ID or major is wrong. How is it corrected?', 'បើក «ព័ត៌មានផ្ទាល់ខ្លួន» រួចចុច «ស្នើកែ» នៅក្បែរព័ត៌មាននោះ។ ការិយាល័យពិនិត្យ ហើយអ្នកទទួលការជូនដំណឹង។', 'Open “My Profile” and choose “Ask for a correction” beside it. The office checks it and you are notified.'],
            ['Course Access', 'ហេតុអ្វីមេរៀនបន្ទាប់នៅចាក់សោ?', 'Why is the next lesson locked?', 'មេរៀនបើកតាមលំដាប់។ សូមបញ្ចប់មេរៀនមុនជាមុនសិន។ បើមេរៀនមានវីដេអូ ត្រូវមើលយ៉ាងតិច 90%។ បើមានកម្រងសំណួរ ឬកិច្ចការភ្ជាប់ ត្រូវធ្វើវាផង។', 'Lessons open in order, so finish the one before it first. A video must be watched to at least 90%, and a quiz or assignment that belongs to the lesson must be done.'],
            ['Course Access', 'តើរៀនពេលគ្មានអ៊ីនធឺណិតបានទេ?', 'Can I study without internet?', 'បាន។ បើក «រៀនក្រៅបណ្តាញ» ពេលមានអ៊ីនធឺណិត រួចទាញយកមេរៀនដែលគ្រូអនុញ្ញាត។ វឌ្ឍនភាពត្រូវបានផ្ញើទៅប្រព័ន្ធ ពេលអ្នកភ្ជាប់អ៊ីនធឺណិតវិញ។', 'Yes. While online, open “Offline Learning” and save the lessons your teacher allows. Your progress is sent when you are connected again.'],
            ['Course Access', 'តើធ្វើដូចម្តេចទើបទទួលបានវិញ្ញាបនបត្រ?', 'How do I get a certificate?', 'បំពេញលក្ខខណ្ឌនៃវគ្គ រួចគ្រូស្នើ ហើយរដ្ឋបាលអនុម័ត។ អ្នកអាចមើលអ្វីដែលនៅខ្វះក្នុង «សមិទ្ធផល និងវិញ្ញាបនបត្រ»។', 'Meet the requirements of the course; your teacher nominates you and the administration approves. “Achievements & Certificates” shows what is missing.'],
            ['General', 'តើសួរគ្រូអំពីមេរៀននៅឯណា?', 'Where do I ask my teacher about a lesson?', 'បើក «សារ និងការពិភាក្សា» រួចជ្រើសគ្រូ ឬផ្ញើសំណួរតាមវគ្គ។ ទំព័រជំនួយនេះសម្រាប់បញ្ហាគណនី ការបង់ប្រាក់ និងប្រព័ន្ធ។', 'Open “Communication” and choose your teacher, or send a question for the course. This help page is for your account, payments and the system.'],
        ];
    }
}
