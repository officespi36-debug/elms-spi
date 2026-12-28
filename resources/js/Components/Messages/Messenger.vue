<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowLeft, Flag, LoaderCircle, Search, SendHorizontal, Trash2 } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t, when } from '@/Components/Student/Lab/work'
import { toInputParts } from '@/composables/cambodiaTime'
import { request } from '@/lab/api'
import { REASONS, reasonName, reportState, type Desk, type Found, type Message, type Reason, type Report, type Talk } from './types'

// Messages of one person: conversations, people, classes and everything written so far.
// The student and the teacher use the same one; the server decides who belongs to which conversation.
const props = defineProps<{ desk: Desk; base: string; role: 'student' | 'teacher' }>()

type Tab = 'talks' | 'people' | 'classes' | 'history'
const desk = ref<Desk>(props.desk)
watch(() => props.desk, value => { desk.value = value })
const tab = ref<Tab>('talks')
const words = ref('')
const tabs = computed<{ key: Tab; name: string; image: string }[]>(() => [
  { key: 'talks', name: t('សារ', 'Messages'), image: 'message' },
  { key: 'people', name: props.role === 'student' ? t('គ្រូ', 'Teachers') : t('និស្សិត', 'Students'), image: 'people' },
  { key: 'classes', name: t('ថ្នាក់', 'Classes'), image: 'class' },
  { key: 'history', name: t('ប្រវត្តិ', 'History'), image: 'history' },
])
const unread = computed(() => desk.value.talks.reduce((sum, row) => sum + row.unread, 0))
const matches = (...texts: (string | null | undefined)[]) => { const w = words.value.trim().toLowerCase(); return !w || texts.some(text => text?.toLowerCase().includes(w)) }
const talks = computed(() => desk.value.talks.filter(row => matches(row.title.km, row.title.en, row.last?.text)))
const people = computed(() => desk.value.people.filter(row => matches(row.name.km, row.name.en, row.code, ...row.courses.flatMap(c => [c.km, c.en]))))
const classes = computed(() => desk.value.classes.filter(row => matches(row.title.km, row.title.en)))
const chooseTab = (key: Tab) => { tab.value = key; words.value = ''; if (key === 'history') search() }

// ---- One conversation
const talk = ref<Talk | null>(null)
const rows = ref<Message[]>([])
const more = ref(false)
const seen = ref(0)
const loading = ref(false)
const problem = ref('')
const marked = ref(0)
const box = ref<HTMLElement | null>(null)
const input = ref<HTMLTextAreaElement | null>(null)
interface Page { messages: Message[]; more: boolean; seen: number; removed: number[] }

const members = computed(() => (talk.value?.kind === 'class' ? desk.value.classes.find(row => row.id === talk.value!.with)?.members : undefined))
const about = computed(() => {
  if (!talk.value) return ''
  if (talk.value.kind === 'class') return members.value ? t(`សមាជិក ${members.value} នាក់`, `${members.value} members`) : t('ថ្នាក់', 'Class')
  return desk.value.people.find(row => row.id === talk.value!.with)?.courses.map(say).join(', ') ?? ''
})
const toEnd = async () => { await nextTick(); if (box.value) box.value.scrollTop = box.value.scrollHeight }
const atEnd = () => !box.value || box.value.scrollHeight - box.value.scrollTop - box.value.clientHeight < 120
const lastId = () => rows.value.reduce((max, row) => Math.max(max, row.id), 0)

