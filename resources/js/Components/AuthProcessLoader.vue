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
    logoUrl: '/images/logo.png',
    lang: 'km',
    mode: 'login',
    provider: 'general',
  }
)

const emit = defineEmits<{
  (e: 'retry'): void
}>()

const RADIUS = 62
const CX = 72
const CY = 72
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
  // Registration / password flows are email-based — never default to Telegram.
  return props.mode === 'register' ? 'email' : 'telegram'
})

const PROVIDER_COLOR: Record<ProviderKey, { ring: string; ring2: string; ringDark?: string; ring2Dark?: string; glow: string }> = {
  google: { ring: '#4285F4', ring2: '#34A853', ringDark: '#6ea8ff', ring2Dark: '#3fce6b', glow: 'rgba(66,133,244,0.16)' },
  github: { ring: '#374151', ring2: '#6b7280', ringDark: '#e5e7eb', ring2Dark: '#9ca3af', glow: 'rgba(107,114,128,0.18)' },
  email: { ring: '#7045F5', ring2: '#9b7bff', ringDark: '#a78bff', ring2Dark: '#c4b5fd', glow: 'rgba(112,69,245,0.16)' },
  phone: { ring: '#0891b2', ring2: '#22d3ee', ringDark: '#22d3ee', ring2Dark: '#67e8f9', glow: 'rgba(8,145,178,0.16)' },
  telegram: { ring: '#229ed9', ring2: '#2aabee', ringDark: '#4fc0f5', ring2Dark: '#81d4fa', glow: 'rgba(34,158,217,0.16)' },
}

const providerColor = computed(() => PROVIDER_COLOR[detectedProvider.value])

const rootVars = computed(() => {
  const c = providerColor.value
  return {
    '--apl-ring': c.ring,
    '--apl-ring2': c.ring2,
    '--apl-ring-d': c.ringDark ?? c.ring,
    '--apl-ring2-d': c.ring2Dark ?? c.ring2,
    '--apl-glow': c.glow,
  } as Record<string, string>
})

const clampedProgress = computed(() => Math.min(100, Math.max(0, progress.value)))

const strokeDashoffset = computed(() => CIRCUMFERENCE * (1 - clampedProgress.value / 100))

// Glowing tip that sits exactly at the end of the progress arc.
const tipPos = computed(() => {
  const angle = ((clampedProgress.value / 100) * 360 - 90) * (Math.PI / 180)
  return {
    x: CX + RADIUS * Math.cos(angle),
    y: CY + RADIUS * Math.sin(angle),
  }
})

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

