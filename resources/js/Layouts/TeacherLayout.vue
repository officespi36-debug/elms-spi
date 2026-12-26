<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { useTheme, initTheme, playNotificationSound, playClickSound } from '@/composables/useTheme'
import { useLoading } from '@/composables/useLoading'
import GlobalToast from '@/Components/GlobalToast.vue'
import GlobalLoadingOverlay from '@/Components/GlobalLoadingOverlay.vue'
import OfficialVerifiedBadge from '@/Components/OfficialVerifiedBadge.vue'
import LogoutConfirmModal from '@/Components/LogoutConfirmModal.vue'
import ProfileAccountDropdown from '@/Components/ProfileAccountDropdown.vue'
import SidebarNav from '@/Components/Student/SidebarNav.vue'
import { TEACHER_NAV, teacherKeyOf, teacherNavFor, teacherPageOf, teacherPagesFor } from '@/Components/Teacher/teacherNav'
import { useTeacherInbox } from '@/composables/useTeacherInbox'
import { Search, X } from 'lucide-vue-next'
import { resizeAvatarFile } from '@/composables/resizeAvatar'

const { isDark, toggleTheme } = useTheme()
const { showLoading, hideLoading } = useLoading()

const logoUrl = '/images/logo.png'
const actionBtnIcon = '/images/actions/action-button.svg'
const onlineIconUrl = '/images/nav/online.svg'
const offlineIconUrl = '/images/nav/offline.svg'

const props = defineProps<{ title?: string }>()

const page = usePage<any>()
const user = computed(() => page.props.auth?.user || {})

