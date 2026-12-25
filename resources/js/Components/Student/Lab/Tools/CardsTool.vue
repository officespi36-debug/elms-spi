<script setup lang="ts">
import { computed, ref, watchEffect } from 'vue'
import { Volume2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import type { CardTool } from '@/lab/tools/types'
import { panel, plain, primary, text } from './ui'

const props = defineProps<{ def: CardTool; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

// recall: word => how many times in a row it was known. The least known word comes next.
const level = (word: string) => props.state.recall[word] ?? 0
const last = ref('')
const next = () => [...props.def.cards].filter(card => card.w !== last.value).sort((a, b) => level(a.w) - level(b.w))[0]
const card = ref(next())
const open = ref(false)
const rate = (known: boolean) => {
  props.state.recall[card.value.w] = known ? level(card.value.w) + 1 : 0
  last.value = card.value.w
  card.value = next()
  open.value = false
}
const known = computed(() => props.def.cards.filter(item => level(item.w) >= 2).length)
const hear = () => { speechSynthesis.cancel(); const speech = new SpeechSynthesisUtterance(card.value.w); speech.lang = 'en-US'; speechSynthesis.speak(speech) }
const canSpeak = typeof window !== 'undefined' && 'speechSynthesis' in window
watchEffect(() => { report.value = [`${t('ចាំបាន', 'Known')}: ${known.value}/${props.def.cards.length}`, ...props.def.cards.map(item => `${level(item.w) >= 2 ? '✓' : '·'} ${item.w} — ${item.km}`)].join('\n') })
</script>

<template>
  <section :class="[panel, 'mx-auto max-w-xl text-center']">
    <p :class="text">{{ t('ចាំបាន', 'Known') }}: {{ known }}/{{ def.cards.length }} · {{ t('ពាក្យមួយរាប់ថាចាំបាន ពេលចាំ 2 ដងជាប់គ្នា', 'a word counts after two correct recalls in a row') }}</p>
    <div class="my-6 min-h-40" aria-live="polite">
      <p lang="en" class="text-3xl font-semibold text-slate-900 dark:text-white">{{ card.w }}</p>
      <button v-if="canSpeak" type="button" class="mt-2 inline-grid place-items-center w-11 h-11 rounded-full text-blue-700 dark:text-blue-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer" :aria-label="t('ស្តាប់ពាក្យ', 'Hear the word')" @click="hear"><Volume2 class="w-5 h-5" aria-hidden="true" /></button>
      <template v-if="open"><p class="mt-3 text-xl text-slate-800 dark:text-slate-100">{{ card.km }}</p><p lang="en" :class="['mt-2', text]">{{ card.ex }}</p></template>
    </div>
    <button v-if="!open" type="button" :class="primary" @click="open = true">{{ t('បង្ហាញអត្ថន័យ', 'Show the meaning') }}</button>
    <div v-else class="flex justify-center gap-3"><button type="button" :class="plain" @click="rate(false)">{{ t('មិនទាន់ចាំ', 'Not yet') }}</button><button type="button" :class="primary" @click="rate(true)">{{ t('ចាំបាន', 'I knew it') }}</button></div>
  </section>
</template>
