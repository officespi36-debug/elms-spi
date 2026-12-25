<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch, watchEffect } from 'vue'
import { i18n } from '@/Services/i18n'
import { field, heading, label, panel, plain, primary, text } from './ui'

const props = defineProps<{ def: unknown; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

interface Step { list: number[]; look: number[]; done: number[]; say: string }
const methods: [string, string][] = [['bubble', 'Bubble sort'], ['selection', 'Selection sort'], ['insertion', 'Insertion sort'], ['binary', 'Binary search']]
const numbers = computed(() => String(props.state.numbers).split(/[,\s]+/).filter(Boolean).map(Number).filter(Number.isFinite).slice(0, 12))

const steps = computed<Step[]>(() => {
  const a = [...numbers.value], out: Step[] = [], done: number[] = []
  const add = (words: string, look: number[] = []) => out.push({ list: [...a], look, done: [...done], say: words })
  const swap = (i: number, j: number) => { [a[i], a[j]] = [a[j], a[i]] }
  if (props.state.method === 'bubble') {
    for (let end = a.length - 1; end > 0; end--) {
      let moved = false
      for (let i = 0; i < end; i++) {
        add(`${a[i]} > ${a[i + 1]}?`, [i, i + 1])
        if (a[i] > a[i + 1]) { swap(i, i + 1); moved = true; add(t('ប្តូរកន្លែង', 'Swap'), [i, i + 1]) }
      }
      done.push(end)
      if (!moved) break
    }
  } else if (props.state.method === 'selection') {
    for (let i = 0; i < a.length - 1; i++) {
      let low = i
      for (let j = i + 1; j < a.length; j++) { add(`${a[j]} < ${a[low]}?`, [low, j]); if (a[j] < a[low]) low = j }
      if (low !== i) swap(i, low)
      done.push(i)
      add(t(`ដាក់ ${a[i]} នៅទីតាំង ${i}`, `Put ${a[i]} at position ${i}`), [i])
    }
  } else if (props.state.method === 'insertion') {
    for (let i = 1; i < a.length; i++) for (let j = i; j > 0; j--) {
      add(`${a[j]} < ${a[j - 1]}?`, [j - 1, j])
      if (a[j] >= a[j - 1]) break
      swap(j - 1, j); add(t('រំកិលទៅឆ្វេង', 'Move left'), [j - 1, j])
    }
  } else {
    a.sort((x, y) => x - y)
    add(t('តម្រៀបលេខជាមុនសិន', 'The numbers must be sorted first'))
    let low = 0, high = a.length - 1
    const target = Number(props.state.target)
    while (low <= high) {
      const middle = (low + high) >> 1
      if (a[middle] === target) { done.push(middle); add(t(`រកឃើញ ${target} នៅទីតាំង ${middle}`, `Found ${target} at position ${middle}`), [middle]); return out }
      add(`${target} ${target < a[middle] ? '<' : '>'} ${a[middle]} → ${target < a[middle] ? t('មើលខាងឆ្វេង', 'look left') : t('មើលខាងស្តាំ', 'look right')}`, [middle])
      if (target < a[middle]) high = middle - 1; else low = middle + 1
    }
    add(t(`មិនមាន ${target} ទេ`, `${target} is not in the list`))
    return out
  }
  done.splice(0, done.length, ...a.keys())
  add(t('តម្រៀបរួចរាល់', 'Sorted'))
  return out
})
const at = ref(0)
const now = computed(() => steps.value[Math.min(at.value, steps.value.length - 1)])
let timer = 0
const playing = ref(false)
const stop = () => { window.clearInterval(timer); playing.value = false }
const play = () => {
  if (at.value >= steps.value.length - 1) at.value = 0
  playing.value = true
  timer = window.setInterval(() => (at.value < steps.value.length - 1 ? at.value++ : stop()), 700)
}
watch(steps, () => { stop(); at.value = 0 })
onBeforeUnmount(stop)
const top = computed(() => Math.max(1, ...numbers.value.map(Math.abs)))
const comparisons = computed(() => steps.value.filter(step => step.say.includes('?') || step.say.includes('→')).length)
watchEffect(() => { report.value = [methods.find(item => item[0] === props.state.method)?.[1], numbers.value.join(', '), `${t('ចំនួនប្រៀបធៀប', 'Comparisons')}: ${comparisons.value}`, '', ...steps.value.map((step, i) => `${i + 1}. [${step.list.join(', ')}] ${step.say}`)].join('\n') })
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] items-start">
    <section :class="[panel, 'space-y-4']">
      <div><label for="method" :class="label">Algorithm</label><select id="method" v-model="state.method" :class="field"><option v-for="[id, name] in methods" :key="id" :value="id">{{ name }}</option></select></div>
      <div><label for="numbers" :class="label">{{ t('លេខ (រហូតដល់ 12)', 'Numbers (up to 12)') }}</label><input id="numbers" v-model="state.numbers" maxlength="120" :class="field" /></div>
      <div v-if="state.method === 'binary'"><label for="target" :class="label">{{ t('លេខត្រូវរក', 'Number to find') }}</label><input id="target" v-model.number="state.target" type="number" :class="field" /></div>
      <p :class="text">{{ t('ចំនួនប្រៀបធៀប', 'Comparisons') }}: {{ comparisons }}</p>
    </section>
    <section v-if="now" :class="panel">
      <p :class="heading" aria-live="polite">{{ Math.min(at, steps.length - 1) + 1 }}/{{ steps.length }} · {{ now.say }}</p>
      <ol class="mt-4 flex h-52 items-end gap-2" :aria-label="now.list.join(', ')">
        <li v-for="(value, i) in now.list" :key="i" class="flex h-full flex-1 flex-col items-center justify-end gap-1 text-xs font-semibold text-slate-800 dark:text-slate-100">
          <span>{{ now.look.includes(i) ? '▼' : now.done.includes(i) ? '✓' : '' }}</span>
          <span class="w-full rounded-t-md" :class="now.look.includes(i) ? 'bg-amber-500' : now.done.includes(i) ? 'bg-emerald-600' : 'bg-blue-600'" :style="{ height: `${8 + Math.abs(value) / top * 70}%` }"></span>
          <span>{{ value }}</span>
        </li>
      </ol>
      <div class="mt-4 flex flex-wrap gap-2">
        <button type="button" :class="plain" :disabled="at === 0" @click="stop(); at--">{{ t('ថយក្រោយ', 'Back') }}</button>
        <button type="button" :class="primary" @click="playing ? stop() : play()">{{ playing ? t('ផ្អាក', 'Pause') : t('ចាក់', 'Play') }}</button>
        <button type="button" :class="plain" :disabled="at >= steps.length - 1" @click="stop(); at++">{{ t('បន្ទាប់', 'Next') }}</button>
      </div>
    </section>
  </div>
</template>
