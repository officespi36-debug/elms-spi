<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ChevronRight, Languages, LogOut, Moon, Search, Sun, X } from 'lucide-vue-next'
import NavIcon from '@/Components/Student/NavIcon.vue'
import { canOpen, studentNavFor } from '@/Components/Student/studentNav'
import { addRecent, forgetRecent, readRecent, type RecentPage, type RecentType } from './recentPages'

// Search over every page (Ctrl K): what the student opened last, the pages of the menu, and courses,
// lessons, tasks and files from the database. A ">" in front lists things to do instead.
export type SearchCommand = 'theme' | 'language' | 'ai' | 'tutorial' | 'logout'
const props = defineProps<{ lang: string; dark: boolean; userId?: number; allowed: string[] | null }>()
const emit = defineEmits<{ close: []; run: [command: SearchCommand] }>()

type Kind = RecentType | 'page'
interface Hit { key: string; type: RecentType; title_en: string; title_km: string; note_en: string; note_km: string; href: string }
interface Row { key: string; title: string; note: string; href?: string; image?: string; nav?: string; icon?: any; command?: SearchCommand; recent?: RecentPage; keep?: { type: RecentType; note: string } }

const km = computed(() => props.lang === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const GLYPHS: Record<RecentType, string> = { course: 'courses', lesson: 'lesson', quiz: 'quiz', assignment: 'assignment', file: 'results' }
const kinds = computed<Array<{ id: Kind | 'all'; name: string }>>(() => [
  { id: 'all', name: t('ទាំងអស់', 'All') },
  { id: 'course', name: t('វគ្គសិក្សា', 'Courses') },
  { id: 'lesson', name: t('មេរៀន', 'Lessons') },
  { id: 'assignment', name: t('កិច្ចការ', 'Assignments') },
  { id: 'quiz', name: t('កម្រងសំណួរ', 'Quizzes') },
  { id: 'file', name: t('ឯកសារ', 'Files') },
  { id: 'page', name: t('ទំព័រ', 'Pages') },
])
const kindName = (id: Kind) => kinds.value.find(k => k.id === id)!.name

const query = ref('')
const kind = ref<Kind | 'all'>('all')
const at = ref(0)
const input = ref<HTMLInputElement | null>(null)
const list = ref<HTMLElement | null>(null)
const recent = ref<RecentPage[]>(readRecent(props.userId))
const words = computed(() => query.value.trim())
const commanding = computed(() => words.value.startsWith('>'))

// --- Database results, asked for while the student types ---
const hits = ref<Hit[]>([])
const state = ref<'idle' | 'loading' | 'ready' | 'failed'>('idle')
let timer: ReturnType<typeof setTimeout> | undefined
let request: AbortController | undefined
watch(words, (text) => {
  clearTimeout(timer)
  request?.abort()
  if (text.length < 2 || text.startsWith('>')) {
    hits.value = []
    state.value = 'idle'
    return
  }
  state.value = 'loading'
  timer = setTimeout(async () => {
    const mine = new AbortController()
    request = mine
    try {
      const response = await fetch(`/student/api/search?q=${encodeURIComponent(text.slice(0, 100))}`, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: mine.signal })
      if (!response.ok) throw new Error('Search')
      hits.value = (await response.json()).results
      state.value = 'ready'
    } catch {
      if (mine.signal.aborted) return
      hits.value = []
      state.value = 'failed'
    }
  }, 250)
})

