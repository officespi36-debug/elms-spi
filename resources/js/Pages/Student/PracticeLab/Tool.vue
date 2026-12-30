<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, reactive, ref, shallowRef, useTemplateRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, Download, LoaderCircle, Play, Save, Send, Trash2 } from 'lucide-vue-next'
import { labRequest } from '@/lab/api'
import { loadTool } from '@/lab/tools'
import { applyExercise, isEmpty, outcomeOf } from '@/lab/tools/outcome'
import { startOf, type Tool } from '@/lab/tools/types'
import ExerciseCard from '@/Components/Student/Lab/ExerciseCard.vue'
import StepBar from '@/Components/Student/Lab/StepBar.vue'
import SubmitDialog from '@/Components/Student/Lab/SubmitDialog.vue'
import WorkRail from '@/Components/Student/Lab/WorkRail.vue'
import { bad, good } from '@/Components/Student/Lab/Tools/ui'
import FieldPanel from '@/Components/Sensors/FieldPanel.vue'
import { fieldData, fieldReport, type Device, type Point } from '@/Components/Sensors/sensors'
import { useLabWork } from '@/Components/Student/Lab/useLabWork'
import { labImage, programOf, say, t, type Exercise, type Run, type Sent, type Work } from '@/Components/Student/Lab/work'
import StudentLayout from '@/Layouts/StudentLayout.vue'

const props = defineProps<{ tool: { code: string; program: string; km: string; en: string }; exercises: Exercise[]; projects: { id: number; title: string; in_portfolio: boolean }[]; work: Work }>()
const title = computed(() => t(props.tool.km, props.tool.en))
const program = programOf(props.tool.program)!
const lab = useLabWork(props.work)

const VIEWS: Record<Tool['kind'], any> = {
  model: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/ModelTool.vue')),
  quiz: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/QuizTool.vue')),
  sheet: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/SheetTool.vue')),
  shell: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/ShellTool.vue')),
  code: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/CodeTool.vue')),
  cards: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/CardsTool.vue')),
  speak: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/SpeakTool.vue')),
  web: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/WebTool.vue')),
  algorithm: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/AlgorithmTool.vue')),
}

const def = shallowRef<Tool>()
const state = shallowRef<any>()
const draw = ref(0) // a new number draws the tool afresh
const view = useTemplateRef<any>('view')
const report = ref('')
// Readings of a real field, put next to the lab and kept with the work.
const takesField = props.tool.code === 'AG-L03'
const fullReport = computed(() => (state.value?.field ? `${report.value}\n\n${fieldReport(state.value.field)}` : report.value))
const message = ref<{ text: string; ok: boolean } | null>(null)
const failed = (error: unknown) => { message.value = { text: (error as Error).message, ok: false } }

// ── The work on the page ──
const exercise = ref<string | null>(null)
const saved = ref([...props.projects])
const open = ref<number | null>(null)
const name = ref('')
const inPortfolio = ref(false)
const busy = ref(false)
const ran = ref(false)
const kept = ref('')
const picture = () => JSON.stringify([state.value, exercise.value, name.value, inPortfolio.value])
const dirty = computed(() => !!state.value && picture() !== kept.value)
const sent = computed(() => lab.sentOf(open.value))
const exerciseTitle = computed(() => say(props.exercises.find(row => row.id === exercise.value)?.title) || title.value)

const put = (next: any, id: string | null) => {
  state.value = reactive(next)
  exercise.value = props.exercises.some(row => row.id === id) ? id : null
  draw.value++
  message.value = null
}
const begin = (row: Exercise | null) => {
  const next = startOf(def.value!)
  applyExercise(next, row?.set)
  if (state.value?.field) next.field = state.value.field
  put(next, row?.id ?? null)
  open.value = null
  name.value = ''
  inPortfolio.value = false
  ran.value = false
  kept.value = picture()
}
// Something of the student's own is on the page and not saved.
const mayLeave = () => !dirty.value || (!ran.value && !open.value && !name.value && !touched()) || confirm(t('ការងារនេះមិនទាន់រក្សាទុក។ បន្តដោយមិនរក្សាទុក?', 'This work is not saved. Go on without saving?'))
const touched = () => {
  const fresh = startOf(def.value!)
  applyExercise(fresh, props.exercises.find(row => row.id === exercise.value)?.set)
  if (state.value.field) fresh.field = state.value.field
  return JSON.stringify(fresh) !== JSON.stringify(state.value)
}
const choose = (row: Exercise | null) => { if (mayLeave()) begin(row) }

