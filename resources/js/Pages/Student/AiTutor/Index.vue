<script setup lang="ts">
// E-LMS AI (STU-014): workspaces for any question, the student's own lessons and records, files and pictures to read, voice, and answers to keep.
import { computed, nextTick, onBeforeUnmount, onMounted, provide, reactive, ref, shallowRef, useTemplateRef, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowDown, ArrowLeft, ArrowUp, Check, ChevronDown, CornerDownRight, FileText, LoaderCircle, Lock, Maximize2, Menu, MessageSquareText, Minimize2, RotateCcw, Share2, Square, Upload, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import AiRobot from '@/Components/Student/Ai/AiRobot.vue'
import AnswerView from '@/Components/Student/Ai/AnswerView.vue'
import ChatSidebar from '@/Components/Student/Ai/ChatSidebar.vue'
import QuestionView from '@/Components/Student/Ai/QuestionView.vue'
import SettingsDialog, { type AiSettings } from '@/Components/Student/Ai/SettingsDialog.vue'
import ShareDialog from '@/Components/Student/Ai/ShareDialog.vue'
import { load as loadMath } from '@/Components/Student/Ai/math'
import { AnswerError, askStream, useTyping, type Step } from '@/Components/Student/Ai/stream'
import { useSuggestions } from '@/Components/Student/Ai/useSuggestions'
import { models, workspaces, type ModelKey } from '@/Components/Student/Ai/modes'
import { ACCEPT, halves, readFile, shrinkImage, type Attached } from '@/Components/Student/Ai/files'
import { request } from '@/lab/api'
import { bad } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t } from '@/Components/Student/Lab/work'
import type { Conversation, CourseOption, Message, Mode, Quota, SavedAnswer } from '@/Components/Student/Ai/chat'

const props = defineProps<{ courses: CourseOption[]; conversations: Conversation[]; open: Conversation | null; quota: Quota; saved: number; ai?: { google: boolean; spent: boolean; draws?: boolean } }>()
const list = ref([...props.conversations])
const open = ref<Conversation | null>(props.open)
const messages = ref<Message[]>(props.open?.messages ?? [])
const quota = ref(props.quota)
const savedCount = ref(props.saved)
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)

// ── Settings, kept in this browser ──
const KEPT = 'elms_ai_settings'
const stored = (() => { try { return JSON.parse(localStorage.getItem(KEPT) ?? '{}') } catch { return {} } })()
const MODEL_KEYS: ModelKey[] = ['auto', 'standard', 'khmer', 'code', 'plus', 'gemini']
const settings = reactive<AiSettings>({ model: MODEL_KEYS.includes(stored.model) ? stored.model : 'auto', lang: stored.lang === 'en' || stored.lang === 'km' ? stored.lang : isKm() ? 'km' : 'en', voice: stored.voice === 'en-US' ? 'en-US' : 'km-KH', enter: stored.enter !== false, suggest: stored.suggest !== false })
watch(settings, () => localStorage.setItem(KEPT, JSON.stringify(settings)))
const settingsBox = useTemplateRef<InstanceType<typeof SettingsDialog>>('settingsBox')
// Whether the school's allowance is used up: told by the server when the page opens and with every answer.
const spent = ref(!!props.ai?.spent)
const modelList = computed(() => models(!!props.ai?.google, spent.value))
if (settings.model === 'gemini' && !props.ai?.google) settings.model = 'auto'
const chosen = computed(() => modelList.value.find(row => row.key === settings.model) ?? modelList.value[0])
// The open model Auto will use here, said plainly under the question box (pictures always go to Standard).
const engineNow = computed(() => {
  if (skill.value !== 'draw' && (spent.value || (settings.model === 'gemini' && !picture.value && !skill.value))) return props.ai?.google ? 'Gemini 3.1' : t('សម្រាកដល់ម៉ោង ៧ ព្រឹក', 'resting until 7 in the morning')
  if (picture.value) return 'Llama 4 Scout + Gemma 4'
  if (skill.value === 'draw') return 'FLUX.2 + Gemma 4'
  if (skill.value === 'research') return 'Gemma 4'
  const key = settings.model === 'auto' ? 'standard' : settings.model
  return modelList.value.find(row => row.key === key)?.engine.split(' · ')[0] ?? 'Gemma 4'
})

// ── Workspace ──
const spaces = computed(workspaces)
const fromAddress = spaces.value.find(row => row.key === address.get('mode'))?.key
const mode = ref<Mode>(props.open?.mode ?? fromAddress ?? (address.get('course') || address.get('lesson') ? 'tutor' : 'general'))
const space = computed(() => spaces.value.find(row => row.key === mode.value) ?? spaces.value[0])
const view = ref<'chat' | 'saved'>('chat')
const tutor = computed(() => mode.value === 'tutor')

// ── What a Tutor question is about ──
const asked = props.courses.find(row => row.id === Number(address.get('course'))) ?? props.courses.find(row => row.lessons.some(lesson => lesson.id === Number(address.get('lesson'))))
const courseId = ref<number | ''>(asked?.id ?? props.courses.find(row => row.id === props.open?.course_id)?.id ?? '')
const course = computed(() => props.courses.find(row => row.id === courseId.value) ?? null)
const lessonId = ref<number | ''>(asked?.lessons.find(row => row.id === Number(address.get('lesson')))?.id ?? '')
// Opened from a lesson: the way back to it.
const cameFrom = asked && lessonId.value ? `/student/my-courses/${asked.id}/lessons/${lessonId.value}` : ''
watch(courseId, () => { if (!course.value?.lessons.some(row => row.id === lessonId.value)) lessonId.value = '' })

const ACTIONS = computed(() => [
  { key: 'explain_lesson', image: 'lesson', name: t('ពន្យល់មេរៀននេះ', 'Explain this lesson') },
  { key: 'summarize_topic', image: 'document', name: t('សង្ខេបមេរៀន', 'Summarise the lesson') },
  { key: 'give_example', image: 'hint', name: t('លើកឧទាហរណ៍', 'Give me an example') },
  { key: 'generate_quiz', image: 'quiz', name: t('សំណួរអនុវត្ត ៣', '3 practice questions') },
])
// Answered by the E-LMS from the student's own records.
const OWN = computed(() => [t('តើខ្ញុំមានកិច្ចការអ្វីខ្លះខាងមុខ?', 'What deadlines do I have?'), t('ពិន្ទុរបស់ខ្ញុំ', 'My quiz scores'), t('តើខ្ញុំគួររៀនអ្វីបន្ទាប់?', 'What should I study next?')])
// Asked on the first screen: the student's own records and how this site works.
const HELP = computed(() => [t('សង្ខេបការសិក្សារបស់ខ្ញុំ', 'Summarise my learning'), t('តើខ្ញុំមានកិច្ចការអ្វីខ្លះខាងមុខ?', 'What deadlines do I have?'), t('តើខ្ញុំបង់ថ្លៃសិក្សានៅឯណា?', 'Where do I pay tuition?'), t('តើខ្ញុំប្តូរពាក្យសម្ងាត់នៅឯណា?', 'Where do I change my password?')])
// The first screen: six ways in, each to its workspace.
const STARTS = computed(() => [
  { mode: 'code' as Mode, image: 'code', name: t('សរសេរកូដ', 'Write Code') },
  { mode: 'tutor' as Mode, image: 'lesson', name: t('រៀនអ្វីក៏បាន', 'Learn Anything') },
  { mode: 'document' as Mode, image: 'document', name: t('វិភាគឯកសារ', 'Analyze Files') },
  { mode: 'math' as Mode, image: 'math', name: t('ដោះស្រាយលំហាត់', 'Solve Problems') },
  { mode: 'translate' as Mode, image: 'english', name: t('បកប្រែ', 'Translate') },
  { mode: 'writing' as Mode, image: 'hint', name: t('បង្កើតគំនិត', 'Generate Ideas') },
])
// The lesson to go on with: the first unfinished one of the chosen course, or of any course.
const nextUp = computed(() => {
  const from = (course.value ? [course.value] : props.courses).find(row => row.lessons.some(lesson => !lesson.done)) ?? course.value ?? props.courses[0]
  const lesson = from?.lessons.find(row => (lessonId.value ? row.id === lessonId.value : !row.done)) ?? from?.lessons[0]
  return from && lesson ? { course: from, lesson } : null
})

