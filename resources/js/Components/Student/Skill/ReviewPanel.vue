<script setup lang="ts">
import { computed } from 'vue'
import { Check, Minus, X } from 'lucide-vue-next'
import { formatMoment } from '@/composables/cambodiaTime'
import { glyph, say, spent, t, type Answer, type Question, type Review } from './skill'

const props = defineProps<{ review: Review; questions: Question[]; passing: number; answersAfter: number }>()

const question = (no: number) => props.questions.find(row => row.no === no)
const rightCount = computed(() => props.review.items?.filter(row => row.part >= 1).length ?? 0)
const facts = computed(() => [
  { name: 'XP', value: `+${props.review.xp}` },
  { name: t('រយៈពេល', 'Time'), value: spent(props.review.seconds) },
  { name: t('ជំនួយបានប្រើ', 'Hints used'), value: String(props.review.hints) },
])
/** An answer as lines of text. */
const lines = (no: number, answer: Answer | null): string[] => {
  const q = question(no)
  if (!q || answer === null) return []
  const name = (list: Question['options'], id: string) => say(list?.find(row => row.id === id))
  if (q.kind === 'choice') return [name(q.options, answer as string)]
  if (q.kind === 'match') return (q.left ?? []).map(left => `${say(left)} → ${name(q.right, (answer as Record<string, string>)[left.id]) || '—'}`)
  if (q.kind === 'order') return (answer as string[]).map((id, at) => `${at + 1}. ${name(q.steps, id)}`)
  if (q.kind === 'program') return [typeof answer === 'string' ? answer : (answer as { code: string }).code]
  return [answer as string]
}
const isCode = (no: number) => ['sql', 'program'].includes(question(no)?.kind ?? '')
</script>

