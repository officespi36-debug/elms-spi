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
  return props.mode === 'register' ? 'email' : 'telegram'
})

const PROVIDER_COLOR: Record<ProviderKey, string> = {
  google: '#4285F4',
  github: '#374151',
  email: '#7045F5',
  phone: '#0891b2',
  telegram: '#229ed9',
}

const providerColor = computed(() => PROVIDER_COLOR[detectedProvider.value])

const rootVars = computed(() => ({
  '--apl-color': providerColor.value,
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
const stepSectionLabel = computed(() => props.lang === 'km' ? 'ដំណាក់កាលផ្ទៀងផ្ទាត់' : 'VERIFICATION STEPS')
const stepCounterLabel = computed(() => `${completedSteps.value}/${steps.value.length}`)
const secureConnectionLabel = computed(() => props.lang === 'km' ? 'ការតភ្ជាប់មានសុវត្ថិភាព' : 'Secure connection')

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
    class="apl-root relative w-full max-w-[440px] mx-auto px-3 sm:px-0 select-none"
    :class="{ 'apl-success': isVisualSuccess, 'apl-error': hasFailed }"
    :style="rootVars"
  >
    <main
      class="apl-card relative z-10 w-full rounded-[28px] border border-zinc-200/80 dark:border-white/[0.1] bg-white/95 dark:bg-[#17191f]/95 backdrop-blur-2xl shadow-[0_24px_64px_-20px_rgba(15,23,42,0.18),0_2px_10px_rgba(15,23,42,0.04)] dark:shadow-[0_28px_70px_-24px_rgba(0,0,0,0.8)] px-5 pt-6 pb-6 sm:px-7 flex flex-col items-center text-center overflow-hidden"
      role="status"
      aria-live="polite"
      :aria-valuenow="Math.round(clampedProgress)"
      aria-valuemin="0"
      aria-valuemax="100"
    >
      <div class="apl-card-accent absolute inset-x-12 top-0 h-px pointer-events-none" aria-hidden="true"></div>

      <!-- ── Progress ring ─────────────────────────────── -->
      <div class="relative z-10 w-[156px] h-[156px] mb-4 flex items-center justify-center">
        <div class="absolute inset-2 rounded-full bg-sky-500/[0.035] blur-xl pointer-events-none" aria-hidden="true"></div>
        <div v-if="isVisualSuccess" class="absolute -inset-3 rounded-full border-2 border-emerald-400/50 animate-ripple-out pointer-events-none" aria-hidden="true"></div>

        <svg class="absolute inset-0 w-full h-full -rotate-90 overflow-visible" viewBox="0 0 144 144" aria-hidden="true">
          <defs>
            <linearGradient id="aplGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" class="apl-stop-a" />
              <stop offset="100%" class="apl-stop-b" />
            </linearGradient>
          </defs>
          <circle cx="72" cy="72" :r="RADIUS" fill="none" class="stroke-zinc-200/80 dark:stroke-white/[0.07]" stroke-width="6.5" />
          <circle
            cx="72" cy="72" :r="RADIUS" fill="none"
            stroke="url(#aplGrad)"
            stroke-width="6.5" stroke-linecap="round"
            :stroke-dasharray="CIRCUMFERENCE" :stroke-dashoffset="strokeDashoffset"
            class="apl-ring-progress transition-all duration-500 ease-out"
          />
        </svg>

        <!-- Success checkmark overlay -->
        <div v-if="isVisualSuccess" class="absolute inset-0 flex items-center justify-center pointer-events-none z-10" aria-hidden="true">
          <svg class="w-18 h-18 text-emerald-500 drop-shadow-[0_4px_12px_rgba(16,185,129,0.4)]" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path d="M12 24.5L20.5 33L36 16" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" class="checkmark-path" />
          </svg>
        </div>

        <!-- Error cross overlay -->
        <div v-else-if="hasFailed" class="absolute inset-0 flex items-center justify-center pointer-events-none z-10" aria-hidden="true">
          <svg class="w-16 h-16 text-red-500 drop-shadow-[0_4px_12px_rgba(239,68,68,0.4)]" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path d="M14 14L34 34M34 14L14 34" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="error-cross-path" />
          </svg>
        </div>

        <!-- Center disc - clean, just percentage -->
        <div
          class="relative z-10 w-[108px] h-[108px] rounded-full flex items-center justify-center border transition-all duration-500"
          :class="isVisualSuccess
            ? 'bg-emerald-50 border-emerald-200/80 shadow-[0_12px_36px_rgba(16,185,129,0.25)] dark:bg-emerald-500/10 dark:border-emerald-500/30 scale-105'
            : hasFailed
              ? 'bg-red-50 dark:bg-red-500/[0.08] border-red-200 dark:border-red-500/40 shadow-[0_12px_32px_rgba(239,68,68,0.15)]'
              : 'bg-gradient-to-b from-white to-zinc-50/90 dark:from-[#191b22] dark:to-[#111217] border-zinc-200/80 dark:border-white/[0.08] shadow-[0_10px_28px_rgba(15,23,42,0.08),inset_0_1px_0_rgba(255,255,255,0.9)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.55)]'"
        >
          <div v-if="!hasFailed" class="flex flex-col items-center justify-center gap-1 leading-none">
            <img
              :src="props.logoUrl"
              alt="E-LMS"
              class="apl-center-logo w-[43px] h-[43px] rounded-full object-contain"
              draggable="false"
            />
            <div class="flex items-baseline tabular-nums">
              <span class="apl-percent text-[17px] font-extrabold tracking-tight">{{ Math.round(clampedProgress) }}</span>
              <span class="apl-percent text-[10px] font-bold ml-0.5 opacity-75">%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Headings ──────────────────────────────────── -->
      <div class="w-full flex flex-col items-center mb-4">
        <h3
          class="text-[19px] font-bold leading-[1.5] tracking-tight transition-colors duration-300"
          :class="hasFailed
            ? 'text-red-600 dark:text-red-400'
            : isVisualSuccess
              ? 'text-emerald-600 dark:text-emerald-400'
              : 'bg-gradient-to-r from-blue-700 via-indigo-600 to-sky-500 dark:from-white dark:via-blue-100 dark:to-sky-200 bg-clip-text text-transparent'"
        >
          {{ cleanTitle }}
        </h3>
        <p
          class="mt-1 text-[13px] leading-[1.7] font-medium text-balance px-1 transition-colors duration-300 max-w-[360px]"
          :class="hasFailed ? 'text-red-500 dark:text-red-400' : 'text-zinc-500 dark:text-zinc-400'"
        >
          {{ displaySubtitle }}
        </p>
      </div>

      <!-- ── Steps pipeline ────────────────────────────── -->
      <div class="w-full rounded-[20px] border border-zinc-200/80 dark:border-white/[0.09] bg-zinc-50/70 dark:bg-white/[0.025] p-2.5 mb-4 text-left">
        <div class="flex items-center justify-between px-2 pb-2.5 pt-0.5">
          <span class="text-[11px] font-bold tracking-[0.08em] text-zinc-400 dark:text-zinc-500">{{ stepSectionLabel }}</span>
          <span class="text-[10px] font-bold tabular-nums text-zinc-500 dark:text-zinc-400">{{ stepCounterLabel }}</span>
        </div>
        <div class="space-y-1">
          <div
            v-for="(st, idx) in stepStatus"
            :key="idx"
            class="apl-step-row flex min-h-[50px] items-center gap-3 px-2.5 py-2 rounded-[15px] transition-all duration-300"
            :class="st.status === 'running' ? 'apl-step-current' : ''"
          >
            <div class="relative shrink-0 w-7 flex justify-center self-stretch">
              <span
                v-if="idx < stepStatus.length - 1"
                class="absolute top-[27px] left-1/2 -translate-x-1/2 bottom-[-14px] w-px rounded-full transition-colors duration-500"
                :class="st.status === 'done' ? 'bg-emerald-400/75 dark:bg-emerald-500/50' : 'bg-zinc-200 dark:bg-white/10'"
                aria-hidden="true"
              ></span>
              <span
                class="relative z-10 w-[25px] h-[25px] rounded-full flex items-center justify-center transition-all duration-300 shrink-0"
                :class="st.status === 'done'
                  ? 'bg-emerald-500 text-white shadow-[0_3px_10px_rgba(16,185,129,0.28)]'
                  : st.status === 'running'
                    ? 'bg-white dark:bg-[#20232b] border-2 border-current shadow-sm'
                    : 'bg-white dark:bg-white/[0.035] border border-zinc-200 dark:border-white/[0.1]'"
              >
                <svg v-if="st.status === 'done'" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
                <span v-else-if="st.status === 'running'" class="apl-spinner w-[13px] h-[13px] rounded-full border-2 border-zinc-200 dark:border-white/15 animate-spin-fast" aria-hidden="true"></span>
                <span v-else class="w-[5px] h-[5px] rounded-full bg-zinc-300 dark:bg-white/25" aria-hidden="true"></span>
              </span>
            </div>
            <span
              class="flex-1 min-w-0 text-[13px] leading-[1.55] truncate transition-colors duration-300"
              :class="st.status === 'done'
                ? 'text-zinc-700 dark:text-zinc-200 font-semibold'
                : st.status === 'running'
                  ? 'apl-running-label font-semibold'
                  : 'text-zinc-400 dark:text-zinc-500 font-medium'"
            >
              {{ st.title }}
            </span>
          </div>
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
        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-[11px] font-semibold border transition-all duration-500"
        :class="isVisualSuccess
          ? 'bg-emerald-50 border-emerald-200/80 text-emerald-700 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300'
          : 'bg-zinc-50 dark:bg-white/[0.04] border-zinc-200/90 dark:border-white/[0.08] text-zinc-500 dark:text-zinc-400'"
      >
        <svg class="w-3.5 h-3.5 text-emerald-500 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
          <path d="M7 11V7a5 5 0 0 1 10 0v4" />
        </svg>
        <span>{{ isVisualSuccess ? (props.lang === 'km' ? 'ផ្ទៀងផ្ទាត់រួចរាល់ 100%' : 'Verified 100%') : secureConnectionLabel }}</span>
      </div>
    </main>
  </div>
</template>

<style>
/* Provider colour token */
.apl-root {
  --apl-cur: var(--apl-color);
  --apl-cur2: var(--apl-color);
}
.apl-success {
  --apl-cur: #10b981;
  --apl-cur2: #10b981;
}
.apl-error {
  --apl-cur: #ef4444;
  --apl-cur2: #ef4444;
}

.apl-card {
  animation: apl-enter 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.apl-error .apl-card { animation: apl-enter 0.45s cubic-bezier(0.16, 1, 0.3, 1) both, apl-shake 0.5s ease-in-out 0.1s; }

.apl-stop-a { stop-color: var(--apl-cur); transition: stop-color 0.5s ease; }
.apl-stop-b { stop-color: var(--apl-cur2); transition: stop-color 0.5s ease; }

.apl-percent { color: var(--apl-cur); transition: color 0.5s ease; }
.apl-running-label { color: var(--apl-cur); transition: color 0.5s ease; }
.apl-card-accent {
  background: linear-gradient(90deg, transparent, color-mix(in srgb, var(--apl-cur) 42%, transparent), transparent);
}
.apl-center-logo {
  box-shadow: 0 3px 12px color-mix(in srgb, #38bdf8 18%, transparent);
}
.apl-step-current {
  background: color-mix(in srgb, var(--apl-cur) 7%, transparent);
  box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--apl-cur) 16%, transparent);
}
.apl-spinner { border-top-color: var(--apl-cur) !important; }

.apl-ring-progress {
  filter: none;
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

@keyframes ripple-out {
  0% { transform: scale(0.92); opacity: 0.9; }
  100% { transform: scale(1.35); opacity: 0; }
}
.animate-ripple-out { animation: ripple-out 1.1s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

@keyframes spin-fast { to { transform: rotate(360deg); } }
.animate-spin-fast { animation: spin-fast 0.7s linear infinite; }

@media (prefers-reduced-motion: reduce) {
  .animate-ripple-out, .animate-spin-fast,
  .checkmark-path, .error-cross-path { animation: none !important; }
  .apl-card { animation: none !important; }
  .apl-error .apl-card { animation: apl-shake 0.5s ease-in-out 0.1s; }
}
</style>
