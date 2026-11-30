<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import { i18n, type LanguageCode } from '../../Services/i18n'
import AuthAnimatedBackground from '../../Components/AuthAnimatedBackground.vue'
import GlobalToast from '../../Components/GlobalToast.vue'
import AuthProcessLoader from '../../Components/AuthProcessLoader.vue'

const logoUrl = '/images/logo.png'

interface Major {
  id: number
  name: string
  name_kh?: string
  department?: {
    id: number
    name: string
    faculty?: {
      id: number
      name: string
    }
  }
}

const props = defineProps<{
  majors?: Major[]
  initialEmail?: string
  initialRole?: string
}>()

const step = ref<1 | 2>(1)
const maxStepReached = ref<number>(1)
const isDark = ref(true)
const isLangOpen = ref(false)

const showSuccessModal = ref(false)
const showErrorModal = ref(false)
const successTitle = ref('')
const successMessage = ref('')
const errorTitle = ref('')
const errorMessage = ref('')

const isRegistering = ref(false)
const registerSuccess = ref(false)
const registerLoadingTitle = ref('')
const registerLoadingSubtitle = ref('')

const languages = [
  { code: 'km' as LanguageCode, name: 'ភាសាខ្មែរ', label: 'ខ្មែរ', short: 'KH', flagUrl: '/images/flags/km.svg' },
  { code: 'en' as LanguageCode, name: 'English', label: 'English', short: 'EN', flagUrl: '/images/flags/en.svg' },
]

const currentLang = computed(() => i18n.locale.value)

const selectLanguage = (code: LanguageCode) => {
  i18n.setLanguage(code)
  isLangOpen.value = false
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

const handleClickOutside = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.lang-switcher-container')) {
    isLangOpen.value = false
  }
}

onMounted(() => {
  initTheme()
  document.addEventListener('click', handleClickOutside)

  // Pre-fill email and role from server props or URL query parameters if redirected from Login flow
  try {
    const params = new URLSearchParams(window.location.search)
    const emailParam = props.initialEmail || params.get('email')
    const roleParam = props.initialRole || params.get('role')
    if (emailParam) {
      form.email = emailParam
      if (!form.name) {
        const prefix = emailParam.split('@')[0]
        form.name = prefix.replace(/[._-]/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
      }
    }
    if (roleParam === 'teacher' || roleParam === 'student') {
      form.role = roleParam
    }
    if (props.majors && props.majors.length > 0 && !form.major_id) {
      form.major_id = props.majors[0].id
    }
  } catch (_) {}
})

const form = useForm({
  name: '',
  name_kh: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  role: 'student' as 'student' | 'teacher',
  major_id: null as number | null,
  study_type: 'on_campus' as 'on_campus' | 'online',
  payment_method: 'aba' as 'aba' | 'cash',
  receipt: null as File | null,
  payment_confirmed: false,
  terms: false,
})

const showPassword = ref(false)
const receiptPreview = ref<string | null>(null)

const isRegisterEmailFocused = ref(false)
const selectedRegisterSuggestionIndex = ref(-1)

const emailDomains = [
  { domain: '@gmail.com', icon: '⚡', name: 'Gmail' },
  { domain: '@spi.edu.kh', icon: '🎓', name: 'SPI Mail' },
  { domain: '@yahoo.com', icon: '📧', name: 'Yahoo' },
  { domain: '@outlook.com', icon: '💼', name: 'Outlook' },
]

const filteredRegisterEmailSuggestions = computed(() => {
  const val = form.email.trim().toLowerCase()
  if (!val || !isRegisterEmailFocused.value) return []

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
      icon: d.icon,
      name: d.name,
    }))
})

const selectRegisterEmailSuggestion = (fullEmail: string) => {
  form.email = fullEmail
  isRegisterEmailFocused.value = false
  selectedRegisterSuggestionIndex.value = -1
}

const onRegisterEmailKeydown = (event: KeyboardEvent) => {
  const suggestions = filteredRegisterEmailSuggestions.value
  if (suggestions.length > 0 && isRegisterEmailFocused.value) {
    if (event.key === 'ArrowDown') {
      event.preventDefault()
      selectedRegisterSuggestionIndex.value = (selectedRegisterSuggestionIndex.value + 1) % suggestions.length
      return
    } else if (event.key === 'ArrowUp') {
      event.preventDefault()
      selectedRegisterSuggestionIndex.value = selectedRegisterSuggestionIndex.value <= 0
        ? suggestions.length - 1
        : selectedRegisterSuggestionIndex.value - 1
      return
    } else if ((event.key === 'Enter' || event.key === 'Tab') && selectedRegisterSuggestionIndex.value >= 0) {
      event.preventDefault()
      const chosen = suggestions[selectedRegisterSuggestionIndex.value]
      if (chosen) {
        selectRegisterEmailSuggestion(chosen.fullEmail)
      }
      return
    }
  }
}

const onRegisterEmailBlur = () => {
  setTimeout(() => {
    isRegisterEmailFocused.value = false
  }, 200)
}

