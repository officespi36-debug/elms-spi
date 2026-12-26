import type { Correction, Status } from './attendance'

/** One class of a student's register. */
export interface AttendanceEntry {
  id: number; course_id: number; title: string; title_kh: string | null; date: string; period: number; topic: string | null
  status: Status; note: string | null; teacher: string | null; teacher_kh: string | null; requests: Correction[]
}

/** A student's request as the administration sees it. */
export interface ReviewRow extends Correction {
  student: string | null; student_kh: string | null; code: string | null; title: string | null; title_kh: string | null
  date: string; period: number; topic: string | null; now: Status; note: string | null; teacher: string | null; reviewer: string | null
}
