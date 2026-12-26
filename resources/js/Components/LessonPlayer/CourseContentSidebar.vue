<script setup lang="ts">
import { ref, computed, onMounted, nextTick } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Award, ChevronDown, Check, Lock, Play, BookOpen, FlaskConical, ListTree, X, Layers, Search } from 'lucide-vue-next'
import ProgressRing from './ProgressRing.vue'
import { useLanguage } from '@/Services/i18n'

interface SidebarLesson {
  id: number | string
  title: string
  kh_title?: string
  type?: string
  duration_formatted?: string
  percent?: number
  is_completed: boolean
  is_locked: boolean
}

interface SidebarChapter {
  id: number
  title: string
  kh_title?: string
  progress: string
  is_locked?: boolean
  expanded?: boolean
  lessons: SidebarLesson[]
}

const props = defineProps<{
  chapters: SidebarChapter[]
  currentLessonId: number | string
  currentWatched?: number
  progressPercent: number
  completedCount: number
  totalCount: number
}>()

const emit = defineEmits<{
  (e: 'toggle-chapter', chapter: SidebarChapter): void
  (e: 'toggle-expand-all'): void
  (e: 'select-lesson', lesson: SidebarLesson): void
  (e: 'prefetch-lesson', lesson: SidebarLesson): void
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const mobileDrawerOpen = ref(false)
const searchQuery = ref('')

// The open lesson follows the player; the others show what was saved.
const percentOf = (lesson: SidebarLesson) =>
  lesson.id === props.currentLessonId && props.currentWatched != null ? props.currentWatched : Math.min(100, lesson.percent ?? 0)

const lockedTooltip = computed(() =>
  isKm.value ? 'បញ្ចប់មេរៀនមុនជាមុនសិន' : 'Complete the previous unit first'
)

const nonEmptyChapters = computed(() =>
  props.chapters.filter(c => c.lessons && c.lessons.length > 0)
)

const showSearchBox = computed(() => props.totalCount >= 6)

const filteredChapters = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return nonEmptyChapters.value
  return nonEmptyChapters.value
    .map(c => ({
      ...c,
      expanded: true,
      lessons: c.lessons.filter(l =>
        (l.title || '').toLowerCase().includes(q) ||
        (l.kh_title || '').toLowerCase().includes(q)
      ),
    }))
    .filter(c => c.lessons.length > 0)
})

const chapterPercent = (chap: SidebarChapter) => {
  if (!chap.lessons?.length) return 0
  const done = chap.lessons.filter(l => l.is_completed).length
  return Math.round((done / chap.lessons.length) * 100)
}

const scrollActiveIntoView = async () => {
  await nextTick()
  const el = document.getElementById(`sidebar-lesson-${props.currentLessonId}`)
  if (el) {
    el.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
  }
}

onMounted(scrollActiveIntoView)

const handleSelect = (lesson: SidebarLesson) => {
  if (lesson.is_locked) return
  mobileDrawerOpen.value = false
  emit('select-lesson', lesson)
}
</script>

