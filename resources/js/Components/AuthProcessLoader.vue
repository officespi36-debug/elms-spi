<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'

const props = withDefaults(
  defineProps<{
    isSuccess?: boolean
    isError?: boolean
    errorMessage?: string
    title?: string
    subtitle?: string
    logoUrl?: string
    lang?: 'km' | 'en'
    mode?: 'login' | 'register' | 'otp' | 'reset'
    provider?: 'google' | 'telegram' | 'github' | 'email' | 'phone' | 'general'
  }>(),
  {
    isSuccess: false,
    isError: false,
    errorMessage: '',
    title: '',
    subtitle: '',
    logoUrl: '/images/elms-logo.svg',
    lang: 'km',
    mode: 'login',
    provider: 'general',
  }
)

const emit = defineEmits<{
  (e: 'retry'): void
}>()

const RADIUS = 54
const CIRCUMFERENCE = 2 * Math.PI * RADIUS
const MIN_LOADING_MS = 1400

const progress = ref(6)
const targetProgress = ref(6)
let rafId: number | null = null
let phaseTimers: any[] = []
let successLockTimer: any = null

const mountTime = ref(Date.now())
const isVisualSuccess = ref(false)
const hasFailed = ref(false)

const currentTitle = ref('')
const currentSubtitle = ref('')

type ProviderKey = 'google' | 'telegram' | 'github' | 'email' | 'phone'

const detectedProvider = computed<ProviderKey>(() => {
  if (props.provider && props.provider !== 'general') {
    return props.provider as ProviderKey
  }
  const text = `${props.title || ''} ${props.subtitle || ''}`.toLowerCase()
  if (text.includes('google') || text.includes('ហ្គូហ្គល')) return 'google'
  if (text.includes('github') || text.includes('ហ្គីតហាប់')) return 'github'
  if (text.includes('telegram') || text.includes('តេឡេក្រាម')) return 'telegram'
  if (text.includes('phone') || text.includes('ទូរស័ព្ទ')) return 'phone'
  if (text.includes('email') || text.includes('អុីមែល') || text.includes('អ៊ីមែល')) return 'email'
  return props.mode === 'register' ? 'email' : 'telegram'
})

const PROVIDER_PALETTE: Record<ProviderKey, { primary: string; secondary: string }> = {
  google: { primary: '#3b82f6', secondary: '#38bdf8' },
  github: { primary: '#6366f1', secondary: '#a855f7' },
  email: { primary: '#7045F5', secondary: '#a78bfa' },
  phone: { primary: '#06b6d4', secondary: '#38bdf8' },
  telegram: { primary: '#229ed9', secondary: '#38bdf8' },
}

const providerPalette = computed(() => PROVIDER_PALETTE[detectedProvider.value])

const rootVars = computed(() => ({
  '--apl-color': providerPalette.value.primary,
  '--apl-color2': providerPalette.value.secondary,
}))

const clampedProgress = computed(() => Math.min(100, Math.max(0, progress.value)))
const strokeDashoffset = computed(() => CIRCUMFERENCE * (1 - clampedProgress.value / 100))

