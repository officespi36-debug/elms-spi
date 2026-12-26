<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, Clock } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import { useLearningSession } from '@/Services/useLearningSession'

interface Question { id: number; type: string; question: string; options: string[] | null; points: number }

const props = defineProps<{
  quiz: {
    id: number
    course_id: number | null
    lesson_id?: number | null
    title: string
    time_limit_minutes: number | null
    passing_score: number | string | null
    max_attempts: number | null
    course?: { title: string; title_kh: string | null } | null
    questions: Question[]
  }
  attempts_used: number
  attempt_number: number
  opened_at: string
}>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const index = ref(0)
const answers = ref<Record<number, string>>({})
const isSubmitting = ref(false)
const error = ref('')
const result = ref<{ score: number; passed: boolean; certificate_issued?: boolean } | null>(null)

useLearningSession({
  courseId: () => Number(props.quiz.course_id || 0) || null,
  activityType: 'quiz',
  enabled: computed(() => !result.value),
})

const questions = computed(() => props.quiz.questions)
const question = computed(() => questions.value[index.value])
const isLast = computed(() => index.value === questions.value.length - 1)
const isAnswered = (q: Question) => Boolean(answers.value[q.id]?.trim())
const left = computed(() => questions.value.filter((q) => !isAnswered(q)).length)
const choices = computed(() => {
  const q = question.value
  if (!q) return []
  if (q.type === 'true_false') return [{ value: 'true', label: km.value ? 'ត្រូវ' : 'True' }, { value: 'false', label: km.value ? 'ខុស' : 'False' }]
  if (q.type === 'mcq' || q.type === 'multiple_choice') return (q.options || []).filter(Boolean).map((o) => ({ value: o, label: o }))
  return []
})
const canRetry = computed(() => !props.quiz.max_attempts || props.attempt_number < props.quiz.max_attempts)

// Counted on this device from the moment the page opened, so a wrong clock changes nothing.
const seconds = ref((props.quiz.time_limit_minutes || 0) * 60)
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => {
  if (!seconds.value || !questions.value.length) return
  const end = performance.now() + seconds.value * 1000
  timer = setInterval(() => {
    seconds.value = Math.max(0, Math.round((end - performance.now()) / 1000))
    if (!seconds.value) { clearInterval(timer); submit() }
  }, 500)
})
onUnmounted(() => clearInterval(timer))
const clock = computed(() => `${Math.floor(seconds.value / 60)}:${String(seconds.value % 60).padStart(2, '0')}`)

// The same id on every try, so a repeated send is saved once.
const attemptId = typeof crypto !== 'undefined' && 'randomUUID' in crypto ? crypto.randomUUID() : `${props.quiz.id}-${Date.now()}-${Math.random().toString(36).slice(2)}`
const submit = async () => {
  if (isSubmitting.value || result.value) return
  isSubmitting.value = true
  error.value = ''
  try {
    const response = await fetch(`/student/quiz/${props.quiz.id}/submit`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
      },
      body: JSON.stringify({ answers: answers.value, client_uuid: attemptId, started_at: props.opened_at }),
    })
    if (!response.ok) throw new Error(String(response.status))
    result.value = await response.json()
    clearInterval(timer)
    router.flushAll()
  } catch {
    error.value = km.value ? 'មិនទាន់បានផ្ញើចម្លើយទេ។ ចម្លើយរបស់អ្នកនៅដដែល សូមព្យាយាមម្ដងទៀត។' : 'Your answers were not sent. They are still here, please try again.'
  } finally {
    isSubmitting.value = false
  }
}
// A quiz that belongs to a lesson leads back to it, where the lesson can now be finished.
const lessonHref = props.quiz.course_id && props.quiz.lesson_id ? `/student/my-courses/${props.quiz.course_id}/lessons/${props.quiz.lesson_id}` : null
</script>