let opening = 0
const openTalk = async (next: Talk, message = 0) => {
  opening++
  if (talk.value) drafts.set(talk.value.id, draft.value)
  talk.value = next
  rows.value = []
  more.value = false
  problem.value = ''
  marked.value = message
  draft.value = drafts.get(next.id) ?? ''
  window.history.replaceState(window.history.state, '', `${props.base}?c=${next.id}`)
  loading.value = true
  try {
    const page = await request<Page>(`${props.base}/${next.id}${message ? `?before=${message + 1}` : ''}`)
    if (talk.value?.id !== next.id) return
    rows.value = page.messages
    more.value = page.more
    seen.value = page.seen
    const listed = desk.value.talks.find(row => row.id === next.id)
    if (listed?.unread && !message) { listed.unread = 0; refreshBell() }
  } catch (e) {
    if (talk.value?.id === next.id) problem.value = (e as Error).message
  }
  loading.value = false
  await toEnd()
  if (message) poll()
  else if (window.matchMedia('(hover: hover)').matches) input.value?.focus()
}
const start = async (kind: Talk['kind'], id: number) => {
  const known = desk.value.talks.find(row => row.kind === kind && row.with === id)
  if (known) return openTalk(known)
  // The conversation on the screen closes first, so nothing written now can go to the wrong people.
  leave()
  const mine = ++opening
  loading.value = true
  try {
    const answer = await request<{ talk: Talk }>(`${props.base}/open`, 'POST', { kind, id })
    if (mine === opening) await openTalk(answer.talk)
  } catch (e) {
    if (mine === opening) { problem.value = (e as Error).message; loading.value = false }
  }
}
const older = async () => {
  if (!talk.value || loading.value) return
  const id = talk.value.id
  const height = box.value?.scrollHeight ?? 0
  loading.value = true
  try {
    const page = await request<Page>(`${props.base}/${id}?before=${rows.value[0].id}`)
    if (talk.value?.id === id) {
      rows.value = [...page.messages, ...rows.value]
      more.value = page.more
      await nextTick()
      if (box.value) box.value.scrollTop += box.value.scrollHeight - height
    }
  } catch (e) { problem.value = (e as Error).message }
  loading.value = false
}
const leave = () => {
  if (talk.value) drafts.set(talk.value.id, draft.value)
  talk.value = null
  problem.value = ''
  window.history.replaceState(window.history.state, '', props.base)
}
const refreshBell = () => router.reload({ only: [props.role === 'student' ? 'student_notifications' : 'teacher_inbox'], async: true, showProgress: false } as any)

// ---- New messages: asked for while the page is in front, less often when nothing happens.
let timer: ReturnType<typeof setTimeout> | undefined
let quiet = 0
let round = 0
let polling = false
const refreshDesk = async () => { try { desk.value = await request<Desk>(`${props.base}/desk`) } catch {} }
const poll = async () => {
  if (polling || document.hidden) return
  polling = true
  quiet++
  try {
    const now = talk.value
    if (now) {
      const page = await request<Page>(`${props.base}/${now.id}?after=${lastId()}`)
      if (talk.value?.id === now.id) {
        const fresh = page.messages.filter(row => !rows.value.some(old => old.id === row.id))
        const follow = atEnd()
        if (fresh.length) { rows.value = [...rows.value.filter(row => !row.waiting), ...fresh, ...rows.value.filter(row => row.waiting)]; quiet = 0 }
        seen.value = page.seen
        rows.value.forEach(row => { if (page.removed.includes(row.id)) row.text = null })
        if (fresh.length && follow && !marked.value) toEnd()
        if (fresh.length) round = 2
      }
    }
    if (!now || ++round % 3 === 0) await refreshDesk()
  } catch {}
  polling = false
}
const plan = () => { timer = setTimeout(async () => { await poll(); plan() }, quiet > 40 ? 45_000 : quiet > 12 ? 20_000 : 8_000) }
const wake = () => { if (!document.hidden) { quiet = 0; clearTimeout(timer); poll().then(() => { clearTimeout(timer); plan() }) } }

