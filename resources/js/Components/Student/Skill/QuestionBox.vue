<script setup lang="ts">
import { computed } from 'vue'
import { ArrowDown, ArrowUp, ChevronDown } from 'lucide-vue-next'
import { say, t, type Answer, type Question } from './skill'

// Every kind of question that needs no code.
const props = defineProps<{ question: Question }>()
const answer = defineModel<Answer | undefined>()

const name = computed(() => `question-${props.question.no}`)
const pairs = computed(() => (answer.value && typeof answer.value === 'object' && !Array.isArray(answer.value) ? answer.value as Record<string, string> : {}))
const pair = (left: string, right: string) => {
  // Each answer belongs to one row, so choosing it again takes it from the other.
  const next = Object.fromEntries(Object.entries(pairs.value).filter(([key, value]) => key !== left && value !== right))
  if (right) next[left] = right
  answer.value = Object.keys(next).length ? next : undefined
}
const steps = computed(() => {
  const all = props.question.steps ?? []
  const order = Array.isArray(answer.value) ? answer.value : all.map(step => step.id)
  return order.map(id => all.find(step => step.id === id)).filter(step => !!step)
})
const move = (at: number, by: number) => {
  const order = steps.value.map(step => step.id)
  ;[order[at], order[at + by]] = [order[at + by], order[at]]
  answer.value = order
}
</script>

<template>
  <fieldset v-if="question.kind === 'choice'" class="space-y-3">
    <legend class="sr-only">{{ say(question.prompt) }}</legend>
    <label v-for="option in question.options" :key="option.id" class="option" :class="answer === option.id && 'is-on'">
      <input v-model="answer" type="radio" :name="name" :value="option.id" class="mt-1 size-[18px] shrink-0 accent-(--d-accent)" />
      <span class="min-w-0 leading-relaxed">{{ say(option) }}</span>
    </label>
  </fieldset>

  <label v-else-if="question.kind === 'text'" class="block max-w-xl">
    <span class="mb-2 block text-sm text-(color:--d-muted)">{{ t('ចម្លើយរបស់អ្នក', 'Your answer') }}</span>
    <input :value="answer" type="text" maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false" :id="name" class="h-12 w-full rounded-xl border border-(--d-line-strong) bg-(--d-panel) px-4 text-base text-(color:--d-ink) outline-none focus:border-(--d-accent)" @input="answer = ($event.target as HTMLInputElement).value || undefined" />
  </label>

  <ul v-else-if="question.kind === 'match'" class="divide-y divide-(--d-line) rounded-xl border border-(--d-line)">
    <li v-for="left in question.left" :key="left.id" class="grid items-center gap-x-6 gap-y-2 p-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
      <label :for="`${name}-${left.id}`" class="leading-relaxed">{{ say(left) }}</label>
      <span class="relative block">
        <select :id="`${name}-${left.id}`" :value="pairs[left.id] ?? ''" class="h-12 w-full cursor-pointer appearance-none truncate rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-4 pr-11 text-[15px] outline-none focus:border-(--d-accent) dark:[color-scheme:dark]" @change="pair(left.id, ($event.target as HTMLSelectElement).value)">
          <option value="">{{ t('ជ្រើសរើស', 'Choose') }}</option>
          <option v-for="right in question.right" :key="right.id" :value="right.id">{{ say(right) }}</option>
        </select>
        <ChevronDown class="pointer-events-none absolute right-4 top-4 size-4 text-(color:--d-muted)" aria-hidden="true" />
      </span>
    </li>
  </ul>

  <ol v-else-if="question.kind === 'order'" class="space-y-2.5">
    <li v-for="(step, at) in steps" :key="step.id" class="flex items-center gap-3 rounded-xl border border-(--d-line) bg-(--d-panel) py-2 pl-4 pr-2" :data-step="step.id">
      <span class="w-5 shrink-0 text-lg font-light tabular-nums text-(color:--d-accent)">{{ at + 1 }}</span>
      <span class="min-w-0 flex-1 leading-relaxed">{{ say(step) }}</span>
      <button type="button" class="mover" :disabled="at === 0" :aria-label="t(`លើកឡើង៖ ${step.km}`, `Move up: ${step.en}`)" @click="move(at, -1)"><ArrowUp class="size-[18px]" aria-hidden="true" /></button>
      <button type="button" class="mover" :disabled="at === steps.length - 1" :aria-label="t(`ដាក់ចុះ៖ ${step.km}`, `Move down: ${step.en}`)" @click="move(at, 1)"><ArrowDown class="size-[18px]" aria-hidden="true" /></button>
    </li>
  </ol>
</template>

<style scoped>
.option { display: flex; align-items: flex-start; gap: 14px; padding: 14px 16px; border: 1px solid var(--d-line); border-radius: 20px; cursor: pointer; transition: border-color .15s, background-color .15s; }
.option:hover { border-color: var(--d-line-strong); }
.option.is-on { border-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 7%, var(--d-panel)); }
.option:has(:focus-visible) { outline: 2px solid var(--d-accent); outline-offset: 2px; }
.mover { display: grid; width: 40px; height: 44px; flex-shrink: 0; place-items: center; border-radius: 999px; color: var(--d-muted); cursor: pointer; }
.mover:hover:not(:disabled) { background: var(--d-raised); color: var(--d-ink); }
.mover:disabled { opacity: .3; cursor: default; }
</style>
