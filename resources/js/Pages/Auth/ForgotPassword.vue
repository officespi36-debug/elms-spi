<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue'
import { useForm, usePage, Link, router } from '@inertiajs/vue3'
import { i18n, type LanguageCode } from '../../Services/i18n'
import AuthTopBar from '../../Components/Auth/AuthTopBar.vue'
import MethodIcon from '../../Components/Auth/MethodIcon.vue'
import AuthAnimatedBackground from '../../Components/AuthAnimatedBackground.vue'

const props = defineProps<{
  status?: string
}>()

const page = usePage()
const logoUrl = '/images/elms-logo.svg'

const step = ref<1 | 2>(1)
const isOtpVerified = ref(false)
const isVerifyingOtp = ref(false)
const otpError = ref('')

const isDark = ref(true)

const showSuccessModal = ref(false)
const showErrorModal = ref(false)
const successTitle = ref('')
const successMessage = ref('')
const errorTitle = ref('')
const errorMessage = ref('')

const currentLang = computed(() => i18n.locale.value)

const selectLanguage = (code: LanguageCode) => {
  i18n.setLanguage(code)
}

const t = (key: string, defaultText?: string) => {
  return i18n.t(key, defaultText)
}

const initTheme = () => {
  try {
    if (localStorage.getItem('elms_theme_v2') !== '1') {
      localStorage.setItem('elms_theme_v2', '1')
      localStorage.setItem('theme', 'light')
    }
    const saved = localStorage.getItem('theme')
    if (saved) {
      isDark.value = saved === 'dark'
    } else {
      isDark.value = false
    }
  } catch (e) {
    isDark.value = false
  }
  applyTheme()
}

const toggleTheme = () => {
  isDark.value = !isDark.value
  localStorage.setItem('theme', isDark.value ? 'dark' : 'light')
  applyTheme()
}

const applyTheme = () => {
  if (isDark.value) {
    document.documentElement.classList.add('dark')
  } else {
    document.documentElement.classList.remove('dark')
  }
}

const flashData = computed(() => {
  const p = page.props as any
  return {
    ...p,
    ...(p.flash || {}),
  }
})

onMounted(() => {
  initTheme()
})

onUnmounted(() => {
})

// Step 1 Form
const selectedChannel = ref<'telegram' | 'email'>('telegram')

const requestForm = useForm({
  email: '',
  channel: 'telegram',
})

// Step 2 / 3 Form
const resetForm = useForm({
  email: '',
  code: '',
  password: '',
  password_confirmation: '',
})

const showPassword = ref(false)
const showConfirmPassword = ref(false)
const codeDigits = ref(['', '', '', '', '', ''])
const digitInputs = ref<HTMLInputElement[]>([])

const isForgotEmailFocused = ref(false)
const selectedForgotSuggestionIndex = ref(-1)

const emailDomains = [
  { domain: '@gmail.com', name: 'Gmail' },
  { domain: '@yahoo.com', name: 'Yahoo' },
  { domain: '@outlook.com', name: 'Outlook' },
]

const filteredForgotEmailSuggestions = computed(() => {
  const val = requestForm.email.trim().toLowerCase()
  if (!val || !isForgotEmailFocused.value) return []

  let username = val
  let domainPart = ''

  if (val.includes('@')) {
    const parts = val.split('@')
    username = parts[0]
    domainPart = '@' + (parts[1] || '')
  }

  if (!username) return []
  if (val.includes('@') && emailDomains.some(d => val === username + d.domain)) {
    return []
  }

  return emailDomains
    .filter(d => !domainPart || d.domain.toLowerCase().startsWith(domainPart))
    .slice(0, 4)
    .map(d => ({
      username,
      domain: d.domain,
      fullEmail: username + d.domain,
      name: d.name,
    }))
})

const selectForgotEmailSuggestion = (fullEmail: string) => {
  requestForm.email = fullEmail
  isForgotEmailFocused.value = false
  selectedForgotSuggestionIndex.value = -1
}

