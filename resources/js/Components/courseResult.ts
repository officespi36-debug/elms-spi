// How one student stands in one course (app/Services/CourseResultService.php).
export interface ResultItem {
  id: number
  title: string
  kind: 'practice' | 'pre_test' | 'post_test' | 'assignment'
  pass: number
  score: number | null
  state: 'scored' | 'waiting' | 'returned' | 'todo'
  at: string | null
  feedback: string | null
}
export interface StudyTerm { key: string; year: string; number: number }
export type GradePart = 'quizzes' | 'exams' | 'assignments' | 'attendance'
export type GradeWeights = Record<GradePart | 'pass_mark', number>
export interface CourseResult {
  course_id: number
  course: string
  course_km: string | null
  code: string | null
  term: StudyTerm | null
  teacher: string | null
  teacher_km: string | null
  student_id: number
  student: string
  student_km: string | null
  student_code: string | null
  finished: boolean
  lessons: { done: number; total: number; percent: number }
  quizzes: { done: number; total: number; average: number | null }
  assignments: { done: number; total: number; average: number | null }
  waiting: number
  average: number | null
  // Only when the teacher has set how the result is worked out.
  result: { final: boolean; passed: boolean | null; pass_mark: number; parts: Array<{ key: GradePart; weight: number; score: number | null; open: number }> } | null
  attendance: { present: number; late: number; excused: number; absent: number; rate: number | null }
  certificate: { number: string; code: string } | null
  last_active: string | null
  needs_help: boolean
  items?: ResultItem[]
}
export const partName = (part: GradePart, km: boolean) => ({
  quizzes: km ? 'កម្រងសំណួរ' : 'Quizzes', exams: km ? 'ប្រឡង' : 'Exams', assignments: km ? 'កិច្ចការ' : 'Assignments', attendance: km ? 'វត្តមាន' : 'Attendance',
}[part])
export const termName = (term: StudyTerm, km: boolean) => (km ? `ឆមាសទី ${term.number} · ${term.year}` : `Semester ${term.number} · ${term.year}`)
export const verdict = (result: CourseResult['result'], km: boolean) => (!result ? '' : !result.final ? (km ? 'មិនទាន់ផ្លូវការ' : 'Not final') : result.passed ? (km ? 'ជាប់' : 'Passed') : km ? 'មិនជាប់' : 'Not passed')
export const percent = (value: number | null) => (value === null ? '–' : `${value}%`)
