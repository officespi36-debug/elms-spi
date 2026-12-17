<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { BookOpen, CircleAlert, Clock, RefreshCw } from 'lucide-vue-next'
import AppButton from '@/Components/Student/AppButton.vue'
import StateMessage from '@/Components/Student/StateMessage.vue'
import SurfaceCard from '@/Components/Student/SurfaceCard.vue'

export interface ContinueCourse {
  title: string
  title_kh?: string
  teacher: string
  teacher_kh?: string
  lastLesson: string
  lastLesson_kh?: string
  timeLeft: string
  lessons_done?: number
  lessons_total?: number
  last_accessed?: string
  last_accessed_km?: string
  progress: number
  thumbnail?: string | null
  href: string
}

// The one thing on the dashboard that stands out: the course to go back to, with the page's only primary button.
const props = defineProps<{
  course: ContinueCourse | null
  lang: string
  loading?: boolean
  error?: boolean
}>()
const emit = defineEmits<{ retry: [] }>()

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)

const view = computed(() => {
  const c = props.course
  if (!c) return null
  const progress = Math.max(0, Math.min(100, Math.round(Number(c.progress) || 0)))
  const done = progress === 100
  return {
    href: c.href,
    title: t(c.title_kh || c.title, c.title),
    teacher: t(`បង្រៀនដោយ ${c.teacher_kh || c.teacher}`, `Taught by ${c.teacher}`),
    lessonLabel: done ? t('មេរៀនចុងក្រោយ', 'Last lesson') : t('មេរៀនបន្ទាប់', 'Up next'),
    lesson: t(c.lastLesson_kh || c.lastLesson, c.lastLesson),
    duration: c.timeLeft && c.timeLeft !== 'Completed' ? c.timeLeft : '',
    progress,
    progressLabel: `${t(`${c.lessons_done ?? 0}/${c.lessons_total ?? 0} មេរៀន`, `${c.lessons_done ?? 0}/${c.lessons_total ?? 0} lessons`)} · ${progress}%`,
    opened: t(`ចូលរៀនចុងក្រោយ ${c.last_accessed_km || c.last_accessed || 'ថ្មីៗនេះ'}`, `Last opened ${c.last_accessed || 'recently'}`),
    action: done ? t('ពិនិត្យវគ្គឡើងវិញ', 'Review course') : t('បន្តរៀន', 'Continue'),
  }
})

const FALLBACK = '/images/courses/default-study-book.png'
const broken = ref(false)
watch(() => props.course?.thumbnail, () => { broken.value = false })
const thumbnail = computed(() => (!broken.value && props.course?.thumbnail) || FALLBACK)
</script>

<template>
  <SurfaceCard :title="t('បន្តការសិក្សា', 'Continue learning')" :href="view ? '/student/my-courses/enrolled' : undefined" :href-label="t('មើលទាំងអស់', 'View all')" :aria-busy="loading || undefined">
    <div v-if="loading" class="@container">
      <div class="grid gap-5 @lg:grid-cols-[2fr_3fr]">
        <div class="ds-skeleton aspect-video w-full self-start rounded-card!"></div>
        <div>
          <div class="ds-skeleton h-6 w-3/4"></div>
          <div class="ds-skeleton mt-2 h-4 w-1/3"></div>
          <div class="ds-skeleton mt-6 h-4 w-2/3"></div>
          <div class="ds-skeleton mt-4 h-1.5 w-full"></div>
          <div class="ds-skeleton ml-auto mt-5 h-control w-24"></div>
        </div>
      </div>
    </div>

    <StateMessage v-else-if="error" tone="error" :icon="CircleAlert" :text="t('មិនអាចផ្ទុកវគ្គសិក្សារបស់អ្នកបានទេ', 'Could not load your course')">
      <AppButton :icon="RefreshCw" @click="emit('retry')">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</AppButton>
    </StateMessage>

    <StateMessage v-else-if="!view" :icon="BookOpen" :text="t('មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ', 'You have no course in progress yet')">
      <AppButton variant="primary" href="/student/browse">{{ t('ស្វែងរកវគ្គសិក្សា', 'Browse courses') }}</AppButton>
    </StateMessage>

    <div v-else class="@container flex-1">
      <div class="grid h-full gap-5 @lg:grid-cols-[2fr_3fr]">
        <Link :href="view.href" tabindex="-1" aria-hidden="true" class="block self-start overflow-hidden rounded-card bg-fill">
          <img :src="thumbnail" alt="" fetchpriority="high" decoding="async" class="aspect-video w-full object-cover" @error="broken = true" />
        </Link>

        <div class="flex min-w-0 flex-col">
          <h3 class="line-clamp-2 text-title">
            <Link :href="view.href" class="transition-colors duration-hover ease-ui hover:text-accent">{{ view.title }}</Link>
          </h3>
          <p class="text-label font-normal text-ink-muted">{{ view.teacher }}</p>

          <div class="mt-4 flex items-end justify-between gap-4">
            <p class="min-w-0">
              <span class="block text-caption text-ink-muted">{{ view.lessonLabel }}</span>
              <span class="block truncate text-body font-medium">{{ view.lesson }}</span>
            </p>
            <span v-if="view.duration" class="flex shrink-0 items-center gap-1 text-label font-normal text-ink-muted">
              <Clock class="size-4!" aria-hidden="true" />{{ view.duration }}
            </span>
          </div>

          <div
            class="mt-2 h-1.5 overflow-hidden rounded-full bg-fill-strong"
            role="progressbar"
            :aria-label="view.title"
            :aria-valuenow="view.progress"
            aria-valuemin="0"
            aria-valuemax="100"
          >
            <div class="h-full rounded-full bg-accent transition-[width] duration-drawer ease-ui" :style="{ width: `${view.progress}%` }"></div>
          </div>

          <div class="mt-auto flex flex-wrap items-end justify-between gap-x-4 gap-y-3 pt-2">
            <p class="text-caption text-ink-muted">
              <span class="block text-ink-soft">{{ view.progressLabel }}</span>
              <span class="block">{{ view.opened }}</span>
            </p>
            <AppButton variant="primary" :href="view.href" class="max-sm:w-full">{{ view.action }}</AppButton>
          </div>
        </div>
      </div>
    </div>
  </SurfaceCard>
</template>
