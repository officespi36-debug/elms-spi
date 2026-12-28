import type { Text } from '@/Components/Student/Lab/work'
import { request } from '@/lab/api'
import { putLesson, type LessonContent, type OfflineCourse, type OfflineLesson, type SavedLesson } from './store'

export interface Saving { part: 'text' | 'video' | 'file'; percent: number | null }
export class NoSpace extends Error {}

const pull = async (url: string, signal: AbortSignal, onPart: (percent: number | null) => void, cross = false): Promise<Blob> => {
  const answer = await fetch(url, { signal, credentials: cross ? 'omit' : 'same-origin' })
  if (!answer.ok || !answer.body) throw new Error(String(answer.status))
  const total = Number(answer.headers.get('Content-Length')) || 0
  if (total) {
    const room = await navigator.storage?.estimate?.().catch(() => null)
    if (room?.quota && room.usage !== undefined && room.quota - room.usage < total * 1.1) { answer.body.cancel(); throw new NoSpace() }
  }
  const reader = answer.body.getReader()
  const parts: Uint8Array<ArrayBuffer>[] = []
  let got = 0
  for (;;) {
    const { done, value } = await reader.read()
    if (done) break
    parts.push(value as Uint8Array<ArrayBuffer>)
    got += value.length
    onPart(total ? Math.min(100, Math.round((got / total) * 100)) : null)
  }
  if (total && got < total) throw new Error('cut')
  return new Blob(parts, { type: answer.headers.get('Content-Type') ?? '' })
}

/** Keeps one lesson. Files or a video that cannot be kept are marked, and the rest of the lesson stays useful. */
export const saveLesson = async (user: number, course: OfflineCourse, lesson: OfflineLesson, withVideo: boolean, signal: AbortSignal, onPart: (now: Saving) => void): Promise<SavedLesson> => {
  onPart({ part: 'text', percent: null })
  const content = await request<LessonContent>(`/api/v1/offline/lessons/${lesson.id}`)
  const blobs: Record<string, Blob> = {}
  const attempt = async (what: string, url: string, part: Saving['part'], cross = false) => {
    onPart({ part, percent: null })
    try { blobs[what] = await pull(url, signal, percent => onPart({ part, percent }), cross); return true } catch (e) {
      if (signal.aborted || e instanceof NoSpace || !navigator.onLine) throw e
      return false
    }
  }
  const files: SavedLesson['files'] = []
  for (const file of content.files) files.push({ ...file, saved: await attempt(file.id, file.url, 'file') })
  const videoSaved = withVideo && content.video?.kind === 'file' ? await attempt('video', content.video.url, 'video', new URL(content.video.url, location.href).origin !== location.origin) : false

  const order = course.lessons.findIndex(row => row.id === lesson.id)
  const row: SavedLesson = {
    user, id: lesson.id, course: { id: course.id, title: course.title as Text }, title: lesson.title, module: lesson.module,
    order, before: course.lessons[order - 1]?.id ?? null, open: lesson.open, done: lesson.done, length: lesson.length, watched: lesson.watched,
    text: content.text ?? '', summary: content.summary ?? '', objectives: content.objectives ?? [], video: content.video, videoSaved, files,
    bytes: Object.values(blobs).reduce((sum, blob) => sum + blob.size, 0) + new Blob([content.text ?? '']).size, changed: lesson.changed, saved_at: Date.now(),
  }
  try { await putLesson(row, blobs) } catch (e) { throw (e as DOMException)?.name === 'QuotaExceededError' ? new NoSpace() : e }
  // Ask the browser not to clear these lessons when space runs low.
  navigator.storage?.persist?.().catch(() => {})
  return row
}
