<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watchEffect } from 'vue'
import { i18n } from '@/Services/i18n'
import { say, type ShellTool } from '@/lab/tools/types'
import { heading, panel, plain, text } from './ui'

const props = defineProps<{ def: ShellTool; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

// Saved work holds the commands; playing them again gives the same system and the same screen.
let system = props.def.create()
const run = (line: string) => { try { return system(line) } catch { return 'error' } }
const screen = ref<{ line: string; out: string }[]>(props.state.lines.map((line: string) => ({ line, out: run(line) })))
const typed = ref('')
let back = 0
const box = useTemplateRef<HTMLElement>('box')
const enter = async (line = typed.value.trim()) => {
  typed.value = ''
  back = 0
  if (!line || props.state.lines.length >= 300) return
  props.state.lines.push(line)
  screen.value.push({ line, out: run(line) })
  await nextTick()
  box.value?.scrollTo(0, box.value.scrollHeight)
}
const recall = (step: number) => {
  back = Math.min(props.state.lines.length, Math.max(0, back + step))
  typed.value = back ? props.state.lines[props.state.lines.length - back] : ''
}
const restart = () => { system = props.def.create(); props.state.lines = []; screen.value = [] }
const transcript = computed(() => screen.value.map(entry => `${props.def.prompt} ${entry.line}${entry.out ? `\n${entry.out}` : ''}`).join('\n'))
watchEffect(() => { report.value = transcript.value })
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] items-start">
    <section :class="panel">
      <h2 :class="heading">{{ t('លំហាត់', 'Tasks') }}</h2>
      <ol class="mt-2 list-decimal space-y-2 pl-5" :class="text"><li v-for="(task, i) in def.tasks" :key="i">{{ say(task) }}</li></ol>
      <p :class="['mt-4 border-t border-slate-100 dark:border-student-line pt-3', text]">{{ say(def.about) }}</p>
    </section>
    <section class="rounded-2xl border border-slate-300 dark:border-student-line bg-slate-950 p-4 text-slate-100">
      <div ref="box" class="h-80 overflow-auto whitespace-pre-wrap break-words font-mono text-sm leading-relaxed" role="log" tabindex="0" :aria-label="t('អេក្រង់', 'Screen')">
        <div v-for="(entry, i) in screen" :key="i"><span class="text-emerald-400">{{ def.prompt }}</span> {{ entry.line }}<div v-if="entry.out">{{ entry.out }}</div></div>
      </div>
      <form class="mt-3 flex items-center gap-2 border-t border-slate-700 pt-3" @submit.prevent="enter()">
        <label for="command" class="font-mono text-sm text-emerald-400">{{ def.prompt }}</label>
        <input id="command" v-model="typed" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="400" class="min-w-0 flex-1 rounded border border-slate-600 bg-slate-900 px-2 py-1.5 font-mono text-sm text-slate-100" @keydown.up.prevent="recall(1)" @keydown.down.prevent="recall(-1)" />
      </form>
      <div class="mt-3 flex flex-wrap gap-2">
        <button v-for="sample in def.samples" :key="sample" type="button" class="min-h-9 rounded-lg border border-slate-600 px-3 font-mono text-xs text-slate-200 hover:bg-slate-800 cursor-pointer" @click="enter(sample)">{{ sample }}</button>
      </div>
      <button type="button" :class="[plain, 'mt-3 !bg-transparent !text-slate-100 !border-slate-600 hover:!bg-slate-800']" @click="restart">{{ t('ចាប់ផ្ដើមឡើងវិញ', 'Start over') }}</button>
    </section>
  </div>
</template>