const load = async (id: number) => {
  busy.value = true
  try {
    const { project } = await labRequest<{ project: any }>(`/projects/${id}`)
    // Work saved by an older version of a tool gets the parts it does not have yet.
    put({ ...startOf(def.value!), ...JSON.parse(project.content).state }, project.exercise)
    open.value = id
    name.value = project.title
    inPortfolio.value = project.in_portfolio
    ran.value = true
    kept.value = picture()
  } catch (error) { failed(error) } finally { busy.value = false }
}
const save = async () => {
  if (busy.value) return false
  busy.value = true
  message.value = null
  try {
    const now = picture()
    const body = { title: name.value.trim() || exerciseTitle.value, language: 'worksheet', tool: props.tool.code, exercise: exercise.value, in_portfolio: inPortfolio.value, content: JSON.stringify({ state: state.value, report: fullReport.value.slice(0, 15000) }) }
    const { project } = open.value
      ? await labRequest<{ project: any }>(`/projects/${open.value}`, 'PUT', body)
      : await labRequest<{ project: any }>('/projects', 'POST', body)
    saved.value = [{ id: project.id, title: project.title, in_portfolio: project.in_portfolio }, ...saved.value.filter(item => item.id !== project.id)]
    open.value = project.id
    // Changes made while the request was on its way are still unsaved.
    const same = now === picture()
    name.value ||= project.title
    if (same) kept.value = picture()
    message.value = { text: t('បានរក្សាទុក', 'Saved'), ok: true }
    return true
  } catch (error) { failed(error); return false } finally { busy.value = false }
}
const remove = async () => {
  if (!open.value || !confirm(t('លុបការងារនេះចោល?', 'Delete this work?'))) return
  busy.value = true
  try {
    await labRequest(`/projects/${open.value}`, 'DELETE')
    saved.value = saved.value.filter(item => item.id !== open.value)
    begin(props.exercises.find(row => row.id === exercise.value) ?? null)
    message.value = { text: t('បានលុប', 'Deleted'), ok: true }
  } catch (error) { failed(error) } finally { busy.value = false }
}

// ── Runs ──
const running = ref(false)
const record = async (end?: { ok: boolean; ms: number }) => {
  running.value = true
  message.value = null
  try {
    const outcome = outcomeOf(def.value!, state.value)
    if (def.value!.kind === 'code') outcome.ok = !end?.ok || /^FAILED/m.test(state.value.output) ? false : /^OK\s*$/m.test(state.value.output) ? true : null
    ran.value = true
    await lab.record(props.tool.code, exercise.value, JSON.stringify(state.value), fullReport.value, outcome, end?.ms)
  } catch (error) { failed(error) } finally { running.value = false }
}
const run = async () => {
  if (running.value || !def.value) return
  if (def.value.kind === 'code') {
    running.value = true
    message.value = null
    const problem = await view.value?.run?.()
    running.value = false
    if (problem) message.value = { text: problem, ok: false }
    return
  }
  if (isEmpty(def.value, state.value)) {
    message.value = { text: ({ quiz: t('ឆ្លើយសំណួរយ៉ាងតិចមួយជាមុនសិន', 'Answer at least one question first'), shell: t('វាយពាក្យបញ្ជាយ៉ាងតិចមួយជាមុនសិន', 'Type at least one command first'), cards: t('មើលបណ្ណយ៉ាងតិចមួយជាមុនសិន', 'Go through at least one card first'), speak: t('វាយតម្លៃប្រយោគយ៉ាងតិចមួយជាមុនសិន', 'Rate at least one sentence first') } as Record<string, string>)[def.value.kind], ok: false }
    return
  }
  if (def.value.kind === 'model') {
    state.value.ran = { ...state.value.v }
    await Promise.resolve() // the report follows the new result
  }
  await record()
}
const busyRun = ref<number | null>(null)
const reopen = async (row: Run) => {
  if (!mayLeave()) return
  busyRun.value = row.id
  try {
    const found = await lab.openRun(row.id)
    // The saved work stays open, so an earlier run can be put back into it.
    put({ ...startOf(def.value!), ...JSON.parse(found.input) }, found.exercise_id)
    ran.value = true
  } catch (error) { failed(error) } finally { busyRun.value = null }
}

