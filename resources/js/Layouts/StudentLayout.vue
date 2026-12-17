<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { useTheme, initTheme, playNotificationSound, playClickSound } from '@/composables/useTheme'
import { useLoading } from '@/composables/useLoading'
import GlobalToast from '@/Components/GlobalToast.vue'
import GlobalLoadingOverlay from '@/Components/GlobalLoadingOverlay.vue'
import AiTutorFloatingWidget from '@/Components/AiTutorFloatingWidget.vue'
import LogoutConfirmModal from '@/Components/LogoutConfirmModal.vue'
import ProfileAccountDropdown from '@/Components/ProfileAccountDropdown.vue'
import AiSupportModal from '@/Components/Student/AiSupportModal.vue'
import TutorialGuideModal from '@/Components/Student/TutorialGuideModal.vue'
import { resizeAvatarFile } from '@/composables/resizeAvatar'
import {
  Menu, PanelLeftClose, PanelLeftOpen, Sun, Moon, Wifi, WifiOff, RefreshCw, Search, CalendarDays, BookOpen,
  TrendingUp, LayoutGrid, ChevronDown, ChevronRight, Bot, PlayCircle, Compass, ClipboardCheck, Award,
  MessageSquare, FileText, Sparkles, UserRound, Bell,
} from 'lucide-vue-next'

const { isDark, toggleTheme, setTheme } = useTheme()
const { showLoading, hideLoading } = useLoading()

const logoUrl = '/images/logo.png'
const actionBtnIcon = '/images/actions/action-button.svg'
const onlineIconUrl = '/images/nav/online.svg'
const offlineIconUrl = '/images/nav/offline.svg'

const props = defineProps<{
  title?: string
  breadcrumbs?: Array<{ label: string; href?: string }>
}>()

const page = usePage<any>()
const user = computed(() => page.props.auth?.user || {})
const userPrefs = computed(() => (user.value?.preferences as Record<string, any>) || {})

const studentDisplayName = computed(() => {
  if (currentLang.value === 'km') {
    return user.value?.name_kh || user.value?.name || 'និស្សិត'
  }
  return user.value?.name || user.value?.name_kh || 'Student'
})

const headerAvatarError = ref(false)
const userAvatarUrl = computed(() => {
  const av = user.value?.avatar_url || user.value?.avatar
  if (av && typeof av === 'string' && av.trim().length > 0 && !av.includes('ui-avatars.com')) {
    if (av.startsWith('http') || av.startsWith('data:') || av.startsWith('/')) {
      return av
    }
    if (av.startsWith('uploads/') || av.startsWith('images/') || av.startsWith('storage/')) {
      return `/${av}`
    }
    return `/storage/${av}`
  }
  return null
})

watch(userAvatarUrl, () => {
  headerAvatarError.value = false
})

const getStableAvatarBg = (name: string, id?: number | string) => {
  const colors = [
    '#6366f1', '#3b82f6', '#8b5cf6', '#ec4899', '#06b6d4', '#10b981', '#f59e0b', '#0284c7'
  ]
  const seed = String(name || '') + String(id || '')
  let hash = 0
  for (let i = 0; i < seed.length; i++) {
    hash = seed.charCodeAt(i) + ((hash << 5) - hash)
  }
  const index = Math.abs(hash) % colors.length
  return colors[index]
}

const headerUserInitial = computed(() => {
  const name = (studentDisplayName.value || '').trim()
  if (!name) return 'S'
  const parts = name.split(/\s+/)
  if (parts.length > 1) {
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
})

const enrolledCoursesCount = computed(() => {
  const statsCount = (page.props.stats as any)?.enrolledCount
  if (typeof statsCount === 'number') return statsCount
  const sharedCount = (page.props as any).enrolled_courses_count
  if (typeof sharedCount === 'number') return sharedCount
  return (page.props.enrollments as any[])?.length ?? 0
})

const avatarInput = ref<HTMLInputElement | null>(null)
const isUploadingAvatar = ref(false)

const triggerAvatarUpload = () => {
  avatarInput.value?.click()
}

const handleAvatarChange = async (e: Event) => {
  const target = e.target as HTMLInputElement
  if (!target.files || target.files.length === 0) return

  isUploadingAvatar.value = true
  const file = await resizeAvatarFile(target.files[0])
  const formData = new FormData()
  formData.append('avatar', file)

  router.post('/user/avatar', formData, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      isUploadingAvatar.value = false
      headerAvatarError.value = false
    },
    onError: () => {
      isUploadingAvatar.value = false
    },
    onFinish: () => {
      isUploadingAvatar.value = false
      if (target) target.value = ''
    }
  })
}

const studentId = computed(() => {
  return user.value?.student_code || user.value?.student_id || '—'
})

const studentMajor = computed(() => {
  if (typeof user.value?.major === 'string' && user.value.major.trim()) return user.value.major
  return user.value?.major?.name || '—'
})

const studentDepartment = computed(() => {
  if (typeof user.value?.department === 'string' && user.value.department.trim()) return user.value.department
  return user.value?.major?.department?.name || user.value?.department?.name || '—'
})

const newEnrollmentsCount = computed<number>(() => {
  return Number((page.props as any)?.new_enrollments_count || 0)
})

const isSidebarCollapsed = ref(false)
const sidebarOpen = ref(false)

let prefDebounceTimer: any = null
const saveUserPreferences = (newPrefs: Record<string, any>) => {
  if (typeof window === 'undefined') return
  if (newPrefs.sidebar_collapsed !== undefined) {
    localStorage.setItem('elms_student_sidebar_collapsed', String(newPrefs.sidebar_collapsed))
  }
  clearTimeout(prefDebounceTimer)
  prefDebounceTimer = setTimeout(async () => {
    try {
      const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
      await fetch('/student/preferences', {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json'
        },
        body: JSON.stringify(newPrefs)
      })
    } catch (e) {
      // offline fallback
    }
  }, 300)
}

const toggleSidebarCollapse = () => {
  isSidebarCollapsed.value = !isSidebarCollapsed.value
  saveUserPreferences({ sidebar_collapsed: isSidebarCollapsed.value })
}

const handleThemeToggle = (e?: MouseEvent) => {
  toggleTheme(e)
  saveUserPreferences({ theme: isDark.value ? 'dark' : 'light' })
}

// --- Top Navbar State & Dropdown Logic ---
const searchQuery = ref('')
const isSearchOpen = ref(false)
const searchInputRef = ref<HTMLInputElement | null>(null)

watch(isSearchOpen, async (open) => {
  if (open) {
    await nextTick()
    searchInputRef.value?.focus()
  } else {
    searchQuery.value = ''
  }
})

// Enter opens the first matching page; with no matching page it searches the course catalogue.
const handleSearchEnter = () => {
  const href = filteredSearchLinks.value[0]?.href || courseSearchHref.value
  if (href) {
    isSearchOpen.value = false
    router.visit(href)
  }
}
const isNotificationOpen = ref(false)
const isProfileOpen = ref(false)
const isQuickActionOpen = ref(false)
const isLangOpen = ref(false)
const isStatusOpen = ref(false)
const isFullscreen = ref(false)

const currentLang = computed(() => i18n.locale.value)

// Web Audio API Sound Synthesizer for Language Switch (Sweet chime identical to Login form)
let audioCtx: AudioContext | null = null

const getAudioContext = (): AudioContext | null => {
  if (typeof window === 'undefined') return null
  try {
    const AudioContextClass = window.AudioContext || (window as any).webkitAudioContext
    if (!AudioContextClass) return null
    if (!audioCtx || audioCtx.state === 'closed') {
      audioCtx = new AudioContextClass()
    }
    return audioCtx
  } catch {
    return null
  }
}

const playTopBarSound = async () => {
  // Disabled: sound plays only on notification bell
  return
}

const toggleLanguage = () => {
  playTopBarSound()
  const nextLang = currentLang.value === 'km' ? 'en' : 'km'
  showLoading(nextLang === 'km' ? 'សូមរង់ចាំ កំពុងដំណើរការ...' : 'Please wait while loading')
  i18n.setLanguage(nextLang)
  saveUserPreferences({ locale: nextLang })
  try {
    router.reload({
      onFinish: () => hideLoading(150),
      onError: () => hideLoading(150)
    })
  } catch {
    hideLoading(150)
  }
}

const isOnline = ref(typeof window !== 'undefined' ? window.navigator.onLine : true)

const updateOnlineStatus = () => {
  isOnline.value = window.navigator.onLine
  if (isStatusOpen.value) checkConnection()
}

// Connection panel (Wifi button): times a small request to the server.
const connection = ref<{ checking: boolean; ok: boolean | null; ms: number | null; at: Date | null }>({
  checking: false, ok: null, ms: null, at: null,
})
const checkConnection = async () => {
  if (connection.value.checking) return
  connection.value = { ...connection.value, checking: true }
  const ctrl = new AbortController()
  const timer = setTimeout(() => ctrl.abort(), 8000)
  const started = performance.now()
  try {
    const res = await fetch(`/health?t=${Date.now()}`, {
      cache: 'no-store',
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
      signal: ctrl.signal,
    })
    connection.value = { checking: false, ok: res.ok, ms: res.ok ? Math.round(performance.now() - started) : null, at: new Date() }
  } catch {
    connection.value = { checking: false, ok: false, ms: null, at: new Date() }
  } finally {
    clearTimeout(timer)
  }
}
const connectionSpeed = computed(() => {
  const km = currentLang.value === 'km'
  const ms = connection.value.ms ?? 0
  if (ms < 300) return { text: km ? 'លឿន' : 'Fast', cls: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' }
  if (ms < 1000) return { text: km ? 'ធម្មតា' : 'Normal', cls: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' }
  return { text: km ? 'យឺត' : 'Slow', cls: 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' }
})
const connectionCheckedAt = computed(() => {
  const at = connection.value.at
  if (!at) return ''
  const hh = String(at.getHours()).padStart(2, '0')
  const mm = String(at.getMinutes()).padStart(2, '0')
  const ss = String(at.getSeconds()).padStart(2, '0')
  return `${hh}:${mm}:${ss}`
})
const siteHost = typeof window !== 'undefined' ? window.location.host : ''
const toggleConnectionPanel = () => {
  toggleDropdown('status')
  if (isStatusOpen.value) checkConnection()
}

const languages = [
  { code: 'km', name: 'ភាសាខ្មែរ', flagUrl: '/images/flags/km.svg' },
  { code: 'en', name: 'English', flagUrl: '/images/flags/en.svg' },
]

const selectLanguage = (code: string) => {
  i18n.setLanguage(code as 'km' | 'en')
  isLangOpen.value = false
}

const toggleFullscreen = () => {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen().catch(err => console.log(err))
    isFullscreen.value = true
  } else {
    if (document.exitFullscreen) {
      document.exitFullscreen()
      isFullscreen.value = false
    }
  }
}

// Top bar menus: "tools" is the round menu button (AI Support, tutorial), "smart" the Smart Menu pill.
const isToolsMenuOpen = ref(false)
const isSmartMenuOpen = ref(false)

const closeAllDropdowns = () => {
  isSearchOpen.value = false
  isNotificationOpen.value = false
  isProfileOpen.value = false
  isQuickActionOpen.value = false
  isLangOpen.value = false
  isStatusOpen.value = false
  isToolsMenuOpen.value = false
  isSmartMenuOpen.value = false
}

const toggleDropdown = (target: 'search' | 'notification' | 'profile' | 'quick' | 'lang' | 'status' | 'tools' | 'smart') => {
  const current = target === 'search' ? isSearchOpen.value
    : target === 'notification' ? isNotificationOpen.value
    : target === 'profile' ? isProfileOpen.value
    : target === 'quick' ? isQuickActionOpen.value
    : target === 'lang' ? isLangOpen.value
    : target === 'tools' ? isToolsMenuOpen.value
    : target === 'smart' ? isSmartMenuOpen.value
    : isStatusOpen.value

  closeAllDropdowns()

  if (target === 'search') isSearchOpen.value = !current
  else if (target === 'notification') isNotificationOpen.value = !current
  else if (target === 'profile') isProfileOpen.value = !current
  else if (target === 'quick') isQuickActionOpen.value = !current
  else if (target === 'lang') isLangOpen.value = !current
  else if (target === 'status') isStatusOpen.value = !current
  else if (target === 'tools') isToolsMenuOpen.value = !current
  else if (target === 'smart') isSmartMenuOpen.value = !current
}

// --- Navy top bar & sidebar ---
// Each sidebar module has its own icon colour (the sidebar is navy in both themes).
const NAV_ICON_TONES: Record<string, string> = {
  dashboard: 'text-sky-400',
  myLearning: 'text-emerald-400',
  assessment: 'text-amber-400',
  aiLearning: 'text-fuchsia-400',
  calendar: 'text-orange-400',
  notifications: 'text-rose-400',
  communication: 'text-cyan-400',
  profile: 'text-violet-400',
  settings: 'text-lime-400',
}
const navIconTone = (key?: string) => NAV_ICON_TONES[key || ''] || 'text-slate-300'

// Round icon buttons and pills on the navy top bar.
// (No display class here: callers add 'flex' or 'hidden sm:flex'.)
const topbarBtn = 'relative w-9 h-9 shrink-0 rounded-full bg-white/[0.07] hover:bg-white/[0.14] border border-white/10 items-center justify-center transition-colors cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'
const topbarPill = 'h-9 px-3.5 rounded-full bg-white/[0.07] hover:bg-white/[0.13] border border-white/10 text-white text-xs font-semibold items-center gap-2 transition-colors whitespace-nowrap cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'

// "December 2026" / "ខែធ្នូ ២០២៦" for the calendar pill.
const topbarMonthLabel = computed(() => {
  const now = new Date()
  if (currentLang.value === 'km') {
    const months = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
    const kmDigits = String(now.getFullYear()).replace(/\d/g, d => '០១២៣៤៥៦៧៨៩'[Number(d)])
    return `ខែ${months[now.getMonth()]} ${kmDigits}`
  }
  return now.toLocaleDateString('en-US', { month: 'long', year: 'numeric' })
})

const openAiSupport = () => {
  closeAllDropdowns()
  window.dispatchEvent(new CustomEvent('open-ai-support'))
}
const openTutorial = () => {
  closeAllDropdowns()
  window.dispatchEvent(new Event('open-student-tutorial'))
}
const openMobileNav = () => {
  closeAllDropdowns()
  sidebarOpen.value = true
}

// Round menu button: collapses or expands the sidebar on desktop, opens the side menu on phones and tablets.
const isLgScreen = ref(typeof window !== 'undefined' ? window.matchMedia('(min-width: 1024px)').matches : true)
let lgMedia: MediaQueryList | null = null
const onLgMediaChange = (e: MediaQueryListEvent) => { isLgScreen.value = e.matches }
const onTopbarMenuClick = () => {
  if (!isLgScreen.value) {
    openMobileNav()
    return
  }
  closeAllDropdowns()
  toggleSidebarCollapse()
}
const topbarMenuLabel = computed(() => {
  const km = currentLang.value === 'km'
  if (!isLgScreen.value) return km ? 'ម៉ឺនុយ' : 'Menu'
  return isSidebarCollapsed.value
    ? (km ? 'ពង្រីកម៉ឺនុយ' : 'Expand sidebar')
    : (km ? 'បង្រួមម៉ឺនុយ' : 'Collapse sidebar')
})

// Reload the current page's data without a full page load.
const isRefreshingPage = ref(false)
const refreshPageData = () => {
  if (isRefreshingPage.value) return
  isRefreshingPage.value = true
  router.reload({ onFinish: () => { isRefreshingPage.value = false } })
}

// Smart Menu: the pages students open most, as a grid of shortcuts.
const smartMenuLinks = computed(() => {
  const km = currentLang.value === 'km'
  return [
    {
      href: '/student/browse',
      icon: Compass,
      tone: 'bg-gradient-to-br from-sky-400 to-blue-600 text-white shadow-md shadow-sky-500/25',
      hoverBorder: 'hover:border-sky-300/80 dark:hover:border-sky-500/40',
      label: km ? 'ស្វែងរកវគ្គ' : 'Browse',
    },
    {
      href: '/student/my-courses/enrolled',
      icon: BookOpen,
      tone: 'bg-gradient-to-br from-emerald-400 to-teal-600 text-white shadow-md shadow-emerald-500/25',
      hoverBorder: 'hover:border-emerald-300/80 dark:hover:border-emerald-500/40',
      label: km ? 'វគ្គរបស់ខ្ញុំ' : 'My courses',
    },
    {
      href: '/student/content',
      icon: FileText,
      tone: 'bg-gradient-to-br from-indigo-400 to-violet-600 text-white shadow-md shadow-indigo-500/25',
      hoverBorder: 'hover:border-indigo-300/80 dark:hover:border-indigo-500/40',
      label: km ? 'ឯកសារមេរៀន' : 'Materials',
    },
    {
      href: '/student/quizzes/scores',
      icon: ClipboardCheck,
      tone: 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-md shadow-amber-500/25',
      hoverBorder: 'hover:border-amber-300/80 dark:hover:border-amber-500/40',
      label: km ? 'ពិន្ទុ Quiz' : 'Quiz scores',
    },
    {
      href: '/student/progress/learning-time',
      icon: TrendingUp,
      tone: 'bg-gradient-to-br from-violet-500 to-purple-700 text-white shadow-md shadow-violet-500/25',
      hoverBorder: 'hover:border-violet-300/80 dark:hover:border-violet-500/40',
      label: km ? 'វឌ្ឍនភាព' : 'Progress',
    },
    {
      href: '/student/calendar',
      icon: CalendarDays,
      tone: 'bg-gradient-to-br from-orange-400 to-rose-500 text-white shadow-md shadow-orange-500/25',
      hoverBorder: 'hover:border-orange-300/80 dark:hover:border-orange-500/40',
      label: km ? 'ប្រតិទិន' : 'Calendar',
    },
    {
      href: '/student/certificates/my-certificates',
      icon: Award,
      tone: 'bg-gradient-to-br from-rose-400 to-pink-600 text-white shadow-md shadow-rose-500/25',
      hoverBorder: 'hover:border-rose-300/80 dark:hover:border-rose-500/40',
      label: km ? 'វិញ្ញាបនបត្រ' : 'Certificates',
    },
    {
      href: '/student/discussions',
      icon: MessageSquare,
      tone: 'bg-gradient-to-br from-cyan-400 to-sky-600 text-white shadow-md shadow-cyan-500/25',
      hoverBorder: 'hover:border-cyan-300/80 dark:hover:border-cyan-500/40',
      label: km ? 'ការពិភាក្សា' : 'Discussions',
    },
    {
      href: '/student/profile',
      icon: UserRound,
      tone: 'bg-gradient-to-br from-slate-600 to-slate-800 dark:from-slate-500 dark:to-slate-700 text-white shadow-md shadow-slate-500/20',
      hoverBorder: 'hover:border-slate-300 dark:hover:border-slate-500/50',
      label: km ? 'ព័ត៌មានខ្ញុំ' : 'My profile',
    },
  ]
})

const handleKeydown = (e: KeyboardEvent) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    toggleDropdown('search')
  } else if (e.key === 'Escape') {
    closeAllDropdowns()
  }
}

