<script setup lang="ts">
import { computed, markRaw, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, ArrowRight, Check, Circle, Clock, Maximize2, Minimize2, Plus, RotateCcw, X } from 'lucide-vue-next'
import LiveStatus from '@/Components/Student/Skill/LiveStatus.vue'
import LevelMark from '@/Components/Student/Skill/LevelMark.vue'
import { glyph, problem as sendProblem, say, send, t } from '@/Components/Student/Skill/skill'
import { facts, prepare, type Problem, type World, type WorldSpec } from '@/lab/shell'
import ItemList from './ItemList.vue'
import LabFilter from './LabFilter.vue'
import FileTree from './FileTree.vue'
import NanoPane from './NanoPane.vue'
import NetworkMap from './NetworkMap.vue'
import RichText from './RichText.vue'
import TermPane from './TermPane.vue'
import { clock, LAB, nextLabel, passed, share, tipFor, type Result, type Run, type TaskHead, type TaskPage, type TaskRow } from './lab'

const props = defineProps<{ task: TaskPage; spec: WorldSpec; world: string | null; run: Run; contents: TaskRow[]; next: TaskHead | null; limit: number; solutionAfter: number; machines: World }>()
const base = `${LAB}/${props.task.slug}`
const lesson = props.task.kind === 'lesson'
const home = `${LAB}?${props.task.track ? `view=courses&track=${props.task.track}` : 'view=play'}`

// ---- The machines. They are plain data; "version" tells the map and the files that something changed.
const world = shallowRef<World>(markRaw(props.machines))
const version = ref(0)
const round = ref(0)
const names = computed(() => Object.keys(world.value.hosts))
const canOpen = (host: string) => !!world.value.hosts[host]

const run = ref<Run>(props.run)
const answers = ref<Record<number, string>>({ ...props.run.answers })
const results = ref<Result[] | null>(props.run.results)
const reached = computed(() => results.value?.filter(row => row.ok).length ?? 0)
const asks = computed(() => props.task.goals.flatMap((goal, i) => (goal.asks ? [i] : [])))

// ---- The course around this lesson or lab, as it is now and not as it was when the page opened
const contents = computed(() => props.contents.map((row): TaskRow => {
  if (row.slug === props.task.slug) return run.value.passed ? { ...row, state: 'passed', earned: run.value.xp } : row
  return !lesson && run.value.passed && row.kind === 'lab' && row.state === 'locked' && row.day === props.task.day + 1 ? { ...row, state: 'new' } : row
}))
const onlyLabs = ref(false)
const shown = computed(() => contents.value.filter(row => !onlyLabs.value || row.kind === 'lab'))
const nextOpen = computed(() => !!props.next && contents.value.some(row => row.slug === props.next!.slug && row.state !== 'locked'))
const tab = ref<'task' | 'hint' | 'contents'>('task')
const tabs = computed(() => [
  { key: 'task' as const, name: lesson ? t('មេរៀន', 'Lesson') : t('ភារកិច្ច', 'Task'), icon: lesson ? 'lesson' : 'assignment' },
  ...(props.task.hintCount ? [{ key: 'hint' as const, name: t('ជំនួយ', 'Hint'), icon: 'hint' }] : []),
  { key: 'contents' as const, name: t('មាតិកា', 'Contents'), icon: 'courses' },
])

// ---- Terminals: several may be open, also on the same machine.
const MOST = 6
const opened = ref([{ id: props.task.start, host: props.task.start }])
const active = ref(props.task.start)
const host = computed(() => opened.value.find(row => row.id === active.value)!.host)
const running = ref<Record<string, boolean>>({})
const terminals = useTemplateRef<InstanceType<typeof TermPane>[]>('terminals')
const term = () => terminals.value?.find(row => row.id === active.value)
const show = async (id: string) => {
  active.value = id
  panel.value = 'terminal'
  side.value = 'lab'
  await nextTick()
  term()?.focus()
}
const add = (name: string) => {
  let n = 1
  const id = () => (n === 1 ? name : `${name} (${n})`)
  while (opened.value.some(row => row.id === id())) n++
  opened.value = [...opened.value, { id: id(), host: name }]
  return show(id())
}
/** From the map: the terminal of a machine, opened when there is none. */
const open = (name: string) => {
  if (!canOpen(name)) return
  const found = opened.value.find(row => row.host === name)
  return found ? show(found.id) : add(name)
}
const shut = (id: string) => {
  opened.value = opened.value.filter(row => row.id !== id)
  running.value = { ...running.value, [id]: false }
  if (active.value === id) active.value = opened.value[opened.value.length - 1].id
}

