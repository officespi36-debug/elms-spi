<script setup lang="ts">
// The AI reads what the student wrote for their program. It gives comments, never a grade that counts.
import { computed, ref } from 'vue'
import { LoaderCircle, Sparkles } from 'lucide-vue-next'
import { labRequest } from '@/lab/api'
import { bad, field, label } from './Tools/ui'
import { glyph, t } from './work'

const props = defineProps<{ program: string }>()
interface Kind { path: string; answer: string; title: [string, string]; about: [string, string]; ask: [string, string]; hold: [string, string]; choice?: { label: [string, string]; options: [string, string, string][] }; body: (text: string, choice: string, crop: string) => object }

const CASES: Record<string, string> = {
  room: 'A guest arrives at 2 PM with a confirmed reservation, but the room needs 40 more minutes of cleaning.',
  tour: 'Eight visitors ask for a one-day temple tour that respects local culture and keeps waste low.',
  refuse: 'A mother with three school-aged children has lost her job. She is afraid of what neighbours will say if she accepts help.',
  quit: 'A 17-year-old wants to leave school to earn money for the family and has not told the parents.',
}
const KINDS: Record<string, Kind> = {
  AG: { path: '/ai/crop', answer: 'diagnosis', title: ['ឲ្យ AI មើលរោគសញ្ញាដំណាំ', 'Ask the AI about crop symptoms'], about: ['រៀបរាប់អ្វីដែលអ្នកឃើញលើស្លឹក ដើម ឬឫស', 'Describe what you see on leaves, stems or roots'], ask: ['រោគសញ្ញា', 'Symptoms'], hold: ['ឧ. ស្លឹកចាស់លឿងពីចុង ដើមទាប', 'e.g. old leaves turn yellow from the tip, plants are short'],
    choice: { label: ['ដំណាំ', 'Crop'], options: [['Rice', 'ស្រូវ', 'Rice'], ['Cassava', 'ដំឡូងមី', 'Cassava'], ['Maize', 'ពោត', 'Maize'], ['Pepper', 'ម្រេច', 'Pepper']] }, body: (text, choice) => ({ symptoms: text, crop_type: choice }) },
  ENG: { path: '/ai/writing', answer: 'review', title: ['ឲ្យ AI ពិនិត្យអត្ថបទ', 'Let the AI read your writing'], about: ['AI ពិនិត្យវេយ្យាករណ៍ និងពាក្យ', 'It checks grammar and vocabulary'], ask: ['អត្ថបទជាភាសាអង់គ្លេស', 'Your text in English'], hold: ['Write or paste your text here', 'Write or paste your text here'],
    choice: { label: ['កម្រិត', 'Level'], options: [['A2', 'A2', 'A2'], ['B1', 'B1', 'B1'], ['B2', 'B2', 'B2'], ['C1', 'C1', 'C1']] }, body: (text, choice) => ({ text, target_level: choice }) },
  SW: { path: '/ai/case', answer: 'evaluation', title: ['ហាត់ឆ្លើយករណី ជាមួយ AI', 'Practise a case with the AI'], about: ['សរសេរអ្វីដែលអ្នកនឹងនិយាយជាមួយអតិថិជន', 'Write what you would say to the client'], ask: ['ចម្លើយរបស់អ្នក', 'Your answer'], hold: ['ខ្ញុំយល់ពីការព្រួយបារម្ភរបស់អ្នក…', 'I understand your worry…'],
    choice: { label: ['ករណីប្រឌិត', 'Made-up case'], options: [['refuse', 'ម្តាយមិនហ៊ានទទួលជំនួយ', 'A mother afraid to accept help'], ['quit', 'យុវជនចង់ឈប់រៀន', 'A teenager who wants to leave school']] }, body: (text, choice) => ({ scenario: CASES[choice], response: text }) },
  TUM: { path: '/ai/hospitality', answer: 'review', title: ['ហាត់និយាយជាមួយភ្ញៀវ ជាមួយ AI', 'Practise with a guest and the AI'], about: ['សរសេរអ្វីដែលអ្នកនឹងនិយាយជាមួយភ្ញៀវ', 'Write what you would say to the guest'], ask: ['ពាក្យរបស់អ្នក', 'Your words'], hold: ['Good afternoon, I am very sorry for the wait…', 'Good afternoon, I am very sorry for the wait…'],
    choice: { label: ['ស្ថានភាព', 'Situation'], options: [['room', 'បន្ទប់មិនទាន់រួចរាល់', 'The room is not ready'], ['tour', 'ដំណើរកម្សាន្តវប្បធម៌', 'A cultural tour']] }, body: (text, choice) => ({ scenario: CASES[choice], response: text }) },
}
const kind = computed(() => KINDS[props.program])
const choice = ref(kind.value.choice?.options[0][0] ?? '')
const words = ref('')
const busy = ref(false)
const problem = ref('')
const answer = ref<Record<string, any> | null>(null)
const ask = async () => {
  if (busy.value || words.value.trim().length < 5) return
  busy.value = true
  problem.value = ''
  answer.value = null
  try {
    answer.value = (await labRequest<any>(kind.value.path, 'POST', kind.value.body(words.value.trim().slice(0, 1900), choice.value, choice.value)))[kind.value.answer]
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = false }
}

