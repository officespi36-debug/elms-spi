<script setup lang="ts">
import { computed } from 'vue'
import { ChevronLeft, CheckCircle2, Sparkles } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

defineProps<{
  visible: boolean
  hasPrevious: boolean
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
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')
</script>

<template>
  <Transition
    enter-active-class="transition duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
    enter-from-class="translate-y-full opacity-0"
    enter-to-class="translate-y-0 opacity-100"
    leave-active-class="transition duration-200 ease-in"
    leave-from-class="translate-y-0 opacity-100"
    leave-to-class="translate-y-full opacity-0"
  >
    <div
      v-if="visible"
      role="region"
      :aria-label="isKm ? 'របារសកម្មភាពមេរៀន' : 'Lesson action bar'"
      class="fixed bottom-0 left-0 right-0 z-30 backdrop-blur-md bg-white/90 dark:bg-[#18191b]/90 border-t border-slate-200/80 dark:border-[#2d2f31] shadow-[0_-8px_30px_rgba(15,23,42,0.08)] px-4 sm:px-6 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]"
    >
      <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
        <button
          type="button"
          @click="emit('previous')"
          :disabled="!hasPrevious"
          :aria-label="isKm ? 'មេរៀនមុន' : 'Previous lesson'"
          class="min-h-[42px] px-3.5 py-2 rounded-full border border-slate-200 dark:border-[#2d2f31] bg-white dark:bg-[#232528] text-slate-700 dark:text-slate-200 text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
        >
          <ChevronLeft class="w-4 h-4" />
          <span class="hidden sm:inline">{{ isKm ? 'មេរៀនមុន' : 'Previous' }}</span>
        </button>

        <!-- Reading progress pill with clear label -->
        <div class="hidden md:flex items-center gap-3 flex-1 max-w-xs">
          <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 whitespace-nowrap">
            {{ isKm ? 'ការអាន' : 'Reading' }}
          </span>
          <div class="flex-1 h-1.5 rounded-full bg-slate-200/80 dark:bg-[#282a2c] overflow-hidden">
            <div
              class="h-full rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] transition-all duration-300"
              :style="{ width: `${Math.min(100, Math.round(readingPercent))}%` }"
            ></div>
          </div>
          <span class="text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums">
            {{ Math.min(100, Math.round(readingPercent)) }}%
          </span>
        </div>

        <!-- Primary Complete & Continue button + celebratory confetti burst -->
        <div class="relative flex-1 sm:flex-initial">
          <button
            type="button"
            @click="emit('action')"
            :disabled="isCompleting || (!isCompleted && !isEligible)"
            class="w-full sm:w-auto min-h-[42px] px-5 py-2.5 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs sm:text-sm font-bold shadow-[0_4px_14px_rgba(99,102,241,0.3)] hover:-translate-y-0.5 active:scale-95 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
          >
            <CheckCircle2 v-if="justCompleted || isCompleted" class="w-4 h-4 text-emerald-300 animate-bounce" />
            <Sparkles v-else class="w-4 h-4" />
            <span>{{ isCompleting ? (isKm ? 'កំពុងរក្សាទុក...' : 'Saving...') : actionLabel }}</span>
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
