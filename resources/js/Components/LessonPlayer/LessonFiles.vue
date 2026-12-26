<script setup lang="ts">
import { computed, ref } from 'vue'
import { Download, Eye, FileText, X } from 'lucide-vue-next'
import FilePreview from '@/Components/Common/FilePreview.vue'
import { useLanguage } from '@/Services/i18n'

// Files of the lesson and of the whole course: look inside the page, or download.
interface LessonFile { id: string; title: string; name?: string; file_extension?: string; formatted_size?: string | null; download_url: string }
defineProps<{ files: LessonFile[] }>()
const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const opened = ref<string | null>(null)
const type = (file: LessonFile) => (file.file_extension || '').toLowerCase()
const canShow = (file: LessonFile) => ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'txt', 'csv', 'c', 'cpp', 'h', 'java', 'py', 'sql', 'html', 'css', 'js', 'php'].includes(type(file))
</script>

<template>
  <ul v-if="files.length" class="divide-y divide-(--d-line)">
    <li v-for="file in files" :key="file.id" class="py-4 first:pt-0 last:pb-0" :data-file="file.id">
      <div class="flex flex-wrap items-center gap-x-4 gap-y-3 sm:flex-nowrap">
        <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-(--d-line-strong) text-[13px] uppercase text-(color:--d-muted)">{{ type(file).slice(0, 4) || t('ឯកសារ', 'File') }}</span>
        <span class="min-w-0 flex-1 basis-40">
          <span class="block break-words text-base leading-relaxed text-(color:--d-ink)">{{ file.title }}</span>
          <span v-if="file.formatted_size" class="block text-sm text-(color:--d-muted)">{{ file.formatted_size }}</span>
        </span>
        <span class="flex shrink-0 gap-2 max-sm:w-full">
          <button v-if="canShow(file)" type="button" class="dash-outline h-11 cursor-pointer px-4 text-sm max-sm:flex-1" :aria-expanded="opened === file.id" @click="opened = opened === file.id ? null : file.id">
            <X v-if="opened === file.id" class="size-4" aria-hidden="true" /><Eye v-else class="size-4" aria-hidden="true" />{{ opened === file.id ? t('បិទ', 'Close') : t('មើល', 'View') }}
          </button>
          <a :href="file.download_url" target="_blank" rel="noopener" class="dash-outline h-11 px-4 text-sm max-sm:flex-1"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក', 'Download') }}</a>
        </span>
      </div>
      <FilePreview v-if="opened === file.id" class="mt-4 text-(color:--d-ink)" :name="`${file.title}.${type(file)}`" :url="file.download_url" />
    </li>
  </ul>
  <div v-else class="py-10 text-center">
    <FileText class="mx-auto size-7 text-(color:--d-muted)" aria-hidden="true" />
    <p class="mt-3 text-base leading-relaxed text-(color:--d-ink)">{{ t('មិនទាន់មានឯកសារទេ', 'No files yet') }}</p>
    <p class="text-sm leading-relaxed text-(color:--d-muted)">{{ t('ឯកសារដែលគ្រូដាក់ នឹងបង្ហាញនៅទីនេះ។', 'Files from your teacher will show here.') }}</p>
  </div>
</template>
