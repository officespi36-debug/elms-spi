<script setup lang="ts">
import { i18n } from '@/Services/i18n'
import { computed as derive } from 'vue'
const km = derive(() => i18n.locale.value === 'km')
import { ref, watch, onUnmounted } from 'vue'
import { Search, ChevronDown, X } from 'lucide-vue-next'
import type { ContentCourseOption, ContentSortOption } from './types'

const props = defineProps<{
  search: string
  course: string
  sort: ContentSortOption
  courses: ContentCourseOption[]
}>()

const emit = defineEmits<{
  (e: 'update:search', value: string): void
  (e: 'update:course', value: string): void
  (e: 'update:sort', value: ContentSortOption): void
}>()

const localSearch = ref(props.search)
let debounceTimer: ReturnType<typeof setTimeout> | null = null

watch(() => props.search, (val) => {
  if (val !== localSearch.value) {
    localSearch.value = val
  }
})

const onSearchInput = () => {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    emit('update:search', localSearch.value.trim())
  }, 300)
}

const clearSearch = () => {
  localSearch.value = ''
  if (debounceTimer) clearTimeout(debounceTimer)
  emit('update:search', '')
}

onUnmounted(() => {
  if (debounceTimer) clearTimeout(debounceTimer)
})
</script>

<template>
  <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
    <!-- Search Input (300ms debounced) -->
    <div class="md:col-span-6 relative">
      <label for="student-content-search" class="sr-only">{{ km ? 'ស្វែងរកឈ្មោះឯកសារ ឬមេរៀន' : 'Search by title, lesson or subject' }}</label>
      <Search class="w-4 h-4 text-slate-400 dark:text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
      <input
        id="student-content-search"
        v-model="localSearch"
        @input="onSearchInput"
        type="search"
        maxlength="120"
        :placeholder="km ? 'ស្វែងរកឈ្មោះឯកសារ ឬមេរៀន' : 'Search by title, lesson or subject'"
        class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line focus:border-purple-500 dark:focus:border-purple-400 text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20 transition-all"
      />
      <button
        v-if="localSearch"
        type="button"
        @click="clearSearch"
        aria-label="សម្អាតពាក្យស្វែងរក"
        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-student-raised transition-colors cursor-pointer"
      >
        <X class="w-3.5 h-3.5" aria-hidden="true" />
      </button>
    </div>

    <!-- Course Filter Select -->
    <div class="md:col-span-3 relative">
      <label for="student-content-course" class="sr-only">តម្រងតាមវគ្គសិក្សា</label>
      <select
        id="student-content-course"
        :value="course"
        @change="emit('update:course', ($event.target as HTMLSelectElement).value)"
        class="w-full appearance-none pl-3.5 pr-9 py-2.5 rounded-xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:border-purple-300 dark:hover:border-purple-500/50 focus:border-purple-500 text-sm font-medium text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-purple-500/20 transition-all cursor-pointer"
      >
        <option value="" class="bg-white dark:bg-student-panel">{{ km ? 'គ្រប់វគ្គសិក្សា' : 'All courses' }}</option>
        <option
          v-for="c in courses"
          :key="c.id"
          :value="String(c.id)"
          class="bg-white dark:bg-student-panel"
        >
          {{ km ? c.name : c.nameEn || c.name }}
        </option>
      </select>
      <ChevronDown class="w-4 h-4 text-slate-400 dark:text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
    </div>

    <!-- Sort Select -->
    <div class="md:col-span-3 relative">
      <label for="student-content-sort" class="sr-only">តម្រៀបឯកសារ</label>
      <select
        id="student-content-sort"
        :value="sort"
        @change="emit('update:sort', ($event.target as HTMLSelectElement).value as ContentSortOption)"
        class="w-full appearance-none pl-3.5 pr-9 py-2.5 rounded-xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:border-purple-300 dark:hover:border-purple-500/50 focus:border-purple-500 text-sm font-medium text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-purple-500/20 transition-all cursor-pointer"
      >
        <option value="newest" class="bg-white dark:bg-student-panel">{{ km ? 'ថ្មីបំផុត' : 'Newest' }}</option>
        <option value="alpha" class="bg-white dark:bg-student-panel">{{ km ? 'តាមអក្ខរក្រម' : 'Alphabetical' }}</option>
      </select>
      <ChevronDown class="w-4 h-4 text-slate-400 dark:text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
    </div>
  </div>
</template>
