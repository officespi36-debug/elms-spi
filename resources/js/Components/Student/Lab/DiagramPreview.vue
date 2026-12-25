<script setup lang="ts">
import { ref, useId, watch } from 'vue'
import { Download } from 'lucide-vue-next'
import mermaid from 'mermaid'
import { isDark } from '@/composables/useTheme'

const props = defineProps<{ source: string; name: string; t: (km: string, en: string) => string }>()

const svg = ref('')
const error = ref('')
const id = `diagram-${useId().replace(/\W/g, '')}`
let round = 0
let timer = 0

const draw = async () => {
  const mine = ++round
  // 'strict' keeps scripts and links in a diagram from working.
  mermaid.initialize({ startOnLoad: false, securityLevel: 'strict', suppressErrorRendering: true, theme: isDark.value ? 'dark' : 'default', fontFamily: 'Inter, "Noto Sans Khmer", sans-serif' })
  try {
    const drawn = await mermaid.render(`${id}-${mine}`, props.source)
    if (mine !== round) return
    svg.value = drawn.svg
    error.value = ''
  } catch (problem: any) {
    if (mine === round) error.value = String(problem?.message ?? problem)
  }
}
watch([() => props.source, isDark], () => {
  window.clearTimeout(timer)
  timer = window.setTimeout(draw, svg.value ? 350 : 0)
}, { immediate: true })

const download = () => {
  const link = document.createElement('a')
  link.href = URL.createObjectURL(new Blob([svg.value], { type: 'image/svg+xml' }))
  link.download = `${props.name.replace(/[\\/:*?"<>|]+/g, '-') || 'diagram'}.svg`
  link.click()
  window.setTimeout(() => URL.revokeObjectURL(link.href), 1000)
}
</script>

<template>
  <div class="flex h-full flex-col">
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 dark:border-student-line px-4 py-2">
      <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('រូបភាពដ្យាក្រាម', 'Diagram') }}</h2>
      <button type="button" :disabled="!svg || !!error" class="inline-flex h-9 items-center gap-2 rounded-full border border-slate-300 dark:border-student-line px-4 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 disabled:opacity-50 disabled:cursor-not-allowed" @click="download">
        <Download class="h-4 w-4" aria-hidden="true" />{{ t('ទាញយក SVG', 'Download SVG') }}
      </button>
    </div>
    <p v-if="error" role="alert" class="max-h-32 overflow-auto whitespace-pre-wrap border-b border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 px-4 py-3 font-mono text-xs text-red-800 dark:text-red-200">{{ error }}</p>
    <div role="img" :aria-label="name" class="lab-diagram flex-1 overflow-auto p-4" v-html="svg" />
  </div>
</template>

<style scoped>
.lab-diagram :deep(svg) { height: auto; margin-inline: auto; }
</style>
