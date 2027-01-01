<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ArrowRight, Search, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import AiHelper from '@/Components/Student/Lab/AiHelper.vue'
import RunList from '@/Components/Student/Lab/RunList.vue'
import StatusMark from '@/Components/Student/Lab/StatusMark.vue'
import { canOpen } from '@/Components/Student/studentNav'
import { glyph, labImage, points, programOf, PROGRAMS, say, t, when, type Run, type Sent, type Text } from '@/Components/Student/Lab/work'

interface Lab extends Text { code: string; program: string; href: string; exercises: Text[]; runs: number }
const props = defineProps<{ program: string | null; own?: boolean; others?: (Text & { code: string })[]; planned?: Record<string, Text>; labs: Lab[]; runs: Run[]; sent: Sent[] }>()
const here = computed(() => programOf(props.program))

const TABS = ['labs', 'runs', 'sent'] as const
type Tab = typeof TABS[number]
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)
const tab = ref<Tab>(TABS.find(key => key === address.get('tab')) ?? 'labs')
const find = ref(address.get('q') ?? '')
watch([tab, find], () => {
  const url = new URL(window.location.href)
  for (const [key, value] of [['tab', tab.value === 'labs' ? '' : tab.value], ['q', find.value.trim()]]) value ? url.searchParams.set(key, value) : url.searchParams.delete(key)
  window.history.replaceState(window.history.state, '', url)
})

// The labs of the student's AI plan come first, in its order, until they were tried.
const reason = (lab: Lab) => (lab.runs ? undefined : props.planned?.[lab.code])
const order = Object.keys(props.planned ?? {})
const place = (lab: Lab) => (reason(lab) ? order.indexOf(lab.code) : order.length)
const mine = computed(() => props.labs.filter(lab => !props.program || lab.program === props.program).sort((a, b) => place(a) - place(b)))
const codes = computed(() => new Set(mine.value.map(lab => lab.code)))
const runs = computed(() => props.runs.filter(run => props.own || !props.program || codes.value.has(run.tool)))
const sent = computed(() => props.sent.filter(row => props.own || !props.program || codes.value.has(row.tool)))
const names = computed(() => Object.fromEntries([...(props.others ?? []), ...props.labs].map(lab => [lab.code, t(lab.km, lab.en)])))
const latest = computed(() => {
  const map = new Map<string, Sent>()
  props.sent.forEach(row => { if (!map.has(row.tool)) map.set(row.tool, row) })
  return map
})
const shown = computed(() => {
  const words = find.value.toLowerCase().split(/\s+/).filter(Boolean)
  return mine.value.filter(lab => words.every(word => [lab.code, lab.km, lab.en, ...lab.exercises.flatMap(row => [row.km, row.en])].join(' ').toLowerCase().includes(word)))
})
const groups = computed(() => PROGRAMS.map(program => ({ program, labs: shown.value.filter(lab => lab.program === program.key) })).filter(group => group.labs.length))
const countOf = (key: string | null) => { const list = props.labs.filter(lab => !key || lab.program === key); return `${list.filter(lab => lab.runs).length}/${list.length}` }