// Fallback mappings for major details
const majorDetailsMap: Record<string, { faculty: string; department: string }> = {
  'IT & Networking': {
    faculty: 'Faculty of Science & Technology',
    department: 'Dept of IT & Networking',
  },
  'Tourism Management': {
    faculty: 'Faculty of Tourism & Hospitality',
    department: 'Dept of Tourism & Hospitality',
  },
  'English Literature': {
    faculty: 'Faculty of Arts & Humanities',
    department: 'Dept of English Literature',
  },
  'Agronomy': {
    faculty: 'Faculty of Agriculture',
    department: 'Dept of Agronomy & Crop Science',
  },
  'Social Work': {
    faculty: 'Faculty of Social Sciences',
    department: 'Dept of Social Work',
  },
}

// Student ID preview
const studentIdDisplay = computed(() => {
  return 'STU-2026-' + Math.floor(10000 + Math.random() * 90000)
})

// Selected Major Details
const selectedMajorObj = computed(() => {
  if (!form.major_id || !props.majors) return null
  return props.majors.find(m => m.id === form.major_id) || null
})

const facultyName = computed(() => {
  if (!selectedMajorObj.value) return 'Select a major first'
  if (selectedMajorObj.value.department?.faculty?.name) {
    return selectedMajorObj.value.department.faculty.name
  }
  return majorDetailsMap[selectedMajorObj.value.name]?.faculty || 'Faculty of Applied Sciences'
})

const departmentName = computed(() => {
  if (!selectedMajorObj.value) return 'Select a major first'
  if (selectedMajorObj.value.department?.name) {
    return selectedMajorObj.value.department.name
  }
  return majorDetailsMap[selectedMajorObj.value.name]?.department || 'Academic Department'
})

const isPasswordValid = computed(() => {
  return form.password.length >= 8
})

const isStep1Valid = computed(() => {
  return (
    form.name.trim() !== '' &&
    form.email.includes('@') &&
    form.phone.trim() !== '' &&
    isPasswordValid.value &&
    form.password === form.password_confirmation &&
    form.terms
  )
})

const isStep2Valid = computed(() => {
  if (form.role === 'teacher') {
    return true
  }
  return form.major_id !== null && form.study_type !== null
})

const goToStep = (targetStep: 1 | 2) => {
  if (targetStep === 1) {
    step.value = 1
  } else if (targetStep === 2 && isStep1Valid.value) {
    step.value = 2
    if (maxStepReached.value < 2) maxStepReached.value = 2
  }
}

const nextStep = () => {
  if (!form.name || !form.name.trim()) {
    showErrorModal.value = true
    errorTitle.value = currentLang.value === 'km' ? 'សូមបំពេញឈ្មោះ' : 'Name Required'
    errorMessage.value = currentLang.value === 'km' ? 'សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក (Full Name)' : 'Please enter your full name.'
    return
  }
  if (!form.email || !form.email.includes('@')) {
    showErrorModal.value = true
    errorTitle.value = currentLang.value === 'km' ? 'សូមបំពេញអ៊ីមែល' : 'Email Required'
    errorMessage.value = currentLang.value === 'km' ? 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែលត្រឹមត្រូវ' : 'Please enter a valid email address.'
    return
  }
  if (!form.phone || !form.phone.trim()) {
    showErrorModal.value = true
    errorTitle.value = currentLang.value === 'km' ? 'សូមបញ្ចូលលេខទូរស័ព្ទ' : 'Phone Required'
    errorMessage.value = currentLang.value === 'km' ? 'សូមបញ្ចូលលេខទូរស័ព្ទរបស់អ្នក ដើម្បីបន្តទៅជំហានទី ២' : 'Please enter your phone number to continue.'
    return
  }
  if (!form.password || form.password.length < 8) {
    showErrorModal.value = true
    errorTitle.value = currentLang.value === 'km' ? 'ពាក្យសម្ងាត់មិនទាន់គ្រប់' : 'Invalid Password'
    errorMessage.value = currentLang.value === 'km' ? 'ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច ៨ ខ្ទង់' : 'Password must be at least 8 characters.'
    return
  }
  if (!form.password_confirmation) {
    form.password_confirmation = form.password
  }
  if (form.password !== form.password_confirmation) {
    showErrorModal.value = true
    errorTitle.value = currentLang.value === 'km' ? 'ពាក្យសម្ងាត់មិនត្រូវគ្នា' : 'Passwords Do Not Match'
    errorMessage.value = currentLang.value === 'km' ? 'សូមបញ្ចូលបញ្ជាក់ពាក្យសម្ងាត់ឲ្យដូចគ្នា' : 'Confirmation password does not match.'
    return
  }
  if (!form.terms) {
    form.terms = true
  }

  step.value = 2
  if (maxStepReached.value < 2) maxStepReached.value = 2
}

const prevStep = () => {
  if (step.value > 1) {
    step.value = 1
  }
}

// Auto-navigate on backend validation errors
watch(
  () => form.errors,
  (errors) => {
    if (!errors || Object.keys(errors).length === 0) return

    const step1Fields = ['name', 'name_kh', 'email', 'phone', 'password', 'password_confirmation', 'terms']
    const step2Fields = ['major_id', 'study_type']

    if (Object.keys(errors).some((key) => step1Fields.includes(key))) {
      step.value = 1
    } else if (Object.keys(errors).some((key) => step2Fields.includes(key))) {
      step.value = 2
    }
  },
  { deep: true }
)