// ---- Writing
const drafts = new Map<number, string>()
const draft = ref('')
const LIMIT = 3000
const grow = () => nextTick(() => { if (input.value) { input.value.style.height = 'auto'; input.value.style.height = `${Math.min(input.value.scrollHeight, 160)}px` } })
watch(draft, grow)
let temporary = -1
const send = async () => {
  const body = draft.value.trim()
  const now = talk.value
  if (!body || !now || body.length > LIMIT) return
  const row: Message = { id: temporary--, me: true, by: { km: '', en: '' }, avatar: null, teacher: false, text: body, at: new Date().toISOString(), waiting: true }
  rows.value.push(row)
  draft.value = ''
  problem.value = ''
  marked.value = 0
  quiet = 0
  toEnd()
  try {
    const { message } = await request<{ message: Message }>(`${props.base}/${now.id}`, 'POST', { body })
    if (talk.value?.id === now.id) rows.value = [...rows.value.filter(old => old.id !== row.id && old.id !== message.id), message].sort((a, b) => (a.waiting ? 1 : 0) - (b.waiting ? 1 : 0) || (a.waiting ? 0 : a.id - b.id))
    refreshDesk()
  } catch (e) {
    if (talk.value?.id === now.id) {
      rows.value = rows.value.filter(old => old.id !== row.id)
      problem.value = (e as Error).message
      draft.value = [body, draft.value].filter(Boolean).join('\n')
    } else drafts.set(now.id, body)
  }
}
const onEnter = (e: KeyboardEvent) => {
  // On a phone Enter makes a new line; the button sends.
  if (e.isComposing || e.shiftKey || !window.matchMedia('(hover: hover)').matches) return
  e.preventDefault()
  send()
}
const removing = ref(0)
const remove = async (row: Message) => {
  if (removing.value !== row.id) { removing.value = row.id; return }
  removing.value = 0
  try { await request(`${props.base}/items/${row.id}`, 'DELETE'); row.text = null; refreshDesk() } catch (e) { problem.value = (e as Error).message }
}

// ---- Report
const reported = ref<Message | null>(null)
const reason = ref<Reason | ''>('')
const note = ref('')
const reporting = ref(false)
const reportProblem = ref('')
const thanks = ref(false)
const askReport = (row: Message) => { reported.value = row; reason.value = ''; note.value = ''; reportProblem.value = ''; thanks.value = false }
const report = async () => {
  if (!reported.value || !reason.value) return
  reporting.value = true
  reportProblem.value = ''
  try { await request(`${props.base}/items/${reported.value.id}/report`, 'POST', { reason: reason.value, note: note.value }); thanks.value = true } catch (e) { reportProblem.value = (e as Error).message }
  reporting.value = false
}

// ---- History
const found = ref<Found[]>([])
const reports = ref<Report[]>([])
const foundMore = ref(false)
const searching = ref(false)
const historyProblem = ref('')
let foundPage = 1
let asked = 0
let wait: ReturnType<typeof setTimeout> | undefined
const search = async (page = 1) => {
  const mine = ++asked
  searching.value = true
  historyProblem.value = ''
  try {
    const answer = await request<{ rows: Found[]; more: boolean; reports?: Report[] }>(`${props.base}/history?page=${page}&q=${encodeURIComponent(words.value.trim())}`)
    if (mine !== asked) return
    found.value = page === 1 ? answer.rows : [...found.value, ...answer.rows]
    foundMore.value = answer.more
    foundPage = page
    if (answer.reports) reports.value = answer.reports
  } catch (e) { if (mine === asked) historyProblem.value = (e as Error).message }
  if (mine === asked) searching.value = false
}
watch(words, () => { if (tab.value === 'history') { clearTimeout(wait); wait = setTimeout(() => search(), 350) } })
const openFound = (row: Found) => {
  const known = desk.value.talks.find(item => item.id === row.talk)
  if (known) openTalk(known, row.id)
}