<template>
  <StudentLayout :title="quiz.title">
    <div class="mx-auto max-w-3xl space-y-6 pb-10 text-(color:--d-ink)">
      <section v-if="result" class="dash-glow flex flex-col items-center gap-3 rounded-[18px] px-6 py-12 text-center" role="status">
        <p class="text-sm text-(color:--d-muted)">{{ quiz.title }}</p>
        <p class="text-6xl font-light tabular-nums" :class="result.passed ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ Math.round(Number(result.score)) }}%</p>
        <h1 class="text-xl leading-normal">{{ result.passed ? (km ? 'អ្នកប្រឡងជាប់ហើយ' : 'You passed') : (km ? 'មិនទាន់ជាប់ទេ' : 'Not passed yet') }}</h1>
        <p class="text-sm text-(color:--d-muted)">{{ km ? `ពិន្ទុជាប់ ${Math.round(Number(quiz.passing_score ?? 50))}%` : `Pass mark ${Math.round(Number(quiz.passing_score ?? 50))}%` }}</p>
        <p v-if="result.certificate_issued" class="text-sm text-(color:--d-done)">{{ km ? 'វិញ្ញាបនបត្ររបស់វគ្គនេះបានចេញហើយ' : 'Your course certificate has been issued' }}</p>
        <div class="mt-4 flex flex-wrap justify-center gap-3">
          <Link v-if="lessonHref" :href="lessonHref" class="dash-solid h-11 px-6 text-sm">{{ km ? 'ត្រឡប់ទៅមេរៀន' : 'Back to the lesson' }}</Link>
          <Link href="/student/quizzes/scores" class="h-11 px-6 text-sm" :class="lessonHref ? 'dash-outline' : 'dash-solid'">{{ km ? 'ពិនិត្យចម្លើយ' : 'Review answers' }}</Link>
          <Link v-if="canRetry && !result.passed" :href="`/student/quiz/${quiz.id}`" :preserve-state="false" class="dash-outline h-11 px-6 text-sm">{{ km ? 'ធ្វើម្ដងទៀត' : 'Try again' }}</Link>
          <Link href="/student/quizzes/practice" class="dash-outline h-11 px-6 text-sm">{{ km ? 'Quiz ផ្សេងទៀត' : 'Other quizzes' }}</Link>
        </div>
      </section>

      <template v-else>
        <header>
          <Link href="/student/quizzes/practice" class="mb-3 inline-flex items-center gap-1.5 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="h-4 w-4" aria-hidden="true" />{{ km ? 'Quiz ទាំងអស់' : 'All quizzes' }}</Link>
          <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
              <h1 class="text-2xl font-normal leading-normal">{{ quiz.title }}</h1>
              <p class="text-sm text-(color:--d-muted)">
                {{ km ? quiz.course?.title_kh || quiz.course?.title : quiz.course?.title }}
                · {{ km ? `លើកទី ${attempt_number}` : `Attempt ${attempt_number}` }}{{ quiz.max_attempts ? `/${quiz.max_attempts}` : '' }}
              </p>
            </div>
            <p v-if="quiz.time_limit_minutes && questions.length" class="inline-flex items-center gap-2 text-lg tabular-nums" :class="seconds < 60 && 'text-(color:--d-accent)'" role="timer"><Clock class="h-5 w-5" aria-hidden="true" /><span class="sr-only">{{ km ? 'ពេលនៅសល់' : 'Time left' }}</span>{{ clock }}</p>
          </div>
        </header>

        <section v-if="!question" class="dash-glow flex flex-col items-center gap-4 rounded-[18px] px-6 py-14 text-center">
          <h2 class="text-lg">{{ km ? 'គ្រូមិនទាន់ដាក់សំណួរក្នុង Quiz នេះទេ' : 'Your teacher has not added questions to this quiz yet' }}</h2>
          <Link href="/student/quizzes/practice" class="dash-outline h-10 px-5 text-sm">{{ km ? 'មើល Quiz ផ្សេងទៀត' : 'See other quizzes' }}</Link>
        </section>

        <form v-else class="dash-glow rounded-[18px] p-5 sm:p-8" @submit.prevent="isLast ? submit() : index++">
          <nav class="mb-6 flex flex-wrap gap-2" :aria-label="km ? 'សំណួរ' : 'Questions'">
            <button
              v-for="(q, i) in questions" :key="q.id" type="button" class="h-9 min-w-9 rounded-lg border px-2 text-sm tabular-nums"
              :class="i === index ? 'border-(--d-accent) text-(color:--d-accent)' : isAnswered(q) ? 'border-(--d-line-strong) bg-(--d-raised)' : 'border-(--d-line) text-(color:--d-muted)'"
              :aria-current="i === index ? 'step' : undefined" :aria-label="`${km ? 'សំណួរទី' : 'Question'} ${i + 1}${isAnswered(q) ? (km ? ', បានឆ្លើយ' : ', answered') : ''}`" @click="index = i"
            >{{ i + 1 }}</button>
          </nav>

          <fieldset :key="question.id">
            <legend class="mb-5 whitespace-pre-line break-words text-lg leading-relaxed">{{ question.question }}</legend>
            <div v-if="choices.length" class="space-y-3">
              <label
                v-for="c in choices" :key="c.value"
                class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 text-[15px] leading-relaxed transition-colors has-focus-visible:outline-2 has-focus-visible:outline-(--d-accent)"
                :class="answers[question.id] === c.value ? 'border-(--d-accent) bg-(--d-raised)' : 'border-(--d-line-strong) hover:border-(--d-ink)'"
              >
                <input v-model="answers[question.id]" type="radio" :name="`q_${question.id}`" :value="c.value" class="h-4 w-4 shrink-0 accent-(--d-accent)" />
                <span class="min-w-0 break-words">{{ c.label }}</span>
              </label>
            </div>
            <textarea v-else-if="question.type === 'essay'" v-model="answers[question.id]" rows="6" :aria-label="km ? 'ចម្លើយរបស់អ្នក' : 'Your answer'" :placeholder="km ? 'សរសេរចម្លើយរបស់អ្នក' : 'Write your answer'" class="w-full rounded-xl border border-(--d-line-strong) bg-transparent p-4 text-[15px] leading-relaxed placeholder:text-(color:--d-muted)" />
            <input v-else v-model="answers[question.id]" type="text" autocomplete="off" :aria-label="km ? 'ចម្លើយរបស់អ្នក' : 'Your answer'" :placeholder="km ? 'វាយចម្លើយរបស់អ្នក' : 'Type your answer'" class="h-12 w-full rounded-xl border border-(--d-line-strong) bg-transparent px-4 text-[15px] placeholder:text-(color:--d-muted)" />
          </fieldset>

          <p v-if="error" class="mt-5 text-sm leading-relaxed text-(color:--d-accent)" role="alert">{{ error }}</p>
          <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-(--d-line) pt-5">
            <button type="button" class="dash-outline h-11 px-5 text-sm" :disabled="index === 0" @click="index--">{{ km ? 'ថយក្រោយ' : 'Back' }}</button>
            <span class="text-[13px] text-(color:--d-muted)">{{ left ? (km ? `នៅសល់ ${left} សំណួរ` : `${left} to answer`) : (km ? 'បានឆ្លើយគ្រប់សំណួរ' : 'All answered') }}</span>
            <button v-if="!isLast" key="next" type="submit" class="dash-solid h-11 px-6 text-sm">{{ km ? 'បន្ទាប់' : 'Next' }}</button>
            <button v-else key="send" type="submit" class="dash-solid h-11 px-6 text-sm" :disabled="left > 0 || isSubmitting">{{ isSubmitting ? (km ? 'កំពុងផ្ញើ...' : 'Sending...') : (km ? 'ផ្ញើចម្លើយ' : 'Submit answers') }}</button>
          </div>
        </form>
      </template>
    </div>
  </StudentLayout>
</template>