// Dynamic Breadcrumb Calculation
const dynamicBreadcrumbs = computed(() => {
  if (props.breadcrumbs && props.breadcrumbs.length > 0) {
    return props.breadcrumbs
  }
  const url = page.url
  if (url.startsWith('/student/my-courses/current') || url.startsWith('/student/courses/current') ||
      /\/student\/my-courses\/\d+\/learn/.test(url) || /\/student\/my-courses\/\d+\/lessons\//.test(url)) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'My Courses', href: '/student/my-courses/enrolled' },
      { label: 'Continue Learning' }
    ]
  }
  if (url.startsWith('/student/my-courses/enrolled') || url.startsWith('/student/courses/enrolled')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'My Courses', href: '/student/my-courses/enrolled' },
      { label: 'Enrolled Courses' }
    ]
  }
  if (url.startsWith('/student/my-courses/completed') || url.startsWith('/student/courses/completed')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'My Courses', href: '/student/my-courses/enrolled' },
      { label: 'Completed Courses' }
    ]
  }
  if (url.startsWith('/student/browse')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'My Courses', href: '/student/my-courses/enrolled' },
      { label: 'Browse Catalog' }
    ]
  }
  if (url.startsWith('/student/ai-tutor')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'AI Learning', href: '/student/ai-path/recommended' },
      { label: 'AI Study Assistant' }
    ]
  }
  if (url.startsWith('/student/ai-path/recommended')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'AI Learning', href: '/student/ai-path/recommended' },
      { label: 'Personalized Learning Path' }
    ]
  }
  if (url.startsWith('/student/ai-path/next-course')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'AI Learning', href: '/student/ai-path/recommended' },
      { label: 'Recommended Roadmap' }
    ]
  }
  if (url.startsWith('/student/ai-path/weak-topics')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'AI Learning', href: '/student/ai-path/recommended' },
      { label: 'Weak Topics Review' }
    ]
  }
  if (url.startsWith('/student/progress/learning-time') || url.startsWith('/student/progress/activity')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Progress & Analytics', href: '/student/progress/overview' },
      { label: 'Learning Activity' }
    ]
  }
  if (url.startsWith('/student/progress/achievements') || url.startsWith('/student/progress/skills')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Progress & Analytics', href: '/student/progress/overview' },
      { label: 'Skills Progress' }
    ]
  }
  if (url.startsWith('/student/progress/weekly')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Progress & Analytics', href: '/student/progress/overview' },
      { label: 'Quiz Performance' }
    ]
  }
  if (url.startsWith('/student/progress')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Progress & Analytics', href: '/student/progress/overview' },
      { label: 'Learning Overview' }
    ]
  }
  if (url.startsWith('/student/quizzes/history')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Quiz & Assessment', href: '/student/quizzes/practice' },
      { label: 'My Quiz Attempts' }
    ]
  }
  if (url.startsWith('/student/quizzes/scores')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Quiz & Assessment', href: '/student/quizzes/practice' },
      { label: 'Quiz Results' }
    ]
  }
  if (url.startsWith('/student/quizzes/assignments')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Quiz & Assessment', href: '/student/quizzes/practice' },
      { label: 'My Assessments' }
    ]
  }
  if (url.startsWith('/student/quizzes')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Quiz & Assessment', href: '/student/quizzes/practice' },
      { label: 'Available Quizzes' }
    ]
  }
  if (url.startsWith('/student/certificates/download-share')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Certificates', href: '/student/certificates/my-certificates' },
      { label: 'Available Certificates' }
    ]
  }
  if (url.startsWith('/student/certificates/verify')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Certificates', href: '/student/certificates/my-certificates' },
      { label: 'Certificate Verification' }
    ]
  }
  if (url.startsWith('/student/certificates')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Certificates', href: '/student/certificates/my-certificates' },
      { label: 'My Certificates' }
    ]
  }
  if (url.startsWith('/student/notifications/announcements')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Notifications', href: '/student/notifications' },
      { label: 'Announcements' }
    ]
  }
  if (url.startsWith('/student/notifications/ai-alerts')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Notifications', href: '/student/notifications' },
      { label: 'AI Study Alerts' }
    ]
  }
  if (url.startsWith('/student/notifications/feedback')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Notifications', href: '/student/notifications' },
      { label: 'Teacher Feedback' }
    ]
  }
  if (url.startsWith('/student/notifications/payment-alerts')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Notifications', href: '/student/notifications' },
      { label: 'Payment Alerts' }
    ]
  }
  if (url.startsWith('/student/notifications')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Notifications', href: '/student/notifications' },
      { label: 'All Notifications' }
    ]
  }
  if (url.startsWith('/student/calendar/live-class')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Calendar & Schedule', href: '/student/calendar' },
      { label: 'Live Class Schedule' }
    ]
  }
  if (url.startsWith('/student/calendar/upcoming-quiz')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Calendar & Schedule', href: '/student/calendar' },
      { label: 'Upcoming Quizzes' }
    ]
  }
  if (url.startsWith('/student/calendar/assignment-due')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Calendar & Schedule', href: '/student/calendar' },
      { label: 'Assignments Due' }
    ]
  }
  if (url.startsWith('/student/calendar/academic-events')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Calendar & Schedule', href: '/student/calendar' },
      { label: 'Academic Events' }
    ]
  }
  if (url.startsWith('/student/calendar')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Calendar & Schedule' }
    ]
  }
  if (url.startsWith('/student/discussions')) {
    const tabParam = (url.split('?')[1] ?? '')
      .split('&')
      .map(pair => pair.split('='))
      .find(([key]) => key === 'tab')?.[1]

    const tabLabels: Record<string, string> = {
      'ask': 'Ask a Question',
      'my-questions': 'My Questions',
      'course-discussions': 'Course Discussions',
      'discussions': 'Course Discussions',
      'faq': 'Course FAQ',
      'tickets': 'Support Tickets',
    }

    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Discussion & Support' },
      { label: tabLabels[tabParam ?? 'ask'] ?? 'Ask a Question' }
    ]
  }
  if (url.startsWith('/student/profile')) {
    return [
      { label: 'Dashboard', href: '/student/dashboard' },
      { label: 'Profile & Settings' }
    ]
  }
  return [
    { label: 'Dashboard', href: '/student/dashboard' }
  ]
})

const breadcrumbTranslations: Record<string, { km: string; en: string }> = {
  'Dashboard': { km: 'ផ្ទាំងគ្រប់គ្រង', en: 'Dashboard' },
  'My Courses': { km: 'វគ្គសិក្សារបស់ខ្ញុំ', en: 'My Courses' },
  'Continue Learning': { km: 'រៀនបន្ត', en: 'Continue Learning' },
  'Enrolled Courses': { km: 'វគ្គសិក្សាដែលបានចុះឈ្មោះ', en: 'Enrolled Courses' },
  'Completed Courses': { km: 'វគ្គសិក្សាដែលបានបញ្ចប់', en: 'Completed Courses' },
  'Browse Catalog': { km: 'ស្វែងរកវគ្គសិក្សា', en: 'Browse Catalog' },
  'AI Learning': { km: 'ការរៀនជាមួយ AI', en: 'AI Learning' },
  'AI Study Assistant': { km: 'ជំនួយការសិក្សា AI', en: 'AI Study Assistant' },
  'Personalized Learning Path': { km: 'គន្លងសិក្សាផ្ទាល់ខ្លួន', en: 'Personalized Learning Path' },
  'Recommended Roadmap': { km: 'ផែនទីបង្ហាញផ្លូវណែនាំ', en: 'Recommended Roadmap' },
  'Weak Topics Review': { km: 'ពិនិត្យឡើងវិញចំណុចខ្សោយ', en: 'Weak Topics Review' },
  'Progress & Analytics': { km: 'វឌ្ឍនភាព & ការវិភាគ', en: 'Progress & Analytics' },
  'Learning Activity': { km: 'សកម្មភាពនៃការរៀន', en: 'Learning Activity' },
  'Skills Progress': { km: 'ការរីកចម្រើនជំនាញ', en: 'Skills Progress' },
  'Quiz Performance': { km: 'លទ្ធផលកម្រងសំណួរ', en: 'Quiz Performance' },
  'Learning Overview': { km: 'ទិដ្ឋភាពទូទៅនៃការរៀន', en: 'Learning Overview' },
  'Quiz & Assessment': { km: 'កម្រងសំណួរ & ការវាយតម្លៃ', en: 'Quiz & Assessment' },
  'My Quiz Attempts': { km: 'ប្រវត្តិនៃការឆ្លើយសំណួរ', en: 'My Quiz Attempts' },
  'Quiz Results': { km: 'លទ្ធផលកម្រងសំណួរ', en: 'Quiz Results' },
  'My Assessments': { km: 'ការវាយតម្លៃរបស់ខ្ញុំ', en: 'My Assessments' },
  'Available Quizzes': { km: 'កម្រងសំណួរដែលមាន', en: 'Available Quizzes' },
  'Certificates': { km: 'វិញ្ញាបនបត្រ', en: 'Certificates' },
  'My Certificates': { km: 'វិញ្ញាបនបត្ររបស់ខ្ញុំ', en: 'My Certificates' },
  'Available Certificates': { km: 'វិញ្ញាបនបត្រដែលអាចទាញយកបាន', en: 'Available Certificates' },
  'Certificate Verification': { km: 'ផ្ទៀងផ្ទាត់វិញ្ញាបនបត្រ', en: 'Certificate Verification' },
  'Notifications': { km: 'ការជូនដំណឹង', en: 'Notifications' },
  'Announcements': { km: 'សេចក្តីប្រកាសព័ត៌មាន', en: 'Announcements' },
  'System & Teacher Announcements': { km: 'សេចក្តីប្រកាសពីប្រព័ន្ធ & គ្រូ', en: 'System & Teacher Announcements' },
  'AI Study Alerts': { km: 'ការដាស់តឿនពី AI', en: 'AI Study Alerts' },
  'AI Alerts': { km: 'ការដាស់តឿនពី AI', en: 'AI Alerts' },
  'Teacher Feedback': { km: 'មតិយោបល់ពីគ្រូបង្រៀន', en: 'Teacher Feedback' },
  'Payment Alerts': { km: 'ការជូនដំណឹងពីការបង់ប្រាក់', en: 'Payment Alerts' },
  'All Notifications': { km: 'ការជូនដំណឹងទាំងអស់', en: 'All Notifications' },
  'Calendar & Schedule': { km: 'កាលវិភាគ & ប្រតិទិន', en: 'Calendar & Schedule' },
  'Live Class Schedule': { km: 'កាលវិភាគថ្នាក់ផ្ទាល់ (Live)', en: 'Live Class Schedule' },
  'Upcoming Quizzes': { km: 'កាលបរិច្ឆេទប្រឡង Quiz', en: 'Upcoming Quizzes' },
  'Assignments Due': { km: 'ថ្ងៃកំណត់កិច្ចការផ្ទះ', en: 'Assignments Due' },
  'Academic Events': { km: 'ព្រឹត្តិការណ៍សិក្សាធិការ', en: 'Academic Events' },
  'Discussion & Support': { km: 'ពិភាក្សា & ជំនួយ', en: 'Discussion & Support' },
  'Ask a Question': { km: 'សួរសំណួរ', en: 'Ask a Question' },
  'My Questions': { km: 'សំណួររបស់ខ្ញុំ', en: 'My Questions' },
  'Course Discussions': { km: 'ពិភាក្សាតាមវគ្គសិក្សា', en: 'Course Discussions' },
  'Course FAQ': { km: 'សំណួរចម្លើយវគ្គសិក្សា', en: 'Course FAQ' },
  'Support Tickets': { km: 'សំបុត្រជំនួយ', en: 'Support Tickets' },
  'Profile & Settings': { km: 'គណនី & ការកំណត់', en: 'Profile & Settings' },
}

const getBreadcrumbLabel = (label: string): string => {
  if (breadcrumbTranslations[label]) {
    return currentLang.value === 'km' ? breadcrumbTranslations[label].km : breadcrumbTranslations[label].en
  }
  return label
}

const pageTitle = computed(() => {
  if (props.title) return props.title
  const crumbs = dynamicBreadcrumbs.value
  return crumbs.length > 0 ? getBreadcrumbLabel(crumbs[crumbs.length - 1].label) : (currentLang.value === 'km' ? 'ផ្ទាំងសិស្ស' : 'Student Panel')
})

// Quick Actions Dropdown items for Student
const quickActions = [
  { name: 'រៀនមេរៀនបន្ត (Continue Learning)', href: '/student/my-courses/current', iconUrl: '/images/actions/add-course.svg' },
  { name: 'ស្វែងរក Course ថ្មី (Browse Catalog)', href: '/student/browse', iconUrl: '/images/nav/sub/overview.svg' },
  { name: 'ធ្វើ Quiz / Practice Drill', href: '/student/quizzes/practice', iconUrl: '/images/nav/quiz.svg' },
  { name: 'សួរសំណួរ AI Assistant 24/7', href: '/student/ai-tutor/chat', iconUrl: '/images/nav/ai.svg' },
  { name: 'អនុវត្ត Practice Lab (5 Majors)', href: '/student/practice-lab', iconUrl: '/images/nav/sub/import-export.svg' },
  { name: 'ទាញយក Certificate', href: '/student/certificates/my-certificates', iconUrl: '/images/nav/certificate.svg' },
]

interface NotificationItem {
  id: number
  key?: string
  title_km: string
  title_en: string
  desc_km: string
  desc_en: string
  time_km: string
  time_en: string
  type: 'quiz' | 'ai' | 'lesson' | 'announcement' | 'discussion'
  defaultRead?: boolean
  read: boolean
  link: string
  created_at?: string
}

const NOTIF_STORAGE_KEY = computed(() => `elms_student_read_notif_ids_v2_${user.value?.id || 'guest'}`)

// Base notifications from Inertia DB shared props
const dbNotifications = computed<NotificationItem[]>(() => {
  return (page.props.student_notifications as any)?.items || []
})

