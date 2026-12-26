// The look shared by the quiz pages; the same as the assignments page.
export const field = 'w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500'
export const label = 'block mb-1.5 text-sm font-semibold text-slate-800 dark:text-slate-200'
export const card = 'rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900'
export const primary = 'inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer disabled:cursor-default'
export const quiet = 'inline-flex items-center justify-center gap-2 h-11 px-4 rounded-full border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 disabled:opacity-60 transition-colors cursor-pointer disabled:cursor-default'
export const round = 'grid place-items-center w-11 h-11 shrink-0 rounded-full text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer'
export const dialogBox = 'm-auto w-[calc(100%-2rem)] max-h-[90dvh] overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-0 text-slate-900 dark:text-white backdrop:bg-slate-950/70'
export const soft = 'text-sm leading-relaxed text-slate-600 dark:text-slate-300'
export const wrong = 'text-sm text-rose-700 dark:text-rose-300'

export interface TeacherQuiz {
  id: number
  title: string
  type: 'pre_test' | 'practice' | 'post_test'
  status: 'draft' | 'published' | 'closed'
  course_id: number
  course: string | null
  teacher: string | null
  module_id: number | null
  module: string | null
  minutes: number | null
  passing_score: number
  max_attempts: number
  due_at: string | null
  opens_at: string | null
  hold_results: boolean
  results_at: string | null
  held: number
  questions: number
  points: number
  students: number
  took: number
  passed: number
  average: number | null
  waiting: number
  working: number
}
export interface QuizQuestion {
  id?: number
  type: 'mcq' | 'true_false' | 'fill_blank' | 'essay'
  question: string
  options: string[]
  answers: string[]
  points: number
}
