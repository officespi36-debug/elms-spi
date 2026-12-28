import { openDB, type DBSchema, type IDBPDatabase } from 'idb'
import type { Text } from '@/Components/Student/Lab/work'

/** What App\Services\OfflineLearningService sends. */
export interface OfflineLesson {
  id: number; title: Text; module: Text; allowed: boolean; done: boolean; open: boolean
  video: 'file' | 'online' | null; length: number; watched: number; files: number; changed: string
}
export interface OfflineCourse { id: number; title: Text; code: string | null; lessons: OfflineLesson[] }
export interface LessonContent {
  id: number; course_id: number; text: string | null; summary: string | null; objectives: string[]
  video: { kind: 'file' | 'online'; url: string } | null
  files: { id: string; title: string; name: string; url: string }[]
}

/** A lesson kept on this device, for one student. */
export interface SavedLesson {
  user: number; id: number; course: { id: number; title: Text }; title: Text; module: Text
  /** Place in the course, and the lesson that must be finished before this one. */
  order: number; before: number | null; open: boolean; done: boolean; length: number; watched: number
  text: string; summary: string; objectives: string[]
  video: { kind: 'file' | 'online'; url: string } | null; videoSaved: boolean
  files: { id: string; title: string; name: string; url: string; saved: boolean }[]
  bytes: number; changed: string; saved_at: number
}
/** Progress made here that the school does not have yet: one record for each lesson. */
export interface Waiting {
  user: number; lesson: number; title: Text; seconds: number; duration: number; done: boolean
  state: 'waiting' | 'refused'; reason: string; at: number
}

interface Shape extends DBSchema {
  lessons: { key: [number, number]; value: SavedLesson }
  blobs: { key: string; value: Blob }
  waiting: { key: [number, number]; value: Waiting }
}

let opened: Promise<IDBPDatabase<Shape>> | null = null
const db = () => (opened ??= openDB<Shape>('spilms-offline', 1, {
  upgrade(d) {
    d.createObjectStore('lessons', { keyPath: ['user', 'id'] })
    d.createObjectStore('blobs')
    d.createObjectStore('waiting', { keyPath: ['user', 'lesson'] })
  },
}).catch(error => { opened = null; throw error }))

const all = (user: number) => IDBKeyRange.bound([user, 0], [user, Number.MAX_SAFE_INTEGER])
const plain = <T>(value: T): T => JSON.parse(JSON.stringify(value)) // page data is wrapped by Vue, which cannot be stored
export const blobKey = (user: number, lesson: number, what: string) => `${user}:${lesson}:${what}`

export const savedLessons = async (user: number) => (await (await db()).getAll('lessons', all(user))).sort((a, b) => a.course.id - b.course.id || a.order - b.order)
export const readBlob = async (user: number, lesson: number, what: string) => (await db()).get('blobs', blobKey(user, lesson, what))

/** The lesson and its files are written together, so half a lesson is never left behind. */
export const putLesson = async (row: SavedLesson, blobs: Record<string, Blob>) => {
  const work = (await db()).transaction(['lessons', 'blobs'], 'readwrite')
  await Promise.all([
    work.objectStore('blobs').delete(IDBKeyRange.bound(blobKey(row.user, row.id, ''), blobKey(row.user, row.id, '\uffff'))),
    ...Object.entries(blobs).map(([what, blob]) => work.objectStore('blobs').put(blob, blobKey(row.user, row.id, what))),
    work.objectStore('lessons').put(plain(row)),
    work.done,
  ])
}
export const updateLesson = async (user: number, id: number, change: Partial<SavedLesson>) => {
  const work = (await db()).transaction('lessons', 'readwrite')
  const row = await work.store.get([user, id])
  if (row) await work.store.put({ ...row, ...plain(change) })
  await work.done
}
export const removeLesson = async (user: number, id: number) => {
  const work = (await db()).transaction(['lessons', 'blobs'], 'readwrite')
  await Promise.all([
    work.objectStore('lessons').delete([user, id]),
    work.objectStore('blobs').delete(IDBKeyRange.bound(blobKey(user, id, ''), blobKey(user, id, '\uffff'))),
    work.done,
  ])
}

export const waitingRows = async (user: number) => (await (await db()).getAll('waiting', all(user))).sort((a, b) => a.at - b.at)
/** Watched time only grows, and finished stays finished. */
export const keepProgress = async (user: number, lesson: number, title: Text, seconds: number, duration: number, done: boolean) => {
  const work = (await db()).transaction('waiting', 'readwrite')
  const old = await work.store.get([user, lesson])
  await work.store.put({
    user, lesson, title: plain(title), seconds: Math.max(old?.seconds ?? 0, Math.floor(seconds)), duration: Math.floor(duration) || old?.duration || 0,
    done: done || !!old?.done, state: 'waiting', reason: '', at: old?.at ?? Date.now(),
  })
  await work.done
}
/** Removes what was sent, unless more was learned while it was on its way. */
export const sentProgress = async (sent: Waiting) => {
  const work = (await db()).transaction('waiting', 'readwrite')
  const now = await work.store.get([sent.user, sent.lesson])
  if (now && now.seconds === sent.seconds && now.done === sent.done) await work.store.delete([sent.user, sent.lesson])
  await work.done
}
export const refuseProgress = async (sent: Waiting, reason: string) => {
  const work = (await db()).transaction('waiting', 'readwrite')
  const now = await work.store.get([sent.user, sent.lesson])
  if (now) await work.store.put({ ...now, state: 'refused', reason })
  await work.done
}
export const dropProgress = async (user: number, lesson: number) => (await db()).delete('waiting', [user, lesson])
