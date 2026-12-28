<script setup lang="ts">
import { computed } from 'vue'
import { Check } from 'lucide-vue-next'
import { t } from '@/Components/Student/Lab/work'

// The five steps to a certificate; `at` is the one that is open now.
const props = defineProps<{ at: number }>()
const steps = computed(() => [
  t('បំពេញលក្ខខណ្ឌ', 'Meet the requirements'), t('គ្រូស្នើ', 'Teacher nominates'), t('រដ្ឋបាលអនុម័ត', 'School approves'), t('ចេញវិញ្ញាបនបត្រ', 'Certificate issued'), t('ទាញយក', 'Download'),
])
const done = (i: number) => i < props.at || props.at === 4
</script>

<template>
  <ol class="flex min-w-0" data-steps>
    <li v-for="(name, i) in steps" :key="i" class="relative min-w-0 flex-1 text-center" :aria-current="i === at ? 'step' : undefined">
      <span v-if="i" class="absolute right-1/2 top-[13px] h-0.5 w-full" :class="done(i - 1) ? 'bg-(--d-done)' : 'bg-(--d-line)'" aria-hidden="true"></span>
      <span class="relative z-[1] mx-auto grid size-7 place-items-center rounded-full border text-[13px] tabular-nums" :class="done(i) ? 'border-(--d-done) bg-(--d-done) text-white dark:text-black' : i === at ? 'border-(--d-accent) bg-(--d-panel) text-(color:--d-accent)' : 'border-(--d-line-strong) bg-(--d-panel) text-(color:--d-muted)'"><Check v-if="done(i)" class="size-4" :stroke-width="2.6" aria-hidden="true" /><template v-else>{{ i + 1 }}</template></span>
      <span class="mt-2 block px-1 text-[12px] leading-[1.6] sm:text-[13px]" :class="i === at || done(i) ? 'text-(color:--d-ink)' : 'text-(color:--d-muted)'">{{ name }}<span v-if="done(i)" class="sr-only"> {{ t('រួចរាល់', 'done') }}</span></span>
    </li>
  </ol>
</template>
