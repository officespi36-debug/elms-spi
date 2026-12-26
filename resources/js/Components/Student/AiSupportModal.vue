<script lang="ts">
import { reactive } from 'vue'

export interface ChatMessage {
  role: 'user' | 'assistant'
  text: string
  // Agent answers: buttons that open the right page, and follow-up questions.
  actions?: { label: string; href: string }[]
  suggestions?: string[]
  // The question that got no answer; it can be sent again.
  retry?: string
}

// Kept while the student moves between pages; another account starts with an empty window.
const chat = reactive<{ userId: number | null; messages: ChatMessage[] }>({ userId: null, messages: [] })
</script>

<script setup lang="ts">
// "AI Support" help window for the student portal (opened from the top bar menu).
// Open it from anywhere with: window.dispatchEvent(new CustomEvent('open-ai-support', { detail: { prompt? } }))
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { useDialog } from '@/composables/useDialog'
import {
  X, Send, Mic, GraduationCap, PlayCircle, ClipboardCheck, FileText, Award, BarChart3,
  CalendarDays, MessageSquare, Lightbulb, Target, KeyRound, Languages, CreditCard, IdCard,
  Settings, Compass, Sparkles, ArrowRight, RotateCcw, SquarePen,
} from 'lucide-vue-next'

const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)

const isOpen = ref(false)
const input = ref('')
const isSending = ref(false)
const isSlow = ref(false)
const panel = ref<HTMLElement | null>(null)
const listRef = ref<HTMLElement | null>(null)
const inputRef = ref<HTMLInputElement | null>(null)

const page = usePage<any>()
const user = computed(() => page.props?.auth?.user)
const name = computed(() => String((km.value ? (user.value?.name_kh || user.value?.name) : (user.value?.name || user.value?.name_kh)) || '').trim())
const messages = computed(() => (chat.userId === user.value?.id ? chat.messages : []))

// Help topics shown before the first message. Each one sends a ready-made question.
const groups = [
  { km: 'ការរៀន', en: 'Learning', topics: [
      { icon: Sparkles, km: 'សង្ខេបការសិក្សា', en: 'My summary', qKm: 'សង្ខេបការសិក្សារបស់ខ្ញុំ', qEn: 'Summarise my learning' },
      { icon: PlayCircle, km: 'បន្តមេរៀន', en: 'Continue learning', qKm: 'តើខ្ញុំបន្តមេរៀនដែលបានរៀនពីមុនដោយរបៀបណា?', qEn: 'How do I continue the lesson I was studying?' },
      { icon: Lightbulb, km: 'ពន្យល់មេរៀន', en: 'Explain a topic', qKm: 'សូមជួយពន្យល់មេរៀនមួយឲ្យខ្ញុំងាយយល់', qEn: 'Please explain a lesson topic simply' },
      { icon: Target, km: 'ផែនការសិក្សា', en: 'Study plan', qKm: 'សូមជួយរៀបចំផែនការសិក្សាសម្រាប់សប្តាហ៍នេះ', qEn: 'Help me make a study plan for this week' },
      { icon: GraduationCap, km: 'ចុះឈ្មោះវគ្គសិក្សា', en: 'Enroll in a course', qKm: 'តើខ្ញុំចុះឈ្មោះចូលរៀនវគ្គសិក្សាថ្មីដោយរបៀបណា?', qEn: 'How do I enroll in a new course?' },
      { icon: Compass, km: 'ស្វែងរកវគ្គ', en: 'Find courses', qKm: 'តើវគ្គសិក្សាណាខ្លះសមស្របនឹងជំនាញរបស់ខ្ញុំ?', qEn: 'Which courses suit my major?' },
  ] },
  { km: 'ការងារ និងលទ្ធផល', en: 'Work and results', topics: [
      { icon: CalendarDays, km: 'កាលវិភាគ', en: 'Class schedule', qKm: 'តើខ្ញុំមើលកាលវិភាគ និងថ្ងៃផុតកំណត់កិច្ចការនៅឯណា?', qEn: 'Where do I see my class schedule and deadlines?' },
      { icon: FileText, km: 'ដាក់កិច្ចការ', en: 'Submit an assignment', qKm: 'តើខ្ញុំដាក់កិច្ចការ (Assignment) ដោយរបៀបណា?', qEn: 'How do I submit an assignment?' },
      { icon: ClipboardCheck, km: 'ធ្វើ Quiz', en: 'Take a quiz', qKm: 'តើខ្ញុំធ្វើ Quiz និងមើលពិន្ទុដោយរបៀបណា?', qEn: 'How do I take a quiz and see my score?' },
      { icon: BarChart3, km: 'វឌ្ឍនភាពសិក្សា', en: 'My progress', qKm: 'តើខ្ញុំមើលវឌ្ឍនភាព និងម៉ោងសិក្សារបស់ខ្ញុំនៅឯណា?', qEn: 'Where can I see my progress and study time?' },
      { icon: Award, km: 'វិញ្ញាបនបត្រ', en: 'Certificates', qKm: 'តើខ្ញុំទទួល និងទាញយកវិញ្ញាបនបត្រដោយរបៀបណា?', qEn: 'How do I get and download my certificate?' },
      { icon: MessageSquare, km: 'សួរគ្រូ', en: 'Ask my teacher', qKm: 'តើខ្ញុំសួរសំណួរទៅគ្រូ ឬពិភាក្សាជាមួយមិត្តរួមថ្នាក់ដោយរបៀបណា?', qEn: 'How do I ask my teacher or discuss with classmates?' },
  ] },
  { km: 'គណនី', en: 'Account', topics: [
      { icon: KeyRound, km: 'ពាក្យសម្ងាត់', en: 'Password & login', qKm: 'តើខ្ញុំប្តូរពាក្យសម្ងាត់ ឬចូលគណនីដោយរបៀបណា?', qEn: 'How do I change my password or log in?' },
      { icon: IdCard, km: 'កាតនិស្សិត', en: 'Student ID card', qKm: 'តើខ្ញុំមើល និងបោះពុម្ពកាតនិស្សិតឌីជីថលនៅឯណា?', qEn: 'Where can I view and print my digital student ID?' },
      { icon: CreditCard, km: 'ថ្លៃសិក្សា', en: 'Tuition payment', qKm: 'តើខ្ញុំបង់ថ្លៃសិក្សា និងមើលវិក្កយបត្រនៅឯណា?', qEn: 'How do I pay tuition and see my invoices?' },
      { icon: Settings, km: 'ការកំណត់', en: 'Account settings', qKm: 'តើខ្ញុំកែព័ត៌មានផ្ទាល់ខ្លួន និងការកំណត់គណនីនៅឯណា?', qEn: 'Where do I edit my profile and account settings?' },
      { icon: Languages, km: 'ប្តូរភាសា', en: 'Change language', qKm: 'តើខ្ញុំប្តូរភាសាខ្មែរ និងអង់គ្លេសនៅឯណា?', qEn: 'How do I switch between Khmer and English?' },
  ] },
]

