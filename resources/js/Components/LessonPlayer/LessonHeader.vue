<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, ChevronLeft, ChevronRight, Lock, BookOpen, PlayCircle, FlaskConical } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{
  title: string
  courseTitle: string
  teacherName?: string
  majorName?: string | null
  subjectName?: string | null
  lessonType?: string
  completedCount?: number
  totalCount?: number
  totalDuration?: string | null
  progressPercent?: number
  backHref?: string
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
  <header
    class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[20px] px-4 sm:px-5 py-3.5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-all duration-200"
  >
    <div class="flex items-center gap-3.5 min-w-0">
      <Link
        :href="backHref || '/student/my-courses/enrolled'"
        prefetch="hover"
        cache-for="3m"
        :aria-label="isKm ? 'ត្រឡប់ទៅវគ្គសិក្សាបច្ចុប្បន្ន' : 'Back to Current Courses'"
        class="w-10 h-10 rounded-xl border border-slate-200/80 dark:border-[#2d2f31] bg-slate-50/90 dark:bg-[#282a2c] hover:bg-indigo-50 dark:hover:bg-indigo-950/40 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300 flex items-center justify-center shrink-0 transition-colors"
      >
        <ArrowLeft class="w-4 h-4" />
      </Link>

      <div
        class="w-11 h-11 rounded-xl bg-gradient-to-br from-indigo-50 to-violet-50 dark:from-indigo-950/60 dark:to-violet-950/50 border border-indigo-200/60 dark:border-indigo-800/40 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0"
        aria-hidden="true"
      >
        <FlaskConical v-if="lessonType === 'lab'" class="w-5 h-5" />
        <PlayCircle v-else-if="lessonType === 'video'" class="w-5 h-5" />
        <BookOpen v-else class="w-5 h-5" />
      </div>

      <div class="min-w-0">
        <h1 class="font-khmer-sans text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-snug truncate">
          {{ title }}
        </h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed truncate">
          <span>{{ courseTitle }}</span>
          <span v-if="teacherName" class="mx-1.5 text-slate-300 dark:text-slate-600">•</span>
          <span v-if="teacherName">{{ teacherName }}</span>
        </p>
        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
          <span v-if="majorName" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-800/40">
            {{ majorName }}
          </span>
          <span v-if="subjectName" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300">
            {{ subjectName }}
          </span>
          <span v-if="(totalCount ?? 0) > 0" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 tabular-nums">
            {{ completedCount ?? 0 }} / {{ totalCount }} {{ isKm ? 'មេរៀន' : 'Lessons' }}
          </span>
          <span v-if="totalDuration" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 tabular-nums">
            {{ totalDuration }}
          </span>
          <span v-if="progressPercent !== undefined" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 tabular-nums">
            {{ progressPercent }}%
          </span>
        </div>
      </div>
    </div>

    <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
      <button
        type="button"
        @click="emit('previous')"
        @mouseenter="hasPrevious && emit('prefetch-previous')"
        :disabled="!hasPrevious"
        :aria-label="isKm ? 'មេរៀនមុន' : 'Previous lesson'"
        class="min-h-[40px] px-3.5 py-2 rounded-full border border-slate-200/90 dark:border-[#2d2f31] bg-white dark:bg-[#232528] text-slate-700 dark:text-slate-200 text-xs font-semibold flex items-center gap-1.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/50"
        :class="hasPrevious ? 'hover:bg-slate-50 dark:hover:bg-[#2d2f33] hover:border-indigo-200 dark:hover:border-indigo-700/50 active:scale-95 cursor-pointer' : 'opacity-45 cursor-not-allowed'"
      >
        <ChevronLeft class="w-4 h-4" />
        <span>{{ isKm ? 'មុន' : 'Previous' }}</span>
      </button>

      <div class="relative group">
        <button
          type="button"
          @click="!isNextLocked && hasNext && emit('next')"
          @mouseenter="!isNextLocked && hasNext && emit('prefetch-next')"
          :disabled="!hasNext || isNextLocked"
          :aria-label="isNextLocked ? nextTooltip : (isKm ? 'មេរៀនបន្ទាប់' : 'Next lesson')"
          :title="isNextLocked ? nextTooltip : ''"
          class="min-h-[40px] px-4 py-2 rounded-full text-xs font-semibold flex items-center gap-1.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/50"
          :class="
            !hasNext || isNextLocked
              ? 'bg-slate-100 dark:bg-[#282a2c] text-slate-400 border border-slate-200/80 dark:border-[#2d2f31] cursor-not-allowed'
              : 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white shadow-[0_3px_12px_rgba(99,102,241,0.28)] active:scale-95 cursor-pointer'
          "
        >
          <Lock v-if="isNextLocked && hasNext" class="w-3.5 h-3.5 text-slate-400" />
          <span>{{ isKm ? 'បន្ទាប់' : 'Next' }}</span>
          <ChevronRight class="w-4 h-4" />
        </button>

        <div
          v-if="isNextLocked && hasNext"
          role="tooltip"
          class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-150 absolute right-0 top-full mt-2 w-60 p-2.5 rounded-xl bg-slate-900 text-white text-[11px] leading-relaxed shadow-xl border border-slate-700 z-30"
        >
          {{ nextTooltip }}
        </div>
      </div>
    </div>
  </header>
</template>