// ── A file or a picture to read ──
const attached = ref<Attached | null>(null)
const picture = ref<{ full: string; /** Larger, so that a small figure of the page is still sharp when it is cut out. */ page?: string; thumb: string; parts: string[]; name: string } | null>(null)
const reading = ref(false)
const picker = useTemplateRef<HTMLInputElement>('picker')
const imagePicker = useTemplateRef<HTMLInputElement>('imagePicker')
const attach = async (file: File | undefined) => {
  if (!file) return
  if (file.type.startsWith('image/')) return void addPicture(file)
  problem.value = null
  reading.value = true
  try { attached.value = await readFile(file); void nextTick(() => box.value?.focus()) } catch (error) { problem.value = { text: (error as Error).message } } finally { reading.value = false; if (picker.value) picker.value.value = '' }
}
const addPicture = async (file: File | undefined) => {
  if (!file) return
  problem.value = null
  reading.value = true
  try { picture.value = { full: await shrinkImage(file, 1280), page: await shrinkImage(file, 2400, 0.88), thumb: await shrinkImage(file, 320, 0.7), parts: await halves(file), name: file.name || t('រូបភាព', 'Picture') }; void nextTick(() => box.value?.focus()) } catch (error) { problem.value = { text: (error as Error).message } } finally { reading.value = false; if (imagePicker.value) imagePicker.value.value = '' }
}
const onPaste = (event: ClipboardEvent) => {
  const item = Array.from(event.clipboardData?.items ?? []).find(row => row.type.startsWith('image/'))
  if (item) { event.preventDefault(); void addPicture(item.getAsFile() ?? undefined) }
}
const dragging = ref(false)
const drop = (event: DragEvent) => { dragging.value = false; void attach(event.dataTransfer?.files?.[0]) }
// ── Deep research and drawing: chosen for the next question only ──
type Skill = 'research' | 'draw'
const skill = ref<Skill | null>(null)
const skills = computed(() => [
  { key: 'research' as Skill, image: 'telescope', name: 'Deep research', about: t('ស្វែងរកក្នុង Wikipedia និងអត្ថបទវិទ្យាសាស្ត្រ ហើយសរសេររបាយការណ៍មានប្រភព (ប្រហែល ១ នាទី)', 'Searches Wikipedia and scientific papers and writes a report with its sources (about a minute)'), ask: t('ចង់ស្រាវជ្រាវអំពីអ្វី?', 'What should be researched?') },
  { key: 'draw' as Skill, image: 'palette', name: t('គូររូប', 'Draw'), about: t('គូររូបភាព ដ្យាក្រាម ឬក្រាហ្វ តាមពាក្យរបស់អ្នក', 'Draws a picture, a diagram or a graph from your words'), ask: t('ចង់ឲ្យគូររូបអ្វី?', 'What should be drawn?') },
])
const chosenSkill = computed(() => skills.value.find(row => row.key === skill.value) ?? null)
// Drawing is still being worked on: its button carries a lock and says so.
const locked = (key: Skill) => key === 'draw' && !props.ai?.draws
const soon = ref(false)
let soonOver = 0
const showSoon = () => { soon.value = true; window.clearTimeout(soonOver); soonOver = window.setTimeout(() => { soon.value = false }, 6000) }
onBeforeUnmount(() => window.clearTimeout(soonOver))
const choose = (key: Skill) => { if (locked(key)) { showSoon(); return } skill.value = skill.value === key ? null : key; box.value?.focus() }
const documentName = computed(() => attached.value?.name ?? open.value?.document_name ?? '')

// ── Speaking the question ──
type Recognition = { lang: string; interimResults: boolean; continuous: boolean; start(): void; stop(): void; onresult: ((event: { results: ArrayLike<ArrayLike<{ transcript: string }>> }) => void) | null; onerror: ((event: { error: string }) => void) | null; onend: (() => void) | null }
const Speech = typeof window === 'undefined' ? undefined : ((window as unknown as Record<string, unknown>).SpeechRecognition ?? (window as unknown as Record<string, unknown>).webkitSpeechRecognition) as (new () => Recognition) | undefined
const listening = ref(false)
let recognition: Recognition | null = null
let hush = () => {}
const listen = () => {
  if (!Speech) { problem.value = { text: t('កម្មវិធីរុករកនេះមិនគាំទ្រការនិយាយទេ។ សូមប្រើ Chrome ឬ Edge។', 'This browser cannot take speech. Use Chrome or Edge.') }; return }
  if (listening.value) { hush(); recognition?.stop(); return }
  problem.value = null
  const before = words.value.trim()
  recognition = new Speech()
  recognition.lang = settings.voice
  recognition.interimResults = true
  recognition.continuous = false
  let heard = false
  let told = false // stopped by the student, or the reason was already said
  recognition.onresult = event => { heard = true; words.value = [before, Array.from(event.results, row => row[0].transcript).join('')].filter(Boolean).join(' ').slice(0, 1000) }
  const silent = t('មិនឮសំឡេងទេ។ សូមពិនិត្យមីក្រូហ្វូន ហើយនិយាយម្តងទៀត។', 'Nothing was heard. Check the microphone and speak again.')
  recognition.onerror = event => {
    told = true
    if (event.error === 'aborted') return
    problem.value = { text: event.error === 'not-allowed' || event.error === 'service-not-allowed' ? t('សូមអនុញ្ញាតឲ្យប្រើមីក្រូហ្វូន ក្នុងការកំណត់កម្មវិធីរុករក។', 'Allow the microphone in the browser settings.')
      : event.error === 'no-speech' ? silent
        : event.error === 'audio-capture' ? t('រកមិនឃើញមីក្រូហ្វូនទេ។ សូមភ្ជាប់មីក្រូហ្វូន ហើយសាកម្តងទៀត។', 'No microphone was found. Connect one and try again.')
          : event.error === 'network' ? t('ការស្តាប់សំឡេងត្រូវការអ៊ីនធឺណិត។ សូមពិនិត្យការតភ្ជាប់ ហើយសាកម្តងទៀត។', 'Listening needs the internet. Check the connection and try again.')
            : event.error === 'language-not-supported' ? t('កម្មវិធីរុករកនេះមិនស្គាល់ភាសានេះទេ។ សូមប្តូរភាសានិយាយ ក្នុងការកំណត់។', 'This browser does not know that language. Change the speaking language in the settings.')
              : t('មិនអាចស្តាប់បានទេ សូមសាកម្តងទៀត។', 'Could not listen. Try again.') }
  }
  recognition.onend = () => { listening.value = false; if (!heard && !told) problem.value = { text: silent }; box.value?.focus() }
  hush = () => { told = true }
  try { recognition.start(); listening.value = true } catch { listening.value = false }
}
onBeforeUnmount(() => { hush(); recognition?.stop() })

// ── Asking ──
const words = ref((address.get('prompt') ?? '').slice(0, 1000))
const waiting = ref<{ text: string; image: string | null } | null>(null)
const problem = ref<{ text: string; again?: () => void } | null>(null)
const box = useTemplateRef<HTMLTextAreaElement>('box')
const stream = useTemplateRef<HTMLElement>('stream')
const ghostBox = useTemplateRef<HTMLElement>('ghostBox')
const grow = () => { const el = box.value; if (el) { el.style.height = 'auto'; el.style.height = `${Math.min(Math.max(el.scrollHeight, ghostBox.value?.scrollHeight ?? 0), 220)}px` } }
const { next: nextAsks, ghost, take, hide, loadNext, clearNext } = useSuggestions(words,
  () => [...HELP.value, ...OWN.value, ...space.value.examples, ...spaces.value.flatMap(row => row.examples), ...messages.value.filter(row => row.role === 'user').map(row => row.body)],
  () => ({ lang: settings.lang, mode: mode.value, conversation: open.value?.id ?? null }), () => settings.suggest && !waiting.value && quota.value.remaining > 0)
