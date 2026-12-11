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

const RADIUS = 52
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

const detectedProvider = computed<'google' | 'telegram' | 'github' | 'email' | 'phone'>(() => {
  if (props.provider && props.provider !== 'general') {
    return props.provider as any
  }
  const text = `${props.title || ''} ${props.subtitle || ''}`.toLowerCase()
  if (text.includes('google') || text.includes('ហ្គូហ្គល')) return 'google'
  if (text.includes('github') || text.includes('ហ្គីតហាប់')) return 'github'
  if (text.includes('email') || text.includes('អុីមែល') || text.includes('អ៊ីមែល')) return 'email'
  if (text.includes('phone') || text.includes('ទូរស័ព្ទ')) return 'phone'
  return 'telegram'
})

const PROVIDER_COLOR = {
  google: { ring: '#4285F4', glow: 'from-blue-500/30 via-blue-400/15 to-blue-600/30', badge: 'bg-white text-blue-600 border-blue-200 shadow-[0_0_24px_rgba(66,133,244,0.45)]' },
  github: { ring: '#1f2937', glow: 'from-zinc-700/30 via-zinc-600/15 to-zinc-800/30', badge: 'bg-zinc-900 text-white border-zinc-700 shadow-[0_0_24px_rgba(0,0,0,0.55)]' },
  email: { ring: '#2563EB', glow: 'from-blue-500/30 via-blue-400/15 to-blue-600/30', badge: 'bg-blue-500 text-white border-blue-200 shadow-[0_0_24px_rgba(37,99,235,0.45)]' },
  phone: { ring: '#0088CC', glow: 'from-cyan-500/30 via-cyan-400/15 to-cyan-600/30', badge: 'bg-cyan-500 text-white border-cyan-200 shadow-[0_0_24px_rgba(6,182,212,0.45)]' },
  telegram: { ring: '#0088CC', glow: 'from-teal-500/30 via-teal-400/15 to-teal-600/30', badge: 'bg-[#0088CC] text-white border-[#0088CC]/40 shadow-[0_0_24px_rgba(0,136,204,0.45)]' },
} as const

const providerColor = computed(() => PROVIDER_COLOR[detectedProvider.value] ?? PROVIDER_COLOR.telegram)

const strokeDashoffset = computed(() => {
  const p = Math.min(100, Math.max(0, progress.value))
  return CIRCUMFERENCE * (1 - p / 100)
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
  if (detectedProvider.value === 'google') {
    return [
      { title: km ? 'តភ្ជាប់សេវាកម្ម Google Cloud' : 'Connect Google Cloud', done: 25, run: 0 },
      { title: km ? 'ផ្ទៀងផ្ទាត់គណនី Google OAuth' : 'Verify Google OAuth', done: 65, run: 25 },
      { title: km ? 'រៀបចំផ្ទាំងគ្រប់គ្រង E-LMS' : 'Initialize E-LMS Session', done: 95, run: 65 },
    ]
  }
  if (detectedProvider.value === 'github') {
    return [
      { title: km ? 'តភ្ជាប់សេវាកម្ម GitHub API' : 'Connect GitHub API', done: 25, run: 0 },
      { title: km ? 'ផ្ទៀងផ្ទាត់គណនី GitHub' : 'Verify GitHub Account', done: 65, run: 25 },
      { title: km ? 'រៀបចំផ្ទាំងគ្រប់គ្រង E-LMS' : 'Initialize E-LMS Session', done: 95, run: 65 },
    ]
  }
  if (detectedProvider.value === 'email') {
    return [
      { title: km ? 'ផ្ញើលេខកូដ OTP ទៅកាន់អ៊ីមែល' : 'Send Email OTP', done: 28, run: 0 },
      { title: km ? 'ផ្ទៀងផ្ទាត់លេខកូដសម្ងាត់' : 'Verify OTP Code', done: 65, run: 28 },
      { title: km ? 'បង្កើត Session សុវត្ថិភាព' : 'Create Secure Session', done: 95, run: 65 },
    ]
  }
  return [
    { title: km ? 'ទទួលបានលេខកូដ OTP' : 'Receive OTP Code', done: 28, run: 0 },
    { title: km ? 'ផ្ទៀងផ្ទាត់គណនី Telegram' : 'Verify Telegram Account', done: 65, run: 28 },
    { title: km ? 'បង្កើត Session សុវត្ថិភាព' : 'Create Secure Session', done: 95, run: 65 },
  ]
}).map ? steps : (() => {
  const raw: Array<{ title: string; done: number; run: number }> = []
  // placeholder, never reached
  return raw
})()

