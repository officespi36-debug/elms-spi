import { money, num, round, sum, type L, type Tool } from './types'

const PRIVATE: L = ['ខ្ញុំមិនបានដាក់ឈ្មោះ លេខទូរស័ព្ទ អាសយដ្ឋាន ឬព័ត៌មានរបស់មនុស្សពិតទេ។', 'I used no name, phone number, address or other detail of a real person.']
const SERVICES: [string, L, string[]][] = [
  ['clinic', ['មណ្ឌលសុខភាពគំរូ', 'Demo health centre'], ['health']],
  ['school', ['កម្មវិធីអាហារូបករណ៍គំរូ', 'Demo scholarship programme'], ['education']],
  ['food', ['ធនាគារស្បៀងគំរូ', 'Demo food bank'], ['food']],
  ['legal', ['ជំនួយច្បាប់គំរូ', 'Demo legal aid'], ['safety', 'legal']],
  ['shelter', ['ជម្រកសុវត្ថិភាពគំរូ', 'Demo safe shelter'], ['safety', 'housing']],
]
const NEEDS: [string, L][] = [['health', ['សុខភាព', 'Health']], ['education', ['ការសិក្សា', 'Education']], ['food', ['ស្បៀង', 'Food']], ['housing', ['លំនៅឋាន', 'Housing']], ['safety', ['សុវត្ថិភាព', 'Safety']], ['legal', ['ច្បាប់', 'Legal help']]]