const takeGhost = () => { if (take()) void nextTick(() => { const el = box.value; el?.focus(); el?.setSelectionRange(el.value.length, el.value.length) }) }
watch([words, ghost], () => nextTick(grow))
const far = ref(false)
let below = true // the reader is at the end, so the page follows the answer as it grows
const onScroll = () => { const el = stream.value; const rest = el ? el.scrollHeight - el.scrollTop - el.clientHeight : 0; far.value = rest > 240; below = rest < 60; tucked.value = rest > 160 && !words.value && !picture.value && !attached.value && !problem.value && !waiting.value && !reading.value && !listening.value }
// The question box slides down out of sight while an answer is read, and comes back at its end or when it is needed.
const tucked = ref(false)
watch([words, waiting, problem], () => { tucked.value = false })
const foot = useTemplateRef<HTMLElement>('foot')
const footHeight = ref(0)
const footSize = new ResizeObserver(([row]) => {
  const height = Math.ceil((row.target as HTMLElement).offsetHeight)
  if (height === footHeight.value) return
  footHeight.value = height
  if (below) void nextTick(() => { const el = stream.value; if (el) el.scrollTop = el.scrollHeight })
})
const body = useTemplateRef<HTMLElement>('body')
const bodySize = new ResizeObserver(() => { const el = stream.value; if (el && below && Date.now() < settling) el.scrollTop = el.scrollHeight })
watch(body, (el, old) => { if (old) bodySize.unobserve(old); if (el) bodySize.observe(el) }, { flush: 'post' })
watch(foot, (el, old) => { if (old) footSize.unobserve(old); if (el) footSize.observe(el) }, { flush: 'post' })
onBeforeUnmount(() => { footSize.disconnect(); bodySize.disconnect() })
let settling = 0 // formulas are drawn a moment after the page went to the end and make it longer
const down = async (to: 'end' | 'answer' = 'end') => {
  settling = to === 'end' ? Date.now() + 4000 : 0
  await nextTick()
  const el = stream.value
  if (!el) return
  const last = el.querySelector<HTMLElement>('[data-turn]:last-of-type')
  el.scrollTo({ top: to === 'answer' && last ? last.offsetTop - 20 : el.scrollHeight })
  onScroll()
}
// The next questions come a moment after the answer: a reader at the end sees them, one higher up is not moved.
watch(nextAsks, rows => { if (rows.length && !far.value) { void down(); window.setTimeout(() => { if (!far.value) void down() }, 160) } })
const remember = (id: number | null) => {
  const url = new URL(window.location.href)
  for (const key of ['prompt', 'course', 'lesson', 'mode']) url.searchParams.delete(key)
  if (id) url.searchParams.set('conversation', String(id))
  else { url.searchParams.delete('conversation'); if (mode.value !== 'general') url.searchParams.set('mode', mode.value) }
  window.history.replaceState(window.history.state, '', url)
}
const empty = computed(() => view.value === 'chat' && !messages.value.length && !waiting.value)
// ── The answer while it is written ──
const { typed, add, reset, finish, any: writing } = useTyping()
let toHtml: ((text: string) => string) | null = null
onMounted(() => { void loadMath(); void import('@/Components/Student/Ai/markdown').then(module => { toHtml = module.markdown }).catch(() => {}) })
const draft = computed<Message>(() => ({ id: 0, role: 'assistant', body: typed.value, html: toHtml && typed.value ? toHtml(typed.value) : '', looked: looked.value, steps: steps.value, sources: null, provider: null, model: null, my_rating: null, created_at_iso: null }))
const steps = ref<Step[]>([])
watch(typed, async () => { if (!below) return; await nextTick(); const el = stream.value; if (el) el.scrollTop = el.scrollHeight })
// What was done before writing, and how long it has taken so far.
const looked = ref<number | null>(null)
const elapsed = ref(0)
let clock = 0
watch(waiting, now => { window.clearInterval(clock); elapsed.value = 0; looked.value = null; steps.value = []; if (now) { const from = Date.now(); clock = window.setInterval(() => { elapsed.value = Math.floor((Date.now() - from) / 1000) }, 1000) } })
onBeforeUnmount(() => window.clearInterval(clock))
const WORKING = computed<Record<string, string>>(() => ({
  plan: t('កំពុងរៀបចំផែនការ…', 'Planning…'), search: t('កំពុងស្វែងរកប្រភព…', 'Searching for sources…'), read: t('កំពុងអានប្រភព…', 'Reading the sources…'), write: t('កំពុងសរសេររបាយការណ៍…', 'Writing the report…'),
  look: t('កំពុងអានរូបភាព…', 'Reading the picture…'), solve: t('កំពុងគិត និងសរសេរចម្លើយ…', 'Working out the answer…'), think: t('កំពុងគិតអំពីរូប…', 'Thinking about the drawing…'), paint: t('កំពុងគូររូបភាព…', 'Painting the picture…'), draw: t('កំពុងគូររូបគំនូស…', 'Drawing the figure…'),
}))
const asking = computed<Message>(() => ({ id: 0, role: 'user', body: waiting.value?.text ?? '', image: waiting.value?.image, html: null, sources: null, provider: null, model: null, my_rating: null, created_at_iso: null }))
// Each question with its answer: the question stays on top while the answer is read.
const turns = computed(() => messages.value.reduce<{ key: number; question: Message | null; answer: Message | null }[]>((rows, row) => {
  const last = rows.at(-1)
  if (row.role === 'user') rows.push({ key: row.id, question: row, answer: null })
  else if (last && !last.answer) last.answer = row
  else rows.push({ key: row.id, question: null, answer: row })
  return rows
}, []))
const stopping = ref(false)
const stop = async () => { if (!open.value || stopping.value) return; stopping.value = true; try { await request(`/student/ai/conversations/${open.value.id}/stop`, 'POST') } catch { stopping.value = false } }

// ── Questions left today ──
// The E-LMS answers questions about the student's own records without the AI, so those can still be asked at zero.
const left = computed(() => quota.value.remaining > 0)
const ownOpen = computed(() => ['general', 'tutor'].includes(mode.value) && !documentName.value && !picture.value && !skill.value)
const mayAsk = computed(() => left.value || ownOpen.value)
let midnight = 0
watch(() => quota.value.resets_at, at => {
  window.clearTimeout(midnight)
  midnight = window.setTimeout(() => { quota.value = { ...quota.value, used: 0, remaining: quota.value.limit } }, Math.max(1000, new Date(at).getTime() - Date.now() + 1000))
}, { immediate: true })
onBeforeUnmount(() => window.clearTimeout(midnight))

const canSend = computed(() => !waiting.value && !reading.value && mayAsk.value && (words.value.trim().length >= 2 || !!picture.value))

// "edit": the question to ask again in other words (or the same ones); it and what followed are replaced.
const pictures = new Map<number, NonNullable<typeof picture.value>>() // the large pictures of this visit, for asking again
const ask = async (action?: typeof ACTIONS.value[number], edit?: { id: number; text: string }) => {
  const image = edit ? pictures.get(edit.id) ?? null : picture.value
  const question = edit?.text || words.value.trim() || (image && !action ? t('ដោះស្រាយលំហាត់ ឬពន្យល់រូបភាពនេះ', 'Solve or explain this picture') : '')
  if (waiting.value || reading.value || (!action && question.length < 2)) return
  if (listening.value) { hush(); recognition?.stop() }
  if (action && nextUp.value) { courseId.value = nextUp.value.course.id; await nextTick(); lessonId.value = nextUp.value.lesson.id }
  problem.value = null
  soon.value = false
  clearNext()
  view.value = 'chat'
  const file = attached.value
  // Asked again, a report stays a report and a drawing a drawing.
  const old = edit ? messages.value[messages.value.findIndex(row => row.id === edit.id) + 1] : null
  const using = action || image || file || open.value?.document_name ? null : edit ? (old?.sources?.some(row => row.web) ? 'research' : old?.picture || old?.body.includes('```svg') ? 'draw' : null) : skill.value
  waiting.value = { text: action ? `${action.name}: ${say(nextUp.value?.lesson)}` : question, image: action ? null : image?.thumb ?? (edit ? messages.value.find(row => row.id === edit.id)?.image ?? null : null) }
  if (!action && !edit) { words.value = ''; picture.value = null; skill.value = null }
  const before = messages.value
  if (edit) messages.value = before.slice(0, before.findIndex(row => row.id === edit.id))
  reset()
  stopping.value = false
  below = true
  void down()
  try {
    const talk = open.value ?? (await request<{ conversation: Conversation }>('/student/ai/conversations', 'POST', { course_id: tutor.value ? courseId.value || null : null, mode: mode.value })).conversation
    open.value = talk
    const answer = await askStream<{ conversation: Conversation; user_message: Message; assistant_message: Message; quota: Quota; spent: boolean }>(`/student/ai/conversations/${talk.id}/messages`, {
      ...(edit ? { edit_id: edit.id } : {}),
      ...(action ? { quick_action: action.key } : { message: question }),
      course_id: tutor.value ? courseId.value || null : null, lesson_id: tutor.value ? lessonId.value || null : null, lang: settings.lang, model: settings.model,
      ...(file ? { document: file.text, document_name: file.name } : {}),
      ...(image && !action ? { image: image.full, image_page: image.page, image_thumb: image.thumb, image_parts: image.parts } : {}),
      ...(using ? { tool: using } : {}),
    }, count => { looked.value = count }, add, reset, step => { steps.value.push(step); if (below) void down() })
    // An answer from the student's own records comes in one piece and is written out the same way.
    if (!writing.value) add(answer.assistant_message.body)
    await finish()
    answer.assistant_message.fresh = true
    if (image && !action) pictures.set(answer.user_message.id, image)
    answer.assistant_message.looked = looked.value
    answer.assistant_message.steps = steps.value
    waiting.value = null
    quota.value = answer.quota
    spent.value = answer.spent
    if (file && attached.value === file) attached.value = null
    if (open.value?.id === talk.id) { open.value = answer.conversation; messages.value.push(answer.user_message, answer.assistant_message); remember(talk.id); if (below) void down(); void loadNext(talk.id, settings.lang) }
    list.value = [answer.conversation, ...list.value.filter(row => row.id !== talk.id)]
    router.flushAll()
  } catch (error) {
    waiting.value = null
    const kind = error instanceof AnswerError ? error.kind : 'failed'
    if (edit) messages.value = before
    if (kind === 'lost' && open.value) {
      const row = open.value
      problem.value = { text: (error as Error).message, again: () => { open.value = null; void show(row) } }
      void down()
      return
    }
    if (!action && !edit && !words.value) { words.value = question; if (image && !picture.value) picture.value = image; if (using && !picture.value) skill.value = using }
    if (kind === 'spent' && !using) spent.value = true
    if (kind === 'soon') { skill.value = null; showSoon() }
    else if (kind !== 'stopped') problem.value = { text: (error as Error).message, again: kind === 'spent' ? undefined : () => void ask(action, edit) }
    void down()
  }
}
// Said about one piece of code in the last answers; the chat already has the code itself.
const explainCode = (name: string) => askThis(name ? t(`សូមពន្យល់កូដ ${name} មួយជំហានម្តងៗ ជាពាក្យងាយៗ`, `Explain the ${name} code step by step in simple words`) : t('សូមពន្យល់កូដខាងលើ មួយជំហានម្តងៗ ជាពាក្យងាយៗ', 'Explain the code above step by step in simple words'))
const lastQuestion = computed(() => messages.value.findLast(row => row.role === 'user')?.id)
const lastAnswer = computed(() => messages.value.findLast(row => row.role === 'assistant')?.id)
const again = () => { const row = messages.value.findLast(item => item.role === 'user'); if (row) void ask(undefined, { id: row.id, text: row.body }) }
const askThis = (question: string) => { words.value = question; void ask() }
// A blackboard asks for another way of doing its exercise.
provide('askTeacher', computed(() => (waiting.value || !left.value ? null : askThis)))
const onBoard = (html?: string | null) => /<strong>(?:ជំហានទី|Step \d)/.test(html ?? '')
const onKey = (event: KeyboardEvent) => {
  // Tab takes the grey words, Escape puts them away; without them both keys do their usual work.
  if (event.key === 'Tab' && !event.shiftKey && !event.isComposing && ghost.value) { event.preventDefault(); takeGhost(); return }
  if (event.key === 'Escape' && hide()) { event.preventDefault(); return }
  // While a Khmer or other input method composes a letter, Enter belongs to it.
  if (event.key !== 'Enter' || event.isComposing || event.shiftKey || (!settings.enter && !event.ctrlKey && !event.metaKey)) return
  event.preventDefault()
  void ask()
}

