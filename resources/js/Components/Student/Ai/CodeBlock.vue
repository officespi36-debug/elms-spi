<script setup lang="ts">
// Code in an answer: coloured, with line numbers, to copy, save, run or open on the whole screen.
import { computed, nextTick, onBeforeUnmount, ref, shallowRef, useTemplateRef, watch } from 'vue'
import { Check, ChevronDown, Copy, Download, Eye, LoaderCircle, Maximize2, MessageCircleQuestion, Play, Square, WrapText, X } from 'lucide-vue-next'
import { t } from '@/Components/Student/Lab/work'
import type { CodeRunner } from '@/lab/runner'
import { fileOf, languageOf, linesOf, runnable } from './code'

const props = defineProps<{ code: string; language: string; full?: boolean; explain?: boolean; live?: boolean; whole?: boolean }>()
const emit = defineEmits<{ close: []; explain: [name: string] }>()
const LONG = 14

const kind = computed(() => languageOf(props.language, props.code))
const file = computed(() => fileOf(props.code))
const title = computed(() => file.value.split('/').pop() || kind.value.label || t('អត្ថបទ', 'Text'))
const folder = computed(() => file.value.split('/').slice(0, -1).join('/'))
const coloured = shallowRef<string | null>(null)
watch(() => [props.code, kind.value.colours] as const, async ([code, colours]) => {
  if (!colours) { coloured.value = null; return }
  // Loaded already: coloured in the same moment, so that code being written does not flicker.
  if (colourNow) { coloured.value = colourNow(code, colours); return }
  coloured.value = null
  try { colourNow = (await import('./highlight')).colour; if (code === props.code) coloured.value = colourNow(code, colours) } catch { /* Plain code is still readable. */ }
}, { immediate: true })
const lines = computed(() => linesOf(props.code, coloured.value))
const all = ref(props.whole ?? false)
const cut = computed(() => !props.full && !props.live && !all.value && lines.value.length > LONG + 6)

const wrap = ref(false)
const copied = ref(false)
const copy = async () => {
  try { await navigator.clipboard.writeText(props.code) } catch { return }
  copied.value = true
  setTimeout(() => { copied.value = false }, 1800)
}
const save = () => {
  const link = document.createElement('a')
  link.href = URL.createObjectURL(new Blob([props.code], { type: 'text/plain;charset=utf-8' }))
  link.download = file.value ? title.value : `code.${kind.value.ending}`
  link.click()
  setTimeout(() => URL.revokeObjectURL(link.href), 1000)
}

// ── The whole screen ──
const opened = ref(false)
const dialog = useTemplateRef<HTMLDialogElement>('dialog')
const enlarge = async () => { opened.value = true; await nextTick(); dialog.value?.showModal() }