const steps = computed(() => {
  const km = props.lang === 'km'
  if (props.mode === 'register') {
    return [
      { title: km ? 'បង្កើតទិន្នន័យសម្គាល់' : 'Identity Generation', done: 30, run: 0 },
      { title: km ? 'ផ្ទៀងផ្ទាត់សុវត្ថិភាព' : 'Security Verification', done: 65, run: 30 },
      { title: km ? 'រៀបចំគណនីសិក្សា' : 'Workspace Setup', done: 95, run: 65 },
    ]
  }
  switch (detectedProvider.value) {
    case 'google':
      return [
        { title: km ? 'តភ្ជាប់សេវាកម្ម Google Cloud' : 'Connect Google Cloud', done: 25, run: 0 },
        { title: km ? 'ផ្ទៀងផ្ទាត់គណនី Google OAuth' : 'Verify Google OAuth', done: 65, run: 25 },
        { title: km ? 'រៀបចំផ្ទាំងគ្រប់គ្រង E-LMS' : 'Initialize E-LMS Session', done: 95, run: 65 },
      ]
    case 'github':
      return [
        { title: km ? 'តភ្ជាប់សេវាកម្ម GitHub API' : 'Connect GitHub API', done: 25, run: 0 },
        { title: km ? 'ផ្ទៀងផ្ទាត់គណនី GitHub' : 'Verify GitHub Account', done: 65, run: 25 },
        { title: km ? 'រៀបចំផ្ទាំងគ្រប់គ្រង E-LMS' : 'Initialize E-LMS Session', done: 95, run: 65 },
      ]
    case 'email':
      return [
        { title: km ? 'ផ្ញើលេខកូដ OTP ទៅកាន់អ៊ីមែល' : 'Send Email OTP', done: 28, run: 0 },
        { title: km ? 'ផ្ទៀងផ្ទាត់លេខកូដសម្ងាត់' : 'Verify OTP Code', done: 65, run: 28 },
        { title: km ? 'បង្កើត Session សុវត្ថិភាព' : 'Create Secure Session', done: 95, run: 65 },
      ]
    case 'phone':
      return [
        { title: km ? 'ទទួលបានលេខកូដ OTP' : 'Receive OTP Code', done: 28, run: 0 },
        { title: km ? 'ផ្ទៀងផ្ទាត់លេខទូរស័ព្ទ' : 'Verify Phone Number', done: 65, run: 28 },
        { title: km ? 'បង្កើត Session សុវត្ថិភាព' : 'Create Secure Session', done: 95, run: 65 },
      ]
    default:
      return [
        { title: km ? 'ទទួលបានលេខកូដ OTP' : 'Receive OTP Code', done: 28, run: 0 },
        { title: km ? 'ផ្ទៀងផ្ទាត់គណនី Telegram' : 'Verify Telegram Account', done: 65, run: 28 },
        { title: km ? 'បង្កើត Session សុវត្ថិភាព' : 'Create Secure Session', done: 95, run: 65 },
      ]
  }
})

const stepStatus = computed(() =>
  steps.value.map((s) => ({
    title: s.title,
    status: clampedProgress.value >= s.done ? 'done' : clampedProgress.value > s.run ? 'running' : 'pending',
  }))
)

const completedSteps = computed(() => stepStatus.value.filter((step) => step.status === 'done').length)
const stepSectionLabel = computed(() => (props.lang === 'km' ? 'ដំណាក់កាលផ្ទៀងផ្ទាត់' : 'VERIFICATION'))
const stepCounterLabel = computed(() => `${completedSteps.value}/${steps.value.length}`)
const secureConnectionLabel = computed(() => (props.lang === 'km' ? 'ការតភ្ជាប់មានសុវត្ថិភាព' : 'Secure connection'))

const startPhases = () => {
  progress.value = 6
  targetProgress.value = 6
  phaseTimers.forEach((t) => clearTimeout(t))
  phaseTimers = []
  phaseTimers.push(setTimeout(() => { targetProgress.value = 28 }, 400))
  phaseTimers.push(setTimeout(() => { targetProgress.value = 65 }, 1600))
  phaseTimers.push(setTimeout(() => { targetProgress.value = 96 }, 3000))
  phaseTimers.push(setTimeout(() => { if (!isVisualSuccess.value && !hasFailed.value) targetProgress.value = 98 }, 5200))
}

const triggerVisualSuccess = () => {
  const elapsed = Date.now() - mountTime.value
  const waitMs = Math.max(0, MIN_LOADING_MS - elapsed)
  successLockTimer = setTimeout(() => {
    targetProgress.value = 100
    isVisualSuccess.value = true
  }, waitMs)
}

const tick = () => {
  const cur = progress.value
  const tgt = targetProgress.value
  progress.value = Math.abs(tgt - cur) < 0.35 ? tgt : cur + (tgt - cur) * 0.14
  rafId = requestAnimationFrame(tick)
}

