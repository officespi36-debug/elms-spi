<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CalendarDays, UserCheck } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'

// The system does not record attendance yet, so this page says so and shows no figures.
const isKm = computed(() => i18n.locale.value === 'km')
</script>

<template>
  <StudentLayout :title="isKm ? 'វត្តមានសិក្សា' : 'Attendance'">
    <div class="space-y-6 pb-8">
      <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">
        {{ isKm ? 'វត្តមានសិក្សា' : 'Attendance' }}
      </h1>

      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel px-6 py-14 text-center">
        <UserCheck class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <h2 class="mt-4 text-base font-semibold text-slate-900 dark:text-white">
          {{ isKm ? 'មិនទាន់មានកំណត់ត្រាវត្តមាន' : 'No attendance records yet' }}
        </h2>
        <p class="mt-1.5 mx-auto max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-300">
          {{ isKm
            ? 'ការកត់ត្រាវត្តមានមិនទាន់ដំណើរការនៅឡើយទេ។ អ្នកអាចមើលម៉ោងរៀនរបស់អ្នកក្នុងកាលវិភាគថ្នាក់។'
            : 'Attendance tracking is not available yet. You can check your class times in the class schedule.' }}
        </p>
        <Link
          href="/student/calendar/live-class"
          class="mt-5 inline-flex items-center gap-2 h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors"
        >
          <CalendarDays class="w-4 h-4" aria-hidden="true" />
          {{ isKm ? 'មើលកាលវិភាគថ្នាក់' : 'View class schedule' }}
        </Link>
      </div>
    </div>
  </StudentLayout>
</template>
