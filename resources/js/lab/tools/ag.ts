import { money, num, round, sum, type L, type Tool } from './types'

const CROPS: Record<string, { base: number; heat: number; water: number }> = {
  rice: { base: 10, heat: 2000, water: 45 },
  maize: { base: 8, heat: 1700, water: 32 },
  cassava: { base: 13, heat: 3400, water: 25 },
}
const MONTHS: L[] = [['មករា', 'Jan'], ['កុម្ភៈ', 'Feb'], ['មីនា', 'Mar'], ['មេសា', 'Apr'], ['ឧសភា', 'May'], ['មិថុនា', 'Jun'], ['កក្កដា', 'Jul'], ['សីហា', 'Aug'], ['កញ្ញា', 'Sep'], ['តុលា', 'Oct'], ['វិច្ឆិកា', 'Nov'], ['ធ្នូ', 'Dec']]
const RAIN = [8, 10, 35, 75, 140, 145, 155, 165, 240, 230, 105, 20]
const HEAT = [26, 28, 29, 30, 30, 29, 29, 29, 28, 28, 27, 26]

export const ag: Record<string, Tool> = {
  'AG-L01': {
    kind: 'model',
    about: ['គំរូសម្រាប់រៀន៖ ដំណាំលូតលាស់តាមកម្តៅសន្សំ (growing degree days) ហើយថយល្បឿនពេលខ្វះទឹក ឬពន្លឺ។ លទ្ធផលមិនមែនជាការព្យាករណ៍សម្រាប់ស្រែពិតទេ។', 'A teaching model: a crop grows with collected heat (growing degree days) and slows down when water or light is short. It is not a forecast for a real field.'],
    inputs: [
      { id: 'crop', l: ['ដំណាំ', 'Crop'], value: 'rice', options: [['rice', ['ស្រូវ', 'Rice']], ['maize', ['ពោត', 'Maize']], ['cassava', ['ដំឡូងមី', 'Cassava']]] },
      { id: 'temp', l: ['សីតុណ្ហភាពមធ្យម', 'Average temperature'], unit: '°C', value: 28, min: 10, max: 42 },
      { id: 'rain', l: ['ភ្លៀងក្នុងមួយសប្តាហ៍', 'Rain per week'], unit: 'mm', value: 25, min: 0, max: 120 },
      { id: 'water', l: ['ស្រោចស្រពក្នុងមួយសប្តាហ៍', 'Irrigation per week'], unit: 'mm', value: 10, min: 0, max: 80 },
      { id: 'sun', l: ['ពន្លឺថ្ងៃក្នុងមួយថ្ងៃ', 'Sunshine per day'], unit: 'h', value: 7, min: 2, max: 12, step: 0.5 },
    ],
    run: v => {
      const crop = CROPS[v.crop]
      // Above 35 °C more heat no longer helps; above 40 °C growth stops.
      const daily = v.temp >= 40 ? 0 : Math.max(0, Math.min(v.temp, 35) - crop.base)
      const water = Math.min(1, (v.rain + v.water) / crop.water), light = Math.min(1, v.sun / 8)
      const weeks = Array.from({ length: 31 }, (_, week) => week)
      const stage = (week: number) => Math.min(1, daily * 7 * week / crop.heat)
      // An S-shaped curve: slow start, fast middle, slow end.
      const growth = weeks.map(week => { const s = stage(week); return round(100 * water * light * s * s * (3 - 2 * s)) })
      const days = daily ? Math.ceil(crop.heat / daily) : 0
      return {
        rows: [
          { l: ['ថ្ងៃដល់ទុំ', 'Days to maturity'], v: days || '—' },
          { l: ['ការលូតលាស់ធៀបនឹងល្អបំផុត', 'Growth compared with the best'], v: `${round(water * light * (daily ? 100 : 0))}%` },
          { l: ['ទឹកដែលបាន', 'Water supplied'], v: `${round(water * 100)}%`, tone: water < 0.8 ? 'bad' : 'ok' },
          { l: ['ពន្លឺដែលបាន', 'Light supplied'], v: `${round(light * 100)}%`, tone: light < 0.8 ? 'bad' : 'ok' },
        ],
        chart: { x: weeks, xl: ['សប្តាហ៍', 'Week'], yl: ['ការលូតលាស់ %', 'Growth %'], lines: [{ l: ['ការលូតលាស់', 'Growth'], y: growth }] },
      }
    },
  },
  'AG-L02': {
    kind: 'sheet',
    brief: ['បញ្ចូលតម្លៃដែលវាស់បាន ហើយប្រៀបធៀបជាមួយកម្រិតយោងដែលគ្រូផ្តល់។ លេខខាងក្រោមជាទិន្នន័យគំរូ។', 'Enter your readings and compare them with the reference range your teacher gives. The numbers below are sample data.'],
    fields: [
      { id: 'sample', l: ['លេខសំណាក', 'Sample ID'], value: 'SOIL-DEMO-01' },
      { id: 'texture', l: ['វាយនភាពដី', 'Soil texture'], value: 'loam', options: [['sand', ['ដីខ្សាច់', 'Sand']], ['loam', ['ដីល្បាយ', 'Loam']], ['clay', ['ដីឥដ្ឋ', 'Clay']]] },
    ],
    tables: [{ id: 'reading', l: ['តម្លៃវាស់', 'Readings'], cols: [{ id: 'name', l: ['អ្វីដែលវាស់', 'Measured'] }, { id: 'value', l: ['តម្លៃ', 'Value'], type: 'number' }, { id: 'unit', l: ['ឯកតា', 'Unit'] }, { id: 'low', l: ['យោងទាប', 'Reference low'], type: 'number' }, { id: 'high', l: ['យោងខ្ពស់', 'Reference high'], type: 'number' }], rows: [
      { name: 'pH', value: 5.2, unit: 'pH', low: 5.5, high: 6.5 }, { name: 'Moisture', value: 28, unit: '%', low: 20, high: 40 }, { name: 'N', value: 14, unit: 'mg/kg', low: 20, high: 40 }, { name: 'P', value: 18, unit: 'mg/kg', low: 15, high: 30 }, { name: 'K', value: 160, unit: 'mg/kg', low: 80, high: 150 },
    ] }],
    total: s => ({
      rows: s.t.reading.map((row: any) => {
        const value = num(row.value), low = num(row.low), high = num(row.high)
        const state: L = low > high ? ['កម្រិតយោងខុស', 'Reference range is reversed'] : value < low ? ['ទាបជាងយោង', 'Below the reference'] : value > high ? ['ខ្ពស់ជាងយោង', 'Above the reference'] : ['ក្នុងកម្រិត', 'Within range']
        return { l: [`${row.name}: ${state[0]}`, `${row.name}: ${state[1]}`], v: `${row.value} ${row.unit}`, tone: value >= low && value <= high ? 'ok' : 'bad' }
      }),
      note: ['កម្រិតយោងប្រែតាមដំណាំ និងវិធីវិភាគ។ សូមប្រើតម្លៃរបស់គ្រូ ឬមន្ទីរពិសោធន៍។', 'Reference ranges depend on the crop and the test method. Use the ones from your teacher or laboratory.'],
    }),
  },
  'AG-L03': {
    kind: 'model',
    about: ['តុល្យភាពទឹករាល់ថ្ងៃរយៈពេល 30 ថ្ងៃ៖ ទឹកថ្ងៃនេះ = ទឹកម្សិលមិញ + ភ្លៀង + ស្រោច − ទឹកដំណាំប្រើ។ ទឹកលើសចំណុះដីហូរចេញ។', 'A daily water balance over 30 days: today = yesterday + rain + irrigation − crop use. Water above the soil capacity runs off.'],
    inputs: [
      { id: 'area', l: ['ផ្ទៃដី', 'Plot area'], unit: 'm²', value: 1000, min: 10, step: 10 },
      { id: 'capacity', l: ['ដីអាចរក្សាទឹក', 'Soil can hold'], unit: 'mm', value: 80, min: 20, max: 200 },
      { id: 'limit', l: ['កម្រិតទាបបំផុត', 'Lower limit'], unit: 'mm', value: 40, min: 0, max: 150 },
      { id: 'use', l: ['ដំណាំប្រើក្នុងមួយថ្ងៃ', 'Crop use per day'], unit: 'mm', value: 5, min: 1, max: 12, step: 0.5 },
      { id: 'rain', l: ['ភ្លៀងរៀងរាល់ 7 ថ្ងៃ', 'Rain every 7 days'], unit: 'mm', value: 12, min: 0, max: 100 },
      { id: 'dose', l: ['ស្រោចម្តង', 'Water per irrigation'], unit: 'mm', value: 20, min: 0, max: 80 },
      { id: 'every', l: ['ស្រោចរៀងរាល់', 'Irrigate every'], unit: 'd', value: 5, min: 1, max: 15 },
    ],
    run: v => {
      let water = v.capacity, dry = 0, lost = 0, used = 0
      const line = [water]
      for (let day = 1; day <= 30; day++) {
        const dose = day % Math.round(v.every) === 0 ? v.dose : 0
        used += dose
        water += (day % 7 === 0 ? v.rain : 0) + dose - v.use
        if (water > v.capacity) { lost += water - v.capacity; water = v.capacity }
        water = Math.max(0, water)
        if (water < v.limit) dry++
        line.push(round(water))
      }
      // 1 mm of water on 1 m² is 1 litre.
      return {
        rows: [
          { l: ['ទឹកស្រោចសរុប', 'Irrigation used'], v: `${round(used * v.area / 1000)} m³` },
          { l: ['ថ្ងៃដែលខ្វះទឹក', 'Days below the limit'], v: dry, tone: dry ? 'bad' : 'ok' },
          { l: ['ទឹកហូរចេញ', 'Water lost'], v: `${round(lost * v.area / 1000)} m³`, tone: lost ? 'bad' : 'ok' },
        ],
        chart: { x: line.map((_, i) => i), xl: ['ថ្ងៃ', 'Day'], yl: ['ទឹកក្នុងដី mm', 'Soil water mm'], lines: [{ l: ['ទឹកក្នុងដី', 'Soil water'], y: line }, { l: ['កម្រិតទាបបំផុត', 'Lower limit'], y: line.map(() => v.limit) }] },
      }
    },
  },
  'AG-L04': {
    kind: 'quiz',
    items: [
      { q: ['ស្រូវមានស្លឹកចាស់ខាងក្រោមលឿងពីចុងស្លឹកចូលមក ដើមទាប ហើយស្លឹកថ្មីនៅបៃតង។ តើសង្ស័យអ្វីមុនគេ?', 'Rice: the older, lower leaves turn yellow from the tip, plants are short, new leaves stay green. What do you suspect first?'], a: [
        { t: ['ខ្វះអាសូត (N)', 'Lack of nitrogen (N)'], ok: true, why: ['អាសូតផ្លាស់ទីពីស្លឹកចាស់ទៅស្លឹកថ្មី ដូច្នេះស្លឹកចាស់លឿងមុន។', 'Nitrogen moves from old leaves to new ones, so the old leaves turn yellow first.'] },
        { t: ['ខ្វះជាតិដែក (Fe)', 'Lack of iron (Fe)'], why: ['ខ្វះដែកធ្វើឱ្យស្លឹកថ្មីលឿងមុន មិនមែនស្លឹកចាស់ទេ។', 'With too little iron the new leaves turn yellow first, not the old ones.'] },
        { t: ['ជំងឺប្លាស់', 'Rice blast'], why: ['ប្លាស់បង្កើតស្នាមមានរាង មិនមែនលឿងស្មើពីចុងស្លឹកទេ។', 'Blast makes spots with a clear shape, not an even yellowing from the tip.'] }] },
      { q: ['ស្លឹកស្រូវមានស្នាមរាងត្រល់ ចុងស្រួចទាំងសងខាង កណ្តាលប្រផេះ គែមត្នោត។', 'Rice leaves have spindle-shaped spots, pointed at both ends, grey in the middle with a brown edge.'], a: [
        { t: ['ជំងឺប្លាស់ (ផ្សិត)', 'Rice blast (a fungus)'], ok: true, why: ['ស្នាមរាងត្រល់កណ្តាលប្រផេះ គឺជាសញ្ញាសំខាន់នៃជំងឺប្លាស់។', 'Spindle-shaped spots with a grey centre are the typical sign of blast.'] },
        { t: ['ខ្វះប៉ូតាស្យូម', 'Lack of potassium'], why: ['ខ្វះប៉ូតាស្យូមធ្វើឱ្យគែម និងចុងស្លឹកចាស់ខ្លោច។', 'Too little potassium burns the edges and tips of old leaves.'] },
        { t: ['ខ្វះទឹក', 'Drought'], why: ['ខ្វះទឹកធ្វើឱ្យស្លឹករមូរ និងស្ងួត មិនមានស្នាមរាងត្រល់ទេ។', 'Drought makes leaves roll and dry; it does not make spindle-shaped spots.'] }] },
      { q: ['ក្នុងស្រែមានកន្លែងស្វិតស្ងួតជារង្វង់ ហើយឃើញសត្វល្អិតតូចពណ៌ត្នោតច្រើននៅគល់ដើម។', 'The field has round patches of dried plants, and many small brown insects sit at the base of the stems.'], a: [
        { t: ['មមាចត្នោត', 'Brown planthopper'], ok: true, why: ['មមាចត្នោតជញ្ជក់រុក្ខរសនៅគល់ដើម បង្កជាការខ្លោចជារង្វង់ (hopperburn)។', 'Brown planthoppers suck sap at the stem base and cause round dried patches (hopperburn).'] },
        { t: ['ដង្កូវស៊ីស្លឹក', 'Leaf-eating caterpillars'], why: ['ដង្កូវបន្សល់រន្ធ ឬគែមស្លឹកដាច់ ហើយនៅលើស្លឹក។', 'Caterpillars leave holes or eaten edges and sit on the leaves.'] },
        { t: ['ជីច្រើនពេក', 'Too much fertiliser'], why: ['ជីច្រើនពេកអាចធ្វើឱ្យខ្លោច តែមិនពន្យល់សត្វល្អិតនៅគល់ដើមទេ។', 'Too much fertiliser can burn plants, but does not explain the insects.'] }] },
      { q: ['អ្នកសង្ស័យជំងឺមួយ តែសញ្ញាមិនច្បាស់។ តើគួរធ្វើអ្វីបន្ទាប់?', 'You suspect a disease but the signs are not clear. What is the best next step?'], a: [
        { t: ['ថតរូប កត់ត្រា យកសំណាក ហើយសួរអ្នកជំនាញ', 'Take photos, write notes, collect a sample and ask a specialist'], ok: true, why: ['ការបញ្ជាក់មុនជួយចៀសវាងការប្រើថ្នាំខុស។', 'Confirming first avoids the wrong treatment.'] },
        { t: ['បាញ់ថ្នាំគ្រប់ប្រភេទភ្លាម', 'Spray several pesticides at once'], why: ['វាខ្ជះខ្ជាយ គ្រោះថ្នាក់ និងសម្លាប់សត្វល្អិតមានប្រយោជន៍។', 'It wastes money, is dangerous and kills helpful insects.'] },
        { t: ['ដកដំណាំទាំងអស់ចោល', 'Pull out the whole crop'], why: ['ខាតបង់ធំ មុនពេលដឹងមូលហេតុ។', 'A large loss before the cause is known.'] }] },
    ],
    reflect: ['សរសេរសញ្ញាដែលអ្នកធ្លាប់សង្កេតឃើញលើដំណាំពិត និងមូលហេតុដែលអាចមាន។', 'Describe signs you have seen on a real plant and what could have caused them.'],
  },
  'AG-L05': {
    kind: 'sheet',
    fields: [
      { id: 'area', l: ['ផ្ទៃដី (ហិកតា)', 'Area (hectares)'], type: 'number', value: 1.5, min: 0 },
      { id: 'yield', l: ['ទិន្នផលរំពឹង (គីឡូក្រាម/ហិកតា)', 'Expected yield (kg/ha)'], type: 'number', value: 3000, min: 0 },
      { id: 'price', l: ['តម្លៃលក់ ($/គីឡូក្រាម)', 'Selling price ($/kg)'], type: 'number', value: 0.28, min: 0 },
    ],
    tables: [{ id: 'cost', l: ['ចំណាយ (លេខគំរូ)', 'Costs (sample figures)'], cols: [{ id: 'name', l: ['មុខចំណាយ', 'Item'] }, { id: 'qty', l: ['បរិមាណ', 'Quantity'], type: 'number' }, { id: 'unit', l: ['តម្លៃឯកតា $', 'Unit cost $'], type: 'number' }], rows: [
      { name: 'គ្រាប់ពូជ / Seed (kg)', qty: 150, unit: 0.6 }, { name: 'ជី / Fertiliser (bag)', qty: 6, unit: 32 }, { name: 'ភ្ជួរ / Ploughing (ha)', qty: 1.5, unit: 70 }, { name: 'កម្លាំងពលកម្ម / Labour (hour)', qty: 90, unit: 1.5 },
    ] }],
    total: s => {
      const cost = sum(s.t.cost, row => num(row.qty) * num(row.unit)), kg = num(s.f.area) * num(s.f.yield), sales = kg * num(s.f.price)
      return { rows: [
        { l: ['ចំណាយសរុប', 'Total cost'], v: money(cost) },
        { l: ['ចំណាយក្នុង 1 ហិកតា', 'Cost per hectare'], v: num(s.f.area) ? money(cost / num(s.f.area)) : '—' },
        { l: ['ចំណូល', 'Sales'], v: money(sales) },
        { l: ['ចំណូលដកចំណាយ', 'Sales minus cost'], v: money(sales - cost), tone: sales >= cost ? 'ok' : 'bad' },
        { l: ['តម្លៃលក់ដើម្បីរួចដើម', 'Break-even price'], v: kg ? `$${(cost / kg).toFixed(3)}/kg` : '—' },
      ] }
    },
  },
  'AG-L06': {
    kind: 'sheet',
    brief: ['ទិន្នន័យអាកាសធាតុខាងក្រោមជាឧទាហរណ៍សម្រាប់រៀន។ អ្នកអាចដាក់ទិន្នន័យដែលគ្រូផ្តល់ជំនួស។', 'The weather figures below are an example for practice. Replace them with the data from your teacher.'],
    fields: [
      { id: 'start', l: ['ខែចាប់ផ្តើមដាំ', 'Planting month'], value: '4', options: MONTHS.map((name, i) => [String(i), name]) },
      { id: 'length', l: ['រយៈពេលដាំ (ខែ)', 'Growing time (months)'], type: 'number', value: 4, min: 1 },
      { id: 'need', l: ['ទឹកដែលដំណាំត្រូវការ (mm)', 'Water the crop needs (mm)'], type: 'number', value: 700, min: 0 },
      { id: 'why', l: ['ហេតុអ្វីជ្រើសខែនេះ?', 'Why did you choose this month?'], type: 'area' },
    ],
    tables: [{ id: 'weather', l: ['អាកាសធាតុប្រចាំខែ', 'Monthly weather'], cols: [{ id: 'month', l: ['ខែ', 'Month'] }, { id: 'rain', l: ['ភ្លៀង mm', 'Rain mm'], type: 'number' }, { id: 'temp', l: ['សីតុណ្ហភាព °C', 'Temperature °C'], type: 'number', min: -20 }], rows: MONTHS.map((name, i) => ({ month: `${name[0]} / ${name[1]}`, rain: RAIN[i], temp: HEAT[i] })) }],
    total: s => {
      const list = s.t.weather, months = Math.min(12, Math.max(1, Math.round(num(s.f.length))))
      if (!list.length) return { rows: [] }
      const season = Array.from({ length: months }, (_, i) => list[(num(s.f.start) + i) % list.length])
      const rain = sum(season, row => num(row.rain)), wettest = [...list].sort((a, b) => num(b.rain) - num(a.rain))[0], gap = rain - num(s.f.need)
      return {
        rows: [
          { l: ['ភ្លៀងក្នុងរដូវដាំ', 'Rain in the season'], v: `${round(rain)} mm` },
          { l: gap >= 0 ? ['ភ្លៀងលើសតម្រូវការ', 'More rain than needed'] : ['ត្រូវស្រោចបន្ថែម', 'Irrigation needed'], v: `${round(Math.abs(gap))} mm`, tone: gap >= 0 ? 'ok' : 'bad' },
          { l: ['សីតុណ្ហភាពមធ្យម', 'Average temperature'], v: `${round(sum(season, row => num(row.temp)) / months)} °C` },
          { l: ['ខែភ្លៀងច្រើនជាងគេ', 'Wettest month'], v: wettest.month },
        ],
        chart: { x: list.map((_: unknown, i: number) => i + 1), xl: ['ខែ', 'Month'], yl: ['ភ្លៀង mm', 'Rain mm'], lines: [{ l: ['ភ្លៀង', 'Rain'], y: list.map((row: any) => num(row.rain)) }] },
      }
    },
  },
  'AG-L07': {
    kind: 'sheet',
    brief: ['ពេលសម្ងួត ទឹកហួតចេញ តែសម្ភារៈស្ងួតនៅដដែល៖ ទម្ងន់ក្រោយ = ទម្ងន់មុន × (100 − សំណើមមុន) ÷ (100 − សំណើមក្រោយ)។', 'Drying removes water but the dry matter stays: weight after = weight before × (100 − moisture before) ÷ (100 − moisture after).'],
    tables: [{ id: 'lot', l: ['ឡូត៍ផលិតផល (ទិន្នន័យគំរូ)', 'Lots (sample data)'], cols: [{ id: 'name', l: ['លេខឡូត៍', 'Lot ID'] }, { id: 'date', l: ['ថ្ងៃទទួល', 'Received'], type: 'date' }, { id: 'kg', l: ['ទម្ងន់ kg', 'Weight kg'], type: 'number' }, { id: 'wet', l: ['សំណើមមុន %', 'Moisture before %'], type: 'number' }, { id: 'dry', l: ['សំណើមក្រោយ %', 'Moisture after %'], type: 'number' }, { id: 'loss', l: ['ខាតបង់ក្នុងឃ្លាំង %', 'Storage loss %'], type: 'number' }], rows: [
      { name: 'LOT-DEMO-1', date: '2026-11-20', kg: 1000, wet: 24, dry: 14, loss: 3 }, { name: 'LOT-DEMO-2', date: '2026-11-24', kg: 750, wet: 22, dry: 14, loss: 6 },
    ] }],
    total: s => {
      const after = (row: any) => { const wet = Math.min(99, num(row.wet)), dry = Math.min(wet, num(row.dry)); return num(row.kg) * (100 - wet) / (100 - dry) }
      const left = (row: any) => after(row) * (1 - Math.min(100, num(row.loss)) / 100)
      const start = sum(s.t.lot, row => num(row.kg)), dried = sum(s.t.lot, after), stock = sum(s.t.lot, left)
      return { rows: [
        ...s.t.lot.map((row: any) => ({ l: [`${row.name}៖ នៅសល់`, `${row.name}: in stock`] as L, v: `${round(left(row))} kg` })),
        { l: ['ទទួលសរុប', 'Received'], v: `${round(start)} kg` },
        { l: ['ទឹកហួតចេញ', 'Water removed'], v: `${round(start - dried)} kg` },
        { l: ['ខាតបង់ក្នុងឃ្លាំង', 'Lost in storage'], v: `${round(dried - stock)} kg`, tone: dried - stock > dried * 0.05 ? 'bad' : 'ok' },
        { l: ['នៅសល់ក្នុងស្តុក', 'Left in stock'], v: `${round(stock)} kg` },
      ] }
    },
  },
  'AG-L08': {
    kind: 'quiz',
    items: [
      { q: ['មិត្តរួមការងារកំពុងលាយថ្នាំកសិកម្មដោយដៃទទេ។ តើអ្នកធ្វើអ្វី?', 'A co-worker is mixing pesticide with bare hands. What do you do?'], a: [
        { t: ['ឱ្យឈប់ លាងដៃ ហើយពាក់ស្រោមដៃ និងឧបករណ៍តាមស្លាកថ្នាំ', 'Ask them to stop, wash, and wear gloves and the gear named on the label'], ok: true, why: ['ថ្នាំអាចជ្រាបតាមស្បែក។ ស្លាកប្រាប់ឧបករណ៍ការពារដែលត្រូវការ។', 'Pesticide can pass through the skin. The label says which protection is needed.'] },
        { t: ['ប្រាប់ឱ្យធ្វើលឿនៗ', 'Tell them to finish quickly'], why: ['ការធ្វើលឿនមិនការពារស្បែកទេ។', 'Working fast does not protect the skin.'] },
        { t: ['មិនអើពើ ព្រោះគេមានបទពិសោធន៍', 'Ignore it, they have experience'], why: ['បទពិសោធន៍មិនបន្ថយជាតិពុលទេ។', 'Experience does not make the product less toxic.'] }] },
      { q: ['ត្រាក់ទ័រគាំង ហើយម៉ាស៊ីននៅរត់។ ស្មៅជាប់នឹងដងបង្វិល (PTO)។', 'Grass is caught in the turning shaft (PTO) of a running tractor.'], a: [
        { t: ['បិទម៉ាស៊ីន ដកសោ រង់ចាំឈប់វិល រួចទើបដោះ', 'Switch off, take the key, wait until it stops, then clear it'], ok: true, why: ['ដងបង្វិលអាចទាញខោអាវ ឬដៃក្នុងមួយវិនាទី។', 'The shaft can pull in clothes or a hand within a second.'] },
        { t: ['ទាញស្មៅចេញដោយប្រើដំបង', 'Pull the grass out with a stick'], why: ['ដំបងអាចត្រូវទាញចូលជាមួយដៃ។', 'The stick can be pulled in together with your hand.'] },
        { t: ['បន្ថយល្បឿនហើយដោះ', 'Slow down and clear it'], why: ['សូម្បីវិលយឺតក៏នៅមានកម្លាំងខ្លាំង។', 'Even at low speed it is very strong.'] }] },
      { q: ['ថ្ងៃក្តៅខ្លាំង កម្មករម្នាក់វិលមុខ បែកញើស និងចង់ក្អួត។', 'On a very hot day a worker is dizzy, sweating heavily and feels sick.'], a: [
        { t: ['នាំទៅម្លប់ ធ្វើឱ្យត្រជាក់ ឱ្យផឹកទឹក ហើយតាមដាន។ ហៅជំនួយបើមិនធូរ ឬវង្វេង', 'Move to shade, cool down, give water and watch. Call for help if it does not improve or they are confused'], ok: true, why: ['ទាំងនេះជាសញ្ញាអស់កម្លាំងដោយកម្តៅ ដែលអាចក្លាយជាគ្រោះថ្នាក់ដល់ជីវិត។', 'These are signs of heat exhaustion, which can become life-threatening.'] },
        { t: ['ឱ្យបន្តធ្វើការយឺតៗ', 'Let them go on slowly'], why: ['ការនៅក្រោមកម្តៅធ្វើឱ្យស្ថានភាពកាន់តែធ្ងន់។', 'Staying in the heat makes it worse.'] },
        { t: ['ឱ្យគេដើរទៅផ្ទះម្នាក់ឯង', 'Send them home alone'], why: ['គេអាចដួលតាមផ្លូវ។', 'They could collapse on the way.'] }] },
      { q: ['ដបថ្នាំកសិកម្មអស់ហើយ។', 'A pesticide bottle is empty.'], a: [
        { t: ['លាងបីដង ចោះធ្លុះ ហើយទុកចោលតាមការណែនាំលើស្លាក', 'Rinse three times, puncture it and dispose of it as the label says'], ok: true, why: ['ការលាងបីដង និងចោះធ្លុះ ការពារកុំឱ្យគេយកទៅប្រើដាក់អាហារ ឬទឹក។', 'Triple rinsing and puncturing stop it from being reused for food or water.'] },
        { t: ['ប្រើដាក់ទឹកផឹក', 'Use it for drinking water'], why: ['ជាតិពុលនៅសល់ទោះជាលាងហើយក៏ដោយ។', 'Poison remains even after washing.'] },
        { t: ['បោះចូលប្រឡាយ', 'Throw it in the canal'], why: ['វាបំពុលទឹក និងសម្លាប់ត្រី។', 'It pollutes water and kills fish.'] }] },
    ],
    reflect: ['តើហានិភ័យមួយណាមាននៅកសិដ្ឋានដែលអ្នកស្គាល់? អ្នកនឹងបន្ថយវាដោយរបៀបណា?', 'Which hazard exists on a farm you know? How would you reduce it?'],
  },
}
