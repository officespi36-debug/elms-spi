import '../css/app.css'
import '@fontsource-variable/inter'
import '@fontsource/noto-sans-khmer/400.css'
import '@fontsource/noto-sans-khmer/700.css'

import { createApp, h, type DefineComponent } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import { startAnalytics } from './analytics'
import { startInstantNav } from './instantNav'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createPinia } from 'pinia'
import { VueQueryPlugin } from '@tanstack/vue-query'
import ui from '@nuxt/ui/vue-plugin'
import { startWorker } from '@/offline/shell'
import '@/offline/install'

import PrimeVue from 'primevue/config'
import Aura from '@primevue/themes/aura'
import ToastService from 'primevue/toastservice'
import 'primeicons/primeicons.css'
import { initTheme } from '@/composables/useTheme'
import { i18n } from '@/Services/i18n'

initTheme()



if (typeof window !== 'undefined') {
  try {
    document.documentElement.setAttribute('translate', 'no')
    document.documentElement.classList.add('notranslate')
    if (document.body) {
      document.body.setAttribute('translate', 'no')
      document.body.classList.add('notranslate')
    }
  } catch (e) { }

  // After the page is shown: the worker only matters when the internet is gone.
  if (document.readyState === 'complete') startWorker()
  else window.addEventListener('load', () => { startWorker() }, { once: true })

  // A new version was deployed and the old files are gone. Without internet, or when the last try did not
  // help, a reload would only repeat itself for ever.
  window.addEventListener('vite:preloadError', () => {
    if (!navigator.onLine) return
    try {
      if (Date.now() - Number(sessionStorage.getItem('piece_reload_at') || 0) < 30_000) return
      sessionStorage.setItem('piece_reload_at', String(Date.now()))
    } catch { return }
    window.location.reload()
  })

  // Purge any legacy demo multi-account cache to maintain strict official production isolation
  try {
    localStorage.removeItem('elms_saved_accounts')
  } catch (e) { }
}

const pages = import.meta.glob<DefineComponent>('./Pages/**/*.vue')

createInertiaApp({
  title: (t) => t ? `${t} | E-LMS` : 'E-LMS',
  resolve: async (name) => {
    try {
      const page = await resolvePageComponent(
        `./Pages/${name}.vue`,
        pages
      )
      try {
        sessionStorage.removeItem('chunk_reload_attempted')
      } catch (e) { }
      return page
    } catch (err: any) {
      console.error('Failed to load page chunk:', err)
      if (typeof window !== 'undefined' && navigator.onLine) {
        let shouldReload = false
        try {
          if (!sessionStorage.getItem('chunk_reload_attempted')) {
            sessionStorage.setItem('chunk_reload_attempted', '1')
            shouldReload = true
          }
        } catch (e) {
          shouldReload = true
        }
        if (shouldReload) {
          void (async () => {
            try {
              if ('caches' in window) {
                const keys = await caches.keys()
                await Promise.all(keys.filter((key) => !key.startsWith('elms-offline')).map((key) => caches.delete(key)))
              }
            } catch (e) { }
            window.location.reload()
          })()
          return new Promise<DefineComponent>(() => {})
        }
      }
      throw err
    }
  },
  setup({ el, App, props, plugin }) {
    const syncStudentPortal = (component: string) => {
      document.documentElement.toggleAttribute('data-student-portal', component.startsWith('Student/'))
    }
    syncStudentPortal(props.initialPage.component)
    router.on('navigate', ({ detail }) => syncStudentPortal(detail.page.component))
    startAnalytics()
    startInstantNav(component => pages[`./Pages/${component}.vue`]?.())
    const vueApp = createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(createPinia())
      .use(VueQueryPlugin)
      .use(ui)
      .use(PrimeVue, { theme: { preset: Aura } })
      .use(ToastService)

    vueApp.config.globalProperties.$t = (key: string, defaultText?: string) => i18n.t(key, defaultText)
    vueApp.config.globalProperties.$i18n = i18n
    vueApp.provide('i18n', i18n)

    const sentryDsn = (import.meta as any).env?.VITE_SENTRY_DSN

    if (sentryDsn) {
      // Start error/performance monitoring once the page is idle, so its ~150 KB
      // download and set-up do not compete with the first render.
      const startSentry = () => {
        import('@sentry/vue').then((Sentry) => {
          Sentry.init({
            app: vueApp,
            dsn: sentryDsn,
            integrations: [
              Sentry.browserTracingIntegration(),
            ],
            tracesSampleRate: 0.2,
          })
        }).catch(() => { })
      }
      const idle = (window as any).requestIdleCallback as undefined | ((cb: () => void, o?: { timeout: number }) => number)
      if (idle) idle(startSentry, { timeout: 4000 })
      else setTimeout(startSentry, 2000)
    }

    vueApp.config.errorHandler = (err, instance, info) => {
      console.error('Vue Runtime Error:', err, info)
      if (sentryDsn) {
        import('@sentry/vue').then((Sentry) => {
          Sentry.captureException(err, { extra: { info } })
        }).catch(() => { })
      }
    }

    vueApp.mount(el)

    // Smoothly fade out and remove initial preloader once Vue is fully mounted
    if (typeof window !== 'undefined') {
      const preloader = document.getElementById('initial-page-preloader')
      if (preloader) {
        setTimeout(() => {
          requestAnimationFrame(() => {
            preloader.style.opacity = '0'
            setTimeout(() => {
              try { preloader.remove() } catch (e) { }
            }, 260)
          })
        }, 0)
      }
    }
  },
  progress: false,
})

if (typeof window !== 'undefined') {
  // Clear any stuck progress bar on Back/Forward cache restore (pageshow)
  window.addEventListener('pageshow', () => {
    const nprogressEl = document.getElementById('nprogress')
    if (nprogressEl) {
      nprogressEl.style.transition = 'opacity 0.2s ease-out'
      nprogressEl.style.opacity = '0'
      setTimeout(() => {
        try { nprogressEl.remove() } catch (e) { }
      }, 200)
    }
  })
}
