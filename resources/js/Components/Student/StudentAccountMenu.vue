<script setup lang="ts">
// Profile menu in the top bar. Language, appearance (Light / Dark / System), help and the
// current term live here, so the top bar itself stays at four controls.
// A disclosure panel: every control is a real button or link, reachable with Tab;
// Escape closes it and returns focus to the trigger (handled by the layout).
import { nextTick, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import {
  Award, BookOpen, Bot, Camera, CalendarRange, LogOut, Monitor, Moon, PlayCircle, Sun, UserRound,
} from 'lucide-vue-next'
import type { ThemePreference } from '@/composables/useTheme'
import { tr } from '@/utils/tr'
import { latinDigits } from '@/utils/format'

const props = defineProps<{
  open: boolean
  name: string
  studentId: string
  program?: string
  avatarUrl?: string | null
  initials: string
  term?: string | null
  lang: 'km' | 'en'
  theme: ThemePreference
  enrolledCount: number
}>()

const emit = defineEmits<{
  close: []
  setLang: [lang: 'km' | 'en']
  setTheme: [theme: ThemePreference]
  changePhoto: []
  aiSupport: []
  tutorial: []
  logout: []
}>()

const panel = ref<HTMLElement | null>(null)
const avatarError = ref(false)
watch(() => props.avatarUrl, () => { avatarError.value = false })

// Move focus into the menu when it opens, so keyboard users start inside it.
watch(() => props.open, async (open) => {
  if (!open) return
  await nextTick()
  panel.value?.querySelector<HTMLElement>('a, button')?.focus()
})

const themes: Array<{ value: ThemePreference; icon: any; key: string }> = [
  { value: 'light', icon: Sun, key: 'shell.themeLight' },
  { value: 'dark', icon: Moon, key: 'shell.themeDark' },
  { value: 'system', icon: Monitor, key: 'shell.themeSystem' },
]
const langs: Array<{ value: 'km' | 'en'; label: string }> = [
  { value: 'km', label: 'ខ្មែរ' },
  { value: 'en', label: 'English' },
]

const row = 'flex items-center gap-3 w-full min-h-11 px-3 rounded-control text-label text-fg hover:bg-hover text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-primary focus-visible:-outline-offset-2'
const segment = 'flex-1 inline-flex items-center justify-center gap-1.5 min-h-9 pointer-coarse:min-h-11 px-2 rounded-[6px] text-caption font-medium cursor-pointer focus-visible:outline-2 focus-visible:outline-primary'
</script>

<template>
  <Transition
    enter-active-class="transition duration-150 ease-ds"
    enter-from-class="opacity-0 -translate-y-1"
    leave-active-class="transition duration-150 ease-ds"
    leave-to-class="opacity-0 -translate-y-1"
  >
    <div
      v-if="open"
      ref="panel"
      data-topbar="account-panel"
      class="fixed left-3 right-3 top-[68px] sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-80 z-50 max-h-[calc(100dvh-84px)] overflow-y-auto rounded-card bg-surface border border-border shadow-overlay text-fg"
      @click.stop
      @keydown.esc.stop="emit('close')"
    >
      <!-- Who is signed in -->
      <div class="flex items-center gap-3 p-4">
        <img
          v-if="avatarUrl && !avatarError"
          :src="avatarUrl"
          alt=""
          class="w-11 h-11 rounded-full object-cover shrink-0"
          @error="avatarError = true"
        />
        <span
          v-else
          class="w-11 h-11 rounded-full flex items-center justify-center text-label font-semibold bg-primary-soft text-primary shrink-0"
          aria-hidden="true"
        >{{ initials }}</span>
        <div class="min-w-0">
          <p class="text-label font-semibold truncate">{{ name }}</p>
          <p class="text-caption text-fg-muted truncate tabular-nums">{{ tr('shell.studentId') }} {{ latinDigits(studentId) }}</p>
          <p v-if="program" class="text-caption text-fg-muted truncate">{{ program }}</p>
        </div>
      </div>

      <div v-if="term" class="mx-4 mb-3 flex items-start gap-2.5 px-3 py-2 rounded-control bg-surface-2">
        <CalendarRange class="w-4 h-4 mt-1 shrink-0 text-fg-secondary" aria-hidden="true" />
        <div class="min-w-0">
          <p class="text-caption text-fg-muted">{{ tr('shell.term') }}</p>
          <p class="text-caption font-medium text-fg">{{ latinDigits(term) }}</p>
        </div>
      </div>

      <div class="px-2 pb-2 border-b border-border">
        <Link href="/student/profile?tab=personal" :class="row" @click="emit('close')">
          <UserRound class="w-[18px] h-[18px] text-fg-secondary shrink-0" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate">{{ tr('shell.profileSettings') }}</span>
        </Link>
        <Link href="/student/my-courses/enrolled" :class="row" @click="emit('close')">
          <BookOpen class="w-[18px] h-[18px] text-fg-secondary shrink-0" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate">{{ tr('shell.myCourses') }}</span>
          <span class="text-caption text-fg-muted tabular-nums">{{ enrolledCount }}</span>
        </Link>
        <Link href="/student/certificates/my-certificates" :class="row" @click="emit('close')">
          <Award class="w-[18px] h-[18px] text-fg-secondary shrink-0" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate">{{ tr('shell.myCertificates') }}</span>
        </Link>
        <button type="button" :class="row" @click="emit('changePhoto')">
          <Camera class="w-[18px] h-[18px] text-fg-secondary shrink-0" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate">{{ tr('shell.changePhoto') }}</span>
        </button>
      </div>

      <!-- Language and appearance -->
      <div class="p-4 space-y-3 border-b border-border">
        <div>
          <p :id="'acct-lang'" class="text-caption text-fg-muted mb-1.5">{{ tr('shell.language') }}</p>
          <div role="radiogroup" aria-labelledby="acct-lang" class="flex gap-1 p-1 rounded-control bg-surface-2">
            <button
              v-for="l in langs"
              :key="l.value"
              type="button"
              role="radio"
              :aria-checked="lang === l.value"
              :lang="l.value"
              :class="[segment, lang === l.value ? 'bg-surface text-fg shadow-card' : 'text-fg-secondary hover:text-fg']"
              @click="lang !== l.value && emit('setLang', l.value)"
            >{{ l.label }}</button>
          </div>
        </div>
        <div>
          <p :id="'acct-theme'" class="text-caption text-fg-muted mb-1.5">{{ tr('shell.theme') }}</p>
          <div role="radiogroup" aria-labelledby="acct-theme" class="flex gap-1 p-1 rounded-control bg-surface-2">
            <button
              v-for="t in themes"
              :key="t.value"
              type="button"
              role="radio"
              :aria-checked="theme === t.value"
              :data-theme-option="t.value"
              :class="[segment, theme === t.value ? 'bg-surface text-fg shadow-card' : 'text-fg-secondary hover:text-fg']"
              @click="emit('setTheme', t.value)"
            >
              <component :is="t.icon" class="w-4 h-4 shrink-0" aria-hidden="true" />
              <span class="truncate">{{ tr(t.key) }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Help -->
      <div class="px-2 py-2 border-b border-border">
        <button type="button" :class="row" @click="emit('aiSupport')">
          <Bot class="w-[18px] h-[18px] text-fg-secondary shrink-0" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate">{{ tr('shell.aiSupport') }}</span>
        </button>
        <button type="button" :class="row" @click="emit('tutorial')">
          <PlayCircle class="w-[18px] h-[18px] text-fg-secondary shrink-0" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate">{{ tr('shell.tutorial') }}</span>
        </button>
      </div>

      <div class="p-2">
        <button type="button" :class="[row, 'text-danger hover:bg-danger-soft']" data-topbar="logout" @click="emit('logout')">
          <LogOut class="w-[18px] h-[18px] shrink-0" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate font-medium">{{ tr('shell.logout') }}</span>
        </button>
      </div>
    </div>
  </Transition>
</template>