// ── Chats ──
const drawer = useTemplateRef<HTMLDialogElement>('drawer')
const fresh = (next: Mode = mode.value) => {
  if (waiting.value) return
  mode.value = next
  view.value = 'chat'
  open.value = null
  messages.value = []
  clearNext()
  problem.value = null
  remember(null)
  drawer.value?.close()
  void nextTick(() => box.value?.focus())
}
const start = (next: Mode) => { fresh(next); if (next === 'document') picker.value?.click() }
const loading = ref<number | null>(null)
const show = async (row: Pick<Conversation, 'id'>) => {
  if (waiting.value) return
  drawer.value?.close()
  view.value = 'chat'
  if (open.value?.id === row.id) return
  loading.value = row.id
  problem.value = null
  try {
    const { conversation } = await request<{ conversation: Conversation }>(`/student/ai/conversations/${row.id}`)
    if (loading.value !== row.id) return
    open.value = conversation
    mode.value = conversation.mode ?? 'general'
    messages.value = conversation.messages ?? []
    clearNext()
    attached.value = null
    courseId.value = props.courses.find(item => item.id === conversation.course_id)?.id ?? ''
    remember(row.id)
    void down()
    if (messages.value.length) void loadNext(row.id, settings.lang)
  } catch (error) { problem.value = { text: (error as Error).message, again: () => void show(row) } } finally { if (loading.value === row.id) loading.value = null }
}
const remove = async (row: Conversation) => {
  try {
    await request(`/student/ai/conversations/${row.id}`, 'DELETE')
    list.value = list.value.filter(item => item.id !== row.id)
    savedAnswers.value = savedAnswers.value?.filter(item => item.conversation.id !== row.id) ?? null
    if (open.value?.id === row.id) fresh()
    router.flushAll()
  } catch (error) { problem.value = { text: (error as Error).message } }
}
// Another name, or a place at the top: shown at once, and put back if it could not be kept.
const change = async (row: Conversation, what: { title?: string; pinned?: boolean }) => {
  const put = (to: Partial<Conversation>) => { list.value = list.value.map(item => (item.id === row.id ? { ...item, ...to } : item)); if (open.value?.id === row.id) Object.assign(open.value, to) }
  const old = { title: row.title, pinned: row.pinned }
  put(what)
  try { await request(`/student/ai/conversations/${row.id}`, 'PATCH', what); router.flushAll() } catch (error) { put(old); problem.value = { text: (error as Error).message } }
}
const shared = shallowRef<Conversation | null>(null) // the chat whose share window is open
const shareRow = (row: Conversation) => { drawer.value?.close(); shared.value = row; void nextTick(() => share.value?.open()) }
const find = ref('')
const finding = ref(false)
let timer = 0
watch(find, () => { window.clearTimeout(timer); timer = window.setTimeout(search, 350) })
const search = async () => {
  const q = find.value.trim()
  finding.value = true
  try {
    const found = await request<{ conversations: Conversation[] }>(`/student/ai/conversations?q=${encodeURIComponent(q)}`)
    if (q === find.value.trim()) list.value = found.conversations
  } catch (error) { problem.value = { text: (error as Error).message } } finally { finding.value = false }
}

// ── Saved answers ──
const savedAnswers = ref<SavedAnswer[] | null>(null)
const savedLoading = ref(false)
const openSaved = async () => {
  drawer.value?.close()
  view.value = 'saved'
  problem.value = null
  savedLoading.value = true
  try { savedAnswers.value = (await request<{ answers: SavedAnswer[] }>('/student/ai/saved')).answers } catch (error) { problem.value = { text: (error as Error).message, again: () => void openSaved() } } finally { savedLoading.value = false }
}
const onSaved = (message: Message, on: boolean, count: number) => {
  savedCount.value = count
  message.saved = on
  if (!on && view.value === 'saved') savedAnswers.value = savedAnswers.value?.filter(row => row.id !== message.id) ?? null
}
const openSettings = () => { drawer.value?.close(); settingsBox.value?.show() }

// ── Showing the chat to others ──
const share = useTemplateRef<InstanceType<typeof ShareDialog>>('share')
const onShared = (id: number, url: string | null) => { for (const row of [open.value, ...list.value]) if (row?.id === id) row.shared = url }

// ── The whole window: the chats and the answers, without the site around them. The page opens this way ──
const full = ref(true)
const onEscape = (event: KeyboardEvent) => {
  if (event.key !== 'Escape' || event.defaultPrevented || event.isComposing || document.querySelector('dialog[open]')) return
  if (menu.value || ownMenu.value) menu.value = ownMenu.value = false
  else full.value = false
}
const holdPage = () => { document.documentElement.style.overflow = full.value ? 'hidden' : '' }
watch(full, () => { holdPage(); void nextTick(onScroll) })
onMounted(() => { holdPage(); document.addEventListener('keydown', onEscape) })
onBeforeUnmount(() => { document.removeEventListener('keydown', onEscape); document.documentElement.style.overflow = '' })

const askOwn = (question: string) => {
  ownMenu.value = false
  if (!ownOpen.value) { picture.value = null; attached.value = null; fresh('general') }
  askThis(question)
}

// ── The model menu ──
const menu = ref(false)
const ownMenu = ref(false) // the questions that need no AI, under the notice of a used-up day
const ownBox = useTemplateRef<HTMLElement>('ownBox')
const menuBox = useTemplateRef<HTMLElement>('menuBox')
const away = (event: PointerEvent) => { if (menu.value && !menuBox.value?.contains(event.target as Node)) menu.value = false; if (ownMenu.value && !ownBox.value?.contains(event.target as Node)) ownMenu.value = false }
onMounted(() => { grow(); if (messages.value.length) { void down(); if (open.value) void loadNext(open.value.id, settings.lang) } document.addEventListener('pointerdown', away) })
onBeforeUnmount(() => document.removeEventListener('pointerdown', away))

const pick = 'h-10 min-w-0 cursor-pointer rounded-full border border-(--d-line) bg-(--d-panel) px-4 text-sm outline-none hover:border-(--d-line-strong) focus:border-(--ai) dark:[color-scheme:dark]'
const tool = 'grid size-9 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink) disabled:cursor-default disabled:opacity-40'
const sideProps = computed(() => ({ spaces: spaces.value, mode: mode.value, list: list.value, openId: open.value?.id ?? null, loading: loading.value, finding: finding.value, saved: savedCount.value, view: view.value }))
</script>