// ---- Panels
type Panel = 'terminal' | 'problems' | 'output' | 'commands'
const panel = ref<Panel>('terminal')
const top = ref<'map' | 'files'>(names.value.length > 1 ? 'map' : 'files')
const tall = ref(false)
const side = ref<'task' | 'lab'>('task')
const files = computed(() => world.value.hosts[host.value].os === 'linux')
const upper = computed(() => (top.value === 'files' && !files.value ? 'map' : top.value))
const problems = ref<Array<Problem & { id: number }>>([])
const checks = ref<Array<{ id: number; at: string; results: Result[] }>>([])
const when = (at?: string) => { const day = at ? new Date(at) : new Date(); return `${day.toDateString() === new Date().toDateString() ? '' : `${day.toLocaleDateString('en-GB')} `}${day.toLocaleTimeString('en-GB')}` }
const commands = computed(() => (void version.value, world.value.log.filter(row => !row.c.startsWith('#')).slice(-100).reverse()))
const panels = computed(() => [
  { key: 'terminal' as const, name: 'Terminal', count: 0 },
  { key: 'problems' as const, name: t('បញ្ហា', 'Problems'), count: problems.value.length },
  ...(props.task.free ? [] : [{ key: 'output' as const, name: t('លទ្ធផល', 'Output'), count: 0 }]),
  { key: 'commands' as const, name: t('ប្រវត្តិបញ្ជា', 'Commands'), count: 0 },
])
/** Which commands of the lesson have already worked. */
const worked = computed(() => (void version.value, new Set(world.value.log.filter(row => row.ok).map(row => row.c.trim()))))
let count = 0
// Earlier checks, from the database.
checks.value = props.run.history.map((row, i) => ({ id: ++count, at: when(row.at), results: (i === 0 && props.run.results) || row.results.map(ok => ({ ok, why: null })) }))
const done = (found: Problem | null) => {
  if (found) problems.value = [{ ...found, id: ++count }, ...problems.value].slice(0, 30)
  version.value++
  touch()
}
const nano = shallowRef<{ title: string; text: string; save: (text: string) => string | null } | null>(null)
const closeNano = async () => { nano.value = null; await nextTick(); term()?.focus() }
/** A command from the list, typed for the student. */
const tryIt = async (command: string) => { panel.value = 'terminal'; side.value = 'lab'; await nextTick(); term()?.run(command); term()?.focus() }
const openFile = (path: string) => { panel.value = 'terminal'; term()?.run(`nano ${/^[\w./-]+$/.test(path) ? path : `'${path}'`}`) }

// ---- Time counts only while the lab is in front of the student and not yet passed.
const seconds = ref(props.run.seconds)
const over = computed(() => !props.task.free && !run.value.passed && seconds.value >= props.limit)
let ticker = 0

// ---- Saving
let dirty = false
let timer = 0
const saved = ref<'' | 'saved' | 'failed'>('')
const work = () => ({ world: JSON.stringify({ ...world.value, pings: undefined, pods: undefined, web: undefined }), answers: answers.value, seconds: seconds.value })
let saving: Promise<unknown> = Promise.resolve()
const save = (leaving = false) => {
  window.clearTimeout(timer)
  if (!dirty) return saving
  dirty = false
  const body = work()
  // A browser sends at most 64 KB after the page is gone.
  saving = saving.then(() => send(base, 'PUT', body, leaving && JSON.stringify(body).length < 60000)).then(() => { saved.value = 'saved' }).catch(() => { dirty = true; saved.value = 'failed' })
  return saving
}
const touch = () => {
  dirty = true
  saved.value = ''
  window.clearTimeout(timer)
  timer = window.setTimeout(save, 4000)
}

// ---- Checking
const busy = ref<'' | 'check' | 'hint' | 'solution' | 'restart' | 'done'>('')
const failed = ref('')
const won = ref(false)
const ask = async <T extends Run>(what: Exclude<typeof busy.value, ''>, body: () => unknown): Promise<T | null> => {
  if (busy.value) return null
  busy.value = what
  failed.value = ''
  try {
    window.clearTimeout(timer)
    await saving
    const row = await send<T>(`${base}/${what}`, 'POST', body())
    run.value = row
    return row
  } catch (error) { failed.value = sendProblem(error); return null } finally { busy.value = '' }
}
const check = async () => {
  const before = run.value.passed
  const row = await ask<Run & { now: boolean }>('check', () => { dirty = false; return { ...work(), world: JSON.stringify({ ...world.value, ...facts(world.value) }) } })
  if (!row) { dirty = true; return }
  results.value = row.results
  won.value = row.now
  checks.value = [{ id: ++count, at: when(), results: row.results ?? [] }, ...checks.value].slice(0, 20)
  if (!row.now || before) panel.value = 'output'
}
const hint = () => ask('hint', () => ({}))
const solution = () => ask('solution', () => ({}))
/** The lesson is read: on to the next lesson or lab, or back to the course. */
const finish = async () => {
  if (!run.value.passed && !await ask('done', () => ({}))) return
  router.visit(props.next && nextOpen.value ? `${LAB}/${props.next.slug}` : home)
}
const sure = ref(false)
const restart = async () => {
  if (!sure.value) { sure.value = true; return }
  sure.value = false
  dirty = false
  if (!await ask('restart', () => ({}))) return
  world.value = markRaw(await prepare(props.spec))
  answers.value = {}
  results.value = null
  won.value = false
  problems.value = []
  checks.value = []
  nano.value = null
  running.value = {}
  seconds.value = 0
  opened.value = [{ id: props.task.start, host: props.task.start }]
  active.value = props.task.start
  panel.value = 'terminal'
  round.value++
  version.value++
  await nextTick()
  term()?.focus()
}

