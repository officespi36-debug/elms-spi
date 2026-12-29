<script setup lang="ts">
// A question the student asked: to copy, or to change and ask again.
import { nextTick, onMounted, ref, useTemplateRef } from 'vue'
import { Check, ChevronDown, Copy, Pencil } from 'lucide-vue-next'
import { t } from '@/Components/Student/Lab/work'
import type { Message } from './chat'

const props = defineProps<{ message: Message; canEdit: boolean; followed: boolean; loose?: boolean }>()
const emit = defineEmits<{ edit: [text: string] }>()
const copied = ref(false)
const copy = async () => {
  try { await navigator.clipboard.writeText(props.message.body) } catch { return }
  copied.value = true
  setTimeout(() => { copied.value = false }, 1800)
}
// A long question shows its first lines; the arrow opens the rest.
const line = useTemplateRef<HTMLElement>('line')
const long = ref(false)
const whole = ref(false)
onMounted(() => { const el = line.value; long.value = !!el && el.scrollHeight > el.clientHeight + 4 })
const editing = ref(false)
const words = ref('')
const box = useTemplateRef<HTMLTextAreaElement>('box')
const grow = () => { const el = box.value; if (el) { el.style.height = 'auto'; el.style.height = `${Math.min(el.scrollHeight, 320)}px` } }
const start = async () => { words.value = props.message.body.slice(0, 1000); editing.value = true; await nextTick(); grow(); box.value?.focus() }
const send = () => { const text = words.value.trim(); if (text.length < 2 || !props.canEdit) return; editing.value = false; emit('edit', text) }
const onKey = (event: KeyboardEvent) => {
  if (event.key === 'Escape') { event.preventDefault(); editing.value = false }
  else if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); send() }
}
const small = 'grid size-9 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)'
</script>

<template>
  <img v-if="message.image && !editing" :src="message.image" alt="" class="mb-2 ml-auto max-h-56 max-w-[min(70%,320px)] rounded-[24px] border border-(--d-line) object-contain" data-turn-image />
  <!-- The question stays in sight while its answer is read, but never over a blackboard. -->
  <div class="group" :class="editing ? 'mb-5' : loose ? 'py-3' : 'top'" data-top>
    <form v-if="editing" class="ml-auto w-full max-w-[860px] rounded-[26px] border border-(--ai) bg-(--d-raised)/60 p-3" data-editing @submit.prevent="send">
      <img v-if="message.image" :src="message.image" alt="" class="mb-2 h-20 rounded-[18px] border border-(--d-line) object-cover" />
      <textarea ref="box" v-model="words" rows="2" maxlength="1000" class="custom-scrollbar block w-full resize-none bg-transparent px-1.5 py-1 text-[15.5px] leading-[1.75] outline-none!" :aria-label="t('កែសំណួរ', 'Edit the question')" @input="grow" @keydown="onKey"></textarea>
      <div class="mt-2 flex flex-wrap items-center justify-end gap-2"><p v-if="followed" class="mr-auto text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('សារខាងក្រោមសំណួរនេះ នឹងត្រូវជំនួស', 'The messages below this one will be replaced') }}</p><button type="button" class="h-10 cursor-pointer rounded-full border border-(--d-line-strong) px-5 text-sm hover:bg-(--d-raised)" @click="editing = false">{{ t('បោះបង់', 'Cancel') }}</button><button type="submit" class="h-10 cursor-pointer rounded-full bg-(--ai) px-5 text-sm font-medium text-white hover:brightness-110 disabled:opacity-50" :disabled="words.trim().length < 2 || !canEdit" data-edit-send>{{ t('ផ្ញើ', 'Send') }}</button></div>
    </form>
    <div v-else class="flex items-center justify-end gap-1">
      <div class="flex shrink-0 opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100 pointer-coarse:opacity-100">
        <button type="button" :class="small" :title="t('ចម្លងសំណួរ', 'Copy question')" :aria-label="t('ចម្លងសំណួរ', 'Copy question')" @click="copy"><Check v-if="copied" class="size-4" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" /></button>
        <button v-if="canEdit" type="button" :class="small" :title="t('កែសំណួរ', 'Edit question')" :aria-label="t('កែសំណួរ', 'Edit question')" data-edit @click="start"><Pencil class="size-4" aria-hidden="true" /></button>
      </div>
      <div class="flex min-w-0 max-w-[760px] items-end gap-2 rounded-[24px] bg-(--d-raised) px-5 py-2.5 text-[15.5px] leading-[1.75]">
        <p ref="line" class="min-w-0 whitespace-pre-wrap [overflow-wrap:anywhere]" :class="whole ? 'max-h-[50dvh] overflow-y-auto custom-scrollbar' : 'line-clamp-2'" data-question>{{ message.body }}</p>
        <button v-if="long" type="button" class="grid size-7 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-expanded="whole" :aria-label="whole ? t('បង្រួម', 'Show less') : t('បង្ហាញសំណួរទាំងមូល', 'Show the whole question')" data-whole @click="whole = !whole"><ChevronDown class="size-[18px] transition-transform" :class="whole && 'rotate-180'" aria-hidden="true" /></button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.top { position: sticky; top: 0; z-index: 10; margin: 0 -4px; padding: 14px 4px 10px; background: var(--d-panel); }
.top::after { content: ''; position: absolute; inset: 100% 0 auto; height: 16px; pointer-events: none; background: linear-gradient(var(--d-panel), transparent); }
</style>