<template>
  <StudentLayout :title="t('E-LMS AI', 'E-LMS AI')">
    <div class="ai-root flex min-w-0 overflow-hidden bg-(--d-panel) text-(color:--d-ink) notranslate" :class="full ? 'fixed inset-0 z-[90] h-dvh w-full' : 'mx-auto -mb-20 h-[calc(100dvh-112px)] min-h-[540px] w-full max-w-[1480px] rounded-[26px] border border-(--d-line)'" translate="no" :data-full="full" data-chat>
      <aside class="hidden w-[280px] shrink-0 border-r border-(--d-line) lg:block" data-history>
        <ChatSidebar v-bind="sideProps" v-model:find="find" @fresh="fresh()" @pick="fresh" @show="show" @remove="remove" @change="change" @share="shareRow" @saved="openSaved" @settings="openSettings" />
      </aside>

      <section class="relative flex min-w-0 flex-1 flex-col" @dragover.prevent="dragging = view === 'chat'" @dragleave.self="dragging = false" @drop.prevent="drop">
        <header class="flex min-h-[62px] flex-wrap items-center gap-2 px-3 py-2.5 sm:px-5">
          <button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:bg-(--d-raised) lg:hidden" :aria-label="t('ម៉ឺនុយ AI', 'AI menu')" data-drawer @click="drawer?.showModal()"><Menu class="size-5" aria-hidden="true" /></button>
          <Link v-if="cameFrom" :href="cameFrom" class="flex h-10 shrink-0 items-center gap-2 rounded-full px-3.5 text-[14.5px] text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink)" data-back><ArrowLeft class="size-[18px]" aria-hidden="true" />{{ t('ទៅមេរៀនវិញ', 'Back to the lesson') }}</Link>
          <Link v-else-if="full" href="/student/dashboard" class="hidden h-10 shrink-0 items-center gap-2 rounded-full px-3.5 text-[14.5px] text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink) sm:flex" data-home><ArrowLeft class="size-[18px]" aria-hidden="true" />{{ t('ផ្ទាំងគ្រប់គ្រង', 'Dashboard') }}</Link>
          <div ref="menuBox" class="relative">
            <button type="button" class="flex h-10 max-w-[62vw] cursor-pointer items-center gap-2 rounded-full px-3.5 text-[17px] font-semibold hover:bg-(--d-raised)" :aria-expanded="menu" aria-haspopup="menu" data-model @click="menu = !menu"><img :src="glyph(chosen.image)" alt="" width="22" height="22" class="size-[22px] shrink-0" /><span class="truncate">{{ chosen.name }}</span><ChevronDown class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button>
            <div v-if="menu" class="absolute left-0 top-12 z-30 w-[min(380px,88vw)] rounded-[24px] border border-(--d-line) bg-(--d-panel) p-2 shadow-xl" role="menu" data-model-menu>
              <p class="px-3 pb-1.5 pt-1.5 text-[12.5px] uppercase tracking-wider text-(color:--d-muted)">{{ t('Model របស់ E-LMS AI', 'E-LMS AI models') }}</p>
              <button v-for="row in modelList" :key="row.key" type="button" role="menuitemradio" :aria-checked="settings.model === row.key" class="model-row" :class="settings.model === row.key && 'is-on'" :data-pick-model="row.key" @click="settings.model = row.key; menu = false">
                <img :src="glyph(row.image)" alt="" width="30" height="30" class="size-[30px] shrink-0" :class="row.resting && 'opacity-45'" />
                <span class="min-w-0 flex-1 text-left"><span class="flex items-baseline gap-2"><span class="truncate text-[14.5px] font-medium">{{ row.name }}</span><span class="shrink-0 text-[12px] text-(color:--d-muted)">{{ row.engine }}</span></span><span class="block truncate text-[12.5px] leading-relaxed text-(color:--d-muted)">{{ row.note }}</span></span>
                <Check v-if="settings.model === row.key" class="size-4 shrink-0 text-(color:--ai)" aria-hidden="true" />
              </button>
              <hr class="mx-2 my-2 border-(--d-line)" />
              <p class="px-3 pb-1 text-[12.5px] uppercase tracking-wider text-(color:--d-muted)">{{ t('ភាសានៃចម្លើយ', 'Answer language') }}</p>
              <div class="grid grid-cols-2 gap-1.5 px-1.5 pb-1"><button v-for="row in ([['km', 'ភាសាខ្មែរ'], ['en', 'English']] as const)" :key="row[0]" type="button" role="menuitemradio" :aria-checked="settings.lang === row[0]" class="option" :class="settings.lang === row[0] && 'is-on'" :data-lang="row[0]" @click="settings.lang = row[0]">{{ row[1] }}</button></div>
            </div>
          </div>
          <span v-if="view === 'chat' && mode !== 'general'" class="inline-flex h-8 min-w-0 items-center gap-1.5 rounded-full border border-(--d-line) px-3 text-[13px] text-(color:--d-muted)" data-space-title><img :src="glyph(space.image)" alt="" width="16" height="16" class="size-4 shrink-0" /><span class="truncate">{{ space.name }}</span></span>
          <span v-else-if="view === 'saved'" class="inline-flex h-8 min-w-0 items-center gap-1.5 rounded-full border border-(--d-line) px-3 text-[13px] text-(color:--d-muted)" data-space-title><img :src="glyph('saved')" alt="" width="16" height="16" class="size-4 shrink-0" />{{ t('ចម្លើយដែលបានរក្សាទុក', 'Saved Answers') }}</span>
          <span v-else class="sr-only" data-space-title>{{ space.name }}</span>
          <div v-if="tutor && view === 'chat' && courses.length" class="ml-auto flex min-w-0 flex-wrap gap-2 max-sm:w-full">
            <label class="min-w-0 flex-1 sm:flex-none"><span class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</span><select v-model="courseId" :class="[pick, 'choose w-full sm:w-52']" data-course><option value="">{{ t('គ្រប់វគ្គរបស់ខ្ញុំ', 'All my courses') }}</option><option v-for="row in courses" :key="row.id" :value="row.id">{{ say(row) }}</option></select></label>
            <label v-if="course" class="min-w-0 flex-1 sm:flex-none"><span class="sr-only">{{ t('មេរៀន', 'Lesson') }}</span><select v-model="lessonId" :class="[pick, 'choose w-full sm:w-48']" data-lesson><option value="">{{ t('គ្រប់មេរៀន', 'All lessons') }}</option><option v-for="row in course.lessons" :key="row.id" :value="row.id">{{ say(row) }}</option></select></label>
          </div>
          <button v-if="view === 'chat' && open && messages.length" type="button" class="flex h-10 shrink-0 cursor-pointer items-center gap-2 rounded-full px-3.5 text-[14px] text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink)" :class="!(tutor && courses.length) && 'ml-auto'" :aria-label="t('ចែករំលែក', 'Share')" :title="t('ចែករំលែក', 'Share')" data-share @click="open && shareRow(open)"><Share2 class="size-[18px]" aria-hidden="true" /><span class="max-sm:hidden">{{ t('ចែករំលែក', 'Share') }}</span></button>
          <button type="button" class="flex h-10 shrink-0 cursor-pointer items-center gap-2 rounded-full px-3.5 text-[14px] text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink)" :class="!(view === 'chat' && ((open && messages.length) || (tutor && courses.length))) && 'ml-auto'" :aria-pressed="full" :title="full ? t('ចេញពីពេញអេក្រង់ (Esc)', 'Leave full screen (Esc)') : t('ពេញអេក្រង់', 'Full screen')" :aria-label="full ? t('ចេញពីពេញអេក្រង់', 'Leave full screen') : t('ពេញអេក្រង់', 'Full screen')" data-full-button @click="full = !full"><Minimize2 v-if="full" class="size-[18px]" aria-hidden="true" /><Maximize2 v-else class="size-[18px]" aria-hidden="true" /><span class="max-sm:hidden">{{ full ? t('បង្រួមវិញ', 'Exit') : t('ពេញអេក្រង់', 'Full screen') }}</span></button>
        </header>

        <!-- Saved answers -->
        <div v-if="view === 'saved'" class="min-h-0 flex-1 overflow-y-auto overscroll-contain" data-saved-list>
          <div class="mx-auto max-w-[820px] px-4 py-4 sm:px-6">
            <p v-if="savedLoading && !savedAnswers" role="status" class="flex items-center gap-3 text-[15px] text-(color:--d-muted)"><LoaderCircle class="size-5 animate-spin" aria-hidden="true" />{{ t('កំពុងបើក…', 'Opening…') }}</p>
            <p v-else-if="problem && !savedAnswers" role="alert" :class="['text-sm', bad]">{{ problem.text }}</p>
            <div v-else-if="!savedAnswers?.length" class="flex flex-col items-center py-16 text-center" data-saved-empty>
              <img :src="glyph('saved')" alt="" width="52" height="52" class="size-13" />
              <h2 class="mt-4 text-[20px] font-light leading-relaxed">{{ t('មិនទាន់មានចម្លើយរក្សាទុក', 'No saved answers yet') }}</h2>
              <p class="mt-1 max-w-[46ch] text-[14.5px] leading-relaxed text-(color:--d-muted)">{{ t('ចុចរូបសញ្ញាចំណាំនៅក្រោមចម្លើយណាមួយ ដើម្បីរក្សាទុកវានៅទីនេះ។', 'Press the bookmark under any answer to keep it here.') }}</p>
            </div>
            <ul v-else class="space-y-6">
              <li v-for="row in savedAnswers" :key="row.id" class="rounded-[24px] border border-(--d-line) p-4 sm:p-5">
                <button type="button" class="mb-3 flex max-w-full cursor-pointer items-center gap-2 text-[13.5px] text-(color:--d-muted) hover:text-(color:--d-ink)" @click="show(row.conversation)"><MessageSquareText class="size-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ row.conversation.title }}</span></button>
                <AnswerView :message="row" @saved="(on, count) => onSaved(row, on, count)" />
              </li>
            </ul>
          </div>
        </div>

        <!-- Chat -->
        <div v-else class="relative flex min-h-0 flex-1 flex-col overflow-hidden">
          <div v-if="!empty" ref="stream" :style="{ '--foot': `${tucked ? 0 : footHeight}px`, paddingBottom: `${footHeight}px` }" class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain" data-stream @scroll.passive="onScroll">
            <div ref="body" class="mx-auto space-y-8 px-4 pb-4 sm:px-6" :class="empty ? 'max-w-[760px]' : 'max-w-[940px]'">
              <section v-for="turn in turns" :key="turn.key" data-turn>
                <QuestionView v-if="turn.question" :message="turn.question" :can-edit="!waiting" :followed="turn.question.id !== lastQuestion" :loose="onBoard(turn.answer?.html)" @edit="text => ask(undefined, { id: turn.question!.id, text })" />
                <AnswerView v-if="turn.answer" :message="turn.answer" :last="turn.answer.id === lastAnswer && !waiting" :explain="turn.answer.id === lastAnswer && !waiting && quota.remaining > 0" :again="turn.answer.id === lastAnswer && !waiting && quota.remaining > 0" @again="again" @explain="explainCode" @saved="(on, count) => onSaved(turn.answer!, on, count)" />
              </section>
              <div v-if="nextAsks.length && !waiting" class="-mt-2 pl-10 sm:pl-[42px]" data-next><p class="mb-1 text-[13.5px] text-(color:--d-muted)">{{ t('សួរបន្ត', 'Ask next') }}</p><ul class="-ml-2.5"><li v-for="question in nextAsks" :key="question"><button type="button" class="flex min-h-9 cursor-pointer items-start gap-2.5 rounded-[20px] px-3.5 py-1.5 text-left text-[15px] leading-relaxed hover:bg-(--d-raised) disabled:cursor-default disabled:opacity-50" :disabled="!left" @click="askThis(question)"><CornerDownRight class="mt-1 size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />{{ question }}</button></li></ul></div>
              <section v-if="waiting" data-turn>
                <QuestionView :message="asking" :can-edit="false" :followed="false" :loose="onBoard(draft.html)" />
                <AnswerView :message="draft" plain live data-live>
                  <p role="status" class="working" data-thinking><span class="dots nav-motion" aria-hidden="true"><i class="nav-motion"></i><i class="nav-motion"></i><i class="nav-motion"></i></span><span>{{ typed ? t('កំពុងសរសេរ…', 'Writing…') : steps.length ? WORKING[steps.at(-1)!.key] ?? t('កំពុងធ្វើការ…', 'Working…') : waiting.image ? t('កំពុងមើលរូបភាព ហើយសរសេរចម្លើយ…', 'Looking at the picture and writing the answer…') : documentName ? t('កំពុងអានឯកសារ ហើយសរសេរចម្លើយ…', 'Reading the document and writing the answer…') : tutor && courses.length ? t('កំពុងស្វែងរកក្នុងមេរៀនរបស់អ្នក ហើយសរសេរចម្លើយ…', 'Searching your lessons and writing the answer…') : t('កំពុងសរសេរចម្លើយ…', 'Writing the answer…') }}</span><span class="tabular-nums text-(color:--d-muted)" aria-hidden="true">{{ t(`${elapsed} វិ`, `${elapsed}s`) }}</span></p>
                </AnswerView>
              </section>
            </div>
          </div>

          <!-- The first screen of each workspace -->
          <div v-else class="mx-auto flex min-h-0 w-full max-w-[760px] flex-1 flex-col justify-center-safe overflow-y-auto overscroll-contain px-4 sm:px-6 pb-4 pt-4 text-center [scrollbar-width:thin] [@media(max-height:820px)]:pb-2" data-start>
            <template v-if="mode === 'general'">
              <AiRobot mood="hello" class="mx-auto h-28 w-auto shrink-0 [@media(max-height:820px)]:h-20" />
              <h2 class="mt-3 text-[24px] leading-[1.7] sm:text-[28px]">តើខ្ញុំអាចជួយអ្នកអ្វីបានខ្លះ?</h2>
              <p class="text-[15.5px] leading-relaxed text-(color:--d-muted)">How can I help you today?</p>
              <div class="mt-7 grid grid-cols-2 gap-2.5 text-left sm:grid-cols-3 [@media(max-height:820px)]:mt-4">
                <button v-for="row in STARTS" :key="row.mode + row.name" type="button" class="card" :data-start-mode="row.mode" @click="start(row.mode)"><img :src="glyph(row.image)" alt="" width="28" height="28" class="size-7 shrink-0" /><span class="min-w-0 truncate text-[14.5px] leading-relaxed">{{ row.name }}</span></button>
              </div>
              <div class="mt-4 flex flex-wrap justify-center gap-2"><button v-for="question in HELP" :key="question" type="button" class="chip max-sm:nth-[n+3]:hidden [@media(max-height:820px)]:nth-[n+4]:hidden" data-help @click="askThis(question)">{{ question }}</button></div>
            </template>
            <template v-else-if="tutor">
              <img :src="glyph(space.image)" alt="" width="56" height="56" class="mx-auto size-14" />
              <h2 class="mt-3 text-[24px] leading-[1.7] sm:text-[28px]">{{ space.name }}</h2>
              <p class="mx-auto max-w-[50ch] text-[15px] leading-relaxed text-(color:--d-muted)">{{ courses.length ? t('ស្គាល់មេរៀន ពិន្ទុ និងថ្ងៃផុតកំណត់របស់អ្នក។ ចម្លើយបង្ហាញប្រភព។', 'Knows your lessons, scores and deadlines, and shows its sources.') : t('អ្នកមិនទាន់មានវគ្គសិក្សា។ AI នឹងឆ្លើយពីចំណេះដឹងទូទៅ។', 'You have no course yet. The AI answers from general knowledge.') }}</p>
              <template v-if="nextUp">
                <p class="mt-5 truncate text-[13.5px] text-(color:--d-muted)">{{ say(nextUp.lesson) }} · {{ say(nextUp.course) }}</p>
                <div class="mt-2.5 grid grid-cols-2 gap-2.5 text-left"><button v-for="row in ACTIONS" :key="row.key" type="button" class="card" :disabled="!left" :data-action="row.key" @click="ask(row)"><img :src="glyph(row.image)" alt="" width="20" height="20" class="size-5 shrink-0" /><span class="min-w-0 truncate text-[14.5px] leading-relaxed">{{ row.name }}</span></button></div>
              </template>
              <div class="mt-4 flex flex-wrap justify-center gap-2"><button v-for="question in OWN" :key="question" type="button" class="chip" data-own @click="askThis(question)">{{ question }}</button></div>
            </template>
            <template v-else>
              <img :src="glyph(space.image)" alt="" width="56" height="56" class="mx-auto size-14" />
              <h2 class="mt-3 text-[24px] leading-[1.7] sm:text-[28px]">{{ space.name }}</h2>
              <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ space.about }}</p>
              <button v-if="mode === 'document' && !attached" type="button" class="mt-6 flex w-full cursor-pointer flex-col items-center gap-2 rounded-[24px] border border-dashed border-(--d-line-strong) px-6 py-7 transition-colors hover:border-(--ai) hover:bg-(--d-raised)/40" :disabled="reading" data-upload @click="picker?.click()">
                <LoaderCircle v-if="reading" class="size-6 animate-spin text-(color:--d-muted)" aria-hidden="true" /><Upload v-else class="size-6 text-(color:--ai)" aria-hidden="true" />
                <span class="text-[15px] leading-relaxed">{{ reading ? t('កំពុងអានឯកសារ…', 'Reading the file…') : t('ជ្រើសរើស ឬទម្លាក់ឯកសារនៅទីនេះ', 'Choose a file or drop it here') }}</span>
                <span class="text-[13px] text-(color:--d-muted)">PDF · Word · Excel · PowerPoint · CSV · TXT — {{ t('អតិបរមា 10 MB', 'up to 10 MB') }}</span>
              </button>
              <div v-if="mode !== 'document' || attached" class="mt-5 flex flex-wrap justify-center gap-2"><button v-for="question in space.examples" :key="question" type="button" class="chip" :disabled="!left" data-example @click="askThis(question)">{{ question }}</button></div>
            </template>
          </div>

          <!-- The question box -->
          <button v-if="!empty" type="button" class="to-end nav-motion" :class="tucked && 'is-in'" :tabindex="tucked ? 0 : -1" :aria-hidden="!tucked" :title="t('ទៅខាងក្រោម', 'Scroll to the end')" :aria-label="t('ទៅខាងក្រោម', 'Scroll to the end')" data-to-end @click="down()"><ArrowDown class="size-[18px]" aria-hidden="true" /></button>
          <div ref="foot" class="pb-3" :class="empty ? 'relative mx-auto w-full max-w-[760px] shrink-0 pb-6 [@media(max-height:820px)]:pb-3' : ['foot nav-motion pt-1', tucked && 'is-away']" data-foot @focusin="tucked = false">
            <div class="mx-auto px-4 sm:px-6" :class="empty ? 'max-w-[760px]' : 'max-w-[940px]'">
              <p v-if="soon" role="status" class="mb-2.5 flex items-center gap-2 text-[14px] leading-relaxed text-(color:--d-muted)" data-soon><Lock class="size-4 shrink-0" aria-hidden="true" />{{ t('ការគូររូបកំពុងអភិវឌ្ឍន៍ មិនទាន់ប្រើបានទេ', 'Drawing is still being developed and cannot be used yet') }}</p>
              <div v-else-if="problem && view === 'chat'" role="alert" :class="['mb-2.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm leading-relaxed', bad]" data-problem><span class="min-w-0">{{ problem.text }}</span><button v-if="problem.again && left" type="button" class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 underline underline-offset-4" @click="problem.again()"><RotateCcw class="size-3.5" aria-hidden="true" />{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></div>
              <div v-else-if="!left && !waiting" class="mb-2 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-[14px] leading-relaxed" :class="empty && 'mt-3'" role="status" data-spent>
                <p class="flex items-center gap-2 text-(color:--d-muted)"><img :src="glyph('late')" alt="" width="18" height="18" class="size-[18px] shrink-0" />{{ t(`សួរអស់ ${quota.limit} សំណួរហើយ · សួរបានវិញម៉ោង ១២ យប់`, `All ${quota.limit} questions used · more after midnight`) }}</p>
                <div v-if="!ownOpen || !empty" ref="ownBox" class="relative">
                  <button type="button" class="chip inline-flex items-center gap-1.5" aria-haspopup="menu" :aria-expanded="ownMenu" data-spent-own @click="ownMenu = !ownMenu">{{ t('សំណួរដែលនៅសួរបាន', 'What you can still ask') }}<ChevronDown class="nav-motion size-4 transition-transform" :class="ownMenu && 'rotate-180'" aria-hidden="true" /></button>
                  <div v-if="ownMenu" class="absolute bottom-full left-1/2 z-20 mb-2 w-[290px] max-w-[88vw] -translate-x-1/2 rounded-[24px] border border-(--d-line-strong) bg-(--d-panel) p-1.5 shadow-lg" role="menu" data-spent-menu>
                    <button v-for="question in OWN" :key="question" type="button" role="menuitem" class="block w-full cursor-pointer rounded-[18px] px-3.5 py-2 text-left text-[14.5px] leading-relaxed hover:bg-(--d-raised)" data-spent-ask @click="askOwn(question)">{{ question }}</button>
                  </div>
                </div>
              </div>
              <form class="composer" :class="listening && 'is-listening'" @submit.prevent="ask()">
                <div v-if="picture || documentName" class="flex flex-wrap gap-2 px-3 pt-3" data-file>
                  <span v-if="picture" class="relative" data-picture><img :src="picture.thumb" alt="" class="size-16 rounded-[26px] border border-(--d-line) object-cover" /><button type="button" class="absolute -right-2 -top-2 grid size-6 cursor-pointer place-items-center rounded-full border border-(--d-line) bg-(--d-panel) text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('ដករូបភាពចេញ', 'Remove the picture')" @click="picture = null"><X class="size-3.5" aria-hidden="true" /></button></span>
                  <span v-if="documentName" class="inline-flex h-10 max-w-full items-center gap-2 self-end rounded-full border border-(--d-line) bg-(--d-raised)/50 pl-3 pr-1.5 text-[13.5px]">
                    <FileText class="size-4 shrink-0 text-(color:--ai)" aria-hidden="true" /><span class="truncate">{{ documentName }}</span>
                    <span v-if="attached?.cut" class="shrink-0 text-(color:--d-muted)">· {{ t('អានតែផ្នែកដំបូង', 'first part only') }}</span>
                    <span v-else-if="!attached" class="shrink-0 text-(color:--d-muted)">· {{ t('ក្នុងការសន្ទនានេះ', 'in this chat') }}</span>
                    <button v-if="attached" type="button" class="grid size-7 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('ដកឯកសារចេញ', 'Remove the file')" @click="attached = null"><X class="size-4" aria-hidden="true" /></button>
                  </span>
                </div>
                <div class="relative">
                  <div v-if="ghost" ref="ghostBox" class="pointer-events-none absolute inset-x-0 top-0 whitespace-pre-wrap px-4 pt-3.5 text-[15.5px] leading-relaxed [overflow-wrap:break-word]"><span class="invisible" aria-hidden="true">{{ words }}</span><span id="ai-ghost" class="text-(color:--d-muted)" data-ghost>{{ ghost }}</span><button type="button" class="pointer-events-auto relative z-10 ml-2 inline-flex h-6 cursor-pointer items-center rounded-full border border-(--d-line-strong) px-1.5 align-middle text-[12px] leading-none text-(color:--d-ink) hover:bg-(--d-raised)" tabindex="-1" :title="t('យកពាក្យនេះ', 'Use this')" :aria-label="t('យកពាក្យនេះ', 'Use this')" data-take @click="takeGhost"><span class="pointer-coarse:hidden">Tab</span><span class="hidden pointer-coarse:inline">{{ t('យក', 'Use') }}</span></button></div>
                  <textarea ref="box" v-model="words" rows="1" maxlength="1000" class="relative block max-h-[220px] min-h-[52px] w-full resize-none bg-transparent px-4 pt-3.5 text-[15.5px] leading-relaxed outline-none! placeholder:text-(color:--d-muted)" :placeholder="ghost && !words ? '' : !mayAsk ? t('អស់សំណួរ AI សម្រាប់ថ្ងៃនេះ', 'No AI questions left today') : !left ? t('សួរអំពីការសិក្សារបស់អ្នក…', 'Ask about your studies…') : listening ? t('កំពុងស្តាប់… សូមនិយាយ', 'Listening… speak now') : chosenSkill ? chosenSkill.ask : mode === 'general' ? t('សួរ E-LMS AI អ្វីក៏បាន…', 'Ask E-LMS AI anything...') : space.ask" :aria-label="t('សំណួររបស់អ្នក', 'Your question')" :disabled="!mayAsk" :aria-describedby="ghost ? 'ai-ghost' : undefined" data-words @keydown="onKey" @paste="onPaste"></textarea>
                </div>
                <div class="flex items-center gap-0.5 px-2 pb-2">
                  <button type="button" :class="tool" :disabled="reading || !!waiting" :title="t('ភ្ជាប់ឯកសារ', 'Attach a file')" :aria-label="t('ភ្ជាប់ឯកសារ', 'Attach a file')" data-attach @click="picker?.click()"><img :src="glyph('clip')" alt="" width="20" height="20" class="size-5 shrink-0" /></button>
                  <button type="button" :class="[tool, listening && 'bg-(--ai)/15 text-(color:--ai)!']" :disabled="!!waiting || !mayAsk" :title="listening ? t('ឈប់ស្តាប់', 'Stop listening') : t('និយាយសំណួរ', 'Speak your question')" :aria-label="listening ? t('ឈប់ស្តាប់', 'Stop listening') : t('និយាយសំណួរ', 'Speak your question')" :aria-pressed="listening" data-mic @click="listen"><Square v-if="listening" class="size-4" fill="currentColor" aria-hidden="true" /><img v-else :src="glyph('mic')" alt="" width="20" height="20" class="size-5 shrink-0" /></button>
                  <button type="button" :class="tool" :disabled="reading || !!waiting" :title="t('ភ្ជាប់រូបភាព', 'Add a picture')" :aria-label="t('ភ្ជាប់រូបភាព', 'Add a picture')" data-image @click="imagePicker?.click()"><img :src="glyph('picture')" alt="" width="20" height="20" class="size-5 shrink-0" /></button>
                  <span class="mx-1 h-5 w-px shrink-0 bg-(--d-line)" aria-hidden="true"></span>
                  <button v-for="row in skills" :key="row.key" type="button" class="skill" :class="[skill === row.key && 'is-on', locked(row.key) && 'is-locked']" :disabled="!locked(row.key) && (!!waiting || !left || !!picture || !!documentName)" :aria-disabled="locked(row.key) || undefined" :title="locked(row.key) ? t('កំពុងអភិវឌ្ឍន៍ មិនទាន់ប្រើបាន', 'Still being developed, not ready yet') : row.about" :aria-pressed="skill === row.key" :data-skill="row.key" @click="choose(row.key)"><img :src="glyph(row.image)" alt="" width="20" height="20" class="size-5 shrink-0" /><span :class="skill !== row.key && 'max-sm:sr-only'">{{ row.name }}</span><Lock v-if="locked(row.key)" class="size-3.5 shrink-0" aria-hidden="true" data-lock /></button>
                  <LoaderCircle v-if="reading" class="ml-1 size-4 animate-spin text-(color:--d-muted)" aria-hidden="true" />
                  <input ref="picker" type="file" class="hidden" :accept="ACCEPT" data-picker @change="attach(($event.target as HTMLInputElement).files?.[0])" />
                  <input ref="imagePicker" type="file" class="hidden" accept="image/png,image/jpeg,image/webp" data-image-picker @change="addPicture(($event.target as HTMLInputElement).files?.[0])" />
                  <button v-if="far && !empty" type="button" :class="[tool, 'ml-auto']" :title="t('ទៅខាងក្រោម', 'Scroll to the end')" :aria-label="t('ទៅខាងក្រោម', 'Scroll to the end')" data-down @click="down()"><ArrowDown class="size-[18px]" aria-hidden="true" /></button>
                  <span class="mr-2 text-[12.5px] tabular-nums text-(color:--d-muted)" :class="(!far || empty) && 'ml-auto'" data-quota>{{ left && quota.remaining <= 10 ? t(`នៅសល់ ${quota.remaining} សំណួរ`, `${quota.remaining} left today`) : '' }}</span>
                  <button v-if="waiting" type="button" class="send" :disabled="stopping || !open" :title="t('ឈប់សរសេរ', 'Stop writing')" :aria-label="t('ឈប់សរសេរ', 'Stop writing')" data-stop @click="stop"><LoaderCircle v-if="stopping" class="size-[18px] animate-spin" aria-hidden="true" /><Square v-else class="size-3.5" fill="currentColor" aria-hidden="true" /></button>
                  <button v-else type="submit" class="send" :disabled="!canSend" :aria-label="t('ផ្ញើសំណួរ', 'Send question')" data-send><ArrowUp class="size-[18px]" :stroke-width="2.4" aria-hidden="true" /></button>
                </div>
              </form>
              <p class="mt-2.5 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-[13px] leading-relaxed text-(color:--d-muted)" data-engine>
                <span class="inline-flex items-center gap-1.5"><img :src="glyph('chip')" alt="" width="16" height="16" class="size-4" />{{ t('ដំណើរការដោយ', 'Powered by') }} <span class="text-(color:--d-ink)">E-LMS AI Engine</span> · {{ engineNow }}</span>
              </p>
            </div>
          </div>
        </div>

        <div v-if="dragging" class="pointer-events-none absolute inset-2 z-20 grid place-items-center rounded-[24px] border-2 border-dashed border-(--ai) bg-(--d-panel)/90 text-[16px]" data-dropzone><span class="flex items-center gap-3"><Upload class="size-6 text-(color:--ai)" aria-hidden="true" />{{ t('ទម្លាក់ឯកសារ ឬរូបភាព ដើម្បីឲ្យ AI អាន', 'Drop a file or a picture for the AI to read') }}</span></div>
      </section>

      <dialog ref="drawer" class="ai-root m-0 h-dvh max-h-none w-[min(320px,88vw)] max-w-none border-r border-(--d-line) bg-(--d-panel) p-0 text-(color:--d-ink) backdrop:bg-black/50" :aria-label="t('E-LMS AI', 'E-LMS AI')" data-drawer-box @click="$event.target === drawer && drawer?.close()">
        <div class="flex h-full flex-col">
          <div class="flex justify-end px-2 pt-2"><button type="button" class="grid size-10 cursor-pointer place-items-center rounded-full text-(color:--d-muted)" :aria-label="t('បិទ', 'Close')" @click="drawer?.close()"><X class="size-5" aria-hidden="true" /></button></div>
          <ChatSidebar class="min-h-0 flex-1" v-bind="sideProps" v-model:find="find" @fresh="fresh()" @pick="fresh" @show="show" @remove="remove" @change="change" @share="shareRow" @saved="openSaved" @settings="openSettings" />
        </div>
      </dialog>

      <ShareDialog ref="share" :conversation="shared" @changed="onShared" />

      <SettingsDialog ref="settingsBox" :model-value="settings" :quota="quota" :saved="savedCount" :google="!!ai?.google" :spent="spent" @saved="openSaved" />
    </div>
  </StudentLayout>