// --- Rows ---
const ago = (time: number) => {
  const minutes = Math.max(0, Math.round((Date.now() - time) / 60_000))
  if (minutes < 1) return t('អម្បាញ់មិញ', 'now')
  if (minutes < 60) return t(`${minutes} នាទី`, `${minutes}m`)
  if (minutes < 1440) return t(`${Math.round(minutes / 60)} ម៉ោង`, `${Math.round(minutes / 60)}h`)
  return t(`${Math.round(minutes / 1440)} ថ្ងៃ`, `${Math.round(minutes / 1440)}d`)
}
const has = (...texts: string[]) => texts.some(text => text.toLowerCase().includes(words.value.toLowerCase()))
const pages = computed<Row[]>(() => {
  const menu = studentNavFor(props.allowed).flatMap(item => (item.children ?? [item]).map(page => ({ page, parent: item.children ? item : null })))
    .filter(({ page, parent }) => !words.value || has(page.name, page.khName, parent?.name ?? '', parent?.khName ?? ''))
    .map(({ page, parent }) => ({ key: page.key, title: t(page.khName, page.name), note: parent ? t(parent.khName, parent.name) : '', href: page.href!, nav: page.key }))
  const browse = { key: 'browse', title: t('ជ្រើសរើសវគ្គសិក្សាថ្មី', 'Browse courses'), note: t('ការសិក្សារបស់ខ្ញុំ', 'My Learning'), href: '/student/browse', nav: 'myCourses' }
  if (canOpen(browse.href, props.allowed) && (!words.value || has('Browse courses', 'ជ្រើសរើសវគ្គសិក្សាថ្មី'))) menu.splice(1, 0, browse)
  return menu
})
const commands = computed<Row[]>(() => {
  const all: Row[] = [
    { key: 'c-theme', command: 'theme', icon: props.dark ? Sun : Moon, title: props.dark ? t('ប្តូរទៅផ្ទៃភ្លឺ', 'Switch to light mode') : t('ប្តូរទៅផ្ទៃងងឹត', 'Switch to dark mode'), note: '' },
    { key: 'c-language', command: 'language', icon: Languages, title: t('ប្តូរទៅភាសាអង់គ្លេស', 'Switch to Khmer'), note: t('Switch to English', 'ប្តូរទៅភាសាខ្មែរ') },
    { key: 'c-ai', command: 'ai', image: '/images/glyphs/ai.svg', title: t('សួរជំនួយ AI', 'Ask AI Support'), note: '' },
    { key: 'c-tutorial', command: 'tutorial', image: '/images/glyphs/play.svg', title: t('មើលការណែនាំប្រើប្រាស់', 'Show how to use E-LMS'), note: '' },
    { key: 'c-logout', command: 'logout', icon: LogOut, title: t('ចាកចេញពីគណនី', 'Log out'), note: '' },
  ]
  const text = words.value.slice(1).trim().toLowerCase()
  return text ? all.filter(row => `${row.title} ${row.note}`.toLowerCase().includes(text)) : all
})
const sections = computed(() => {
  if (commanding.value) return [{ key: 'commands', name: t('ពាក្យបញ្ជា', 'Commands'), rows: commands.value }]
  const wanted = (type: Kind) => kind.value === 'all' || kind.value === type
  const groups: Array<{ key: string; name: string; rows: Row[] }> = []
  if (words.value) {
    groups.push({
      key: 'hits', name: t('លទ្ធផល', 'Results'),
      rows: hits.value.filter(hit => wanted(hit.type)).map(hit => ({
        key: hit.key, title: t(hit.title_km, hit.title_en), note: [kindName(hit.type), t(hit.note_km, hit.note_en)].filter(Boolean).join(' · '),
        href: hit.href, image: `/images/glyphs/${GLYPHS[hit.type]}.svg`, keep: { type: hit.type, note: hit.type === 'course' ? '' : t(hit.note_km, hit.note_en) },
      })),
    })
  } else {
    groups.push({
      key: 'recent', name: t('ទើបបើក', 'Recently opened'),
      rows: recent.value.filter(p => wanted(p.type) && canOpen(p.href, props.allowed)).slice(0, 5).map(p => ({
        key: `r-${p.href}`, title: p.title, note: [kindName(p.type), p.note].filter(Boolean).join(' · '), href: p.href, image: `/images/glyphs/${GLYPHS[p.type]}.svg`, recent: p,
      })),
    })
  }
  if (wanted('page')) groups.push({ key: 'pages', name: t('ទំព័រ', 'Pages'), rows: pages.value })
  return groups.filter(group => group.rows.length)
})
const rows = computed(() => sections.value.flatMap(section => section.rows))
const indexOf = (row: Row) => rows.value.indexOf(row)
const status = computed(() => {
  if (state.value === 'loading') return t('កំពុងស្វែងរក...', 'Searching...')
  return words.value && !commanding.value ? t(`លទ្ធផល ${rows.value.length}`, `${rows.value.length} result${rows.value.length === 1 ? '' : 's'}`) : ''
})
const empty = computed(() => {
  if (rows.value.length || state.value === 'loading') return null
  if (state.value === 'failed') return [t('មិនអាចស្វែងរកបានទេ', 'Search is not available'), t('សូមពិនិត្យអ៊ីនធឺណិត រួចវាយម្តងទៀត។', 'Check your connection and type again.')]
  if (!words.value) return [t('មិនទាន់បានបើកអ្វីនៅទីនេះទេ', 'Nothing opened here yet'), t('វាយឈ្មោះដើម្បីស្វែងរក។', 'Type a name to search.')]
  return [t('រកមិនឃើញ', 'Nothing found'), t('សូមសាកពាក្យផ្សេង ឬវាយតែផ្នែកខ្លះនៃចំណងជើង។', 'Try another word, or only part of the title.')]
})

