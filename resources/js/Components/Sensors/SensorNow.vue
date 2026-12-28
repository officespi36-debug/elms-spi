<script setup lang="ts">
import { computed } from 'vue'
import { glyph, t } from '@/Components/Student/Lab/work'
import { MEASURES, num, type Device } from './sensors'

const props = defineProps<{ device: Device }>()
const dry = computed(() => props.device.low !== null && props.device.soil !== null && props.device.soil < props.device.low)
</script>

<template>
  <dl class="grid grid-cols-3 gap-x-3 sm:gap-x-8" data-now>
    <div v-for="row in MEASURES" :key="row.key" class="min-w-0" :data-value="row.key">
      <dt class="flex min-w-0 items-center gap-2 text-[13px] leading-relaxed text-(color:--d-muted) sm:text-[15px]"><img :src="glyph(row.glyph)" alt="" width="24" height="24" class="size-6 shrink-0 max-sm:hidden" /><span class="truncate">{{ t(row.km, row.en) }}</span></dt>
      <dd class="mt-1 whitespace-nowrap text-[26px] font-light leading-snug tabular-nums sm:text-[38px]">{{ num(device[row.key]) }}<span v-if="device[row.key] !== null" class="ml-1 text-[14px] text-(color:--d-muted) sm:text-[18px]">{{ row.unit }}</span></dd>
      <p v-if="row.key === 'soil' && dry" class="text-[14px] leading-relaxed text-[#b04708] dark:text-[#ffa26b]" data-dry>{{ t('ដីស្ងួត ត្រូវស្រោចទឹក', 'Dry: needs water') }}</p>
      <p v-else-if="row.key === 'soil' && !device.soil_set" class="text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('មិនទាន់កំណត់', 'Not set up') }}</p>
    </div>
  </dl>
</template>