const startPhases = () => {
  progress.value = 6
  targetProgress.value = 6
  phaseTimers.forEach((t) => clearTimeout(t))
  phaseTimers = []
  phaseTimers.push(setTimeout(() => { targetProgress.value = 28 }, 400))
  phaseTimers.push(setTimeout(() => { targetProgress.value = 65 }, 1600))
  phaseTimers.push(setTimeout(() => { targetProgress.value = 96 }, 3000))
  // Never look frozen: if no success arrives, creep to 98% with motion.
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
    class="apl-root relative w-full max-w-[424px] mx-auto px-3 sm:px-0 select-none"
    :class="{ 'apl-success': isVisualSuccess, 'apl-error': hasFailed }"
    :style="rootVars"
  >
    <!-- Ambient radial glow behind the card -->
    <div
      class="apl-glow absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-[460px] h-[460px] max-w-none rounded-full pointer-events-none"
      aria-hidden="true"
    ></div>

    <main
      class="apl-card relative z-10 w-full rounded-[28px] border border-zinc-200/80 dark:border-white/[0.09] bg-white/95 dark:bg-[#141519]/95 backdrop-blur-2xl shadow-[0_24px_60px_-15px_rgba(15,23,42,0.14),0_2px_10px_rgba(15,23,42,0.04)] dark:shadow-[0_28px_70px_-15px_rgba(0,0,0,0.75)] px-6 pt-6 pb-6 sm:px-7 flex flex-col items-center text-center overflow-hidden"
      role="status"
      aria-live="polite"
      :aria-valuenow="Math.round(clampedProgress)"
      aria-valuemin="0"
      aria-valuemax="100"
    >
      <!-- Provider-tinted top accent line & subtle top sheen -->
      <div class="apl-accent-line absolute inset-x-12 top-0 h-[3px] rounded-b-full" aria-hidden="true"></div>
      <div class="apl-top-sheen absolute inset-x-0 top-0 h-24 pointer-events-none" aria-hidden="true"></div>

      <!-- ── Top Channel Pill ──────────────────────────── -->
      <div class="relative z-10 mb-5 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-zinc-100/90 dark:bg-white/[0.06] border border-zinc-200/80 dark:border-white/[0.08] text-[11px] font-semibold text-zinc-600 dark:text-zinc-300">
        <span
          class="w-2 h-2 rounded-full shrink-0"
          :class="hasFailed ? 'bg-red-500' : isVisualSuccess ? 'bg-emerald-500' : 'apl-live-dot'"
          aria-hidden="true"
        ></span>
        <span>{{ providerLabel }}</span>
      </div>

      <!-- ── Progress ring ─────────────────────────────── -->
      <div class="relative z-10 w-[158px] h-[158px] mb-5 flex items-center justify-center">
        <div v-if="isVisualSuccess" class="absolute -inset-3 rounded-full border-2 border-emerald-400/50 animate-ripple-out pointer-events-none" aria-hidden="true"></div>

        <svg class="absolute inset-0 w-full h-full -rotate-90 overflow-visible" viewBox="0 0 144 144" aria-hidden="true">
          <defs>
            <linearGradient id="aplGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" class="apl-stop-a" />
              <stop offset="100%" class="apl-stop-b" />
            </linearGradient>
            <filter id="aplGlow" x="-60%" y="-60%" width="220%" height="220%">
              <feGaussianBlur stdDeviation="3.2" result="blur" />
              <feMerge><feMergeNode in="blur" /><feMergeNode in="SourceGraphic" /></feMerge>
            </filter>
          </defs>
          <circle cx="72" cy="72" :r="RADIUS" fill="none" class="stroke-zinc-200/80 dark:stroke-white/[0.07]" stroke-width="6.5" />
          <circle
            cx="72" cy="72" :r="RADIUS" fill="none"
            stroke="url(#aplGrad)"
            stroke-width="6.5" stroke-linecap="round"
            :stroke-dasharray="CIRCUMFERENCE" :stroke-dashoffset="strokeDashoffset"
            class="apl-ring-progress transition-all duration-500 ease-out"
            style="filter: drop-shadow(0 0 6px var(--apl-cur))"
          />
          <g v-if="!isVisualSuccess && !hasFailed" class="transition-all duration-300 ease-out">
            <circle :cx="tipPos.x" :cy="tipPos.y" r="8" class="apl-tip-halo" filter="url(#aplGlow)" />
            <circle :cx="tipPos.x" :cy="tipPos.y" r="4.5" class="apl-tip-core" />
            <circle :cx="tipPos.x" :cy="tipPos.y" r="1.8" fill="#ffffff" />
          </g>
        </svg>

        <!-- Success spark burst -->
        <div v-if="isVisualSuccess" class="absolute inset-0 pointer-events-none z-20" aria-hidden="true">
          <span
            v-for="(s, idx) in [1, 2, 3, 4, 5, 6, 7, 8]"
            :key="idx"
            class="spark-particle"
            :style="{ '--tx': `${Math.cos((idx / 8) * Math.PI * 2) * 78}px`, '--ty': `${Math.sin((idx / 8) * Math.PI * 2) * 78}px`, '--sc': ['#10b981', '#34d399', '#22d3ee', '#fbbf24'][idx % 4], '--d': `${idx * 0.06}s` }"
          ></span>
        </div>

        <!-- Center disc -->
        <div
          class="relative z-10 w-[108px] h-[108px] rounded-full flex items-center justify-center border transition-all duration-500"
          :class="isVisualSuccess
            ? 'bg-gradient-to-br from-emerald-400 via-teal-500 to-blue-500 border-emerald-300/70 shadow-[0_12px_36px_rgba(16,185,129,0.42)] scale-105'
            : hasFailed
              ? 'bg-red-50 dark:bg-red-500/[0.08] border-red-200 dark:border-red-500/40 shadow-[0_12px_32px_rgba(239,68,68,0.22)]'
              : 'bg-gradient-to-b from-white to-zinc-50/90 dark:from-[#191b22] dark:to-[#111217] border-zinc-200/80 dark:border-white/[0.08] shadow-[0_10px_28px_rgba(15,23,42,0.08),inset_0_1px_0_rgba(255,255,255,0.9)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.55)]'"
        >
          <svg v-if="isVisualSuccess" class="w-12 h-12 text-white drop-shadow-[0_2px_6px_rgba(0,0,0,0.25)]" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path d="M12 24.5L20.5 33L36 16" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" class="checkmark-path" />
          </svg>
          <svg v-else-if="hasFailed" class="w-11 h-11 text-red-500 dark:text-red-400" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path d="M14 14L34 34M34 14L14 34" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="error-cross-path" />
          </svg>
          <div v-else class="flex flex-col items-center justify-center leading-none">
            <div class="flex items-baseline tabular-nums">
              <span class="apl-percent text-[33px] font-extrabold tracking-tight">{{ Math.round(clampedProgress) }}</span>
              <span class="apl-percent text-xs font-bold ml-0.5 opacity-75">%</span>
            </div>
            <span class="mt-1 text-[9.5px] font-semibold tracking-wide text-zinc-400 dark:text-zinc-500">
              {{ props.lang === 'km' ? 'កំពុងភ្ជាប់' : 'SYNCING' }}
            </span>
          </div>

          <!-- Provider badge overlapping the disc -->
          <div
            v-if="!isVisualSuccess && !hasFailed"
            class="apl-badge absolute -bottom-1 -right-1 w-9 h-9 rounded-full bg-white dark:bg-[#1e2028] border-2 border-zinc-100 dark:border-[#141519] ring-1 ring-zinc-200/80 dark:ring-white/15 shadow-[0_6px_16px_rgba(15,23,42,0.16)] flex items-center justify-center"
            aria-hidden="true"
          >
            <svg v-if="detectedProvider === 'google'" class="w-[18px] h-[18px]" viewBox="0 0 24 24">
              <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
              <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
              <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
              <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
            <svg v-else-if="detectedProvider === 'github'" class="w-[18px] h-[18px] fill-zinc-700 dark:fill-white" viewBox="0 0 24 24" aria-hidden="true">
              <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/>
            </svg>
            <svg v-else-if="detectedProvider === 'email'" class="w-[18px] h-[18px] text-[#7045F5] dark:text-[#a78bff]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect width="20" height="16" x="2" y="4" rx="2" />
              <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
            </svg>
            <svg v-else-if="detectedProvider === 'phone'" class="w-[17px] h-[17px] text-cyan-600 dark:text-cyan-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
            </svg>
            <svg v-else class="w-[18px] h-[18px] fill-[#229ed9]" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.49-.15-.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/>
            </svg>
          </div>
        </div>
      </div>

      <!-- ── Headings ──────────────────────────────────── -->
      <div class="w-full flex flex-col items-center mb-5">
        <h3
          class="text-[17px] font-bold leading-[1.65] tracking-tight flex items-center justify-center gap-1 transition-colors duration-300"
          :class="hasFailed ? 'text-red-600 dark:text-red-400' : isVisualSuccess ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-900 dark:text-white'"
        >
          <span>{{ cleanTitle }}</span>
          <span v-if="!isVisualSuccess && !hasFailed" class="apl-dots inline-flex items-end gap-[3px] pb-[7px]" aria-hidden="true">
            <span class="apl-dot"></span><span class="apl-dot" style="animation-delay: 0.18s"></span><span class="apl-dot" style="animation-delay: 0.36s"></span>
          </span>
        </h3>
        <p
          class="mt-0.5 text-[12.5px] leading-[1.75] font-medium text-balance px-1 transition-colors duration-300"
          :class="hasFailed ? 'text-red-500 dark:text-red-400' : 'text-zinc-500 dark:text-zinc-400'"
        >
          {{ displaySubtitle }}
        </p>
      </div>

      <!-- ── Slim progress bar ─────────────────────────── -->
      <div v-if="!hasFailed" class="w-full h-2 rounded-full bg-zinc-100 dark:bg-white/[0.07] shadow-inner overflow-hidden mb-5" role="progressbar" :aria-valuenow="Math.round(clampedProgress)" aria-valuemin="0" aria-valuemax="100">
        <div
          class="apl-bar h-full rounded-full relative overflow-hidden transition-all duration-500 ease-out"
          :style="{ width: `${Math.round(clampedProgress)}%` }"
        >
          <div class="absolute inset-0 animate-shimmer-sweep pointer-events-none" aria-hidden="true"></div>
        </div>
      </div>
      <div v-else class="w-full h-2 rounded-full bg-red-100 dark:bg-red-500/15 overflow-hidden mb-5" aria-hidden="true">
        <div class="h-full w-full bg-red-400/70 dark:bg-red-500/60"></div>
      </div>

      <!-- ── Steps pipeline ────────────────────────────── -->
      <div class="w-full rounded-2xl border border-zinc-200/80 dark:border-white/[0.08] bg-zinc-50/75 dark:bg-white/[0.025] p-2 mb-5 text-left space-y-1">
        <div
          v-for="(st, idx) in stepStatus"
          :key="idx"
          class="flex items-center gap-3 px-2.5 py-2.5 rounded-xl transition-all duration-300"
          :class="st.status === 'running'
            ? 'bg-white dark:bg-white/[0.06] shadow-[0_2px_10px_rgba(15,23,42,0.06)] dark:shadow-none ring-1 ring-zinc-200/80 dark:ring-white/10'
            : ''"
        >
          <div class="relative shrink-0 w-7 flex justify-center self-stretch">
            <span
              v-if="idx < stepStatus.length - 1"
              class="absolute top-[28px] left-1/2 -translate-x-1/2 bottom-[-20px] w-[2px] rounded-full transition-colors duration-500"
              :class="st.status === 'done' ? 'bg-emerald-400/75 dark:bg-emerald-500/50' : 'bg-zinc-200/90 dark:bg-white/10'"
              aria-hidden="true"
            ></span>
            <span
              class="relative z-10 w-[26px] h-[26px] rounded-full flex items-center justify-center transition-all duration-300 shrink-0"
              :class="st.status === 'done'
                ? 'bg-emerald-500 text-white shadow-[0_4px_12px_rgba(16,185,129,0.38)]'
                : st.status === 'running'
                  ? 'bg-white dark:bg-[#1c1e24] border border-zinc-200 dark:border-white/15 shadow-xs'
                  : 'bg-white dark:bg-white/[0.04] border border-zinc-200/80 dark:border-white/[0.08]'"
            >
              <svg v-if="st.status === 'done'" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
              </svg>
              <span v-else-if="st.status === 'running'" class="apl-spinner w-[14px] h-[14px] rounded-full border-2 border-zinc-200 dark:border-white/15 animate-spin-fast" aria-hidden="true"></span>
              <span v-else class="w-[5px] h-[5px] rounded-full bg-zinc-300 dark:bg-white/25" aria-hidden="true"></span>
            </span>
          </div>
          <span
            class="flex-1 min-w-0 text-[12.5px] leading-[1.65] truncate transition-colors duration-300"
            :class="st.status === 'done'
              ? 'text-zinc-800 dark:text-zinc-100 font-semibold'
              : st.status === 'running'
                ? 'apl-running-label font-semibold'
                : 'text-zinc-400 dark:text-zinc-500 font-medium'"
          >
            {{ st.title }}
          </span>
          <span
            v-if="st.status === 'done'"
            class="text-[10px] leading-none px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/25 font-bold shrink-0"
          >
            {{ props.lang === 'km' ? 'រួចរាល់' : 'Done' }}
          </span>
          <span
            v-else-if="st.status === 'running'"
            class="text-[10px] leading-none px-2.5 py-1 rounded-full font-bold shrink-0 apl-running-pill"
          >
            {{ props.lang === 'km' ? 'កំពុងដំណើរការ' : 'Processing' }}
          </span>
        </div>
      </div>

      <!-- ── Retry (error state) ───────────────────────── -->
      <button
        v-if="hasFailed"
        type="button"
        class="w-full h-11 mb-5 rounded-xl bg-gradient-to-r from-red-600 to-red-500 hover:from-red-500 hover:to-red-400 text-white font-semibold text-sm flex items-center justify-center gap-2 shadow-lg shadow-red-500/25 active:scale-[0.99] transition-all cursor-pointer"
        @click="emit('retry')"
      >
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 4v6h6M23 20v-6h-6"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
        <span>{{ props.lang === 'km' ? 'ព្យាយាមម្តងទៀត' : 'Try Again' }}</span>
      </button>

      <!-- ── Secure gateway pill ───────────────────────── -->
      <div
        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] font-semibold border transition-all duration-500"
        :class="isVisualSuccess
          ? 'bg-emerald-50 border-emerald-200/80 text-emerald-700 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300'
          : 'bg-zinc-50 dark:bg-white/[0.04] border-zinc-200/90 dark:border-white/[0.08] text-zinc-500 dark:text-zinc-400'"
      >
        <svg class="w-3.5 h-3.5 text-emerald-500 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
          <path d="M7 11V7a5 5 0 0 1 10 0v4" />
        </svg>
        <span>{{ isVisualSuccess ? (props.lang === 'km' ? 'ផ្ទៀងផ្ទាត់រួចរាល់ 100%' : 'Verified 100%') : 'SPI Secure Gateway · TLS 1.3' }}</span>
      </div>
    </main>
  </div>