// --- Moving and opening ---
watch([words, kind], () => { at.value = 0; if (list.value) list.value.scrollTop = 0 })
const move = async (step: number) => {
  if (!rows.value.length) return
  at.value = (at.value + step + rows.value.length) % rows.value.length
  await nextTick()
  list.value?.querySelector('[data-selected="true"]')?.scrollIntoView({ block: 'nearest' })
}
const opened = (row: Row) => {
  if (row.keep && row.href) addRecent(props.userId, { href: row.href, type: row.keep.type, title: row.title, note: row.keep.note })
  emit('close')
}
const choose = (row?: Row) => {
  if (!row) return
  if (row.command) emit('run', row.command)
  else if (row.href) { opened(row); router.visit(row.href) }
}
const forget = (page: RecentPage) => {
  if (props.userId) recent.value = forgetRecent(props.userId, page.href)
  at.value = 0
  input.value?.focus()
}
const showCommands = () => { query.value = '>'; input.value?.focus() }
const onKey = (event: KeyboardEvent) => {
  if (event.isComposing) return
  if (event.key === 'ArrowDown') move(1)
  else if (event.key === 'ArrowUp') move(-1)
  else if (event.key === 'Enter') choose(rows.value[at.value])
  else return
  event.preventDefault()
}

const before = document.activeElement as HTMLElement | null
onMounted(() => input.value?.focus())
onBeforeUnmount(() => {
  clearTimeout(timer)
  request?.abort()
  if (before?.isConnected) before.focus({ preventScroll: true })
})
</script>