// ---- Size: the lab fills what is left of the window, and the two sides can be moved.
const desk = useTemplateRef<HTMLElement>('desk')
const height = ref(640)
const wide = ref(36)
const full = ref(false)
const measure = () => { if (desk.value) height.value = Math.max(560, window.innerHeight - (full.value ? 0 : desk.value.getBoundingClientRect().top + window.scrollY) - (full.value ? 0 : 16)) }
const move = (event: PointerEvent) => {
  const box = desk.value!.getBoundingClientRect()
  wide.value = Math.min(60, Math.max(24, (event.clientX - box.left) / box.width * 100))
}
const drag = (event: PointerEvent) => {
  const bar = event.currentTarget as HTMLElement
  bar.setPointerCapture(event.pointerId)
  bar.addEventListener('pointermove', move)
  bar.addEventListener('lostpointercapture', () => bar.removeEventListener('pointermove', move), { once: true })
}
const toggleFull = () => (document.fullscreenElement ? document.exitFullscreen() : desk.value?.requestFullscreen?.().catch(() => {}))
const onFull = () => { full.value = document.fullscreenElement === desk.value; measure() }

const leave = () => { if (document.visibilityState === 'hidden') save(true) }
let stopWatching = () => {}
onMounted(() => {
  measure()
  window.addEventListener('resize', measure)
  document.addEventListener('fullscreenchange', onFull)
  document.addEventListener('visibilitychange', leave)
  stopWatching = router.on('before', event => { if (event.detail.visit.method === 'get') save(true) })
  ticker = window.setInterval(() => {
    if (props.task.free || run.value.passed || over.value || document.visibilityState !== 'visible') return
    seconds.value++
    if (over.value) { dirty = true; save() }
  }, 1000)
})
onBeforeUnmount(() => {
  window.removeEventListener('resize', measure)
  document.removeEventListener('fullscreenchange', onFull)
  document.removeEventListener('visibilitychange', leave)
  window.clearInterval(ticker)
  window.clearTimeout(timer)
  stopWatching()
})
</script>