const open = (prompt?: string) => {
  if (chat.userId !== user.value?.id) Object.assign(chat, { userId: user.value?.id ?? null, messages: [] })
  isOpen.value = true
  scrollToBottom()
  if (prompt) send(prompt)
}
const close = () => {
  isOpen.value = false
  stopListening()
}
useDialog(isOpen, panel, close)

const onOpenEvent = (e: Event) => open((e as CustomEvent<{ prompt?: string }>).detail?.prompt)
onMounted(() => window.addEventListener('open-ai-support', onOpenEvent))
onUnmounted(() => {
  window.removeEventListener('open-ai-support', onOpenEvent)
  stopListening()
})

const scrollToBottom = async () => {
  await nextTick()
  if (messages.value.length) listRef.value?.scrollTo({ top: listRef.value.scrollHeight })
}

// Escape first, then light Markdown. Code blocks are put aside so nothing inside them is changed.
const format = (text: string) => {
  const blocks: string[] = []
  return (text || '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/```[\w+#-]*\n?([\s\S]*?)```\n*/g, (_, code) => {
      blocks.push(`<pre class="my-2 overflow-x-auto rounded-lg bg-slate-900 p-3 text-[13px] leading-relaxed text-slate-100 dark:bg-black/40"><code>${code.trimEnd()}</code></pre>`)
      return `\u0002${blocks.length - 1}\u0002`
    })
    .replace(/`([^`\n]+)`/g, '<code class="rounded bg-slate-200/70 px-1 py-0.5 text-[0.92em] dark:bg-white/10">$1</code>')
    .replace(/\$([^$\s](?:[^$\n]*[^$\s])?)\$(?!\d)/g, '<i>$1</i>')
    .replace(/\*\*(.*?)\*\*/g, '<strong class="font-semibold">$1</strong>')
    // "### Title" lines become small headings, "* item" / "- item" lines become bullets.
    // (\u0001 marks a block line so the newline after it is not turned into <br/>.)
    .replace(/^#{1,4}\s+(.+)$/gm, '<strong class="mt-1.5 block font-semibold">$1</strong>\u0001')
    .replace(/^[ \t]*[*-]\s+(.+)$/gm, '<span class="flex gap-2.5 pl-1"><span class="mt-[0.7em] size-1 shrink-0 rounded-full bg-current opacity-60"></span><span class="min-w-0">$1</span></span>\u0001')
    .replace(/\u0001\n/g, '')
    .replace(/\u0001/g, '')
    .replace(/\n/g, '<br/>')
    .replace(/\u0002(\d+)\u0002/g, (_, i) => blocks[Number(i)])
}

class ApiError extends Error {
  constructor(public status: number) { super(String(status)) }
}
const failure = (e: unknown) => {
  const status = e instanceof ApiError ? e.status : 0
  if (!navigator.onLine) return t('គ្មានអ៊ីនធឺណិត។ សូមភ្ជាប់ឡើងវិញ រួចសាកម្តងទៀត។', 'You are offline. Reconnect and try again.')
  if (status === 401 || status === 419) return t('អ្នកត្រូវចូលគណនីម្តងទៀត។ សូមផ្ទុកទំព័រឡើងវិញ។', 'You have been signed out. Reload the page and sign in.')
  if (status === 429) return t('អ្នកសួរញឹកញាប់ពេក។ សូមរង់ចាំមួយនាទី។', 'Too many questions at once. Please wait a minute.')
  return t('AI មិនអាចឆ្លើយបានទេនៅពេលនេះ។', 'The AI could not answer just now.')
}

const send = async (text?: string) => {
  const message = (text ?? input.value).trim()
  if (!message || isSending.value) return
  const list = chat.messages
  // What was said before, so that follow-up questions make sense.
  const history = list.filter(m => !m.retry).slice(-6).map(m => ({ role: m.role, body: m.text.slice(0, 1500) }))
  list.push({ role: 'user', text: message })
  if (text === undefined) input.value = ''
  isSending.value = true
  const slow = setTimeout(() => { isSlow.value = true; scrollToBottom() }, 3000)
  scrollToBottom()

  try {
    const lang = km.value ? 'km' : 'en'
    // 1. The SPILMS agent answers questions about the student's own data and the portal at once.
    const agent = await postJson('/student/api/ai-agent/ask', { message, lang })
    if (agent?.handled && agent.reply) {
      list.push({ role: 'assistant', text: agent.reply, actions: agent.actions || [], suggestions: agent.suggestions || [] })
      return
    }
    // 2. Anything else (explaining a topic, open questions) goes to the AI tutor.
    const data = await postJson('/student/api/ai-tutor/chat', { message, history, ...(agent?.context || {}) })
    if (!data?.reply) throw new ApiError(503)
    list.push({ role: 'assistant', text: data.reply })
  } catch (e) {
    list.push({ role: 'assistant', text: failure(e), retry: message })
  } finally {
    clearTimeout(slow)
    isSending.value = false
    isSlow.value = false
    scrollToBottom()
    if (isOpen.value) nextTick(() => inputRef.value?.focus())
  }
}
const retry = (index: number) => {
  const message = chat.messages[index]?.retry
  if (!message || isSending.value) return
  chat.messages.splice(index - 1, 2)
  send(message)
}
const startOver = () => {
  chat.messages = []
  nextTick(() => inputRef.value?.focus())
}

async function postJson(url: string, body: Record<string, unknown>) {
  const res = await fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
      ...xsrf(),
    },
    body: JSON.stringify(body),
    signal: AbortSignal.timeout(70_000),
  })
  if (!res.ok) throw new ApiError(res.status)
  return res.json()
}
function xsrf(): Record<string, string> {
  const token = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1]
  return token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}
}

// Agent buttons open a portal page; the window closes so the page is visible.
const openAction = (href: string) => {
  close()
  router.visit(href)
}

// Voice input (Chrome / Edge). The button is hidden where the browser has no speech recognition.
const SpeechRecognitionImpl: any = typeof window !== 'undefined'
  ? ((window as any).SpeechRecognition || (window as any).webkitSpeechRecognition)
  : null
const canListen = !!SpeechRecognitionImpl
const isListening = ref(false)
const voiceError = ref('')
let recognition: any = null
function stopListening() {
  try { recognition?.stop() } catch {}
  isListening.value = false
}
const toggleListening = () => {
  if (isListening.value) return stopListening()
  voiceError.value = ''
  recognition = new SpeechRecognitionImpl()
  recognition.lang = km.value ? 'km-KH' : 'en-US'
  recognition.interimResults = false
  recognition.onresult = (e: any) => {
    const said = e.results?.[0]?.[0]?.transcript || ''
    input.value = (input.value ? input.value + ' ' : '') + said
  }
  recognition.onend = () => { isListening.value = false }
  recognition.onerror = (e: any) => {
    isListening.value = false
    if (e.error === 'not-allowed') voiceError.value = t('សូមអនុញ្ញាតឲ្យប្រើមីក្រូហ្វូនក្នុង browser។', 'Allow the microphone in your browser to speak.')
    else if (e.error !== 'aborted') voiceError.value = t('ស្តាប់មិនបានច្បាស់។ សូមសាកម្តងទៀត ឬវាយអក្សរ។', 'Could not hear that. Try again or type.')
  }
  isListening.value = true
  recognition.start()
}
const iconButton = 'grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/[0.08]'
</script>

<template>
  <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-150" leave-to-class="opacity-0">
    <div v-if="isOpen" class="fixed inset-0 z-[80] flex items-end justify-center bg-slate-950/60 sm:items-center sm:p-4" @click.self="close">
      <div
        ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="ai-support-title"
        class="flex h-[92dvh] w-full flex-col overflow-hidden rounded-t-2xl border border-slate-200 bg-white shadow-2xl outline-none sm:h-[min(680px,90dvh)] sm:max-w-3xl sm:rounded-2xl dark:border-white/[0.12] dark:bg-student-panel"
      >
        <header class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 pl-5 pr-3 sm:pl-7 dark:border-white/[0.08]">
          <img :src="'/images/ai-robot-avatar.png'" alt="" class="size-9 shrink-0 rounded-full object-contain" />
          <h2 id="ai-support-title" class="min-w-0 flex-1 truncate text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('ជំនួយ AI', 'AI Support') }}</h2>
          <button v-if="messages.length" type="button" :disabled="isSending" :class="[iconButton, 'disabled:opacity-40']" :title="t('សន្ទនាថ្មី', 'New chat')" :aria-label="t('សន្ទនាថ្មី', 'New chat')" @click="startOver"><SquarePen class="size-5" /></button>
          <button type="button" :class="iconButton" :aria-label="t('បិទ', 'Close')" @click="close"><X class="size-5" /></button>
        </header>

        <div ref="listRef" class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-6 sm:px-7" aria-live="polite">
          <template v-if="!messages.length">
            <p class="text-2xl font-light leading-relaxed text-slate-900 dark:text-white">{{ [t('សួស្តី', 'Hello'), name].filter(Boolean).join(' ') }}</p>
            <p class="mt-1 max-w-xl text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">
              {{ t('សួរអំពីវគ្គ ថ្ងៃផុតកំណត់ ពិន្ទុ ឬមេរៀនរបស់អ្នក។ ចម្លើយយកពីទិន្នន័យពិតក្នុងគណនីអ្នក។', 'Ask about your courses, deadlines, scores or lessons. Answers use the real data in your account.') }}
            </p>
            <div class="mt-6 grid gap-x-6 gap-y-6 sm:grid-cols-3">
              <section v-for="group in groups" :key="group.en">
                <h3 class="border-b border-slate-200 pb-2 text-[13px] font-medium leading-relaxed text-slate-500 dark:border-white/[0.08] dark:text-slate-400">{{ km ? group.km : group.en }}</h3>
                <button
                  v-for="topic in group.topics" :key="topic.en" type="button" data-topic
                  class="-mx-2 mt-1 flex min-h-11 w-[calc(100%+1rem)] cursor-pointer items-center gap-3 rounded-lg px-2 text-left text-[15px] leading-relaxed text-slate-800 transition-colors hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-white/[0.06]"
                  @click="send(km ? topic.qKm : topic.qEn)"
                >
                  <component :is="topic.icon" class="size-[18px] shrink-0 text-violet-600 dark:text-violet-300" :stroke-width="1.8" aria-hidden="true" />{{ km ? topic.km : topic.en }}
                </button>
              </section>
            </div>
          </template>

          <div v-else class="space-y-5">
            <div v-for="(m, i) in messages" :key="i" :data-role="m.role" class="flex items-start gap-3" :class="{ 'justify-end': m.role === 'user' }">
              <img v-if="m.role === 'assistant'" :src="'/images/ai-robot-avatar.png'" alt="" class="size-8 shrink-0 rounded-full object-contain" />
              <div class="flex min-w-0 max-w-[88%] flex-col gap-2.5 sm:max-w-[80%]">
                <div
                  class="select-text break-words rounded-2xl px-4 py-3 text-[15px] leading-relaxed"
                  :class="m.role === 'user' ? 'rounded-tr-sm bg-violet-600 text-white' : 'rounded-tl-sm bg-slate-100 text-slate-900 dark:bg-white/[0.06] dark:text-slate-100'"
                  v-html="format(m.text)"
                ></div>
                <button v-if="m.retry" type="button" :disabled="isSending" class="inline-flex h-10 cursor-pointer items-center gap-2 self-start rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-800 hover:bg-slate-100 dark:border-white/20 dark:text-slate-100 dark:hover:bg-white/[0.06]" @click="retry(i)"><RotateCcw class="size-4" />{{ t('សាកម្តងទៀត', 'Try again') }}</button>
                <div v-if="m.actions?.length" class="flex flex-wrap gap-2">
                  <button v-for="a in m.actions" :key="a.href + a.label" type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-4 py-1.5 text-left text-sm font-medium text-slate-900 transition-colors hover:bg-slate-100 dark:border-white/20 dark:text-white dark:hover:bg-white/[0.06]" @click="openAction(a.href)">{{ a.label }}<ArrowRight class="size-4 shrink-0" aria-hidden="true" /></button>
                </div>
                <div v-if="m.suggestions?.length && i === messages.length - 1 && !isSending" class="flex flex-col items-start">
                  <button v-for="q in m.suggestions" :key="q" type="button" class="min-h-9 cursor-pointer py-1 text-left text-sm leading-relaxed text-violet-700 underline-offset-4 hover:underline dark:text-violet-300" @click="send(q)">{{ q }}</button>
                </div>
              </div>
            </div>

            <div v-if="isSending" class="flex items-center gap-3" role="status">
              <img :src="'/images/ai-robot-avatar.png'" alt="" class="size-8 shrink-0 rounded-full object-contain" />
              <span class="flex items-center gap-3 rounded-2xl rounded-tl-sm bg-slate-100 px-4 py-3 text-sm leading-relaxed text-slate-600 dark:bg-white/[0.06] dark:text-slate-300">
                <span class="nav-motion size-4 shrink-0 animate-spin rounded-full border-2 border-current border-t-transparent" aria-hidden="true"></span>
                {{ isSlow ? t('AI កំពុងសរសេរចម្លើយ អាចចំណាយ ១៥ វិនាទី', 'The AI is writing, this can take 15 seconds') : t('កំពុងពិនិត្យ...', 'Checking...') }}
              </span>
            </div>
          </div>
        </div>

        <footer class="shrink-0 border-t border-slate-200 px-5 pb-3 pt-3 sm:px-7 dark:border-white/[0.08]">
          <form class="flex h-12 items-center gap-1 rounded-xl border border-slate-300 bg-white pl-4 pr-1 transition-colors focus-within:border-violet-600 dark:border-white/20 dark:bg-student-canvas dark:focus-within:border-violet-400" @submit.prevent="send()">
            <input ref="inputRef" v-model="input" data-autofocus type="text" maxlength="1000" enterkeyhint="send" autocomplete="off" :aria-label="t('សំណួររបស់អ្នក', 'Your question')" :placeholder="t('សរសេរសំណួររបស់អ្នក...', 'Write your question...')" class="min-w-0 flex-1 bg-transparent text-[15px] text-slate-900 placeholder-slate-500 outline-none dark:text-white dark:placeholder-slate-400" />
            <button v-if="canListen" type="button" :aria-pressed="isListening" class="grid size-10 cursor-pointer place-items-center rounded-lg transition-colors" :class="isListening ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10'" :title="t('និយាយជាសំឡេង', 'Voice input')" :aria-label="t('និយាយជាសំឡេង', 'Voice input')" @click="toggleListening"><Mic class="size-[18px]" /></button>
            <button type="submit" :disabled="!input.trim() || isSending" class="grid size-10 cursor-pointer place-items-center rounded-lg bg-violet-600 text-white transition-colors hover:bg-violet-700 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500 dark:disabled:bg-white/10 dark:disabled:text-slate-400" :aria-label="t('ផ្ញើ', 'Send')"><Send class="size-[18px]" /></button>
          </form>
          <p class="mt-2 text-[13px] leading-relaxed" :class="voiceError ? 'text-rose-700 dark:text-rose-300' : 'text-slate-500 dark:text-slate-400'">{{ voiceError || (isListening ? t('កំពុងស្តាប់... សូមនិយាយ', 'Listening... speak now') : t('AI អាចឆ្លើយខុសបាន។ សូមពិនិត្យព័ត៌មានសំខាន់ម្តងទៀត។', 'The AI can be wrong. Check important information.')) }}</p>
        </footer>
      </div>
    </div>
  </Transition>
</template>