<template>
  <div class="fixed inset-0 z-[80] flex items-start justify-center bg-black/50 p-2 sm:px-6" @click.self="emit('close')">
    <div
      role="dialog"
      aria-modal="true"
      data-topbar="search-panel"
      :aria-label="t('ស្វែងរក', 'Search')"
      class="portal-search nav-dropdown-scope flex max-h-[calc(100dvh-16px)] w-full max-w-[860px] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_24px_64px_-20px_rgba(15,23,42,0.5)] dark:border-white/[0.12] dark:bg-student-inset sm:max-h-[min(40rem,calc(100dvh-32px))]"
      @click.stop
    >
      <div class="flex h-14 shrink-0 items-center gap-3 px-4 sm:px-5">
        <Search class="size-5 shrink-0 text-slate-500 dark:text-slate-300" :stroke-width="1.8" aria-hidden="true" />
        <input
          ref="input"
          v-model="query"
          type="text"
          autocomplete="off"
          maxlength="100"
          :aria-label="t('ស្វែងរក', 'Search')"
          :placeholder="t('ស្វែងរកក្នុង E-LMS (វាយ > ដើម្បីមើលពាក្យបញ្ជា)', 'Search E-LMS (type > to see commands)')"
          class="h-full w-full min-w-0 bg-transparent text-[15px] text-slate-900 focus:outline-none! sm:text-base dark:text-white"
          @keydown="onKey"
        />
        <button v-if="query" type="button" class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/[0.07] dark:hover:text-white" :aria-label="t('សម្អាតការស្វែងរក', 'Clear search')" @click="query = ''; input?.focus()"><X class="size-[18px]" aria-hidden="true" /></button>
        <button type="button" class="h-7 shrink-0 cursor-pointer rounded-md bg-slate-100 px-2 text-xs font-medium text-slate-600 transition-colors hover:text-slate-900 dark:bg-white/[0.08] dark:text-slate-300 dark:hover:text-white" :aria-label="t('បិទ', 'Close')" @click="emit('close')">Esc</button>
      </div>

      <div v-if="!commanding" class="no-scrollbar flex shrink-0 gap-2 overflow-x-auto px-4 pb-3 sm:px-5" role="group" :aria-label="t('ប្រភេទ', 'Type')">
        <button
          v-for="k in kinds"
          :key="k.id"
          type="button"
          :aria-pressed="kind === k.id"
          class="h-9 shrink-0 cursor-pointer whitespace-nowrap rounded-lg border px-3 text-[13px] transition-colors"
          :class="kind === k.id ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900' : 'border-slate-200 text-slate-700 hover:border-slate-400 dark:border-white/[0.14] dark:text-slate-200 dark:hover:border-white/40'"
          @click="kind = k.id; input?.focus()"
        >{{ k.name }}</button>
      </div>

      <button v-if="!words" type="button" class="flex h-11 shrink-0 cursor-pointer items-center justify-between gap-3 border-t border-slate-200 px-4 text-left text-sm font-medium text-slate-900 transition-colors hover:bg-slate-50 dark:border-white/[0.09] dark:text-white dark:hover:bg-white/[0.04] sm:px-5" @click="showCommands">
        <span class="inline-flex items-center gap-1.5">{{ t('បង្ហាញពាក្យបញ្ជា', 'Show commands') }}<ChevronRight class="size-4 text-slate-500 dark:text-slate-400" aria-hidden="true" /></span>
        <kbd class="grid h-6 min-w-6 place-items-center rounded-md bg-slate-100 px-1.5 text-xs text-slate-600 dark:bg-white/[0.08] dark:text-slate-300">&gt;</kbd>
      </button>

      <div ref="list" class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain border-t border-slate-200 px-2 pb-2 dark:border-white/[0.09]">
        <p class="sr-only" aria-live="polite">{{ status }}</p>
        <section v-for="section in sections" :key="section.key" :aria-label="section.name">
          <h3 class="px-2 pb-1 pt-3 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400 sm:px-3">{{ section.name }}</h3>
          <ul>
            <li v-for="row in section.rows" :key="row.key" class="relative" @mousemove="at = indexOf(row)">
              <component
                :is="row.command ? 'button' : Link"
                v-bind="row.command ? { type: 'button' } : { href: row.href }"
                :data-selected="rows[at] === row"
                class="flex w-full cursor-pointer items-center gap-3.5 rounded-lg px-2 py-2 text-left sm:px-3"
                :class="[rows[at] === row ? 'bg-slate-100 dark:bg-white/[0.07]' : '', row.recent ? 'pr-28 sm:pr-32' : '']"
                @click="row.command ? choose(row) : opened(row)"
              >
                <span class="grid size-9 shrink-0 place-items-center">
                  <NavIcon v-if="row.nav" :name="row.nav" class="size-6" />
                  <img v-else-if="row.image" :src="row.image" alt="" class="size-7" />
                  <component :is="row.icon" v-else class="size-5 text-slate-600 dark:text-slate-300" :stroke-width="1.8" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate text-[15px] font-medium leading-relaxed text-slate-900 dark:text-white">{{ row.title }}</span>
                  <span v-if="row.note" class="block truncate text-[13px] leading-relaxed text-slate-500 dark:text-slate-400">{{ row.note }}</span>
                </span>
                <kbd v-if="rows[at] === row && !row.recent" class="hidden h-6 min-w-6 place-items-center rounded-md bg-white px-1.5 text-xs text-slate-600 dark:bg-white/[0.08] dark:text-slate-300 sm:grid" aria-hidden="true">↵</kbd>
              </component>
              <span v-if="row.recent" class="pointer-events-none absolute inset-y-0 right-2 flex items-center gap-1.5 text-[13px] tabular-nums text-slate-500 dark:text-slate-400 sm:right-3">
                {{ ago(row.recent.at) }}
                <button type="button" class="pointer-events-auto grid size-9 cursor-pointer place-items-center rounded-lg transition-colors hover:bg-slate-200 hover:text-slate-900 dark:hover:bg-white/[0.1] dark:hover:text-white" :aria-label="`${t('ដកចេញពីបញ្ជី', 'Remove from the list')}: ${row.title}`" @click="forget(row.recent)"><X class="size-4" aria-hidden="true" /></button>
              </span>
            </li>
          </ul>
        </section>
        <p v-if="state === 'loading' && !hits.length" class="px-3 py-3 text-[13px] text-slate-500 dark:text-slate-400" aria-hidden="true">{{ status }}</p>
        <div v-if="empty" class="px-6 py-14 text-center">
          <p class="text-[15px] leading-relaxed text-slate-900 dark:text-white">{{ empty[0] }}</p>
          <p class="mt-1 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400">{{ empty[1] }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.no-scrollbar { scrollbar-width: none; }
</style>
