<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowLeft, FilePlus2, LoaderCircle, Play, Save, Sparkles, Square, Trash2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { labRequest } from '@/lab/api'
import { CodeRunner, type LabLanguage } from '@/lab/runner'
import { CODE_TEMPLATES, DIAGRAM_TEMPLATES } from '@/lab/templates'
import { canOpen } from '@/Components/Student/studentNav'
import StudentLayout from '@/Layouts/StudentLayout.vue'

// Large tools, loaded after the page itself.
const CodeEditor = defineAsyncComponent(() => import('@/Components/Student/Lab/CodeEditor.vue'))
const LabTerminal = defineAsyncComponent(() => import('@/Components/Student/Lab/LabTerminal.vue'))
const DiagramPreview = defineAsyncComponent(() => import('@/Components/Student/Lab/DiagramPreview.vue'))

type Tool = LabLanguage | 'mermaid'
interface SavedProject { id: number; title: string; language: Tool; in_portfolio: boolean }
interface Review { summary: string; bugs?: string[]; best_practices?: string[]; suggested_code?: string; rating?: number }

const props = defineProps<{ projects: SavedProject[]; languages: Tool[] }>()

const isKm = computed(() => i18n.locale.value === 'km')
const t = (km: string, en: string) => (isKm.value ? km : en)
const title = computed(() => t('មន្ទីរអនុវត្ត IT', 'IT Practice Lab'))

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
  state.value = { text: t(`កំពុងដំណើរការ ${name}… លើកដំបូងត្រូវទាញយកភាសាសិន។`, `Running ${name}… The first run downloads the language.`), ok: true }
  const end = await runner.run(tool.value, code.value, input.value, (text, error) => {
    output.value += text
    screen.write(text, error)
  })
  running.value = false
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
const askDelete = ref<number | null>(null)
const fail = (error: unknown) => { notice.value = { text: (error as Error).message, ok: false } }

const startNew = () => {
  open.value = null
  projectTitle.value = ''
  inPortfolio.value = false
  notice.value = null
  drafts[tool.value] = tool.value === 'mermaid' ? DIAGRAM_TEMPLATES[0].source : CODE_TEMPLATES[tool.value]
}

const openProject = async (project: SavedProject) => {
  notice.value = null
  try {
    const { project: saved } = await labRequest<{ project: SavedProject & { content: string } }>(`/projects/${project.id}`)
    chooseTool(saved.language)
    drafts[saved.language] = saved.content
    open.value = saved
    projectTitle.value = saved.title
    inPortfolio.value = saved.in_portfolio
  } catch (error) { fail(error) }
}

const save = async () => {
  if (saving.value) return
  if (!projectTitle.value.trim()) {
    notice.value = { text: t('សូមដាក់ឈ្មោះគម្រោងជាមុនសិន។', 'Give the project a name first.'), ok: false }
    return
  }
  saving.value = true
  try {
    const body = { title: projectTitle.value.trim(), language: tool.value, content: code.value, in_portfolio: inPortfolio.value }
    const { project } = open.value
      ? await labRequest<{ project: SavedProject }>(`/projects/${open.value.id}`, 'PUT', body)
      : await labRequest<{ project: SavedProject }>('/projects', 'POST', body)
    projects.value = [project, ...projects.value.filter(p => p.id !== project.id)]
    open.value = project
    notice.value = { text: t('បានរក្សាទុក', 'Saved'), ok: true }
  } catch (error) { fail(error) } finally { saving.value = false }
}

