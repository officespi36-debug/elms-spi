<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Lock } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { adminPagesFor, type AdminAccess } from '@/Components/Admin/adminNav'

// Shown in place of a page this administrator may not open, or a record of another faculty.
const props = defineProps<{ reason?: 'feature' | 'full_admin' | 'faculty' | 'faculty_wide' }>()
const isKm = computed(() => i18n.locale.value === 'km')
const TEXT = {
  feature: {
    km: ['អ្នកមិនមានសិទ្ធិចូលទំព័រនេះទេ', 'តួនាទីរបស់អ្នកមិនរួមបញ្ចូលមុខងារនេះទេ។ សូមទាក់ទងអ្នកគ្រប់គ្រងដែលមានសិទ្ធិពេញលេញ។'],
    en: ['You do not have access to this page', 'Your role does not include this feature. Ask an administrator with full access.'],
  },
  faculty: {
    km: ['ទិន្នន័យនេះជារបស់មហាវិទ្យាល័យផ្សេង', 'អ្នកអាចបើកបានតែទិន្នន័យរបស់មហាវិទ្យាល័យដែលបានចាត់តាំងឲ្យអ្នកប៉ុណ្ណោះ។'],
    en: ['This record belongs to another faculty', 'You can open only the records of the faculty assigned to you.'],
  },
  faculty_wide: {
    km: ['ទំព័រនេះសម្រាប់វិទ្យាស្ថានទាំងមូល', 'សិទ្ធិរបស់អ្នកគ្របដណ្ដប់តែមហាវិទ្យាល័យមួយ។'],
    en: ['This page covers the whole institution', 'Your access covers one faculty.'],
  },
}
const text = computed(() => {
  const [title, body] = (TEXT[props.reason as keyof typeof TEXT] ?? TEXT.feature)[isKm.value ? 'km' : 'en']
  return { title, body }
})

// The dashboard itself may be closed, so the button leads to the first page that is open.
const page = usePage<any>()
const target = computed(() => adminPagesFor(page.props.admin_access as AdminAccess)[0])
</script>

<template>
  <AdminLayout :title="isKm ? 'គ្មានសិទ្ធិចូលប្រើ' : 'No access'" plain>
    <div class="mt-2 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-6 py-14 text-center">
      <Lock class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
      <h1 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">{{ text.title }}</h1>
      <p class="mt-1.5 mx-auto max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ text.body }}</p>
      <Link
        v-if="target"
        :href="target.href"
        class="mt-5 inline-flex items-center h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors"
      >{{ isKm ? `ទៅ${target.khName}` : `Go to ${target.name}` }}</Link>
    </div>
  </AdminLayout>
</template>