// Normalize steps into reactive status labels
const stepStatus = computed(() =>
  steps.value.map((s) => ({
    title: s.title,
    status: progress.value >= s.done ? 'done' : progress.value > s.run ? 'running' : 'pending',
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
  if (Math.abs(tgt - cur) < 0.35) {
    progress.value = tgt
  } else {
    progress.value = cur + (tgt - cur) * 0.14
  }
  rafId = requestAnimationFrame(tick)
}

watch(
  () => props.isSuccess,
  (val) => {
    if (val) {
      triggerVisualSuccess()
    } else if (!isVisualSuccess.value) {
      isVisualSuccess.value = false
    }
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
      // Title is applied on success visual below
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
  if (props.isSuccess) {
    triggerVisualSuccess()
  }
})

onUnmounted(() => {
  phaseTimers.forEach((t) => clearTimeout(t))
  if (successLockTimer) clearTimeout(successLockTimer)
  if (rafId) cancelAnimationFrame(rafId)
})

const cleanTitle = computed(() => {
  const t = (isVisualSuccess.value
    ? props.lang === 'km' ? 'ផ្ទៀងផ្ទាត់ជោគជ័យ! ✨' : 'Access Granted! ✨'
    : currentTitle.value || (props.lang === 'km' ? 'កំពុងផ្ទៀងផ្ទាត់' : 'Verifying...')) || ''
  return t.replace(/(\.{2,}|…)+$/g, '').trim()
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
  <div class="w-full max-w-md mx-auto flex flex-col items-center justify-center text-center py-6 px-4 select-none">
    <!-- Ambient glow -->
    <div
      :class="[
        'absolute -inset-1 w-[460px] h-[460px] rounded-full blur-[96px] pointer-events-none transition-all duration-1000',
        isVisualSuccess
          ? 'bg-emerald-400/25 dark:bg-emerald-500/35 animate-ambient-breathe'
          : hasFailed
            ? 'bg-red-500/12'
            : providerColor.value.glow + ' animate-ambient-breathe'
      ]"
    ></div>

    <main class="relative z-10 w-full flex flex-col items-center" role="status" aria-live="polite" :aria-valuenow="Math.round(progress)" aria-valuemin="0" aria-valuemax="100">

      <!-- Hero disc / ring -->
      <div v-if="!hasFailed" class="relative w-40 h-40 mb-5 flex items-center justify-center">
        <div v-if="isVisualSuccess" class="absolute -inset-4 rounded-full border-2 border-emerald-400/60 animate-ripple-out pointer-events-none"></div>
        <div
          :class="[
            'absolute -inset-2 rounded-full blur-2xl pointer-events-none transition-all duration-900',
            isVisualSuccess
              ? 'bg-gradient-to-tr from-emerald-400 via-teal-500 to-blue-500 scale-110'
              : providerColor.value.glow
          ]"
        ></div>

        <svg class="absolute inset-0 w-full h-full pointer-events-none -rotate-90 overflow-visible" viewBox="0 0 120 120">
          <defs>
            <linearGradient id="orbitGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" :stop-color="providerColor.value.ring" />
              <stop offset="60%" stop-color="#2bf5b0" />
              <stop offset="100%" stop-color="#00b87a" />
            </linearGradient>
          </defs>
          <circle cx="60" cy="60" :r="RADIUS" fill="none" class="stroke-zinc-200/90 dark:stroke-white/[0.07]" stroke-width="3.5" />
          <circle
            cx="60" cy="60" :r="RADIUS" fill="none"
            :stroke="isVisualSuccess ? '#2bf5b0' : `url(#orbitGrad)`"
            stroke-width="4" stroke-linecap="round"
            :stroke-dasharray="CIRCUMFERENCE" :stroke-dashoffset="strokeDashoffset"
            class="transition-all duration-500 ease-out"
          />
          <g v-if="!isVisualSuccess" class="auth-orbit-satellite" style="transform-origin: 60px 60px; animation: spinSmooth 3s linear infinite;">
            <circle cx="112" cy="60" r="4.5" :fill="providerColor.value.ring" class="dark:fill-[#2bf5b0]" filter="url(#orbGlow)" />
            <circle cx="112" cy="60" r="2" fill="#ffffff" />
          </g>
        </svg>

        <defs>
          <filter id="orbGlow" x="-50%" y="-50%" width="200%" height="200%">
            <feGaussianBlur stdDeviation="3" result="blur" />
            <feMerge><feMergeNode in="blur" /><feMergeNode in="SourceGraphic" /></feMerge>
          </filter>
        </defs>

        <div v-if="isVisualSuccess" class="absolute inset-0 pointer-events-none z-20">
          <span
            v-for="(s, idx) in [1,2,3,4,5,6,7,8]"
            :key="idx"
            class="spark-particle"
            :style="{ '--tx': `${(Math.cos((idx / 8) * Math.PI * 2) * 70)}px`, '--ty': `${(Math.sin((idx / 8) * Math.PI * 2) * 70)}px`, '--sc': ['#2bf5b0','#4ade80','#22d3ee','#fbbf24'][idx % 4], '--d': `${(idx * 0.06)}s` }"
          ></span>
        </div>

        <div
          class="relative z-10 w-24 h-24 rounded-full flex items-center justify-center border border-white/70 shadow-xl transition-all duration-500"
          :class="isVisualSuccess
            ? 'bg-gradient-to-br from-emerald-400 via-teal-500 to-blue-500 text-white scale-105 shadow-[0_0_48px_rgba(16,185,129,0.55)] border-emerald-300/70'
            : 'bg-white dark:bg-[#0c0c0c]/70 border-emerald-200/60 dark:border-emerald-500/20 text-emerald-600 dark:text-[#2bf5b0] shadow-[0_8px_24px_rgba(16,185,129,0.12)] dark:shadow-[0_8px_24px_rgba(0,0,0,0.55)]'"
        >
          <div v-if="isVisualSuccess" class="flex items-center justify-center">
            <svg class="w-12 h-12 text-white drop-shadow-[0_2px_6px_rgba(0,0,0,0.25)]" viewBox="0 0 48 48" fill="none">
              <path d="M12 24.5L20.5 33L36 16" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" class="checkmark-path" />
            </svg>
          </div>
          <!-- State B: Active Numeric Counter (0% -> 100%) with Provider Logo -->
          <div v-else class="flex items-center justify-center gap-1.5">
            <!-- Provider Logo (Official Full-Color SVG) -->
            <div class="flex-shrink-0" aria-hidden="true">
              <!-- Google 4-color icon -->
              <svg v-if="detectedProvider === 'google'" class="w-6 h-6" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
              </svg>

              <!-- GitHub Octocat icon -->
              <svg v-else-if="detectedProvider === 'github'" class="w-6 h-6 fill-current text-zinc-700 dark:text-white" viewBox="0 0 24 24">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/>
              </svg>

              <!-- Email envelope icon -->
              <svg v-else-if="detectedProvider === 'email'" class="w-6 h-6 text-sky-500 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="16" x="2" y="4" rx="2" />
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
              </svg>

              <!-- Telegram paper plane icon -->
              <svg
                v-else
                class="w-6 h-6 fill-current text-[#229ed9]"
                viewBox="0 0 24 24"
              >
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/>
              </svg>
            </div>

            <!-- Percentage Counter -->
            <div class="flex items-baseline font-bold font-mono tracking-tight text-emerald-600 dark:text-[#2bf5b0]">
              <span class="text-2xl sm:text-[26px] leading-none">{{ Math.round(progress) }}</span>
              <span class="text-xs ml-0.5 opacity-80">%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Error disc -->
      <div v-else class="relative w-40 h-40 mb-5 flex items-center justify-center animate-shake">
        <div class="relative z-10 w-24 h-24 rounded-full flex items-center justify-center bg-gradient-to-br from-[#4a0404] to-[#170505] border border-red-500/50 shadow-[0_0_48px_rgba(239,68,68,0.45)]">
          <svg class="w-11 h-11 text-red-400" viewBox="0 0 48 48" fill="none">
            <path d="M14 14L34 34M34 14L14 34" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="error-cross-path" />
          </svg>
        </div>
      </div>

      <!-- Headings -->
      <div class="space-y-1.5 mb-6 w-full max-w-sm mx-auto flex flex-col items-center">
        <h3
          :class="[
            'text-lg font-bold tracking-tight transition-colors duration-300 flex items-center justify-center gap-1.5',
            hasFailed ? 'text-red-500 font-bold'
              : isVisualSuccess ? 'text-transparent bg-clip-text bg-gradient-to-b from-emerald-500 to-blue-500 font-extrabold'
              : 'text-transparent bg-clip-text bg-gradient-to-b from-zinc-900 via-emerald-600 to-teal-600 dark:from-white dark:via-emerald-400 dark:to-blue-400'
          ]"
        >
          <span>{{ cleanTitle }}</span>
          <span v-if="!isVisualSuccess && !hasFailed" class="text-emerald-500 dark:text-[#2bf5b0] animate-dot-pulse">…</span>
        </h3>
        <p
          :class="[
            'text-xs leading-relaxed max-w-sm w-full px-2 transition-colors font-medium text-balance',
            hasFailed ? 'text-red-500'
              : isVisualSuccess ? 'text-zinc-600 dark:text-white/80'
              : 'text-zinc-500 dark:text-zinc-400'
          ]"
        >
          {{ displaySubtitle }}
        </p>
      </div>

      <!-- Slim progress bar -->
      <div v-if="!hasFailed && !isVisualSuccess" class="w-full max-w-[280px] mb-6 relative">
        <div class="h-1.5 w-full rounded-full bg-zinc-200/90 dark:bg-white/8 overflow-hidden shadow-inner">
          <div
            class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-blue-500 dark:from-[#2bf5b0] dark:to-[#7dd8ff] shadow-[0_0_14px_rgba(16,185,129,0.5)] transition-all duration-400 ease-out relative overflow-hidden"
            :style="{ width: `${Math.round(progress)}%` }"
          >
            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/55 to-transparent animate-shimmer-sweep pointer-events-none"></div>
          </div>
        </div>
      </div>

      <!-- Steps pipeline -->
      <transition-group name="slide-fade" tag="div" class="w-full bg-white/80 dark:bg-white/[0.04] border border-emerald-500/20 dark:border-white/5 rounded-2xl p-3 mb-6 shadow-sm dark:shadow-lg backdrop-blur-md">
        <div v-for="(st, idx) in stepStatus" :key="idx" class="flex items-center gap-2.5 px-3 py-2 border-b border-zinc-100 dark:border-white/5 last:border-b-0 transition-colors duration-300">
          <div class="w-5 h-5 shrink-0 flex items-center justify-center">
            <svg v-if="st.status === 'done'" class="w-4 h-4 text-emerald-600 dark:text-[#2bf5b0]" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
            </svg>
            <div v-else-if="st.status === 'running'" class="w-3 h-3 rounded-full border-2 border-emerald-600/30 border-t-emerald-600 dark:border-[#2bf5b0]/30 dark:border-t-[#2bf5b0] animate-spin-fast"></div>
            <div v-else class="w-1.5 h-1.5 rounded-full bg-zinc-300 dark:bg-white/20"></div>
          </div>
          <span :class="['text-xs truncate font-medium', st.status === 'done' ? 'text-zinc-900 dark:text-white font-semibold' : st.status === 'running' ? 'text-emerald-700 dark:text-[#2bf5b0] font-semibold' : 'text-zinc-400 dark:text-zinc-500']">
            {{ st.title }}
          </span>
          <span v-if="st.status === 'done'" class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 font-bold shrink-0">
            {{ props.lang === 'km' ? 'រួចរាល់' : 'Done' }}
          </span>
          <span v-else-if="st.status === 'running'" class="text-[10px] px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400 font-bold shrink-0">
            {{ props.lang === 'km' ? 'កំពុងដំណើរការ' : 'Processing' }}
          </span>
        </div>
      </transition-group>

      <!-- Retry -->
      <div v-if="hasFailed" class="w-full mb-6">
        <button type="button" class="w-full h-11 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white font-semibold rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 shadow-lg shadow-red-500/30 active:scale-[0.99] transition-all" @click="emit('retry')">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 4v6h6M23 20v-6h-6"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
          <span>{{ props.lang === 'km' ? 'ព្យាយាមម្តងទៀត' : 'Try Again' }}</span>
        </button>
      </div>

      <!-- Watermark pill -->
      <div class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold border backdrop-blur-md transition-all duration-500"
        :class="isVisualSuccess
          ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800 dark:bg-emerald-900/40 dark:border-emerald-500/30 dark:text-emerald-300 shadow-[0_0_24px_rgba(16,185,129,0.35)]'
          : 'bg-white/70 dark:bg-white/6 border-zinc-200 dark:border-white/10 text-zinc-500 dark:text-zinc-400 shadow-sm'"
      >
        <svg class="w-3.5 h-3.5 text-emerald-500 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <span>{{ isVisualSuccess ? (props.lang === 'km' ? 'ផ្ទៀងផ្ទាត់រួចរាល់ 100%' : 'Verified 100%') : 'SPI Secure Gateway · TLS 1.3' }}</span>
      </div>
    </main>
  </div>
</template>

<style>
@keyframes spinSmooth {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
.auth-orbit-satellite { animation: spinSmooth 3s linear infinite; }

@keyframes ambient-breathe {
  0%, 100% { transform: scale(0.92); opacity: 0.55; }
  50% { transform: scale(1.08); opacity: 0.85; }
}
.animate-ambient-breathe { animation: ambient-breathe 4s ease-in-out infinite; }

@keyframes badge-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-5px); }
}
.animate-badge-float { animation: badge-float 4s ease-in-out infinite; }

