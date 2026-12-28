<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { Download, Table2 } from 'lucide-vue-next'
import { bad, panel, plain } from '@/Components/Student/Lab/Tools/ui'
import { t } from '@/Components/Student/Lab/work'
import { request } from '@/lab/api'
import SensorChart from './SensorChart.vue'
import { clock, dayName, MEASURES, num, PERIODS, type Device, type Point } from './sensors'

const props = defineProps<{ device: Device; base: string }>()
const days = ref(1)
const slot = ref(600)
const drawn = ref(1) // the period of the points on the page
const points = ref<Point[] | null>(null)
const problem = ref('')
const busy = ref(false)
const table = ref(false)
const at = ref<number | null>(null)

let asked = 0
const load = async () => {
  const mine = ++asked
  busy.value = true
  try {
    const answer = await request<{ slot: number; points: Point[] }>(`${props.base}/${props.device.id}/readings?days=${days.value}`)
    if (mine !== asked) return
    points.value = answer.points
    slot.value = answer.slot
    drawn.value = days.value
    problem.value = ''
  } catch (error) { if (mine === asked) problem.value = (error as Error).message } finally { if (mine === asked) busy.value = false }
}
watch(() => props.device.id, () => { points.value = null; at.value = null })
// A new reading, another period or another device.
watch(() => [props.device.id, days.value, props.device.at, props.device.soil_set], load, { immediate: true })
onBeforeUnmount(() => { asked++ })
</script>

<template>
  <section :class="panel" data-history>
    <div class="flex flex-wrap items-center gap-2.5">
      <div role="group" :aria-label="t('រយៈពេល', 'Period')" class="flex rounded-xl border border-(--d-line-strong) p-1 max-sm:w-full"><button v-for="row in PERIODS" :key="row.days" type="button" :aria-pressed="days === row.days" :data-days="row.days" class="h-9 cursor-pointer whitespace-nowrap rounded-lg px-4 text-[14px] max-sm:flex-1" :class="days === row.days ? 'bg-(--d-raised) text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="days = row.days">{{ t(row.km, row.en) }}</button></div>
      <button type="button" :class="plain" class="max-sm:flex-1" :aria-pressed="table" data-table @click="table = !table"><Table2 class="size-4" aria-hidden="true" />{{ table ? t('ក្រាហ្វ', 'Charts') : t('តារាង', 'Table') }}</button>
      <a :href="`${base}/${device.id}/export`" :class="plain" class="max-sm:flex-1" data-csv><Download class="size-4" aria-hidden="true" />CSV</a>
      <slot :points="points" />
    </div>
    <p v-if="problem" role="alert" :class="['mt-4 text-sm leading-relaxed', bad]">{{ problem }}</p>
    <div class="mt-5 min-h-[300px] transition-opacity" :class="busy && points && drawn !== days && 'opacity-50'" :aria-busy="busy">
      <template v-if="points">
        <p v-if="!points.length" class="grid min-h-[300px] place-items-center text-center text-[15px] leading-relaxed text-(color:--d-muted)" data-no-points>{{ t('មិនមានទិន្នន័យក្នុងរយៈពេលនេះ', 'No readings in this period') }}</p>
        <div v-else-if="table" class="max-h-[540px] overflow-auto" tabindex="0">
          <table class="w-full border-collapse text-[14px] tabular-nums"><thead class="sticky top-0 bg-(--d-panel) text-(color:--d-muted)"><tr><th scope="col" class="py-2 pr-3 text-left font-normal">{{ t('ពេលវេលា', 'Time') }}</th><th v-for="row in MEASURES" :key="row.key" scope="col" class="px-3 py-2 text-right font-normal">{{ t(row.km, row.en) }} ({{ row.unit }})</th></tr></thead>
            <tbody><tr v-for="row in [...points].reverse()" :key="row.at" class="border-t border-(--d-line)"><th scope="row" class="whitespace-nowrap py-2 pr-3 text-left font-normal">{{ dayName(row.at) }} {{ clock(row.at) }}</th><td v-for="column in MEASURES" :key="column.key" class="px-3 py-2 text-right">{{ num(row[column.key]) }}</td></tr></tbody></table>
        </div>
        <div v-else class="space-y-6"><SensorChart v-for="row in MEASURES" :key="row.key" v-model:at="at" :measure="row.key" :name="t(row.km, row.en)" :unit="row.unit" :points="points" :days="drawn" :slot="slot" :minutes="device.minutes" :low="device.low" /></div>
      </template>
    </div>
  </section>
</template>
