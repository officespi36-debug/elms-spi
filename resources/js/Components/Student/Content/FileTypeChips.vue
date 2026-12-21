<script setup lang="ts">
import { Bookmark } from 'lucide-vue-next'
import type { ContentTypeFilter } from './types'
import { toKhmerNumber } from './types'

const props = defineProps<{
  modelValue: ContentTypeFilter
  counts: Record<ContentTypeFilter, number>
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: ContentTypeFilter): void
}>()

const chips: Array<{ key: ContentTypeFilter; label: string }> = [
  { key: 'all', label: 'ទាំងអស់' },
  { key: 'pdf', label: 'PDF' },
  { key: 'word', label: 'Word' },
  { key: 'powerpoint', label: 'PowerPoint' },
  { key: 'video', label: 'វីដេអូ' },
  { key: 'link', label: 'តំណភ្ជាប់' },
  { key: 'bookmarked', label: 'បានរក្សាទុក' },
]
</script>

<template>
  <div
    role="tablist"
    aria-label="តម្រងតាមប្រភេទឯកសារ"
    class="flex flex-wrap items-center gap-2"
  >
    <button
      v-for="chip in chips"
      :key="chip.key"
      type="button"
      role="tab"
      :aria-selected="modelValue === chip.key"
      @click="emit('update:modelValue', chip.key)"
      :class="[
        modelValue === chip.key
          ? 'bg-gradient-to-r from-[#7045F5] to-[#7c3aed] text-white border-transparent shadow-[0_4px_14px_rgba(112,69,245,0.3)]'
          : 'bg-white dark:bg-student-panel text-slate-700 dark:text-slate-300 border-slate-200 dark:border-student-line hover:border-purple-300 dark:hover:border-purple-500/50 hover:text-purple-700 dark:hover:text-purple-300',
        'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-xs font-bold transition-all active:scale-95 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500'
      ]"
    >
      <Bookmark v-if="chip.key === 'bookmarked'" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
      <span>{{ chip.label }}</span>
      <span
        v-if="(counts[chip.key] ?? 0) > 0 || chip.key === 'all'"
        class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold tabular-nums"
        :class="modelValue === chip.key
          ? 'bg-white/20 text-white'
          : 'bg-slate-100 dark:bg-student-raised text-slate-500 dark:text-slate-400'"
      >
        {{ toKhmerNumber(counts[chip.key] ?? 0) }}
      </span>
    </button>
  </div>
</template>
