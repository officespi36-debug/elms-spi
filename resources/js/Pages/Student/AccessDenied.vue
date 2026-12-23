<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Lock } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'

// Shown in place of a page the Admin has closed to students (Roles & Permissions).
const isKm = computed(() => i18n.locale.value === 'km')
</script>

<template>
  <StudentLayout :title="isKm ? 'គ្មានសិទ្ធិចូលប្រើ' : 'No access'">
    <div class="pb-8">
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel px-6 py-14 text-center">
        <Lock class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <h1 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">
          {{ isKm ? 'អ្នកមិនមានសិទ្ធិចូលទំព័រនេះទេ' : 'You do not have access to this page' }}
        </h1>
        <p class="mt-1.5 mx-auto max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-300">
          {{ isKm
            ? 'អ្នកគ្រប់គ្រងប្រព័ន្ធបានបិទមុខងារនេះសម្រាប់និស្សិត។ បើអ្នកត្រូវការប្រើវា សូមទាក់ទងផ្នែកជំនួយ។'
            : 'The administrator has turned this feature off for students. If you need it, please contact support.' }}
        </p>
        <div class="mt-5 flex flex-wrap justify-center gap-2.5">
          <Link
            href="/student/dashboard"
            class="inline-flex items-center h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors"
          >{{ isKm ? 'ទៅផ្ទាំងគ្រប់គ្រង' : 'Go to Dashboard' }}</Link>
          <Link
            href="/student/discussions/tickets"
            class="inline-flex items-center h-11 px-5 rounded-full border border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/5 text-sm font-semibold transition-colors"
          >{{ isKm ? 'ទាក់ទងផ្នែកជំនួយ' : 'Contact support' }}</Link>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
