<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { useTheme, initTheme, playNotificationSound, playClickSound, themePreference, setThemePreference, type ThemePreference } from '@/composables/useTheme'
import { useLoading } from '@/composables/useLoading'
import GlobalToast from '@/Components/GlobalToast.vue'
import GlobalLoadingOverlay from '@/Components/GlobalLoadingOverlay.vue'
import AiTutorFloatingWidget from '@/Components/AiTutorFloatingWidget.vue'
import LogoutConfirmModal from '@/Components/LogoutConfirmModal.vue'
import StudentAccountMenu from '@/Components/Student/StudentAccountMenu.vue'
import StudentBottomNav from '@/Components/Student/StudentBottomNav.vue'
import UiButton from '@/Components/UI/UiButton.vue'
import UiEmptyState from '@/Components/UI/UiEmptyState.vue'
import { tr } from '@/utils/tr'
import { latinDigits } from '@/utils/format'
import AiSupportModal from '@/Components/Student/AiSupportModal.vue'
import TutorialGuideModal from '@/Components/Student/TutorialGuideModal.vue'
import SidebarNav from '@/Components/Student/SidebarNav.vue'
import type { NavItem, NavSection, NavSubItem } from '@/Components/Student/studentNav'
import { resizeAvatarFile } from '@/composables/resizeAvatar'
import {
  Menu, PanelLeftClose, PanelLeftOpen, Sun, Moon, Wifi, WifiOff, RefreshCw, Search, CalendarDays, BookOpen,
  TrendingUp, LayoutGrid, ChevronDown, ChevronRight, Bot, PlayCircle, Compass, ClipboardCheck, Award,
  MessageSquare, FileText, Sparkles, UserRound, Bell, X,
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

// Known before the first paint, so a narrow menu never flashes wide. This device's last choice comes
// first: a prefetched page can still carry the preference from before the student changed it.
const readSidebarCollapsed = (): boolean => {
  const local = typeof window !== 'undefined' ? localStorage.getItem('elms_student_sidebar_collapsed') : null
  return local !== null ? local === 'true' : userPrefs.value.sidebar_collapsed === true
}
const isSidebarCollapsed = ref(readSidebarCollapsed())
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

// AI Tutor quick chat: opened from a row at the foot of the sidebar instead of a floating button,
// so nothing floats over the page. Not offered on the AI Tutor pages themselves.
const aiQuickChatEnabled = computed(() => {
  const url = page.url || ''
  return !url.startsWith('/student/ai-tutor') && !url.startsWith('/student/ai-path/next-course') && !url.startsWith('/student/ai-path/weak-topics')
})
const aiSidebarAction = computed(() => (aiQuickChatEnabled.value ? { label: tr('shell.aiQuickChat'), glyph: 'chat-circle-dots' as const } : null))
const openAiQuickChat = () => {
  sidebarOpen.value = false
  window.dispatchEvent(new CustomEvent('open-ai-tutor'))
}

// Profile menu: Light / Dark / System, kept on this device and in the account preferences.
const onSetTheme = (pref: ThemePreference) => {
  setThemePreference(pref)
  saveUserPreferences({ theme: pref })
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

const setLanguage = (code: 'km' | 'en') => {
  if (code !== currentLang.value) toggleLanguage()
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
// Round icon buttons and pills on the navy top bar.
// (No display class here: callers add 'flex' or 'hidden sm:flex'.)
const topbarBtn = 'relative w-10 h-10 shrink-0 rounded-full bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 hover:border-white/[0.16] items-center justify-center transition-colors cursor-pointer active:scale-95 focus-visible:outline-white/50!'
const topbarPill = 'h-10 px-3.5 rounded-full bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 hover:border-white/[0.16] text-white text-xs font-semibold items-center gap-2 transition-colors whitespace-nowrap cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'
// Icon buttons inside the grouped tool capsule (no own background until hovered).
const topbarToolBtn = 'relative w-8 h-8 shrink-0 rounded-full items-center justify-center hover:bg-white/[0.1] transition-colors cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'
// Dropdown panels under the top bar, and its 44px icon buttons (tokens only).
const topbarPanel = 'rounded-card bg-surface border border-border shadow-overlay overflow-hidden z-50 text-fg'
const iconBtn = 'relative inline-flex items-center justify-center w-11 h-11 shrink-0 rounded-control text-fg-secondary hover:bg-hover hover:text-fg cursor-pointer focus-visible:outline-2 focus-visible:outline-primary'
const notifBtnRef = ref<HTMLButtonElement | null>(null)
const profileBtnRef = ref<HTMLButtonElement | null>(null)

// The term comes with the Dashboard's props; other pages do not send it.
const accountTerm = computed<string | null>(() => {
  const term = (page.props as any).academicTerm
  if (!term) return null
  return (currentLang.value === 'km' ? term.km : term.en) || null
})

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
      tone: 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
      hoverBorder: 'hover:border-sky-300/80 dark:hover:border-sky-500/40',
      label: km ? 'ស្វែងរកវគ្គ' : 'Browse',
    },
    {
      href: '/student/my-courses/enrolled',
      icon: BookOpen,
      tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
      hoverBorder: 'hover:border-emerald-300/80 dark:hover:border-emerald-500/40',
      label: km ? 'វគ្គរបស់ខ្ញុំ' : 'My courses',
    },
    {
      href: '/student/content',
      icon: FileText,
      tone: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
      hoverBorder: 'hover:border-indigo-300/80 dark:hover:border-indigo-500/40',
      label: km ? 'ឯកសារមេរៀន' : 'Materials',
    },
    {
      href: '/student/quizzes/scores',
      icon: ClipboardCheck,
      tone: 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
      hoverBorder: 'hover:border-amber-300/80 dark:hover:border-amber-500/40',
      label: km ? 'ពិន្ទុ Quiz' : 'Quiz scores',
    },
    {
      href: '/student/progress/learning-time',
      icon: TrendingUp,
      tone: 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
      hoverBorder: 'hover:border-violet-300/80 dark:hover:border-violet-500/40',
      label: km ? 'វឌ្ឍនភាព' : 'Progress',
    },
    {
      href: '/student/calendar',
      icon: CalendarDays,
      tone: 'bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-300',
      hoverBorder: 'hover:border-orange-300/80 dark:hover:border-orange-500/40',
      label: km ? 'ប្រតិទិន' : 'Calendar',
    },
    {
      href: '/student/certificates/my-certificates',
      icon: Award,
      tone: 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
      hoverBorder: 'hover:border-rose-300/80 dark:hover:border-rose-500/40',
      label: km ? 'វិញ្ញាបនបត្រ' : 'Certificates',
    },
    {
      href: '/student/discussions',
      icon: MessageSquare,
      tone: 'bg-cyan-50 text-cyan-600 dark:bg-cyan-500/15 dark:text-cyan-300',
      hoverBorder: 'hover:border-cyan-300/80 dark:hover:border-cyan-500/40',
      label: km ? 'ការពិភាក្សា' : 'Discussions',
    },
    {
      href: '/student/profile',
      icon: UserRound,
      tone: 'bg-slate-100 text-slate-600 dark:bg-white/[0.08] dark:text-slate-300',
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
    // Give focus back to the button that opened the menu.
    const opener = isProfileOpen.value ? profileBtnRef.value : isNotificationOpen.value ? notifBtnRef.value : null
    closeAllDropdowns()
    opener?.focus()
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
      { name: 'Browse Courses', khName: 'ស្វែងរកវគ្គសិក្សា', href: '/student/browse', icon: 'magnifying-glass' },
      { name: 'Current Courses', khName: 'វគ្គសិក្សាបច្ចុប្បន្ន', href: '/student/my-courses/enrolled', icon: 'books' },
      { name: 'Course Learning Room', khName: 'បន្ទប់រៀនវគ្គសិក្សា', href: '/student/my-courses/current', icon: 'monitor-play' },
      { name: 'Learning Progress', khName: 'វឌ្ឍនភាពការសិក្សា', href: '/student/progress/learning-time', icon: 'chart-line-up' },
      { name: 'Learning Materials', khName: 'ឯកសារមេរៀន', href: '/student/content', icon: 'folder-open' },
    ]
  },
  {
    key: 'assessment',
    name: 'Assessment',
    khName: 'ការវាយតម្លៃ',
    children: [
      { name: 'Quizzes', khName: 'កម្រងសំណួរ', href: '/student/quizzes/practice', icon: 'question' },
      { name: 'Assignments', khName: 'កិច្ចការ', href: '/student/quizzes/assignments', icon: 'note-pencil' },
      { name: 'My Results', khName: 'លទ្ធផលរបស់ខ្ញុំ', href: '/student/quizzes/scores', icon: 'trophy' },
    ]
  },
  {
    key: 'aiLearning',
    name: 'AI Learning',
    khName: 'ការរៀនជាមួយ AI',
    children: [
      { name: 'AI Recommendations', khName: 'ការណែនាំពី AI', href: '/student/ai-path/recommended', icon: 'lightbulb' },
    ]
  },
  {
    key: 'calendar',
    name: 'Calendar & Schedule',
    khName: 'កាលវិភាគ & ប្រតិទិន',
    children: [
      { name: 'Class Schedule', khName: 'កាលវិភាគរៀនផ្ទាល់', href: '/student/calendar/live-class', icon: 'video-camera' },
      { name: 'Assignment Deadlines', khName: 'ថ្ងៃផុតកំណត់កិច្ចការ', href: '/student/calendar/assignment-due', icon: 'hourglass-medium' },
      { name: 'Upcoming Activities', khName: 'សកម្មភាពខាងមុខ', href: '/student/calendar/upcoming-quiz', icon: 'flag' },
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
      { name: 'Announcements', khName: 'សេចក្តីប្រកាស', href: '/student/notifications/announcements', icon: 'megaphone' },
      { name: 'Messages', khName: 'សារ', href: '/student/discussions', icon: 'chat-circle-dots' },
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
        badge: count > 0 ? (count > 99 ? '99+' : String(count)) : undefined
      }
    }
    return item
  })
})