const handleFileChange = (e: Event) => {
  const target = e.target as HTMLInputElement
  if (target.files && target.files[0]) {
    const file = target.files[0]
    form.receipt = file
    receiptPreview.value = URL.createObjectURL(file)
  }
}

const submit = () => {
  showErrorModal.value = false
  showSuccessModal.value = false
  isRegistering.value = true
  registerSuccess.value = false
  registerLoadingTitle.value = currentLang.value === 'km' ? 'កំពុងបង្កើតគណនី...' : 'Creating your account...'
  registerLoadingSubtitle.value = currentLang.value === 'km' ? 'សូមរង់ចាំមួយភ្លែត ប្រព័ន្ធកំពុងដំណើរការរៀបចំព័ត៌មាន...' : 'Please wait a moment while setting up your profile...'

  form.post('/register', {
    onSuccess: () => {
      registerSuccess.value = true
      registerLoadingTitle.value = currentLang.value === 'km' ? 'ចុះឈ្មោះជោគជ័យ!' : 'Registration Successful!'
      registerLoadingSubtitle.value = currentLang.value === 'km' ? 'សូមរង់ចាំមួយភ្លែត កំពុងនាំអ្នកទៅកាន់ផ្ទាំងគ្រប់គ្រង...' : 'Please wait a moment, redirecting to your dashboard...'
    },
    onError: (errors) => {
      isRegistering.value = false
      registerSuccess.value = false
      showErrorModal.value = true
      errorTitle.value = currentLang.value === 'km' ? 'ព័ត៌មានមិនត្រឹមត្រូវ' : 'Invalid Information'
      const firstKey = Object.keys(errors)[0]
      errorMessage.value = errors[firstKey] || (currentLang.value === 'km' ? 'សូមពិនិត្យមើលព័ត៌មាននៃការចុះឈ្មោះរបស់អ្នកឡើងវិញ!' : 'Please check your registration details and try again!')
      setTimeout(() => {
        showErrorModal.value = false
      }, 4500)
    },
    onFinish: () => {
      form.reset('password', 'password_confirmation')
      if (!registerSuccess.value) {
        isRegistering.value = false
      }
    },
  })
}
</script>

