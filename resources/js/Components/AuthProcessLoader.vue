<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import MethodIcon from '@/Components/Auth/MethodIcon.vue'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import { prepare, welcome } from '@/sound'

// The screen between the sign-in page and where it leads: one picture, one title, one line.
// Nothing is said or drawn twice; the E-LMS logo is already at the top of the page.
const props = withDefaults(defineProps<{
  isSuccess?: boolean
  lang?: 'km' | 'en'
  mode?: 'login' | 'register'
  /** "general" is a password, "new" a person without an account who is sent to the sign-up form. */
  provider?: 'google' | 'telegram' | 'github' | 'email' | 'phone' | 'general' | 'new'
  /** Who signed in: shown with their own picture, or their first letters when they have none. */
  person?: { name: string; name_kh: string; photo: string | null; username?: string | null } | null
  /** Where "try again" leads; without it the page is loaded again. */
  to?: string
  /** Google or GitHub is open in a window of its own, and this page waits for it. */
  windowed?: boolean
}>(), { isSuccess: false, lang: 'km', mode: 'login', provider: 'general' })

const emit = defineEmits<{ cancel: [] }>()
const t = (km: string, en: string) => (props.lang === 'km' ? km : en)
const mark = computed(() => {
  if (props.mode === 'register' || props.provider === 'general' || props.provider === 'new') return null
  return props.provider === 'telegram' ? 'phone' as const : props.provider
})
// Google sends a picture of 96 pixels unless a larger one is asked for.
const address = computed(() => props.person?.photo?.replace(/=s\d+(-c)?$/, '=s256-c') ?? null)
// Until the picture has arrived the first letters or the mark stay, never an empty circle.
const photo = ref<string | null>(null)
watch(address, (url) => {
  photo.value = null
  if (!url || typeof Image === 'undefined') return
  const picture = new Image()
  picture.referrerPolicy = 'no-referrer'
  picture.onload = () => { if (address.value === url) photo.value = url }
  picture.src = url
}, { immediate: true })
const who = computed(() => (props.isSuccess && props.person ? t(props.person.name_kh, props.person.name) : ''))
const words = computed(() => {
  const wait = t('សូមរង់ចាំបន្តិច', 'One moment, please')
  if (props.isSuccess) return [props.mode === 'register' ? t('បង្កើតគណនីបានជោគជ័យ', 'Your account is ready') : t('ចូលបានជោគជ័យ', 'You are signed in'), who.value || t('កំពុងបើកផ្ទាំងគ្រប់គ្រង', 'Opening your dashboard')]
  if (props.mode === 'register') return [t('កំពុងបង្កើតគណនី', 'Creating your account'), wait]
  const choose = props.windowed ? t('សូមជ្រើសរើសគណនីរបស់អ្នកនៅបង្អួចដែលបានបើក', 'Choose your account in the window that opened') : t('សូមជ្រើសរើសគណនីរបស់អ្នកនៅទំព័របន្ទាប់', 'Choose your account on the next page')
  switch (props.provider) {
    case 'google': return [t('កំពុងបើក Google', 'Opening Google'), choose]
    case 'github': return [t('កំពុងបើក GitHub', 'Opening GitHub'), choose]
    case 'telegram': return [t('កំពុងភ្ជាប់ជាមួយ Telegram', 'Connecting to Telegram'), wait]
    case 'email':
    case 'phone': return [t('កំពុងពិនិត្យលេខកូដ', 'Checking your code'), wait]
    case 'new': return [t('កំពុងបើកទំព័រចុះឈ្មោះ', 'Opening the sign-up page'), t('អ្នកមិនទាន់មានគណនីទេ', 'You do not have an account yet')]
    default: return [t('កំពុងពិនិត្យគណនី', 'Checking your account'), wait]
  }
})

// The words are fetched during the wait.
watch(() => props.isSuccess, (done) => {
  if (typeof window === 'undefined') return
  const words = props.mode === 'register' ? 'account' : 'welcome'
  if (done) welcome(words)
  else prepare(words)
}, { immediate: true })

// When nothing happens for a long time there is a way out.
const slow = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined
onMounted(() => { timer = setTimeout(() => { slow.value = true }, 12000) })
onUnmounted(() => clearTimeout(timer))
const again = () => (props.to ? window.location.assign(props.to) : window.location.reload())
</script>

<template>
  <section class="mx-auto flex w-full max-w-[390px] select-none flex-col items-center text-center" role="status" aria-live="polite" data-auth-wait>
    <div class="auth-mark" :class="isSuccess && 'is-done'" aria-hidden="true">
      <span v-if="!isSuccess" class="auth-ring nav-motion"></span>
      <PersonAvatar v-if="isSuccess && person && (who || photo)" :name="t(person.name_kh, person.name)" :src="photo" class="auth-photo" />
      <MethodIcon v-else-if="mark" :name="mark" class="size-14 text-zinc-900 dark:text-white" />
      <MethodIcon v-else name="person" class="size-16" />
      <svg v-if="isSuccess" viewBox="0 0 24 24" class="auth-check"><circle cx="12" cy="12" r="12" fill="#15803d" /><path d="m7 12.400 3.400 3.400 6.700-7" fill="none" stroke="#fff" stroke-width="2.500" stroke-linecap="round" stroke-linejoin="round" /></svg>
    </div>

    <h1 class="auth-title mt-7 text-[24px] font-bold leading-[1.5]">{{ words[0] }}</h1>
    <p class="auth-title mt-1 text-[15px] font-medium leading-[1.7]">{{ words[1] }}</p>
    <p v-if="isSuccess && person?.username" class="auth-title text-[14px] leading-[1.7] opacity-80" data-username translate="no">@{{ person.username }}</p>

    <button v-if="windowed && !isSuccess" type="button" class="auth-again mt-6" data-cancel @click="emit('cancel')">{{ t('បោះបង់', 'Cancel') }}</button>
    <button v-else-if="slow && (mode === 'login' || to)" type="button" class="auth-again mt-6" data-slow @click="again">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button>
  </section>
</template>

<style>
.auth-mark { position: relative; display: flex; align-items: center; justify-content: center; width: 124px; height: 124px; border: 5px solid #ddd5fe; border-radius: 50%; background: #fff; }
.auth-ring { position: absolute; inset: -5px; border: 5px solid transparent; border-top-color: #7045f5; border-radius: 50%; animation: auth-spin 1s linear infinite; }
.auth-mark.is-done { border-color: #15803d; }
.auth-mark .auth-photo { width: 114px; height: 114px; border: 0; font-size: 38px; font-weight: 600; }
.auth-check { position: absolute; right: -6px; bottom: -2px; width: 40px; height: 40px; border: 4px solid #fff; border-radius: 50%; background: #fff; }
.auth-title { color: #18181b; text-shadow: 0 1px 6px rgb(255 255 255 / .95); }
.auth-again { height: 48px; padding: 0 26px; border-radius: 9999px; background: #7045f5; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; }
.auth-again:hover { background: #5e3ad6; }
.auth-again:focus-visible { outline: 3px solid #7045f5; outline-offset: 3px; }
html.dark .auth-mark { border-color: #463f6b; background: #1b1c21; }
html.dark .auth-ring { border-top-color: #b8a6ff; }
html.dark .auth-mark.is-done { border-color: #22a455; }
html.dark .auth-check { border-color: #1b1c21; background: #1b1c21; }
html.dark .auth-title { color: #fff; text-shadow: 0 1px 6px rgb(0 0 0 / .9); }
@keyframes auth-spin { to { transform: rotate(360deg); } }
</style>