// ── Running it, or showing the page it makes ──
const runs = computed(() => runnable(kind.value.label, props.code))
const shows = computed(() => kind.value.label === 'HTML' && !/\{\{|@(?:csrf|if|foreach|extends)\b/.test(props.code))
const preview = ref(false)
const state = ref<'' | 'loading' | 'running' | 'done'>('')
const output = ref<{ text: string; error: boolean }[]>([])
const ending = ref('')
let runner: CodeRunner | null = null
const run = async () => {
  if (state.value === 'loading' || state.value === 'running') { runner?.stop(); return }
  if (!runs.value) return
  output.value = []
  ending.value = ''
  state.value = 'loading'
  try {
    runner ??= new (await import('@/lab/runner')).CodeRunner()
    runner.onBegin = () => { state.value = 'running' }
    let size = 0
    const end = await runner.run(runs.value, props.code, '', (text, error) => { if ((size += text.length) < 20_000) output.value.push({ text, error }) })
    ending.value = end.reason === 'exit' ? (end.code ? t('កម្មវិធីឈប់ដោយមានកំហុស', 'The program ended with an error') : output.value.length ? '' : t('ដំណើរការចប់ ដោយគ្មានលទ្ធផលបង្ហាញ', 'Finished with nothing printed'))
      : end.reason === 'timeout' ? t('ឈប់ ព្រោះដំណើរការយូរពេក', 'Stopped: it ran for too long')
        : end.reason === 'stopped' ? t('បានបញ្ឈប់', 'Stopped')
          : t('មិនអាចទាញយកភាសាកូដបានទេ។ សូមពិនិត្យអ៊ីនធឺណិត ហើយសាកម្តងទៀត។', 'Could not download the language. Check the internet and try again.')
  } catch { ending.value = t('មិនអាចដំណើរការកូដនេះបានទេ', 'Could not run this code') }
  state.value = 'done'
}
onBeforeUnmount(() => runner?.dispose())
const busy = computed(() => state.value === 'loading' || state.value === 'running')
</script>

<script lang="ts">
let colourNow: ((code: string, language: string) => string | null) | null = null
</script>

<template>
  <figure class="code-view" :class="[full ? 'is-full' : 'my-1', wrap && 'is-wrapped']" data-code>
    <figcaption class="code-head">
      <span class="min-w-0 flex-1 basis-32"><span class="block truncate text-[14px] font-medium leading-snug text-(color:--d-ink)" data-code-title>{{ title }}</span><span class="block truncate text-[12.5px] leading-snug">{{ [folder, file && kind.label, t(`${lines.length} បន្ទាត់`, `${lines.length} lines`)].filter(Boolean).join(' · ') }}</span></span>
      <span class="flex shrink-0 items-center gap-0.5">
        <button v-if="runs && !live" type="button" class="code-button is-main" data-code-run @click="run"><Square v-if="busy" class="size-3.5" fill="currentColor" aria-hidden="true" /><Play v-else class="size-3.5" fill="currentColor" aria-hidden="true" />{{ busy ? t('បញ្ឈប់', 'Stop') : t('ដំណើរការ', 'Run') }}</button>
        <button v-if="shows && !live" type="button" class="code-button is-main" :aria-pressed="preview" data-code-preview @click="preview = !preview"><Eye class="size-4" aria-hidden="true" />{{ preview ? t('មើលកូដ', 'Code') : t('មើលលទ្ធផល', 'Preview') }}</button>
        <button type="button" class="code-button" data-code-copy @click="copy"><Check v-if="copied" class="size-4 text-(color:--d-done)" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" /><span aria-live="polite">{{ copied ? t('បានចម្លង', 'Copied') : t('ចម្លង', 'Copy') }}</span></button>
        <button type="button" class="code-button is-icon is-save" :title="t('ទាញយកជាឯកសារ', 'Download as a file')" :aria-label="t('ទាញយកជាឯកសារ', 'Download as a file')" data-code-save @click="save"><Download class="size-4" aria-hidden="true" /></button>
        <button type="button" class="code-button is-icon" :class="wrap && 'is-on'" :title="t('បំបែកបន្ទាត់វែង', 'Wrap long lines')" :aria-label="t('បំបែកបន្ទាត់វែង', 'Wrap long lines')" :aria-pressed="wrap" data-code-wrap @click="wrap = !wrap"><WrapText class="size-4" aria-hidden="true" /></button>
        <button v-if="full" type="button" class="code-button is-icon" :title="t('បិទ (Esc)', 'Close (Esc)')" :aria-label="t('បិទ', 'Close')" data-code-close @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
        <button v-else type="button" class="code-button is-icon" :title="t('បើកពេញអេក្រង់', 'Open full screen')" :aria-label="t('បើកពេញអេក្រង់', 'Open full screen')" data-code-full @click="enlarge"><Maximize2 class="size-4" aria-hidden="true" /></button>
      </span>
    </figcaption>

    <!-- No allow-same-origin: the page cannot reach the student's session or the site. -->
    <iframe v-if="preview" :srcdoc="code" sandbox="allow-scripts" :title="t('លទ្ធផលរបស់កូដ', 'What the code shows')" class="block w-full bg-white" :class="full ? 'min-h-0 flex-1' : 'h-[420px]'"></iframe>
    <div v-else class="code-body custom-scrollbar" :class="cut && 'is-cut'" tabindex="0" role="region" :aria-label="title" :style="{ '--digits': String(lines.length).length }">
      <pre><code><span v-for="(line, i) in cut ? lines.slice(0, LONG) : lines" :key="i" class="code-line" v-html="line || ' '"></span></code></pre>
    </div>
    <button v-if="!full && !live && !preview && lines.length > LONG + 6" type="button" class="code-more" :aria-expanded="!cut" data-code-more @click="all = !all">{{ cut ? t(`បង្ហាញបន្ថែម ${lines.length - LONG} បន្ទាត់`, `${lines.length - LONG} more lines`) : t('បង្ហាញតិចវិញ', 'Show less') }}<ChevronDown class="size-4 transition-transform" :class="!cut && 'rotate-180'" aria-hidden="true" /></button>

    <div v-if="state" class="code-output custom-scrollbar" role="status" data-code-output>
      <p class="mb-1 flex items-center gap-2 text-[13px] text-(color:--d-muted)"><LoaderCircle v-if="busy" class="size-3.5 animate-spin" aria-hidden="true" />{{ state === 'loading' ? t('កំពុងរៀបចំភាសាកូដ… លើកដំបូងអាចយូរបន្តិច', 'Preparing the language… the first time takes longer') : state === 'running' ? t('កំពុងដំណើរការ…', 'Running…') : t('លទ្ធផល', 'Output') }}</p>
      <pre v-if="output.length"><span v-for="(part, i) in output" :key="i" :class="part.error && 'code-error'">{{ part.text }}</span></pre>
      <p v-if="ending" class="text-[13.5px] leading-relaxed">{{ ending }}</p>
    </div>
    <button v-if="explain && kind.label && lines.length > 7" type="button" class="code-explain" data-code-explain @click="emit('explain', file ? title : '')"><MessageCircleQuestion class="size-4" aria-hidden="true" />{{ t('ពន្យល់កូដនេះមួយជំហានម្តងៗ', 'Explain this code step by step') }}</button>

    <dialog v-if="opened" ref="dialog" class="code-dialog" :aria-label="title" data-code-dialog @close="opened = false">
      <CodeBlock :code="code" :language="language" :explain="explain" full @close="dialog?.close()" @explain="name => { dialog?.close(); emit('explain', name) }" />
    </dialog>
  </figure>
</template>

<style>
.code-view { --k: #a626a4; --s: #2c7a34; --n: #a35200; --f: #1f5fd0; --c: #66707f; --v: #b3261e; --y: #8a5a00; overflow: hidden; border: 1px solid var(--d-line-strong); border-radius: 20px; background: var(--d-canvas); color: var(--d-ink); text-align: left; }
.dark .code-view { --k: #cf9bf2; --s: #9bd49a; --n: #f0b27a; --f: #82b4ff; --c: #8f9bad; --v: #f59a9a; --y: #ecc877; }
.code-head { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; border-bottom: 1px solid var(--d-line); background: var(--d-panel); padding: 8px 8px 8px 16px; color: var(--d-muted); }
.code-button { display: inline-flex; height: 36px; cursor: pointer; align-items: center; gap: 7px; border-radius: 999px; padding: 0 10px; font-size: 13.5px; white-space: nowrap; color: var(--d-muted); transition: background-color .12s, color .12s; }
.code-button.is-icon { width: 36px; justify-content: center; padding: 0; }
.code-button:hover, .code-button.is-on { background: var(--d-raised); color: var(--d-ink); }
.code-button.is-main { color: var(--ai, var(--d-accent)); }
.code-body { position: relative; overflow: auto; }
.code-body pre { min-width: max-content; margin: 0; padding: 12px 0; font-family: 'JetBrains Mono', 'Cascadia Code', Consolas, Menlo, 'Noto Sans Khmer', monospace; font-size: 14px; line-height: 1.75; tab-size: 4; font-variant-ligatures: none; }
.code-body code { display: block; counter-reset: line; font: inherit; }
.code-line { position: relative; display: block; min-height: 1.75em; padding: 0 20px 0 calc(var(--digits) * 1ch + 42px); white-space: pre; counter-increment: line; }
.code-line:hover { background: color-mix(in srgb, var(--d-raised) 60%, transparent); }
/* The number is drawn, not text: it is never copied with the code. */
.code-line::before { content: counter(line); position: absolute; left: 16px; width: calc(var(--digits) * 1ch); text-align: right; color: var(--c); opacity: .75; }
.code-view.is-wrapped > .code-body pre { min-width: 0; }
.code-view.is-wrapped > .code-body .code-line { white-space: pre-wrap; overflow-wrap: anywhere; }
.code-body.is-cut { overflow-y: hidden; }
.code-more, .code-explain { display: flex; width: 100%; min-height: 42px; cursor: pointer; align-items: center; justify-content: center; gap: 8px; border-top: 1px solid var(--d-line); background: var(--d-panel); padding: 6px 16px; font-size: 14px; line-height: 1.6; color: var(--d-ink); }
.code-explain, .code-more { justify-content: flex-start; color: var(--d-muted); }
.code-more:hover, .code-explain:hover { background: var(--d-raised); color: var(--d-ink); }
.code-output { max-height: 280px; overflow: auto; border-top: 1px solid var(--d-line); background: var(--d-panel); padding: 10px 16px 12px; }
.code-output pre { margin: 0; font-family: Consolas, Menlo, 'Noto Sans Khmer', monospace; font-size: 14px; line-height: 1.7; white-space: pre-wrap; overflow-wrap: anywhere; }
.code-error { color: var(--v); }
.code-dialog { width: 100vw; max-width: none; height: 100dvh; max-height: none; margin: 0; border: 0; padding: 0; background: var(--d-canvas); }
.code-view.is-full { display: flex; height: 100%; flex-direction: column; border: 0; border-radius: 0; }
.code-view.is-full > .code-body { min-height: 0; flex: 1; }
.code-view.is-full > .code-body pre { font-size: 15px; }
@media (max-width: 640px) { .code-button.is-save { display: none; } .code-head { padding-right: 4px; } .code-button { padding: 0 7px; } .code-body pre { font-size: 13px; } .code-head { padding-left: 12px; } .code-line { padding: 0 12px 0 calc(var(--digits) * 1ch + 26px); } .code-line::before { left: 10px; } }
.code-view :is(.hljs-comment, .hljs-quote) { color: var(--c); }
.code-view :is(.hljs-keyword, .hljs-selector-tag, .hljs-literal, .hljs-built_in, .hljs-doctag) { color: var(--k); }
.code-view :is(.hljs-string, .hljs-regexp, .hljs-addition, .hljs-link) { color: var(--s); }
.code-view :is(.hljs-number, .hljs-symbol, .hljs-bullet, .hljs-meta) { color: var(--n); }
.code-view :is(.hljs-title, .hljs-section, .hljs-name, .hljs-selector-id) { color: var(--f); }
.code-view :is(.hljs-type, .hljs-class .hljs-title, .hljs-title.class_, .hljs-attr, .hljs-attribute, .hljs-selector-class) { color: var(--y); }
.code-view :is(.hljs-variable, .hljs-template-variable, .hljs-deletion) { color: var(--v); }
.code-view .hljs-subst { color: var(--d-ink); }
</style>
