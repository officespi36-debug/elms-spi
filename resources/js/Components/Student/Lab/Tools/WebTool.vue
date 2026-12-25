<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch, watchEffect } from 'vue'
import { i18n } from '@/Services/i18n'
import { label, panel, plain, text } from './ui'

const CodeEditor = defineAsyncComponent(() => import('@/Components/Student/Lab/CodeEditor.vue'))
const props = defineProps<{ def: unknown; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

const page = computed(() => `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>${props.state.css.replace(/<\/style/gi, '<\\/style')}</style></head><body>${props.state.html}<script>${props.state.js.replace(/<\/script/gi, '<\\/script')}<\/script></body></html>`)
const shown = ref(page.value)
let timer = 0
watch(page, value => { window.clearTimeout(timer); timer = window.setTimeout(() => { shown.value = value }, 500) })
const widths: [string, string, string][] = [['full', t('ពេញ', 'Full'), '100%'], ['tablet', 'Tablet', '768px'], ['phone', t('ទូរស័ព្ទ', 'Phone'), '375px']]
const editors = [['html', 'HTML', 'plaintext'], ['css', 'CSS', 'plaintext'], ['js', 'JavaScript', 'javascript']]
watchEffect(() => { report.value = `HTML\n${props.state.html}\n\nCSS\n${props.state.css}\n\nJavaScript\n${props.state.js}` })
</script>

<template>
  <div class="grid gap-4 xl:grid-cols-2 items-start">
    <section :class="[panel, 'space-y-4']">
      <div v-for="[id, name, language] in editors" :key="id"><p :class="label">{{ name }}</p><div class="h-44 overflow-hidden rounded-xl border border-slate-300 dark:border-student-line"><CodeEditor v-model="state[id]" :language="language" :label="name" class="h-full" /></div></div>
    </section>
    <section :class="panel">
      <div class="mb-3 flex flex-wrap gap-2"><button v-for="[id, name] in widths" :key="id" type="button" :aria-pressed="state.width === id" :class="[plain, state.width === id ? '!border-blue-600 !text-blue-700 dark:!text-blue-300' : '']" @click="state.width = id">{{ name }}</button></div>
      <!-- No allow-same-origin: the page cannot reach the student's session or the site. -->
      <div class="overflow-x-auto"><iframe :srcdoc="shown" sandbox="allow-scripts" :title="t('មើលជាមុន', 'Preview')" class="h-[28rem] rounded-xl border border-slate-300 bg-white" :style="{ width: widths.find(item => item[0] === state.width)?.[2] }"></iframe></div>
      <p :class="['mt-3', text]">{{ t('ទំព័រនេះដំណើរការក្នុងប្រអប់ដាច់ដោយឡែក ហើយមិនអាចចូលគណនីរបស់អ្នកទេ។', 'This page runs in an isolated frame and cannot reach your account.') }}</p>
    </section>
  </div>
</template>
