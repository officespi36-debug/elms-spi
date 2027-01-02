<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Play, Star, Users } from 'lucide-vue-next'
import CourseCover from './CourseCover.vue'
import CourseLevel from './CourseLevel.vue'
import CourseMark from './CourseMark.vue'
import LessonBar from './LessonBar.vue'
import { useLanguage } from '@/Services/i18n'

// One course, as a card or as a row. `title` is the English title of the poster, `name` the one to read.
const props = defineProps<{
  title: string; name: string; image?: string | null; major?: string | null; tags?: string[]
  teacher?: string | null; level?: string | null; students?: number; rating?: number | null; reviews?: number
  href: string; playHref?: string | null; row?: boolean; isNew?: boolean; note?: string | null
  opened?: boolean // a lesson was opened, none is finished yet
  progress?: { done: number; total: number; percent: number } | null
}>()
defineEmits<{ open: [] }>()

const { currentLang } = useLanguage()
const t = (kh: string, en: string) => (currentLang.value === 'km' ? kh : en)
const lessons = computed(() => (props.progress ? t(`${props.progress.done} នៃ ${props.progress.total} មេរៀន`, `${props.progress.done} of ${props.progress.total} lessons`) : ''))
const openedText = computed(() => t('បានបើករៀនហើយ', 'Lesson opened'))
</script>

