<script setup lang="ts">
import { computed } from 'vue'
import { i18n } from '@/Services/i18n'

// The frame of the pages before the dashboard: the logo, the language, and the page in the middle.
const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const setLanguage = (lang: 'km' | 'en') => { i18n.setLanguage(lang); i18n.chosen = true }
</script>

<template>
  <div class="dashboard-shell round-ui flex min-h-screen flex-col bg-(--d-canvas) text-(color:--d-ink) notranslate" style="background-image: none" translate="no" data-welcome>
    <header class="mx-auto flex w-full max-w-[1100px] items-center justify-between gap-4 px-4 py-5 sm:px-6">
      <img :src="'/images/elms-logo.svg'" alt="E-LMS" width="52" height="52" class="size-[52px] shrink-0" />
      <div role="group" :aria-label="t('ភាសា', 'Language')" class="flex shrink-0 gap-1 rounded-full border border-(--d-line) bg-(--d-panel) p-1"><button v-for="row in [{ key: 'km' as const, name: 'ខ្មែរ' }, { key: 'en' as const, name: 'English' }]" :key="row.key" type="button" :aria-pressed="km === (row.key === 'km')" :data-lang="row.key" class="flex h-10 cursor-pointer items-center gap-2 rounded-full pl-2.5 pr-4 text-sm" :class="km === (row.key === 'km') ? 'bg-(--d-raised) text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="setLanguage(row.key)"><img :src="`/images/flags/${row.key}.svg`" alt="" class="size-5 rounded-full object-cover" />{{ row.name }}</button></div>
    </header>

    <main class="mx-auto flex w-full max-w-[1100px] flex-1 flex-col items-center justify-center px-4 pb-14 pt-2 sm:px-6">
      <slot />
    </main>
  </div>
</template>
