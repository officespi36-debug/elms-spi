<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Award, BookOpen, Check, ChevronDown, FlaskConical, Lock, Play, Search } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'
import type { SidebarChapter, SidebarLesson } from './outline'

// Progress of the course, its lessons, and the certificate at the end: one panel, beside the lesson or in the phone drawer.
const props = defineProps<{
  chapters: SidebarChapter[]
  currentLessonId: number | string
  currentWatched?: number
  progressPercent: number
  completedCount: number
  totalCount: number
}>()
const emit = defineEmits<{ 'toggle-chapter': [SidebarChapter]; 'toggle-expand-all': []; 'select-lesson': [SidebarLesson]; 'prefetch-lesson': [SidebarLesson] }>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const name = (row: { title: string; kh_title?: string }) => (km.value ? row.kh_title || row.title : row.title)

const search = ref('')
const filled = computed(() => props.chapters.filter(chapter => chapter.lessons?.length))
const shown = computed(() => {
  const words = search.value.trim().toLowerCase()
  if (!words) return filled.value
  return filled.value
    .map(chapter => ({ ...chapter, expanded: true, lessons: chapter.lessons.filter(row => `${row.title} ${row.kh_title ?? ''}`.toLowerCase().includes(words)) }))
    .filter(chapter => chapter.lessons.length)
})
const allOpen = computed(() => filled.value.every(chapter => chapter.expanded))
const percent = computed(() => Math.max(0, Math.min(100, Math.round(props.progressPercent || 0))))
const finished = computed(() => percent.value >= 100)
const left = computed(() => Math.max(0, props.totalCount - props.completedCount))

const isCurrent = (row: SidebarLesson) => row.id === props.currentLessonId
// The open lesson follows the player; the others show what was saved.
const watched = (row: SidebarLesson) => (isCurrent(row) && props.currentWatched != null ? props.currentWatched : Math.min(100, row.percent ?? 0))
const note = (row: SidebarLesson) => {
  const length = /[1-9]/.test(row.duration_formatted || '') ? row.duration_formatted : ''
  const seen = watched(row)
  const state = isCurrent(row) ? t('កំពុងសិក្សា', 'Now studying') : row.is_completed ? t('រៀនចប់', 'Done') : seen > 0 && seen < 100 && !row.is_locked ? t(`មើលបាន ${seen}%`, `${seen}% watched`) : ''
  return [state, length].filter(Boolean).join(' · ')
}
const RING = 2 * Math.PI * 26
</script>

