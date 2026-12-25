<script setup lang="ts">
import { card, day, rate, statusName, statusTone, STATUSES, t, td, th, titleOf, type Summary } from '@/Components/Attendance/attendance'
import AdminLayout from '@/Layouts/AdminLayout.vue'

interface Course extends Summary { id: number; title: string; title_kh: string | null; teacher: string | null; classes: number; latest: string }
defineProps<{ total: Summary; limit: number; courses: Course[]; low: { key: string; name: string; code: string | null; course: string; absent: number; rate: number }[] }>()
</script>

<template>
  <AdminLayout plain :title="t('វត្តមាន', 'Attendance')">
    <div class="space-y-5 pb-8">
      <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ t('វត្តមាន', 'Attendance') }}</h1>
      <p v-if="!courses.length" :class="[card, 'p-8 text-center text-sm text-slate-600 dark:text-slate-300']">{{ t('មិនទាន់មានសាស្ត្រាចារ្យណាកត់ត្រាវត្តមានទេ។', 'No teacher has recorded attendance yet.') }}</p>
      <template v-else>
        <dl :class="[card, 'grid grid-cols-2 sm:grid-cols-5 gap-4 p-5']">
          <div><dt class="text-sm text-slate-600 dark:text-slate-300">{{ t('អត្រាវត្តមាន', 'Attendance rate') }}</dt><dd class="text-2xl font-bold text-slate-900 dark:text-white">{{ rate(total.rate) }}</dd></div>
          <div v-for="status in STATUSES" :key="status"><dt class="text-sm text-slate-600 dark:text-slate-300">{{ statusName(status) }}</dt><dd :class="['text-2xl font-bold', statusTone[status]]">{{ total[status] }}</dd></div>
        </dl>
        <section :class="[card, 'overflow-hidden']">
          <h2 class="px-4 pt-4 text-base font-semibold text-slate-900 dark:text-white">{{ t('តាមវគ្គសិក្សា', 'By course') }}</h2>
          <div class="relative overflow-x-auto"><table class="w-full">
            <thead class="border-b border-slate-200 dark:border-slate-700"><tr><th scope="col" :class="th">{{ t('វគ្គសិក្សា', 'Course') }}</th><th scope="col" :class="th">{{ t('សាស្ត្រាចារ្យ', 'Teacher') }}</th><th scope="col" :class="th">{{ t('ចំនួនថ្នាក់', 'Classes') }}</th><th scope="col" :class="th">{{ t('ចុងក្រោយ', 'Latest') }}</th><th scope="col" :class="th">{{ statusName('absent') }}</th><th scope="col" :class="th">{{ t('អត្រា', 'Rate') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700"><tr v-for="item in courses" :key="item.id"><td :class="[td, 'font-medium']">{{ titleOf(item) }}</td><td :class="td">{{ item.teacher || '—' }}</td><td :class="td">{{ item.classes }}</td><td :class="[td, 'whitespace-nowrap']">{{ day(item.latest) }}</td><td :class="td">{{ item.absent }}</td><td :class="[td, 'font-semibold', item.rate !== null && item.rate < limit ? statusTone.absent : '']">{{ rate(item.rate) }}</td></tr></tbody>
          </table></div>
        </section>
        <section :class="[card, 'overflow-hidden']">
          <h2 class="px-4 pt-4 text-base font-semibold text-slate-900 dark:text-white">{{ t(`និស្សិតក្រោម ${limit}%`, `Students below ${limit}%`) }} ({{ low.length }})</h2>
          <p v-if="!low.length" class="p-4 text-sm text-slate-600 dark:text-slate-300">{{ t('គ្មាននិស្សិតណាក្រោមកម្រិតនេះទេ។', 'No student is below this level.') }}</p>
          <div v-else class="overflow-x-auto"><table class="w-full">
            <thead class="border-b border-slate-200 dark:border-slate-700"><tr><th scope="col" :class="th">{{ t('និស្សិត', 'Student') }}</th><th scope="col" :class="th">{{ t('វគ្គសិក្សា', 'Course') }}</th><th scope="col" :class="th">{{ statusName('absent') }}</th><th scope="col" :class="th">{{ t('អត្រា', 'Rate') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700"><tr v-for="item in low" :key="item.key"><td :class="td"><span class="font-medium">{{ item.name }}</span> <span class="text-slate-600 dark:text-slate-300">{{ item.code }}</span></td><td :class="td">{{ item.course }}</td><td :class="td">{{ item.absent }}</td><td :class="[td, 'font-semibold', statusTone.absent]">{{ rate(item.rate) }}</td></tr></tbody>
          </table></div>
        </section>
      </template>
    </div>
  </AdminLayout>
</template>