const marks = computed(() => sent.value.filter(row => row.status === 'graded' && row.score !== null).map(row => row.score!))
const facts = computed(() => [
  { name: t('បានសាក', 'Labs tried'), value: `${mine.value.filter(lab => lab.runs).length}/${mine.value.length}` },
  { name: t('ដំណើរការ', 'Runs'), value: String(mine.value.reduce((sum, lab) => sum + lab.runs, 0)) },
  { name: t('បានប្រគល់', 'Handed in'), value: String(sent.value.length) },
  { name: t('ពិន្ទុមធ្យម', 'Average score'), value: marks.value.length ? points(Math.round(marks.value.reduce((a, b) => a + b, 0) / marks.value.length * 10) / 10) : '—' },
])
const tabs = computed(() => [
  { key: 'labs' as Tab, name: t('បន្ទប់អនុវត្ត', 'Labs'), count: mine.value.length },
  { key: 'runs' as Tab, name: t('ប្រវត្តិ', 'History'), count: runs.value.length },
  { key: 'sent' as Tab, name: t('ការងារប្រគល់', 'Handed in'), count: sent.value.length },
])
const extras = computed(() => [
  { key: 'terminal', program: 'IT', href: '/student/practice-lab/terminal', image: 'terminal', name: t('បន្ទប់អនុវត្ត Terminal', 'Terminal Lab'), about: t('Linux, បណ្តាញ, Git, Docker, Kubernetes និង DevOps', 'Linux, networks, Git, Docker, Kubernetes and DevOps') },
  { key: 'sensors', program: 'AG', href: '/student/practice-lab/sensors', image: 'chip', name: t('សេនស័រចម្ការ', 'Field Sensors'), about: t('សំណើមដី សីតុណ្ហភាព និងសំណើមខ្យល់ ពីចម្ការពិត', 'Soil moisture, temperature and humidity from a real field') },
].filter(row => !props.program || row.program === props.program))
const LAB_PAGE: Record<string, string> = { 'LAB-01': 'it?tool=javascript', 'LAB-04': 'it?tool=python', 'LAB-05': 'it?tool=sql', 'LAB-06': 'it?tool=mermaid', 'LAB-07': 'it?tool=mermaid&diagram=1' }
const openRun = (run: Run) => { const page = LAB_PAGE[run.tool]; router.visit(`/student/practice-lab/${page ? `${page}&` : `tools/${run.tool}?`}run=${run.id}`) }
const page = usePage<any>()
const mayUseAi = computed(() => props.program && props.program !== 'IT' && canOpen('/student/ai-tutor/chat', page.props.student_permissions ?? null))
</script>

