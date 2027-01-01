<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Check, Search, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import HistoryTable from '@/Components/Student/Skill/HistoryTable.vue'
import LevelMark from '@/Components/Student/Skill/LevelMark.vue'
import { exerciseGlyph, glyph, levelName, programGlyph, say, t, type CatalogueRow, type Level, type Try } from '@/Components/Student/Skill/skill'

const props = defineProps<{
  programs: Array<{ key: string; name: string; name_kh: string }>
  mine: string | null
  exercises: CatalogueRow[]
  history: Try[]
  terminal: { passed: number; total: number } | null
  planned?: Record<string, { km: string; en: string }>
  summary: { passed: number; total: number; xp: number; streak: number; average: number | null }
}>()

// ---- The place in the page is kept in the address, so Back returns to it.
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)
const LEVELS: Level[] = ['easy', 'medium', 'hard']
const STATES = ['new', 'open', 'passed'] as const
type State = typeof STATES[number]
const known = <T extends string>(value: string | null, list: readonly T[]) => (list.includes(value as T) ? value as T : null)
const keys = props.programs.map(row => row.key)

const tab = ref<'exercises' | 'history'>(address.get('tab') === 'history' ? 'history' : 'exercises')
const program = ref(address.get('program') === 'all' ? '' : known(address.get('program'), keys) ?? (known(props.mine, keys) || ''))
const level = ref<Level | ''>(known(address.get('level'), LEVELS) ?? '')
const state = ref<State | ''>(known(address.get('state'), STATES) ?? '')
const find = ref(address.get('q') ?? '')
watch([tab, program, level, state, find], () => {
  const url = new URL(window.location.href)
  const values = { tab: tab.value === 'history' ? 'history' : '', program: program.value || 'all', level: level.value, state: state.value, q: find.value.trim() }
  for (const [key, value] of Object.entries(values)) value ? url.searchParams.set(key, value) : url.searchParams.delete(key)
  window.history.replaceState(window.history.state, '', url)
})

const stateOf = (row: CatalogueRow): State => (row.open ? 'open' : row.passed ? 'passed' : 'new')
const stateName = (value: State) => ({ new: t('មិនទាន់ជាប់', 'To do'), open: t('កំពុងធ្វើ', 'In progress'), passed: t('ជាប់ហើយ', 'Passed') })[value]
const found = computed(() => {
  const words = find.value.toLowerCase().split(/\s+/).filter(Boolean)
  return props.exercises.filter(row => (!level.value || row.level === level.value) && (!state.value || stateOf(row) === state.value)
    && words.every(word => [row.title.km, row.title.en, row.about.km, row.about.en].join(' ').toLowerCase().includes(word)))
})
// The exercises of the student's AI plan come first, in its order, until they were done.
const reason = (row: CatalogueRow) => (row.tries || row.open ? undefined : props.planned?.[row.slug])
const order = Object.keys(props.planned ?? {})
const place = (row: CatalogueRow) => (reason(row) ? order.indexOf(row.slug) : order.length)
const shown = computed(() => found.value.filter(row => !program.value || row.program === program.value).sort((a, b) => place(a) - place(b)))
// With every program on the page, each one has its own part.
const groups = computed(() => (program.value ? [{ key: program.value, name: '', image: '', rows: shown.value }] : areas.value.filter(row => row.key).map(row => ({ ...row, rows: shown.value.filter(item => item.program === row.key) })).filter(row => row.rows.length)))
const filtered = computed(() => !!(level.value || state.value || find.value.trim()))
const clear = () => { level.value = ''; state.value = ''; find.value = '' }

const count = (key: string) => {
  const rows = props.exercises.filter(row => !key || row.program === key)
  return `${rows.filter(row => row.passed).length}/${rows.length}`
}
const areas = computed(() => [
  ...props.programs.map(row => ({ key: row.key, name: t(row.name_kh, row.name), image: programGlyph(row.key) })),
  { key: '', name: t('ទាំងអស់', 'All'), image: glyph('practice') },
])
const facts = computed(() => [
  { name: t('ជាប់ហើយ', 'Passed'), value: `${props.summary.passed}/${props.summary.total}` },
  { name: t('ពិន្ទុមធ្យម', 'Average score'), value: props.summary.average === null ? '—' : `${props.summary.average}%` },
  { name: 'XP', value: String(props.summary.xp) },
  { name: t('ថ្ងៃជាប់គ្នា', 'Days in a row'), value: String(props.summary.streak) },
])
const tabs = computed(() => [
  { key: 'exercises' as const, name: t('លំហាត់', 'Exercises'), count: props.exercises.length },
  { key: 'history' as const, name: t('ប្រវត្តិ', 'History'), count: props.history.length },
])
</script>

