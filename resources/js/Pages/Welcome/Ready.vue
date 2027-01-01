<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import { planImage, type PlanCard } from '@/Components/Common/planCard'
import AiMark from '@/Components/Welcome/AiMark.vue'
import WelcomeShell from '@/Components/Welcome/WelcomeShell.vue'
import { i18n } from '@/Services/i18n'

// After the first questions: the AI arranges the first steps, and the student sees what was arranged.
// Both states have the same form: who it is for on the left, the steps in their order on the right.
const props = defineProps<{ steps: PlanCard[]; ask: boolean; answers: { km: string; en: string; image: string }[] }>()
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
    <div class="grid w-full items-center gap-8 lg:grid-cols-[minmax(0,400px)_minmax(0,1fr)] lg:gap-14">
      <section class="flex min-w-0 flex-col items-center text-center lg:items-start lg:text-left">
        <AiMark :state="working ? 'working' : planned ? 'done' : 'plain'" />
        <div class="mt-5" role="status" aria-live="polite" data-ready :data-state="working ? 'working' : planned ? 'ai' : 'rules'">
          <h1 class="text-balance text-[24px] font-medium leading-[1.55] sm:text-[28px]">{{ title }}</h1>
          <p class="mt-1.5 text-balance text-[15px] leading-relaxed text-(color:--d-muted)">{{ about }}</p>
        </div>
        <ul class="mt-6 grid w-full max-w-[400px] grid-cols-2 gap-2.5" :aria-label="t('ចម្លើយរបស់អ្នក', 'Your answers')" data-answers>
          <li v-for="answer in answers" :key="answer.en" class="flex min-w-0 items-center gap-2.5 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-3 py-2.5 text-left text-[13px] leading-[1.6]"><img :src="`/images/duo/${answer.image}.svg`" alt="" width="26" height="26" class="size-[26px] shrink-0" /><span class="min-w-0">{{ t(answer.km, answer.en) }}</span></li>
        </ul>
        <div class="mt-7 hidden w-full max-w-[400px] items-center gap-3 lg:flex">
          <Link href="/student/dashboard" class="h-12 flex-1 px-6 text-[15px]" :class="working ? 'dash-outline' : 'dash-solid'" data-open>{{ working ? t('បើកផ្ទាំងគ្រប់គ្រង មិនរង់ចាំ', 'Open the dashboard now') : t('បើកផ្ទាំងគ្រប់គ្រង', 'Open my dashboard') }}</Link>
          <Link v-if="!working" href="/welcome" class="dash-outline h-12 px-6 text-[15px]" data-change>{{ t('កែចម្លើយ', 'Change answers') }}</Link>
        </div>
      </section>

      <section class="w-full min-w-0 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4" :aria-label="t('ជំហានដំបូង', 'First steps')" :aria-busy="working">
        <ol v-if="working" aria-hidden="true">
          <li v-for="n in 5" :key="n" class="plan-step"><span class="plan-no">{{ n }}</span><span class="size-10 shrink-0 rounded-xl bg-(--d-raised)"></span><span class="min-w-0 flex-1 space-y-2.5"><span class="block h-3 rounded-full bg-(--d-raised)" :style="{ width: `${[56, 42, 64, 48, 58][n - 1]}%` }"></span><span class="block h-2.5 rounded-full bg-(--d-raised)/60" :style="{ width: `${[34, 46, 30, 40, 36][n - 1]}%` }"></span></span></li>
        </ol>
        <ol v-else data-steps>
          <li v-for="(step, index) in steps" :key="step.href">
            <Link :href="step.href" class="plan-step is-link" :class="!index && 'is-first'" :data-step="step.kind">
              <span class="plan-no">{{ index + 1 }}</span>
              <img :src="planImage(step)" alt="" width="40" height="40" class="size-10 shrink-0" />
              <span class="min-w-0 flex-1"><span class="block text-[16px] leading-relaxed [overflow-wrap:anywhere]">{{ t(step.km, step.en) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(step.why.km, step.why.en) }}</span></span>
              <span v-if="!index" class="hidden shrink-0 text-sm text-(color:--d-accent) sm:block">{{ t('ចាប់ផ្តើម', 'Start') }}</span>
              <ArrowRight class="size-4 shrink-0" :class="index ? 'text-(color:--d-muted)' : 'text-(color:--d-accent)'" aria-hidden="true" />
            </Link>
          </li>
        </ol>
      </section>

      <div class="flex w-full flex-col items-center gap-3 lg:hidden">
        <Link href="/student/dashboard" class="h-12 w-full max-w-[400px] px-6 text-[15px]" :class="working ? 'dash-outline' : 'dash-solid'">{{ working ? t('បើកផ្ទាំងគ្រប់គ្រង មិនរង់ចាំ', 'Open the dashboard now') : t('បើកផ្ទាំងគ្រប់គ្រង', 'Open my dashboard') }}</Link>
        <Link v-if="!working" href="/welcome" class="inline-flex h-11 items-center px-4 text-[15px] text-(color:--d-muted)">{{ t('កែចម្លើយ', 'Change answers') }}</Link>
      </div>
    </div>
  </WelcomeShell>
</template>

<style scoped>
.plan-step { position: relative; display: flex; min-height: 72px; min-width: 0; align-items: center; gap: 16px; border-radius: 20px; padding: 10px 16px 10px 12px; }
.plan-step.is-link:hover { background: color-mix(in srgb, var(--d-raised) 55%, transparent); }
.plan-step.is-link:focus-visible { outline: 2px solid var(--d-accent); outline-offset: -2px; }
.plan-no { position: relative; z-index: 1; display: grid; width: 32px; height: 32px; flex-shrink: 0; place-items: center; border: 1px solid var(--d-line-strong); border-radius: 50%; background: var(--d-panel); color: var(--d-muted); font-size: 14px; font-variant-numeric: tabular-nums; }
.is-first .plan-no { border-color: var(--d-accent-fill); background: var(--d-accent-fill); color: var(--d-on-accent); }
/* The line that joins one step to the next. */
li:not(:last-child) > .plan-step::after, li.plan-step:not(:last-child)::after, li:not(:first-child) > .plan-step::before, li.plan-step:not(:first-child)::before { content: ''; position: absolute; left: 27.5px; width: 1px; height: calc(50% - 16px); background: var(--d-line-strong); }
.plan-step::after { bottom: 0; }
.plan-step::before { top: 0; }
</style>
