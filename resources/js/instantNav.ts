import { router } from '@inertiajs/vue3'

/**
 * Clicks on student pages open at once.
 *
 * A page is fetched before the click (hover, press, or the layout's warm-up) and kept for a while.
 * A kept page is shown immediately, and if it may be out of date it is refreshed in place right
 * after, so the student never waits and never stays on old numbers.
 */

/** A kept page this old, or older than the student's last change, is refreshed after it opens. */
const REFRESH_AFTER_MS = 15_000

/** Pages with a running player, attempt or chat: never refreshed under the student's hands. */
const isLive = (href: string) => /\/lessons\/|\/quizzes\/\d|\/quiz\/\d|\/practice-lab|\/skill-practice|\/ai-tutor|\/payments|\/assignments\/\d/.test(href)

export const keepFor = (href: string) => (isLive(href) ? '30s' : '10m')

export const isPrefetchable = (href?: string | null): href is string =>
  !!href && /^\/student[/?]/.test(href) && !/logout|delete|destroy|download|export|\/api\/|courses\/(\d+\/continue|current)/.test(href)

export const prefetchPage = (href?: string | null) => {
  if (!isPrefetchable(href)) return
  try {
    // Does nothing when the page is already kept or on its way.
    router.prefetch(href, {}, { cacheFor: keepFor(href) })
  } catch { /* prefetching is optional */ }
}

/** Resolves when the page is kept, or after 8 s. */
export const prefetchPageAndWait = async (href?: string | null) => {
  if (!isPrefetchable(href) || router.getCached(href)) return
  prefetchPage(href)
  // Inertia registers the request in a microtask.
  await new Promise(resolve => setTimeout(resolve, 0))
  await Promise.race([
    router.getPrefetching(href)?.response.catch(() => {}),
    new Promise(resolve => setTimeout(resolve, 8000)),
  ])
}

export const startInstantNav = (loadPage: (component: string) => unknown) => {
  let lastChange = 0
  let shownFrom: { path: string; at: number } | null = null

  // Any successful change may have made the kept pages old.
  const send = window.fetch
  window.fetch = async (input, init) => {
    const response = await send(input, init)
    const method = (init?.method ?? (input instanceof Request ? input.method : 'GET')).toUpperCase()
    if (response.ok && method !== 'GET' && method !== 'HEAD') lastChange = Date.now()
    return response
  }
  router.on('finish', ({ detail: { visit } }) => {
    if (visit.method !== 'get') lastChange = Date.now()
  })

  // The page's own code is ready too when the click comes.
  router.on('prefetched', ({ detail: { response } }) => {
    try {
      const data = (response as any).data
      loadPage((typeof data === 'string' ? JSON.parse(data) : data).component)
    } catch { /* loaded on the click instead */ }
  })

  router.on('before', ({ detail: { visit } }) => {
    if (visit.prefetch || visit.async) return
    const kept = visit.method === 'get' ? router.getCached(visit.url.href) : null
    shownFrom = kept && 'timestamp' in kept ? { path: visit.url.pathname, at: kept.timestamp as number } : null
  })
  router.on('navigate', ({ detail: { page } }) => {
    const from = shownFrom
    shownFrom = null
    if (!from || page.url.split(/[?#]/)[0] !== from.path || !from.path.startsWith('/student/') || isLive(from.path)) return
    if (Date.now() - from.at < REFRESH_AFTER_MS && from.at > lastChange) return
    router.flush(page.url)
    router.reload({ showProgress: false } as any)
  })

  // A short rest on a link, or the press itself (touch screens have no hover), starts the request.
  const linkOf = (event: Event) => {
    const link = (event.target as HTMLElement | null)?.closest?.('a')
    if (!link || link.hasAttribute('download') || link.target === '_blank') return null
    return link.getAttribute('href')
  }
  let resting: ReturnType<typeof setTimeout> | undefined
  document.addEventListener('mouseover', (event) => {
    clearTimeout(resting)
    const href = linkOf(event)
    if (href) resting = setTimeout(() => prefetchPage(href), 30)
  }, { passive: true })
  document.addEventListener('pointerdown', event => prefetchPage(linkOf(event)), { passive: true })
}