<template>
  <StudentLayout :title="t('អនុវត្តជំនាញ', 'Skill Practice')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no">
      <header class="flex flex-wrap items-center justify-between gap-x-10 gap-y-6 pb-7 pt-2">
        <div class="flex min-w-0 items-center gap-4">
          <img :src="glyph('practice')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
          <div class="min-w-0">
            <h1 class="text-[30px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('អនុវត្តជំនាញ', 'Skill Practice') }}</h1>
            <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ជ្រើសលំហាត់ អនុវត្ត ទទួលមតិកែលម្អ ហើយសាកម្តងទៀត', 'Choose an exercise, practise, get feedback and try again') }}</p>
          </div>
        </div>
        <dl class="grid w-full grid-cols-4 gap-x-4 sm:flex sm:w-auto sm:gap-x-10" data-summary>
          <div v-for="fact in facts" :key="fact.name" class="min-w-0"><dd class="whitespace-nowrap text-[22px] font-light leading-snug tabular-nums sm:text-[28px]">{{ fact.value }}</dd><dt class="text-[12px] leading-snug text-(color:--d-muted) sm:whitespace-nowrap sm:text-[13px]">{{ fact.name }}</dt></div>
        </dl>
      </header>

      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-8 border-b border-(--d-line)">
        <button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span class="ml-1 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button>
      </div>

      <template v-if="tab === 'exercises'">
        <Link v-if="terminal" href="/student/practice-lab/terminal" class="edge-light nav-motion mt-6 flex min-w-0 items-center gap-4 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-4 sm:px-6" data-terminal>
          <img :src="glyph('terminal')" alt="" width="44" height="44" class="size-11 shrink-0" />
          <span class="min-w-0 flex-1"><span class="edge-title block truncate text-[17px] font-medium leading-relaxed">{{ t('បន្ទប់អនុវត្ត Terminal', 'Terminal Lab') }}</span><span class="block truncate text-sm leading-relaxed text-(color:--d-muted)">{{ t('Linux, បណ្តាញ, Git, Docker, Kubernetes និង DevOps', 'Linux, networks, Git, Docker, Kubernetes and DevOps') }}</span></span>
          <span class="edge-arrow inline-flex shrink-0 items-center gap-3 text-sm tabular-nums" aria-hidden="true">{{ terminal.passed }}/{{ terminal.total }}<ArrowRight class="size-4" /></span>
        </Link>

        <div v-if="programs.length > 1" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6" role="group" :aria-label="t('ជំនាញ', 'Program')">
          <button v-for="area in areas" :key="area.key" type="button" class="area" :class="program === area.key && 'is-on'" :aria-pressed="program === area.key" :data-program="area.key || 'all'" @click="program = area.key">
            <img :src="area.image" alt="" width="32" height="32" class="size-8 shrink-0" />
            <span class="min-w-0 text-left"><span class="block truncate text-[15px] leading-relaxed" :title="area.name">{{ area.name }}</span><span class="block text-[13px] leading-snug tabular-nums text-(color:--d-muted)">{{ count(area.key) }}<span class="sr-only">{{ t('ជាប់', 'passed') }}</span></span></span>
          </button>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-3">
          <label class="relative block w-full lg:max-w-xs"><span class="sr-only">{{ t('ស្វែងរកលំហាត់', 'Search exercises') }}</span><Search class="pointer-events-none absolute left-4 top-3 size-[18px] text-(color:--d-muted)" aria-hidden="true" /><input id="sp-find" v-model="find" type="search" :placeholder="t('ស្វែងរកលំហាត់', 'Search exercises')" class="h-11 w-full rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-11 pr-4 text-[15px] outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent)" /></label>
          <div class="flex flex-wrap gap-2" role="group" :aria-label="t('កម្រិត', 'Difficulty')">
            <button v-for="row in LEVELS" :key="row" type="button" class="chip" :class="level === row && 'is-on'" :aria-pressed="level === row" :data-level="row" @click="level = level === row ? '' : row">{{ levelName(row) }}</button>
          </div>
          <div class="flex flex-wrap gap-2" role="group" :aria-label="t('ស្ថានភាព', 'Status')">
            <button v-for="row in STATES" :key="row" type="button" class="chip" :class="state === row && 'is-on'" :aria-pressed="state === row" :data-state="row" @click="state = state === row ? '' : row">{{ stateName(row) }}</button>
          </div>
        </div>

        <div v-if="shown.length" class="mt-6 space-y-9" data-list>
        <section v-for="group in groups" :key="group.key" :aria-label="group.name || undefined" :data-group="group.key">
        <h2 v-if="group.name" class="mb-4 flex items-center gap-3 text-[20px] font-light leading-[1.6]"><img :src="group.image" alt="" width="26" height="26" class="size-[26px] shrink-0" /><span class="truncate">{{ group.name }}</span><span class="text-[14px] tabular-nums text-(color:--d-muted)">{{ count(group.key) }}</span></h2>
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          <li v-for="row in group.rows" :key="row.slug" class="edge-light nav-motion relative flex min-w-0 flex-col rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-6" :data-exercise="row.slug">
            <div class="flex min-w-0 items-center gap-4">
              <img :src="exerciseGlyph(row)" alt="" width="44" height="44" class="size-11 shrink-0" />
              <div class="min-w-0">
                <h3 class="edge-title truncate text-[17px] font-medium leading-relaxed" :title="say(row.title)"><Link :href="`/student/skill-practice/${row.slug}`" class="card-link">{{ say(row.title) }}</Link></h3>
                <p class="truncate text-sm leading-relaxed text-(color:--d-muted)" :title="say(row.about)">{{ say(row.about) }}</p>
              </div>
            </div>
            <p class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-(color:--d-muted)"><LevelMark :level="row.level" /><span>{{ t(`${row.questions} សំណួរ`, `${row.questions} questions`) }}</span><span>{{ t(`${row.minutes} នាទី`, `${row.minutes} min`) }}</span><span>{{ row.xp }} XP</span></p>
            <p class="mt-5 flex items-center justify-between gap-3 border-t border-(--d-line) pt-4 text-sm">
              <span v-if="row.open" class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-(--d-accent)" aria-hidden="true" />{{ t('កំពុងធ្វើ', 'In progress') }}</span>
              <span v-else-if="row.tries" class="inline-flex min-w-0 items-center gap-1.5" :class="row.passed ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'"><Check v-if="row.passed" class="size-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ t(`ល្អបំផុត ${row.best}% · ធ្វើ ${row.tries} លើក`, `Best ${row.best}% · ${row.tries} ${row.tries === 1 ? 'try' : 'tries'}`) }}</span></span>
              <span v-else-if="reason(row)" class="flex min-w-0 items-center gap-2" data-planned><img :src="glyph('ai')" alt="" width="18" height="18" class="size-[18px] shrink-0" /><span class="truncate" :title="say(reason(row)!)"><span class="sr-only">{{ t('E-LMS AI ណែនាំ៖', 'Suggested by E-LMS AI:') }} </span>{{ say(reason(row)!) }}</span></span>
              <span v-else class="text-(color:--d-muted)">{{ t('មិនទាន់ធ្វើ', 'Not started') }}</span>
              <span class="edge-arrow inline-flex shrink-0 items-center gap-2" aria-hidden="true">{{ row.open ? t('បន្ត', 'Continue') : row.tries ? t('ធ្វើម្តងទៀត', 'Try again') : t('ចាប់ផ្ដើម', 'Start') }}<ArrowRight class="size-4" /></span>
            </p>
          </li>
        </ul>
        </section>
        </div>
        <div v-else class="mt-6 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-none>
          <p class="text-balance text-lg leading-relaxed">{{ exercises.length ? t('រកមិនឃើញលំហាត់ដែលត្រូវនឹងការជ្រើសរើសនេះទេ', 'No exercise matches these choices') : t('មិនទាន់មានលំហាត់ទេ', 'There are no exercises yet') }}</p>
          <button v-if="filtered" type="button" class="dash-outline mt-5 h-11 cursor-pointer px-5 text-sm" data-clear @click="clear"><X class="size-4" aria-hidden="true" />{{ t('សម្អាតការជ្រើសរើស', 'Clear filters') }}</button>
        </div>
      </template>

      <template v-else>
        <HistoryTable v-if="history.length" :rows="history" named class="mt-6" />
        <div v-else class="mt-6 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-no-history>
          <p class="text-balance text-lg leading-relaxed">{{ t('អ្នកមិនទាន់បញ្ចប់លំហាត់ណាមួយទេ', 'You have not finished an exercise yet') }}</p>
          <button type="button" class="dash-solid mt-5 h-11 cursor-pointer px-6 text-sm" @click="tab = 'exercises'">{{ t('ជ្រើសលំហាត់', 'Choose an exercise') }}</button>
        </div>
      </template>
    </div>
  </StudentLayout>
</template>

<style scoped>
.area { display: flex; min-width: 0; align-items: center; gap: 12px; border: 1px solid var(--d-line); border-radius: 22px; background: var(--d-panel); padding: 12px 14px; cursor: pointer; transition: border-color .15s; }
.area:hover { border-color: var(--d-line-strong); }
.area.is-on { border-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 7%, var(--d-panel)); }
.chip { height: 40px; border: 1px solid var(--d-line-strong); border-radius: 999px; padding: 0 14px; font-size: 14px; white-space: nowrap; cursor: pointer; transition: border-color .15s; }
.chip:hover { border-color: var(--d-ink); }
.chip.is-on { border-color: transparent; background: var(--d-ink); color: var(--d-canvas); }
.card-link::after { content: ''; position: absolute; inset: 0; z-index: 1; border-radius: 28px; }
</style>
