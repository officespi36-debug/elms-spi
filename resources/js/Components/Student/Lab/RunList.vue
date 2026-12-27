<script setup lang="ts">
import { Check, CircleDot, X } from 'lucide-vue-next'
import { labImage, say, spent, t, when, type Run } from './work'

// "named" shows which lab each run belongs to.
defineProps<{ runs: Run[]; named?: Record<string, string>; busy?: number | null }>()
const emit = defineEmits<{ open: [run: Run] }>()
</script>

<template>
  <ul class="divide-y divide-(--d-line)" data-runs>
    <li v-for="run in runs" :key="run.id">
      <button type="button" class="flex w-full min-w-0 cursor-pointer items-center gap-3.5 px-5 py-3 text-left hover:bg-(--d-raised)/50 disabled:opacity-60" :disabled="busy === run.id" :data-run="run.id" @click="emit('open', run)">
        <img v-if="named" :src="labImage(run.tool)" alt="" width="32" height="32" class="size-8 shrink-0" />
        <span v-else class="shrink-0" :class="run.ok === true ? 'text-(color:--d-done)' : run.ok === false ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'"><component :is="run.ok === true ? Check : run.ok === false ? X : CircleDot" class="size-[18px]" aria-hidden="true" /></span>
        <span class="min-w-0 flex-1">
          <span v-if="named" class="block truncate text-[15px] leading-relaxed">{{ named[run.tool] ?? run.tool }}</span>
          <span class="block truncate leading-relaxed" :class="named ? 'text-[13px] text-(color:--d-muted)' : 'text-sm'">{{ run.summary.map(row => `${say(row)} ${row.v}`).join(' · ') || say(run.exercise) || t('បានដំណើរការ', 'Ran') }}</span>
          <span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ when(run.at) }}<template v-if="run.ms"> · {{ spent(run.ms) }}</template><template v-if="named && run.exercise"> · {{ say(run.exercise) }}</template></span>
        </span>
        <span v-if="named" class="hidden shrink-0 items-center gap-1.5 text-sm sm:inline-flex" :class="run.ok === true ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'"><Check v-if="run.ok === true" class="size-4" aria-hidden="true" />{{ run.ok === true ? t('ត្រឹមត្រូវ', 'Correct') : run.ok === false ? t('មិនទាន់ត្រូវ', 'Not yet') : t('បានដំណើរការ', 'Ran') }}</span>
        <span v-else class="sr-only">{{ run.ok === true ? t('ត្រឹមត្រូវ', 'Correct') : run.ok === false ? t('មិនទាន់ត្រូវ', 'Not yet') : '' }}</span>
      </button>
    </li>
  </ul>
</template>
