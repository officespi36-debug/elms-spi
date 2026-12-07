<script setup lang="ts">
import { computed } from 'vue'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{
  percent: number
  completedCount: number
  totalCount: number
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const clampedPercent = computed(() => Math.max(0, Math.min(100, Math.round(props.percent || 0))))
const radius = 34
const circumference = 2 * Math.PI * radius
const dashOffset = computed(() => circumference * (1 - clampedPercent.value / 100))

const motivationalText = computed(() => {
  if (clampedPercent.value >= 100) {
    return isKm.value ? 'បានបញ្ចប់វគ្គសិក្សាដោយជោគជ័យ' : 'Course completed'
  }
  if (clampedPercent.value >= 50) {
    return isKm.value ? 'ជិតដល់គោលដៅហើយ បន្តទៀត!' : 'Halfway there — keep going!'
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
    class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[20px] p-5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] flex items-center gap-4"
  >
    <!-- Animated SVG Circular Progress Ring -->
    <div class="relative w-20 h-20 shrink-0 flex items-center justify-center">
      <svg class="w-20 h-20 -rotate-90" viewBox="0 0 80 80" aria-hidden="true">
        <defs>
          <linearGradient id="lessonProgressGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#6366f1" />
            <stop offset="100%" stop-color="#7c3aed" />
          </linearGradient>
        </defs>
        <circle
          cx="40"
          cy="40"
          :r="radius"
          fill="none"
          stroke-width="6.5"
          class="stroke-slate-100 dark:stroke-[#282a2c]"
        />
        <circle
          cx="40"
          cy="40"
          :r="radius"
          fill="none"
          stroke-width="6.5"
          stroke-linecap="round"
          :stroke="clampedPercent >= 100 ? '#10b981' : 'url(#lessonProgressGrad)'"
          :stroke-dasharray="circumference"
          :stroke-dashoffset="dashOffset"
          class="transition-[stroke-dashoffset] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
        />
      </svg>
      <span class="absolute text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">
        {{ clampedPercent }}%
      </span>
    </div>

    <div class="min-w-0 space-y-1">
      <p class="text-sm font-bold text-slate-900 dark:text-white">
        {{ isKm ? 'វឌ្ឍនភាពវគ្គសិក្សា' : 'Course Progress' }}
      </p>
      <p class="text-xs font-semibold text-slate-600 dark:text-slate-300 tabular-nums">
        {{ completedCount }} / {{ totalCount }} {{ isKm ? 'មេរៀនបានបញ្ចប់' : 'lessons completed' }}
      </p>
      <p
        :class="clampedPercent >= 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400'"
        class="text-xs font-medium leading-relaxed"
      >
        {{ motivationalText }}
      </p>
    </div>
  </section>
</template>
