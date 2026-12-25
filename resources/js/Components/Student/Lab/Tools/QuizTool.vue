<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watchEffect } from 'vue'
import { Volume2 } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { say, type QuizTool } from '@/lab/tools/types'
import { bad, field, good, heading, label, panel, plain, primary, text } from './ui'

const props = defineProps<{ def: QuizTool; state: any }>()
const report = defineModel<string>('report')
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)

const items = props.def.items
const right = computed(() => items.filter((item, i) => item.a[props.state.picked[i]]?.ok).length)
const answered = computed(() => props.state.picked.filter((pick: number | null) => pick !== null).length)
const finished = computed(() => answered.value === items.length || props.state.left === 0)
const skills = computed(() => {
  const groups = new Map<string, [number, number]>()
  items.forEach((item, i) => {
    if (!item.skill) return
    const [ok, all] = groups.get(say(item.skill)) ?? [0, 0]
    groups.set(say(item.skill), [ok + (item.a[props.state.picked[i]]?.ok ? 1 : 0), all + 1])
  })
  return [...groups]
})
// The right answer is not always in the same place; the place stays the same for saved work.
const order = (i: number) => items[i].a.map((_, n) => (n + i * 2 + 1) % items[i].a.length)
// A timed test shows what was right only at the end, and then cannot be changed.
const told = (i: number) => props.state.picked[i] !== null && (!props.def.minutes || finished.value)
const again = () => {
  props.state.picked = items.map(() => null)
  props.state.left = null
}

// ── Timer ──
let timer = 0
const ticking = ref(false)
const start = () => {
  props.state.left ??= (props.def.minutes ?? 0) * 60
  ticking.value = true
  timer = window.setInterval(() => {
    if (finished.value) return pause()
    props.state.left -= 1
  }, 1000)
}
const pause = () => { window.clearInterval(timer); ticking.value = false }
const locked = computed(() => Boolean(props.def.minutes) && !ticking.value && !finished.value)
const clock = computed(() => { const s = props.state.left ?? (props.def.minutes ?? 0) * 60; return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}` })

// ── Listening ──
const canSpeak = typeof window !== 'undefined' && 'speechSynthesis' in window
const play = (rate: number) => {
  speechSynthesis.cancel()
  const speech = new SpeechSynthesisUtterance(props.def.listen)
  speech.lang = 'en-US'
  speech.rate = rate
  speechSynthesis.speak(speech)
}
onBeforeUnmount(() => { pause(); if (canSpeak) speechSynthesis.cancel() })

watchEffect(() => {
  report.value = [`${t('ពិន្ទុ', 'Score')}: ${right.value}/${items.length}`, ...skills.value.map(([name, [ok, all]]) => `${name}: ${ok}/${all}`), '',
    ...items.flatMap((item, i) => { const pick = item.a[props.state.picked[i]]; return [`${i + 1}. ${say(item.q)}`, `   ${pick ? `${pick.ok ? '✓' : '✗'} ${say(pick.t)}` : '—'}`] }),
    '', `${say(props.def.reflect)}`, props.state.reflection || '—'].join('\n')
})
</script>

<template>
  <div class="space-y-4">
    <section v-if="def.minutes" :class="[panel, 'flex flex-wrap items-center justify-between gap-3']">
      <p class="text-lg font-semibold tabular-nums text-slate-900 dark:text-white" role="timer">{{ clock }}</p>
      <button v-if="!finished" type="button" :class="ticking ? plain : primary" @click="ticking ? pause() : start()">{{ ticking ? t('ផ្អាក', 'Pause') : answered ? t('បន្ត', 'Continue') : t('ចាប់ផ្ដើម', 'Start') }}</button>
    </section>
    <section v-if="def.listen" :class="panel">
      <h2 :class="heading">{{ t('ស្តាប់', 'Listen') }}</h2>
      <div v-if="canSpeak" class="mt-3 flex flex-wrap gap-2">
        <button type="button" :class="primary" @click="play(0.95)"><Volume2 class="w-4 h-4" aria-hidden="true" />{{ t('ស្តាប់ល្បឿនធម្មតា', 'Play') }}</button>
        <button type="button" :class="plain" @click="play(0.7)">{{ t('ស្តាប់យឺតៗ', 'Play slowly') }}</button>
      </div>
      <p v-else :class="['mt-2', text]">{{ t('Browser នេះមិនអាចអានអត្ថបទជាសំឡេងទេ។', 'This browser cannot read text aloud.') }}</p>
      <details v-if="finished || !canSpeak" class="mt-3"><summary class="cursor-pointer text-sm font-medium text-blue-700 dark:text-blue-300">{{ t('មើលអត្ថបទ', 'Show the text') }}</summary><p lang="en" :class="['mt-2', text]">{{ def.listen }}</p></details>
    </section>
    <section v-if="def.passage && !locked" :class="panel"><p class="whitespace-pre-line text-base leading-relaxed text-slate-800 dark:text-slate-100">{{ say(def.passage) }}</p></section>

    <template v-if="!locked">
      <section v-for="(item, i) in items" :key="i" :class="panel">
        <fieldset :disabled="Boolean(def.minutes) && finished">
          <legend class="text-base font-medium text-slate-900 dark:text-white">{{ i + 1 }}. {{ say(item.q) }}</legend>
          <div class="mt-3 grid gap-2">
            <button
              v-for="n in order(i)" :key="n" type="button" :aria-pressed="state.picked[i] === n" @click="state.picked[i] = n"
              class="min-h-11 rounded-xl border px-4 py-2.5 text-left text-sm transition-colors cursor-pointer"
              :class="state.picked[i] === n
                ? (!told(i) ? 'border-blue-600 bg-blue-50 dark:bg-blue-500/10 text-blue-900 dark:text-blue-100' : item.a[n].ok ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-900 dark:text-emerald-100' : 'border-rose-500 bg-rose-50 dark:bg-rose-500/10 text-rose-900 dark:text-rose-100')
                : 'border-slate-300 dark:border-slate-600 text-slate-800 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800'"
            >{{ say(item.a[n].t) }}</button>
          </div>
          <p v-if="told(i)" role="status" class="mt-3 text-sm leading-relaxed" :class="item.a[state.picked[i]].ok ? good : bad">
            <strong>{{ item.a[state.picked[i]].ok ? t('ត្រឹមត្រូវ។', 'Good choice.') : def.minutes ? t('មិនត្រឹមត្រូវ។', 'Not right.') : t('សាកម្តងទៀត។', 'Try again.') }}</strong> {{ say(item.a[state.picked[i]].why) }}
          </p>
        </fieldset>
      </section>
      <section :class="panel">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <p :class="heading"><template v-if="def.minutes && !finished">{{ t('បានឆ្លើយ', 'Answered') }}: {{ answered }}</template><template v-else>{{ t('ពិន្ទុ', 'Score') }}: {{ right }}</template>/{{ items.length }}</p>
          <button type="button" :class="plain" :disabled="!answered" @click="again">{{ t('ធ្វើម្តងទៀត', 'Start again') }}</button>
        </div>
        <p v-for="[name, [ok, all]] in def.minutes && !finished ? [] : skills" :key="name" :class="text">{{ name }}: {{ ok }}/{{ all }}</p>
        <label for="reflection" :class="[label, 'mt-4']">{{ say(def.reflect) }}</label>
        <textarea id="reflection" v-model="state.reflection" rows="4" maxlength="4000" :class="field"></textarea>
      </section>
    </template>
  </div>
</template>
