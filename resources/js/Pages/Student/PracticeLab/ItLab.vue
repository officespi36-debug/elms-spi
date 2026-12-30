<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowLeft, LoaderCircle, Play, Save, Send, Sparkles, Square, Trash2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { labRequest } from '@/lab/api'
import { CodeRunner, type LabLanguage } from '@/lab/runner'
import { CODE_TEMPLATES, DIAGRAM_TEMPLATES } from '@/lab/templates'
import ExerciseCard from '@/Components/Student/Lab/ExerciseCard.vue'
import StepBar from '@/Components/Student/Lab/StepBar.vue'
import SubmitDialog from '@/Components/Student/Lab/SubmitDialog.vue'
import WorkRail from '@/Components/Student/Lab/WorkRail.vue'
import { useLabWork } from '@/Components/Student/Lab/useLabWork'
import { labImage, say, type Exercise, type Run, type Sent, type Work } from '@/Components/Student/Lab/work'
import { canOpen } from '@/Components/Student/studentNav'
import StudentLayout from '@/Layouts/StudentLayout.vue'

// Large tools, loaded after the page itself.
const CodeEditor = defineAsyncComponent(() => import('@/Components/Student/Lab/CodeEditor.vue'))
const LabTerminal = defineAsyncComponent(() => import('@/Components/Student/Lab/LabTerminal.vue'))
const DiagramPreview = defineAsyncComponent(() => import('@/Components/Student/Lab/DiagramPreview.vue'))

type Tool = LabLanguage | 'mermaid'
interface SavedProject { id: number; title: string; language: Tool; in_portfolio: boolean }
interface Review { summary: string; bugs?: string[]; best_practices?: string[]; suggested_code?: string; rating?: number }

const props = defineProps<{ projects: SavedProject[]; languages: Tool[]; exercises: Exercise[]; work: Work }>()
const lab = useLabWork(props.work)

const isKm = computed(() => i18n.locale.value === 'km')
const t = (km: string, en: string) => (isKm.value ? km : en)
const title = computed(() => ({ python: t('អនុវត្ត Python', 'Python Lab'), sql: t('អនុវត្ត SQL', 'SQL Playground'), mermaid: t('រចនាដ្យាក្រាម', 'Diagram Designer') } as Record<string, string>)[tool.value] ?? t('កម្មវិធីសរសេរកូដ', 'Code Editor'))

// ── Which lab the language belongs to ──
const labOf = (language: Tool) => ({ python: 'LAB-04', sql: 'LAB-05', mermaid: 'LAB-06' } as Record<string, string>)[language] ?? 'LAB-01'
const labsNow = computed(() => (isDiagram.value ? ['LAB-06', 'LAB-07'] : [labOf(tool.value)]))
const exercises = computed(() => props.exercises.filter(row => labsNow.value.includes(row.tool!) && (row.tool !== 'LAB-01' || row.set?.language === tool.value)))
const exercise = ref<string | null>(null)
const runs = computed(() => lab.runs.value.filter(row => labsNow.value.includes(row.tool)))

const TOOLS = ([
  { id: 'python', name: 'Python', monaco: 'python' },
  { id: 'c', name: 'C / C++', monaco: 'cpp' },
  { id: 'php', name: 'PHP', monaco: 'php' },
  { id: 'javascript', name: 'JavaScript', monaco: 'javascript' },
  { id: 'sql', name: 'SQL', monaco: 'sql' },
  { id: 'mermaid', name: 'ERD / UML / DFD', monaco: 'plaintext' },
] as { id: Tool; name: string; monaco: string }[]).filter(item => props.languages.includes(item.id))

const tool = ref<Tool>(TOOLS[0].id)
const isDiagram = computed(() => tool.value === 'mermaid')
const current = computed(() => TOOLS.find(item => item.id === tool.value)!)
const DRAFTS = 'elms_lab_drafts'
const drafts = reactive<Record<Tool, string>>({ ...CODE_TEMPLATES, mermaid: DIAGRAM_TEMPLATES[0].source })
const code = computed({ get: () => drafts[tool.value], set: value => { drafts[tool.value] = value } })
const input = ref('')
const takesInput = computed(() => tool.value === 'python' || tool.value === 'c')

