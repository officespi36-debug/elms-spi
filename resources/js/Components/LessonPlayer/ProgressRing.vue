<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Award, CheckCircle2, Flame, Sparkles } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{
  percent: number
  completedCount: number
  totalCount: number
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const clampedPercent = computed(() => Math.max(0, Math.min(100, Math.round(props.percent || 0))))
const remainingCount = computed(() => Math.max(0, (props.totalCount || 0) - (props.completedCount || 0)))
const isDone = computed(() => clampedPercent.value >= 100 && (props.totalCount || 0) > 0)

const radius = 34
const circumference = 2 * Math.PI * radius
const dashOffset = computed(() => circumference * (1 - clampedPercent.value / 100))

const statusLabel = computed(() => {
  if (isDone.value) {
    return isKm.value ? 'បានបញ្ចប់វគ្គសិក្សាដោយជោគជ័យ!' : 'Course completed!'
  }
  if (remainingCount.value === 1) {
    return isKm.value ? 'នៅសល់ ១ មេរៀនទៀតដើម្បីបញ្ចប់វគ្គសិក្សា' : '1 lesson left to finish the course'
  }
  if (clampedPercent.value >= 50) {
    return isKm.value
      ? `នៅសល់ ${remainingCount.value} មេរៀនទៀតដើម្បីបញ្ចប់វគ្គសិក្សា`
      : `${remainingCount.value} lessons left to finish the course`
  }
  if (clampedPercent.value > 0) {
    return isKm.value ? 'រក្សាល្បឿនសិក្សាដ៏ល្អនេះបន្តទៀត' : 'Keep up the great momentum'
  }
  return isKm.value ? 'ចាប់ផ្តើមមេរៀនដំបូងរបស់អ្នក' : "Let's start your first lesson"
})
</script>

<template>
  <section
    :aria-label="isKm ? 'វឌ្ឍនភាពវគ្គសិក្សា' : 'Course progress'"
    class="relative overflow-hidden bg-gradient-to-br from-white via-white to-indigo-50/45 dark:from-student-panel dark:via-student-panel dark:to-indigo-950/20 border border-slate-200/80 dark:border-student-line rounded-[22px] p-5 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4"
  >
    <div class="flex items-center gap-4">
      <!-- Animated SVG Circular Progress Ring -->
      <div class="relative w-[78px] h-[78px] shrink-0 flex items-center justify-center">
        <svg class="w-[78px] h-[78px] -rotate-90" viewBox="0 0 80 80" aria-hidden="true">
          <defs>
            <linearGradient id="lessonProgressGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" style="stop-color: var(--d-accent)" />
              <stop offset="100%" style="stop-color: var(--d-accent)" />
            </linearGradient>
            <linearGradient id="lessonProgressDoneGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#10b981" />
              <stop offset="100%" stop-color="#14b8a6" />
            </linearGradient>
          </defs>
          <circle
            cx="40"
            cy="40"
            :r="radius"
            fill="none"
            stroke-width="6.5"
            class="stroke-slate-100 dark:stroke-student-raised"
          />
          <circle
            cx="40"
            cy="40"
            :r="radius"
            fill="none"
            stroke-width="6.5"
            stroke-linecap="round"
            :stroke="isDone ? 'url(#lessonProgressDoneGrad)' : 'url(#lessonProgressGrad)'"
            :stroke-dasharray="circumference"
            :stroke-dashoffset="dashOffset"
            class="transition-[stroke-dashoffset] duration-700 ease-[cubic-bezier(0.22,1,0.36,1)]"
          />
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center">
          <span
            :class="isDone ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
            class="text-sm font-extrabold tabular-nums leading-none"
          >
            {{ clampedPercent }}%
          </span>
        </div>
      </div>

      <div class="min-w-0 flex-1 space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <p class="text-sm font-bold text-slate-900 dark:text-white truncate">
            {{ isKm ? 'វឌ្ឍនភាពវគ្គសិក្សា' : 'Course Progress' }}
          </p>
          <span
            :class="isDone
              ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300'
              : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300'"
            class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums shrink-0"
          >
            {{ completedCount }}/{{ totalCount }}
          </span>
        </div>

        <p class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">
          {{ completedCount }} {{ isKm ? 'ក្នុងចំណោម' : 'of' }} {{ totalCount }} {{ isKm ? 'មេរៀនបានបញ្ចប់' : 'lessons completed' }}
        </p>

        <p
          :class="isDone ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400'"
          class="text-[11px] font-semibold leading-relaxed flex items-start gap-1"
        >
          <CheckCircle2 v-if="isDone" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
          <Flame v-else-if="clampedPercent >= 50" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
          <Sparkles v-else class="w-3.5 h-3.5 shrink-0 mt-0.5" />
          <span class="leading-snug">{{ statusLabel }}</span>
        </p>
      </div>
    </div>

    <!-- Certificate shortcut when 100% completed -->
    <Link
      v-if="isDone"
      href="/student/certificates/my-certificates"
      prefetch="hover"
      cache-for="3m"
      class="w-full py-2.5 px-4 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white text-xs font-bold shadow-[0_4px_12px_rgba(16,185,129,0.24)] inline-flex items-center justify-center gap-1.5 transition-all active:scale-95"
    >
      <Award class="w-4 h-4" />
      <span>{{ isKm ? 'មើលវិញ្ញាបនបត្ររបស់អ្នក' : 'View Your Certificate' }}</span>
    </Link>
  </section>
</template>
