<script setup lang="ts">
import { computed } from 'vue'
import { Check } from 'lucide-vue-next'
import { glyph, t } from '@/Components/Student/Lab/work'

// The five steps to a certificate; `at` is the one that is open now.
const props = defineProps<{ at: number }>()
const steps = computed(() => [
  { image: 'target', name: t('បំពេញ', 'Complete') }, { image: 'people', name: t('គ្រូស្នើ', 'Teacher') },
  { image: 'shield', name: t('អនុម័ត', 'Approval') }, { image: 'certificate', name: t('បានចេញ', 'Issued') }, { image: 'download', name: t('ទាញយក', 'Download') },
])
const done = (i: number) => i < props.at || props.at === 4
</script>

<template>
  <ol class="flex min-w-0" data-steps>
    <li v-for="(step, i) in steps" :key="i" class="relative min-w-0 flex-1 text-center" :aria-current="i === at ? 'step' : undefined">
      <span v-if="i" class="absolute right-1/2 top-[21px] h-0.5 w-full sm:top-[25px]" :class="done(i - 1) ? 'bg-(--d-done)' : 'bg-(--d-line)'" aria-hidden="true"></span>
      <span class="relative z-[1] mx-auto grid size-11 place-items-center rounded-full border-2 bg-(--d-panel) sm:size-[52px]" :class="done(i) ? 'border-(--d-done)' : i === at ? 'border-(--d-accent)' : 'border-(--d-line)'">
        <img :src="glyph(step.image)" alt="" width="28" height="28" class="size-6 sm:size-7" :class="!done(i) && i !== at && 'opacity-35 grayscale'" />
        <span v-if="done(i)" class="absolute -bottom-1 -right-1 grid size-5 place-items-center rounded-full bg-(--d-done) text-white ring-2 ring-(--d-panel) dark:text-black"><Check class="size-3" :stroke-width="3.2" aria-hidden="true" /></span>
      </span>
      <span class="mt-2.5 block px-0.5 text-[12px] leading-[1.6] sm:text-[13px]" :class="i === at || done(i) ? 'text-(color:--d-ink)' : 'text-(color:--d-muted)'">{{ step.name }}<span v-if="done(i)" class="sr-only"> {{ t('រួចរាល់', 'done') }}</span></span>
    </li>
  </ol>
</template>
