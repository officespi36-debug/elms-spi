import { i18n } from '@/Services/i18n'
import { toInputParts } from '@/composables/cambodiaTime'

// Calendar dates are plain "2026-12-28" strings in Cambodia time, so the browser's own timezone never moves them.
const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
const EN_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
const KM_DAYS = ['ច័ន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហស្បតិ៍', 'សុក្រ', 'សៅរ៍', 'អាទិត្យ']
const EN_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']

const km = () => i18n.locale.value === 'km'
export const t = (kh: string, en: string) => (km() ? kh : en)
const utc = (date: string) => { const [y, m, d] = date.split('-').map(Number); return new Date(Date.UTC(y, m - 1, d)) }
const text = (value: Date) => value.toISOString().slice(0, 10)

export const nowParts = () => toInputParts(Date.now())
export const isDate = (value: string | null): value is string => !!value && /^\d{4}-\d{2}-\d{2}$/.test(value) && !Number.isNaN(utc(value).getTime())
export const addDays = (date: string, days: number) => { const d = utc(date); d.setUTCDate(d.getUTCDate() + days); return text(d) }
/** The same day of another month, or that month's last day. */
export const addMonths = (date: string, months: number) => {
  const [y, m, d] = date.split('-').map(Number)
  const last = new Date(Date.UTC(y, m + months, 0)).getUTCDate()
  return text(new Date(Date.UTC(y, m - 1 + months, Math.min(d, last))))
}
export const daysBetween = (from: string, to: string) => Math.round((utc(to).getTime() - utc(from).getTime()) / 86_400_000)
/** 0 is Monday. */
export const weekday = (date: string) => (utc(date).getUTCDay() + 6) % 7
export const monday = (date: string) => addDays(date, -weekday(date))
export const week = (date: string) => Array.from({ length: 7 }, (_, i) => addDays(monday(date), i))
/** The full weeks a month touches. */
export const monthDays = (date: string) => {
  const first = `${date.slice(0, 7)}-01`
  const days: string[] = []
  for (let day = monday(first); day.slice(0, 7) <= date.slice(0, 7) || days.length % 7; day = addDays(day, 1)) days.push(day)
  return days
}
export const dayName = (index: number, short = false) => (km() ? KM_DAYS[index] : short ? EN_DAYS[index].slice(0, 3) : EN_DAYS[index])
export const monthName = (date: string) => (km() ? KM_MONTHS : EN_MONTHS)[Number(date.slice(5, 7)) - 1]
export const monthTitle = (date: string) => `${monthName(date)} ${date.slice(0, 4)}`
export const dayOf = (date: string) => Number(date.slice(8, 10))
export const longDate = (date: string) => t(`ថ្ងៃ${dayName(weekday(date))} ទី${dayOf(date)} ${monthTitle(date)}`, `${dayName(weekday(date))}, ${dayOf(date)} ${monthTitle(date)}`)
export const shortDate = (date: string) => (km() ? `${dayOf(date)} ${monthName(date)}` : `${dayOf(date)} ${monthName(date).slice(0, 3)}`)
export const weekTitle = (date: string) => { const days = week(date); return `${shortDate(days[0])} – ${shortDate(days[6])} ${days[6].slice(0, 4)}` }
export const toMinutes = (time: string) => { const [h, m] = time.split(':').map(Number); return h * 60 + m }
export const addMinutes = (time: string, minutes: number) => { const all = toMinutes(time) + minutes; return `${String(Math.floor(all / 60) % 24).padStart(2, '0')}:${String(all % 60).padStart(2, '0')}` }

/** Side by side when they overlap: which column each one gets, and how many there are. */
export function columns<T extends { from: number; to: number }>(rows: T[]): Array<T & { col: number; cols: number }> {
  const placed: Array<T & { col: number; cols: number }> = []
  let group: Array<T & { col: number; cols: number }> = []
  let ends: number[] = []
  const close = () => { for (const row of group) row.cols = ends.length; group = []; ends = [] }
  for (const row of [...rows].sort((a, b) => a.from - b.from || b.to - a.to)) {
    if (group.length && row.from >= Math.max(...ends)) close()
    let col = ends.findIndex(end => end <= row.from)
    if (col < 0) col = ends.length
    ends[col] = row.to
    const item = { ...row, col, cols: 1 }
    group.push(item)
    placed.push(item)
  }
  close()
  return placed
}
