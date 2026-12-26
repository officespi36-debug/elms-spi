import { t } from '@/Components/Calendar/dates'
import type { Klass } from '@/Components/Calendar/klass'

export type Kind = 'class' | 'exam' | 'quiz' | 'assignment' | 'term'
export interface CalendarItem {
  key: string; kind: Kind; title: string; title_km: string | null; course: string | null; course_km: string | null
  starts: string[]; minutes: number; sort: string; teacher: string | null; teacher_km: string | null; room: string | null; online: boolean
  link: string | null; note: string | null; until: string | null; done: boolean; href: string | null
  // Only on a teacher's calendar
  received?: number | null; deadline_id?: number; loose?: boolean; course_id?: number | null; edit?: Klass | null
}
/** One date of an item. `time` is empty for a whole day. */
export interface Entry { id: string; item: CalendarItem; date: string; time: string; end: string }

export const KINDS: Kind[] = ['class', 'exam', 'quiz', 'assignment', 'term']
export const COLOURS: Record<Kind, string> = { class: '#3d8bff', exam: '#f0506e', quiz: '#b26bff', assignment: '#f5962a', term: '#2fae7c' }
export const GLYPHS: Record<Kind, string> = { class: '/images/glyphs/class.svg', exam: '/images/glyphs/exam.svg', quiz: '/images/glyphs/quiz.svg', assignment: '/images/glyphs/assignment.svg', term: '/images/glyphs/term.svg' }
export const kindName = (kind: Kind) => ({ class: t('ម៉ោងរៀន', 'Classes'), exam: t('ប្រឡង', 'Exams'), quiz: t('កម្រងសំណួរ', 'Quizzes'), assignment: t('កិច្ចការ', 'Assignments'), term: t('ឆមាស', 'Semester') })[kind]
export const label = (item: CalendarItem) => ({
  live_class: t('ម៉ោងរៀន', 'Class'), qa_session: t('សំណួរ និងចម្លើយ', 'Questions & answers'), office_hour: t('ម៉ោងជួបសាស្ត្រាចារ្យ', 'Office hour'), exam: t('ប្រឡង', 'Exam'),
  due: item.kind === 'quiz' ? t('កម្រងសំណួរផុតកំណត់', 'Quiz due') : t('កិច្ចការផុតកំណត់', 'Assignment due'), opens: t('កម្រងសំណួរបើក', 'Quiz opens'), day: item.kind === 'exam' ? t('ប្រឡង', 'Exam') : t('ឆមាស', 'Semester'),
}[item.sort] ?? kindName(item.kind))
export const titleOf = (item: CalendarItem) => t(item.title_km || item.title, item.title)
export const courseOf = (item: CalendarItem) => t(item.course_km || '', item.course || '')
export const teacherOf = (item: CalendarItem) => t(item.teacher_km || '', item.teacher || '')
export const placeOf = (item: CalendarItem) => (item.room ? t(`បន្ទប់ ${item.room}`, `Room ${item.room}`) : item.online ? t('អនឡាញ', 'Online') : '')
/** Work whose due time has gone by without being handed in. */
export const isLate = (entry: Entry, now: { date: string; time: string }) => entry.item.sort === 'due' && entry.item.received === undefined && !entry.item.done && `${entry.date}T${entry.time}` < `${now.date}T${now.time}`
export const timeOf = (entry: Entry) => (!entry.time ? t('ពេញមួយថ្ងៃ', 'All day') : entry.end ? `${entry.time} – ${entry.end}` : entry.time)
