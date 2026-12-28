<script setup lang="ts">
// AI Assistant (STU-014): a question, the passages of the student's own lessons that fit it, an answer that names them.
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowUp, History, LoaderCircle, Plus, RotateCcw, Search, Trash2, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import AnswerView from '@/Components/Student/Ai/AnswerView.vue'
import { request } from '@/lab/api'
import { bad } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when } from '@/Components/Student/Lab/work'
import type { Conversation, CourseOption, Message, Quota } from '@/Components/Student/Ai/chat'

const props = defineProps<{ courses: CourseOption[]; conversations: Conversation[]; open: Conversation | null; quota: Quota }>()
const list = ref([...props.conversations])
const open = ref<Conversation | null>(props.open)
const messages = ref<Message[]>(props.open?.messages ?? [])
const quota = ref(props.quota)
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)

// ── What the question is about ──
const asked = props.courses.find(row => row.id === Number(address.get('course'))) ?? props.courses.find(row => row.lessons.some(lesson => lesson.id === Number(address.get('lesson'))))
const courseId = ref<number | ''>(asked?.id ?? props.courses.find(row => row.id === props.open?.course_id)?.id ?? '')
const course = computed(() => props.courses.find(row => row.id === courseId.value) ?? null)
const lessonId = ref<number | ''>(asked?.lessons.find(row => row.id === Number(address.get('lesson')))?.id ?? '')
watch(courseId, () => { if (!course.value?.lessons.some(row => row.id === lessonId.value)) lessonId.value = '' })
const lang = ref<'km' | 'en'>(isKm() ? 'km' : 'en')
watch(isKm, km => { lang.value = km ? 'km' : 'en' })

const ACTIONS = computed(() => [
  { key: 'explain_lesson', image: 'lesson', name: t('ពន្យល់មេរៀននេះ', 'Explain this lesson') },
  { key: 'summarize_topic', image: 'document', name: t('សង្ខេបមេរៀន', 'Summarise the lesson') },
  { key: 'give_example', image: 'hint', name: t('លើកឧទាហរណ៍', 'Give me an example') },
  { key: 'generate_quiz', image: 'quiz', name: t('សំណួរអនុវត្ត ៣', '3 practice questions') },
])
// Answered by the E-LMS from the student's own records.
const OWN = computed(() => [t('តើខ្ញុំមានកិច្ចការអ្វីខ្លះខាងមុខ?', 'What deadlines do I have?'), t('ពិន្ទុរបស់ខ្ញុំ', 'My quiz scores'), t('តើខ្ញុំគួររៀនអ្វីបន្ទាប់?', 'What should I study next?')])
const askOwn = (question: string) => { words.value = question; void ask() }
// The lesson to go on with: the first unfinished one of the chosen course, or of any course.
const nextUp = computed(() => {
  const from = (course.value ? [course.value] : props.courses).find(row => row.lessons.some(lesson => !lesson.done)) ?? course.value ?? props.courses[0]
  const lesson = from?.lessons.find(row => (lessonId.value ? row.id === lessonId.value : !row.done)) ?? from?.lessons[0]
  return from && lesson ? { course: from, lesson } : null
})

// ── Asking ──
const words = ref((address.get('prompt') ?? '').slice(0, 1000))
const waiting = ref('')
const problem = ref<{ text: string; again?: () => void } | null>(null)
const box = useTemplateRef<HTMLTextAreaElement>('box')
const stream = useTemplateRef<HTMLElement>('stream')
const grow = () => { const el = box.value; if (el) { el.style.height = 'auto'; el.style.height = `${Math.min(el.scrollHeight, 180)}px` } }
watch(words, () => nextTick(grow))
const down = async (to: 'end' | 'answer' = 'end') => {
  await nextTick()
  const el = stream.value
  if (!el) return
  const last = el.querySelector<HTMLElement>('[data-turn]:last-of-type')
  el.scrollTop = to === 'answer' && last ? last.offsetTop - 20 : el.scrollHeight
}
const remember = (id: number | null) => {
  const url = new URL(window.location.href)
  for (const key of ['prompt', 'course', 'lesson']) url.searchParams.delete(key)
  id ? url.searchParams.set('conversation', String(id)) : url.searchParams.delete('conversation')
  window.history.replaceState(window.history.state, '', url)
}

