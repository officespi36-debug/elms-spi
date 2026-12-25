<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CalendarDays, UserCheck } from 'lucide-vue-next'
import { card, day, field, rate, statusName, statusTone, STATUSES, t, td, th, titleOf, type Status, type Summary } from '@/Components/Attendance/attendance'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface Course extends Summary { id: number; title: string; title_kh: string | null }
interface Entry { id: number; course_id: number; title: string; title_kh: string | null; date: string; period: number; topic: string | null; status: Status; note: string | null }
const props = defineProps<{ courses: Course[]; total: Summary; records: Entry[] }>()

const course = ref(0)
const shown = computed(() => props.records.filter(item => !course.value || item.course_id === course.value))
const numbers = computed<Summary>(() => props.courses.find(item => item.id === course.value) ?? props.total)
</script>

<template>
  <StudentLayout :title="t('វត្តមានសិក្សា', 'Attendance')">
    <div class="space-y-5 pb-8">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ t('វត្តមានសិក្សា', 'Attendance') }}</h1>
        <div v-if="courses.length > 1" class="w-full sm:w-72"><label for="att-course" class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</label><select id="att-course" v-model="course" :class="field"><option :value="0">{{ t('គ្រប់វគ្គសិក្សា', 'All courses') }}</option><option v-for="item in courses" :key="item.id" :value="item.id">{{ titleOf(item) }}</option></select></div>
      </div>

      <div v-if="!records.length" :class="[card, 'px-6 py-14 text-center']">
        <UserCheck class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <h2 class="mt-4 text-base font-semibold text-slate-900 dark:text-white">{{ t('មិនទាន់មានកំណត់ត្រាវត្តមាន', 'No attendance records yet') }}</h2>
        <p class="mt-1.5 mx-auto max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ t('កំណត់ត្រានឹងបង្ហាញនៅទីនេះ ពេលសាស្ត្រាចារ្យរបស់អ្នកស្រង់វត្តមាន។', 'Records appear here when your teacher takes attendance.') }}</p>
        <Link href="/student/calendar/live-class" class="mt-5 inline-flex items-center gap-2 h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors"><CalendarDays class="w-4 h-4" aria-hidden="true" />{{ t('មើលកាលវិភាគថ្នាក់', 'View class schedule') }}</Link>
      </div>

      <template v-else>
        <dl :class="[card, 'grid grid-cols-2 sm:grid-cols-5 gap-4 p-5']">
          <div><dt class="text-sm text-slate-600 dark:text-slate-300">{{ t('អត្រាវត្តមាន', 'Attendance rate') }}</dt><dd class="text-2xl font-bold text-slate-900 dark:text-white">{{ rate(numbers.rate) }}</dd></div>
          <div v-for="status in STATUSES" :key="status"><dt class="text-sm text-slate-600 dark:text-slate-300">{{ statusName(status) }}</dt><dd :class="['text-2xl font-bold', statusTone[status]]">{{ numbers[status] }}</dd></div>
        </dl>
        <p class="text-sm text-slate-600 dark:text-slate-300">{{ t('មកយឺតរាប់ជាបានមក។ អវត្តមានមានច្បាប់មិនរាប់ក្នុងអត្រាទេ។', 'Late counts as attended. Excused absences are left out of the rate.') }}</p>
        <ul role="list" :class="[card, 'divide-y divide-slate-200 dark:divide-slate-700 sm:hidden']">
          <li v-for="item in shown" :key="item.id" class="p-4"><div class="flex justify-between gap-3"><span class="font-medium text-slate-900 dark:text-white">{{ titleOf(item) }}</span><span :class="['shrink-0 text-sm font-semibold', statusTone[item.status]]">{{ statusName(item.status) }}</span></div><p class="text-sm text-slate-600 dark:text-slate-300">{{ day(item.date) }} · {{ t('វេនទី', 'Period') }} {{ item.period }}</p><p v-if="item.topic || item.note" class="text-sm text-slate-600 dark:text-slate-300">{{ [item.topic, item.note].filter(Boolean).join(' · ') }}</p></li>
        </ul>
        <div :class="[card, 'hidden sm:block overflow-x-auto']">
          <table class="w-full">
            <thead class="border-b border-slate-200 dark:border-slate-700"><tr><th scope="col" :class="th">{{ t('ថ្ងៃ', 'Date') }}</th><th scope="col" :class="th">{{ t('វេន', 'Period') }}</th><th scope="col" :class="th">{{ t('វគ្គសិក្សា', 'Course') }}</th><th scope="col" :class="th">{{ t('មេរៀន', 'Topic') }}</th><th scope="col" :class="th">{{ t('ស្ថានភាព', 'Status') }}</th><th scope="col" :class="th">{{ t('កំណត់ចំណាំ', 'Note') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700"><tr v-for="item in shown" :key="item.id"><td :class="[td, 'whitespace-nowrap']">{{ day(item.date) }}</td><td :class="td">{{ item.period }}</td><td :class="td">{{ titleOf(item) }}</td><td :class="td">{{ item.topic || '—' }}</td><td :class="[td, 'font-semibold whitespace-nowrap']"><span :class="statusTone[item.status]">{{ statusName(item.status) }}</span></td><td :class="td">{{ item.note || '—' }}</td></tr></tbody>
          </table>
        </div>
      </template>
    </div>
  </StudentLayout>
</template>
