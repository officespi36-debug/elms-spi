<script setup lang="ts">
import { onBeforeUnmount, onMounted, shallowRef, useTemplateRef, watch } from 'vue'
import * as monaco from 'monaco-editor/editor/editor.api.js'
import 'monaco-editor/features/bracketMatching/register.js'
import 'monaco-editor/features/clipboard/register.js'
import 'monaco-editor/features/comment/register.js'
import 'monaco-editor/features/contextmenu/register.js'
import 'monaco-editor/features/find/register.js'
import 'monaco-editor/features/folding/register.js'
import 'monaco-editor/features/indentation/register.js'
import 'monaco-editor/features/linesOperations/register.js'
import 'monaco-editor/features/multicursor/register.js'
import 'monaco-editor/features/suggest/register.js'
import 'monaco-editor/features/toggleTabFocusMode/register.js'
import 'monaco-editor/features/wordOperations/register.js'
import 'monaco-editor/languages/definitions/cpp/register.js'
import 'monaco-editor/languages/definitions/javascript/register.js'
import 'monaco-editor/languages/definitions/php/register.js'
import 'monaco-editor/languages/definitions/python/register.js'
import 'monaco-editor/languages/definitions/sql/register.js'
import EditorWorker from 'monaco-editor/editor/editor.worker.js?worker'
import { isDark } from '@/composables/useTheme'

const props = defineProps<{ language: string; label: string; wrap?: boolean }>()
const code = defineModel<string>({ required: true })
const emit = defineEmits<{ run: [] }>()

self.MonacoEnvironment = { getWorker: () => new EditorWorker() }

const host = useTemplateRef<HTMLElement>('host')
const editor = shallowRef<monaco.editor.IStandaloneCodeEditor>()
const theme = () => (isDark.value ? 'vs-dark' : 'vs')

onMounted(() => {
  const created = monaco.editor.create(host.value!, {
    value: code.value,
    language: props.language,
    theme: theme(),
    ariaLabel: props.label,
    automaticLayout: true,
    fontSize: 14,
    minimap: { enabled: false },
    padding: { top: 12, bottom: 12 },
    scrollBeyondLastLine: false,
    tabSize: 4,
    wordWrap: props.wrap ? 'on' : 'off',
    unicodeHighlight: { ambiguousCharacters: false }, // Khmer text is not suspicious here
  })
  created.onDidChangeModelContent(() => { code.value = created.getValue() })
  created.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.Enter, () => emit('run'))
  editor.value = created
})
onBeforeUnmount(() => {
  editor.value?.getModel()?.dispose()
  editor.value?.dispose()
})

watch(code, value => { if (editor.value && editor.value.getValue() !== value) editor.value.setValue(value) })
watch(() => props.language, language => {
  const model = editor.value?.getModel()
  if (model) monaco.editor.setModelLanguage(model, language)
})
watch(isDark, () => monaco.editor.setTheme(theme()))
</script>

<template>
  <div ref="host" class="h-full w-full" />
</template>