<template>
  <div class="mx-auto w-full min-w-0 text-(color:--d-ink) notranslate" translate="no">
    <div class="mb-3 grid grid-cols-2 gap-2 lg:hidden" role="group" :aria-label="t('បង្ហាញ', 'Show')">
      <button v-for="row in ([['task', lesson ? t('មេរៀន', 'Lesson') : t('ភារកិច្ច', 'Task')], ['lab', 'Terminal']] as const)" :key="row[0]" type="button" class="h-11 cursor-pointer rounded-xl border text-[15px]" :class="side === row[0] ? 'border-(--d-accent)' : 'border-(--d-line) text-(color:--d-muted)'" :aria-pressed="side === row[0]" :data-side="row[0]" @click="side = row[0]">{{ row[1] }}</button>
    </div>

    <div ref="desk" class="desk" :style="{ height: `${height}px`, '--wide': `${wide}%` }" data-desk>
      <!-- The task -->
      <section class="side flex min-h-0 min-w-0 flex-col rounded-[28px] border border-(--d-line) bg-(--d-panel)" :class="side !== 'task' && 'max-lg:hidden'" :aria-label="t('ភារកិច្ច', 'Task')">
        <header class="flex items-center justify-between gap-3 border-b border-(--d-line) px-5 py-2.5">
          <Link :href="home" class="inline-flex min-h-10 min-w-0 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4 shrink-0" aria-hidden="true" /><img :src="task.icon" alt="" width="20" height="20" class="size-5 shrink-0"><span class="truncate">{{ say(task.trackName) }}</span></Link>
          <span v-if="run.passed" class="inline-flex shrink-0 items-center gap-1.5 text-sm text-(color:--d-done)" data-passed><Check class="size-4" aria-hidden="true" />{{ lesson ? t('អានរួច', 'Read') : t(`ជាប់ · ${run.xp} XP`, `Passed · ${run.xp} XP`) }}</span>
          <span v-else-if="!task.free" class="inline-flex h-9 shrink-0 items-center gap-2 rounded-full border border-(--d-line-strong) px-3.5 text-[14px] tabular-nums" role="timer" :title="t('ពេលនៅសល់', 'Time left')" data-timer><Clock class="size-4 text-(color:--d-muted)" aria-hidden="true" />{{ clock(limit - seconds) }}</span>
        </header>
        <div v-if="task.track" class="flex gap-x-5 overflow-x-auto border-b border-(--d-line) px-5 sm:px-6" role="group" :aria-label="t('បង្ហាញ', 'Show')">
          <button v-for="row in tabs" :key="row.key" type="button" class="tab" :class="tab === row.key && 'is-on'" :aria-pressed="tab === row.key" :data-tab="row.key" @click="tab = row.key"><img :src="glyph(row.icon)" alt="" width="18" height="18" class="size-[18px]">{{ row.name }}<span v-if="row.key === 'hint' && run.hints.length" class="tabular-nums">{{ run.hints.length }}/{{ task.hintCount }}</span></button>
        </div>
        <div v-if="tab === 'contents'" class="min-h-0 flex-1 overflow-y-auto" data-contents>
          <div class="border-b border-(--d-line) px-5 py-4 sm:px-6">
            <div class="flex items-center justify-between gap-4"><p class="text-[14px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ t(`រួច ${passed(contents)} ក្នុង ${contents.length}`, `${passed(contents)} of ${contents.length} done`) }}</p><LabFilter v-model="onlyLabs" /></div>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-(--d-line)" aria-hidden="true"><span class="block h-full rounded-full bg-(--d-done)" :style="{ width: `${share(contents)}%` }" /></div>
          </div>
          <ItemList :items="shown" small :current="task.slug" />
        </div>
        <div v-else-if="tab === 'hint'" class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
          <p v-if="!run.hints.length" class="mb-2 text-[15px] leading-[1.8] text-(color:--d-muted)">{{ t('សាកធ្វើដោយខ្លួនឯងសិន។ បើជាប់គាំង យកជំនួយម្តងមួយ។', 'Try it yourself first. If you are stuck, take one hint at a time.') }}</p>
          <ul v-if="run.hints.length" class="mb-3 space-y-4" aria-live="polite" data-hints>
            <li v-for="(row, i) in run.hints" :key="i" class="flex items-start gap-3 text-[15px] leading-[1.8]"><img :src="glyph('hint')" alt="" width="22" height="22" class="mt-1 size-[22px] shrink-0"><RichText :text="say(row)" /></li>
          </ul>
          <div class="flex flex-wrap gap-x-6">
            <button v-if="run.hints.length < task.hintCount" type="button" class="help" :disabled="!!busy" data-hint @click="hint"><img :src="glyph('hint')" alt="" width="22" height="22" class="size-[22px]">{{ run.hints.length ? t('ជំនួយមួយទៀត', 'Another hint') : t('បង្ហាញជំនួយ', 'Show a hint') }}<span v-if="!run.passed" class="text-[13px] text-(color:--d-muted)">−10% XP</span></button>
            <button v-if="!run.solution && (run.passed || run.checks >= solutionAfter)" type="button" class="help" :disabled="!!busy" data-solution-open @click="solution">{{ t('បង្ហាញដំណោះស្រាយ', 'Show the solution') }}<span v-if="!run.passed" class="text-[13px] text-(color:--d-muted)">−50% XP</span></button>
          </div>
          <div v-if="run.solution" class="mt-4" data-solution>
            <h2 class="text-[15px] font-medium leading-relaxed">{{ t('ដំណោះស្រាយមួយ', 'One solution') }}</h2>
            <ol class="mt-2 overflow-x-auto rounded-xl bg-[#11151c] px-4 py-3 font-mono text-[13px] leading-[1.9] text-[#e6e9ef]"><li v-for="(row, i) in run.solution" :key="i" class="whitespace-pre"><span class="mr-3 select-none text-[#93a0b4]">{{ row.host }}</span>{{ row.command }}</li></ol>
          </div>
        </div>
        <div v-else class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
          <p class="flex flex-wrap items-center gap-x-3 text-sm text-(color:--d-muted)"><template v-if="lesson">{{ t('មេរៀន', 'Lesson') }} · {{ t(`${task.minutes} នាទី`, `${task.minutes} min`) }}</template><template v-else-if="task.free">{{ t('កន្លែងសាកសេរី', 'Playground') }}</template><template v-else>Lab {{ task.day }} · {{ task.xp }} XP<LevelMark :level="task.level" /></template></p>
          <h1 class="text-[22px] font-medium leading-[1.7]">{{ say(task.title) }}</h1>
          <p class="mt-2 text-[15.5px] leading-[1.9]"><RichText :text="say(task.intro)" /></p>

          <template v-if="lesson">
            <ol class="flow" data-flow><li v-for="(row, i) in task.flow" :key="i"><ArrowRight v-if="i" class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /><span class="box"><img :src="row.icon" alt="" width="32" height="32" class="size-8"><span class="mt-2 block text-[13px] leading-[1.6]">{{ say(row.name) }}</span></span></li></ol>
            <section v-for="(row, i) in task.parts" :key="i" class="mt-6" data-part><h2 class="text-[16.5px] font-medium leading-relaxed">{{ say(row.title) }}</h2><p class="mt-1 text-[15.5px] leading-[1.9]"><RichText :text="say(row.text)" /></p>
              <ul v-if="row.commands.length" class="mt-2.5 space-y-1.5"><li v-for="command in row.commands" :key="command"><button type="button" class="try is-ticked" :title="t('ចុចដើម្បីដំណើរការ', 'Click to run it')" :disabled="!!running[active]" @click="tryIt(command)"><span class="min-w-0">{{ command }}</span><Check v-if="worked.has(command)" class="size-4 shrink-0 text-[#5fe0a0]" aria-hidden="true" /><span v-if="worked.has(command)" class="sr-only">{{ t('បានដំណើរការ', 'has run') }}</span></button></li></ul>
            </section>
          </template>
          <div v-else-if="task.free" class="mt-6 space-y-5" data-tries>
            <section v-for="row in task.tries" :key="row.title.en ?? ''"><h2 class="text-[15px] font-medium leading-relaxed">{{ say(row.title) }}</h2><ul class="mt-2 space-y-1.5"><li v-for="command in row.commands" :key="command"><button type="button" class="try" :title="t('ចុចដើម្បីដំណើរការ', 'Click to run it')" :disabled="!!running[active]" @click="tryIt(command)">{{ command }}</button></li></ul></section>
          </div>
          <template v-else>
          <h2 class="mt-6 flex items-center justify-between text-[15px] font-medium leading-relaxed">{{ t('អ្វីដែលត្រូវសម្រេច', 'What has to be true at the end') }}<span v-if="results" class="font-normal tabular-nums text-(color:--d-muted)" data-reached>{{ reached }}/{{ task.goals.length }}</span></h2>
          <div class="mt-2 flex gap-1" aria-hidden="true" data-steps><span v-for="(goal, i) in task.goals" :key="i" class="h-1.5 flex-1 rounded-full" :class="results ? results[i]?.ok ? 'bg-(--d-done)' : 'bg-[#c22744]' : 'bg-(--d-line-strong)'" /></div>
          <ul class="mt-2 divide-y divide-(--d-line)" data-goals>
            <li v-for="(goal, i) in task.goals" :key="i" class="flex items-start gap-3 py-3 text-[15px] leading-[1.8]" :data-goal="results ? results[i]?.ok ? 'ok' : 'no' : 'open'">
              <span class="mt-1 grid size-5 shrink-0 place-items-center"><Check v-if="results?.[i]?.ok" class="size-5 text-(color:--d-done)" aria-hidden="true" /><X v-else-if="results" class="bad size-5" aria-hidden="true" /><Circle v-else class="size-4 text-(color:--d-muted)" aria-hidden="true" /></span>
              <div class="min-w-0 flex-1">
                <label v-if="goal.asks" :for="`answer-${i}`"><RichText :text="say(goal)" /></label><RichText v-else :text="say(goal)" />
                <span v-if="results" class="sr-only">{{ results[i]?.ok ? t('ត្រឹមត្រូវ', 'reached') : t('មិនទាន់', 'not yet') }}</span>
                <input v-if="goal.asks" :id="`answer-${i}`" v-model="answers[i]" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="200" :placeholder="t('វាយចម្លើយរបស់អ្នក', 'Type your answer')" class="mt-2 block h-11 w-full rounded-xl border border-(--d-line-strong) bg-(--d-panel) px-4 font-mono text-[14.5px] outline-none placeholder:font-sans placeholder:text-(color:--d-muted) focus:border-(--d-accent)" @input="touch" @keydown.enter="check">
                <p v-if="results?.[i]?.why" class="bad mt-1 text-[14px] leading-relaxed"><RichText :text="say(results[i].why)" /></p>
              </div>
            </li>
          </ul>

          </template>
        </div>
        <footer class="border-t border-(--d-line) px-5 py-4 sm:px-6">
          <LiveStatus v-if="busy === 'check'" class="mb-2" :text="t('កំពុងពិនិត្យម៉ាស៊ីនរបស់អ្នក', 'Checking your machines')" />
          <p v-if="won" class="mb-3 text-[15px] leading-relaxed text-(color:--d-done)" role="status" data-won>{{ t(`ត្រឹមត្រូវទាំងអស់! អ្នកទទួលបាន ${run.xp} XP។`, `All correct! You earned ${run.xp} XP.`) }}</p>
          <p v-if="over" class="mb-3 text-[15px] leading-relaxed" role="alert" data-over>{{ t('អស់ពេល 60 នាទីហើយ។ សូមចាប់ផ្តើម lab ម្តងទៀត។', 'The 60 minutes are over. Please start the lab again.') }}</p>
          <p v-if="failed" class="bad mb-3 text-[15px] leading-relaxed" role="alert">{{ failed }}</p>
          <div class="flex flex-wrap items-center gap-3">
            <button v-if="lesson" type="button" class="dash-solid h-12 min-w-0 flex-1 cursor-pointer px-5 text-[15px]" :disabled="!!busy" data-done @click="finish"><span class="truncate">{{ next && nextOpen ? t(`អានរួច បន្តទៅ ${nextLabel(next)}`, `Done, on to ${nextLabel(next)}`) : t('អានរួច ត្រឡប់ទៅវគ្គ', 'Done, back to the course') }}</span><ArrowRight class="size-4 shrink-0" aria-hidden="true" /></button>
            <Link v-else-if="won && next" :href="`${LAB}/${next.slug}`" class="dash-solid h-12 min-w-0 flex-1 px-5 text-[15px]" data-next><span class="truncate">{{ t(`បន្ទាប់៖ ${nextLabel(next)}`, `Next: ${nextLabel(next)}`) }}</span><ArrowRight class="size-4 shrink-0" aria-hidden="true" /></Link>
            <Link v-else-if="won" :href="home" class="dash-solid h-12 flex-1 px-5 text-[15px]">{{ t('បញ្ចប់វគ្គនេះ', 'Back to the course') }}</Link>
            <button v-else-if="!task.free" type="button" class="dash-solid h-12 flex-1 cursor-pointer px-5 text-[15px]" :disabled="!!busy || over" data-check @click="check">{{ t('ពិនិត្យ', 'Check') }}</button>
            <button type="button" class="dash-outline h-12 cursor-pointer px-4 text-[15px]" :disabled="!!busy" :aria-label="lesson && !sure ? t('ចាប់ផ្តើមម៉ាស៊ីនឡើងវិញ', 'Start the machines again') : undefined" :title="lesson && !sure ? t('ចាប់ផ្តើមម៉ាស៊ីនឡើងវិញ', 'Start the machines again') : undefined" data-restart @click="restart" @blur="sure = false"><RotateCcw class="size-4 shrink-0" aria-hidden="true" />{{ sure ? t('ចុចម្តងទៀតដើម្បីលុប', 'Click again to clear') : lesson ? '' : t('ចាប់ផ្តើមឡើងវិញ', 'Start again') }}</button>
          </div>
          <p class="mt-2 h-5 text-[13px]" :class="saved === 'failed' ? 'bad' : 'text-(color:--d-muted)'" role="status" data-saved>{{ saved === 'saved' ? t('បានរក្សាទុក', 'Saved') : saved === 'failed' ? t('មិនទាន់រក្សាទុក', 'Not saved yet') : '' }}</p>
        </footer>
      </section>

      <div class="bar" role="separator" aria-orientation="vertical" tabindex="0" :aria-label="t('ប្តូរទំហំ', 'Resize')" :aria-valuenow="Math.round(wide)" aria-valuemin="24" aria-valuemax="60" @pointerdown.prevent="drag" @keydown.left.prevent="wide = Math.max(24, wide - 3)" @keydown.right.prevent="wide = Math.min(60, wide + 3)" />

      <!-- The machines -->
      <section class="lab relative flex min-h-0 min-w-0 flex-col overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)" :class="side !== 'lab' && 'max-lg:hidden'" :aria-label="t('ម៉ាស៊ីន', 'Machines')">
        <div v-show="!tall" class="flex h-[42%] min-h-0 flex-col border-b border-(--d-line)">
          <div class="flex items-center gap-6 border-b border-(--d-line) px-5" role="group" :aria-label="t('ខាងលើ', 'Upper part')">
            <button v-if="names.length > 1" type="button" class="tab" :class="upper === 'map' && 'is-on'" :aria-pressed="upper === 'map'" data-top="map" @click="top = 'map'"><img :src="glyph('network')" alt="" width="18" height="18" class="size-[18px]">{{ t('ផែនទីបណ្តាញ', 'Network map') }}</button>
            <button v-if="files" type="button" class="tab" :class="upper === 'files' && 'is-on'" :aria-pressed="upper === 'files'" data-top="files" @click="top = 'files'"><img :src="glyph('document')" alt="" width="18" height="18" class="size-[18px]">{{ t(`ឯកសារលើ ${host}`, `Files on ${host}`) }}</button>
          </div>
          <div class="min-h-0 flex-1">
            <NetworkMap v-if="upper === 'map'" :world="world" :version="version" :active="host" @open="open" />
            <FileTree v-else :key="`${round}-${host}`" :host="world.hosts[host]" :version="version" :busy="!!running[active] || over" @open="openFile" />
          </div>
        </div>

        <div class="flex min-h-0 flex-1 flex-col">
          <div class="flex items-center gap-x-5 border-b border-(--d-line) pl-5 pr-2">
            <div class="flex min-w-0 flex-1 gap-x-5 overflow-x-auto" role="group" :aria-label="t('ខាងក្រោម', 'Lower part')">
              <button v-for="row in panels" :key="row.key" type="button" class="tab" :class="panel === row.key && 'is-on'" :aria-pressed="panel === row.key" :data-panel="row.key" @click="panel = row.key">{{ row.name }}<span v-if="row.count" class="badge">{{ row.count }}</span></button>
            </div>
            <button type="button" class="tool" :aria-pressed="tall" :aria-label="tall ? t('បង្ហាញផ្នែកខាងលើ', 'Show the upper part') : t('ពង្រីក terminal', 'Make the terminal taller')" :title="tall ? t('បង្ហាញផ្នែកខាងលើ', 'Show the upper part') : t('ពង្រីក terminal', 'Make the terminal taller')" data-tall @click="tall = !tall"><svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.500" y="4" width="17" height="16" rx="2.500" /><path :d="tall ? 'M3.500 11H20.500' : 'M3.500 8H20.500'" /></svg></button>
            <button type="button" class="tool" :aria-label="full ? t('ចេញពីពេញអេក្រង់', 'Leave full screen') : t('ពេញអេក្រង់', 'Full screen')" :title="full ? t('ចេញពីពេញអេក្រង់', 'Leave full screen') : t('ពេញអេក្រង់', 'Full screen')" data-full @click="toggleFull"><component :is="full ? Minimize2 : Maximize2" class="size-[18px]" aria-hidden="true" /></button>
          </div>

          <div v-show="panel === 'terminal'" class="flex min-h-0 flex-1 flex-col bg-[#11151c]">
            <div class="flex shrink-0 gap-1 overflow-x-auto border-b border-[#2a313d] px-2 pt-1.5" role="group" :aria-label="t('Terminal ដែលបើក', 'Open terminals')">
              <span v-for="row in opened" :key="row.id" class="host" :class="active === row.id && 'is-on'"><button type="button" class="h-9 cursor-pointer whitespace-nowrap pl-3" :class="opened.length > 1 ? 'pr-1' : 'pr-3'" :aria-pressed="active === row.id" :data-host="row.id" @click="show(row.id)">{{ row.id }}</button><button v-if="opened.length > 1" type="button" class="grid size-8 cursor-pointer place-items-center text-[#93a0b4] hover:text-white" :aria-label="t(`បិទ terminal ${row.id}`, `Close the terminal ${row.id}`)" @click="shut(row.id)"><X class="size-3.5" aria-hidden="true" /></button></span>
              <button v-if="opened.length < MOST" type="button" class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-lg text-[#93a0b4] hover:bg-[#232a36] hover:text-white" :aria-label="t(`បើក terminal មួយទៀតលើ ${host}`, `Open another terminal on ${host}`)" :title="t(`បើក terminal មួយទៀតលើ ${host}`, `Open another terminal on ${host}`)" data-add @click="add(host)"><Plus class="size-4" aria-hidden="true" /></button>
            </div>
            <div class="min-h-0 flex-1"><TermPane v-for="(row, i) in opened" v-show="active === row.id" :id="row.id" :key="`${round}-${row.id}`" ref="terminals" :world="world" :host="row.host" :label="`Terminal ${row.id}`" :closed="over" :banner="i === 0 && row.id === task.start" @done="done" @busy="running = { ...running, [row.id]: $event }" @edit="(title, text, keep) => nano = { title, text, save: keep }" /></div>
          </div>

          <div v-if="panel === 'problems'" class="min-h-0 flex-1 overflow-y-auto" data-problems>
            <p v-if="!problems.length" class="empty">{{ t('គ្មានបញ្ហាទេ។ បើបញ្ជាណាមួយខុស វានឹងបង្ហាញនៅទីនេះ ជាមួយដំបូន្មាន។', 'No problems. When a command goes wrong, it is shown here with advice.') }}</p>
            <ul v-else class="divide-y divide-(--d-line)"><li v-for="row in problems" :key="row.id" class="px-5 py-3.5"><p class="truncate font-mono text-[13.5px]" :title="row.command"><span class="mr-3 text-(color:--d-muted)">{{ row.host }}</span>{{ row.command }}</p><p class="bad mt-1 whitespace-pre-line break-words font-mono text-[13px] leading-relaxed">{{ row.message }}</p><p class="mt-1 text-[14.5px] leading-[1.8]"><RichText :text="tipFor(row)" /></p></li></ul>
          </div>

          <div v-if="panel === 'output'" class="min-h-0 flex-1 overflow-y-auto" data-output>
            <p v-if="!checks.length" class="empty">{{ t('ចុច «ពិនិត្យ» ដើម្បីមើលលទ្ធផលតេស្តនីមួយៗនៅទីនេះ។', 'Press “Check” to see the result of every test here.') }}</p>
            <ul v-else class="divide-y divide-(--d-line)"><li v-for="row in checks" :key="row.id" class="px-5 py-3.5"><p class="text-[14px] tabular-nums text-(color:--d-muted)">{{ row.at }} · {{ t(`ជាប់ ${row.results.filter(r => r.ok).length} ក្នុង ${row.results.length}`, `${row.results.filter(r => r.ok).length} of ${row.results.length} passed`) }}</p><ul class="mt-1.5 space-y-1.5"><li v-for="(r, i) in row.results" :key="i" class="flex items-start gap-2.5 text-[14.5px] leading-[1.8]"><Check v-if="r.ok" class="mt-1.5 size-4 shrink-0 text-(color:--d-done)" aria-hidden="true" /><X v-else class="bad mt-1.5 size-4 shrink-0" aria-hidden="true" /><span class="min-w-0"><RichText :text="say(task.goals[i])" /><span v-if="r.why" class="bad block"><RichText :text="say(r.why)" /></span></span></li></ul></li></ul>
          </div>

          <div v-if="panel === 'commands'" class="min-h-0 flex-1 overflow-y-auto" data-commands>
            <p v-if="!commands.length" class="empty">{{ t('មិនទាន់មានបញ្ជាទេ', 'No commands yet') }}</p>
            <ol v-else class="py-2"><li v-for="(row, i) in commands" :key="i" class="flex items-center gap-3 px-5 py-1 font-mono text-[13.5px] leading-relaxed"><Check v-if="row.ok" class="size-3.5 shrink-0 text-(color:--d-done)" aria-hidden="true" /><X v-else class="bad size-3.5 shrink-0" aria-hidden="true" /><span class="shrink-0 text-(color:--d-muted)">{{ row.h }}</span><span class="truncate" :title="row.c">{{ row.c }}</span></li></ol>
          </div>
        </div>
        <NanoPane v-if="nano" v-bind="nano" @close="closeNano" @saved="done(null)" />
      </section>
    </div>
  </div>
</template>

<style scoped>
.desk { display: grid; grid-template-columns: minmax(0, 1fr); background: var(--d-canvas); }
.bar { display: none; }
@media (min-width: 1024px) {
  .desk { grid-template-columns: minmax(320px, var(--wide)) 14px minmax(0, 1fr); }
  .bar { position: relative; display: block; cursor: col-resize; touch-action: none; }
  .bar::after { content: ''; position: absolute; top: calc(50% - 22px); left: 5px; width: 4px; height: 44px; border-radius: 4px; background: var(--d-line-strong); }
  .bar:hover::after, .bar:focus-visible::after { background: var(--d-accent); }
  .bar:focus-visible { outline: none; }
}
.desk:fullscreen { padding: 12px; }
.tab { display: inline-flex; height: 44px; flex-shrink: 0; align-items: center; gap: 8px; border-bottom: 2px solid transparent; font-size: 14px; white-space: nowrap; color: var(--d-muted); cursor: pointer; }
.tab:hover { color: var(--d-ink); }
.tab.is-on { border-color: var(--d-accent); color: var(--d-ink); }
.badge { min-width: 20px; border-radius: 999px; background: #c22744; padding: 0 6px; text-align: center; font-size: 12px; line-height: 20px; color: #fff; font-variant-numeric: tabular-nums; }
.tool { display: grid; width: 40px; height: 40px; flex-shrink: 0; place-items: center; border-radius: 999px; color: var(--d-muted); cursor: pointer; }
.tool:hover { background: var(--d-line); color: var(--d-ink); }
.host { display: inline-flex; flex-shrink: 0; align-items: center; border-radius: 14px 14px 0 0; font-family: Consolas, 'SFMono-Regular', Menlo, monospace; font-size: 13px; color: #93a0b4; }
.host.is-on { background: #232a36; color: #fff; }
.try { width: 100%; overflow-wrap: anywhere; border-radius: 999px; background: #11151c; padding: 7px 14px; text-align: left; font-family: Consolas, 'SFMono-Regular', Menlo, monospace; font-size: 13px; line-height: 1.7; color: #e6e9ef; cursor: pointer; }
.try:hover:not(:disabled) { background: #232a36; }
.try:focus-visible { outline: 2px solid var(--d-accent); outline-offset: 2px; }
.try.is-ticked { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.flow { display: flex; margin-top: 18px; }
.flow li { display: flex; min-width: 0; flex: 1; align-items: center; gap: 8px; }
.flow li:not(:first-child) { flex: 1.25; margin-left: 8px; }
.box { display: flex; height: 100%; min-width: 0; flex: 1; flex-direction: column; align-items: center; border: 1px solid var(--d-line); border-radius: 22px; padding: 14px 6px; text-align: center; overflow-wrap: anywhere; }
.help { display: inline-flex; min-height: 44px; align-items: center; gap: 10px; font-size: 15px; cursor: pointer; text-underline-offset: 4px; }
.help:hover { text-decoration: underline; }
.empty { padding: 28px 20px; text-align: center; font-size: 15px; line-height: 1.8; color: var(--d-muted); text-wrap: balance; }
.bad { color: #c22744; }
:global(.dark .desk .bad) { color: #ff8b9c; }
</style>
