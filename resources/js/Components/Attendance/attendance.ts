import { i18n } from '@/Services/i18n'

export type Status = 'present' | 'late' | 'excused' | 'absent'
export type Summary = Record<Status, number> & { rate: number | null }
export const STATUSES: Status[] = ['present', 'late', 'excused', 'absent']

export const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
export const statusName = (status: Status) => ({ present: t('មានវត្តមាន', 'Present'), late: t('មកយឺត', 'Late'), excused: t('មានច្បាប់', 'Excused'), absent: t('អវត្តមាន', 'Absent') })[status]
export const statusTone: Record<Status, string> = {
  present: 'text-emerald-700 dark:text-emerald-400',
  late: 'text-amber-700 dark:text-amber-400',
  excused: 'text-slate-600 dark:text-slate-300',
  absent: 'text-rose-700 dark:text-rose-400',
}
export const titleOf = (course: { title: string; title_kh?: string | null }) => (i18n.locale.value === 'km' && course.title_kh) || course.title
const MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
// Not every browser knows the Khmer names of the months.
export const day = (date: string) => { const [y, m, d] = date.split('-').map(Number); return i18n.locale.value === 'km' ? `${d} ${MONTHS[m - 1]} ${y}` : new Date(Date.UTC(y, m - 1, d)).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }) }
export const rate = (value: number | null) => (value === null ? '—' : `${value}%`)

export const card = 'rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900'
export const field = 'w-full h-10 px-3 rounded-lg bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-600 text-sm text-slate-900 dark:text-slate-100 dark:[color-scheme:dark]'
export const th = 'px-4 py-3 text-left text-xs font-semibold text-slate-600 dark:text-slate-300'
export const td = 'px-4 py-3 text-sm text-slate-800 dark:text-slate-100'

export const statusGlyph: Record<Status, string> = { present: '/images/glyphs/present.svg', late: '/images/glyphs/late.svg', excused: '/images/glyphs/excused.svg', absent: '/images/glyphs/absent.svg' }
export const statusColour: Record<Status, string> = { present: '#2fae6a', late: '#f59e2a', excused: '#3d8bff', absent: '#f0506e' }
/** A student's request to correct one record. */
export interface Correction { id: number; from_status: Status; wanted: Status; reason: string; status: 'pending' | 'approved' | 'rejected'; result: Status | null; answer: string | null; asked_at: string | null; reviewed_at: string | null }
export const correctionName = (state: Correction['status']) => ({ pending: t('កំពុងរង់ចាំពិនិត្យ', 'Waiting for review'), approved: t('បានអនុម័ត', 'Approved'), rejected: t('មិនបានអនុម័ត', 'Not approved') })[state]
export const area = 'block w-full resize-y rounded-xl border border-(--d-line-strong) bg-transparent px-4 py-3 text-[15px] leading-relaxed text-(color:--d-ink) outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent)'
