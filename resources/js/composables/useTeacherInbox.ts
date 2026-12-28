import { computed, reactive } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'

export interface TeacherInboxItem {
  id: string
  type: 'assignment' | 'quiz' | 'question' | 'lab' | 'project' | 'message' | 'certificate'
  student: string | null
  subject: string | null
  course: string | null
  at: string | null
  link: string
}

// What was seen is kept on this device only. The counts beside the menus do not depend on it:
// they fall when the work itself is graded or answered.
const KEY = 'elms_teacher_read_notif_ids_v3'
const seen = reactive(new Set<string>())
try {
  if (typeof window !== 'undefined') JSON.parse(localStorage.getItem(KEY) || '[]').forEach((id: string) => seen.add(id))
} catch {}

const ago = (iso: string | null, km: boolean) => {
  if (!iso) return ''
  const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000))
  if (minutes < 1) return km ? 'ឥឡូវនេះ' : 'Just now'
  if (minutes < 60) return km ? `${minutes} នាទីមុន` : `${minutes} min ago`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return km ? `${hours} ម៉ោងមុន` : `${hours} h ago`
  const days = Math.floor(hours / 24)
  return km ? `${days} ថ្ងៃមុន` : `${days} d ago`
}

export function useTeacherInbox() {
  const page = usePage<any>()
  const inbox = computed(() => page.props.teacher_inbox as { pending_grading: number; pending_quizzes: number; pending_practice?: number; open_questions: number; unread_messages?: number; items: TeacherInboxItem[] } | null)

  const items = computed(() => (inbox.value?.items ?? []).map(item => {
    const km = i18n.locale.value === 'km'
    const who = item.student || (km ? 'សិស្ស' : 'A student')
    return {
      ...item,
      read: seen.has(item.id),
      title: item.type === 'assignment'
        ? (km ? `${who} បានដាក់កិច្ចការ` : `${who} submitted an assignment`)
        : item.type === 'quiz'
        ? (km ? `${who} បានឆ្លើយកម្រងសំណួរ រង់ចាំពិនិត្យ` : `${who} sent quiz answers to mark`)
        : item.type === 'lab'
        ? (km ? `${who} បានប្រគល់ការងារអនុវត្ត` : `${who} handed in lab work`)
        : item.type === 'project'
        ? (km ? `${who} បានប្រគល់គម្រោង` : `${who} handed in a project`)
        : item.type === 'message'
        ? (km ? `សារថ្មីពី ${who}` : `New message from ${who}`)
        : item.type === 'certificate'
        ? (km ? `សំណើវិញ្ញាបនបត្រ ${who} ត្រូវបានបញ្ជូនត្រឡប់` : `Certificate for ${who} was sent back`)
        : (km ? `${who} បានសួរសំណួរ` : `${who} asked a question`),
      desc: [item.subject, item.course].filter(Boolean).join(' · '),
      time: ago(item.at, km),
    }
  }))
  const unread = computed(() => items.value.filter(item => !item.read).length)

  const markRead = (ids: string[]) => {
    ids.forEach(id => seen.add(id))
    try { localStorage.setItem(KEY, JSON.stringify([...seen].slice(-200))) } catch {}
  }

  return {
    items,
    unread,
    markRead,
    markAllRead: () => markRead(items.value.map(item => item.id)),
    pendingGrading: computed(() => inbox.value?.pending_grading ?? 0),
    pendingQuizzes: computed(() => inbox.value?.pending_quizzes ?? 0),
    pendingPractice: computed(() => inbox.value?.pending_practice ?? 0),
    unreadMessages: computed(() => inbox.value?.unread_messages ?? 0),
    openQuestions: computed(() => inbox.value?.open_questions ?? 0),
  }
}