const ask = async (action?: typeof ACTIONS.value[number]) => {
  const question = words.value.trim()
  if (waiting.value || (!action && question.length < 2)) return
  if (action && nextUp.value) { courseId.value = nextUp.value.course.id; await nextTick(); lessonId.value = nextUp.value.lesson.id }
  problem.value = null
  waiting.value = action ? `${action.name}: ${say(nextUp.value?.lesson)}` : question
  if (!action) words.value = ''
  void down()
  try {
    const talk = open.value ?? (await request<{ conversation: Conversation }>('/student/ai/conversations', 'POST', { course_id: courseId.value || null })).conversation
    open.value = talk
    const answer = await request<{ conversation: Conversation; user_message: Message; assistant_message: Message; quota: Quota }>(`/student/ai/conversations/${talk.id}/messages`, 'POST',
      { ...(action ? { quick_action: action.key } : { message: question }), course_id: courseId.value || null, lesson_id: lessonId.value || null, lang: lang.value })
    waiting.value = ''
    quota.value = answer.quota
    if (open.value?.id === talk.id) { open.value = answer.conversation; messages.value.push(answer.user_message, answer.assistant_message); remember(talk.id); void down('answer') }
    list.value = [answer.conversation, ...list.value.filter(row => row.id !== talk.id)]
    router.flushAll()
  } catch (error) {
    waiting.value = ''
    if (!action && !words.value) words.value = question
    problem.value = { text: (error as Error).message, again: () => void ask(action) }
    void down()
  }
}
const onKey = (event: KeyboardEvent) => {
  // While a Khmer or other input method composes a letter, Enter belongs to it.
  if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return
  event.preventDefault()
  void ask()
}

// ── History ──
const drawer = useTemplateRef<HTMLDialogElement>('drawer')
const fresh = () => {
  open.value = null
  messages.value = []
  problem.value = null
  remember(null)
  drawer.value?.close()
  void nextTick(() => box.value?.focus())
}
const loading = ref<number | null>(null)
const show = async (row: Conversation) => {
  if (waiting.value) return
  drawer.value?.close()
  if (open.value?.id === row.id) return
  loading.value = row.id
  problem.value = null
  try {
    const { conversation } = await request<{ conversation: Conversation }>(`/student/ai/conversations/${row.id}`)
    if (loading.value !== row.id) return
    open.value = conversation
    messages.value = conversation.messages ?? []
    courseId.value = props.courses.find(item => item.id === conversation.course_id)?.id ?? ''
    remember(row.id)
    void down()
  } catch (error) { problem.value = { text: (error as Error).message, again: () => void show(row) } } finally { if (loading.value === row.id) loading.value = null }
}
const remove = async (row: Conversation) => {
  if (!confirm(t('លុបការសន្ទនានេះចោល?', 'Delete this conversation?'))) return
  try {
    await request(`/student/ai/conversations/${row.id}`, 'DELETE')
    list.value = list.value.filter(item => item.id !== row.id)
    if (open.value?.id === row.id) fresh()
    router.flushAll()
  } catch (error) { problem.value = { text: (error as Error).message } }
}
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
const day = (row: Conversation) => when(row.last_message_at, false)

onMounted(() => { grow(); if (messages.value.length) void down() })
const pick = 'h-10 min-w-0 cursor-pointer rounded-xl border border-(--d-line) bg-(--d-panel) px-3 text-sm outline-none hover:border-(--d-line-strong) focus:border-(--d-accent) dark:[color-scheme:dark]'
</script>