const teacherDisplayName = computed(() => {
  const raw = user.value?.name || 'Teacher Sophea'
  if (raw.toLowerCase() === 'sophea teacher') return 'Teacher Sophea'
  return raw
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

// Every page mounts its own layout, so the narrow menu is remembered on this device.
const COLLAPSED_KEY = 'elms_teacher_sidebar_collapsed'
const isSidebarCollapsed = ref(typeof window !== 'undefined' && localStorage.getItem(COLLAPSED_KEY) === 'true')
const sidebarOpen = ref(false)

const toggleSidebarCollapse = () => {
  isSidebarCollapsed.value = !isSidebarCollapsed.value
  try { localStorage.setItem(COLLAPSED_KEY, String(isSidebarCollapsed.value)) } catch {}
}

// Keyboard focus moves into the drawer, stays there while it is open, and returns to the menu button.
const drawer = ref<HTMLElement | null>(null)
watch(sidebarOpen, async (isOpen) => {
  const inside = drawer.value?.contains(document.activeElement)
  await nextTick()
  if (isOpen) drawer.value?.querySelector<HTMLElement>('[data-drawer-close]')?.focus()
  else if (inside) document.querySelector<HTMLElement>('[data-topbar="menu"]')?.focus()
})
const keepFocusInDrawer = (event: KeyboardEvent) => {
  const stops = [...(drawer.value?.querySelectorAll<HTMLElement>('a[href], button:not([disabled])') ?? [])].filter(el => !el.closest('[inert]'))
  const edge = event.shiftKey ? stops[0] : stops[stops.length - 1]
  if (document.activeElement !== edge) return
  event.preventDefault()
  ;(event.shiftKey ? stops[stops.length - 1] : stops[0])?.focus()
}

// --- Top Navbar State & Dropdown Logic ---
const searchQuery = ref('')
const isSearchOpen = ref(false)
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
const manualStatusOverride = ref<boolean | null>(null)

const updateOnlineStatus = () => {
  if (manualStatusOverride.value !== null) {
    isOnline.value = manualStatusOverride.value
  } else {
    isOnline.value = window.navigator.onLine
  }
}

const setStatusMode = (online: boolean) => {
  manualStatusOverride.value = online
  isOnline.value = online
  isStatusOpen.value = false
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

const closeAllDropdowns = () => {
  isSearchOpen.value = false
  isNotificationOpen.value = false
  isProfileOpen.value = false
  isQuickActionOpen.value = false
  isLangOpen.value = false
  isStatusOpen.value = false
}

const toggleDropdown = (target: 'search' | 'notification' | 'profile' | 'quick' | 'lang' | 'status') => {
  const current = target === 'search' ? isSearchOpen.value
    : target === 'notification' ? isNotificationOpen.value
    : target === 'profile' ? isProfileOpen.value
    : target === 'quick' ? isQuickActionOpen.value
    : target === 'lang' ? isLangOpen.value
    : isStatusOpen.value

  closeAllDropdowns()

  if (target === 'search') isSearchOpen.value = !current
  else if (target === 'notification') isNotificationOpen.value = !current
  else if (target === 'profile') isProfileOpen.value = !current
  else if (target === 'quick') isQuickActionOpen.value = !current
  else if (target === 'lang') isLangOpen.value = !current
  else if (target === 'status') isStatusOpen.value = !current
}

const handleKeydown = (e: KeyboardEvent) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    toggleDropdown('search')
  } else if (e.key === 'Escape') {
    closeAllDropdowns()
    sidebarOpen.value = false
  }
}

// Dynamic Breadcrumb & Page Title
const currentBreadcrumb = computed(() => {
  const url = page.url
  const prefix = currentLang.value === 'km' ? 'គ្រូបង្រៀន' : 'Teacher'
  if (url.startsWith('/teacher/dashboard')) return [prefix, currentLang.value === 'km' ? 'ផ្ទាំងគ្រប់គ្រង' : 'Dashboard']
  if (url.startsWith('/teacher/courses')) return [prefix, currentLang.value === 'km' ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My Courses']
  if (url.startsWith('/teacher/content')) return [prefix, currentLang.value === 'km' ? 'ការចែកចាយមាតិកា' : 'Content Delivery Module']
  if (url.startsWith('/teacher/quizzes') || url.startsWith('/teacher/assessment')) return [prefix, currentLang.value === 'km' ? 'កម្រងសំណួរ & ការវាយតម្លៃ' : 'Quiz & Assessment Module']
  if (url.startsWith('/teacher/students')) return [prefix, currentLang.value === 'km' ? 'ការគ្រប់គ្រងសិស្ស' : 'Students']
  if (url.startsWith('/teacher/progress')) return [prefix, currentLang.value === 'km' ? 'តាមដានវឌ្ឍនភាព' : 'Progress Tracking Module']
  if (url.startsWith('/teacher/reports')) return [prefix, currentLang.value === 'km' ? 'របាយការណ៍ & ស្ថិតិ' : 'Reports Module']
  if (url.startsWith('/teacher/discussions') || url.startsWith('/teacher/discussion')) return [prefix, currentLang.value === 'km' ? 'ការពិភាក្សា & សេចក្តីប្រកាស' : 'Discussion & Announcements']
  if (url.startsWith('/teacher/calendar')) return [prefix, currentLang.value === 'km' ? 'កាលវិភាគ & ប្រតិទិន' : 'Calendar']
  if (url.startsWith('/teacher/earnings')) return [prefix, currentLang.value === 'km' ? 'ប្រាក់ចំណូល & ABA' : 'Earnings & ABA']
  if (url.startsWith('/teacher/notifications')) return [prefix, currentLang.value === 'km' ? 'ការជូនដំណឹង' : 'Notifications']
  if (url.startsWith('/teacher/profile')) return [prefix, currentLang.value === 'km' ? 'គណនីរបស់ខ្ញុំ' : 'My Profile']
  return [prefix, currentLang.value === 'km' ? 'ផ្ទាំងគ្រូបង្រៀន' : 'Teacher Panel']
})

const pageTitle = computed(() => {
  if (props.title) return props.title
  const crumb = currentBreadcrumb.value
  return crumb.length > 1 ? crumb[crumb.length - 1] : 'Teacher Dashboard'
})

// Quick Actions Dropdown items for Teacher
const quickActions = [
  { name: 'បង្កើតវគ្គសិក្សា (Add Course)', href: '/teacher/courses/create', iconUrl: '/images/actions/add-course.svg' },
  { name: 'បង្កើតកាលវិភាគ (Add Schedule)', href: '/teacher/calendar?tab=schedule', iconUrl: '/images/actions/announcement.svg' },
  { name: 'កំណត់ Due Date (Set Deadline)', href: '/teacher/calendar?tab=deadlines', iconUrl: '/images/nav/sub/policies.svg' },
  { name: 'បង្កើត Quiz (Create Quiz)', href: '/teacher/quizzes?tab=quizzes', iconUrl: '/images/nav/quiz.svg' },
  { name: 'ផ្ញើសារប្រកាស (Announcement)', href: '/teacher/discussions?tab=announcements', iconUrl: '/images/actions/announcement.svg' },
]

// Notifications: work to grade and questions to answer, from the teacher's own courses.
const { items: notifications, unread: unreadNotificationsCount, markRead, markAllRead, pendingGrading, pendingQuizzes, openQuestions } = useTeacherInbox()
const notifTab = ref<'all' | 'unread'>('all')
const filteredNotifications = computed(() =>
  notifTab.value === 'unread' ? notifications.value.filter(n => !n.read) : notifications.value)

const handleNotificationToggle = () => {
  playNotificationSound()
  toggleDropdown('notification')
}

const markAllAsRead = () => {
  playClickSound()
  markAllRead()
}

const handleNotificationItemClick = (notif: { id: string; link: string }) => {
  playClickSound()
  markRead([notif.id])
  isNotificationOpen.value = false
  router.visit(notif.link)
}

const handleDocumentClick = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.nav-dropdown-scope')) {
    closeAllDropdowns()
  }
}