// ---- Drawing
const dayOf = (iso: string) => {
  const date = toInputParts(iso).date
  if (date === toInputParts(Date.now()).date) return t('ថ្ងៃនេះ', 'Today')
  if (date === toInputParts(Date.now() - 86_400_000).date) return t('ម្សិលមិញ', 'Yesterday')
  return when(iso, false)
}
const clock = (iso: string) => toInputParts(iso).time
const short = (iso: string) => (toInputParts(iso).date === toInputParts(Date.now()).date ? clock(iso) : when(iso, false).replace(/ \d{4}$/, ''))
const lines = computed(() => rows.value.map((row, i) => {
  const before = rows.value[i - 1]
  const newDay = !before || toInputParts(before.at).date !== toInputParts(row.at).date
  return { row, newDay, first: newDay || before.me !== row.me || before.by.en !== row.by.en }
}))
const lastSeen = computed(() => (talk.value?.kind === 'direct' ? rows.value.filter(row => row.me && !row.waiting && row.id <= seen.value).at(-1)?.id : undefined))
// Addresses become links; everything else stays plain text.
const parts = (text: string) => text.split(/(https?:\/\/[^\s<>"]+)/g).filter(Boolean).map(part => ({ part, link: /^https?:\/\//.test(part) }))

onMounted(() => {
  const query = new URLSearchParams(window.location.search)
  const c = Number(query.get('c'))
  const person = Number(query.get('with'))
  const room = Number(query.get('class'))
  const known = c ? desk.value.talks.find(row => row.id === c) : undefined
  if (known) openTalk(known)
  else if (person) start('direct', person)
  else if (room) start('class', room)
  else if (!desk.value.talks.length) tab.value = 'people'
  document.addEventListener('visibilitychange', wake)
  plan()
})
onUnmounted(() => { clearTimeout(timer); clearTimeout(wait); document.removeEventListener('visibilitychange', wake) })
</script>

<template>
  <div class="grid h-[calc(100dvh-13.5rem)] min-h-[440px] overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) lg:grid-cols-[360px_minmax(0,1fr)] lg:h-[calc(100dvh-14.5rem)]" data-messenger>
    <!-- Lists -->
    <aside class="flex min-h-0 min-w-0 flex-col border-(--d-line) lg:border-r" :class="talk && 'max-lg:hidden'">
      <div class="grid shrink-0 grid-cols-4 border-b border-(--d-line) px-1.5" role="group" :aria-label="t('បង្ហាញ', 'Show')">
        <button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px flex cursor-pointer flex-col items-center gap-1 border-b-2 px-1 pb-2 pt-3 text-[13px] leading-relaxed transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="chooseTab(row.key)"><span class="relative"><img :src="glyph(row.image)" alt="" width="26" height="26" class="size-[26px]" /><span v-if="row.key === 'talks' && unread" class="absolute -right-3 -top-1.5 min-w-[18px] rounded-full bg-(--d-accent-fill) px-1 text-center text-[11px] leading-[18px] text-(color:--d-on-accent) tabular-nums">{{ unread > 99 ? '99+' : unread }}</span></span>{{ row.name }}</button>
      </div>
      <label class="relative m-3 block shrink-0"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="tab === 'history' ? t('ស្វែងរកពាក្យក្នុងសារ', 'Search words in messages') : t('ស្វែងរកឈ្មោះ', 'Search by name')" /></label>

      <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-2 pb-3">
        <template v-if="tab === 'talks'">
          <button v-for="row in talks" :key="row.id" type="button" class="nav-motion flex w-full cursor-pointer items-center gap-3 rounded-xl px-2.5 py-2.5 text-left transition-colors" :class="talk?.id === row.id ? 'bg-(--d-raised)' : 'hover:bg-(--d-raised)/60'" :data-talk="row.id" @click="openTalk(row)">
            <img v-if="row.kind === 'class'" :src="glyph('class')" alt="" width="44" height="44" class="size-11 shrink-0 p-1" /><PersonAvatar v-else :name="row.title.en" :src="row.avatar" class="size-11" />
            <span class="min-w-0 flex-1"><span class="flex items-baseline justify-between gap-2"><span class="truncate text-[15px] leading-relaxed" :class="row.unread ? 'font-medium' : ''">{{ say(row.title) }}</span><span v-if="row.last" class="shrink-0 text-[12px] tabular-nums text-(color:--d-muted)">{{ short(row.last.at) }}</span></span>
              <span class="flex items-center justify-between gap-2"><span class="truncate text-[13px] leading-relaxed" :class="row.unread ? 'text-(color:--d-ink)' : 'text-(color:--d-muted)'">{{ row.last ? (row.last.text === null ? t('សារត្រូវបានលុប', 'Message removed') : `${row.last.me ? t('អ្នក៖ ', 'You: ') : row.kind === 'class' ? `${row.last.by}: ` : ''}${row.last.text}`) : '' }}</span><span v-if="row.unread" class="min-w-5 shrink-0 rounded-full bg-(--d-accent-fill) px-1.5 text-center text-[12px] leading-5 text-(color:--d-on-accent) tabular-nums"><span class="sr-only">{{ t('មិនទាន់អាន', 'Unread') }} </span>{{ row.unread }}</span></span></span>
          </button>
          <p v-if="!talks.length" class="px-4 py-10 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : t('មិនទាន់មានសារ។ ជ្រើសឈ្មោះ ឬថ្នាក់ ដើម្បីចាប់ផ្តើម។', 'No messages yet. Choose a person or a class to begin.') }}</p>
        </template>
        <template v-else-if="tab === 'people'">
          <button v-for="row in people" :key="row.id" type="button" class="nav-motion flex w-full cursor-pointer items-center gap-3 rounded-xl px-2.5 py-2.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-person="row.id" @click="start('direct', row.id)"><PersonAvatar :name="row.name.en" :src="row.avatar" class="size-11" /><span class="min-w-0 flex-1"><span class="block truncate text-[15px] leading-relaxed">{{ say(row.name) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.code, ...row.courses.map(say)].filter(Boolean).join(' · ') }}</span></span></button>
          <p v-if="!people.length" class="px-4 py-10 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : role === 'student' ? t('គ្រូនៃវគ្គដែលអ្នករៀន នឹងបង្ហាញនៅទីនេះ។', 'The teachers of your courses appear here.') : t('និស្សិតនៃវគ្គរបស់អ្នក នឹងបង្ហាញនៅទីនេះ។', 'The students of your courses appear here.') }}</p>
        </template>
        <template v-else-if="tab === 'classes'">
          <button v-for="row in classes" :key="row.id" type="button" class="nav-motion flex w-full cursor-pointer items-center gap-3 rounded-xl px-2.5 py-2.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-class="row.id" @click="start('class', row.id)"><img :src="glyph('class')" alt="" width="44" height="44" class="size-11 shrink-0 p-1" /><span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed line-clamp-2">{{ say(row.title) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`សមាជិក ${row.members} នាក់`, `${row.members} members`) }}</span></span></button>
          <p v-if="!classes.length" class="px-4 py-10 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : t('មិនទាន់មានថ្នាក់ទេ', 'No classes yet') }}</p>
        </template>
        <template v-else>
          <p v-if="historyProblem" role="alert" class="px-3 py-3 text-sm leading-relaxed" :class="bad">{{ historyProblem }}</p>
          <section v-if="reports.length && !words.trim()" class="mb-3 border-b border-(--d-line) pb-3" data-reports><h3 class="flex items-center gap-2 px-2.5 py-1.5 text-[14px] leading-relaxed"><img :src="glyph('flag')" alt="" width="20" height="20" class="size-5" />{{ t('អ្វីដែលអ្នកបានរាយការណ៍', 'What you reported') }}</h3>
            <div v-for="row in reports" :key="row.id" class="px-2.5 py-2"><p class="flex justify-between gap-3 text-[13px] leading-relaxed text-(color:--d-muted)"><span :class="row.state === 'removed' && 'text-(color:--d-done)'">{{ reportState(row.state) }}</span><span class="shrink-0 tabular-nums">{{ short(row.at) }}</span></p><p class="line-clamp-2 text-[14px] leading-relaxed">{{ row.author }}: {{ row.text }}</p><p v-if="row.answer" class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.answer }}</p></div>
          </section>
          <button v-for="row in found" :key="row.id" type="button" class="nav-motion block w-full cursor-pointer rounded-xl px-2.5 py-2.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-found="row.id" @click="openFound(row)"><span class="flex items-baseline justify-between gap-2 text-[13px] leading-relaxed text-(color:--d-muted)"><span class="truncate">{{ say(row.title) }}</span><span class="shrink-0 tabular-nums">{{ short(row.at) }}</span></span><span class="block text-[14px] leading-relaxed line-clamp-2">{{ row.me ? t('អ្នក', 'You') : say(row.by) }}: {{ row.text }}</span></button>
          <p v-if="searching && !found.length" class="flex justify-center py-10 text-(color:--d-muted)"><LoaderCircle class="size-5 animate-spin" :aria-label="t('កំពុងស្វែងរក', 'Searching')" /></p>
          <p v-else-if="!found.length && !historyProblem" class="px-4 py-10 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('គ្មានសារមានពាក្យនេះទេ', 'No message contains these words') : t('មិនទាន់មានសារ', 'No messages yet') }}</p>
          <button v-if="foundMore" type="button" class="dash-outline mx-2.5 mt-2 h-10 cursor-pointer px-4 text-sm" :disabled="searching" @click="search(foundPage + 1)">{{ t('បង្ហាញបន្ថែម', 'Show more') }}</button>
        </template>
      </div>
    </aside>

    <!-- Conversation -->
    <section v-if="talk" class="flex min-h-0 min-w-0 flex-col" :aria-label="say(talk.title)" data-conversation>
      <header class="flex shrink-0 items-center gap-3 border-b border-(--d-line) px-3 py-3 sm:px-5">
        <button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-(--d-raised) lg:hidden" :aria-label="t('ត្រឡប់ទៅបញ្ជី', 'Back to the list')" data-back @click="leave"><ArrowLeft class="size-5" aria-hidden="true" /></button>
        <img v-if="talk.kind === 'class'" :src="glyph('class')" alt="" width="44" height="44" class="size-11 shrink-0 p-1" /><PersonAvatar v-else :name="talk.title.en" :src="talk.avatar" class="size-11" />
        <div class="min-w-0"><h2 class="truncate text-[17px] font-medium leading-relaxed">{{ say(talk.title) }}</h2><p class="truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ about }}</p></div>
      </header>

      <div ref="box" class="custom-scrollbar relative min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-4 sm:px-6" role="log" aria-live="polite" data-log>
        <p v-if="more" class="pb-3 text-center"><button type="button" class="dash-outline h-9 cursor-pointer px-4 text-[13px]" :disabled="loading" data-older @click="older"><LoaderCircle v-if="loading" class="size-4 animate-spin" aria-hidden="true" />{{ t('សារមុនៗ', 'Earlier messages') }}</button></p>
        <div v-if="loading && !rows.length" class="grid h-full place-items-center text-(color:--d-muted)"><LoaderCircle class="size-6 animate-spin" :aria-label="t('កំពុងផ្ទុក', 'Loading')" /></div>
        <div v-else-if="!rows.length && !problem" class="grid h-full place-items-center text-center"><div><img :src="glyph(talk.kind === 'class' ? 'class' : 'message')" alt="" width="56" height="56" class="mx-auto size-14" /><p class="mt-3 text-[15px] leading-relaxed text-(color:--d-muted)">{{ talk.kind === 'class' ? t('សរសេរសារដំបូងទៅថ្នាក់ទាំងមូល', 'Write the first message to the whole class') : t(`សរសេរសារដំបូងទៅ ${say(talk.title)}`, `Write the first message to ${say(talk.title)}`) }}</p></div></div>
        <template v-for="{ row, newDay, first } in lines" :key="row.id">
          <p v-if="newDay" class="py-3 text-center text-[13px] text-(color:--d-muted)">{{ dayOf(row.at) }}</p>
          <div class="group flex items-end gap-2" :class="[row.me ? 'justify-end' : '', first ? 'mt-3' : 'mt-1']" :data-message="row.id">
            <span v-if="!row.me && talk.kind === 'class'" class="w-9 shrink-0 self-start"><PersonAvatar v-if="first" :name="row.by.en" :src="row.avatar" class="size-9" /></span>
            <div v-if="row.me && row.text !== null && !row.waiting" class="shrink-0 self-center opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100 [@media(hover:none)]:opacity-70"><button type="button" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full px-2.5 text-[13px] hover:bg-(--d-raised)" :class="removing === row.id ? bad : 'text-(color:--d-muted)'" :aria-label="t('លុបសារ', 'Delete message')" :data-remove="row.id" @click="remove(row)" @blur="removing = 0"><Trash2 class="size-4" aria-hidden="true" /><template v-if="removing === row.id">{{ t('លុប?', 'Delete?') }}</template></button></div>
            <div class="min-w-0 max-w-[82%] sm:max-w-[68%]">
              <p v-if="!row.me && first && talk.kind === 'class'" class="mb-1 truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ say(row.by) }}<span v-if="row.teacher" class="text-(color:--d-accent)"> · {{ t('គ្រូ', 'Teacher') }}</span></p>
              <div class="rounded-2xl px-3.5 py-2 text-[15px] leading-[1.7]" :class="[row.text === null ? 'border border-(--d-line) text-(color:--d-muted)' : row.me ? 'rounded-br-md bg-(--d-accent-fill) text-(color:--d-on-accent)' : 'rounded-bl-md bg-(--d-raised)', row.waiting && 'opacity-60', marked === row.id && 'outline-2 outline-offset-2 outline-(--d-accent)']">
                <span v-if="row.text === null">{{ t('សារនេះត្រូវបានលុប', 'This message was removed') }}</span>
                <span v-else class="whitespace-pre-wrap [overflow-wrap:anywhere]"><template v-for="(piece, i) in parts(row.text)" :key="i"><a v-if="piece.link" :href="piece.part" target="_blank" rel="noopener noreferrer nofollow" class="underline underline-offset-2">{{ piece.part }}</a><template v-else>{{ piece.part }}</template></template></span>
                <span class="ml-2.5 inline-block align-bottom text-[11px] tabular-nums" :class="row.me && row.text !== null ? 'opacity-80' : 'text-(color:--d-muted)'">{{ clock(row.at) }}</span>
              </div>
              <p v-if="row.id === lastSeen" class="mt-0.5 text-right text-[12px] text-(color:--d-muted)">{{ t('បានមើល', 'Seen') }}</p>
            </div>
            <button v-if="!row.me && row.text !== null" type="button" class="grid size-9 shrink-0 cursor-pointer place-items-center self-center rounded-full text-(color:--d-muted) opacity-0 transition-opacity hover:bg-(--d-raised) focus-visible:opacity-100 group-hover:opacity-100 [@media(hover:none)]:opacity-70" :aria-label="t('រាយការណ៍សារនេះ', 'Report this message')" :data-report="row.id" @click="askReport(row)"><Flag class="size-4" aria-hidden="true" /></button>
          </div>
        </template>
      </div>

      <p v-if="problem" role="alert" class="shrink-0 border-t border-(--d-line) px-5 py-2.5 text-sm leading-relaxed" :class="bad" data-problem>{{ problem }}</p>
      <form v-if="talk.write" class="flex shrink-0 items-end gap-2.5 border-t border-(--d-line) p-3 sm:px-5" @submit.prevent="send">
        <label class="min-w-0 flex-1"><span class="sr-only">{{ t('សារ', 'Message') }}</span><textarea ref="input" v-model="draft" rows="1" :maxlength="LIMIT" :placeholder="t('សរសេរសារ…', 'Write a message…')" class="block max-h-40 min-h-11 w-full resize-none rounded-[22px] border border-(--d-line-strong) bg-transparent px-4 py-2 text-[15px] leading-[1.7] outline-none focus:border-(--d-accent) dark:[color-scheme:dark]" data-write @keydown.enter="onEnter"></textarea></label>
        <button type="submit" class="dash-solid size-11 shrink-0 cursor-pointer rounded-full! disabled:opacity-50" :disabled="!draft.trim()" :aria-label="t('ផ្ញើ', 'Send')" data-send><SendHorizontal class="size-5" aria-hidden="true" /></button>
      </form>
      <p v-else class="shrink-0 border-t border-(--d-line) px-5 py-4 text-center text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('អ្នកលែងនៅក្នុងវគ្គតែមួយហើយ ដូច្នេះអាចតែអានប៉ុណ្ណោះ។', 'You no longer share a course, so you can only read.') }}</p>
    </section>
    <section v-else class="hidden place-items-center p-8 text-center lg:grid"><div><LoaderCircle v-if="loading" class="mx-auto size-6 animate-spin text-(color:--d-muted)" :aria-label="t('កំពុងផ្ទុក', 'Loading')" /><template v-else><img :src="glyph('message')" alt="" width="72" height="72" class="mx-auto size-[72px]" /><h2 class="mt-5 text-xl leading-relaxed">{{ t('ជ្រើសរើសការសន្ទនា', 'Choose a conversation') }}</h2><p class="mx-auto mt-1 max-w-sm text-balance text-[15px] leading-relaxed text-(color:--d-muted)">{{ role === 'student' ? t('ផ្ញើសារទៅគ្រូ ឬជជែកជាមួយថ្នាក់របស់អ្នក', 'Message a teacher or talk with your class') : t('ផ្ញើសារទៅនិស្សិត ឬជជែកជាមួយថ្នាក់របស់អ្នក', 'Message a student or talk with your class') }}</p><p v-if="problem" role="alert" class="mt-3 text-sm leading-relaxed" :class="bad">{{ problem }}</p></template></div></section>

    <PanelDialog :open="!!reported" :title="t('រាយការណ៍សារនេះ', 'Report this message')" :note="reported ? say(reported.by) : ''" :image="glyph('flag')" @close="reported = null">
      <p v-if="thanks" role="status" class="py-4 text-[15px] leading-relaxed" data-thanks>{{ t('បានផ្ញើទៅរដ្ឋបាលហើយ។ លទ្ធផលនឹងបង្ហាញក្នុង «ប្រវត្តិ»។', 'Sent to the school. You will see the result under History.') }}</p>
      <template v-else-if="reported">
        <p class="line-clamp-4 whitespace-pre-line rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ reported.text }}</p>
        <fieldset class="mt-5"><legend class="mb-1 text-[15px] font-medium leading-relaxed">{{ t('មូលហេតុ', 'Reason') }}</legend><label v-for="key in REASONS" :key="key" class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] leading-relaxed"><input v-model="reason" type="radio" name="report-reason" :value="key" class="size-[18px] accent-(--d-accent-fill)" />{{ reasonName(key) }}</label></fieldset>
        <label for="report-note" class="mb-1.5 mt-3 block text-[14px] text-(color:--d-muted)">{{ t('បន្ថែម (មិនចាំបាច់)', 'More detail (optional)') }}</label><textarea id="report-note" v-model="note" rows="2" maxlength="300" :class="field"></textarea>
        <p v-if="reportProblem" role="alert" class="mt-2.5 text-sm leading-relaxed" :class="bad">{{ reportProblem }}</p>
      </template>
      <template #actions><button v-if="thanks" type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm" @click="reported = null">{{ t('រួចរាល់', 'Done') }}</button><button v-else type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-50" :disabled="!reason || reporting" data-send-report @click="report"><LoaderCircle v-if="reporting" class="size-4 animate-spin" aria-hidden="true" />{{ t('ផ្ញើរបាយការណ៍', 'Send report') }}</button></template>
    </PanelDialog>
  </div>
</template>