</template>

<style>
.ai-root { --ai: #2563eb; --d-accent: var(--ai); --d-accent-fill: #2563eb; --d-accent-hover: #1d4fc4; }
.dark .ai-root { --ai: #5b9cf0; --d-accent: var(--ai); --d-accent-fill: #2f6bd0; --d-accent-hover: #3a78de; }
.ai-root :is(.dash-solid, .dash-outline) { border-radius: 999px; }
</style>

<style scoped>
.choose { appearance: none; padding-right: 36px; text-overflow: ellipsis; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%238a8f98' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-position: right 12px center; background-size: 16px; background-repeat: no-repeat; }
.working { display: flex; align-items: center; gap: 12px; font-size: 15px; line-height: 1.75; }
.dots { display: inline-flex; gap: 4px; }
.dots i { width: 6px; height: 6px; border-radius: 50%; background: var(--d-accent); animation: beat 1.2s ease-in-out infinite; }
.dots i:nth-child(2) { animation-delay: .15s; }
.dots i:nth-child(3) { animation-delay: .3s; }
@keyframes beat { 0%, 60%, 100% { opacity: .3; } 30% { opacity: 1; transform: translateY(-2px); } }
.question { max-width: min(85%, 620px); border-radius: 24px; background: var(--d-raised); padding: 10px 16px; font-size: 15.5px; line-height: 1.75; white-space: pre-wrap; overflow-wrap: anywhere; }
.card { display: flex; align-items: center; gap: 12px; min-width: 0; text-align: left; cursor: pointer; border-radius: 27px; border: 1px solid var(--d-line); padding: 12px 16px; transition: background-color .15s, border-color .15s; }
@media (max-width: 480px) { .card { gap: 8px; padding: 12px 9px; } .card img { width: 24px; height: 24px; } .card span { font-size: 13.5px; } }
.card:hover { border-color: var(--ai); background: color-mix(in srgb, var(--d-raised) 45%, transparent); }
.card:disabled { opacity: .5; cursor: default; }
.chip { min-height: 38px; cursor: pointer; border-radius: 999px; border: 1px solid var(--d-line); padding: 6px 15px; font-size: 14px; line-height: 1.6; transition: background-color .15s, border-color .15s; }
.chip:hover { border-color: var(--d-line-strong); background: color-mix(in srgb, var(--d-raised) 50%, transparent); }
.chip:disabled { opacity: .5; cursor: default; }
.skill { display: inline-flex; height: 36px; flex-shrink: 0; cursor: pointer; align-items: center; gap: 7px; border-radius: 999px; padding: 0 10px; font-size: 13.5px; white-space: nowrap; color: var(--d-muted); transition: background-color .15s, color .15s; }
.skill:hover { background: var(--d-raised); color: var(--d-ink); }
.skill.is-on { background: color-mix(in srgb, var(--ai) 15%, transparent); color: var(--ai); }
.skill.is-locked img { filter: grayscale(1); opacity: .6; }
.skill:disabled { opacity: .4; cursor: default; }
.foot { position: absolute; inset: auto 10px 0 0; z-index: 10; background: var(--d-panel); transition: transform .32s cubic-bezier(.3, .7, .3, 1); }
.foot.is-away { transform: translateY(100%); }
.to-end { position: absolute; right: 26px; bottom: 16px; z-index: 11; display: grid; width: 44px; height: 44px; cursor: pointer; place-items: center; border-radius: 999px; border: 1px solid var(--d-line-strong); background: var(--d-panel); opacity: 0; pointer-events: none; transform: translateY(12px); transition: opacity .25s, transform .32s cubic-bezier(.3, .7, .3, 1), background-color .15s; }
.to-end.is-in { opacity: 1; pointer-events: auto; transform: none; }
.to-end:hover { background: var(--d-raised); }
.composer { border-radius: 30px; border: 1px solid var(--d-line-strong); background: var(--d-panel); transition: border-color .15s, box-shadow .15s; }
.composer:focus-within { border-color: var(--ai); box-shadow: 0 0 0 3px color-mix(in srgb, var(--ai) 16%, transparent); }
.composer.is-listening { border-color: var(--ai); }
.send { display: grid; width: 38px; height: 38px; flex-shrink: 0; cursor: pointer; place-items: center; border-radius: 999px; background: var(--ai); color: #fff; transition: opacity .15s, filter .15s; }
.send:hover:not(:disabled) { filter: brightness(1.1); }
.send:disabled { cursor: default; opacity: .35; }
.model-row { display: flex; width: 100%; min-height: 56px; cursor: pointer; align-items: center; gap: 12px; border-radius: 20px; padding: 8px 10px; transition: background-color .12s; }
.model-row:hover { background: color-mix(in srgb, var(--d-raised) 60%, transparent); }
.model-row.is-on { background: color-mix(in srgb, var(--ai) 10%, transparent); }
.option { height: 42px; cursor: pointer; border-radius: 999px; border: 1px solid var(--d-line); font-size: 14.5px; }
.option.is-on { border-color: var(--ai); background: color-mix(in srgb, var(--ai) 12%, transparent); }
</style>
