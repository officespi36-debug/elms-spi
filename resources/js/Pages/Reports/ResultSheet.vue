<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, Printer } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { formatMoment } from '@/composables/cambodiaTime'
import { partName, percent, termName, verdict, type CourseResult, type ResultItem, type StudyTerm } from '@/Components/courseResult'

// A paper sheet: always dark on white, on the screen and in print. The browser turns it into a PDF,
// which keeps Khmer letters right.
const props = defineProps<{
  student: { id: number; name: string; name_km: string | null; code: string | null; major: string | null; major_km: string | null; official: { gpa: string; credits: number | null } | null }
  courses: CourseResult[]
  term?: StudyTerm | null
  printedAt: string
  back: string
}>()

const km = computed(() => i18n.locale.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const print = () => window.print()
const name = computed(() => (km.value && props.student.name_km ? props.student.name_km : props.student.name))
const scored = computed(() => props.courses.flatMap(c => c.items ?? []).filter(i => i.score !== null))
const average = computed(() => (scored.value.length ? Math.round(scored.value.reduce((sum, i) => sum + i.score!, 0) / scored.value.length) : null))
const kind = (i: ResultItem) => ({ practice: t('លំហាត់អនុវត្ត', 'Practice'), pre_test: t('តេស្តមុនរៀន', 'Pre-test'), post_test: t('ប្រឡង', 'Exam'), assignment: t('កិច្ចការ', 'Assignment') }[i.kind])
const result = (i: ResultItem) => (i.score !== null ? `${Math.round(i.score)}%` : i.state === 'waiting' ? t('រង់ចាំដាក់ពិន្ទុ', 'Waiting for a mark') : i.state === 'returned' ? t('ត្រូវកែ', 'To be corrected') : t('មិនទាន់ធ្វើ', 'Not done'))
const came = (c: CourseResult) => c.attendance.present + c.attendance.late
</script>

<template>
  <Head :title="`${t('របាយការណ៍លទ្ធផល', 'Result report')} ${student.code ?? ''}`" />
  <div class="min-h-dvh bg-slate-100 pb-10 text-slate-900 dark:bg-slate-950 print:min-h-0 print:bg-white print:pb-0" data-sheet>
    <div class="mx-auto flex max-w-[210mm] items-center justify-between gap-3 px-4 py-4 print:hidden">
      <Link :href="back" class="inline-flex h-11 items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-200"><ArrowLeft class="h-4 w-4" aria-hidden="true" />{{ t('ត្រឡប់', 'Back') }}</Link>
      <button type="button" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl bg-[#c8431a] px-5 text-sm font-semibold text-white hover:bg-[#a83510]" data-print @click="print"><Printer class="h-4 w-4" aria-hidden="true" />{{ t('បោះពុម្ព ឬរក្សាទុកជា PDF', 'Print or save as PDF') }}</button>
    </div>

    <article class="mx-auto max-w-[210mm] bg-white px-5 py-8 leading-relaxed sm:px-12 sm:py-12 print:max-w-none print:p-0">
      <header class="flex items-center gap-4 border-b-2 border-slate-900 pb-5">
        <img :src="'/images/elms-logo.svg'" alt="" class="h-16 w-16 object-contain" />
        <div class="min-w-0"><p class="text-lg font-semibold">{{ t('វិទ្យាស្ថាន សន្តប៉ូល', 'Saint Paul Institute') }}</p><h1 class="text-xl font-bold leading-relaxed sm:text-2xl">{{ t('របាយការណ៍លទ្ធផលសិក្សា', 'Study result report') }}</h1></div>
      </header>

      <dl class="mt-5 grid gap-x-8 gap-y-1 text-sm sm:grid-cols-2 print:grid-cols-2">
        <div class="flex gap-2"><dt class="text-slate-600">{{ t('ឈ្មោះ៖', 'Name:') }}</dt><dd class="font-semibold">{{ name }}</dd></div>
        <div class="flex gap-2"><dt class="text-slate-600">{{ t('លេខសម្គាល់៖', 'Student ID:') }}</dt><dd class="font-semibold">{{ student.code || '–' }}</dd></div>
        <div v-if="student.major" class="flex gap-2"><dt class="text-slate-600">{{ t('ជំនាញ៖', 'Major:') }}</dt><dd>{{ km && student.major_km ? student.major_km : student.major }}</dd></div>
        <div v-if="term" class="flex gap-2"><dt class="text-slate-600">{{ t('ឆមាស៖', 'Semester:') }}</dt><dd class="font-semibold">{{ termName(term, km) }}</dd></div>
        <div class="flex gap-2"><dt class="text-slate-600">{{ t('គិតត្រឹម៖', 'As of:') }}</dt><dd>{{ formatMoment(printedAt, km) }}</dd></div>
        <div class="flex gap-2"><dt class="text-slate-600">{{ t('ពិន្ទុមធ្យមនៃការងារទាំងអស់៖', 'Average of all work:') }}</dt><dd class="font-semibold">{{ percent(average) }}</dd></div>
        <div v-if="student.official" class="flex gap-2"><dt class="text-slate-600">{{ t('GPA ដែលសាលាបានកត់ត្រា៖', 'GPA recorded by the school:') }}</dt><dd class="font-semibold">{{ student.official.gpa }}<template v-if="student.official.credits"> ({{ t(`${student.official.credits} ក្រេឌីត`, `${student.official.credits} credits`) }})</template></dd></div>
      </dl>

      <section v-for="c in courses" :key="c.course_id" class="mt-8" :data-sheet-course="c.course_id">
        <div class="flex items-baseline justify-between gap-4 break-after-avoid">
          <h2 class="text-base font-bold">{{ km && c.course_km ? c.course_km : c.course }}<span v-if="c.code" class="ml-2 text-sm font-normal text-slate-600">{{ c.code }}</span></h2>
          <p class="shrink-0 text-base font-bold tabular-nums">{{ percent(c.average) }}<template v-if="c.result"> · {{ verdict(c.result, km) }}</template></p>
        </div>
        <p class="text-sm text-slate-700">
          {{ t(`មេរៀន ${c.lessons.done}/${c.lessons.total}`, `Lessons ${c.lessons.done} of ${c.lessons.total}`) }}<template v-if="c.attendance.rate !== null"> · {{ t(`វត្តមាន ${came(c)}/${came(c) + c.attendance.absent} (${c.attendance.rate}%)`, `Attendance ${came(c)} of ${came(c) + c.attendance.absent} (${c.attendance.rate}%)`) }}</template><template v-if="c.teacher"> · {{ t('គ្រូ', 'Teacher') }} {{ km && c.teacher_km ? c.teacher_km : c.teacher }}</template>
        </p>
        <p v-if="c.term && !term" class="text-sm text-slate-700">{{ termName(c.term, km) }}</p>
        <p v-if="c.result" class="text-sm text-slate-700">{{ t('លក្ខខណ្ឌ៖', 'Rule:') }} <template v-for="p in c.result.parts" :key="p.key">{{ partName(p.key, km) }} {{ percent(p.score) }} × {{ p.weight }}% · </template>{{ t(`ពិន្ទុជាប់ ${c.result.pass_mark}%`, `pass mark ${c.result.pass_mark}%`) }}</p>
        <p v-if="c.certificate" class="text-sm text-slate-700">{{ t('វិញ្ញាបនបត្រលេខ', 'Certificate') }} {{ c.certificate.number }}</p>
        <table v-if="c.items?.length" class="mt-2 w-full border-collapse text-left text-sm">
          <thead><tr class="border-y border-slate-400"><th scope="col" class="py-1.5 pr-3 font-semibold">{{ t('ការងារ', 'Work') }}</th><th scope="col" class="py-1.5 pr-3 font-semibold max-sm:hidden print:table-cell">{{ t('ប្រភេទ', 'Type') }}</th><th scope="col" class="py-1.5 pr-3 font-semibold max-sm:hidden print:table-cell">{{ t('ថ្ងៃ', 'Date') }}</th><th scope="col" class="py-1.5 text-right font-semibold">{{ t('លទ្ធផល', 'Result') }}</th></tr></thead>
          <tbody><tr v-for="i in c.items" :key="i.id" class="break-inside-avoid border-b border-slate-200"><td class="break-words py-1.5 pr-3">{{ i.title }}<span v-if="i.feedback" class="block whitespace-pre-line text-[13px] text-slate-600">{{ t('មតិគ្រូ៖', 'Teacher:') }} {{ i.feedback }}</span></td><td class="py-1.5 pr-3 max-sm:hidden print:table-cell">{{ kind(i) }}</td><td class="whitespace-nowrap py-1.5 pr-3 max-sm:hidden print:table-cell">{{ i.at ? formatMoment(i.at, km, false) : '–' }}</td><td class="py-1.5 text-right tabular-nums">{{ result(i) }}</td></tr></tbody>
        </table>
        <p v-else class="mt-2 text-sm text-slate-600">{{ t('វគ្គនេះមិនទាន់មានកម្រងសំណួរ ឬកិច្ចការទេ', 'This course has no quizzes or assignments yet') }}</p>
      </section>
      <p v-if="!courses.length" class="mt-8 text-sm">{{ t('មិនទាន់ចុះឈ្មោះវគ្គសិក្សាទេ', 'Not enrolled in a course yet') }}</p>

      <footer class="mt-10 border-t border-slate-400 pt-3 text-[13px] text-slate-600">{{ t('ពិន្ទុមធ្យមគិតពិន្ទុល្អបំផុតនៃកម្រងសំណួរនីមួយៗ និងកិច្ចការដែលបានដាក់ពិន្ទុ។ វគ្គដែលគ្រូបានកំណត់លក្ខខណ្ឌ គិតតាមលក្ខខណ្ឌនោះ។ ឯកសារនេះចេញពី E-LMS មិនមែនជាព្រឹត្តិបត្រពិន្ទុផ្លូវការរបស់សាលាទេ។', 'The average uses the best score of each quiz and each graded assignment. A course with a rule follows that rule. This sheet comes from E-LMS and is not the school’s official transcript.') }}</footer>
    </article>
  </div>
</template>

<style>
/* A named page, so that the print rules of other pages do not change this one. */
@media print {
  @page result-sheet { size: A4; margin: 16mm; }
  body:has([data-sheet]) { page: result-sheet; }
}
</style>
