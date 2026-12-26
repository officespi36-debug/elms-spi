<script setup lang="ts">
import { statusColour, statusGlyph, statusName, STATUSES, type Status } from './attendance'

// Choose one status. `without` leaves out what makes no sense, such as the status the record already has.
const props = defineProps<{ name: string; legend: string; without?: Status; small?: boolean; disabled?: boolean }>()
const model = defineModel<Status | ''>({ required: true })
const options = STATUSES.filter(status => status !== props.without)
</script>

<template>
  <fieldset :disabled="disabled" class="grid min-w-0 gap-2" :class="small ? 'grid-cols-2 sm:flex' : options.length === 3 ? 'grid-cols-1 min-[420px]:grid-cols-3' : 'grid-cols-2'">
    <legend class="sr-only">{{ legend }}</legend>
    <label v-for="status in options" :key="status" class="choice" :class="[model === status && 'is-on', small ? 'h-10 px-3 text-sm' : 'min-h-12 px-3.5 text-[15px]', disabled ? 'is-off' : 'cursor-pointer']" :style="{ '--k': statusColour[status] }">
      <input v-model="model" type="radio" :name="name" :value="status" class="sr-only" />
      <img :src="statusGlyph[status]" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ statusName(status) }}
    </label>
  </fieldset>
</template>

<style scoped>
.choice { display: inline-flex; align-items: center; gap: 9px; white-space: nowrap; border: 1px solid var(--d-line-strong); border-radius: 10px; color: var(--d-ink); transition: background-color .18s, border-color .18s; }
.choice:not(.is-off):hover { border-color: var(--k); }
.choice.is-on { border-color: var(--k); background: color-mix(in srgb, var(--k) 16%, transparent); box-shadow: inset 0 0 0 1px var(--k); }
.choice.is-off:not(.is-on) { opacity: .45; }
.choice:has(:focus-visible) { outline: 2px solid var(--d-accent); outline-offset: 2px; }
</style>
