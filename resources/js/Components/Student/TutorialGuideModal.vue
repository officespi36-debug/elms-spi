<script setup lang="ts">
// "How to use E-LMS" guide (opened from the top bar menu): six steps, each with what the student has done so far.
// Open it with: window.dispatchEvent(new Event('open-student-tutorial'))
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { useDialog } from '@/composables/useDialog'
import { canOpen } from '@/Components/Student/studentNav'
import { ArrowRight, Check, X } from 'lucide-vue-next'

interface Done { courses: number; lessons: number; quizzes: number; assignments: number; certificates: number }

const page = usePage<any>()
const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const many = (n: number, one: string) => `${n} ${one}${n === 1 ? '' : 's'}`

const isOpen = ref(false)
const panel = ref<HTMLElement | null>(null)
const close = () => { isOpen.value = false }
useDialog(isOpen, panel, close)

const done = ref<Done | null>(null)
const load = async () => {
  try {
    const res = await fetch('/student/api/getting-started', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    if (res.ok) done.value = await res.json()
  } catch {
    // Offline: the guide works without the counts.
  }
}

// `fact` is empty until there is something to show; `counts` marks the steps that can be finished.
const steps = computed(() => {
  const d = done.value
  const list = [
    { image: '/images/glyphs/courses.svg', href: '/student/browse', counts: true, finished: !!d?.courses,
      title: t('ស្វែងរក និងចុះឈ្មោះ', 'Find and enroll'),
      text: t('ជ្រើសវគ្គសិក្សាតាមជំនាញ ហើយចុច «ចុះឈ្មោះ»។', 'Pick a course for your major and press "Enroll".'),
      fact: d?.courses ? t(`បានចុះឈ្មោះ ${d.courses} វគ្គ`, `${many(d.courses, 'course')} enrolled`) : '',
      go: t('ស្វែងរកវគ្គ', 'Browse courses') },
    { image: '/images/glyphs/lesson.svg', href: page.props.continue_learning_url || '/student/my-courses/enrolled', counts: true, finished: !!d?.lessons,
      title: t('រៀនមេរៀន', 'Study the lessons'),
      text: t('មើលវីដេអូ និងអានឯកសារតាមលំដាប់។', 'Watch the videos and read the materials in order.'),
      fact: d?.lessons ? t(`បានបញ្ចប់ ${d.lessons} មេរៀន`, `${many(d.lessons, 'lesson')} finished`) : '',
      go: t('បន្តរៀន', 'Continue learning') },
    { image: '/images/glyphs/quiz.svg', href: '/student/quizzes/practice', counts: true, finished: !!(d && d.quizzes + d.assignments),
      title: t('ធ្វើកម្រងសំណួរ និងកិច្ចការ', 'Quizzes and assignments'),
      text: t('ធ្វើតេស្តក្រោយមេរៀន ហើយដាក់កិច្ចការមុនថ្ងៃផុតកំណត់។', 'Take the quiz after each lesson and hand in work before it is due.'),
      fact: d && d.quizzes + d.assignments ? t(`ធ្វើតេស្ត ${d.quizzes} · ដាក់កិច្ចការ ${d.assignments}`, `${d.quizzes} taken · ${d.assignments} handed in`) : '',
      go: t('បើកកម្រងសំណួរ', 'Open quizzes') },
    { image: '/images/glyphs/score.svg', href: '/student/certificates/my-certificates', counts: true, finished: !!d?.certificates,
      title: t('ទទួលវិញ្ញាបនបត្រ', 'Get your certificate'),
      text: t('បញ្ចប់វគ្គ ១០០% ដើម្បីទាញយកវិញ្ញាបនបត្រផ្លូវការ។', 'Finish a course to download your official certificate.'),
      fact: d?.certificates ? t(`មានវិញ្ញាបនបត្រ ${d.certificates}`, many(d.certificates, 'certificate')) : '',
      go: t('មើលវិញ្ញាបនបត្រ', 'My certificates') },
    { image: '/images/glyphs/progress.svg', href: '/student/progress/learning-time', counts: false, finished: false,
      title: t('តាមដានវឌ្ឍនភាព', 'Track your progress'),
      text: t('មើលម៉ោងសិក្សា ពិន្ទុ និងភាគរយនៃវគ្គ។', 'See your study time, scores and course completion.'),
      fact: '', go: t('មើលវឌ្ឍនភាព', 'See my progress') },
    { image: '/images/ai-robot-avatar.png', href: '', counts: false, finished: false,
      title: t('សួរជំនួយ AI', 'Ask AI Support'),
      text: t('មានចម្ងល់? សួរជាភាសាខ្មែរ ឬអង់គ្លេស បានគ្រប់ពេល។', 'Have a question? Ask any time, in Khmer or English.'),
      fact: '', go: t('សួរឥឡូវនេះ', 'Ask now') },
  ]
  return list.map(step => ({ ...step, open: !step.href || canOpen(step.href, page.props.student_permissions ?? null) }))
})
const finished = computed(() => steps.value.filter(s => s.finished).length)
const total = computed(() => steps.value.filter(s => s.counts).length)
const next = computed(() => (done.value ? steps.value.findIndex(s => s.counts && !s.finished) : -1))

const onOpen = () => { isOpen.value = true; load() }
const askAi = () => {
  close()
  window.dispatchEvent(new CustomEvent('open-ai-support'))
}
onMounted(() => window.addEventListener('open-student-tutorial', onOpen))
onUnmounted(() => window.removeEventListener('open-student-tutorial', onOpen))

const link = 'mt-2 inline-flex min-h-9 items-center gap-1.5 text-sm font-medium text-violet-700 hover:underline underline-offset-4 dark:text-violet-300 cursor-pointer'
</script>

<template>
  <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-150" leave-to-class="opacity-0">
    <div v-if="isOpen" class="fixed inset-0 z-[80] flex items-end justify-center bg-slate-950/60 sm:items-center sm:p-4" @click.self="close">
      <div
        ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="guide-title"
        class="flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-2xl border border-slate-200 bg-white shadow-2xl outline-none sm:max-w-3xl sm:rounded-2xl dark:border-white/[0.12] dark:bg-student-panel"
      >
        <header class="flex shrink-0 items-start justify-between gap-4 px-5 pb-4 pt-5 sm:px-7">
          <div>
            <h2 id="guide-title" class="text-xl font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('របៀបប្រើប្រាស់ E-LMS', 'How to use E-LMS') }}</h2>
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300" aria-live="polite">
              {{ !done ? t('ចាប់ផ្តើមរៀនក្នុង ៦ ជំហាន', 'Start learning in six steps')
                : finished === total ? t('អ្នកបានធ្វើគ្រប់ជំហានសំខាន់ហើយ', 'You have done every main step')
                : t(`អ្នកបានធ្វើ ${finished} ក្នុង ${total} ជំហានសំខាន់`, `You have done ${finished} of ${total} main steps`) }}
            </p>
          </div>
          <button type="button" class="-mr-2 grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/[0.08]" :aria-label="t('បិទ', 'Close')" @click="close"><X class="size-5" /></button>
        </header>

        <ol class="custom-scrollbar grid min-h-0 grid-cols-1 overflow-y-auto border-t border-slate-200 sm:grid-cols-2 dark:border-white/[0.08]">
          <li
            v-for="(s, i) in steps" :key="s.image" :data-step="i + 1" :data-finished="s.finished"
            class="flex items-start gap-4 border-b border-slate-200 px-5 py-5 last:border-b-0 sm:px-7 sm:odd:border-r sm:nth-last-2:border-b-0 dark:border-white/[0.08]"
            :class="{ 'bg-violet-50 dark:bg-white/[0.04]': i === next }"
          >
            <span class="relative grid size-12 shrink-0 place-items-center rounded-xl bg-slate-100 dark:bg-white/[0.07]">
              <img :src="s.image" alt="" class="size-7 object-contain" />
              <span v-if="s.finished" class="absolute -bottom-1 -right-1 grid size-5 place-items-center rounded-full bg-emerald-600 text-white ring-2 ring-white dark:ring-[#191c23]"><Check class="size-3" :stroke-width="3" /><span class="sr-only">{{ t('បានធ្វើ', 'Done') }}</span></span>
            </span>
            <div class="min-w-0 flex-1">
              <h3 class="text-[15px] font-medium leading-relaxed text-slate-900 dark:text-white">{{ s.title }}</h3>
              <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ s.text }}</p>
              <p v-if="s.fact" class="mt-1 text-sm leading-relaxed text-emerald-700 dark:text-emerald-300">{{ s.fact }}</p>
              <Link v-if="s.href && s.open" :href="s.href" :class="link" @click="close">{{ s.go }}<ArrowRight class="size-4" aria-hidden="true" /></Link>
              <button v-else-if="!s.href" type="button" :class="link" @click="askAi">{{ s.go }}<ArrowRight class="size-4" aria-hidden="true" /></button>
            </div>
          </li>
        </ol>
      </div>
    </div>
  </Transition>
</template>
