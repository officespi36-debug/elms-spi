<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowLeft, Check, ChevronRight, LoaderCircle, RotateCcw, Search } from 'lucide-vue-next'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import StatusMark from '@/Components/Student/Lab/StatusMark.vue'
import ProjectBody from '@/Components/Student/Portfolio/ProjectBody.vue'
import ProjectStatus from '@/Components/Student/Portfolio/ProjectStatus.vue'
import ReviewList from '@/Components/Student/Portfolio/ReviewList.vue'
import type { Card, Project, Review } from '@/Components/Student/Portfolio/project'
import { bad, field, heading, label, panel } from '@/Components/Student/Lab/Tools/ui'
import { glyph, labImage, say, t, when, type SentStatus, type Text } from '@/Components/Student/Lab/work'
import { request } from '@/lab/api'

const DiagramPreview = defineAsyncComponent(() => import('@/Components/Student/Lab/DiagramPreview.vue'))

type Student = Text & { code: string | null }
interface LabRow { id: number; student: Student; course: (Text & { id: number }) | null; tool: string; lab: Text; exercise: Text | null; title: string; status: SentStatus; score: number | null; submitted_at: string }
interface LabWork extends LabRow { language: string; text: string; output: string | null; note: string | null; runs: number; sends: number; feedback: string | null; steps: Text[] }
type ProjectRow = Card & { student: Student }
type ProjectWork = ProjectRow & Project & { reviews: Review[] }
const props = defineProps<{ courses: (Text & { id: number })[]; labs: LabRow[]; projects: ProjectRow[] }>()

const labs = ref(props.labs)
const projects = ref(props.projects)
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)
const waitingOf = (rows: { status: string }[]) => rows.filter(row => row.status === 'submitted').length
const tab = ref<'labs' | 'projects'>(address.get('tab') === 'projects' || (!address.get('tab') && !waitingOf(props.labs) && waitingOf(props.projects)) ? 'projects' : 'labs')
const course = ref<number | ''>('')
const only = ref(false)
const find = ref('')
const rows = computed<(LabRow | ProjectRow)[]>(() => (tab.value === 'labs' ? labs.value : projects.value).filter(row =>
  (course.value === '' || row.course?.id === course.value) && (!only.value || row.status === 'submitted')
  && find.value.toLowerCase().split(/\s+/).every(word => [row.title, row.student.km, row.student.en, row.student.code].join(' ').toLowerCase().includes(word))))
const tabs = computed(() => [
  { key: 'labs' as const, name: t('ការអនុវត្ត', 'Lab work'), count: waitingOf(labs.value) },
  { key: 'projects' as const, name: t('គម្រោង', 'Projects'), count: waitingOf(projects.value) },
])

// ── One piece of work ──
const lab = ref<LabWork | null>(null)
const project = ref<ProjectWork | null>(null)
const opening = ref<number | null>(null)
const busy = ref('')
const problem = ref('')
const done = ref('')
const score = ref<number | ''>('')
const words = ref('')
const shown = computed(() => lab.value ?? project.value)
const place = (open: number | null) => {
  const url = new URL(window.location.href)
  url.searchParams.set('tab', tab.value)
  open ? url.searchParams.set('open', String(open)) : url.searchParams.delete('open')
  window.history.replaceState(window.history.state, '', url)
}
const close = () => { lab.value = project.value = null; problem.value = done.value = ''; place(null) }
watch(tab, close)
const open = async (id: number) => {
  opening.value = id
  problem.value = done.value = ''
  const kind = tab.value
  try {
    const { work } = await request<{ work: any }>(`/teacher/practice-work/${kind}/${id}`)
    if (opening.value !== id || tab.value !== kind) return
    if (kind === 'labs') { lab.value = work; score.value = work.score ?? ''; words.value = work.feedback ?? '' } else { project.value = work; words.value = '' }
    place(id)
    window.scrollTo({ top: 0 })
  } catch (error) { problem.value = (error as Error).message; place(null) } finally { if (opening.value === id) opening.value = null }
}
if (Number(address.get('open'))) void open(Number(address.get('open')))

