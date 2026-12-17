<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch, type Component } from 'vue'
import { router } from '@inertiajs/vue3'
import {
  Award, Bell, BookOpen, Bot, CalendarDays, CirclePlay, ClipboardCheck, ClipboardList, Clock, Compass, FileText, FlaskConical,
  Languages, LayoutDashboard, MessagesSquare, RefreshCw, Search, Sparkles, SunMoon, TrendingUp, UserRound,
} from 'lucide-vue-next'

// Search and shortcuts (Ctrl K / ⌘K): every student page, the quick actions that used to sit in the
// top bar, and a course search for the typed text.
const props = defineProps<{ open: boolean; lang: string }>()
const emit = defineEmits<{
  'update:open': [open: boolean]
  run: [action: 'refresh' | 'theme' | 'language' | 'support' | 'tutorial']
}>()

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)

interface Entry { km: string; en: string; icon: Component; words?: string; href?: string; run?: 'refresh' | 'theme' | 'language' | 'support' | 'tutorial' }
const PAGES: Entry[] = [
  { km: 'ផ្ទាំងគ្រប់គ្រង', en: 'Dashboard', icon: LayoutDashboard, href: '/student/dashboard', words: 'overview home' },
  { km: 'វគ្គសិក្សារបស់ខ្ញុំ', en: 'My courses', icon: BookOpen, href: '/student/my-courses/enrolled', words: 'enrolled current បានចុះឈ្មោះ កំពុងរៀន' },
  { km: 'ស្វែងរកវគ្គសិក្សា', en: 'Browse courses', icon: Compass, href: '/student/browse', words: 'catalog filter ជ្រើសរើស' },
  { km: 'ឯកសារមេរៀន', en: 'Learning materials', icon: FileText, href: '/student/content', words: 'content videos pdf slides notes មាតិកា វីដេអូ ស្លាយ កំណត់ត្រា' },
  { km: 'កម្រងសំណួរ និងការវាយតម្លៃ', en: 'Quizzes and assessment', icon: ClipboardList, href: '/student/quizzes', words: 'quiz pre practice post assignments កិច្ចការ' },
  { km: 'ពិន្ទុ Quiz', en: 'Quiz scores', icon: ClipboardCheck, href: '/student/quizzes/scores', words: 'results លទ្ធផល' },
  { km: 'គន្លងសិក្សា AI', en: 'AI learning path', icon: Sparkles, href: '/student/ai-path', words: 'personalized recommendations ការណែនាំ' },
  { km: 'សួរ AI Tutor', en: 'Ask the AI tutor', icon: Bot, href: '/student/ai-tutor/chat', words: 'assistant chat english feedback ជំនួយការ គ្រូបង្រៀន' },
  { km: 'បន្ទប់អនុវត្ត', en: 'Practice lab', icon: FlaskConical, href: '/student/practice-lab', words: 'it tourism english agronomy social work ទេសចរណ៍ អង់គ្លេស កសិកម្ម ការងារសង្គម' },
  { km: 'វឌ្ឍនភាពសិក្សា', en: 'Learning progress', icon: TrendingUp, href: '/student/progress/overview', words: 'tracking badges មេដាយ' },
  { km: 'ម៉ោងសិក្សា', en: 'Learning time', icon: Clock, href: '/student/progress/learning-time', words: 'activity study hours សកម្មភាព' },
  { km: 'ប្រតិទិន', en: 'Calendar', icon: CalendarDays, href: '/student/calendar', words: 'schedule deadlines quiz dates កាលវិភាគ ថ្ងៃកំណត់' },
  { km: 'វិញ្ញាបនបត្រ', en: 'Certificates', icon: Award, href: '/student/certificates/my-certificates', words: 'download qr verify ទាញយក ផ្ទៀងផ្ទាត់' },
  { km: 'ការពិភាក្សា', en: 'Discussions', icon: MessagesSquare, href: '/student/discussions', words: 'messages questions សារ សំណួរ' },
  { km: 'ការជូនដំណឹង', en: 'Notifications', icon: Bell, href: '/student/notifications', words: 'alerts announcements សេចក្តីប្រកាស' },
  { km: 'ការកំណត់គណនី', en: 'Profile settings', icon: UserRound, href: '/student/profile?tab=personal', words: 'account academic ព័ត៌មានផ្ទាល់ខ្លួន' },
]
const ACTIONS: Entry[] = [
  { km: 'ធ្វើបច្ចុប្បន្នភាពទិន្នន័យ', en: 'Refresh data', icon: RefreshCw, run: 'refresh', words: 'reload ផ្ទុកឡើងវិញ' },
  { km: 'ប្ដូរពន្លឺ ឬងងឹត', en: 'Switch light or dark', icon: SunMoon, run: 'theme', words: 'theme mode' },
  { km: 'ប្ដូរទៅ English', en: 'Switch to Khmer', icon: Languages, run: 'language', words: 'language ភាសា khmer english ខ្មែរ' },
  { km: 'ជំនួយ AI', en: 'AI support', icon: Bot, run: 'support', words: 'help' },
  { km: 'ការណែនាំប្រើប្រាស់', en: 'Tutorial', icon: CirclePlay, run: 'tutorial', words: 'guide help' },
]

