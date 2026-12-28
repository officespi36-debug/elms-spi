import { KHMER_MONTHS } from '@/composables/cambodiaTime'
import { isKm } from '@/Components/Student/Lab/work'

// Days are plain "2026-12-28" strings of the Cambodian calendar, so no timezone can move them.
const at = (day: string) => new Date(`${day}T00:00:00Z`)
export const shift = (day: string, by: number) => { const date = at(day); date.setUTCDate(date.getUTCDate() + by); return date.toISOString().slice(0, 10) }
export const between = (from: string, to: string) => Math.round((at(to).getTime() - at(from).getTime()) / 86400000) + 1
export const monday = (day: string) => shift(day, -((at(day).getUTCDay() + 6) % 7))
const month = (day: string) => (isKm() ? KHMER_MONTHS[at(day).getUTCMonth()] : at(day).toLocaleDateString('en-GB', { timeZone: 'UTC', month: 'short' }))
export const dayLabel = (day: string) => `${at(day).getUTCDate()} ${month(day)}`
export const longDay = (day: string) => `${dayLabel(day)} ${at(day).getUTCFullYear()}`

export interface Bucket { from: string; to: string; name: string }
/** One column per day up to a month, per week up to four months, then per month. */
export const buckets = (from: string, to: string): Bucket[] => {
  const size = between(from, to)
  const list: Bucket[] = []
  let start = from
  while (start <= to) {
    let end = start
    if (size > 120) { const next = at(start); next.setUTCMonth(next.getUTCMonth() + 1, 0); end = next.toISOString().slice(0, 10) } else if (size > 31) end = shift(monday(start), 6)
    if (end > to) end = to
    list.push({ from: start, to: end, name: size > 120 ? month(start) : dayLabel(start) })
    start = shift(end, 1)
  }
  return list
}
export const spent = (seconds: number) => {
  const minutes = Math.round(seconds / 60)
  const h = Math.floor(minutes / 60)
  const m = minutes % 60
  if (seconds > 0 && !minutes) return isKm() ? 'តិចជាង 1 នាទី' : 'under 1 min'
  return isKm() ? [h && `${h} ម៉ោង`, (m || !h) && `${m} នាទី`].filter(Boolean).join(' ') : [h && `${h} h`, (m || !h) && `${m} min`].filter(Boolean).join(' ')
}
