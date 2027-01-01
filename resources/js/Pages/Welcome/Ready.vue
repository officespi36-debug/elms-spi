<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import type { PlanCard } from '@/Components/Common/planCard'
import AiMark from '@/Components/Welcome/AiMark.vue'
import PlanRoad from '@/Components/Welcome/PlanRoad.vue'
import WelcomeShell from '@/Components/Welcome/WelcomeShell.vue'
import { i18n } from '@/Services/i18n'
import { play, prepare } from '@/sound'

// After the first questions: the AI arranges the first steps, and the student sees what was arranged.
const props = defineProps<{ steps: PlanCard[]; ask: boolean; size: number; answers: { key: string; km: string; en: string; image: string }[] }>()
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
// The goal stands at the end of the road, so it is not repeated among the other answers.
const goal = computed(() => props.answers.find(answer => answer.key === 'goal') ?? null)
const others = computed(() => props.answers.filter(answer => answer.key !== 'goal'))
// A quick answer still leaves time to see what the AI does: the robot walks a few stops first.
const SEEN = 3900
let timer: ReturnType<typeof setTimeout> | undefined
onUnmounted(() => clearTimeout(timer))
onMounted(() => {
  if (!props.ask) return
  const began = Date.now()
  play(null, 'working')
  prepare('plan')
  router.post('/welcome/plan', {}, {
    replace: true, showProgress: false,
    // Pages fetched ahead still hold the old order.
    onSuccess: () => router.flushAll(),
    onFinish: () => { timer = setTimeout(() => { working.value = false; planned.value ? play('done', 'plan') : play('news') }, Math.max(0, SEEN - (Date.now() - began))) },
  })
})
</script>

<template>
  <Head :title="title" />
  <WelcomeShell>
    <div class="flex flex-col items-center gap-x-6 gap-y-4 sm:flex-row">
      <AiMark class="size-[96px]" :state="working ? 'working' : planned ? 'done' : 'plain'" />
      <div class="min-w-0 text-center sm:text-left">
        <div role="status" aria-live="polite" data-ready :data-state="working ? 'working' : planned ? 'ai' : 'rules'">
          <h1 class="text-[24px] font-medium leading-[1.5] sm:text-[30px]">{{ title }}</h1>
          <p class="text-balance text-[15px] leading-relaxed text-(color:--d-muted)">{{ about }}</p>
        </div>
        <ul class="mt-2.5 flex flex-wrap justify-center gap-x-5 gap-y-1.5 sm:justify-start" :aria-label="t('ចម្លើយរបស់អ្នក', 'Your answers')" data-answers>
          <li v-for="answer in others" :key="answer.key" class="flex items-center gap-2 text-[14px] leading-[1.7]"><img :src="`/images/duo/${answer.image}.svg`" alt="" width="20" height="20" class="size-5 shrink-0" />{{ t(answer.km, answer.en) }}</li>
        </ul>
      </div>
    </div>

    <PlanRoad class="mt-20 sm:mt-24" :steps="steps" :size="size" :working="working" :goal="goal" />

    <div class="mt-8 flex w-full max-w-[420px] flex-col items-center">
      <Link href="/student/dashboard" class="h-12 w-full px-8 text-[15px]" :class="working ? 'dash-outline' : 'dash-solid'" data-open>{{ working ? t('បើកផ្ទាំងគ្រប់គ្រង មិនរង់ចាំ', 'Open the dashboard now') : t('បើកផ្ទាំងគ្រប់គ្រង', 'Open my dashboard') }}</Link>
      <Link href="/welcome" class="mt-2 inline-flex h-11 items-center px-4 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" :class="working && 'invisible'" data-change>{{ t('កែចម្លើយ', 'Change answers') }}</Link>
    </div>
  </WelcomeShell>
</template>