const onForgotEmailKeydown = (event: KeyboardEvent) => {
  const suggestions = filteredForgotEmailSuggestions.value
  if (suggestions.length > 0 && isForgotEmailFocused.value) {
    if (event.key === 'ArrowDown') {
      event.preventDefault()
      selectedForgotSuggestionIndex.value = (selectedForgotSuggestionIndex.value + 1) % suggestions.length
      return
    } else if (event.key === 'ArrowUp') {
      event.preventDefault()
      selectedForgotSuggestionIndex.value = selectedForgotSuggestionIndex.value <= 0
        ? suggestions.length - 1
        : selectedForgotSuggestionIndex.value - 1
      return
    } else if ((event.key === 'Enter' || event.key === 'Tab') && selectedForgotSuggestionIndex.value >= 0) {
      event.preventDefault()
      const chosen = suggestions[selectedForgotSuggestionIndex.value]
      if (chosen) {
        selectForgotEmailSuggestion(chosen.fullEmail)
      }
      return
    }
  }
}

const onForgotEmailBlur = () => {
  setTimeout(() => {
    isForgotEmailFocused.value = false
  }, 200)
}

const clearEmail = () => {
  requestForm.email = ''
}

const resetToStepOne = () => {
  step.value = 1
  isOtpVerified.value = false
  isVerifyingOtp.value = false
  otpError.value = ''
  codeDigits.value = ['', '', '', '', '', '']
  resetForm.reset()
}

const handleCodeInput = (index: number, e: Event) => {
  const input = e.target as HTMLInputElement
  const val = input.value
  otpError.value = ''

  if (val.length > 1) {
    const chars = val.replace(/\D/g, '').split('').slice(0, 6)
    chars.forEach((char, i) => {
      if (i < 6) codeDigits.value[i] = char
    })
    resetForm.code = codeDigits.value.join('')
    if (chars.length === 6) {
      onVerifyOtp()
    } else if (chars.length > 0 && digitInputs.value[Math.min(chars.length - 1, 5)]) {
      digitInputs.value[Math.min(chars.length - 1, 5)].focus()
    }
    return
  }

  codeDigits.value[index] = val
  resetForm.code = codeDigits.value.join('')

  if (val && index < 5 && digitInputs.value[index + 1]) {
    digitInputs.value[index + 1].focus()
  } else if (val && index === 5 && resetForm.code.length === 6) {
    onVerifyOtp()
  }
}

const handleCodeKeyDown = (index: number, e: KeyboardEvent) => {
  if (e.key === 'Backspace' && !codeDigits.value[index] && index > 0 && digitInputs.value[index - 1]) {
    digitInputs.value[index - 1].focus()
  }
}

const handleCodePaste = (e: ClipboardEvent) => {
  e.preventDefault()
  const pasted = e.clipboardData?.getData('text') || ''
  const digits = pasted.replace(/\D/g, '').split('').slice(0, 6)
  digits.forEach((digit, i) => {
    codeDigits.value[i] = digit
  })
  resetForm.code = codeDigits.value.join('')
  if (digits.length === 6) {
    onVerifyOtp()
  } else if (digits.length > 0 && digitInputs.value[Math.min(digits.length - 1, 5)]) {
    digitInputs.value[Math.min(digits.length - 1, 5)].focus()
  }
}

const onRequestCode = (overrideChannel?: 'telegram' | 'email') => {
  if (overrideChannel) {
    selectedChannel.value = overrideChannel
    requestForm.channel = overrideChannel
  } else {
    requestForm.channel = selectedChannel.value
  }

  showErrorModal.value = false
  showSuccessModal.value = false
  requestForm.post('/forgot-password', {
    preserveScroll: true,
    onSuccess: (pageRes: any) => {
      resetForm.email = requestForm.email
      step.value = 2
      isOtpVerified.value = false
      const flash = (pageRes?.props as any)?.flash || (pageRes?.props as any) || {}
      if (flash.channel) {
        selectedChannel.value = flash.channel
      }
      nextTick(() => {
        if (digitInputs.value[0]) {
          digitInputs.value[0].focus()
        }
      })
    },
    onError: (errors) => {
      showErrorModal.value = true
      errorTitle.value = t('ព័ត៌មានមិនត្រឹមត្រូវ', 'Invalid Information')
      errorMessage.value = errors.email || errors.code || errors.password || t('សូមពិនិត្យមើលអ៊ីមែល ឬលេខទូរស័ព្ទរបស់អ្នកឡើងវិញ!', 'Please double-check your email or phone number!')
      setTimeout(() => {
        showErrorModal.value = false
      }, 4500)
    },
  })
}

