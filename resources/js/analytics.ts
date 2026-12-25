import { router } from '@inertiajs/vue3'

// Google Analytics 4 / Tag Manager. Nothing loads unless the server has an ID
// (GTM_CONTAINER_ID or GA4_MEASUREMENT_ID). Only the kind of page is sent: ids,
// tokens and queries are taken out, and no name, e-mail or student code.
declare global {
  interface Window { dataLayer?: any[] }
}

export const cleanPath = (path: string) =>
  path
    .split(/[?#]/)[0]
    .split('/')
    .map((s) => (/\d|%|@/.test(s) || s.length > 32 ? ':id' : s))
    .join('/') || '/'

const meta = (name: string) => document.querySelector<HTMLMetaElement>(`meta[name="${name}"]`)?.content || ''

export function startAnalytics() {
  const gtm = meta('gtm-id')
  const ga4 = meta('ga4-id')
  if (!gtm && !ga4) return

  window.dataLayer = window.dataLayer || []
  // gtag() must push the arguments object itself, not an array.
  const gtag: (...args: any[]) => void = function () {
    // eslint-disable-next-line prefer-rest-params
    window.dataLayer!.push(arguments)
  }
  gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'granted' })

  const view = (component: string) => {
    const path = cleanPath(location.pathname)
    const page = { page_location: location.origin + path, page_path: path, page_title: component, page_referrer: '' }
    if (gtm) window.dataLayer!.push({ event: 'page_view', ...page })
    else {
      gtag('set', page)
      gtag('event', 'page_view', page)
    }
  }

  if (!gtm) {
    gtag('js', new Date())
    gtag('config', ga4, { send_page_view: false, allow_google_signals: false, allow_ad_personalization_signals: false })
  } else {
    window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })
  }

  // "navigate" also fires for the first page. A filter that only changes the query is not a new page.
  let last = ''
  router.on('navigate', ({ detail }) => {
    const path = location.pathname
    if (path === last) return
    last = path
    view(detail.page.component)
  })

  const load = () => {
    const s = document.createElement('script')
    s.async = true
    s.src = gtm
      ? `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(gtm)}`
      : `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ga4)}`
    document.head.appendChild(s)
  }
  if ('requestIdleCallback' in window) requestIdleCallback(load, { timeout: 4000 })
  else setTimeout(load, 2000)
}
