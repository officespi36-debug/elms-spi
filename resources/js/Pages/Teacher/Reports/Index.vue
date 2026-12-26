<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ChevronRight, Download, Search, Users } from 'lucide-vue-next'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import { i18n } from '@/Services/i18n'
import { formatMoment } from '@/composables/cambodiaTime'
import { percent, verdict, type CourseResult, type GradeWeights } from '@/Components/courseResult'
import GradeRule from './GradeRule.vue'
import { card, field, quiet, soft } from '../Quizzes/styles'

const props = defineProps<{
  courses: Array<{ id: number; title: string; title_km: string | null; students: number }>
  courseId: number | null
  rows: CourseResult[]
  modules: Array<{ id: number; title: string; title_km: string | null; lessons: number; finished: number }>
  hard: Array<{ id: number; quiz_id: number; quiz: string; question: string; answered: number; wrong: number }>
  rule: { days: number; average: number }
  weights: GradeWeights | null
}>()

const km = computed(() => i18n.locale.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const loading = ref(false)
const choose = (event: Event) => router.get('/teacher/reports', { course: (event.target as HTMLSelectElement).value }, {
  preserveScroll: true, preserveState: true, onStart: () => { loading.value = true }, onFinish: () => { loading.value = false },
})

const nameOf = (row: CourseResult) => (km.value && row.student_km ? row.student_km : row.student)
const search = ref('')
const show = ref<'all' | 'help' | 'waiting' | 'finished'>('all')
const sort = ref<'name' | 'average' | 'progress' | 'active'>('name')
const groups = computed(() => [
  { key: 'all', label: t('ទាំងអស់', 'All'), rows: props.rows },
  { key: 'help', label: t('ត្រូវការជំនួយ', 'May need help'), rows: props.rows.filter(row => row.needs_help) },
  { key: 'waiting', label: t('រង់ចាំដាក់ពិន្ទុ', 'Work to mark'), rows: props.rows.filter(row => row.waiting) },
  { key: 'finished', label: t('រៀនចប់', 'Finished'), rows: props.rows.filter(row => row.finished) },
] as const)
const shown = computed(() => {
  const words = search.value.trim().toLowerCase()
  const rows = groups.value.find(group => group.key === show.value)!.rows
    .filter(row => !words || [row.student, row.student_km, row.student_code].some(text => text?.toLowerCase().includes(words)))
  // Lowest first: these are the students to look at.
  return [...rows].sort((a, b) => sort.value === 'average' ? (a.average ?? 101) - (b.average ?? 101)
    : sort.value === 'progress' ? a.lessons.percent - b.lessons.percent
    : sort.value === 'active' ? (a.last_active ?? '').localeCompare(b.last_active ?? '')
    : nameOf(a).localeCompare(nameOf(b)))
})

const mean = (values: Array<number | null>) => {
  const known = values.filter((value): value is number => value !== null)
  return known.length ? Math.round(known.reduce((sum, value) => sum + value, 0) / known.length) : null
}
const figures = computed(() => [
  { label: t('សិស្ស', 'Students'), value: String(props.rows.length), note: t(`រៀនចប់ ${groups.value[3].rows.length} នាក់`, `${groups.value[3].rows.length} finished`) },
  { label: t('មេរៀនដែលរៀនចប់', 'Lessons done'), value: percent(mean(props.rows.map(row => row.lessons.percent))), note: t('មធ្យមក្នុងថ្នាក់', 'class average') },
  { label: t('ពិន្ទុមធ្យម', 'Average score'), value: percent(mean(props.rows.map(row => row.average))), note: t(`${props.rows.filter(row => row.average !== null).length} នាក់មានពិន្ទុ`, `${props.rows.filter(row => row.average !== null).length} students with a score`) },
  { label: t('វត្តមាន', 'Attendance'), value: percent(mean(props.rows.map(row => row.attendance.rate))), note: t('មធ្យមក្នុងថ្នាក់', 'class average') },
])
const active = (row: CourseResult) => (row.last_active ? formatMoment(row.last_active, km.value, false) : t('មិនទាន់ចាប់ផ្ដើម', 'Not started'))
</script>

<template>
  <TeacherLayout :title="t('សិស្ស និងរបាយការណ៍', 'Students & Reports')">
    <div class="mx-auto max-w-7xl space-y-5 pb-12" data-report>
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ t('លទ្ធផល និងរបាយការណ៍សិក្សា', 'Results & Academic Reports') }}</h2>
          <p :class="['mt-1', soft]">{{ t('គិតពីមេរៀន កម្រងសំណួរ កិច្ចការ និងវត្តមានពិតរបស់សិស្ស', 'From your students’ own lessons, quizzes, assignments and attendance') }}</p>
        </div>
        <div v-if="courses.length" class="flex flex-wrap items-center gap-2 max-sm:w-full">
          <select :value="courseId" :disabled="loading" :aria-label="t('វគ្គសិក្សា', 'Course')" :class="[field, 'sm:!w-auto sm:max-w-80']" data-course @change="choose">
            <option v-for="row in courses" :key="row.id" :value="row.id">{{ km && row.title_km ? row.title_km : row.title }} ({{ row.students }})</option>
          </select>
          <a v-if="rows.length" :href="`/teacher/reports/export?course=${courseId}`" download :class="quiet" data-export><Download class="h-4 w-4" aria-hidden="true" />{{ t('ទាញយក Excel (CSV)', 'Download for Excel (CSV)') }}</a>
        </div>
      </div>

      <GradeRule v-if="courseId" :key="courseId" :course-id="courseId" :weights="weights" />

      <div v-if="!rows.length" :class="[card, 'px-6 py-14 text-center']">
        <Users class="mx-auto h-10 w-10 text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <p :class="['mt-4', soft]">{{ courses.length ? t('វគ្គនេះមិនទាន់មានសិស្សចុះឈ្មោះទេ', 'No students are enrolled in this course yet') : t('សូមបង្កើតវគ្គសិក្សាជាមុនសិន', 'Create a course first') }}</p>
      </div>

      <template v-else>
        <dl :class="[card, 'grid grid-cols-2 lg:grid-cols-4']">
          <div v-for="(f, i) in figures" :key="f.label" class="border-slate-200 p-5 dark:border-slate-800" :class="[i % 2 && 'border-l', i > 1 && 'max-lg:border-t', i === 2 && 'lg:border-l']">
            <dt :class="soft">{{ f.label }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-900 dark:text-white">{{ f.value }}</dd><dd class="text-[13px] text-slate-600 dark:text-slate-400">{{ f.note }}</dd>
          </div>
        </dl>

        <section :class="[card, 'overflow-hidden']">
          <div class="flex flex-wrap items-center gap-2 p-4 sm:p-5">
            <button v-for="g in groups" :key="g.key" type="button" :aria-pressed="show === g.key" :data-group="g.key"
              :class="['h-10 cursor-pointer rounded-full border px-4 text-sm font-semibold', show === g.key ? 'border-blue-600 text-blue-700 dark:border-blue-400 dark:text-blue-300' : 'border-slate-300 text-slate-700 dark:border-slate-700 dark:text-slate-300']" @click="show = g.key">{{ g.label }} {{ g.rows.length }}</button>
            <div class="flex flex-wrap gap-2 max-sm:w-full sm:ml-auto">
              <label class="relative flex-1"><span class="sr-only">{{ t('ស្វែងរកសិស្ស', 'Search students') }}</span><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" aria-hidden="true" /><input v-model="search" type="search" :placeholder="t('ឈ្មោះ ឬលេខសម្គាល់', 'Name or student ID')" :class="[field, '!pl-9']" /></label>
              <select v-model="sort" :aria-label="t('តម្រៀប', 'Sort')" :class="[field, '!w-auto']">
                <option value="name">{{ t('តាមឈ្មោះ', 'By name') }}</option><option value="average">{{ t('ពិន្ទុទាបមុន', 'Lowest score first') }}</option><option value="progress">{{ t('រៀនបានតិចមុន', 'Least progress first') }}</option><option value="active">{{ t('ខានចូលយូរមុន', 'Longest away first') }}</option>
              </select>
            </div>
          </div>
          <p v-if="show === 'help'" :class="[soft, 'px-4 pb-4 sm:px-5']">{{ t(`មិនទាន់រៀនចប់ ហើយពិន្ទុមធ្យមក្រោម ${weights?.pass_mark ?? rule.average}% ឬគ្មានសកម្មភាព ${rule.days} ថ្ងៃ`, `Not finished, and an average below ${weights?.pass_mark ?? rule.average}% or no activity for ${rule.days} days`) }}</p>

          <!-- Phone: one block each. Wider: a table. -->
          <ul class="divide-y divide-slate-200 border-t border-slate-200 dark:divide-slate-800 dark:border-slate-800 lg:hidden">
            <li v-for="row in shown" :key="row.student_id">
              <Link :href="`/teacher/reports/students/${row.student_id}?course=${courseId}`" class="flex items-center gap-3 p-4">
                <span class="min-w-0 flex-1"><span class="block text-[15px] font-semibold leading-relaxed text-slate-900 dark:text-white">{{ nameOf(row) }}</span><span :class="['block', soft]">{{ t(`មេរៀន ${row.lessons.percent}%`, `Lessons ${row.lessons.percent}%`) }}<template v-if="row.attendance.rate !== null"> · {{ t(`វត្តមាន ${row.attendance.rate}%`, `Attendance ${row.attendance.rate}%`) }}</template></span><span :class="['block', soft]">{{ active(row) }}</span></span>
                <span class="text-lg font-semibold tabular-nums text-slate-900 dark:text-white">{{ percent(row.average) }}<span v-if="row.result" class="block text-right text-[13px] font-normal text-slate-600 dark:text-slate-400">{{ verdict(row.result, km) }}</span></span><ChevronRight class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400" aria-hidden="true" />
              </Link>
            </li>
          </ul>
          <table class="hidden w-full text-left text-sm text-slate-800 dark:text-slate-200 lg:table">
            <thead><tr class="border-y border-slate-200 text-slate-600 dark:border-slate-800 dark:text-slate-300">
              <th scope="col" class="px-5 py-3 font-semibold">{{ t('សិស្ស', 'Student') }}</th><th scope="col" class="px-3 py-3 font-semibold">{{ t('មេរៀន', 'Lessons') }}</th><th scope="col" class="px-3 py-3 font-semibold">{{ t('កម្រងសំណួរ', 'Quizzes') }}</th><th scope="col" class="px-3 py-3 font-semibold">{{ t('កិច្ចការ', 'Assignments') }}</th><th scope="col" class="px-3 py-3 font-semibold">{{ t('វត្តមាន', 'Attendance') }}</th><th scope="col" class="px-3 py-3 font-semibold">{{ t('ចូលរៀនចុងក្រោយ', 'Last active') }}</th><th scope="col" class="px-5 py-3 text-right font-semibold">{{ weights ? t('លទ្ធផល', 'Result') : t('ពិន្ទុមធ្យម', 'Average') }}</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="row in shown" :key="row.student_id" :data-student="row.student_id" class="hover:bg-slate-50 dark:hover:bg-slate-800/60">
                <th scope="row" class="px-5 py-3 font-normal"><Link :href="`/teacher/reports/students/${row.student_id}?course=${courseId}`" class="block leading-relaxed"><span class="font-semibold text-slate-900 underline-offset-4 hover:underline dark:text-white">{{ nameOf(row) }}</span><span class="block text-[13px] text-slate-600 dark:text-slate-400">{{ row.student_code }}</span></Link></th>
                <td class="px-3 py-3"><span class="flex items-center gap-2.5 tabular-nums"><span class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700"><span class="block h-full rounded-full bg-blue-600 dark:bg-blue-400" :style="{ width: `${row.lessons.percent}%` }" /></span>{{ row.lessons.percent }}%</span></td>
                <td class="px-3 py-3 tabular-nums">{{ percent(row.quizzes.average) }} <span class="text-slate-600 dark:text-slate-400">({{ row.quizzes.done }}/{{ row.quizzes.total }})</span></td>
                <td class="px-3 py-3 tabular-nums">{{ percent(row.assignments.average) }} <span class="text-slate-600 dark:text-slate-400">({{ row.assignments.done }}/{{ row.assignments.total }})</span></td>
                <td class="px-3 py-3 tabular-nums">{{ percent(row.attendance.rate) }}</td>
                <td class="px-3 py-3">{{ active(row) }}</td>
                <td class="px-5 py-3 text-right text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ percent(row.average) }}<span v-if="row.result" class="block text-[13px] font-normal" :class="row.result.passed ? 'text-emerald-700 dark:text-emerald-300' : row.result.passed === false ? 'text-rose-700 dark:text-rose-300' : 'text-slate-600 dark:text-slate-400'" data-verdict>{{ verdict(row.result, km) }}</span><span v-if="row.waiting" class="block text-[13px] font-normal text-amber-800 dark:text-amber-200">{{ t(`រង់ចាំដាក់ពិន្ទុ ${row.waiting}`, `${row.waiting} to mark`) }}</span></td>
              </tr>
            </tbody>
          </table>
          <p v-if="!shown.length" :class="[soft, 'border-t border-slate-200 px-6 py-10 text-center dark:border-slate-800']">{{ t('គ្មានសិស្សក្នុងបញ្ជីនេះទេ', 'No students here') }}</p>
        </section>

        <div class="grid items-start gap-5 lg:grid-cols-2">
          <section v-if="modules.length" :class="[card, 'p-5']" data-modules>
            <h3 class="font-bold text-slate-900 dark:text-white">{{ t('សិស្សរៀនចប់ម៉ូឌុលនីមួយៗ', 'Students who finished each module') }}</h3>
            <ul class="mt-4 space-y-4 text-sm text-slate-800 dark:text-slate-200">
              <li v-for="m in modules" :key="m.id"><p class="flex justify-between gap-3 leading-relaxed"><span class="min-w-0">{{ km && m.title_km ? m.title_km : m.title }}</span><span class="shrink-0 tabular-nums">{{ m.lessons ? `${m.finished}/${rows.length}` : t('គ្មានមេរៀន', 'No lessons') }}</span></p><span v-if="m.lessons" class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700"><span class="block h-full rounded-full bg-blue-600 dark:bg-blue-400" :style="{ width: `${(m.finished / rows.length) * 100}%` }" /></span></li>
            </ul>
          </section>
          <section :class="[card, 'p-5']" data-hard>
            <h3 class="font-bold text-slate-900 dark:text-white">{{ t('សំណួរដែលសិស្សខុសច្រើន', 'Questions students miss most') }}</h3>
            <ul v-if="hard.length" class="mt-2 divide-y divide-slate-200 text-sm dark:divide-slate-800">
              <li v-for="q in hard" :key="q.id"><Link :href="`/teacher/assessment?tab=quizzes&quiz=${q.quiz_id}`" class="flex items-start justify-between gap-4 py-3 leading-relaxed"><span class="min-w-0"><span class="line-clamp-2 break-words text-slate-900 dark:text-white">{{ q.question }}</span><span class="text-slate-600 dark:text-slate-400">{{ q.quiz }}</span></span><span class="shrink-0 tabular-nums text-slate-800 dark:text-slate-200">{{ t(`ខុស ${q.wrong}/${q.answered}`, `${q.wrong} of ${q.answered} wrong`) }}</span></Link></li>
            </ul>
            <p v-else :class="[soft, 'mt-3']">{{ t('មិនទាន់មានចម្លើយខុសក្នុងកម្រងសំណួររបស់វគ្គនេះទេ', 'No wrong answers in this course’s quizzes yet') }}</p>
          </section>
        </div>
      </template>
    </div>
  </TeacherLayout>
</template>
