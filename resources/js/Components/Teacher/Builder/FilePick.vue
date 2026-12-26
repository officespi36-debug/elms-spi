<script setup lang="ts">
import { ref } from 'vue'
import { Paperclip, X } from 'lucide-vue-next'
import { outline, problem, t } from '@/Components/Discussions/desk'
import { FILE_ACCEPT, MAX_BYTES, MAX_FILES, sizeOf } from './types'

const files = defineModel<File[]>({ required: true })
defineProps<{ error?: string }>()
const wrong = ref('')
const input = ref<HTMLInputElement>()
const take = (event: Event) => {
  const picked = Array.from((event.target as HTMLInputElement).files ?? [])
  const small = picked.filter(file => file.size <= MAX_BYTES)
  const all = [...files.value, ...small]
  wrong.value = small.length < picked.length
    ? t('ឯកសារនីមួយៗត្រូវតូចជាង 20 MB។', 'Each file must be under 20 MB.')
    : all.length > MAX_FILES ? t(`ដាក់បានម្ដង ${MAX_FILES} ឯកសារ។`, `At most ${MAX_FILES} files at a time.`) : ''
  files.value = all.slice(0, MAX_FILES)
  input.value!.value = ''
}
</script>

<template>
  <div>
    <ul v-if="files.length" class="mb-2 space-y-1">
      <li v-for="(file, i) in files" :key="file.name + i" class="flex items-center gap-2 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">
        <span class="min-w-0 truncate">{{ file.name }}</span><span class="shrink-0 text-sm text-slate-600 dark:text-slate-300">{{ sizeOf(file.size) }}</span>
        <button type="button" class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-lg text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10" :aria-label="`${t('ដកចេញ', 'Remove')} ${file.name}`" @click="files = files.filter((_, at) => at !== i)"><X class="size-4" aria-hidden="true" /></button>
      </li>
    </ul>
    <input ref="input" type="file" multiple class="sr-only" tabindex="-1" aria-hidden="true" data-files :accept="FILE_ACCEPT" @change="take">
    <button type="button" :class="outline" :disabled="files.length >= MAX_FILES" @click="input?.click()"><Paperclip class="size-4" aria-hidden="true" />{{ t('ជ្រើសឯកសារ', 'Choose files') }}</button>
    <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ t('PDF, Word, PowerPoint, Excel, ZIP, រូបភាព ឬកូដ។ មិនលើស 20 MB ក្នុងមួយឯកសារ។', 'PDF, Word, PowerPoint, Excel, ZIP, pictures or code. Up to 20 MB each.') }}</p>
    <p v-if="wrong || error" role="alert" :class="problem">{{ wrong || error }}</p>
  </div>
</template>
