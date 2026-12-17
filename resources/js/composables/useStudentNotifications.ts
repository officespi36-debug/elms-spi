import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'

export interface StudentNotification {
  id: number
  key?: string
  title_km: string
  title_en: string
  desc_km: string
  desc_en: string
  time_km: string
  time_en: string
  type: 'quiz' | 'ai' | 'lesson' | 'announcement' | 'discussion'
  read: boolean
  link: string
  created_at?: string
}

// The signed-in student's notifications (shared Inertia prop). Read ids are also kept on this device,
// because a cached page can still carry an item as unread after the student opened it.
export function useStudentNotifications() {
  const page = usePage<any>()
  const storageKey = () => `elms_student_read_notif_ids_v2_${page.props.auth?.user?.id || 'guest'}`
  const items = ref<StudentNotification[]>([])

  const readIds = (): number[] => {
    if (typeof window === 'undefined') return []
    try {
      return JSON.parse(localStorage.getItem(storageKey()) || '[]')
    } catch {
      return []
    }
  }
  const saveReadIds = () => {
    try {
      localStorage.setItem(storageKey(), JSON.stringify(items.value.filter(n => n.read).map(n => n.id)))
    } catch {}
  }

  watch(() => page.props.student_notifications?.items as StudentNotification[] | undefined, (source) => {
    const read = readIds()
    items.value = (source || []).map(n => ({ ...n, read: n.read || read.includes(n.id) }))
  }, { immediate: true })

  const unread = computed(() => items.value.filter(n => !n.read).length)

  const post = (url: string, body: unknown) => fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || '',
      Accept: 'application/json',
    },
    body: JSON.stringify(body),
  }).catch(() => {})

  const markRead = (id: number) => {
    const item = items.value.find(n => n.id === id)
    if (!item || item.read) return
    item.read = true
    saveReadIds()
    post('/student/api/notifications/read', { id, key: item.key })
  }
  const markAllRead = () => {
    const ids = items.value.map(n => n.id)
    const keys = items.value.map(n => n.key).filter(Boolean)
    items.value.forEach(n => { n.read = true })
    saveReadIds()
    post('/student/api/notifications/read-all', { ids, keys })
  }

  return { items, unread, markRead, markAllRead }
}