watch(
  () => props.isSuccess,
  (val) => {
    if (val) triggerVisualSuccess()
    else if (!isVisualSuccess.value) isVisualSuccess.value = false
  }
)

watch(
  () => props.isError,
  (val) => {
    if (val) {
      phaseTimers.forEach((t) => clearTimeout(t))
      if (successLockTimer) clearTimeout(successLockTimer)
      targetProgress.value = progress.value
      hasFailed.value = true
    } else {
      hasFailed.value = false
    }
  }
)

watch(
  () => props.title,
  (newTitle) => {
    if (!newTitle) return
    const isSuccessText = /ជោគជ័យ|Success|Granted/i.test(newTitle)
    if (isSuccessText && !isVisualSuccess.value) {
      currentSubtitle.value = props.subtitle || ''
    } else {
      currentTitle.value = newTitle
    }
  },
  { immediate: true }
)

watch(
  () => props.subtitle,
  (newSub) => {
    if (!newSub) return
    currentSubtitle.value = newSub
  },
  { immediate: true }
)

onMounted(() => {
  startPhases()
  rafId = requestAnimationFrame(tick)
  if (props.isSuccess) triggerVisualSuccess()
})

onUnmounted(() => {
  phaseTimers.forEach((t) => clearTimeout(t))
  if (successLockTimer) clearTimeout(successLockTimer)
  if (rafId) cancelAnimationFrame(rafId)
})

const providerLabel = computed(() => {
  const km = props.lang === 'km'
  switch (detectedProvider.value) {
    case 'google':
      return km ? 'គណនី Google OAuth' : 'Google OAuth'
    case 'github':
      return km ? 'គណនី GitHub OAuth' : 'GitHub OAuth'
    case 'email':
      return km ? 'អ៊ីមែល SPI E-LMS' : 'SPI Email Auth'
    case 'phone':
      return km ? 'លេខទូរស័ព្ទ OTP' : 'Phone OTP'
    default:
      return km ? 'គណនី Telegram' : 'Telegram Auth'
  }
})

const cleanTitle = computed(() => {
  const t = (isVisualSuccess.value
    ? props.lang === 'km' ? 'ផ្ទៀងផ្ទាត់ជោគជ័យ!' : 'Access Granted!'
    : currentTitle.value || (props.lang === 'km' ? 'កំពុងផ្ទៀងផ្ទាត់' : 'Verifying')) || ''
  return t.replace(/✨/g, '').replace(/(\.{2,}|…)+$/g, '').trim()
})

const displaySubtitle = computed(() => {
  if (hasFailed.value) {
    return props.errorMessage || (props.lang === 'km' ? 'លេខកូដ OTP មិនត្រឹមត្រូវ ឬបានផុតកំណត់សុពលភាព។' : 'Invalid or expired OTP code.')
  }
  if (currentSubtitle.value) return currentSubtitle.value
  if (isVisualSuccess.value) {
    return props.lang === 'km' ? 'សូមរង់ចាំមួយភ្លែត កំពុងនាំអ្នកទៅកាន់ Dashboard...' : 'Redirecting to your dashboard...'
  }
  return props.lang === 'km' ? 'សូមរង់ចាំមួយភ្លែត ប្រព័ន្ធកំពុងផ្ទៀងផ្ទាត់ និងបង្កើត Session សុវត្ថិភាព' : 'Please wait a moment while verifying...'
})
</script>

