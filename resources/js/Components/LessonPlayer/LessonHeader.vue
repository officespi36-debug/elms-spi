<script setup lang="ts">
import { computed } from 'vue'
import { ChevronLeft, ChevronRight, Lock } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{
  title: string
  teacherName?: string
  lessonNumber?: number
  totalCount?: number
  lessonDuration?: string | null
  hasPrevious: boolean
  hasNext: boolean
  isNextLocked: boolean
}>()

const emit = defineEmits<{
  (e: 'previous'): void
  (e: 'next'): void
  (e: 'prefetch-previous'): void
  (e: 'prefetch-next'): void
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const nextTooltip = computed(() =>
  isKm.value
    ? 'បញ្ចប់មេរៀននេះដើម្បីដោះសោមេរៀនបន្ទាប់'
    : 'Complete this lesson to unlock the next one'
)
</script>

<template>
  <header class="flex flex-col justify-between gap-5 py-2 md:flex-row md:items-start">
    <div class="min-w-0">
      <p v-if="lessonNumber && totalCount" class="text-sm leading-relaxed text-(color:--d-muted)">{{ isKm ? `មេរៀនទី ${lessonNumber} នៃ ${totalCount}` : `Lesson ${lessonNumber} of ${totalCount}` }}</p>
      <h1 class="mt-1 text-2xl font-light leading-[1.5] text-(color:--d-ink) sm:text-[34px]">{{ title }}</h1>
      <p class="mt-1.5 text-sm leading-relaxed text-(color:--d-muted)">{{ [teacherName, lessonDuration].filter(Boolean).join(' · ') }}</p>
    </div>

    <div class="flex shrink-0 items-center gap-2 md:pt-7">
      <button
        type="button"
        @click="emit('previous')"
        @mouseenter="hasPrevious && emit('prefetch-previous')"
        :disabled="!hasPrevious"
        :aria-label="isKm ? 'មេរៀនមុន' : 'Previous lesson'"
        class="dash-outline h-11 px-4 text-sm cursor-pointer disabled:cursor-not-allowed"
      >
        <ChevronLeft class="w-3.5 h-3.5" />
        <span>{{ isKm ? 'មុន' : 'Prev' }}</span>
      </button>

      <div class="relative group">
        <button
          type="button"
          @click="!isNextLocked && hasNext && emit('next')"
          @mouseenter="!isNextLocked && hasNext && emit('prefetch-next')"
          :disabled="!hasNext || isNextLocked"
          :aria-label="isNextLocked ? nextTooltip : (isKm ? 'មេរៀនបន្ទាប់' : 'Next lesson')"
          :title="isNextLocked ? nextTooltip : ''"
          class="h-11 px-5 text-sm cursor-pointer disabled:cursor-not-allowed"
          :class="!hasNext || isNextLocked ? 'dash-outline' : 'dash-solid'"
        >
          <Lock v-if="isNextLocked && hasNext" class="w-3 h-3 text-slate-400" />
          <span>{{ isKm ? 'បន្ទាប់' : 'Next' }}</span>
          <ChevronRight class="w-3.5 h-3.5" />
        </button>

        <div
          v-if="isNextLocked && hasNext"
          role="tooltip"
          class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-150 absolute right-0 top-full mt-2 w-56 p-2.5 rounded-xl bg-slate-900 text-white text-[11px] leading-relaxed shadow-xl border border-slate-700 z-30"
        >
          {{ nextTooltip }}
        </div>
      </div>
    </div>
  </header>
</template>
