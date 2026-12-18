<script setup lang="ts">
// Hero: resume the right lesson in one tap. Course, next lesson and its length, the learning
// path, the two progress measures (clearly named) and ONE primary button.
//
// The two measures come from CourseProgressService::buildProgressData:
// - lessons_done / lessons_total: lessons finished (watched >= 90% or marked complete).
// - progress: the course's average over all lessons, where a part-watched lesson counts
//   its watched share. So "1 of 3 lessons" can sit next to "48%".
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { BookOpen, Clock, Compass, Play, RotateCcw } from 'lucide-vue-next'
import UiButton from '@/Components/UI/UiButton.vue'
import UiProgress from '@/Components/UI/UiProgress.vue'
import UiSkeleton from '@/Components/UI/UiSkeleton.vue'
import UiEmptyState from '@/Components/UI/UiEmptyState.vue'
import LearningPath from '@/Components/UI/LearningPath.vue'
import { clampPercent, latinDigits } from '@/utils/format'
import { tr } from '@/utils/tr'

type Course = {
  title: string
  title_kh?: string
  teacher?: string
  teacher_kh?: string
  lessons_total?: number
  lessons_done?: number
  progress: number
  lastLesson: string
  lastLesson_kh?: string
  timeLeft?: string
  thumbnail?: string | null
  href: string
}

const props = defineProps<{
  course?: Course | null
  lang: string
  loading?: boolean
}>()

const km = computed(() => props.lang === 'km')
const c = computed(() => (props.course && props.course.title ? props.course : null))
const total = computed(() => Math.max(0, Number(c.value?.lessons_total) || 0))
const done = computed(() => Math.min(total.value, Math.max(0, Number(c.value?.lessons_done) || 0)))
const percent = computed(() => clampPercent(c.value?.progress))
const finished = computed(() => percent.value >= 100 || (total.value > 0 && done.value >= total.value))
const started = computed(() => done.value > 0 || percent.value > 0)

const title = computed(() => (km.value ? c.value?.title_kh || c.value?.title : c.value?.title) || '')
const teacher = computed(() => latinDigits((km.value ? c.value?.teacher_kh || c.value?.teacher : c.value?.teacher) || ''))
const lesson = computed(() => latinDigits((km.value ? c.value?.lastLesson_kh || c.value?.lastLesson : c.value?.lastLesson) || ''))
const duration = computed(() => latinDigits(c.value?.timeLeft || ''))

const action = computed(() =>
  finished.value
    ? { label: tr('dash.hero.review'), icon: RotateCcw }
    : started.value
      ? { label: tr('dash.hero.resume'), icon: Play }
      : { label: tr('dash.hero.start'), icon: Play },
)

const pathLabel = computed(() =>
  finished.value
    ? tr('dash.hero.pathDone', { total: total.value })
    : tr('dash.hero.pathAria', { current: done.value + 1, total: total.value, done: done.value }),
)

const thumbFailed = ref(false)
const DEFAULT_THUMB = '/images/courses/default-study-book.png'
</script>