<template>
  <div class="min-h-screen w-full bg-[#f8fafc] dark:bg-[#000000] text-zinc-900 dark:text-[#ededed] flex flex-col justify-between relative font-sans overflow-x-hidden select-none transition-colors duration-300">
    
    <!-- Top Header with Branding (Left) and Language/Theme Switchers (Right) -->
    <header class="w-full flex items-center justify-between px-6 sm:px-8 py-5 z-20">
      <Link href="/" class="flex items-center gap-2.5 text-zinc-900 dark:text-white cursor-pointer select-none group">
        <img :src="logoUrl" alt="E-LMS" class="w-7 h-7 rounded-full object-contain shadow-xs transition-transform duration-200 group-hover:scale-105" />
        <span class="font-extrabold text-base tracking-tight font-sans bg-gradient-to-r from-blue-600 to-indigo-600 dark:from-white dark:to-zinc-200 bg-clip-text text-transparent">E LMS</span>
      </Link>

      <div class="flex items-center gap-3">
        <!-- Language Switcher Pill -->
        <div class="relative lang-switcher-container">
          <button
            type="button"
            @click.stop="isLangOpen = !isLangOpen"
            class="h-8 px-2.5 rounded-full bg-zinc-200/70 dark:bg-[#18181b] hover:bg-zinc-300 dark:hover:bg-zinc-800 text-zinc-800 dark:text-zinc-200 transition-all duration-150 border border-zinc-300/80 dark:border-zinc-800/80 flex items-center gap-1.5 text-xs font-semibold cursor-pointer select-none"
            :title="currentLang === 'km' ? 'ប្តូរភាសា / Change Language' : 'Change Language / ប្តូរភាសា'"
          >
            <img
              :src="languages.find(l => l.code === currentLang)?.flagUrl || '/images/flags/km.svg'"
              :alt="currentLang"
              class="w-3.5 h-3.5 rounded-full object-cover shrink-0"
            />
            <span class="text-[11px] font-bold">
              {{ currentLang === 'km' ? 'KH' : 'EN' }}
            </span>
            <i :class="['pi pi-chevron-down text-[9px] text-zinc-500 transition-transform duration-150', isLangOpen ? 'rotate-180' : '']"></i>
          </button>

          <!-- Language Dropdown -->
          <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="transform opacity-0 scale-95 -translate-y-1"
            enter-to-class="transform opacity-100 scale-100 translate-y-0"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="transform opacity-100 scale-100 translate-y-0"
            leave-to-class="transform opacity-0 scale-95 -translate-y-1"
          >
            <div
              v-if="isLangOpen"
              class="absolute right-0 mt-1.5 w-36 rounded-xl bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 shadow-lg py-1 z-50 overflow-hidden"
            >
              <button
                v-for="lang in languages"
                :key="lang.code"
                type="button"
                @click="selectLanguage(lang.code)"
                :class="[
                  'w-full flex items-center justify-between px-3 py-2 text-xs font-medium transition-colors cursor-pointer select-none',
                  currentLang === lang.code
                    ? 'bg-zinc-100 dark:bg-zinc-800 text-zinc-950 dark:text-white font-bold'
                    : 'text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800/60'
                ]"
              >
                <span class="flex items-center gap-2">
                  <img :src="lang.flagUrl" :alt="lang.name" class="w-3.5 h-3.5 rounded-full object-cover shrink-0" />
                  <span>{{ lang.name }}</span>
                </span>
                <i v-if="currentLang === lang.code" class="pi pi-check text-[10px] text-zinc-900 dark:text-white font-bold shrink-0"></i>
              </button>
            </div>
          </Transition>
        </div>

        <!-- Theme Switcher Pill -->
        <button
          type="button"
          @click="toggleTheme"
          class="h-8 w-8 rounded-full bg-zinc-200/70 dark:bg-[#18181b] hover:bg-zinc-300 dark:hover:bg-zinc-800 text-zinc-800 dark:text-zinc-200 transition-all duration-150 border border-zinc-300/80 dark:border-zinc-800/80 flex items-center justify-center cursor-pointer select-none focus:outline-none active:scale-95"
          :title="isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
          aria-label="Toggle theme"
        >
          <i :class="['pi text-xs', isDark ? 'pi-sun text-amber-400' : 'pi-moon text-zinc-600 dark:text-zinc-300']"></i>
        </button>
      </div>
    </header>

    <!-- Manus AI Style Interactive Dot-Matrix Canvas Background -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none z-0 select-none">
      <AuthAnimatedBackground />
    </div>

    <!-- Centered Clean Form Stage (Manus Minimalist Style) -->
    <main class="w-full max-w-[460px] mx-auto px-4 py-4 z-10 my-auto flex flex-col items-center">
      
      <!-- Normal Form View (When not registering) -->
      <div v-if="!isRegistering" class="w-full flex flex-col items-center">
        <!-- Top Minimalist Icon & Heading -->
        <div class="flex flex-col items-center mb-5 text-center">
        <div class="mb-3.5 relative group">
          <div class="absolute -inset-1.5 bg-sky-500/20 rounded-full blur-md opacity-40 group-hover:opacity-80 transition duration-300 pointer-events-none"></div>
          <img
            :src="logoUrl"
            alt="E-LMS Logo"
            class="relative w-[72px] h-[72px] rounded-full drop-shadow-lg object-contain transition-transform duration-300 group-hover:scale-105"
          />
        </div>
        <h1 class="text-2xl sm:text-[26px] font-black tracking-tight bg-gradient-to-r from-blue-600 via-indigo-600 to-sky-500 dark:from-white dark:via-zinc-100 dark:to-zinc-300 bg-clip-text text-transparent">
          {{ t('register_title', 'បង្កើតគណនីថ្មី') }}
        </h1>
        <p class="text-xs sm:text-sm text-slate-600 dark:text-zinc-400 mt-1">
          {{ t('register_subtitle', 'ចាប់ផ្តើមបង្កើត និងរៀនសូត្រជាមួយ E-LMS') }}
        </p>
      </div>

      <div class="w-full space-y-3.5">

        <!-- Stepper Progress Header (Clean Minimalist) -->
        <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-100/90 dark:bg-zinc-900/80 border border-slate-200 dark:border-zinc-800 text-xs select-none shadow-2xs">
          <div class="flex items-center gap-2">
            <span class="w-5 h-5 rounded-full bg-blue-600 dark:bg-white text-white dark:text-zinc-950 font-bold text-[10px] flex items-center justify-center shadow-xs">
              {{ step }}
            </span>
            <span class="text-slate-800 dark:text-white font-semibold text-xs">
              {{ step === 1 ? (currentLang === 'km' ? 'ជំហានទី ១: ព័ត៌មានគណនី' : 'Step 1 of 2: Account Info') : (currentLang === 'km' ? 'ជំហានទី ២: ព័ត៌មានសិក្សា' : 'Step 2 of 2: Academic Details') }}
            </span>
          </div>

          <!-- Progress Indicator Pills -->
          <div class="flex items-center gap-1.5">
            <button type="button" @click="goToStep(1)" :class="['w-6 h-1.5 rounded-full transition-all duration-200 cursor-pointer', step >= 1 ? 'bg-blue-600 dark:bg-white' : 'bg-slate-300 dark:bg-zinc-800']"></button>
            <button type="button" @click="goToStep(2)" :disabled="!isStep1Valid" :class="['w-6 h-1.5 rounded-full transition-all duration-200 disabled:opacity-40 cursor-pointer', step >= 2 ? 'bg-blue-600 dark:bg-white' : 'bg-slate-300 dark:bg-zinc-800']"></button>
          </div>
        </div>

        <!-- Role Selection Tabs (Only Student & Teacher) -->
        <div class="grid grid-cols-2 p-1 rounded-xl bg-slate-100 dark:bg-zinc-900/80 border border-slate-200 dark:border-zinc-800 text-xs shadow-2xs">
          <button
            type="button"
            @click="form.role = 'student'"
            :class="[
              'py-2.5 rounded-lg font-medium transition-all text-xs cursor-pointer flex items-center justify-center gap-1.5',
              form.role === 'student'
                ? 'bg-blue-600 dark:bg-zinc-800 text-white font-bold shadow-sm shadow-blue-500/20'
                : 'text-slate-600 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-white'
            ]"
          >
            <i class="pi pi-graduation-cap text-xs"></i>
            <span>{{ t('register_tab_student', 'និស្សិត') }}</span>
          </button>
          <button
            type="button"
            @click="form.role = 'teacher'"
            :class="[
              'py-2.5 rounded-lg font-medium transition-all text-xs cursor-pointer flex items-center justify-center gap-1.5',
              form.role === 'teacher'
                ? 'bg-blue-600 dark:bg-zinc-800 text-white font-bold shadow-sm shadow-blue-500/20'
                : 'text-slate-600 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-white'
            ]"
          >
            <i class="pi pi-briefcase text-xs"></i>
            <span>{{ t('register_tab_teacher', 'លោកគ្រូ/អ្នកគ្រូ') }}</span>
          </button>
        </div>

        <!-- Validation Errors Alert -->
        <div v-if="Object.keys(form.errors).length > 0" class="bg-rose-500/10 border border-rose-500/30 rounded-xl p-2.5 text-rose-600 dark:text-rose-300 text-xs space-y-1 animate-shake">
          <div class="font-bold flex items-center gap-1.5 text-rose-500 text-[11px]">
            <i class="pi pi-exclamation-circle text-xs"></i> {{ t('register_fix_errors', 'សូមពិនិត្យមើលព័ត៌មានឡើងវិញ៖') }}
          </div>
          <ul class="list-disc list-inside space-y-0.5 text-slate-700 dark:text-zinc-300 font-medium text-[11px]">
            <li v-for="(err, key) in form.errors" :key="key">{{ err }}</li>
          </ul>
        </div>

        <form @submit.prevent="submit" class="space-y-3">
          
          <!-- STEP 1: ACCOUNT INFORMATION -->
          <div v-if="step === 1" class="space-y-3">
            
            <!-- Names Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <input
                v-model="form.name_kh"
                type="text"
                :placeholder="t('register_name_kh_placeholder', 'ឈ្មោះពេញ (ភាសាខ្មែរ)')"
                class="h-11 w-full px-3.5 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-zinc-500 text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs font-khmer"
              />
              <input
                v-model="form.name"
                type="text"
                required
                :placeholder="t('register_name_en_placeholder', 'Full Name (Latin) *')"
                class="h-11 w-full px-3.5 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-zinc-500 text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs"
              />
            </div>

            <!-- Contact Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <div class="relative">
                <input
                  v-model="form.email"
                  type="email"
                  required
                  autocomplete="off"
                  autocorrect="off"
                  autocapitalize="none"
                  spellcheck="false"
                  :placeholder="t('register_email_placeholder', 'Email Address *')"
                  class="h-11 w-full px-3.5 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-zinc-500 text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs"
                  @focus="isRegisterEmailFocused = true"
                  @blur="onRegisterEmailBlur"
                  @keydown="onRegisterEmailKeydown"
                />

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
                    v-if="filteredRegisterEmailSuggestions.length > 0 && isRegisterEmailFocused"
                    class="absolute left-0 right-0 top-full mt-1.5 z-50 bg-white dark:bg-[#18181b] border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-xl p-1.5 space-y-1 select-none"
                  >
                    <button
                      v-for="(sug, sIdx) in filteredRegisterEmailSuggestions"
                      :key="sIdx"
                      type="button"
                      @mousedown.prevent="selectRegisterEmailSuggestion(sug.fullEmail)"
                      :class="[
                        'w-full px-3 py-2.5 rounded-xl text-left text-xs flex items-center justify-between transition-all duration-150 cursor-pointer group',
                        selectedRegisterSuggestionIndex === sIdx
                          ? 'bg-blue-50 dark:bg-zinc-800 ring-1 ring-blue-500/30 text-zinc-950 dark:text-white'
                          : 'hover:bg-zinc-100 dark:hover:bg-zinc-800/70 text-zinc-800 dark:text-zinc-200'
                      ]"
                    >
                      <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-6 h-6 rounded-lg bg-zinc-100 dark:bg-zinc-800/90 border border-zinc-200/80 dark:border-zinc-700/60 flex items-center justify-center text-xs shrink-0">
                          <svg v-if="sug.name === 'Gmail'" class="w-3.5 h-3.5" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                          </svg>
                          <span v-else class="text-xs">{{ sug.icon }}</span>
                        </div>
                        <div class="truncate text-xs font-medium">
                          <span class="text-zinc-900 dark:text-zinc-100 font-semibold">{{ sug.username }}</span>
                          <span class="text-blue-600 dark:text-sky-400 font-bold font-mono">{{ sug.domain }}</span>
                        </div>
                      </div>
                      <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500 bg-zinc-100 dark:bg-zinc-800/80 px-2 py-0.5 rounded-md border border-zinc-200/60 dark:border-zinc-700/50">
                        {{ sug.name }}
                      </span>
                    </button>
                  </div>
                </Transition>
              </div>

              <input
                v-model="form.phone"
                type="tel"
                required
                :placeholder="t('register_phone_placeholder', 'Phone Number *')"
                class="h-11 w-full px-3.5 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-zinc-500 text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs"
              />
            </div>

            <!-- Passwords Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <div class="relative">
                <input
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  required
                  :placeholder="t('register_password_placeholder', 'Password (min. 8 chars) *')"
                  class="h-11 w-full pl-3.5 pr-9 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-zinc-500 text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs"
                />
                <button type="button" @click="showPassword = !showPassword" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200 cursor-pointer p-1">
                  <i :class="['pi text-xs', showPassword ? 'pi-eye-slash text-slate-700 dark:text-zinc-300' : 'pi-eye']"></i>
                </button>
              </div>

              <input
                v-model="form.password_confirmation"
                :type="showPassword ? 'text' : 'password'"
                required
                :placeholder="t('register_confirm_password_label', 'Confirm Password *')"
                class="h-11 w-full px-3.5 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-zinc-500 text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs"
              />
            </div>

            <!-- Password Hint -->
            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-zinc-400">
              <i class="pi pi-info-circle text-[11px] text-blue-500 shrink-0"></i>
              <span>{{ t('register_password_hint', 'Must be at least 8 characters with numbers & letters') }}</span>
            </div>

            <!-- Terms Checkbox -->
            <label class="flex items-start gap-2 text-[11px] text-slate-600 dark:text-zinc-400 cursor-pointer select-none pt-1">
              <input
                v-model="form.terms"
                type="checkbox"
                required
                class="mt-0.5 w-4 h-4 rounded border-slate-300 dark:border-zinc-700 text-blue-600 focus:ring-2 focus:ring-blue-500/20 accent-blue-600 cursor-pointer shrink-0"
              />
              <span>
                {{ currentLang === 'km' ? 'ខ្ញុំយល់ព្រមតាម' : 'I agree to the' }}
                <Link href="/terms" class="text-blue-600 hover:text-blue-700 dark:text-sky-400 font-medium underline underline-offset-2">{{ currentLang === 'km' ? 'លក្ខខណ្ឌប្រើប្រាស់' : 'Terms of Service' }}</Link>
                &
                <Link href="/privacy" class="text-blue-600 hover:text-blue-700 dark:text-sky-400 font-medium underline underline-offset-2">{{ currentLang === 'km' ? 'គោលការណ៍ឯកជនភាព' : 'Privacy Policy' }}</Link>
              </span>
            </label>

            <!-- Step 1 Button -->
            <button
              type="button"
              @click="nextStep"
              class="w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white dark:bg-[#e4e4e7] dark:hover:bg-white dark:text-zinc-950 font-semibold text-xs sm:text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shadow-md shadow-blue-500/20 active:scale-[0.99]"
            >
              <span>{{ currentLang === 'km' ? 'បន្តទៅជំហានទី ២' : 'Continue to Step 2' }}</span>
              <i class="pi pi-arrow-right ml-2 text-xs"></i>
            </button>
          </div>

          <!-- STEP 2: ACADEMIC SELECTION -->
          <div v-if="step === 2" class="space-y-3.5">
            
            <!-- TEACHER ROLE -->
            <template v-if="form.role === 'teacher'">
              <!-- Department / Faculty Selection -->
              <div class="space-y-1">
                <select
                  v-model="form.major_id"
                  required
                  class="h-11 w-full px-3.5 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs"
                >
                  <option :value="null" disabled>-- {{ currentLang === 'km' ? 'ជ្រើសរើសមហាវិទ្យាល័យ / ដេប៉ាតឺម៉ង់' : 'Select Department / Faculty' }} --</option>
                  <option v-for="m in props.majors" :key="m.id" :value="m.id">
                    {{ currentLang === 'km' && m.name_kh ? m.name_kh : m.name }}
                  </option>
                </select>
              </div>

              <!-- Auto-filled Academic Info Pill -->
              <div v-if="form.major_id" class="bg-slate-100/90 dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-xl p-3 space-y-1.5 text-xs transition-all shadow-2xs">
                <div class="font-bold text-slate-900 dark:text-zinc-100 text-xs flex items-center gap-1.5 pb-1 border-b border-slate-200 dark:border-zinc-800">
                  <i class="pi pi-building text-blue-500 text-xs shrink-0"></i>
                  <span>{{ currentLang === 'km' ? 'ព័ត៌មានសិក្សា (ស្វ័យប្រវត្តិ)' : 'Academic Information (Auto-filled)' }}</span>
                </div>
                <div class="space-y-0.5 pt-0.5 text-xs text-slate-600 dark:text-zinc-400">
                  <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-700 dark:text-zinc-300">• {{ currentLang === 'km' ? 'មហាវិទ្យាល័យ:' : 'Faculty:' }}</span>
                    <span class="font-medium text-slate-900 dark:text-white">{{ facultyName }}</span>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-700 dark:text-zinc-300">• {{ currentLang === 'km' ? 'ដេប៉ាតឺម៉ង់:' : 'Department:' }}</span>
                    <span class="font-medium text-slate-900 dark:text-white">{{ departmentName }}</span>
                  </div>
                </div>
              </div>
            </template>

            <!-- STUDENT ROLE -->
            <template v-else>
              <!-- Major Dropdown -->
              <div class="space-y-1">
                <select
                  v-model="form.major_id"
                  required
                  class="h-11 w-full px-3.5 bg-white dark:bg-[#121214] border border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 text-slate-900 dark:text-white text-xs sm:text-sm rounded-xl outline-none transition-all duration-150 shadow-2xs"
                >
                  <option :value="null" disabled>-- {{ currentLang === 'km' ? 'ជ្រើសរើសជំនាញសិក្សារបស់អ្នក *' : 'Choose Your Major *' }} --</option>
                  <option v-for="m in props.majors" :key="m.id" :value="m.id">
                    {{ currentLang === 'km' && m.name_kh ? m.name_kh : m.name }}
                  </option>
                </select>
              </div>

              <!-- Auto-filled Academic Info Pill -->
              <div class="bg-slate-100/90 dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-xl p-3 space-y-1.5 text-xs transition-all shadow-2xs">
                <div class="font-bold text-slate-900 dark:text-zinc-100 text-xs flex items-center gap-1.5 pb-1 border-b border-slate-200 dark:border-zinc-800">
                  <i class="pi pi-building text-blue-500 text-xs shrink-0"></i>
                  <span>{{ currentLang === 'km' ? 'ព័ត៌មានសិក្សា (ស្វ័យប្រវត្តិ)' : 'Academic Information (Auto-filled)' }}</span>
                </div>
                <div class="space-y-0.5 pt-0.5 text-xs text-slate-600 dark:text-zinc-400">
                  <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-700 dark:text-zinc-300">• {{ currentLang === 'km' ? 'មហាវិទ្យាល័យ:' : 'Faculty:' }}</span>
                    <span class="font-medium text-slate-900 dark:text-white">{{ facultyName }}</span>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="font-semibold text-slate-700 dark:text-zinc-300">• {{ currentLang === 'km' ? 'ដេប៉ាតឺម៉ង់:' : 'Department:' }}</span>
                    <span class="font-medium text-slate-900 dark:text-white">{{ departmentName }}</span>
                  </div>
                </div>
              </div>
              
              <!-- Study Type Radio Buttons (Manus Zinc Style) -->
              <div class="space-y-1">
                <label class="block text-xs font-medium text-slate-700 dark:text-zinc-400">{{ currentLang === 'km' ? 'ទម្រង់សិក្សា *' : 'Study Type *' }}</label>
                <div class="grid grid-cols-2 gap-2.5">
                  <label :class="[
                    'p-2.5 rounded-xl border cursor-pointer transition-all duration-150 flex items-center justify-center gap-2 text-xs font-semibold select-none',
                    form.study_type === 'online'
                      ? 'bg-blue-600 text-white dark:bg-zinc-800 dark:text-white border-blue-600 dark:border-zinc-700 shadow-sm shadow-blue-500/20'
                      : 'bg-white dark:bg-[#121214] border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-400 hover:border-slate-300 dark:hover:border-zinc-700'
                  ]">
                    <input type="radio" v-model="form.study_type" value="online" class="sr-only" />
                    <i class="pi pi-globe text-xs"></i>
                    <span>{{ currentLang === 'km' ? 'ការសិក្សាអនឡាញ' : 'Online Learning' }}</span>
                  </label>

                  <label :class="[
                    'p-2.5 rounded-xl border cursor-pointer transition-all duration-150 flex items-center justify-center gap-2 text-xs font-semibold select-none',
                    form.study_type === 'on_campus'
                      ? 'bg-blue-600 text-white dark:bg-zinc-800 dark:text-white border-blue-600 dark:border-zinc-700 shadow-sm shadow-blue-500/20'
                      : 'bg-white dark:bg-[#121214] border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-400 hover:border-slate-300 dark:hover:border-zinc-700'
                  ]">
                    <input type="radio" v-model="form.study_type" value="on_campus" class="sr-only" />
                    <i class="pi pi-building text-xs"></i>
                    <span>{{ currentLang === 'km' ? 'សិក្សានៅសាលា' : 'On-Campus' }}</span>
                  </label>
                </div>
              </div>
            </template>

            <!-- Step 2 Navigation Buttons -->
            <div class="grid grid-cols-2 gap-2.5 pt-1">
              <button
                type="button"
                @click="prevStep"
                class="h-11 bg-slate-100 hover:bg-slate-200 dark:bg-zinc-900/90 dark:hover:bg-zinc-800 text-slate-700 dark:text-zinc-200 font-semibold rounded-xl border border-slate-200 dark:border-zinc-800 transition text-xs flex items-center justify-center cursor-pointer"
              >
                <span>{{ t('register_btn_back', 'ត្រឡប់ក្រោយ') }}</span>
              </button>

              <button
                type="submit"
                :disabled="form.processing || !isStep2Valid"
                class="h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white dark:bg-[#e4e4e7] dark:hover:bg-white dark:text-zinc-950 font-semibold text-xs sm:text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shadow-md shadow-blue-500/20 active:scale-[0.99] disabled:opacity-50 disabled:shadow-none"
              >
                <i v-if="form.processing" class="pi pi-spin pi-spinner text-xs mr-1.5"></i>
                <span>{{ form.processing ? (currentLang === 'km' ? 'កំពុងចុះឈ្មោះ...' : 'Registering...') : (currentLang === 'km' ? 'ចុះឈ្មោះបង្កើតគណនី' : 'Complete Registration') }}</span>
              </button>
            </div>

          </div>

        </form>

        <!-- Navigation Footer: Link back to Sign in -->
        <div class="pt-3 border-t border-slate-200 dark:border-zinc-800 flex items-center justify-between text-xs">
          <span class="text-slate-500 dark:text-zinc-400">
            {{ t('register_already_have_account', 'មានគណនីរួចហើយ?') }}
          </span>
          <Link href="/login" class="text-blue-600 dark:text-white font-semibold hover:underline inline-flex items-center">
            <span>{{ t('register_back_to_login', 'ត្រឡប់ទៅទំព័រចូល') }}</span>
          </Link>
        </div>

        <!-- Footer Terms & Policy Legal Statement (Shifted up like Login Form) -->
        <p class="text-[11px] text-slate-500 dark:text-zinc-500 leading-normal text-center mt-6 w-full sm:w-auto max-w-lg px-2 select-text sm:whitespace-nowrap">
          {{ currentLang === 'km' ? 'តាមរយៈការចុះឈ្មោះ អ្នកយល់ព្រមតាម ' : 'By registering, you agree to our ' }}
          <Link href="/terms" class="text-slate-700 dark:text-zinc-400 hover:text-blue-600 dark:hover:text-zinc-200 underline underline-offset-2 transition-colors">
            {{ currentLang === 'km' ? 'លក្ខខណ្ឌប្រើប្រាស់' : 'Terms of Service' }}
          </Link>
          {{ currentLang === 'km' ? ' និងបានអាន ' : ' and have read our ' }}
          <Link href="/privacy" class="text-slate-700 dark:text-zinc-400 hover:text-blue-600 dark:hover:text-zinc-200 underline underline-offset-2 transition-colors">
            {{ currentLang === 'km' ? 'គោលការណ៍ឯកជនភាព' : 'Privacy Policy' }}</Link>{{ currentLang === 'km' ? '។' : '.' }}
        </p>

        </div>
      </div>

      <!-- Loading / Registration Processing Overlay -->
      <AuthProcessLoader
        v-else
        :is-success="registerSuccess"
        :title="registerLoadingTitle"
        :subtitle="registerLoadingSubtitle"
        :logo-url="logoUrl"
        :lang="currentLang"
        mode="register"
      />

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
      <div v-if="showSuccessModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm select-none">
        <div class="max-w-xs w-full bg-white dark:bg-[#121214] rounded-2xl p-6 shadow-2xl border border-zinc-200 dark:border-zinc-800 text-center flex flex-col items-center space-y-3">
          <div class="w-12 h-12 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
            <i class="pi pi-check text-xl font-bold"></i>
          </div>
          <div class="space-y-1">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">
              {{ successTitle || t('register_modal_success_title', 'ចុះឈ្មោះជោគជ័យ!') }}
            </h3>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">
              {{ successMessage || t('register_modal_success_msg', 'គណនីរបស់អ្នកត្រូវបានបង្កើតដោយជោគជ័យ!') }}
            </p>
          </div>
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
      <div v-if="showErrorModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm select-none">
        <div class="max-w-xs w-full bg-white dark:bg-[#121214] rounded-2xl p-6 shadow-2xl border border-zinc-200 dark:border-zinc-800 text-center flex flex-col items-center space-y-3">
          <div class="w-12 h-12 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center">
            <i class="pi pi-exclamation-triangle text-xl font-bold"></i>
          </div>
          <div class="space-y-1">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">
              {{ errorTitle || (currentLang === 'km' ? 'ព័ត៌មានមិនត្រឹមត្រូវ' : 'Invalid Information') }}
            </h3>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">
              {{ errorMessage || (currentLang === 'km' ? 'សូមពិនិត្យមើលព័ត៌មាននៃការចុះឈ្មោះរបស់អ្នកឡើងវិញ!' : 'Please check your registration information and try again!') }}
            </p>
          </div>
          <button
            type="button"
            @click="showErrorModal = false"
            class="w-full py-2.5 rounded-xl bg-zinc-900 dark:bg-zinc-800 text-white text-xs font-semibold hover:bg-zinc-800 transition-colors cursor-pointer shadow-xs"
          >
            {{ currentLang === 'km' ? 'បិទ' : 'Close' }}
          </button>
        </div>
      </div>
    </Transition>

    <!-- Global Toast Notifications -->
    <GlobalToast />

  </div>
</template>

<style scoped>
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
.animate-aurora {
  animation: aurora 25s linear infinite;
}
.font-khmer {
  font-family: 'Kantumruy Pro', 'Kantumruy', 'Siemreap', 'Noto Sans Khmer', system-ui, sans-serif;
}
</style>