// Unsaved work survives a reload of this tab, and goes when the tab is closed.
onMounted(() => {
  try {
    const kept = JSON.parse(sessionStorage.getItem(DRAFTS) || 'null')
    if (kept) for (const { id } of TOOLS) if (typeof kept[id] === 'string') drafts[id] = kept[id]
  } catch { /* the drafts are only a help */ }
})
watch(drafts, () => { try { sessionStorage.setItem(DRAFTS, JSON.stringify(drafts)) } catch { /* storage is full or off */ } })

// ── Running ──
const terminal = useTemplateRef<any>('terminal')
const runner = new CodeRunner()
const running = ref(false)
const screenBox = useTemplateRef<HTMLElement>('screenBox')
onBeforeUnmount(() => runner.dispose())

// A terminal draws every character in its own cell, which breaks Khmer script. So the terminal speaks English,
// the page tells the state in the student's language, and Khmer output is shown again as normal text.
const state = ref<{ text: string; ok: boolean } | null>(null)
const output = ref('')
const khmerOutput = computed(() => (/[\u1780-\u17ff]/.test(output.value) ? output.value : ''))

const run = async () => {
  if (running.value || tool.value === 'mermaid' || !terminal.value) return
  running.value = true
  output.value = ''
  const screen = terminal.value
  const { name } = current.value
  screen.begin(`Running ${name}...`)
  // On a small screen the terminal can be out of sight: the answer must be seen.
  const box = screenBox.value?.getBoundingClientRect()
  if (box && (box.top > window.innerHeight - 200 || box.bottom < 300)) screenBox.value!.scrollIntoView({ block: 'nearest' })
  const [ranCode, ranTool, ranExercise] = [code.value, tool.value, exercise.value]
  state.value = { text: t(`កំពុងដំណើរការ ${name}… លើកដំបូងត្រូវទាញយកភាសាសិន។`, `Running ${name}… The first run downloads the language.`), ok: true }
  const end = await runner.run(tool.value, code.value, input.value, (text, error) => {
    output.value += text
    screen.write(text, error)
  })
  running.value = false
  if (end.reason !== 'load-failed' && end.reason !== 'stopped') {
    ran.value = true
    const last = output.value.trim().split('\n').pop() || '—'
    lab.record(labOf(ranTool), ranExercise, JSON.stringify({ language: ranTool, code: ranCode, input: input.value }), output.value, { ok: end.reason === 'exit' && end.code === 0 ? null : false, summary: [{ km: 'លទ្ធផល', en: 'Output', v: last.slice(0, 140) }] }, end.reason === 'exit' ? end.ms : 10000).catch(fail)
  }
  if (end.reason === 'exit') {
    const ok = end.code === 0
    screen.end(`Finished (exit code ${end.code}, ${(end.ms / 1000).toFixed(2)} s)`, ok)
    state.value = { text: ok ? t('បានបញ្ចប់', 'Finished') : t('កម្មវិធីមានកំហុស។ សូមមើលក្នុង terminal។', 'The program has an error. See the terminal.'), ok }
    return
  }
  const [note, text] = {
    timeout: ['Stopped: the program ran longer than 10 seconds.', t('បានបញ្ឈប់៖ កម្មវិធីដំណើរការលើស ១០ វិនាទី។ ពិនិត្យមើល loop ដែលមិនចប់។', 'Stopped: the program ran longer than 10 seconds. Check for an endless loop.')],
    stopped: ['Stopped', t('បានបញ្ឈប់', 'Stopped')],
    'load-failed': [`${name} could not be loaded.`, t(`មិនអាចផ្ទុក ${name} បានទេ។ ពិនិត្យអ៊ីនធឺណិត ហើយសាកល្បងម្ដងទៀត។`, `${name} could not be loaded. Check your internet and try again.`)],
  }[end.reason]
  screen.end(note, false)
  state.value = { text, ok: false }
}

