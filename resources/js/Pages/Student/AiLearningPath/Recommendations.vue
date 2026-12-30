<script setup lang="ts">
// AI Recommendations (STU-015): own scores -> gaps -> proposals -> accept or dismiss -> a plan that ticks itself off.
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ArrowRight, Check, LoaderCircle, Plus, RotateCcw, Sparkles, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { request } from '@/lab/api'
import { canOpen } from '@/Components/Student/studentNav'
import { bad, heading, panel } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when, type Text } from '@/Components/Student/Lab/work'
import { KHMER_MONTHS } from '@/composables/cambodiaTime'

interface Card extends Text { key: string; kind: 'lesson' | 'quiz' | 'skill' | 'assignment' | 'lab'; href: string; course: Text | null; why: Text; minutes: number | null }
interface Gap extends Text { area: string; kind: string; score: number; target: number; count: number; weak: (Text & { score: number; href: string })[] }
interface Advice {
  gaps: Gap[]; target: number; proposals: Card[]; dismissed: Card[]; plan: (Card & { id: number; plan_on: string })[]; done: (Card & { id: number; done_at: string })[]
  note: { html: string; at: string; provider: string } | null; today: string; has_courses: boolean
}
const props = defineProps<{ advice: Advice }>()
const now = ref(props.advice)
const IMAGE = { lesson: 'lesson', quiz: 'quiz', skill: 'practice', assignment: 'assignment', lab: 'lab' }
const kindName = (card: Card) => ({ lesson: t('មេរៀន', 'Lesson'), quiz: t('កម្រងសំណួរ', 'Quiz'), skill: t('អនុវត្តជំនាញ', 'Skill practice'), assignment: t('កិច្ចការ', 'Assignment'), lab: t('បន្ទប់អនុវត្ត', 'Lab') })[card.kind]
const about = (card: Card) => [card.course ? say(card.course) : kindName(card), card.minutes ? t(`${card.minutes} នាទី`, `${card.minutes} min`) : ''].filter(Boolean).join(' · ')

const TABS = ['next', 'plan', 'done'] as const
type Tab = typeof TABS[number]
const tab = ref<Tab>(TABS.find(key => key === new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search).get('tab')) ?? 'next')
const open = (key: Tab) => {
  tab.value = key
  const url = new URL(window.location.href)
  key === 'next' ? url.searchParams.delete('tab') : url.searchParams.set('tab', key)
  window.history.replaceState(window.history.state, '', url)
}
const tabs = computed(() => [
  { key: 'next' as Tab, name: t('ណែនាំ', 'Recommended'), count: now.value.proposals.length },
  { key: 'plan' as Tab, name: t('ផែនការរៀន', 'Study plan'), count: now.value.plan.length },
  { key: 'done' as Tab, name: t('បានធ្វើ', 'Done'), count: now.value.done.length },
])
const below = computed(() => now.value.gaps.filter(gap => gap.score < gap.target || gap.weak.length))
const facts = computed(() => [
  { name: t('ចំណុចខ្វះ', 'Gaps'), value: below.value.length },
  { name: t('ក្នុងផែនការ', 'In plan'), value: now.value.plan.length },
  { name: t('បានធ្វើ', 'Done'), value: now.value.done.length },
])

// ── Answers ──
const busy = ref('')
const problem = ref('')
const said = ref('')
const change = async (key: string, path: string, method: 'POST' | 'PATCH', body: object, after = '') => {
  if (busy.value) return
  busy.value = key
  problem.value = ''
  said.value = ''
  try {
    now.value = (await request<{ advice: Advice }>(`/student/ai-path/recommended${path}`, method, body)).advice
    said.value = after
    router.flushAll()
    router.replace({ props: (before: any) => ({ ...before, advice: now.value }), preserveState: true, preserveScroll: true })
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = '' }
}
const answer = (key: string, status: 'accepted' | 'dismissed' | 'open', after = '') => change(key, '/answer', 'POST', { key, status }, after)
const move = (row: { id: number; key: string }, day: string) => { if (day) void change(row.key, `/${row.id}`, 'PATCH', { day }) }