@keyframes shimmer-sweep {
  0% { transform: translateX(-120%); }
  100% { transform: translateX(220%); }
}
.animate-shimmer-sweep { animation: shimmer-sweep 2s infinite linear; }

@keyframes ripple-out {
  0% { transform: scale(0.95); opacity: 0.9; }
  100% { transform: scale(1.7); opacity: 0; }
}
.animate-ripple-out { animation: ripple-out 1.1s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

@keyframes draw-checkmark {
  to { stroke-dashoffset: 0; }
}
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

@keyframes spin-fast {
  to { transform: rotate(360deg); }
}
.animate-spin-fast { animation: spin-fast 0.7s linear infinite; }

@keyframes dot-pulse {
  0%, 60%, 100% { opacity: 0.35; }
  30% { opacity: 1; }
}
.animate-dot-pulse { animation: dot-pulse 1.4s infinite ease-in-out; }

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  20%, 60% { transform: translateX(-6px); }
  40%, 80% { transform: translateX(6px); }
}
.animate-shake { animation: shake 0.5s ease-in-out; }

.slide-fade-enter-from { opacity: 0; transform: translateY(6px); }
.slide-fade-enter-to { opacity: 1; transform: translateY(0); }
.slide-fade-enter-active { transition: all 0.28s ease-out; }

@media (prefers-reduced-motion: reduce) {
  .animate-ambient-breathe,
  .animate-badge-float,
  .animate-shimmer-sweep,
  .animate-ripple-out,
  .auth-orbit-satellite,
  .spark-particle,
  .animate-spin-fast,
  .animate-dot-pulse,
  .animate-shake,
  .checkmark-path,
  .error-cross-path {
    animation: none !important;
  }
  .slide-fade-enter-from { opacity: 1; transform: none; }
}
</style>