const query = ref('')
const active = ref(0)
const input = ref<HTMLInputElement | null>(null)
const list = ref<HTMLElement | null>(null)

const match = (entries: Entry[]) => {
  const q = query.value.trim().toLowerCase()
  return q ? entries.filter(e => `${e.km} ${e.en} ${e.words ?? ''}`.toLowerCase().includes(q)) : entries
}
const groups = computed(() => {
  const q = query.value.trim().slice(0, 100)
  const courses: Entry[] = q
    ? [{ km: `ស្វែងរកវគ្គសិក្សា «${q}»`, en: `Search courses for "${q}"`, icon: Search, href: `/student/browse?q=${encodeURIComponent(q)}` }]
    : []
  let index = 0
  return [
    { label: t('ទំព័រ', 'Pages'), entries: match(PAGES) },
    { label: t('សកម្មភាពរហ័ស', 'Quick actions'), entries: match(ACTIONS) },
    { label: t('វគ្គសិក្សា', 'Courses'), entries: courses },
  ].filter(g => g.entries.length).map(g => ({ ...g, entries: g.entries.map(entry => ({ entry, index: index++ })) }))
})
const flat = computed(() => groups.value.flatMap(g => g.entries.map(e => e.entry)))
watch(query, () => { active.value = 0 })

const close = () => emit('update:open', false)
const choose = (entry?: Entry) => {
  if (!entry) return
  close()
  if (entry.href) router.visit(entry.href)
  else if (entry.run) emit('run', entry.run)
}
const move = (step: number) => {
  const total = flat.value.length
  if (!total) return
  active.value = (active.value + step + total) % total
  nextTick(() => list.value?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' }))
}

let returnTo: HTMLElement | null = null
watch(() => props.open, async (open) => {
  if (open) {
    returnTo = document.activeElement as HTMLElement | null
    query.value = ''
    active.value = 0
    await nextTick()
    input.value?.focus()
  } else {
    returnTo?.focus?.()
    returnTo = null
  }
})
const onKeydown = (e: KeyboardEvent) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    emit('update:open', !props.open)
  } else if (props.open && e.key === 'Escape') {
    close()
  }
}
onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Transition name="ds-fade">
    <div
      v-if="open"
      class="ds fixed inset-0 z-[60] flex items-start justify-center bg-scrim px-4 pt-16 sm:pt-24"
      @pointerdown.self="close"
    >
      <div
        role="dialog"
        aria-modal="true"
        :aria-label="t('ស្វែងរក', 'Search')"
        class="flex max-h-[min(32rem,75dvh)] w-full max-w-xl flex-col overflow-hidden rounded-card border border-line bg-surface shadow-modal"
      >
        <div class="flex h-12 shrink-0 items-center gap-3 border-b border-line px-4">
          <Search class="text-ink-soft" aria-hidden="true" />
          <input
            ref="input"
            v-model="query"
            type="text"
            role="combobox"
            aria-controls="palette-list"
            aria-expanded="true"
            :aria-activedescendant="flat.length ? `palette-${active}` : undefined"
            :aria-label="t('ស្វែងរក', 'Search')"
            :placeholder="t('ស្វែងរកទំព័រ ឬវគ្គសិក្សា', 'Search pages or courses')"
            class="h-full min-w-0 flex-1 bg-transparent text-body text-ink outline-none placeholder:text-ink-muted placeholder:opacity-100!"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.enter.prevent="choose(flat[active])"
            @keydown.tab.prevent
          />
          <kbd class="rounded bg-fill px-2 font-[inherit] text-caption text-ink-soft">Esc</kbd>
        </div>

        <div id="palette-list" ref="list" role="listbox" :aria-label="t('លទ្ធផល', 'Results')" class="overflow-y-auto overscroll-contain p-2">
          <div v-for="group in groups" :key="group.label" role="group" :aria-label="group.label" class="mb-2 last:mb-0">
            <p class="px-2 py-1 text-caption text-ink-muted" aria-hidden="true">{{ group.label }}</p>
            <div
              v-for="{ entry, index } in group.entries"
              :id="`palette-${index}`"
              :key="entry.en"
              role="option"
              :aria-selected="index === active"
              :class="['flex h-10 cursor-pointer items-center gap-3 rounded-control px-2 text-body', index === active ? 'bg-fill text-ink' : 'text-ink']"
              @pointermove="active = index"
              @click="choose(entry)"
            >
              <component :is="entry.icon" class="text-ink-soft" aria-hidden="true" />
              <span class="truncate">{{ t(entry.km, entry.en) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>