// Sidebar groups, set apart by a hairline; the label is read out by screen readers (unknown keys fall into "More").
const NAV_SECTION_OF: Record<string, string> = {
  dashboard: 'overview',
  myLearning: 'learning',
  assessment: 'learning',
  aiLearning: 'learning',
  calendar: 'learning',
  notifications: 'updates',
  communication: 'updates',
  profile: 'account',
}
// Stays at the foot of the sidebar, outside the scrolling list. Signing out is in the top bar account menu.
const PINNED_NAV_KEY = 'settings'
const pinnedNavItems = computed<NavItem[]>(() => sidebarNavItems.value.filter(item => item.key === PINNED_NAV_KEY))
const NAV_SECTION_LABELS: Record<string, { km: string; en: string }> = {
  overview: { km: 'ទូទៅ', en: 'Overview' },
  learning: { km: 'ការសិក្សា', en: 'Learning' },
  updates: { km: 'ដំណឹង និងសារ', en: 'Updates' },
  account: { km: 'គណនី', en: 'Account' },
  more: { km: 'ផ្សេងៗ', en: 'More' },
}
const sidebarSections = computed<NavSection[]>(() => {
  const km = currentLang.value === 'km'
  const sections: NavSection[] = []
  for (const item of sidebarNavItems.value) {
    if (item.key === PINNED_NAV_KEY) continue
    const key = NAV_SECTION_OF[item.key] || 'more'
    const last = sections[sections.length - 1]
    if (last && last.key === key) last.items.push(item)
    else sections.push({ key, label: km ? NAV_SECTION_LABELS[key].km : NAV_SECTION_LABELS[key].en, items: [item] })
  }
  return sections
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

const toggleModule = (key: string, e?: MouseEvent) => {
  if (e && e.detail > 0) {
    ;(e.currentTarget as HTMLElement | null)?.blur()
  }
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
  <!-- Navigation progress: a thin primary line -->
  <div
    v-if="isNavLoading"
    class="fixed top-0 inset-x-0 h-0.5 z-[100] overflow-hidden bg-primary-soft pointer-events-none"
    aria-hidden="true"
  >
    <div class="h-full w-1/2 bg-primary animate-[navShimmer_0.9s_ease-in-out_infinite]"></div>
  </div>
  <a
    href="#main"
    class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[101] focus:px-4 focus:py-2 focus:rounded-control focus:bg-surface focus:text-fg focus:shadow-overlay focus:outline-2 focus:outline-primary"
  >{{ tr('shell.skipToContent') }}</a>

  <div class="ds-scope min-h-screen bg-bg text-fg notranslate" translate="no">
    <!-- Desktop sidebar: 264px, collapsible to 72px (names show as tooltips) -->
    <aside
      style="view-transition-name: student-sidebar;"
      :aria-label="tr('shell.sidebar')"
      :class="[isSidebarCollapsed ? 'w-[72px] overflow-visible' : 'w-[264px]', 'fixed inset-y-0 left-0 z-50 hidden lg:flex flex-col bg-sidebar border-r border-border']"
    >
      <div :class="[isSidebarCollapsed ? 'justify-center px-2' : 'px-4', 'flex h-16 shrink-0 items-center border-b border-border']">
        <button
          v-if="isSidebarCollapsed"
          type="button"
          :title="tr('shell.expandSidebar')"
          :aria-label="tr('shell.expandSidebar')"
          class="flex items-center justify-center w-11 h-11 rounded-control hover:bg-hover cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
          @click="toggleSidebarCollapse"
        >
          <img :src="logoUrl" alt="" class="w-9 h-9 rounded-full object-cover" />
        </button>
        <Link
          v-else
          href="/student/dashboard"
          class="flex items-center gap-3 min-w-0 rounded-control py-1 focus-visible:outline-2 focus-visible:outline-primary"
        >
          <img :src="logoUrl" alt="" class="w-9 h-9 rounded-full object-cover shrink-0" />
          <span class="min-w-0">
            <span class="block text-label font-semibold text-fg leading-[1.5] truncate">{{ tr('shell.brand') }}</span>
            <span class="block text-caption text-fg-muted leading-[1.5] truncate">{{ tr('shell.brandSub') }}</span>
          </span>
        </Link>
      </div>

      <SidebarNav
        id="desktop"
        :sections="sidebarSections"
        :pinned="pinnedNavItems"
        :action="aiSidebarAction"
        :lang="currentLang"
        :expanded="expandedModules"
        :collapsed="isSidebarCollapsed"
        :is-direct-active="isDirectActive"
        :is-sub-active="isSubActive"
        @go="pendingNavPath = $event"
        @toggle="toggleModule"
        @peek="prefetchRoute"
        @action="openAiQuickChat"
        @peek-module="prefetchModuleChildren"
      />
    </aside>

    <!-- Drawer on phones and tablets -->
    <Transition
      enter-active-class="transition-opacity duration-200 ease-ds"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-150 ease-ds"
      leave-to-class="opacity-0"
    >
      <div v-if="sidebarOpen" class="fixed inset-0 bg-scrim z-[60] lg:hidden" aria-hidden="true" @click="sidebarOpen = false"></div>
    </Transition>

    <aside
      :aria-label="tr('shell.sidebar')"
      :aria-hidden="!sidebarOpen"
      :inert="!sidebarOpen || undefined"
      :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
        'nav-motion fixed inset-y-0 left-0 z-[60] w-[19rem] max-w-[86vw] bg-sidebar border-r border-border flex flex-col lg:hidden transition-transform duration-200 ease-ds motion-reduce:transition-none',
      ]"
    >
      <div class="h-16 px-4 flex items-center justify-between gap-3 border-b border-border shrink-0">
        <Link href="/student/dashboard" class="flex items-center gap-3 min-w-0 rounded-control focus-visible:outline-2 focus-visible:outline-primary" @click="sidebarOpen = false">
          <img :src="logoUrl" alt="" loading="lazy" decoding="async" class="w-9 h-9 rounded-full object-cover shrink-0" />
          <span class="min-w-0">
            <span class="block text-label font-semibold text-fg leading-[1.5] truncate">{{ tr('shell.brand') }}</span>
            <span class="block text-caption text-fg-muted leading-[1.5] truncate">{{ tr('shell.brandSub') }}</span>
          </span>
        </Link>
        <button
          type="button"
          :aria-label="tr('shell.closeMenu')"
          :class="iconBtn"
          @click="sidebarOpen = false"
        >
          <X class="w-5 h-5" aria-hidden="true" />
        </button>
      </div>

      <SidebarNav
        id="drawer"
        :sections="sidebarSections"
        :pinned="pinnedNavItems"
        :action="aiSidebarAction"
        :lang="currentLang"
        :expanded="expandedModules"
        :is-direct-active="isDirectActive"
        :is-sub-active="isSubActive"
        @go="pendingNavPath = $event; sidebarOpen = false"
        @toggle="toggleModule"
        @action="openAiQuickChat"
      />
    </aside>

    <!-- TOP BAR: sidebar toggle, search, notifications, profile. Connection status only when offline. -->
    <header
      style="view-transition-name: student-topbar;"
      :class="[isSidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-[264px]', 'sticky top-0 z-40 bg-topbar border-b border-border']"
    >
      <div class="flex h-16 items-center gap-2 sm:gap-3 px-3 md:px-6 lg:px-8">
        <button
          type="button"
          data-topbar="menu"
          :class="iconBtn"
          :title="topbarMenuLabel"
          :aria-label="topbarMenuLabel"
          :aria-expanded="isLgScreen ? !isSidebarCollapsed : sidebarOpen"
          @click.stop="onTopbarMenuClick"
        >
          <Menu class="w-5 h-5 lg:hidden" :stroke-width="2.1" aria-hidden="true" />
          <PanelLeftOpen v-if="isSidebarCollapsed" class="hidden lg:block w-5 h-5" :stroke-width="2.1" aria-hidden="true" />
          <PanelLeftClose v-else class="hidden lg:block w-5 h-5" :stroke-width="2.1" aria-hidden="true" />
        </button>

        <button
          type="button"
          data-topbar="search"
          class="flex-1 min-w-0 md:flex-none md:w-full md:max-w-md flex items-center gap-2.5 h-11 pl-3 pr-2 rounded-control bg-surface-2 hover:bg-hover border border-transparent hover:border-border text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
          :aria-label="tr('shell.searchShortcut')"
          aria-haspopup="dialog"
          @click.stop="toggleDropdown('search')"
        >
          <Search class="w-[18px] h-[18px] text-fg-muted shrink-0" :stroke-width="2.2" aria-hidden="true" />
          <span class="flex-1 min-w-0 truncate text-label text-fg-muted">{{ tr('shell.searchPlaceholder') }}</span>
          <kbd class="hidden lg:inline-flex items-center h-7 px-2 rounded-[6px] bg-surface border border-border text-caption font-medium text-fg-muted shrink-0">Ctrl K</kbd>
        </button>

        <div class="ml-auto flex items-center gap-1 sm:gap-2 shrink-0">
          <!-- Offline only -->
          <div v-if="!isOnline" class="relative nav-dropdown-scope">
            <button
              type="button"
              data-topbar="connection"
              class="inline-flex items-center gap-1.5 h-11 px-3 rounded-control bg-danger-soft text-danger text-caption font-semibold cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
              :aria-expanded="isStatusOpen"
              aria-haspopup="dialog"
              :aria-label="tr('shell.offline')"
              @click.stop="toggleConnectionPanel"
            >
              <WifiOff class="w-4 h-4" :stroke-width="2.4" aria-hidden="true" />
              <span class="hidden sm:inline">{{ tr('shell.offline') }}</span>
            </button>
            <Transition
              enter-active-class="transition duration-150 ease-ds"
              enter-from-class="opacity-0 -translate-y-1"
              leave-active-class="transition duration-150 ease-ds"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <div
                v-if="isStatusOpen"
                role="dialog"
                data-topbar="connection-panel"
                :aria-label="tr('shell.offline')"
                :class="[topbarPanel, 'absolute right-0 mt-2 w-72 p-4']"
                @click.stop
              >
                <p class="text-label font-semibold text-fg">{{ tr('shell.offline') }}</p>
                <p class="mt-1 text-caption text-fg-muted">{{ tr('shell.offlineHint') }}</p>
                <p v-if="connection.ok === false" class="mt-2 text-caption text-danger">{{ tr('shell.serverUnreachable') }}</p>
                <UiButton class="mt-3" size="sm" block :icon="RefreshCw" :loading="connection.checking" @click="checkConnection">{{ tr('shell.checkAgain') }}</UiButton>
              </div>
            </Transition>
          </div>

          <!-- Notifications -->
          <div class="relative nav-dropdown-scope">
            <button
              ref="notifBtnRef"
              type="button"
              data-topbar="notifications"
              :class="[iconBtn, isNotificationOpen ? 'bg-hover text-fg' : '']"
              :aria-expanded="isNotificationOpen"
              aria-haspopup="dialog"
              :aria-label="unreadNotificationsCount > 0 ? tr('shell.notificationsUnread', { count: unreadNotificationsCount }) : tr('shell.notifications')"
              :title="tr('shell.notifications')"
              @click.stop="handleNotificationToggle"
            >
              <Bell class="w-5 h-5" :stroke-width="2.1" aria-hidden="true" />
              <span
                v-if="unreadNotificationsCount > 0"
                class="absolute top-1 right-1 min-w-5 h-5 px-1 flex items-center justify-center rounded-full bg-danger text-on-primary text-[11px] font-semibold leading-none tabular-nums ring-2 ring-topbar pointer-events-none"
                aria-hidden="true"
              >{{ unreadNotificationsCount > 99 ? '99+' : unreadNotificationsCount }}</span>
            </button>

            <Transition
              enter-active-class="transition duration-150 ease-ds"
              enter-from-class="opacity-0 -translate-y-1"
              leave-active-class="transition duration-150 ease-ds"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <div
                v-if="isNotificationOpen"
                role="dialog"
                data-topbar="notifications-panel"
                :aria-label="tr('shell.notifications')"
                :class="[topbarPanel, 'fixed left-3 right-3 top-[68px] sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[24rem]']"
                @click.stop
                @keydown.esc.stop="closeAllDropdowns(); notifBtnRef?.focus()"
              >
                <div class="px-4 pt-3.5 pb-2 flex items-center justify-between gap-3">
                  <h2 class="text-label font-semibold text-fg truncate">{{ tr('shell.notifications') }}</h2>
                  <button
                    v-if="unreadNotificationsCount > 0"
                    type="button"
                    class="shrink-0 min-h-9 px-2 -mr-2 rounded-control text-caption font-semibold text-primary hover:bg-hover cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
                    @click="markAllAsRead"
                  >{{ tr('shell.markAllRead') }}</button>
                </div>

                <div class="mx-4 mb-2 p-1 flex gap-1 rounded-control bg-surface-2" role="tablist" :aria-label="tr('shell.notifications')">
                  <button
                    v-for="tab in (['all', 'unread'] as const)"
                    :key="tab"
                    type="button"
                    role="tab"
                    :aria-selected="notifTab === tab"
                    :class="[
                      notifTab === tab ? 'bg-surface text-fg shadow-card' : 'text-fg-secondary hover:text-fg',
                      'flex-1 min-h-9 rounded-[6px] text-caption font-medium cursor-pointer focus-visible:outline-2 focus-visible:outline-primary',
                    ]"
                    @click="notifTab = tab"
                  >
                    {{ tab === 'all' ? tr('shell.all') : tr('shell.unread') }}
                    <span class="tabular-nums text-fg-muted">({{ tab === 'all' ? notifications.length : unreadNotificationsCount }})</span>
                  </button>
                </div>

                <div class="max-h-[22rem] overflow-y-auto custom-scrollbar px-2 pb-2 space-y-0.5">
                  <button
                    v-for="item in filteredNotifications"
                    :key="item.id"
                    type="button"
                    class="w-full flex items-start gap-3 p-2.5 rounded-control text-left hover:bg-hover cursor-pointer focus-visible:outline-2 focus-visible:outline-primary focus-visible:-outline-offset-2"
                    @click="handleNotificationItemClick(item)"
                  >
                    <span class="w-9 h-9 rounded-control flex items-center justify-center shrink-0 bg-surface-2 text-fg-secondary" aria-hidden="true">
                      <Bot v-if="item.type === 'ai'" class="w-4 h-4" />
                      <BookOpen v-else-if="item.type === 'lesson'" class="w-4 h-4" />
                      <ClipboardCheck v-else-if="item.type === 'quiz'" class="w-4 h-4" />
                      <Bell v-else class="w-4 h-4" />
                    </span>
                    <span class="flex-1 min-w-0">
                      <span class="flex items-start justify-between gap-2">
                        <span :class="[item.read ? 'font-medium text-fg-secondary' : 'font-semibold text-fg', 'text-label leading-[1.5] line-clamp-1']">{{ getNotifTitle(item) }}</span>
                        <span class="text-caption text-fg-muted whitespace-nowrap shrink-0">{{ getNotifTime(item) }}</span>
                      </span>
                      <span class="block text-caption text-fg-muted line-clamp-2">{{ getNotifDesc(item) }}</span>
                    </span>
                    <span v-if="!item.read" class="w-2 h-2 rounded-full bg-primary shrink-0 mt-2" aria-hidden="true"></span>
                    <span v-if="!item.read" class="sr-only">{{ tr('shell.unread') }}</span>
                  </button>

                  <UiEmptyState
                    v-if="filteredNotifications.length === 0"
                    compact
                    :icon="Bell"
                    :title="tr('shell.noNotifications')"
                    :description="tr('shell.noNotificationsHint')"
                  />
                </div>

                <div class="p-2 border-t border-border">
                  <Link
                    href="/student/notifications"
                    class="flex items-center justify-center gap-1.5 min-h-10 rounded-control text-caption font-semibold text-primary hover:bg-hover focus-visible:outline-2 focus-visible:outline-primary"
                    @click="isNotificationOpen = false"
                  >
                    {{ tr('shell.viewAllNotifications') }}
                    <ChevronRight class="w-4 h-4" aria-hidden="true" />
                  </Link>
                </div>
              </div>
            </Transition>
          </div>

          <!-- Profile: language, appearance, term and help live in this menu -->
          <div class="relative nav-dropdown-scope">
            <button
              ref="profileBtnRef"
              type="button"
              data-topbar="profile"
              :aria-expanded="isProfileOpen"
              aria-haspopup="dialog"
              :aria-label="tr('shell.account')"
              :class="[
                isProfileOpen ? 'bg-hover' : 'hover:bg-hover',
                'flex items-center gap-2 h-11 pl-1 pr-1 xl:pr-2 rounded-full cursor-pointer focus-visible:outline-2 focus-visible:outline-primary',
              ]"
              @click.stop="toggleDropdown('profile')"
            >
              <img
                v-if="userAvatarUrl && !headerAvatarError"
                :src="userAvatarUrl"
                class="w-9 h-9 rounded-full object-cover shrink-0"
                alt=""
                @error="headerAvatarError = true"
              />
              <span v-else class="w-9 h-9 rounded-full flex items-center justify-center text-caption font-semibold bg-primary-soft text-primary shrink-0 select-none" aria-hidden="true">{{ headerUserInitial }}</span>
              <span class="hidden xl:block min-w-0 text-left">
                <span class="block text-caption font-semibold text-fg leading-[1.5] truncate max-w-[140px]">{{ studentDisplayName }}</span>
              </span>
              <ChevronDown :class="['hidden sm:block w-4 h-4 shrink-0 text-fg-muted', isProfileOpen ? 'rotate-180' : '']" aria-hidden="true" />
            </button>

            <StudentAccountMenu
              :open="isProfileOpen"
              :name="studentDisplayName"
              :student-id="String(studentId)"
              :program="studentMajor !== '—' ? studentMajor : undefined"
              :avatar-url="userAvatarUrl"
              :initials="headerUserInitial"
              :term="accountTerm"
              :lang="currentLang === 'km' ? 'km' : 'en'"
              :theme="themePreference"
              :enrolled-count="enrolledCoursesCount"
              @close="isProfileOpen = false; profileBtnRef?.focus()"
              @set-lang="setLanguage"
              @set-theme="onSetTheme"
              @change-photo="triggerAvatarUpload(); isProfileOpen = false"
              @ai-support="openAiSupport"
              @tutorial="openTutorial"
              @logout="isProfileOpen = false; logout()"
            />
          </div>
        </div>
      </div>
      <p class="sr-only" aria-live="polite">{{ isOnline ? '' : tr('shell.offlineHint') }}</p>
    </header>

    <input ref="avatarInput" type="file" accept="image/*" class="hidden" @change="handleAvatarChange" />

    <!-- Search (Ctrl K) -->
    <div
      v-if="isSearchOpen"
      class="fixed inset-0 z-[70] flex items-start justify-center pt-[10vh] px-4 bg-scrim"
      @click.self="isSearchOpen = false"
    >
      <div
        role="dialog"
        aria-modal="true"
        :aria-label="tr('shell.search')"
        class="nav-dropdown-scope w-full max-w-xl rounded-card bg-surface border border-border shadow-overlay overflow-hidden"
        @click.stop
      >
        <div class="h-14 px-4 flex items-center gap-3 border-b border-border">
          <Search class="w-5 h-5 text-fg-muted shrink-0" aria-hidden="true" />
          <input
            ref="searchInputRef"
            v-model="searchQuery"
            type="search"
            :placeholder="tr('shell.searchPlaceholder')"
            :aria-label="tr('shell.search')"
            class="flex-1 min-w-0 h-full bg-transparent text-body text-fg placeholder:text-fg-muted outline-none"
            @keydown.enter.prevent="handleSearchEnter"
          />
          <button
            type="button"
            class="shrink-0 h-8 px-2 rounded-[6px] border border-border text-caption font-medium text-fg-muted hover:text-fg cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
            :aria-label="tr('shell.closeSearch')"
            @click="isSearchOpen = false"
          >Esc</button>
        </div>

        <ul class="max-h-80 overflow-y-auto custom-scrollbar p-2 space-y-0.5" role="list">
          <li v-for="link in filteredSearchLinks" :key="link.name">
            <Link
              :href="link.href"
              class="flex items-center justify-between gap-3 min-h-11 px-3 rounded-control text-fg-secondary hover:bg-hover hover:text-fg focus-visible:outline-2 focus-visible:outline-primary focus-visible:-outline-offset-2"
              @click="isSearchOpen = false"
            >
              <span class="flex items-center gap-2.5 min-w-0">
                <img :src="link.iconUrl" alt="" class="w-4 h-4 object-contain shrink-0" />
                <span class="text-label truncate">{{ latinDigits(link.name) }}</span>
              </span>
              <span class="shrink-0 text-caption text-fg-muted">{{ link.category }}</span>
            </Link>
          </li>
          <li v-if="filteredSearchLinks.length === 0" class="px-3 pt-3 pb-1 text-caption text-fg-muted">
            {{ tr('shell.noPageMatch', { q: searchQuery.trim() }) }}
          </li>
          <li v-if="courseSearchHref">
            <Link
              :href="courseSearchHref"
              data-topbar="course-search"
              class="flex items-center justify-between gap-3 min-h-11 px-3 rounded-control border border-dashed border-border-strong text-fg-secondary hover:bg-hover hover:text-fg focus-visible:outline-2 focus-visible:outline-primary"
              @click="isSearchOpen = false"
            >
              <span class="flex items-center gap-2.5 min-w-0">
                <BookOpen class="w-4 h-4 text-primary shrink-0" aria-hidden="true" />
                <span class="text-label truncate">{{ tr('shell.searchCourses') }} <strong class="font-semibold text-fg">«{{ searchQuery.trim() }}»</strong></span>
              </span>
              <span class="shrink-0 text-caption text-fg-muted">{{ tr('shell.courses') }}</span>
            </Link>
          </li>
        </ul>
      </div>
    </div>

    <!-- MAIN CONTENT: 16 / 24 / 32 px gutters, max 1440px. Bottom room keeps the last row clear of the
         bottom navigation (phones, tablets) and of the AI button (desktop). -->
    <main
      id="main"
      tabindex="-1"
      :class="[isSidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-[264px]', 'min-h-[calc(100vh-64px)] pb-[calc(88px+env(safe-area-inset-bottom))] lg:pb-10 outline-none']"
    >
      <div class="px-4 md:px-6 lg:px-8 py-5 md:py-6 max-w-page mx-auto space-y-6">
        <slot />
      </div>
    </main>

    <StudentBottomNav />

    <!-- AI Tutor button and drawer (desktop; phones and tablets reach the tutor from the bottom navigation) -->
    <AiTutorFloatingWidget v-if="aiQuickChatEnabled" />

    <AiSupportModal />
    <TutorialGuideModal />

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
/* Keep sidebar controls completely free of harsh border boxes on click; soft tint on keyboard focus */
.sidebar-nav-item:focus {
  outline: none !important;
}
.sidebar-nav-item:focus-visible {
  outline: none !important;
  background-color: rgba(255, 255, 255, 0.08);
}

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
