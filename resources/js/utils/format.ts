// One numeral system for data in both languages: Latin digits (0-9), shown with tabular
// figures (the `tabular-nums` class) so columns of numbers line up.
// Some server strings arrive with Khmer digits (e.g. academicTerm.km "ឆមាសទី ១ • ២០២៦"),
// so text from the server goes through latinDigits() before it is shown.

const KHMER_DIGITS = /[០-៩]/g

/** "ឆមាសទី ១ • ២០២៦" -> "ឆមាសទី 1 • 2026" */
export function latinDigits(text: string | number | null | undefined): string {
  if (text === null || text === undefined) return ''
  return String(text).replace(KHMER_DIGITS, (d) => String(d.charCodeAt(0) - 0x17e0))
}

const integer = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 })
const decimal = new Intl.NumberFormat('en-US', { maximumFractionDigits: 1 })

/** 1234 -> "1,234"; 6.75 -> "6.8" with `decimals`. Non-numbers come back as "—". */
export function formatNumber(value: number | string | null | undefined, decimals = false): string {
  const n = typeof value === 'string' ? Number(latinDigits(value).replace(/,/g, '')) : value
  if (n === null || n === undefined || Number.isNaN(n)) return '—'
  return (decimals ? decimal : integer).format(n)
}

/** 48 -> "48%" */
export function formatPercent(value: number | string | null | undefined): string {
  const text = formatNumber(value)
  return text === '—' ? text : `${text}%`
}

/** Clamp to 0-100 for progress bars. */
export function clampPercent(value: number | string | null | undefined): number {
  const n = Number(latinDigits(value ?? 0))
  return Number.isFinite(n) ? Math.max(0, Math.min(100, Math.round(n))) : 0
}

/**
 * "47h 4m" -> { hours: 47, minutes: 4 } (also reads "47 ម៉ោង 4 នាទី" with Khmer digits).
 * Returns null when the text holds no time.
 */
export function parseDuration(text: string | null | undefined): { hours: number; minutes: number } | null {
  if (!text) return null
  const t = latinDigits(text)
  const h = t.match(/(\d+)\s*(?:h|ម៉ោង)/i)
  const m = t.match(/(\d+)\s*(?:m(?!s)|នាទី)/i)
  if (!h && !m) return null
  return { hours: h ? Number(h[1]) : 0, minutes: m ? Number(m[1]) : 0 }
}

/** { 47, 4 } -> "47h 4m" (en) / "47 ម៉ោង 4 នាទី" (km). */
export function formatDuration(hours: number, minutes: number, lang: string): string {
  if (lang === 'km') return hours > 0 ? `${hours} ម៉ោង ${minutes} នាទី` : `${minutes} នាទី`
  return hours > 0 ? `${hours}h ${minutes}m` : `${minutes}m`
}

const EN_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']

/**
 * "Dec 18, 2026" (the server's "M d, Y") -> "18 ធ្នូ 2026" (km) / "Dec 18, 2026" (en).
 * Parsed by hand because Safari does not read that format with new Date(). Other text comes back as is.
 */
export function formatShortDate(text: string | null | undefined, lang: string): string {
  const raw = latinDigits(text).trim()
  const m = raw.match(/^([A-Za-z]{3})\s+(\d{1,2}),\s*(\d{4})$/)
  const month = m ? EN_MONTHS.indexOf(m[1]) : -1
  if (!m || month < 0) return raw
  return lang === 'km' ? `${Number(m[2])} ${KM_MONTHS[month]} ${m[3]}` : `${EN_MONTHS[month]} ${Number(m[2])}, ${m[3]}`
}

/**
 * A signed change such as "+51% vs last period" -> { value: 51, up: true, text: "+51%" }.
 * null when there is no trend.
 */
export function parseTrend(text: string | null | undefined): { value: number; up: boolean; text: string } | null {
  if (!text) return null
  const m = latinDigits(text).match(/([+\-\u2212])?\s*(\d+(?:[.,]\d+)?)\s*%/)
  if (!m) return null
  const up = m[1] !== '-' && m[1] !== '\u2212'
  const value = Number(m[2].replace(',', '.'))
  return { value, up, text: `${up ? '+' : '−'}${formatNumber(value, true)}%` }
}
