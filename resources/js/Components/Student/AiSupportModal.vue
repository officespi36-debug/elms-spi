<script setup lang="ts">
// "AI Support" help window for the student portal (opened from the top bar menu).
// Open it from anywhere with: window.dispatchEvent(new CustomEvent('open-ai-support', { detail: { prompt? } }))
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import {
  Bot, X, Send, Mic, GraduationCap, PlayCircle, ClipboardCheck, FileText, Award, BarChart3,
  CalendarDays, MessageSquare, Lightbulb, Target, KeyRound, Languages, CreditCard, IdCard,
  Settings, Compass, Sparkles, ArrowRight,
} from 'lucide-vue-next'

const lang = computed(() => i18n.locale.value)
const km = computed(() => lang.value === 'km')

const isOpen = ref(false)
const input = ref('')
const isSending = ref(false)
const listRef = ref<HTMLElement | null>(null)
const inputRef = ref<HTMLInputElement | null>(null)
type ChatMessage = {
  role: 'user' | 'assistant'
  text: string
  // Agent answers: buttons that open the right page, and follow-up questions.
  actions?: { label: string; href: string }[]
  suggestions?: string[]
}
const messages = ref<ChatMessage[]>([])

const page = usePage<any>()
const firstName = computed(() => {
  const u = page.props?.auth?.user
  const name = String((km.value ? (u?.name_kh || u?.name) : (u?.name || u?.name_kh)) || '').trim()
  return name
})

