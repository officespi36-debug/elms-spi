<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { Maximize2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'

// Shows a PDF, picture or text file inside the page: one just chosen (`file`) or one already kept (`url`).
const props = defineProps<{ name: string; file?: File | null; url?: string | null }>()
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const IMAGES: Record<string, string> = { jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp' }
const TEXTS = ['txt', 'csv', 'c', 'cpp', 'h', 'java', 'py', 'sql', 'html', 'css', 'js', 'php']
const MOST_TEXT = 100_000

const kind = ref<'loading' | 'pdf' | 'image' | 'text' | 'none' | 'failed'>('loading')
const source = ref('')
const text = ref('')
let turn = 0
const release = () => { if (source.value) URL.revokeObjectURL(source.value); source.value = '' }

const show = async () => {
  const mine = ++turn
  release()
  const type = props.name.split('.').pop()?.toLowerCase() ?? ''
  if (type !== 'pdf' && !IMAGES[type] && !TEXTS.includes(type)) { kind.value = 'none'; return }
  kind.value = 'loading'
  try {
    let data: Blob
    if (props.file) data = props.file
    else {
      const response = await fetch(props.url!, { credentials: 'same-origin' })
      if (!response.ok) throw new Error(String(response.status))
      data = await response.blob()
    }
    const words = TEXTS.includes(type) ? await data.slice(0, MOST_TEXT * 3).text() : ''
    if (mine !== turn) return
    if (TEXTS.includes(type)) {
      text.value = words.length > MOST_TEXT ? `${words.slice(0, MOST_TEXT)}\n…` : words
      kind.value = 'text' // never run as a page, whatever the file holds
      return
    }
    source.value = URL.createObjectURL(new Blob([data], { type: IMAGES[type] ?? 'application/pdf' }))
    kind.value = type === 'pdf' ? 'pdf' : 'image'
  } catch {
    if (mine === turn) kind.value = 'failed'
  }
}
watch(() => [props.file, props.url, props.name], show, { immediate: true })
onBeforeUnmount(() => { turn++; release() })
</script>

<template>
  <div class="overflow-hidden rounded-xl border border-current/15" :data-preview="kind">
    <iframe v-if="kind === 'pdf'" :src="`${source}#toolbar=0&navpanes=0&view=FitH`" :title="name" class="block h-[70vh] min-h-96 w-full bg-white" />
    <div v-else-if="kind === 'image'" class="grid max-h-[75vh] place-items-center overflow-auto bg-black/5 dark:bg-black/30"><img :src="source" :alt="name" class="max-h-[75vh] max-w-full object-contain" @error="kind = 'failed'" /></div>
    <pre v-else-if="kind === 'text'" class="max-h-[60vh] overflow-auto whitespace-pre-wrap break-words p-4 text-sm leading-relaxed" tabindex="0">{{ text }}</pre>
    <div v-else class="px-4 py-8 text-center text-sm leading-relaxed" :role="kind === 'failed' ? 'alert' : 'status'">
      <template v-if="kind === 'loading'">{{ t('កំពុងបើកឯកសារ…', 'Opening the file…') }}</template>
      <template v-else-if="kind === 'none'">{{ t('ឯកសារប្រភេទនេះមើលក្នុងទំព័រមិនបានទេ ប៉ុន្តែផ្ញើ និងទាញយកបានធម្មតា។', 'This type of file cannot be shown here, but it can be sent and downloaded as usual.') }}</template>
      <template v-else>
        <p>{{ t('បើកឯកសារមិនបាន។', 'The file could not be opened.') }}</p>
        <button type="button" class="mt-3 h-10 rounded-[10px] border border-current/30 px-4" @click="show">{{ t('ព្យាយាមម្ដងទៀត', 'Try again') }}</button>
      </template>
    </div>
    <a v-if="kind === 'pdf' || kind === 'image'" :href="source" target="_blank" rel="noopener" class="flex min-h-11 items-center justify-center gap-2 border-t border-current/15 px-4 text-[13px] hover:underline"><Maximize2 class="h-4 w-4" aria-hidden="true" />{{ t('បើកពេញអេក្រង់', 'Open full screen') }}</a>
  </div>
</template>
