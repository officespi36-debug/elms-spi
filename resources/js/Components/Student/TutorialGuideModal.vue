<script setup lang="ts">
// Step-by-step "how to use the student portal" guide (opened from the top bar menu).
// Open it with: window.dispatchEvent(new Event('open-student-tutorial'))
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { PlayCircle, X, Compass, BookOpen, ClipboardCheck, BarChart3, Award, Bot, ArrowRight } from 'lucide-vue-next'

const km = computed(() => i18n.locale.value === 'km')
const isOpen = ref(false)

const steps = [
  { icon: Compass, tone: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300', href: '/student/browse',
    km: ['ស្វែងរក និងចុះឈ្មោះ', 'ជ្រើសរើសវគ្គសិក្សាតាមជំនាញ ហើយចុច "ចុះឈ្មោះ"។'],
    en: ['Find and enroll', 'Pick a course for your major and press "Enroll".'] },
  { icon: BookOpen, tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300', href: '/student/my-courses/enrolled',
    km: ['រៀនមេរៀន', 'បើកវគ្គរបស់ខ្ញុំ មើលវីដេអូ និងអានឯកសារតាមលំដាប់។'],
    en: ['Study the lessons', 'Open My Courses, watch the videos and read the materials in order.'] },
  { icon: ClipboardCheck, tone: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300', href: '/student/quizzes/scores',
    km: ['ធ្វើ Quiz និងកិច្ចការ', 'ធ្វើតេស្តក្រោយមេរៀន ហើយដាក់កិច្ចការមុនថ្ងៃផុតកំណត់។'],
    en: ['Quizzes and assignments', 'Take the quiz after each lesson and submit work before the deadline.'] },
  { icon: BarChart3, tone: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300', href: '/student/progress/learning-time',
    km: ['តាមដានវឌ្ឍនភាព', 'មើលម៉ោងសិក្សា ពិន្ទុ និងភាគរយបញ្ចប់វគ្គ។'],
    en: ['Track your progress', 'See your study time, scores and course completion.'] },
  { icon: Award, tone: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300', href: '/student/certificates/my-certificates',
    km: ['ទទួលវិញ្ញាបនបត្រ', 'បញ្ចប់វគ្គ ១០០% ដើម្បីទាញយកវិញ្ញាបនបត្រផ្លូវការ។'],
    en: ['Get your certificate', 'Finish a course to download your official certificate.'] },
  { icon: Bot, tone: 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200', href: '',
    km: ['សួរ AI Support', 'មានចម្ងល់? សួរ AI បាន ២៤ ម៉ោង ជាភាសាខ្មែរ ឬអង់គ្លេស។'],
    en: ['Ask AI Support', 'Have a question? Ask the AI any time, in Khmer or English.'] },
]

const close = () => { isOpen.value = false }
const onOpen = () => { isOpen.value = true }
const onKeydown = (e: KeyboardEvent) => { if (e.key === 'Escape' && isOpen.value) close() }
const askAi = () => {
  close()
  window.dispatchEvent(new CustomEvent('open-ai-support'))
}

onMounted(() => {
  window.addEventListener('open-student-tutorial', onOpen)
  window.addEventListener('keydown', onKeydown)
})
onUnmounted(() => {
  window.removeEventListener('open-student-tutorial', onOpen)
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0"
    >
      <div v-if="isOpen" class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center bg-slate-950/50 p-0 sm:p-4" @click.self="close">
        <div
          role="dialog"
          aria-modal="true"
          class="w-full sm:max-w-3xl max-h-[90vh] flex flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line shadow-2xl"
        >
          <div class="flex items-center justify-between gap-3 px-5 h-14 shrink-0 bg-[#0f1b3d] text-white">
            <div class="flex items-center gap-2.5 min-w-0">
              <PlayCircle class="w-5 h-5 shrink-0" />
              <h2 class="text-sm font-bold truncate">{{ km ? 'របៀបប្រើប្រាស់ E-LMS' : 'How to use E-LMS' }}</h2>
            </div>
            <button type="button" @click="close" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors cursor-pointer" :aria-label="km ? 'បិទ' : 'Close'">
              <X class="w-4 h-4" />
            </button>
          </div>

          <div class="overflow-y-auto p-4 sm:p-6">
            <p class="text-sm text-slate-500 dark:text-slate-400">
              {{ km ? 'ជំហានងាយៗ ៦ ដើម្បីចាប់ផ្តើមរៀននៅលើ SPI E-Learning។' : 'Six simple steps to start learning on SPI E-Learning.' }}
            </p>

            <ol class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <li
                v-for="(s, i) in steps"
                :key="i"
                class="flex items-start gap-3 p-4 rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/[0.02]"
              >
                <div :class="['relative w-10 h-10 rounded-xl flex items-center justify-center shrink-0', s.tone]">
                  <component :is="s.icon" class="w-5 h-5" />
                  <span class="absolute -top-1.5 -left-1.5 w-5 h-5 rounded-full bg-[#0f1b3d] text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white dark:ring-[#1e1f20]">{{ i + 1 }}</span>
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-[13px] font-bold text-slate-900 dark:text-white">{{ km ? s.km[0] : s.en[0] }}</p>
                  <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ km ? s.km[1] : s.en[1] }}</p>
                  <Link
                    v-if="s.href"
                    :href="s.href"
                    @click="close"
                    class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-[#7045F5] dark:text-purple-300 hover:underline"
                  >
                    {{ km ? 'បើក' : 'Open' }} <ArrowRight class="w-3.5 h-3.5" />
                  </Link>
                  <button
                    v-else
                    type="button"
                    @click="askAi"
                    class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-[#7045F5] dark:text-purple-300 hover:underline cursor-pointer"
                  >
                    {{ km ? 'សួរឥឡូវនេះ' : 'Ask now' }} <ArrowRight class="w-3.5 h-3.5" />
                  </button>
                </div>
              </li>
            </ol>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
