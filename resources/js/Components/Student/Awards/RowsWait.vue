<script setup lang="ts">
import { t } from '@/Components/Student/Lab/work'
// The shape of what is still loading, so nothing jumps when it arrives.
defineProps<{ kind?: 'rows' | 'cards' }>()
</script>

<template>
  <div role="status" data-waiting>
    <span class="sr-only">{{ t('កំពុងផ្ទុក', 'Loading') }}</span>
    <div v-if="kind === 'cards'" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4 xl:grid-cols-5" aria-hidden="true"><div v-for="i in 10" :key="i" class="flex h-[232px] flex-col items-center rounded-[18px] border border-(--d-line) bg-(--d-panel) py-7"><span class="size-20 rounded-full bg-(--d-raised)"></span><span class="mt-6 h-3.5 w-24 rounded-full bg-(--d-raised)"></span><span class="mt-3 h-3 w-32 max-w-[80%] rounded-full bg-(--d-raised)"></span></div></div>
    <div v-else class="space-y-5" aria-hidden="true"><div v-for="i in 3" :key="i" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7"><span class="block h-4 w-56 max-w-[70%] rounded-full bg-(--d-raised)"></span><span class="mt-3 block h-3 w-28 rounded-full bg-(--d-raised)"></span><div class="mt-7 flex justify-between gap-4"><span v-for="n in 5" :key="n" class="size-11 rounded-full bg-(--d-raised)"></span></div><span class="mt-7 block h-3 w-full rounded-full bg-(--d-raised)"></span></div></div>
  </div>
</template>