const onVerifyOtp = () => {
  const code = resetForm.code || codeDigits.value.join('')
  if (code.length !== 6) {
    otpError.value = t('សូមបញ្ចូលលេខកូដ OTP ឱ្យគ្រប់ ៦ ខ្ទង់', 'Please enter all 6 digits of the OTP code')
    return
  }

  isVerifyingOtp.value = true
  otpError.value = ''

  router.post('/verify-reset-otp', {
    email: resetForm.email,
    code: code,
  }, {
    preserveScroll: true,
    onSuccess: () => {
      isVerifyingOtp.value = false
      isOtpVerified.value = true
    },
    onError: (errors) => {
      isVerifyingOtp.value = false
      isOtpVerified.value = false
      otpError.value = errors.code || errors.email || t('កូដផ្ទៀងផ្ទាត់មិនត្រឹមត្រូវទេ! សូមពិនិត្យកូដ 6 ខ្ទង់ម្តងទៀត។', 'Invalid verification code! Please check the 6-digit code again.')
    },
  })
}

const onResetPassword = () => {
  showErrorModal.value = false
  showSuccessModal.value = false
  resetForm.post('/reset-password', {
    preserveScroll: true,
    onFinish: () => resetForm.reset('password', 'password_confirmation'),
    onError: (errors) => {
      showErrorModal.value = true
      errorTitle.value = t('ព័ត៌មានមិនត្រឹមត្រូវ', 'Invalid Information')
      errorMessage.value = errors.code || errors.email || errors.password || t('កូដផ្ទៀងផ្ទាត់មិនត្រឹមត្រូវទេ! សូមពិនិត្យកូដ 6 ខ្ទង់ម្តងទៀត។', 'Invalid verification code! Please check the 6-digit code again.')
      setTimeout(() => {
        showErrorModal.value = false
      }, 4500)
    },
  })
}
</script>