<template>
  <StudentLayout :title="here ? say(here) : t('មជ្ឈមណ្ឌលអនុវត្ត', 'Virtual Practice Hub')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-hub>
      <header class="flex flex-wrap items-center justify-between gap-x-10 gap-y-6 pb-7 pt-2">
        <div class="flex min-w-0 items-center gap-4">
          <img :src="here?.image ?? glyph('lab')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
          <div class="min-w-0"><h1 class="text-[28px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ here ? say(here) : t('មជ្ឈមណ្ឌលអនុវត្ត', 'Virtual Practice Hub') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ជ្រើសបន្ទប់អនុវត្ត ដំណើរការ រក្សាទុក ហើយប្រគល់ជូនគ្រូ', 'Choose a lab, run it, save it and hand it in to your teacher') }}</p></div>
        </div>
        <dl class="grid w-full grid-cols-4 gap-x-4 sm:flex sm:w-auto sm:gap-x-10" data-facts><div v-for="fact in facts" :key="fact.name" class="min-w-0"><dd class="whitespace-nowrap text-[22px] font-light leading-snug tabular-nums sm:text-[28px]">{{ fact.value }}</dd><dt class="text-[12px] leading-snug text-(color:--d-muted) sm:whitespace-nowrap sm:text-[13px]">{{ fact.name }}</dt></div></dl>
      </header>

      <nav v-if="!own" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6" :aria-label="t('ជំនាញ', 'Program')">
        <Link v-for="row in PROGRAMS" :key="row.key" :href="`/student/practice-lab/${row.slug}`" prefetch cache-for="30s" class="area" :class="program === row.key && 'is-on'" :aria-current="program === row.key ? 'page' : undefined" :data-program="row.key"><img :src="row.image" alt="" width="32" height="32" class="size-8 shrink-0" /><span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ say(row) }}</span><span class="block text-[13px] leading-snug tabular-nums text-(color:--d-muted)">{{ countOf(row.key) }}</span></span></Link>
        <Link href="/student/practice-lab" prefetch cache-for="30s" class="area" :class="!program && 'is-on'" :aria-current="!program ? 'page' : undefined" data-program="all"><img :src="glyph('lab')" alt="" width="32" height="32" class="size-8 shrink-0" /><span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ t('ទាំងអស់', 'All') }}</span><span class="block text-[13px] leading-snug tabular-nums text-(color:--d-muted)">{{ countOf(null) }}</span></span></Link>
      </nav>

      <div class="mt-6 flex flex-wrap items-end justify-between gap-x-8 gap-y-3 border-b border-(--d-line)">
        <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>
        <label v-if="tab === 'labs'" class="relative mb-2.5 block w-full md:w-72"><span class="sr-only">{{ t('ស្វែងរកបន្ទប់អនុវត្ត', 'Search labs') }}</span><Search class="pointer-events-none absolute left-4 top-3 size-[18px] text-(color:--d-muted)" aria-hidden="true" /><input v-model="find" type="search" :placeholder="t('ស្វែងរកបន្ទប់អនុវត្ត', 'Search labs')" class="h-11 w-full rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-11 pr-4 text-[15px] outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent)" data-find /></label>
      </div>

      <template v-if="tab === 'labs'">
        <div v-if="extras.length && !find" class="mt-6 grid gap-4" :class="extras.length > 1 && 'lg:grid-cols-2'">
          <Link v-for="row in extras" :key="row.href" :href="row.href" class="edge-light nav-motion flex min-w-0 items-center gap-4 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-4 sm:px-6" :data-extra="row.key" :data-terminal="row.key === 'terminal' ? '' : undefined">
            <img :src="glyph(row.image)" alt="" width="44" height="44" class="size-11 shrink-0" /><span class="min-w-0 flex-1"><span class="edge-title block truncate text-[17px] font-medium leading-relaxed">{{ row.name }}</span><span class="block truncate text-sm leading-relaxed text-(color:--d-muted)">{{ row.about }}</span></span><ArrowRight class="edge-arrow size-4 shrink-0" aria-hidden="true" />
          </Link>
        </div>
        <div v-if="shown.length" class="mt-6 space-y-9">
          <section v-for="group in groups" :key="group.program.key" :aria-label="say(group.program)">
            <h2 v-if="!program" class="mb-4 flex items-center gap-3 text-[20px] font-light leading-[1.6]"><img :src="group.program.image" alt="" width="26" height="26" class="size-[26px]" />{{ say(group.program) }}</h2>
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
              <li v-for="lab in group.labs" :key="lab.code" class="edge-light nav-motion relative flex min-w-0 flex-col rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5" :data-lab="lab.code">
                <div class="flex min-w-0 items-center gap-3.5"><img :src="labImage(lab.code)" alt="" width="40" height="40" class="size-10 shrink-0" /><div class="min-w-0"><h3 class="edge-title truncate text-[16px] font-medium leading-relaxed" :title="t(lab.km, lab.en)"><Link :href="lab.href" class="card-link">{{ t(lab.km, lab.en) }}</Link></h3><p class="truncate text-sm leading-relaxed text-(color:--d-muted)" :title="lab.exercises.map(say).join(' · ')">{{ lab.exercises.map(say).join(' · ') }}</p></div></div>
                <p class="mt-4 flex items-center justify-between gap-3 border-t border-(--d-line) pt-3.5 text-sm">
                  <StatusMark v-if="latest.get(lab.code)" :status="latest.get(lab.code)!.status" :score="latest.get(lab.code)!.score" />
                  <span v-else-if="reason(lab)" class="flex min-w-0 items-center gap-2" data-planned><img :src="glyph('ai')" alt="" width="18" height="18" class="size-[18px] shrink-0" /><span class="truncate" :title="say(reason(lab)!)"><span class="sr-only">{{ t('E-LMS AI ណែនាំ៖', 'Suggested by E-LMS AI:') }} </span>{{ say(reason(lab)!) }}</span></span>
                  <span v-else class="truncate text-(color:--d-muted)">{{ lab.runs ? t(`ដំណើរការ ${lab.runs} ដង`, `${lab.runs} ${lab.runs === 1 ? 'run' : 'runs'}`) : t('មិនទាន់ធ្វើ', 'Not started') }}</span>
                  <ArrowRight class="edge-arrow size-4 shrink-0" aria-hidden="true" />
                </p>
              </li>
            </ul>
          </section>
        </div>
        <div v-else class="mt-6 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-none><p class="text-lg leading-relaxed">{{ t('រកមិនឃើញបន្ទប់អនុវត្តទេ', 'No lab found') }}</p><button v-if="find" type="button" class="dash-outline mt-5 h-11 cursor-pointer px-5 text-sm" @click="find = ''"><X class="size-4" aria-hidden="true" />{{ t('សម្អាតការស្វែងរក', 'Clear search') }}</button></div>
        <AiHelper v-if="mayUseAi && !find" :key="program!" :program="program!" class="mt-6" />
      </template>

      <template v-else-if="tab === 'runs'">
        <RunList v-if="runs.length" :runs="runs" :named="names" class="mt-6 overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)" @open="openRun" />
        <div v-else class="empty"><p class="text-lg leading-relaxed">{{ t('មិនទាន់មានប្រវត្តិដំណើរការទេ', 'No runs yet') }}</p><button type="button" class="dash-solid mt-5 h-11 cursor-pointer px-6 text-sm" @click="tab = 'labs'">{{ t('ជ្រើសបន្ទប់អនុវត្ត', 'Choose a lab') }}</button></div>
      </template>

      <template v-else>
        <ul v-if="sent.length" class="mt-6 divide-y divide-(--d-line) overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)" data-sent-list>
          <li v-for="row in sent" :key="row.id">
            <component :is="row.href ? Link : 'div'" :href="row.href ?? undefined" class="flex min-w-0 flex-wrap items-center gap-x-4 gap-y-1 px-5 py-4" :class="row.href && 'hover:bg-(--d-raised)/50'" :data-sent-row="row.id">
              <img :src="labImage(row.tool)" alt="" width="36" height="36" class="size-9 shrink-0" />
              <span class="min-w-0 flex-1"><span class="block truncate text-[16px] leading-relaxed">{{ row.title }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [names[row.tool], say(row.course), when(row.at)].filter(Boolean).join(' · ') }}</span></span>
              <StatusMark :status="row.status" :score="row.score" class="max-sm:w-full max-sm:pl-[52px]" />
              <span v-if="row.feedback" class="block w-full pl-[52px] text-[15px] leading-relaxed text-(color:--d-muted) [overflow-wrap:anywhere]">{{ row.feedback }}</span>
            </component>
          </li>
        </ul>
        <div v-else class="empty"><p class="text-lg leading-relaxed">{{ t('អ្នកមិនទាន់ប្រគល់ការងារអនុវត្តទេ', 'You have not handed in any lab work yet') }}</p><button type="button" class="dash-solid mt-5 h-11 cursor-pointer px-6 text-sm" @click="tab = 'labs'">{{ t('ជ្រើសបន្ទប់អនុវត្ត', 'Choose a lab') }}</button></div>
      </template>
    </div>
  </StudentLayout>
</template>

<style scoped>
.area { display: flex; min-width: 0; align-items: center; gap: 12px; border: 1px solid var(--d-line); border-radius: 22px; background: var(--d-panel); padding: 12px 14px; transition: border-color .15s; }
.area:hover { border-color: var(--d-line-strong); }
.area.is-on { border-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 7%, var(--d-panel)); }
.card-link::after { content: ''; position: absolute; inset: 0; z-index: 1; border-radius: 28px; }
.empty { margin-top: 24px; border: 1px solid var(--d-line); border-radius: 28px; background: var(--d-panel); padding: 56px 20px; text-align: center; }
</style>
