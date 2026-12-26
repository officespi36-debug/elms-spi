<script setup lang="ts">
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { useForm, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import QRCode from 'qrcode'
import { useAppToast } from '@/composables/useAppToast'
import { i18n } from '@/Services/i18n'
import StudentIdCard from '@/Components/Student/IdCard/StudentIdCard.vue'
import StudentIdCardVerification from '@/Components/Student/IdCard/StudentIdCardVerification.vue'
import DashCard from '@/Components/Student/DashCard.vue'
import { resizeAvatarFile } from '@/composables/resizeAvatar'
import {
  Activity, AlertTriangle, Award, BadgeCheck, BookOpen, Building2, CalendarDays, Camera, CheckCircle2,
  ChevronRight, ClipboardCheck, CreditCard, Download, Eye, EyeOff, FileText, GraduationCap, History, Inbox,
  KeyRound, ListChecks, Loader2, Lock, LogOut, Mail, Monitor, PenLine, Phone, Save, Send, ShieldCheck,
  Smartphone, UserRound, Wallet, X,
} from 'lucide-vue-next'

interface MissingFieldItem {
  key: string
  label_en: string
  label_km: string
  tab: string
}

interface ProfileData {
  id: number
  name: string
  name_kh?: string
  email: string
  student_id: string
  avatar_url?: string | null
  phone?: string
  telegram_username?: string
  gender?: string
  dob?: string
  bio?: string
  status: string
  is_active: boolean
  language?: string
  completion_percent: number
  missing_fields?: MissingFieldItem[]
}

interface IdCardData {
  card_no: string
  token: string
  verify_url: string
  issued_at?: string
  issued_at_kh?: string
  expires_at?: string
  expires_at_kh?: string
  status: 'active' | 'revoked' | 'pending' | 'expired'
  is_official: boolean
  is_live_verified?: boolean
  days_remaining?: number
  is_expiring_soon?: boolean
  approved_at?: string
  approved_at_kh?: string
  institution: string
  institution_kh: string
}

interface AcademicData {
  faculty: string
  faculty_kh: string
  department: string
  department_kh: string
  major: string
  major_kh: string
  intake_year?: string
  intake_year_kh?: string
  term: string
  term_kh?: string
  degree_level: string
  study_type: string
  gpa?: string | null
  total_credits?: number | null
}

interface ActiveSessionItem {
  id: string
  is_current: boolean
  ip_address: string
  browser: string
  platform: string
  device: string
  last_active: string
}

interface LoginHistoryItem {
  id: number
  ip_address: string
  device: string
  browser: string
  status: string
  time: string
}

interface SecurityData {
  active_sessions: ActiveSessionItem[]
  login_history: LoginHistoryItem[]
  two_factor: {
    supported: boolean
    status_text: string
  }
}

interface ChangeRequestItem {
  id: number
  field_name: string
  old_value: string
  new_value: string
  reason: string
  status: 'pending' | 'approved' | 'rejected'
  created_at: string
}

interface ActivityLogItem {
  id: string
  type: 'lesson' | 'quiz' | 'assignment' | 'payment' | 'certificate'
  action: string
  action_kh?: string
  detail: string
  detail_kh?: string
  time: string
  timestamp?: string
}

const props = defineProps<{
  activeTab?: string
  profile: ProfileData
  idCard: IdCardData
  academic: AcademicData
  security: SecurityData
  changeRequests?: ChangeRequestItem[]
  activityLogs?: ActivityLogItem[]
}>()

const page = usePage<any>()
const cardLogoUrl = '/images/logo.png'
const toast = useAppToast()

// 1. Language detection (Reactive with global i18n service)
const currentLang = computed<'km' | 'en'>(() => (i18n.locale.value === 'en' ? 'en' : 'km'))

// 2. Tab Navigation
const validTabs = ['id-card', 'personal', 'academic', 'security', 'history']
const currentTab = ref(props.activeTab && validTabs.includes(props.activeTab) ? props.activeTab : 'id-card')

const selectTab = (tab: string) => {
  if (!validTabs.includes(tab)) return
  currentTab.value = tab
  try {
    const url = new URL(window.location.href)
    url.searchParams.set('tab', tab)
    window.history.replaceState({}, '', url.toString())
  } catch (e) {
  }
}

// Arrow Key Navigation for Accessibility
const onTabKeydown = (e: KeyboardEvent, index: number) => {
  if (e.key === 'ArrowRight') {
    const nextIndex = (index + 1) % validTabs.length
    selectTab(validTabs[nextIndex])
  } else if (e.key === 'ArrowLeft') {
    const prevIndex = (index - 1 + validTabs.length) % validTabs.length
    selectTab(validTabs[prevIndex])
  }
}

onMounted(() => {
  try {
    const urlParams = new URLSearchParams(window.location.search)
    const tabParam = urlParams.get('tab')
    if (tabParam && validTabs.includes(tabParam)) {
      currentTab.value = tabParam
    }
  } catch (e) {
  }
  generateIdCardQr()
})

// 3. Digital ID Card: Flip & Local QR Code
const isCardFlipped = ref(false)
const qrDataUrl = ref<string>('')
const isRegenerateModalOpen = ref(false)
const isRegeneratingToken = ref(false)
const linkCopied = ref(false)

const toggleCardFlip = () => {
  isCardFlipped.value = !isCardFlipped.value
}

const generateIdCardQr = async () => {
  if (!props.idCard?.verify_url) return
  try {
    qrDataUrl.value = await QRCode.toDataURL(props.idCard.verify_url, {
      width: 256,
      margin: 1,
      color: {
        dark: '#0f172a',
        light: '#ffffff',
      },
    })
  } catch (err) {
    qrDataUrl.value = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(props.idCard.verify_url)}`
  }
}

watch(() => props.idCard?.verify_url, () => {
  generateIdCardQr()
})

const copyVerifyLink = () => {
  if (!props.idCard?.verify_url) return
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(props.idCard.verify_url)
      .then(() => {
        linkCopied.value = true
        toast.success(
          currentLang.value === 'km' ? 'បានចម្លងតំណភ្ជាប់ផ្ទៀងផ្ទាត់ដោយជោគជ័យ!' : 'Verification link copied successfully!',
          currentLang.value === 'km' ? 'ជោគជ័យ' : 'Success'
        )
        setTimeout(() => {
          linkCopied.value = false
        }, 3000)
      })
      .catch(() => {
        toast.error(
          currentLang.value === 'km' ? 'មិនអាចចម្លងតំណភ្ជាប់បានទេ សូមចម្លងដោយដៃ!' : 'Failed to copy link, please copy manually!',
          currentLang.value === 'km' ? 'កំហុស' : 'Error'
        )
      })
  } else {
    try {
      const textarea = document.createElement('textarea')
      textarea.value = props.idCard.verify_url
      document.body.appendChild(textarea)
      textarea.select()
      document.execCommand('copy')
      document.body.removeChild(textarea)
      linkCopied.value = true
      toast.success(
        currentLang.value === 'km' ? 'បានចម្លងតំណភ្ជាប់ផ្ទៀងផ្ទាត់ដោយជោគជ័យ!' : 'Verification link copied successfully!',
        currentLang.value === 'km' ? 'ជោគជ័យ' : 'Success'
      )
      setTimeout(() => {
        linkCopied.value = false
      }, 3000)
    } catch {
      toast.error(
        currentLang.value === 'km' ? 'មិនអាចចម្លងតំណភ្ជាប់បានទេ សូមចម្លងដោយដៃ!' : 'Failed to copy link, please copy manually!',
        currentLang.value === 'km' ? 'កំហុស' : 'Error'
      )
    }
  }
}

const copyCardNo = () => {
  if (!props.idCard?.card_no) return
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(props.idCard.card_no)
      .then(() => {
        toast.success(
          currentLang.value === 'km' ? 'បានចម្លងលេខកាតដោយជោគជ័យ!' : 'Card number copied successfully!',
          currentLang.value === 'km' ? 'ជោគជ័យ' : 'Success'
        )
      })
      .catch(() => {
        toast.error(
          currentLang.value === 'km' ? 'មិនអាចចម្លងលេខកាតបានទេ!' : 'Failed to copy card number!',
          currentLang.value === 'km' ? 'កំហុស' : 'Error'
        )
      })
  }
}

const confirmRegenerateToken = () => {
  isRegeneratingToken.value = true
  router.post('/student/profile/id-card/regenerate', {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(
        currentLang.value === 'km' ? 'កូដ QR ថ្មីត្រូវបានបង្កើតដោយជោគជ័យ!' : 'New QR code generated successfully!',
        currentLang.value === 'km' ? 'ជោគជ័យ' : 'Success'
      )
    },
    onFinish: () => {
      isRegeneratingToken.value = false
      isRegenerateModalOpen.value = false
    },
  })
}

const isReportLostModalOpen = ref(false)
const isReportingLost = ref(false)
const confirmReportLostCard = () => {
  isReportingLost.value = true
  router.post('/student/profile/id-card/report-lost', {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.warn(
        currentLang.value === 'km' ? 'កាតត្រូវបានរាយការណ៍ថាបាត់! សុពលភាពត្រូវបានផ្អាកភ្លាមៗ។' : 'Card reported as lost. It has been revoked immediately.',
        currentLang.value === 'km' ? 'បានផ្អាកកាត' : 'Card Revoked'
      )
    },
    onError: () => {
      toast.error(
        currentLang.value === 'km' ? 'មានបញ្ហាក្នុងការរាយការណ៍ សូមព្យាយាមម្តងទៀត' : 'Failed to report lost card. Please try again.',
        currentLang.value === 'km' ? 'កំហុស' : 'Error'
      )
    },
    onFinish: () => {
      isReportingLost.value = false
      isReportLostModalOpen.value = false
    },
  })
}

const printIdCard = () => {
  const originalTitle = document.title
  const studentCode = props.profile?.student_id || 'card'
  document.title = `id-card-${studentCode}`
  window.print()
  setTimeout(() => {
    document.title = originalTitle
  }, 1000)
}

// 4. Personal Tab: Editable fields & Instant Avatar Upload
const avatarPreview = ref<string | null>(props.profile?.avatar_url || null)
const avatarInputRef = ref<HTMLInputElement | null>(null)
const personalSuccess = ref(false)

const personalForm = useForm({
  name_kh: props.profile?.name_kh || '',
  phone: props.profile?.phone || '',
  telegram_username: props.profile?.telegram_username || '',
  gender: props.profile?.gender || 'male',
  dob: props.profile?.dob || '',
  bio: props.profile?.bio || '',
  avatar: null as File | null,
})

const triggerAvatarPick = () => {
  avatarInputRef.value?.click()
}

const onAvatarSelected = async (event: Event) => {
  const target = event.target as HTMLInputElement
  if (target.files && target.files[0]) {
    const file = await resizeAvatarFile(target.files[0])
    if (file.size > 2 * 1024 * 1024) {
      alert(currentLang.value === 'km' ? 'ទំហំរូបភាពមិនត្រូវលើសពី 2MB ឡើយ' : 'Image size must not exceed 2MB')
      return
    }
    personalForm.avatar = file
    // The photo is saved with the personal form, so bring its Save button into view.
    if (currentTab.value !== 'personal') selectTab('personal')
    const reader = new FileReader()
    reader.onload = (e) => {
      avatarPreview.value = e.target?.result as string
    }
    reader.readAsDataURL(file)
  }
}

const savePersonalInfo = () => {
  personalSuccess.value = false
  personalForm.post('/student/profile', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      personalSuccess.value = true
      personalForm.avatar = null
      setTimeout(() => {
        personalSuccess.value = false
      }, 5000)
    },
  })
}

// 5. Correction Request Modal for Locked Fields
const isCorrectionModalOpen = ref(false)
const correctionField = ref<'name' | 'name_kh' | 'student_code' | 'major' | 'dob'>('name')
const correctionForm = useForm({
  field_name: 'name',
  new_value: '',
  reason: '',
})

const openCorrectionModal = (field: 'name' | 'name_kh' | 'student_code' | 'major' | 'dob') => {
  correctionField.value = field
  correctionForm.field_name = field
  correctionForm.new_value = ''
  correctionForm.reason = ''
  isCorrectionModalOpen.value = true
}

const submitCorrectionRequest = () => {
  correctionForm.post('/student/profile/change-request', {
    preserveScroll: true,
    onSuccess: () => {
      isCorrectionModalOpen.value = false
      correctionForm.reset()
    },
  })
}

// 6. Security Tab: Password, Active Sessions, and Sign Out Others
const passwordSuccess = ref(false)
const showCurrentPassword = ref(false)
const showNewPassword = ref(false)
const showConfirmPassword = ref(false)

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
})

// Password Strength Computation
const passwordStrength = computed(() => {
  const p = passwordForm.password
  if (!p) return { score: 0, text: '', color: 'bg-slate-200' }
  let score = 0
  if (p.length >= 8) score++
  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) score++
  if (/[0-9]/.test(p)) score++
  if (/[^A-Za-z0-9]/.test(p)) score++

  if (score <= 1) return { score: 25, text: currentLang.value === 'km' ? 'ខ្សោយ' : 'Weak', color: 'bg-rose-500' }
  if (score === 2) return { score: 50, text: currentLang.value === 'km' ? 'មធ្យម' : 'Medium', color: 'bg-amber-500' }
  if (score === 3) return { score: 75, text: currentLang.value === 'km' ? 'ល្អ' : 'Good', color: 'bg-blue-500' }
  return { score: 100, text: currentLang.value === 'km' ? 'រឹងមាំខ្លាំង' : 'Strong', color: 'bg-emerald-500' }
})

const updatePassword = () => {
  passwordSuccess.value = false
  passwordForm.post('/student/profile/password', {
    preserveScroll: true,
    onSuccess: () => {
      passwordForm.reset()
      passwordSuccess.value = true
      setTimeout(() => {
        passwordSuccess.value = false
      }, 5000)
    },
  })
}

// Logout Other Devices Modal
const isLogoutOthersModalOpen = ref(false)
const logoutOthersForm = useForm({
  password: '',
})

const submitLogoutOthers = () => {
  logoutOthersForm.post('/student/profile/sessions/logout-others', {
    preserveScroll: true,
    onSuccess: () => {
      isLogoutOthersModalOpen.value = false
      logoutOthersForm.reset()
    },
  })
}

// 7. History Tab Filters
type HistoryType = 'all' | 'lesson' | 'quiz' | 'assignment' | 'payment' | 'certificate'
const selectedHistoryType = ref<HistoryType>('all')

const filteredHistoryLogs = computed(() => {
  const logs = props.activityLogs || []
  if (selectedHistoryType.value === 'all') return logs
  return logs.filter((l) => l.type === selectedHistoryType.value)
})

const logTypeMeta = (type: string) => {
  const km = currentLang.value === 'km'
  switch (type) {
    case 'lesson':
      return { label: km ? 'មេរៀន' : 'Lesson', icon: BookOpen, tone: 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300' }
    case 'quiz':
      return { label: km ? 'កម្រងសំណួរ' : 'Quiz', icon: ClipboardCheck, tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' }
    case 'assignment':
      return { label: km ? 'កិច្ចការ' : 'Assignment', icon: FileText, tone: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300' }
    case 'payment':
      return { label: km ? 'ការបង់ប្រាក់' : 'Payment', icon: Wallet, tone: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300' }
    case 'certificate':
      return { label: km ? 'វិញ្ញាបនបត្រ' : 'Certificate', icon: Award, tone: 'bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-300' }
    default:
      return { label: km ? 'ទូទៅ' : 'General', icon: Activity, tone: 'bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-300' }
  }
}

const historyFilters = computed(() => {
  const km = currentLang.value === 'km'
  const logs = props.activityLogs || []
  const count = (t: HistoryType) => (t === 'all' ? logs.length : logs.filter((l) => l.type === t).length)
  const opts: { key: HistoryType; label: string }[] = [
    { key: 'all', label: km ? 'ទាំងអស់' : 'All' },
    { key: 'lesson', label: km ? 'មេរៀន' : 'Lessons' },
    { key: 'quiz', label: km ? 'កម្រងសំណួរ' : 'Quizzes' },
    { key: 'assignment', label: km ? 'កិច្ចការ' : 'Assignments' },
    { key: 'payment', label: km ? 'ការបង់ប្រាក់' : 'Payments' },
    { key: 'certificate', label: km ? 'វិញ្ញាបនបត្រ' : 'Certificates' },
  ]
  return opts.map((o) => ({ ...o, count: count(o.key) }))
})

// 8. Shared form styling (one look for every field on the page)
const fieldBase = 'w-full rounded-xl border px-3.5 py-2.5 text-sm transition-colors'
const inputClass = `${fieldBase} bg-white dark:bg-student-canvas border-slate-200 dark:border-student-line text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:border-[#7045F5] focus:ring-2 focus:ring-[#7045F5]/15`
const readonlyClass = `${fieldBase} bg-slate-50 dark:bg-student-canvas border-slate-200 dark:border-student-line text-slate-500 dark:text-slate-400 cursor-default`
const modalCancelClass = 'h-10 px-4 rounded-xl bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 text-slate-700 dark:text-slate-200 text-[13px] font-semibold transition-colors cursor-pointer'
const modalDangerClass = 'h-10 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-[13px] font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer disabled:opacity-60'

// 9. Header KPI cards and tab bar
const missingFields = computed(() => props.profile?.missing_fields || [])
const pendingRequestCount = computed(() => (props.changeRequests || []).filter((r) => r.status === 'pending').length)

const idCardStatusLabel = computed(() => {
  const km = currentLang.value === 'km'
  switch (props.idCard?.status) {
    case 'revoked': return km ? 'បានផ្អាក' : 'Revoked'
    case 'pending': return km ? 'រង់ចាំ' : 'Pending'
    case 'expired': return km ? 'ផុតកំណត់' : 'Expired'
    default: return km ? 'សកម្ម' : 'Active'
  }
})

const kpiCards = computed(() => {
  const km = currentLang.value === 'km'
  const completion = Math.max(0, Math.min(100, Number(props.profile?.completion_percent) || 0))
  const missing = missingFields.value.length
  const days = props.idCard?.days_remaining
  const sessions = props.security?.active_sessions?.length || 0
  const logs = props.activityLogs?.length || 0
  const latestLog = props.activityLogs?.[0]?.time

  return [
    {
      key: 'completion', tab: 'personal', icon: UserRound, bg: 'from-[#059669] to-[#047857]',
      label: km ? 'ភាពពេញលេញនៃប្រវត្តិរូប' : 'Profile completion',
      value: `${completion}%`,
      badge: missing ? (km ? `ខ្វះ ${missing}` : `${missing} missing`) : (km ? 'ពេញលេញ' : 'Complete'),
      sub: missing ? (km ? 'ចុចដើម្បីបំពេញព័ត៌មាន' : 'Tap to fill in the rest') : (km ? 'ព័ត៌មានគ្រប់គ្រាន់' : 'All details filled in'),
      progress: completion,
    },
    {
      key: 'id-card', tab: 'id-card', icon: CreditCard, bg: 'from-[#2563eb] to-[#1d4ed8]',
      label: km ? 'កាតនិស្សិតឌីជីថល' : 'Digital student ID',
      value: idCardStatusLabel.value,
      badge: props.idCard?.is_official ? (km ? 'ផ្លូវការ' : 'Official') : null,
      sub: typeof days === 'number' && days >= 0
        ? (km ? `នៅសល់ ${days} ថ្ងៃ` : `${days} days remaining`)
        : (km ? `ផុតកំណត់ ${props.idCard?.expires_at_kh || props.idCard?.expires_at || '—'}` : `Expires ${props.idCard?.expires_at || '—'}`),
    },
    {
      key: 'sessions', tab: 'security', icon: ShieldCheck, bg: 'from-[#ea580c] to-[#c2410c]',
      label: km ? 'ឧបករណ៍កំពុងចូលប្រើ' : 'Active sessions',
      value: String(sessions),
      badge: props.security?.login_history?.length ? (km ? `${props.security.login_history.length} ចូល` : `${props.security.login_history.length} logins`) : null,
      sub: km ? 'ពិនិត្យសុវត្ថិភាពគណនី' : 'Review account security',
    },
    {
      key: 'activity', tab: 'history', icon: Activity, bg: 'from-[#7c3aed] to-[#6d28d9]',
      label: km ? 'សកម្មភាពសិក្សា' : 'Learning activity',
      value: String(logs),
      badge: km ? 'កំណត់ត្រា' : 'Records',
      sub: latestLog ? (km ? `ចុងក្រោយ ${latestLog}` : `Latest ${latestLog}`) : (km ? 'មិនទាន់មានសកម្មភាព' : 'No activity yet'),
    },
  ]
})

const profileTabs = computed(() => {
  const km = currentLang.value === 'km'
  return [
    { key: 'id-card', icon: CreditCard, label: km ? 'កាតនិស្សិតឌីជីថល' : 'Digital ID', count: 0 },
    { key: 'personal', icon: UserRound, label: km ? 'ព័ត៌មានផ្ទាល់ខ្លួន' : 'Personal', count: missingFields.value.length },
    { key: 'academic', icon: GraduationCap, label: km ? 'ព័ត៌មានការសិក្សា' : 'Academic', count: 0 },
    { key: 'security', icon: KeyRound, label: km ? 'សុវត្ថិភាព' : 'Security', count: 0 },
    { key: 'history', icon: History, label: km ? 'ប្រវត្តិនៃការរៀន' : 'History', count: 0 },
  ]
})

// 10. Personal tab helpers
type LockedField = 'name' | 'name_kh' | 'student_code' | 'major' | 'dob'

const fieldLabel = (key: string) => {
  const km = currentLang.value === 'km'
  const labels: Record<string, [string, string]> = {
    name: ['ឈ្មោះពេញ', 'Full name'],
    name_kh: ['ឈ្មោះជាភាសាខ្មែរ', 'Khmer name'],
    student_code: ['អត្តលេខនិស្សិត', 'Student ID'],
    major: ['ជំនាញឯកទេស', 'Major'],
    dob: ['ថ្ងៃខែឆ្នាំកំណើត', 'Date of birth'],
  }
  const pair = labels[key]
  return pair ? (km ? pair[0] : pair[1]) : key
}

const lockedFields = computed(() => [
  { key: 'name' as LockedField, label: fieldLabel('name'), value: props.profile?.name || '—', mono: false },
  { key: 'student_code' as LockedField, label: fieldLabel('student_code'), value: props.profile?.student_id || '—', mono: true },
  {
    key: 'major' as LockedField,
    label: fieldLabel('major'),
    value: (currentLang.value === 'km' ? (props.academic?.major_kh || props.academic?.major) : props.academic?.major) || '—',
    mono: false,
  },
])

const requestStatusMeta = (status: string) => {
  const km = currentLang.value === 'km'
  if (status === 'approved') return { label: km ? 'បានអនុម័ត' : 'Approved', class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' }
  if (status === 'rejected') return { label: km ? 'បានបដិសេធ' : 'Rejected', class: 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' }
  return { label: km ? 'កំពុងរង់ចាំ' : 'Pending', class: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' }
}

const MISSING_FIELD_INPUTS: Record<string, string> = {
  name_kh: 'pf-name-kh',
  phone: 'pf-phone',
  telegram_username: 'pf-telegram',
  gender: 'pf-gender',
  dob: 'pf-dob',
  bio: 'pf-bio',
}

const focusMissingField = (mf: MissingFieldItem) => {
  if (mf.key === 'avatar') return triggerAvatarPick()
  if (mf.key === 'name') return openCorrectionModal('name')
  selectTab(mf.tab || 'personal')
  const id = MISSING_FIELD_INPUTS[mf.key]
  if (!id) return
  nextTick(() => {
    const el = document.getElementById(id) as HTMLElement | null
    if (!el) return
    el.scrollIntoView({ behavior: 'smooth', block: 'center' })
    el.focus({ preventScroll: true })
  })
}

// 11. Academic tab rows
const facultyRows = computed(() => {
  const km = currentLang.value === 'km'
  const a = props.academic
  return [
    { label: km ? 'មហាវិទ្យាល័យ' : 'Faculty', value: (km ? (a?.faculty_kh || a?.faculty) : a?.faculty) || '—' },
    { label: km ? 'ដេប៉ាតឺម៉ង់' : 'Department', value: (km ? (a?.department_kh || a?.department) : a?.department) || '—' },
    { label: km ? 'ស្ថាប័ន' : 'Institution', value: (km ? (props.idCard?.institution_kh || props.idCard?.institution) : props.idCard?.institution) || '—' },
  ]
})

// Stored values look like "on_campus" or "Full-time"; show them as words.
const STUDY_TYPE_KM: Record<string, string> = {
  on_campus: 'សិក្សានៅសាលា',
  online: 'សិក្សាតាមអនឡាញ',
  hybrid: 'សិក្សាចម្រុះ',
  full_time: 'ពេញម៉ោង',
  part_time: 'ក្រៅម៉ោង',
}
const studyTypeLabel = computed(() => {
  const raw = (props.academic?.study_type || '').trim()
  if (!raw) return '—'
  const key = raw.toLowerCase().replace(/[\s-]+/g, '_')
  if (currentLang.value === 'km' && STUDY_TYPE_KM[key]) return STUDY_TYPE_KM[key]
  const words = raw.replace(/_/g, ' ')
  return words.charAt(0).toUpperCase() + words.slice(1)
})

const programmeRows = computed(() => {
  const km = currentLang.value === 'km'
  const a = props.academic
  const rows = [
    { label: km ? 'កម្រិតសញ្ញាបត្រ' : 'Degree level', value: a?.degree_level || '—' },
    { label: km ? 'ប្រភេទសិក្សា' : 'Study type', value: studyTypeLabel.value },
  ]
  if (a?.gpa) rows.push({ label: 'GPA', value: a.gpa })
  if (a?.total_credits !== null && a?.total_credits !== undefined) {
    rows.push({ label: km ? 'ក្រេឌីតសរុប' : 'Total credits', value: String(a.total_credits) })
  }
  return rows
})

const termRows = computed(() => {
  const km = currentLang.value === 'km'
  const a = props.academic
  return [
    { label: km ? 'ឆ្នាំចូលសិក្សា' : 'Intake year', value: (km ? (a?.intake_year_kh || a?.intake_year) : a?.intake_year) || '—', accent: false },
    { label: km ? 'ស្ថានភាព' : 'Status', value: km ? 'កំពុងសិក្សាសកម្ម' : 'Enrolled & active', accent: true },
  ]
})

// 12. Security tab helpers
const passwordFields = computed(() => {
  const km = currentLang.value === 'km'
  return [
    { key: 'current_password' as const, label: km ? 'ពាក្យសម្ងាត់បច្ចុប្បន្ន' : 'Current password', visible: showCurrentPassword },
    { key: 'password' as const, label: km ? 'ពាក្យសម្ងាត់ថ្មី' : 'New password', visible: showNewPassword },
    { key: 'password_confirmation' as const, label: km ? 'បញ្ជាក់ពាក្យសម្ងាត់ថ្មី' : 'Confirm new password', visible: showConfirmPassword },
  ]
})

const deviceIcon = (sess: ActiveSessionItem) =>
  /iphone|android|mobile|ipad|tablet/i.test(`${sess.device} ${sess.platform}`) ? Smartphone : Monitor

const loginOk = (status: string) => !/fail|denied|block|error|lock/i.test(status || '')
</script>

<template>
  <StudentLayout :title="currentLang === 'km' ? 'គណនី & ការកំណត់' : 'Student Account & Profile'">
    <div class="student-profile space-y-5 sm:space-y-6 notranslate font-khmer" translate="no" style="padding-bottom: 112px;">

      <!-- HEADER: photo, name, programme, institution -->
      <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
          <div class="relative shrink-0 group">
            <div class="w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl overflow-hidden bg-violet-100 dark:bg-violet-500/15 text-[#7045F5] dark:text-violet-300 border-2 border-white dark:border-student-line shadow-[0_1px_3px_rgba(15,23,42,0.12)] flex items-center justify-center text-2xl font-bold font-inter">
              <img v-if="avatarPreview" :src="avatarPreview" :alt="profile.name" class="w-full h-full object-cover" />
              <span v-else>{{ profile.name ? profile.name.charAt(0).toUpperCase() : 'S' }}</span>
            </div>
            <button
              type="button"
              @click="triggerAvatarPick"
              :title="currentLang === 'km' ? 'ប្តូររូបថត' : 'Change photo'"
              :aria-label="currentLang === 'km' ? 'ប្តូររូបថត' : 'Change photo'"
              class="absolute -right-1.5 -bottom-1.5 w-7 h-7 rounded-full bg-[#7045F5] hover:bg-[#5f36e0] text-white border-2 border-white dark:border-[#131314] flex items-center justify-center transition-colors cursor-pointer"
            >
              <Camera class="w-3.5 h-3.5" />
            </button>
          </div>

          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
              <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight truncate font-inter">{{ profile.name }}</h1>
              <span v-if="profile.name_kh" class="text-sm font-semibold text-slate-500 dark:text-slate-400">({{ profile.name_kh }})</span>
              <span class="inline-flex items-center gap-1 h-6 px-2 rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 text-[11px] font-semibold">
                <BadgeCheck class="w-3.5 h-3.5" />
                {{ currentLang === 'km' ? 'កំពុងសិក្សា' : 'Active student' }}
              </span>
            </div>
            <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400 truncate">
              <span class="font-inter font-semibold text-slate-700 dark:text-slate-300">{{ profile.student_id }}</span>
              <span class="mx-1.5 text-slate-300 dark:text-slate-600">·</span>
              <span>{{ currentLang === 'km' ? (academic.major_kh || academic.major) : academic.major }}</span>
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center gap-2 h-10 pl-1.5 pr-3 rounded-xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line text-[13px] font-semibold text-slate-700 dark:text-slate-200 max-w-full">
            <img :src="cardLogoUrl" alt="" class="w-7 h-7 rounded-lg object-cover shrink-0" />
            <span class="truncate">{{ currentLang === 'km' ? (idCard.institution_kh || idCard.institution) : idCard.institution }}</span>
          </span>
          <span class="inline-flex items-center gap-2 h-10 px-3 rounded-xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line text-[13px] font-semibold text-slate-700 dark:text-slate-200 max-w-full">
            <CalendarDays class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="truncate">{{ currentLang === 'km' ? (academic.term_kh || academic.term) : academic.term }}</span>
          </span>
        </div>
      </header>

      <!-- KPI CARDS -->
      <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4" :aria-label="currentLang === 'km' ? 'សង្ខេបគណនី' : 'Account summary'">
        <button
          v-for="card in kpiCards"
          :key="card.key"
          type="button"
          @click="selectTab(card.tab)"
          :class="[
            'group relative overflow-hidden min-h-[136px] flex flex-col text-left rounded-2xl p-4 sm:p-5 text-white bg-gradient-to-br shadow-[0_1px_2px_rgba(15,23,42,0.1)] hover:shadow-[0_12px_24px_-14px_rgba(15,23,42,0.45)] hover:-translate-y-0.5 transition-all duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]',
            card.bg
          ]"
        >
          <component :is="card.icon" class="absolute -right-4 -bottom-5 w-24 h-24 text-white/10 pointer-events-none transition-transform duration-300 group-hover:scale-110" :stroke-width="1.5" aria-hidden="true" />

          <div class="relative flex items-start justify-between gap-2">
            <span class="w-9 h-9 rounded-lg bg-white/20 flex items-center justify-center shrink-0">
              <component :is="card.icon" class="w-[18px] h-[18px]" aria-hidden="true" />
            </span>
            <span v-if="card.badge" class="inline-block h-6 leading-6 px-2 rounded-full bg-white/20 text-[11px] font-semibold whitespace-nowrap max-w-[60%] truncate">{{ card.badge }}</span>
          </div>

          <p class="relative mt-3 text-[13px] font-medium text-white/90 truncate">{{ card.label }}</p>
          <p class="relative mt-1 leading-none font-inter text-[24px] sm:text-[28px] font-bold tracking-tight tabular-nums truncate">{{ card.value }}</p>
          <div v-if="card.progress !== undefined" class="relative mt-3 h-1.5 rounded-full bg-white/25 overflow-hidden">
            <div class="h-full rounded-full bg-white transition-all duration-700" :style="{ width: `${card.progress}%` }"></div>
          </div>
          <p class="relative mt-auto pt-2 text-xs text-white/80 truncate">{{ card.sub }}</p>
        </button>
      </section>

      <!-- TABS -->
      <div
        role="tablist"
        :aria-label="currentLang === 'km' ? 'ផ្នែកប្រវត្តិរូប' : 'Profile sections'"
        class="flex items-center gap-1 p-1.5 overflow-x-auto max-w-full bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.05)] custom-scrollbar select-none"
      >
        <button
          v-for="(tab, index) in profileTabs"
          :key="tab.key"
          type="button"
          role="tab"
          :aria-selected="currentTab === tab.key"
          :tabindex="currentTab === tab.key ? 0 : -1"
          @click="selectTab(tab.key)"
          @keydown="onTabKeydown($event, index)"
          :class="[
            currentTab === tab.key
              ? 'bg-[#7045F5] text-white'
              : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white',
            'h-10 px-3.5 sm:px-4 rounded-xl text-[13px] font-semibold shrink-0 inline-flex items-center gap-2 transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#7045F5]'
          ]"
        >
          <component :is="tab.icon" class="w-4 h-4 shrink-0" aria-hidden="true" />
          <span class="whitespace-nowrap">{{ tab.label }}</span>
          <span
            v-if="tab.count"
            :class="[
              currentTab === tab.key ? 'bg-white/25 text-white' : 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
              'min-w-5 h-5 px-1.5 rounded-full text-[11px] font-bold inline-flex items-center justify-center font-inter'
            ]"
          >{{ tab.count }}</span>
        </button>
      </div>

      <!-- TAB 1: DIGITAL STUDENT ID -->
      <div v-show="currentTab === 'id-card'" class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
        <section class="lg:col-span-7 bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.05)] p-4 sm:p-6 flex flex-col items-center">
          <StudentIdCard
            :profile="profile"
            :idCard="idCard"
            :academic="academic"
            :currentLang="currentLang"
            :avatarPreview="avatarPreview"
            :qrDataUrl="qrDataUrl"
            :isFlipped="isCardFlipped"
            :cardLogoUrl="cardLogoUrl"
            @toggleFlip="toggleCardFlip"
          />
        </section>

        <section class="lg:col-span-5 bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.05)] p-4 sm:p-6 flex flex-col">
          <StudentIdCardVerification
            :profile="profile"
            :idCard="idCard"
            :academic="academic"
            :currentLang="currentLang"
            :linkCopied="linkCopied"
            :isRegeneratingToken="isRegeneratingToken"
            @printCard="printIdCard"
            @copyLink="copyVerifyLink"
            @copyCardNo="copyCardNo"
            @openRegenerateModal="isRegenerateModalOpen = true"
            @reportLost="isReportLostModalOpen = true"
          />
        </section>
      </div>

      <!-- TAB 2: PERSONAL INFORMATION -->
      <div v-show="currentTab === 'personal'" class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-5 items-start">

        <div class="xl:col-span-2 space-y-4 sm:space-y-5 min-w-0">
          <!-- Success alert -->
          <div
            v-if="personalSuccess"
            role="status"
            class="px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/25 text-emerald-800 dark:text-emerald-300 text-[13px] font-semibold flex items-center justify-between gap-3"
          >
            <span class="inline-flex items-center gap-2">
              <CheckCircle2 class="w-5 h-5 shrink-0" />
              {{ currentLang === 'km' ? 'ព័ត៌មានផ្ទាល់ខ្លួនត្រូវបានកែប្រែដោយជោគជ័យ!' : 'Personal information updated successfully!' }}
            </span>
            <button type="button" @click="personalSuccess = false" class="w-7 h-7 rounded-md inline-flex items-center justify-center hover:bg-emerald-100 dark:hover:bg-emerald-500/15 cursor-pointer" :aria-label="currentLang === 'km' ? 'បិទ' : 'Dismiss'">
              <X class="w-4 h-4" />
            </button>
          </div>

          <!-- Official locked records -->
          <DashCard
            :title="currentLang === 'km' ? 'ព័ត៌មានអត្តសញ្ញាណផ្លូវការ' : 'Official Records'"
            :subtitle="currentLang === 'km' ? 'ចាក់សោរដោយការិយាល័យសិក្សា' : 'Locked by the registrar'"
            :icon="Lock"
            tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
            :badge="currentLang === 'km' ? 'បានផ្ទៀងផ្ទាត់' : 'Verified'"
          >
            <p class="text-[13px] text-slate-500 dark:text-slate-400 leading-relaxed mb-4">
              {{ currentLang === 'km' ? 'ឈ្មោះ អត្តលេខនិស្សិត និងជំនាញត្រូវបានចាក់សោរដោយរដ្ឋបាល។ សូមចុច "ស្នើកែតម្រូវ" ប្រសិនបើមានកំហុសអក្ខរាវិរុទ្ធ។' : 'Full name, Student ID and programme are verified by the registry. Use "Request correction" if something is wrong.' }}
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div
                v-for="field in lockedFields"
                :key="field.key"
                class="p-3.5 rounded-xl bg-slate-50 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line flex flex-col min-w-0"
              >
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                  <span class="truncate">{{ field.label }}</span>
                  <Lock class="w-3.5 h-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                </div>
                <p :class="['mt-1 text-sm font-bold text-slate-900 dark:text-white break-words', field.mono ? 'font-inter' : '']">{{ field.value }}</p>
                <button
                  type="button"
                  @click="openCorrectionModal(field.key)"
                  class="mt-auto pt-2.5 self-start text-[12px] font-semibold text-[#7045F5] dark:text-violet-300 hover:underline inline-flex items-center gap-0.5 cursor-pointer"
                >
                  {{ currentLang === 'km' ? 'ស្នើកែតម្រូវ' : 'Request correction' }}
                  <ChevronRight class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>
          </DashCard>

          <!-- Editable contact details -->
          <DashCard
            :title="currentLang === 'km' ? 'ព័ត៌មានទំនាក់ទំនង & ជីវប្រវត្តិ' : 'Contact & Profile Details'"
            :subtitle="currentLang === 'km' ? 'អាចកែប្រែបានគ្រប់ពេល' : 'You can update these at any time'"
            :icon="UserRound"
          >
            <input
              ref="avatarInputRef"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              class="hidden"
              @change="onAvatarSelected"
            />

            <!-- Photo row -->
            <div class="flex flex-wrap items-center gap-4 p-3.5 rounded-xl bg-slate-50 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line">
              <div class="w-14 h-14 rounded-xl overflow-hidden bg-violet-100 dark:bg-violet-500/15 text-[#7045F5] dark:text-violet-300 flex items-center justify-center text-xl font-bold font-inter shrink-0">
                <img v-if="avatarPreview" :src="avatarPreview" :alt="profile.name" class="w-full h-full object-cover" />
                <span v-else>{{ profile.name ? profile.name.charAt(0).toUpperCase() : 'S' }}</span>
              </div>
              <div class="flex-1 min-w-[160px]">
                <p class="text-[13px] font-bold text-slate-900 dark:text-white">{{ currentLang === 'km' ? 'រូបថតប្រវត្តិរូប' : 'Profile photo' }}</p>
                <p v-if="personalForm.avatar" class="text-xs font-semibold text-amber-600 dark:text-amber-300 mt-0.5">
                  {{ currentLang === 'km' ? 'បានជ្រើសរូបថ្មី — ចុច "រក្សាទុក" ដើម្បីប្រើ' : 'New photo selected — press Save to apply' }}
                </p>
                <p v-else class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">JPG, PNG, WEBP · {{ currentLang === 'km' ? 'មិនលើស 2MB' : 'max 2 MB' }}</p>
              </div>
              <button
                type="button"
                @click="triggerAvatarPick"
                class="h-9 px-3.5 rounded-lg bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line text-[13px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 inline-flex items-center gap-1.5 transition-colors cursor-pointer"
              >
                <Camera class="w-4 h-4" />
                {{ currentLang === 'km' ? 'ប្តូររូប' : 'Change photo' }}
              </button>
            </div>
            <p v-if="personalForm.errors.avatar" class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ personalForm.errors.avatar }}</p>

            <form @submit.prevent="savePersonalInfo" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-4">
              <div>
                <label for="pf-name-kh" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'ឈ្មោះជាភាសាខ្មែរ' : 'Full name in Khmer' }}</label>
                <input id="pf-name-kh" v-model="personalForm.name_kh" type="text" :class="inputClass" class="font-khmer" placeholder="ឧ. ម៉េងលី ឃុន" />
                <p v-if="personalForm.errors.name_kh" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ personalForm.errors.name_kh }}</p>
              </div>

              <div>
                <label for="pf-phone" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'លេខទូរស័ព្ទ' : 'Phone number' }}</label>
                <div class="relative">
                  <Phone class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
                  <input id="pf-phone" v-model="personalForm.phone" type="text" inputmode="tel" :class="inputClass" class="pl-9" placeholder="012 345 678" />
                </div>
                <p v-if="personalForm.errors.phone" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ personalForm.errors.phone }}</p>
              </div>

              <div>
                <label for="pf-telegram" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Telegram</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400 pointer-events-none">@</span>
                  <input id="pf-telegram" v-model="personalForm.telegram_username" type="text" :class="inputClass" class="pl-8" placeholder="username" />
                </div>
                <p v-if="personalForm.errors.telegram_username" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ personalForm.errors.telegram_username }}</p>
              </div>

              <div>
                <label for="pf-gender" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'ភេទ' : 'Gender' }}</label>
                <select id="pf-gender" v-model="personalForm.gender" :class="inputClass" class="cursor-pointer">
                  <option value="male">{{ currentLang === 'km' ? 'ប្រុស' : 'Male' }}</option>
                  <option value="female">{{ currentLang === 'km' ? 'ស្រី' : 'Female' }}</option>
                  <option value="other">{{ currentLang === 'km' ? 'ផ្សេងៗ' : 'Other' }}</option>
                </select>
              </div>

              <div>
                <label for="pf-dob" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'ថ្ងៃខែឆ្នាំកំណើត' : 'Date of birth' }}</label>
                <input id="pf-dob" v-model="personalForm.dob" type="date" :class="inputClass" />
                <p v-if="personalForm.errors.dob" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ personalForm.errors.dob }}</p>
              </div>

              <div>
                <span class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'អ៊ីមែល' : 'Email' }}</span>
                <div :class="readonlyClass" class="flex items-center gap-2">
                  <Mail class="w-4 h-4 shrink-0" />
                  <span class="truncate">{{ profile.email }}</span>
                </div>
              </div>

              <div class="sm:col-span-2">
                <label for="pf-bio" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'ជីវប្រវត្តិសង្ខេប / គោលដៅសិក្សា' : 'Bio / About me' }}</label>
                <textarea
                  id="pf-bio"
                  v-model="personalForm.bio"
                  rows="3"
                  :class="inputClass"
                  class="resize-y"
                  :placeholder="currentLang === 'km' ? 'សរសេរសេចក្តីពិពណ៌នាខ្លីៗអំពីខ្លួនអ្នក...' : 'Write a short description about yourself...'"
                ></textarea>
                <p v-if="personalForm.errors.bio" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ personalForm.errors.bio }}</p>
              </div>

              <div class="sm:col-span-2 flex items-center justify-end gap-2 pt-1 border-t border-slate-100 dark:border-white/5">
                <button
                  type="submit"
                  :disabled="personalForm.processing"
                  class="mt-3 h-10 px-5 rounded-xl bg-[#7045F5] hover:bg-[#5f36e0] text-white text-[13px] font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                >
                  <Loader2 v-if="personalForm.processing" class="w-4 h-4 animate-spin" />
                  <Save v-else class="w-4 h-4" />
                  {{ personalForm.processing ? (currentLang === 'km' ? 'កំពុងរក្សាទុក...' : 'Saving...') : (currentLang === 'km' ? 'រក្សាទុកការផ្លាស់ប្តូរ' : 'Save changes') }}
                </button>
              </div>
            </form>
          </DashCard>
        </div>

        <!-- Right column -->
        <div class="space-y-4 sm:space-y-5 min-w-0">
          <DashCard
            :title="currentLang === 'km' ? 'ភាពពេញលេញនៃប្រវត្តិរូប' : 'Profile Completion'"
            :subtitle="currentLang === 'km' ? 'បំពេញព័ត៌មានដែលនៅខ្វះ' : 'Fill in what is still missing'"
            :icon="ListChecks"
            tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
            :badge="`${profile.completion_percent}%`"
          >
            <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
              <div
                :class="['h-full rounded-full transition-all duration-700', profile.completion_percent >= 100 ? 'bg-emerald-500' : 'bg-[#7045F5]']"
                :style="{ width: `${Math.min(100, profile.completion_percent)}%` }"
              ></div>
            </div>
            <ul v-if="missingFields.length" class="mt-4 space-y-1.5">
              <li v-for="mf in missingFields" :key="mf.key">
                <button
                  type="button"
                  @click="focusMissingField(mf)"
                  class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl border border-slate-200/80 dark:border-student-line hover:bg-slate-50 dark:hover:bg-white/5 text-left transition-colors cursor-pointer"
                >
                  <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                  <span class="flex-1 text-[13px] font-semibold text-slate-700 dark:text-slate-200 truncate">{{ currentLang === 'km' ? mf.label_km : mf.label_en }}</span>
                  <span class="text-[11px] font-semibold text-rose-600 dark:text-rose-300">{{ currentLang === 'km' ? 'នៅខ្វះ' : 'Missing' }}</span>
                  <ChevronRight class="w-4 h-4 text-slate-400 shrink-0" />
                </button>
              </li>
            </ul>
            <div v-else class="mt-4 flex items-center gap-3 px-3 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
              <CheckCircle2 class="w-5 h-5 shrink-0" />
              <span class="text-[13px] font-semibold">{{ currentLang === 'km' ? 'ប្រវត្តិរូបរបស់អ្នកពេញលេញហើយ' : 'Your profile is complete' }}</span>
            </div>
          </DashCard>

          <DashCard
            :title="currentLang === 'km' ? 'សំណើកែតម្រូវ' : 'Correction Requests'"
            :subtitle="currentLang === 'km' ? 'សំណើដែលបានផ្ញើទៅការិយាល័យសិក្សា' : 'Sent to the registrar'"
            :icon="Send"
            tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
            :badge="pendingRequestCount ? (currentLang === 'km' ? `${pendingRequestCount} កំពុងរង់ចាំ` : `${pendingRequestCount} pending`) : null"
          >
            <ul v-if="changeRequests && changeRequests.length" class="divide-y divide-slate-100 dark:divide-white/5 -my-2">
              <li v-for="req in changeRequests" :key="req.id" class="py-3 flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="text-[13px] font-bold text-slate-800 dark:text-slate-200">{{ fieldLabel(req.field_name) }}</p>
                  <p class="text-xs text-slate-500 dark:text-slate-400 truncate">"{{ req.new_value }}"</p>
                  <p class="text-[11px] text-slate-400 mt-0.5">{{ req.created_at }}</p>
                </div>
                <span :class="['shrink-0 inline-flex items-center h-6 px-2 rounded-md text-[11px] font-semibold', requestStatusMeta(req.status).class]">
                  {{ requestStatusMeta(req.status).label }}
                </span>
              </li>
            </ul>
            <div v-else class="flex flex-col items-center justify-center text-center py-6">
              <span class="w-11 h-11 rounded-xl bg-slate-100 dark:bg-white/5 text-slate-400 flex items-center justify-center">
                <Inbox class="w-5 h-5" />
              </span>
              <p class="mt-2.5 text-[13px] font-semibold text-slate-600 dark:text-slate-300">{{ currentLang === 'km' ? 'មិនទាន់មានសំណើ' : 'No requests yet' }}</p>
              <p class="text-xs text-slate-400 mt-0.5">{{ currentLang === 'km' ? 'សំណើកែតម្រូវនឹងបង្ហាញនៅទីនេះ' : 'Correction requests will appear here' }}</p>
            </div>
          </DashCard>
        </div>
      </div>

      <!-- TAB 3: ACADEMIC INFORMATION -->
      <div v-show="currentTab === 'academic'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        <DashCard
          :title="currentLang === 'km' ? 'មហាវិទ្យាល័យ & ដេប៉ាតឺម៉ង់' : 'Faculty & Department'"
          :subtitle="currentLang === 'km' ? 'អង្គភាពសិក្សារបស់អ្នក' : 'Where you study'"
          :icon="Building2"
          :badge="currentLang === 'km' ? 'ផ្លូវការ' : 'Official'"
        >
          <dl class="-my-2.5">
            <div v-for="row in facultyRows" :key="row.label" class="flex items-start justify-between gap-4 py-2.5 border-b border-slate-100 dark:border-white/5 last:border-0">
              <dt class="text-[13px] text-slate-500 dark:text-slate-400 shrink-0">{{ row.label }}</dt>
              <dd class="text-[13px] font-semibold text-slate-800 dark:text-slate-100 text-right">{{ row.value }}</dd>
            </div>
          </dl>
        </DashCard>

        <DashCard
          :title="currentLang === 'km' ? 'ជំនាញឯកទេស' : 'Major Programme'"
          :subtitle="currentLang === 'km' ? 'កម្មវិធីសិក្សា' : 'Your study programme'"
          :icon="GraduationCap"
          tone="bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"
          :badge="studyTypeLabel"
        >
          <p class="text-base font-bold text-[#7045F5] dark:text-violet-300 leading-snug mb-2">
            {{ currentLang === 'km' ? (academic.major_kh || academic.major) : academic.major }}
          </p>
          <dl class="-mb-2.5">
            <div v-for="row in programmeRows" :key="row.label" class="flex items-start justify-between gap-4 py-2.5 border-b border-slate-100 dark:border-white/5 last:border-0">
              <dt class="text-[13px] text-slate-500 dark:text-slate-400 shrink-0">{{ row.label }}</dt>
              <dd class="text-[13px] font-semibold text-slate-800 dark:text-slate-100 text-right">{{ row.value }}</dd>
            </div>
          </dl>
        </DashCard>

        <DashCard
          :title="currentLang === 'km' ? 'ឆមាស & ឆ្នាំសិក្សា' : 'Term & Academic Year'"
          :subtitle="currentLang === 'km' ? 'វេនសិក្សាបច្ចុប្បន្ន' : 'Your current term'"
          :icon="CalendarDays"
          tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
          :badge="currentLang === 'km' ? 'បច្ចុប្បន្ន' : 'Current'"
        >
          <p class="text-base font-bold text-emerald-600 dark:text-emerald-400 leading-snug mb-2">
            {{ currentLang === 'km' ? (academic.term_kh || academic.term) : academic.term }}
          </p>
          <dl class="-mb-2.5">
            <div v-for="row in termRows" :key="row.label" class="flex items-start justify-between gap-4 py-2.5 border-b border-slate-100 dark:border-white/5 last:border-0">
              <dt class="text-[13px] text-slate-500 dark:text-slate-400 shrink-0">{{ row.label }}</dt>
              <dd :class="['text-[13px] font-semibold text-right', row.accent ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-800 dark:text-slate-100']">{{ row.value }}</dd>
            </div>
          </dl>
        </DashCard>
      </div>

      <!-- TAB 4: SECURITY & PASSWORD -->
      <div v-show="currentTab === 'security'" class="grid grid-cols-1 xl:grid-cols-5 gap-4 sm:gap-5 items-start">
        <DashCard
          class="xl:col-span-2"
          :title="currentLang === 'km' ? 'ប្តូរពាក្យសម្ងាត់' : 'Change Password'"
          :subtitle="currentLang === 'km' ? 'យ៉ាងហោចណាស់ ៨ តួ មានអក្សរ និងលេខ' : 'At least 8 characters, letters and numbers'"
          :icon="KeyRound"
        >
          <div
            v-if="passwordSuccess"
            role="status"
            class="mb-4 px-3.5 py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/25 text-emerald-800 dark:text-emerald-300 text-[13px] font-semibold inline-flex items-center gap-2"
          >
            <CheckCircle2 class="w-4 h-4 shrink-0" />
            {{ currentLang === 'km' ? 'ពាក្យសម្ងាត់ត្រូវបានប្តូរដោយជោគជ័យ!' : 'Password updated successfully!' }}
          </div>

          <form @submit.prevent="updatePassword" class="space-y-4">
            <div v-for="pw in passwordFields" :key="pw.key">
              <label :for="`pw-${pw.key}`" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ pw.label }}</label>
              <div class="relative">
                <input
                  :id="`pw-${pw.key}`"
                  v-model="passwordForm[pw.key]"
                  :type="pw.visible.value ? 'text' : 'password'"
                  required
                  :minlength="pw.key === 'password' ? 8 : undefined"
                  :autocomplete="pw.key === 'current_password' ? 'current-password' : 'new-password'"
                  :class="inputClass"
                  class="pr-10"
                />
                <button
                  type="button"
                  @click="pw.visible.value = !pw.visible.value"
                  :aria-label="pw.visible.value ? (currentLang === 'km' ? 'លាក់' : 'Hide') : (currentLang === 'km' ? 'បង្ហាញ' : 'Show')"
                  class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg inline-flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 cursor-pointer"
                >
                  <EyeOff v-if="pw.visible.value" class="w-4 h-4" />
                  <Eye v-else class="w-4 h-4" />
                </button>
              </div>

              <div v-if="pw.key === 'password' && passwordForm.password" class="mt-2">
                <div class="h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                  <div class="h-full rounded-full transition-all duration-300" :class="passwordStrength.color" :style="{ width: `${passwordStrength.score}%` }"></div>
                </div>
                <p class="mt-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'កម្រិតសុវត្ថិភាព' : 'Strength' }}: {{ passwordStrength.text }}</p>
              </div>
              <p v-if="passwordForm.errors[pw.key]" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ passwordForm.errors[pw.key] }}</p>
            </div>

            <button
              type="submit"
              :disabled="passwordForm.processing"
              class="w-full h-10 px-5 rounded-xl bg-[#7045F5] hover:bg-[#5f36e0] text-white text-[13px] font-semibold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
            >
              <Loader2 v-if="passwordForm.processing" class="w-4 h-4 animate-spin" />
              <KeyRound v-else class="w-4 h-4" />
              {{ passwordForm.processing ? (currentLang === 'km' ? 'កំពុងប្តូរ...' : 'Updating...') : (currentLang === 'km' ? 'ប្តូរពាក្យសម្ងាត់' : 'Update password') }}
            </button>
          </form>
        </DashCard>

        <div class="xl:col-span-3 space-y-4 sm:space-y-5 min-w-0">
          <DashCard
            :title="currentLang === 'km' ? 'ឧបករណ៍កំពុងចូលប្រើ' : 'Active Sessions'"
            :subtitle="currentLang === 'km' ? 'ឧបករណ៍ និងកម្មវិធីរុករកដែលកំពុងភ្ជាប់' : 'Devices signed in to your account'"
            :icon="Monitor"
            tone="bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-300"
            :badge="String(security.active_sessions.length)"
          >
            <ul class="space-y-2">
              <li
                v-for="sess in security.active_sessions"
                :key="sess.id"
                class="flex items-center gap-3 p-3 rounded-xl border border-slate-200/80 dark:border-student-line"
              >
                <span class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                  <component :is="deviceIcon(sess)" class="w-[18px] h-[18px]" />
                </span>
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <p class="text-[13px] font-bold text-slate-900 dark:text-white truncate">{{ sess.platform }} · {{ sess.browser }}</p>
                    <span v-if="sess.is_current" class="inline-flex items-center h-5 px-1.5 rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 text-[11px] font-semibold">
                      {{ currentLang === 'km' ? 'ឧបករណ៍នេះ' : 'This device' }}
                    </span>
                  </div>
                  <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5"><span class="font-inter">{{ sess.ip_address }}</span> · {{ sess.last_active }}</p>
                </div>
              </li>
            </ul>
            <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5 flex justify-end">
              <button
                type="button"
                @click="isLogoutOthersModalOpen = true"
                class="h-9 px-3.5 rounded-lg border border-rose-200 dark:border-rose-500/30 text-rose-600 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/10 text-[13px] font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
              >
                <LogOut class="w-4 h-4" />
                {{ currentLang === 'km' ? 'ចាកចេញពីឧបករណ៍ផ្សេងទៀត' : 'Sign out other devices' }}
              </button>
            </div>
          </DashCard>

          <DashCard
            :title="currentLang === 'km' ? 'ប្រវត្តិនៃការចូលប្រើ' : 'Login History'"
            :subtitle="currentLang === 'km' ? 'ការចូលប្រើថ្មីៗ' : 'Recent sign-ins'"
            :icon="History"
            tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
            :badge="security.login_history.length ? String(security.login_history.length) : null"
          >
            <ul v-if="security.login_history.length" class="divide-y divide-slate-100 dark:divide-white/5 -my-2">
              <li v-for="h in security.login_history" :key="h.id" class="py-2.5 flex items-center gap-3">
                <span :class="['w-2 h-2 rounded-full shrink-0', loginOk(h.status) ? 'bg-emerald-500' : 'bg-rose-500']" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                  <p class="text-[13px] font-semibold text-slate-800 dark:text-slate-200 truncate">{{ h.device }} · {{ h.browser }}</p>
                  <p class="text-xs text-slate-500 dark:text-slate-400 font-inter truncate">{{ h.ip_address }}</p>
                </div>
                <span class="text-xs text-slate-400 shrink-0 text-right">{{ h.time }}</span>
              </li>
            </ul>
            <p v-else class="text-[13px] text-slate-500 dark:text-slate-400 py-4 text-center">{{ currentLang === 'km' ? 'មិនទាន់មានប្រវត្តិ' : 'No sign-ins recorded yet' }}</p>
          </DashCard>
        </div>
      </div>

      <!-- TAB 5: LEARNING HISTORY -->
      <DashCard
        v-show="currentTab === 'history'"
        :title="currentLang === 'km' ? 'ប្រវត្តិនៃការរៀន' : 'Learning History'"
        :subtitle="currentLang === 'km' ? 'មេរៀន ការប្រឡង កិច្ចការ និងការបង់ប្រាក់' : 'Lessons, quizzes, assignments and payments'"
        :icon="Activity"
        :badge="activityLogs && activityLogs.length ? String(activityLogs.length) : null"
      >
        <template #actions>
          <a
            href="/student/profile/history/export-csv"
            class="h-7 px-2.5 rounded-md border border-slate-200 dark:border-student-line text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors"
          >
            <Download class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">{{ currentLang === 'km' ? 'នាំចេញ CSV' : 'Export CSV' }}</span>
          </a>
        </template>

        <div class="flex items-center gap-1.5 overflow-x-auto max-w-full pb-1 custom-scrollbar select-none">
          <button
            v-for="opt in historyFilters"
            :key="opt.key"
            type="button"
            @click="selectedHistoryType = opt.key"
            :class="[
              selectedHistoryType === opt.key
                ? 'bg-[#7045F5] text-white'
                : 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10',
              'h-8 px-3 rounded-lg text-xs font-semibold shrink-0 inline-flex items-center gap-1.5 transition-colors cursor-pointer'
            ]"
          >
            {{ opt.label }}
            <span class="font-inter opacity-75">{{ opt.count }}</span>
          </button>
        </div>

        <ul v-if="filteredHistoryLogs.length" class="mt-3 divide-y divide-slate-100 dark:divide-white/5">
          <li v-for="log in filteredHistoryLogs" :key="log.id" class="py-3 flex items-center gap-3">
            <span :class="['w-9 h-9 rounded-lg flex items-center justify-center shrink-0', logTypeMeta(log.type).tone]">
              <component :is="logTypeMeta(log.type).icon" class="w-[18px] h-[18px]" />
            </span>
            <div class="min-w-0 flex-1">
              <p class="text-[13px] font-bold text-slate-900 dark:text-white truncate">{{ currentLang === 'km' ? (log.action_kh || log.action) : log.action }}</p>
              <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ currentLang === 'km' ? (log.detail_kh || log.detail) : log.detail }}</p>
            </div>
            <div class="shrink-0 flex flex-col items-end gap-1">
              <span :class="['inline-flex items-center h-5 px-1.5 rounded-md text-[11px] font-semibold', logTypeMeta(log.type).tone]">{{ logTypeMeta(log.type).label }}</span>
              <span class="text-[11px] text-slate-400">{{ log.time }}</span>
            </div>
          </li>
        </ul>

        <div v-else class="mt-3 flex flex-col items-center justify-center text-center py-10 rounded-xl border border-dashed border-slate-200 dark:border-student-line">
          <span class="w-11 h-11 rounded-xl bg-slate-100 dark:bg-white/5 text-slate-400 flex items-center justify-center">
            <Inbox class="w-5 h-5" />
          </span>
          <p class="mt-2.5 text-[13px] font-semibold text-slate-700 dark:text-slate-300">{{ currentLang === 'km' ? 'មិនមានសកម្មភាពសម្រាប់ប្រភេទនេះទេ' : 'No activity for this filter' }}</p>
          <p class="text-xs text-slate-400 mt-0.5">{{ currentLang === 'km' ? 'កំណត់ត្រានឹងបង្ហាញនៅពេលអ្នកចាប់ផ្តើមរៀន និងប្រឡង' : 'Records appear here once you take lessons or quizzes' }}</p>
        </div>
      </DashCard>

    </div>

    <!-- MODAL: regenerate QR -->
    <div v-if="isRegenerateModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" @click.self="isRegenerateModalOpen = false">
      <div role="dialog" aria-modal="true" aria-labelledby="regenerate-dialog-title" class="w-full max-w-md bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-5 sm:p-6 shadow-xl font-khmer">
        <div class="flex items-start gap-3">
          <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
            <AlertTriangle class="w-5 h-5" />
          </span>
          <div>
            <h3 id="regenerate-dialog-title" class="text-base font-bold text-slate-900 dark:text-white">{{ currentLang === 'km' ? 'បញ្ជាក់ការបង្កើតកូដ QR ថ្មី' : 'Confirm QR code regeneration' }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ currentLang === 'km' ? 'សកម្មភាពនេះមិនអាចត្រឡប់ថយក្រោយបានឡើយ' : 'This action cannot be undone' }}</p>
          </div>
        </div>
        <p class="mt-4 text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed bg-slate-50 dark:bg-student-canvas p-3.5 rounded-xl border border-slate-200/80 dark:border-student-line">
          {{ currentLang === 'km' ? 'តើអ្នកពិតជាចង់បង្កើតកូដ QR ថ្មីមែនទេ? តំណភ្ជាប់ផ្ទៀងផ្ទាត់ និងកូដ QR ចាស់ទាំងអស់នឹងលែងដំណើរការជារៀងរហូត។' : 'Are you sure you want to regenerate your digital ID QR code? The previous QR code and public verification link will permanently stop working.' }}
        </p>
        <div class="flex items-center justify-end gap-2 mt-5">
          <button type="button" @click="isRegenerateModalOpen = false" :class="modalCancelClass">{{ currentLang === 'km' ? 'បោះបង់' : 'Cancel' }}</button>
          <button type="button" :disabled="isRegeneratingToken" @click="confirmRegenerateToken" :class="modalDangerClass">
            <Loader2 v-if="isRegeneratingToken" class="w-4 h-4 animate-spin" />
            {{ isRegeneratingToken ? (currentLang === 'km' ? 'កំពុងបង្កើត...' : 'Regenerating...') : (currentLang === 'km' ? 'បង្កើត QR ថ្មី' : 'Regenerate QR') }}
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL: report lost card -->
    <div v-if="isReportLostModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" @click.self="isReportLostModalOpen = false">
      <div role="dialog" aria-modal="true" aria-labelledby="report-lost-dialog-title" class="w-full max-w-md bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-5 sm:p-6 shadow-xl font-khmer">
        <div class="flex items-start gap-3">
          <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
            <AlertTriangle class="w-5 h-5" />
          </span>
          <div>
            <h3 id="report-lost-dialog-title" class="text-base font-bold text-slate-900 dark:text-white">{{ currentLang === 'km' ? 'បញ្ជាក់ការរាយការណ៍បាត់កាត' : 'Confirm lost card report' }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ currentLang === 'km' ? 'កាតរបស់អ្នកនឹងត្រូវបានដកហូតភ្លាមៗ' : 'Your card will be revoked immediately' }}</p>
          </div>
        </div>
        <p class="mt-4 text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed bg-slate-50 dark:bg-student-canvas p-3.5 rounded-xl border border-slate-200/80 dark:border-student-line">
          {{ currentLang === 'km' ? 'តើអ្នកពិតជាបានបាត់កាតសម្គាល់ខ្លួនមែនទេ? នៅពេលរាយការណ៍ កាតឌីជីថល និងកូដ QR ទាំងអស់នឹងត្រូវបានបិទដំណើរការ (Revoked) ភ្លាមៗ ហើយដំណឹងនឹងត្រូវបញ្ជូនទៅកាន់ការិយាល័យសិក្សា។' : 'Are you sure your ID card is lost? Once reported, this digital card and its QR code will be revoked immediately for security, and the registrar will be notified.' }}
        </p>
        <div class="flex items-center justify-end gap-2 mt-5">
          <button type="button" @click="isReportLostModalOpen = false" :class="modalCancelClass">{{ currentLang === 'km' ? 'បោះបង់' : 'Cancel' }}</button>
          <button type="button" :disabled="isReportingLost" @click="confirmReportLostCard" :class="modalDangerClass">
            <Loader2 v-if="isReportingLost" class="w-4 h-4 animate-spin" />
            {{ isReportingLost ? (currentLang === 'km' ? 'កំពុងរាយការណ៍...' : 'Reporting...') : (currentLang === 'km' ? 'រាយការណ៍បាត់កាត' : 'Revoke & report') }}
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL: request correction for a locked field -->
    <div v-if="isCorrectionModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" @click.self="isCorrectionModalOpen = false">
      <div role="dialog" aria-modal="true" aria-labelledby="correction-dialog-title" class="w-full max-w-md bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-5 sm:p-6 shadow-xl font-khmer">
        <div class="flex items-start gap-3">
          <span class="w-10 h-10 rounded-xl bg-violet-50 dark:bg-violet-500/10 text-[#7045F5] dark:text-violet-300 flex items-center justify-center shrink-0">
            <PenLine class="w-5 h-5" />
          </span>
          <div>
            <h3 id="correction-dialog-title" class="text-base font-bold text-slate-900 dark:text-white">{{ currentLang === 'km' ? 'ស្នើកែតម្រូវទិន្នន័យផ្លូវការ' : 'Request a record correction' }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ currentLang === 'km' ? 'សំណើនឹងត្រូវផ្ញើទៅការិយាល័យសិក្សាដើម្បីត្រួតពិនិត្យ' : 'Your request goes to the registrar for review' }}</p>
          </div>
        </div>

        <form @submit.prevent="submitCorrectionRequest" class="mt-5 space-y-4">
          <div>
            <span class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'ព័ត៌មានដែលស្នើកែ' : 'Field' }}</span>
            <div :class="readonlyClass" class="flex items-center gap-2">
              <Lock class="w-4 h-4 shrink-0 text-slate-400" />
              {{ fieldLabel(correctionField) }}
            </div>
          </div>
          <div>
            <label for="cr-new-value" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'តម្លៃត្រឹមត្រូវថ្មី' : 'Correct value' }}</label>
            <input
              id="cr-new-value"
              v-model="correctionForm.new_value"
              type="text"
              required
              :class="inputClass"
              :placeholder="currentLang === 'km' ? 'បញ្ចូលតម្លៃត្រឹមត្រូវ...' : 'Enter the corrected value...'"
            />
            <p v-if="correctionForm.errors.new_value" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ correctionForm.errors.new_value }}</p>
          </div>
          <div>
            <label for="cr-reason" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'មូលហេតុនៃការកែតម្រូវ' : 'Reason' }}</label>
            <textarea
              id="cr-reason"
              v-model="correctionForm.reason"
              rows="3"
              required
              :class="inputClass"
              :placeholder="currentLang === 'km' ? 'បញ្ជាក់មូលហេតុ (ឧ. ខុសអក្ខរាវិរុទ្ធលើសំបុត្រកំណើត...)' : 'Explain why this needs to be changed...'"
            ></textarea>
            <p v-if="correctionForm.errors.reason" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ correctionForm.errors.reason }}</p>
          </div>
          <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" @click="isCorrectionModalOpen = false" :class="modalCancelClass">{{ currentLang === 'km' ? 'បោះបង់' : 'Cancel' }}</button>
            <button type="submit" :disabled="correctionForm.processing" class="h-10 px-4 rounded-xl bg-[#7045F5] hover:bg-[#5f36e0] text-white text-[13px] font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer disabled:opacity-60">
              <Loader2 v-if="correctionForm.processing" class="w-4 h-4 animate-spin" />
              {{ correctionForm.processing ? (currentLang === 'km' ? 'កំពុងផ្ញើ...' : 'Submitting...') : (currentLang === 'km' ? 'ដាក់ស្នើសំណើ' : 'Submit request') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL: sign out other devices -->
    <div v-if="isLogoutOthersModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" @click.self="isLogoutOthersModalOpen = false">
      <div role="dialog" aria-modal="true" aria-labelledby="logout-others-dialog-title" class="w-full max-w-md bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-5 sm:p-6 shadow-xl font-khmer">
        <div class="flex items-start gap-3">
          <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
            <LogOut class="w-5 h-5" />
          </span>
          <div>
            <h3 id="logout-others-dialog-title" class="text-base font-bold text-slate-900 dark:text-white">{{ currentLang === 'km' ? 'ចាកចេញពីឧបករណ៍ផ្សេងទៀត' : 'Sign out other devices' }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ currentLang === 'km' ? 'បញ្ចូលពាក្យសម្ងាត់ដើម្បីបញ្ជាក់ — ឧបករណ៍នេះនឹងនៅតែចូល' : 'Enter your password to confirm — this device stays signed in' }}</p>
          </div>
        </div>
        <form @submit.prevent="submitLogoutOthers" class="mt-5 space-y-4">
          <div>
            <label for="lo-password" class="block text-[13px] font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ currentLang === 'km' ? 'ពាក្យសម្ងាត់' : 'Current password' }}</label>
            <input id="lo-password" v-model="logoutOthersForm.password" type="password" required autocomplete="current-password" :class="inputClass" />
            <p v-if="logoutOthersForm.errors.password" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ logoutOthersForm.errors.password }}</p>
          </div>
          <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" @click="isLogoutOthersModalOpen = false" :class="modalCancelClass">{{ currentLang === 'km' ? 'បោះបង់' : 'Cancel' }}</button>
            <button type="submit" :disabled="logoutOthersForm.processing" :class="modalDangerClass">
              <Loader2 v-if="logoutOthersForm.processing" class="w-4 h-4 animate-spin" />
              {{ logoutOthersForm.processing ? (currentLang === 'km' ? 'កំពុងចាកចេញ...' : 'Signing out...') : (currentLang === 'km' ? 'ចាកចេញពីឧបករណ៍ផ្សេង' : 'Sign out others') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- DEDICATED PRINTABLE CR80 CONTAINER (Printed on 2 pages: Front on Page 1, Back on Page 2) -->
    <div id="printable-cr80-document" class="hidden print:block font-khmer">
      
      <!-- PAGE 1: CR80 CARD FRONT SIDE (Persistent Data Only: Names, ID, Major, Intake, Issued, Expires) -->
      <div class="cr80-page-front w-[85.6mm] h-[54mm] p-[4.2mm] bg-[#071638] text-white flex flex-col justify-between rounded-[3.18mm] relative overflow-hidden">
        
        <!-- Top Row -->
        <div class="flex items-center justify-between border-b border-white/10 pb-1">
          <div class="flex items-center gap-2">
            <div class="w-[7.5mm] h-[7.5mm] rounded-full overflow-hidden flex items-center justify-center shrink-0 ring-1 ring-[#16C8F5]/50 bg-[#0a1b42]">
              <img :src="cardLogoUrl" alt="Logo" class="w-full h-full object-cover" />
            </div>
            <div>
              <p class="text-[8pt] font-black text-slate-100 font-khmer leading-tight">
                {{ currentLang === 'km' ? (idCard.institution_kh || idCard.institution) : idCard.institution }}
              </p>
              <p class="text-[6pt] text-[#FFD54A] font-bold font-sans tracking-wider uppercase">
                SAINT PAUL INSTITUTE
              </p>
            </div>
          </div>
          <span
            class="px-2 py-0.5 rounded-full bg-[#1459D9]/30 text-[#16C8F5] border border-[#16C8F5]/40 text-[6pt] font-black uppercase"
          >
            STUDENT ID CARD
          </span>
        </div>

        <!-- Middle Row: Student Photo & Identity Details (No fake smart chip, persistent intake year) -->
        <div class="flex items-center gap-3 my-auto">
          <div class="w-[20mm] h-[20mm] rounded-lg overflow-hidden bg-[#0c1e4a] border border-[#16C8F5]/40 flex items-center justify-center shrink-0">
            <img
              v-if="avatarPreview"
              :src="avatarPreview"
              :alt="profile.name"
              class="w-full h-full object-cover"
            />
            <span v-else class="text-base font-bold text-white">
              {{ profile.name ? profile.name.charAt(0).toUpperCase() : 'S' }}
            </span>
          </div>

          <div class="space-y-0.5 min-w-0 flex-1">
            <p class="text-[9.5pt] font-black leading-tight text-white uppercase font-sans">{{ profile.name }}</p>
            <p v-if="profile.name_kh" class="text-[7.5pt] font-semibold text-slate-200 font-khmer leading-tight">{{ profile.name_kh }}</p>
            <div class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded bg-amber-500/20 text-[#FFD54A] border border-[#FFD54A]/30">
              <span class="text-[6.5pt] font-mono font-bold">ID: {{ profile.student_id }}</span>
            </div>
            <p class="text-[6.5pt] font-semibold text-slate-200 font-khmer leading-tight">
              ● {{ currentLang === 'km' ? (academic.major_kh || academic.major) : academic.major }}
            </p>
            <p v-if="academic.faculty || academic.faculty_kh" class="text-[6pt] text-slate-300/90 font-khmer leading-tight pl-2">
              {{ currentLang === 'km' ? (academic.faculty_kh || academic.faculty) : academic.faculty }}
            </p>
            <p class="text-[6pt] font-bold text-cyan-300 font-khmer leading-tight">
              {{ currentLang === 'km' ? 'ឆ្នាំចូលសិក្សា: ' + (academic.intake_year_kh || academic.intake_year || '២០២៦') : 'Intake Year: ' + (academic.intake_year || '2026') }}
            </p>
          </div>
        </div>

        <!-- Bottom Row: Issued Date, Unique Card Number, Valid Thru (No dynamic semester/term) -->
        <div class="pt-1 border-t border-white/10 flex items-center justify-between text-[6.5pt] text-slate-200 whitespace-nowrap">
          <span>{{ currentLang === 'km' ? 'ថ្ងៃចេញ: ' + (idCard.issued_at_kh || idCard.issued_at) : 'ISSUED: ' + idCard.issued_at }}</span>
          <span class="font-mono font-bold text-[#16C8F5] px-1.5 py-0.2 bg-[#0c1e4a] rounded border border-[#16C8F5]/30">CARD: {{ idCard.card_no }}</span>
          <span class="font-bold text-[#FFD54A]">{{ currentLang === 'km' ? 'សុពលភាព: ' + (idCard.expires_at_kh || idCard.expires_at) : 'EXP: ' + idCard.expires_at }}</span>
        </div>

      </div>

      <!-- PAGE 2: CR80 CARD BACK SIDE -->
      <div class="cr80-page-back w-[85.6mm] h-[54mm] p-[4.2mm] bg-[#071638] text-white flex flex-col justify-between rounded-[3.18mm] relative overflow-hidden">
        
        <!-- Magnetic Stripe -->
        <div class="w-full h-[6.5mm] bg-black rounded border border-slate-800 flex items-center px-2">
          <span class="text-[6pt] font-mono text-slate-300 tracking-widest uppercase">STUDENT IDENTITY VERIFICATION • SAINT PAUL INSTITUTE</span>
        </div>

        <!-- Terms & High-Res QR -->
        <div class="flex items-center justify-between gap-3.5 my-auto py-1">
          <div class="bg-white p-1 rounded-lg shrink-0 border border-slate-700">
            <img
              v-if="qrDataUrl"
              :src="qrDataUrl"
              alt="Verification QR"
              class="w-[20mm] h-[20mm] object-contain"
            />
          </div>

          <div class="space-y-1 text-[6pt] text-slate-300 max-w-[50mm] leading-snug flex-1">
            <div class="w-full bg-slate-200 text-slate-800 px-1.5 py-0.5 rounded text-[6pt] font-mono flex justify-between font-bold">
              <span>AUTHORIZED SIGNATURE</span>
              <span>{{ profile.student_id }}</span>
            </div>
            <p class="text-slate-300 font-khmer text-[6pt]">
              {{ currentLang === 'km' ? 'កាតនេះជាកម្មសិទ្ធិរបស់វិទ្យាស្ថាន សន្តប៉ូល។ ប្រសិនបើរើសបាន សូមមេត្តាប្រគល់ជូនការិយាល័យសិក្សា ឬទាក់ទងមកវិទ្យាស្ថាន។' : 'This card is issued by Saint Paul Institute. If found, return to the office.' }}
            </p>
            <div class="flex justify-between text-[6pt] text-slate-300 pt-0.5 border-t border-white/10 font-khmer">
              <span>{{ currentLang === 'km' ? 'ថ្ងៃចេញ: ' + (idCard.issued_at_kh || idCard.issued_at) : 'ISSUED: ' + idCard.issued_at }}</span>
              <span class="text-[#FFD54A] font-bold">{{ currentLang === 'km' ? 'ផុតកំណត់: ' + (idCard.expires_at_kh || idCard.expires_at) : 'EXP: ' + idCard.expires_at }}</span>
            </div>
          </div>
        </div>

        <!-- Token Hash & Website -->
        <div class="text-[6pt] font-mono text-slate-400 flex items-center justify-between border-t border-white/10 pt-1 font-bold">
          <span class="text-[#16C8F5]">spilms.tech</span>
          <span>Verified by SPI</span>
          <span class="text-emerald-400">ACTIVE OFFICIAL</span>
        </div>

      </div>

    </div>

  </StudentLayout>
</template>

<style>
/* Unscoped on purpose: scoped :global(.dark) drops the rest of the selector.
   Form fields match the cards (app.css forces a slate background on every dark select). */
.dark .student-profile select {
  background-color: #131314 !important;
}
.dark .student-profile input[type="date"] {
  color-scheme: dark;
}
</style>

<style scoped>
/* 3D Flip Card Scene & Transforms */
.card-3d-scene {
  perspective: 1200px;
}
.card-3d-inner {
  transform-style: preserve-3d;
  will-change: transform;
}
.card-3d-inner.is-flipped {
  transform: rotateY(180deg);
}
.card-3d-face {
  backface-visibility: hidden;
  -webkit-backface-visibility: hidden;
}
.card-3d-front {
  transform: rotateY(0deg);
}
.card-3d-back {
  transform: rotateY(180deg);
}

@media print {
  /* These rules stay loaded after leaving the page, so they apply only while the card is there. */
  @page student-card {
    size: 85.6mm 54mm;
    margin: 0;
  }
  :global(body:has(#printable-cr80-document)) {
    page: student-card;
  }
  body * {
    visibility: hidden !important;
  }
  #printable-cr80-document,
  #printable-cr80-document * {
    visibility: visible !important;
  }
  #printable-cr80-document {
    position: fixed !important;
    left: 0 !important;
    top: 0 !important;
    width: 85.6mm !important;
    margin: 0 !important;
    padding: 0 !important;
    display: block !important;
    background: transparent !important;
  }
  .cr80-page-front {
    width: 85.6mm !important;
    height: 54mm !important;
    page-break-after: always !important;
    break-after: page !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    box-sizing: border-box !important;
  }
  .cr80-page-back {
    width: 85.6mm !important;
    height: 54mm !important;
    page-break-before: always !important;
    break-before: page !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    box-sizing: border-box !important;
  }
}
</style>