<template>
  <div
    class="apl-root relative w-full max-w-[390px] mx-auto select-none"
    :class="{ 'apl-success': isVisualSuccess, 'apl-error': hasFailed }"
    :style="rootVars"
  >
    <main
      class="apl-stage relative z-10 w-full flex flex-col items-center text-center"
      role="status"
      aria-live="polite"
      :aria-valuenow="Math.round(clampedProgress)"
      aria-valuemin="0"
      aria-valuemax="100"
    >
      <!-- ── Hero Logo + Luminous Progress Ring ─────────── -->
      <div class="relative z-10 w-[132px] h-[132px] mb-4 flex items-center justify-center">
        <!-- Soft ambient glow matching Login.vue -->
        <div class="apl-ambient-glow absolute inset-1 rounded-full blur-2xl pointer-events-none" aria-hidden="true"></div>
        <div
          v-if="isVisualSuccess"
          class="absolute -inset-2.5 rounded-full border-2 border-emerald-400/50 animate-ripple-out pointer-events-none"
          aria-hidden="true"
        ></div>

        <!-- Circular SVG Progress Ring -->
        <svg class="absolute inset-0 w-full h-full -rotate-90 overflow-visible" viewBox="0 0 128 128" aria-hidden="true">
          <defs>
            <linearGradient id="aplGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" class="apl-stop-a" />
              <stop offset="100%" class="apl-stop-b" />
            </linearGradient>
          </defs>
          <!-- Outer subtle dashed orbit -->
          <circle
            cx="64" cy="64" r="61"
            fill="none"
            class="stroke-zinc-300/60 dark:stroke-zinc-700/60 apl-orbit-spin"
            stroke-width="1"
            stroke-dasharray="3 6"
          />
          <!-- Base track -->
          <circle
            cx="64" cy="64" :r="RADIUS"
            fill="none"
            class="stroke-zinc-200/90 dark:stroke-zinc-800"
            stroke-width="5"
          />
          <!-- Active progress arc -->
          <circle
            cx="64" cy="64" :r="RADIUS"
            fill="none"
            stroke="url(#aplGrad)"
            stroke-width="5"
            stroke-linecap="round"
            :stroke-dasharray="CIRCUMFERENCE"
            :stroke-dashoffset="strokeDashoffset"
            class="apl-ring-progress transition-all duration-500 ease-out"
          />
        </svg>

        <!-- Center Logo Container -->
        <div class="relative z-10 w-[86px] h-[86px] rounded-full bg-white dark:bg-[#18181b] p-1 border border-zinc-200/90 dark:border-zinc-800 shadow-lg shadow-zinc-900/5 dark:shadow-black/50 flex items-center justify-center">
          <img
            v-if="!hasFailed"
            :src="props.logoUrl"
            alt="E-LMS"
            class="w-full h-full rounded-full object-cover"
            draggable="false"
          />
          <svg
            v-else
            class="w-10 h-10 text-red-500 drop-shadow-[0_4px_12px_rgba(239,68,68,0.4)]"
            viewBox="0 0 48 48"
            fill="none"
            aria-hidden="true"
          >
            <path d="M14 14L34 34M34 14L14 34" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="error-cross-path" />
          </svg>
        </div>

        <!-- Provider / Verified Floating Badge -->
        <div
          class="absolute z-20 right-[12px] bottom-[12px] w-8 h-8 rounded-full flex items-center justify-center shadow-md transition-all duration-300"
          :class="isVisualSuccess
            ? 'bg-emerald-500 text-white border-[2.5px] border-white dark:border-[#121214] shadow-emerald-500/30 scale-105'
            : hasFailed
              ? 'bg-red-500 text-white border-[2.5px] border-white dark:border-[#121214] shadow-red-500/30'
              : 'bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-700/90 shadow-zinc-900/10 dark:shadow-black/60'"
          :aria-label="isVisualSuccess ? 'Verified' : providerLabel"
        >
          <!-- Verified Check -->
          <svg v-if="isVisualSuccess" class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
          </svg>
          <!-- Error Exclamation -->
          <svg v-else-if="hasFailed" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6 6 18M6 6l12 12" />
          </svg>
          <!-- Google Icon -->
          <svg v-else-if="detectedProvider === 'google'" class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
          </svg>
          <!-- GitHub Icon -->
          <svg v-else-if="detectedProvider === 'github'" class="w-4 h-4 fill-zinc-900 dark:fill-white" viewBox="0 0 24 24" aria-hidden="true">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/>
          </svg>
          <!-- Email Icon -->
          <svg v-else-if="detectedProvider === 'email'" class="w-4 h-4 text-[#7045F5] dark:text-violet-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect width="20" height="16" x="2" y="4" rx="2"/>
            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
          </svg>
          <!-- Phone Icon -->
          <svg v-else-if="detectedProvider === 'phone'" class="w-4 h-4 text-cyan-600 dark:text-cyan-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect width="14" height="20" x="5" y="2" rx="2" ry="2"/>
            <path d="M12 18h.01"/>
          </svg>
          <!-- Telegram Icon -->
          <i v-else class="pi pi-telegram text-[15px] text-sky-500" aria-hidden="true"></i>
        </div>
      </div>

      <!-- ── Headings (Matching Login.vue typography) ───── -->
      <h1
        class="text-[22px] sm:text-2xl font-black tracking-tight leading-[1.4] transition-colors duration-300"
        :class="hasFailed
          ? 'text-red-600 dark:text-red-400'
          : isVisualSuccess
            ? 'bg-gradient-to-r from-emerald-600 via-teal-500 to-emerald-500 dark:from-emerald-300 dark:via-teal-200 dark:to-emerald-400 bg-clip-text text-transparent'
            : 'bg-gradient-to-r from-blue-600 via-indigo-600 to-sky-500 dark:from-white dark:via-zinc-100 dark:to-zinc-300 bg-clip-text text-transparent'"
      >
        {{ cleanTitle }}
      </h1>
      <p
        class="mt-1.5 mb-5 text-xs sm:text-[13px] leading-[1.65] font-medium text-balance max-w-[340px] transition-colors duration-300"
        :class="hasFailed ? 'text-red-500 dark:text-red-400' : 'text-slate-600 dark:text-zinc-400'"
      >
        {{ displaySubtitle }}
      </p>

      <!-- ── Verification Card (Login.vue Border-Beam Aesthetic) ── -->
      <div class="apl-panel-wrap relative w-full rounded-[28px] p-[1.5px] mb-5 shadow-[0_20px_50px_-14px_rgba(15,23,42,0.14)] dark:shadow-[0_24px_60px_-14px_rgba(0,0,0,0.68)]">
        <!-- Outer subtle animated beam on card border -->
        <div class="apl-panel-beam-track" aria-hidden="true">
          <div class="apl-panel-beam-spinner"></div>
        </div>

        <div class="relative z-10 w-full rounded-[26.5px] bg-white/95 dark:bg-[#16171b]/95 backdrop-blur-2xl p-4 sm:p-5 text-left shadow-[inset_0_1px_0_rgba(255,255,255,0.9)] dark:shadow-[inset_0_1px_0_rgba(255,255,255,0.07)]">
          <!-- Card Header: Provider & Live Progress -->
          <div class="flex items-center justify-between gap-2 px-1 mb-3">
            <div class="flex items-center gap-2 min-w-0">
              <span class="relative flex h-2 w-2 shrink-0">
                <span
                  v-if="!isVisualSuccess && !hasFailed"
                  class="apl-dot-ping absolute inline-flex h-full w-full rounded-full opacity-75 animate-ping"
                ></span>
                <span class="apl-dot-solid relative inline-flex rounded-full h-2 w-2"></span>
              </span>
              <span class="text-[11.5px] font-bold tracking-wide text-zinc-800 dark:text-zinc-100 truncate">
                {{ providerLabel }}
              </span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
              <span class="text-[10.5px] font-bold text-zinc-400 dark:text-zinc-500 tabular-nums">
                {{ stepSectionLabel }} {{ stepCounterLabel }}
              </span>
              <span class="apl-percent-pill px-2.5 py-0.5 rounded-full text-[11px] font-extrabold tabular-nums">
                {{ Math.round(clampedProgress) }}%
              </span>
            </div>
          </div>

          <!-- Linear Shimmer Progress Bar -->
          <div class="w-full h-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800/90 overflow-hidden mb-4">
            <div
              class="apl-bar-fill h-full rounded-full transition-all duration-500 ease-out relative overflow-hidden"
              :style="{ width: `${clampedProgress}%` }"
            >
              <div v-if="!isVisualSuccess && !hasFailed" class="apl-bar-shimmer absolute inset-0"></div>
            </div>
          </div>

          <!-- Steps Stack (Matching Login.vue button rows) -->
          <div class="space-y-2.5">
            <div
              v-for="(st, idx) in stepStatus"
              :key="idx"
              class="relative rounded-[18px] transition-all duration-300"
              :class="st.status === 'running'
                ? 'apl-step-beam-row'
                : st.status === 'done'
                  ? 'bg-zinc-50/90 dark:bg-[#1e2026]/85 border border-zinc-200/80 dark:border-white/[0.07]'
                  : 'bg-zinc-50/40 dark:bg-white/[0.02] border border-zinc-200/50 dark:border-white/[0.045]'"
            >
              <!-- Running Step Animated Border Beam -->
              <div v-if="st.status === 'running'" class="apl-row-beam-track" aria-hidden="true">
                <div class="apl-row-beam-spinner"></div>
                <div class="apl-row-beam-inner"></div>
              </div>

              <div class="relative z-10 flex items-center justify-between gap-2.5 px-3.5 py-3">
                <div class="flex items-center gap-2.5 min-w-0">
                  <!-- Step Status Icon -->
                  <span
                    class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition-all duration-300"
                    :class="st.status === 'done'
                      ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30'
                      : st.status === 'running'
                        ? 'apl-step-running-icon border'
                        : 'bg-zinc-100 dark:bg-zinc-800/80 text-zinc-400 dark:text-zinc-500 border border-zinc-200/80 dark:border-zinc-700/70'"
                  >
                    <svg v-if="st.status === 'done'" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                      <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                    <span
                      v-else-if="st.status === 'running'"
                      class="apl-spinner w-3 h-3 rounded-full border-2 border-zinc-200 dark:border-zinc-700 animate-spin-fast"
                      aria-hidden="true"
                    ></span>
                    <span v-else class="text-[10px] font-bold tabular-nums">{{ idx + 1 }}</span>
                  </span>

                  <!-- Step Label -->
                  <span
                    class="text-xs sm:text-[12.5px] leading-snug truncate transition-colors duration-300"
                    :class="st.status === 'done'
                      ? 'text-zinc-700 dark:text-zinc-200 font-semibold'
                      : st.status === 'running'
                        ? 'text-zinc-900 dark:text-white font-bold'
                        : 'text-zinc-400 dark:text-zinc-500 font-medium'"
                  >
                    {{ st.title }}
                  </span>
                </div>

                <!-- Right Status Pill -->
                <span
                  v-if="st.status === 'done'"
                  class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20"
                >
                  {{ props.lang === 'km' ? 'រួចរាល់' : 'Done' }}
                </span>
                <span
                  v-else-if="st.status === 'running'"
                  class="apl-active-tag shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full"
                >
                  {{ props.lang === 'km' ? 'កំពុងដំណើរការ' : 'Active' }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Retry Button (Error state — matches Login.vue CTA pill) ── -->
      <button
        v-if="hasFailed"
        type="button"
        class="w-full h-11 mb-4 rounded-full bg-gradient-to-r from-red-600 to-rose-500 hover:from-red-500 hover:to-rose-400 text-white font-semibold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-md shadow-red-500/25 active:scale-[0.99] transition-all cursor-pointer"
        @click="emit('retry')"
      >
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M1 4v6h6M23 20v-6h-6"/>
          <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/>
        </svg>
        <span>{{ props.lang === 'km' ? 'ព្យាយាមម្តងទៀត' : 'Try Again' }}</span>
      </button>

      <!-- ── Secure Gateway Pill (Matches Login.vue topbar pills) ── -->
      <div
        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/85 dark:bg-[#121214]/80 backdrop-blur-md border shadow-2xs text-[11px] font-semibold transition-all duration-300"
        :class="isVisualSuccess
          ? 'border-emerald-500/30 text-emerald-700 dark:text-emerald-300'
          : hasFailed
            ? 'border-red-500/30 text-red-600 dark:text-red-400'
            : 'border-zinc-200/90 dark:border-zinc-800 text-zinc-600 dark:text-zinc-400'"
      >
        <svg
          class="w-3.5 h-3.5 shrink-0"
          :class="hasFailed ? 'text-red-500' : 'text-emerald-500 dark:text-emerald-400'"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
          <path d="M7 11V7a5 5 0 0 1 10 0v4" />
        </svg>
        <span>
          {{ isVisualSuccess ? (props.lang === 'km' ? 'ផ្ទៀងផ្ទាត់រួចរាល់ 100%' : 'Verified 100%') : secureConnectionLabel }}
        </span>
        <span v-if="!hasFailed" class="w-1 h-1 rounded-full bg-zinc-300 dark:bg-zinc-600" aria-hidden="true"></span>
        <span v-if="!hasFailed" class="text-[10px] font-bold tracking-wider uppercase opacity-70">TLS</span>
      </div>
    </main>
  </div>
</template>

<style>
/* Provider colour tokens */
.apl-root {
  --apl-cur: var(--apl-color);
  --apl-cur2: var(--apl-color2);
}
.apl-success {
  --apl-cur: #10b981;
  --apl-cur2: #34d399;
}
.apl-error {
  --apl-cur: #ef4444;
  --apl-cur2: #f87171;
}

.apl-stage {
  animation: apl-enter 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.apl-error .apl-stage {
  animation: apl-enter 0.45s cubic-bezier(0.16, 1, 0.3, 1) both, apl-shake 0.5s ease-in-out 0.1s;
}

.apl-ambient-glow {
  background: radial-gradient(circle, color-mix(in srgb, var(--apl-cur) 28%, transparent) 0%, transparent 70%);
  animation: apl-breathe 3.2s ease-in-out infinite;
}

.apl-stop-a {
  stop-color: var(--apl-cur);
  transition: stop-color 0.5s ease;
}
.apl-stop-b {
  stop-color: var(--apl-cur2);
  transition: stop-color 0.5s ease;
}
.apl-ring-progress {
  filter: drop-shadow(0 0 6px color-mix(in srgb, var(--apl-cur) 45%, transparent));
}

.apl-orbit-spin {
  transform-origin: 64px 64px;
  animation: apl-spin-slow 24s linear infinite;
}

.apl-dot-ping,
.apl-dot-solid {
  background-color: var(--apl-cur);
}

.apl-percent-pill {
  color: var(--apl-cur);
  background: color-mix(in srgb, var(--apl-cur) 11%, transparent);
  border: 1px solid color-mix(in srgb, var(--apl-cur) 22%, transparent);
}

.apl-bar-fill {
  background: linear-gradient(90deg, var(--apl-cur), var(--apl-cur2));
}
.apl-bar-shimmer {
  background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.45) 50%, transparent 100%);
  animation: apl-shimmer 1.6s ease-in-out infinite;
}

.apl-step-running-icon {
  background: color-mix(in srgb, var(--apl-cur) 10%, transparent);
  border-color: color-mix(in srgb, var(--apl-cur) 30%, transparent);
}
.apl-spinner {
  border-top-color: var(--apl-cur) !important;
}
.apl-active-tag {
  color: var(--apl-cur);
  background: color-mix(in srgb, var(--apl-cur) 11%, transparent);
  border: 1px solid color-mix(in srgb, var(--apl-cur) 24%, transparent);
}

/* Outer Card Animated Border Beam (matches Login.vue) */
.apl-panel-wrap {
  isolation: isolate;
}
.apl-panel-beam-track {
  position: absolute;
  inset: 0;
  border-radius: 28px;
  overflow: hidden;
  pointer-events: none;
  z-index: 1;
}
.apl-panel-beam-track::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 28px;
  border: 1.5px solid #e4e4e7;
  z-index: 2;
}
html.dark .apl-panel-beam-track::before,
.dark .apl-panel-beam-track::before {
  border-color: rgba(255, 255, 255, 0.08);
}
.apl-panel-beam-spinner {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 580px;
  height: 580px;
  border-radius: 50%;
  transform: translate(-50%, -50%);
  background: conic-gradient(
    from 0deg,
    transparent 0deg,
    transparent 280deg,
    color-mix(in srgb, var(--apl-cur) 16%, transparent) 305deg,
    var(--apl-cur) 338deg,
    var(--apl-cur2) 354deg,
    #ffffff 358deg,
    transparent 360deg
  );
  animation: apl-beam-spin 7.5s linear infinite;
  will-change: transform;
  z-index: 3;
  opacity: 0.8;
}

