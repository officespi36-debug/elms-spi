<script setup lang="ts">
defineProps<{ caption: string; code?: boolean; columns: string[]; rows: unknown[][] }>()
const show = (value: unknown) => (value === null ? 'NULL' : String(value))
</script>

<template>
  <div class="max-w-full overflow-x-auto rounded-xl border border-(--d-line)">
    <table class="grid-table">
      <caption class="border-b border-(--d-line) px-3 py-2 text-left text-[13px]" :class="code ? 'font-mono text-(color:--d-ink)' : 'text-(color:--d-muted)'">{{ caption }}</caption>
      <thead><tr><th v-for="(name, i) in columns" :key="i" scope="col">{{ name }}</th></tr></thead>
      <tbody><tr v-for="(row, i) in rows" :key="i"><td v-for="(value, j) in row" :key="j">{{ show(value) }}</td></tr></tbody>
    </table>
  </div>
</template>

<style scoped>
.grid-table { min-width: 100%; border-collapse: collapse; font-size: 14px; }
.grid-table th { padding: 8px 14px; text-align: left; font-weight: 500; color: var(--d-muted); white-space: nowrap; }
.grid-table td { padding: 6px 14px; border-top: 1px solid var(--d-line); white-space: nowrap; font-variant-numeric: tabular-nums; }
</style>
