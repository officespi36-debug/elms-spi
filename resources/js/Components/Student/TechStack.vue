<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import DashSection from './DashSection.vue'
import { canInstall, installApp, isInstalled } from '@/offline/install'
import type { PlatformInfo } from './platform'

// Only what is really in use: server facts come from the server, the connection
// and the offline app are read from this browser.
const props = defineProps<{ platform: PlatformInfo; lang: 'km' | 'en' }>()
const km = computed(() => props.lang === 'km')
const protocol = ref('')
const offlineReady = ref(false)

onMounted(async () => {
  const nav = performance.getEntriesByType('navigation')[0] as PerformanceNavigationTiming | undefined
  protocol.value = { h3: 'HTTP/3', h2: 'HTTP/2' }[nav?.nextHopProtocol || ''] || ''
  try {
    offlineReady.value = !!(await navigator.serviceWorker?.getRegistration())?.active
  } catch { /* private windows may refuse */ }
})

const items = computed(() => {
  const p = props.platform
  const t = (k: string, e: string) => (km.value ? k : e)
  return [
    { name: 'Vue.js', logo: 'vue', group: 'JS framework' },
    { name: 'TypeScript', logo: 'typescript', group: t('ភាសាកូដ', 'Language') },
    { name: 'Laravel', logo: 'laravel', group: 'Backend' },
    p.database === 'pgsql' ? { name: 'PostgreSQL', logo: 'postgresql', group: 'Database' } : { name: 'MySQL', logo: 'mysql', group: 'Database' },
    p.turnstile && { name: 'Turnstile', logo: 'cloudflare', group: t('សុវត្ថិភាពពេលចូល', 'Login security') },
    p.cdn && { name: 'Cloudflare', logo: 'cloudflare', group: 'CDN' },
    { name: 'PWA', logo: 'pwa', install: canInstall.value, group: isInstalled.value ? t('បានដំឡើងជា App', 'Installed as an app') : canInstall.value ? t('ចុចដើម្បីដំឡើង App', 'Click to install the app') : offlineReady.value ? t('ដំណើរការក្នុង Browser នេះ', 'Active in this browser') : 'Web App' },
    { name: 'Open Graph', logo: 'open-graph', group: t('រូបពេលចែករំលែកតំណ', 'Link previews') },
    protocol.value && { name: protocol.value, logo: '', group: t('ការតភ្ជាប់របស់អ្នក', 'Your connection') },
    p.ga4 && { name: 'Google Analytics', logo: 'ga4', group: 'Analytics' },
    p.gtm && { name: 'Tag Manager', logo: 'gtm', group: 'Tag manager' },
  ].filter(Boolean) as Array<{ name: string; logo: string; group: string; install?: boolean }>
})
</script>

<template>
  <DashSection :title="km ? 'បច្ចេកវិទ្យារបស់ E-LMS' : 'What E-LMS runs on'">
    <ul class="grid grid-cols-1 gap-x-6 gap-y-5 min-[420px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
      <li v-for="item in items" :key="item.name" class="min-w-0">
        <component :is="item.install ? 'button' : 'div'" v-bind="item.install ? { type: 'button', onClick: installApp } : {}" class="flex w-full min-w-0 items-center gap-3.5 rounded-[13px] text-left">
        <span class="grid size-12 shrink-0 place-items-center rounded-[13px] border border-(color:--d-line-strong) bg-white">
          <img v-if="item.logo" :src="`/images/tech/${item.logo}.svg`" alt="" loading="lazy" decoding="async" class="size-7 object-contain" />
          <span v-else class="text-[15px] font-bold text-[#17181b]" aria-hidden="true">H{{ item.name.slice(5, 6) }}</span>
        </span>
        <span class="min-w-0">
          <span class="block truncate text-[15px] leading-relaxed text-(color:--d-ink)">{{ item.name }}</span>
          <span class="block truncate text-[13px] leading-relaxed " :class="item.install ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ item.group }}</span>
        </span>
        </component>
      </li>
    </ul>
  </DashSection>
</template>
