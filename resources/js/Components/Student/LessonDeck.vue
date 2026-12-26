<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, ArrowRight, Check, Lock, Play } from 'lucide-vue-next'
import DotNumber from './DotNumber.vue'

export interface DeckLesson { key: string; title: string; chapter: string; duration: string; completed: boolean; href: string | null }

// The course as a stack of cards, one lesson each. It opens on the lesson the student is at.
const props = defineProps<{ lessons: DeckLesson[]; enrolled: boolean; lang: 'km' | 'en' }>()
const km = computed(() => props.lang === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const at = ref(Math.max(0, props.enrolled ? props.lessons.findIndex(l => !l.completed) : 0))
const lesson = computed(() => props.lessons[Math.min(at.value, props.lessons.length - 1)])
const behind = computed(() => props.lessons.slice(at.value + 1, at.value + 3))
const go = (step: number) => { at.value = Math.min(props.lessons.length - 1, Math.max(0, at.value + step)) }
let from: number | null = null
const press = (x: number) => { from = x }
const swipe = (x: number) => {
  if (from !== null && Math.abs(x - from) > 48) go(x < from ? 1 : -1)
  from = null
}
const count = (n: number) => t(`មេរៀនទី ${n} នៃ ${props.lessons.length}`, `Lesson ${n} of ${props.lessons.length}`)
const arrow = 'nav-motion grid size-12 cursor-pointer place-items-center rounded-full border border-(color:--d-line-strong) text-(color:--d-ink) transition-colors hover:border-(color:--d-ink) disabled:cursor-not-allowed disabled:opacity-40'
</script>

<template>
  <div v-if="lesson" role="group" :aria-label="t('មេរៀនក្នុងវគ្គ', 'Lessons of the course')" @keydown.left="go(-1)" @keydown.right="go(1)">
    <div class="relative mx-auto max-w-4xl" :style="{ paddingTop: `${behind.length * 22}px` }" @touchstart.passive="press($event.touches[0].clientX)" @touchend.passive="swipe($event.changedTouches[0].clientX)">
      <div v-for="(b, i) in behind" :key="b.key" aria-hidden="true" class="absolute inset-x-0 h-24 rounded-2xl border border-(color:--d-line-strong) bg-(--d-panel) px-6 pt-1 text-right text-[13px] text-(color:--d-muted)" :style="{ top: `${(behind.length - 1 - i) * 22}px`, left: `${(i + 1) * 3}%`, right: `${(i + 1) * 3}%`, zIndex: 2 - i, opacity: 1 - i * 0.35 }"></div>
      <article class="relative z-[3] overflow-hidden rounded-2xl border border-(color:--d-line-strong) bg-(--d-panel)" data-deck>
        <header class="flex h-12 items-center justify-between gap-4 border-b border-(color:--d-line) px-5 text-[13px] text-(color:--d-muted)">
          <span class="min-w-0 truncate">{{ lesson.chapter }}</span><span class="shrink-0 tabular-nums" aria-live="polite">{{ count(at + 1) }}</span>
        </header>
        <div class="grid gap-6 p-5 sm:p-6 md:grid-cols-[1.1fr_1fr] md:items-center">
          <div class="rounded-xl bg-[#0c0d10] p-4"><DotNumber :value="at + 1" :done="enrolled && lesson.completed" class="w-full" /></div>
          <div class="min-w-0 md:min-h-44 md:py-2">
            <p v-if="enrolled && lesson.completed" class="inline-flex items-center gap-1.5 text-sm text-(color:--d-done)"><Check class="size-4" aria-hidden="true" />{{ t('រៀនចប់', 'Done') }}</p>
            <p v-else-if="!lesson.href" class="inline-flex items-center gap-1.5 text-sm text-(color:--d-muted)"><Lock class="size-4" aria-hidden="true" />{{ enrolled ? t('រៀនមេរៀនមុនឲ្យចប់សិន', 'Finish the lesson before it first') : t('ចុះឈ្មោះដើម្បីរៀន', 'Enroll to study') }}</p>
            <h3 class="mt-2 text-xl font-medium leading-[1.6] text-(color:--d-ink) sm:text-2xl sm:leading-[1.6]">{{ lesson.title }}</h3>
            <p v-if="lesson.duration" class="mt-1 text-sm tabular-nums leading-relaxed text-(color:--d-muted)">{{ lesson.duration }}</p>
            <Link v-if="lesson.href" :href="lesson.href" prefetch="hover" cache-for="3m" class="mt-5 h-11 px-5 text-sm" :class="enrolled && lesson.completed ? 'dash-outline' : 'dash-solid'"><Play class="size-4 fill-current" aria-hidden="true" />{{ enrolled && lesson.completed ? t('មើលម្តងទៀត', 'Watch again') : t('រៀនមេរៀននេះ', 'Study this lesson') }}</Link>
          </div>
        </div>
      </article>
    </div>
    <div v-if="lessons.length > 1" class="mt-6 flex items-center justify-center gap-6">
      <button type="button" :disabled="at === 0" :class="arrow" :aria-label="t('មេរៀនមុន', 'Previous lesson')" @click="go(-1)"><ArrowLeft class="size-5" /></button>
      <span class="min-w-14 text-center text-sm tabular-nums text-(color:--d-muted)" aria-hidden="true">{{ at + 1 }} / {{ lessons.length }}</span>
      <button type="button" :disabled="at === lessons.length - 1" :class="arrow" :aria-label="t('មេរៀនបន្ទាប់', 'Next lesson')" @click="go(1)"><ArrowRight class="size-5" /></button>
    </div>
  </div>
</template>