</template>

<style>
/* Provider colour tokens — light values by default, dark values under .dark */
.apl-root {
  --apl-cur: var(--apl-ring);
  --apl-cur2: var(--apl-ring2);
}
.dark .apl-root {
  --apl-cur: var(--apl-ring-d);
  --apl-cur2: var(--apl-ring2-d);
}
.apl-success {
  --apl-cur: #10b981;
  --apl-cur2: #0ea5e9;
  --apl-glow: rgba(16, 185, 129, 0.2);
}
.apl-error {
  --apl-cur: #ef4444;
  --apl-cur2: #f97316;
  --apl-glow: rgba(239, 68, 68, 0.16);
}

.apl-glow {
  background: radial-gradient(closest-side, var(--apl-glow), transparent 72%);
  animation: apl-breathe 4.5s ease-in-out infinite;
  transition: background 0.6s ease;
}

.apl-card {
  animation: apl-enter 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.apl-error .apl-card { animation: apl-enter 0.45s cubic-bezier(0.16, 1, 0.3, 1) both, apl-shake 0.5s ease-in-out 0.1s; }

.apl-accent-line {
  background: linear-gradient(90deg, transparent, var(--apl-cur), var(--apl-cur2), transparent);
  opacity: 0.9;
  transition: background 0.5s ease;
}
.apl-top-sheen {
  background: radial-gradient(60% 100% at 50% 0%, var(--apl-glow), transparent 100%);
  opacity: 0.65;
  transition: background 0.5s ease;
}
.apl-live-dot {
  background: var(--apl-cur);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--apl-cur) 22%, transparent);
  animation: apl-pulse 1.8s ease-in-out infinite;
}
@keyframes apl-pulse {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.18); opacity: 0.72; }
}

