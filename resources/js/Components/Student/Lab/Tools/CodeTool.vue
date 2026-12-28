<script setup lang="ts">
import { defineAsyncComponent, onBeforeUnmount, ref, watchEffect } from 'vue'
import { LoaderCircle, Square } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { CodeRunner } from '@/lab/runner'
import { say, type CodeTool } from '@/lab/tools/types'
import { bad, heading, panel, plain, text } from './ui'

const CodeEditor = defineAsyncComponent(() => import('@/Components/Student/Lab/CodeEditor.vue'))
const props = defineProps<{ def: CodeTool; state: any }>()
const report = defineModel<string>('report')
const emit = defineEmits<{ ran: [end: { ok: boolean; ms: number }] }>()
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

const runner = new CodeRunner()
const running = ref(false)
const downloading = ref(false)
runner.onBegin = () => { downloading.value = false }
runner.onDownload = () => { downloading.value = true }
const problem = ref('')
onBeforeUnmount(() => runner.dispose())
const run = async () => {
  if (running.value) return ''
  running.value = downloading.value = true
  problem.value = ''
  props.state.output = ''
  const end = await runner.run('python', props.state.cells.join('\n\n'), '', chunk => { props.state.output = (props.state.output + chunk).slice(0, 20000) })
  running.value = false
  if (end.reason === 'timeout') problem.value = t('កម្មវិធីរត់លើសពេលកំណត់ ហើយត្រូវបានបញ្ឈប់។', 'The program took too long and was stopped.')
  if (end.reason === 'load-failed') problem.value = t('មិនអាចទាញយក Python បានទេ សូមពិនិត្យអ៊ីនធឺណិត។', 'Python could not be downloaded. Check your internet.')
  if (end.reason === 'exit') emit('ran', { ok: end.code === 0, ms: end.ms })
  return problem.value
}
defineExpose({ run })
watchEffect(() => { report.value = [...props.def.cells.flatMap((cell, i) => [`# ${say(cell.l)}`, props.state.cells[i], '']), '--- output ---', props.state.output].join('\n') })
</script>

<template>
  <div class="space-y-4">
    <section v-for="(cell, i) in def.cells" :key="i" :class="panel">
      <h2 :class="heading">{{ i + 1 }}. {{ say(cell.l) }}</h2>
      <div class="mt-3 h-56 overflow-hidden rounded-xl border border-(--d-line)"><CodeEditor v-model="state.cells[i]" language="python" :label="say(cell.l)" class="h-full" @run="run" /></div>
    </section>
    <section :class="panel">
      <div class="flex flex-wrap items-center gap-3">
        <h2 :class="heading">{{ t('លទ្ធផល', 'Output') }}</h2>
        <p v-if="running" role="status" :class="['inline-flex items-center gap-2', text]"><LoaderCircle class="size-4 animate-spin" aria-hidden="true" />{{ downloading ? t('កំពុងទាញយក Python តាមអ៊ីនធឺណិត…', 'Downloading Python…') : t('កំពុងដំណើរការ…', 'Running…') }}</p>
        <button v-if="running" type="button" :class="plain" @click="runner.stop()"><Square class="w-4 h-4" aria-hidden="true" />{{ t('បញ្ឈប់', 'Stop') }}</button>
        <p v-else :class="text">{{ t('លើកដំបូងត្រូវទាញយក Python តាមអ៊ីនធឺណិត។', 'The first run downloads Python.') }}</p>
      </div>
      <p v-if="problem" role="alert" :class="['mt-3 text-sm', bad]">{{ problem }}</p>
      <pre data-output class="mt-3 max-h-96 overflow-auto whitespace-pre-wrap rounded-xl bg-slate-950 p-4 font-mono text-sm text-slate-100" aria-live="polite">{{ state.output || t('លទ្ធផលនឹងបង្ហាញនៅទីនេះ។', 'The output appears here.') }}</pre>
      <p :class="['mt-3', text]">{{ say(def.about) }}</p>
    </section>
  </div>
</template>
