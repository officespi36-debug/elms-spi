import { t, type Text } from '@/Components/Student/Lab/work'

export interface Sheet {
  id: number; number: string; student: Text; code: string | null; course: Text; teacher: string | null; grade: string; score: number | null
  issued_at: string | null; day: string | null; status: 'valid' | 'revoked'; reason: string | null; url: string; checks: number; downloads: number; qr?: string | null
}
export interface Need { key: 'lessons' | 'quizzes' | 'assignments' | 'average'; done: boolean; have: number; of: number }
export type AwardState = 'learning' | 'ready' | 'nominated' | 'returned' | 'issued' | 'revoked'
export interface AwardRow {
  course_id: number; course: Text; teacher: Text; teacher_id: number | null; student_id: number; student: Text; code: string | null
  average: number | null; progress: number; needs: Need[]; left: number; state: AwardState; answer: string | null; nominated_at: string | null; certificate_id: number | null
}
export interface Verified {
  status: 'valid' | 'revoked' | 'not_found' | 'idle'; is_student_id?: boolean; student_name?: string | null; student_name_kh?: string | null; student_id?: string | null
  course_name?: string | null; major_name?: string | null; faculty_name?: string | null; grade?: string | null; score?: number | null; issued_at?: string | null
  certificate_number?: string | null; revoked_at?: string | null; revocation_reason?: string | null
}

export const needName = (key: Need['key']) => ({
  lessons: t('រៀនចប់មេរៀន', 'Lessons finished'),
  quizzes: t('ប្រឡងសំណួរជាប់', 'Quizzes passed'),
  assignments: t('កិច្ចការជាប់', 'Assignments passed'),
  average: t('ពិន្ទុមធ្យម', 'Average score'),
})[key]
export const needImage = (key: Need['key']) => ({ lessons: 'lesson', quizzes: 'quiz', assignments: 'assignment', average: 'score' })[key]
export const needValue = (need: Need) => (need.key === 'average' ? t(`${need.have}% (ត្រូវការ ${need.of}%)`, `${need.have}% (needs ${need.of}%)`) : `${need.have}/${need.of}`)
export const stateName = (state: AwardState) => ({
  learning: t('កំពុងបំពេញលក្ខខណ្ឌ', 'Requirements in progress'),
  ready: t('រង់ចាំគ្រូស្នើ', 'Waiting for the teacher'),
  returned: t('រដ្ឋបាលបានបញ្ជូនត្រឡប់', 'Sent back by the school'),
  nominated: t('រង់ចាំរដ្ឋបាលអនុម័ត', 'Waiting for approval'),
  issued: t('បានចេញវិញ្ញាបនបត្រ', 'Certificate issued'),
  revoked: t('ត្រូវបានដកហូត', 'Revoked'),
})[state]
// The step the student is at, of the five in AwardSteps.vue.
export const stepOf = (state: AwardState) => ({ learning: 0, ready: 1, returned: 1, nominated: 2, revoked: 3, issued: 4 })[state]
