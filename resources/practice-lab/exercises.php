<?php

/*
 * Exercises of the Virtual Practice Hub: lab code => exercises. "set" is put into the lab when the exercise is
 * loaded: v = numbers of a simulator, f = fields of a form, code = the program, plus the plain values of a lab.
 */
$e = fn (string $id, array $title, array $steps, ?array $set = null) => compact('id', 'title', 'steps') + ($set ? ['set' => $set] : []);

return [
    // ---- Agriculture
    'AG-L01' => [
        $e('dry-rice', ['ស្រូវក្នុងរដូវប្រាំង', 'Rice in the dry season'], [
            ['ដំណើរការជាមួយភ្លៀង 5 mm និងមិនស្រោច។ កត់ត្រាទឹកដែលបាន។', 'Run it with 5 mm of rain and no irrigation. Note the water supplied.'],
            ['ចុច «រក្សាជា A» រួចបន្ថែមការស្រោច រហូតដល់ទឹកបាន 100%។', 'Press “Keep as A”, then add irrigation until the water supplied is 100%.'],
            ['ប្រៀបធៀបខ្សែកោង A និង B ហើយពន្យល់ក្នុងសារជូនគ្រូ។', 'Compare lines A and B and explain them in the note to your teacher.'],
        ], ['v' => ['crop' => 'rice', 'temp' => 30, 'rain' => 5, 'water' => 0, 'sun' => 9]]),
        $e('heat', ['កម្តៅ និងថ្ងៃប្រមូលផល', 'Heat and harvest day'], [
            ['ដំណើរការពោតនៅ 20 °C, 28 °C និង 36 °C។', 'Run maize at 20 °C, 28 °C and 36 °C.'],
            ['កត់ត្រាថ្ងៃដល់ទុំនៅរាល់ពេល។', 'Note the days to maturity each time.'],
            ['ហេតុអ្វី 36 °C មិនលឿនជាង 35 °C?', 'Why is 36 °C no faster than 35 °C?'],
        ], ['v' => ['crop' => 'maize', 'temp' => 20, 'rain' => 32, 'water' => 0, 'sun' => 8]]),
    ],
    'AG-L02' => [
        $e('acid-soil', ['ដីជូរ', 'Acid soil'], [
            ['ដំណើរការជាមួយទិន្នន័យគំរូ ហើយរកតម្លៃដែលនៅក្រៅកម្រិតយោង។', 'Run the sample data and find the values outside the reference range.'],
            ['ដាក់ pH ថ្មីក្រោយដាក់កំបោរ ដើម្បីឲ្យនៅក្នុងកម្រិត។', 'Enter a new pH after liming that is within the range.'],
            ['សរសេរជូនគ្រូ៖ ត្រូវដោះស្រាយអ្វីមុនគេ? ហេតុអ្វី?', 'Tell your teacher what to correct first, and why.'],
        ], ['f' => ['sample' => 'SOIL-DEMO-02', 'texture' => 'clay']]),
    ],
    'AG-L03' => [
        $e('no-dry-day', ['កុំឲ្យដំណាំខ្វះទឹក', 'No dry day'], [
            ['ដំណើរការ ហើយមើលចំនួនថ្ងៃដែលខ្វះទឹក។', 'Run it and read the number of dry days.'],
            ['កែទឹកស្រោច និងចន្លោះថ្ងៃ ឲ្យថ្ងៃខ្វះទឹក = 0 និងទឹកហូរចេញ = 0។', 'Change the dose and the interval until dry days = 0 and water lost = 0.'],
            ['រកវិធីដែលប្រើទឹកតិចជាងគេ។', 'Find the way that uses the least water.'],
        ], ['v' => ['area' => 2000, 'capacity' => 80, 'limit' => 40, 'use' => 6, 'rain' => 5, 'dose' => 10, 'every' => 7]]),
        $e('sandy-soil', ['ដីខ្សាច់', 'Sandy soil'], [
            ['ដីខ្សាច់រក្សាទឹកបានតែ 40 mm។ ដំណើរការ ហើយមើលទឹកហូរចេញ។', 'Sandy soil holds only 40 mm. Run it and read the water lost.'],
            ['សាកស្រោចតិចតែញឹកញាប់ជាងមុន។', 'Try smaller but more frequent irrigation.'],
            ['ប្រៀបធៀបជាមួយលទ្ធផលដំបូង។', 'Compare it with the first result.'],
        ], ['v' => ['area' => 1000, 'capacity' => 40, 'limit' => 20, 'use' => 5, 'rain' => 12, 'dose' => 40, 'every' => 8]]),
        $e('real-field', ['ទិន្នន័យពីចម្ការពិត', 'Readings from a real field'], [
            ['បើកសេនស័រចម្ការ រួចចុច «ប្រើក្នុងលំហាត់»។ ទិន្នន័យ 7 ថ្ងៃនឹងបង្ហាញនៅទីនេះ។', 'Open the field sensors and choose "Use in a lab". Seven days of readings appear here.'],
            ['មើលថា ដីស្ងួតបំផុតនៅពេលណា ហើយប្រៀបធៀបជាមួយសីតុណ្ហភាព។', 'See when the soil was driest and compare it with the temperature.'],
            ['រកផែនការស្រោចដែលឲ្យថ្ងៃខ្វះទឹក = 0 ហើយពន្យល់ហេតុផលក្នុងសារជូនគ្រូ។', 'Find an irrigation plan with 0 dry days and explain your reasons in the note to your teacher.'],
        ], ['v' => ['area' => 1000, 'capacity' => 80, 'limit' => 40, 'use' => 5, 'rain' => 0, 'dose' => 20, 'every' => 6]]),
    ],
    'AG-L04' => [$e('field-check', ['ពិនិត្យដំណាំក្នុងស្រែ', 'A walk through the field'], [
        ['អានសញ្ញានីមួយៗ ហើយជ្រើសមូលហេតុដែលទំនងបំផុត។', 'Read each sign and choose the most likely cause.'],
        ['អានការពន្យល់ ទាំងចម្លើយត្រូវ និងខុស។', 'Read the explanation, also when you are wrong.'],
        ['សរសេរសញ្ញាមួយដែលអ្នកធ្លាប់ឃើញដោយផ្ទាល់។', 'Write down one sign you have seen yourself.'],
    ])],
    'AG-L05' => [$e('small-farm', ['កសិដ្ឋាន 0.8 ហិកតា', 'A farm of 0.8 hectares'], [
        ['ដាក់ចំណាយរបស់អ្នក ហើយដំណើរការ។', 'Enter your costs and run it.'],
        ['រកតម្លៃលក់ដើម្បីរួចដើម។', 'Find the break-even price.'],
        ['កាត់ចំណាយមួយ ឲ្យចំណូលដកចំណាយលើសសូន្យ។ អ្នកកាត់អ្វី?', 'Cut one cost so that sales minus cost is above zero. Which one?'],
    ], ['f' => ['area' => 0.8, 'yield' => 2800, 'price' => 0.2]])],
    'AG-L06' => [$e('best-month', ['ខែណាល្អសម្រាប់ដាំ?', 'Which month to plant?'], [
        ['ដំណើរការសម្រាប់ខែមករា រួចសម្រាប់ខែឧសភា។', 'Run it for January, then for May.'],
        ['រកខែដែលភ្លៀងគ្រប់តម្រូវការ 750 mm ដោយមិនស្រោច។', 'Find a month whose rain covers 750 mm without irrigation.'],
        ['សរសេរហេតុផលក្នុងប្រអប់ខាងក្រោម។', 'Write your reason in the box.'],
    ], ['f' => ['start' => '0', 'length' => 4, 'need' => 750]])],
    'AG-L07' => [$e('less-loss', ['បន្ថយការខាតបង់', 'Lose less in storage'], [
        ['ដំណើរការ ហើយមើលការខាតបង់ក្នុងឃ្លាំង។', 'Run it and read the loss in storage.'],
        ['បន្ថយភាគរយខាតបង់របស់ឡូត៍ទី 2 មកត្រឹម 3%។ សល់បន្ថែមប៉ុន្មាន kg?', 'Lower the loss of lot 2 to 3%. How many kg more are left?'],
        ['ស្នើវិធីពីរ ដើម្បីការពារគ្រាប់ក្នុងឃ្លាំង។', 'Suggest two ways to protect stored grain.'],
    ])],
    'AG-L08' => [$e('safe-day', ['មួយថ្ងៃដោយសុវត្ថិភាព', 'A safe working day'], [
        ['ជ្រើសសកម្មភាពដែលមានសុវត្ថិភាពបំផុតក្នុងករណីនីមួយៗ។', 'Choose the safest action in every case.'],
        ['ព្យាយាមឲ្យបានពិន្ទុពេញ។', 'Try to reach the full score.'],
        ['សរសេរហានិភ័យមួយនៅកសិដ្ឋានដែលអ្នកស្គាល់។', 'Write about one hazard on a farm you know.'],
    ])],

    // ---- Social work
    'SW-L01' => [$e('demo-07', ['ផែនការសម្រាប់ CASE-DEMO-07', 'A plan for CASE-DEMO-07'], [
        ['អានករណី ហើយសរសេរសម្ភាសន៍ដំបូង។', 'Read the case and write the intake.'],
        ['ដាក់គោលដៅយ៉ាងតិចពីរ ជាមួយជំហាន អ្នកទទួលខុសត្រូវ និងថ្ងៃ។', 'Set at least two goals with a step, a person and a date.'],
        ['ដំណើរការ ហើយបំពេញចំណុចដែលនៅខ្វះ។', 'Run it and complete what is missing.'],
    ], ['f' => ['status' => 'plan']])],
    'SW-L02' => [$e('strengths-first', ['ចាប់ផ្តើមពីចំណុចខ្លាំង', 'Strengths first'], [
        ['សរសេរចំណុចខ្លាំងពីរ តម្រូវការពីរ និងឧបសគ្គមួយ។', 'Write two strengths, two needs and one barrier.'],
        ['ដាក់ជម្រើសជួយពីរ ជាមួយចំណុចល្អ និងហានិភ័យ។', 'Give two options with what speaks for them and their risk.'],
        ['ពន្យល់ជូនគ្រូ ហេតុអ្វីបុគ្គលនេះជាអ្នកសម្រេច។', 'Tell your teacher why the person is the one who decides.'],
    ])],
    'SW-L03' => [$e('read-survey', ['អានលទ្ធផលស្ទង់មតិ', 'Read a survey'], [
        ['ដំណើរការ ហើយរកតម្រូវការចម្បងបំផុត។', 'Run it and find the greatest need.'],
        ['ប្រៀបធៀបក្រុមអាយុទាំងបី។ តើខុសគ្នាត្រង់ណា?', 'Compare the three age groups. Where do they differ?'],
        ['សរសេរថាអ្នកណាមិនត្រូវបានសួរ។', 'Write who was not asked.'],
    ], ['f' => ['asked' => 150]])],
    'SW-L04' => [$e('listen-well', ['ស្តាប់ឲ្យបានល្អ', 'Listening well'], [
        ['ជ្រើសចម្លើយដែលបង្ហាញថាអ្នកកំពុងស្តាប់។', 'Choose the answers that show you are listening.'],
        ['អានហេតុផលនៃចម្លើយនីមួយៗ។', 'Read the reason behind each answer.'],
        ['សរសេរចម្លើយមួយដោយពាក្យរបស់អ្នក។', 'Write one answer in your own words.'],
    ])],
    'SW-L05' => [$e('right-service', ['សេវាត្រូវនឹងតម្រូវការ', 'The right service'], [
        ['ដំណើរការ ហើយរកការបញ្ជូនដែលខុស។', 'Run it and find the wrong referral.'],
        ['កែសេវា សរសេរមូលហេតុ និងដាក់ការយល់ព្រម។', 'Correct the service, write the reasons and record consent.'],
        ['ដំណើរការម្តងទៀត រហូតដល់គ្រប់ជួរមាន ✓។', 'Run it again until every row shows ✓.'],
    ], ['f' => ['case' => 'CASE-DEMO-11', 'consent' => 'no']])],
    'SW-L06' => [$e('one-day', ['កំណត់ហេតុមួយថ្ងៃ', 'One day in the field'], [
        ['សរសេរអ្វីដែលកើតឡើង ដាច់ពីអារម្មណ៍របស់អ្នក។', 'Write what happened, apart from how you felt.'],
        ['បំពេញផ្នែកទាំងបួន យ៉ាងតិច 40 តួអក្សរ។', 'Fill in all four parts with at least 40 characters.'],
        ['ពិនិត្យថាគ្មានឈ្មោះ ឬព័ត៌មានមនុស្សពិត។', 'Check that no real person can be recognised.'],
    ])],
    'SW-L07' => [$e('protect', ['ការពារ និងរក្សាការសម្ងាត់', 'Protect and keep confidential'], [
        ['សម្រេចចិត្តក្នុងករណីទាំងបួន។', 'Decide in all four cases.'],
        ['អានហេតុផល ជាពិសេសចំណុចដែលអ្នកឆ្លើយខុស។', 'Read the reasons, above all where you were wrong.'],
        ['សរសេរគុណតម្លៃវិជ្ជាជីវៈដែលដឹកនាំអ្នក។', 'Write which professional value guided you.'],
    ])],
    'SW-L08' => [$e('small-budget', ['គម្រោងថវិកា $900', 'A project with $900'], [
        ['ដាក់គោលដៅ និងសកម្មភាពយ៉ាងតិចបី។', 'Write the aim and at least three activities.'],
        ['ដំណើរការ ហើយធ្វើឲ្យចំណាយមិនលើស $900 និងចប់ទាន់ពេល។', 'Run it and keep the cost within $900 and the time.'],
        ['ដាក់សូចនាករមួយដែលវាស់បាន។', 'Add one indicator that can be measured.'],
    ], ['f' => ['fund' => 900, 'people' => 40]])],

    // ---- English
    'ENG-L01' => [$e('listen-twice', ['ស្តាប់ពីរដង', 'Listen twice'], [
        ['ស្តាប់ម្តងក្នុងល្បឿនធម្មតា ដោយមិនទាន់ឆ្លើយ។', 'Listen once at normal speed without answering.'],
        ['ស្តាប់ម្តងទៀត ហើយឆ្លើយសំណួរ។', 'Listen again and answer the questions.'],
        ['សរសេរពាក្យដែលស្តាប់មិនទាន់។', 'Write down the words you missed.'],
    ])],
    'ENG-L02' => [$e('record-compare', ['ថត និងប្រៀបធៀប', 'Record and compare'], [
        ['ស្តាប់ប្រយោគ រួចថតសំឡេងរបស់អ្នក។', 'Listen to each sentence, then record yourself.'],
        ['ស្តាប់សំឡេងទាំងពីរ ហើយវាយតម្លៃខ្លួនឯង 1–5។', 'Compare the two and rate yourself from 1 to 5.'],
        ['សរសេរសំឡេងមួយដែលត្រូវហ្វឹកហាត់បន្ថែម។', 'Write down one sound to practise more.'],
    ])],
    'ENG-L03' => [$e('find-rule', ['រកក្បួន', 'Find the rule'], [
        ['ឆ្លើយគ្រប់សំណួរ។', 'Answer every question.'],
        ['អានក្បួនក្រោយចម្លើយខុស។', 'Read the rule after each wrong answer.'],
        ['សរសេរប្រយោគបីដោយប្រើក្បួននោះ។', 'Write three sentences that use the rule.'],
    ])],
    'ENG-L04' => [$e('all-words', ['ចាំពាក្យទាំងអស់', 'Know every word'], [
        ['មើលពាក្យ ហើយនិយាយអត្ថន័យមុននឹងបើក។', 'Look at the word and say its meaning before you open the card.'],
        ['ធ្វើរហូតដល់ចាំបានយ៉ាងតិចពាក់កណ្តាល។', 'Go on until you know at least half of them.'],
        ['ត្រឡប់មកវិញថ្ងៃស្អែក ហើយសាកម្តងទៀត។', 'Come back tomorrow and try again.'],
    ])],
    'ENG-L05' => [$e('main-idea', ['គំនិតសំខាន់', 'The main idea'], [
        ['អានអត្ថបទលឿនម្តង រកគំនិតសំខាន់។', 'Read quickly once to find the main idea.'],
        ['អានយឺតៗ ហើយឆ្លើយសំណួរ។', 'Read slowly and answer the questions.'],
        ['សង្ខេបក្នុង 2–3 ប្រយោគ។', 'Summarise it in two or three sentences.'],
    ])],
    'ENG-L06' => [$e('part-time-job', ['ការងារក្រៅម៉ោង', 'Part-time jobs'], [
        ['សរសេរគំនិតក្នុងមួយប្រយោគ និងហេតុផលពីរ។', 'Write your opinion in one sentence and two reasons.'],
        ['សរសេរ 150–200 ពាក្យ រួចដំណើរការដើម្បីរាប់ពាក្យ។', 'Write 150–200 words, then run it to count them.'],
        ['ពិនិត្យបញ្ជីខាងក្រោម មុនប្រគល់។', 'Go through the checklist before you hand it in.'],
    ])],
    'ENG-L07' => [$e('interview', ['សម្ភាសន៍ការងារ', 'A job interview'], [
        ['ជ្រើសចម្លើយដែលសមក្នុងការសម្ភាសន៍។', 'Choose the answers that suit an interview.'],
        ['អានចម្លើយត្រឹមត្រូវឲ្យឮៗ។', 'Read the good answers aloud.'],
        ['សរសេរចម្លើយផ្ទាល់ខ្លួនចំពោះ “Tell me about yourself.”', 'Write your own answer to “Tell me about yourself.”'],
    ])],
    'ENG-L08' => [$e('ten-minutes', ['តេស្ត 10 នាទី', 'A ten-minute test'], [
        ['ចុចចាប់ផ្តើម ហើយឆ្លើយក្នុង 10 នាទី។', 'Press start and answer within 10 minutes.'],
        ['មើលពិន្ទុតាមជំនាញ។ ជំនាញណាខ្សោយជាងគេ?', 'Read the score by skill. Which is the weakest?'],
        ['សរសេរអ៊ីមែលខ្លីនៅផ្នែកចុងក្រោយ។', 'Write the short email at the end.'],
    ])],

    // ---- Tourism
    'TUM-L01' => [$e('double-booking', ['បន្ទប់កក់ជាន់គ្នា', 'A double booking'], [
        ['ដំណើរការ ហើយរកការកក់ដែលជាន់គ្នា។', 'Run it and find the bookings that clash.'],
        ['ប្តូរបន្ទប់មួយ ដើម្បីឲ្យភ្ញៀវទាំងអស់មានបន្ទប់។', 'Change one room so that every guest has one.'],
        ['ដំណើរការម្តងទៀត ហើយកត់ត្រាចំណូល។', 'Run it again and note the revenue.'],
    ])],
    'TUM-L02' => [$e('one-day-trip', ['ដំណើរកម្សាន្តមួយថ្ងៃ', 'A one-day trip'], [
        ['ដំណើរការ ហើយរកកន្លែងដែលទៅដល់ហួសម៉ោងបិទ។', 'Run it and find the stop that is reached too late.'],
        ['កែលំដាប់ ឬរយៈពេល ឲ្យត្រឡប់មុន 16:30។', 'Change the order or the length to be back before 16:30.'],
        ['ពន្យល់ការកែប្រែក្នុងសារជូនគ្រូ។', 'Explain the change in the note to your teacher.'],
    ], ['f' => ['start' => '11:00', 'end' => '16:30', 'people' => 12]])],
    'TUM-L03' => [$e('first-minute', ['នាទីដំបូងជាមួយភ្ញៀវ', 'The first minute with a guest'], [
        ['ជ្រើសចម្លើយដែលសុភាព និងច្បាស់លាស់។', 'Choose the polite and clear answers.'],
        ['អានប្រយោគត្រឹមត្រូវឲ្យឮៗ។', 'Read the good sentences aloud.'],
        ['សរសេរប្រយោគពីរសម្រាប់ភ្ញៀវខឹង។', 'Write two sentences for an angry guest.'],
    ])],
    'TUM-L04' => [$e('busy-morning', ['ព្រឹកដ៏មមាញឹក', 'A busy morning'], [
        ['ដំណើរការជាមួយបុគ្គលិកម្នាក់។ តើទាន់ពេលឬទេ?', 'Run it with one housekeeper. Is there enough time?'],
        ['រកចំនួនបុគ្គលិកតិចបំផុតដែលគ្រប់គ្រាន់។', 'Find the smallest team that is enough.'],
        ['សរសេរបន្ទប់ណាគួរសម្អាតមុនគេ។', 'Write which room should be cleaned first.'],
    ], ['f' => ['staff' => 1, 'shift' => 1]])],
    'TUM-L05' => [$e('three-minutes', ['បទបង្ហាញ 3 នាទី', 'A three-minute talk'], [
        ['ជ្រើសប្រធានបទ ហើយសរសេរសេចក្តីផ្តើម។', 'Choose a topic and write the opening.'],
        ['ដំណើរការ ដើម្បីដឹងថានិយាយចប់ក្នុង 3 នាទីឬទេ។', 'Run it to see whether it fits into 3 minutes.'],
        ['ដាក់ប្រភពសម្រាប់ព័ត៌មាននីមួយៗ។', 'Give a source for every fact.'],
    ], ['f' => ['time' => 3, 'speed' => 110]])],
    'TUM-L06' => [$e('group-price', ['តម្លៃសម្រាប់ក្រុម 8 នាក់', 'A price for eight people'], [
        ['ដំណើរការសម្រាប់ភ្ញៀវ 8 នាក់ ហើយកត់ត្រាតម្លៃម្នាក់។', 'Run it for 8 travellers and note the price per person.'],
        ['ប្តូរទៅ 16 នាក់។ ហេតុអ្វីតម្លៃម្នាក់ថយចុះ?', 'Change to 16 travellers. Why does the price per person fall?'],
        ['ស្នើតម្លៃលក់មួយ ហើយពន្យល់។', 'Suggest a selling price and explain it.'],
    ], ['f' => ['people' => 8, 'margin' => 15]])],
    'TUM-L07' => [$e('make-it-right', ['ដោះស្រាយឲ្យភ្ញៀវពេញចិត្ត', 'Make it right'], [
        ['ជ្រើសចម្លើយតាមលំដាប់៖ ស្តាប់ សុំទោស ដោះស្រាយ អរគុណ។', 'Choose the answers in this order: listen, apologise, solve, thank.'],
        ['អានហេតុផល។', 'Read the reasons.'],
        ['សរសេរកំណត់ត្រាបណ្តឹងខ្លីមួយ។', 'Write a short complaint record.'],
    ])],
    'TUM-L08' => [
        $e('full-site', ['ពេលទីកន្លែងពេញ', 'When the site is full'], [
            ['ដំណើរការជាមួយកំណើន 20% ក្នុងមួយឆ្នាំ។', 'Run it with 20% growth per year.'],
            ['រកឆ្នាំដែលអ្នកទេសចរលើសចំណុះ។', 'Find the year in which visitors pass the capacity.'],
            ['ប្តូរគោលនយោបាយជា «កំណត់ត្រឹមចំណុះ» ហើយប្រៀបធៀប។', 'Change the policy to “limit to capacity” and compare.'],
        ], ['v' => ['visitors' => 800, 'grow' => 20, 'capacity' => 1200, 'limit' => 'none', 'waste' => 0.6, 'water' => 40, 'save' => 0]]),
        $e('less-waste', ['បន្ថយសំរាម', 'Less waste'], [
            ['ដំណើរការ រួចរក្សាជា A។', 'Run it, then keep it as A.'],
            ['ដាក់ការសន្សំ 30% ដោយការអប់រំ និងប្រើឡើងវិញ។', 'Set 30% saved by education and reuse.'],
            ['ស្នើសកម្មភាពពីរដែលអាចធ្វើបានពិត។', 'Suggest two actions that could really be done.'],
        ], ['v' => ['visitors' => 1500, 'grow' => 5, 'capacity' => 2000, 'limit' => 'none', 'waste' => 0.9, 'water' => 60, 'save' => 0]]),
    ],

    // ---- IT: one page for code, SQL and diagrams
    'LAB-01' => [
        $e('grade-js', ['ដាក់និទ្ទេសដោយ JavaScript', 'Grades in JavaScript'], [
            ['បំពេញអនុគមន៍ grade ឲ្យផ្តល់ A (90+), B (80+), C (70+) ឬ F។', 'Complete grade so that it gives A (90+), B (80+), C (70+) or F.'],
            ['ដំណើរការ ហើយពិនិត្យលទ្ធផលទាំងបួន។', 'Run it and check all four results.'],
            ['បន្ថែមនិទ្ទេស D សម្រាប់ 60+។', 'Add grade D for 60+.'],
        ], ['language' => 'javascript', 'code' => "function grade(score) {\n  // write your code here\n  return '?'\n}\n\nfor (const score of [95, 84, 71, 40]) {\n  console.log(score, grade(score))\n}\n"]),
        $e('table-php', ['តារាងគុណដោយ PHP', 'A times table in PHP'], [
            ['ប្រើ loop ដើម្បីបង្ហាញ 7 × 1 ដល់ 7 × 10។', 'Use a loop to print 7 × 1 to 7 × 10.'],
            ['ប្តូរលេខ 7 ទៅជាអថេរ $n។', 'Turn the 7 into a variable $n.'],
            ['ដំណើរការជាមួយ $n = 12។', 'Run it with $n = 12.'],
        ], ['language' => 'php', 'code' => "<?php\n\n// Print 7 x 1 = 7 up to 7 x 10 = 70\n"]),
    ],
    'LAB-04' => [
        $e('average-py', ['មធ្យមភាគដោយ Python', 'An average in Python'], [
            ['គណនាមធ្យមភាគ ពិន្ទុខ្ពស់បំផុត និងទាបបំផុត។', 'Work out the average, the highest and the lowest score.'],
            ['រាប់ថាមានប៉ុន្មាននាក់បាន 50 ឡើង។', 'Count how many have 50 or more.'],
            ['ដំណើរការ ហើយពិនិត្យដោយដៃ។', 'Run it and check it by hand.'],
        ], ['language' => 'python', 'code' => "scores = [67, 45, 88, 92, 39, 74]\n\n# average, highest, lowest\n\n# how many have 50 or more?\n"]),
        $e('input-py', ['កម្មវិធីសួរឈ្មោះ', 'A program that asks'], [
            ['សរសេរឈ្មោះ និងអាយុ ក្នុងប្រអប់ទិន្នន័យបញ្ចូល។', 'Type a name and an age into the program input box.'],
            ['ដំណើរការ ហើយបង្ហាញឆ្នាំកំណើត។', 'Run it and show the year of birth.'],
            ['ធ្វើឲ្យកម្មវិធីមិនគាំង ពេលអាយុមិនមែនជាលេខ។', 'Keep the program from failing when the age is not a number.'],
        ], ['language' => 'python', 'code' => "name = input()\nage = int(input())\n\nprint(\"Hello\", name)\n# print the year of birth\n"]),
    ],
    'LAB-05' => [
        $e('it-students', ['និស្សិតតាមជំនាញ', 'Students by major'], [
            ['រាប់ចំនួននិស្សិតក្នុង major នីមួយៗ។', 'Count the students in each major.'],
            ['តម្រៀបពីច្រើនទៅតិច។', 'Sort from most to fewest.'],
            ['បង្ហាញតែ major ដែលមាននិស្សិតលើស 1 នាក់។', 'Show only majors with more than one student.'],
        ], ['language' => 'sql', 'code' => "-- Tables: students(id, name, major, year), courses(id, title, credits),\n--         enrollments(student_id, course_id, score)\nSELECT major\nFROM students;\n"]),
        $e('course-average', ['ពិន្ទុមធ្យមតាមវគ្គ', 'Average score by course'], [
            ['ភ្ជាប់តារាង enrollments ជាមួយ courses។', 'Join enrollments with courses.'],
            ['គណនាពិន្ទុមធ្យមនៃវគ្គនីមួយៗ។', 'Work out the average score of each course.'],
            ['បង្ហាញវគ្គដែលមានពិន្ទុខ្ពស់ជាងគេមុន។', 'Show the course with the highest average first.'],
        ], ['language' => 'sql', 'code' => "-- Tables: students(id, name, major, year), courses(id, title, credits),\n--         enrollments(student_id, course_id, score)\nSELECT *\nFROM enrollments;\n"]),
    ],
    'LAB-06' => [$e('library-erd', ['ERD នៃបណ្ណាល័យ', 'ERD of a library'], [
        ['បន្ថែម entity MEMBER និង LOAN។', 'Add the entities MEMBER and LOAN.'],
        ['ភ្ជាប់ទំនាក់ទំនង៖ សមាជិកម្នាក់ខ្ចីបានច្រើនដង។', 'Connect them: one member can borrow many times.'],
        ['ដាក់ PK និង FK ឲ្យគ្រប់។', 'Mark every PK and FK.'],
    ], ['language' => 'mermaid', 'code' => "erDiagram\n    BOOK {\n        int id PK\n        string title\n        string author\n    }\n"])],
    'LAB-07' => [$e('order-dfd', ['DFD នៃការកម្មង់', 'DFD of an order'], [
        ['បន្ថែមដំណើរការទទួលប្រាក់។', 'Add the process that takes the payment.'],
        ['បន្ថែមឃ្លាំងទិន្នន័យ Orders។', 'Add the data store Orders.'],
        ['ដាក់ឈ្មោះលើព្រួញទិន្នន័យទាំងអស់។', 'Name every arrow of data.'],
    ], ['language' => 'mermaid', 'code' => "flowchart LR\n    customer[Customer]\n    order((1.0 Take order))\n\n    customer -- order --> order\n"])],
    'LAB-02' => [$e('profile-page', ['ទំព័រប្រវត្តិរូប', 'A profile page'], [
        ['ដាក់ឈ្មោះ រូប និងបញ្ជីជំនាញ។', 'Add a name, a picture and a list of skills.'],
        ['ប្រើ CSS ឲ្យមើលស្អាតលើទូរស័ព្ទ។', 'Use CSS so that it looks good on a phone.'],
        ['ធ្វើឲ្យប៊ូតុងប្តូរពណ៌ផ្ទៃពេលចុច។', 'Make the button change the background.'],
    ], ['html' => "<h1>My name</h1>\n<ul>\n  <li>Skill 1</li>\n</ul>\n<button onclick=\"change()\">Colour</button>", 'css' => "body { font-family: sans-serif; padding: 24px }\n", 'js' => "function change() {\n  // change the background here\n}\n"])],
    'LAB-03' => [$e('report-folder', ['ថតរបាយការណ៍', 'A report folder'], [
        ['បង្កើតថត report ហើយចម្លង grades.csv ចូល។', 'Make the folder report and copy grades.csv into it.'],
        ['សរសេរ "Hello" ចូលឯកសារ a.txt។', 'Write "Hello" into a.txt.'],
        ['រាប់ជួរនៃ grades.csv។', 'Count the lines of grades.csv.'],
    ])],
    'LAB-08' => [
        $e('compare-sorts', ['ប្រៀបធៀបការតម្រៀប', 'Compare the sorts'], [
            ['ដំណើរការ Bubble, Selection និង Insertion លើលេខដដែល។', 'Run bubble, selection and insertion sort on the same numbers.'],
            ['កត់ត្រាចំនួនប្រៀបធៀបនៅប្រវត្តិ។', 'Read the number of comparisons in the history.'],
            ['មួយណាលឿនជាងគេសម្រាប់លេខនេះ? ហេតុអ្វី?', 'Which is best for these numbers, and why?'],
        ], ['method' => 'bubble', 'numbers' => '12, 15, 18, 21, 9, 30, 33']),
        $e('binary', ['ស្វែងរកពាក់កណ្តាល', 'Binary search'], [
            ['រកលេខ 56 ហើយរាប់ជំហាន។', 'Look for 56 and count the steps.'],
            ['រកលេខដែលគ្មានក្នុងបញ្ជី។', 'Look for a number that is not in the list.'],
            ['ហេតុអ្វីលេខត្រូវតម្រៀបជាមុន?', 'Why must the numbers be sorted first?'],
        ], ['method' => 'binary', 'numbers' => '4, 8, 17, 23, 42, 56, 71, 99', 'target' => 56]),
    ],
    'LAB-09' => [$e('status-codes', ['Status code ទាំងបួន', 'Four status codes'], [
        ['ធ្វើ request ដើម្បីទទួលបាន 200, 201, 404 និង 422។', 'Send requests that give 200, 201, 404 and 422.'],
        ['អានសារកំហុសនីមួយៗ។', 'Read every error message.'],
        ['សរសេរអត្ថន័យនៃ code ទាំងបួន។', 'Write what the four codes mean.'],
    ])],
    'LAB-10' => [$e('first-commit', ['Commit និង branch', 'Commit and branch'], [
        ['បង្កើត repository ហើយ commit លើកដំបូង។', 'Make a repository and a first commit.'],
        ['បង្កើត branch menu កែឯកសារ ហើយ commit។', 'Make the branch menu, change a file and commit.'],
        ['ត្រឡប់ទៅ main ហើយ merge។', 'Go back to main and merge.'],
    ])],
    'LAB-11' => [$e('repair-pc3', ['ជួសជុល pc3', 'Repair pc3'], [
        ['ping pc3 ពី pc1 ហើយរកមូលហេតុ។', 'Ping pc3 from pc1 and find the cause.'],
        ['ជួសជុលដោយពាក្យបញ្ជា set។', 'Repair it with the set command.'],
        ['ping ម្តងទៀត ដើម្បីបញ្ជាក់។', 'Ping again to prove it.'],
    ])],
    'LAB-12' => [$e('read-the-log', ['អាន log ដូចអ្នកការពារ', 'Read a log like a defender'], [
        ['រកសញ្ញានៃការវាយប្រហារ។', 'Find the signs of an attack.'],
        ['ជ្រើសសកម្មភាពដំបូងដែលត្រឹមត្រូវ។', 'Choose the right first action.'],
        ['សរសេររឿងបីដែលអ្នកនឹងកែលើគណនីខ្លួនឯង។', 'Name three things to change on your own accounts.'],
    ])],
    'LAB-13' => [$e('explore', ['ស្វែងយល់ទិន្នន័យ', 'Explore the data'], [
        ['ដំណើរការគ្រប់ cell។', 'Run every cell.'],
        ['បន្ថែម cell ដោយគណនាមធ្យមភាគមួយថ្មី។', 'Change a cell to work out one more average.'],
        ['សរសេរអ្វីដែលទិន្នន័យប្រាប់អ្នក។', 'Write what the data tells you.'],
    ])],
    'LAB-14' => [
        $e('best-k', ['រក k ល្អបំផុត', 'Find the best k'], [
            ['ដំណើរការជាមួយ k = 1, 9 និង 41។', 'Run it with k = 1, 9 and 41.'],
            ['ប្រៀបធៀបភាពត្រឹមត្រូវលើទិន្នន័យថ្មី។', 'Compare the accuracy on new data.'],
            ['ពន្យល់ overfitting ដោយពាក្យរបស់អ្នក។', 'Explain overfitting in your own words.'],
        ], ['v' => ['k' => 1, 'train' => 70, 'noise' => 20]]),
    ],
    'LAB-15' => [$e('make-it-pass', ['ធ្វើឲ្យតេស្តជាប់', 'Make the tests pass'], [
        ['ដំណើរការ ហើយអានតេស្តដែលធ្លាក់។', 'Run it and read the failing test.'],
        ['កែកូដ មិនមែនកែតេស្ត។', 'Correct the code, not the test.'],
        ['បន្ថែមតេស្តមួយសម្រាប់ករណីពិសេស។', 'Add one test for a special case.'],
    ])],
    'LAB-16' => [$e('readable', ['អក្សរអានបានគ្រប់គ្នា', 'Text everyone can read'], [
        ['ដំណើរការ ហើយមើលកម្រិតពណ៌ (contrast)។', 'Run it and read the contrast.'],
        ['កែពណ៌ និងទំហំ រហូតដល់គ្មានជួរណាពណ៌ក្រហម។', 'Change colours and sizes until no row is red.'],
        ['រៀបរាប់ផ្ទាំងអេក្រង់យ៉ាងតិចបី។', 'Describe at least three screens.'],
    ], ['f' => ['size' => 12, 'text' => '#9ca3af']])],
    'LAB-17' => [$e('safe-release', ['ចេញកំណែដោយសុវត្ថិភាព', 'A safe release'], [
        ['ធ្វើ change, build, test និង deploy។', 'Run change, build, test and deploy.'],
        ['ដាក់ bug ហើយមើលថា test ចាប់បានឬទេ។', 'Add a bug and see whether test catches it.'],
        ['ធ្វើ rollback ហើយ deploy ឲ្យត្រឹមត្រូវ។', 'Roll back and deploy correctly.'],
    ])],
    'LAB-18' => [$e('scheduling', ['របៀបរៀបចំ CPU', 'CPU scheduling'], [
        ['ដំណើរការជាមួយ FCFS, SJF និង Round Robin។', 'Run FCFS, SJF and Round Robin.'],
        ['ប្រៀបធៀបពេលរង់ចាំមធ្យម។', 'Compare the average waiting time.'],
        ['មួយណាយុត្តិធម៌សម្រាប់ process ខ្លី?', 'Which one is fair to short processes?'],
    ], ['f' => ['method' => 'fcfs', 'quantum' => 2]])],
];
