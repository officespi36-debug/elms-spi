<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Check, ChevronDown, ChevronRight, ImagePlus, LoaderCircle, Plus, Search, SendHorizontal, X } from 'lucide-vue-next'
import { CATEGORIES, categoryName, type TicketRow } from '@/Components/Discussions/desk'
import { bad, field, label, plain, primary, text as quiet } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when, type Text } from '@/Components/Student/Lab/work'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { ownWords } from '@/lab/api'

type Ticket = TicketRow & { seen: boolean; picture: string | null; solved_at: string | null }
interface Faq { id: number; category: string; question: Text; answer: Text }
const props = defineProps<{ open: number | null; faqs: Faq[]; tickets: Ticket[] }>()
const quietly = { preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' } }

type View = 'home' | 'new'
const view = ref<View>('home')
const openId = ref(props.open ?? 0)
watch(() => props.open, id => { if (id) { openId.value = id; view.value = 'home' } })
const ticket = computed(() => props.tickets.find(row => row.id === openId.value) ?? null)
const go = (id: number) => { openId.value = id; view.value = 'home'; reply.reset(); reply.clearErrors(); history.replaceState(history.state, '', `/student/discussions/tickets${id ? `?open=${id}` : ''}`); window.scrollTo({ top: 0 }) }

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
const send = () => form.post('/student/discussions/tickets', { ...quietly, forceFormData: true, onSuccess: () => { setPicture(null); form.reset(); view.value = 'home' }, onError: errors => document.getElementById(`h-${Object.keys(errors)[0]}`)?.focus() })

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
      <section v-else-if="view === 'new'" class="mx-auto max-w-[760px]" data-new-form>
        <button type="button" class="-ml-2 inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl px-2 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" @click="view = 'home'"><ArrowLeft class="size-5" aria-hidden="true" />{{ t('ត្រឡប់', 'Back') }}</button>
        <h1 class="mt-3 text-[26px] font-light leading-[1.5] sm:text-[36px]">{{ t('ស្នើសុំជំនួយ', 'Ask for help') }}</h1><p :class="quiet">{{ t('សារទៅដល់ការិយាល័យជំនួយ។ អ្នកអាចតាមដានចម្លើយនៅទំព័រនេះ។', 'Your message goes to the support office. You follow the answer on this page.') }}</p>
        <form class="mt-7 space-y-6" novalidate @submit.prevent="send">
          <fieldset id="h-category" tabindex="-1" class="outline-none"><legend :class="label">{{ t('អំពីអ្វី?', 'What is it about?') }}</legend><div class="grid gap-3 sm:grid-cols-2"><label v-for="(_, key) in CATEGORIES" :key="key" class="flex min-h-14 cursor-pointer items-center gap-3.5 rounded-[14px] border bg-(--d-panel) px-4 text-[15px] transition-colors has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-(--d-accent)" :class="form.category === key ? 'border-(--d-accent)' : 'border-(--d-line) hover:border-(--d-line-strong)'"><input v-model="form.category" type="radio" name="category" :value="key" class="sr-only" /><img :src="glyph(KIND_ICONS[key])" alt="" width="26" height="26" class="size-[26px]" /><span class="flex-1">{{ categoryName(key) }}</span><Check v-if="form.category === key" class="size-5 text-(color:--d-accent)" aria-hidden="true" /></label></div><p v-if="wrong('category')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('category') }}</p></fieldset>
          <div><label for="h-subject" :class="label">{{ t('ប្រធានបទ', 'Subject') }}</label><input id="h-subject" v-model="form.subject" maxlength="200" autocomplete="off" :class="field" :aria-invalid="!!wrong('subject')" /><p v-if="wrong('subject')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('subject') }}</p></div>
          <div><label for="h-message" :class="label">{{ t('ពន្យល់បញ្ហា៖ អ្វីបានកើតឡើង នៅទំព័រណា និងពេលណា', 'Describe it: what happened, on which page and when') }}</label><textarea id="h-message" v-model="form.message" rows="6" maxlength="5000" :class="field" :aria-invalid="!!wrong('message')"></textarea><p v-if="wrong('message')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('message') }}</p></div>
          <div><p :class="label">{{ t('រូបថតអេក្រង់ (បើមាន)', 'Screenshot (optional)') }}</p><div v-if="preview" class="relative inline-block"><img :src="preview" alt="" class="max-h-52 rounded-xl border border-(--d-line)" /><button type="button" class="absolute right-2 top-2 grid size-9 cursor-pointer place-items-center rounded-full border border-(--d-line-strong) bg-(--d-panel)" :aria-label="t('ដករូបចេញ', 'Remove the picture')" @click="setPicture(null)"><X class="size-4" aria-hidden="true" /></button></div><label v-else class="inline-flex cursor-pointer has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-(--d-accent)" :class="plain"><input id="h-picture" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pick" /><ImagePlus class="size-4" aria-hidden="true" />{{ t('ជ្រើសរូប', 'Choose a picture') }}</label><p v-if="wrong('picture')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('picture') }}</p></div>
          <div class="flex flex-wrap gap-3 border-t border-(--d-line) pt-6"><button type="submit" :class="primary" :disabled="form.processing" data-send><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" /><SendHorizontal v-else class="size-4" aria-hidden="true" />{{ t('ផ្ញើសំណើ', 'Send request') }}</button><button type="button" :class="plain" :disabled="form.processing" @click="view = 'home'">{{ t('បោះបង់', 'Cancel') }}</button></div>
        </form>
      </section>

      <!-- Questions and my requests -->
      <template v-else>
        <header class="flex flex-wrap items-center gap-x-6 gap-y-4 pb-6 pt-2"><img :src="glyph('help')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0 flex-1 basis-60"><h1 class="text-[26px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('ជំនួយ និងការគាំទ្រ', 'Help & Support') }}</h1><p :class="quiet">{{ t('រកចម្លើយភ្លាម ឬសរសេរទៅការិយាល័យ', 'Find an answer now, or write to the office') }}</p></div><button type="button" :class="primary" data-new @click="view = 'new'"><Plus class="size-5" aria-hidden="true" />{{ t('ស្នើសុំជំនួយ', 'Ask for help') }}</button></header>
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
          <section class="p-5 sm:p-7" :class="card" data-faqs>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('hint')" alt="" width="34" height="34" class="size-[34px]" />{{ t('សំណួរដែលសួរញឹកញាប់', 'Common questions') }}</h2>
            <label class="relative mt-4 block"><span class="sr-only">{{ t('ស្វែងរកចម្លើយ', 'Search the answers') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="t('ស្វែងរក ឧទាហរណ៍៖ ពាក្យសម្ងាត់', 'Search, for example: password')" data-search /></label>
            <ul v-if="faqs.length" class="mt-2 divide-y divide-(--d-line)"><li v-for="row in faqs" :key="row.id"><h3><button type="button" class="flex min-h-14 w-full cursor-pointer items-center gap-4 py-3 text-left text-[16px] leading-relaxed" :aria-expanded="shown === row.id" :data-faq="row.id" @click="shown = shown === row.id ? 0 : row.id"><span class="min-w-0 flex-1">{{ say(row.question) }}</span><ChevronDown class="size-5 shrink-0 text-(color:--d-muted) transition-transform" :class="shown === row.id && 'rotate-180'" aria-hidden="true" /></button></h3><p v-if="shown === row.id" class="whitespace-pre-line pb-5 pr-9 text-[15px] leading-[1.85] text-(color:--d-muted) [overflow-wrap:anywhere]">{{ say(row.answer) }}</p></li></ul>
            <div v-else class="py-10 text-center"><p :class="quiet">{{ words ? t('រកមិនឃើញចម្លើយ', 'No answer found') : t('មិនទាន់មានសំណួរ', 'No questions yet') }}</p><button type="button" class="mt-4" :class="plain" @click="form.subject = words; view = 'new'">{{ t('សួរការិយាល័យ', 'Ask the office') }}</button></div>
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
