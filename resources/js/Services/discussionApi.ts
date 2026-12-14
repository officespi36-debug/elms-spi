import { router } from '@inertiajs/vue3'

/**
 * JSON calls for Discussions engagement (Helpful votes, thread likes, views).
 * The server stores one row per student, so state survives reloads.
 */

export interface HelpfulResult {
  success: boolean
  helpful: boolean
  helpful_votes: number
}

export interface LikeResult {
  success: boolean
  liked: boolean
  likes_count: number
}

export interface ViewResult {
  success: boolean
  counted: boolean
  views: number
}

const csrfToken = (): string => {
  if (typeof document === 'undefined') return ''
  return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || ''
}

const postJson = async <T>(url: string): Promise<T> => {
  const res = await fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'X-CSRF-TOKEN': csrfToken(),
      'X-Requested-With': 'XMLHttpRequest',
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: '{}',
  })
  if (!res.ok) throw new Error(`Request failed (${res.status})`)
  return (await res.json()) as T
}

/**
 * Prefetched Discussions pages hold the old vote/like state; drop them so the
 * next visit asks the server again.
 */
const forgetPrefetchedDiscussions = () => {
  try {
    router.flushAll()
  } catch {
    /* prefetch cache unavailable */
  }
  if (typeof window === 'undefined') return
  const registry = (window as unknown as { __elmsPrefetchedUrls?: Map<string, number> }).__elmsPrefetchedUrls
  registry?.forEach((_, href) => {
    if (href.startsWith('/student/discussions')) registry.delete(href)
  })
}

export const toggleHelpful = async (questionId: number): Promise<HelpfulResult> => {
  const result = await postJson<HelpfulResult>(`/student/discussions/questions/${questionId}/helpful`)
  forgetPrefetchedDiscussions()
  return result
}

export const toggleThreadLike = async (threadId: number): Promise<LikeResult> => {
  const result = await postJson<LikeResult>(`/student/discussions/threads/${threadId}/like`)
  forgetPrefetchedDiscussions()
  return result
}

export const recordQuestionView = (questionId: number): Promise<ViewResult> =>
  postJson<ViewResult>(`/student/discussions/questions/${questionId}/view`)

export const recordThreadView = (threadId: number): Promise<ViewResult> =>
  postJson<ViewResult>(`/student/discussions/threads/${threadId}/view`)