<template>
  <section class="overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel)" data-review>
    <div class="flex flex-wrap items-center gap-x-8 gap-y-6 p-5 sm:p-8">
      <div class="score-ring" :class="review.passed ? 'is-pass' : 'is-fail'" role="img" :aria-label="`${review.percent}%`">
        <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52" /><circle v-if="review.percent" class="value" cx="60" cy="60" r="52" pathLength="100" :stroke-dasharray="`${review.percent} 100`" /></svg>
        <span class="text-[30px] font-light tabular-nums" data-percent>{{ review.percent }}%</span>
      </div>
      <div class="min-w-0 flex-1 basis-64">
        <h2 class="text-[24px] font-normal leading-normal sm:text-[28px]" tabindex="-1" data-result-title>{{ review.percent === 100 ? t('ត្រឹមត្រូវទាំងអស់!', 'All correct!') : review.passed ? t('អ្នកបានជាប់', 'You passed') : t('មិនទាន់ជាប់ទេ សាកម្តងទៀត', 'Not passed yet. Try again') }}</h2>
        <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)"><template v-if="review.items">{{ t(`ត្រូវ ${rightCount} ក្នុង ${review.items.length} សំណួរ`, `${rightCount} of ${review.items.length} questions right`) }} · </template>{{ t(`ពិន្ទុជាប់ ${passing}%`, `pass mark ${passing}%`) }}</p>
        <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t(`លើកទី ${review.number}`, `Try ${review.number}`) }} · {{ formatMoment(review.at, t('km', 'en') === 'km') }}</p>
      </div>
      <dl class="flex gap-8">
        <div v-for="fact in facts" :key="fact.name"><dt class="whitespace-nowrap text-[13px] text-(color:--d-muted)">{{ fact.name }}</dt><dd class="whitespace-nowrap text-xl font-light tabular-nums">{{ fact.value }}</dd></div>
      </dl>
    </div>

    <p v-if="!review.items" class="border-t border-(--d-line) px-5 py-5 text-[15px] leading-relaxed text-(color:--d-muted) sm:px-8">{{ t('លំហាត់នេះត្រូវបានកែប្រែក្រោយលើកនេះ ដូច្នេះមានតែពិន្ទុប៉ុណ្ណោះដែលនៅរក្សាទុក។', 'This exercise was changed after this try, so only the score is kept.') }}</p>
    <template v-else>
      <p v-if="!review.answersShown" class="border-t border-(--d-line) px-5 py-4 text-sm leading-relaxed text-(color:--d-muted) sm:px-8" data-locked>{{ t(`ចម្លើយត្រឹមត្រូវបង្ហាញពេលអ្នកជាប់ ឬក្រោយធ្វើបាន ${answersAfter} លើក។`, `The right answers appear when you pass or after ${answersAfter} tries.`) }}</p>
      <ol>
        <li v-for="row in review.items" :key="row.no" class="flex gap-4 border-t border-(--d-line) px-5 py-6 sm:px-8" :data-item="row.no" :data-part="row.part">
          <span class="mark" :class="row.part >= 1 ? 'is-pass' : row.part > 0 ? 'is-part' : 'is-fail'"><component :is="row.part >= 1 ? Check : row.part > 0 ? Minus : X" class="size-4" aria-hidden="true" /><span class="sr-only">{{ row.part >= 1 ? t('ត្រូវ', 'Right') : row.part > 0 ? t('ត្រូវខ្លះ', 'Partly right') : t('ខុស', 'Wrong') }}</span></span>
          <div class="min-w-0 flex-1 space-y-3">
            <h3 class="text-base font-medium leading-relaxed">{{ say(question(row.no)?.prompt) }}</h3>
            <div>
              <p class="text-[13px] text-(color:--d-muted)">{{ t('ចម្លើយរបស់អ្នក', 'Your answer') }}</p>
              <p v-if="!lines(row.no, row.answer).length" class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('មិនបានឆ្លើយ', 'Not answered') }}</p>
              <pre v-else-if="isCode(row.no)" class="code">{{ lines(row.no, row.answer)[0] }}</pre>
              <p v-for="line in isCode(row.no) ? [] : lines(row.no, row.answer)" :key="line" class="text-[15px] leading-relaxed">{{ line }}</p>
            </div>
            <div v-if="row.right !== null && row.part < 1">
              <p class="text-[13px] text-(color:--d-done)">{{ isCode(row.no) ? t('ចម្លើយគំរូ', 'Model answer') : t('ចម្លើយត្រឹមត្រូវ', 'Right answer') }}</p>
              <pre v-if="isCode(row.no)" class="code">{{ lines(row.no, row.right)[0] }}</pre>
              <p v-for="line in isCode(row.no) ? [] : lines(row.no, row.right)" :key="line" class="text-[15px] leading-relaxed">{{ line }}</p>
            </div>
            <p v-if="row.why" class="max-w-3xl text-[15px] leading-relaxed text-(color:--d-muted)" data-why>{{ say(row.why) }}</p>
            <p v-else-if="row.hint" class="flex max-w-3xl items-start gap-2.5 text-[15px] leading-relaxed" data-tip><img :src="glyph('hint')" alt="" width="20" height="20" class="mt-0.5 size-5 shrink-0" />{{ say(row.hint) }}</p>
          </div>
        </li>
      </ol>
    </template>
  </section>
</template>

<style scoped>
.is-pass { --mark: var(--d-done); }
.is-part { --mark: #d9860a; }
.is-fail { --mark: #dc3b4f; }
html.dark .is-part { --mark: #ffb547; }
html.dark .is-fail { --mark: #ff7a8a; }
.score-ring { position: relative; display: grid; width: 116px; height: 116px; flex-shrink: 0; place-items: center; }
.score-ring svg { position: absolute; inset: 0; transform: rotate(-90deg); }
.score-ring circle { fill: none; stroke: var(--d-line); stroke-width: 7; }
.score-ring .value { stroke: var(--mark); stroke-linecap: round; }
.mark { display: grid; width: 28px; height: 28px; flex-shrink: 0; place-items: center; border: 1.5px solid var(--mark); border-radius: 999px; color: var(--mark); }
.code { margin-top: 4px; max-height: 260px; overflow: auto; border-radius: 10px; background: var(--d-raised); padding: 12px 14px; font: 13px/1.65 ui-monospace, Consolas, monospace; }
</style>