const chooseTool = (next: Tool) => {
  if (running.value) runner.stop()
  if (next !== tool.value && open.value && open.value.language !== next) open.value = null
  if (next !== tool.value) { exercise.value = null; ran.value = false }
  if (next !== tool.value) {
    state.value = null
    output.value = ''
  }
  tool.value = next
  review.value = null
  reviewError.value = ''
}

// ── Commands typed in the terminal ──
const command = (line: string) => {
  const screen = terminal.value
  const [name, ...rest] = line.split(/\s+/)
  const argument = rest.join(' ')
  if (name === 'stop') return runner.stop()
  if (name === 'run') return void run()
  if (name === 'clear') return screen.clear()
  if (name === 'ls') {
    screen.write(projects.value.map(p => `${String(p.id).padEnd(6)}${p.language.padEnd(12)}${p.title}\n`).join('') || 'No saved projects\n')
  } else if (name === 'cat') {
    screen.write(`${code.value}\n`)
  } else if (name === 'use') {
    const next = TOOLS.find(item => item.id === argument && item.id !== 'mermaid')
    if (next) chooseTool(next.id)
    else screen.write(`use python | c | php | javascript | sql\n`, true)
  } else if (name === 'open') {
    const project = projects.value.find(p => String(p.id) === argument || p.title === argument)
    if (project) void openProject(project)
    else screen.write('Project not found. Type ls to see the list.\n', true)
  } else if (name === 'help') {
    screen.write([
      `run          run the code (Ctrl+Enter)`,
      `use <lang>   change the language: python, c, php, javascript, sql`,
      `ls           saved projects`,
      `open <id>    open a project`,
      `cat          show the code`,
      `clear        clear the screen`,
      `Ctrl+C       stop the program`,
    ].join('\n') + '\n')
  } else {
    screen.write(`Unknown command: ${name}. Type help.\n`, true)
  }
  screen.end()
}

// ── Saved projects ──
const projects = ref<SavedProject[]>([...props.projects])
const open = ref<SavedProject | null>(null)
const projectTitle = ref('')
const inPortfolio = ref(false)
const saving = ref(false)
const notice = ref<{ text: string; ok: boolean } | null>(null)
const ran = ref(false)
const kept = ref('')
const picture = () => JSON.stringify([tool.value, code.value, exercise.value, projectTitle.value, inPortfolio.value])
const dirty = computed(() => picture() !== kept.value)
const mayLeave = () => !open.value || !dirty.value || confirm(t('ការងារនេះមិនទាន់រក្សាទុក។ បន្តដោយមិនរក្សាទុក?', 'This work is not saved. Go on without saving?'))
const nameNow = computed(() => say(props.exercises.find(row => row.id === exercise.value)?.title) || title.value)
const saved = computed(() => projects.value.filter(row => row.language === tool.value))
const sent = computed(() => lab.sentOf(open.value?.id ?? null))
const fail = (error: unknown) => { notice.value = { text: (error as Error).message, ok: false } }

const loadExercise = (row: Exercise | null) => {
  if (!mayLeave()) return
  if (code.value.trim() && !untouched() && !open.value && !confirm(t('ជំនួសកូដក្នុងប្រអប់?', 'Replace the code in the editor?'))) return
  open.value = null
  projectTitle.value = ''
  inPortfolio.value = false
  notice.value = null
  ran.value = false
  exercise.value = row?.id ?? null
  drafts[tool.value] = row?.set?.code ?? (tool.value === 'mermaid' ? DIAGRAM_TEMPLATES[0].source : CODE_TEMPLATES[tool.value])
}
// Nothing of the student's own is in the editor: an example, or the start of an exercise.
const untouched = () => [...Object.values(CODE_TEMPLATES), ...DIAGRAM_TEMPLATES.map(row => row.source), ...props.exercises.map(row => row.set?.code)].includes(code.value)
const confirmReplace = () => confirm(t('ជំនួសដ្យាក្រាមក្នុងប្រអប់?', 'Replace the diagram in the editor?'))
const startNew = () => loadExercise(props.exercises.find(row => row.id === exercise.value) ?? null)