const notifications = ref<NotificationItem[]>([])

const syncNotificationsWithStorage = () => {
  const source = dbNotifications.value
  let readIds: number[] = []
  if (typeof window !== 'undefined') {
    try {
      const raw = localStorage.getItem(NOTIF_STORAGE_KEY.value)
      if (raw) readIds = JSON.parse(raw)
    } catch {}
  }
  notifications.value = source.map(n => ({
    ...n,
    read: n.read || readIds.includes(n.id)
  }))
}

watch(dbNotifications, () => {
  syncNotificationsWithStorage()
}, { immediate: true })

const loadPersistedNotifications = () => {
  syncNotificationsWithStorage()
}

const savePersistedReadIds = () => {
  if (typeof window === 'undefined') return
  try {
    const readIds = notifications.value.filter(n => n.read).map(n => n.id)
    localStorage.setItem(NOTIF_STORAGE_KEY.value, JSON.stringify(readIds))
  } catch {}
}

const notifTab = ref<'all' | 'unread'>('all')

const unreadNotificationsCount = computed(() => {
  return notifications.value.filter(n => !n.read).length
})

const filteredNotifications = computed(() => {
  if (notifTab.value === 'unread') {
    return notifications.value.filter(n => !n.read)
  }
  return notifications.value
})

const handleNotificationToggle = () => {
  playNotificationSound()
  toggleDropdown('notification')
}

const markAllAsRead = async () => {
  playClickSound()
  const allIds = notifications.value.map(n => n.id)
  const allKeys = notifications.value.map(n => n.key).filter(Boolean)
  notifications.value.forEach(n => { n.read = true })
  savePersistedReadIds()
  try {
    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
    await fetch('/student/api/notifications/read-all', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({ ids: allIds, keys: allKeys })
    })
  } catch {}
}

const markNotificationRead = async (id: number) => {
  const item = notifications.value.find(n => n.id === id)
  if (item && !item.read) {
    item.read = true
    savePersistedReadIds()
    try {
      const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
      await fetch('/student/api/notifications/read', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token,
          'Accept': 'application/json'
        },
        body: JSON.stringify({ id, key: item.key })
      })
    } catch {}
  }
}

const handleNotificationItemClick = (notif: NotificationItem) => {
  playClickSound()
  markNotificationRead(notif.id)
  isNotificationOpen.value = false
  if (notif.link) {
    router.visit(notif.link)
  }
}

const getNotifTitle = (n: NotificationItem) => currentLang.value === 'km' ? n.title_km : n.title_en
const getNotifDesc = (n: NotificationItem) => currentLang.value === 'km' ? n.desc_km : n.desc_en
const getNotifTime = (n: NotificationItem) => currentLang.value === 'km' ? n.time_km : n.time_en

const handleDocumentClick = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.nav-dropdown-scope')) {
    closeAllDropdowns()
  }
}

// Global Command Search Links for Student (Covering 12 modules)
const searchableLinks = computed(() => {
  const isKm = currentLang.value === 'km'
  return [
    {
      name: isKm ? 'ផ្ទាំងគ្រប់គ្រង (Dashboard)' : 'Dashboard (Overview)',
      nameEn: 'Dashboard (Overview)',
      nameKm: 'ផ្ទាំងគ្រប់គ្រង (Dashboard)',
      category: isKm ? 'ផ្ទាំងគ្រប់គ្រង' : 'Dashboard',
      categoryEn: 'Dashboard',
      categoryKm: 'ផ្ទាំងគ្រប់គ្រង',
      href: '/student/dashboard',
      iconUrl: '/images/nav/dashboard.svg'
    },
    {
      name: isKm ? 'វគ្គសិក្សារបស់ខ្ញុំ (បានចុះឈ្មោះ & កំពុងរៀន)' : 'My Courses (Enrolled & Current)',
      nameEn: 'My Courses (Enrolled & Current)',
      nameKm: 'វគ្គសិក្សារបស់ខ្ញុំ (បានចុះឈ្មោះ & កំពុងរៀន)',
      category: isKm ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My Courses',
      categoryEn: 'My Courses',
      categoryKm: 'វគ្គសិក្សារបស់ខ្ញុំ',
      href: '/student/my-courses/enrolled',
      iconUrl: '/images/nav/courses.svg'
    },
    {
      name: isKm ? 'ស្វែងរក និងជ្រើសរើសវគ្គសិក្សា' : 'Browse & Filter Courses',
      nameEn: 'Browse & Filter Courses',
      nameKm: 'ស្វែងរក និងជ្រើសរើសវគ្គសិក្សា',
      category: isKm ? 'វគ្គសិក្សា' : 'Browse Courses',
      categoryEn: 'Browse Courses',
      categoryKm: 'វគ្គសិក្សា',
      href: '/student/browse',
      iconUrl: '/images/nav/sub/all-courses.svg'
    },
    {
      name: isKm ? 'មាតិកាសិក្សា (វីដេអូ, PDF, ស្លាយ, កំណត់ត្រា)' : 'Learning Content (Videos, PDFs, Slides, Notes)',
      nameEn: 'Learning Content (Videos, PDFs, Slides, Notes)',
      nameKm: 'មាតិកាសិក្សា (វីដេអូ, PDF, ស្លាយ, កំណត់ត្រា)',
      category: isKm ? 'មាតិកា' : 'Content',
      categoryEn: 'Content',
      categoryKm: 'មាតិកា',
      href: '/student/content',
      iconUrl: '/images/nav/content.svg'
    },
    {
      name: isKm ? 'កម្រងសំណួរ & ការវាយតម្លៃ (Pre, Practice, Post, កិច្ចការ)' : 'Quiz & Assessment (Pre, Practice, Post, Assignments)',
      nameEn: 'Quiz & Assessment (Pre, Practice, Post, Assignments)',
      nameKm: 'កម្រងសំណួរ & ការវាយតម្លៃ (Pre, Practice, Post, កិច្ចការ)',
      category: isKm ? 'ការវាយតម្លៃ' : 'Assessment',
      categoryEn: 'Assessment',
      categoryKm: 'ការវាយតម្លៃ',
      href: '/student/quizzes',
      iconUrl: '/images/nav/quiz.svg'
    },
    {
      name: isKm ? 'គន្លងសិក្សា AI (Personalized Path)' : 'AI Learning Path (Personalized Path)',
      nameEn: 'AI Learning Path (Personalized Path)',
      nameKm: 'គន្លងសិក្សា AI (Personalized Path)',
      category: isKm ? 'គន្លង AI' : 'AI Path',
      categoryEn: 'AI Path',
      categoryKm: 'គន្លង AI',
      href: '/student/ai-path',
      iconUrl: '/images/nav/ai.svg'
    },
    {
      name: isKm ? 'ជំនួយការ AI / គ្រូបង្រៀនផ្ទាល់ខ្លួន (24/7 Chat & Feedback)' : 'AI Assistant / Tutor (English, 24/7 Chat, Feedback)',
      nameEn: 'AI Assistant / Tutor (English, 24/7 Chat, Feedback)',
      nameKm: 'ជំនួយការ AI / គ្រូបង្រៀនផ្ទាល់ខ្លួន (24/7 Chat & Feedback)',
      category: isKm ? 'ជំនួយការ AI' : 'AI Assistant',
      categoryEn: 'AI Assistant',
      categoryKm: 'ជំនួយការ AI',
      href: '/student/ai-tutor',
      iconUrl: '/images/nav/ai.svg'
    },
    {
      name: isKm ? 'បន្ទប់អនុវត្តជាក់ស្តែង (IT, ទេសចរណ៍, អង់គ្លេស, កសិកម្ម, ការងារសង្គម)' : 'Practice Lab (IT, Tourism, English, Agronomy, Social Work)',
      nameEn: 'Practice Lab (IT, Tourism, English, Agronomy, Social Work)',
      nameKm: 'បន្ទប់អនុវត្តជាក់ស្តែង (IT, ទេសចរណ៍, អង់គ្លេស, កសិកម្ម, ការងារសង្គម)',
      category: isKm ? 'បន្ទប់អនុវត្ត' : 'Practice Lab',
      categoryEn: 'Practice Lab',
      categoryKm: 'បន្ទប់អនុវត្ត',
      href: '/student/practice-lab',
      iconUrl: '/images/nav/sub/import-export.svg'
    },
    {
      name: isKm ? 'តាមដានវឌ្ឍនភាពសិក្សា & មេដាយកិត្តិយស' : 'Progress Tracking & Badges',
      nameEn: 'Progress Tracking & Badges',
      nameKm: 'តាមដានវឌ្ឍនភាពសិក្សា & មេដាយកិត្តិយស',
      category: isKm ? 'វឌ្ឍនភាព' : 'Progress',
      categoryEn: 'Progress',
      categoryKm: 'វឌ្ឍនភាព',
      href: '/student/progress/overview',
      iconUrl: '/images/nav/progress.svg'
    },
    {
      name: isKm ? 'វិញ្ញាបនបត្រ (មើល, ទាញយក, ផ្ទៀងផ្ទាត់ QR)' : 'Certificates (View, Download, QR Verify)',
      nameEn: 'Certificates (View, Download, QR Verify)',
      nameKm: 'វិញ្ញាបនបត្រ (មើល, ទាញយក, ផ្ទៀងផ្ទាត់ QR)',
      category: isKm ? 'វិញ្ញាបនបត្រ' : 'Certificates',
      categoryEn: 'Certificates',
      categoryKm: 'វិញ្ញាបនបត្រ',
      href: '/student/certificates/my-certificates',
      iconUrl: '/images/nav/certificate.svg'
    },
    {
      name: isKm ? 'ការជូនដំណឹង & សេចក្តីប្រកាស' : 'Notifications & Alerts',
      nameEn: 'Notifications & Alerts',
      nameKm: 'ការជូនដំណឹង & សេចក្តីប្រកាស',
      category: isKm ? 'ការជូនដំណឹង' : 'Notifications',
      categoryEn: 'Notifications',
      categoryKm: 'ការជូនដំណឹង',
      href: '/student/notifications',
      iconUrl: '/images/nav/notification.svg'
    },
    {
      name: isKm ? 'កាលវិភាគ & ប្រតិទិន (កាលបរិច្ឆេទ Quiz, ថ្ងៃកំណត់)' : 'Calendar & Schedule (Quiz dates, Deadlines)',
      nameEn: 'Calendar & Schedule (Quiz dates, Deadlines)',
      nameKm: 'កាលវិភាគ & ប្រតិទិន (កាលបរិច្ឆេទ Quiz, ថ្ងៃកំណត់)',
      category: isKm ? 'ប្រតិទិន' : 'Calendar',
      categoryEn: 'Calendar',
      categoryKm: 'ប្រតិទិន',
      href: '/student/calendar',
      iconUrl: '/images/nav/calendar.svg'
    },
    {
      name: isKm ? 'ការកំណត់គណនី & ព័ត៌មានសិក្សា' : 'Profile Settings & Academic Info',
      nameEn: 'Profile Settings & Academic Info',
      nameKm: 'ការកំណត់គណនី & ព័ត៌មានសិក្សា',
      category: isKm ? 'គណនី' : 'Profile',
      categoryEn: 'Profile',
      categoryKm: 'គណនី',
      href: '/student/profile?tab=personal',
      iconUrl: '/images/nav/sub/students.svg'
    },
  ]
})

// Course search in the Browse page (BrowseController reads ?q=).
const courseSearchHref = computed(() => {
  const q = searchQuery.value.trim().slice(0, 100)
  return q ? `/student/browse?q=${encodeURIComponent(q)}` : ''
})

const filteredSearchLinks = computed(() => {
  if (!searchQuery.value.trim()) return searchableLinks.value
  const q = searchQuery.value.toLowerCase()
  return searchableLinks.value.filter(l =>
    l.name.toLowerCase().includes(q) ||
    l.nameEn.toLowerCase().includes(q) ||
    l.nameKm.toLowerCase().includes(q) ||
    l.category.toLowerCase().includes(q) ||
    l.categoryEn.toLowerCase().includes(q) ||
    l.categoryKm.toLowerCase().includes(q)
  )
})

interface NavSubItem {
  name: string
  khName: string
  href: string
  iconUrl?: string
  icon?: string
  badge?: string
}

interface NavItem {
  key: string
  name: string
  khName: string
  href?: string
  iconUrl?: string
  icon?: string
  badge?: { text: string; colorClass: string }
  children?: NavSubItem[]
  isAction?: boolean
  onClick?: () => void
}

const expandedModules = ref<Record<string, boolean>>({
  myLearning: false,
  assessment: false,
  aiLearning: false,
  calendar: false,
  communication: false,
})

const isLogoutModalOpen = ref(false)
const isLoggingOut = ref(false)

const triggerLogout = () => {
  isProfileOpen.value = false
  isLogoutModalOpen.value = true
}

const confirmLogout = () => {
  isLoggingOut.value = true
  router.post('/logout', {}, {
    replace: true,
    preserveState: false,
    preserveScroll: false,
    onSuccess: () => {
      isLogoutModalOpen.value = false
      window.location.href = '/'
    },
    onError: () => {
      isLogoutModalOpen.value = false
      window.location.href = '/'
    },
    onFinish: () => {
      isLoggingOut.value = false
    }
  })
}

const logout = () => {
  triggerLogout()
}