<template>
  <!-- Desktop Sticky Sidebar -->
  <aside class="hidden lg:block lg:sticky lg:top-24 space-y-5" :aria-label="isKm ? 'វឌ្ឍនភាព និងមាតិកាមេរៀន' : 'Course progress and curriculum'">
    <ProgressRing
      :percent="progressPercent"
      :completed-count="completedCount"
      :total-count="totalCount"
    />

    <div class="bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-[22px] p-5 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4">
      <!-- Header -->
      <div class="flex items-center justify-between border-b border-slate-100 dark:border-student-line pb-3.5">
        <div class="flex items-center gap-2 min-w-0">
          <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
            <Layers class="w-4 h-4" />
          </span>
          <div class="min-w-0">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white leading-tight truncate">
              {{ isKm ? 'មាតិកាវគ្គសិក្សា' : 'Course Content' }}
            </h2>
            <p class="text-[13px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5">
              {{ nonEmptyChapters.length }} Module · {{ totalCount }} {{ isKm ? 'មេរៀន' : 'Lessons' }}
            </p>
          </div>
        </div>

        <button
          type="button"
          @click="emit('toggle-expand-all')"
          class="px-2.5 py-1 rounded-full text-[13px] font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 transition-colors cursor-pointer shrink-0"
        >
          {{ nonEmptyChapters.length > 0 && nonEmptyChapters.every(c => c.expanded)
            ? (isKm ? 'បង្រួមទាំងអស់' : 'Collapse All')
            : (isKm ? 'ពង្រីកទាំងអស់' : 'Expand All') }}
        </button>
      </div>

      <!-- Optional Quick Lesson Search (when 6+ lessons) -->
      <div v-if="showSearchBox" class="relative">
        <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
        <input
          v-model="searchQuery"
          type="text"
          :placeholder="isKm ? 'ស្វែងរកមេរៀន...' : 'Search lessons...'"
          class="w-full pl-8 pr-3 py-2 rounded-full bg-slate-50 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line text-sm text-slate-700 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15 transition-all"
        />
      </div>

      <!-- Chapters Accordion List -->
      <div class="space-y-3 max-h-[60vh] overflow-y-auto pr-0.5">
        <div
          v-for="chap in filteredChapters"
          :key="chap.id"
          class="rounded-2xl border border-slate-200/80 dark:border-student-line bg-slate-50/60 dark:bg-student-canvas overflow-hidden transition-colors"
        >
          <button
            type="button"
            @click="emit('toggle-chapter', chap)"
            :aria-expanded="!!chap.expanded"
            class="w-full px-3.5 py-3 text-left hover:bg-slate-100/70 dark:hover:bg-student-panel transition-colors cursor-pointer focus:outline-none space-y-2"
          >
            <div class="flex items-center justify-between gap-2">
              <span class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate leading-snug">
                {{ isKm ? (chap.kh_title || chap.title) : chap.title }}
              </span>
              <span class="flex items-center gap-1.5 shrink-0">
                <span
                  :class="chapterPercent(chap) >= 100
                    ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                    : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300'"
                  class="px-2 py-0.5 rounded-full text-[13px] font-bold tabular-nums"
                >
                  {{ chap.progress }}
                </span>
                <ChevronDown
                  class="w-4 h-4 text-slate-400 transition-transform duration-200"
                  :class="chap.expanded ? 'rotate-180 text-indigo-500' : 'rotate-0'"
                />
              </span>
            </div>

            <!-- Subtle Chapter Mini Progress Bar -->
            <div class="w-full h-1 rounded-full bg-slate-200/70 dark:bg-student-raised overflow-hidden">
              <div
                class="h-full rounded-full transition-all duration-500"
                :class="chapterPercent(chap) >= 100
                  ? 'bg-gradient-to-r from-emerald-400 to-teal-500'
                  : 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill)'"
                :style="{ width: `${chapterPercent(chap)}%` }"
              ></div>
            </div>
          </button>

          <!-- Smooth CSS grid height animation -->
          <div
            class="grid transition-[grid-template-rows] duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
            :class="chap.expanded ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
          >
            <div class="overflow-hidden">
              <ul class="border-t border-slate-200/70 dark:border-student-line p-2 space-y-1.5 bg-white dark:bg-student-panel">
                <li v-for="lsn in chap.lessons" :key="lsn.id">
                  <button
                    :id="`sidebar-lesson-${lsn.id}`"
                    type="button"
                    @click="handleSelect(lsn)"
                    @mouseenter="!lsn.is_locked && lsn.id !== currentLessonId && emit('prefetch-lesson', lsn)"
                    :disabled="lsn.is_locked"
                    :aria-current="lsn.id === currentLessonId ? 'step' : undefined"
                    :title="lsn.is_locked ? lockedTooltip : ''"
                    class="group w-full px-3 py-2.5 rounded-xl text-left text-sm transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
                    :class="[
                      lsn.id === currentLessonId
                        ? 'bg-gradient-to-r from-indigo-50 via-indigo-50/80 to-violet-50/70 dark:from-indigo-950/75 dark:via-indigo-950/55 dark:to-violet-950/55 ring-1 ring-indigo-200/90 dark:ring-indigo-500/40 text-indigo-700 dark:text-indigo-100  '
                        : lsn.is_locked
                          ? 'text-slate-400 dark:text-slate-500 opacity-70 cursor-not-allowed'
                          : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-student-raised cursor-pointer'
                    ]"
                  >
                    <div class="flex items-center justify-between gap-2.5">
                      <span class="flex items-center gap-2.5 min-w-0">
                        <!-- Lesson State Icon -->
                        <span
                          v-if="lsn.is_completed"
                          class="w-6 h-6 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0"
                        >
                          <Check class="w-3.5 h-3.5" />
                        </span>
                        <span
                          v-else-if="lsn.is_locked"
                          class="w-6 h-6 rounded-full bg-slate-100 dark:bg-student-raised text-slate-400 flex items-center justify-center shrink-0"
                        >
                          <Lock class="w-3 h-3" />
                        </span>
                        <span
                          v-else-if="lsn.id === currentLessonId"
                          class="w-6 h-6 rounded-full bg-gradient-to-tr from-(--d-accent-fill) to-(--d-accent-fill) text-white flex items-center justify-center shrink-0 "
                        >
                          <FlaskConical v-if="lsn.type === 'lab'" class="w-3 h-3" />
                          <Play v-else-if="lsn.type === 'video' || !lsn.type" class="w-3 h-3 fill-white ml-0.5" />
                          <BookOpen v-else class="w-3 h-3" />
                        </span>
                        <span
                          v-else
                          class="w-6 h-6 rounded-full bg-indigo-50/80 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/50 transition-colors"
                        >
                          <FlaskConical v-if="lsn.type === 'lab'" class="w-3 h-3" />
                          <Play v-else-if="lsn.type === 'video' || !lsn.type" class="w-3 h-3 ml-0.5" />
                          <BookOpen v-else class="w-3 h-3" />
                        </span>

                        <span class="min-w-0 flex-1">
                          <span
                            :class="lsn.id === currentLessonId ? 'font-bold' : 'font-medium'"
                            class="block truncate leading-snug"
                          >
                            {{ isKm ? (lsn.kh_title || lsn.title) : lsn.title }}
                          </span>
                          <span
                            v-if="lsn.id === currentLessonId"
                            class="inline-flex items-center gap-1 text-[13px] font-semibold text-indigo-500 dark:text-indigo-300 mt-0.5"
                          >
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 dark:bg-indigo-400 animate-pulse"></span>
                            {{ isKm ? 'កំពុងសិក្សា' : 'Now studying' }}
                          </span>
                        </span>
                      </span>

                      <span
                        v-if="/[1-9]/.test(lsn.duration_formatted || '')"
                        :class="lsn.id === currentLessonId
                          ? 'bg-white/90 dark:bg-student-canvas/85 text-indigo-700 dark:text-indigo-200 font-bold border border-transparent dark:border-indigo-500/25'
                          : 'text-slate-500 dark:text-slate-400 font-medium'"
                        class="px-2 py-0.5 rounded-full text-[13px] font-mono tabular-nums shrink-0"
                      >
                        {{ lsn.duration_formatted }}
                      </span>
                    </div>

                    <!-- Mini Watched Bar for In-Progress Lessons -->
                    <div
                      v-if="!lsn.is_completed && percentOf(lsn) > 0 && percentOf(lsn) < 100"
                      class="mt-2 ml-8.5 flex items-center gap-2"
                    >
                      <div class="flex-1 h-1 rounded-full bg-indigo-100 dark:bg-white/10 overflow-hidden">
                        <div
                          class="h-full rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill)"
                          :style="{ width: `${percentOf(lsn)}%` }"
                        ></div>
                      </div>
                      <span class="text-[13px] font-bold text-indigo-600 dark:text-indigo-300 tabular-nums">{{ percentOf(lsn) }}%</span>
                    </div>
                  </button>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="rounded-[22px] border border-(color:--d-line-strong) bg-(--d-panel) p-5" data-certificate>
      <h2 class="flex items-center gap-2.5 text-[15px] font-medium leading-relaxed text-(color:--d-ink)"><Award class="size-5" :class="progressPercent >= 100 ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'" aria-hidden="true" />{{ isKm ? 'វិញ្ញាបនបត្រ' : 'Certificate' }}</h2>
      <Link v-if="progressPercent >= 100" href="/student/certificates/my-certificates" class="mt-2 inline-block text-sm leading-relaxed text-(color:--d-accent) underline-offset-4 hover:underline">{{ isKm ? 'អ្នកបញ្ចប់វគ្គនេះហើយ។ មើលវិញ្ញាបនបត្រ' : 'You finished this course. See your certificate' }}</Link>
      <p v-else class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ isKm ? `រៀនចប់ ${Math.max(0, totalCount - completedCount)} មេរៀនទៀត ដើម្បីទទួលបានវិញ្ញាបនបត្រ។` : `Finish ${Math.max(0, totalCount - completedCount)} more to earn the certificate.` }}</p>
    </div>
  </aside>

  <!-- Mobile Floating Course Content Button + Bottom-Sheet Drawer -->
  <div class="lg:hidden">
    <button
      type="button"
      @click="mobileDrawerOpen = true"
      :aria-label="isKm ? 'បើកមាតិកាវគ្គសិក្សា' : 'Open course content drawer'"
      class="fixed bottom-20 left-4 z-30 min-h-[44px] px-4 py-2.5 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) text-white text-sm font-bold  flex items-center gap-2 cursor-pointer"
    >
      <ListTree class="w-4 h-4" />
      <span>{{ isKm ? 'មាតិកាវគ្គសិក្សា' : 'Course Content' }} ({{ completedCount }}/{{ totalCount }})</span>
    </button>

    <Transition
      enter-active-class="transition duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="mobileDrawerOpen"
        class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end"
        @click.self="mobileDrawerOpen = false"
      >
        <div class="w-full max-h-[82vh] bg-white dark:bg-student-panel rounded-t-3xl p-5 space-y-4 overflow-y-auto shadow-2xl">
          <div class="flex items-center justify-between border-b border-slate-100 dark:border-student-line pb-3">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">
              {{ isKm ? 'មាតិកាវគ្គសិក្សា' : 'Course Content' }}
            </h2>
            <button
              type="button"
              @click="mobileDrawerOpen = false"
              :aria-label="isKm ? 'បិទ' : 'Close course content'"
              class="w-10 h-10 rounded-full bg-slate-100 dark:bg-student-raised flex items-center justify-center text-slate-600 dark:text-slate-300"
            >
              <X class="w-5 h-5" />
            </button>
          </div>

          <ProgressRing
            :percent="progressPercent"
            :completed-count="completedCount"
            :total-count="totalCount"
          />

          <div class="space-y-2.5">
            <div
              v-for="chap in nonEmptyChapters"
              :key="`mob-${chap.id}`"
              class="rounded-2xl border border-slate-200 dark:border-student-line overflow-hidden"
            >
              <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-student-raised/60 flex items-center justify-between text-sm font-bold">
                <span>{{ isKm ? (chap.kh_title || chap.title) : chap.title }}</span>
                <span class="text-indigo-600 dark:text-indigo-400 tabular-nums">{{ chap.progress }}</span>
              </div>
              <ul class="p-2 space-y-1">
                <li v-for="lsn in chap.lessons" :key="`mob-lsn-${lsn.id}`">
                  <button
                    type="button"
                    @click="handleSelect(lsn)"
                    :disabled="lsn.is_locked"
                    class="w-full min-h-[44px] px-3 py-2 rounded-xl text-left text-sm flex items-center justify-between gap-2"
                    :class="
                      lsn.id === currentLessonId
                        ? 'bg-indigo-50/95 dark:bg-indigo-950/60 ring-1 ring-indigo-200/80 dark:ring-indigo-800/60 font-bold text-indigo-700 dark:text-indigo-200'
                        : lsn.is_locked
                          ? 'text-slate-400 opacity-75'
                          : 'text-slate-700 dark:text-slate-200'
                    "
                  >
                    <span class="truncate">{{ isKm ? (lsn.kh_title || lsn.title) : lsn.title }}</span>
                    <Check v-if="lsn.is_completed" class="w-4 h-4 text-emerald-500 shrink-0" />
                    <Lock v-else-if="lsn.is_locked" class="w-4 h-4 text-slate-400 shrink-0" />
                  </button>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>
