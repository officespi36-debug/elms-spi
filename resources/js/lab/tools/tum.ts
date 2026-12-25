import { money, num, round, sum, type L, type Tool } from './types'

const ROOMS: [string, L][] = [['101', '101 Standard'], ['102', '102 Standard'], ['201', '201 Deluxe'], ['301', '301 Suite']]
const nights = (row: any) => Math.round((Date.parse(row.to) - Date.parse(row.from)) / 86400000) || 0
const minutes = (time: string) => { const [h, m] = String(time).split(':').map(Number); return (h || 0) * 60 + (m || 0) }
const clock = (total: number) => `${String(Math.floor(total / 60) % 24).padStart(2, '0')}:${String(Math.round(total) % 60).padStart(2, '0')}`

export const tum: Record<string, Tool> = {
  'TUM-L01': {
    kind: 'sheet',
    brief: ['កក់បន្ទប់គំរូ៖ គ្មានការកក់ ឬទូទាត់ពិត។ ប្រព័ន្ធពិនិត្យថ្ងៃខុស និងបន្ទប់ដែលត្រូវកក់ជាន់គ្នា។ ការកក់ដែលបោះបង់មិនរាប់ទេ។', 'Practice bookings: no real reservation or payment. The tool finds wrong dates and rooms booked twice. Cancelled bookings do not count.'],
    tables: [{ id: 'book', l: ['ការកក់', 'Bookings'], cols: [{ id: 'guest', l: ['លេខភ្ញៀវប្រឌិត', 'Fictional guest ID'] }, { id: 'room', l: ['បន្ទប់', 'Room'], options: ROOMS }, { id: 'from', l: ['ចូល', 'Arrive'], type: 'date' }, { id: 'to', l: ['ចេញ', 'Leave'], type: 'date' }, { id: 'rate', l: ['តម្លៃ/យប់ $', 'Rate/night $'], type: 'number' }, { id: 'state', l: ['ស្ថានភាព', 'Status'], options: [['ok', ['បានបញ្ជាក់', 'Confirmed']], ['off', ['បោះបង់', 'Cancelled']]] }], rows: [
      { guest: 'GUEST-01', room: '101', from: '2027-01-10', to: '2027-01-13', rate: 25, state: 'ok' }, { guest: 'GUEST-02', room: '101', from: '2027-01-12', to: '2027-01-14', rate: 25, state: 'ok' }, { guest: 'GUEST-03', room: '201', from: '2027-01-11', to: '2027-01-15', rate: 45, state: 'ok' },
    ] }],
    total: s => {
      const live = s.t.book.filter((row: any) => row.state === 'ok')
      const clash: string[] = []
      live.forEach((a: any, i: number) => live.slice(i + 1).forEach((b: any) => { if (a.room === b.room && a.from < b.to && b.from < a.to) clash.push(`${a.guest} ↔ ${b.guest} (${a.room})`) }))
      const wrong = live.filter((row: any) => nights(row) < 1)
      return { rows: [
        { l: ['ចំនួនយប់', 'Nights'], v: sum(live, row => Math.max(0, nights(row))) },
        { l: ['ចំណូលគំរូ', 'Sample revenue'], v: money(sum(live, row => Math.max(0, nights(row)) * num(row.rate))) },
        { l: ['ការកក់ជាន់គ្នា', 'Double bookings'], v: clash.join(', ') || '0', tone: clash.length ? 'bad' : 'ok' },
        { l: ['ថ្ងៃមិនត្រឹមត្រូវ', 'Wrong dates'], v: wrong.map((row: any) => row.guest).join(', ') || '0', tone: wrong.length ? 'bad' : 'ok' },
      ], note: ['ភ្ញៀវថ្មីអាចចូលនៅថ្ងៃដែលភ្ញៀវចាស់ចេញ។', 'A new guest may arrive on the day the last one leaves.'] }
    },
  },
  'TUM-L02': {
    kind: 'sheet',
    fields: [{ id: 'start', l: ['ម៉ោងចេញដំណើរ', 'Departure'], value: '07:30' }, { id: 'end', l: ['ត្រូវត្រឡប់មុនម៉ោង', 'Back before'], value: '17:30' }, { id: 'people', l: ['ចំនួនភ្ញៀវ', 'Travellers'], type: 'number', value: 8, min: 1 }],
    tables: [{ id: 'stop', l: ['កន្លែងឈប់ (តាមលំដាប់)', 'Stops (in order)'], cols: [{ id: 'name', l: ['កន្លែង', 'Place'] }, { id: 'drive', l: ['ធ្វើដំណើរ (នាទី)', 'Travel (min)'], type: 'number' }, { id: 'open', l: ['បើកម៉ោង', 'Opens'], type: 'time' }, { id: 'close', l: ['បិទម៉ោង', 'Closes'], type: 'time' }, { id: 'stay', l: ['ស្នាក់នៅ (នាទី)', 'Stay (min)'], type: 'number' }, { id: 'cost', l: ['ចំណាយ/នាក់ $', 'Cost/person $'], type: 'number' }], rows: [
      { name: 'ប្រាសាទ / Temple', drive: 25, open: '07:30', close: '17:30', stay: 150, cost: 10 }, { name: 'អាហារថ្ងៃត្រង់ / Lunch', drive: 20, open: '11:00', close: '14:00', stay: 60, cost: 6 }, { name: 'សារមន្ទីរ / Museum', drive: 30, open: '08:00', close: '17:00', stay: 90, cost: 5 },
    ] }],
    total: s => {
      let now = minutes(s.f.start)
      const plan = s.t.stop.map((row: any) => {
        const arrive = now + num(row.drive), begin = Math.max(arrive, minutes(row.open || '00:00')), leave = begin + num(row.stay)
        now = leave
        const late = row.close && leave > minutes(row.close)
        return { l: row.name || '—', v: `${clock(begin)} – ${clock(leave)}${begin > arrive ? ` (+${begin - arrive} min wait)` : ''}${late ? ` ✗ > ${row.close}` : ''}`, tone: late ? 'bad' as const : 'ok' as const }
      })
      const cost = sum(s.t.stop, row => num(row.cost))
      return { rows: [...plan,
        { l: ['បញ្ចប់កន្លែងចុងក្រោយ', 'Last stop ends'], v: clock(now), tone: now <= minutes(s.f.end) ? 'ok' : 'bad' },
        { l: ['ចំណាយក្នុងម្នាក់', 'Cost per person'], v: money(cost) }, { l: ['ចំណាយសរុប', 'Total cost'], v: money(cost * num(s.f.people)) },
      ], note: ['ម៉ោងបើក និងតម្លៃជាឧទាហរណ៍។ សូមផ្ទៀងផ្ទាត់មុនរៀបចំដំណើរពិត។', 'Opening times and prices are examples. Check them before planning a real tour.'] }
    },
  },
  'TUM-L03': {
    kind: 'quiz',
    items: [
      { q: '“Good evening. I have a reservation, but I can’t find my confirmation email.”', a: [
        { t: '“No problem. May I have your name and a passport or ID, please?”', ok: true, why: ['រកការកក់តាមឈ្មោះ និងផ្ទៀងផ្ទាត់អត្តសញ្ញាណ។', 'You can find the booking by name and check the identity.'] },
        { t: '“No email, no room.”', why: ['ភ្ញៀវមិនត្រូវការអ៊ីមែលដើម្បីបញ្ជាក់ការកក់ទេ។', 'The email is not needed to find the booking.'] },
        { t: '“Tell me your room number.”', why: ['ភ្ញៀវមិនទាន់មានលេខបន្ទប់ទេ។', 'The guest has no room number yet.'] }] },
      { q: '“Can you tell me which room my friend Mr. Lee is in?”', a: [
        { t: '“I’m sorry, I can’t share room numbers. I can call him for you.”', ok: true, why: ['លេខបន្ទប់ជាព័ត៌មានឯកជន។ អ្នកនៅតែជួយបាន។', 'Room numbers are private, and you still offer help.'] },
        { t: '“He is in 305.”', why: ['ប៉ះពាល់សុវត្ថិភាពភ្ញៀវ។', 'This puts the guest’s safety at risk.'] },
        { t: '“We have no Mr. Lee.”', why: ['កុំនិយាយមិនពិត។', 'Do not say something untrue.'] }] },
      { q: '“My room is not ready? I booked for 2 p.m. and it is 2:30!”', a: [
        { t: '“I’m very sorry for the wait. Your room will be ready in 15 minutes. May I offer you a drink?”', ok: true, why: ['សុំទោស ប្រាប់ពេលច្បាស់ ហើយធ្វើឱ្យការរង់ចាំស្រួល។', 'Apologise, give a clear time and make the wait easier.'] },
        { t: '“Housekeeping is slow today.”', why: ['កុំបន្ទោសមិត្តរួមការងារ។', 'Do not blame a colleague.'] },
        { t: '“Please wait.”', why: ['ភ្ញៀវមិនដឹងថារង់ចាំប៉ុន្មាន។', 'The guest does not know how long.'] }] },
      { q: '“There is smoke in the corridor!”', a: [
        { t: ['ចាប់ផ្តើមនីតិវិធីអគ្គិភ័យភ្លាម៖ រោទ៍ ហៅជំនួយ ហើយនាំភ្ញៀវចេញតាមជណ្តើរ', 'Start the fire procedure at once: alarm, call for help, lead guests out by the stairs'], ok: true, why: ['សុវត្ថិភាពមកមុនអ្វីៗទាំងអស់។ កុំប្រើជណ្តើរយន្ត។', 'Safety comes before everything. Do not use the lift.'] },
        { t: '“I will send someone after check-in.”', why: ['ការពន្យារពេលអាចបាត់បង់ជីវិត។', 'A delay can cost lives.'] },
        { t: ['ប្រាប់ភ្ញៀវឱ្យចុះតាមជណ្តើរយន្ត', 'Tell guests to take the lift'], why: ['ជណ្តើរយន្តអាចគាំងពេលមានភ្លើង។', 'A lift can stop during a fire.'] }] },
    ],
    reflect: ['សរសេរប្រយោគភាសាអង់គ្លេសពីរ ដែលអ្នកនឹងប្រើពេលភ្ញៀវខឹង។', 'Write two English sentences you would use with an angry guest.'],
  },
  'TUM-L04': {
    kind: 'sheet',
    fields: [{ id: 'staff', l: ['បុគ្គលិកសម្អាត', 'Housekeepers'], type: 'number', value: 2, min: 1 }, { id: 'shift', l: ['ម៉ោងការងារក្នុងម្នាក់', 'Hours per person'], type: 'number', value: 6, min: 1 }],
    tables: [{ id: 'room', l: ['បន្ទប់ (ទិន្នន័យគំរូ)', 'Rooms (sample data)'], cols: [{ id: 'no', l: ['បន្ទប់', 'Room'] }, { id: 'guest', l: ['ភ្ញៀវ', 'Guests'], options: [['in', ['មានភ្ញៀវ', 'Occupied']], ['out', ['ទំនេរ', 'Vacant']], ['closed', ['ជួសជុល', 'Out of order']]] }, { id: 'clean', l: ['ការសម្អាត', 'Cleaning'], options: [['todo', ['ត្រូវសម្អាត', 'To clean']], ['done', ['ស្អាតហើយ', 'Clean']]] }, { id: 'min', l: ['នាទី', 'Minutes'], type: 'number' }], rows: [
      { no: '101', guest: 'in', clean: 'todo', min: 25 }, { no: '102', guest: 'out', clean: 'todo', min: 40 }, { no: '103', guest: 'in', clean: 'done', min: 25 }, { no: '201', guest: 'in', clean: 'todo', min: 30 }, { no: '202', guest: 'closed', clean: 'todo', min: 0 }, { no: '203', guest: 'out', clean: 'done', min: 40 },
    ] }],
    total: s => {
      const sell = s.t.room.filter((row: any) => row.guest !== 'closed'), taken = sell.filter((row: any) => row.guest === 'in').length
      const work = sum(sell.filter((row: any) => row.clean === 'todo'), row => num(row.min)), time = num(s.f.staff) * num(s.f.shift) * 60
      return { rows: [
        { l: ['អត្រាស្នាក់នៅ', 'Occupancy'], v: sell.length ? `${round(taken / sell.length * 100)}% (${taken}/${sell.length})` : '—' },
        { l: ['បន្ទប់ត្រូវសម្អាត', 'Rooms to clean'], v: sell.filter((row: any) => row.clean === 'todo').length },
        { l: ['ទំនេរ និងស្អាត អាចលក់ភ្លាម', 'Vacant and clean, ready to sell'], v: sell.filter((row: any) => row.guest === 'out' && row.clean === 'done').length },
        { l: ['ការងារធៀបនឹងម៉ោងដែលមាន', 'Work compared with time'], v: `${work} / ${time} min`, tone: work <= time ? 'ok' : 'bad' },
      ], note: ['បន្ទប់កំពុងជួសជុលមិនរាប់ក្នុងអត្រាស្នាក់នៅទេ។', 'Rooms out of order are left out of the occupancy.'] }
    },
  },
  'TUM-L05': {
    kind: 'sheet',
    fields: [{ id: 'topic', l: ['ប្រធានបទ', 'Topic'] }, { id: 'who', l: ['ទស្សនិកជន', 'Audience'] }, { id: 'time', l: ['ពេលដែលមាន (នាទី)', 'Time available (min)'], type: 'number', value: 5, min: 1 }, { id: 'speed', l: ['ល្បឿននិយាយ (ពាក្យ/នាទី)', 'Speaking speed (words/min)'], type: 'number', value: 120, min: 60 }, { id: 'open', l: ['ការស្វាគមន៍ និងសេចក្តីផ្តើម', 'Welcome and opening'], type: 'area' }, { id: 'main', l: ['ខ្លឹមសារសំខាន់', 'Main part'], type: 'area' }, { id: 'close', l: ['សេចក្តីបញ្ចប់ និងសំណួរ', 'Closing and questions'], type: 'area' }],
    tables: [{ id: 'source', l: ['ប្រភព', 'Sources'], cols: [{ id: 'fact', l: ['ព័ត៌មាន', 'Fact'] }, { id: 'from', l: ['មកពីណា', 'Where it comes from'] }], rows: [{ fact: '', from: '' }] }],
    checks: [['ព័ត៌មានទាំងអស់មានប្រភព។', 'Every fact has a source.'], ['ខ្ញុំបានហាត់និយាយឮៗយ៉ាងហោចម្តង។', 'I practised aloud at least once.'], ['ខ្ញុំបានប្រាប់ពីការគោរពទីកន្លែង និងសុវត្ថិភាព។', 'I explained respect for the site and safety.']],
    total: s => {
      const script = `${s.f.open} ${s.f.main} ${s.f.close}`.trim()
      // Khmer has no spaces between words, so its words are counted by the browser where it can.
      const words = !script ? 0 : 'Segmenter' in Intl ? [...new Intl.Segmenter(undefined, { granularity: 'word' }).segment(script)].filter(part => part.isWordLike).length : script.split(/\s+/).length
      const time = words / Math.max(1, num(s.f.speed))
      return { rows: [{ l: ['ចំនួនពាក្យ', 'Words'], v: words }, { l: ['ពេលនិយាយប្រហែល', 'Speaking time, about'], v: `${round(time)} min`, tone: time <= num(s.f.time) ? 'ok' : 'bad' }, { l: ['ព័ត៌មានដែលគ្មានប្រភព', 'Facts without a source'], v: s.t.source.filter((row: any) => row.fact && !row.from).length }] }
    },
  },
  'TUM-L06': {
    kind: 'sheet',
    fields: [{ id: 'people', l: ['ចំនួនភ្ញៀវ', 'Travellers'], type: 'number', value: 12, min: 1 }, { id: 'margin', l: ['ប្រាក់ចំណេញ % លើថ្លៃដើម', 'Mark-up % on cost'], type: 'number', value: 20, min: 0 }],
    tables: [{ id: 'cost', l: ['ចំណាយ (លេខគំរូ)', 'Costs (sample figures)'], cols: [{ id: 'name', l: ['មុខចំណាយ', 'Item'] }, { id: 'type', l: ['របៀបគិត', 'Counted'], options: [['group', ['មួយក្រុម', 'Per group']], ['person', ['ម្នាក់ៗ', 'Per person']]] }, { id: 'qty', l: ['ចំនួនដង/យប់', 'Times/nights'], type: 'number' }, { id: 'price', l: ['តម្លៃ $', 'Price $'], type: 'number' }], rows: [
      { name: 'រថយន្ត / Minibus', type: 'group', qty: 2, price: 90 }, { name: 'មគ្គុទ្ទេសក៍ / Guide', type: 'group', qty: 2, price: 40 }, { name: 'សណ្ឋាគារ / Hotel', type: 'person', qty: 1, price: 22 }, { name: 'អាហារ / Meals', type: 'person', qty: 4, price: 6 },
    ] }],
    total: s => {
      const people = Math.max(1, Math.round(num(s.f.people)))
      const of = (type: string) => sum(s.t.cost.filter((row: any) => row.type === type), row => num(row.qty) * num(row.price))
      const group = of('group'), person = of('person'), price = (n: number) => (group / n + person) * (1 + num(s.f.margin) / 100)
      const sizes = Array.from({ length: 20 }, (_, i) => i + 1)
      return {
        rows: [
          { l: ['ចំណាយសរុប', 'Total cost'], v: money(group + person * people) }, { l: ['ថ្លៃដើមក្នុងម្នាក់', 'Cost per person'], v: money(group / people + person) },
          { l: ['តម្លៃលក់ក្នុងម្នាក់', 'Selling price per person'], v: money(price(people)) }, { l: ['ប្រាក់ចំណេញសរុប', 'Total profit'], v: money(price(people) * people - group - person * people) },
        ],
        chart: { x: sizes, xl: ['ចំនួនភ្ញៀវ', 'Travellers'], yl: ['តម្លៃលក់/នាក់ $', 'Price/person $'], lines: [{ l: ['តម្លៃលក់ក្នុងម្នាក់', 'Price per person'], y: sizes.map(price) }] },
      }
    },
  },
  'TUM-L07': {
    kind: 'quiz',
    items: [
      { q: ['ភ្ញៀវថា៖ «ម៉ាស៊ីនត្រជាក់ខូចពេញមួយយប់ ហើយខ្ញុំមិនបានគេង!» ជំហានដំបូង?', 'A guest says: “The air conditioner was broken all night and I did not sleep!” What is first?'], a: [
        { t: ['ស្តាប់ឱ្យចប់ សុំទោស ហើយបញ្ជាក់ថាអ្នកយល់បញ្ហា', 'Let them finish, apologise and show that you understand'], ok: true, why: ['មនុស្សដែលត្រូវបានស្តាប់ងាយស្រួលរកដំណោះស្រាយជាមួយ។', 'Someone who has been heard is easier to help.'] },
        { t: ['សួរថា «ហេតុអ្វីមិនប្រាប់ពីយប់?»', 'Ask “Why didn’t you say so last night?”'], why: ['នេះជាការបន្ទោសភ្ញៀវ។', 'This blames the guest.'] },
        { t: ['ផ្តល់ប្រាក់វិញទាំងអស់ភ្លាម', 'Offer a full refund at once'], why: ['ត្រូវយល់បញ្ហា និងពិនិត្យគោលការណ៍ជាមុន។', 'Understand the problem and check the policy first.'] }] },
      { q: ['គោលការណ៍អនុញ្ញាតឱ្យអ្នកប្តូរបន្ទប់ ឬបញ្ចុះតម្លៃរហូតដល់ 20%។ ភ្ញៀវសុំ 100%។', 'Policy lets you change the room or give up to 20% off. The guest asks for 100%.'], a: [
        { t: ['ផ្តល់អ្វីដែលអាចធ្វើបាន ហើយនាំយកសំណើទៅអ្នកគ្រប់គ្រងភ្លាម', 'Offer what you can and take the request to the manager right away'], ok: true, why: ['អ្នកធ្វើក្នុងសិទ្ធិរបស់អ្នក ហើយមិនបដិសេធភ្ញៀវ។', 'You stay within your authority without refusing the guest.'] },
        { t: ['យល់ព្រម 100%', 'Agree to 100%'], why: ['លើសសិទ្ធិរបស់អ្នក។', 'This is beyond your authority.'] },
        { t: ['ប្រាប់ថា «មិនបាន» ហើយបញ្ចប់', 'Say “no” and stop there'], why: ['ភ្ញៀវគ្មានផ្លូវបន្ត។', 'The guest has nowhere to go.'] }] },
      { q: ['បញ្ហាត្រូវបានដោះស្រាយ។ តើត្រូវធ្វើអ្វីទៀត?', 'The problem is solved. What else?'], a: [
        { t: ['កត់ត្រា ប្រាប់ផ្នែកជួសជុល ហើយទាក់ទងភ្ញៀវម្តងទៀតនៅពេលក្រោយ', 'Record it, inform maintenance and check with the guest later'], ok: true, why: ['ការកត់ត្រាការពារកុំឱ្យកើតឡើងម្តងទៀត។', 'A record stops it from happening again.'] },
        { t: ['គ្មានអ្វីទេ', 'Nothing'], why: ['ភ្ញៀវបន្ទាប់នឹងជួបបញ្ហាដដែល។', 'The next guest will have the same problem.'] },
        { t: ['សុំភ្ញៀវកុំសរសេរមតិអាក្រក់', 'Ask the guest not to write a bad review'], why: ['វាធ្វើឱ្យបាត់បង់ទំនុកចិត្ត។', 'It destroys trust.'] }] },
      { q: ['ភ្ញៀវម្នាក់ទៀតស្រែក ហើយគំរាមវាយបុគ្គលិក។', 'Another guest shouts and threatens to hit staff.'], a: [
        { t: ['រក្សាចម្ងាយ និយាយស្ងប់ ហើយហៅសន្តិសុខ និងអ្នកគ្រប់គ្រង', 'Keep your distance, stay calm, call security and the manager'], ok: true, why: ['សុវត្ថិភាពបុគ្គលិក និងភ្ញៀវមកមុន។', 'The safety of staff and guests comes first.'] },
        { t: ['ស្រែកតបវិញ', 'Shout back'], why: ['ធ្វើឱ្យស្ថានការណ៍កាន់តែធ្ងន់។', 'It makes things worse.'] },
        { t: ['ដោះស្រាយតែម្នាក់ឯង', 'Handle it alone'], why: ['គ្រោះថ្នាក់ ហើយគ្មានសាក្សី។', 'It is dangerous and there is no witness.'] }] },
    ],
    reflect: ['សរសេរកំណត់ត្រាបណ្តឹងខ្លី៖ បញ្ហា អ្វីដែលបានធ្វើ និងលទ្ធផល។', 'Write a short complaint record: problem, action and result.'],
  },
  'TUM-L08': {
    kind: 'model',
    about: ['គំរូសាមញ្ញសម្រាប់ពិភាក្សាគោលនយោបាយ។ វាសន្មតថាអ្នកទេសចរកើនស្មើៗគ្នាក្នុងមួយឆ្នាំ ហើយការកាត់បន្ថយមានប្រសិទ្ធភាពស្មើគ្នាចំពោះទឹក និងសំរាម។', 'A simple model for discussing policy. It assumes steady yearly growth and that savings work equally on water and waste.'],
    inputs: [
      { id: 'visitors', l: ['អ្នកទេសចរក្នុងមួយថ្ងៃ', 'Visitors per day'], value: 800, min: 0, max: 5000, step: 50 }, { id: 'grow', l: ['កំណើនក្នុងមួយឆ្នាំ', 'Growth per year'], unit: '%', value: 10, min: -10, max: 40 },
      { id: 'capacity', l: ['ចំណុះទីកន្លែង', 'Site capacity'], value: 1200, min: 100, max: 5000, step: 50 }, { id: 'limit', l: ['គោលនយោបាយ', 'Policy'], value: 'none', options: [['none', ['គ្មានកំណត់', 'No limit']], ['cap', ['កំណត់ត្រឹមចំណុះ', 'Limit to capacity']]] },
      { id: 'waste', l: ['សំរាមក្នុងម្នាក់', 'Waste per visitor'], unit: 'kg', value: 0.6, min: 0, max: 3, step: 0.1 }, { id: 'water', l: ['ទឹកក្នុងម្នាក់', 'Water per visitor'], unit: 'L', value: 40, min: 0, max: 300, step: 5 },
      { id: 'save', l: ['កាត់បន្ថយដោយការអប់រំ និងប្រើឡើងវិញ', 'Saved by education and reuse'], unit: '%', value: 0, min: 0, max: 80, step: 5 },
    ],
    run: v => {
      const years = Array.from({ length: 11 }, (_, i) => i)
      const people = years.map(year => { const n = v.visitors * (1 + v.grow / 100) ** year; return Math.round(v.limit === 'cap' ? Math.min(n, v.capacity) : n) })
      const over = people.findIndex(n => n > v.capacity), last = people[10], left = 1 - v.save / 100
      return {
        rows: [
          { l: ['អ្នកទេសចរក្នុងមួយថ្ងៃ ក្រោយ 10 ឆ្នាំ', 'Visitors per day after 10 years'], v: last.toLocaleString('en-US') },
          { l: ['លើសចំណុះនៅឆ្នាំទី', 'Over capacity in year'], v: over < 0 ? '—' : over, tone: over < 0 ? 'ok' : 'bad' },
          { l: ['សំរាមក្នុងមួយថ្ងៃ ក្រោយ 10 ឆ្នាំ', 'Waste per day after 10 years'], v: `${round(last * v.waste * left)} kg` },
          { l: ['ទឹកក្នុងមួយថ្ងៃ ក្រោយ 10 ឆ្នាំ', 'Water per day after 10 years'], v: `${round(last * v.water * left / 1000)} m³` },
        ],
        chart: { x: years, xl: ['ឆ្នាំ', 'Year'], yl: ['អ្នកទេសចរ/ថ្ងៃ', 'Visitors/day'], lines: [{ l: ['អ្នកទេសចរ', 'Visitors'], y: people }, { l: ['ចំណុះ', 'Capacity'], y: years.map(() => v.capacity) }] },
      }
    },
  },
}
