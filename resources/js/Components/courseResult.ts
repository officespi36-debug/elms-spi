// How one student stands in one course (app/Services/CourseResultService.php).
export interface ResultItem {
  id: number
  title: string
  kind: 'practice' | 'pre_test' | 'post_test' | 'assignment'
  pass: number
  score: number | null
  state: 'scored' | 'waiting' | 'returned' | 'todo'
  at: string | null
}
export interface CourseResult {
  course_id: number
  course: string
  course_km: string | null
  code: string | null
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
  attendance: { present: number; late: number; excused: number; absent: number; rate: number | null }
  certificate: { number: string; code: string } | null
  last_active: string | null
  needs_help: boolean
  items?: ResultItem[]
}
export const percent = (value: number | null) => (value === null ? '–' : `${value}%`)
