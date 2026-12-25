<script setup lang="ts">
import { computed, ref } from 'vue'
import { i18n } from '@/Services/i18n'

interface Change {
  id: number
  actor: string
  role: string
  action: string
  added: string[]
  removed: string[]
  detail: string | null
  reason: string | null
  at: string | null
}

// Who changed which role, what they gave or took away, and why.
const props = defineProps<{ changes: Change[] }>()

const km = computed(() => i18n.locale.value === 'km')
const role = ref('')
const actor = ref('')
const all = ref(false)
const roles = computed(() => [...new Set(props.changes.map(change => change.role))].sort())
const actors = computed(() => [...new Set(props.changes.map(change => change.actor))].sort())
const found = computed(() => props.changes.filter(change =>
  (!role.value || change.role === role.value) && (!actor.value || change.actor === actor.value)))
const shown = computed(() => all.value ? found.value : found.value.slice(0, 10))

const actions: Record<string, [string, string]> = {
  permissions: ['កែសិទ្ធិ', 'Permissions changed'],
  created: ['បង្កើតតួនាទី', 'Role created'],
  updated: ['កែព័ត៌មានតួនាទី', 'Role details changed'],
  deleted: ['លុបតួនាទី', 'Role deleted'],
  assigned: ['កំណត់តួនាទីឲ្យអ្នកគ្រប់គ្រង', 'Assigned to an administrator'],
}
const label = (action: string) => actions[action]?.[km.value ? 0 : 1] ?? action
const when = (at: string | null) => at
  ? new Date(at).toLocaleString(km.value ? 'km-KH' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Phnom_Penh' })
  : '—'
const field = 'h-10 px-3 rounded-lg bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-slate-100'
</script>

<template>
  <section data-role-history class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ km ? 'ប្រវត្តិការកែសិទ្ធិ' : 'Change history' }}</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ km ? 'អ្នកណាបានកែ កែអ្វី និងមូលហេតុ (100 ចុងក្រោយ)។' : 'Who changed what, and why (latest 100).' }}</p>
      </div>
      <div v-if="changes.length" class="flex flex-wrap gap-2">
        <select v-model="role" :aria-label="km ? 'តួនាទី' : 'Role'" :class="field">
          <option value="">{{ km ? 'គ្រប់តួនាទី' : 'All roles' }}</option>
          <option v-for="name in roles" :key="name" :value="name">{{ name }}</option>
        </select>
        <select v-model="actor" :aria-label="km ? 'អ្នកកែ' : 'Changed by'" :class="field">
          <option value="">{{ km ? 'អ្នកកែទាំងអស់' : 'Everyone' }}</option>
          <option v-for="name in actors" :key="name" :value="name">{{ name }}</option>
        </select>
      </div>
    </div>

    <p v-if="!found.length" class="mt-4 text-sm text-slate-600 dark:text-slate-300">
      {{ changes.length
        ? (km ? 'គ្មានការកែប្រែត្រូវនឹងតម្រងនេះទេ។' : 'No change matches this filter.')
        : (km ? 'មិនទាន់មានការកែប្រែទេ។ ការកែសិទ្ធិលើកក្រោយនឹងបង្ហាញនៅទីនេះ។' : 'No changes yet. The next one will appear here.') }}
    </p>
    <ul v-else class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
      <li v-for="change in shown" :key="change.id" class="py-3">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
          <p class="text-sm text-slate-900 dark:text-white"><span class="font-semibold">{{ change.role }}</span> · {{ label(change.action) }}</p>
          <p class="text-xs text-slate-500 dark:text-slate-400">{{ change.actor }} · {{ when(change.at) }}</p>
        </div>
        <p v-if="change.detail" class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ change.detail }}</p>
        <p v-if="change.added.length" class="mt-1 text-sm text-emerald-700 dark:text-emerald-400">{{ km ? 'បានផ្ដល់' : 'Given' }}: {{ change.added.join(', ') }}</p>
        <p v-if="change.removed.length" class="mt-1 text-sm text-rose-700 dark:text-rose-400">{{ km ? 'បានដក' : 'Taken away' }}: {{ change.removed.join(', ') }}</p>
        <p v-if="change.reason" class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ km ? 'មូលហេតុ' : 'Reason' }}: {{ change.reason }}</p>
      </li>
    </ul>
    <button v-if="found.length > 10" type="button" @click="all = !all" class="mt-2 h-10 px-4 rounded-full text-sm font-semibold text-blue-700 dark:text-blue-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
      {{ all ? (km ? 'បង្ហាញតិចជាង' : 'Show fewer') : (km ? `បង្ហាញទាំងអស់ (${found.length})` : `Show all (${found.length})`) }}
    </button>
  </section>
</template>
