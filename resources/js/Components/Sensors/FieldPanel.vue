<script setup lang="ts">
import { X } from 'lucide-vue-next'
import { heading, panel } from '@/Components/Student/Lab/Tools/ui'
import { t } from '@/Components/Student/Lab/work'
import { dayName, MEASURES, num, type FieldData } from './sensors'

defineProps<{ data: FieldData }>()
defineEmits<{ remove: [] }>()
</script>

<template>
  <section :class="panel" data-field>
    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 :class="heading" class="truncate">{{ data.name }}</h2><p class="text-[14px] leading-relaxed text-(color:--d-muted)">{{ [data.place, `${dayName(data.from)} – ${dayName(data.to)}`, t(`${data.count} ការវាស់`, `${data.count} readings`)].filter(Boolean).join(' · ') }}</p></div><button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('ដកទិន្នន័យចេញ', 'Remove the readings')" data-field-remove @click="$emit('remove')"><X class="size-[18px]" aria-hidden="true" /></button></div>
    <div class="mt-3 overflow-x-auto" tabindex="0"><table class="w-full border-collapse text-[14px] tabular-nums">
      <thead class="text-(color:--d-muted)"><tr><th scope="col" class="py-2 pr-3 text-left font-normal">{{ t('មធ្យមប្រចាំថ្ងៃ', 'Daily average') }}</th><th v-for="row in MEASURES" :key="row.key" scope="col" class="whitespace-nowrap px-3 py-2 text-right font-normal">{{ t(row.km, row.en) }} ({{ row.unit }})</th></tr></thead>
      <tbody><tr v-for="day in data.days" :key="day.at" class="border-t border-(--d-line)"><th scope="row" class="whitespace-nowrap py-2 pr-3 text-left font-normal">{{ dayName(day.at) }}</th><td v-for="row in MEASURES" :key="row.key" class="px-3 py-2 text-right">{{ num(day[row.key]) }}</td></tr></tbody>
      <tfoot><tr class="border-t border-(--d-line-strong)"><th scope="row" class="whitespace-nowrap py-2 pr-3 text-left font-normal text-(color:--d-muted)">{{ t('ទាបបំផុត – ខ្ពស់បំផុត', 'Lowest – highest') }}</th><td v-for="row in MEASURES" :key="row.key" class="whitespace-nowrap px-3 py-2 text-right">{{ data.ranges[row.key] ? `${num(data.ranges[row.key]!.min)} – ${num(data.ranges[row.key]!.max)}` : '—' }}</td></tr></tfoot>
    </table></div>
  </section>
</template>
