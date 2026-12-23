import { reactive } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { useAppToast } from '@/composables/useAppToast'
import { i18n } from '@/Services/i18n'

export interface Readable {
  notification_key: string
  is_read: boolean
}

// Shown at once after a click, until the reloaded page brings the saved state. Shared by every
// section, so the Notifications page and its tabs always agree.
const pending = reactive(new Map<string, boolean>())

export function useNotificationRead() {
  const page = usePage()
  const toast = useAppToast()

  const isRead = (item: Readable) => pending.get(item.notification_key) ?? item.is_read

  const save = async (url: string, body: Record<string, unknown>, keys: string[], read: boolean) => {
    keys.forEach(key => pending.set(key, read))
    try {
      const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
          Accept: 'application/json',
        },
        body: JSON.stringify(body),
        keepalive: true,
      })
      if (!response.ok || !(await response.json()).success) throw new Error('Notifications')
    } catch {
      keys.forEach(key => pending.delete(key))
      const km = i18n.locale.value === 'km'
      toast.error(km ? 'មិនអាចរក្សាទុកបានទេ សូមព្យាយាមម្ដងទៀត។' : 'Could not save. Please try again.', km ? 'ការជូនដំណឹង' : 'Notifications')
      return false
    }
    router.flushAll()
    // Updates the lists here and the unread count in the top bar and sidebar. If the student has
    // moved to another page meanwhile, that page brings its own data.
    if (window.location.pathname.startsWith('/student/notifications')) {
      router.reload({ showProgress: false, onFinish: () => keys.forEach(key => pending.delete(key)) })
    } else {
      keys.forEach(key => pending.delete(key))
    }
    return true
  }

  const setRead = async (item: Readable, read = true) => {
    if (isRead(item) === read) return true
    return save('/student/api/notifications/read', { key: item.notification_key, unread: !read }, [item.notification_key], read)
  }

  // `everything` also clears what the top bar lists (lessons, quizzes and so on).
  const markAll = async (items: Readable[], everything = false) => {
    const keys = items.filter(item => !isRead(item)).map(item => item.notification_key)
    if (everything) {
      const bell = ((page.props as any).student_notifications?.items ?? []) as Array<{ key?: string; read?: boolean }>
      bell.forEach(item => { if (!item.read && item.key && !keys.includes(item.key)) keys.push(item.key) })
    }
    if (!keys.length) return true
    return save('/student/api/notifications/read-all', { keys }, keys, true)
  }

  return { isRead, setRead, markAll }
}
