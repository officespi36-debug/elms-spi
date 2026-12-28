// The server stores deadlines and class times in UTC. Teachers type and read them in
// Cambodia time, whatever timezone their browser is set to.
export const CAMBODIA_TZ = 'Asia/Phnom_Penh'

type DateValue = string | number | Date

/** Values for <input type="date"> and <input type="time">. */
export function toInputParts(value: DateValue, timeZone = CAMBODIA_TZ) {
  // sv-SE prints "2026-12-20 23:59"
  const [date, time] = new Date(value)
    .toLocaleString('sv-SE', {
      timeZone,
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    })
    .split(' ')
  return { date, time }
}

/** "Dec 20, 2026" */
export function formatDate(value: DateValue) {
  return new Date(value).toLocaleDateString('en-US', {
    timeZone: CAMBODIA_TZ,
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  })
}

/** "11:59 PM" */
export function formatTime(value: DateValue) {
  return new Date(value).toLocaleTimeString('en-US', {
    timeZone: CAMBODIA_TZ,
    hour: '2-digit',
    minute: '2-digit',
  })
}

// Written out here because browsers often come without Khmer month names.
export const KHMER_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']

/** "26 ធ្នូ 2026, 14:05" or "26 Dec 2026, 14:05" */
export function formatMoment(value: DateValue, km: boolean, withTime = true) {
  const { date, time } = toInputParts(value)
  const [year, month, day] = date.split('-').map(Number)
  const name = km ? KHMER_MONTHS[month - 1] : new Date(value).toLocaleDateString('en-US', { timeZone: CAMBODIA_TZ, month: 'short' })
  return `${day} ${name} ${year}${withTime ? `, ${time}` : ''}`
}
