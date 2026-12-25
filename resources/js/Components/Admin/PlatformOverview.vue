<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { isInstalled } from '@/offline/install'

// How E-LMS is built and which parts are really on. Server facts come from the
// server; the connection and the offline app are read from this browser.
const props = defineProps<{
  platform: { database: string; cdn: boolean; ga4: boolean; gtm: boolean; turnstile: boolean | null }
  t: (km: string, en: string) => string
}>()
const protocol = ref('')
const offlineReady = ref(false)

onMounted(async () => {
  const nav = performance.getEntriesByType('navigation')[0] as PerformanceNavigationTiming | undefined
  protocol.value = { h3: 'HTTP/3', h2: 'HTTP/2' }[nav?.nextHopProtocol || ''] || ''
  try {
    offlineReady.value = !!(await navigator.serviceWorker?.getRegistration())?.active
  } catch { /* private windows may refuse */ }
})

const db = computed(() => (props.platform.database === 'pgsql' ? { name: 'PostgreSQL', logo: 'postgresql' } : { name: 'MySQL', logo: 'mysql' }))
const nodes = computed(() => ({
  top: [{ name: 'Web', logo: 'vue' }, { name: 'Mobile', logo: 'pwa' }],
  bottom: [{ name: 'Security', logo: 'cloudflare' }, { name: 'Database', logo: db.value.logo }],
}))

type State = 'on' | 'off' | 'warn'
const items = computed(() => {
  const p = props.platform
  const { t } = props
  const using = t('កំពុងប្រើ', 'In use')
  const needsId = t('ត្រូវការ ID ក្នុង Render', 'Needs an ID on Render')
  return [
    { name: 'Vue.js', logo: 'vue', group: 'Frontend', note: using, state: 'on' },
    { name: 'TypeScript', logo: 'typescript', group: 'Frontend', note: using, state: 'on' },
    { name: 'Laravel', logo: 'laravel', group: 'Backend', note: using, state: 'on' },
    { ...db.value, group: 'Database', note: using, state: 'on' },
    { name: 'Cloudflare', logo: 'cloudflare', group: 'CDN', note: p.cdn ? using : t('មិនឆ្លងកាត់ការតភ្ជាប់នេះ', 'Not on this connection'), state: p.cdn ? 'on' : 'off' },
    p.turnstile === true
      ? { name: 'Turnstile', logo: 'cloudflare', group: 'Login', note: t('កំពុងពិនិត្យការចូល', 'Checking logins'), state: 'on' }
      : p.turnstile === false
        ? { name: 'Turnstile', logo: 'cloudflare', group: 'Login', note: t('Secret Key មិនត្រឹមត្រូវ', 'Secret key is not valid'), state: 'warn' }
        : { name: 'Turnstile', logo: 'cloudflare', group: 'Login', note: t('មិនទាន់មានការចូលឲ្យពិនិត្យ', 'No login checked yet'), state: 'off' },
    { name: 'PWA', logo: 'pwa', group: 'App', note: isInstalled.value ? t('បានដំឡើង', 'Installed') : offlineReady.value ? t('ដំណើរការក្នុង Browser នេះ', 'Active in this browser') : t('មិនទាន់ដំណើរការ', 'Not active in this browser'), state: isInstalled.value || offlineReady.value ? 'on' : 'off' },
    { name: 'Open Graph', logo: 'open-graph', group: t('ចែករំលែកតំណ', 'Link previews'), note: using, state: 'on' },
    { name: 'Google Analytics', logo: 'ga4', group: 'Analytics', note: p.ga4 ? using : p.gtm ? t('ដាក់តាម Tag Manager', 'Set inside Tag Manager') : needsId, state: p.ga4 ? 'on' : 'off' },
    { name: 'Tag Manager', logo: 'gtm', group: 'Analytics', note: p.gtm ? using : needsId, state: p.gtm ? 'on' : 'off' },
    protocol.value && { name: protocol.value, logo: '', group: t('ការតភ្ជាប់', 'Connection'), note: t('Browser នេះកំពុងប្រើ', 'Used by this browser'), state: 'on' },
  ].filter(Boolean) as Array<{ name: string; logo: string; group: string; note: string; state: State }>
})
const NODE = 'flex h-10 items-center gap-2 rounded-xl border bg-white px-2.5 text-[13px] font-medium text-slate-900 dark:bg-slate-900 dark:text-white'
const DOT: Record<State, string> = { on: 'bg-emerald-500', off: 'bg-slate-400', warn: 'bg-amber-500' }
</script>

