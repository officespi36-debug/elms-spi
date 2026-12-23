<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'

interface AdminRow { id: number; name: string; email: string; role: string | null; faculty_id: number | null }

// Who among the administrators has a narrower role, or works for one faculty only.
const props = defineProps<{
  admins: AdminRow[]
  roles: { role: string; status: string }[]
  faculties: { id: number; name: string; name_kh: string | null }[]
}>()

const page = usePage<any>()
const km = computed(() => i18n.locale.value === 'km')
const me = computed(() => page.props.auth?.user?.id)
const customRoles = computed(() => props.roles.filter(role => !['Admin', 'Teacher', 'Student'].includes(role.role)))

const draft = reactive<Record<number, { role: string; faculty: string }>>({})
watch(() => props.admins, list => list.forEach(row => {
  draft[row.id] = { role: row.role ?? '', faculty: row.faculty_id ? String(row.faculty_id) : '' }
}), { immediate: true })
const changed = (row: AdminRow) => draft[row.id].role !== (row.role ?? '') || draft[row.id].faculty !== String(row.faculty_id ?? '')

const saving = ref<number | null>(null)
const failed = ref<Record<number, string>>({})
const save = (row: AdminRow) => {
  saving.value = row.id
  delete failed.value[row.id]
  router.post('/admin/auth-logs/admin-access', {
    user_id: row.id,
    role: draft[row.id].role || null,
    faculty_id: draft[row.id].faculty || null,
  }, {
    preserveScroll: true,
    onError: errors => { failed.value[row.id] = Object.values(errors)[0] as string },
    onFinish: () => { saving.value = null },
  })
}
const field = 'w-full h-10 px-3 rounded-lg bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-slate-100 disabled:opacity-60'
</script>

<template>
  <section data-admin-access class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5">
    <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ km ? 'សិទ្ធិរបស់អ្នកគ្រប់គ្រងម្នាក់ៗ' : 'Access of each administrator' }}</h2>
    <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
      {{ km
        ? 'ជ្រើសតួនាទីដើម្បីកំណត់មុខងារ និងជ្រើសមហាវិទ្យាល័យដើម្បីឲ្យឃើញតែទិន្នន័យរបស់មហាវិទ្យាល័យនោះ។'
        : 'Pick a role to limit the features, and a faculty to show only the data of that faculty.' }}
      <span v-if="!customRoles.length">{{ km ? 'បង្កើតតួនាទីថ្មីមុន ដើម្បីអាចជ្រើសវានៅទីនេះ។' : 'Create a new role first to be able to pick it here.' }}</span>
    </p>

    <ul class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
      <li v-for="row in admins" :key="row.id" :data-admin="row.id" class="py-3 grid gap-3 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center">
        <div class="min-w-0">
          <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ row.name }}</p>
          <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ row.email }}</p>
        </div>
        <template v-if="row.id === me">
          <p class="text-sm text-slate-600 dark:text-slate-300 md:col-span-3">{{ km ? 'គណនីរបស់អ្នក៖ សិទ្ធិពេញលេញ (មិនអាចប្ដូរដោយខ្លួនឯងបានទេ)' : 'Your account: full access (you cannot change your own)' }}</p>
        </template>
        <template v-else>
          <select v-model="draft[row.id].role" :aria-label="`${km ? 'តួនាទី' : 'Role'}: ${row.name}`" :class="field">
            <option value="">{{ km ? 'គ្រប់មុខងារ' : 'All features' }}</option>
            <option v-for="role in customRoles" :key="role.role" :value="role.role">{{ role.role }}{{ role.status === 'Active' ? '' : (km ? ' (បិទ)' : ' (disabled)') }}</option>
          </select>
          <select v-model="draft[row.id].faculty" :aria-label="`${km ? 'មហាវិទ្យាល័យ' : 'Faculty'}: ${row.name}`" :class="field">
            <option value="">{{ km ? 'វិទ្យាស្ថានទាំងមូល' : 'Whole institution' }}</option>
            <option v-for="faculty in faculties" :key="faculty.id" :value="String(faculty.id)">{{ (km && faculty.name_kh) || faculty.name }}</option>
          </select>
          <button
            type="button"
            :disabled="!changed(row) || saving !== null"
            @click="save(row)"
            class="h-10 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors cursor-pointer disabled:cursor-default disabled:bg-slate-200 disabled:text-slate-500 dark:disabled:bg-slate-800 dark:disabled:text-slate-400"
          >{{ saving === row.id ? (km ? 'កំពុងរក្សាទុក...' : 'Saving...') : (km ? 'រក្សាទុក' : 'Save') }}</button>
          <p v-if="failed[row.id]" role="alert" class="text-sm text-rose-600 dark:text-rose-400 md:col-span-4">{{ failed[row.id] }}</p>
        </template>
      </li>
    </ul>
  </section>
</template>