const NAMES: Record<string, [string, string]> = {
  disease_name: ['អាចជា', 'It may be'], causal_agent: ['មូលហេតុ', 'Cause'], symptoms_analysis: ['ការវិភាគ', 'Analysis'], treatment_steps: ['អ្វីដែលត្រូវធ្វើ', 'What to do'], recommended_fertilizer_adjustment: ['ជី', 'Fertiliser'], preventive_measures: ['ការការពារ', 'Prevention'],
  encouraging_feedback: ['មតិ', 'Comment'], vocabulary_improvements: ['ពាក្យល្អជាងនេះ', 'Better words'], corrected_text: ['អត្ថបទដែលបានកែ', 'Corrected text'],
  communication_analysis: ['របៀបនិយាយ', 'How you speak'], ethical_strengths: ['ចំណុចល្អ', 'Strengths'], areas_to_improve: ['ចំណុចត្រូវកែ', 'To improve'], suggested_supervisor_response: ['ឧទាហរណ៍ចម្លើយ', 'Example answer'],
  feedback: ['មតិ', 'Comment'], improvements: ['ចំណុចត្រូវកែ', 'To improve'],
}
const line = (item: any) => (item && typeof item === 'object' ? (item.basic_word ? `${item.basic_word} → ${item.advanced_synonym}` : Object.values(item).join(' — ')) : String(item))
const parts = computed(() => Object.entries(NAMES).filter(([key]) => answer.value?.[key]?.length).map(([key, name]) => ({ key, name: t(...name), list: Array.isArray(answer.value![key]) ? answer.value![key].map(line) : null, text: String(answer.value![key]) })))
</script>

<template>
  <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-6" data-ai>
    <div class="flex items-center gap-4"><img :src="glyph('ai')" alt="" width="40" height="40" class="size-10 shrink-0" /><div class="min-w-0"><h2 class="text-[17px] font-medium leading-relaxed">{{ t(...kind.title) }}</h2><p class="text-sm leading-relaxed text-(color:--d-muted)">{{ t(...kind.about) }}</p></div></div>
    <form class="mt-5 grid gap-4 md:grid-cols-[240px_minmax(0,1fr)]" @submit.prevent="ask">
      <div v-if="kind.choice"><label for="ai-choice" :class="label">{{ t(...kind.choice.label) }}</label><select id="ai-choice" v-model="choice" :class="field"><option v-for="[value, km, en] in kind.choice.options" :key="value" :value="value">{{ t(km, en) }}</option></select></div>
      <div><label for="ai-words" :class="label">{{ t(...kind.ask) }}</label><textarea id="ai-words" v-model="words" rows="4" maxlength="1900" :placeholder="t(...kind.hold)" :class="field"></textarea></div>
      <div class="flex justify-end md:col-span-2"><button type="submit" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-50" :disabled="busy || words.trim().length < 5"><LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" /><Sparkles v-else class="size-4" aria-hidden="true" />{{ busy ? t('AI កំពុងអាន…', 'The AI is reading…') : t('ពិនិត្យ', 'Check') }}</button></div>
    </form>
    <p v-if="problem" role="alert" :class="['mt-3 text-sm', bad]">{{ problem }}</p>
    <div v-if="answer" class="mt-5 space-y-4 border-t border-(--d-line) pt-5" aria-live="polite" data-ai-answer>
      <div v-for="part in parts" :key="part.key"><h3 class="text-sm text-(color:--d-muted)">{{ part.name }}</h3><ul v-if="part.list" class="mt-1 list-disc space-y-1 pl-5 text-[15px] leading-relaxed"><li v-for="(row, i) in part.list" :key="i">{{ row }}</li></ul><p v-else class="mt-1 whitespace-pre-line text-[15px] leading-relaxed">{{ part.text }}</p></div>
      <p class="text-sm text-(color:--d-muted)">{{ t('AI អាចខុស។ សូមផ្ទៀងផ្ទាត់ជាមួយគ្រូ។', 'The AI can be wrong. Check with your teacher.') }}</p>
    </div>
  </section>
</template>