const openProject = async (project: SavedProject) => {
  notice.value = null
  opening.value = true
  try {
    const { project: saved } = await labRequest<{ project: SavedProject & { content: string; exercise: string | null } }>(`/projects/${project.id}`)
    chooseTool(saved.language)
    drafts[saved.language] = saved.content
    open.value = saved
    projectTitle.value = saved.title
    inPortfolio.value = saved.in_portfolio
    exercise.value = saved.exercise
    ran.value = true
    kept.value = picture()
  } catch (error) { fail(error) } finally { opening.value = false }
}
const opening = ref(false)

const save = async () => {
  if (saving.value) return false
  saving.value = true
  notice.value = null
  try {
    const now = picture()
    const body = { title: projectTitle.value.trim() || nameNow.value, language: tool.value, exercise: exercise.value, content: code.value, in_portfolio: inPortfolio.value }
    const { project } = open.value
      ? await labRequest<{ project: SavedProject }>(`/projects/${open.value.id}`, 'PUT', body)
      : await labRequest<{ project: SavedProject }>('/projects', 'POST', body)
    projects.value = [project, ...projects.value.filter(p => p.id !== project.id)]
    open.value = project
    const same = now === picture()
    projectTitle.value ||= project.title
    if (same) kept.value = picture()
    notice.value = { text: t('បានរក្សាទុក', 'Saved'), ok: true }
    return true
  } catch (error) { fail(error); return false } finally { saving.value = false }
}

const remove = async (project: SavedProject) => {
  if (!confirm(t('លុបការងារនេះចោល?', 'Delete this work?'))) return
  try {
    await labRequest(`/projects/${project.id}`, 'DELETE')
    projects.value = projects.value.filter(p => p.id !== project.id)
    if (open.value?.id === project.id) open.value = null
    notice.value = { text: t('បានលុប', 'Deleted'), ok: true }
  } catch (error) { fail(error) }
}

// ── Runs and handing in ──
const busyRun = ref<number | null>(null)
const reopen = async (row: { id: number }) => {
  if (!mayLeave()) return
  busyRun.value = row.id
  try {
    const found = await lab.openRun(row.id)
    const old = JSON.parse(found.input)
    chooseTool(old.language)
    drafts[old.language as Tool] = old.code
    input.value = old.input ?? ''
    exercise.value = found.exercise_id
    ran.value = true
    notice.value = null
    if (terminal.value) {
      terminal.value.begin(`Run of ${new Date(found.at).toLocaleString('en-GB')}`)
      terminal.value.write(found.output ?? '')
      terminal.value.end()
    }
    output.value = found.output ?? ''
  } catch (error) { fail(error) } finally { busyRun.value = null }
}
const dialog = useTemplateRef<InstanceType<typeof SubmitDialog>>('dialog')
const askSubmit = () => {
  if (!ran.value && !isDiagram.value) { notice.value = { text: t('សូមដំណើរការម្តងជាមុនសិន', 'Run the code once first'), ok: false }; return }
  void dialog.value?.open(projectTitle.value.trim() || nameNow.value, sent.value?.course?.id)
}
const send = async (course: number, note: string) => {
  if ((!open.value || dirty.value) && !(await save())) throw new Error(notice.value?.text ?? '')
  await lab.submit(open.value!.id, course, note)
  notice.value = { text: t('បានប្រគល់ជូនគ្រូ', 'Handed in to your teacher'), ok: true }
}
const keepWork = async () => (!!open.value && !dirty.value) || await save()
const withdraw = async (row: Sent) => {
  if (!confirm(t('ដកការដាក់ស្នើនេះវិញ?', 'Take this work back?'))) return
  try { await lab.withdraw(row.id) } catch (error) { fail(error) }
}