<template>
  <!-- Loading -->
  <section v-if="loading" class="rounded-hero bg-surface border border-border shadow-card p-5 sm:p-6" aria-busy="true" :aria-label="tr('dash.hero.title')">
    <div class="flex gap-5">
      <UiSkeleton class="hidden md:block w-52 aspect-[4/3] rounded-card shrink-0" />
      <div class="flex-1 space-y-3">
        <UiSkeleton class="h-4 w-32" />
        <UiSkeleton class="h-6 w-3/4" />
        <UiSkeleton class="h-16 w-full rounded-card" />
        <UiSkeleton class="h-7 w-full" />
        <UiSkeleton class="h-11 w-44" />
      </div>
    </div>
  </section>

  <!-- Nothing to continue yet -->
  <section v-else-if="!c" class="rounded-hero bg-surface border border-border shadow-card" :aria-label="tr('dash.hero.title')">
    <UiEmptyState
      :icon="BookOpen"
      :title="tr('dash.hero.emptyTitle')"
      :description="tr('dash.hero.emptyText')"
      :action-label="tr('dash.hero.browse')"
      action-href="/student/browse"
      :action-icon="Compass"
    />
  </section>

  <section
    v-else
    aria-labelledby="continue-title"
    class="rounded-hero bg-surface border border-border shadow-card p-4 sm:p-6"
    data-dash="hero"
  >
    <div class="flex gap-5 lg:gap-6">
      <Link
        :href="c.href"
        tabindex="-1"
        aria-hidden="true"
        class="hidden md:block w-44 xl:w-52 shrink-0 self-start aspect-[4/3] overflow-hidden rounded-card bg-surface-2"
      >
        <img
          :src="thumbFailed || !c.thumbnail ? DEFAULT_THUMB : c.thumbnail"
          alt=""
          class="w-full h-full object-cover"
          loading="eager"
          decoding="async"
          @error="thumbFailed = true"
        />
      </Link>

      <div class="flex-1 min-w-0">
        <p class="text-caption font-semibold text-primary">{{ tr('dash.hero.title') }}</p>
        <h2 id="continue-title" class="mt-0.5 text-title font-semibold text-fg leading-[1.45] line-clamp-2">{{ title }}</h2>
        <p v-if="teacher" class="text-caption text-fg-muted truncate">{{ tr('dash.hero.teacher', { name: teacher }) }}</p>

        <!-- Next lesson -->
        <div class="mt-3 flex items-start justify-between gap-3 px-3 py-2.5 rounded-card bg-surface-2">
          <div class="min-w-0">
            <p class="text-caption text-fg-muted">{{ finished ? tr('dash.hero.allDone') : tr('dash.hero.nextLesson') }}</p>
            <p class="text-label font-semibold text-fg line-clamp-2">{{ lesson }}</p>
          </div>
          <p v-if="duration && !finished" class="shrink-0 inline-flex items-center gap-1 mt-0.5 text-caption text-fg-secondary tabular-nums">
            <Clock class="w-4 h-4" aria-hidden="true" />
            <span class="sr-only">{{ tr('dash.hero.duration') }}</span>{{ duration }}
          </p>
        </div>

        <!-- Learning path -->
        <LearningPath
          v-if="total > 0"
          class="mt-3"
          :total="total"
          :done="done"
          :aria-label="pathLabel"
          :current-caption="finished ? undefined : tr('dash.hero.lessonN', { n: done + 1 })"
        />
        <p v-else class="mt-3 text-caption text-fg-muted">{{ tr('dash.hero.noLessons') }}</p>

        <!-- Two measures, each named -->
        <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1">
          <div class="min-w-0">
            <dt class="text-caption text-fg-muted">{{ tr('dash.hero.lessonsCompleted') }}</dt>
            <dd class="text-body font-semibold text-fg tabular-nums">{{ done }}<span class="text-fg-muted font-medium"> / {{ total }}</span></dd>
          </div>
          <div class="min-w-0">
            <dt class="text-caption text-fg-muted">{{ tr('dash.hero.courseProgress') }}</dt>
            <dd class="flex items-center gap-2">
              <span class="text-body font-semibold text-fg tabular-nums">{{ percent }}%</span>
              <UiProgress class="flex-1" size="sm" :value="percent" :label="tr('dash.hero.courseProgress')" />
            </dd>
          </div>
        </dl>
        <p class="mt-1 text-caption text-fg-muted">{{ tr('dash.hero.measuresHint') }}</p>

        <UiButton
          class="mt-4 w-full sm:w-auto"
          variant="primary"
          size="lg"
          :href="c.href"
          :icon="action.icon"
          data-dash="resume"
        >{{ action.label }}</UiButton>
      </div>
    </div>
  </section>
</template>
