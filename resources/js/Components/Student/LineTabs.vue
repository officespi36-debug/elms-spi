<script setup lang="ts" generic="K extends string">
import { onMounted, ref } from 'vue'

// Tabs on one line, as in My courses. The arrow keys move between them; the panel carries the id `panel`.
const props = defineProps<{ tabs: { key: K; label: string; count: number; alert?: boolean }[]; active: K; label: string; panel: string }>()
const emit = defineEmits<{ choose: [K] }>()
const bar = ref<HTMLElement | null>(null)
const step = (by: number) => {
  const next = props.tabs[(props.tabs.findIndex(row => row.key === props.active) + by + props.tabs.length) % props.tabs.length]
  emit('choose', next.key)
  bar.value?.querySelector<HTMLElement>(`[data-tab="${next.key}"]`)?.focus()
}
// On a narrow phone the open tab may start outside the screen.
onMounted(() => {
  const tab = bar.value?.querySelector<HTMLElement>('[aria-selected=true]')
  if (tab && bar.value) bar.value.scrollLeft = tab.offsetLeft - (bar.value.clientWidth - tab.offsetWidth) / 2
})
</script>

<template>
  <div ref="bar" class="no-scrollbar relative -mx-3 overflow-x-auto px-3 sm:mx-0 sm:px-0">
    <div role="tablist" :aria-label="label" class="flex min-w-max border-b border-(color:--d-line)" @keydown.right.prevent="step(1)" @keydown.left.prevent="step(-1)">
      <button
        v-for="row in tabs" :id="`tab-${row.key}`" :key="row.key" type="button" role="tab" :data-tab="row.key" :aria-selected="row.key === active" :aria-controls="panel" :tabindex="row.key === active ? 0 : -1"
        class="nav-motion -mb-px flex h-12 cursor-pointer items-center gap-2 whitespace-nowrap border-b-[3px] px-3.5 text-[15px] font-medium transition-colors sm:px-5"
        :class="row.key === active ? 'border-(color:--d-accent) text-(color:--d-accent)' : 'border-transparent text-(color:--d-ink) hover:border-(color:--d-line-strong)'" @click="emit('choose', row.key)"
      >{{ row.label }}<span class="text-sm font-normal tabular-nums" :class="row.alert ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ row.count }}</span></button>
    </div>
  </div>
</template>
