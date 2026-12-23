<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Lock } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'

// Shown in place of a page the Admin has closed, or of a course assigned to another teacher.
const props = defineProps<{ reason?: 'feature' | 'course' }>()
const isKm = computed(() => i18n.locale.value === 'km')
const text = computed(() => props.reason === 'course'
  ? (isKm.value
      ? { title: 'វគ្គសិក្សានេះមិនមែនជារបស់អ្នកទេ', body: 'អ្នកអាចបើកបានតែវគ្គសិក្សាដែលបានចាត់តាំងឲ្យអ្នកប៉ុណ្ណោះ។' }
      : { title: 'This course is not assigned to you', body: 'You can open only the courses assigned to you.' })
  : (isKm.value
      ? { title: 'អ្នកមិនមានសិទ្ធិចូលទំព័រនេះទេ', body: 'អ្នកគ្រប់គ្រងប្រព័ន្ធបានបិទមុខងារនេះសម្រាប់សាស្ត្រាចារ្យ។' }
      : { title: 'You do not have access to this page', body: 'The administrator has turned this feature off for teachers.' }))
</script>

<template>
  <TeacherLayout :title="isKm ? 'គ្មានសិទ្ធិចូលប្រើ' : 'No access'">
    <div class="mt-2 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-6 py-14 text-center">
      <Lock class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
      <h1 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">{{ text.title }}</h1>
      <p class="mt-1.5 mx-auto max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ text.body }}</p>
      <Link
        href="/teacher/dashboard"
        class="mt-5 inline-flex items-center h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors"
      >{{ isKm ? 'ទៅផ្ទាំងគ្រប់គ្រង' : 'Go to Dashboard' }}</Link>
    </div>
  </TeacherLayout>
</template>
