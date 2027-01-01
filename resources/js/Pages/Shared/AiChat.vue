<script setup lang="ts">
// A chat with E-LMS AI that a student shared. Anybody with the link can read it; nothing here says who the student is.
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import { ArrowRight, Moon, Sun } from 'lucide-vue-next'
import AnswerView from '@/Components/Student/Ai/AnswerView.vue'
import { workspaces } from '@/Components/Student/Ai/modes'
import { glyph, isKm, t } from '@/Components/Student/Lab/work'
import { useTheme } from '@/composables/useTheme'
import { i18n } from '@/Services/i18n'
import type { Message, Mode } from '@/Components/Student/Ai/chat'

const props = defineProps<{ title: string; mode: Mode; messages: (Message & { had_image: boolean })[] }>()
const { isDark, toggleTheme } = useTheme()
const space = computed(() => workspaces().find(row => row.key === props.mode) ?? workspaces()[0])
</script>

<template>
  <Head :title="title" />
  <div class="ai-root calendar-shell min-h-dvh bg-(--d-panel) text-(color:--d-ink) notranslate" translate="no" data-shared>
    <header class="sticky top-0 z-10 border-b border-(--d-line) bg-(--d-panel)"><div class="mx-auto flex h-16 max-w-[1040px] items-center gap-2 px-4 sm:px-6"><a href="/" class="flex min-w-0 flex-1 items-center gap-3"><img :src="'/images/elms-logo.svg'" alt="" width="40" height="40" class="size-10 shrink-0 rounded-full" /><span class="truncate text-[15px] font-medium">E-LMS AI</span></a><button type="button" class="h-10 cursor-pointer rounded-lg px-3 text-sm hover:bg-(--d-raised)" @click="i18n.setLanguage(isKm() ? 'en' : 'km')">{{ isKm() ? 'English' : 'ខ្មែរ' }}</button><button type="button" class="grid size-10 cursor-pointer place-items-center rounded-lg hover:bg-(--d-raised)" :aria-label="t('ប្តូរពន្លឺ', 'Change theme')" @click="toggleTheme()"><Sun v-if="isDark" class="size-5" aria-hidden="true" /><Moon v-else class="size-5" aria-hidden="true" /></button></div></header>
    <main class="mx-auto max-w-[1040px] px-4 pb-16 pt-8 sm:px-6">
      <h1 class="text-[22px] leading-relaxed [overflow-wrap:anywhere] sm:text-[28px]">{{ title }}</h1>
      <p class="mt-1.5 flex items-center gap-2 text-[14px] leading-relaxed text-(color:--d-muted)"><img :src="glyph(space.image)" alt="" width="18" height="18" class="size-[18px]" />{{ space.name }} · {{ t('ការសន្ទនាដែលនិស្សិតម្នាក់បានចែករំលែក', 'A chat shared by a student') }}</p>
      <div class="mt-8 space-y-8">
        <template v-for="message in messages" :key="message.id">
          <div v-if="message.role === 'user'" class="flex flex-col items-end gap-1.5"><p v-if="message.had_image" class="text-[13px] text-(color:--d-muted)">{{ t('មានភ្ជាប់រូបភាព (មិនបង្ហាញ)', 'With a picture (not shown)') }}</p><p class="max-w-[min(85%,620px)] whitespace-pre-wrap rounded-[18px_18px_5px_18px] bg-(--d-raised) px-4 py-2.5 text-[15.5px] leading-[1.75] [overflow-wrap:anywhere]">{{ message.body }}</p></div>
          <AnswerView v-else :message="message" plain />
        </template>
      </div>
      <div class="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-(--d-line) pt-6"><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ចង់សួរ E-LMS AI ដោយខ្លួនឯង?', 'Want to ask E-LMS AI yourself?') }}</p><a href="/student/ai-tutor/chat" class="dash-solid h-11 px-5 text-[15px]">{{ t('បើក E-LMS AI', 'Open E-LMS AI') }}<ArrowRight class="size-4" aria-hidden="true" /></a></div>
    </main>
  </div>
</template>

<style>
.ai-root { --ai: #2563eb; --d-accent: var(--ai); --d-accent-fill: #2563eb; --d-accent-hover: #1d4fc4; }
.dark .ai-root { --ai: #5b9cf0; --d-accent: var(--ai); --d-accent-fill: #2f6bd0; --d-accent-hover: #3a78de; }
.ai-root :is(.dash-solid, .dash-outline) { border-radius: 999px; }
</style>
