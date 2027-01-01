import { round, type L, type Tool } from './types'

const G: L = ['វេយ្យាករណ៍', 'Grammar'], R: L = ['ការអាន', 'Reading'], V: L = ['ពាក្យសព្ទ', 'Vocabulary'], W: L = ['ការសរសេរ', 'Writing']
const words = (text: string) => text.match(/[\p{L}\p{N}’'-]+/gu) ?? []

export const eng: Record<string, Tool> = {
  'ENG-L01': {
    kind: 'quiz',
    listen: 'Good morning, everyone. Before we start, I have three short announcements. First, the library will close at four o’clock on Friday because of a staff meeting. Second, the English club now meets on Wednesday, not Tuesday, in room twelve. Finally, please bring your student card tomorrow. You will need it to enter the exam room.',
    items: [
      { q: 'Why will the library close early on Friday?', a: [{ t: 'There is a staff meeting.', ok: true, why: '“…because of a staff meeting.”' }, { t: 'There is an exam.', why: 'The exam is mentioned later, with the student card.' }, { t: 'It is a holiday.', why: 'The speaker does not talk about a holiday.' }] },
      { q: 'When does the English club meet now?', a: [{ t: 'On Tuesday', why: 'Tuesday was the old day.' }, { t: 'On Wednesday', ok: true, why: '“…on Wednesday, not Tuesday.”' }, { t: 'On Friday', why: 'Friday is about the library.' }] },
      { q: 'Which room does the club use?', a: [{ t: 'Room 2', why: 'Listen again for the number.' }, { t: 'Room 20', why: '“Twelve” and “twenty” sound similar. Listen for the ending.' }, { t: 'Room 12', ok: true, why: '“…in room twelve.”' }] },
      { q: 'Why do students need their card tomorrow?', a: [{ t: 'To borrow a book', why: 'The card is not connected with the library here.' }, { t: 'To enter the exam room', ok: true, why: '“You will need it to enter the exam room.”' }, { t: 'To join the club', why: 'Nothing is said about a card for the club.' }] },
    ],
    reflect: ['សរសេរពាក្យដែលអ្នកស្តាប់មិនទាន់ នៅលើកដំបូង។', 'Write the words you missed the first time.'],
  },
  'ENG-L02': {
    kind: 'speak',
    prompts: [
      { text: 'Hello, my name is ___ and I study at a university in Cambodia.', tip: ['និយាយឈ្មោះយឺតៗ និងច្បាស់។', 'Say your name slowly and clearly.'] },
      { text: 'I worked, I wanted, I called.', tip: ['ចុង -ed មានបីសំឡេង៖ /t/, /ɪd/, /d/។', 'The ending -ed has three sounds: /t/, /ɪd/ and /d/.'] },
      { text: 'She sells rice and fresh fish at the market.', tip: ['បញ្ចេញសំឡេងចុងពាក្យ៖ sells, rice, fresh, fish, market។', 'Say the last sound of each word: sells, rice, fresh, fish, market.'] },
      { text: 'Could you tell me how to get to the library, please?', tip: ['ឡើងសំឡេងបន្តិចនៅចុងសំណួរសុភាព។', 'Let your voice rise a little at the end of a polite question.'] },
      { text: 'Think about three things you are thankful for.', tip: ['ដាក់ចុងអណ្តាតចន្លោះធ្មេញសម្រាប់ /θ/។', 'Put the tip of your tongue between your teeth for /θ/.'] },
    ],
  },
  'ENG-L03': {
    kind: 'quiz',
    items: [
      { q: 'She ___ to school every day.', skill: 'Present simple', a: [{ t: 'go', why: 'With he, she and it the verb needs -s or -es.' }, { t: 'goes', ok: true, why: '“Every day” is a habit: present simple with -es.' }, { t: 'is going', why: 'This form is for something happening now.' }] },
      { q: 'I ___ my homework before dinner yesterday.', skill: 'Past simple', a: [{ t: 'finished', ok: true, why: '“Yesterday” is a finished time: past simple.' }, { t: 'have finished', why: 'The present perfect is not used with “yesterday”.' }, { t: 'finish', why: 'This is the present form.' }] },
      { q: 'They ___ in Phnom Penh since 2020.', skill: 'Present perfect', a: [{ t: 'live', why: '“Since 2020” connects the past with now.' }, { t: 'lived', why: 'This would mean they no longer live there.' }, { t: 'have lived', ok: true, why: 'Present perfect with “since” + a starting point.' }] },
      { q: 'If it rains, we ___ at home.', skill: 'Conditionals', a: [{ t: 'will stay', ok: true, why: 'First conditional: if + present, will + verb.' }, { t: 'stayed', why: 'The past form is for an unreal situation: “If it rained, we would stay”.' }, { t: 'would stayed', why: '“Would” is followed by the base form.' }] },
      { q: 'There isn’t ___ water in the bottle.', skill: 'Quantity', a: [{ t: 'many', why: '“Many” goes with things you can count.' }, { t: 'much', ok: true, why: 'Water cannot be counted, so use “much”.' }, { t: 'a few', why: '“A few” goes with things you can count.' }] },
      { q: 'This is the student ___ won the prize.', skill: 'Relative clauses', a: [{ t: 'which', why: '“Which” is for things.' }, { t: 'who', ok: true, why: '“Who” is for people.' }, { t: 'where', why: '“Where” is for places.' }] },
      { q: 'The report ___ by the students last week.', skill: 'Passive', a: [{ t: 'was written', ok: true, why: 'The report did not write itself: was + past participle.' }, { t: 'wrote', why: 'This would mean the report wrote something.' }, { t: 'is writing', why: '“Last week” needs a past form.' }] },
      { q: 'My brother is ___ than me.', skill: 'Comparison', a: [{ t: 'more tall', why: 'Short adjectives take -er.' }, { t: 'tallest', why: '“Tallest” compares three or more.' }, { t: 'taller', ok: true, why: 'Short adjective + -er + than.' }] },
    ],
    reflect: ['ជ្រើសចំណុចវេយ្យាករណ៍មួយដែលអ្នកឆ្លើយខុស ហើយសរសេរប្រយោគបីដោយខ្លួនឯង។', 'Pick one point you got wrong and write three sentences of your own.'],
  },
  'ENG-L04': {
    kind: 'cards',
    cards: [
      { w: 'achieve', km: 'សម្រេចបាន', ex: 'She worked hard to achieve her goal.' }, { w: 'borrow', km: 'ខ្ចី', ex: 'May I borrow your dictionary?' }, { w: 'deadline', km: 'ថ្ងៃផុតកំណត់', ex: 'The deadline is Friday at noon.' },
      { w: 'improve', km: 'ធ្វើឱ្យប្រសើរឡើង', ex: 'Reading will improve your vocabulary.' }, { w: 'environment', km: 'បរិស្ថាន', ex: 'Plastic waste harms the environment.' }, { w: 'opportunity', km: 'ឱកាស', ex: 'This job is a great opportunity.' },
      { w: 'research', km: 'ការស្រាវជ្រាវ', ex: 'Our research took two years.' }, { w: 'reliable', km: 'ដែលអាចទុកចិត្តបាន', ex: 'Use a reliable source for your essay.' }, { w: 'attend', km: 'ចូលរួម', ex: 'All students must attend the class.' },
      { w: 'increase', km: 'កើនឡើង', ex: 'Prices increase every year.' }, { w: 'summary', km: 'សេចក្តីសង្ខេប', ex: 'Write a short summary of the text.' }, { w: 'responsible', km: 'ទទួលខុសត្រូវ', ex: 'He is responsible for the budget.' },
    ],
  },
  'ENG-L05': {
    kind: 'quiz',
    passage: 'The floating village\n\nEvery year the Tonle Sap lake changes its size. In the dry season it is shallow and quite small. When the rains come, the Mekong River pushes water back up the Tonle Sap River, and the lake grows to several times its dry-season area.\n\nFamilies who live on the lake have learned to move with the water. Their houses float, so a boat can pull a whole home to a better place. Children go to school by boat, and shops travel from house to house.\n\nThis life is not easy. Some families say they now catch fewer fish than their parents did, and storms can damage their homes. Even so, many people do not want to leave. “The lake feeds us,” one fisherman says. “We only have to look after it.”',
    items: [
      { q: 'Why does the lake grow in the rainy season?', a: [{ t: 'Water flows back up the river from the Mekong.', ok: true, why: 'Paragraph 1: the Mekong pushes water back up the Tonle Sap River.' }, { t: 'People open a dam.', why: 'The text says nothing about a dam.' }, { t: 'The sea floods it.', why: 'The sea is not mentioned.' }] },
      { q: 'What is the main idea of paragraph 2?', a: [{ t: 'School is difficult.', why: 'The school is only one example.' }, { t: 'Life there is built around moving with the water.', ok: true, why: 'Houses, school and shops are all examples of this.' }, { t: 'Boats are expensive.', why: 'Prices are not mentioned.' }] },
      { q: '“Even so, many people do not want to leave.” What does “even so” mean here?', a: [{ t: 'Because of this', why: 'The sentence shows a contrast, not a reason.' }, { t: 'In spite of this', ok: true, why: 'Life is hard, but they still want to stay.' }, { t: 'For example', why: 'No example follows.' }] },
      { q: 'What does the fisherman think?', a: [{ t: 'The lake needs care because people depend on it.', ok: true, why: '“The lake feeds us… We only have to look after it.”' }, { t: 'Everyone should move to the city.', why: 'He says the opposite.' }, { t: 'There are more fish than before.', why: 'The text says some families catch fewer fish.' }] },
    ],
    reflect: ['សង្ខេបអត្ថបទនេះជាភាសាអង់គ្លេស 2–3 ប្រយោគ។', 'Summarise the text in two or three English sentences.'],
  },
  'ENG-L06': {
    kind: 'sheet',
    brief: ['ប្រធានបទ៖ “Should students have a part-time job?” សរសេរ 150–200 ពាក្យ។ គ្រូ ឬ AI ក្នុង English Lab អាចផ្តល់មតិលើភាសា។', 'Topic: “Should students have a part-time job?” Write 150–200 words. Your teacher, or the AI in the English lab, can comment on the language.'],
    fields: [{ id: 'view', l: ['គំនិតរបស់ខ្ញុំក្នុងមួយប្រយោគ', 'My opinion in one sentence'] }, { id: 'why', l: ['ហេតុផលពីរ', 'Two reasons'] }, { id: 'text', l: ['អត្ថបទ', 'Essay'], type: 'area' }],
    checks: [['មានសេចក្តីផ្តើម តួសេចក្តី និងសេចក្តីបញ្ចប់។', 'There is an introduction, a body and a conclusion.'], ['ហេតុផលនីមួយៗមានឧទាហរណ៍។', 'Each reason has an example.'], ['ខ្ញុំបានអានឮៗ ហើយកែកំហុស។', 'I read it aloud and corrected mistakes.'], ['នេះជាសំណេររបស់ខ្ញុំផ្ទាល់។', 'This is my own writing.']],
    total: s => {
      const list = words(s.f.text), sentences = s.f.text.split(/[.!?]+/).filter((part: string) => part.trim()).length
      const links = ['however', 'because', 'therefore', 'although', 'for example', 'first', 'second', 'finally', 'in conclusion', 'moreover', 'in addition', 'on the other hand'].filter(link => new RegExp(`\\b${link}\\b`, 'i').test(s.f.text))
      return { rows: [
        { l: ['ចំនួនពាក្យ', 'Words'], v: list.length, tone: list.length >= 150 && list.length <= 200 ? 'ok' : 'bad' }, { l: ['កថាខណ្ឌ', 'Paragraphs'], v: s.f.text.split(/\n+/).filter((part: string) => part.trim()).length },
        { l: ['ពាក្យក្នុងមួយប្រយោគ', 'Words per sentence'], v: sentences ? round(list.length / sentences) : '—' }, { l: ['ពាក្យខុសៗគ្នា', 'Different words'], v: list.length ? `${round(new Set(list.map(word => word.toLowerCase())).size / list.length * 100)}%` : '—' },
        { l: ['ពាក្យភ្ជាប់', 'Linking words'], v: links.join(', ') || '0', tone: links.length >= 3 ? 'ok' : 'bad' },
      ] }
    },
  },
  'ENG-L07': {
    kind: 'quiz',
    items: [
      { q: 'Job interview — “Tell me about yourself.”', a: [{ t: '“I’m a third-year English student. I teach children at weekends, so I’m patient and well organised.”', ok: true, why: 'Short, relevant and with an example.' }, { t: '“I was born in 2005 and I have two brothers.”', why: 'True, but it does not help the interviewer.' }, { t: '“I don’t know what to say.”', why: 'Prepare this answer: it is the most common question.' }] },
      { q: 'Interview — “What is your weakness?”', a: [{ t: '“I have none.”', why: 'It does not sound honest.' }, { t: '“I used to be nervous when I spoke in public, so I joined a speaking club.”', ok: true, why: 'An honest weakness and what you do about it.' }, { t: '“I am always late.”', why: 'This worries an employer and offers no solution.' }] },
      { q: 'At the airport — “Do you have anything to declare?”', a: [{ t: '“No, nothing to declare.”', ok: true, why: 'This is the usual answer when you carry nothing special.' }, { t: '“Yes, I declare I am a student.”', why: '“Declare” here means goods you must tell customs about.' }, { t: '“I don’t declare you.”', why: 'This has no meaning in English.' }] },
      { q: 'In class — you did not understand the teacher.', a: [{ t: '“Repeat.”', why: 'Too direct. Add “please” or “could you”.' }, { t: '“What?”', why: 'This can sound rude.' }, { t: '“Sorry, could you explain that again, please?”', ok: true, why: 'Polite, and it says exactly what you need.' }] },
      { q: 'A friend says: “I failed my exam.”', a: [{ t: '“I’m sorry to hear that. Do you want to study together?”', ok: true, why: 'It shows sympathy and offers help.' }, { t: '“Congratulations!”', why: 'This is for good news.' }, { t: '“It was easy for me.”', why: 'This hurts your friend.' }] },
    ],
    reflect: ['សរសេរចម្លើយផ្ទាល់ខ្លួនចំពោះ “Tell me about yourself.”', 'Write your own answer to “Tell me about yourself.”'],
  },
  'ENG-L08': {
    kind: 'quiz',
    minutes: 10,
    passage: 'Notice — Computer Room\n\nThe computer room is open from 8 a.m. to 5 p.m., Monday to Friday. Students must sign in at the desk. Food is not allowed, but you may bring water in a closed bottle. If a computer does not work, do not try to repair it. Tell the assistant instead.',
    items: [
      { q: 'On which day is the room closed?', skill: R, a: [{ t: 'Monday', why: 'It is open Monday to Friday.' }, { t: 'Saturday', ok: true, why: 'It is open only Monday to Friday.' }, { t: 'Friday', why: 'Friday is included.' }] },
      { q: 'What may you bring in?', skill: R, a: [{ t: 'A sandwich', why: 'Food is not allowed.' }, { t: 'An open cup of coffee', why: 'Only water in a closed bottle.' }, { t: 'Water in a closed bottle', ok: true, why: 'The notice says so.' }] },
      { q: 'What should you do with a broken computer?', skill: R, a: [{ t: 'Tell the assistant', ok: true, why: '“Tell the assistant instead.”' }, { t: 'Repair it', why: 'The notice forbids this.' }, { t: 'Sign out', why: 'This is not in the notice.' }] },
      { q: 'By the time we arrived, the film ___.', skill: G, a: [{ t: 'has started', why: 'Two past events: the earlier one takes “had”.' }, { t: 'had started', ok: true, why: 'Past perfect for the earlier of two past events.' }, { t: 'starts', why: 'This is the present.' }] },
      { q: 'He is interested ___ history.', skill: G, a: [{ t: 'in', ok: true, why: '“Interested” is followed by “in”.' }, { t: 'on', why: '“Interested” is followed by “in”.' }, { t: 'about', why: '“Interested” is followed by “in”.' }] },
      { q: '“Rapid” is closest in meaning to…', skill: V, a: [{ t: 'quiet', why: '“Quiet” means without noise.' }, { t: 'fast', ok: true, why: '“Rapid” means very fast.' }, { t: 'heavy', why: '“Heavy” is about weight.' }] },
      { q: 'The opposite of “increase” is…', skill: V, a: [{ t: 'improve', why: '“Improve” means to get better.' }, { t: 'include', why: '“Include” means to contain.' }, { t: 'decrease', ok: true, why: 'To become less.' }] },
      { q: 'Which sentence is best in a formal email?', skill: W, a: [{ t: 'I am writing to ask about the course fee.', ok: true, why: 'Clear, complete and polite.' }, { t: 'hey whats the price??', why: 'Too informal, with mistakes.' }, { t: 'Give me the fee now.', why: 'This sounds like an order.' }] },
    ],
    reflect: ['Writing: Write a short formal email (50–80 words) asking about the opening hours.', 'Writing: Write a short formal email (50–80 words) asking about the opening hours.'],
  },
}