<template>
  <div class="min-h-screen w-full bg-[var(--b1)] dark:bg-[var(--b0)] text-zinc-900 dark:text-[#ededed] flex flex-col justify-between relative font-sans overflow-x-hidden select-none transition-colors duration-300">
    <div class="absolute inset-0 overflow-hidden pointer-events-none z-0">
      <AuthAnimatedBackground />
    </div>

    <AuthTopBar :lang="currentLang" :dark="isDark" @language="selectLanguage(currentLang === 'km' ? 'en' : 'km')" @theme="toggleTheme" />

    <!-- Centered Clean Form Stage (Manus Minimalist Style) -->
    <main class="w-full max-w-[390px] mx-auto px-4 py-4 z-10 my-auto flex flex-col items-center">
      
      <!-- Top Minimalist Icon & Heading -->
      <div class="flex flex-col items-center mb-5 text-center">
        <img :src="logoUrl" alt="E-LMS" width="80" height="80" class="mb-3 size-20" />
        <h1 class="bg-gradient-to-r from-blue-700 via-indigo-700 to-sky-600 bg-clip-text text-center text-2xl font-black tracking-tight text-transparent sm:text-[26px] dark:from-white dark:via-zinc-100 dark:to-sky-100">
          {{ t('ភ្លេចពាក្យសម្ងាត់', 'Forgot Password') }}
        </h1>
        <p class="mt-1.5 text-center text-xs font-semibold text-slate-800 drop-shadow-[0_1px_6px_rgba(255,255,255,0.95)] sm:text-sm dark:text-white/95 dark:drop-shadow-[0_2px_10px_rgba(0,0,0,0.9)]">
          {{ step === 1 ? (currentLang === 'km' ? 'បញ្ចូលគណនីរបស់អ្នកដើម្បីទទួលលេខកូដ OTP' : 'Enter your account to receive OTP code') : !isOtpVerified ? (selectedChannel === 'email' ? (currentLang === 'km' ? 'បញ្ចូលលេខកូដ ៦ ខ្ទង់' : 'Verify OTP code from Email') : (currentLang === 'km' ? 'ផ្ទៀងផ្ទាត់កូដ OTP ពី Telegram' : 'Verify OTP code from Telegram')) : (currentLang === 'km' ? 'កំណត់ពាក្យសម្ងាត់ថ្មីសម្រាប់គណនីរបស់អ្នក' : 'Set a new password for your account') }}
        </p>
      </div>

      <!-- Main Form Container -->
      <div class="w-full space-y-3.5 animate-fade-in">
        
        <!-- STEP 1 FORM: REQUEST OTP -->
        <form v-if="step === 1" @submit.prevent="onRequestCode()" class="space-y-3">
          
          <!-- Input Account -->
          <div class="space-y-1.5 relative">
            <div class="relative">
              <div class="relative"><MethodIcon name="person" class="auth-field-mark" /><input
                v-model="requestForm.email"
                type="text"
                required
                autocomplete="off"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                :placeholder="t('forgot_input_email_placeholder', 'ឈ្មោះគណនី, Email ឬ លេខទូរស័ព្ទ')"
                class="auth-field"
                @focus="isForgotEmailFocused = true"
                @blur="onForgotEmailBlur"
                @keydown="onForgotEmailKeydown"
              /></div>
              <button
                v-if="requestForm.email"
                type="button"
                @click="clearEmail"
                class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer"
                :aria-label="currentLang === 'km' ? 'លុប' : 'Clear'"
              >
                <MethodIcon name="close" class="size-5" />
              </button>

              <!-- Dynamic Auto-Popup Email Suggestions Dropdown -->
              <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 -translate-y-1 scale-98"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 -translate-y-1 scale-98"
              >
                <div
                  v-if="filteredForgotEmailSuggestions.length > 0 && isForgotEmailFocused"
                  class="absolute left-0 right-0 top-full mt-1.5 z-50 bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-xl p-1.5 space-y-1 select-none"
                >
                  <button
                    v-for="(sug, sIdx) in filteredForgotEmailSuggestions"
                    :key="sIdx"
                    type="button"
                    @mousedown.prevent="selectForgotEmailSuggestion(sug.fullEmail)"
                    :class="[
                      'w-full px-3 py-2.5 rounded-xl text-left text-xs flex items-center justify-between transition-all duration-150 cursor-pointer group',
                      selectedForgotSuggestionIndex === sIdx
                        ? 'bg-[#f1edff] dark:bg-zinc-800 ring-1 ring-[#7045f5]/40 text-zinc-950 dark:text-white'
                        : 'hover:bg-zinc-100 dark:hover:bg-zinc-800/70 text-zinc-800 dark:text-zinc-200'
                    ]"
                  >
                    <div class="flex items-center gap-2.5 min-w-0">
                      <MethodIcon :name="sug.name === 'Gmail' ? 'google' : 'email'" class="size-5 shrink-0" />
                      <div class="truncate text-xs font-medium">
                        <span class="text-zinc-900 dark:text-zinc-100 font-semibold">{{ sug.username }}</span>
                        <span class="text-[#5e3ad6] dark:text-[#c4b5fd] font-bold font-mono">{{ sug.domain }}</span>
                      </div>
                    </div>
                  </button>
                </div>
              </Transition>
            </div>
          </div>

          <!-- Channel Selection (Clean Icon + Label Only) -->
          <div class="space-y-1.5 pt-0.5 text-left">
            <label class="text-[11px] font-semibold text-slate-600 dark:text-zinc-400 block px-0.5">
              {{ currentLang === 'km' ? 'ជ្រើសរើសវិធីទទួលលេខកូដ OTP' : 'Choose OTP Delivery Channel' }}
            </label>

            <div class="grid grid-cols-2 gap-2.5">
              <!-- Telegram Option -->
              <button
                type="button"
                @click="selectedChannel = 'telegram'"
                :class="[
                  'py-3.5 px-3 rounded-2xl border text-center transition-all duration-200 cursor-pointer flex flex-col items-center justify-center gap-2 select-none group',
                  selectedChannel === 'telegram'
                    ? 'border-[#7045F5] bg-[#f5f2ff] ring-2 ring-[#7045F5]/25 dark:border-[#a78bfa] dark:bg-[#2a2644]'
                    : 'border-slate-200 dark:border-zinc-800 bg-white dark:bg-[#121214] hover:border-slate-300 dark:hover:border-zinc-700'
                ]"
              >
                <MethodIcon name="phone" class="size-9" />
                <span class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                  Telegram
                </span>
              </button>

              <!-- Email Option -->
              <button
                type="button"
                @click="selectedChannel = 'email'"
                :class="[
                  'py-3.5 px-3 rounded-2xl border text-center transition-all duration-200 cursor-pointer flex flex-col items-center justify-center gap-2 select-none group',
                  selectedChannel === 'email'
                    ? 'border-[#7045F5] bg-[#f5f2ff] ring-2 ring-[#7045F5]/25 dark:border-[#a78bfa] dark:bg-[#2a2644]'
                    : 'border-slate-200 dark:border-zinc-800 bg-white dark:bg-[#121214] hover:border-slate-300 dark:hover:border-zinc-700'
                ]"
              >
                <MethodIcon name="email" class="size-9" />
                <span class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                  {{ currentLang === 'km' ? 'អ៊ីមែល' : 'Email' }}
                </span>
              </button>
            </div>
          </div>

          <!-- Submit Button Step 1 -->
          <button
            type="submit"
            :disabled="requestForm.processing || !requestForm.email"
            class="auth-go"
          >
            <MethodIcon v-if="requestForm.processing" name="wait" class="mr-2 size-4 shrink-0" />
            <span>{{ requestForm.processing ? (currentLang === 'km' ? 'កំពុងផ្ញើ...' : 'Sending...') : (currentLang === 'km' ? 'ផ្ញើលេខកូដ OTP' : 'Send OTP Code') }}</span>
          </button>

        </form>

        <!-- STEP 2 & 3: OTP VERIFICATION & SET PASSWORD -->
        <div v-else class="space-y-3.5">
          
          <!-- Account Display Pill with Edit Button -->
          <div class="flex items-center justify-between auth-card h-[46px] rounded-full px-3.5">
            <div class="flex items-center gap-2 truncate">
              <MethodIcon name="person" class="size-5 shrink-0" />
              <span class="text-xs sm:text-sm font-medium text-slate-900 dark:text-zinc-200 truncate">{{ resetForm.email }}</span>
            </div>
            <button
              type="button"
              @click="resetToStepOne"
              class="text-xs font-semibold text-[#5e3ad6] dark:text-[#c4b5fd] hover:underline cursor-pointer ml-2 shrink-0"
            >
              {{ currentLang === 'km' ? 'កែប្រែ' : 'Change' }}
            </button>
          </div>

          <!-- STAGE 1: OTP VERIFICATION -->
          <div v-if="!isOtpVerified" class="space-y-3">
            
            <!-- Delivery Banner: Email or Telegram -->
            <div
              v-if="selectedChannel === 'email'"
              class="auth-card rounded-2xl p-3.5 flex items-center justify-between gap-3 shadow-2xs"
            >
              <div class="flex items-center gap-2.5">
                <MethodIcon name="email" class="size-8 shrink-0" />
                <div class="leading-tight text-left">
                  <p class="text-xs font-bold text-slate-800 dark:text-slate-100">
                    {{ currentLang === 'km' ? 'បានផ្ញើលេខកូដទៅអ៊ីមែល' : 'OTP Sent to Email' }}
                  </p>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ currentLang === 'km' ? (!resetForm.email.includes('@') && flashData.status || 'បើរកមិនឃើញ សូមមើលក្នុងប្រអប់សារឥតបានការ (Spam)') : 'Please check your inbox or spam folder' }}
                  </p>
                </div>
              </div>
            </div>

            <!-- Telegram Banner -->
            <div
              v-else
              class="auth-card rounded-2xl p-3.5 flex items-center justify-between gap-3 shadow-2xs"
            >
              <div class="flex items-center gap-2.5 min-w-0">
                <MethodIcon name="phone" class="size-8 shrink-0" />
                <div class="leading-tight text-left min-w-0">
                  <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                    {{ flashData.sent_to_telegram
                        ? (currentLang === 'km' ? 'បានផ្ញើកូដ OTP ទៅកាន់ Telegram' : 'OTP Sent to Telegram')
                        : (currentLang === 'km' ? 'បើក Telegram ដើម្បីទទួលកូដ OTP' : 'Open Telegram to get OTP') }}
                  </p>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                    {{ flashData.sent_to_telegram
                        ? (currentLang === 'km' ? 'សូមពិនិត្យមើលសារក្នុង Telegram Bot' : 'Please check your Telegram Bot')
                        : (currentLang === 'km' ? 'ចុច «បើក Telegram» រួចចុច START ដើម្បីយកកូដ' : 'Click "Open Telegram" and tap START') }}
                  </p>
                </div>
              </div>

              <a
                v-if="!flashData.sent_to_telegram"
                :href="flashData.link_telegram_url"
                target="_blank"
                rel="noopener noreferrer"
                class="rounded-full bg-sky-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-800 transition shadow-xs whitespace-nowrap inline-flex items-center gap-1.5 cursor-pointer shrink-0"
              ><MethodIcon name="plane" class="size-4" /><span>{{ currentLang === 'km' ? 'បើក Telegram' : 'Open Telegram' }}</span>
              </a>
            </div>

            <!-- 6-Digit OTP Inputs -->
            <div class="space-y-1.5">
              <div class="grid grid-cols-6 gap-2" @paste="handleCodePaste">
                <input
                  v-for="(digit, idx) in 6"
                  :key="idx"
                  ref="digitInputs"
                  v-model="codeDigits[idx]"
                  type="text"
                  maxlength="6"
                  inputmode="numeric"
                  @paste="handleCodePaste"
                  @input="handleCodeInput(idx, $event)"
                  @keydown="handleCodeKeyDown(idx, $event)"
                  class="w-full h-11 text-center text-lg font-bold font-mono rounded-xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-[#121214] text-slate-900 dark:text-white focus:border-[#7045F5] focus:ring-2 focus:ring-[#7045F5]/20 outline-none"
                />
              </div>
            </div>

            <!-- Verify OTP Button -->
            <button
              type="button"
              @click="onVerifyOtp"
              :disabled="isVerifyingOtp || resetForm.code.length !== 6"
              class="auth-go"
            >
              <MethodIcon v-if="isVerifyingOtp" name="wait" class="mr-2 size-4 shrink-0" />
              <span>{{ isVerifyingOtp ? (currentLang === 'km' ? 'កំពុងផ្ទៀងផ្ទាត់...' : 'Verifying...') : (currentLang === 'km' ? 'ផ្ទៀងផ្ទាត់កូដ OTP' : 'Verify OTP Code') }}</span>
            </button>

            <!-- Channel Switch & Resend Helper -->
            <div class="flex items-center justify-between auth-card rounded-full px-[18px] py-2 text-xs">
              <button
                type="button"
                @click="onRequestCode(selectedChannel === 'telegram' ? 'email' : 'telegram')"
                :disabled="requestForm.processing"
                class="text-slate-500 dark:text-zinc-400 hover:text-blue-600 dark:hover:text-sky-400 font-medium transition cursor-pointer inline-flex items-center gap-1.5"
              >
                <MethodIcon :name="selectedChannel === 'telegram' ? 'email' : 'phone'" class="size-4 shrink-0" />
                <span>
                  {{ selectedChannel === 'telegram'
                      ? (currentLang === 'km' ? 'ផ្ញើតាមអ៊ីមែលជំនួសវិញ' : 'Send via Email instead')
                      : (currentLang === 'km' ? 'ផ្ញើតាម Telegram ជំនួសវិញ' : 'Send via Telegram instead') }}
                </span>
              </button>

              <button
                type="button"
                @click="onRequestCode(selectedChannel)"
                :disabled="requestForm.processing"
                class="text-[#5e3ad6] dark:text-[#c4b5fd] font-semibold hover:underline cursor-pointer"
              >
                {{ requestForm.processing ? (currentLang === 'km' ? 'កំពុងផ្ញើ...' : 'Sending...') : (currentLang === 'km' ? 'ផ្ញើកូដឡើងវិញ' : 'Resend Code') }}
              </button>
            </div>

          </div>

          <!-- STAGE 2: SET NEW PASSWORD -->
          <form v-else @submit.prevent="onResetPassword" class="space-y-3">
            
            <!-- OTP Verified Badge -->
            <div class="p-2.5 bg-emerald-50 dark:bg-emerald-950 border border-emerald-300 dark:border-emerald-800 rounded-full px-3.5! flex items-center gap-2 text-emerald-700 dark:text-emerald-300 text-xs font-semibold shadow-2xs">
              <MethodIcon name="done" class="size-5 shrink-0" />
              <span>{{ currentLang === 'km' ? 'កូដ OTP ផ្ទៀងផ្ទាត់ត្រឹមត្រូវ!' : 'OTP Verified Successfully!' }}</span>
            </div>

            <!-- New Password Input -->
            <div class="relative">
              <div class="relative"><img :src="'/images/duo/lock.svg'" alt="" class="auth-field-mark" /><input
                v-model="resetForm.password"
                :type="showPassword ? 'text' : 'password'"
                required
                autocomplete="new-password"
                :placeholder="currentLang === 'km' ? 'ពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច ៨ តួ)' : 'New password (at least 8 characters)'"
                class="auth-field pr-11!"
              /></div>
              <button
                type="button"
                @click="showPassword = !showPassword" :aria-label="currentLang === 'km' ? (showPassword ? 'លាក់ពាក្យសម្ងាត់' : 'បង្ហាញពាក្យសម្ងាត់') : showPassword ? 'Hide password' : 'Show password'"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors p-1 cursor-pointer"
              >
                <MethodIcon :name="showPassword ? 'eye-off' : 'eye'" class="size-5" />
              </button>
            </div>

            <!-- Confirm Password Input -->
            <div class="relative">
              <div class="relative"><img :src="'/images/duo/lock.svg'" alt="" class="auth-field-mark" /><input
                v-model="resetForm.password_confirmation"
                :type="showConfirmPassword ? 'text' : 'password'"
                required
                autocomplete="new-password"
                :placeholder="currentLang === 'km' ? 'វាយពាក្យសម្ងាត់ថ្មីម្តងទៀត' : 'Type the new password again'"
                class="auth-field pr-11!"
              /></div>
              <button
                type="button"
                @click="showConfirmPassword = !showConfirmPassword" :aria-label="currentLang === 'km' ? (showConfirmPassword ? 'លាក់ពាក្យសម្ងាត់' : 'បង្ហាញពាក្យសម្ងាត់') : showConfirmPassword ? 'Hide password' : 'Show password'"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors p-1 cursor-pointer"
              >
                <MethodIcon :name="showConfirmPassword ? 'eye-off' : 'eye'" class="size-5" />
              </button>
            </div>

            <!-- Submit Button (Save & Login) -->
            <button
              type="submit"
              :disabled="resetForm.processing || resetForm.password.length < 8 || resetForm.password !== resetForm.password_confirmation"
              class="auth-go"
            >
              <MethodIcon v-if="resetForm.processing" name="wait" class="mr-2 size-4 shrink-0" />
              <span>{{ resetForm.processing ? (currentLang === 'km' ? 'កំពុងរក្សាទុក...' : 'Saving...') : (currentLang === 'km' ? 'រក្សាទុកពាក្យសម្ងាត់ថ្មី' : 'Save New Password & Login') }}</span>
            </button>

          </form>

        </div>

        <!-- Footer Navigation Links -->
        <div class="flex items-center justify-between auth-card rounded-full px-[18px] py-2 text-xs">
          <Link href="/login" class="text-slate-800 dark:text-zinc-100 hover:text-blue-600 dark:hover:text-white font-semibold inline-flex items-center transition-colors drop-shadow-[0_1px_6px_rgba(255,255,255,0.95)] dark:drop-shadow-[0_2px_8px_rgba(0,0,0,0.9)]">
            <span>{{ currentLang === 'km' ? 'ត្រឡប់ទៅទំព័រចូល' : 'Back to Sign In' }}</span>
          </Link>
          <Link href="/register" class="text-[#5e3ad6] dark:text-[#c4b5fd] font-bold hover:underline drop-shadow-[0_1px_6px_rgba(255,255,255,0.95)] dark:drop-shadow-[0_2px_8px_rgba(0,0,0,0.9)]">
            {{ currentLang === 'km' ? 'បង្កើតគណនី' : 'Register Account' }}
          </Link>
        </div>

      </div>

      <!-- Footer Terms & Policy Legal Statement -->
      <p class="text-[11px] font-medium text-zinc-800 dark:text-zinc-200 leading-normal text-center mt-6 w-full sm:w-auto max-w-lg px-4 py-1.5 rounded-full bg-white/82 dark:bg-zinc-950/72 backdrop-blur-md border border-white/70 dark:border-white/12 shadow-sm select-text sm:whitespace-nowrap">
        {{ currentLang === 'km' ? 'តាមរយៈការបន្ត អ្នកយល់ព្រមតាម ' : 'By continuing, you agree to our ' }}
        <Link href="/terms" class="text-zinc-950 dark:text-white font-bold hover:text-blue-600 dark:hover:text-sky-300 underline underline-offset-2 transition-colors">
          {{ currentLang === 'km' ? 'លក្ខខណ្ឌប្រើប្រាស់' : 'Terms of Service' }}
        </Link>
        {{ currentLang === 'km' ? ' និងបានអាន ' : ' and have read our ' }}
        <Link href="/privacy" class="text-zinc-950 dark:text-white font-bold hover:text-blue-600 dark:hover:text-sky-300 underline underline-offset-2 transition-colors">
          {{ currentLang === 'km' ? 'គោលការណ៍ឯកជនភាព' : 'Privacy Policy' }}</Link>{{ currentLang === 'km' ? '។' : '.' }}
      </p>

    </main>

    <!-- Compact Success Alert Modal -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-95"
    >
      <div v-if="showSuccessModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 select-none">
        <div class="max-w-[340px] w-full bg-white dark:bg-[#121214] rounded-2xl p-5 shadow-2xl border border-zinc-200 dark:border-zinc-800 text-center flex flex-col items-center space-y-3">
          <MethodIcon name="done" class="size-12" />
          <div class="space-y-1">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
              {{ successTitle || (currentLang === 'km' ? 'ជោគជ័យ!' : 'Success!') }}
            </h3>
            <p class="text-xs text-slate-600 dark:text-zinc-400 leading-relaxed">
              {{ successMessage }}
            </p>
          </div>
          <button
            type="button"
            @click="showSuccessModal = false"
            class="auth-go"
          >
            {{ currentLang === 'km' ? 'យល់ព្រម' : 'Got it' }}
          </button>
        </div>
      </div>
    </Transition>

    <!-- Compact Error Alert Modal -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-95"
    >
      <div v-if="showErrorModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 select-none">
        <div class="max-w-[340px] w-full bg-white dark:bg-[#121214] rounded-2xl p-5 shadow-2xl border border-zinc-200 dark:border-zinc-800 text-center flex flex-col items-center space-y-3">
          <MethodIcon name="warn" class="size-12" />
          <div class="space-y-1">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
              {{ errorTitle || (currentLang === 'km' ? 'ព័ត៌មានមិនត្រឹមត្រូវ' : 'Error') }}
            </h3>
            <p class="text-xs text-slate-600 dark:text-zinc-400 leading-relaxed">
              {{ errorMessage }}
            </p>
          </div>
          <button
            type="button"
            @click="showErrorModal = false"
            class="auth-go"
          >
            {{ currentLang === 'km' ? 'យល់ព្រម' : 'Dismiss' }}
          </button>
        </div>
      </div>
    </Transition>

  </div>
