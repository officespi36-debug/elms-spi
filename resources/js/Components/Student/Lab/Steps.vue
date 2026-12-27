<script setup lang="ts">
// Numbered steps in a row. Finished steps carry a tick, the first open one stands out.
import { computed } from 'vue'
import { Check } from 'lucide-vue-next'
import { t } from './work'

const props = defineProps<{ steps: { name: string; done: boolean }[] }>()
const now = computed(() => props.steps.findIndex(step => !step.done))
</script>

<template>
  <div>
  <ol class="flex items-center" :aria-label="t('ជំហាន', 'Steps')" data-steps>
    <li v-for="(step, i) in steps" :key="i" class="flex min-w-0 items-center" :class="i ? 'flex-1' : ''" :aria-current="i === now ? 'step' : undefined" :data-done="step.done || undefined">
      <span v-if="i" class="mx-2 h-px min-w-2 flex-1 sm:mx-3" :class="step.done ? 'bg-(--d-done)' : 'bg-(--d-line-strong)'" aria-hidden="true" />
      <span class="grid size-7 shrink-0 place-items-center rounded-full border text-[13px] tabular-nums" :class="step.done ? 'border-(--d-done) bg-(--d-done) text-(color:--d-panel)' : i === now ? 'border-(--d-accent) text-(color:--d-accent)' : 'border-(--d-line-strong) text-(color:--d-muted)'"><Check v-if="step.done" class="size-4" aria-hidden="true" /><template v-else>{{ i + 1 }}</template></span>
      <span class="ml-2 whitespace-nowrap text-sm" :class="['max-md:sr-only', i !== now && 'text-(color:--d-muted)']">{{ step.name }}<span v-if="step.done" class="sr-only">{{ t('រួច', 'done') }}</span></span>
    </li>
  </ol>
  <p v-if="now >= 0" class="mt-2.5 text-sm leading-relaxed md:hidden">{{ now + 1 }}. {{ steps[now].name }}</p>
  </div>
</template>