/* Active Step Row Border Beam (matches Login.vue .border-beam-btn) */
.apl-step-beam-row {
  isolation: isolate;
}
.apl-row-beam-track {
  position: absolute;
  inset: 0;
  border-radius: 18px;
  overflow: hidden;
  pointer-events: none;
  z-index: 1;
}
.apl-row-beam-track::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 18px;
  border: 1px solid color-mix(in srgb, var(--apl-cur) 28%, #e4e4e7);
  z-index: 2;
}
html.dark .apl-row-beam-track::before,
.dark .apl-row-beam-track::before {
  border-color: color-mix(in srgb, var(--apl-cur) 28%, rgba(255, 255, 255, 0.08));
}
.apl-row-beam-spinner {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 460px;
  height: 460px;
  border-radius: 50%;
  transform: translate(-50%, -50%);
  background: conic-gradient(
    from 0deg,
    transparent 0deg,
    transparent 300deg,
    color-mix(in srgb, var(--apl-cur) 16%, transparent) 322deg,
    var(--apl-cur) 345deg,
    var(--apl-cur2) 355deg,
    #ffffff 358deg,
    transparent 360deg
  );
  animation: apl-beam-spin 5.5s linear infinite;
  will-change: transform;
  z-index: 3;
  opacity: 0.85;
}
.apl-row-beam-inner {
  position: absolute;
  inset: 1px;
  border-radius: 17px;
  background: #ffffff;
  z-index: 4;
}
html.dark .apl-row-beam-inner,
.dark .apl-row-beam-inner {
  background: #1f2128;
}