.apl-stop-a { stop-color: var(--apl-cur); transition: stop-color 0.5s ease; }
.apl-stop-b { stop-color: var(--apl-cur2); transition: stop-color 0.5s ease; }
.apl-tip-halo { fill: var(--apl-cur); opacity: 0.35; transition: fill 0.5s ease; }
.apl-tip-core { fill: var(--apl-cur); transition: fill 0.5s ease; }

.apl-percent { color: var(--apl-cur); transition: color 0.5s ease; }
.apl-running-label { color: var(--apl-cur); transition: color 0.5s ease; }
.apl-running-pill {
  background: color-mix(in srgb, var(--apl-cur) 12%, transparent);
  color: var(--apl-cur);
  transition: all 0.4s ease;
}
.apl-spinner { border-top-color: var(--apl-cur) !important; }

.apl-bar {
  background: linear-gradient(90deg, var(--apl-cur), var(--apl-cur2));
  box-shadow: 0 0 12px var(--apl-glow);
  transition: background 0.5s ease;
}
.apl-bar > div {
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
}

.apl-badge { animation: apl-badge-float 4s ease-in-out infinite; }

.apl-dot {
  width: 5px; height: 5px; border-radius: 50%;
  background: var(--apl-cur);
  animation: apl-dot-bounce 1.2s ease-in-out infinite;
}