<template>
  <StudentLayout :title="t('ជំនួយការ AI', 'AI Assistant')">
    <div class="mx-auto -mb-20 flex h-[calc(100dvh-112px)] min-h-[520px] w-full max-w-[1440px] min-w-0 gap-5 text-(color:--d-ink) notranslate" translate="no" data-chat>
      <aside class="hidden w-[270px] shrink-0 flex-col rounded-[18px] border border-(--d-line) bg-(--d-panel) lg:flex" :aria-label="t('ប្រវត្តិសន្ទនា', 'Chat history')" data-history>
        <div class="space-y-2.5 p-3.5"><button type="button" class="dash-solid h-11 w-full cursor-pointer text-sm" data-new @click="fresh"><Plus class="size-4" aria-hidden="true" />{{ t('សន្ទនាថ្មី', 'New chat') }}</button><label class="relative block"><span class="sr-only">{{ t('ស្វែងរកការសន្ទនា', 'Search chats') }}</span><Search class="pointer-events-none absolute left-3 top-3 size-4 text-(color:--d-muted)" aria-hidden="true" /><input v-model="find" type="search" :placeholder="t('ស្វែងរកការសន្ទនា', 'Search chats')" class="h-10 w-full rounded-xl border border-(--d-line) bg-transparent pl-9 pr-3 text-sm outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent)" data-find /></label></div>
        <ul class="min-h-0 flex-1 overflow-y-auto px-2 pb-3" data-talks><li v-for="row in list" :key="row.id" class="talk group" :class="open?.id === row.id && 'is-on'"><button type="button" class="min-w-0 flex-1 cursor-pointer py-2.5 pl-3 text-left" :aria-current="open?.id === row.id ? 'true' : undefined" :data-talk="row.id" @click="show(row)"><span class="block truncate text-[14.5px] leading-relaxed">{{ row.title }}</span><span class="block text-[12.5px] leading-snug text-(color:--d-muted)">{{ day(row) }}</span></button><LoaderCircle v-if="loading === row.id" class="mr-3 size-4 shrink-0 animate-spin text-(color:--d-muted)" aria-hidden="true" /><button v-else type="button" class="mr-1.5 grid size-8 shrink-0 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) opacity-0 hover:text-(color:--d-ink) focus-visible:opacity-100 group-hover:opacity-100" :aria-label="t('លុបការសន្ទនា', 'Delete chat')" data-remove @click="remove(row)"><Trash2 class="size-4" aria-hidden="true" /></button></li><li v-if="!list.length && !finding" class="px-3 py-6 text-sm leading-relaxed text-(color:--d-muted)">{{ find ? t('រកមិនឃើញ', 'Nothing found') : t('ការសន្ទនារបស់អ្នកនឹងរក្សាទុកនៅទីនេះ', 'Your chats are kept here') }}</li></ul>
      </aside>

      <section class="flex min-w-0 flex-1 flex-col overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel)">
        <header class="flex flex-wrap items-center gap-2.5 border-b border-(--d-line) px-4 py-3 sm:px-5">
          <button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl border border-(--d-line) lg:hidden" :aria-label="t('ប្រវត្តិសន្ទនា', 'Chat history')" data-drawer @click="drawer?.showModal()"><History class="size-[18px]" aria-hidden="true" /></button>
          <template v-if="courses.length">
            <label class="min-w-0 flex-1 sm:flex-none"><span class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</span><select v-model="courseId" :class="[pick, 'w-full sm:w-64']" data-course><option value="">{{ t('គ្រប់វគ្គរបស់ខ្ញុំ', 'All my courses') }}</option><option v-for="row in courses" :key="row.id" :value="row.id">{{ say(row) }}</option></select></label>
            <label v-if="course" class="min-w-0 max-sm:order-last max-sm:w-full"><span class="sr-only">{{ t('មេរៀន', 'Lesson') }}</span><select v-model="lessonId" :class="[pick, 'w-full sm:w-60']" data-lesson><option value="">{{ t('គ្រប់មេរៀន', 'All lessons') }}</option><option v-for="row in course.lessons" :key="row.id" :value="row.id">{{ say(row) }}</option></select></label>
          </template>
          <p v-else class="min-w-0 flex-1 text-sm leading-relaxed text-(color:--d-muted)">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សា។ AI នឹងឆ្លើយពីចំណេះដឹងទូទៅ។', 'You have no course yet. The AI answers from general knowledge.') }}</p>
          <div class="ml-auto flex shrink-0 rounded-xl border border-(--d-line) p-0.5 text-sm" role="group" :aria-label="t('ភាសានៃចម្លើយ', 'Language of the answers')"><button v-for="row in ([['km', 'ខ្មែរ'], ['en', 'English']] as const)" :key="row[0]" type="button" class="h-9 cursor-pointer rounded-[10px] px-3 transition-colors" :class="lang === row[0] ? 'bg-(--d-raised)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" :aria-pressed="lang === row[0]" :data-lang="row[0]" @click="lang = row[0]">{{ row[1] }}</button></div>
        </header>

        <div ref="stream" class="relative min-h-0 flex-1 overflow-y-auto overscroll-contain" data-stream>
          <div v-if="messages.length || waiting" class="mx-auto max-w-[820px] space-y-7 px-4 py-6 sm:px-6">
            <template v-for="message in messages" :key="message.id">
              <div v-if="message.role === 'user'" class="flex justify-end" data-turn><p class="question">{{ message.body }}</p></div>
              <AnswerView v-else :message="message" />
            </template>
            <div v-if="waiting" class="space-y-7" data-turn><div class="flex justify-end"><p class="question">{{ waiting }}</p></div><p role="status" class="flex items-center gap-3 text-[15px] leading-relaxed text-(color:--d-muted)" data-thinking><LoaderCircle class="size-5 animate-spin" aria-hidden="true" />{{ courses.length ? t('កំពុងស្វែងរកក្នុងមេរៀនរបស់អ្នក ហើយសរសេរចម្លើយ…', 'Searching your lessons and writing the answer…') : t('កំពុងសរសេរចម្លើយ…', 'Writing the answer…') }}</p></div>
          </div>
          <div v-else class="mx-auto flex min-h-full max-w-[720px] flex-col items-center justify-center px-4 py-8 text-center" data-start>
            <img :src="glyph('ai')" alt="" width="64" height="64" class="size-14 sm:size-16" />
            <h1 class="mt-4 text-[26px] font-light leading-[1.6] sm:text-[34px]">{{ t('SPILMS AI', 'SPILMS AI') }}</h1>
            <p class="mt-1 max-w-[52ch] text-[15px] leading-relaxed text-(color:--d-muted)">{{ courses.length ? t('ស្គាល់មេរៀន ពិន្ទុ និងថ្ងៃផុតកំណត់របស់អ្នក។ ចម្លើយបង្ហាញប្រភព។', 'Knows your lessons, scores and deadlines, and shows its sources.') : t('សួរអ្វីក៏បាន អំពីការសិក្សា', 'Ask anything about your studies') }}</p>
            <template v-if="nextUp">
              <p class="mt-8 max-w-full truncate text-sm text-(color:--d-muted)">{{ say(nextUp.lesson) }} · {{ say(nextUp.course) }}</p>
              <div class="mt-3 grid w-full gap-3 sm:grid-cols-2"><button v-for="row in ACTIONS" :key="row.key" type="button" class="edge-light nav-motion relative flex h-[60px] cursor-pointer items-center gap-3.5 rounded-2xl border border-(--d-line) bg-(--d-panel) px-4 text-left disabled:opacity-50" :disabled="quota.remaining < 1" :data-action="row.key" @click="ask(row)"><img :src="glyph(row.image)" alt="" width="28" height="28" class="size-7 shrink-0" /><span class="edge-title truncate text-[15px] leading-relaxed">{{ row.name }}</span></button></div>
            </template>
            <div class="mt-5 flex flex-wrap justify-center gap-2.5"><button v-for="question in OWN" :key="question" type="button" class="min-h-10 cursor-pointer rounded-full border border-(--d-line) px-4 py-1.5 text-sm leading-relaxed transition-colors hover:border-(--d-line-strong) hover:bg-(--d-raised)/50 disabled:opacity-50" :disabled="quota.remaining < 1" data-own @click="askOwn(question)">{{ question }}</button></div>
          </div>
        </div>

        <footer class="border-t border-(--d-line) px-4 pb-3 pt-3.5 sm:px-5">
          <div class="mx-auto max-w-[820px]">
            <div v-if="problem" role="alert" :class="['mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm leading-relaxed', bad]" data-problem><span class="min-w-0">{{ problem.text }}</span><button v-if="problem.again && quota.remaining" type="button" class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 underline underline-offset-4" @click="problem.again()"><RotateCcw class="size-3.5" aria-hidden="true" />{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></div>
            <form class="flex items-end gap-2 rounded-2xl border border-(--d-line-strong) py-1.5 pl-4 pr-1.5 focus-within:border-(--d-accent)" @submit.prevent="ask()">
              <textarea ref="box" v-model="words" rows="1" maxlength="1000" class="min-h-11 flex-1 resize-none bg-transparent py-2.5 text-[15.5px] leading-relaxed outline-none! placeholder:text-(color:--d-muted)" :placeholder="quota.remaining ? t('សួរអំពីមេរៀនរបស់អ្នក', 'Ask about your lessons') : t('អស់ចំនួនសម្រាប់ថ្ងៃនេះ ថ្ងៃស្អែកអាចសួរបន្ត', 'No questions left today. Come back tomorrow.')" :aria-label="t('សំណួររបស់អ្នក', 'Your question')" :disabled="!quota.remaining" data-words @keydown="onKey"></textarea>
              <button type="submit" class="dash-solid grid size-11 shrink-0 cursor-pointer place-items-center rounded-xl p-0! disabled:cursor-default disabled:opacity-40" :disabled="!!waiting || words.trim().length < 2 || !quota.remaining" :aria-label="t('ផ្ញើសំណួរ', 'Send question')" data-send><LoaderCircle v-if="waiting" class="size-5 animate-spin" aria-hidden="true" /><ArrowUp v-else class="size-5" aria-hidden="true" /></button>
            </form>
            <p class="mt-2 flex flex-wrap justify-between gap-x-6 text-[12.5px] leading-relaxed text-(color:--d-muted)"><span>{{ t('AI អាចខុស សូមផ្ទៀងផ្ទាត់ជាមួយមេរៀន', 'The AI can be wrong. Check it against the lesson.') }}</span><span class="tabular-nums" data-quota>{{ t(`នៅសល់ ${quota.remaining}/${quota.limit} សំណួរថ្ងៃនេះ`, `${quota.remaining} of ${quota.limit} questions left today`) }}</span></p>
          </div>
        </footer>
      </section>

      <dialog ref="drawer" class="m-0 h-dvh max-h-none w-[min(320px,88vw)] max-w-none border-r border-(--d-line) bg-(--d-panel) p-0 text-(color:--d-ink) backdrop:bg-black/50" :aria-label="t('ប្រវត្តិសន្ទនា', 'Chat history')" data-drawer-box @click="$event.target === drawer && drawer?.close()">
        <div class="flex h-full flex-col">
          <div class="flex items-center gap-2 p-3.5"><button type="button" class="dash-solid h-11 flex-1 cursor-pointer text-sm" @click="fresh"><Plus class="size-4" aria-hidden="true" />{{ t('សន្ទនាថ្មី', 'New chat') }}</button><button type="button" class="grid size-11 cursor-pointer place-items-center rounded-xl text-(color:--d-muted)" :aria-label="t('បិទ', 'Close')" @click="drawer?.close()"><X class="size-5" aria-hidden="true" /></button></div>
          <ul class="min-h-0 flex-1 overflow-y-auto px-2 pb-3"><li v-for="row in list" :key="row.id" class="talk" :class="open?.id === row.id && 'is-on'"><button type="button" class="min-w-0 flex-1 cursor-pointer py-2.5 pl-3 text-left" @click="show(row)"><span class="block truncate text-[15px] leading-relaxed">{{ row.title }}</span><span class="block text-[12.5px] leading-snug text-(color:--d-muted)">{{ day(row) }}</span></button><button type="button" class="mr-1 grid size-10 shrink-0 cursor-pointer place-items-center text-(color:--d-muted)" :aria-label="t('លុបការសន្ទនា', 'Delete chat')" @click="remove(row)"><Trash2 class="size-4" aria-hidden="true" /></button></li><li v-if="!list.length" class="px-3 py-6 text-sm leading-relaxed text-(color:--d-muted)">{{ t('ការសន្ទនារបស់អ្នកនឹងរក្សាទុកនៅទីនេះ', 'Your chats are kept here') }}</li></ul>
        </div>
      </dialog>
    </div>
  </StudentLayout>
</template>

<style scoped>
.talk { display: flex; align-items: center; border-radius: 12px; }
.talk:hover { background: color-mix(in srgb, var(--d-raised) 55%, transparent); }
.talk.is-on { background: var(--d-raised); }
.question { max-width: min(85%, 620px); border-radius: 18px 18px 5px 18px; background: var(--d-raised); padding: 10px 16px; font-size: 15.5px; line-height: 1.75; white-space: pre-wrap; overflow-wrap: anywhere; }
</style>
