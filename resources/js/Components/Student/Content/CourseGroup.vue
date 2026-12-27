<script setup lang="ts">
import { i18n } from '@/Services/i18n'
import { computed as derive } from 'vue'
const km = derive(() => i18n.locale.value === 'km')
import { ref } from 'vue'
import { ChevronDown } from 'lucide-vue-next'
import type { ContentDocumentItem } from './types'
import { toKhmerNumber } from './types'
import DocumentRow from './DocumentRow.vue'

const props = withDefaults(defineProps<{
  courseId: number
  courseName: string
  items: ContentDocumentItem[]
  defaultOpen?: boolean
  bookmarkPendingIds: Record<string, boolean>
}>(), {
  defaultOpen: true,
})

const emit = defineEmits<{
  (e: 'preview', item: ContentDocumentItem): void
  (e: 'download', item: ContentDocumentItem): void
  (e: 'open-link', item: ContentDocumentItem): void
  (e: 'toggle-bookmark', item: ContentDocumentItem): void
}>()

const isOpen = ref(props.defaultOpen)
const panelId = `course-group-panel-${props.courseId}`
</script>

<template>
  <section class="space-y-2.5">
    <!-- Accordion Trigger -->
    <button
      type="button"
      :aria-expanded="isOpen"
      :aria-controls="panelId"
      @click="isOpen = !isOpen"
      class="w-full flex items-center justify-between gap-3 px-2 py-2 rounded-xl hover:bg-purple-50/70 dark:hover:bg-[#1e1f20] text-left transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 group"
    >
      <div class="flex items-center gap-2 min-w-0">
        <ChevronDown
          class="w-4 h-4 text-slate-500 dark:text-slate-400 group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-transform duration-200 shrink-0"
          :class="isOpen ? 'rotate-0' : '-rotate-90'"
          aria-hidden="true"
        />
        <h2 class="text-sm sm:text-[15px] font-extrabold text-slate-900 dark:text-white truncate">
          {{ courseName }}
        </h2>
        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 whitespace-nowrap shrink-0">
          · {{ km ? toKhmerNumber(items.length) + ' ឯកសារ' : items.length + ' resources' }}
        </span>
      </div>
    </button>

    <!-- Accordion Content -->
    <div
      v-show="isOpen"
      :id="panelId"
      class="space-y-2.5"
    >
      <DocumentRow
        v-for="item in items"
        :key="item.id"
        :item="item"
        :bookmark-pending="Boolean(bookmarkPendingIds[item.id])"
        @preview="emit('preview', $event)"
        @download="emit('download', $event)"
        @open-link="emit('open-link', $event)"
        @toggle-bookmark="emit('toggle-bookmark', $event)"
      />
    </div>
  </section>
</template>