// ── Handing in ──
const dialog = useTemplateRef<InstanceType<typeof SubmitDialog>>('dialog')
const askSubmit = () => {
  if (!ran.value) { message.value = { text: t('សូមដំណើរការម្តងជាមុនសិន', 'Run the lab once first'), ok: false }; return }
  void dialog.value?.open(name.value.trim() || exerciseTitle.value, sent.value?.course?.id)
}
const send = async (course: number, note: string) => {
  if ((!open.value || dirty.value) && !(await save())) throw new Error(message.value?.text ?? '')
  await lab.submit(open.value!, course, note)
  message.value = { text: t('បានប្រគល់ជូនគ្រូ', 'Handed in to your teacher'), ok: true }
}
const keepWork = async () => (!!open.value && !dirty.value) || await save()
const withdraw = async (row: Sent) => {
  if (!confirm(t('ដកការដាក់ស្នើនេះវិញ?', 'Take this work back?'))) return
  busy.value = true
  try { await lab.withdraw(row.id) } catch (error) { failed(error) } finally { busy.value = false }
}

const download = () => {
  const url = URL.createObjectURL(new Blob([`\ufeff${props.tool.code} · ${title.value}\n${name.value}\n\n${fullReport.value}\n`], { type: 'text/plain;charset=utf-8' }))
  Object.assign(document.createElement('a'), { href: url, download: `${props.tool.code}.txt` }).click()
  URL.revokeObjectURL(url)
}

const loadField = async (id: number) => {
  const { device, points } = await labRequest<{ device: Device; points: Point[] }>(`/sensors/${id}/readings?days=7`)
  if (points.length) state.value.field = fieldData(device, points)
  else message.value = { text: t('ឧបករណ៍នេះមិនមានទិន្នន័យក្នុង 7 ថ្ងៃចុងក្រោយទេ', 'This device has no readings from the last 7 days'), ok: false }
}

const runName = computed(() => (def.value?.kind === 'quiz' ? t('ពិនិត្យចម្លើយ', 'Check answers') : def.value && ['cards', 'speak', 'shell', 'web'].includes(def.value.kind) ? t('កត់ត្រាលទ្ធផល', 'Record result') : t('ដំណើរការ', 'Run')))
const guard = (event: BeforeUnloadEvent) => { if (dirty.value && ran.value) event.preventDefault() }
onMounted(async () => {
  window.addEventListener('beforeunload', guard)
  try {
    def.value = await loadTool(props.tool.program, props.tool.code)
    if (!def.value) throw new Error(t('រកមិនឃើញបន្ទប់អនុវត្តនេះទេ។', 'This lab was not found.'))
    const asked = new URLSearchParams(location.search)
    const sensor = takesField ? Number(asked.get('sensor')) : 0
    begin((sensor && props.exercises.find(row => row.id === 'real-field')) || props.exercises[0] || null)
    if (sensor) await loadField(sensor)
    if (Number(asked.get('project'))) await load(Number(asked.get('project')))
    else if (Number(asked.get('run'))) await reopen({ id: Number(asked.get('run')) } as Run)
  } catch (error) { failed(error) }
})
onBeforeUnmount(() => window.removeEventListener('beforeunload', guard))
</script>

