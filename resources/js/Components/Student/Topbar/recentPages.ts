// The courses, lessons and tasks this student opened last, for the search panel. Kept in this
// browser only, one list per account.
export type RecentType = 'course' | 'lesson' | 'quiz' | 'assignment' | 'file'
export interface RecentPage { href: string; type: RecentType; title: string; note: string; at: number }

const KEEP = 8
const name = (userId: number | string) => `elms_recent_${userId}`

export const readRecent = (userId?: number | string): RecentPage[] => {
  if (!userId) return []
  try {
    const saved = JSON.parse(localStorage.getItem(name(userId)) || '[]')
    return Array.isArray(saved) ? saved.filter(p => typeof p?.href === 'string' && p.href.startsWith('/student/') && typeof p.title === 'string') : []
  } catch { return [] }
}

const save = (userId: number | string, pages: RecentPage[]) => {
  try { localStorage.setItem(name(userId), JSON.stringify(pages.slice(0, KEEP))) } catch { /* storage is full or closed */ }
}

export const forgetRecent = (userId: number | string, href: string) => {
  const left = readRecent(userId).filter(p => p.href !== href)
  save(userId, left)
  return left
}

export const addRecent = (userId: number | string | undefined, page: Omit<RecentPage, 'at'>) => {
  if (userId) save(userId, [{ ...page, at: Date.now() }, ...readRecent(userId).filter(p => p.href !== page.href)])
}

const PAGES: Array<[RegExp, RecentType]> = [
  [/^\/student\/courses\/\d+\/overview$/, 'course'],
  [/^\/student\/my-courses\/\d+\/lessons\/\d+$/, 'lesson'],
  [/^\/student\/assignments\/\d+$/, 'assignment'],
  [/^\/student\/quiz\/\d+$/, 'quiz'],
]
// A lesson page is titled "lesson — course".
export const rememberPage = (userId: number | string | undefined, url: string, title?: string) => {
  const href = url.split(/[?#]/)[0]
  const type = PAGES.find(([path]) => path.test(href))?.[1]
  if (!type || !title) return
  const [first, ...rest] = title.split(' — ')
  addRecent(userId, { href, type, title: first, note: rest.join(' — ') })
}
