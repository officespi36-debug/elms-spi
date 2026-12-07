<script setup lang="ts">
import { computed } from 'vue'
import { BookOpen, Play, FlaskConical, Clock, CheckCircle2, Sparkles, Layers, FileText } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{
  title: string
  description?: string | null
  lessonType?: string | null
  durationFormatted?: string | null
  lessonNumber: number
  totalLessons: number
  objectives?: string[] | null
}>()

const emit = defineEmits<{
  (e: 'start-lesson'): void
  (e: 'read-materials'): void
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const typeLabel = computed(() => {
  if (props.lessonType === 'video') return isKm.value ? 'មេរៀនវីដេអូ' : 'Video Lesson'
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
    :aria-label="isKm ? 'សេចក្តីផ្តើមមេរៀន' : 'Lesson introduction'"
    class="relative rounded-[22px] overflow-hidden bg-gradient-to-br from-[#131836] via-[#1c2150] to-[#2e1f5e] border border-indigo-900/50 shadow-[0_12px_36px_rgba(23,29,66,0.22)] p-6 sm:p-8 text-white"
  >
    <!-- Soft architectural grid + ambient glow -->
    <div
      class="absolute inset-0 opacity-[0.06] pointer-events-none"
      style="background-image: linear-gradient(to right, rgba(255,255,255,0.25) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.25) 1px, transparent 1px); background-size: 36px 36px;"
    ></div>
    <div class="absolute -top-20 -right-16 w-72 h-72 rounded-full bg-violet-500/25 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>

    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
      <!-- Left: Meta pills, title, description, learning objectives, CTAs -->
      <div class="lg:col-span-8 space-y-4">
        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-500/25 border border-indigo-300/30 text-indigo-100 text-xs font-semibold">
            <FlaskConical v-if="lessonType === 'lab'" class="w-3.5 h-3.5" />
            <Play v-else-if="lessonType === 'video'" class="w-3.5 h-3.5" />
            <BookOpen v-else class="w-3.5 h-3.5" />
            <span>{{ typeLabel }}</span>
          </span>

          <span
            v-if="durationFormatted"
            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-slate-200 text-xs font-medium tabular-nums"
          >
            <Clock class="w-3.5 h-3.5 text-indigo-300" />
            <span>{{ durationFormatted }}</span>
          </span>

          <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/10 border border-white/15 text-slate-200 text-xs font-medium tabular-nums">
            {{ isKm ? `មេរៀនទី ${lessonNumber} នៃ ${totalLessons || 1}` : `Lesson ${lessonNumber} of ${totalLessons || 1}` }}
          </span>
        </div>

        <div class="space-y-2">
          <h2 class="text-xl sm:text-2xl lg:text-[26px] font-extrabold text-white tracking-tight leading-snug">
            {{ title }}
          </h2>
          <p class="text-sm sm:text-[15px] text-slate-200/90 leading-relaxed max-w-2xl">
            {{ description || (isKm
              ? 'សូមអានខ្លឹមសារមេរៀន និងឯកសារជំនួយខាងក្រោម រួចចុចបញ្ចប់មេរៀនដើម្បីដោះសោមេរៀនបន្ទាប់។'
              : 'Read the lesson content and study materials below, then mark this lesson complete to continue.') }}
          </p>
        </div>

        <div class="pt-1 space-y-1.5">
          <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-300">
            {{ isKm ? 'អ្វីដែលអ្នកនឹងរៀន' : 'What you will learn' }}
          </p>
          <ul class="space-y-1.5">
            <li
              v-for="(item, idx) in learnPoints"
              :key="idx"
              class="flex items-start gap-2 text-xs sm:text-sm text-slate-200 leading-relaxed"
            >
              <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" />
              <span>{{ item }}</span>
            </li>
          </ul>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
          <button
            type="button"
            @click="emit('start-lesson')"
            class="min-h-[44px] w-full sm:w-auto px-6 py-2.5 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs sm:text-sm font-bold shadow-[0_6px_20px_rgba(99,102,241,0.38)] hover:-translate-y-0.5 active:scale-95 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300"
          >
            <Play class="w-4 h-4 fill-current" />
            <span>{{ isKm ? 'ចាប់ផ្តើមមេរៀន' : 'Start Lesson' }}</span>
          </button>

          <button
            type="button"
            @click="emit('read-materials')"
            class="min-h-[44px] w-full sm:w-auto px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/15 border border-white/20 text-white text-xs sm:text-sm font-semibold backdrop-blur-sm hover:-translate-y-0.5 active:scale-95 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
          >
            <FileText class="w-4 h-4" />
            <span>{{ isKm ? 'អានឯកសារ' : 'Read Materials' }}</span>
          </button>
        </div>
      </div>

      <!-- Right: Decorative glassmorphism icon cluster -->
      <div class="hidden lg:flex lg:col-span-4 items-center justify-center" aria-hidden="true">
        <div class="relative w-52 h-48 flex items-center justify-center">
          <div class="w-28 h-28 rounded-3xl bg-white/10 backdrop-blur-xl border border-white/20 shadow-2xl flex items-center justify-center rotate-3">
            <BookOpen class="w-12 h-12 text-indigo-200" />
          </div>
          <div class="absolute top-2 right-3 w-12 h-12 rounded-2xl bg-indigo-500/30 backdrop-blur-md border border-indigo-300/30 flex items-center justify-center -rotate-6 shadow-lg">
            <Sparkles class="w-6 h-6 text-indigo-200" />
          </div>
          <div class="absolute bottom-3 left-2 w-12 h-12 rounded-2xl bg-emerald-500/25 backdrop-blur-md border border-emerald-300/30 flex items-center justify-center rotate-6 shadow-lg">
            <Layers class="w-6 h-6 text-emerald-200" />
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
