<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import { ArrowLeft, Check, ChevronDown, ChevronRight, ImagePlus, LoaderCircle, Plus, Search, SendHorizontal, X } from 'lucide-vue-next'
import { CATEGORIES, categoryName, type TicketRow } from '@/Components/Discussions/desk'
import { bad, field, plain, primary, text as quiet } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when, type Text } from '@/Components/Student/Lab/work'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { ownWords } from '@/lab/api'

type Ticket = TicketRow & { seen: boolean; picture: string | null; solved_at: string | null }
interface Faq { id: number; category: string; question: Text; answer: Text }
const props = defineProps<{ open: number | null; faqs: Faq[]; tickets: Ticket[] }>()
const quietly = { preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' } }

// The address says what is open, so the browser's Back button and a refresh work.
const page = usePage()
const query = computed(() => new URLSearchParams(page.url.split('?')[1] ?? ''))
const openId = computed(() => Number(query.value.get('open')) || 0)
const writing = computed(() => query.value.has('new'))
const ticket = computed(() => props.tickets.find(row => row.id === openId.value) ?? null)
const visit = (more = '') => { router.push({ url: `/student/discussions/tickets${more}`, preserveState: true, preserveScroll: true }); window.scrollTo({ top: 0 }) }
const go = (id: number) => { reply.reset(); reply.clearErrors(); visit(id ? `?open=${id}` : '') }
const write = (subject = '') => { if (subject) form.subject = subject; visit('?new=1') }

// ---- Common questions
const words = ref('')
const faqs = computed(() => {
  const all = words.value.trim().toLowerCase().split(/\s+/).filter(Boolean)
  return props.faqs.filter(row => all.every(word => [row.question.km, row.question.en, row.answer.km, row.answer.en].some(text => text.toLowerCase().includes(word))))
})
const shown = ref(0)

// ---- A new request
const form = useForm<{ category: string; subject: string; message: string; picture: File | null }>({ category: '', subject: '', message: '', picture: null })
for (const key of ['category', 'subject', 'message', 'picture'] as const) watch(() => form[key], () => form.clearErrors(key))
const wrong = (key: 'category' | 'subject' | 'message' | 'picture') => (form.errors[key] ? ownWords(form.errors[key]!, isKm()) : '')
const KIND_ICONS: Record<string, string> = { Payment: 'payment', Account: 'key', 'Course Access': 'courses', Bug: 'gear', General: 'help' }
// Answers that may help before the request is sent.
const near = computed(() => props.faqs.filter(row => row.category === form.category).slice(0, 4))
const preview = ref('')
const setPicture = (file: File | null) => {
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = ''
  form.picture = null
  if (!file) return
  if (!/^image\/(png|jpeg|webp)$/.test(file.type) || file.size > 5 * 1024 * 1024) { setTimeout(() => form.setError('picture', t('សូមជ្រើសរូប JPG, PNG ឬ WebP ទំហំមិនលើស 5 MB។', 'Choose a JPG, PNG or WebP picture up to 5 MB.'))); return }
  form.picture = file
  preview.value = URL.createObjectURL(file)
}
const pick = (e: Event) => { const input = e.target as HTMLInputElement; setPicture(input.files?.[0] ?? null); input.value = '' }
const paste = (e: ClipboardEvent) => { const file = Array.from(e.clipboardData?.files ?? []).find(row => row.type.startsWith('image/')); if (file) { e.preventDefault(); setPicture(file) } }
const dragging = ref(false)
const drop = (e: DragEvent) => { dragging.value = false; setPicture(e.dataTransfer?.files?.[0] ?? null) }
const next = computed(() => [
  { icon: 'message', name: t('អ្នកផ្ញើសំណើ', 'You send the request'), about: t('អ្នកទទួលលេខសំណើ', 'You get a request number') },
  { icon: 'inspect', name: t('ការិយាល័យពិនិត្យ', 'The office checks it'), about: t('អ្នកឃើញស្ថានភាពនៅទំព័រនេះ', 'You see the state on this page') },
  { icon: 'bell', name: t('អ្នកទទួលចម្លើយ', 'You get an answer'), about: t('មានការជូនដំណឹងមកអ្នក', 'A notification tells you') },
])
const toFirst = (key: string) => document.getElementById(`h-${key}`)?.focus()
// The same rules as on the server, said at once.
const check = () => {
  form.clearErrors()
  if (!form.category) form.setError('category', t('សូមជ្រើសប្រភេទបញ្ហា។', 'Choose the kind of problem.'))
  if (form.subject.trim().length < 3) form.setError('subject', t('សូមសរសេរប្រធានបទ យ៉ាងតិច 3 តួ។', 'Write a subject of at least 3 letters.'))
  if (form.message.trim().length < 10) form.setError('message', t('សូមពន្យល់បញ្ហា យ៉ាងតិច 10 តួ។', 'Describe the problem, at least 10 letters.'))
  const first = (['category', 'subject', 'message'] as const).find(key => form.errors[key])
  if (first) toFirst(first)
  return !first
}
const send = () => check() && form.post('/student/discussions/tickets', { ...quietly, forceFormData: true, onSuccess: () => { setPicture(null); form.reset() }, onError: errors => toFirst(Object.keys(errors)[0]) })

// ---- One request
const reply = useForm<{ message: string; done: boolean }>({ message: '', done: false })
const answer = (done: boolean) => { reply.done = done; reply.transform(data => (done ? { done: true, message: data.message.trim() || null } : { message: data.message.trim() })).post(`/student/discussions/tickets/${openId.value}/reply`, { ...quietly, onSuccess: () => reply.reset() }) }
const at = (row: Ticket) => (row.state === 'done' ? 4 : row.state === 'answered' ? 3 : row.seen ? 2 : 1)
const steps = computed(() => [t('បានផ្ញើ', 'Sent'), t('កំពុងពិនិត្យ', 'Being checked'), t('បានឆ្លើយ', 'Answered'), t('បានដោះស្រាយ', 'Solved')])
const tone = (row: Ticket) => (row.state === 'done' ? 'text-(color:--d-done)' : row.state === 'answered' ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)')
const waiting = computed(() => props.tickets.filter(row => row.state === 'answered').length)

// Answers arrive while the page is open.
let timer = 0
onMounted(() => { timer = window.setInterval(() => { if (!document.hidden && navigator.onLine) router.reload({ only: ['tickets'], showProgress: false } as any) }, 45_000) })
onUnmounted(() => { clearInterval(timer); if (preview.value) URL.revokeObjectURL(preview.value) })
const card = 'rounded-[18px] border border-(--d-line) bg-(--d-panel)'
</script>

<template>
  <StudentLayout :title="t('ជំនួយ និងការគាំទ្រ', 'Help & Support')">
    <div class="mx-auto w-full max-w-[1200px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-help>
      <!-- One request -->
      <article v-if="ticket" class="mx-auto max-w-[860px]" :data-ticket-open="ticket.id">
        <button type="button" class="-ml-2 inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl px-2 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" data-back @click="go(0)"><ArrowLeft class="size-5" aria-hidden="true" />{{ t('សំណើទាំងអស់', 'All requests') }}</button>
        <header class="mt-3"><h1 class="text-[24px] font-light leading-[1.5] [overflow-wrap:anywhere] sm:text-[32px]">{{ ticket.subject }}</h1><p :class="quiet">{{ ticket.code }} · {{ categoryName(ticket.category) }} · {{ when(ticket.at) }}</p></header>
        <ol class="mt-7 grid grid-cols-4" :aria-label="t('ដំណើរការ', 'Progress')" data-steps><li v-for="(name, i) in steps" :key="name" class="relative flex flex-col items-center gap-2 text-center" :aria-current="at(ticket) === i + 1 ? 'step' : undefined"><span v-if="i" class="absolute right-1/2 top-[17px] h-0.5 w-full -translate-y-1/2" :class="at(ticket) > i ? 'bg-(--d-done)' : 'bg-(--d-line)'" aria-hidden="true"></span><span class="relative z-[1] grid size-[34px] place-items-center rounded-full text-[14px] tabular-nums" :class="at(ticket) > i ? 'bg-(--d-done) text-white dark:text-black' : 'border border-(--d-line-strong) bg-(--d-canvas) text-(color:--d-muted)'"><Check v-if="at(ticket) > i" class="size-4" :stroke-width="3" aria-hidden="true" /><template v-else>{{ i + 1 }}</template></span><span class="px-1 text-[13px] leading-relaxed sm:text-[15px]" :class="at(ticket) <= i && 'text-(color:--d-muted)'">{{ name }}</span></li></ol>
        <ol class="mt-8 space-y-4" :aria-label="t('សារ', 'Messages')"><li v-for="(m, i) in ticket.messages" :key="i" class="flex" :class="m.by === 'student' ? 'justify-end' : 'justify-start'" :data-by="m.by"><div class="max-w-[88%] rounded-[18px] px-5 py-3.5 sm:max-w-[75%]" :class="m.by === 'student' ? 'rounded-br-md bg-(--d-raised)' : 'rounded-bl-md border border-(--d-line) bg-(--d-panel)'"><p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ m.by === 'student' ? t('អ្នក', 'You') : t('ការិយាល័យជំនួយ', 'Support office') }}<template v-if="m.at"> · {{ when(m.at) }}</template></p><p class="mt-0.5 whitespace-pre-line text-[16px] leading-relaxed [overflow-wrap:anywhere]">{{ m.text }}</p><a v-if="!i && ticket.picture" :href="ticket.picture" target="_blank" rel="noopener" class="mt-3 block"><img :src="ticket.picture" :alt="t('រូបភាពភ្ជាប់', 'Attached picture')" class="max-h-72 rounded-xl border border-(--d-line)" loading="lazy" /></a></div></li></ol>
        <section class="mt-8 p-5 sm:p-6" :class="card">
          <template v-if="ticket.state !== 'done'"><p class="text-[16px] font-medium leading-relaxed">{{ ticket.state === 'answered' ? t('តើចម្លើយនេះដោះស្រាយបញ្ហារបស់អ្នកទេ?', 'Did this answer solve your problem?') : t('ការិយាល័យនឹងឆ្លើយនៅទីនេះ ហើយអ្នកទទួលការជូនដំណឹង។', 'The office answers here and you are notified.') }}</p></template>
          <p v-else class="flex items-center gap-2.5 text-[16px] leading-relaxed text-(color:--d-done)"><Check class="size-5" :stroke-width="2.4" aria-hidden="true" />{{ t('បញ្ហានេះបានដោះស្រាយហើយ', 'This problem is solved') }}<span v-if="ticket.solved_at" class="text-[14px] text-(color:--d-muted)">{{ when(ticket.solved_at, false) }}</span></p>
          <form class="mt-4" novalidate @submit.prevent="answer(false)"><label for="h-reply" class="sr-only">{{ t('សរសេរសារ', 'Write a message') }}</label><textarea id="h-reply" v-model="reply.message" rows="3" maxlength="2000" :class="field" :placeholder="ticket.state === 'done' ? t('នៅមានបញ្ហា? សរសេរនៅទីនេះ ដើម្បីបើកសំណើឡើងវិញ', 'Still a problem? Write here to open the request again') : t('បន្ថែមព័ត៌មាន ឬសួរបន្ត', 'Add something or ask more')" @keydown.ctrl.enter.prevent="reply.message.trim() && answer(false)"></textarea>
            <p v-if="reply.errors.message" role="alert" class="mt-1.5 text-sm" :class="bad">{{ ownWords(reply.errors.message, isKm()) }}</p>
            <div class="mt-3 flex flex-wrap gap-3"><button v-if="ticket.state !== 'done'" type="button" :class="ticket.state === 'answered' ? primary : plain" :disabled="reply.processing" data-solved @click="answer(true)"><Check class="size-4" aria-hidden="true" />{{ t('បាន ដោះស្រាយហើយ', 'Yes, it is solved') }}</button><button type="submit" :class="ticket.state === 'answered' ? plain : primary" :disabled="reply.processing || !reply.message.trim()" data-reply><SendHorizontal class="size-4" aria-hidden="true" />{{ t('ផ្ញើសារ', 'Send message') }}</button></div></form>
        </section>
      </article>

      <!-- A new request -->
      <section v-else-if="writing" data-new-form>
        <button type="button" class="-ml-2 inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl px-2 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" data-back @click="visit()"><ArrowLeft class="size-5" aria-hidden="true" />{{ t('ជំនួយ និងការគាំទ្រ', 'Help & Support') }}</button>
        <header class="flex items-center gap-4 pb-6 pt-2"><img :src="glyph('help')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0"><h1 class="text-[26px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('ស្នើសុំជំនួយ', 'Ask for help') }}</h1><p :class="quiet">{{ t('សរសេរទៅការិយាល័យ រួចតាមដានចម្លើយនៅទីនេះ', 'Write to the office and follow the answer here') }}</p></div></header>
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
          <form class="space-y-6 p-5 sm:p-7" :class="card" novalidate @submit.prevent="send" @paste="paste">
            <fieldset id="h-category" tabindex="-1" class="min-w-0 outline-none"><legend class="mb-2.5 text-[16px] font-medium leading-relaxed">{{ t('បញ្ហាអំពីអ្វី?', 'What is it about?') }}</legend>
              <div class="grid grid-cols-2 gap-3 md:grid-cols-5"><label v-for="(_, key) in CATEGORIES" :key="key" :data-kind="key" class="nav-motion relative flex min-h-[104px] cursor-pointer flex-col items-center justify-start gap-2.5 rounded-[14px] border px-2 pb-3 pt-5 text-center text-[14px] leading-relaxed transition-colors last:max-md:col-span-2 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-(--d-accent)" :class="form.category === key ? 'border-(--d-accent) bg-(--d-raised)' : wrong('category') ? 'border-[#c22744] dark:border-[#ff8b9c]' : 'border-(--d-line-strong) hover:border-(--d-ink)'"><input v-model="form.category" type="radio" name="category" :value="key" class="sr-only" /><img :src="glyph(KIND_ICONS[key])" alt="" width="32" height="32" class="size-8" /><span>{{ categoryName(key) }}</span><span v-if="form.category === key" class="absolute right-2 top-2 grid size-5 place-items-center rounded-full bg-(--d-accent-fill) text-white" aria-hidden="true"><Check class="size-3" :stroke-width="3.5" /></span></label></div>
              <p v-if="wrong('category')" role="alert" class="mt-2 text-sm" :class="bad">{{ wrong('category') }}</p></fieldset>
            <div><label for="h-subject" class="mb-2 block text-[16px] font-medium leading-relaxed">{{ t('ប្រធានបទ', 'Subject') }}</label><input id="h-subject" v-model="form.subject" maxlength="200" autocomplete="off" :class="field" :placeholder="t('ឧទាហរណ៍៖ បើកមេរៀនទី 2 មិនបាន', 'For example: lesson 2 does not open')" :aria-invalid="!!wrong('subject')" /><p v-if="wrong('subject')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('subject') }}</p></div>
            <div><label for="h-message" class="mb-2 block text-[16px] font-medium leading-relaxed">{{ t('ពន្យល់បញ្ហា', 'Describe the problem') }}</label><textarea id="h-message" v-model="form.message" rows="5" maxlength="5000" :class="field" :placeholder="t('អ្វីបានកើតឡើង? នៅទំព័រណា? ពេលណា?', 'What happened? On which page? When?')" :aria-invalid="!!wrong('message')"></textarea><p v-if="wrong('message')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('message') }}</p></div>
            <div><p class="mb-2 text-[16px] font-medium leading-relaxed">{{ t('រូបថតអេក្រង់', 'Screenshot') }} <span class="text-[14px] font-normal text-(color:--d-muted)">{{ t('(បើមាន)', '(optional)') }}</span></p>
              <div v-if="preview" class="relative inline-block"><img :src="preview" :alt="t('រូបដែលបានជ្រើស', 'The chosen picture')" class="max-h-52 rounded-xl border border-(--d-line)" /><button type="button" class="absolute right-2 top-2 grid size-10 cursor-pointer place-items-center rounded-full border border-(--d-line-strong) bg-(--d-panel)" :aria-label="t('ដករូបចេញ', 'Remove the picture')" @click="setPicture(null)"><X class="size-4" aria-hidden="true" /></button></div>
              <label v-else class="relative flex min-h-[76px] cursor-pointer items-center gap-4 rounded-[14px] border border-dashed px-5 py-3 transition-colors has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-(--d-accent)" :class="dragging ? 'border-(--d-accent) bg-(--d-raised)' : 'border-(--d-line-strong) hover:border-(--d-ink)'" data-drop @dragover.prevent="dragging = true" @dragleave="dragging = false" @drop.prevent="drop"><input id="h-picture" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pick" /><ImagePlus class="size-6 shrink-0 text-(color:--d-muted)" aria-hidden="true" /><span class="min-w-0"><span class="block text-[15px] leading-relaxed">{{ t('ជ្រើសរូប', 'Choose a picture') }}<span class="max-md:hidden">{{ t(' ទម្លាក់រូបនៅទីនេះ ឬចុច Ctrl+V', ', drop it here or press Ctrl+V') }}</span></span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('JPG, PNG ឬ WebP មិនលើស 5 MB', 'JPG, PNG or WebP, up to 5 MB') }}</span></span></label>
              <p v-if="wrong('picture')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('picture') }}</p></div>
            <div class="flex flex-wrap gap-3 border-t border-(--d-line) pt-6"><button type="submit" :class="primary" :disabled="form.processing" data-send><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" /><SendHorizontal v-else class="size-4" aria-hidden="true" />{{ form.processing ? t('កំពុងផ្ញើ…', 'Sending…') : t('ផ្ញើសំណើ', 'Send request') }}</button><button type="button" :class="plain" :disabled="form.processing" @click="visit()">{{ t('បោះបង់', 'Cancel') }}</button></div>
          </form>
          <aside class="min-w-0 space-y-6">
            <section v-if="near.length" class="p-5 sm:p-6" :class="card" data-near><h2 class="text-[17px] font-medium leading-relaxed">{{ t('ចម្លើយនេះអាចជួយអ្នក', 'This may already help') }}</h2><ul class="mt-1 divide-y divide-(--d-line)"><li v-for="row in near" :key="row.id"><button type="button" class="flex min-h-12 w-full cursor-pointer items-center gap-3 py-2.5 text-left text-[15px] leading-relaxed" :aria-expanded="shown === row.id" @click="shown = shown === row.id ? 0 : row.id"><span class="min-w-0 flex-1">{{ say(row.question) }}</span><ChevronDown class="size-4 shrink-0 text-(color:--d-muted) transition-transform" :class="shown === row.id && 'rotate-180'" aria-hidden="true" /></button><p v-if="shown === row.id" class="whitespace-pre-line pb-3 text-[14px] leading-[1.85] text-(color:--d-muted) [overflow-wrap:anywhere]">{{ say(row.answer) }}</p></li></ul></section>
            <section class="p-5 sm:p-6" :class="card"><h2 class="text-[17px] font-medium leading-relaxed">{{ t('បន្ទាប់ពីផ្ញើ', 'After you send it') }}</h2><ol class="mt-4 space-y-4"><li v-for="step in next" :key="step.icon" class="flex items-center gap-3.5"><img :src="glyph(step.icon)" alt="" width="30" height="30" class="size-[30px] shrink-0" /><span class="min-w-0"><span class="block text-[15px] leading-relaxed">{{ step.name }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ step.about }}</span></span></li></ol></section>
          </aside>
        </div>
      </section>

      <!-- Questions and my requests -->
      <template v-else>
        <header class="flex flex-wrap items-center gap-x-6 gap-y-4 pb-6 pt-2"><img :src="glyph('help')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0 flex-1 basis-60"><h1 class="text-[26px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('ជំនួយ និងការគាំទ្រ', 'Help & Support') }}</h1><p :class="quiet">{{ t('រកចម្លើយភ្លាម ឬសរសេរទៅការិយាល័យ', 'Find an answer now, or write to the office') }}</p></div><button type="button" :class="primary" data-new @click="write()"><Plus class="size-5" aria-hidden="true" />{{ t('ស្នើសុំជំនួយ', 'Ask for help') }}</button></header>
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
          <section class="p-5 sm:p-7" :class="card" data-faqs>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('hint')" alt="" width="34" height="34" class="size-[34px]" />{{ t('សំណួរដែលសួរញឹកញាប់', 'Common questions') }}</h2>
            <label class="relative mt-4 block"><span class="sr-only">{{ t('ស្វែងរកចម្លើយ', 'Search the answers') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="t('ស្វែងរក ឧទាហរណ៍៖ ពាក្យសម្ងាត់', 'Search, for example: password')" data-search /></label>
            <ul v-if="faqs.length" class="mt-2 divide-y divide-(--d-line)"><li v-for="row in faqs" :key="row.id"><h3><button type="button" class="flex min-h-14 w-full cursor-pointer items-center gap-4 py-3 text-left text-[16px] leading-relaxed" :aria-expanded="shown === row.id" :data-faq="row.id" @click="shown = shown === row.id ? 0 : row.id"><span class="min-w-0 flex-1">{{ say(row.question) }}</span><ChevronDown class="size-5 shrink-0 text-(color:--d-muted) transition-transform" :class="shown === row.id && 'rotate-180'" aria-hidden="true" /></button></h3><p v-if="shown === row.id" class="whitespace-pre-line pb-5 pr-9 text-[15px] leading-[1.85] text-(color:--d-muted) [overflow-wrap:anywhere]">{{ say(row.answer) }}</p></li></ul>
            <div v-else class="py-10 text-center"><p :class="quiet">{{ words ? t('រកមិនឃើញចម្លើយ', 'No answer found') : t('មិនទាន់មានសំណួរ', 'No questions yet') }}</p><button type="button" class="mt-4" :class="plain" @click="write(words)">{{ t('សួរការិយាល័យ', 'Ask the office') }}</button></div>
          </section>
          <div class="min-w-0 space-y-6">
            <section class="p-5 sm:p-7" :class="card" data-tickets>
              <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('message')" alt="" width="34" height="34" class="size-[34px]" />{{ t('សំណើរបស់ខ្ញុំ', 'My requests') }}<span v-if="tickets.length" class="tabular-nums text-(color:--d-muted)">{{ tickets.length }}</span></h2>
              <p v-if="waiting" class="mt-1 text-[15px] leading-relaxed text-(color:--d-accent)">{{ t(`ការិយាល័យបានឆ្លើយ ${waiting} សំណើ`, `The office answered ${waiting} request${waiting === 1 ? '' : 's'}`) }}</p>
              <ul v-if="tickets.length" class="mt-2 divide-y divide-(--d-line)"><li v-for="row in tickets" :key="row.id"><button type="button" class="nav-motion -mx-2 flex w-[calc(100%+1rem)] cursor-pointer items-center gap-3 rounded-xl px-2 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-ticket="row.id" :data-state="row.state" @click="go(row.id)"><span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed [overflow-wrap:anywhere] line-clamp-2">{{ row.subject }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.code }} · {{ when(row.at, false) }}</span></span><span class="shrink-0 text-[14px]" :class="tone(row)">{{ steps[at(row) - 1] }}</span><ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
              <p v-else class="mt-3" :class="quiet">{{ t('អ្នកមិនទាន់មានសំណើ។ ពេលអ្នកសរសេរទៅការិយាល័យ ចម្លើយនឹងបង្ហាញនៅទីនេះ។', 'You have no requests. When you write to the office, the answers appear here.') }}</p>
            </section>
            <Link href="/student/messages" class="flex items-center gap-4 p-5 transition-colors hover:border-(--d-line-strong) sm:px-7" :class="card"><img :src="glyph('discussion')" alt="" width="34" height="34" class="size-[34px]" /><span class="min-w-0 flex-1"><span class="block text-[16px] font-medium leading-relaxed">{{ t('មិនយល់មេរៀន?', 'Stuck on a lesson?') }}</span><span class="block" :class="quiet">{{ t('សួរគ្រូរបស់អ្នកផ្ទាល់', 'Ask your teacher directly') }}</span></span><ChevronRight class="size-5 text-(color:--d-muted)" aria-hidden="true" /></Link>
          </div>
        </div>
      </template>
    </div>
  </StudentLayout>
</template>
