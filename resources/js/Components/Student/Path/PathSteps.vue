<script setup lang="ts">
import { computed } from 'vue'
import { Check } from 'lucide-vue-next'
import { glyph, t } from '@/Components/Student/Lab/work'
import { stepsOf, type CoursePath } from './path'

// The whole way at a glance: side by side where there is room, else one under the other.
const props = defineProps<{ path: CoursePath }>()
const steps = computed(() => stepsOf(props.path))
const at = computed(() => (props.path.enrolled ? steps.value.findIndex(step => !step.done) : -1))
</script>

<template>
  <div class="@container"><ol class="flex flex-col @lg:flex-row" data-path-steps>
    <li v-for="(step, i) in steps" :key="step.key" class="relative flex min-w-0 flex-1 items-center gap-3.5 pb-4 last:pb-0 @lg:block @lg:pb-0 @lg:text-center" :aria-current="i === at ? 'step' : undefined" :data-step="step.key">
      <template v-if="i < steps.length - 1">
        <span class="absolute bottom-0 left-[21px] top-11 w-0.5 @lg:hidden" :class="step.done ? 'bg-(--d-done)' : 'bg-(--d-line-strong)/70'" aria-hidden="true"></span>
        <span class="absolute left-1/2 top-[25px] hidden h-0.5 w-full @lg:block" :class="step.done ? 'bg-(--d-done)' : 'bg-(--d-line-strong)/70'" aria-hidden="true"></span>
      </template>
      <span class="relative z-[1] grid size-11 shrink-0 place-items-center rounded-full border-2 bg-(--d-panel) @lg:mx-auto @lg:size-[52px]" :class="step.done ? 'border-(--d-done)' : i === at ? 'border-(--d-accent)' : 'border-(--d-line-strong)'">
        <img :src="glyph(step.image)" alt="" width="28" height="28" class="size-6 @lg:size-7" />
        <span v-if="step.done" class="absolute -bottom-1 -right-1 grid size-5 place-items-center rounded-full bg-(--d-done) text-white ring-2 ring-(--d-panel) dark:text-black"><Check class="size-3" :stroke-width="3.2" aria-hidden="true" /></span>
      </span>
      <span class="min-w-0 @lg:mt-2.5 @lg:block @lg:px-1">
        <span class="block text-[15px] leading-[1.6] text-(color:--d-ink)" :class="i === at && 'font-medium'">{{ step.name }}</span>
        <span class="block text-sm leading-[1.6] tabular-nums" :class="step.done ? 'text-(color:--d-done)' : i === at ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ step.note }}<span v-if="step.done" class="sr-only"> {{ t('រួចរាល់', 'done') }}</span></span>
      </span>
    </li>
  </ol></div>
</template>
