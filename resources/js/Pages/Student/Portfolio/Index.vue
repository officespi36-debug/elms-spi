<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Plus, Search } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import ProjectCard from '@/Components/Student/Portfolio/ProjectCard.vue'
import type { Card, Shown } from '@/Components/Student/Portfolio/project'
import { glyph, points, say, t, when, type Text } from '@/Components/Student/Lab/work'

interface Other {
  assignments: { id: number; title: string; course: Text | null; at: string; status: string; score: number | null; href: string | null }[]
  labs: { id: number; title: string; tool: Text | null; at: string; href: string }[]
  skills: { id: number; title: Text; percent: number; at: string; href: string | null }[]
}
const props = defineProps<{ projects: Card[]; showcase: Shown[]; other: Other }>()

const TABS = ['mine', 'drafts', 'submitted', 'review', 'showcase', 'other'] as const
type Tab = typeof TABS[number]
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)
const tab = ref<Tab>(TABS.find(key => key === address.get('tab')) ?? 'mine')
const find = ref('')
watch(tab, () => {
  find.value = ''
  const url = new URL(window.location.href)
  tab.value === 'mine' ? url.searchParams.delete('tab') : url.searchParams.set('tab', tab.value)
  window.history.replaceState(window.history.state, '', url)
})

const lists = computed<Record<Exclude<Tab, 'showcase' | 'other'>, Card[]>>(() => ({
  mine: props.projects,
  drafts: props.projects.filter(row => row.status === 'draft'),
  submitted: props.projects.filter(row => row.status === 'submitted'),
  review: props.projects.filter(row => row.status === 'changes' || row.status === 'approved'),
}))
const rows = computed(() => [
  ...props.other.assignments.map(row => ({ key: `a${row.id}`, image: glyph('assignment'), title: row.title, info: say(row.course), at: row.at, mark: row.score === null ? '' : points(row.score), href: row.href })),
  ...props.other.labs.map(row => ({ key: `l${row.id}`, image: glyph('lab'), title: row.title, info: say(row.tool), at: row.at, mark: '', href: row.href as string | null })),
  ...props.other.skills.map(row => ({ key: `s${row.id}`, image: glyph('target'), title: say(row.title), info: t('លំហាត់ជំនាញ', 'Skill practice'), at: row.at, mark: `${row.percent}%`, href: row.href })),
].sort((a, b) => (b.at ?? '').localeCompare(a.at ?? '')))
const tabs = computed(() => [
  { key: 'mine' as Tab, name: t('គម្រោងរបស់ខ្ញុំ', 'My projects'), count: props.projects.length },
  { key: 'drafts' as Tab, name: t('ព្រាង', 'Drafts'), count: lists.value.drafts.length },
  { key: 'submitted' as Tab, name: t('បានដាក់ស្នើ', 'Submitted'), count: lists.value.submitted.length },
  { key: 'review' as Tab, name: t('ពិនិត្យរួច', 'Reviewed'), count: lists.value.review.length },
  { key: 'showcase' as Tab, name: t('បង្ហាញស្នាដៃ', 'Showcase'), count: props.showcase.length },
  { key: 'other' as Tab, name: t('ស្នាដៃផ្សេងទៀត', 'Other work'), count: rows.value.length },
])
const cards = computed<Card[]>(() => (tab.value === 'other' ? [] : tab.value === 'showcase' ? props.showcase : lists.value[tab.value])
  .filter(row => find.value.toLowerCase().split(/\s+/).every(word => [row.title, row.summary, row.course?.km, row.course?.en, (row as Shown).by?.km, (row as Shown).by?.en].join(' ').toLowerCase().includes(word))))
const nothing = computed(() => find.value ? t('រកមិនឃើញគម្រោងទេ', 'No project found') : ({
  mine: t('អ្នកមិនទាន់មានគម្រោងទេ', 'You have no projects yet'),
  drafts: t('មិនមានគម្រោងព្រាងទេ', 'No drafts'),
  submitted: t('មិនមានគម្រោងរង់ចាំគ្រូទេ', 'Nothing is waiting for a teacher'),
  review: t('គ្រូមិនទាន់ពិនិត្យគម្រោងណាមួយទេ', 'No project has been reviewed yet'),
  showcase: t('មិនទាន់មានស្នាដៃដែលបានអនុម័តទេ', 'No approved projects yet'),
  other: '',
})[tab.value])
</script>