// ── Plan by day ──
const dayName = (day: string) => {
  const gap = Math.round((Date.parse(day) - Date.parse(now.value.today)) / 86400000)
  if (gap === 0) return t('ថ្ងៃនេះ', 'Today')
  if (gap === 1) return t('ថ្ងៃស្អែក', 'Tomorrow')
  const date = new Date(`${day}T00:00:00Z`)
  return isKm() ? `${date.getUTCDate()} ${KHMER_MONTHS[date.getUTCMonth()]}` : date.toLocaleDateString('en-GB', { timeZone: 'UTC', weekday: 'short', day: 'numeric', month: 'short' })
}
const days = computed(() => {
  const late = now.value.plan.filter(row => row.plan_on < now.value.today)
  const groups = [...new Set(now.value.plan.filter(row => row.plan_on >= now.value.today).map(row => row.plan_on))].sort().map(day => ({ key: day, name: dayName(day), late: false, rows: now.value.plan.filter(row => row.plan_on === day) }))
  return late.length ? [{ key: 'late', name: t('ហួសថ្ងៃ', 'Overdue'), late: true, rows: late }, ...groups] : groups
})
const latest = computed(() => { const date = new Date(`${now.value.today}T00:00:00Z`); date.setUTCDate(date.getUTCDate() + 80); return date.toISOString().slice(0, 10) })

// ── The AI's summary ──
const page = usePage<any>()
const mayUseAi = computed(() => canOpen('/student/ai-tutor/chat', page.props.student_permissions ?? null))
const writing = ref(false)
const noteProblem = ref('')
const write = async () => {
  if (writing.value) return
  writing.value = true
  noteProblem.value = ''
  try {
    now.value = { ...now.value, note: (await request<{ note: Advice['note'] }>('/student/ai-path/recommended/note', 'POST', { lang: isKm() ? 'km' : 'en' })).note }
    router.flushAll()
  } catch (error) { noteProblem.value = (error as Error).message } finally { writing.value = false }
}
const showHidden = ref(false)
</script>

