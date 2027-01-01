<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import type { PlanCard } from '@/Components/Common/PersonalPlan.vue'
import { labImage } from '@/Components/Student/Lab/work'
import WelcomeShell from '@/Components/Welcome/WelcomeShell.vue'
import { i18n } from '@/Services/i18n'

// After the first questions: the AI arranges the first steps, and the student sees what was arranged.
const props = defineProps<{ steps: PlanCard[]; ask: boolean; answers: { km: string; en: string }[] }>()
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const IMAGES: Record<string, string> = { skill: 'practice', course: 'courses' }
const working = ref(props.ask)
const planned = computed(() => props.steps.some(step => step.ai))
const title = computed(() => (working.value ? t('E-LMS AI កំពុងរៀបចំផែនការរបស់អ្នក', 'E-LMS AI is arranging your plan') : t('ផែនការរបស់អ្នករួចរាល់ហើយ', 'Your plan is ready')))
const about = computed(() => {
  if (working.value) return t('ប្រើពេលប៉ុន្មានវិនាទី', 'This takes a few seconds')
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
    <div class="relative grid size-[92px] place-items-center rounded-full bg-(--d-panel)" aria-hidden="true">
      <span class="absolute inset-0 rounded-full border-4 border-(--d-raised)"></span>
      <span v-if="working" class="nav-motion absolute inset-0 animate-spin rounded-full border-4 border-transparent border-t-(--d-accent)"></span>
      <img :src="'/images/duo/ai.svg'" alt="" width="46" height="46" class="size-[46px]" />
    </div>
    <div class="mt-5 text-center" role="status" aria-live="polite" data-ready :data-state="working ? 'working' : planned ? 'ai' : 'rules'">
      <h1 class="text-[24px] font-medium leading-[1.5] sm:text-[30px]">{{ title }}</h1>
      <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ about }}</p>
    </div>
    <ul class="mt-5 flex flex-wrap justify-center gap-2" :aria-label="t('ចម្លើយរបស់អ្នក', 'Your answers')"><li v-for="answer in answers" :key="answer.en" class="rounded-full border border-(--d-line) bg-(--d-panel) px-4 py-1.5 text-sm leading-relaxed">{{ t(answer.km, answer.en) }}</li></ul>

    <ol v-if="!working" class="mt-7 grid w-full max-w-[920px] gap-3 md:grid-cols-2" data-steps>
      <li v-for="(step, index) in steps" :key="step.href" class="min-w-0">
        <Link :href="step.href" class="flex min-h-[76px] min-w-0 items-center gap-4 rounded-[24px] border border-(--d-line) bg-(--d-panel) px-5 py-3 hover:border-(--d-line-strong)" :data-step="step.kind">
          <span class="w-5 shrink-0 text-center text-[20px] font-light tabular-nums text-(color:--d-muted)">{{ index + 1 }}</span>
          <img :src="step.code ? labImage(step.code) : `/images/duo/${IMAGES[step.kind] ?? step.kind}.svg`" alt="" width="40" height="40" class="size-10 shrink-0" />
          <span class="min-w-0 flex-1"><span class="block text-[16px] leading-relaxed [overflow-wrap:anywhere]">{{ t(step.km, step.en) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(step.why.km, step.why.en) }}</span></span>
          <ArrowRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
        </Link>
      </li>
    </ol>

    <div class="mt-8 flex w-full max-w-[460px] flex-col items-center gap-2">
      <Link v-if="!working" href="/student/dashboard" class="dash-solid h-12 w-full px-8 text-[15px]" data-open>{{ t('បើកផ្ទាំងគ្រប់គ្រង', 'Open my dashboard') }}</Link>
      <Link v-if="working" href="/student/dashboard" class="inline-flex h-11 items-center px-4 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" data-skip>{{ t('មិនរង់ចាំ បើកផ្ទាំងគ្រប់គ្រង', 'Open the dashboard without waiting') }}</Link>
      <Link v-else href="/welcome" class="inline-flex h-11 items-center px-4 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" data-change>{{ t('កែចម្លើយ', 'Change answers') }}</Link>
    </div>
  </WelcomeShell>
</template>