// SPI LMS Student Navigation - Official 10 Approved Sections (01-09 in nav, 10 in footer)
const studentNav: NavItem[] = [
  {
    key: 'dashboard',
    name: 'Dashboard',
    khName: 'ផ្ទាំងគ្រប់គ្រង',
    href: '/student/dashboard',
  },
  {
    key: 'myLearning',
    name: 'My Learning',
    khName: 'ការសិក្សារបស់ខ្ញុំ',
    children: [
      { name: 'Browse Courses', khName: 'ស្វែងរកវគ្គសិក្សា', href: '/student/browse' },
      { name: 'Current Courses', khName: 'វគ្គសិក្សាបច្ចុប្បន្ន', href: '/student/my-courses/enrolled' },
      { name: 'Course Learning Room', khName: 'បន្ទប់រៀនវគ្គសិក្សា', href: '/student/my-courses/current' },
      { name: 'Learning Progress', khName: 'វឌ្ឍនភាពការសិក្សា', href: '/student/progress/learning-time' },
      { name: 'Learning Materials', khName: 'ឯកសារមេរៀន', href: '/student/content' },
    ]
  },
  {
    key: 'assessment',
    name: 'Assessment',
    khName: 'ការវាយតម្លៃ',
    children: [
      { name: 'Quizzes', khName: 'កម្រងសំណួរ', href: '/student/quizzes/practice' },
      { name: 'Assignments', khName: 'កិច្ចការ', href: '/student/quizzes/assignments' },
      { name: 'My Results', khName: 'លទ្ធផលរបស់ខ្ញុំ', href: '/student/quizzes/scores' },
    ]
  },
  {
    key: 'aiLearning',
    name: 'AI Learning',
    khName: 'ការរៀនជាមួយ AI',
    badge: { text: 'AI', colorClass: 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300 border-purple-200 dark:border-purple-700/50' },
    children: [
      { name: 'AI Learning Recommendations', khName: 'ការណែនាំពី AI', href: '/student/ai-path/recommended' },
    ]
  },
  {
    key: 'calendar',
    name: 'Calendar & Schedule',
    khName: 'កាលវិភាគ & ប្រតិទិន',
    children: [
      { name: 'Class Schedule', khName: 'កាលវិភាគរៀនផ្ទាល់', href: '/student/calendar/live-class' },
      { name: 'Assignment Deadlines', khName: 'ថ្ងៃផុតកំណត់កិច្ចការ', href: '/student/calendar/assignment-due' },
      { name: 'Upcoming Activities', khName: 'សកម្មភាពខាងមុខ', href: '/student/calendar/upcoming-quiz' },
    ]
  },
  {
    key: 'notifications',
    name: 'Notifications',
    khName: 'ការជូនដំណឹង',
    href: '/student/notifications',
  },
  {
    key: 'communication',
    name: 'Communication',
    khName: 'ទំនាក់ទំនង',
    children: [
      { name: 'Announcements', khName: 'សេចក្តីប្រកាស', href: '/student/notifications/announcements' },
      { name: 'Messages', khName: 'សារ', href: '/student/discussions' },
    ]
  },
  {
    key: 'profile',
    name: 'My Profile',
    khName: 'ព័ត៌មានផ្ទាល់ខ្លួន',
    href: '/student/profile',
  },
  {
    key: 'settings',
    name: 'Settings',
    khName: 'ការកំណត់',
    href: '/student/profile?tab=security',
  }
]

const continueLearningUrl = computed<string>(() => {
  const url = (page.props as any)?.continue_learning_url
  return typeof url === 'string' && url.startsWith('/student/') ? url : '/student/my-courses/current'
})

const sidebarNavItems = computed<NavItem[]>(() => {
  return studentNav.map(item => {
    if (item.key === 'myLearning' && item.children) {
      return {
        ...item,
        children: item.children.map(sub =>
          sub.href === '/student/my-courses/current'
            ? { ...sub, href: continueLearningUrl.value }
            : sub
        )
      }
    }
    if (item.key === 'notifications') {
      const count = unreadNotificationsCount.value
      return {
        ...item,
        badge: count > 0 ? {
          text: count > 99 ? '99+' : String(count),
          colorClass: 'bg-rose-500 text-white border-rose-600 shadow-xs'
        } : undefined
      }
    }
    return item
  })
})

const pendingNavPath = ref<string | null>(null)
const isNavLoading = ref(false)
// Visits the student is waiting for (not prefetches, not async background reloads).
let activeUserVisits = 0
// Set once the student starts a navigation; stops the background warm-up so it never competes.
let userNavStarted = false
const isBackgroundVisit = (visit: any): boolean =>
  !!visit && (visit.prefetch === true || visit.async === true || visit.showProgress === false)
let navBarDelayTimer: ReturnType<typeof setTimeout> | null = null
let navSafetyTimer: ReturnType<typeof setTimeout> | null = null
const clearNavTimers = () => {
  if (navBarDelayTimer) clearTimeout(navBarDelayTimer)
  if (navSafetyTimer) clearTimeout(navSafetyTimer)
  navBarDelayTimer = null
  navSafetyTimer = null
}
// The bar appears after 100 ms (no flash on instant, prefetched pages) and never stays more than 20 s.
const beginUserVisit = () => {
  userNavStarted = true
  clearNavTimers()
  navBarDelayTimer = setTimeout(() => { isNavLoading.value = true }, 100)
  navSafetyTimer = setTimeout(() => endUserVisit(), 20000)
}
const endUserVisit = () => {
  clearNavTimers()
  activeUserVisits = 0
  pendingNavPath.value = null
  isNavLoading.value = false
}
let removeNavBeforeListener: (() => void) | null = null
let removeNavNavigateListener: (() => void) | null = null
let removeNavStartListener: (() => void) | null = null
let removeNavFinishListener: (() => void) | null = null

const isDirectActive = (href?: string) => {
  if (!href) return false
  const currentUrl = pendingNavPath.value || page.url
  const currentPath = currentUrl.split(/[?#]/)[0]
  if (href === '/student/dashboard') {
    return currentPath === '/student/dashboard' || currentPath === '/student'
  }
  if (href === '/student/notifications') {
    return currentPath === '/student/notifications' || (currentPath.startsWith('/student/notifications') && currentPath !== '/student/notifications/announcements')
  }
  if (href === '/student/profile') {
    return currentPath === '/student/profile' && !currentUrl.includes('tab=security')
  }
  if (href === '/student/profile?tab=security') {
    return currentPath === '/student/profile' && currentUrl.includes('tab=security')
  }
  return currentPath === href.split(/[?#]/)[0]
}

const isSubActive = (subHref: string) => {
  const currentUrl = pendingNavPath.value || page.url
  const currentPath = currentUrl.split(/[?#]/)[0]
  const subPath = subHref.split(/[?#]/)[0]

  // Browse Courses: active on /student/browse
  if (subHref === '/student/browse') {
    return currentPath.startsWith('/student/browse') || currentPath === '/student/my-courses/browse'
  }

  // Current Courses: active on /student/my-courses/enrolled, /student/my-courses, /student/courses
  if (subHref === '/student/my-courses/enrolled') {
    return currentPath === '/student/my-courses/enrolled' ||
           currentPath === '/student/my-courses' ||
           currentPath === '/student/courses'
  }

  // Course Learning Room: active on /student/my-courses/current, /continue, /lessons/, /learn/
  if (subHref === '/student/my-courses/current' || subHref === continueLearningUrl.value || subHref.includes('/lessons/')) {
    return currentPath === '/student/my-courses/current' ||
           currentPath.includes('/continue') ||
           currentPath.includes('/lessons/') ||
           currentUrl.includes('/lessons/') ||
           currentPath.includes('/learn/') ||
           currentPath.includes('/learn') && /\/my-courses\/\d+\/learn/.test(currentPath)
  }

  // Learning Progress
  if (subHref === '/student/progress/learning-time') {
    return currentPath.startsWith('/student/progress')
  }

  // Learning Materials
  if (subHref === '/student/content') {
    return currentPath === '/student/content' ||
           currentPath.startsWith('/student/content/') ||
           currentPath.startsWith('/student/learning-content')
  }

  // Quizzes
  if (subHref === '/student/quizzes/practice') {
    return currentPath === '/student/quizzes/practice' ||
           currentPath === '/student/quizzes' ||
           currentPath.startsWith('/student/quizzes/history') ||
           currentPath.startsWith('/student/quizzes/pre-test') ||
           currentPath.startsWith('/student/quizzes/post-test') ||
           currentPath.startsWith('/student/quiz/')
  }

  // Assignments
  if (subHref === '/student/quizzes/assignments') {
    return currentPath.startsWith('/student/quizzes/assignments') ||
           currentPath.startsWith('/student/assignments') ||
           currentPath.startsWith('/student/simulations') ||
           currentPath.startsWith('/student/practice-lab')
  }

  // My Results
  if (subHref === '/student/quizzes/scores') {
    return currentPath.startsWith('/student/quizzes/scores') ||
           currentPath.startsWith('/student/certificates')
  }

  // AI Learning Recommendations
  if (subHref === '/student/ai-path/recommended') {
    return currentPath.startsWith('/student/ai-path') ||
           currentPath.startsWith('/student/ai-tutor') ||
           currentPath.startsWith('/student/ai')
  }

  // Class Schedule
  if (subHref === '/student/calendar/live-class') {
    return currentPath === '/student/calendar/live-class'
  }

  // Assignment Deadlines
  if (subHref === '/student/calendar/assignment-due') {
    return currentPath === '/student/calendar/assignment-due'
  }

  // Upcoming Activities
  if (subHref === '/student/calendar/upcoming-quiz') {
    return currentPath === '/student/calendar/upcoming-quiz' ||
           currentPath.startsWith('/student/calendar/academic-events') ||
           currentPath === '/student/calendar'
  }

  // Announcements
  if (subHref === '/student/notifications/announcements') {
    return currentPath === '/student/notifications/announcements'
  }

  // Messages
  if (subHref === '/student/discussions') {
    return currentPath.startsWith('/student/discussions')
  }

  const [, subQuery] = subHref.split('?')
  if (subQuery) {
    if (currentPath !== subPath) return false
    return currentUrl.includes(subQuery)
  }

  if (currentPath === subPath) {
    return true
  }

  if (currentPath.startsWith(subPath + '/')) {
    return true
  }

  return false
}

const isChildActive = (children?: NavSubItem[]) => {
  if (!children) return false
  return children.some(child => isSubActive(child.href))
}

const isModuleActive = (item: NavItem) => {
  if (item.children && item.children.length > 0) {
    return isChildActive(item.children)
  }
  return isDirectActive(item.href)
}

const PREFETCH_TTL_MS = 180_000 // 3 minutes (aligned with 3m Inertia cache)
const getPrefetchRegistry = (): Map<string, number> => {
  if (typeof window === 'undefined') return new Map<string, number>()
  const w = window as unknown as { __elmsPrefetchedUrls?: Map<string, number> }
  if (!w.__elmsPrefetchedUrls) {
    w.__elmsPrefetchedUrls = new Map<string, number>()
  }
  return w.__elmsPrefetchedUrls
}

const prefetchRoute = (href: string) => {
  if (!href || href === '/student/my-courses/current') return
  const currentPath = page.url.split(/[?#]/)[0]
  if (href === currentPath) return
  const registry = getPrefetchRegistry()
  const lastFetched = registry.get(href)
  if (lastFetched && Date.now() - lastFetched < PREFETCH_TTL_MS) return
  registry.set(href, Date.now())
  try {
    router.prefetch(href, {}, { cacheFor: '3m' })
  } catch (e) {}
}

// Prefetch and resolve when the response is in (or after 8 s at most), for the sequential warm-up.
const prefetchRouteAndWait = (href?: string | null): Promise<void> => new Promise((resolve) => {
  if (!href || href === '/student/my-courses/current') return resolve()
  const currentPath = page.url.split(/[?#]/)[0]
  if (href === currentPath) return resolve()
  const registry = getPrefetchRegistry()
  const lastFetched = registry.get(href)
  if (lastFetched && Date.now() - lastFetched < PREFETCH_TTL_MS) return resolve()
  registry.set(href, Date.now())
  let done = false
  const finish = () => { if (!done) { done = true; clearTimeout(timer); resolve() } }
  const timer = setTimeout(finish, 8000)
  try {
    router.prefetch(href, { onFinish: finish, onPrefetched: finish } as any, { cacheFor: '3m' })
  } catch (e) {
    finish()
  }
})

// One background prefetch at a time for the whole layout (warm-up and sidebar sections), so the
// server (only a few PHP workers) always has room for the page the student clicks. The queue stops
// as soon as the student navigates or the tab is hidden.
const prefetchQueue: string[] = []
let prefetchQueueRunning = false
const queuePrefetch = (hrefs: Array<string | null | undefined>, front = false) => {
  const list = hrefs.filter((h): h is string => !!h && !prefetchQueue.includes(h))
  if (front) prefetchQueue.unshift(...list)
  else prefetchQueue.push(...list)
  if (prefetchQueueRunning) return
  prefetchQueueRunning = true
  ;(async () => {
    while (prefetchQueue.length && !userNavStarted && !document.hidden) {
      await prefetchRouteAndWait(prefetchQueue.shift())
    }
    prefetchQueue.length = 0
    prefetchQueueRunning = false
  })()
}

const prefetchModuleChildren = (key: string) => {
  const mod = sidebarNavItems.value.find(m => m.key === key)
  if (!mod?.children?.length) return
  // The student opened this section, so its pages go to the front of the queue.
  queuePrefetch(mod.children.map(sub => sub.href), true)
}

const warmupPrimaryStudentRoutes = () => {
  // Proactively warm the topbar quick-access pills & core Student routes once per TTL so clicking is instant (0ms)
  const priorityRoutes = [
    '/student/calendar',
    '/student/my-courses/enrolled',
    '/student/progress/learning-time',
    '/student/dashboard',
    continueLearningUrl.value,
    '/student/browse',
    '/student/content',
  ]
  // Skip on data-saver / 2G connections, where extra background loads cost more than they save.
  const conn = (navigator as any).connection
  if (conn?.saveData || /(^|-)2g$/.test(conn?.effectiveType || '')) return

  // Goes through the shared one-at-a-time queue (see queuePrefetch).
  const run = () => queuePrefetch(priorityRoutes)
  // Start promptly once the current page is loaded and idle so topbar pills open instantaneously.
  const idle = (window as any).requestIdleCallback as undefined | ((cb: () => void, o?: { timeout: number }) => number)
  const start = () => (idle ? idle(run, { timeout: 1200 }) : setTimeout(run, 400))
  if (document.readyState === 'complete') start()
  else window.addEventListener('load', start, { once: true })
}

const toggleModule = (key: string) => {
  const isCurrentOpen = !!expandedModules.value[key]
  // Only one submenu expanded at a time: reset all
  Object.keys(expandedModules.value).forEach(k => {
    expandedModules.value[k] = false
  })
  expandedModules.value[key] = !isCurrentOpen
  if (!isCurrentOpen) {
    prefetchModuleChildren(key)
  }
}

watch(
  () => page.url,
  () => {
    const currentUrl = page.url
    const currentPath = currentUrl.split(/[?#]/)[0]

    let activeKey: string | null = null
    if (
      currentPath.startsWith('/student/my-courses') ||
      currentPath.startsWith('/student/courses') ||
      currentPath.includes('/lessons/') ||
      currentPath.startsWith('/student/content') ||
      currentPath.startsWith('/student/learning-content') ||
      currentPath.startsWith('/student/progress') ||
      currentPath.startsWith('/student/browse')
    ) {
      activeKey = 'myLearning'
    } else if (
      currentPath.startsWith('/student/quizzes') ||
      currentPath.startsWith('/student/quiz') ||
      currentPath.startsWith('/student/assignments') ||
      currentPath.startsWith('/student/simulations') ||
      currentPath.startsWith('/student/practice-lab') ||
      currentPath.startsWith('/student/certificates')
    ) {
      activeKey = 'assessment'
    } else if (
      currentPath.startsWith('/student/ai-path') ||
      currentPath.startsWith('/student/ai-tutor') ||
      currentPath.startsWith('/student/ai')
    ) {
      activeKey = 'aiLearning'
    } else if (
      currentPath.startsWith('/student/calendar')
    ) {
      activeKey = 'calendar'
    } else if (
      currentPath.startsWith('/student/discussions') ||
      currentPath === '/student/notifications/announcements'
    ) {
      activeKey = 'communication'
    } else {
      const activeModule = studentNav.find(item => item.children && isChildActive(item.children))
      activeKey = activeModule?.key || null
    }

    Object.keys(expandedModules.value).forEach(k => {
      expandedModules.value[k] = (activeKey === k)
    })
    if (activeKey) {
      prefetchModuleChildren(activeKey)
    }
  },
  { immediate: true }
)

onMounted(() => {
  initTheme()
  if (typeof userPrefs.value.sidebar_collapsed === 'boolean') {
    isSidebarCollapsed.value = userPrefs.value.sidebar_collapsed
  } else if (typeof window !== 'undefined') {
    const local = localStorage.getItem('elms_student_sidebar_collapsed')
    if (local !== null) {
      isSidebarCollapsed.value = local === 'true'
    }
  }

  const storedLocalTheme = typeof window !== 'undefined' ? localStorage.getItem('theme') : null
  if (!storedLocalTheme && userPrefs.value.theme && (userPrefs.value.theme === 'dark' || userPrefs.value.theme === 'light')) {
    if ((userPrefs.value.theme === 'dark') !== isDark.value) {
      setTheme(userPrefs.value.theme)
    }
  }

  if (userPrefs.value.locale && (userPrefs.value.locale === 'km' || userPrefs.value.locale === 'en')) {
    if (userPrefs.value.locale !== currentLang.value) {
      i18n.setLanguage(userPrefs.value.locale)
    }
  }

  loadPersistedNotifications()
  warmupPrimaryStudentRoutes()
  window.addEventListener('keydown', handleKeydown)
  window.addEventListener('online', updateOnlineStatus)
  window.addEventListener('offline', updateOnlineStatus)
  window.addEventListener('click', handleDocumentClick)
  lgMedia = window.matchMedia('(min-width: 1024px)')
  isLgScreen.value = lgMedia.matches
  lgMedia.addEventListener('change', onLgMediaChange)

  // Inertia fires start/finish for every request, prefetches and background reloads included.
  // Only visits the student started drive the top bar and the pending-link spinner; otherwise a
  // prefetch finishing early would hide the bar while the clicked page is still loading, and
  // background work would show a loading bar when the student did nothing.
  // A click served from a prefetch sends no request (no start/finish), so the bar starts on
  // 'before' and ends when the new page is shown ('navigate') or the request finishes.
  removeNavBeforeListener = router.on('before', (event) => {
    if (isBackgroundVisit(event.detail.visit)) return
    beginUserVisit()
  })
  removeNavStartListener = router.on('start', (event) => {
    if (isBackgroundVisit(event.detail.visit)) return
    activeUserVisits++
  })
  removeNavFinishListener = router.on('finish', (event) => {
    if (isBackgroundVisit(event.detail.visit)) return
    activeUserVisits = Math.max(0, activeUserVisits - 1)
    if (activeUserVisits === 0) endUserVisit()
  })
  removeNavNavigateListener = router.on('navigate', () => {
    if (activeUserVisits === 0) endUserVisit()
  })
})

onUnmounted(() => {
  if (removeNavStartListener) removeNavStartListener()
  if (removeNavFinishListener) removeNavFinishListener()
  if (removeNavBeforeListener) removeNavBeforeListener()
  if (removeNavNavigateListener) removeNavNavigateListener()
  clearNavTimers()
  window.removeEventListener('keydown', handleKeydown)
  window.removeEventListener('online', updateOnlineStatus)
  window.removeEventListener('offline', updateOnlineStatus)
  window.removeEventListener('click', handleDocumentClick)
  lgMedia?.removeEventListener('change', onLgMediaChange)
})

const onIconError = (e: Event) => {
  const target = e.target as HTMLImageElement
  if (target) {
    target.style.display = 'none'
    const parent = target.parentElement
    if (parent) {
      const fallbackSvg = parent.querySelector('svg')
      if (fallbackSvg) {
        fallbackSvg.classList.remove('hidden')
        fallbackSvg.style.display = 'block'
      }
    }
  }
}
</script>

<template>
  <Head :title="pageTitle" />
  <GlobalToast />
  <GlobalLoadingOverlay />
  <!-- Ultra-fast subtle top navigation progress bar -->
  <div
    v-if="isNavLoading"
    class="fixed top-0 left-0 right-0 h-0.5 z-[100] overflow-hidden bg-purple-100/60 dark:bg-purple-950/40 pointer-events-none"
  >
    <div class="h-full w-1/2 bg-gradient-to-r from-[#7045F5] via-indigo-500 to-sky-400 animate-[navShimmer_0.9s_ease-in-out_infinite]"></div>
  </div>
  <div class="min-h-screen bg-[#f3f5f9] dark:bg-[#0b1120] text-[#1f1f1f] dark:text-[#e6ecf8] selection:bg-[#0b57d0]/20 transition-colors duration-200 notranslate" translate="no">
    <!-- Desktop Sidebar (Fixed Positioning exactly like Admin & Teacher layouts) -->
    <aside
      style="view-transition-name: student-sidebar;"
      :class="[isSidebarCollapsed ? 'w-[72px] overflow-visible' : 'w-72', 'fixed inset-y-0 left-0 z-50 hidden flex-col dark bg-[#0f1b3d] border-r border-white/[0.06] lg:flex transition-all duration-250 ease-in-out shadow-xs dark:shadow-none']"
    >
      
      <!-- Sidebar Header & Logo -->
      <div
        :class="[
          isSidebarCollapsed ? 'justify-center px-2' : 'justify-between px-4',
          'relative flex h-16 shrink-0 items-center border-b border-[#dfe3e7] dark:border-white/[0.08] transition-all duration-300'
        ]"
      >
        <!-- Logo & Title Container -->
        <button
          v-if="isSidebarCollapsed"
          @click="toggleSidebarCollapse"
          type="button"
          :title="currentLang === 'km' ? 'ពង្រីកម៉ឺនុយ' : 'Expand Sidebar'"
          class="flex items-center justify-center p-1 rounded-xl hover:bg-[#f0f4f9] dark:hover:bg-white/[0.07] transition-all cursor-pointer focus:outline-none"
        >
          <img
            :src="logoUrl"
            alt="E-LMS Logo"
            class="w-9 h-9 min-w-[36px] min-h-[36px] max-w-[36px] max-h-[36px] aspect-square rounded-full object-cover shrink-0 hover:scale-105 transition-transform"
          />
        </button>

        <Link
          v-else
          href="/student/dashboard"
          class="flex items-center gap-3 min-w-0 shrink-0 transition-all focus:outline-none"
        >
          <img
            :src="logoUrl"
            alt="E-LMS Logo"
            class="w-9 h-9 min-w-[36px] min-h-[36px] max-w-[36px] max-h-[36px] aspect-square rounded-full object-cover shrink-0"
          />
          <div class="transition-opacity duration-200 min-w-0">
            <h1 class="text-sm font-extrabold text-white tracking-tight whitespace-nowrap">
              {{ currentLang === 'km' ? 'E-LMS និស្សិត' : 'E-LMS Student' }}
            </h1>
            <p class="text-[10px] text-[#747775] dark:text-slate-300 font-medium tracking-wide uppercase whitespace-nowrap">{{ currentLang === 'km' ? 'ផ្ទាំងសិស្ស' : 'Student Panel' }}</p>
          </div>
        </Link>
      </div>

      <!-- Navigation Tree (12 Core Modules) -->
      <nav
        :class="[
          isSidebarCollapsed ? 'px-0 overflow-visible' : 'px-3 custom-scrollbar overflow-y-auto',
          'flex flex-1 flex-col py-4 space-y-1'
        ]"
      >
        <ul role="list" class="space-y-1 w-full">
          <li
            v-for="item in sidebarNavItems"
            :key="item.key"
            :class="isSidebarCollapsed ? 'relative group/flyout flex justify-center w-full my-0.5' : 'relative my-0.5'"
          >
            <!-- Action Item (e.g. Log Out) -->
            <button
              v-if="item.isAction"
              @click="item.onClick ? item.onClick() : logout()"
              type="button"
              :class="[
                'text-red-500 dark:text-red-400 hover:text-red-600 dark:hover:text-red-300 hover:bg-red-500/10 border border-transparent font-medium',
                isSidebarCollapsed ? 'justify-center w-11 h-11 p-0 rounded-2xl mx-auto' : 'px-3 w-full justify-between py-2 rounded-xl',
                'group flex items-center text-xs transition-all duration-200 cursor-pointer'
              ]"
            >
              <div :class="[isSidebarCollapsed ? 'justify-center w-full' : '', 'flex items-center gap-x-2.5 truncate']">
                <div class="relative flex items-center justify-center shrink-0">
                  <svg 
                    :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', 'shrink-0 text-red-500 transition-transform duration-200 group-hover:scale-110']"
                    fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon || 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1'" />
                  </svg>
                </div>
                <span v-show="!isSidebarCollapsed" class="truncate font-semibold">
                  {{ currentLang === 'km' ? item.khName : item.name }}
                </span>
              </div>
            </button>

            <!-- Direct Link (No Children) -->
            <template v-else-if="!item.children || item.children.length === 0">
              <Link
                :href="item.href!"
                prefetch="hover"
                cache-for="5m"
                @pointerenter="prefetchRoute(item.href!)"
                @click="pendingNavPath = item.href!"
                :title="currentLang === 'km' ? item.khName : item.name"
                :class="[
                  isDirectActive(item.href)
                    ? 'bg-purple-50 text-[#7045F5] font-bold border border-purple-200/80 shadow-2xs dark:bg-white/[0.09] dark:text-white dark:border-white/[0.12]' 
                    : 'text-[#64748b] hover:text-[#1f1f1f] hover:bg-[#f0f4f9] dark:text-slate-300 dark:hover:text-[#F1F5F9] dark:hover:bg-white/[0.06] border border-transparent font-medium',
                  isSidebarCollapsed ? 'justify-center w-11 h-11 p-0 rounded-2xl mx-auto' : 'px-3 w-full justify-between py-2 rounded-xl',
                  'group flex items-center text-xs transition-all duration-200'
                ]"
              >
                <div :class="[isSidebarCollapsed ? 'justify-center w-full' : '', 'flex items-center gap-x-2.5 truncate']">
                  <div class="relative flex items-center justify-center shrink-0">
                    <!-- Lucide Dashboard (LayoutDashboard) -->
                    <svg v-if="item.key === 'dashboard'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>
                    </svg>
                    <!-- Lucide Notifications (Bell) -->
                    <svg v-else-if="item.key === 'notifications'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    <!-- Lucide My Profile (User) -->
                    <svg v-else-if="item.key === 'profile'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                    </svg>
                    <!-- Lucide Settings (Settings) -->
                    <svg v-else-if="item.key === 'settings'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <!-- Fallback SVG -->
                    <svg v-else :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', 'shrink-0 text-slate-300']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="4" />
                    </svg>

                    <!-- Collapsed Notification Indicator Dot -->
                    <span
                      v-if="isSidebarCollapsed && item.key === 'notifications' && unreadNotificationsCount > 0"
                      class="absolute -top-1 -right-1 flex h-2.5 w-2.5 pointer-events-none z-10"
                    >
                      <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500 ring-2 ring-white dark:ring-[#0f1b3d]"></span>
                    </span>
                  </div>
                  <span v-show="!isSidebarCollapsed" class="truncate font-medium">
                    {{ currentLang === 'km' ? item.khName : item.name }}
                  </span>
                </div>

                <span
                  v-if="!isSidebarCollapsed && item.badge"
                  :class="['px-1.5 py-0.5 rounded text-[10px] font-bold border ml-1 shrink-0', item.badge.colorClass]"
                >
                  {{ item.badge.text }}
                </span>
              </Link>

              <!-- Flyout Tooltip for Direct Link when collapsed -->
              <div
                v-if="isSidebarCollapsed"
                class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900/95 dark:bg-slate-800/95 text-white text-xs font-semibold whitespace-nowrap shadow-xl border border-slate-700/60 opacity-0 pointer-events-none group-hover/flyout:opacity-100 transition-all duration-150 z-50 flex items-center gap-2"
              >
                <span>{{ currentLang === 'km' ? item.khName : item.name }}</span>
                <span v-if="item.badge" :class="['px-1.5 py-0.5 rounded text-[10px] font-bold border', item.badge.colorClass]">
                  {{ item.badge.text }}
                </span>
              </div>
            </template>

            <!-- Collapsible Module with Submenu -->
            <div v-else class="space-y-0.5 w-full flex flex-col items-center">
              <button
                @click="toggleModule(item.key!)"
                @mouseenter="prefetchModuleChildren(item.key!)"
                type="button"
                :title="currentLang === 'km' ? item.khName : item.name"
                :class="[
                  isChildActive(item.children) 
                    ? 'bg-purple-50 text-[#7045F5] border border-purple-200/80 font-bold dark:bg-white/[0.09] dark:text-white dark:border-white/[0.12]' 
                    : 'text-[#64748b] hover:text-[#1f1f1f] hover:bg-[#f0f4f9] dark:text-slate-300 dark:hover:text-[#F1F5F9] dark:hover:bg-white/[0.06] border border-transparent',
                  isSidebarCollapsed ? 'justify-center w-11 h-11 p-0 rounded-2xl mx-auto' : 'px-3 w-full justify-between py-2 rounded-xl',
                  'group flex items-center text-xs font-medium transition-all duration-200 cursor-pointer focus:outline-none outline-none'
                ]"
              >
                <div :class="[isSidebarCollapsed ? 'justify-center w-full' : '', 'flex items-center gap-x-2.5 truncate']">
                  <div class="relative flex items-center justify-center shrink-0">
                    <!-- Lucide My Learning (BookOpen) -->
                    <svg v-if="item.key === 'myLearning'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                    <!-- Lucide Assessment (CheckSquare) -->
                    <svg v-else-if="item.key === 'assessment'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 12 2 2 4-4"/>
                    </svg>
                    <!-- Lucide AI Learning (Sparkles) -->
                    <svg v-else-if="item.key === 'aiLearning'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                    </svg>
                    <!-- Lucide Calendar & Schedule (Calendar) -->
                    <svg v-else-if="item.key === 'calendar'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                    </svg>
                    <!-- Lucide Communication (MessageSquare) -->
                    <svg v-else-if="item.key === 'communication'" :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', navIconTone(item.key), 'shrink-0 transition-colors']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    <!-- Fallback SVG -->
                    <svg v-else :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4 w-4', 'shrink-0 text-slate-300']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="4" />
                    </svg>
                  </div>
                  <span v-show="!isSidebarCollapsed" class="truncate font-medium">
                    {{ currentLang === 'km' ? item.khName : item.name }}
                  </span>
                </div>

                <div v-show="!isSidebarCollapsed" class="flex items-center gap-1">
                  <span
                    v-if="item.badge"
                    :class="['px-1.5 py-0.5 rounded text-[9px] font-bold border', item.badge.colorClass]"
                  >
                    {{ item.badge.text }}
                  </span>
                  <svg
                    :class="[
                      expandedModules[item.key!] ? 'rotate-180 text-[#7045F5] dark:text-white' : 'text-[#64748b] dark:text-slate-300',
                      'w-3.5 h-3.5 transition-transform duration-200 shrink-0 ml-1'
                    ]"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                  </svg>
                </div>
              </button>

              <!-- Submenu Items Tree -->
              <div
                v-show="!isSidebarCollapsed && expandedModules[item.key!]"
                class="relative ml-4 pl-3.5 space-y-0.5 my-1 transition-all duration-300 border-l border-[#dfe3e7] dark:border-white/10 w-[calc(100%-18px)]"
              >
                <div
                  v-for="sub in item.children"
                  :key="sub.href"
                  class="relative"
                >
                  <Link
                    :href="sub.href"
                    :prefetch="sub.href === '/student/my-courses/current' ? false : 'hover'"
                    :cache-for="sub.href === '/student/my-courses/current' ? false : '3m'"
                    @pointerenter="prefetchRoute(sub.href)"
                    @click="pendingNavPath = sub.href"
                    :title="currentLang === 'km' ? sub.khName : sub.name"
                    :class="[
                      isSubActive(sub.href)
                        ? 'bg-purple-50/90 text-[#7045F5] font-bold border border-purple-200/80 shadow-2xs dark:bg-white/[0.09] dark:text-white dark:border-white/[0.12]'
                        : 'text-[#64748b] hover:text-[#1f1f1f] hover:bg-[#f0f4f9] dark:text-slate-300 dark:hover:text-slate-200 dark:hover:bg-white/[0.06] border border-transparent font-medium',
                      'flex items-center gap-x-2 rounded-xl px-2.5 py-2 text-[11.5px] transition-all duration-100 active:scale-[0.98] truncate group/sub select-none focus:outline-none outline-none'
                    ]"
                  >
                    <!-- Browse Courses (Compass) -->
                    <svg v-if="sub.name === 'Browse Courses' || sub.href === '/student/browse'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
                    </svg>
                    <!-- Current Courses (BookOpenCheck) -->
                    <svg v-else-if="sub.name === 'Current Courses' || sub.href === '/student/my-courses/enrolled'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="m9 9.5 2 2 4-4"/>
                    </svg>
                    <!-- Course Learning Room (PlayCircle) -->
                    <svg v-else-if="sub.name === 'Course Learning Room' || sub.href === '/student/my-courses/current' || sub.href.includes('/lessons/')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>
                    </svg>
                    <!-- Learning Progress (TrendingUp) -->
                    <svg v-else-if="sub.name === 'Learning Progress' || sub.href.includes('/progress/learning-time')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                    </svg>
                    <!-- Learning Materials (FileText) -->
                    <svg v-else-if="sub.name === 'Learning Materials' || sub.href === '/student/content'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>
                    </svg>
                    <!-- Quizzes (HelpCircle) -->
                    <svg v-else-if="sub.name === 'Quizzes' || sub.href === '/student/quizzes/practice'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" x2="12.01" y1="17" y2="17"/>
                    </svg>
                    <!-- Assignments (FileCheck) -->
                    <svg v-else-if="sub.name === 'Assignments' || sub.href === '/student/quizzes/assignments'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="m9 15 2 2 4-4"/>
                    </svg>
                    <!-- My Results (Award) -->
                    <svg v-else-if="sub.name === 'My Results' || sub.name === 'My Results & Certificates' || sub.href.includes('/quizzes/scores') || sub.href.includes('/certificates')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                    </svg>
                    <!-- AI Learning Recommendations (Sparkles) -->
                    <svg v-else-if="sub.name === 'AI Learning Recommendations' || sub.name === 'AI Recommendations' || sub.href.includes('/ai-path/recommended')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                    </svg>
                    <!-- Class Schedule (CalendarDays) -->
                    <svg v-else-if="sub.name === 'Class Schedule' || sub.href.includes('/calendar/live-class')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                    </svg>
                    <!-- Assignment Deadlines (Clock) -->
                    <svg v-else-if="sub.name === 'Assignment Deadlines' || sub.href.includes('/calendar/assignment-due')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/>
                    </svg>
                    <!-- Upcoming Activities (CalendarCheck) -->
                    <svg v-else-if="sub.name === 'Upcoming Activities' || sub.href.includes('/calendar/upcoming-quiz')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    <!-- Announcements (Megaphone) -->
                    <svg v-else-if="sub.name === 'Announcements' || sub.href.includes('/notifications/announcements')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m3 11 18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                    </svg>
                    <!-- Messages (MessageSquare) -->
                    <svg v-else-if="sub.name === 'Messages' || sub.name === 'Messages & Discussions' || sub.href.includes('/discussions')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span v-else :class="[isSubActive(sub.href) ? 'bg-[#7045F5] dark:bg-white' : 'bg-slate-400 dark:bg-slate-500', 'w-1.5 h-1.5 rounded-full shrink-0']"></span>
                    <span class="truncate flex-1">{{ currentLang === 'km' ? sub.khName : sub.name }}</span>
                    <svg v-if="pendingNavPath === sub.href" class="w-3.5 h-3.5 animate-spin text-[#7045F5] dark:text-white shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                  </Link>
                </div>
              </div>
            </div>

            <!-- Flyout Popover for Collapsed Sidebar Mode (Has Children) -->
            <div
              v-if="isSidebarCollapsed && item.children && item.children.length > 0"
              class="absolute left-full top-0 ml-3.5 w-64 opacity-0 pointer-events-none group-hover/flyout:opacity-100 group-hover/flyout:pointer-events-auto transition-all duration-200 ease-out translate-x-1 group-hover/flyout:translate-x-0 z-50 before:content-[''] before:absolute before:-left-4 before:inset-y-0 before:w-4"
            >
              <div class="relative bg-white/98 dark:bg-[#15244b] backdrop-blur-xl border border-[#dfe3e7] dark:border-white/10 rounded-2xl p-3 shadow-2xl ring-1 ring-slate-200/80 dark:ring-white/10">
                <div class="absolute -left-1.5 top-3.5 w-3 h-3 bg-white dark:bg-[#15244b] border-l border-b border-[#dfe3e7] dark:border-white/10 rotate-45 z-10 pointer-events-none"></div>

                <div class="relative z-20 flex items-center justify-between px-2 py-1.5 mb-2 border-b border-[#dfe3e7] dark:border-white/[0.08] pb-2">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xs font-bold text-[#1f1f1f] dark:text-white truncate">{{ currentLang === 'km' ? item.khName : item.name }}</span>
                  </div>
                </div>

                <div class="relative z-20 space-y-1 max-h-[70vh] overflow-y-auto custom-scrollbar pr-1">
                  <Link
                    v-for="sub in item.children"
                    :key="sub.href"
                    :href="sub.href"
                    :prefetch="sub.href === '/student/my-courses/current' ? false : 'hover'"
                    :cache-for="sub.href === '/student/my-courses/current' ? false : '3m'"
                    @pointerenter="prefetchRoute(sub.href)"
                    @click="pendingNavPath = sub.href"
                    :class="[
                      isSubActive(sub.href)
                        ? 'bg-purple-50 text-[#7045F5] font-bold border border-purple-200/80 dark:bg-white/[0.09] dark:text-white dark:border-white/[0.12]'
                        : 'text-[#444746] hover:text-[#1f1f1f] hover:bg-[#f0f4f9] dark:text-slate-300 dark:hover:text-white dark:hover:bg-white/[0.07] border border-transparent',
                      'flex items-center gap-2 px-2.5 py-1.5 rounded-xl text-xs transition-all duration-150 truncate group/sub'
                    ]"
                  >
                    <!-- Submenu Icons in Popover -->
                    <svg v-if="sub.name === 'Browse Courses' || sub.href === '/student/browse'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Current Courses' || sub.href === '/student/my-courses/enrolled'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="m9 9.5 2 2 4-4"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Course Learning Room' || sub.href === '/student/my-courses/current' || sub.href.includes('/lessons/')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Learning Materials' || sub.href === '/student/content'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Learning Progress' || sub.href.includes('/progress/learning-time')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Quizzes' || sub.href === '/student/quizzes/practice'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" x2="12.01" y1="17" y2="17"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Assignments' || sub.href === '/student/quizzes/assignments'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="m9 15 2 2 4-4"/>
                    </svg>
                    <svg v-else-if="sub.name === 'My Results' || sub.name === 'My Results & Certificates' || sub.href.includes('/quizzes/scores') || sub.href.includes('/certificates')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                    </svg>
                    <svg v-else-if="sub.name === 'AI Learning Recommendations' || sub.name === 'AI Recommendations' || sub.href.includes('/ai-path/recommended')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Class Schedule' || sub.href.includes('/calendar/live-class')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Assignment Deadlines' || sub.href.includes('/calendar/assignment-due')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Upcoming Activities' || sub.href.includes('/calendar/upcoming-quiz')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Announcements' || sub.href.includes('/notifications/announcements')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m3 11 18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                    </svg>
                    <svg v-else-if="sub.name === 'Messages' || sub.name === 'Messages & Discussions' || sub.href.includes('/discussions')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0 transition-colors']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span v-else :class="[isSubActive(sub.href) ? 'bg-[#7045F5] dark:bg-white' : 'bg-slate-400 dark:bg-slate-500', 'w-1.5 h-1.5 rounded-full shrink-0']"></span>
                    <span class="truncate flex-1">{{ currentLang === 'km' ? sub.khName : sub.name }}</span>
                    <svg v-if="pendingNavPath === sub.href" class="w-3.5 h-3.5 animate-spin text-[#7045F5] dark:text-white shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                  </Link>
                </div>
              </div>
            </div>
          </li>
        </ul>
      </nav>

      <!-- Sidebar Footer: 10. Logout (visually separated at the bottom) -->
      <div :class="[isSidebarCollapsed ? 'px-0 py-2.5 flex flex-col items-center' : 'p-3', 'mt-auto border-t border-[#dfe3e7] dark:border-white/[0.08] bg-[#f8fafd] dark:bg-[#0c1734] shrink-0 relative']">
        <!-- Log Out Button -->
        <div class="relative w-full group/logout">
          <button
            @click="logout"
            type="button"
            :title="currentLang === 'km' ? 'ចាកចេញ' : 'Log Out'"
            :class="[
              isSidebarCollapsed ? 'justify-center w-11 h-11 p-0 rounded-2xl mx-auto' : 'px-3 w-full justify-start gap-2.5 py-2 rounded-xl',
              'flex items-center text-xs font-semibold text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 transition-colors cursor-pointer'
            ]"
          >
            <svg :class="[isSidebarCollapsed ? 'h-5 w-5' : 'h-4.5 w-4.5', 'shrink-0 text-rose-500 transition-transform group-hover/logout:scale-110']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
            </svg>
            <span v-show="!isSidebarCollapsed">{{ currentLang === 'km' ? 'ចាកចេញ' : 'Log Out' }}</span>
          </button>

          <!-- Tooltip for Logout when collapsed -->
          <div
            v-if="isSidebarCollapsed"
            class="absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900/95 dark:bg-[#15244b] text-rose-300 text-xs font-semibold whitespace-nowrap shadow-xl border border-rose-500/30 opacity-0 pointer-events-none group-hover/logout:opacity-100 transition-all duration-150 z-50 flex items-center gap-1.5"
          >
            <span>{{ currentLang === 'km' ? 'ចាកចេញ' : 'Log Out' }}</span>
          </div>
        </div>
      </div>
    </aside>

    <!-- Mobile Drawer Sidebar -->
    <div
      v-if="sidebarOpen"
      @click="sidebarOpen = false"
      class="fixed inset-0 bg-slate-950/80 z-50 lg:hidden backdrop-blur-sm transition-opacity"
    ></div>

    <aside
      :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
        'fixed inset-y-0 left-0 z-50 w-72 dark bg-[#0f1b3d] border-r border-white/[0.06] flex flex-col lg:hidden transition-transform duration-300 ease-in-out shadow-2xl'
      ]"
    >
      <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200 dark:border-white/[0.08] shrink-0">
        <div class="flex items-center gap-3">
          <img :src="logoUrl" alt="E-LMS Logo" loading="lazy" decoding="async" class="w-8 h-8 rounded-full object-cover" />
          <span class="font-bold text-sm text-slate-900 dark:text-white">E-LMS Student</span>
        </div>
        <button @click="sidebarOpen = false" class="p-1 text-slate-400 hover:text-slate-900 dark:hover:text-white">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto custom-scrollbar">
        <template v-for="item in sidebarNavItems" :key="item.key">
          <!-- Direct Link (No Children: Dashboard, Notifications) -->
          <Link
            v-if="!item.children || item.children.length === 0"
            :href="item.href!"
            prefetch="hover"
            @click="sidebarOpen = false"
            :title="currentLang === 'km' ? item.khName : item.name"
            :class="[
              isDirectActive(item.href)
                ? 'bg-purple-50 text-[#7045F5] font-bold border border-purple-200/80 shadow-2xs dark:bg-white/[0.09] dark:text-white dark:border-white/[0.12]' 
                : 'text-[#64748b] dark:text-slate-300 hover:text-slate-900 dark:hover:text-white',
              'flex items-center justify-between px-3 py-2 rounded-xl text-xs font-medium transition-colors'
            ]"
          >
            <div class="flex items-center gap-2.5 truncate">
              <!-- Lucide Dashboard (LayoutDashboard) -->
              <svg v-if="item.key === 'dashboard'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>
              </svg>
              <!-- Lucide Notifications (Bell) -->
              <svg v-else-if="item.key === 'notifications'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
              </svg>
              <!-- Lucide My Profile (User) -->
              <svg v-else-if="item.key === 'profile'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
              </svg>
              <!-- Lucide Settings (Settings) -->
              <svg v-else-if="item.key === 'settings'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>
              </svg>
              <span class="truncate">{{ currentLang === 'km' ? item.khName : item.name }}</span>
            </div>
            <span
              v-if="item.badge"
              :class="['px-1.5 py-0.5 rounded text-[10px] font-bold border ml-1 shrink-0', item.badge.colorClass]"
            >
              {{ item.badge.text }}
            </span>
          </Link>

          <!-- Collapsible Module with Submenu -->
          <div v-else class="space-y-0.5">
            <button
              @click="toggleModule(item.key!)"
              :class="[
                isChildActive(item.children)
                  ? 'bg-purple-50 text-[#7045F5] font-bold border border-purple-200/80 dark:bg-white/[0.09] dark:text-white dark:border-white/[0.12]'
                  : 'text-[#64748b] dark:text-slate-300 hover:text-slate-900 dark:hover:text-white',
                'w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-medium cursor-pointer focus:outline-none outline-none'
              ]"
            >
              <div class="flex items-center gap-2.5 truncate">
                <!-- Lucide My Learning (BookOpen) -->
                <svg v-if="item.key === 'myLearning'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
                <!-- Lucide Assessment (CheckSquare) -->
                <svg v-else-if="item.key === 'assessment'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 12 2 2 4-4"/>
                </svg>
                <!-- Lucide AI Learning (Sparkles) -->
                <svg v-else-if="item.key === 'aiLearning'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                </svg>
                <!-- Lucide Calendar & Schedule (Calendar) -->
                <svg v-else-if="item.key === 'calendar'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                </svg>
                <!-- Lucide Communication (MessageSquare) -->
                <svg v-else-if="item.key === 'communication'" :class="[navIconTone(item.key), 'w-4 h-4 shrink-0']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
                <!-- Fallback SVG -->
                <svg v-else class="w-4 h-4 shrink-0 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="4" />
                </svg>
                <span class="truncate">{{ currentLang === 'km' ? item.khName : item.name }}</span>
              </div>
              <div class="flex items-center gap-1">
                <span
                  v-if="item.badge"
                  :class="['px-1.5 py-0.5 rounded text-[9px] font-bold border', item.badge.colorClass]"
                >
                  {{ item.badge.text }}
                </span>
                <svg :class="[expandedModules[item.key!] ? 'rotate-180 text-[#7045F5] dark:text-white' : 'text-[#64748b] dark:text-slate-300', 'w-3.5 h-3.5 transition-transform']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
              </div>
            </button>
            <div v-show="expandedModules[item.key!]" class="pl-6 space-y-0.5 border-l border-purple-200 dark:border-white/10 ml-4">
              <Link
                v-for="sub in item.children"
                :key="sub.href"
                :href="sub.href"
                :prefetch="sub.href.includes('/my-courses/current') ? false : 'hover'"
                :cache-for="sub.href.includes('/my-courses/current') ? false : '5m'"
                @click="sidebarOpen = false"
                :class="[isSubActive(sub.href) ? 'text-[#7045F5] dark:text-white font-bold' : 'text-[#64748b] dark:text-slate-300 hover:text-slate-900 dark:hover:text-white', 'flex items-center gap-2 py-1.5 text-[11px] truncate group/sub']"
              >
                <!-- Mobile Submenu Line Icons -->
                <svg v-if="sub.name === 'Browse Courses' || sub.href === '/student/browse'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
                </svg>
                <svg v-else-if="sub.name === 'Current Courses' || sub.href === '/student/my-courses/enrolled'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="m9 9.5 2 2 4-4"/>
                </svg>
                <svg v-else-if="sub.name === 'Course Learning Room' || sub.href === '/student/my-courses/current'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>
                </svg>
                <svg v-else-if="sub.name === 'Learning Progress' || sub.href.includes('/progress/learning-time')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                </svg>
                <svg v-else-if="sub.name === 'Learning Materials' || sub.href === '/student/content'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>
                </svg>
                <svg v-else-if="sub.name === 'Quizzes' || sub.href === '/student/quizzes/practice'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" x2="12.01" y1="17" y2="17"/>
                </svg>
                <svg v-else-if="sub.name === 'Assignments' || sub.href === '/student/quizzes/assignments'" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="m9 15 2 2 4-4"/>
                </svg>
                <svg v-else-if="sub.name === 'My Results' || sub.name === 'My Results & Certificates' || sub.href.includes('/quizzes/scores') || sub.href.includes('/certificates')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                </svg>
                <svg v-else-if="sub.name === 'AI Learning Recommendations' || sub.name === 'AI Recommendations' || sub.href.includes('/ai-path/recommended')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                </svg>
                <svg v-else-if="sub.name === 'Class Schedule' || sub.href.includes('/calendar/live-class')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                </svg>
                <svg v-else-if="sub.name === 'Assignment Deadlines' || sub.href.includes('/calendar/assignment-due')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/>
                </svg>
                <svg v-else-if="sub.name === 'Upcoming Activities' || sub.href.includes('/calendar/upcoming-quiz')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
                <svg v-else-if="sub.name === 'Announcements' || sub.href.includes('/notifications/announcements')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m3 11 18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                </svg>
                <svg v-else-if="sub.name === 'Messages' || sub.name === 'Messages & Discussions' || sub.href.includes('/discussions')" :class="[navIconTone(item.key), 'w-3.5 h-3.5 shrink-0']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
                <span v-else :class="[isSubActive(sub.href) ? 'bg-[#7045F5] dark:bg-white' : 'bg-slate-400 dark:bg-slate-500', 'w-1.5 h-1.5 rounded-full shrink-0']"></span>
                <span class="truncate">{{ currentLang === 'km' ? sub.khName : sub.name }}</span>
              </Link>
            </div>
          </div>
        </template>
      </nav>

      <!-- Mobile Sidebar Footer: 10. Logout (visually separated at the bottom) -->
      <div class="p-3 border-t border-slate-200 dark:border-white/[0.08] bg-[#f8fafd] dark:bg-[#0c1734] shrink-0 space-y-0.5">
        <button
          type="button"
          @click="sidebarOpen = false; openAiSupport()"
          class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-200 hover:bg-white/[0.06] transition-colors cursor-pointer"
        >
          <Bot class="w-4 h-4 shrink-0 text-violet-300" />
          <span>{{ currentLang === 'km' ? 'ជំនួយ AI' : 'AI Support' }}</span>
        </button>
        <button
          type="button"
          @click="sidebarOpen = false; openTutorial()"
          class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-200 hover:bg-white/[0.06] transition-colors cursor-pointer"
        >
          <PlayCircle class="w-4 h-4 shrink-0 text-rose-300" />
          <span>{{ currentLang === 'km' ? 'ការណែនាំប្រើប្រាស់' : 'Tutorial' }}</span>
        </button>
        <button
          @click="sidebarOpen = false; logout()"
          type="button"
          class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 transition-colors cursor-pointer"
        >
          <svg class="w-4.5 h-4.5 shrink-0 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
          </svg>
          <span>{{ currentLang === 'km' ? 'ចាកចេញ' : 'Log Out' }}</span>
        </button>
      </div>
    </aside>

    <!-- TOP BAR: navy in both themes. Round tool buttons on the left, shortcut pills and profile on the right. -->
    <header
      style="view-transition-name: student-topbar;"
      :class="[isSidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-72', 'sticky top-0 z-40 bg-[#0f1b3d] border-b border-white/[0.06] transition-all duration-250 ease-in-out shadow-[0_2px_12px_-4px_rgba(2,6,23,0.45)]']"
    >
      <div class="flex h-16 items-center justify-between px-3 sm:px-5 lg:px-6 gap-3">

        <!-- Left: round tool buttons -->
        <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
          <!-- Menu: collapses/expands the sidebar on desktop, opens the side menu on phones and tablets -->
          <button
            type="button"
            data-topbar="menu"
            @click.stop="onTopbarMenuClick"
            :class="[topbarBtn, 'flex']"
            :title="topbarMenuLabel"
            :aria-label="topbarMenuLabel"
          >
            <Menu class="w-[18px] h-[18px] text-white lg:hidden" :stroke-width="2.1" />
            <PanelLeftOpen v-if="isSidebarCollapsed" class="hidden lg:block w-[18px] h-[18px] text-white" :stroke-width="2.1" />
            <PanelLeftClose v-else class="hidden lg:block w-[18px] h-[18px] text-white" :stroke-width="2.1" />
          </button>

          <!-- Theme -->
          <button
            type="button"
            @click="handleThemeToggle($event)"
            :class="[topbarBtn, 'flex']"
            :title="isDark ? (currentLang === 'km' ? 'ប្ដូរទៅ Light Mode' : 'Switch to Light Mode') : (currentLang === 'km' ? 'ប្ដូរទៅ Dark Mode' : 'Switch to Dark Mode')"
            aria-label="Toggle theme"
          >
            <Sun v-if="isDark" class="w-[18px] h-[18px] text-amber-400" :stroke-width="2.1" />
            <Moon v-else class="w-[18px] h-[18px] text-indigo-300" :stroke-width="2.1" />
          </button>

          <!-- Connection status: panel with online state and server response time -->
          <div class="relative nav-dropdown-scope hidden sm:block">
            <button
              type="button"
              data-topbar="connection"
              @click.stop="toggleConnectionPanel"
              :class="[topbarBtn, 'flex', isStatusOpen ? '!bg-white/20' : '']"
              :aria-expanded="isStatusOpen"
              aria-haspopup="dialog"
              :title="currentLang === 'km' ? 'ស្ថានភាពការតភ្ជាប់' : 'Connection status'"
              :aria-label="currentLang === 'km' ? 'ស្ថានភាពការតភ្ជាប់' : 'Connection status'"
            >
              <Wifi v-if="isOnline" class="w-[18px] h-[18px] text-emerald-400" :stroke-width="2.2" />
              <WifiOff v-else class="w-[18px] h-[18px] text-rose-400" :stroke-width="2.2" />
              <span v-if="isOnline" class="absolute top-1 right-1 w-2 h-2 rounded-full bg-emerald-400 ring-2 ring-[#0f1b3d]"></span>
              <span v-else class="absolute top-1 right-1 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-[#0f1b3d]"></span>
            </button>
            <transition
              enter-active-class="transition duration-150 ease-out"
              enter-from-class="opacity-0 -translate-y-1"
              leave-active-class="transition duration-100 ease-in"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <div
                v-if="isStatusOpen"
                @click.stop
                role="dialog"
                data-topbar="connection-panel"
                :aria-label="currentLang === 'km' ? 'ស្ថានភាពការតភ្ជាប់' : 'Connection status'"
                class="absolute left-0 mt-2 w-72 p-4 rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] shadow-2xl z-50"
              >
                <div class="flex items-center gap-3">
                  <span
                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                    :class="isOnline ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300'"
                  >
                    <Wifi v-if="isOnline" class="w-5 h-5" />
                    <WifiOff v-else class="w-5 h-5" />
                  </span>
                  <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">
                      {{ isOnline ? (currentLang === 'km' ? 'អនឡាញ' : 'Online') : (currentLang === 'km' ? 'គ្មានអ៊ីនធឺណិត' : 'Offline') }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                      {{ isOnline
                        ? (currentLang === 'km' ? `ភ្ជាប់ទៅ ${siteHost}` : `Connected to ${siteHost}`)
                        : (currentLang === 'km' ? 'ការងាររបស់អ្នកនឹងរក្សាទុក ពេលភ្ជាប់វិញ' : 'Your work will sync when you are back online') }}
                    </p>
                  </div>
                </div>

                <div class="mt-3 rounded-xl bg-slate-50 dark:bg-white/[0.04] border border-slate-100 dark:border-[#2d2f31] p-3 space-y-2 text-xs">
                  <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'ល្បឿន Server' : 'Server response' }}</span>
                    <span v-if="connection.checking" class="font-semibold text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'កំពុងពិនិត្យ...' : 'Checking...' }}</span>
                    <span v-else-if="connection.ok && connection.ms !== null" class="flex items-center gap-1.5" data-topbar="connection-ms">
                      <span class="font-inter font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ connection.ms }} ms</span>
                      <span class="px-1.5 h-5 inline-flex items-center rounded-full text-[10px] font-bold" :class="connectionSpeed.cls">{{ connectionSpeed.text }}</span>
                    </span>
                    <span v-else-if="connection.ok === false" class="font-semibold text-rose-600 dark:text-rose-400">{{ currentLang === 'km' ? 'មិនអាចភ្ជាប់ Server' : 'Server unreachable' }}</span>
                    <span v-else class="text-slate-400">—</span>
                  </div>
                  <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'ពិនិត្យចុងក្រោយ' : 'Last checked' }}</span>
                    <span class="font-inter font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ connectionCheckedAt || '—' }}</span>
                  </div>
                </div>

                <button
                  type="button"
                  @click="checkConnection"
                  :disabled="connection.checking"
                  class="mt-3 w-full h-9 rounded-xl bg-[#0f1b3d] hover:bg-[#16244f] dark:bg-white/10 dark:hover:bg-white/15 text-white text-xs font-semibold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:opacity-70 disabled:cursor-wait"
                >
                  <RefreshCw :class="['w-3.5 h-3.5', connection.checking ? 'animate-spin' : '']" />
                  {{ currentLang === 'km' ? 'ពិនិត្យម្តងទៀត' : 'Check again' }}
                </button>
              </div>
            </transition>
          </div>

          <!-- Help: AI Support and tutorial -->
          <div class="relative nav-dropdown-scope hidden sm:block">
            <button
              type="button"
              @click.stop="toggleDropdown('tools')"
              :class="[topbarBtn, 'flex', isToolsMenuOpen ? '!bg-white/20' : '']"
              :aria-expanded="isToolsMenuOpen"
              aria-haspopup="menu"
              :title="currentLang === 'km' ? 'ជំនួយ AI និងការណែនាំ' : 'AI Support & tutorial'"
              :aria-label="currentLang === 'km' ? 'ជំនួយ AI និងការណែនាំ' : 'AI Support & tutorial'"
            >
              <Bot class="w-[18px] h-[18px] text-violet-300" :stroke-width="2.1" />
            </button>
            <transition
              enter-active-class="transition duration-150 ease-out"
              enter-from-class="opacity-0 -translate-y-1"
              leave-active-class="transition duration-100 ease-in"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <div
                v-if="isToolsMenuOpen"
                @click.stop
                role="menu"
                class="absolute left-0 mt-2 w-60 p-1.5 rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] shadow-2xl z-50"
              >
                <button type="button" role="menuitem" @click="openAiSupport" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/[0.06] transition-colors cursor-pointer">
                  <Bot class="w-4 h-4 text-violet-600 dark:text-violet-300" />
                  {{ currentLang === 'km' ? 'ជំនួយ AI' : 'AI Support' }}
                </button>
                <button type="button" role="menuitem" @click="openTutorial" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/[0.06] transition-colors cursor-pointer">
                  <PlayCircle class="w-4 h-4 text-rose-600 dark:text-rose-300" />
                  {{ currentLang === 'km' ? 'ការណែនាំប្រើប្រាស់' : 'Tutorial' }}
                </button>
              </div>
            </transition>
          </div>

          <!-- Refresh this page's data -->
          <button
            type="button"
            @click="refreshPageData"
            :class="[topbarBtn, 'hidden sm:flex']"
            :title="currentLang === 'km' ? 'ធ្វើបច្ចុប្បន្នភាពទិន្នន័យ' : 'Refresh data'"
          >
            <RefreshCw :class="['w-[17px] h-[17px] text-amber-300', isRefreshingPage ? 'animate-spin' : '']" :stroke-width="2.2" />
          </button>

          <!-- Notifications Bell & Drawer Trigger -->
          <div class="relative nav-dropdown-scope">
            <button
              @click.stop="handleNotificationToggle"
              type="button"
              :class="[topbarBtn, 'flex']"
              :title="currentLang === 'km' ? 'ការជូនដំណឹង' : 'Notifications'"
            >
              <Bell class="w-[18px] h-[18px] text-rose-400" :stroke-width="2.1" />
              <!-- Notification Count Badge with Number -->
              <span
                v-if="unreadNotificationsCount > 0"
                class="absolute -top-1.5 -right-1.5 flex items-center justify-center pointer-events-none z-10"
              >
                <span class="relative min-w-[17px] h-[17px] px-1 flex items-center justify-center rounded-full bg-[#f43f5e] text-white text-[9.5px] font-black leading-none ring-2 ring-[#0f1b3d] select-none">
                  {{ unreadNotificationsCount > 99 ? '99+' : unreadNotificationsCount }}
                </span>
              </span>
            </button>

            <!-- Notifications Drawer -->
            <transition
              enter-active-class="transition duration-200 ease-out"
              enter-from-class="transform scale-95 opacity-0"
              enter-to-class="transform scale-100 opacity-100"
              leave-active-class="transition duration-150 ease-in"
              leave-from-class="transform scale-100 opacity-100"
              leave-to-class="transform scale-95 opacity-0"
            >
              <div
                v-if="isNotificationOpen"
                @click.stop
                class="fixed left-3 right-3 top-[68px] sm:absolute sm:left-0 sm:right-auto sm:top-full sm:mt-2 sm:w-96 rounded-2xl bg-white dark:bg-[#1e1f20] border border-[#dfe3e7] dark:border-[#2d2f31] shadow-2xl z-50 overflow-hidden"
              >
                <div class="px-4 py-3 border-b border-[#dfe3e7] dark:border-[#28292a] flex items-center justify-between bg-[#f8fafd] dark:bg-[#1e1f20] backdrop-blur-md">
                  <div class="flex items-center gap-2">
                    <h3 class="text-xs font-bold text-[#1f1f1f] dark:text-[#e3e3e3]">{{ currentLang === 'km' ? 'ការជូនដំណឹង' : 'Notifications' }}</h3>
                    <span v-if="unreadNotificationsCount > 0" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500/10 text-rose-500 border border-rose-500/20">
                      {{ unreadNotificationsCount }} {{ currentLang === 'km' ? 'ថ្មី' : 'New' }}
                    </span>
                  </div>
                  <button
                    v-if="unreadNotificationsCount > 0"
                    @click="markAllAsRead"
                    class="text-[11px] text-[#0b57d0] dark:text-[#8ab4f8] hover:underline font-medium cursor-pointer transition-colors"
                  >
                    {{ currentLang === 'km' ? 'អានទាំងអស់' : 'Mark all read' }}
                  </button>
                </div>

                <!-- Tabs: All vs Unread -->
                <div class="flex items-center gap-1 px-3 py-2 bg-[#f8fafd] dark:bg-[#131314] border-b border-[#dfe3e7] dark:border-[#28292a] text-xs">
                  <button
                    type="button"
                    @click="notifTab = 'all'; playClickSound()"
                    :class="[notifTab === 'all' ? 'bg-[#0b57d0] dark:bg-[#a8c7fa] text-white dark:text-[#041e49] shadow-xs' : 'text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f0f4f9] dark:hover:bg-[#282a2c]', 'px-2.5 py-1 rounded-full font-medium transition-all cursor-pointer']"
                  >
                    {{ currentLang === 'km' ? 'ទាំងអស់' : 'All' }} ({{ notifications.length }})
                  </button>
                  <button
                    type="button"
                    @click="notifTab = 'unread'; playClickSound()"
                    :class="[notifTab === 'unread' ? 'bg-[#0b57d0] dark:bg-[#a8c7fa] text-white dark:text-[#041e49] shadow-xs' : 'text-[#444746] dark:text-[#c4c7c5] hover:bg-[#f0f4f9] dark:hover:bg-[#282a2c]', 'px-2.5 py-1 rounded-full font-medium transition-all cursor-pointer']"
                  >
                    {{ currentLang === 'km' ? 'មិនទាន់អាន' : 'Unread' }} ({{ unreadNotificationsCount }})
                  </button>
                </div>

                <div class="max-h-80 overflow-y-auto custom-scrollbar divide-y divide-[#dfe3e7] dark:divide-[#28292a]">
                  <div
                    v-for="item in filteredNotifications"
                    :key="item.id"
                    @click="handleNotificationItemClick(item)"
                    :class="[
                      item.read ? 'bg-[#f8fafd]/60 dark:bg-[#1e1f20]/60 opacity-75' : 'bg-white dark:bg-[#1e1f20] hover:bg-[#f0f4f9] dark:hover:bg-[#282a2c]',
                      'p-3.5 transition-colors cursor-pointer block select-none'
                    ]"
                  >
                    <div class="flex items-start gap-3">
                      <!-- Type-specific Icon -->
                      <div v-if="item.type === 'ai'" class="p-2 rounded-xl shrink-0 mt-0.5 bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-300">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <rect x="3" y="11" width="18" height="10" rx="2" />
                          <circle cx="12" cy="5" r="2" />
                          <path d="M12 7v4" />
                          <line x1="8" y1="16" x2="8" y2="16.01" />
                          <line x1="16" y1="16" x2="16" y2="16.01" />
                        </svg>
                      </div>
                      <div v-else-if="item.type === 'lesson'" class="p-2 rounded-xl shrink-0 mt-0.5 bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-300">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                      </div>
                      <div v-else-if="item.type === 'quiz'" class="p-2 rounded-xl shrink-0 mt-0.5 bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-300">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                      </div>
                      <div v-else class="p-2 rounded-xl shrink-0 mt-0.5 bg-[#e8f0fe] text-[#0b57d0] dark:bg-[#1a73e8]/20 dark:text-[#8ab4f8]">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                          <p :class="[item.read ? 'text-[#444746] dark:text-[#c4c7c5] font-medium' : 'text-[#1f1f1f] dark:text-[#e3e3e3] font-bold', 'text-xs truncate']">{{ getNotifTitle(item) }}</p>
                          <span class="text-[10px] text-[#747775] dark:text-[#8e918f] shrink-0 ml-1">{{ getNotifTime(item) }}</span>
                        </div>
                        <p class="text-[11px] text-[#444746] dark:text-[#8e918f] line-clamp-2 mt-0.5">{{ getNotifDesc(item) }}</p>
                      </div>
                      <span v-if="!item.read" class="w-2 h-2 rounded-full bg-[#0b57d0] dark:bg-[#8ab4f8] shrink-0 mt-1.5"></span>
                    </div>
                  </div>

                  <div v-if="filteredNotifications.length === 0" class="py-8 text-center">
                    <svg class="w-8 h-8 mx-auto text-slate-300 dark:text-slate-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <p class="text-xs text-[#747775] dark:text-[#8e918f]">{{ currentLang === 'km' ? 'មិនមានការជូនដំណឹងទេ' : 'No notifications' }}</p>
                  </div>
                </div>

                <div class="p-2 border-t border-[#dfe3e7] dark:border-[#28292a] bg-[#f8fafd] dark:bg-[#131314] text-center">
                  <Link
                    href="/student/notifications"
                    @click="isNotificationOpen = false; playClickSound()"
                    class="text-xs font-semibold text-[#0b57d0] dark:text-[#8ab4f8] hover:underline transition-colors"
                  >
                    {{ currentLang === 'km' ? 'មើលការជូនដំណឹងទាំងអស់ →' : 'View All Notifications →' }}
                  </Link>
                </div>
              </div>
            </transition>
          </div>

          <!-- Search -->
          <button
            type="button"
            @click.stop="toggleDropdown('search')"
            :class="[topbarBtn, 'flex']"
            :title="currentLang === 'km' ? 'ស្វែងរក (Ctrl K)' : 'Search (Ctrl K)'"
          >
            <Search class="w-[17px] h-[17px] text-sky-200" :stroke-width="2.2" />
          </button>
        </div>

        <!-- Right: shortcut pills, language and profile -->
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
          <Link
            href="/student/calendar"
            prefetch="hover"
            cache-for="3m"
            @pointerenter="prefetchRoute('/student/calendar')"
            @click="pendingNavPath = '/student/calendar'"
            :class="[topbarPill, 'hidden md:flex lg:hidden xl:flex']"
            :title="currentLang === 'km' ? 'ប្រតិទិនខែនេះ' : 'This month\'s calendar'"
          >
            <CalendarDays class="w-[17px] h-[17px] text-amber-400" :stroke-width="2.1" />
            <span>{{ topbarMonthLabel }}</span>
          </Link>

          <Link
            href="/student/my-courses/enrolled"
            prefetch="hover"
            cache-for="3m"
            @pointerenter="prefetchRoute('/student/my-courses/enrolled')"
            @click="pendingNavPath = '/student/my-courses/enrolled'"
            :class="[topbarPill, 'hidden min-[1400px]:flex']"
          >
            <BookOpen class="w-[17px] h-[17px] text-emerald-400" :stroke-width="2.1" />
            <span>{{ currentLang === 'km' ? 'វគ្គរបស់ខ្ញុំ' : 'My courses' }}</span>
            <span class="min-w-[20px] h-5 px-1.5 rounded-full bg-white/15 text-[10px] font-bold flex items-center justify-center">{{ enrolledCoursesCount }}</span>
          </Link>

          <Link
            href="/student/progress/learning-time"
            prefetch="hover"
            cache-for="3m"
            @pointerenter="prefetchRoute('/student/progress/learning-time')"
            @click="pendingNavPath = '/student/progress/learning-time'"
            :class="[topbarPill, 'hidden 2xl:flex']"
          >
            <TrendingUp class="w-[17px] h-[17px] text-sky-400" :stroke-width="2.2" />
            <span>{{ currentLang === 'km' ? 'វឌ្ឍនភាព' : 'Progress' }}</span>
          </Link>

          <!-- Smart Menu -->
          <div class="relative nav-dropdown-scope hidden lg:block">
            <button
              type="button"
              @click.stop="toggleDropdown('smart')"
              :class="[topbarPill, 'flex']"
              :aria-expanded="isSmartMenuOpen"
            >
              <LayoutGrid class="w-[17px] h-[17px] text-teal-300" :stroke-width="2.1" />
              <span>{{ currentLang === 'km' ? 'ម៉ឺនុយរហ័ស' : 'Smart Menu' }}</span>
              <ChevronDown :class="['w-3.5 h-3.5 text-white/60 transition-transform duration-200', isSmartMenuOpen ? 'rotate-180' : '']" />
            </button>
            <transition
              enter-active-class="transition duration-200 ease-out"
              enter-from-class="opacity-0 scale-95 -translate-y-1.5"
              enter-to-class="opacity-100 scale-100 translate-y-0"
              leave-active-class="transition duration-120 ease-in"
              leave-from-class="opacity-100 scale-100 translate-y-0"
              leave-to-class="opacity-0 scale-95 -translate-y-1"
            >
              <div
                v-if="isSmartMenuOpen"
                @click.stop
                class="absolute right-0 mt-2.5 w-[23.5rem] rounded-[24px] bg-white/95 dark:bg-[#191b22]/95 backdrop-blur-xl border border-slate-200/80 dark:border-white/[0.09] shadow-[0_24px_60px_-15px_rgba(15,23,42,0.28)] dark:shadow-[0_24px_60px_-12px_rgba(0,0,0,0.65)] overflow-hidden z-50"
              >
                <!-- Header -->
                <div class="px-4 pt-3.5 pb-3 flex items-center justify-between border-b border-slate-100 dark:border-white/[0.06] bg-gradient-to-r from-[#7045F5]/[0.06] via-transparent to-teal-500/[0.05]">
                  <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#7045F5] to-indigo-600 text-white flex items-center justify-center shadow-sm shadow-[#7045F5]/30">
                      <LayoutGrid class="w-4 h-4" :stroke-width="2.2" />
                    </span>
                    <div>
                      <p class="text-[13px] font-bold text-slate-800 dark:text-white leading-tight">
                        {{ currentLang === 'km' ? 'ផ្លូវកាត់រហ័ស' : 'Quick Shortcuts' }}
                      </p>
                      <p class="text-[10.5px] text-slate-500 dark:text-slate-400 leading-tight mt-0.5">
                        {{ currentLang === 'km' ? 'ចូលទំព័រសំខាន់ៗដោយចុចតែម្តង' : 'Jump straight to key pages' }}
                      </p>
                    </div>
                  </div>
                  <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-[#7045F5]/10 text-[#7045F5] dark:bg-[#7045F5]/20 dark:text-[#b89eff]">
                    {{ smartMenuLinks.length }}
                  </span>
                </div>

                <!-- 3x3 Bento Grid -->
                <div class="p-3 grid grid-cols-3 gap-2.5">
                  <Link
                    v-for="item in smartMenuLinks"
                    :key="item.href"
                    :href="item.href"
                    prefetch="hover"
                    cache-for="3m"
                    @pointerenter="prefetchRoute(item.href)"
                    @click="pendingNavPath = item.href; isSmartMenuOpen = false"
                    :class="[
                      'group relative flex flex-col items-center justify-center gap-2.5 px-2 py-3.5 rounded-2xl border transition-all duration-200 text-center hover:-translate-y-0.5 hover:shadow-md',
                      page.url.split(/[?#]/)[0] === item.href
                        ? 'border-[#7045F5]/50 bg-[#7045F5]/[0.07] dark:bg-[#7045F5]/[0.14] shadow-sm'
                        : 'border-slate-200/70 dark:border-white/[0.07] bg-slate-50/70 dark:bg-white/[0.03] hover:bg-white dark:hover:bg-white/[0.07]',
                      item.hoverBorder,
                    ]"
                  >
                    <span
                      v-if="page.url.split(/[?#]/)[0] === item.href"
                      class="absolute top-2 right-2 w-1.5 h-1.5 rounded-full bg-[#7045F5] dark:bg-[#a78bfa]"
                    ></span>
                    <span :class="['w-11 h-11 rounded-[14px] flex items-center justify-center transition-transform duration-200 group-hover:scale-110 ring-1 ring-black/5 dark:ring-white/10', item.tone]">
                      <component :is="item.icon" class="w-5 h-5" :stroke-width="2.1" />
                    </span>
                    <span class="text-[11.5px] font-semibold leading-tight text-slate-700 dark:text-slate-200 group-hover:text-slate-950 dark:group-hover:text-white transition-colors">
                      {{ item.label }}
                    </span>
                  </Link>
                </div>

                <!-- Footer AI Tutor Quick Action -->
                <div class="px-3 pb-3 pt-0.5">
                  <Link
                    href="/student/ai-tutor/chat"
                    prefetch="hover"
                    cache-for="3m"
                    @pointerenter="prefetchRoute('/student/ai-tutor/chat')"
                    @click="pendingNavPath = '/student/ai-tutor/chat'; isSmartMenuOpen = false"
                    class="group flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-2xl bg-gradient-to-r from-[#7045F5]/10 via-indigo-500/10 to-violet-500/10 dark:from-[#7045F5]/20 dark:via-indigo-500/15 dark:to-violet-500/20 border border-[#7045F5]/20 dark:border-[#7045F5]/30 hover:border-[#7045F5]/50 transition-all"
                  >
                    <div class="flex items-center gap-2.5 min-w-0">
                      <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#7045F5] to-fuchsia-600 text-white flex items-center justify-center shadow-sm shadow-[#7045F5]/30 shrink-0">
                        <Bot class="w-4 h-4" :stroke-width="2.2" />
                      </span>
                      <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 dark:text-white truncate">
                          {{ currentLang === 'km' ? 'សួរជំនួយការ AI Tutor' : 'Ask AI Tutor' }}
                        </p>
                        <p class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">
                          {{ currentLang === 'km' ? 'ជួយពន្យល់មេរៀន និងឆ្លើយសំណួរ 24/7' : 'Instant study help & answers 24/7' }}
                        </p>
                      </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#7045F5] dark:text-[#b89eff] transition-transform duration-200 group-hover:translate-x-0.5 shrink-0" />
                  </Link>
                </div>
              </div>
            </transition>
          </div>

          <!-- Language -->
          <button
            type="button"
            @click="toggleLanguage"
            :class="[topbarBtn, 'flex']"
            :title="currentLang === 'km' ? 'ប្តូរទៅជាភាសាអង់គ្លេស (Switch to English)' : 'Switch to Khmer (ប្តូរទៅជាភាសាខ្មែរ)'"
          >
            <img
              :src="currentLang === 'km' ? '/images/flags/km.svg' : '/images/flags/en.svg'"
              :alt="currentLang"
              class="w-5 h-3.5 object-cover rounded-[3px] ring-1 ring-white/20"
            />
          </button>

          <!-- User Profile Dropdown Menu -->
          <div class="relative nav-dropdown-scope">
            <button
              @click.stop="toggleDropdown('profile')"
              type="button"
              :aria-expanded="isProfileOpen"
              class="flex items-center gap-2 p-1 sm:pr-2.5 rounded-full hover:bg-white/[0.08] transition-colors cursor-pointer"
            >
              <div class="relative shrink-0">
                <img
                  v-if="userAvatarUrl && !headerAvatarError"
                  :src="userAvatarUrl"
                  @error="headerAvatarError = true"
                  class="w-8 h-8 rounded-full object-cover ring-2 ring-white/25 shadow-xs"
                  alt="Avatar"
                />
                <div
                  v-else
                  class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-white text-xs shadow-xs ring-2 ring-white/25 select-none"
                  :style="{ backgroundColor: getStableAvatarBg(studentDisplayName, user.id) }"
                >
                  {{ headerUserInitial }}
                </div>
              </div>
              <span class="hidden xl:inline text-xs font-bold text-white truncate max-w-[160px]">
                {{ studentDisplayName }}
              </span>
              <svg :class="['w-3.5 h-3.5 text-white/60 transition-transform duration-200', isProfileOpen ? 'rotate-180 text-white' : '']" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <!-- Profile Account Dropdown with Multi-Account Switcher -->
            <ProfileAccountDropdown
              :user="user"
              :is-open="isProfileOpen"
              :locale="currentLang"
              role="student"
              @close="isProfileOpen = false"
              @logout="logout"
              @trigger-avatar-upload="triggerAvatarUpload(); isProfileOpen = false"
            >
              <template #links>
                <Link
                  href="/student/profile?tab=personal"
                  @click="isProfileOpen = false"
                  class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors"
                >
                  <svg class="w-4 h-4 text-purple-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                  </svg>
                  <span>{{ currentLang === 'km' ? 'ការកំណត់គណនី' : 'Profile Settings' }}</span>
                </Link>
                <Link
                  href="/student/my-courses/enrolled"
                  @click="isProfileOpen = false"
                  class="flex items-center justify-between px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors"
                >
                  <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>{{ currentLang === 'km' ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My Courses' }}</span>
                  </span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                    {{ enrolledCoursesCount }}
                  </span>
                </Link>
                <Link
                  href="/student/certificates/my-certificates"
                  @click="isProfileOpen = false"
                  class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors"
                >
                  <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.003 0H9.497m5.003 0a3 3 0 002.828-2.002l1.636-4.908A1.125 1.125 0 0017.896 6H6.104a1.125 1.125 0 00-1.068 1.465l1.636 4.908a3 3 0 002.828 2.002z" />
                  </svg>
                  <span>{{ currentLang === 'km' ? 'វិញ្ញាបនបត្ររបស់ខ្ញុំ' : 'My Certificates' }}</span>
                </Link>
              </template>
            </ProfileAccountDropdown>

            <!-- Hidden File Input for Avatar Upload -->
            <input
              ref="avatarInput"
              type="file"
              accept="image/*"
              class="hidden"
              @change="handleAvatarChange"
            />
          </div>
        </div>
      </div>
    </header>

    <!-- Global Command Search Modal (Ctrl+K) -->
    <div
      v-if="isSearchOpen"
      class="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 bg-slate-950/80 backdrop-blur-md transition-opacity"
      @click.self="isSearchOpen = false"
    >
      <div
        @click.stop
        class="nav-dropdown-scope w-full max-w-xl rounded-3xl bg-white dark:bg-[#1e1f20] border border-[#dfe3e7] dark:border-[#2d2f31] shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150"
      >
        <div class="p-4 border-b border-[#dfe3e7] dark:border-[#28292a] flex items-center gap-3">
          <svg class="w-5 h-5 text-[#0b57d0] dark:text-[#8ab4f8] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          <input
            ref="searchInputRef"
            v-model="searchQuery"
            type="text"
            @keydown.enter.prevent="handleSearchEnter"
            :placeholder="currentLang === 'km' ? 'ស្វែងរកម៉ូឌុលទាំង ១២, កម្រងសំណួរ, វគ្គសិក្សា, ការអនុវត្ត...' : 'Search all 12 modules, quizzes, courses, labs, certificates...'"
            class="w-full bg-transparent text-sm text-[#1f1f1f] dark:text-[#e3e3e3] placeholder-[#747775] dark:placeholder-[#8e918f] focus:outline-none"
          />
          <button
            v-if="searchQuery"
            type="button"
            @click="searchQuery = ''; searchInputRef?.focus()"
            class="text-xs text-[#747775] hover:text-[#1f1f1f] dark:hover:text-white px-1.5 py-0.5 rounded cursor-pointer"
          >
            ✕
          </button>
          <button type="button" @click="isSearchOpen = false" class="text-xs text-[#747775] hover:text-[#1f1f1f] dark:hover:text-white font-bold cursor-pointer">
            ESC
          </button>
        </div>

        <div class="max-h-80 overflow-y-auto custom-scrollbar p-2 space-y-1">
          <Link
            v-for="link in filteredSearchLinks"
            :key="link.name"
            :href="link.href"
            @click="isSearchOpen = false"
            class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-[#f0f4f9] dark:hover:bg-[#282a2c] text-[#444746] dark:text-[#c4c7c5] hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] transition-colors"
          >
            <div class="flex items-center gap-2.5">
              <img :src="link.iconUrl" class="w-4 h-4 object-contain" />
              <span class="text-xs font-medium">{{ link.name }}</span>
            </div>
            <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#f0f4f9] dark:bg-[#131314] text-[#747775] dark:text-[#8e918f] border border-[#dfe3e7] dark:border-[#2d2f31]">
              {{ link.category }}
            </span>
          </Link>

          <div v-if="filteredSearchLinks.length === 0" class="px-3 pt-3 pb-1 text-xs text-slate-400 dark:text-[#8e918f]">
            {{ currentLang === 'km' ? `មិនមានទំព័រត្រូវគ្នានឹង "${searchQuery.trim()}" ទេ — សាកស្វែងរកវគ្គសិក្សាខាងក្រោម` : `No page matches "${searchQuery.trim()}" — try the course search below` }}
          </div>

          <!-- Course search: opens the course catalogue filtered by the typed text -->
          <Link
            v-if="courseSearchHref"
            :href="courseSearchHref"
            data-topbar="course-search"
            @click="isSearchOpen = false"
            class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl border border-dashed border-[#dfe3e7] dark:border-[#2d2f31] hover:bg-[#f0f4f9] dark:hover:bg-[#282a2c] text-[#444746] dark:text-[#c4c7c5] hover:text-[#0b57d0] dark:hover:text-[#a8c7fa] transition-colors"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <BookOpen class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
              <span class="text-xs font-medium truncate">
                {{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា៖' : 'Search courses:' }}
                <strong class="font-bold">«{{ searchQuery.trim() }}»</strong>
              </span>
            </div>
            <span class="shrink-0 text-[10px] px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/20">
              {{ currentLang === 'km' ? 'វគ្គសិក្សា' : 'Courses' }}
            </span>
          </Link>
        </div>
      </div>
    </div>

    <!-- MAIN CONTENT WRAPPER -->
    <main :class="[isSidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-72', 'transition-all duration-250 ease-in-out min-h-[calc(100vh-64px)] pb-28 sm:pb-32']">
      <div class="px-4 sm:px-6 lg:px-8 xl:px-10 py-6 max-w-[1600px] mx-auto space-y-6">
        <slot />
      </div>
    </main>

    <!-- 24/7 AI Tutor Assistant Floating Button & Drawer -->
    <AiTutorFloatingWidget v-if="!$page.url.startsWith('/student/ai-tutor') && !$page.url.startsWith('/student/ai-path/next-course') && !$page.url.startsWith('/student/ai-path/weak-topics')" />

    <!-- Opened from the top bar menu -->
    <AiSupportModal />
    <TutorialGuideModal />

    <!-- Logout Confirmation Modal (Centered, Glassmorphic, Modern) -->
    <LogoutConfirmModal
      :show="isLogoutModalOpen"
      :user="user"
      :loading="isLoggingOut"
      :locale="currentLang"
      @close="isLogoutModalOpen = false"
      @confirm="confirmLogout"
    />
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 5px;
  height: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(148, 163, 184, 0.2);
  border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: rgba(148, 163, 184, 0.4);
}
@keyframes navShimmer {
  0% {
    transform: translateX(-100%);
  }
  100% {
    transform: translateX(300%);
  }
}
</style>
