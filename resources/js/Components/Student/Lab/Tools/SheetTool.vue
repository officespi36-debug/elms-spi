<script setup lang="ts">
import { computed, watchEffect } from 'vue'
import { Plus, Trash2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { say, type SheetTool } from '@/lab/tools/types'
import ResultView from './ResultView.vue'
import { field, heading, label, panel, plain, text } from './ui'

const props = defineProps<{ def: SheetTool; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

const result = computed(() => props.def.total?.(props.state))
const add = (id: string, cols: { id: string; type?: string; options?: any[] }[]) =>
  props.state.t[id].push(Object.fromEntries(cols.map(col => [col.id, col.options ? col.options[0][0] : col.type === 'number' ? 0 : ''])))
const shown = (col: { options?: [string, any][] }, value: any) => (col.options ? say(col.options.find(option => option[0] === value)?.[1]) : value === '' ? '—' : value)

watchEffect(() => {
  report.value = [
    ...(props.def.fields ?? []).map(item => `${say(item.l)}: ${shown(item, props.state.f[item.id])}`),
    ...(props.def.tables ?? []).flatMap(table => ['', say(table.l), ...props.state.t[table.id].map((row: any, i: number) => `${i + 1}. ${table.cols.map(col => `${say(col.l)}: ${shown(col, row[col.id])}`).join(' · ')}`)]),
    ...(result.value ? ['', ...result.value.rows.map(row => `${say(row.l)}: ${row.v}`)] : []),
    ...(props.def.checks ? ['', ...props.def.checks.map((check, i) => `[${props.state.done[i] ? 'x' : ' '}] ${say(check)}`)] : []),
  ].join('\n').trim()
})
</script>

<template>
  <div class="space-y-4">
    <section v-if="def.brief" :class="panel"><p class="whitespace-pre-line text-base leading-relaxed text-slate-800 dark:text-slate-100">{{ say(def.brief) }}</p></section>
    <section v-if="def.fields" :class="[panel, 'grid gap-4 sm:grid-cols-2']">
      <div v-for="item in def.fields" :key="item.id" :class="item.type === 'area' ? 'sm:col-span-2' : ''">
        <label :for="`f-${item.id}`" :class="label">{{ say(item.l) }}</label>
        <textarea v-if="item.type === 'area'" :id="`f-${item.id}`" v-model="state.f[item.id]" rows="4" maxlength="6000" :class="field"></textarea>
        <select v-else-if="item.options" :id="`f-${item.id}`" v-model="state.f[item.id]" :class="field"><option v-for="[value, name] in item.options" :key="value" :value="value">{{ say(name) }}</option></select>
        <input v-else :id="`f-${item.id}`" v-model="state.f[item.id]" :type="item.type ?? 'text'" :min="item.min" step="any" maxlength="300" :class="[field, item.type === 'color' ? 'h-11 !p-1' : '']" />
      </div>
    </section>
    <section v-for="table in def.tables" :key="table.id" :class="panel">
      <h2 :class="heading">{{ say(table.l) }}</h2>
      <div class="relative mt-3 overflow-x-auto">
        <table class="w-full text-left">
          <thead><tr><th v-for="col in table.cols" :key="col.id" scope="col" class="pb-2 pr-2 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ say(col.l) }}</th><th class="w-10"><span class="sr-only">{{ t('លុប', 'Remove') }}</span></th></tr></thead>
          <tbody>
            <tr v-for="(row, i) in state.t[table.id]" :key="i">
              <td v-for="col in table.cols" :key="col.id" class="pb-2 pr-2" :class="col.type === 'number' ? 'min-w-24' : 'min-w-36'">
                <select v-if="col.options" v-model="row[col.id]" :aria-label="`${say(col.l)} ${Number(i) + 1}`" :class="field"><option v-for="[value, name] in col.options" :key="value" :value="value">{{ say(name) }}</option></select>
                <input v-else v-model="row[col.id]" :type="col.type ?? 'text'" :min="col.min ?? (col.type === 'number' ? 0 : undefined)" step="any" maxlength="300" :aria-label="`${say(col.l)} ${Number(i) + 1}`" :class="field" />
              </td>
              <td class="pb-2"><button type="button" class="grid place-items-center w-10 h-10 rounded-lg text-slate-500 hover:text-rose-700 dark:text-slate-400 dark:hover:text-rose-400 cursor-pointer" :aria-label="`${t('លុបជួរ', 'Remove row')} ${Number(i) + 1}`" @click="state.t[table.id].splice(i, 1)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button></td>
            </tr>
          </tbody>
        </table>
      </div>
      <button type="button" :class="[plain, 'mt-1']" :disabled="state.t[table.id].length >= 60" @click="add(table.id, table.cols)"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('បន្ថែមជួរ', 'Add a row') }}</button>
    </section>
    <section v-if="result" :class="panel" aria-live="polite">
      <h2 :class="heading">{{ t('លទ្ធផល', 'Result') }}</h2>
      <ResultView class="mt-2" :result="result" />
    </section>
    <section v-if="def.checks" :class="panel">
      <h2 :class="heading">{{ t('ពិនិត្យមុនបញ្ចប់', 'Check before you finish') }}</h2>
      <label v-for="(check, i) in def.checks" :key="i" class="mt-3 flex items-start gap-3 cursor-pointer"><input v-model="state.done[i]" type="checkbox" class="mt-1 w-4 h-4 accent-blue-600" /><span :class="text">{{ say(check) }}</span></label>
    </section>
  </div>
</template>