<template>
  <StudentLayout :title="t('ការណែនាំពី AI', 'AI Recommendations')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-advice>
      <header class="flex flex-wrap items-center justify-between gap-x-10 gap-y-6 pb-7 pt-2">
        <div class="flex min-w-0 items-center gap-4"><img :src="glyph('hint')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0"><h1 class="text-[28px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('ការណែនាំពី AI', 'AI Recommendations') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ផ្អែកលើពិន្ទុ និងមេរៀនពិតរបស់អ្នក', 'Based on your own scores and lessons') }}</p></div></div>
        <dl class="grid w-full grid-cols-3 gap-x-4 sm:flex sm:w-auto sm:gap-x-10" data-facts><div v-for="fact in facts" :key="fact.name"><dd class="text-[22px] font-light leading-snug tabular-nums sm:text-[28px]">{{ fact.value }}</dd><dt class="whitespace-nowrap text-[12px] leading-snug text-(color:--d-muted) sm:text-[13px]">{{ fact.name }}</dt></div></dl>
      </header>

      <div class="grid gap-5" :class="mayUseAi && 'lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]'">
        <section :class="panel" data-gaps>
          <h2 :class="heading">{{ t('ជំនាញរបស់អ្នក ធៀបនឹងពិន្ទុជាប់', 'Your skills against the pass mark') }}</h2>
          <ul v-if="now.gaps.length" class="mt-4 space-y-5">
            <li v-for="gap in now.gaps" :key="gap.area" :data-gap="gap.area">
              <div class="flex items-baseline justify-between gap-4"><span class="min-w-0 truncate text-[15px] leading-relaxed">{{ say(gap) }}</span><span class="shrink-0 text-[15px] tabular-nums">{{ gap.score }}%</span></div>
              <div class="relative mt-1.5 h-2 rounded-full bg-(--d-raised)" role="img" :aria-label="t(`បាន ${gap.score}% ពិន្ទុជាប់ ${gap.target}%`, `${gap.score}%, pass mark ${gap.target}%`)"><div class="h-full rounded-full" :class="gap.score < gap.target ? 'bg-(--d-accent-fill)' : 'bg-(--d-done)'" :style="{ width: `${gap.score}%` }"></div><span class="absolute -inset-y-1 w-0.5 bg-(--d-ink)" :style="{ left: `${gap.target}%` }"></span></div>
              <p class="mt-1.5 text-[13px] leading-relaxed text-(color:--d-muted)"><template v-if="gap.weak.length">{{ t('ត្រូវពង្រឹង៖', 'To strengthen:') }} <template v-for="(row, i) in gap.weak" :key="row.href">{{ i ? ', ' : '' }}<Link :href="row.href" class="text-(color:--d-ink) underline decoration-(--d-line-strong) underline-offset-4 hover:decoration-(--d-ink)">{{ say(row) }}</Link> {{ row.score }}%</template></template><template v-else>{{ t(`លើសពិន្ទុជាប់ ${gap.target}%`, `Above the pass mark of ${gap.target}%`) }}</template></p>
            </li>
          </ul>
          <div v-else class="py-8 text-center" data-no-gaps><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('មិនទាន់មានពិន្ទុ។ ធ្វើកម្រងសំណួរ ឬអនុវត្តជំនាញមួយ ដើម្បីដឹងចំណុចខ្វះ។', 'No scores yet. Take a quiz or a skill practice to find your gaps.') }}</p><Link href="/student/skill-practice" class="dash-outline mt-4 h-11 px-5 text-sm">{{ t('អនុវត្តជំនាញ', 'Skill practice') }}</Link></div>
        </section>

        <section v-if="mayUseAi" :class="[panel, 'flex flex-col']" data-note>
          <div class="flex items-center gap-3"><img :src="glyph('ai')" alt="" width="32" height="32" class="size-8" /><h2 :class="heading">{{ t('AI សង្ខេបឲ្យអ្នក', 'The AI’s summary') }}</h2></div>
          <div v-if="now.note" class="note mt-3 text-[15px] leading-[1.85]" data-note-text v-html="now.note.html"></div>
          <p v-else class="mt-3 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('AI អានពិន្ទុ និងវឌ្ឍនភាពរបស់អ្នក ហើយប្រាប់ថាគួរធ្វើអ្វីមុន។ ឈ្មោះរបស់អ្នកមិនត្រូវបានផ្ញើទេ។', 'The AI reads your scores and progress and says what to do first. Your name is not sent.') }}</p>
          <p v-if="noteProblem" role="alert" :class="['mt-3 text-sm leading-relaxed', bad]">{{ noteProblem }}</p>
          <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-5"><span class="text-[13px] text-(color:--d-muted)">{{ now.note ? when(now.note.at) : '' }}</span><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :disabled="writing || (!now.gaps.length && !now.proposals.length)" data-write @click="write"><LoaderCircle v-if="writing" class="size-4 animate-spin" aria-hidden="true" /><Sparkles v-else class="size-4" aria-hidden="true" />{{ writing ? t('កំពុងវិភាគ…', 'Analysing…') : now.note ? t('វិភាគម្តងទៀត', 'Analyse again') : t('ឲ្យ AI វិភាគ', 'Let the AI analyse') }}</button></div>
        </section>
      </div>

      <div class="mt-8 flex flex-wrap items-end justify-between gap-x-8 border-b border-(--d-line)"><div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="open(row.key)">{{ row.name }} <span class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div></div>
      <p v-if="problem" role="alert" :class="['mt-4 text-sm leading-relaxed', bad]" data-problem>{{ problem }}</p>
      <p v-else-if="said" role="status" class="mt-4 text-sm leading-relaxed text-(color:--d-done)" data-said>{{ said }}</p>

      <template v-if="tab === 'next'">
        <ul v-if="now.proposals.length" class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          <li v-for="card in now.proposals" :key="card.key" class="flex min-w-0 flex-col rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5" :data-card="card.key">
            <div class="flex min-w-0 gap-3.5"><img :src="glyph(IMAGE[card.kind])" alt="" width="40" height="40" class="size-10 shrink-0" /><div class="min-w-0"><h3 class="line-clamp-2 text-[16px] font-medium leading-relaxed"><Link :href="card.href" class="hover:underline hover:underline-offset-4">{{ say(card) }}</Link></h3><p class="flex text-sm leading-relaxed text-(color:--d-muted)"><span class="truncate">{{ card.course ? say(card.course) : kindName(card) }}</span><span v-if="card.minutes" class="shrink-0 whitespace-pre"> · {{ t(`${card.minutes} នាទី`, `${card.minutes} min`) }}</span></p></div></div>
            <p class="mb-5 mt-3.5 text-[15px] leading-relaxed" data-reason>{{ say(card.why) }}</p>
            <div class="mt-auto flex gap-2.5"><button type="button" class="dash-solid h-11 flex-1 cursor-pointer px-4 text-sm disabled:opacity-60" :disabled="!!busy" data-accept @click="answer(card.key, 'accepted', t('បានដាក់ក្នុងផែនការរៀន', 'Added to your study plan'))"><LoaderCircle v-if="busy === card.key" class="size-4 animate-spin" aria-hidden="true" /><Plus v-else class="size-4" aria-hidden="true" />{{ t('ដាក់ក្នុងផែនការ', 'Add to plan') }}</button><button type="button" class="dash-outline h-11 cursor-pointer px-4 text-sm disabled:opacity-60" :disabled="!!busy" data-dismiss @click="answer(card.key, 'dismissed')">{{ t('មិនយក', 'Dismiss') }}</button></div>
          </li>
        </ul>
        <div v-else class="empty" data-none><p class="text-lg leading-relaxed">{{ now.has_courses ? t('មិនមានការណែនាំថ្មីទេ', 'Nothing new to recommend') : t('អ្នកមិនទាន់មានវគ្គសិក្សា', 'You have no course yet') }}</p><button v-if="now.plan.length" type="button" class="dash-solid mt-5 h-11 cursor-pointer px-6 text-sm" @click="open('plan')">{{ t('មើលផែនការរៀន', 'See the study plan') }}</button><Link v-else :href="now.has_courses ? '/student/my-courses/enrolled' : '/student/browse'" class="dash-solid mt-5 h-11 px-6 text-sm">{{ now.has_courses ? t('ទៅវគ្គសិក្សារបស់ខ្ញុំ', 'Go to my courses') : t('រកវគ្គសិក្សា', 'Find a course') }}</Link></div>
        <div v-if="now.dismissed.length" class="mt-6" data-dismissed><button type="button" class="min-h-10 cursor-pointer text-sm text-(color:--d-muted) underline underline-offset-4 hover:text-(color:--d-ink)" :aria-expanded="showHidden" @click="showHidden = !showHidden">{{ t(`មិនយក ${now.dismissed.length}`, `${now.dismissed.length} dismissed`) }}</button><ul v-if="showHidden" class="mt-3 divide-y divide-(--d-line) rounded-[28px] border border-(--d-line) bg-(--d-panel)"><li v-for="card in now.dismissed" :key="card.key" class="flex min-w-0 items-center gap-4 px-5 py-3"><span class="min-w-0 flex-1 truncate text-[15px] leading-relaxed">{{ say(card) }} <span class="text-(color:--d-muted)">· {{ about(card) }}</span></span><button type="button" class="inline-flex h-10 shrink-0 cursor-pointer items-center gap-2 px-2 text-sm hover:underline" :disabled="!!busy" data-restore @click="answer(card.key, 'open')"><RotateCcw class="size-4" aria-hidden="true" />{{ t('យកមកវិញ', 'Bring back') }}</button></li></ul></div>
      </template>

      <template v-else-if="tab === 'plan'">
        <div v-if="days.length" class="mt-6 space-y-6">
          <section v-for="group in days" :key="group.key" :data-day="group.key"><h2 class="mb-2.5 text-[15px] leading-relaxed" :class="group.late ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ group.name }}</h2>
            <ul class="divide-y divide-(--d-line) rounded-[28px] border border-(--d-line) bg-(--d-panel)">
              <li v-for="row in group.rows" :key="row.key" class="flex min-w-0 flex-wrap items-center gap-x-4 gap-y-3 px-5 py-4" :data-plan="row.key">
                <img :src="glyph(IMAGE[row.kind])" alt="" width="36" height="36" class="size-9 shrink-0" />
                <span class="min-w-0 flex-1 basis-[220px]"><span class="block truncate text-[16px] leading-relaxed">{{ say(row) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ about(row) }} · {{ say(row.why) }}</span></span>
                <span class="flex items-center gap-2.5 max-sm:w-full"><label><span class="sr-only">{{ t('ប្តូរថ្ងៃ', 'Change the day') }}</span><input type="date" :value="row.plan_on" :min="now.today" :max="latest" class="h-11 rounded-xl border border-(--d-line) bg-transparent px-3 text-sm outline-none hover:border-(--d-line-strong) focus:border-(--d-accent) dark:[color-scheme:dark]" :disabled="!!busy" data-move @change="move(row, ($event.target as HTMLInputElement).value)" /></label><Link :href="row.href" class="dash-solid h-11 px-5 text-sm max-sm:flex-1" data-start>{{ t('ចាប់ផ្តើម', 'Start') }}<ArrowRight class="size-4" aria-hidden="true" /></Link><button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-xl text-(color:--d-muted) hover:text-(color:--d-ink)" :title="t('ដកចេញពីផែនការ', 'Take out of the plan')" :aria-label="t('ដកចេញពីផែនការ', 'Take out of the plan')" :disabled="!!busy" data-take-out @click="answer(row.key, 'open')"><LoaderCircle v-if="busy === row.key" class="size-4 animate-spin" aria-hidden="true" /><X v-else class="size-[18px]" aria-hidden="true" /></button></span>
              </li>
            </ul>
          </section>
          <p class="text-sm leading-relaxed text-(color:--d-muted)">{{ t('ពេលអ្នករៀនចប់ ឬប្រឡងជាប់ វាផ្លាស់ទៅ «បានធ្វើ» ដោយខ្លួនឯង។', 'When you finish the lesson or pass, it moves to Done by itself.') }}</p>
        </div>
        <div v-else class="empty"><p class="text-lg leading-relaxed">{{ t('ផែនការរៀននៅទទេ', 'Your study plan is empty') }}</p><button type="button" class="dash-solid mt-5 h-11 cursor-pointer px-6 text-sm" @click="open('next')">{{ t('មើលការណែនាំ', 'See the recommendations') }}</button></div>
      </template>

      <template v-else>
        <ul v-if="now.done.length" class="mt-6 divide-y divide-(--d-line) rounded-[28px] border border-(--d-line) bg-(--d-panel)"><li v-for="row in now.done" :key="row.id" class="flex min-w-0 items-center gap-4 px-5 py-4" :data-done="row.key"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-(--d-done) text-(color:--d-panel)"><Check class="size-4" aria-hidden="true" /></span><span class="min-w-0 flex-1"><Link :href="row.href" class="block truncate text-[16px] leading-relaxed hover:underline hover:underline-offset-4">{{ say(row) }}</Link><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ about(row) }}</span></span><span class="shrink-0 text-[13px] text-(color:--d-muted)">{{ when(row.done_at, false) }}</span></li></ul>
        <div v-else class="empty"><p class="text-lg leading-relaxed">{{ t('មិនទាន់មានអ្វីបានធ្វើពីផែនការទេ', 'Nothing from the plan is done yet') }}</p><button type="button" class="dash-solid mt-5 h-11 cursor-pointer px-6 text-sm" @click="open(now.plan.length ? 'plan' : 'next')">{{ now.plan.length ? t('មើលផែនការរៀន', 'See the study plan') : t('មើលការណែនាំ', 'See the recommendations') }}</button></div>
      </template>
    </div>
  </StudentLayout>
</template>

<style scoped>
.empty { margin-top: 24px; border: 1px solid var(--d-line); border-radius: 28px; background: var(--d-panel); padding: 56px 20px; text-align: center; }
.note :deep(p) { margin-bottom: .6em; }
.note :deep(ol), .note :deep(ul) { margin: .3em 0 .6em; padding-left: 1.4em; list-style: decimal; }
.note :deep(ul) { list-style: disc; }
.note :deep(strong) { font-weight: 600; }
</style>
