import { i18n } from '@/Services/i18n'

/** What App\Services\DiscussionDesk sends. */
export interface QuestionRow {
  id: number; code: string | null; title: string; detail: string
  student?: string; student_kh?: string
  course_id: number | null; course: string; course_kh: string
  lesson: string | null; lesson_kh: string | null; lesson_href: string | null
  state: 'waiting' | 'answered' | 'solved'; urgent: boolean
  answer: string | null; answered_by: string | null; shared: boolean
  helpful: number; is_helpful: boolean; views: number
  asked_at: string | null; answered_at: string | null
}
export interface Person { name: string; name_kh: string; teacher: boolean; me: boolean }
export interface TopicRow {
  id: number; title: string; body: string | null; course_id: number | null; course: string; course_kh: string
  author: Person; replies: (Person & { id: number; text: string; at: string | null })[]
  likes: number; liked: boolean; views: number
  solved: boolean; locked: boolean; pinned: boolean; can_solve: boolean; can_delete: boolean
  at: string | null; active_at: string | null
}
export interface TicketRow {
  id: number; code: string; subject: string; category: string; state: 'open' | 'answered' | 'done'
  student: string; email: string; at: string | null
  seen?: boolean; picture?: string | null; solved_at?: string | null
  messages: { by: 'student' | 'staff'; name: string | null; text: string; at: string | null }[]
}
export interface CourseOption {
  id: number; title: string; title_kh: string; teacher?: string | null; teacher_kh?: string | null
  lessons?: { id: number; title: string; title_kh: string }[]
}

export const isKm = () => i18n.locale.value === 'km'
export const t = (kh: string, en: string) => (isKm() ? kh : en)

export const CATEGORIES: Record<string, [string, string]> = {
  Payment: ['ការបង់ប្រាក់', 'Payment'],
  Account: ['គណនី និងការចូល', 'Account and sign-in'],
  'Course Access': ['ចូលវគ្គមិនបាន', 'Course access'],
  Bug: ['ប្រព័ន្ធមានបញ្ហា', 'Something is broken'],
  General: ['ផ្សេងៗ', 'Other'],
}
export const categoryName = (key: string) => (CATEGORIES[key] ? t(...CATEGORIES[key]) : key)

/** Student pages turn violet into their own accent; teacher and admin pages are blue. */
export const looks = {
  student: {
    solid: 'bg-violet-600 text-white hover:bg-violet-700',
    text: 'text-violet-700 dark:text-violet-300',
    line: 'border-violet-600 dark:border-violet-400',
    focus: 'focus:border-violet-600 dark:focus:border-violet-400',
    card: 'rounded-2xl border border-slate-200 bg-white dark:border-student-line dark:bg-student-panel',
  },
  staff: {
    solid: 'bg-blue-600 text-white hover:bg-blue-700',
    text: 'text-blue-700 dark:text-blue-300',
    line: 'border-blue-600 dark:border-blue-400',
    focus: 'focus:border-blue-600 dark:focus:border-blue-400',
    card: 'rounded-2xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800',
  },
}
export type Look = keyof typeof looks

export const label = 'mb-1.5 block text-sm font-medium leading-relaxed text-slate-800 dark:text-slate-100'
export const field = 'w-full min-h-11 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-[15px] leading-relaxed text-slate-900 placeholder-slate-500 outline-none dark:border-white/20 dark:bg-slate-900 dark:text-white dark:placeholder-slate-400'
export const solid = 'inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl px-5 text-sm font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-60'
export const outline = 'inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-300 px-4 text-sm font-medium text-slate-900 transition-colors hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-white/20 dark:text-white dark:hover:bg-white/[0.06]'
export const quiet = 'inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg px-2.5 text-sm text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/[0.06] dark:hover:text-white'
export const problem = 'mt-1.5 text-sm leading-relaxed text-rose-700 dark:text-rose-300'