// ---- Sidebar
const permissions = computed<string[] | null>(() => (Array.isArray(page.props.teacher_permissions) ? page.props.teacher_permissions : null))
const badgeOf = (count: number) => (count > 0 ? (count > 99 ? '99+' : String(count)) : undefined)
// Work to grade and open questions sit on their own rows, and on the section while it is closed.
const sidebarItems = computed(() => {
  const badges: Record<string, string | undefined> = {
    assignments: badgeOf(pendingGrading.value),
    quizzes: badgeOf(pendingQuizzes.value),
    communication: badgeOf(openQuestions.value),
  }
  return teacherNavFor(permissions.value).map(item => {
    if (!item.children) return item
    const children = item.children.map(child => ({ ...child, badge: badges[child.key] }))
    return { ...item, badge: children.find(child => child.badge)?.badge, children }
  })
})

// The address as the browser shows it: some pages switch tabs without a visit.
const tabUrl = ref<string | null>(null)
const pendingPath = ref<string | null>(null)
const here = computed(() => pendingPath.value || tabUrl.value || page.url)
const activeNavKey = computed(() => teacherKeyOf(here.value))
const readTabUrl = () => { tabUrl.value = window.location.pathname + window.location.search }
watch(() => page.url, () => { tabUrl.value = null; pendingPath.value = null })
const removeFinishListener = router.on('finish', () => { pendingPath.value = null })

// Pages that share the current menu row, linked at the top of the page.
const teacherPages = computed(() => teacherPagesFor(permissions.value))
const siblingPages = computed(() => {
  const list = teacherPages.value.filter(entry => entry.menu === activeNavKey.value && !entry.searchOnly)
  return list.length > 1 ? list : []
})
const siblingHere = computed(() => teacherPageOf(here.value, siblingPages.value)?.href)

// Global Command Search Links
const menuNames = Object.fromEntries(TEACHER_NAV.flatMap(item => [item, ...(item.children ?? [])]).map(item => [item.key, item]))
const searchableLinks = computed(() => teacherPages.value.map(entry => ({
  name: `${entry.name} (${entry.khName})`,
  category: currentLang.value === 'km' ? menuNames[entry.menu].khName : menuNames[entry.menu].name,
  href: entry.href,
})))

const filteredSearchLinks = computed(() => {
  if (!searchQuery.value.trim()) return searchableLinks.value
  const q = searchQuery.value.toLowerCase()
  return searchableLinks.value.filter(l => l.name.toLowerCase().includes(q) || l.category.toLowerCase().includes(q))
})