// Help topics shown before the first message. Each one sends a ready-made question.
const topics = [
  { icon: Sparkles, km: 'សង្ខេបការសិក្សា', en: 'My summary', qKm: 'សង្ខេបការសិក្សារបស់ខ្ញុំ', qEn: 'Summarise my learning' },
  { icon: GraduationCap, km: 'ចុះឈ្មោះវគ្គសិក្សា', en: 'Enroll in a course', qKm: 'តើខ្ញុំចុះឈ្មោះចូលរៀនវគ្គសិក្សាថ្មីដោយរបៀបណា?', qEn: 'How do I enroll in a new course?' },
  { icon: PlayCircle, km: 'បន្តមេរៀន', en: 'Continue learning', qKm: 'តើខ្ញុំបន្តមេរៀនដែលបានរៀនពីមុនដោយរបៀបណា?', qEn: 'How do I continue the lesson I was studying?' },
  { icon: ClipboardCheck, km: 'ធ្វើ Quiz', en: 'Take a quiz', qKm: 'តើខ្ញុំធ្វើ Quiz និងមើលពិន្ទុដោយរបៀបណា?', qEn: 'How do I take a quiz and see my score?' },
  { icon: FileText, km: 'ដាក់កិច្ចការ', en: 'Submit an assignment', qKm: 'តើខ្ញុំដាក់កិច្ចការ (Assignment) ដោយរបៀបណា?', qEn: 'How do I submit an assignment?' },
  { icon: Award, km: 'វិញ្ញាបនបត្រ', en: 'Certificates', qKm: 'តើខ្ញុំទទួល និងទាញយកវិញ្ញាបនបត្រដោយរបៀបណា?', qEn: 'How do I get and download my certificate?' },
  { icon: BarChart3, km: 'វឌ្ឍនភាពសិក្សា', en: 'My progress', qKm: 'តើខ្ញុំមើលវឌ្ឍនភាព និងម៉ោងសិក្សារបស់ខ្ញុំនៅឯណា?', qEn: 'Where can I see my progress and study time?' },
  { icon: CalendarDays, km: 'កាលវិភាគ', en: 'Class schedule', qKm: 'តើខ្ញុំមើលកាលវិភាគ និងថ្ងៃផុតកំណត់កិច្ចការនៅឯណា?', qEn: 'Where do I see my class schedule and deadlines?' },
  { icon: MessageSquare, km: 'សួរគ្រូ', en: 'Ask my teacher', qKm: 'តើខ្ញុំសួរសំណួរទៅគ្រូ ឬពិភាក្សាជាមួយមិត្តរួមថ្នាក់ដោយរបៀបណា?', qEn: 'How do I ask my teacher or discuss with classmates?' },
  { icon: Lightbulb, km: 'ពន្យល់មេរៀន', en: 'Explain a topic', qKm: 'សូមជួយពន្យល់មេរៀនមួយឲ្យខ្ញុំងាយយល់', qEn: 'Please explain a lesson topic simply' },
  { icon: Target, km: 'ផែនការសិក្សា', en: 'Study plan', qKm: 'សូមជួយរៀបចំផែនការសិក្សាសម្រាប់សប្តាហ៍នេះ', qEn: 'Help me make a study plan for this week' },
  { icon: Compass, km: 'ស្វែងរកវគ្គ', en: 'Find courses', qKm: 'តើវគ្គសិក្សាណាខ្លះសមស្របនឹងជំនាញរបស់ខ្ញុំ?', qEn: 'Which courses suit my major?' },
  { icon: KeyRound, km: 'ពាក្យសម្ងាត់', en: 'Password & login', qKm: 'តើខ្ញុំប្តូរពាក្យសម្ងាត់ ឬចូលគណនីដោយរបៀបណា?', qEn: 'How do I change my password or log in?' },
  { icon: CreditCard, km: 'ថ្លៃសិក្សា', en: 'Tuition payment', qKm: 'តើខ្ញុំបង់ថ្លៃសិក្សា និងមើលវិក្កយបត្រនៅឯណា?', qEn: 'How do I pay tuition and see my invoices?' },
  { icon: IdCard, km: 'កាតនិស្សិត', en: 'Student ID card', qKm: 'តើខ្ញុំមើល និងបោះពុម្ពកាតនិស្សិតឌីជីថលនៅឯណា?', qEn: 'Where can I view and print my digital student ID?' },
  { icon: Languages, km: 'ប្តូរភាសា', en: 'Change language', qKm: 'តើខ្ញុំប្តូរភាសាខ្មែរ និងអង់គ្លេសនៅឯណា?', qEn: 'How do I switch between Khmer and English?' },
  { icon: Settings, km: 'ការកំណត់', en: 'Account settings', qKm: 'តើខ្ញុំកែព័ត៌មានផ្ទាល់ខ្លួន និងការកំណត់គណនីនៅឯណា?', qEn: 'Where do I edit my profile and account settings?' },
]

const open = (prompt?: string) => {
  isOpen.value = true
  nextTick(() => inputRef.value?.focus())
  if (prompt) send(prompt)
}
const close = () => {
  isOpen.value = false
  stopListening()
}

const onOpenEvent = (e: Event) => open((e as CustomEvent<{ prompt?: string }>).detail?.prompt)
const onKeydown = (e: KeyboardEvent) => { if (e.key === 'Escape' && isOpen.value) close() }

onMounted(() => {
  window.addEventListener('open-ai-support', onOpenEvent)
  window.addEventListener('keydown', onKeydown)
})
onUnmounted(() => {
  window.removeEventListener('open-ai-support', onOpenEvent)
  window.removeEventListener('keydown', onKeydown)
  stopListening()
})

const scrollToBottom = async () => {
  await nextTick()
  listRef.value?.scrollTo({ top: listRef.value.scrollHeight, behavior: 'smooth' })
}

