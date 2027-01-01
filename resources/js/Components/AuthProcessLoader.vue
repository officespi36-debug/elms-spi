<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import MethodIcon from '@/Components/Auth/MethodIcon.vue'

// The screen between the sign-in page and where it leads. It shows only what is really known:
// which step is under way, and when the server has said yes. There is no invented percentage.
const props = withDefaults(defineProps<{
  isSuccess?: boolean
  title?: string
  subtitle?: string
  logoUrl?: string
  lang?: 'km' | 'en'
  mode?: 'login' | 'register'
  /** "general" is a password, "new" a person without an account who is sent to the sign-up form. */
  provider?: 'google' | 'telegram' | 'github' | 'email' | 'phone' | 'general' | 'new'
}>(), { isSuccess: false, title: '', subtitle: '', logoUrl: '/images/elms-logo.svg', lang: 'km', mode: 'login', provider: 'general' })

const t = (km: string, en: string) => (props.lang === 'km' ? km : en)
const mark = computed(() => {
  if (props.mode === 'register') return 'person' as const
  if (props.provider === 'telegram') return 'phone' as const
  return props.provider === 'general' || props.provider === 'new' ? 'person' as const : props.provider
})
const company = computed(() => (props.mode === 'login' ? ({ google: 'Google', github: 'GitHub' } as Record<string, string>)[props.provider] : undefined))

const steps = computed(() => {
  const home = { icon: 'home', name: t('បើកផ្ទាំងគ្រប់គ្រង', 'Open your dashboard') }
  if (props.mode === 'register') return [{ icon: 'profile', name: t('បង្កើតគណនី', 'Create your account') }, home]
  if (props.provider === 'new') return []
  if (company.value) return [{ icon: '', name: t(`បើកទំព័រ ${company.value}`, `Open ${company.value}`) }, { icon: 'person', name: t('ជ្រើសរើសគណនីរបស់អ្នក', 'Choose your account') }, { icon: 'home', name: t('ត្រឡប់មក E-LMS វិញ', 'Come back to E-LMS') }]
  return [{ icon: 'lock', name: t('ពិនិត្យព័ត៌មានគណនី', 'Check your account') }, home]
})
const current = computed(() => (props.isSuccess ? steps.value.length - 1 : 0))
const clean = (text: string) => text.replace(/(\.{2,}|…)+$/g, '').trim()

// When nothing happens for a long time there is a way out.
const slow = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined
onMounted(() => { timer = setTimeout(() => { slow.value = true }, 12000) })
onUnmounted(() => clearTimeout(timer))
const again = () => window.location.reload()
</script>

