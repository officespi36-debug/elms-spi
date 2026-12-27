<script setup lang="ts">
import { i18n } from '@/Services/i18n'
import { computed as derive } from 'vue'
const km = derive(() => i18n.locale.value === 'km')
import { computed } from 'vue'
import {
  FileText,
  Presentation,
  Video,
  Link2,
  Eye,
  Download,
  ExternalLink,
  Bookmark,
} from 'lucide-vue-next'
import type { ContentDocumentItem } from './types'

const props = defineProps<{
  item: ContentDocumentItem
  bookmarkPending?: boolean
}>()

const emit = defineEmits<{
  (e: 'preview', item: ContentDocumentItem): void
  (e: 'download', item: ContentDocumentItem): void
  (e: 'open-link', item: ContentDocumentItem): void
  (e: 'toggle-bookmark', item: ContentDocumentItem): void
}>()

const iconMeta = computed(() => {
  switch (props.item.type) {
    case 'pdf':
      return {
        component: FileText,
        boxClass: 'bg-rose-50 dark:bg-rose-950/60 border-rose-200/80 dark:border-rose-800/60 text-rose-600 dark:text-rose-400',
        tag: 'PDF',
      }
    case 'word':
      return {
        component: FileText,
        boxClass: 'bg-sky-50 dark:bg-sky-950/60 border-sky-200/80 dark:border-sky-800/60 text-sky-600 dark:text-sky-400',
        tag: 'DOC',
      }
    case 'powerpoint':
      return {
        component: Presentation,
        boxClass: 'bg-amber-50 dark:bg-amber-950/60 border-amber-200/80 dark:border-amber-800/60 text-amber-600 dark:text-amber-400',
        tag: 'PPT',
      }
    case 'video':
      return {
        component: Video,
        boxClass: 'bg-blue-50 dark:bg-blue-950/60 border-blue-200/80 dark:border-blue-800/60 text-blue-600 dark:text-blue-400',
        tag: 'VID',
      }
    default:
      return {
        component: Link2,
        boxClass: 'bg-emerald-50 dark:bg-emerald-950/60 border-emerald-200/80 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400',
        tag: 'URL',
      }
  }
})

const isExternalOnly = computed(() => props.item.type === 'link' || !props.item.downloadUrl)
</script>

<template>
  <article
    class="group rounded-2xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line hover:border-purple-300/90 dark:hover:border-purple-500/45 px-4 py-3.5 shadow-[0_2px_10px_rgba(15,23,42,0.025)] hover:shadow-[0_6px_20px_rgba(112,69,245,0.07)] transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
  >
    <!-- Left: Type Icon + Title & Metadata -->
    <div class="flex items-start sm:items-center gap-3.5 min-w-0 flex-1">
      <div
        :class="iconMeta.boxClass"
        class="w-11 h-11 rounded-xl border flex flex-col items-center justify-center shrink-0"
        aria-hidden="true"
      >
        <component :is="iconMeta.component" class="w-5 h-5" />
      </div>

      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
          <h3 class="text-sm font-bold text-slate-900 dark:text-white leading-snug break-words">
            {{ item.title }}
          </h3>
          <span
            v-if="item.isNew"
            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] leading-none font-extrabold bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-700/60 shrink-0"
          >
            {{ km ? 'ថ្មី' : 'New' }}
          </span>
        </div>

        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
          <span>{{ km ? 'គ្រូ៖' : 'Teacher' }} {{ item.teacherName }}</span>
          <span aria-hidden="true">·</span>
          <span>{{ item.uploadedAtKh }}</span>
          <span aria-hidden="true">·</span>
          <span class="font-medium text-slate-600 dark:text-slate-300">{{ item.fileSize }}</span>
          <template v-if="item.lesson && item.lesson !== item.title">
            <span aria-hidden="true">·</span>
            <span class="truncate max-w-[200px]">{{ item.lesson }}</span>
          </template>
        </p>
      </div>
    </div>

    <!-- Right: Actions (Preview + Download OR Open Link, plus Bookmark) -->
    <div class="flex items-center justify-end gap-2 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100 dark:border-student-line">
      <template v-if="isExternalOnly">
        <button
          v-if="item.type === 'video'"
          type="button"
          @click="emit('preview', item)"
          :aria-label="`មើលជាមុន ${item.title}`"
          title="មើលជាមុន"
          class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-slate-50 dark:bg-student-raised hover:bg-purple-50 dark:hover:bg-purple-950/50 border border-slate-200 dark:border-student-line hover:border-purple-300 dark:hover:border-purple-500/50 text-slate-600 dark:text-slate-300 hover:text-purple-700 dark:hover:text-purple-300 transition-all active:scale-95 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
        >
          <Eye class="w-4 h-4" aria-hidden="true" />
        </button>

        <a
          :href="item.fileUrl"
          target="_blank"
          rel="noopener noreferrer"
          @click="emit('open-link', item)"
          class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-student-raised hover:bg-purple-50 dark:hover:bg-purple-950/50 border border-slate-200 dark:border-student-line hover:border-purple-300 dark:hover:border-purple-500/50 text-slate-800 dark:text-slate-100 hover:text-purple-700 dark:hover:text-purple-300 text-xs font-bold transition-all active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
        >
          <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
          <span>{{ km ? 'បើក' : 'Open' }}</span>
        </a>
      </template>

      <template v-else>
        <button
          type="button"
          @click="emit('preview', item)"
          :aria-label="`មើលជាមុន ${item.title}`"
          title="មើលជាមុន"
          class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-slate-50 dark:bg-student-raised hover:bg-purple-50 dark:hover:bg-purple-950/50 border border-slate-200 dark:border-student-line hover:border-purple-300 dark:hover:border-purple-500/50 text-slate-600 dark:text-slate-300 hover:text-purple-700 dark:hover:text-purple-300 transition-all active:scale-95 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
        >
          <Eye class="w-4 h-4" aria-hidden="true" />
        </button>

        <a
          :href="item.downloadUrl!"
          @click="emit('download', item)"
          class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-student-raised hover:bg-purple-600 dark:hover:bg-purple-600 border border-slate-200 dark:border-student-line hover:border-purple-600 text-slate-800 dark:text-slate-100 hover:text-white text-xs font-bold transition-all active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
        >
          <Download class="w-3.5 h-3.5" aria-hidden="true" />
          <span>{{ km ? 'ទាញយក' : 'Download' }}</span>
        </a>
      </template>

      <button
        type="button"
        @click="emit('toggle-bookmark', item)"
        :disabled="bookmarkPending"
        :aria-pressed="item.isBookmarked"
        :aria-label="item.isBookmarked ? `ដកចេញពីការរក្សាទុក ${item.title}` : `រក្សាទុក ${item.title}`"
        :title="item.isBookmarked ? 'ដកចេញពីការរក្សាទុក' : 'រក្សាទុកឯកសារ'"
        class="inline-flex items-center justify-center w-9 h-9 rounded-xl border transition-all active:scale-95 cursor-pointer disabled:opacity-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
        :class="item.isBookmarked
          ? 'bg-purple-50 dark:bg-purple-950/60 border-purple-300 dark:border-purple-600/70 text-purple-600 dark:text-purple-300'
          : 'bg-transparent border-transparent hover:bg-slate-100 dark:hover:bg-student-raised text-slate-400 dark:text-slate-400 hover:text-purple-600 dark:hover:text-purple-300'"
      >
        <Bookmark
          class="w-4 h-4 transition-colors"
          :class="item.isBookmarked ? 'fill-current' : ''"
          aria-hidden="true"
        />
      </button>
    </div>
  </article>
</template>
