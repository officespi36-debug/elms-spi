<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import { planImage, type PlanCard } from '@/Components/Common/planCard'
import AiMark from '@/Components/Welcome/AiMark.vue'
import WelcomeShell from '@/Components/Welcome/WelcomeShell.vue'
import { i18n } from '@/Services/i18n'

// After the first questions: the AI arranges the first steps, and the student sees what was arranged.
// The steps are tiles like the answers of the questions, and their places are there while the AI works.
const props = defineProps<{ steps: PlanCard[]; ask: boolean; size: number; answers: { km: string; en: string; image: string }[] }>()
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const working = ref(props.ask)
const planned = computed(() => props.steps.some(step => step.ai))
const title = computed(() => (working.value ? t('E-LMS AI កំពុងរៀបចំផែនការ', 'E-LMS AI is at work') : t('ផែនការរបស់អ្នករួចរាល់ហើយ', 'Your plan is ready')))
const about = computed(() => {
  if (working.value) return t('ជ្រើសជំហានដែលត្រូវនឹងចម្លើយរបស់អ្នក។ ប្រើពេលប៉ុន្មានវិនាទី', 'Choosing the steps that fit your answers. This takes a few seconds')
  return planned.value
    ? t('ផ្ទាំងគ្រប់គ្រង និងបន្ទប់អនុវត្តរបស់អ្នក ត្រូវបានតម្រៀបតាមផែនការនេះ', 'Your dashboard and practice labs now follow this plan')
    : t('AI មិនអាចឆ្លើយនៅពេលនេះទេ។ ជំហានទាំងនេះបានជ្រើសតាមចម្លើយរបស់អ្នក', 'The AI cannot answer right now. These steps were chosen from your answers')
})
// Five fill one row; more make two even rows.
const count = computed(() => (working.value ? props.size : props.steps.length))
const row = computed(() => (count.value === 5 ? 'sm:max-w-[1060px] sm:[--tile:196px]' : count.value === 6 ? 'sm:max-w-[760px] sm:[--tile:228px]' : 'sm:max-w-[1060px] sm:[--tile:228px]'))
onMounted(() => {
  if (!props.ask) return
  router.post('/welcome/plan', {}, {
    replace: true, showProgress: false,
    // Pages fetched ahead still hold the old order.
    onSuccess: () => router.flushAll(),
    onFinish: () => { working.value = false },
  })
})
</script>