<template>
  <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900" aria-labelledby="platform-title">
    <h2 id="platform-title" class="text-base font-bold leading-relaxed text-slate-900 dark:text-white">{{ t('បច្ចេកវិទ្យារបស់ E-LMS', 'What E-LMS runs on') }}</h2>
    <div class="mt-4 grid gap-6 lg:grid-cols-[300px_minmax(0,1fr)] lg:items-center">
      <div class="mx-auto w-full max-w-[300px] rounded-xl bg-slate-50 p-4 dark:bg-slate-800/50" role="img" :aria-label="t('Web និង Mobile ភ្ជាប់ទៅ API ដែលភ្ជាប់ទៅ Security និង Database', 'Web and Mobile connect to the API, which connects to Security and Database')">
        <div class="grid grid-cols-2 gap-3"><span v-for="n in nodes.top" :key="n.name" :class="[NODE, 'border-slate-300 dark:border-slate-600']"><img :src="`/images/tech/${n.logo}.svg`" alt="" class="logo" />{{ n.name }}</span></div>
        <svg viewBox="0 0 236 28" class="block w-full stroke-slate-400 dark:stroke-slate-500" fill="none"><path d="M56 0V7Q56 14 63 14H111Q118 14 118 21V28M180 0V7Q180 14 173 14H125Q118 14 118 21" /></svg>
        <span :class="[NODE, 'mx-auto w-[118px] border-blue-500']"><img :src="'/images/tech/laravel.svg'" alt="" class="logo" />API</span>
        <svg viewBox="0 0 236 28" class="block w-full stroke-slate-400 dark:stroke-slate-500" fill="none"><path d="M118 0V7Q118 14 111 14H63Q56 14 56 21V28M118 7Q118 14 125 14H173Q180 14 180 21V28" /></svg>
        <div class="grid grid-cols-2 gap-3"><span v-for="n in nodes.bottom" :key="n.name" :class="[NODE, 'border-slate-300 dark:border-slate-600']"><img :src="`/images/tech/${n.logo}.svg`" alt="" class="logo" />{{ n.name }}</span></div>
      </div>
      <ul class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
        <li v-for="item in items" :key="item.name" class="flex min-w-0 items-center gap-3">
          <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white dark:border-slate-700">
            <img v-if="item.logo" :src="`/images/tech/${item.logo}.svg`" alt="" loading="lazy" decoding="async" class="size-6 object-contain" />
            <span v-else class="text-sm font-bold text-slate-900" aria-hidden="true">H{{ item.name.slice(5, 6) }}</span>
          </span>
          <span class="min-w-0 text-[13px] leading-relaxed">
            <span class="block truncate font-semibold text-slate-900 dark:text-white">{{ item.name }} <span class="font-normal text-slate-500 dark:text-slate-400">· {{ item.group }}</span></span>
            <span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><span class="size-2 shrink-0 rounded-full" :class="DOT[item.state]" aria-hidden="true"></span><span class="truncate">{{ item.note }}</span></span>
          </span>
        </li>
      </ul>
    </div>
  </section>
</template>

<style scoped>
.logo { width: 24px; height: 24px; padding: 3px; border-radius: 7px; background: #fff; object-fit: contain; }
</style>
