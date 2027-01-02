<?php

namespace App\Support;

/** What to do in the starting assignments of a course, by title. Teachers can write their own text over it. */
final class SampleAssignments
{
    /** Texts that only said "read the instructions" although there were none. */
    public const EMPTY = ['សូមអានសេចក្តីណែនាំ ហើយប្រគល់ឯកសារ ការភ្ជាប់ Link ឬអត្ថបទចម្លើយមុនកាលបរិច្ឆេទកំណត់។'];

    /** The two exercises in C; they once also landed in courses of other programs. */
    public const C_ONLY = ['លំហាត់ Loop និង Array', 'សរសេរកម្មវិធីគណនា និង Pointer'];

    /** @var array<string, array{0: list<string>, 1: string, 2: list<string>, 3: string}> steps and what to hand in, Khmer then English */
    private const TASKS = [
        'លំហាត់ Loop និង Array' => [
            ['សរសេរកម្មវិធីភាសា C មួយ ដែលឱ្យអ្នកប្រើបញ្ចូលលេខ 10 ហើយរក្សាទុកក្នុង Array។', 'ប្រើ Loop ដើម្បីរកផលបូក មធ្យមភាគ លេខធំបំផុត និងលេខតូចបំផុត។', 'បង្ហាញលេខទាំង 10 បញ្ច្រាសពីក្រោយមកមុខ។', 'សាកជាមួយលេខ 2 ឈុតផ្សេងគ្នា។'],
            'ឯកសារកូដ (.c) ឬចម្លងកូដដាក់ក្នុងប្រអប់ចម្លើយ រួមទាំងលទ្ធផលដែលកម្មវិធីបង្ហាញ។',
            ['Write a C program that asks for 10 numbers and keeps them in an array.', 'Use loops to find the sum, the average, the largest and the smallest number.', 'Show the 10 numbers in reverse order.', 'Try it with two different sets of numbers.'],
            'The code file (.c), or the code pasted in the answer box, with what the program printed.',
        ],
        'សរសេរកម្មវិធីគណនា និង Pointer' => [
            ['សរសេរកម្មវិធីគណនាភាសា C ដែលមាន បូក ដក គុណ និងចែក។', 'ដាក់ប្រមាណវិធីនីមួយៗក្នុង Function ផ្ទាល់ខ្លួន ហើយបង្ហាញសារពេលចែកនឹងសូន្យ។', 'សរសេរ Function មួយឈ្មោះ swap ដែលប្រើ Pointer ដើម្បីប្តូរតម្លៃអថេរពីរ។', 'ពន្យល់ខ្លីៗថា ហេតុអ្វី swap ត្រូវការ Pointer។'],
            'ឯកសារកូដ (.c) និងការពន្យល់ 2 ទៅ 3 ប្រយោគក្នុងប្រអប់ចម្លើយ។',
            ['Write a calculator in C that adds, subtracts, multiplies and divides.', 'Put each operation in its own function and show a message when dividing by zero.', 'Write a function called swap that uses pointers to exchange two variables.', 'Explain briefly why swap needs pointers.'],
            'The code file (.c) and an explanation of 2 to 3 sentences in the answer box.',
        ],
        'បង្កើតទំព័រប្រព័ន្ធគ្រប់គ្រងដោយ Vue និង Laravel' => [
            ['បង្កើតទំព័រមួយសម្រាប់គ្រប់គ្រងបញ្ជីសិស្ស ឬទំនិញ ដោយប្រើ Laravel និង Vue។', 'បង្ហាញបញ្ជីពី Database ហើយអាចបន្ថែម កែ និងលុបបាន។', 'ពិនិត្យទិន្នន័យមុនរក្សាទុក ហើយបង្ហាញសារពេលបញ្ចូលខុស។', 'ថតរូបទំព័រពេលវាដំណើរការ។'],
            'តំណ GitHub ឬឯកសារ ZIP (កុំដាក់ vendor, node_modules និង .env) រួមទាំងរូបថតទំព័រ។',
            ['Build one page that manages a list of students or products with Laravel and Vue.', 'Show the list from the database, and let it add, edit and delete.', 'Check the data before saving and show a message when something is wrong.', 'Take a screenshot of the page while it works.'],
            'A GitHub link or a ZIP file (without vendor, node_modules and .env), with the screenshot.',
        ],
        'ភ្ជាប់ API និងការធ្វើ Authentication' => [
            ['បង្កើត API ក្នុង Laravel សម្រាប់ចុះឈ្មោះ ចូលគណនី និងចាកចេញ។', 'ការពារ API មួយ ឱ្យប្រើបានតែអ្នកដែលបានចូលគណនី។', 'ហៅ API ពីទំព័រ Vue ហើយបង្ហាញឈ្មោះអ្នកដែលបានចូល។', 'សាកចូលដោយពាក្យសម្ងាត់ខុស ហើយបង្ហាញសារឱ្យច្បាស់។'],
            'តំណ GitHub ឬឯកសារ ZIP (កុំដាក់ vendor, node_modules និង .env) និងរូបថតពេលចូលបាន និងចូលមិនបាន។',
            ['Build a Laravel API to register, sign in and sign out.', 'Protect one API so that only signed-in people can use it.', 'Call the API from a Vue page and show the name of the signed-in person.', 'Try a wrong password and show a clear message.'],
            'A GitHub link or a ZIP file (without vendor, node_modules and .env), with screenshots of a successful and a failed sign-in.',
        ],
        'Front Office Guest Service Standard Operating Procedures' => [
            ['ជ្រើសរើសការងារមួយនៅកន្លែងទទួលភ្ញៀវ៖ ទទួលភ្ញៀវចូល ភ្ញៀវចាកចេញ ឬការត្អូញត្អែរ។', 'សរសេរជំហានធ្វើការតាមលំដាប់ ពីដើមដល់ចប់ យ៉ាងតិច 8 ជំហាន។', 'សរសេរប្រយោគដែលបុគ្គលិកត្រូវនិយាយនៅជំហានសំខាន់ៗ។', 'ប្រាប់ថាត្រូវធ្វើអ្វី ពេលមានបញ្ហាមួយកើតឡើង។'],
            'ឯកសារ Word ឬ PDF 1 ទៅ 2 ទំព័រ។',
            ['Choose one front office task: check-in, check-out or a complaint.', 'Write the steps in order from start to end, at least 8 steps.', 'Write what the staff should say at the important steps.', 'Say what to do when one problem comes up.'],
            'A Word or PDF file of 1 to 2 pages.',
        ],
        'Tourism Marketing Strategy & Eco-Tour Package Design' => [
            ['ជ្រើសរើសតំបន់ទេសចរណ៍ធម្មជាតិមួយក្នុងប្រទេសកម្ពុជា។', 'រៀបចំកញ្ចប់ដំណើរ 2 ថ្ងៃ 1 យប់៖ កម្មវិធីតាមម៉ោង កន្លែងស្នាក់នៅ និងអាហារ។', 'គណនាតម្លៃសម្រាប់មនុស្សម្នាក់ ដោយបង្ហាញចំណាយនីមួយៗ។', 'ប្រាប់ថាភ្ញៀវជានរណា ផ្សព្វផ្សាយតាមណា និងការពារបរិស្ថានដោយរបៀបណា។'],
            'ឯកសារ Word, PDF ឬ PowerPoint។',
            ['Choose one nature destination in Cambodia.', 'Plan a tour of 2 days and 1 night: programme by hour, place to stay and meals.', 'Work out the price per person and show each cost.', 'Say who the guests are, where you would advertise and how you protect nature.'],
            'A Word, PDF or PowerPoint file.',
        ],
        'ប្រឡងសម្រង់ Grammar និង Writing' => [
            ['សរសេរអត្ថបទជាភាសាអង់គ្លេស 150 ទៅ 200 ពាក្យ អំពីបទពិសោធន៍មួយដែលអ្នកចងចាំ។', 'ប្រើ Past Simple, Past Continuous និង Present Perfect យ៉ាងតិចម្តងមួយ។', 'គូសបន្ទាត់ក្រោម ឬសរសេរបញ្ជីកិរិយាសព្ទទាំងនោះ ហើយប្រាប់ឈ្មោះ Tense។', 'អានឡើងវិញ ហើយកែអក្ខរាវិរុទ្ធ មុនប្រគល់។'],
            'អត្ថបទក្នុងប្រអប់ចម្លើយ ឬឯកសារ Word/PDF។',
            ['Write 150 to 200 words in English about an experience you remember.', 'Use the past simple, past continuous and present perfect at least once each.', 'Underline or list those verbs and name the tense.', 'Read it again and correct the spelling before you hand it in.'],
            'The text in the answer box, or a Word or PDF file.',
        ],
        'រៀបចំបទសន្ទនាអង់គ្លេស' => [
            ['ជ្រើសរើសស្ថានភាពមួយ៖ នៅសណ្ឋាគារ នៅភោជនីយដ្ឋាន ឬពេលសម្ភាសន៍ការងារ។', 'សរសេរបទសន្ទនាជាភាសាអង់គ្លេសរវាងមនុស្ស 2 នាក់ យ៉ាងតិច 12 ប្រយោគ។', 'ប្រើសំណួរយ៉ាងតិច 4 និងពាក្យគួរសម ដូចជា could, would, please។', 'សរសេរបញ្ជីពាក្យថ្មី 5 ពាក្យ ជាមួយអត្ថន័យ។'],
            'អត្ថបទក្នុងប្រអប់ចម្លើយ ឬឯកសារ Word/PDF។ បើមានសំឡេងថត អាចដាក់តំណបាន។',
            ['Choose one situation: at a hotel, at a restaurant or in a job interview.', 'Write a conversation in English between two people, at least 12 lines.', 'Use at least 4 questions and polite words such as could, would and please.', 'List 5 new words with their meaning.'],
            'The text in the answer box, or a Word or PDF file. You can add a link to a recording.',
        ],
        'រៀបចំផែនការដាំដំណាំ និងគ្រប់គ្រងសត្វល្អិត' => [
            ['ជ្រើសរើសដំណាំមួយដែលដាំនៅតំបន់របស់អ្នក។', 'រៀបចំតារាងការងារ ពីរៀបចំដី ដល់ប្រមូលផល តាមសប្តាហ៍។', 'រកសត្វល្អិត 2 ប្រភេទ ដែលបំផ្លាញដំណាំនេះ និងសញ្ញានៃការខូចខាត។', 'សរសេរវិធីការពារ ដោយចាប់ផ្តើមពីវិធីដែលមិនប្រើថ្នាំគីមី។'],
            'ឯកសារ Word, Excel ឬ PDF។ អាចបន្ថែមរូបថតបាន។',
            ['Choose one crop that is grown in your area.', 'Make a work table by week, from preparing the soil to the harvest.', 'Find 2 pests of this crop and the signs of their damage.', 'Write how to protect the crop, starting with ways without chemicals.'],
            'A Word, Excel or PDF file. You can add photos.',
        ],
        'រាយការណ៍លទ្ធផលស្រាវជ្រាវកសិកម្ម' => [
            ['សង្កេតដំណាំ ឬចម្ការមួយ យ៉ាងតិច 3 ដង នៅថ្ងៃផ្សេងគ្នា។', 'កត់ត្រាទិន្នន័យក្នុងតារាង ដូចជាកម្ពស់ ចំនួនស្លឹក ទឹក ឬអាកាសធាតុ។', 'ពន្យល់ថាទិន្នន័យបង្ហាញអ្វី។', 'សរសេរសេចក្តីសន្និដ្ឋាន និងយោបល់ 1 ដើម្បីធ្វើឱ្យប្រសើរឡើង។'],
            'របាយការណ៍ Word ឬ PDF 1 ទៅ 3 ទំព័រ រួមទាំងតារាងទិន្នន័យ។',
            ['Observe a crop or a field at least 3 times on different days.', 'Record the data in a table, such as height, number of leaves, water or weather.', 'Explain what the data shows.', 'Write a conclusion and 1 idea to improve it.'],
            'A Word or PDF report of 1 to 3 pages, with the data table.',
        ],
        'គម្រោងជួយសហគមន៍ក្នុងតំបន់' => [
            ['ជ្រើសរើសបញ្ហាមួយក្នុងសហគមន៍របស់អ្នក ហើយពន្យល់ថាវាប៉ះពាល់នរណា។', 'កំណត់គោលដៅ 1 ដែលអាចវាស់បាន។', 'រៀបចំសកម្មភាព 3 យ៉ាង ជាមួយពេលវេលា អ្នកទទួលខុសត្រូវ និងថវិកា។', 'ប្រាប់ថាអ្នកនឹងដឹងដោយរបៀបណាថាគម្រោងបានជោគជ័យ។ កុំសរសេរឈ្មោះពិតរបស់អ្នករងគ្រោះ។'],
            'ឯកសារ Word ឬ PDF 2 ទៅ 3 ទំព័រ។',
            ['Choose one problem in your community and explain who it affects.', 'Set 1 goal that can be measured.', 'Plan 3 activities with time, person responsible and budget.', 'Say how you will know that the project worked. Do not write the real names of people affected.'],
            'A Word or PDF file of 2 to 3 pages.',
        ],
        'របាយការណ៍ការអភិវឌ្ឍសហគមន៍' => [
            ['ជ្រើសរើសសហគមន៍មួយ ហើយពិពណ៌នាខ្លីៗអំពីប្រជាជន ការងារ និងសេវាដែលមាន។', 'សួរមនុស្សយ៉ាងតិច 2 នាក់អំពីតម្រូវការរបស់ពួកគេ ដោយសុំការអនុញ្ញាតជាមុន។', 'សរសេរចំណុចខ្លាំង 3 និងតម្រូវការ 3 របស់សហគមន៍។', 'ស្នើសកម្មភាព 1 ដែលគួរធ្វើមុនគេ ហើយប្រាប់ហេតុផល។ កុំសរសេរឈ្មោះពិត។'],
            'របាយការណ៍ Word ឬ PDF 2 ទៅ 3 ទំព័រ។',
            ['Choose a community and briefly describe its people, work and services.', 'Ask at least 2 people about their needs, after asking for their permission.', 'Write 3 strengths and 3 needs of the community.', 'Propose 1 activity that should come first and say why. Do not write real names.'],
            'A Word or PDF report of 2 to 3 pages.',
        ],
    ];

    /** @return array{km: string, en: string}|null */
    public static function instructions(string $title): ?array
    {
        if (! $task = self::TASKS[$title] ?? null) {
            return null;
        }
        $lines = fn (array $steps) => implode("\n", array_map(fn (int $i, string $step) => ($i + 1) . ". {$step}", array_keys($steps), $steps));

        return ['km' => $lines($task[0]) . "\n\nអ្វីដែលត្រូវប្រគល់៖ {$task[1]}", 'en' => $lines($task[2]) . "\n\nWhat to hand in: {$task[3]}"];
    }
}
