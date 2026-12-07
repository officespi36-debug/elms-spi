<script setup lang="ts">
import { computed } from 'vue'
import { BookOpen, FlaskConical, Clock, CheckCircle2, FileText, Sparkles, ArrowDown } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{
  title: string
  description?: string | null
  lessonType?: string | null
  durationFormatted?: string | null
  lessonNumber: number
  totalLessons: number
  resourcesCount?: number
  objectives?: string[] | null
  thumbnailUrl?: string | null
}>()

const emit = defineEmits<{
  (e: 'start-lesson'): void
  (e: 'read-materials'): void
  (e: 'ask-ai'): void
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const typeLabel = computed(() => {
  if (props.lessonType === 'lab') return isKm.value ? 'អនុវត្តផ្ទាល់' : 'Practice Lab'
  return isKm.value ? 'មេរៀនសិក្សា' : 'Study Lesson'
})

const learnPoints = computed(() => {
  if (props.objectives && props.objectives.length > 0) {
    return props.objectives.slice(0, 3)
  }
  return isKm.value
    ? [
        'យល់ដឹងពីគោលគំនិតស្នូល និងមូលដ្ឋានគ្រឹះនៃមេរៀននេះ',
        'អនុវត្តផ្ទាល់ជាមួយឧទាហរណ៍ និងឯកសារណែនាំជាជំហានៗ',
        'ត្រៀមខ្លួនសម្រាប់មេរៀនបន្ទាប់ និងការវាយតម្លៃសមត្ថភាព',
      ]
    : [
        'Understand the core concepts and foundations of this lesson',
        'Practice hands-on with guided examples and study materials',
        'Prepare for the next unit and competency assessment',
      ]
})
</script>

<template>
  <section
    :aria-label="isKm ? 'សេចក្តីសង្ខេបមេរៀន' : 'Lesson overview'"
    class="relative rounded-[22px] overflow-hidden bg-gradient-to-br from-[#f8f9ff] via-white to-[#f5f3ff] dark:from-[#1e1f26] dark:via-[#1e1f20] dark:to-[#221f2d] border border-indigo-100/90 dark:border-[#2d2f31] shadow-[0_4px_24px_rgba(99,102,241,0.06)] p-5 sm:p-6"
  >
    <!-- Soft subtle background thumbnail wash (very gentle) -->
    <div
      v-if="thumbnailUrl"
      class="absolute inset-y-0 right-0 w-1/2 bg-cover bg-center opacity-[0.07] dark:opacity-[0.08] pointer-events-none"
      :style="{ backgroundImage: `url(${thumbnailUrl})` }"
    ></div>
    <div class="absolute inset-0 bg-gradient-to-r from-[#f8f9ff] via-[#ffffff]/95 to-transparent dark:from-[#1e1f26] dark:via-[#1e1f20]/95 dark:to-transparent pointer-events-none"></div>

    <div class="relative z-10 space-y-4">
      <!-- Compact Meta Row -->
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/70 dark:border-indigo-800/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold">
            <FlaskConical v-if="lessonType === 'lab'" class="w-3.5 h-3.5" />
            <BookOpen v-else class="w-3.5 h-3.5" />
            <span>{{ typeLabel }}</span>
          </span>

          <span
            v-if="durationFormatted"
            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/90 dark:bg-[#282a2c] border border-slate-200/80 dark:border-[#34373a] text-slate-600 dark:text-slate-300 text-[11px] font-medium tabular-nums"
          >
            <Clock class="w-3 h-3 text-indigo-500" />
            <span>{{ durationFormatted }}</span>
          </span>

          <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/90 dark:bg-[#282a2c] border border-slate-200/80 dark:border-[#34373a] text-slate-600 dark:text-slate-300 text-[11px] font-medium tabular-nums">
            {{ isKm ? `មេរៀនទី ${lessonNumber} នៃ ${totalLessons || 1}` : `Lesson ${lessonNumber} of ${totalLessons || 1}` }}
          </span>
        </div>

        <button
          type="button"
          @click="emit('ask-ai')"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-[#282a2c] hover:bg-indigo-50 dark:hover:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/40 text-indigo-600 dark:text-indigo-300 text-[11px] font-bold transition-all active:scale-95 cursor-pointer"
        >
          <Sparkles class="w-3.5 h-3.5" />
          <span>{{ isKm ? 'សួរ AI Tutor' : 'Ask AI Tutor' }}</span>
        </button>
      </div>

      <!-- Description -->
      <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl">
        {{ description || (isKm
          ? 'សិក្សាខ្លឹមសារមេរៀន និងឯកសារជំនួយខាងក្រោម រួចចុចបញ្ចប់មេរៀនដើម្បីបន្តទៅមេរៀនបន្ទាប់។'
          : 'Study the lesson notes and materials below, then mark this lesson complete to continue.') }}
      </p>

      <!-- Clean 3-column / responsive objectives strip -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <div
          v-for="(item, idx) in learnPoints"
          :key="idx"
          class="flex items-start gap-2 p-2.5 rounded-xl bg-white/85 dark:bg-[#151618]/80 border border-slate-200/70 dark:border-[#2d2f31] text-[11px] sm:text-xs text-slate-700 dark:text-slate-200 leading-relaxed"
        >
          <CheckCircle2 class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5" />
          <span>{{ item }}</span>
        </div>
      </div>

      <!-- Compact Action Pills -->
      <div class="flex flex-wrap items-center gap-2.5 pt-1">
        <button
          type="button"
          @click="emit('start-lesson')"
          class="h-10 px-5 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs font-bold shadow-[0_4px_14px_rgba(99,102,241,0.28)] hover:-translate-y-0.5 active:scale-95 transition-all inline-flex items-center gap-1.5 cursor-pointer"
        >
          <ArrowDown class="w-3.5 h-3.5" />
          <span>{{ isKm ? 'អានខ្លឹមសារមេរៀន' : 'Read Lesson' }}</span>
        </button>

        <button
          type="button"
          @click="emit('read-materials')"
          class="h-10 px-4 rounded-full bg-white dark:bg-[#232528] hover:bg-slate-50 dark:hover:bg-[#2d2f33] border border-slate-200/90 dark:border-[#2d2f31] text-slate-700 dark:text-slate-200 text-xs font-semibold hover:-translate-y-0.5 active:scale-95 transition-all inline-flex items-center gap-1.5 cursor-pointer"
        >
          <FileText class="w-3.5 h-3.5 text-indigo-500" />
          <span>{{ isKm ? 'ឯកសារសិក្សា' : 'Materials' }}</span>
          <span
            v-if="(resourcesCount ?? 0) > 0"
            class="px-1.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold tabular-nums"
          >
            {{ resourcesCount }}
          </span>
        </button>
      </div>
    </div>
  </section>
</template>
