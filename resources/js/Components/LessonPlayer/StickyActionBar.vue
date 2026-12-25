<script setup lang="ts">
import { computed } from 'vue'
import { ArrowRight, BookOpen, CheckCircle2, ChevronLeft, GraduationCap, PlayCircle, Sparkles } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{
  visible: boolean
  hasPrevious: boolean
  hasNext?: boolean
  lessonTitle?: string
  hasVideo?: boolean
  readingPercent: number
  isCompleting: boolean
  isEligible: boolean
  isCompleted: boolean
  actionLabel: string
  justCompleted?: boolean
}>()

const emit = defineEmits<{
  (e: 'previous'): void
  (e: 'action'): void
  (e: 'prefetch-previous'): void
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const clampedPercent = computed(() => Math.max(0, Math.min(100, Math.round(props.readingPercent || 0))))
</script>

<template>
  <Transition
    enter-active-class="transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
    enter-from-class="translate-y-8 opacity-0 scale-95"
    enter-to-class="translate-y-0 opacity-100 scale-100"
    leave-active-class="transition duration-200 ease-in"
    leave-from-class="translate-y-0 opacity-100 scale-100"
    leave-to-class="translate-y-8 opacity-0 scale-95"
  >
    <div
      v-if="visible"
      role="region"
      :aria-label="isKm ? 'របារសកម្មភាពមេរៀន' : 'Lesson action bar'"
      class="fixed bottom-4 sm:bottom-5 left-1/2 -translate-x-1/2 z-30 w-[calc(100%-2rem)] max-w-2xl pointer-events-none"
    >
      <div
        class="pointer-events-auto flex items-center justify-between gap-2.5 sm:gap-3 rounded-full bg-white/92 dark:bg-student-panel/92 backdrop-blur-xl border border-slate-200/90 dark:border-student-line shadow-[0_14px_40px_rgba(15,23,42,0.14)] dark:shadow-[0_14px_40px_rgba(0,0,0,0.45)] p-2 pl-2.5"
      >
        <!-- Left: Previous Lesson Pill -->
        <button
          type="button"
          @click="emit('previous')"
          @mouseenter="hasPrevious && emit('prefetch-previous')"
          :disabled="!hasPrevious"
          :title="isKm ? 'មេរៀនមុន' : 'Previous lesson'"
          :aria-label="isKm ? 'មេរៀនមុន' : 'Previous lesson'"
          class="h-10 px-3 sm:px-3.5 rounded-full border border-slate-200/90 dark:border-student-line bg-slate-50/90 dark:bg-student-raised hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:border-indigo-200 dark:hover:border-indigo-700/50 text-slate-700 dark:text-slate-200 hover:text-indigo-700 dark:hover:text-indigo-300 text-xs font-semibold inline-flex items-center gap-1 transition-all active:scale-95 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shrink-0"
        >
          <ChevronLeft class="w-4 h-4" />
          <span class="hidden sm:inline">{{ isKm ? 'មេរៀនមុន' : 'Previous' }}</span>
        </button>

        <!-- Center: Lesson Title + Live Progress Indicator -->
        <div class="hidden md:flex flex-col justify-center gap-1 flex-1 min-w-0 px-2">
          <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-200 truncate">
              <PlayCircle v-if="hasVideo" class="w-3.5 h-3.5 text-indigo-500 shrink-0" />
              <BookOpen v-else class="w-3.5 h-3.5 text-indigo-500 shrink-0" />
              <span class="truncate">{{ lessonTitle || (hasVideo ? (isKm ? 'វឌ្ឍនភាពវីដេអូ' : 'Video progress') : (isKm ? 'វឌ្ឍនភាពអាន' : 'Reading progress')) }}</span>
            </span>
            <span
              :class="              clampedPercent >= 100 || isCompleted ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400'"
              class="text-[11px] font-extrabold tabular-nums shrink-0"
            >
              {{ isCompleted ? 100 : clampedPercent }}%
            </span>
          </div>
          <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden">
            <div
              class="h-full rounded-full transition-all duration-300 ease-out"
              :class="              clampedPercent >= 100 || isCompleted
                ? 'bg-gradient-to-r from-emerald-400 to-teal-500'
                : 'bg-gradient-to-r from-(--d-accent-fill) via-(--d-accent-fill) to-(--d-accent-fill)'"
              :style="{ width: `${isCompleted ? 100 : clampedPercent}%` }"
            ></div>
          </div>
        </div>

        <!-- Mobile Compact % Pill -->
        <div class="flex md:hidden items-center gap-2 flex-1 min-w-0 px-1">
          <div class="flex-1 h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden">
            <div
              class="h-full rounded-full transition-all duration-300"
              :class="clampedPercent >= 100 || isCompleted
                ? 'bg-gradient-to-r from-emerald-400 to-teal-500'
                : 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill)'"
              :style="{ width: `${isCompleted ? 100 : clampedPercent}%` }"
            ></div>
          </div>
          <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300 tabular-nums">
            {{ isCompleted ? 100 : clampedPercent }}%
          </span>
        </div>

        <!-- Right: Primary Complete & Continue / Finish CTA + Confetti -->
        <div class="relative shrink-0">
          <button
            type="button"
            @click="emit('action')"
            :disabled="isCompleting || (!isCompleted && !isEligible)"
            class="h-10 px-4 sm:px-5 rounded-full text-white text-xs font-bold transition-all duration-200 inline-flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
            :class="isCompleted
              ? 'bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 shadow-[0_4px_14px_rgba(16,185,129,0.3)]'
              : 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover)  hover:-translate-y-0.5'"
          >
            <span
              v-if="isCompleting"
              class="w-4 h-4 rounded-full border-2 border-white/40 border-t-white animate-spin"
            ></span>
            <CheckCircle2 v-else-if="justCompleted || isCompleted" class="w-4 h-4 text-white" :class="justCompleted ? 'animate-bounce' : ''" />
            <GraduationCap v-else-if="!hasNext" class="w-4 h-4" />
            <Sparkles v-else class="w-4 h-4" />
            <span>{{ isCompleting ? (isKm ? 'កំពុងបញ្ចប់...' : 'Completing...') : actionLabel }}</span>
            <ArrowRight v-if="hasNext && !isCompleting && !justCompleted" class="w-3.5 h-3.5" />
          </button>

          <!-- Lightweight CSS confetti burst on completion -->
          <div v-if="justCompleted" class="confetti-burst pointer-events-none" aria-hidden="true">
            <span v-for="n in 8" :key="n" :style="`--i:${n}`"></span>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
.confetti-burst {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}
.confetti-burst span {
  position: absolute;
  width: 6px;
  height: 6px;
  border-radius: 9999px;
  background: hsl(calc(var(--i) * 45), 90%, 60%);
  animation: confettiPop 650ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
}
@keyframes confettiPop {
  0% { transform: translate(0, 0) scale(0.6); opacity: 1; }
  100% {
    transform: translate(
      calc((var(--i) - 4.5) * 14px),
      calc(-28px - mod(var(--i), 3) * 10px)
    ) scale(1);
    opacity: 0;
  }
}
@media (prefers-reduced-motion: reduce) {
  .confetti-burst { display: none; }
}
</style>