onMounted(() => {
  initTheme()
  window.addEventListener('keydown', handleKeydown)
  window.addEventListener('elms:tab', readTabUrl)
  window.addEventListener('online', updateOnlineStatus)
  window.addEventListener('offline', updateOnlineStatus)
  window.addEventListener('click', handleDocumentClick)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
  window.removeEventListener('elms:tab', readTabUrl)
  removeFinishListener()
  window.removeEventListener('online', updateOnlineStatus)
  window.removeEventListener('offline', updateOnlineStatus)
  window.removeEventListener('click', handleDocumentClick)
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

</script>

<template>
  <Head :title="pageTitle" />
  <GlobalToast />
  <GlobalLoadingOverlay />
  <div class="min-h-screen bg-slate-50 dark:bg-[#0B0F19] text-slate-800 dark:text-slate-200 selection:bg-indigo-500/30 transition-colors duration-200">
    <!-- Sidebar: the same menu component and colours as the student portal. -->
    <div class="dashboard-shell contents">
      <aside
        :class="[isSidebarCollapsed ? 'w-[72px] overflow-visible' : 'w-[272px]', 'student-rail fixed inset-y-0 left-0 z-50 hidden flex-col dark bg-[var(--student-nav)] border-r border-white/[0.06] lg:flex transition-[width] duration-300 ease-out']"
      >
        <div :class="[isSidebarCollapsed ? 'justify-center px-2' : 'justify-between gap-2 pl-[18px] pr-3', 'flex h-16 shrink-0 items-center border-b border-white/[0.06]']">
          <button
            v-if="isSidebarCollapsed"
            type="button"
            @click="toggleSidebarCollapse"
            :title="currentLang === 'km' ? 'ពង្រីកម៉ឺនុយ' : 'Expand sidebar'"
            :aria-label="currentLang === 'km' ? 'ពង្រីកម៉ឺនុយ' : 'Expand sidebar'"
            class="p-1 rounded-full cursor-pointer"
          >
            <img :src="logoUrl" alt="" class="w-9 h-9 rounded-full object-cover shrink-0" />
          </button>
          <template v-else>
            <Link href="/teacher/dashboard" class="sidebar-nav-item flex items-center gap-3 min-w-0 rounded-full px-1.5 py-1.5">
              <img :src="logoUrl" alt="E-LMS" class="w-9 h-9 rounded-full object-cover shrink-0" />
              <div class="min-w-0">
                <p class="text-[15px] font-semibold text-white leading-snug truncate">{{ currentLang === 'km' ? 'E-LMS សាស្ត្រាចារ្យ' : 'E-LMS Teacher' }}</p>
                <p class="text-[12px] font-normal text-[#9fb0d8] leading-snug truncate">{{ currentLang === 'km' ? 'ផ្ទាំងសាស្ត្រាចារ្យ' : 'Teacher Portal' }}</p>
              </div>
            </Link>
            <button
              type="button"
              @click="toggleSidebarCollapse"
              :title="currentLang === 'km' ? 'បង្រួមម៉ឺនុយ' : 'Collapse sidebar'"
              :aria-label="currentLang === 'km' ? 'បង្រួមម៉ឺនុយ' : 'Collapse sidebar'"
              class="p-2 rounded-full text-slate-400 hover:bg-slate-500/10 cursor-pointer shrink-0"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" /></svg>
            </button>
          </template>
        </div>

        <SidebarNav
          id="desktop"
          :items="sidebarItems"
          :lang="currentLang"
          :label="currentLang === 'km' ? 'ម៉ឺនុយសាស្ត្រាចារ្យ' : 'Teacher menu'"
          :collapsed="isSidebarCollapsed"
          :active-key="activeNavKey"
          @go="pendingPath = $event"
          @logout="triggerLogout"
        />
      </aside>

      <!-- Mobile drawer -->
      <div v-if="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-slate-950/70 z-[60] lg:hidden" aria-hidden="true"></div>
      <aside
        ref="drawer"
        role="dialog"
        aria-modal="true"
        :aria-label="currentLang === 'km' ? 'ម៉ឺនុយ' : 'Menu'"
        :inert="!sidebarOpen"
        @keydown.tab="keepFocusInDrawer"
        :class="[
          sidebarOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full',
          'student-rail fixed inset-y-0 left-0 z-[60] w-[19rem] max-w-[86vw] dark bg-[var(--student-nav)] border-r border-white/[0.06] flex flex-col lg:hidden transition-transform duration-300 ease-out'
        ]"
      >
        <div class="h-16 px-4 flex items-center justify-between gap-3 border-b border-white/[0.06] shrink-0">
          <Link href="/teacher/dashboard" @click="sidebarOpen = false" class="sidebar-nav-item flex items-center gap-3 min-w-0 rounded-full px-1.5 py-1.5">
            <img :src="logoUrl" alt="E-LMS" class="w-9 h-9 rounded-full object-cover shrink-0" />
            <div class="min-w-0">
              <p class="text-[15px] font-semibold text-white leading-snug truncate">{{ currentLang === 'km' ? 'E-LMS សាស្ត្រាចារ្យ' : 'E-LMS Teacher' }}</p>
              <p class="text-[12px] font-normal text-[#9fb0d8] leading-snug truncate">{{ currentLang === 'km' ? 'ផ្ទាំងសាស្ត្រាចារ្យ' : 'Teacher Portal' }}</p>
            </div>
          </Link>
          <button
            type="button"
            data-drawer-close
            @click="sidebarOpen = false"
            :aria-label="currentLang === 'km' ? 'បិទម៉ឺនុយ' : 'Close menu'"
            class="w-9 h-9 rounded-full flex items-center justify-center text-slate-400 hover:bg-slate-500/10 cursor-pointer shrink-0"
          >
            <X class="w-5 h-5" />
          </button>
        </div>
        <SidebarNav
          id="drawer"
          :items="sidebarItems"
          :lang="currentLang"
          :label="currentLang === 'km' ? 'ម៉ឺនុយសាស្ត្រាចារ្យ' : 'Teacher menu'"
          :active-key="activeNavKey"
          @go="pendingPath = $event; sidebarOpen = false"
          @logout="sidebarOpen = false; triggerLogout()"
        />
      </aside>
    </div>

    <!-- STICKY TOP NAVBAR (Dynamically padded to account for fixed sidebar) -->
    <header :class="[isSidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-[272px]', 'sticky top-0 z-40 bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl border-b border-slate-200/90 dark:border-slate-800/80 transition-all duration-300 shadow-xs']">
      <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8 gap-4">
        
        <!-- Left Side: Mobile Menu Toggle, Breadcrumb & Global Search Bar -->
        <div class="flex items-center gap-3.5 min-w-0">
          <button
            @click="sidebarOpen = !sidebarOpen"
            type="button"
            data-topbar="menu"
            :aria-label="currentLang === 'km' ? 'ម៉ឺនុយ' : 'Menu'"
            class="p-1.5 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg focus:outline-none transition-colors cursor-pointer lg:hidden"
            title="Toggle Mobile Navigation"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>

          <!-- Breadcrumb (Clean SaaS Modern Style) -->
          <div class="hidden sm:flex items-center gap-2 text-xs font-medium truncate">
            <span class="text-slate-500 dark:text-slate-400 font-normal hover:text-slate-800 dark:hover:text-slate-200 transition-colors">
              {{ currentLang === 'km' ? 'គ្រូបង្រៀន' : 'Teacher' }}
            </span>
            <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span class="font-bold text-indigo-600 dark:text-indigo-400 truncate">
              {{ currentBreadcrumb[1] }}
            </span>
          </div>

          <!-- Glassmorphic Search Bar -->
          <div class="relative hidden md:block">
            <button
              @click="toggleDropdown('search')"
              type="button"
              class="flex items-center gap-2.5 px-3.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800/60 hover:bg-slate-200/80 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 border border-slate-200 dark:border-slate-700/60 hover:border-indigo-500/40 text-xs transition-all w-56 lg:w-72 justify-between shadow-xs group"
            >
              <div class="flex items-center gap-2 truncate min-w-0 flex-1">
                <svg class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400 shrink-0 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span class="truncate text-slate-500 dark:text-slate-400 group-hover:text-slate-800 dark:group-hover:text-slate-300 font-sans">
                  {{ currentLang === 'km' ? 'ស្វែងរក...' : 'Search...' }}
                </span>
              </div>
              <kbd class="hidden lg:inline-flex items-center shrink-0 whitespace-nowrap px-1.5 py-0.5 text-[10px] font-mono font-semibold text-slate-500 dark:text-slate-400 bg-white dark:bg-slate-900/80 border border-slate-200 dark:border-slate-700/60 rounded shadow-xs leading-none">ctrl k</kbd>
            </button>
          </div>
        </div>

        <!-- Right Side: Online Status, Language Switcher, Theme Toggle, Fullscreen, Notifications, User Profile -->
        <div class="flex items-center gap-1.5 sm:gap-2">
          <!-- Mobile Search Trigger -->
          <button
            @click="toggleDropdown('search')"
            type="button"
            class="p-1.5 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg md:hidden focus:outline-none transition-colors"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          </button>

          <!-- Language Switcher Pill (Direct 1-Click Toggle: Khmer / English) -->
          <button
            type="button"
            @click="toggleLanguage"
            class="p-1.5 h-8 w-8 rounded-full bg-white/90 dark:bg-[#121214]/80 backdrop-blur-md hover:bg-zinc-100 dark:hover:bg-[#1c1c1f] transition-all duration-150 border border-zinc-300/80 dark:border-zinc-800 shadow-xs flex items-center justify-center cursor-pointer select-none active:scale-95 group focus:outline-none"
            :title="currentLang === 'km' ? 'ប្តូរទៅជាភាសាអង់គ្លេស (Switch to English)' : 'Switch to Khmer (ប្តូរទៅជាភាសាខ្មែរ)'"
          >
            <img
              :src="currentLang === 'km' ? '/images/flags/km.svg' : '/images/flags/en.svg'"
              :alt="currentLang"
              class="w-5 h-3.5 object-cover rounded-[3px] shadow-xs ring-1 ring-zinc-300/60 dark:ring-zinc-700/60 transition-transform duration-200 group-hover:scale-110"
            />
          </button>

          <!-- Theme Switcher Pill (Icon Only) -->
          <button
            type="button"
            @click="toggleTheme($event)"
            class="w-8 h-8 rounded-full bg-white/95 dark:bg-[#182234] backdrop-blur-md hover:bg-amber-50/50 dark:hover:bg-indigo-950/40 transition-all duration-200 border border-zinc-200 dark:border-slate-700/80 shadow-xs flex items-center justify-center cursor-pointer select-none active:scale-95 group focus:outline-none"
            :title="isDark ? (currentLang === 'km' ? 'ប្ដូរទៅ Light Mode' : 'Switch to Light Mode') : (currentLang === 'km' ? 'ប្ដូរទៅ Dark Mode' : 'Switch to Dark Mode')"
            aria-label="Toggle theme"
          >
            <i :class="['pi text-sm transition-transform duration-500 group-hover:rotate-45', isDark ? 'pi-moon text-indigo-400' : 'pi-sun text-amber-500']"></i>
          </button>



          <!-- Notifications Bell Dropdown (🔔) -->
          <div class="relative nav-dropdown-scope">
            <button
              @click.stop="handleNotificationToggle"
              type="button"
              class="relative p-1.5 w-8 h-8 rounded-full sm:rounded-2xl bg-white/90 dark:bg-[#121214]/80 backdrop-blur-md hover:bg-zinc-100 dark:hover:bg-[#1c1c1f] text-zinc-700 dark:text-zinc-200 hover:text-zinc-950 dark:hover:text-white transition-all duration-150 border border-zinc-300/80 dark:border-zinc-800 shadow-xs flex items-center justify-center cursor-pointer select-none active:scale-95 group focus:outline-none"
              :title="currentLang === 'km' ? 'ការជូនដំណឹង' : 'Notifications'"
            >
              <svg class="w-4 h-4 transition-transform duration-300 group-hover:rotate-12 group-hover:scale-105" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
              </svg>
              <!-- Notification Count Badge with Number -->
              <span
                v-if="unreadNotificationsCount > 0"
                class="absolute -top-1.5 -right-1.5 flex items-center justify-center pointer-events-none z-10"
              >
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-50"></span>
                <span class="relative min-w-[17px] h-[17px] px-1 flex items-center justify-center rounded-full bg-[#f43f5e] text-white text-[9.5px] font-black leading-none ring-2 ring-white dark:ring-[#121214] shadow-sm select-none">
                  {{ unreadNotificationsCount > 99 ? '99+' : unreadNotificationsCount }}
                </span>
              </span>
            </button>

            <!-- Notifications Dropdown -->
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
                class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xl z-50 overflow-hidden"
              >
                <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/80 dark:bg-slate-900/80 backdrop-blur-md">
                  <div class="flex items-center gap-2">
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white">{{ currentLang === 'km' ? 'ការជូនដំណឹង' : 'Notifications' }}</h3>
                    <span v-if="unreadNotificationsCount > 0" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500/10 text-rose-500 border border-rose-500/20">
                      {{ unreadNotificationsCount }} {{ currentLang === 'km' ? 'ថ្មី' : 'New' }}
                    </span>
                  </div>
                  <button
                    v-if="unreadNotificationsCount > 0"
                    @click="markAllAsRead"
                    class="text-[11px] text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 font-medium cursor-pointer transition-colors"
                  >
                    {{ currentLang === 'km' ? 'អានទាំងអស់' : 'Mark all read' }}
                  </button>
                </div>

                <!-- Tabs: All vs Unread -->
                <div class="flex items-center gap-1 px-3 py-2 bg-slate-50/50 dark:bg-slate-900/50 border-b border-slate-100 dark:border-slate-800 text-xs">
                  <button
                    type="button"
                    @click="notifTab = 'all'; playClickSound()"
                    :class="[notifTab === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800', 'px-2.5 py-1 rounded-lg font-medium transition-all cursor-pointer']"
                  >
                    {{ currentLang === 'km' ? 'ទាំងអស់' : 'All' }} ({{ notifications.length }})
                  </button>
                  <button
                    type="button"
                    @click="notifTab = 'unread'; playClickSound()"
                    :class="[notifTab === 'unread' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800', 'px-2.5 py-1 rounded-lg font-medium transition-all cursor-pointer']"
                  >
                    {{ currentLang === 'km' ? 'មិនទាន់អាន' : 'Unread' }} ({{ unreadNotificationsCount }})
                  </button>
                </div>

                <div class="max-h-80 overflow-y-auto custom-scrollbar divide-y divide-slate-100 dark:divide-slate-800">
                  <div
                    v-for="notif in filteredNotifications"
                    :key="notif.id"
                    @click="handleNotificationItemClick(notif)"
                    :class="[
                      notif.read ? 'bg-slate-50/40 dark:bg-slate-900/40 opacity-75' : 'bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/60',
                      'p-3.5 transition-colors cursor-pointer block select-none'
                    ]"
                  >
                    <div class="flex items-start gap-3">
                      <div :class="[
                        notif.type === 'assignment' ? 'bg-amber-500/20 text-amber-500 dark:text-amber-400' : 'bg-indigo-500/20 text-indigo-500 dark:text-indigo-400',
                        'p-2 rounded-xl shrink-0 mt-0.5'
                      ]">
                        <svg v-if="notif.type === 'assignment'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                          <p :class="[notif.read ? 'text-slate-600 dark:text-slate-400 font-medium' : 'text-slate-900 dark:text-slate-100 font-bold', 'text-xs truncate']">{{ notif.title }}</p>
                          <span class="text-[10px] text-slate-400 dark:text-slate-500 shrink-0 ml-1">{{ notif.time }}</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 mt-0.5">{{ notif.desc }}</p>
                      </div>
                      <span v-if="!notif.read" class="w-2 h-2 rounded-full bg-indigo-500 shrink-0 mt-1.5"></span>
                    </div>
                  </div>

                  <div v-if="filteredNotifications.length === 0" class="py-8 text-center">
                    <svg class="w-8 h-8 mx-auto text-slate-300 dark:text-slate-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'មិនមានការជូនដំណឹងទេ' : 'No notifications' }}</p>
                  </div>
                </div>

                <div class="p-2 border-t border-slate-100 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 text-center">
                  <Link
                    href="/teacher/notifications"
                    @click="isNotificationOpen = false; playClickSound()"
                    class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 transition-colors"
                  >
                    {{ currentLang === 'km' ? 'មើលការជូនដំណឹងទាំងអស់ →' : 'View All Notifications →' }}
                  </Link>
                </div>
              </div>
            </transition>
          </div>

          <!-- User Profile Dropdown Avatar (👤 Teacher Sophea ˅) -->
          <div class="relative ml-1">
            <button
              @click="toggleDropdown('profile')"
              type="button"
              class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800/80 border border-transparent hover:border-slate-200 dark:hover:border-slate-700/60 transition-all focus:outline-none group cursor-pointer"
            >
              <div class="relative shrink-0">
                <img
                  :src="user.avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(teacherDisplayName)}&background=6366f1&color=fff`"
                  alt="Teacher Profile"
                  class="w-7 h-7 rounded-full border border-slate-200 dark:border-slate-700 object-cover shadow-xs group-hover:border-indigo-500/50 transition-colors"
                />
                <span :class="[isOnline ? 'bg-emerald-500 shadow-emerald-500/50' : 'bg-rose-500 shadow-rose-500/50', 'absolute bottom-0 right-0 w-2 h-2 rounded-full ring-2 ring-white dark:ring-slate-900 transition-colors duration-200 shadow-xs']"></span>
              </div>
              <div class="hidden md:flex items-center gap-1.5 min-w-0 max-w-[240px]">
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors truncate">
                  {{ teacherDisplayName }}
                </span>
                <OfficialVerifiedBadge :role="user.role || 'teacher'" size="xs" />
              </div>
              <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-transform" :class="isProfileOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <!-- Profile Account Dropdown with Multi-Account Switcher -->
            <ProfileAccountDropdown
              :user="user"
              :is-open="isProfileOpen"
              :locale="currentLang"
              role="teacher"
              @close="isProfileOpen = false"
              @logout="logout"
              @trigger-avatar-upload="triggerAvatarUpload(); isProfileOpen = false"
            >
              <template #links>
                <Link
                  href="/teacher/profile?tab=info"
                  @click="isProfileOpen = false"
                  class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors group"
                >
                  <svg class="w-4 h-4 text-sky-500 dark:text-sky-400 group-hover:scale-110 transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                  <span>{{ currentLang === 'km' ? 'ព័ត៌មានផ្ទាល់ខ្លួន' : 'Personal Information' }}</span>
                </Link>

                <Link
                  href="/teacher/profile?tab=teaching"
                  @click="isProfileOpen = false"
                  class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors group"
                >
                  <svg class="w-4 h-4 text-purple-500 dark:text-purple-400 group-hover:scale-110 transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                  <span>{{ currentLang === 'km' ? 'ប្រវត្តិបង្រៀន' : 'Teaching Profile' }}</span>
                </Link>

                <Link
                  href="/teacher/profile?tab=password"
                  @click="isProfileOpen = false"
                  class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors group"
                >
                  <svg class="w-4 h-4 text-teal-500 dark:text-teal-400 group-hover:scale-110 transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                  <span>{{ currentLang === 'km' ? 'ប្តូរពាក្យសម្ងាត់' : 'Change Password' }}</span>
                </Link>

                <Link
                  href="/teacher/profile?tab=settings"
                  @click="isProfileOpen = false"
                  class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors group"
                >
                  <svg class="w-4 h-4 text-slate-400 group-hover:scale-110 transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                  <span>{{ currentLang === 'km' ? 'ការកំណត់ការជូនដំណឹង' : 'Notification Settings' }}</span>
                </Link>

                <Link
                  href="/teacher/earnings"
                  @click="isProfileOpen = false"
                  class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors group"
                >
                  <svg class="w-4 h-4 text-emerald-500 dark:text-emerald-400 group-hover:scale-110 transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                  <span>{{ currentLang === 'km' ? 'ចំណូល & ABA' : 'Earnings & ABA' }}</span>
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

    <!-- Global Command Search Modal (Ctrl + K Palette) -->
    <div
      v-if="isSearchOpen"
      class="fixed inset-0 z-50 flex items-start justify-center pt-16 px-4 bg-slate-950/60 backdrop-blur-md"
      @click.self="isSearchOpen = false"
    >
      <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-xl w-full border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden transform transition-all">
        <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex items-center gap-3">
          <svg class="w-5 h-5 text-indigo-500 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="ស្វែងរកក្នុងប្រព័ន្ធ Teacher Panel..."
            class="w-full bg-transparent border-none text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-0 text-sm font-medium placeholder-slate-400 dark:placeholder-slate-500"
            autoFocus
          />
          <kbd class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-mono border border-slate-200 dark:border-slate-700">ESC</kbd>
        </div>

        <div class="max-h-80 overflow-y-auto p-2 space-y-1">
          <Link
            v-for="link in filteredSearchLinks"
            :key="link.name"
            :href="link.href"
            @click="isSearchOpen = false"
            class="flex items-center justify-between p-3 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors text-xs group"
          >
            <div class="flex items-center gap-3">
              <Search class="w-4 h-4 text-slate-400" aria-hidden="true" />
              <span class="font-semibold text-slate-700 dark:text-slate-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-300">{{ link.name }}</span>
            </div>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 text-[10px] border border-slate-200 dark:border-slate-700">{{ link.category }}</span>
          </Link>

          <div v-if="filteredSearchLinks.length === 0" class="p-6 text-center text-slate-500 text-xs">
            មិនមានលទ្ធផលសម្រាប់ "{{ searchQuery }}"
          </div>
        </div>
      </div>
    </div>

    <!-- MAIN CONTENT AREA (Dynamically Padded for Fixed Sidebar Layout exactly like AdminLayout) -->
    <main :class="[isSidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-[272px]', 'pt-3.5 sm:pt-4 pb-10 transition-all duration-300']">
      <div class="px-4 sm:px-6 lg:px-8">
        <nav
          v-if="siblingPages.length"
          :aria-label="currentLang === 'km' ? 'ទំព័រពាក់ព័ន្ធ' : 'Related pages'"
          data-related
          class="mb-4 flex gap-1.5 overflow-x-auto"
        >
          <Link
            v-for="entry in siblingPages"
            :key="entry.href"
            :href="entry.href"
            :aria-current="entry.href === siblingHere ? 'page' : undefined"
            :class="[
              entry.href === siblingHere
                ? 'bg-blue-600 text-white'
                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-blue-400 dark:hover:border-blue-500',
              'inline-flex shrink-0 items-center h-9 px-4 rounded-full text-[13px] font-medium transition-colors'
            ]"
          >{{ currentLang === 'km' ? entry.khName : entry.name }}</Link>
        </nav>
        <slot />
      </div>
    </main>

    <!-- Logout Confirmation Modal (Centered, Glassmorphic, Modern) -->
    <LogoutConfirmModal
      :show="isLogoutModalOpen"
      :user="user"
      :loading="isLoggingOut"
      @close="isLogoutModalOpen = false"
      @confirm="confirmLogout"
    />
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
}
:global(.dark) .custom-scrollbar::-webkit-scrollbar-thumb {
  background: #334155;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
:global(.dark) .custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #475569;
}
</style>