@keyframes apl-enter {
  from { opacity: 0; transform: translateY(14px) scale(0.97); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes apl-breathe {
  0%, 100% { transform: translate(-50%, -50%) scale(0.94); opacity: 0.7; }
  50% { transform: translate(-50%, -50%) scale(1.06); opacity: 1; }
}
@keyframes apl-badge-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-3px); }
}
@keyframes apl-dot-bounce {
  0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
  30% { transform: translateY(-4px); opacity: 1; }
}
@keyframes apl-shake {
  0%, 100% { transform: translateX(0); }
  20%, 60% { transform: translateX(-6px); }
  40%, 80% { transform: translateX(6px); }
}

@keyframes shimmer-sweep {
  0% { transform: translateX(-120%); }
  100% { transform: translateX(240%); }
}
.animate-shimmer-sweep { animation: shimmer-sweep 2.2s infinite linear; }

@keyframes ripple-out {
  0% { transform: scale(0.92); opacity: 0.9; }
  100% { transform: scale(1.35); opacity: 0; }
}
.animate-ripple-out { animation: ripple-out 1.1s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

@keyframes draw-checkmark { to { stroke-dashoffset: 0; } }
.checkmark-path {
  stroke-dasharray: 44;
  stroke-dashoffset: 44;
  animation: draw-checkmark 0.7s cubic-bezier(0.35, 0, 0.25, 1) 0.1s forwards;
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

@keyframes burst-particle {
  0% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
  100% { transform: translate(calc(-50% + var(--tx)), calc(-50% + var(--ty))) scale(0); opacity: 0; }
}
.spark-particle {
  position: absolute;
  top: 50%; left: 50%;
  width: 5px; height: 5px;
  border-radius: 50%;
  background-color: var(--sc);
  box-shadow: 0 0 8px var(--sc);
  animation: burst-particle 0.9s cubic-bezier(0.16, 1, 0.3, 1) var(--d) forwards;
}

@keyframes spin-fast { to { transform: rotate(360deg); } }
.animate-spin-fast { animation: spin-fast 0.7s linear infinite; }

@media (prefers-reduced-motion: reduce) {
  .apl-glow, .apl-badge, .apl-dot, .animate-shimmer-sweep,
  .animate-ripple-out, .spark-particle, .animate-spin-fast,
  .checkmark-path, .error-cross-path { animation: none !important; }
  .apl-card { animation: none !important; }
}
</style>
