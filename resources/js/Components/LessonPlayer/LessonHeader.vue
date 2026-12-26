<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Check, ChevronLeft, ChevronRight, ClipboardList, LoaderCircle, Lock } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

// Title of the lesson, the button that marks it as done, and what is still missing for that.
const props = defineProps<{
  title: string
  teacherName?: string
  lessonNumber?: number
  totalCount?: number
  lessonDuration?: string | null
  hasPrevious: boolean
  hasNext: boolean
  isNextLocked: boolean
  completed: boolean
  completing: boolean
  eligible: boolean
  actionLabel: string
  hasVideo: boolean
  watched: number
  required: number
  tasks: { id: number; title: string; is_assignment?: boolean; satisfied?: boolean; href: string }[]
}>()

const emit = defineEmits<{ previous: []; next: []; action: []; 'prefetch-previous': []; 'prefetch-next': [] }>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')
const t = (kh: string, en: string) => (isKm.value ? kh : en)
const watching = computed(() => props.hasVideo && !props.completed)
const step = 'dash-outline size-12 cursor-pointer disabled:cursor-not-allowed'
</script>

<template>
  <header class="space-y-4 pb-2 pt-1" data-lesson-header>
    <!-- The title has the whole width; what to do about it is on the line below. -->
    <div>
      <p class="flex flex-wrap items-center gap-x-2 text-sm leading-relaxed text-(color:--d-muted)">
        <span>{{ [lessonNumber && totalCount ? t(`មេរៀនទី ${lessonNumber} នៃ ${totalCount}`, `Lesson ${lessonNumber} of ${totalCount}`) : '', teacherName, lessonDuration].filter(Boolean).join(' · ') }}</span>
        <span v-if="completed" class="inline-flex items-center gap-1.5 text-(color:--d-done)"><Check class="size-4" aria-hidden="true" />{{ t('រៀនចប់', 'Done') }}</span>
      </p>
      <h1 class="mt-1 text-balance text-[22px] font-normal leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ title }}</h1>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between sm:gap-8">
      <div v-if="watching" class="min-w-0 flex-1" data-watch>
        <div class="relative h-1.5 overflow-hidden rounded-full bg-(--d-line-strong)/60" role="progressbar" :aria-valuenow="watched" aria-valuemin="0" aria-valuemax="100" :aria-label="t('ភាគរយនៃវីដេអូដែលបានមើល', 'Share of the video watched')">
          <span class="block h-full rounded-full transition-[width] duration-500" :class="watched >= required ? 'bg-(--d-done)' : 'bg-(--d-accent)'" :style="{ width: watched + '%' }"></span>
        </div>
        <p class="mt-2 text-sm leading-relaxed text-(color:--d-muted)">
          {{ watched >= required
            ? t('អ្នកមើលវីដេអូគ្រប់គ្រាន់ហើយ។', 'You have watched enough of the video.')
            : t(`មើលវីដេអូ ${required}% ទើបរៀនចប់ · ឥឡូវ ${watched}%`, `Watch ${required}% of the video to finish · ${watched}% so far`) }}
        </p>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <button type="button" data-complete :disabled="completing || (!completed && !eligible)" class="h-12 flex-1 cursor-pointer px-6 text-[15px] disabled:cursor-not-allowed sm:flex-none" :class="completed || eligible ? 'dash-solid' : 'dash-outline'" @click="emit('action')" @mouseenter="hasNext && !isNextLocked && emit('prefetch-next')">
          <LoaderCircle v-if="completing" class="size-[18px] animate-spin" aria-hidden="true" /><Check v-else-if="!completed" class="size-[18px]" aria-hidden="true" />{{ actionLabel }}<ArrowRight v-if="completed && hasNext && !completing" class="size-[18px]" aria-hidden="true" />
        </button>
        <button type="button" :disabled="!hasPrevious" :class="step" :aria-label="t('មេរៀនមុន', 'Previous lesson')" :title="t('មេរៀនមុន', 'Previous lesson')" @click="emit('previous')" @mouseenter="hasPrevious && emit('prefetch-previous')"><ChevronLeft class="size-5" /></button>
        <button type="button" :disabled="!hasNext || isNextLocked" :class="step" :aria-label="t('មេរៀនបន្ទាប់', 'Next lesson')" :title="isNextLocked && hasNext ? t('រៀនមេរៀននេះឲ្យចប់សិន', 'Finish this lesson first') : t('មេរៀនបន្ទាប់', 'Next lesson')" @click="emit('next')" @mouseenter="hasNext && !isNextLocked && emit('prefetch-next')"><Lock v-if="isNextLocked && hasNext" class="size-4" /><ChevronRight v-else class="size-5" /></button>
      </div>
    </div>

    <ul v-if="tasks.length && !completed" class="divide-y divide-(--d-line) rounded-[14px] border border-(color:--d-line-strong) bg-(--d-panel)">
      <li v-for="task in tasks" :key="task.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
        <span class="flex min-w-0 items-center gap-3 text-[15px] leading-relaxed text-(color:--d-ink)"><Check v-if="task.satisfied" class="size-5 shrink-0 text-(color:--d-done)" aria-hidden="true" /><ClipboardList v-else class="size-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" />{{ task.title }}</span>
        <span v-if="task.satisfied" class="text-sm text-(color:--d-done)">{{ t('ធ្វើរួច', 'Done') }}</span>
        <Link v-else :href="task.href" class="dash-outline h-10 px-4 text-sm">{{ task.is_assignment ? t('ធ្វើកិច្ចការនេះសិន', 'Do this assignment first') : t('ធ្វើកម្រងសំណួរនេះសិន', 'Take this quiz first') }}</Link>
      </li>
    </ul>
  </header>
</template>
