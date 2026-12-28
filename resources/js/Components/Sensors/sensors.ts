import { KHMER_MONTHS } from '@/composables/cambodiaTime'
import { isKm, t } from '@/Components/Student/Lab/work'

export interface Device {
  id: number; name: string; place: string | null; minutes: number; low: number | null; online: boolean; in_setup: boolean; soil_set: boolean
  soil: number | null; temperature: number | null; humidity: number | null; at: string | null
}
/** What its own teacher sees as well. */
export interface OwnDevice extends Device { raw: number | null; new_dry: number | null; new_wet: number | null; seen: boolean; fresh: boolean }
export interface Point { at: number; soil: number | null; temperature: number | null; humidity: number | null; total: number }

export type Measure = 'soil' | 'temperature' | 'humidity'
export const MEASURES: { key: Measure; km: string; en: string; unit: string; glyph: string }[] = [
  { key: 'soil', km: 'សំណើមដី', en: 'Soil moisture', unit: '%', glyph: 'soil' },
  { key: 'temperature', km: 'សីតុណ្ហភាព', en: 'Temperature', unit: '°C', glyph: 'weather' },
  { key: 'humidity', km: 'សំណើមខ្យល់', en: 'Air humidity', unit: '%', glyph: 'water' },
]
export const PERIODS = [{ days: 1, km: '24 ម៉ោង', en: '24 hours' }, { days: 7, km: '7 ថ្ងៃ', en: '7 days' }, { days: 30, km: '30 ថ្ងៃ', en: '30 days' }]

export const num = (value: number | null) => (value === null ? '—' : String(Math.round(value * 10) / 10))
export const withUnit = (value: number | null, unit: string) => (value === null ? '—' : `${num(value)}${unit === '%' ? '' : ' '}${unit}`)

// Always the time of the field, wherever the reader is.
const zone = 'Asia/Phnom_Penh'
export const clock = (at: number) => new Intl.DateTimeFormat('en-GB', { timeZone: zone, hour: '2-digit', minute: '2-digit' }).format(at * 1000)
// Chrome has no Khmer dates of its own.
export const dayName = (at: number) => { const day = new Date((at + 25200) * 1000); return isKm() ? `${day.getUTCDate()} ${KHMER_MONTHS[day.getUTCMonth()]}` : new Intl.DateTimeFormat('en-GB', { timeZone: 'UTC', day: 'numeric', month: 'short' }).format(day) }
export const dayStart = (at: number) => Math.floor((at + 25200) / 86400) * 86400 - 25200

export const ago = (iso: string | null, now: number) => {
  if (!iso) return t('មិនទាន់មានទិន្នន័យ', 'No readings yet')
  const seconds = Math.max(0, Math.round((now - Date.parse(iso)) / 1000))
  if (seconds < 60) return t('អម្បាញ់មិញ', 'just now')
  const [n, km, en] = seconds < 3600 ? [Math.floor(seconds / 60), 'នាទី', 'min'] : seconds < 86400 ? [Math.floor(seconds / 3600), 'ម៉ោង', 'h'] : [Math.floor(seconds / 86400), 'ថ្ងៃ', 'd']
  return t(`${n} ${km}មុន`, `${n} ${en} ago`)
}

// ── A week of a field, kept inside a student's lab work ──
interface Range { min: number; avg: number; max: number }
export interface FieldData {
  id: number; name: string; place: string | null; from: number; to: number; count: number
  ranges: Record<Measure, Range | null>
  days: ({ at: number } & Record<Measure, number | null>)[]
}
const average = (points: Point[], key: Measure) => {
  const rows = points.filter(row => row[key] !== null)
  const total = rows.reduce((sum, row) => sum + row.total, 0)
  return total ? Math.round(rows.reduce((sum, row) => sum + row[key]! * row.total, 0) / total * 10) / 10 : null
}
const each = <T>(make: (key: Measure) => T) => ({ soil: make('soil'), temperature: make('temperature'), humidity: make('humidity') })
export const fieldData = (device: Device, points: Point[]): FieldData => ({
  id: device.id, name: device.name, place: device.place, from: points[0].at, to: points[points.length - 1].at, count: points.reduce((sum, row) => sum + row.total, 0),
  ranges: each(key => {
    const values = points.flatMap(row => (row[key] === null ? [] : [row[key]!]))
    return values.length ? { min: Math.min(...values), avg: average(points, key)!, max: Math.max(...values) } : null
  }),
  days: [...new Set(points.map(row => dayStart(row.at)))].map(at => ({ at, ...each(key => average(points.filter(row => dayStart(row.at) === at), key)) })),
})
export const fieldReport = (data: FieldData) => [
  `${t('ទិន្នន័យពីសេនស័រ', 'Sensor readings')}: ${data.name}${data.place ? ` (${data.place})` : ''}`,
  `${dayName(data.from)} – ${dayName(data.to)} · ${t(`${data.count} ការវាស់`, `${data.count} readings`)}`,
  ...MEASURES.map(row => { const range = data.ranges[row.key]; return `${t(row.km, row.en)}: ${range ? `${t('ទាបបំផុត', 'lowest')} ${withUnit(range.min, row.unit)}, ${t('មធ្យម', 'average')} ${withUnit(range.avg, row.unit)}, ${t('ខ្ពស់បំផុត', 'highest')} ${withUnit(range.max, row.unit)}` : '—'}` }),
  ...data.days.map(day => `${dayName(day.at)}: ${MEASURES.map(row => `${t(row.km, row.en)} ${withUnit(day[row.key], row.unit)}`).join(', ')}`),
].join('\n')
