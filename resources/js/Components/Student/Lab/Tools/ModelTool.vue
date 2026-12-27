<script setup lang="ts">
import { computed, watchEffect } from 'vue'
import { i18n } from '@/Services/i18n'
import { cleanInputs, say, type ModelTool, type Result } from '@/lab/tools/types'
import ResultView from './ResultView.vue'
import { field, heading, label, panel, plain, text } from './ui'

const props = defineProps<{ def: ModelTool; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

const inputs = props.def.inputs
const clean = (values: any) => cleanInputs(props.def, values)
// The result belongs to the last run; changed numbers wait for the next one.
const now = computed(() => (props.state.ran ? props.def.run(clean(props.state.ran)) : null))
const stale = computed(() => !!props.state.ran && JSON.stringify(props.state.ran) !== JSON.stringify(props.state.v))
const before = computed<Result | null>(() => (props.state.kept ? props.def.run(clean(props.state.kept)) : null))
const both = computed<Result | null>(() => {
  const a = before.value, b = now.value
  if (!a || !b) return b
  return {
    rows: b.rows.map((row, i) => ({ ...row, v: `A: ${a.rows[i]?.v ?? '—'}  →  B: ${row.v}` })),
    chart: b.chart && a.chart && { ...b.chart, lines: [{ l: `A · ${say(a.chart.lines[0].l)}`, y: a.chart.lines[0].y }, { l: `B · ${say(b.chart.lines[0].l)}`, y: b.chart.lines[0].y }] },
    note: b.note,
  }
})
const shown = (values: any) => inputs.map(input => `${say(input.l)}: ${input.options ? say(input.options.find(option => option[0] === values[input.id])?.[1]) : clean(values)[input.id]}${input.unit ? ` ${input.unit}` : ''}`)
watchEffect(() => {
  report.value = [...(props.state.kept ? ['A', ...shown(props.state.kept), '', 'B'] : []), ...shown(props.state.ran ?? props.state.v), '', ...(both.value ? [...both.value.rows.map(row => `${say(row.l)}: ${row.v}`), '', say(both.value.note)] : [])].join('\n').trim()
})
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] items-start">
    <section :class="panel">
      <h2 :class="heading">{{ t('បញ្ចូល', 'Input') }}</h2>
      <div class="mt-3 space-y-4">
        <div v-for="input in inputs" :key="input.id">
          <label :for="`in-${input.id}`" :class="label">{{ say(input.l) }}<span v-if="input.unit" class="font-normal text-(color:--d-muted)"> ({{ input.unit }})</span></label>
          <select v-if="input.options" :id="`in-${input.id}`" v-model="state.v[input.id]" :class="field">
            <option v-for="[value, name] in input.options" :key="value" :value="value">{{ say(name) }}</option>
          </select>
          <div v-else class="flex items-center gap-3">
            <input v-if="input.max !== undefined" v-model.number="state.v[input.id]" type="range" :min="input.min ?? 0" :max="input.max" :step="input.step ?? 1" :aria-label="say(input.l)" class="flex-1 min-w-0 accent-(--d-accent)" />
            <input :id="`in-${input.id}`" v-model.number="state.v[input.id]" type="number" :min="input.min" :max="input.max" :step="input.step ?? 1" :class="[field, input.max !== undefined ? '!w-24' : '']" />
          </div>
        </div>
      </div>
      <div class="mt-5 flex flex-wrap gap-2">
        <button type="button" :class="plain" :disabled="!state.ran" @click="state.kept = { ...state.ran }">{{ state.kept ? t('ប្តូរ A ដោយលទ្ធផលនេះ', 'Use this run as A') : t('រក្សាជា A ដើម្បីប្រៀបធៀប', 'Keep as A to compare') }}</button>
        <button v-if="state.kept" type="button" :class="plain" @click="state.kept = null">{{ t('ឈប់ប្រៀបធៀប', 'Stop comparing') }}</button>
      </div>
    </section>
    <section :class="panel" aria-live="polite">
      <h2 :class="heading">{{ t('លទ្ធផល', 'Output') }}</h2>
      <p v-if="stale" :class="['mt-1', text]" data-stale>{{ t('អ្នកបានប្តូរតម្លៃ។ ចុច «ដំណើរការ» ដើម្បីមើលលទ្ធផលថ្មី។', 'The input has changed. Press Run for the new output.') }}</p>
      <ResultView v-if="both" class="mt-2" :class="stale && 'opacity-50'" :result="both" />
      <p v-else :class="['py-14 text-center', text]" data-not-run>{{ t('ចុច «ដំណើរការ» ដើម្បីមើលលទ្ធផល។', 'Press Run to see the output.') }}</p>
      <p class="mt-4 border-t border-(--d-line) pt-3" :class="text">{{ say(def.about) }}</p>
    </section>
  </div>
</template>