</template>

<style scoped>
/* Progressive Disclosure Animations */
.slide-fade-enter-active {
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.slide-fade-leave-active {
  transition: all 0.25s cubic-bezier(0.7, 0, 0.84, 0);
}
.slide-fade-enter-from {
  transform: translateY(12px);
  opacity: 0;
}
.slide-fade-leave-to {
  transform: translateY(-8px);
  opacity: 0;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.checkmark-path {
  stroke-dasharray: 50;
  stroke-dashoffset: 50;
  animation: checkmarkDraw 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
}

@keyframes checkmarkDraw {
  0% {
    stroke-dashoffset: 50;
    opacity: 0;
  }
  100% {
    stroke-dashoffset: 0;
    opacity: 1;
  }
}

@keyframes floatSlow {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  50% { transform: translateY(-22px) rotate(4deg); }
}

@keyframes floatReverse {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  50% { transform: translateY(22px) rotate(-4deg); }
}

@keyframes spinSlow {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

@keyframes spinReverse {
  from { transform: rotate(360deg); }
  to { transform: rotate(0deg); }
}

@keyframes aurora {
  0% { transform: translate(0%, 0%) rotate(0deg); }
  50% { transform: translate(8%, 8%) rotate(180deg); }
  100% { transform: translate(0%, 0%) rotate(360deg); }
}

.animate-float-slow {
  animation: floatSlow 8s ease-in-out infinite;
}
.animate-float-reverse {
  animation: floatReverse 11s ease-in-out infinite;
}
.animate-spin-slow {
  animation: spinSlow 30s linear infinite;
}
.animate-spin-reverse {
  animation: spinReverse 35s linear infinite;
}
.animate-aurora {
  animation: aurora 25s linear infinite;
}
.animate-pulse-slow {
  animation: pulse 5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
</style>
