<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { glyph, t } from '@/Components/Student/Skill/skill'
import CoursesView from '@/Components/Student/Terminal/CoursesView.vue'
import MineView from '@/Components/Student/Terminal/MineView.vue'
import PathsView from '@/Components/Student/Terminal/PathsView.vue'
import PlayView from '@/Components/Student/Terminal/PlayView.vue'
import type { OtherLab, Path, Playground, Track } from '@/Components/Student/Terminal/lab'

// The terminal and its machines are only needed by a student who has not begun.
const FirstLab = defineAsyncComponent(() => import('@/Components/Student/Terminal/FirstLab.vue'))
const props = defineProps<{ tracks: Track[]; paths: Path[]; playgrounds: Playground[]; labs: OtherLab[]; last: string | null; xp: number }>()

const VIEWS = ['mine', 'courses', 'paths', 'play'] as const
type View = typeof VIEWS[number]
const names = computed<Record<View, string>>(() => ({ mine: t('ការរៀនរបស់ខ្ញុំ', 'My Learning'), courses: t('វគ្គទាំងអស់', 'All Courses'), paths: t('ផ្លូវសិក្សា', 'Learning Paths'), play: t('កន្លែងសាកសេរី', 'Playgrounds') }))
const pictures: Record<View, string> = { mine: 'progress', courses: 'courses', paths: 'guide', play: 'lab' }

// The address keeps the place, so that a link or a reload comes back to it.
const asked = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)
const begun = computed(() => props.tracks.some(row => row.items.some(item => item.state === 'passed' || item.state === 'open')))
const track = ref(props.tracks.find(row => row.key === asked.get('track'))?.key ?? props.tracks.find(row => row.items.some(item => item.slug === props.last))?.key ?? props.tracks[0].key)
const path = ref(props.paths.find(row => row.key === asked.get('path'))?.key ?? props.paths[0].key)
const view = ref<View>(VIEWS.find(row => row === asked.get('view')) ?? (asked.has('track') ? 'courses' : asked.has('path') ? 'paths' : 'mine'))
watch([view, track, path], () => {
  const url = new URL(window.location.href)
  url.search = ''
  url.searchParams.set('view', view.value)
  if (view.value === 'courses') url.searchParams.set('track', track.value)
  if (view.value === 'paths') url.searchParams.set('path', path.value)
  window.history.replaceState(window.history.state, '', url)
})
const openCourse = (key: string) => { track.value = key; view.value = 'courses' }
const openPath = (key: string) => { path.value = key; view.value = 'paths' }
</script>

<template>
  <StudentLayout :title="t('បន្ទប់អនុវត្ត Terminal', 'Terminal Lab')">
    <div class="mx-auto w-full max-w-[1240px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no">
      <Link href="/student/skill-practice" class="inline-flex min-h-11 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('អនុវត្តជំនាញ', 'Skill Practice') }}</Link>
      <header class="flex min-w-0 items-center gap-4 pb-5">
        <img :src="glyph('terminal')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
        <div class="min-w-0">
          <h1 class="text-[26px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('បន្ទប់អនុវត្ត Terminal', 'Terminal Lab') }}</h1>
          <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('Linux, បណ្តាញ, Git, Docker, Kubernetes និង DevOps លើម៉ាស៊ីនក្លែងធ្វើ', 'Linux, networks, Git, Docker, Kubernetes and DevOps on simulated machines') }}</p>
        </div>
      </header>

      <div class="mb-6 grid grid-cols-2 gap-x-6 border-b border-(--d-line) sm:flex sm:gap-x-7" role="group" :aria-label="t('ផ្នែក', 'Sections')" data-views>
        <button v-for="row in VIEWS" :key="row" type="button" class="view" :class="view === row && 'is-on'" :aria-pressed="view === row" :data-view="row" @click="view = row"><img :src="glyph(pictures[row])" alt="" width="22" height="22" class="size-[22px]" />{{ names[row] }}</button>
      </div>

      <template v-if="view === 'mine'">
        <MineView v-if="begun" :tracks="tracks" :last="last" :xp="xp" @course="openCourse" @all="view = 'courses'" />
        <FirstLab v-else :paths="paths" :tracks="tracks" @skip="view = 'courses'" @path="openPath" />
      </template>
      <CoursesView v-else-if="view === 'courses'" v-model="track" :tracks="tracks" />
      <PathsView v-else-if="view === 'paths'" v-model="path" :paths="paths" :tracks="tracks" />
      <PlayView v-else :playgrounds="playgrounds" :labs="labs" />

      <p class="mt-8 text-[13.5px] leading-relaxed text-(color:--d-muted)">{{ t('ម៉ាស៊ីនទាំងនេះជាការក្លែងធ្វើនៅក្នុង browser មិនមែនម៉ាស៊ីនមេពិតទេ ដូច្នេះអ្នកសាកអ្វីក៏បានដោយគ្មានគ្រោះថ្នាក់។', 'These machines are simulated in your browser, not real servers, so you can try anything safely.') }}</p>
    </div>
  </StudentLayout>
</template>

<style scoped>
.view { display: inline-flex; height: 52px; flex-shrink: 0; align-items: center; gap: 10px; border-bottom: 2px solid transparent; font-size: 15.5px; white-space: nowrap; color: var(--d-muted); cursor: pointer; }
.view:hover { color: var(--d-ink); }
.view.is-on { border-color: var(--d-accent); color: var(--d-ink); }
.view:focus-visible { outline: 2px solid var(--d-accent); outline-offset: -2px; }
</style>