// Escape first, then light Markdown: **bold**, `code`, line breaks.
const format = (text: string) => (text || '')
  .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
  .replace(/```([\s\S]*?)```/g, '<pre class="my-1.5 p-2.5 rounded-lg bg-slate-900 text-emerald-300 text-[11px] overflow-x-auto"><code>$1</code></pre>')
  .replace(/`([^`]+)`/g, '<code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-[11px]">$1</code>')
  .replace(/\*\*(.*?)\*\*/g, '<strong class="font-semibold">$1</strong>')
  // "### Title" lines become small headings, "* item" / "- item" lines become bullets.
  // (\u0001 marks a block line so the newline after it is not turned into <br/>.)
  .replace(/^#{1,4}\s+(.+)$/gm, '<strong class="block mt-1 text-[13.5px] font-bold">$1</strong>\u0001')
  .replace(/^[ \t]*[*-]\s+(.+)$/gm, '<span class="flex gap-2 pl-1"><span class="mt-[0.55em] w-1 h-1 rounded-full bg-current opacity-60 shrink-0"></span><span>$1</span></span>\u0001')
  .replace(/\u0001\n/g, '')
  .replace(/\u0001/g, '')
  .replace(/\n/g, '<br/>')

const send = async (text?: string) => {
  const message = (text ?? input.value).trim()
  if (!message || isSending.value) return
  messages.value.push({ role: 'user', text: message })
  input.value = ''
  isSending.value = true
  scrollToBottom()

  try {
    const body = JSON.stringify({ message, lang: km.value ? 'km' : 'en' })

    // 1. The SPILMS agent answers questions about the student's own data and the portal at once.
    const agent = await postJson('/student/api/ai-agent/ask', body).catch(() => null)
    if (agent?.handled && agent.reply) {
      messages.value.push({ role: 'assistant', text: agent.reply, actions: agent.actions || [], suggestions: agent.suggestions || [] })
      return
    }

    // 2. Anything else (explaining a topic, open questions) goes to the AI tutor.
    const data = await postJson('/student/api/ai-tutor/chat', body)
    if (!data?.reply) throw new Error('unavailable')
    messages.value.push({ role: 'assistant', text: data.reply })
  } catch {
    messages.value.push({
      role: 'assistant',
      text: km.value ? 'សេវា AI មិនអាចឆ្លើយតបបានទេនៅពេលនេះ។ សូមព្យាយាមម្តងទៀត។' : 'AI Support is not available right now. Please try again.',
    })
  } finally {
    isSending.value = false
    scrollToBottom()
    nextTick(() => inputRef.value?.focus())
  }
}

async function postJson(url: string, body: string) {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  }
  const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content
  if (csrf) headers['X-CSRF-TOKEN'] = csrf
  const xsrf = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)
  if (xsrf?.[1]) headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf[1])

  const res = await fetch(url, { method: 'POST', credentials: 'same-origin', headers, body })
  const data = await res.json().catch(() => ({}))
  if (!res.ok) throw new Error(data?.message || 'unavailable')
  return data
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
let recognition: any = null
function stopListening() {
  try { recognition?.stop() } catch {}
  isListening.value = false
}
const toggleListening = () => {
  if (!canListen) return
  if (isListening.value) return stopListening()
  recognition = new SpeechRecognitionImpl()
  recognition.lang = km.value ? 'km-KH' : 'en-US'
  recognition.interimResults = false
  recognition.onresult = (e: any) => {
    const said = e.results?.[0]?.[0]?.transcript || ''
    input.value = (input.value ? input.value + ' ' : '') + said
  }
  recognition.onend = () => { isListening.value = false }
  recognition.onerror = () => { isListening.value = false }
  isListening.value = true
  recognition.start()
}
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isOpen"
        class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center bg-slate-950/50 p-0 sm:p-4"
        @click.self="close"
      >
        <div
          role="dialog"
          aria-modal="true"
          :aria-label="km ? 'ជំនួយ AI' : 'AI Support'"
          class="ai-support-panel w-full sm:max-w-3xl h-[88vh] sm:h-[min(640px,88vh)] flex flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line shadow-2xl"
        >
          <!-- Header -->
          <div class="flex items-center justify-between gap-3 px-5 h-14 shrink-0 bg-[#0f1b3d] text-white">
            <div class="flex items-center gap-2.5 min-w-0">
              <Bot class="w-5 h-5 shrink-0" />
              <h2 class="text-sm font-bold truncate">{{ km ? 'ជំនួយ AI' : 'AI Support' }}</h2>
            </div>
            <button
              type="button"
              @click="close"
              class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors cursor-pointer"
              :aria-label="km ? 'បិទ' : 'Close'"
            >
              <X class="w-4 h-4" />
            </button>
          </div>

          <!-- Body -->
          <div ref="listRef" class="flex-1 overflow-y-auto px-4 sm:px-6 py-6">
            <!-- Welcome + help topics -->
            <div v-if="messages.length === 0" class="flex flex-col items-center text-center">
              <div class="w-12 h-12 rounded-full bg-[#0f1b3d] text-white flex items-center justify-center">
                <Bot class="w-6 h-6" />
              </div>
              <p class="mt-3 text-lg font-bold text-slate-900 dark:text-white">
                {{ km ? 'សួស្តី' : 'Hello' }}{{ firstName ? ' ' + firstName : '' }}!
              </p>
              <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ km ? 'តើខ្ញុំអាចជួយអ្វីអ្នកបានថ្ងៃនេះ?' : 'How can I help you today?' }}</p>
              <p class="mt-2 max-w-md text-xs text-slate-500 dark:text-slate-400">
                {{ km
                  ? 'ខ្ញុំអាចពិនិត្យវគ្គ ថ្ងៃផុតកំណត់ ពិន្ទុ និងវឌ្ឍនភាពរបស់អ្នក ហើយរៀបចំផែនការសិក្សាឲ្យបាន។'
                  : 'I can check your courses, deadlines, scores and progress, and plan your study for you.' }}
              </p>

              <div class="mt-5 flex flex-wrap justify-center gap-2 max-w-2xl">
                <button
                  v-for="t in topics"
                  :key="t.en"
                  type="button"
                  @click="send(km ? t.qKm : t.qEn)"
                  class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-white/[0.06] dark:hover:bg-white/[0.12] border border-slate-200 dark:border-white/10 text-[12px] font-semibold text-slate-700 dark:text-slate-200 transition-colors cursor-pointer active:scale-[0.97]"
                >
                  <component :is="t.icon" class="w-3.5 h-3.5 shrink-0 text-slate-600 dark:text-slate-300" />
                  {{ km ? t.km : t.en }}
                </button>
              </div>
            </div>

            <!-- Conversation -->
            <div v-else class="space-y-4">
              <div
                v-for="(m, i) in messages"
                :key="i"
                :class="['flex items-start gap-2.5', m.role === 'user' ? 'justify-end' : 'justify-start']"
              >
                <div v-if="m.role === 'assistant'" class="w-7 h-7 rounded-full bg-[#0f1b3d] text-white flex items-center justify-center shrink-0">
                  <Bot class="w-4 h-4" />
                </div>
                <div :class="['flex flex-col gap-2 max-w-[85%] sm:max-w-[75%]', m.role === 'user' ? 'items-end' : 'items-start']">
                  <div
                    :class="[
                      'px-3.5 py-2.5 text-[13px] leading-relaxed rounded-2xl select-text',
                      m.role === 'user'
                        ? 'bg-[#0f1b3d] text-white rounded-tr-sm'
                        : 'bg-slate-100 dark:bg-white/[0.06] text-slate-800 dark:text-slate-100 rounded-tl-sm',
                    ]"
                    v-html="format(m.text)"
                  ></div>

                  <!-- Agent: open the right page -->
                  <div v-if="m.actions?.length" class="flex flex-wrap gap-1.5">
                    <button
                      v-for="a in m.actions"
                      :key="a.href + a.label"
                      type="button"
                      @click="openAction(a.href)"
                      class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-[#0f1b3d] hover:bg-[#1a2b57] dark:bg-white/[0.1] dark:hover:bg-white/[0.16] text-white text-[12px] font-semibold transition-colors cursor-pointer active:scale-[0.97]"
                    >
                      {{ a.label }}
                      <ArrowRight class="w-3.5 h-3.5" />
                    </button>
                  </div>

                  <!-- Agent: follow-up questions (only under the latest answer) -->
                  <div v-if="m.suggestions?.length && i === messages.length - 1 && !isSending" class="flex flex-wrap gap-1.5">
                    <button
                      v-for="q in m.suggestions"
                      :key="q"
                      type="button"
                      @click="send(q)"
                      class="h-7 px-2.5 rounded-full border border-slate-200 dark:border-white/10 bg-white dark:bg-transparent hover:bg-slate-50 dark:hover:bg-white/[0.06] text-[11.5px] font-medium text-slate-600 dark:text-slate-300 transition-colors cursor-pointer"
                    >
                      {{ q }}
                    </button>
                  </div>
                </div>
              </div>

              <div v-if="isSending" class="flex items-start gap-2.5">
                <div class="w-7 h-7 rounded-full bg-[#0f1b3d] text-white flex items-center justify-center shrink-0">
                  <Bot class="w-4 h-4" />
                </div>
                <div class="px-3.5 py-3 rounded-2xl rounded-tl-sm bg-slate-100 dark:bg-white/[0.06] flex items-center gap-1.5">
                  <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce [animation-delay:-0.3s]"></span>
                  <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce [animation-delay:-0.15s]"></span>
                  <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce"></span>
                </div>
              </div>
            </div>
          </div>

          <!-- Input -->
          <div class="px-4 sm:px-6 pb-3 pt-2 shrink-0 border-t border-slate-100 dark:border-white/[0.06]">
            <form
              @submit.prevent="send()"
              class="flex items-center gap-2 h-12 pl-3 pr-1.5 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-student-canvas focus-within:border-[#0f1b3d] dark:focus-within:border-slate-400 transition-colors"
            >
              <Bot class="w-4.5 h-4.5 shrink-0 text-slate-500 dark:text-slate-400" />
              <input
                ref="inputRef"
                v-model="input"
                type="text"
                :placeholder="km ? 'សួរ AI អ្វីក៏បាន...' : 'Ask AI Support anything...'"
                class="flex-1 min-w-0 bg-transparent text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none"
              />
              <button
                v-if="canListen"
                type="button"
                @click="toggleListening"
                :class="['w-9 h-9 rounded-lg flex items-center justify-center transition-colors cursor-pointer', isListening ? 'bg-rose-500/10 text-rose-500' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-white/10']"
                :aria-label="km ? 'និយាយជាសំឡេង' : 'Voice input'"
              >
                <Mic class="w-4 h-4" />
              </button>
              <button
                type="submit"
                :disabled="!input.trim() || isSending"
                class="w-9 h-9 rounded-lg bg-[#0f1b3d] hover:bg-[#1a2b57] disabled:opacity-40 text-white flex items-center justify-center transition-colors cursor-pointer disabled:cursor-not-allowed"
                :aria-label="km ? 'ផ្ញើ' : 'Send'"
              >
                <Send class="w-4 h-4" />
              </button>
            </form>
            <p class="mt-1.5 text-[11px] text-slate-400 dark:text-slate-400">
              {{ km ? 'AI អាចឆ្លើយខុសបាន។ សូមពិនិត្យចម្លើយម្តងទៀត។' : 'AI Support can make mistakes. Double-check replies.' }}
            </p>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.ai-support-panel {
  animation: aiSupportIn 220ms cubic-bezier(0.16, 1, 0.3, 1) both;
}
@keyframes aiSupportIn {
  from { opacity: 0; transform: translateY(12px) scale(0.98); }
  to { opacity: 1; transform: none; }
}
@media (prefers-reduced-motion: reduce) {
  .ai-support-panel { animation: none; }
}
</style>
