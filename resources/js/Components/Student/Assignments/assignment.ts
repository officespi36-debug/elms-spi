import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useLanguage } from '@/Services/i18n'
import { formatMoment } from '@/composables/cambodiaTime'

export type AssignmentState = 'todo' | 'draft' | 'submitted' | 'returned' | 'graded'

export interface AssignmentBase {
  id: number
  title: string
  course_id: number
  course: string | null
  course_km: string | null
  teacher: string | null
  teacher_km: string | null
  teacher_id: number | null
  teacher_avatar: string | null
  due_at: string | null
  state: AssignmentState
  closed: boolean
  can_submit: boolean
  submitted_at: string | null
  late: boolean
}

/** Words and times shared by the assignment list and the assignment page. */
export function useAssignmentWords() {
  const { currentLang } = useLanguage()
  const km = computed(() => currentLang.value === 'km')
  const t = (k: string, e: string) => (km.value ? k : e)
  const now = ref(Date.now())
  let timer: ReturnType<typeof setInterval> | undefined
  onMounted(() => { timer = setInterval(() => (now.value = Date.now()), 30_000) })
  onBeforeUnmount(() => clearInterval(timer))

  const when = (iso: string | null, withTime = true) => (iso ? formatMoment(iso, km.value, withTime) : t('មិនកំណត់ថ្ងៃ', 'No due date'))
  const isPast = (iso: string | null) => !!iso && new Date(iso).getTime() < now.value
  const span = (iso: string) => {
    const minutes = Math.floor(Math.abs(new Date(iso).getTime() - now.value) / 60_000)
    const [n, k, e] = minutes < 60 ? [Math.max(1, minutes), 'នាទី', 'minute'] : minutes < 2880 ? [Math.floor(minutes / 60), 'ម៉ោង', 'hour'] : [Math.floor(minutes / 1440), 'ថ្ងៃ', 'day']
    return km.value ? `${n} ${k}` : `${n} ${e}${n === 1 ? '' : 's'}`
  }
  const left = (iso: string | null) => (!iso ? '' : isPast(iso) ? t(`ហួសកំណត់ ${span(iso)}`, `${span(iso)} overdue`) : t(`នៅសល់ ${span(iso)}`, `${span(iso)} left`))
  /** Less than two days left, or already past. */
  const isPressing = (iso: string | null) => !!iso && new Date(iso).getTime() - now.value < 48 * 3_600_000
  const courseName = (row: AssignmentBase) => (km.value ? row.course_km || row.course : row.course) || ''
  const teacherName = (row: AssignmentBase) => (km.value ? row.teacher_km || row.teacher : row.teacher) || ''
  const score = (value: number | null | undefined) => (value === null || value === undefined ? '–' : String(Math.round(value * 100) / 100))

  return { km, t, now, when, isPast, left, isPressing, courseName, teacherName, score }
}
