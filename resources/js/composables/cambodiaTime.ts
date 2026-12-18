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
