<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useLanguage } from '@/Services/i18n'

defineProps<{ active: 'all' | 'saved' | 'history' | 'certificates' }>()
const { currentLang } = useLanguage()
const TABS = [
  { key: 'all', href: '/student/my-courses/enrolled', kh: 'វគ្គទាំងអស់', en: 'All courses' },
  { key: 'saved', href: '/student/my-courses/wishlist', kh: 'បានរក្សាទុក', en: 'Saved' },
  { key: 'history', href: '/student/my-courses/enrolled?tab=history', kh: 'ប្រវត្តិរៀន', en: 'History' },
  { key: 'certificates', href: '/student/my-courses/enrolled?tab=certificates', kh: 'វិញ្ញាបនបត្រ', en: 'Certificates' },
] as const
// On a narrow phone the open tab may start outside the screen.
const bar = ref<HTMLElement | null>(null)
onMounted(() => {
  const tab = bar.value?.querySelector<HTMLElement>('[aria-current]')
  if (tab && bar.value) bar.value.scrollLeft = tab.offsetLeft - (bar.value.clientWidth - tab.offsetWidth) / 2
})
</script>

<template>
  <nav ref="bar" class="no-scrollbar relative -mx-3 mt-2 overflow-x-auto px-3 sm:mx-0 sm:px-0" :aria-label="currentLang === 'km' ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My courses'">
    <div class="flex min-w-max border-b border-(color:--d-line)">
      <Link v-for="tab in TABS" :key="tab.key" :href="tab.href" prefetch="hover" cache-for="30s" :data-tab="tab.key" :aria-current="tab.key === active ? 'page' : undefined" class="nav-motion -mb-px flex h-12 items-center whitespace-nowrap border-b-[3px] px-4 text-[15px] font-medium transition-colors sm:px-5" :class="tab.key === active ? 'border-(color:--d-accent) text-(color:--d-accent)' : 'border-transparent text-(color:--d-ink) hover:border-(color:--d-line-strong)'">{{ currentLang === 'km' ? tab.kh : tab.en }}</Link>
    </div>
  </nav>
</template>