<template>
  <StudentLayout :title="title">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" :data-tool="tool.code">
      <header class="pb-6 pt-1">
        <Link :href="`/student/practice-lab/${program.slug}`" class="inline-flex min-h-10 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4" aria-hidden="true" />{{ say(program) }}</Link>
        <div class="mt-1 flex min-w-0 items-center gap-4"><img :src="labImage(tool.code)" alt="" width="48" height="48" class="size-11 shrink-0 sm:size-12" /><h1 class="min-w-0 text-[24px] font-light leading-[1.5] sm:text-[32px]">{{ title }}</h1></div>
        <StepBar class="mt-5 max-w-4xl" :loaded="!!exercise || ran" :ran="ran" :saved="!!open && !dirty" :sent="!!sent && sent.status !== 'returned'" :graded="sent?.status === 'graded'" />
      </header>

      <p v-if="message && !def" role="alert" :class="['text-[15px]', bad]">{{ message.text }}</p>
      <div v-if="!def && !message" class="grid min-h-60 place-items-center"><LoaderCircle class="size-7 animate-spin text-(color:--d-accent)" :aria-label="t('កំពុងផ្ទុក', 'Loading')" /></div>
      <div v-if="def && state" class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
        <div class="min-w-0 space-y-4">
          <ExerciseCard :exercises="exercises" :current="exercise" @load="choose" />

          <div class="z-20 sm:sticky sm:top-[72px] rounded-[28px] border border-(--d-line) bg-(--d-panel) px-4 py-3 sm:px-5" data-bar>
            <div class="flex flex-wrap items-center gap-2.5">
              <button type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60 max-sm:w-full" :disabled="running" data-run-button @click="run"><LoaderCircle v-if="running" class="size-4 animate-spin" aria-hidden="true" /><Play v-else class="size-4" aria-hidden="true" />{{ runName }}</button>
              <input v-model="name" maxlength="120" :aria-label="t('ឈ្មោះការងារ', 'Name of the work')" :placeholder="exerciseTitle" class="h-11 min-w-0 flex-1 rounded-xl border border-(--d-line-strong) bg-transparent px-3.5 text-[15px] outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent) max-sm:w-full max-sm:flex-none" data-name />
              <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-50 max-sm:flex-1" :disabled="busy || (!!open && !dirty)" data-save @click="save"><Save class="size-4" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button>
              <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-50 max-sm:flex-1" :disabled="busy || sent?.status === 'graded'" data-submit @click="askSubmit"><Send class="size-4" aria-hidden="true" />{{ sent ? t('ប្រគល់ម្តងទៀត', 'Hand in again') : t('ប្រគល់', 'Submit') }}</button>
            </div>
            <p v-if="message" :role="message.ok ? 'status' : 'alert'" :class="['mt-2 text-sm leading-relaxed', message.ok ? good : bad]" data-message>{{ message.text }}</p>
          </div>

          <FieldPanel v-if="state.field" :data="state.field" @remove="delete state.field" />
          <Link v-else-if="takesField" href="/student/practice-lab/sensors" class="inline-flex min-h-10 items-center gap-2 px-1 text-[15px] text-(color:--d-muted) underline underline-offset-4 hover:text-(color:--d-ink)" data-take-field>{{ t('ប្រើទិន្នន័យពីសេនស័រចម្ការ', 'Use readings from a field sensor') }}</Link>

          <component :is="VIEWS[def.kind]" ref="view" :key="draw" v-model:report="report" :def="def" :state="state" @ran="record" />

          <div class="flex flex-wrap items-center gap-x-6 gap-y-2 px-1 text-sm">
            <label class="flex min-h-10 cursor-pointer items-center gap-2.5"><input v-model="inPortfolio" type="checkbox" class="size-4 accent-(--d-accent)" />{{ t('បង្ហាញក្នុងសំណុំស្នាដៃ', 'Show in my portfolio') }}</label>
            <button type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-(color:--d-muted) hover:text-(color:--d-ink)" @click="download"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយករបាយការណ៍', 'Download report') }}</button>
            <button v-if="open" type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-(color:--d-muted) hover:text-[#c22744] dark:hover:text-[#ff8b9c]" :disabled="busy" data-delete @click="remove"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
          </div>
        </div>
        <WorkRail :runs="lab.runs.value" :sent="sent" :saved="saved" :open="open" :busy="busy" :busy-run="busyRun" @run="reopen" @work="id => id !== open && mayLeave() && load(id)" @fresh="choose(exercises.find(row => row.id === exercise) ?? null)" @withdraw="withdraw" />
      </div>
      <SubmitDialog ref="dialog" :courses="lab.courses" :send="send" :save="keepWork" />
    </div>
  </StudentLayout>
</template>
