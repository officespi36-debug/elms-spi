<script setup lang="ts">
import { i18n } from '@/Services/i18n'
import { computed as derive } from 'vue'
const km = derive(() => i18n.locale.value === 'km')
import { computed, onMounted, onUnmounted } from 'vue'
import { X, Download, ExternalLink, FileText } from 'lucide-vue-next'
import type { ContentDocumentItem } from './types'

const props = defineProps<{
  item: ContentDocumentItem | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'download', item: ContentDocumentItem): void
}>()

const embedVideoUrl = computed<string | null>(() => {
  const url = props.item?.fileUrl || ''
  if (!url) return null
  const ytMatch = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,})/)
  if (ytMatch) {
    return `https://www.youtube.com/embed/${ytMatch[1]}?rel=0`
  }
  const vimeoMatch = url.match(/vimeo\.com\/(\d+)/)
  if (vimeoMatch) {
    return `https://player.vimeo.com/video/${vimeoMatch[1]}`
  }
  return null
})

const onKeyDown = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && props.item) {
    emit('close')
  }
}

onMounted(() => window.addEventListener('keydown', onKeyDown))
onUnmounted(() => window.removeEventListener('keydown', onKeyDown))
</script>

<template>
  <Teleport to="body">
    <div
      v-if="item"
      role="dialog"
      aria-modal="true"
      :aria-label="`មើលជាមុន ${item.title}`"
      class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
      @click.self="emit('close')"
    >
      <div class="w-full max-w-4xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line rounded-[24px] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <!-- Modal Header -->
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-100 dark:border-student-line">
          <div class="min-w-0">
            <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white truncate">
              {{ item.title }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">
              {{ item.courseName }} · {{ km ? 'គ្រូ៖' : 'Teacher' }} {{ item.teacherName }} · {{ item.fileSize }}
            </p>
          </div>

          <div class="flex items-center gap-2 shrink-0">
            <a
              v-if="item.downloadUrl"
              :href="item.downloadUrl"
              @click="emit('download', item)"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#7045F5] to-[#7c3aed] hover:opacity-95 text-white text-xs font-bold shadow-xs transition-all"
            >
              <Download class="w-3.5 h-3.5" aria-hidden="true" />
              <span>{{ km ? 'ទាញយក' : 'Download' }}</span>
            </a>
            <a
              v-else
              :href="item.fileUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#7045F5] to-[#7c3aed] hover:opacity-95 text-white text-xs font-bold shadow-xs transition-all"
            >
              <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
              <span>{{ km ? 'បើកក្នុងផ្ទាំងថ្មី' : 'Open in new tab' }}</span>
            </a>

            <button
              type="button"
              @click="emit('close')"
              aria-label="បិទផ្ទាំងមើលជាមុន"
              class="w-9 h-9 rounded-full bg-slate-100 dark:bg-student-raised hover:bg-slate-200 dark:hover:bg-student-raised text-slate-600 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
            >
              <X class="w-4 h-4" aria-hidden="true" />
            </button>
          </div>
        </div>

        <!-- Modal Body -->
        <div class="flex-1 bg-slate-100 dark:bg-student-canvas min-h-[55vh] flex items-center justify-center overflow-auto">
          <iframe
            v-if="item.type === 'pdf'"
            :src="item.fileUrl"
            class="w-full h-[70vh] border-0"
            :title="item.title"
          ></iframe>

          <iframe
            v-else-if="item.type === 'video' && embedVideoUrl"
            :src="embedVideoUrl"
            class="w-full h-[65vh] border-0 bg-black"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
            :title="item.title"
          ></iframe>

          <video
            v-else-if="item.type === 'video'"
            :src="item.fileUrl"
            controls
            controlsList="nodownload"
            class="w-full max-h-[70vh] bg-black"
          ></video>

          <div v-else class="p-10 text-center space-y-3 max-w-md">
            <div class="w-14 h-14 rounded-2xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center mx-auto">
              <FileText class="w-7 h-7" aria-hidden="true" />
            </div>
            <p class="text-sm font-bold text-slate-900 dark:text-white">
              {{ km ? 'មិនអាចបង្ហាញឯកសារប្រភេទនេះដោយផ្ទាល់បានទេ' : 'Preview unavailable' }}
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              {{ km ? 'សូមចុចប៊ូតុង «ទាញយក» ឬ «បើកក្នុងផ្ទាំងថ្មី» ខាងលើដើម្បីមើលឯកសារពេញលេញ។' : 'Download or open the file to read it.' }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