const send = async (decision: string) => {
  if (busy.value || !shown.value) return
  problem.value = done.value = ''
  if (decision === 'graded' && (score.value === '' || score.value < 0 || score.value > 100)) { problem.value = t('សូមដាក់ពិន្ទុពី 0 ដល់ 100', 'Give a score from 0 to 100'); return }
  if ((decision === 'returned' || decision === 'changes') && !words.value.trim()) { problem.value = t('សូមសរសេរអ្វីដែលត្រូវកែ', 'Write what has to change'); return }
  busy.value = decision
  try {
    if (lab.value) {
      const { work } = await request<{ work: LabWork }>(`/teacher/practice-work/labs/${lab.value.id}`, 'PUT', { decision, score: decision === 'graded' ? score.value : null, feedback: words.value.trim() || null, seen: lab.value.sends })
      lab.value = work
      labs.value = labs.value.map(row => (row.id === work.id ? { ...row, status: work.status, score: work.score } : row))
    } else {
      const { work } = await request<{ work: ProjectWork }>(`/teacher/practice-work/projects/${project.value!.id}`, 'PUT', { decision, comment: words.value.trim() || null })
      project.value = work
      words.value = ''
      projects.value = projects.value.map(row => (row.id === work.id ? { ...row, status: work.status } : row))
    }
    done.value = t('បានផ្ញើជូននិស្សិត', 'Sent to the student')
    router.reload({ only: ['teacher_inbox', 'labs', 'projects'] })
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = '' }
}
const next = computed(() => rows.value.find(row => row.status === 'submitted' && row.id !== shown.value?.id))
</script>

