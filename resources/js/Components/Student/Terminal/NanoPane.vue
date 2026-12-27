<script setup lang="ts">
import { computed, nextTick, onMounted, ref, useTemplateRef } from 'vue'
import { t } from '@/Components/Student/Skill/skill'

// Where nano and crontab -e write.
const props = defineProps<{ title: string; text: string; save: (text: string) => string | null }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const area = useTemplateRef<HTMLTextAreaElement>('area')
const now = ref(props.text)
const kept = ref(props.text)
const failed = ref('')
const leaving = ref(false)
const changed = computed(() => now.value !== kept.value)
const store = () => {
  const text = now.value && !now.value.endsWith('\n') ? `${now.value}\n` : now.value
  failed.value = props.save(text) ?? ''
  if (failed.value) return false
  now.value = kept.value = text
  leaving.value = false
  emit('saved')
  return true
}
const close = () => { if (changed.value && !leaving.value) { leaving.value = true; return } emit('close') }
const indent = (event: KeyboardEvent) => {
  const el = event.target as HTMLTextAreaElement
  const at = el.selectionStart
  now.value = `${now.value.slice(0, at)}  ${now.value.slice(el.selectionEnd)}`
  nextTick(() => el.setSelectionRange(at + 2, at + 2))
}
onMounted(() => area.value?.focus())
</script>

<template>
  <section class="absolute inset-0 z-10 flex flex-col bg-[#11151c] text-[#e6e9ef]" :aria-label="title" data-nano @keydown.esc.prevent="close" @keydown.ctrl.s.prevent="store">
    <header class="flex min-h-14 flex-wrap items-center gap-x-3 gap-y-2 border-b border-[#2a313d] px-4 py-2">
      <p class="min-w-0 flex-1 truncate font-mono text-[13.5px]" :title="title">{{ title }}<span v-if="changed" class="text-[#93a0b4]"> *</span></p>
      <button type="button" class="h-10 cursor-pointer rounded-lg bg-[#e6e9ef] px-4 text-sm font-medium text-[#11151c] hover:bg-white" data-nano-save @click="store() && $emit('close')">{{ t('រក្សាទុក ហើយបិទ', 'Save and close') }}</button>
      <button type="button" class="h-10 cursor-pointer rounded-lg border border-[#465063] px-4 text-sm hover:border-[#e6e9ef]" data-nano-close @click="close">{{ leaving ? t('បិទដោយមិនរក្សាទុក', 'Close without saving') : t('បិទ', 'Close') }}</button>
    </header>
    <p v-if="failed" class="border-b border-[#2a313d] px-4 py-2 text-sm text-[#ff8f8f]" role="alert">{{ failed }}</p>
    <textarea ref="area" v-model="now" spellcheck="false" autocapitalize="off" autocomplete="off" class="min-h-0 flex-1 resize-none bg-transparent px-4 py-3 font-mono text-[14px] leading-relaxed outline-none" :aria-label="title" @keydown.tab.exact.prevent="indent" />
  </section>
</template>