<template>
  <Head :title="title" />
  <WelcomeShell>
    <AiMark class="size-[104px]" :state="working ? 'working' : planned ? 'done' : 'plain'" />
    <div class="mt-4 text-center" role="status" aria-live="polite" data-ready :data-state="working ? 'working' : planned ? 'ai' : 'rules'">
      <h1 class="text-[24px] font-medium leading-[1.5] sm:text-[30px]">{{ title }}</h1>
      <p class="mt-1 text-balance text-[15px] leading-relaxed text-(color:--d-muted)">{{ about }}</p>
    </div>
    <ul class="mt-4 flex flex-wrap justify-center gap-2" :aria-label="t('ចម្លើយរបស់អ្នក', 'Your answers')" data-answers>
      <li v-for="answer in answers" :key="answer.en" class="flex items-center gap-2 rounded-full border border-(--d-line) bg-(--d-panel) py-1.5 pl-2.5 pr-4 text-[13px] leading-[1.6]"><img :src="`/images/duo/${answer.image}.svg`" alt="" width="20" height="20" class="size-5 shrink-0" />{{ t(answer.km, answer.en) }}</li>
    </ul>

    <ol class="mt-7 flex w-full flex-wrap justify-center gap-3 sm:gap-4" :class="row" :aria-label="t('ជំហានដំបូង', 'First steps')" :aria-busy="working" data-steps>
      <template v-if="working">
        <li v-for="n in size" :key="`place-${n}`" class="plan-tile is-place nav-motion" :style="{ '--turn': `${(n - 1) * 0.35}s`, '--round': `${size * 0.35}s` }" aria-hidden="true">
          <span class="plan-no">{{ n }}</span><span class="plan-blank size-12 rounded-2xl sm:size-16"></span><span class="flex min-w-0 flex-1 flex-col gap-2.5 sm:w-full sm:flex-none sm:items-center"><span class="plan-blank h-3 w-3/4 rounded-full"></span><span class="plan-blank h-2.5 w-1/2 rounded-full"></span></span>
        </li>
      </template>
      <template v-else>
        <li v-for="(step, index) in steps" :key="step.href" class="contents">
          <Link :href="step.href" class="plan-tile is-step nav-motion" :class="!index && 'is-first'" :style="{ '--turn': `${index * 0.07}s` }" :data-step="step.kind">
            <span class="plan-no">{{ index + 1 }}</span>
            <img :src="planImage(step)" alt="" width="64" height="64" class="size-12 shrink-0 sm:size-16" />
            <span class="min-w-0 flex-1 sm:flex-none"><span class="block text-[16px] font-medium leading-relaxed [overflow-wrap:anywhere]">{{ t(step.km, step.en) }}</span><span class="block text-balance text-[13px] leading-[1.7] text-(color:--d-muted)">{{ t(step.why.km, step.why.en) }}</span></span>
            <ArrowRight class="plan-go nav-motion size-[18px] shrink-0" aria-hidden="true" />
          </Link>
        </li>
      </template>
    </ol>

    <div class="mt-7 flex w-full max-w-[420px] flex-col items-center">
      <Link href="/student/dashboard" class="h-12 w-full px-8 text-[15px]" :class="working ? 'dash-outline' : 'dash-solid'" data-open>{{ working ? t('បើកផ្ទាំងគ្រប់គ្រង មិនរង់ចាំ', 'Open the dashboard now') : t('បើកផ្ទាំងគ្រប់គ្រង', 'Open my dashboard') }}</Link>
      <Link href="/welcome" class="mt-2 inline-flex h-11 items-center px-4 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" :class="working && 'invisible'" data-change>{{ t('កែចម្លើយ', 'Change answers') }}</Link>
    </div>
  </WelcomeShell>
</template>

<style scoped>
.plan-tile { position: relative; display: flex; width: 100%; min-width: 0; align-items: center; gap: 16px; border: 1px solid var(--d-line); border-radius: 24px; background: var(--d-panel); padding: 14px 16px; }
.plan-no { display: grid; width: 26px; height: 26px; flex-shrink: 0; place-items: center; border: 1px solid var(--d-line-strong); border-radius: 50%; color: var(--d-muted); font-size: 13px; font-variant-numeric: tabular-nums; }
.plan-blank { display: block; flex-shrink: 0; background: var(--d-raised); }
.plan-go { color: var(--d-muted); transition: transform .2s, color .2s; }
.is-step { animation: plan-in .45s cubic-bezier(.2, .8, .3, 1) var(--turn) backwards; transition: border-color .2s, transform .2s; }
.is-step:hover { border-color: var(--d-accent); transform: translateY(-4px); }
.is-step:hover .plan-go { color: var(--d-accent); transform: translateX(4px); }
.is-step:focus-visible { outline: 2px solid var(--d-accent); outline-offset: 3px; }
.is-first { border-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 9%, var(--d-panel)); box-shadow: inset 0 0 0 1px var(--d-accent); }
.is-first .plan-no { border-color: var(--d-accent-fill); background: var(--d-accent-fill); color: var(--d-on-accent); font-weight: 600; }
.is-first .plan-go { color: var(--d-accent); }
/* The AI goes from place to place while it chooses. */
.is-place { animation: plan-look var(--round) linear var(--turn) infinite; }
@keyframes plan-in { from { opacity: 0; transform: translateY(14px) scale(.97); } }
@keyframes plan-look { 0%, 24%, 100% { border-color: var(--d-line); } 10% { border-color: #9a78ff; background: color-mix(in srgb, #9a78ff 8%, var(--d-panel)); } }
@media (min-width: 640px) {
  .plan-tile { width: var(--tile); min-height: 212px; flex-direction: column; justify-content: flex-start; gap: 14px; padding: 34px 14px 44px; text-align: center; }
  .plan-no { position: absolute; left: 14px; top: 14px; }
  .plan-go { position: absolute; bottom: 16px; left: calc(50% - 9px); }
}
</style>
