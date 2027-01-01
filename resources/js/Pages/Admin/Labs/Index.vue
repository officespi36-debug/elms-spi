<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { card, field, t } from '@/Components/Attendance/attendance'
import AdminLayout from '@/Layouts/AdminLayout.vue'

interface Tool { code: string; program: string; km: string; en: string; open: boolean; closed: boolean; works: number; students: number }
const props = defineProps<{ tools: Tool[]; programs: string[] }>()

const PROGRAMS = computed<Record<string, string>>(() => ({ AG: t('កសិកម្ម', 'Agriculture'), SW: t('សង្គមកិច្ច', 'Social Work'), ENG: t('អក្សរសាស្ត្រអង់គ្លេស', 'English Literature'), TUM: t('ទេសចរណ៍', 'Tourism'), IT: t('ព័ត៌មានវិទ្យា', 'Information Technology') }))
const query = ref('')
const busy = ref<string[]>([])
const error = ref('')
const groups = computed(() => Object.entries(PROGRAMS.value).map(([id, name]) => ({
  id, name,
  tools: props.tools.filter(tool => tool.program === id && `${tool.code} ${tool.km} ${tool.en}`.toLowerCase().includes(query.value.trim().toLowerCase())),
})).filter(group => group.tools.length))
const openCount = computed(() => props.tools.filter(tool => tool.open).length)

const set = (tools: Tool[], open: boolean) => {
  const codes = tools.filter(tool => tool.closed === open).map(tool => tool.code)
  if (!codes.length || (!open && codes.length > 1 && !confirm(t(`បិទឧបករណ៍ ${codes.length}? និស្សិតនឹងបើកវាមិនបាន តែការងារដែលបានរក្សាទុកនៅដដែល។`, `Close ${codes.length} tools? Students cannot open them, but saved work is kept.`)))) return
  busy.value = codes
  error.value = ''
  router.post('/admin/labs', { codes, open }, { preserveScroll: true, preserveState: true, onError: errors => { error.value = Object.values(errors)[0] as string }, onFinish: () => { busy.value = [] } })
}
</script>

<template>
  <AdminLayout plain :title="t('មន្ទីរអនុវត្តនិម្មិត', 'Virtual Labs')">
    <div class="space-y-5 pb-8">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ t('មន្ទីរអនុវត្តនិម្មិត', 'Virtual Labs') }}</h1><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ t(`បើក ${openCount} ក្នុងចំណោម ${tools.length} ឧបករណ៍។ ឧបករណ៍ដែលបិទ និស្សិតមើលមិនឃើញទេ។`, `${openCount} of ${tools.length} tools are open. Students do not see closed tools.`) }}</p></div>
        <div class="w-full sm:w-72"><label for="lab-find" class="sr-only">{{ t('ស្វែងរកឧបករណ៍', 'Find a tool') }}</label><input id="lab-find" v-model="query" type="search" :placeholder="t('ស្វែងរកឧបករណ៍', 'Find a tool')" :class="field" /></div>
      </div>
      <p v-if="error" role="alert" class="text-sm text-rose-700 dark:text-rose-400">{{ error }}</p>
      <p v-if="!groups.length" :class="[card, 'p-8 text-center text-sm text-slate-600 dark:text-slate-300']">{{ t('រកមិនឃើញឧបករណ៍ទេ។', 'No tool found.') }}</p>
      <section v-for="group in groups" :key="group.id" :class="card">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 pt-4">
          <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ group.name }} ({{ group.tools.length }})<Link v-if="!programs.includes(group.id)" href="/admin/programs" class="ml-3 text-sm font-normal text-amber-800 underline underline-offset-4 dark:text-amber-300" data-program-closed>{{ t('ជំនាញនេះបានបិទ', 'This program is closed') }}</Link></h2>
          <div class="flex gap-2"><button v-for="open in [true, false]" :key="String(open)" type="button" :disabled="!!busy.length || group.tools.every(tool => tool.closed !== open)" class="min-h-10 px-4 rounded-full border border-slate-300 dark:border-slate-600 text-sm font-semibold text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer disabled:opacity-50 disabled:cursor-default" @click="set(group.tools, open)">{{ open ? t('បើកទាំងអស់', 'Open all') : t('បិទទាំងអស់', 'Close all') }}</button></div>
        </div>
        <ul role="list" class="mt-2 divide-y divide-slate-200 dark:divide-slate-700">
          <li v-for="tool in group.tools" :key="tool.code" class="flex items-center justify-between gap-4 px-4 py-3">
            <div class="min-w-0"><p class="font-medium text-slate-900 dark:text-white">{{ t(tool.km, tool.en) }}</p><p class="text-sm text-slate-600 dark:text-slate-300">{{ tool.code }}<template v-if="tool.works"> · {{ t(`ការងារ ${tool.works} ពីនិស្សិត ${tool.students} នាក់`, `${tool.works} saved by ${tool.students} student(s)`) }}</template></p></div>
            <button type="button" role="switch" :aria-checked="!tool.closed" :aria-label="t(tool.km, tool.en)" :disabled="!!busy.length" class="shrink-0 inline-flex items-center gap-2 min-h-11 cursor-pointer disabled:opacity-50" @click="set([tool], tool.closed)">
              <span class="text-sm text-slate-700 dark:text-slate-200">{{ !tool.closed ? t('បើក', 'Open') : t('បិទ', 'Closed') }}</span>
              <span class="flex w-11 h-6 p-0.5 rounded-full transition-colors" :class="!tool.closed ? 'bg-blue-600 justify-end' : 'bg-slate-400 dark:bg-slate-600'"><span class="w-5 h-5 rounded-full bg-white"></span></span>
            </button>
          </li>
        </ul>
      </section>
    </div>
  </AdminLayout>
</template>
