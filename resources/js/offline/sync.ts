import { ref } from 'vue'
import { refuseProgress, sentProgress, updateLesson, waitingRows, type Waiting } from './store'

export type SyncState = 'idle' | 'sending' | 'sent' | 'offline' | 'signin' | 'failed'
export const syncState = ref<SyncState>('idle')
export const waiting = ref<Waiting[]>([])

export const loadWaiting = async (user: number) => {
  try { waiting.value = await waitingRows(user) } catch { waiting.value = [] }
}

// A page opened from this device carries an old token; the cookie always has the current one.
export const cookieToken = () => decodeURIComponent(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1] ?? '')

let running: Promise<void> | null = null
/** Sends the progress made without internet. Safe to call at any time, also from several tabs. */
export const syncProgress = (user: number): Promise<void> => running ??= send(user).finally(() => { running = null })

const send = async (user: number) => {
  await loadWaiting(user)
  // What was refused is tried again too: the lesson before it may be finished by now.
  const rows = waiting.value
  if (!rows.length) { if (syncState.value !== 'sent') syncState.value = 'idle'; return }
  if (!navigator.onLine) { syncState.value = 'offline'; return }
  syncState.value = 'sending'
  let state: SyncState = 'sent'
  for (const row of rows) {
    let answer: Response
    try {
      answer = await fetch(`/api/v1/offline/lessons/${row.lesson}/progress`, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': cookieToken() },
        body: JSON.stringify({ user, seconds: row.seconds, duration: row.duration || null, done: row.done }),
      })
    } catch { state = 'offline'; break }
    if (answer.status === 401 || answer.status === 419 || answer.status === 409) { state = 'signin'; break }
    if (answer.status === 429 || answer.status >= 500) { state = 'failed'; break }
    const data = await answer.json().catch(() => null)
    if (answer.ok && data?.state !== 'refused') {
      await sentProgress(row)
      if (row.done) await updateLesson(user, row.lesson, { done: true })
    } else {
      await refuseProgress(row, data?.reason || data?.message || 'មេរៀននេះមិនបើកសម្រាប់អ្នកទៀតទេ។ (This lesson is no longer open to you.)')
    }
  }
  await loadWaiting(user)
  syncState.value = state
}