<template>
  <div class="text-(color:--d-ink)">
    <div class="flex items-center gap-4 p-5">
      <span class="relative grid size-16 shrink-0 place-items-center" role="img" :aria-label="t(`រៀនបាន ${percent}%`, `${percent}% complete`)">
        <svg viewBox="0 0 60 60" class="absolute inset-0 -rotate-90" fill="none" stroke-width="4" aria-hidden="true">
          <circle cx="30" cy="30" r="26" stroke="var(--d-line)" />
          <circle v-if="percent" cx="30" cy="30" r="26" stroke-linecap="round" :stroke="finished ? 'var(--d-done)' : 'var(--d-accent)'" :stroke-dasharray="RING" :stroke-dashoffset="RING * (1 - percent / 100)" />
        </svg>
        <span class="text-[15px] tabular-nums">{{ percent }}%</span>
      </span>
      <div class="min-w-0">
        <h2 class="text-base font-medium leading-relaxed">{{ t('មាតិកាវគ្គសិក្សា', 'Course content') }}</h2>
        <p class="text-sm leading-relaxed text-(color:--d-muted)">{{ t(`រៀនចប់ ${completedCount} ក្នុង ${totalCount} មេរៀន`, `${completedCount} of ${totalCount} lessons done`) }}</p>
      </div>
    </div>

    <div v-if="totalCount >= 6" class="px-5 pb-4">
      <label class="relative block">
        <span class="sr-only">{{ t('ស្វែងរកមេរៀន', 'Search lessons') }}</span>
        <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
        <input v-model="search" type="search" :placeholder="t('ស្វែងរកមេរៀន', 'Search lessons')" class="h-11 w-full rounded-[10px] border border-(--d-line-strong) bg-transparent pl-9 pr-3 text-sm" />
      </label>
    </div>

    <section v-for="chapter in shown" :key="chapter.id" class="border-t border-(--d-line)">
      <button type="button" :aria-expanded="!!chapter.expanded" class="flex w-full cursor-pointer items-center gap-3 px-5 py-4 text-left" @click="emit('toggle-chapter', chapter)">
        <span class="min-w-0 flex-1 text-[15px] font-medium leading-relaxed">{{ name(chapter) }}</span>
        <span v-if="filled.length > 1" class="text-sm tabular-nums text-(color:--d-muted)">{{ chapter.progress }}</span>
        <ChevronDown class="size-4 shrink-0 text-(color:--d-muted) transition-transform duration-200" :class="chapter.expanded && 'rotate-180'" aria-hidden="true" />
      </button>
      <ul v-show="chapter.expanded" class="pb-3">
        <li v-for="row in chapter.lessons" :key="row.id">
          <button
            type="button" :data-lesson="row.id" :disabled="row.is_locked" :aria-current="isCurrent(row) ? 'step' : undefined"
            :title="row.is_locked ? t('រៀនមេរៀនមុនឲ្យចប់សិន', 'Finish the previous lesson first') : undefined"
            class="flex w-full items-start gap-3 border-l-2 px-5 py-3 text-left transition-colors"
            :class="isCurrent(row) ? 'border-(--d-accent) bg-(--d-raised)/60' : row.is_locked ? 'cursor-not-allowed border-transparent text-(color:--d-muted)' : 'cursor-pointer border-transparent hover:bg-(--d-raised)/40'"
            @click="!row.is_locked && emit('select-lesson', row)" @mouseenter="!row.is_locked && !isCurrent(row) && emit('prefetch-lesson', row)"
          >
            <span class="mt-0.5 grid size-6 shrink-0 place-items-center" :class="row.is_completed ? 'text-(color:--d-done)' : isCurrent(row) ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'" aria-hidden="true">
              <Check v-if="row.is_completed" class="size-[18px]" /><Lock v-else-if="row.is_locked" class="size-4" /><FlaskConical v-else-if="row.type === 'lab'" class="size-[18px]" /><Play v-else-if="!row.type || row.type === 'video'" class="size-4 fill-current" /><BookOpen v-else class="size-[18px]" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block text-[15px] leading-relaxed">{{ name(row) }}</span>
              <span v-if="note(row)" class="block text-[13px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ note(row) }}</span>
            </span>
          </button>
        </li>
      </ul>
    </section>
    <p v-if="!shown.length" class="border-t border-(--d-line) px-5 py-6 text-sm text-(color:--d-muted)">{{ t('រកមិនឃើញមេរៀននេះទេ', 'No lesson matches this search') }}</p>
    <button v-if="filled.length > 1 && !search" type="button" class="w-full cursor-pointer border-t border-(--d-line) px-5 py-3.5 text-left text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" @click="emit('toggle-expand-all')">{{ allOpen ? t('បិទជំពូកទាំងអស់', 'Close all modules') : t('បើកជំពូកទាំងអស់', 'Open all modules') }}</button>

    <div class="flex items-center gap-3 border-t border-(--d-line) px-5 py-4 text-sm leading-relaxed" data-certificate>
      <Award class="size-5 shrink-0" :class="finished ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'" aria-hidden="true" />
      <Link v-if="finished" href="/student/certificates/my-certificates" class="text-(color:--d-accent) underline-offset-4 hover:underline">{{ t('មើលវិញ្ញាបនបត្ររបស់អ្នក', 'View your certificate') }}</Link>
      <span v-else class="text-(color:--d-muted)">{{ t(`នៅសល់ ${left} មេរៀន ទើបទទួលបានវិញ្ញាបនបត្រ`, `${left} more lesson${left === 1 ? '' : 's'} to earn your certificate`) }}</span>
    </div>
  </div>
</template>
