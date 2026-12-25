<script setup lang="ts">
import { onBeforeUnmount, ref, watchEffect } from 'vue'
import { Mic, Square, Volume2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { say, type SpeakTool } from '@/lab/tools/types'
import { bad, field, label, panel, plain, primary, text } from './ui'

const props = defineProps<{ def: SpeakTool; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

// Recordings stay in this tab. They are not sent or saved anywhere.
const clips = ref<Record<number, string>>({})
const recording = ref<number | null>(null)
const problem = ref('')
let recorder: MediaRecorder | null = null
let gone = false
const record = async (i: number) => {
  problem.value = ''
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    if (gone) return stream.getTracks().forEach(track => track.stop())
    const parts: Blob[] = []
    recorder = new MediaRecorder(stream)
    recorder.ondataavailable = event => parts.push(event.data)
    recorder.onstop = () => {
      stream.getTracks().forEach(track => track.stop())
      recording.value = null
      if (gone) return
      if (clips.value[i]) URL.revokeObjectURL(clips.value[i])
      clips.value[i] = URL.createObjectURL(new Blob(parts, { type: recorder?.mimeType }))
    }
    recorder.start()
    recording.value = i
  } catch {
    problem.value = t('មិនអាចប្រើមីក្រូហ្វូនបានទេ។ សូមអនុញ្ញាតមីក្រូហ្វូនក្នុង browser។', 'The microphone is not available. Allow it in the browser.')
  }
}
const stop = () => { if (recorder?.state === 'recording') recorder.stop() }
const canSpeak = typeof window !== 'undefined' && 'speechSynthesis' in window
const hear = (line: string) => { speechSynthesis.cancel(); const speech = new SpeechSynthesisUtterance(line); speech.lang = 'en-US'; speech.rate = 0.85; speechSynthesis.speak(speech) }
onBeforeUnmount(() => { gone = true; stop(); if (canSpeak) speechSynthesis.cancel(); Object.values(clips.value).forEach(url => URL.revokeObjectURL(url)) })
watchEffect(() => { report.value = [...props.def.prompts.map((prompt, i) => `${prompt.text}\n   ${t('វាយតម្លៃខ្លួនឯង', 'Own rating')}: ${props.state.rated[i] || '—'}/5`), '', props.state.notes].join('\n') })
</script>

<template>
  <div class="space-y-4">
    <p :class="text">{{ t('ការថតសំឡេងស្ថិតក្នុងទំព័រនេះប៉ុណ្ណោះ មិនត្រូវបានផ្ញើ ឬរក្សាទុកទេ។', 'Recordings stay on this page only. They are not sent or saved.') }}</p>
    <p v-if="problem" role="alert" :class="['text-sm', bad]">{{ problem }}</p>
    <section v-for="(prompt, i) in def.prompts" :key="i" :class="panel">
      <p lang="en" class="text-lg font-medium text-slate-900 dark:text-white">{{ prompt.text }}</p>
      <p :class="['mt-1', text]">{{ say(prompt.tip) }}</p>
      <div class="mt-3 flex flex-wrap items-center gap-2">
        <button v-if="canSpeak" type="button" :class="plain" @click="hear(prompt.text)"><Volume2 class="w-4 h-4" aria-hidden="true" />{{ t('ស្តាប់គំរូ', 'Hear it') }}</button>
        <button v-if="recording === i" type="button" :class="primary" @click="stop"><Square class="w-4 h-4" aria-hidden="true" />{{ t('បញ្ឈប់', 'Stop') }}</button>
        <button v-else type="button" :class="primary" :disabled="recording !== null" @click="record(i)"><Mic class="w-4 h-4" aria-hidden="true" />{{ clips[i] ? t('ថតម្តងទៀត', 'Record again') : t('ថតសំឡេង', 'Record') }}</button>
        <audio v-if="clips[i]" :src="clips[i]" controls class="h-10 max-w-full"></audio>
      </div>
      <label :for="`rate-${i}`" :class="[label, 'mt-3']">{{ t('វាយតម្លៃខ្លួនឯង (1–5)', 'Rate yourself (1–5)') }}</label>
      <select :id="`rate-${i}`" v-model.number="state.rated[i]" :class="[field, '!w-28']"><option :value="0">—</option><option v-for="n in 5" :key="n" :value="n">{{ n }}</option></select>
    </section>
    <section :class="panel"><label for="notes" :class="label">{{ t('អ្វីដែលត្រូវហាត់បន្ថែម', 'What to practise next') }}</label><textarea id="notes" v-model="state.notes" rows="3" maxlength="3000" :class="field"></textarea></section>
  </div>
</template>