@keyframes apl-beam-spin {
  from { transform: translate(-50%, -50%) rotate(0deg); }
  to { transform: translate(-50%, -50%) rotate(360deg); }
}

@keyframes apl-spin-slow {
  to { transform: rotate(360deg); }
}

@keyframes apl-breathe {
  0%, 100% { opacity: 0.65; transform: scale(0.96); }
  50% { opacity: 1; transform: scale(1.06); }
}

@keyframes apl-shimmer {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}

@keyframes apl-enter {
  from { opacity: 0; transform: translateY(14px) scale(0.97); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}

@keyframes apl-shake {
  0%, 100% { transform: translateX(0); }
  20%, 60% { transform: translateX(-6px); }
  40%, 80% { transform: translateX(6px); }
}

@keyframes draw-cross {
  0% { stroke-dashoffset: 60; opacity: 0; }
  20% { opacity: 1; }
  100% { stroke-dashoffset: 0; }
}
.error-cross-path {
  stroke-dasharray: 60;
  stroke-dashoffset: 60;
  animation: draw-cross 0.5s ease-out forwards;
}

@keyframes ripple-out {
  0% { transform: scale(0.92); opacity: 0.9; }
  100% { transform: scale(1.35); opacity: 0; }
}
.animate-ripple-out {
  animation: ripple-out 1.1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes spin-fast {
  to { transform: rotate(360deg); }
}
.animate-spin-fast {
  animation: spin-fast 0.7s linear infinite;
}

@media (prefers-reduced-motion: reduce) {
  .animate-ripple-out,
  .animate-spin-fast,
  .apl-panel-beam-spinner,
  .apl-row-beam-spinner,
  .apl-orbit-spin,
  .apl-ambient-glow,
  .apl-bar-shimmer,
  .error-cross-path {
    animation: none !important;
  }
  .apl-stage {
    animation: none !important;
  }
  .apl-error .apl-stage {
    animation: apl-shake 0.5s ease-in-out 0.1s;
  }
}
</style>