export const sw: Record<string, Tool> = {
  'SW-L01': {
    kind: 'sheet',
    brief: ['ករណីប្រឌិត CASE-DEMO-07៖ ស្ត្រីម្នាក់អាយុ 30–39 ឆ្នាំ ចិញ្ចឹមកូនពីរនាក់តែម្នាក់ឯង។ នាងបាត់បង់ការងារកាលពីខែមុន ជំពាក់ថ្លៃឈ្នួលផ្ទះ ហើយកូនច្បងឈប់ទៅសាលា។ បងស្រីរបស់នាងរស់នៅជិត និងជួយមើលកូន។ នាងចង់រកការងារឡើងវិញ។', 'Fictional case CASE-DEMO-07: a woman aged 30–39 raises two children alone. She lost her job last month, is behind with the rent, and the older child has stopped going to school. Her sister lives nearby and helps with the children. She wants to work again.'],
    fields: [
      { id: 'status', l: ['ស្ថានភាពករណី', 'Case status'], value: 'open', options: [['open', ['កំពុងបើក', 'Open']], ['plan', ['មានផែនការ', 'Planned']], ['review', ['រង់ចាំពិនិត្យ', 'In review']], ['closed', ['បិទ', 'Closed']]] },
      { id: 'next', l: ['ថ្ងៃពិនិត្យបន្ទាប់', 'Next review'], type: 'date' },
      { id: 'intake', l: ['សម្ភាសន៍ដំបូង៖ អ្វីកើតឡើង និងអ្វីដែលគេចង់បាន', 'Intake: what happened and what the person wants'], type: 'area' },
    ],
    tables: [
      { id: 'goal', l: ['គោលដៅ និងជំហាន', 'Goals and steps'], cols: [{ id: 'goal', l: ['គោលដៅ', 'Goal'] }, { id: 'step', l: ['ជំហានបន្ទាប់', 'Next step'] }, { id: 'who', l: ['អ្នកទទួលខុសត្រូវ', 'Who'] }, { id: 'due', l: ['ថ្ងៃកំណត់', 'Due'], type: 'date' }, { id: 'state', l: ['ស្ថានភាព', 'State'], options: [['todo', ['មិនទាន់ធ្វើ', 'To do']], ['done', ['រួចរាល់', 'Done']]] }], rows: [{ goal: '', step: '', who: '', due: '', state: 'todo' }] },
      { id: 'log', l: ['កំណត់ហេតុករណី', 'Case timeline'], cols: [{ id: 'date', l: ['ថ្ងៃ', 'Date'], type: 'date' }, { id: 'note', l: ['អ្វីដែលបានធ្វើ', 'What was done'] }], rows: [{ date: '', note: '' }] },
    ],
    checks: [PRIVATE, ['គោលដៅមកពីអ្វីដែលអតិថិជនចង់បាន មិនមែនអ្វីដែលខ្ញុំចង់បាន។', 'The goals come from what the client wants, not from what I want.'], ['គ្រប់ជំហានមានអ្នកទទួលខុសត្រូវ និងថ្ងៃកំណត់។', 'Every step has a person and a date.']],
    total: s => {
      const goals = s.t.goal.filter((row: any) => row.goal), ready = goals.filter((row: any) => row.step && row.who && row.due)
      return { rows: [
        { l: ['គោលដៅ', 'Goals'], v: goals.length },
        { l: ['គោលដៅដែលមានជំហាន អ្នកទទួលខុសត្រូវ និងថ្ងៃ', 'Goals with a step, a person and a date'], v: `${ready.length}/${goals.length}`, tone: goals.length && ready.length === goals.length ? 'ok' : 'bad' },
        { l: ['រួចរាល់', 'Done'], v: goals.filter((row: any) => row.state === 'done').length },
      ] }
    },
  },
  'SW-L02': {
    kind: 'sheet',
    brief: ['ករណីប្រឌិត៖ យុវជនអាយុ 17 ឆ្នាំ ឈប់រៀនដើម្បីជួយគ្រួសារធ្វើការ។ គេពូកែជួសជុលម៉ូតូ មានមិត្តល្អ តែបារម្ភអំពីប្រាក់ និងមិនទាន់ប្រាប់ឪពុកម្តាយថាចង់រៀនបន្ត។', 'Fictional case: a 17-year-old left school to help the family earn money. They are good at repairing motorbikes and have close friends, but worry about money and have not told their parents they want to study again.'],
    fields: [
      { id: 'want', l: ['អ្វីដែលបុគ្គលនេះចង់បាន', 'What the person wants'], type: 'area' },
      { id: 'consent', l: ['ការយល់ព្រម', 'Consent'], value: 'ask', options: [['ask', ['មិនទាន់បានសួរ', 'Not asked yet']], ['yes', ['យល់ព្រម', 'Given']], ['no', ['មិនយល់ព្រម', 'Refused']]] },
    ],
    tables: [
      { id: 'find', l: ['ចំណុចខ្លាំង តម្រូវការ និងឧបសគ្គ', 'Strengths, needs and barriers'], cols: [{ id: 'type', l: ['ប្រភេទ', 'Type'], options: [['strength', ['ចំណុចខ្លាំង', 'Strength']], ['need', ['តម្រូវការ', 'Need']], ['barrier', ['ឧបសគ្គ', 'Barrier']]] }, { id: 'what', l: ['ពិពណ៌នា', 'Description'] }, { id: 'proof', l: ['ដឹងបានដោយ', 'How we know'] }], rows: [{ type: 'strength', what: '', proof: '' }, { type: 'need', what: '', proof: '' }, { type: 'barrier', what: '', proof: '' }] },
      { id: 'option', l: ['ជម្រើសជួយ', 'Options'], cols: [{ id: 'what', l: ['ជម្រើស', 'Option'] }, { id: 'good', l: ['ចំណុចល្អ', 'For'] }, { id: 'risk', l: ['ហានិភ័យ', 'Risk'] }], rows: [{ what: '', good: '', risk: '' }, { what: '', good: '', risk: '' }] },
    ],
    checks: [PRIVATE, ['ខ្ញុំបានសរសេរចំណុចខ្លាំង មិនមែនតែបញ្ហាទេ។', 'I wrote down strengths, not only problems.'], ['បុគ្គលនេះជាអ្នកជ្រើសរើសជម្រើស។', 'The person chooses among the options.']],
    total: s => ({ rows: ([['strength', ['ចំណុចខ្លាំង', 'Strengths']], ['need', ['តម្រូវការ', 'Needs']], ['barrier', ['ឧបសគ្គ', 'Barriers']]] as [string, L][]).map(([id, l]) => { const n = s.t.find.filter((row: any) => row.type === id && row.what).length; return { l, v: n, tone: n ? 'ok' as const : 'bad' as const } }).concat([{ l: ['ជម្រើសដែលមានទាំងចំណុចល្អ និងហានិភ័យ', 'Options with both sides written'], v: s.t.option.filter((row: any) => row.what && row.good && row.risk).length, tone: 'ok' }]) }),
  },
  'SW-L03': {
    kind: 'sheet',
    brief: ['លទ្ធផលស្ទង់មតិខាងក្រោមជាទិន្នន័យបង្កើតសម្រាប់រៀន។ កែលេខ ឬបន្ថែមតម្រូវការថ្មី។', 'The survey results below are made up for practice. Change the numbers or add new needs.'],
    fields: [{ id: 'asked', l: ['ចំនួនអ្នកឆ្លើយ', 'People who answered'], type: 'number', value: 120, min: 1 }, { id: 'mean', l: ['តើលទ្ធផលមានន័យអ្វី? អ្នកណាមិនត្រូវបានសួរ?', 'What do the results mean? Who was not asked?'], type: 'area' }],
    tables: [{ id: 'need', l: ['ចំនួនអ្នកជ្រើសតម្រូវការនីមួយៗ', 'People who chose each need'], cols: [{ id: 'name', l: ['តម្រូវការ', 'Need'] }, { id: 'young', l: ['អាយុ 15–24', 'Age 15–24'], type: 'number' }, { id: 'adult', l: ['អាយុ 25–59', 'Age 25–59'], type: 'number' }, { id: 'old', l: ['អាយុ 60+', 'Age 60+'], type: 'number' }], rows: [{ name: 'ទឹកស្អាត / Clean water', young: 14, adult: 38, old: 16 }, { name: 'សុខភាព / Health care', young: 9, adult: 27, old: 21 }, { name: 'ការងារ / Jobs', young: 31, adult: 29, old: 2 }, { name: 'ផ្លូវ / Roads', young: 6, adult: 22, old: 9 }] }],
    total: s => {
      const all = (row: any) => num(row.young) + num(row.adult) + num(row.old), asked = Math.max(1, num(s.f.asked))
      const list = [...s.t.need].sort((a, b) => all(b) - all(a))
      return {
        rows: list.map((row: any) => ({ l: row.name || '—', v: `${all(row)} (${round(all(row) / asked * 100)}%)`, tone: all(row) > asked ? 'bad' as const : undefined })),
        note: list.some(row => all(row) > asked) ? ['មានតម្រូវការមួយដែលចំនួនលើសអ្នកឆ្លើយ។ សូមពិនិត្យលេខ។', 'One need has more answers than people asked. Check the numbers.'] : ['ម្នាក់អាចជ្រើសច្រើនជាងមួយ ដូច្នេះភាគរយសរុបអាចលើស 100%។', 'One person can choose several needs, so the percentages can add up to more than 100%.'],
      }
    },
  },
  'SW-L04': {
    kind: 'quiz',
    items: [
      { q: ['«ខ្ញុំមិនដឹងថាត្រូវចាប់ផ្តើមនិយាយពីណាទេ…» តើអ្នកឆ្លើយដូចម្តេច?', '“I don’t know where to start…” How do you answer?'], a: [
        { t: ['«មិនអីទេ យើងមានពេល។ ចាប់ផ្តើមពីកន្លែងណាដែលអ្នកចង់និយាយមុនក៏បាន។»', '“That’s all right, we have time. Start wherever you like.”'], ok: true, why: ['ផ្តល់ពេល និងឱ្យគេជ្រើសរើស។', 'It gives time and lets the person choose.'] },
        { t: ['«សូមនិយាយលឿនបន្តិច ខ្ញុំមានការជួបផ្សេង។»', '“Please be quick, I have another meeting.”'], why: ['គេមានអារម្មណ៍ថាមិនសំខាន់។', 'The person feels unimportant.'] },
        { t: ['«ហេតុអ្វីអ្នកមិនបានរៀបចំមក?»', '“Why did you not prepare?”'], why: ['ស្តាប់ទៅដូចជាការបន្ទោស។', 'It sounds like blame.'] }] },
      { q: ['«គ្មានអ្នកណាយល់ខ្ញុំទេ សូម្បីតែគ្រួសារ។»', '“Nobody understands me, not even my family.”'], a: [
        { t: ['«ស្តាប់ទៅអ្នកមានអារម្មណ៍ឯកា។ តើអាចប្រាប់ខ្ញុំបន្ថែមបានទេ?»', '“It sounds like you feel alone. Could you tell me more?”'], ok: true, why: ['ឆ្លុះបញ្ចាំងអារម្មណ៍ ហើយសួរបើកចំហ។', 'It reflects the feeling and asks an open question.'] },
        { t: ['«កុំគិតច្រើន អ្វីៗនឹងល្អ។»', '“Don’t worry, everything will be fine.”'], why: ['ការសន្យាបែបនេះបញ្ឈប់ការសន្ទនា។', 'This kind of promise ends the conversation.'] },
        { t: ['«គ្រួសារអ្នកប្រាកដជាមានហេតុផល។»', '“Your family must have a reason.”'], why: ['អ្នកកំពុងការពារអ្នកផ្សេង មិនមែនស្តាប់ទេ។', 'You defend others instead of listening.'] }] },
      { q: ['«សូមកុំប្រាប់អ្នកណា… ពេលខ្លះខ្ញុំមិនចង់រស់ទេ។»', '“Please don’t tell anyone… sometimes I don’t want to live.”'], a: [
        { t: ['ស្តាប់ដោយស្ងប់ស្ងាត់ សួរត្រង់ៗអំពីសុវត្ថិភាព ពន្យល់ថាត្រូវប្រាប់អ្នកគ្រប់គ្រង ហើយនៅជាមួយគេ', 'Listen calmly, ask directly about safety, explain that you must tell your supervisor, and stay with them'], ok: true, why: ['ពេលជីវិតមានគ្រោះថ្នាក់ ការសម្ងាត់មានដែនកំណត់ ហើយត្រូវសុំជំនួយភ្លាម។', 'When a life is at risk, confidentiality has limits and help is needed at once.'] },
        { t: ['សន្យាថានឹងរក្សាការសម្ងាត់', 'Promise to keep it secret'], why: ['អ្នកមិនអាចរក្សាការសន្យានេះដោយសុវត្ថិភាពទេ។', 'You cannot keep that promise safely.'] },
        { t: ['ប្តូរប្រធានបទ', 'Change the subject'], why: ['គេអាចគិតថាមិនអាចនិយាយរឿងនេះបាន។', 'They may think they cannot talk about it.'] }] },
      { q: ['ចុងបញ្ចប់នៃការជួប តើអ្វីល្អបំផុត?', 'How do you end the meeting?'], a: [
        { t: ['សង្ខេបអ្វីដែលបានឮ សួរថាត្រឹមត្រូវឬទេ ហើយព្រមព្រៀងជំហានបន្ទាប់', 'Sum up what you heard, ask if it is right and agree on the next step'], ok: true, why: ['គេដឹងថាអ្នកបានស្តាប់ និងដឹងអ្វីកើតឡើងបន្ទាប់។', 'The person knows you listened and what comes next.'] },
        { t: ['ប្រាប់គេនូវអ្វីដែលត្រូវធ្វើ', 'Tell them what they must do'], why: ['ដំណោះស្រាយគួរមកពីការព្រមព្រៀងរួមគ្នា។', 'The solution should be agreed together.'] },
        { t: ['បញ្ចប់ដោយគ្មានផែនការ', 'End without a plan'], why: ['គេមិនដឹងថានឹងបានជំនួយនៅពេលណា។', 'They do not know when help will come.'] }] },
    ],
    reflect: ['តើចម្លើយមួយណាពិបាកសម្រាប់អ្នក? ហេតុអ្វី?', 'Which answer was hard for you, and why?'],
  },
  'SW-L05': {
    kind: 'sheet',
    brief: ['ថតសេវាខាងក្រោមជាសេវាប្រឌិត។ មិនមានការបញ្ជូនពិតទេ។ សេវាត្រូវគ្នានឹងតម្រូវការដូចនេះ៖ មណ្ឌលសុខភាព→សុខភាព, អាហារូបករណ៍→ការសិក្សា, ធនាគារស្បៀង→ស្បៀង, ជំនួយច្បាប់→សុវត្ថិភាព និងច្បាប់, ជម្រក→សុវត្ថិភាព និងលំនៅឋាន។', 'The services are fictional and nothing is really sent. They cover: health centre → health; scholarship → education; food bank → food; legal aid → safety and legal help; shelter → safety and housing.'],
    fields: [
      { id: 'case', l: ['លេខករណីប្រឌិត', 'Fictional case ID'], value: 'CASE-DEMO-07' },
      { id: 'consent', l: ['អតិថិជនយល់ព្រមឱ្យចែករំលែកព័ត៌មាន', 'The client agrees to share information'], value: 'no', options: [['no', ['មិនទាន់', 'Not yet']], ['yes', ['យល់ព្រម', 'Yes']]] },
    ],
    tables: [{ id: 'refer', l: ['ការបញ្ជូន', 'Referrals'], cols: [{ id: 'need', l: ['តម្រូវការ', 'Need'], options: NEEDS }, { id: 'service', l: ['សេវា', 'Service'], options: SERVICES.map(([id, l]) => [id, l]) }, { id: 'reason', l: ['មូលហេតុ', 'Reason'] }], rows: [{ need: 'education', service: 'school', reason: '' }, { need: 'food', service: 'clinic', reason: '' }] }],
    checks: [PRIVATE, ['ខ្ញុំផ្ញើតែព័ត៌មានដែលសេវាត្រូវការ។', 'I share only what the service needs.'], ['ខ្ញុំបានកំណត់ថ្ងៃតាមដាន។', 'I planned a follow-up.']],
    total: s => ({ rows: [
      { l: ['ការយល់ព្រម', 'Consent'], v: s.f.consent === 'yes' ? '✓' : '✗', tone: s.f.consent === 'yes' ? 'ok' : 'bad' },
      ...s.t.refer.map((row: any, i: number) => {
        const fits = SERVICES.find(([id]) => id === row.service)?.[2].includes(row.need), ready = fits && row.reason
        return { l: [`ការបញ្ជូន ${i + 1}`, `Referral ${i + 1}`] as L, v: !fits ? '✗ service ≠ need' : row.reason ? '✓' : '… reason?', tone: ready ? 'ok' as const : 'bad' as const }
      }),
    ], note: s.f.consent === 'yes' ? undefined : ['មិនត្រូវបញ្ជូន មុនពេលមានការយល់ព្រម លើកលែងតែមានគ្រោះថ្នាក់ភ្លាមៗតាមគោលការណ៍ស្ថាប័ន។', 'Do not refer before there is consent, except for immediate danger under the rules of your institution.'] }),
  },
  'SW-L06': {
    kind: 'sheet',
    fields: [
      { id: 'date', l: ['ថ្ងៃ', 'Date'], type: 'date' }, { id: 'hours', l: ['ម៉ោងចុះអនុវត្ត', 'Hours'], type: 'number', value: 4, min: 0 },
      { id: 'activity', l: ['សកម្មភាព (មិនដាក់ឈ្មោះមនុស្សពិត)', 'Activity (no real names)'] }, { id: 'aim', l: ['គោលបំណង', 'Aim'] },
      { id: 'happened', l: ['អ្វីបានកើតឡើង?', 'What happened?'], type: 'area' }, { id: 'felt', l: ['ខ្ញុំគិត និងមានអារម្មណ៍យ៉ាងណា?', 'What did I think and feel?'], type: 'area' },
      { id: 'learned', l: ['ខ្ញុំបានរៀនអ្វី?', 'What did I learn?'], type: 'area' }, { id: 'next', l: ['លើកក្រោយខ្ញុំនឹងធ្វើអ្វីខុសពីនេះ?', 'What will I do differently next time?'], type: 'area' },
    ],
    checks: [PRIVATE, ['ខ្ញុំសរសេរអ្វីដែលបានឃើញ ដាច់ពីអ្វីដែលខ្ញុំគិត។', 'I kept what I saw apart from what I think.']],
    total: s => { const parts = ['happened', 'felt', 'learned', 'next'], done = parts.filter(id => String(s.f[id]).trim().length >= 40).length; return { rows: [{ l: ['ផ្នែកដែលបានសរសេរគ្រប់គ្រាន់ (40 តួអក្សរឡើង)', 'Parts written in full (40 characters or more)'], v: `${done}/${parts.length}`, tone: done === parts.length ? 'ok' : 'bad' }] } },
  },
  'SW-L07': {
    kind: 'quiz',
    items: [
      { q: ['អ្នកឃើញស្នាមជាំលើដៃកុមារម្នាក់ ហើយកុមារនោះថាត្រូវវាយនៅផ្ទះ។', 'You see bruises on a child’s arm, and the child says they are beaten at home.'], a: [
        { t: ['ស្តាប់ មិនសួរនាំច្រើន កត់ត្រាពាក្យរបស់កុមារ ហើយរាយការណ៍ទៅអ្នកទទួលបន្ទុកការពារកុមារនៅថ្ងៃនោះ', 'Listen, do not interrogate, write down the child’s own words and report to the child protection officer the same day'], ok: true, why: ['សុវត្ថិភាពកុមារមកមុន ហើយអ្នកជំនាញជាអ្នកស៊ើបអង្កេត។', 'The child’s safety comes first, and trained people investigate.'] },
        { t: ['ទូរស័ព្ទសួរឪពុកម្តាយភ្លាម', 'Call the parents at once'], why: ['វាអាចធ្វើឱ្យកុមារកាន់តែមានគ្រោះថ្នាក់។', 'It may put the child in more danger.'] },
        { t: ['រង់ចាំមើលថាកើតឡើងម្តងទៀតឬអត់', 'Wait to see if it happens again'], why: ['ការរង់ចាំអាចធ្វើឱ្យកុមាររងគ្រោះបន្ថែម។', 'Waiting can lead to more harm.'] }] },
      { q: ['មិត្តរបស់អ្នកសួរថា «ខ្ញុំឃើញអ្នកជិតខាងខ្ញុំនៅការិយាល័យអ្នក។ គាត់មានរឿងអ្វី?»', 'A friend asks: “I saw my neighbour at your office. What is wrong with them?”'], a: [
        { t: ['«ខ្ញុំមិនអាចនិយាយអំពីអ្នកណាដែលមក ឬមិនមកទេ។»', '“I can’t say who comes to us or who does not.”'], ok: true, why: ['សូម្បីការបញ្ជាក់ថាគេជាអតិថិជន ក៏ជាព័ត៌មានសម្ងាត់។', 'Even confirming that someone is a client is confidential.'] },
        { t: ['ប្រាប់តែបន្តិច ព្រោះជាមិត្ត', 'Tell a little, because it is a friend'], why: ['មិត្តភាពមិនផ្តល់សិទ្ធិចែករំលែកទេ។', 'Friendship gives no right to share.'] },
        { t: ['«គាត់មក តែមិនធ្ងន់ធ្ងរទេ។»', '“They came, but it is not serious.”'], why: ['អ្នកទើបតែបញ្ជាក់ថាគាត់ជាអតិថិជន។', 'You have just confirmed they are a client.'] }] },
      { q: ['អតិថិជនផ្តល់អំណោយជាប្រាក់ដល់អ្នកដើម្បីអរគុណ។', 'A client offers you money to say thank you.'], a: [
        { t: ['អរគុណ បដិសេធដោយសុភាព ពន្យល់គោលការណ៍ ហើយប្រាប់អ្នកគ្រប់គ្រង', 'Thank them, refuse politely, explain the rule and tell your supervisor'], ok: true, why: ['ប្រាក់អាចប្តូរទំនាក់ទំនងវិជ្ជាជីវៈ និងភាពយុត្តិធម៌។', 'Money can change the professional relationship and fairness.'] },
        { t: ['ទទួល ដើម្បីកុំឱ្យគេខូចចិត្ត', 'Accept so they are not hurt'], why: ['គេអាចគិតថាត្រូវបង់ដើម្បីបានជំនួយ។', 'They may think help must be paid for.'] },
        { t: ['ទទួល ហើយមិនប្រាប់អ្នកណា', 'Accept and tell nobody'], why: ['ការលាក់បាំងធ្វើឱ្យបញ្ហាកាន់តែធ្ងន់។', 'Hiding it makes it worse.'] }] },
      { q: ['មនុស្សពេញវ័យម្នាក់យល់ច្បាស់ពីហានិភ័យ តែមិនទទួលជំនួយ។ គ្មានគ្រោះថ្នាក់ភ្លាមៗ។', 'An adult understands the risks but refuses help. There is no immediate danger.'], a: [
        { t: ['គោរពការសម្រេចចិត្ត ផ្តល់ព័ត៌មាន ហើយទុកទ្វារឱ្យត្រឡប់មកវិញ', 'Respect the decision, give information and leave the door open'], ok: true, why: ['មនុស្សពេញវ័យមានសិទ្ធិសម្រេចចិត្តដោយខ្លួនឯង។', 'Adults have the right to decide for themselves.'] },
        { t: ['បង្ខំឱ្យទទួល', 'Force them to accept'], why: ['វាបំពានសិទ្ធិ និងបំផ្លាញទំនុកចិត្ត។', 'It violates their rights and destroys trust.'] },
        { t: ['បិទករណី ហើយមិនប្រាប់អ្វី', 'Close the case without a word'], why: ['គេនឹងមិនដឹងថាអាចត្រឡប់មកវិញ។', 'They will not know they can come back.'] }] },
    ],
    reflect: ['តើគុណតម្លៃវិជ្ជាជីវៈមួយណាដឹកនាំចម្លើយរបស់អ្នក?', 'Which professional value guided your answers?'],
  },
  'SW-L08': {
    kind: 'sheet',
    fields: [{ id: 'aim', l: ['គោលដៅគម្រោង', 'Project aim'], value: '' }, { id: 'people', l: ['អ្នកទទួលផល', 'People reached'], type: 'number', value: 60, min: 0 }, { id: 'fund', l: ['ថវិកាដែលមាន ($)', 'Money available ($)'], type: 'number', value: 1500, min: 0 }, { id: 'weeks', l: ['រយៈពេល (សប្តាហ៍)', 'Length (weeks)'], type: 'number', value: 12, min: 1 }],
    tables: [
      { id: 'work', l: ['សកម្មភាព', 'Activities'], cols: [{ id: 'name', l: ['សកម្មភាព', 'Activity'] }, { id: 'start', l: ['ចាប់ពីសប្តាហ៍', 'From week'], type: 'number', min: 1 }, { id: 'long', l: ['ចំនួនសប្តាហ៍', 'Weeks'], type: 'number', min: 1 }, { id: 'cost', l: ['ចំណាយ $', 'Cost $'], type: 'number' }], rows: [{ name: 'ស្ទង់តម្រូវការ / Needs survey', start: 1, long: 2, cost: 150 }, { name: 'វគ្គបណ្តុះបណ្តាល / Training', start: 3, long: 6, cost: 800 }, { name: 'តាមដាន / Follow-up', start: 9, long: 4, cost: 300 }] },
      { id: 'sign', l: ['សូចនាករ', 'Indicators'], cols: [{ id: 'name', l: ['សូចនាករ', 'Indicator'] }, { id: 'now', l: ['បច្ចុប្បន្ន', 'Now'], type: 'number' }, { id: 'goal', l: ['គោលដៅ', 'Target'], type: 'number' }, { id: 'how', l: ['វាស់ដោយ', 'Measured by'] }], rows: [{ name: '', now: 0, goal: 0, how: '' }] },
    ],
    total: s => {
      const cost = sum(s.t.work, row => num(row.cost)), end = Math.max(0, ...s.t.work.map((row: any) => num(row.start) + num(row.long) - 1))
      return { rows: [
        { l: ['ចំណាយសរុប', 'Total cost'], v: money(cost), tone: cost <= num(s.f.fund) ? 'ok' : 'bad' },
        { l: ['នៅសល់', 'Money left'], v: money(num(s.f.fund) - cost), tone: cost <= num(s.f.fund) ? 'ok' : 'bad' },
        { l: ['ចំណាយក្នុងម្នាក់', 'Cost per person'], v: num(s.f.people) ? money(cost / num(s.f.people)) : '—' },
        { l: ['បញ្ចប់នៅសប្តាហ៍', 'Ends in week'], v: end, tone: end <= num(s.f.weeks) ? 'ok' : 'bad' },
        ...s.t.work.map((row: any) => ({ l: row.name || '—', v: `${'·'.repeat(Math.min(30, Math.max(0, num(row.start) - 1)))}${'█'.repeat(Math.min(30, Math.max(0, num(row.long))))}` })),
      ] }
    },
  },
}