<template>
  <!-- Row -->
  <li v-if="row" data-course class="course-card group relative flex flex-col gap-3 border-b border-(color:--d-line) py-4 sm:flex-row sm:items-center sm:gap-6">
    <div class="shrink-0 sm:w-[220px]">
      <div class="relative overflow-hidden rounded-[16px]">
        <CourseCover :title="title" :major="major" :image="image" />
        <Link v-if="playHref" :href="playHref" prefetch="hover" cache-for="30s" class="nav-motion absolute bottom-2 right-2 z-[2] grid size-11 place-items-center rounded-full bg-black/75 text-white transition-colors hover:bg-(--d-accent-fill)" :aria-label="t(`រៀន៖ ${name}`, `Study: ${name}`)" @click="$emit('open')"><Play class="size-4 translate-x-px fill-current" aria-hidden="true" /></Link>
      </div>
      <LessonBar v-if="progress?.total" class="mt-2" :done="progress.done" :total="progress.total" :percent="progress.percent" :label="lessons" />
    </div>
    <div class="min-w-0 flex-1">
      <h2 class="line-clamp-2 text-[17px] font-semibold leading-[1.65] text-(color:--d-ink)"><Link :href="href" prefetch="hover" cache-for="30s" class="card-link hover:text-(color:--d-accent)" @click="$emit('open')">{{ name }}</Link><span v-if="isNew" class="ml-2 rounded-full bg-(--d-raised) px-2.5 py-0.5 text-[13px] font-medium text-(color:--d-done)">{{ t('ថ្មី', 'New') }}</span></h2>
      <p class="text-sm leading-[1.8] text-(color:--d-ink)">{{ teacher }}</p>
      <p class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm leading-relaxed text-(color:--d-muted)">
        <span v-if="progress?.total" class="tabular-nums" :class="progress.done >= progress.total && 'text-(color:--d-done)'">{{ lessons }}</span>
        <span v-if="opened">{{ openedText }}</span>
        <CourseLevel :level="level" />
        <span v-if="students" class="inline-flex items-center gap-1.5 tabular-nums"><Users class="size-4" aria-hidden="true" />{{ t(`${students} នាក់`, `${students} ${students === 1 ? 'student' : 'students'}`) }}</span>
        <span v-if="note">{{ note }}</span>
      </p>
    </div>
    <div class="relative z-[2] flex shrink-0 items-center gap-2"><slot name="corner" :row="true" /><slot /></div>
  </li>

  <!-- Card -->
  <li v-else data-course class="course-card edge-light nav-motion group relative flex flex-col overflow-hidden rounded-[24px] border border-(color:--d-line) bg-(--d-panel)">
    <CourseCover :title="title" :major="major" :image="image" />
    <span v-if="isNew" class="absolute right-3 top-3 z-[2] rounded-full bg-black/75 px-3 py-1 text-[13px] leading-relaxed text-white">{{ t('ថ្មី', 'New') }}</span>
    <div class="absolute right-3 top-3 z-[2]"><slot name="corner" :row="false" /></div>
    <div class="flex min-w-0 flex-1 flex-col px-4 pb-4 sm:px-5">
      <span class="relative -mt-7 grid size-12 shrink-0 place-items-center rounded-full border border-(color:--d-line-strong) bg-(--d-canvas)"><CourseMark :title="title" :major="major" class="size-6" /></span>
      <h2 class="mt-2.5 line-clamp-2 text-base font-semibold leading-[1.65] text-(color:--d-ink)"><Link :href="href" prefetch="hover" cache-for="30s" class="card-link edge-title nav-motion" @click="$emit('open')">{{ name }}</Link></h2>
      <p class="mt-0.5 flex items-center justify-between gap-3 text-sm leading-[1.8] text-(color:--d-muted)">
        <span class="truncate">{{ teacher }}</span>
        <span v-if="rating" role="img" class="flex shrink-0 items-center gap-1 tabular-nums text-(color:--d-ink)" :aria-label="t(`ពិន្ទុ ${rating} លើ 5 ពីសិស្ស ${reviews} នាក់`, `Rated ${rating} of 5 by ${reviews} students`)"><Star class="size-4 fill-amber-500 text-amber-500" aria-hidden="true" />{{ rating }} ({{ reviews }})</span>
      </p>
      <ul v-if="tags?.length" class="mt-2 flex h-[26px] flex-wrap gap-1.5 overflow-hidden" :aria-label="t('ជំនាញ និងមុខវិជ្ជា', 'Major and subject')">
        <li v-for="tag in tags" :key="tag" class="max-w-full truncate rounded-full bg-(--d-raised) px-3 py-0.5 text-[13px] leading-[1.7] text-(color:--d-ink)">{{ tag }}</li>
      </ul>
      <p class="mb-3.5 mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm leading-relaxed text-(color:--d-muted)">
        <CourseLevel :level="level" />
        <span v-if="students" class="inline-flex items-center gap-1.5 tabular-nums"><Users class="size-4" aria-hidden="true" />{{ t(`${students} នាក់`, `${students} ${students === 1 ? 'student' : 'students'}`) }}</span>
      </p>
      <LessonBar v-if="progress?.total" class="mt-auto" :done="progress.done" :total="progress.total" :percent="progress.percent" :label="lessons" />
      <div v-else class="mt-auto h-px bg-(--d-line)"></div>
      <div class="flex min-h-10 flex-wrap items-center justify-between gap-x-2 gap-y-3 pt-3">
        <span v-if="note" class="text-sm font-medium leading-relaxed text-(color:--d-muted)">{{ note }}</span>
        <span v-else class="text-sm tabular-nums leading-relaxed" :class="progress && progress.done >= progress.total ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'">{{ lessons }}<span v-if="opened" class="block text-[13px] leading-normal text-(color:--d-ink)">{{ openedText }}</span></span>
        <span class="relative z-[2] ml-auto flex gap-2"><slot /></span>
      </div>
    </div>
  </li>
</template>

<style scoped>
/* The whole course opens its page; the buttons sit above that link. */
.card-link::after { content: ''; position: absolute; inset: 0; z-index: 1; border-radius: 24px; }
.course-card:has(.card-link:focus-visible) { border-color: var(--d-accent); }
@media (hover: hover) {
  .course-card:hover :deep(.cover-photo img) { filter: none; }
  .course-card:hover :deep(.cover-photo::after) { opacity: 0; }
}
</style>