<template>
  <StudentLayout :title="t('សំណុំស្នាដៃ', 'Project Portfolio')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-portfolio>
      <header class="flex flex-wrap items-center justify-between gap-x-10 gap-y-5 pb-6 pt-2">
        <div class="flex min-w-0 items-center gap-4"><img :src="glyph('portfolio')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0"><h1 class="text-[28px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('សំណុំស្នាដៃ', 'Project Portfolio') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('បង្កើតគម្រោង ប្រគល់ជូនគ្រូ ហើយបង្ហាញស្នាដៃដែលបានអនុម័ត', 'Create a project, hand it in and show the work your teacher approved') }}</p></div></div>
        <Link href="/student/portfolio/new" class="dash-solid h-12 px-6 text-[15px] max-sm:w-full" data-new><Plus class="size-[18px]" aria-hidden="true" />{{ t('បង្កើតគម្រោង', 'New project') }}</Link>
      </header>

      <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3 border-b border-(--d-line)">
        <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="-mb-px flex max-w-full gap-6 overflow-x-auto [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>
        <label v-if="tab === 'mine' || tab === 'showcase'" class="relative mb-2.5 block w-full md:w-72"><span class="sr-only">{{ t('ស្វែងរកគម្រោង', 'Search projects') }}</span><Search class="pointer-events-none absolute left-4 top-3 size-[18px] text-(color:--d-muted)" aria-hidden="true" /><input v-model.trim="find" type="search" :placeholder="t('ស្វែងរកគម្រោង', 'Search projects')" class="h-11 w-full rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-11 pr-4 text-[15px] outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent)" data-find /></label>
      </div>

      <template v-if="tab === 'other'">
        <ul v-if="rows.length" class="mt-6 divide-y divide-(--d-line) overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel)" data-other>
          <li v-for="row in rows" :key="row.key"><component :is="row.href ? Link : 'div'" :href="row.href ?? undefined" class="flex min-w-0 items-center gap-4 px-5 py-4" :class="row.href && 'hover:bg-(--d-raised)/50'"><img :src="row.image" alt="" width="36" height="36" class="size-9 shrink-0" /><span class="min-w-0 flex-1"><span class="block truncate text-[16px] leading-relaxed">{{ row.title }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.info, when(row.at, false)].filter(Boolean).join(' · ') }}</span></span><span v-if="row.mark" class="shrink-0 text-[17px] tabular-nums">{{ row.mark }}</span><ArrowRight v-if="row.href" class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></component></li>
        </ul>
        <p v-else class="mt-6 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center text-lg leading-relaxed">{{ t('កិច្ចការ ការអនុវត្ត និងលំហាត់ដែលអ្នកធ្វើរួច នឹងបង្ហាញនៅទីនេះ', 'Assignments, lab work and exercises you finish appear here') }}</p>
      </template>
      <ul v-else-if="cards.length" class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4" data-cards><ProjectCard v-for="row in cards" :key="row.id" :project="row" :show="tab === 'showcase' ? (row as Shown) : undefined" /></ul>
      <div v-else class="mt-6 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center" data-none><img :src="glyph(tab === 'showcase' ? 'showcase' : 'portfolio')" alt="" width="56" height="56" class="mx-auto size-14" /><p class="mt-4 text-lg leading-relaxed">{{ nothing }}</p><Link v-if="!find && tab === 'mine'" href="/student/portfolio/new" class="dash-outline mt-5 h-11 px-5 text-sm"><Plus class="size-4" aria-hidden="true" />{{ t('បង្កើតគម្រោងដំបូង', 'Create your first project') }}</Link></div>
    </div>
  </StudentLayout>
</template>