<template>
  <TeacherLayout :title="t('ការអនុវត្ត និងគម្រោង', 'Lab Work & Projects')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-practice-work>
      <header class="flex items-center gap-4 pb-5"><img :src="glyph('lab')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><h1 class="min-w-0 text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('ការអនុវត្ត និងគម្រោង', 'Lab work and projects') }}</h1></header>

      <template v-if="!shown">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3 border-b border-(--d-line)">
          <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 cursor-pointer whitespace-nowrap border-b-2 text-[15px]" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span v-if="row.count" class="ml-1 inline-grid h-6 min-w-6 place-items-center rounded-full bg-(--d-accent-fill) px-1.5 text-[13px] tabular-nums text-(color:--d-on-accent)">{{ row.count }}</span></button></div>
          <div class="mb-2.5 flex w-full flex-wrap items-center gap-3 md:w-auto">
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-[15px]"><input v-model="only" type="checkbox" class="size-[18px] accent-(--d-accent)" data-only />{{ t('តែការងាររង់ចាំ', 'Waiting only') }}</label>
            <select v-model="course" :aria-label="t('វគ្គសិក្សា', 'Course')" :class="[field, 'md:w-56!']"><option value="">{{ t('គ្រប់វគ្គ', 'All courses') }}</option><option v-for="row in courses" :key="row.id" :value="row.id">{{ say(row) }}</option></select>
            <label class="relative block w-full md:w-60"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="pointer-events-none absolute left-3.5 top-3 size-[18px] text-(color:--d-muted)" aria-hidden="true" /><input v-model.trim="find" type="search" :placeholder="t('ឈ្មោះនិស្សិត ឬការងារ', 'Student or work')" :class="[field, 'pl-10!']" /></label>
          </div>
        </div>
        <p v-if="problem" role="alert" :class="['mt-4 text-sm leading-relaxed', bad]">{{ problem }}</p>
        <ul v-if="rows.length" class="mt-5 divide-y divide-(--d-line) overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel)" data-rows>
          <li v-for="row in rows" :key="row.id"><button type="button" class="flex w-full min-w-0 cursor-pointer flex-wrap items-center gap-x-4 gap-y-1 px-5 py-4 text-left hover:bg-(--d-raised)/50" :data-row="row.id" @click="open(row.id)">
            <img :src="'tool' in row ? labImage(row.tool) : glyph('portfolio')" alt="" width="36" height="36" class="size-9 shrink-0" />
            <span class="min-w-0 flex-1"><span class="block truncate text-[16px] leading-relaxed">{{ say(row.student) }}<span v-if="row.student.code" class="ml-2 text-[13px] tabular-nums text-(color:--d-muted)">{{ row.student.code }}</span></span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.title, say(row.course), when(row.submitted_at)].filter(Boolean).join(' · ') }}</span></span>
            <span class="max-sm:w-full max-sm:pl-[52px]"><StatusMark v-if="'tool' in row" :status="row.status" :score="row.score" /><ProjectStatus v-else :status="row.status" /></span>
            <LoaderCircle v-if="opening === row.id" class="size-4 animate-spin max-sm:hidden" aria-hidden="true" /><ChevronRight v-else class="size-4 text-(color:--d-muted) max-sm:hidden" aria-hidden="true" />
          </button></li>
        </ul>
        <p v-else class="mt-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center text-[16px] leading-relaxed text-(color:--d-muted)" data-none>{{ find || only || course !== '' ? t('រកមិនឃើញការងារទេ', 'No work found') : tab === 'labs' ? t('និស្សិតមិនទាន់ប្រគល់ការងារអនុវត្តទេ', 'No student has handed in lab work yet') : t('និស្សិតមិនទាន់ប្រគល់គម្រោងទេ', 'No student has handed in a project yet') }}</p>
      </template>

      <template v-else>
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4"><button type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" data-back @click="close"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('បញ្ជីការងារ', 'All work') }}</button><button v-if="next" type="button" class="dash-outline h-10 cursor-pointer px-4 text-sm" data-next @click="open(next.id)">{{ t('ការងាររង់ចាំបន្ទាប់', 'Next waiting') }}<ChevronRight class="size-4" aria-hidden="true" /></button></div>
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]" data-detail>
          <div class="min-w-0 space-y-5">
            <section :class="panel"><div class="flex min-w-0 items-center gap-4"><img :src="lab ? labImage(lab.tool) : glyph('portfolio')" alt="" width="44" height="44" class="size-11 shrink-0" /><div class="min-w-0"><h2 class="text-[20px] font-medium leading-relaxed [overflow-wrap:anywhere]">{{ shown.title }}</h2><p class="text-[14px] leading-relaxed text-(color:--d-muted)">{{ [say(shown.student), shown.student.code, say(shown.course), when(shown.submitted_at)].filter(Boolean).join(' · ') }}</p></div></div>
              <p v-if="project?.summary" class="mt-5 text-[17px] leading-relaxed text-(color:--d-muted) [overflow-wrap:anywhere]">{{ project.summary }}</p>
              <ProjectBody v-if="project" :project="project" class="mt-5" />
              <p v-if="lab?.note" class="mt-5 whitespace-pre-wrap rounded-[14px] bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed [overflow-wrap:anywhere]" data-note>{{ lab.note }}</p>
            </section>
            <template v-if="lab">
              <section v-if="lab.exercise" :class="panel"><h3 :class="heading">{{ say(lab.exercise) }}</h3><ol class="mt-2 list-decimal space-y-1 pl-5 text-[15px] leading-relaxed text-(color:--d-muted)"><li v-for="(step, i) in lab.steps" :key="i">{{ say(step) }}</li></ol></section>
              <section v-if="lab.language === 'mermaid'" :class="[panel, 'h-[460px] overflow-hidden p-0!']"><DiagramPreview :source="lab.text" :name="lab.title" :t="t" /></section>
              <section :class="panel" data-work><h3 :class="heading">{{ t('ការងាររបស់និស្សិត', 'The student’s work') }}</h3><pre class="mt-3 max-h-[560px] overflow-auto whitespace-pre-wrap rounded-[14px] bg-(--d-raised)/60 p-4 text-[14px] leading-[1.75] [overflow-wrap:anywhere]" :class="lab.language === 'worksheet' && 'font-[inherit]'" tabindex="0">{{ lab.text }}</pre></section>
              <section v-if="lab.output && lab.output !== lab.text" :class="panel" data-output><h3 :class="heading">{{ t('លទ្ធផលពេលដំណើរការ', 'Output of the last run') }}</h3><pre class="mt-3 max-h-[420px] overflow-auto whitespace-pre-wrap rounded-[14px] bg-(--d-raised)/60 p-4 text-[14px] leading-[1.75] [overflow-wrap:anywhere]" tabindex="0">{{ lab.output }}</pre></section>
              <p v-else-if="lab.output === '' && lab.language !== 'mermaid'" class="px-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('កម្មវិធីដំណើរការ ប៉ុន្តែមិនបានបង្ហាញលទ្ធផលអ្វីទេ', 'The program ran but printed nothing') }}</p>
              <p v-else-if="lab.output === null && !['worksheet', 'mermaid'].includes(lab.language)" class="px-1 text-[15px] leading-relaxed text-(color:--d-muted)" data-no-output>{{ t('និស្សិតបានកែកូដក្រោយពេលដំណើរការចុងក្រោយ ដូច្នេះមិនមានលទ្ធផលសម្រាប់កំណែនេះទេ', 'The code was changed after its last run, so there is no output for this version') }}</p>
            </template>
          </div>
          <aside class="min-w-0 space-y-5 xl:sticky xl:top-[84px]">
            <form :class="panel" class="space-y-4" @submit.prevent="send(lab ? 'graded' : 'approved')">
              <StatusMark v-if="lab" :status="lab.status" :score="lab.score" /><ProjectStatus v-else :status="project!.status" />
              <p v-if="lab" class="text-sm leading-relaxed text-(color:--d-muted)">{{ t(`ដំណើរការ ${lab.runs} ដង · ប្រគល់ ${lab.sends} ដង`, `${lab.runs} runs · handed in ${lab.sends} times`) }}</p>
              <p v-if="project?.status === 'changes'" class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('រង់ចាំនិស្សិតកែ ហើយប្រគល់ម្តងទៀត', 'Waiting for the student to change it and hand it in again') }}</p>
              <template v-else>
                <div v-if="lab"><label for="pw-score" :class="label">{{ t('ពិន្ទុ (0–100)', 'Score (0–100)') }}</label><input id="pw-score" v-model.number="score" type="number" min="0" max="100" step="0.5" inputmode="decimal" :class="[field, 'text-[20px]! tabular-nums']" /></div>
                <div><label for="pw-words" :class="label">{{ t('មតិជូននិស្សិត', 'Feedback to the student') }}</label><textarea id="pw-words" v-model="words" rows="5" maxlength="3000" :class="field"></textarea></div>
                <div class="grid gap-2.5"><button type="submit" class="dash-solid h-11 cursor-pointer px-5 text-sm" :disabled="!!busy" data-accept><LoaderCircle v-if="busy === 'graded' || busy === 'approved'" class="size-4 animate-spin" aria-hidden="true" /><Check v-else class="size-4" aria-hidden="true" />{{ lab ? t('ដាក់ពិន្ទុ', 'Save grade') : t('អនុម័ត', 'Approve') }}</button><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" :disabled="!!busy" data-return @click="send(lab ? 'returned' : 'changes')"><LoaderCircle v-if="busy === 'returned' || busy === 'changes'" class="size-4 animate-spin" aria-hidden="true" /><RotateCcw v-else class="size-4" aria-hidden="true" />{{ t('ឲ្យកែម្តងទៀត', 'Ask for changes') }}</button></div>
              </template>
              <p v-if="problem" role="alert" :class="['text-sm leading-relaxed', bad]">{{ problem }}</p><p v-else-if="done" role="status" class="text-sm leading-relaxed text-(color:--d-done)" data-done>{{ done }}</p>
            </form>
            <ReviewList v-if="project" :reviews="project.reviews" />
          </aside>
        </div>
      </template>
    </div>
  </TeacherLayout>
</template>
