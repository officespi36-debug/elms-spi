import { computed, reactive } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'

export interface AdminInboxItem {
  id: string
  type: 'courses' | 'payments' | 'tickets' | 'reports' | 'attendance' | 'certificates' | 'corrections'
  subject: string | null
  who: string | null
  at: string | null
  link: string
}

// What was seen is kept on this device only. The counts beside the menus do not depend on it:
// they fall when the work itself is done.
const KEY = 'elms_admin_read_notif_ids_v3'
const seen = reactive(new Set<string>())
try {
  if (typeof window !== 'undefined') JSON.parse(localStorage.getItem(KEY) || '[]').forEach((id: string) => seen.add(id))
} catch {}

const TITLES: Record<AdminInboxItem['type'], [string, string]> = {
  courses: ['វគ្គសិក្សារង់ចាំការអនុម័ត', 'Course waiting for approval'],
  payments: ['ការបង់ប្រាក់រង់ចាំផ្ទៀងផ្ទាត់', 'Payment waiting to be checked'],
  tickets: ['សំណើជំនួយរង់ចាំឆ្លើយតប', 'Support ticket waiting for a reply'],
  reports: ['មាតិកាត្រូវបានរាយការណ៍', 'Reported content'],
  certificates: ['សំណើវិញ្ញាបនបត្ររង់ចាំអនុម័ត', 'Certificate waiting for approval'],
  corrections: ['សំណើកែព័ត៌មាននិស្សិត', 'Student record correction to review'],
  attendance: ['សំណើកែវត្តមានរង់ចាំពិនិត្យ', 'Attendance correction to review'],
}

export const ago = (iso: string | null, km: boolean) => {
  if (!iso) return ''
  const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000))
  if (minutes < 1) return km ? 'ឥឡូវនេះ' : 'Just now'
  if (minutes < 60) return km ? `${minutes} នាទីមុន` : `${minutes} min ago`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return km ? `${hours} ម៉ោងមុន` : `${hours} h ago`
  const days = Math.floor(hours / 24)
  return km ? `${days} ថ្ងៃមុន` : `${days} d ago`
}

export function useAdminInbox() {
  const page = usePage<any>()
  const inbox = computed(() => page.props.admin_inbox as { counts: Partial<Record<AdminInboxItem['type'], number>>; items: AdminInboxItem[] } | null)

  const items = computed(() => (inbox.value?.items ?? []).map(item => {
    const km = i18n.locale.value === 'km'
    return {
      ...item,
      read: seen.has(item.id),
      title: TITLES[item.type][km ? 0 : 1],
      desc: [item.subject, item.who].filter(Boolean).join(' · '),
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
    counts: computed(() => inbox.value?.counts ?? {}),
  }
}