// A link from the list of tools chooses the language or kind of diagram; one from the portfolio opens its project.
onMounted(() => {
  const query = new URLSearchParams(window.location.search)
  const wanted = TOOLS.find(item => item.id === query.get('tool'))
  if (wanted) chooseTool(wanted.id)
  const diagram = DIAGRAM_TEMPLATES[Number(query.get('diagram'))]
  // The student's own drawing is never replaced, only an untouched example.
  if (wanted?.id === 'mermaid' && diagram && DIAGRAM_TEMPLATES.some(item => item.source === drafts.mermaid)) drafts.mermaid = diagram.source
  const id = Number(query.get('project'))
  const project = projects.value.find(p => p.id === id)
  if (project) void openProject(project)
  else if (Number(query.get('run'))) void reopen({ id: Number(query.get('run')) })
})

// ── AI review ──
const page = usePage<any>()
const mayUseAi = computed(() => canOpen('/student/ai-tutor/chat', page.props.student_permissions ?? null))
const review = ref<Review | null>(null)
const reviewError = ref('')
const reviewing = ref(false)
const askReview = async () => {
  if (reviewing.value) return
  reviewing.value = true
  review.value = null
  reviewError.value = ''
  const asked = tool.value
  try {
    const answer = await labRequest<{ review: Review }>('/ai/code', 'POST', { code: code.value, language: asked === 'mermaid' ? 'mermaid diagram' : asked, task: projectTitle.value.trim() || 'IT practice lab' })
    if (tool.value === asked) review.value = answer.review
  } catch (error) {
    reviewError.value = (error as Error).message
  } finally { reviewing.value = false }
}

const panel = 'rounded-[28px] border border-(--d-line) bg-(--d-panel)'
const secondary = 'dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-50'
const field = 'w-full rounded-xl border border-(--d-line-strong) bg-(--d-panel) px-3.5 py-2 text-[15px] outline-none focus:border-(--d-accent)'
</script>