const remove = async (project: SavedProject) => {
  askDelete.value = null
  try {
    await labRequest(`/projects/${project.id}`, 'DELETE')
    projects.value = projects.value.filter(p => p.id !== project.id)
    if (open.value?.id === project.id) open.value = null
    notice.value = { text: t('បានលុប', 'Deleted'), ok: true }
  } catch (error) { fail(error) }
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

const panel = 'rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel'
const button = 'inline-flex h-11 items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60'
const primary = `${button} bg-blue-600 text-white hover:bg-blue-700`
const secondary = `${button} border border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5`
const field = 'w-full rounded-xl border border-slate-300 dark:border-student-line bg-white dark:bg-student-canvas px-3 py-2 text-sm text-slate-900 dark:text-white'
</script>

<template>
  <StudentLayout :title="title" :breadcrumbs="[{ label: 'Dashboard', href: '/student/dashboard' }, { label: t('មជ្ឈមណ្ឌលអនុវត្ត', 'Virtual Practice Hub'), href: '/student/practice-lab' }, { label: title }]">
    <div class="space-y-5 pb-8">
      <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ title }}</h1>
          <p class="mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300">
            {{ t('សរសេរកូដ ហើយដំណើរការវាដោយផ្ទាល់ក្នុង browser របស់អ្នក ឬគូរដ្យាក្រាម ERD, UML និង DFD។', 'Write code and run it right in your browser, or draw ERD, UML and DFD diagrams.') }}
          </p>
        </div>
        <Link href="/student/practice-lab" :class="secondary"><ArrowLeft class="h-4 w-4" aria-hidden="true" />{{ t('មន្ទីរទាំងអស់', 'All labs') }}</Link>
      </header>

      <div class="flex flex-wrap gap-2" role="group" :aria-label="t('ភាសា ឬឧបករណ៍', 'Language or tool')">
        <button
          v-for="item in TOOLS" :key="item.id" type="button" :aria-pressed="tool === item.id"
          :class="['h-10 rounded-full border px-4 text-sm font-medium transition-colors', tool === item.id
            ? 'border-blue-600 bg-blue-600 text-white'
            : 'border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5']"
          @click="chooseTool(item.id)"
        >{{ item.name }}</button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <template v-if="!isDiagram">
          <button v-if="!running" type="button" :class="primary" @click="run"><Play class="h-4 w-4" aria-hidden="true" />{{ t('ដំណើរការ', 'Run') }}</button>
          <button v-else type="button" :class="[button, 'bg-red-600 text-white hover:bg-red-700']" @click="runner.stop()"><Square class="h-4 w-4" aria-hidden="true" />{{ t('បញ្ឈប់', 'Stop') }}</button>
        </template>
        <template v-else>
          <button v-for="sample in DIAGRAM_TEMPLATES" :key="sample.id" type="button" :class="secondary" @click="code = sample.source">{{ sample.name }}</button>
        </template>
        <button v-if="mayUseAi" type="button" :class="secondary" :disabled="reviewing || !code.trim()" @click="askReview">
          <component :is="reviewing ? LoaderCircle : Sparkles" :class="['h-4 w-4', reviewing && 'animate-spin']" aria-hidden="true" />
          {{ reviewing ? t('AI កំពុងពិនិត្យ…', 'AI is checking…') : t('ឱ្យ AI ពិនិត្យ', 'Review with AI') }}
        </button>
        <span v-if="!isDiagram" role="status" :class="['text-sm', state && !state.ok ? 'text-red-700 dark:text-red-300' : 'text-slate-600 dark:text-slate-300']">{{ state?.text ?? 'Ctrl + Enter' }}</span>
      </div>

      <div class="grid gap-4 xl:grid-cols-2">
        <section :class="[panel, 'h-[460px] overflow-hidden']" :aria-label="t('កម្មវិធីសរសេរកូដ', 'Code editor')">
          <CodeEditor v-model="code" :language="current.monaco" :label="t('កម្មវិធីសរសេរកូដ', 'Code editor')" @run="run" />
        </section>
        <section v-show="!isDiagram" class="h-[460px] overflow-hidden rounded-2xl border border-slate-200 dark:border-student-line bg-slate-900" aria-label="Terminal">
          <LabTerminal ref="terminal" @command="command" />
        </section>
        <section v-if="isDiagram" :class="[panel, 'h-[460px] overflow-hidden']">
          <DiagramPreview :source="code" :name="projectTitle || 'diagram'" :t="t" />
        </section>
      </div>

      <section v-if="khmerOutput" :class="[panel, 'p-5']" aria-labelledby="lab-output">
        <h2 id="lab-output" class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('លទ្ធផលជាអក្សរខ្មែរ', 'Output in Khmer script') }}</h2>
        <pre class="mt-2 max-h-72 overflow-auto whitespace-pre-wrap font-sans text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ khmerOutput }}</pre>
      </section>

      <div v-if="takesInput" class="max-w-2xl">
        <label for="lab-input" class="mb-1 block text-sm font-medium text-slate-900 dark:text-white">{{ t('ទិន្នន័យបញ្ចូល (input / scanf) មួយបន្ទាត់ម្ដង', 'Program input (input / scanf), one line each') }}</label>
        <textarea id="lab-input" v-model="input" rows="2" :class="[field, 'font-mono']" />
      </div>
      <p v-if="tool === 'c'" class="text-sm text-slate-600 dark:text-slate-300">
        {{ t('មន្ទីរនេះគាំទ្រមូលដ្ឋាន C/C++ (អថេរ loop អនុគមន៍ array pointer)។ struct និង class មិនទាន់គាំទ្រទេ។', 'This lab covers the basics of C/C++ (variables, loops, functions, arrays, pointers). struct and class are not supported.') }}
      </p>

      <section v-if="review || reviewError" :class="[panel, 'p-5']" aria-live="polite">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ t('មតិពី AI', 'AI review') }}</h2>
        <p v-if="reviewError" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ reviewError }}</p>
        <template v-if="review">
          <p class="mt-2 text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ review.summary }}</p>
          <div class="mt-4 grid gap-5 md:grid-cols-2">
            <div v-if="review.bugs?.length">
              <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('កំហុសដែលត្រូវកែ', 'Problems to fix') }}</h3>
              <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"><li v-for="(bug, i) in review.bugs" :key="i">{{ bug }}</li></ul>
            </div>
            <div v-if="review.best_practices?.length">
              <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('ការណែនាំ', 'Suggestions') }}</h3>
              <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"><li v-for="(tip, i) in review.best_practices" :key="i">{{ tip }}</li></ul>
            </div>
          </div>
          <p class="mt-4 text-xs text-slate-600 dark:text-slate-400">{{ t('AI អាចខុស។ សូមពិនិត្យដោយខ្លួនឯងផង។', 'AI can be wrong. Check the answer yourself.') }}</p>
        </template>
      </section>

      <section :class="[panel, 'p-5']" aria-labelledby="lab-projects">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 id="lab-projects" class="text-base font-semibold text-slate-900 dark:text-white">{{ t('គម្រោងរបស់ខ្ញុំ', 'My projects') }} ({{ projects.length }})</h2>
          <button type="button" :class="secondary" @click="startNew"><FilePlus2 class="h-4 w-4" aria-hidden="true" />{{ t('គម្រោងថ្មី', 'New project') }}</button>
        </div>

        <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="save">
          <div class="min-w-56 flex-1">
            <label for="lab-title" class="mb-1 block text-sm font-medium text-slate-900 dark:text-white">{{ t('ឈ្មោះគម្រោង', 'Project name') }}</label>
            <input id="lab-title" v-model="projectTitle" maxlength="120" :class="[field, 'h-11']" />
          </div>
          <label class="flex h-11 items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
            <input v-model="inPortfolio" type="checkbox" class="h-4 w-4 accent-blue-600" />{{ t('បង្ហាញក្នុងសំណុំស្នាដៃ', 'Show in my portfolio') }}
          </label>
          <button type="submit" :class="primary" :disabled="saving"><Save class="h-4 w-4" aria-hidden="true" />{{ open ? t('រក្សាទុកការកែ', 'Save changes') : t('រក្សាទុក', 'Save') }}</button>
        </form>
        <p v-if="notice" role="status" :class="['mt-3 text-sm', notice.ok ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300']">{{ notice.text }}</p>

        <ul v-if="projects.length" role="list" class="mt-4 divide-y divide-slate-200 dark:divide-student-line">
          <li v-for="project in projects" :key="project.id" class="flex items-center justify-between gap-3 py-2">
            <button type="button" class="min-w-0 flex-1 py-2 text-left" :aria-current="open?.id === project.id || undefined" @click="openProject(project)">
              <span class="block truncate font-medium text-slate-900 dark:text-white hover:underline">{{ project.title }}</span>
              <span class="text-sm text-slate-600 dark:text-slate-300">{{ TOOLS.find(item => item.id === project.language)?.name }}{{ project.in_portfolio ? ` · ${t('ក្នុងសំណុំស្នាដៃ', 'In portfolio')}` : '' }}</span>
            </button>
            <div v-if="askDelete === project.id" class="flex items-center gap-2">
              <button type="button" :class="[button, 'bg-red-600 text-white hover:bg-red-700']" @click="remove(project)">{{ t('លុប', 'Delete') }}</button>
              <button type="button" :class="secondary" @click="askDelete = null">{{ t('បោះបង់', 'Cancel') }}</button>
            </div>
            <button v-else type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5" :aria-label="`${t('លុប', 'Delete')} ${project.title}`" @click="askDelete = project.id">
              <Trash2 class="h-4 w-4" aria-hidden="true" />
            </button>
          </li>
        </ul>
        <p v-else class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ t('មិនទាន់មានគម្រោងរក្សាទុកទេ។', 'No saved projects yet.') }}</p>
      </section>
    </div>
  </StudentLayout>
</template>
