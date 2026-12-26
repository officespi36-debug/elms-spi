<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { FileText, Trash2, TriangleAlert } from 'lucide-vue-next'
import { t } from '@/Components/Discussions/desk'
import SureBar from './SureBar.vue'
import type { FileRow } from './types'

defineProps<{ files: FileRow[] }>()
const asking = ref<number | null>(null)
const busy = ref(false)
const remove = (file: FileRow) => router.delete(`/teacher/courses/materials/${file.id}`, {
  preserveScroll: true, preserveState: true, onStart: () => { busy.value = true }, onFinish: () => { busy.value = false; asking.value = null },
})
</script>

<template>
  <ul class="divide-y divide-slate-200 dark:divide-slate-700">
    <li v-for="file in files" :key="file.id" data-file class="py-2">
      <SureBar v-if="asking === file.id" :text="t(`លុបឯកសារ «${file.title}»?`, `Delete “${file.title}”?`)" :busy="busy" @yes="remove(file)" @no="asking = null" />
      <div v-else class="flex items-center gap-3">
        <FileText class="size-5 shrink-0 text-slate-500 dark:text-slate-400" :stroke-width="1.8" aria-hidden="true" />
        <div class="min-w-0 flex-1">
          <component :is="file.missing ? 'span' : 'a'" :href="file.missing ? undefined : `/teacher/courses/materials/${file.id}/open`" target="_blank" class="block truncate text-[15px] leading-relaxed text-slate-900 dark:text-white" :class="{ 'hover:underline': !file.missing }">{{ file.title }}</component>
          <span v-if="file.missing" class="flex items-start gap-1.5 text-sm leading-relaxed text-amber-800 dark:text-amber-300"><TriangleAlert class="mt-1 size-4 shrink-0" aria-hidden="true" />{{ t('រកមិនឃើញឯកសារពិត។ សូមលុប រួចដាក់ម្ដងទៀត។', 'The real file is gone. Delete it and add it again.') }}</span>
          <span v-else class="block text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ file.ext }}<template v-if="file.size"> · {{ file.size }}</template> · {{ t(`ទាញយក ${file.downloads} ដង`, `${file.downloads} downloads`) }}</span>
        </div>
        <button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-slate-600 hover:bg-slate-100 hover:text-rose-700 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-rose-300" :aria-label="`${t('លុប', 'Delete')} ${file.title}`" @click="asking = file.id"><Trash2 class="size-[18px]" aria-hidden="true" /></button>
      </div>
    </li>
  </ul>
</template>
