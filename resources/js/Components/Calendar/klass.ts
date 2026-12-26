import { t } from '@/Components/Calendar/dates'

/** One class of the timetable, as the form edits it. */
export interface Klass { id: number; type: string; title: string; course_id: number; course: string | null; course_kh: string | null; major_id?: number | null; teacher?: string | null; date: string; start: string; end: string; until: string | null; place: 'room' | 'online'; room: string | null; link: string | null; note: string | null; published: boolean; by_teacher?: boolean }
export interface Course { id: number; title: string; title_kh: string | null; major_id?: number | null; major?: string | null; teacher: string | null }

export const TYPES = ['live_class', 'exam', 'qa_session', 'office_hour'] as const
export const typeName = (type: string) => ({ live_class: t('ម៉ោងរៀន', 'Class'), exam: t('ប្រឡង', 'Exam'), qa_session: t('សំណួរ និងចម្លើយ', 'Questions & answers'), office_hour: t('ម៉ោងជួបសាស្ត្រាចារ្យ', 'Office hour') })[type] ?? type
export const solid = 'inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200'
export const outline = 'inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-800 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-600 dark:text-slate-100 dark:hover:bg-slate-800'