<template>
  <section class="auth-wait mx-auto flex w-full max-w-[390px] select-none flex-col items-center text-center" :class="isSuccess && 'is-done'" role="status" aria-live="polite" data-auth-wait>
    <div class="mb-6 flex items-center" aria-hidden="true">
      <img :src="logoUrl" alt="" width="84" height="84" class="size-[84px]" />
      <span class="flex w-[92px] items-center justify-center gap-2.5">
        <svg v-if="isSuccess" viewBox="0 0 24 24" class="size-8"><circle cx="12" cy="12" r="11" fill="#15803d" /><path d="m7.200 12.400 3.200 3.200 6.400-6.600" fill="none" stroke="#fff" stroke-width="2.300" stroke-linecap="round" stroke-linejoin="round" /></svg>
        <template v-else><i v-for="n in 4" :key="n" class="auth-dot nav-motion" :style="{ animationDelay: `${(n - 1) * 180}ms` }"></i></template>
      </span>
      <span class="auth-mark"><MethodIcon :name="mark" class="size-11 text-zinc-900 dark:text-white" /></span>
    </div>

    <h1 class="auth-title text-[24px] font-bold leading-[1.5]">{{ clean(title) || t('កំពុងពិនិត្យគណនី', 'Checking your account') }}</h1>
    <p v-if="subtitle" class="auth-title mt-1 text-[14px] font-medium leading-[1.7]">{{ clean(subtitle) }}</p>

    <ol v-if="steps.length" class="auth-steps mt-6 w-full text-left">
      <li v-for="(step, i) in steps" :key="step.name" :class="i < current ? 'past' : i === current ? 'now' : 'next'" :aria-current="i === current ? 'step' : undefined">
        <MethodIcon v-if="!step.icon" :name="mark" class="size-7 shrink-0 text-zinc-900 dark:text-white" />
        <img v-else :src="`/images/duo/${step.icon}.svg`" alt="" class="size-7 shrink-0" />
        <span class="min-w-0 flex-1 text-[14px] leading-[1.6]">{{ step.name }}</span>
        <svg v-if="i < current" viewBox="0 0 24 24" class="size-[22px] shrink-0" role="img" :aria-label="t('រួចរាល់', 'Done')"><circle cx="12" cy="12" r="11" fill="#15803d" /><path d="m7.200 12.400 3.200 3.200 6.400-6.600" fill="none" stroke="#fff" stroke-width="2.300" stroke-linecap="round" stroke-linejoin="round" /></svg>
        <span v-else-if="i === current" class="auth-spin nav-motion" role="img" :aria-label="t('កំពុងដំណើរការ', 'In progress')"></span>
      </li>
    </ol>

    <div v-if="slow && mode === 'login'" class="auth-title mt-5 flex flex-wrap items-center justify-center gap-3 text-[14px] font-medium" data-slow>
      <span>{{ t('យូរជាងធម្មតា។', 'This is taking longer than usual.') }}</span>
      <button type="button" class="auth-again" @click="again">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button>
    </div>
  </section>
</template>

<style>
.auth-mark { display: flex; align-items: center; justify-content: center; width: 84px; height: 84px; border: 1px solid #d4d7de; border-radius: 50%; background: #fff; }
.auth-title { color: #18181b; text-shadow: 0 1px 6px rgb(255 255 255 / .95); }
.auth-dot { width: 8px; height: 8px; border-radius: 50%; background: #7045f5; animation: auth-dot 1.3s ease-in-out infinite both; }
.auth-steps { overflow: hidden; border: 1px solid #d4d7de; border-radius: 28px; background: #fff; color: #18181b; }
.auth-steps li { display: flex; align-items: center; gap: 14px; min-height: 62px; padding: 10px 20px; }
.auth-steps li + li { border-top: 1px solid #e6e8ee; }
.auth-steps .now { background: #f5f2ff; font-weight: 600; }
.auth-steps .next { color: #565b67; }
.auth-spin { flex: none; width: 22px; height: 22px; border: 3px solid #d9d0fd; border-top-color: #7045f5; border-radius: 50%; animation: auth-spin .9s linear infinite; }
.auth-again { height: 44px; padding: 0 20px; border-radius: 9999px; background: #7045f5; color: #fff; font-weight: 600; text-shadow: none; cursor: pointer; }
.auth-again:hover { background: #5e3ad6; }
.auth-again:focus-visible { outline: 3px solid #7045f5; outline-offset: 3px; }
html.dark .auth-mark { border-color: #3a3d46; background: #1b1c21; }
html.dark .auth-title { color: #fff; text-shadow: 0 1px 6px rgb(0 0 0 / .9); }
html.dark .auth-dot { background: #b8a6ff; }
html.dark .auth-steps { border-color: #3a3d46; background: #1b1c21; color: #fff; }
html.dark .auth-steps li + li { border-color: #2e3038; }
html.dark .auth-steps .now { background: #26243a; }
html.dark .auth-steps .next { color: #b3b7c2; }
html.dark .auth-spin { border-color: #463f6b; border-top-color: #b8a6ff; }
@keyframes auth-dot { 0%, 70%, 100% { opacity: .28; } 35% { opacity: 1; } }
@keyframes auth-spin { to { transform: rotate(360deg); } }
</style>