<template>
  <StudentLayout :title="title">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-it-lab>
      <header class="pb-6 pt-1">
        <Link href="/student/practice-lab/it" class="inline-flex min-h-10 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('ព័ត៌មានវិទ្យា', 'IT') }}</Link>
        <div class="mt-1 flex min-w-0 items-center gap-4"><img :src="labImage(labOf(tool))" alt="" width="48" height="48" class="size-11 shrink-0 sm:size-12" /><h1 class="min-w-0 text-[24px] font-light leading-[1.5] sm:text-[32px]">{{ title }}</h1></div>
        <StepBar class="mt-5 max-w-4xl" :loaded="!!exercise || ran" :ran="ran" :saved="!!open && !dirty" :sent="!!sent && sent.status !== 'returned'" :graded="sent?.status === 'graded'" />
      </header>

      <div class="grid items-start gap-5 min-[1800px]:grid-cols-[minmax(0,1fr)_330px]">
        <div class="min-w-0 space-y-4">
          <div class="flex flex-wrap gap-2" role="group" :aria-label="t('ភាសា ឬឧបករណ៍', 'Language or tool')"><button v-for="item in TOOLS" :key="item.id" type="button" :aria-pressed="tool === item.id" class="h-10 cursor-pointer rounded-xl border px-4 text-sm transition-colors" :class="tool === item.id ? 'border-transparent bg-(--d-ink) text-(color:--d-canvas)' : 'border-(--d-line-strong) hover:border-(--d-ink)'" @click="mayLeave() && chooseTool(item.id)">{{ item.name }}</button></div>
          <ExerciseCard v-if="exercises.length" :exercises="exercises" :current="exercise" @load="loadExercise" />

          <div :class="[panel, 'z-20 sm:sticky sm:top-[72px] px-4 py-3 sm:px-5']">
            <div class="flex flex-wrap items-center gap-2.5">
              <template v-if="!isDiagram">
                <button v-if="!running" type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm max-sm:w-full" data-run-button @click="run"><Play class="size-4" aria-hidden="true" />{{ t('ដំណើរការ', 'Run') }}</button>
                <button v-else type="button" class="dash-outline h-11 cursor-pointer px-6 text-sm max-sm:w-full" @click="runner.stop()"><Square class="size-4" aria-hidden="true" />{{ t('បញ្ឈប់', 'Stop') }}</button>
              </template>
              <input id="lab-title" v-model="projectTitle" maxlength="120" :aria-label="t('ឈ្មោះការងារ', 'Name of the work')" :placeholder="nameNow" class="h-11 min-w-0 flex-1 rounded-xl border border-(--d-line-strong) bg-transparent px-3.5 text-[15px] outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent) max-sm:w-full max-sm:flex-none" data-name />
              <button type="button" :class="[secondary, 'max-sm:flex-1']" :disabled="saving || (!!open && !dirty)" data-save @click="save"><Save class="size-4" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button>
              <button type="button" :class="[secondary, 'max-sm:flex-1']" :disabled="saving || sent?.status === 'graded'" data-submit @click="askSubmit"><Send class="size-4" aria-hidden="true" />{{ sent ? t('ប្រគល់ម្តងទៀត', 'Hand in again') : t('ប្រគល់', 'Submit') }}</button>
            </div>
            <p v-if="notice" :role="notice.ok ? 'status' : 'alert'" :class="['mt-2 text-sm leading-relaxed', notice.ok ? 'text-(color:--d-done)' : 'text-[#c22744] dark:text-[#ff8b9c]']" data-message>{{ notice.text }}</p>
            <p v-else-if="!isDiagram && state" role="status" :class="['mt-2 text-sm leading-relaxed', state.ok ? 'text-(color:--d-muted)' : 'text-[#c22744] dark:text-[#ff8b9c]']">{{ state.text }}</p>
          </div>

          <div v-if="isDiagram" class="flex flex-wrap gap-2"><button v-for="sample in DIAGRAM_TEMPLATES" :key="sample.id" type="button" class="h-9 cursor-pointer rounded-xl border border-(--d-line-strong) px-3.5 text-sm hover:border-(--d-ink)" @click="mayLeave() && (untouched() || confirmReplace()) && (code = sample.source)">{{ sample.name }}</button></div>
          <div class="grid gap-4 lg:grid-cols-2">
        <section :class="[panel, 'h-[460px] overflow-hidden']" :aria-label="t('កម្មវិធីសរសេរកូដ', 'Code editor')">
          <CodeEditor v-model="code" :language="current.monaco" :label="t('កម្មវិធីសរសេរកូដ', 'Code editor')" @run="run" />
        </section>
        <section v-show="!isDiagram" ref="screenBox" class="h-[460px] scroll-mt-24 overflow-hidden rounded-[28px] border border-(--d-line) bg-slate-900" aria-label="Terminal">
          <LabTerminal ref="terminal" @command="command" />
        </section>
        <section v-if="isDiagram" :class="[panel, 'h-[460px] overflow-hidden']">
          <DiagramPreview :source="code" :name="projectTitle || 'diagram'" :t="t" />
        </section>
      </div>

      <section v-if="khmerOutput" :class="[panel, 'p-5']" aria-labelledby="lab-output">
        <h2 id="lab-output" class="text-sm font-semibold text-(color:--d-ink)">{{ t('លទ្ធផលជាអក្សរខ្មែរ', 'Output in Khmer script') }}</h2>
        <pre class="mt-2 max-h-72 overflow-auto whitespace-pre-wrap font-sans text-sm leading-relaxed text-(color:--d-ink)">{{ khmerOutput }}</pre>
      </section>

      <div v-if="takesInput" class="max-w-2xl">
        <label for="lab-input" class="mb-1 block text-sm font-medium text-(color:--d-ink)">{{ t('ទិន្នន័យបញ្ចូល (input / scanf) មួយបន្ទាត់ម្ដង', 'Program input (input / scanf), one line each') }}</label>
        <textarea id="lab-input" v-model="input" rows="2" :class="[field, 'font-mono']" />
      </div>
      <p v-if="tool === 'c'" class="text-sm text-(color:--d-muted)">
        {{ t('មន្ទីរនេះគាំទ្រមូលដ្ឋាន C/C++ (អថេរ loop អនុគមន៍ array pointer)។ struct និង class មិនទាន់គាំទ្រទេ។', 'This lab covers the basics of C/C++ (variables, loops, functions, arrays, pointers). struct and class are not supported.') }}
      </p>

      <section v-if="review || reviewError" :class="[panel, 'p-5']" aria-live="polite">
        <h2 class="text-base font-semibold text-(color:--d-ink)">{{ t('មតិពី AI', 'AI review') }}</h2>
        <p v-if="reviewError" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ reviewError }}</p>
        <template v-if="review">
          <p class="mt-2 text-sm leading-relaxed text-(color:--d-ink)">{{ review.summary }}</p>
          <div class="mt-4 grid gap-5 md:grid-cols-2">
            <div v-if="review.bugs?.length">
              <h3 class="text-sm font-semibold text-(color:--d-ink)">{{ t('កំហុសដែលត្រូវកែ', 'Problems to fix') }}</h3>
              <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm text-(color:--d-ink)"><li v-for="(bug, i) in review.bugs" :key="i">{{ bug }}</li></ul>
            </div>
            <div v-if="review.best_practices?.length">
              <h3 class="text-sm font-semibold text-(color:--d-ink)">{{ t('ការណែនាំ', 'Suggestions') }}</h3>
              <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm text-(color:--d-ink)"><li v-for="(tip, i) in review.best_practices" :key="i">{{ tip }}</li></ul>
            </div>
          </div>
          <p class="mt-4 text-xs text-(color:--d-muted)">{{ t('AI អាចខុស។ សូមពិនិត្យដោយខ្លួនឯងផង។', 'AI can be wrong. Check the answer yourself.') }}</p>
        </template>
      </section>

          <div class="flex flex-wrap items-center gap-x-6 gap-y-2 px-1 text-sm">
            <label class="flex min-h-10 cursor-pointer items-center gap-2.5"><input v-model="inPortfolio" type="checkbox" class="size-4 accent-(--d-accent)" />{{ t('បង្ហាញក្នុងសំណុំស្នាដៃ', 'Show in my portfolio') }}</label>
            <button v-if="mayUseAi" type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-(color:--d-muted) hover:text-(color:--d-ink) disabled:opacity-50" :disabled="reviewing || !code.trim()" @click="askReview"><component :is="reviewing ? LoaderCircle : Sparkles" :class="['size-4', reviewing && 'animate-spin']" aria-hidden="true" />{{ reviewing ? t('AI កំពុងពិនិត្យ…', 'AI is checking…') : t('ឱ្យ AI ពិនិត្យ', 'Review with AI') }}</button>
            <button v-if="open" type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-(color:--d-muted) hover:text-[#c22744] dark:hover:text-[#ff8b9c]" data-delete @click="remove(open)"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
          </div>
        </div>
        <WorkRail class="max-[1799px]:grid max-[1799px]:items-start max-[1799px]:gap-4 max-[1799px]:space-y-0! md:max-[1799px]:grid-cols-[repeat(auto-fit,minmax(280px,1fr))]" :runs="runs" :sent="sent" :saved="saved" :open="open?.id ?? null" :busy="saving || opening" :busy-run="busyRun" @run="(row: Run) => reopen(row)" @work="id => id !== open?.id && mayLeave() && openProject(saved.find(row => row.id === id)!)" @fresh="startNew" @withdraw="withdraw" />
      </div>
      <SubmitDialog ref="dialog" :courses="lab.courses" :send="send" :save="keepWork" />
    </div>
  </StudentLayout>
</template>
