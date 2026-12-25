<script setup lang="ts">
import { computed, defineAsyncComponent, onMounted, reactive, ref, shallowRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, Download, FilePlus2, LoaderCircle, Save, Trash2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { labRequest } from '@/lab/api'
import { loadTool } from '@/lab/tools'
import { startOf, type Tool } from '@/lab/tools/types'
import { bad, field, good, heading, label, panel, plain, primary } from '@/Components/Student/Lab/Tools/ui'
import StudentLayout from '@/Layouts/StudentLayout.vue'

const props = defineProps<{ tool: { code: string; program: string; km: string; en: string }; projects: { id: number; title: string; in_portfolio: boolean }[] }>()
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const title = computed(() => t(props.tool.km, props.tool.en))

const VIEWS: Record<Tool['kind'], any> = {
  model: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/ModelTool.vue')),
  quiz: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/QuizTool.vue')),
  sheet: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/SheetTool.vue')),
  shell: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/ShellTool.vue')),
  code: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/CodeTool.vue')),
  cards: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/CardsTool.vue')),
  speak: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/SpeakTool.vue')),
  web: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/WebTool.vue')),
  algorithm: defineAsyncComponent(() => import('@/Components/Student/Lab/Tools/AlgorithmTool.vue')),
}

const def = shallowRef<Tool>()
const state = shallowRef<any>()
const run = ref(0) // a new number draws the tool afresh
const report = ref('')
const message = ref<{ text: string; ok: boolean } | null>(null)
const failed = (error: unknown) => { message.value = { text: (error as Error).message, ok: false } }

// ── Saved work ──
const saved = ref([...props.projects])
const open = ref<number | null>(null)
const name = ref('')
const inPortfolio = ref(false)
const busy = ref(false)
const begin = () => {
  state.value = reactive(startOf(def.value!))
  open.value = null
  name.value = ''
  inPortfolio.value = false
  run.value++
}
const load = async (id: number) => {
  busy.value = true
  message.value = null
  try {
    const { project } = await labRequest<{ project: any }>(`/projects/${id}`)
    // Work saved by an older version of a tool gets the parts it does not have yet.
    state.value = reactive({ ...startOf(def.value!), ...JSON.parse(project.content).state })
    open.value = id
    name.value = project.title
    inPortfolio.value = project.in_portfolio
    run.value++
  } catch (error) { failed(error) } finally { busy.value = false }
}
const save = async () => {
  busy.value = true
  message.value = null
  try {
    const body = { title: name.value.trim() || title.value, language: 'worksheet', tool: props.tool.code, in_portfolio: inPortfolio.value, content: JSON.stringify({ state: state.value, report: report.value.slice(0, 15000) }) }
    const { project } = open.value
      ? await labRequest<{ project: any }>(`/projects/${open.value}`, 'PUT', body)
      : await labRequest<{ project: any }>('/projects', 'POST', body)
    saved.value = [{ id: project.id, title: project.title, in_portfolio: project.in_portfolio }, ...saved.value.filter(item => item.id !== project.id)]
    open.value = project.id
    name.value = project.title
    message.value = { text: t('បានរក្សាទុក។', 'Saved.'), ok: true }
  } catch (error) { failed(error) } finally { busy.value = false }
}
const remove = async () => {
  if (!open.value || !confirm(t('លុបការងារនេះចោល?', 'Delete this work?'))) return
  busy.value = true
  try {
    await labRequest(`/projects/${open.value}`, 'DELETE')
    saved.value = saved.value.filter(item => item.id !== open.value)
    begin()
    message.value = { text: t('បានលុប។', 'Deleted.'), ok: true }
  } catch (error) { failed(error) } finally { busy.value = false }
}
const download = () => {
  const url = URL.createObjectURL(new Blob([`\ufeff${props.tool.code} · ${title.value}\n${name.value}\n\n${report.value}\n`], { type: 'text/plain;charset=utf-8' }))
  const link = Object.assign(document.createElement('a'), { href: url, download: `${props.tool.code}.txt` })
  link.click()
  URL.revokeObjectURL(url)
}

onMounted(async () => {
  try {
    def.value = await loadTool(props.tool.program, props.tool.code)
    if (!def.value) throw new Error(t('រកមិនឃើញឧបករណ៍នេះទេ។', 'This tool was not found.'))
    begin()
    const wanted = Number(new URLSearchParams(location.search).get('project'))
    if (wanted) await load(wanted)
  } catch (error) { failed(error) }
})
</script>

<template>
  <StudentLayout :title="title">
    <div class="space-y-5 pb-8">
      <div>
        <Link href="/student/practice-lab" class="inline-flex min-h-10 items-center gap-2 text-sm font-medium text-blue-700 dark:text-blue-300 hover:underline"><ArrowLeft class="w-4 h-4" aria-hidden="true" />{{ t('មន្ទីរអនុវត្តទាំងអស់', 'All practice labs') }}</Link>
        <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ title }}</h1>
        <p class="text-sm text-slate-600 dark:text-slate-300">{{ tool.code }} · {{ t(tool.en, tool.km) }}</p>
      </div>
      <p v-if="message && !def" role="alert" :class="['text-sm', bad]">{{ message.text }}</p>
      <div v-if="!def && !message" class="grid min-h-60 place-items-center"><LoaderCircle class="w-7 h-7 animate-spin text-blue-600" :aria-label="t('កំពុងផ្ទុក', 'Loading')" /></div>
      <template v-if="def && state">
        <component :is="VIEWS[def.kind]" :key="run" v-model:report="report" :def="def" :state="state" />
        <section :class="panel">
          <h2 :class="heading">{{ t('រក្សាទុកការងារ', 'Save your work') }}</h2>
          <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div><label for="work-name" :class="label">{{ t('ចំណងជើង', 'Title') }}</label><input id="work-name" v-model="name" maxlength="120" :placeholder="title" :class="field" /></div>
            <div v-if="saved.length"><label for="work-list" :class="label">{{ t('បើកការងារដែលបានរក្សាទុក', 'Open saved work') }}</label><select id="work-list" :value="open ?? ''" :disabled="busy" :class="field" @change="load(Number(($event.target as HTMLSelectElement).value))"><option value="" disabled>{{ t('ជ្រើសរើស', 'Choose') }}</option><option v-for="item in saved" :key="item.id" :value="item.id">{{ item.title }}</option></select></div>
          </div>
          <label class="mt-3 flex items-center gap-3 text-sm text-slate-700 dark:text-slate-200 cursor-pointer"><input v-model="inPortfolio" type="checkbox" class="w-4 h-4 accent-blue-600" />{{ t('បង្ហាញក្នុងសំណុំស្នាដៃ', 'Show in my portfolio') }}</label>
          <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" :class="primary" :disabled="busy" @click="save"><LoaderCircle v-if="busy" class="w-4 h-4 animate-spin" aria-hidden="true" /><Save v-else class="w-4 h-4" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button>
            <button type="button" :class="plain" @click="download"><Download class="w-4 h-4" aria-hidden="true" />{{ t('ទាញយករបាយការណ៍', 'Download report') }}</button>
            <button v-if="open" type="button" :class="plain" :disabled="busy" @click="begin(); message = null"><FilePlus2 class="w-4 h-4" aria-hidden="true" />{{ t('ការងារថ្មី', 'New work') }}</button>
            <button v-if="open" type="button" :class="plain" :disabled="busy" @click="remove"><Trash2 class="w-4 h-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
          </div>
          <p v-if="message" :role="message.ok ? 'status' : 'alert'" :class="['mt-3 text-sm', message.ok ? good : bad]">{{ message.text }}</p>
        </section>
      </template>
    </div>
  </StudentLayout>
</template>
