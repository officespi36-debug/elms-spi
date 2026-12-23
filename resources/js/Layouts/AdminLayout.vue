<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { useTheme, initTheme, playNotificationSound, playClickSound } from '@/composables/useTheme'
import { useLoading } from '@/composables/useLoading'
import GlobalToast from '@/Components/GlobalToast.vue'
import GlobalLoadingOverlay from '@/Components/GlobalLoadingOverlay.vue'
import OfficialVerifiedBadge from '@/Components/OfficialVerifiedBadge.vue'
import LogoutConfirmModal from '@/Components/LogoutConfirmModal.vue'
import ProfileAccountDropdown from '@/Components/ProfileAccountDropdown.vue'
import { resizeAvatarFile } from '@/composables/resizeAvatar'
import AdminProfileModal from '@/Components/AdminProfileModal.vue'
import SidebarNav from '@/Components/Student/SidebarNav.vue'
import { ADMIN_NAV, adminKeyOf, adminNavFor, adminPageOf, adminPagesFor, type AdminAccess } from '@/Components/Admin/adminNav'
import { useAdminInbox } from '@/composables/useAdminInbox'
import { Search, X } from 'lucide-vue-next'

const { isDark, toggleTheme } = useTheme()
const { showLoading, hideLoading } = useLoading()

const logoUrl = '/images/logo.png'

// plain: the page carries its own heading
const props = defineProps<{ title?: string; plain?: boolean }>()

const page = usePage<any>()
const user = computed(() => page.props.auth?.user || {})

const sidebarOpen = ref(false)
const avatarInput = ref<HTMLInputElement | null>(null)
const isUploadingAvatar = ref(false)
// Every page mounts its own layout, so the narrow menu is remembered on this device.
const COLLAPSED_KEY = 'elms_sidebar_collapsed'
const isSidebarCollapsed = ref(typeof window !== 'undefined' && localStorage.getItem(COLLAPSED_KEY) === 'true')
const toggleSidebarCollapse = () => {
  playClickSound()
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

const isAdminProfileModalOpen = ref(false)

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

const searchQuery = ref('')
const isSearchOpen = ref(false)
const isTopSearchDropdownOpen = ref(false)
const isNotificationOpen = ref(false)
const isProfileOpen = ref(false)
const isSettingsOpen = ref(false)
const isQuickActionOpen = ref(false)
const isLangOpen = ref(false)
const isStatusOpen = ref(false)
const isFullscreen = ref(false)
const isDateOpen = ref(false)

// Dynamic current real-time date
const getNowDate = () => new Date()
const monthsEnList = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const monthsKmList = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']

const currentDayNum = getNowDate().getDate()
const currentMonthEn = monthsEnList[getNowDate().getMonth()]
const currentMonthKm = monthsKmList[getNowDate().getMonth()]
const currentYearNum = getNowDate().getFullYear()

const todayFormattedEn = `${String(currentDayNum).padStart(2, '0')} ${currentMonthEn} ${currentYearNum}`
const todayIso = `${currentYearNum}-${String(getNowDate().getMonth() + 1).padStart(2, '0')}-${String(currentDayNum).padStart(2, '0')}`

const activeDatePreset = ref(
  (typeof window !== 'undefined' && localStorage.getItem('elms_admin_date_preset')) || 'today'
)
const selectedDateLabel = ref(
  (typeof window !== 'undefined' && localStorage.getItem('elms_admin_date_label')) || todayFormattedEn
)
const customDateInput = ref(
  (typeof window !== 'undefined' && localStorage.getItem('elms_admin_custom_date')) || todayIso
)

const datePresets = computed(() => {
  const d = getNowDate()
  const day = d.getDate()
  const month = monthsEnList[d.getMonth()]
  const monthKm = monthsKmList[d.getMonth()]
  const yr = d.getFullYear()

  const yDate = new Date()
  yDate.setDate(d.getDate() - 1)
  const yDay = yDate.getDate()
  const yMonth = monthsEnList[yDate.getMonth()]

  return [
    { id: 'today', label_km: `ថ្ងៃនេះ (${day} ${monthKm})`, label_en: `Today (${day} ${month})`, value: `${String(day).padStart(2, '0')} ${month} ${yr}` },
    { id: 'yesterday', label_km: `ម្សិលមិញ (${yDay} ${yMonth})`, label_en: `Yesterday (${yDay} ${yMonth})`, value: `${String(yDay).padStart(2, '0')} ${yMonth} ${yDate.getFullYear()}` },
    { id: 'week', label_km: 'សប្តាហ៍នេះ', label_en: 'This Week', value: 'This Week' },
    { id: 'month', label_km: `ខែនេះ (${monthKm})`, label_en: `This Month (${month})`, value: `${month} ${yr}` },
    { id: 'term', label_km: 'ឆមាសទី ១ (២០២៦-២០២៧)', label_en: 'Semester 1 (2026-2027)', value: 'Sem 1, 2026' },
    { id: 'year', label_km: 'ឆ្នាំសិក្សា ២០២៦-២០២៧', label_en: 'AY 2026-2027', value: 'AY 2026-2027' },
  ]
})

const selectDatePreset = (preset: { id: string; label_km: string; label_en: string; value: string }) => {
  playTopBarSound()
  activeDatePreset.value = preset.id
  selectedDateLabel.value = preset.value
  isDateOpen.value = false
  try {
    localStorage.setItem('elms_admin_date_preset', preset.id)
    localStorage.setItem('elms_admin_date_label', preset.value)
  } catch {}
  if (page.url.startsWith('/admin/dashboard')) {
    router.get('/admin/dashboard', { period: preset.id }, { preserveState: true, preserveScroll: true })
  }
}

const applyCustomDate = () => {
  if (!customDateInput.value) return
  playTopBarSound()
  const d = new Date(customDateInput.value)
  const formatted = `${String(d.getDate()).padStart(2, '0')} ${monthsEnList[d.getMonth()]} ${d.getFullYear()}`
  selectedDateLabel.value = formatted
  activeDatePreset.value = 'custom'
  isDateOpen.value = false
  try {
    localStorage.setItem('elms_admin_date_preset', 'custom')
    localStorage.setItem('elms_admin_date_label', formatted)
    localStorage.setItem('elms_admin_custom_date', customDateInput.value)
  } catch {}
  if (page.url.startsWith('/admin/dashboard')) {
    router.get('/admin/dashboard', { period: 'custom', date: customDateInput.value }, { preserveState: true, preserveScroll: true })
  }
}

const currentLang = computed(() => i18n.locale.value)

const dateDisplayLabel = computed(() => {
  if (activeDatePreset.value === 'today') {
    return currentLang.value === 'km' ? `ថ្ងៃនេះ (${currentDayNum} ${currentMonthKm})` : `${currentDayNum} ${currentMonthEn} ${currentYearNum}`
  }
  const preset = datePresets.value.find(p => p.id === activeDatePreset.value)
  if (preset) {
    return currentLang.value === 'km' ? preset.label_km : preset.label_en
  }
  return selectedDateLabel.value
})

const isOnline = ref(typeof window !== 'undefined' ? window.navigator.onLine : true)
const manualStatusOverride = ref<boolean | null>(null)
const onlineIconUrl = '/images/nav/online.svg'
const offlineIconUrl = '/images/nav/offline.svg'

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
  const nextLang = (code === 'en' ? 'en' : 'km') as 'km' | 'en'
  playTopBarSound()
  isLangOpen.value = false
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

// ---- Sidebar
const access = computed<AdminAccess>(() => page.props.admin_access ?? { full: false, role: null, permissions: [], faculty: null })
const adminPages = computed(() => adminPagesFor(access.value))
const { items: notifications, unread: unreadNotificationsCount, markRead, markAllRead, counts: inboxCounts } = useAdminInbox()
const badgeOf = (count: number) => (count > 0 ? (count > 99 ? '99+' : String(count)) : undefined)
const countOf = (menu: string) => adminPages.value
  .filter(entry => entry.menu === menu && entry.badge)
  .reduce((sum, entry) => sum + (inboxCounts.value[entry.badge!] ?? 0), 0)
// What waits for a decision sits on its own row, and on the section while it is closed.
const sidebarItems = computed(() => adminNavFor(adminPages.value).map(item => {
  if (!item.children) return { ...item, badge: badgeOf(countOf(item.key)) }
  return {
    ...item,
    badge: badgeOf(item.children.reduce((sum, child) => sum + countOf(child.key), 0)),
    children: item.children.map(child => ({ ...child, badge: badgeOf(countOf(child.key)) })),
  }
}))

// The address as the browser shows it: some pages switch tabs without a visit.
const tabUrl = ref<string | null>(null)
const pendingPath = ref<string | null>(null)
const here = computed(() => pendingPath.value || tabUrl.value || page.url)
const activeNavKey = computed(() => adminKeyOf(here.value))
const readTabUrl = () => { tabUrl.value = window.location.pathname + window.location.search }
watch(() => page.url, () => { tabUrl.value = null; pendingPath.value = null })
const removeFinishListener = router.on('finish', () => { pendingPath.value = null })

// Pages that share the current menu row are tabs at the top of the page.
const siblingPages = computed(() => {
  const list = adminPages.value.filter(entry => entry.menu === activeNavKey.value && !entry.searchOnly)
  return list.length > 1 ? list : []
})
const siblingHere = computed(() => adminPageOf(here.value, siblingPages.value)?.href)
// On a narrow screen the row scrolls; keep the current tab in sight.
const siblingRow = ref<HTMLElement | null>(null)
const showCurrentTab = () => {
  const row = siblingRow.value
  const tab = row?.querySelector<HTMLElement>('[aria-current="page"]')
  if (row && tab) row.scrollLeft = tab.offsetLeft - (row.clientWidth - tab.offsetWidth) / 2
}
watch(siblingHere, () => nextTick(showCurrentTab))

const rowText = (row: { name: string; khName: string }) => (currentLang.value === 'km' ? row.khName : row.name)
const menuNames = Object.fromEntries(ADMIN_NAV.flatMap(item => [item, ...(item.children ?? [])]).map(item => [item.key, item]))
const currentBreadcrumb = computed(() => {
  const menu = activeNavKey.value ? menuNames[activeNavKey.value] : null
  const entry = adminPageOf(here.value, adminPages.value)
  const crumbs = [currentLang.value === 'km' ? 'អ្នកគ្រប់គ្រង' : 'Admin']
  if (menu) crumbs.push(rowText(menu))
  if (entry && menu && rowText(entry) !== rowText(menu)) crumbs.push(rowText(entry))
  return crumbs
})

const pageTitle = computed(() => props.title || currentBreadcrumb.value[currentBreadcrumb.value.length - 1])

const searchableLinks = computed(() => adminPages.value.map(entry => ({
  name: rowText(entry),
  other: currentLang.value === 'km' ? entry.name : entry.khName,
  category: rowText(menuNames[entry.menu]),
  href: entry.href,
})))

interface GlobalSearchResult {
  pages: Array<{ title: string; title_km?: string; category: string; url: string; icon?: string }>
  courses: Array<{ id: number; title: string; code: string; url: string }>
  students: Array<{ id: number; name: string; subtitle: string; url: string }>
  teachers: Array<{ id: number; name: string; subtitle: string; url: string }>
}

const isSearching = ref(false)
const globalSearchResults = ref<GlobalSearchResult>({
  pages: [],
  courses: [],
  students: [],
  teachers: []
})

let searchDebounceTimer: any = null

const performGlobalSearch = (query: string) => {
  if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
  searchDebounceTimer = setTimeout(async () => {
    isSearching.value = true
    try {
      const res = await fetch(`/admin/api/global-search?q=${encodeURIComponent(query.trim())}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      if (res.ok) {
        const data = await res.json()
        globalSearchResults.value = data.results || { pages: [], courses: [], students: [], teachers: [] }
      }
    } catch (e) {
      // fallback
    } finally {
      isSearching.value = false
    }
  }, 200)
}

watch(searchQuery, (newVal) => {
  performGlobalSearch(newVal)
})

const filteredSearchResults = computed(() => {
  if (!searchQuery.value.trim()) return searchableLinks.value.slice(0, 7)
  const q = searchQuery.value.toLowerCase()
  return searchableLinks.value.filter(item =>
    item.name.toLowerCase().includes(q) ||
    item.other.toLowerCase().includes(q) ||
    item.category.toLowerCase().includes(q)
  )
})

const handleSearchEnter = () => {
  playClickSound()
  if (globalSearchResults.value.courses && globalSearchResults.value.courses.length > 0) {
    const target = globalSearchResults.value.courses[0].url
    closeAllDropdowns()
    router.visit(target)
    return
  }
  if (globalSearchResults.value.students && globalSearchResults.value.students.length > 0) {
    const target = globalSearchResults.value.students[0].url
    closeAllDropdowns()
    router.visit(target)
    return
  }
  if (globalSearchResults.value.teachers && globalSearchResults.value.teachers.length > 0) {
    const target = globalSearchResults.value.teachers[0].url
    closeAllDropdowns()
    router.visit(target)
    return
  }
  if (globalSearchResults.value.pages && globalSearchResults.value.pages.length > 0) {
    const target = globalSearchResults.value.pages[0].url
    closeAllDropdowns()
    router.visit(target)
    return
  }
  if (filteredSearchResults.value.length > 0) {
    const target = filteredSearchResults.value[0].href
    closeAllDropdowns()
    router.visit(target)
    return
  }
  if (searchQuery.value.trim()) {
    closeAllDropdowns()
    router.visit(`/admin/course-module/all?search=${encodeURIComponent(searchQuery.value.trim())}`)
  }
}

const notifTab = ref<'all' | 'unread'>('all')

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

const toggleFullscreen = () => {
  playTopBarSound()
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

const onFullscreenChange = () => {
  isFullscreen.value = !!document.fullscreenElement
}

const closeAllDropdowns = () => {
  isSearchOpen.value = false
  isTopSearchDropdownOpen.value = false
  isNotificationOpen.value = false
  isProfileOpen.value = false
  isSettingsOpen.value = false
  isQuickActionOpen.value = false
  isLangOpen.value = false
  isStatusOpen.value = false
  isDateOpen.value = false
}

const toggleDropdown = (target: 'search' | 'topsearch' | 'notification' | 'profile' | 'settings' | 'quick' | 'lang' | 'status' | 'date') => {
  const current = target === 'search' ? isSearchOpen.value
    : target === 'topsearch' ? isTopSearchDropdownOpen.value
    : target === 'notification' ? isNotificationOpen.value
    : target === 'profile' ? isProfileOpen.value
    : target === 'settings' ? isSettingsOpen.value
    : target === 'quick' ? isQuickActionOpen.value
    : target === 'lang' ? isLangOpen.value
    : target === 'status' ? isStatusOpen.value
    : isDateOpen.value

  closeAllDropdowns()

  if (target === 'search') {
    isSearchOpen.value = !current
    if (isSearchOpen.value && (!globalSearchResults.value.pages || globalSearchResults.value.pages.length === 0)) {
      performGlobalSearch('')
    }
  }
  else if (target === 'topsearch') {
    isTopSearchDropdownOpen.value = !current
    if (isTopSearchDropdownOpen.value && (!globalSearchResults.value.pages || globalSearchResults.value.pages.length === 0)) {
      performGlobalSearch('')
    }
  }
  else if (target === 'notification') isNotificationOpen.value = !current
  else if (target === 'profile') isProfileOpen.value = !current
  else if (target === 'settings') isSettingsOpen.value = !current
  else if (target === 'quick') isQuickActionOpen.value = !current
  else if (target === 'lang') isLangOpen.value = !current
  else if (target === 'status') isStatusOpen.value = !current
  else if (target === 'date') isDateOpen.value = !current
}

const handleDocumentClick = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.nav-dropdown-scope')) {
    closeAllDropdowns()
  }
}

const handleKeydown = (e: KeyboardEvent) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    toggleDropdown('search')
    if (isSearchOpen.value) {
      performGlobalSearch('')
    }
  } else if (e.key === 'Escape') {
    closeAllDropdowns()
    sidebarOpen.value = false
  }
}

onMounted(() => {
  showCurrentTab()
  initTheme()
  window.addEventListener('elms:tab', readTabUrl)
  window.addEventListener('keydown', handleKeydown)
  window.addEventListener('online', updateOnlineStatus)
  window.addEventListener('offline', updateOnlineStatus)
  window.addEventListener('click', handleDocumentClick)
  document.addEventListener('fullscreenchange', onFullscreenChange)
})

onUnmounted(() => {
  window.removeEventListener('elms:tab', readTabUrl)
  removeFinishListener()
  window.removeEventListener('keydown', handleKeydown)
  window.removeEventListener('online', updateOnlineStatus)
  window.removeEventListener('offline', updateOnlineStatus)
  window.removeEventListener('click', handleDocumentClick)
  document.removeEventListener('fullscreenchange', onFullscreenChange)
})
</script>

<template>
  <Head :title="pageTitle" />
  <GlobalToast />
  <GlobalLoadingOverlay />
  <div class="min-h-screen bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-200 selection:bg-indigo-500/30 transition-colors duration-200">
    <!-- Sidebar: the same menu component and colours as the student and teacher portals. -->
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
            <Link href="/admin/dashboard" class="sidebar-nav-item flex items-center gap-3 min-w-0 rounded-full px-1.5 py-1.5">
              <img :src="logoUrl" alt="E-LMS" class="w-9 h-9 rounded-full object-cover shrink-0" />
              <div class="min-w-0">
                <p class="text-[15px] font-semibold text-white leading-snug truncate">{{ currentLang === 'km' ? 'E-LMS អ្នកគ្រប់គ្រង' : 'E-LMS Admin' }}</p>
                <p class="text-[12px] font-normal text-[#9fb0d8] leading-snug truncate">{{ access.faculty || access.role || (currentLang === 'km' ? 'ផ្ទាំងអ្នកគ្រប់គ្រង' : 'Admin Portal') }}</p>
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
          roomy
          :lang="currentLang"
          :label="currentLang === 'km' ? 'ម៉ឺនុយអ្នកគ្រប់គ្រង' : 'Admin menu'"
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
          <Link href="/admin/dashboard" @click="sidebarOpen = false" class="sidebar-nav-item flex items-center gap-3 min-w-0 rounded-full px-1.5 py-1.5">
            <img :src="logoUrl" alt="E-LMS" class="w-9 h-9 rounded-full object-cover shrink-0" />
            <div class="min-w-0">
              <p class="text-[15px] font-semibold text-white leading-snug truncate">{{ currentLang === 'km' ? 'E-LMS អ្នកគ្រប់គ្រង' : 'E-LMS Admin' }}</p>
              <p class="text-[12px] font-normal text-[#9fb0d8] leading-snug truncate">{{ access.faculty || access.role || (currentLang === 'km' ? 'ផ្ទាំងអ្នកគ្រប់គ្រង' : 'Admin Portal') }}</p>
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
          roomy
          :lang="currentLang"
          :label="currentLang === 'km' ? 'ម៉ឺនុយអ្នកគ្រប់គ្រង' : 'Admin menu'"
          :active-key="activeNavKey"
          @go="pendingPath = $event; sidebarOpen = false"
          @logout="sidebarOpen = false; triggerLogout()"
        />
      </aside>
    </div>

    <!-- Top bar, beside the sidebar -->
    <header :class="[isSidebarCollapsed ? 'lg:left-[72px]' : 'lg:left-[272px]', 'fixed top-0 inset-x-0 z-40 h-16 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 transition-[left] duration-300 ease-out']">
      <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8 gap-3">
        <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
          <button
            type="button"
            data-topbar="menu"
            @click.stop="sidebarOpen = !sidebarOpen"
            :aria-label="currentLang === 'km' ? 'ម៉ឺនុយ' : 'Menu'"
            :aria-expanded="sidebarOpen"
            class="lg:hidden w-10 h-10 -ml-1.5 flex items-center justify-center rounded-full text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer shrink-0"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
          </button>

          <!-- Long White Pill Search Input with Dual Magnifying Glass Icons & Direct Dropdown -->
          <div class="relative hidden md:block nav-dropdown-scope">
            <div class="flex items-center bg-slate-50 dark:bg-slate-800 rounded-full px-3.5 py-1.5 w-60 xl:w-96 border border-slate-200 dark:border-slate-700 focus-within:ring-2 focus-within:ring-blue-500/40 focus-within:border-blue-500 transition-all">
              <svg @click="toggleDropdown('topsearch')" class="w-4 h-4 text-slate-400 mr-2 shrink-0 cursor-pointer hover:text-blue-600 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <input
                type="text"
                v-model="searchQuery"
                @focus="isTopSearchDropdownOpen = true; performGlobalSearch(searchQuery)"
                @keydown.enter="handleSearchEnter"
                @keydown.esc="isTopSearchDropdownOpen = false"
                :placeholder="currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា និស្សិត របាយការណ៍...' : 'Search courses, students, reports...'"
                class="bg-transparent text-xs text-slate-800 dark:text-slate-100 placeholder-slate-500 dark:placeholder-slate-400 focus:outline-none w-full"
              />
              <span class="text-[9.5px] text-slate-400 font-mono bg-white dark:bg-slate-900 px-1.5 py-0.5 rounded border border-slate-200 dark:border-slate-700 shrink-0 ml-1 select-none">⌘K</span>
              <svg @click="handleSearchEnter" class="w-4 h-4 text-slate-400 ml-1.5 shrink-0 cursor-pointer hover:text-blue-600 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>

            <!-- Top Search Dropdown Menu (Anchored directly under Search Bar) -->
            <Transition
              enter-active-class="transition duration-150 ease-out"
              enter-from-class="opacity-0 -translate-y-1 scale-98"
              enter-to-class="opacity-100 translate-y-0 scale-100"
              leave-active-class="transition duration-100 ease-in"
              leave-from-class="opacity-100 translate-y-0 scale-100"
              leave-to-class="opacity-0 -translate-y-1 scale-98"
            >
              <div
                v-if="isTopSearchDropdownOpen"
                @click.stop
                class="absolute left-0 mt-2 w-full min-w-[360px] max-w-[480px] rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xl p-2.5 z-50 overflow-hidden max-h-[460px] overflow-y-auto custom-scrollbar"
              >
                <!-- Loading State -->
                <div v-if="isSearching" class="flex items-center justify-center py-6 text-xs text-slate-400 gap-2">
                  <svg class="animate-spin w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                  <span>{{ currentLang === 'km' ? 'កំពុងស្វែងរក...' : 'Searching LMS database...' }}</span>
                </div>

                <div v-else class="space-y-3">
                  <!-- Courses Section -->
                  <div v-if="globalSearchResults.courses && globalSearchResults.courses.length > 0">
                    <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 flex items-center gap-1.5">
                      <span>📚</span> {{ currentLang === 'km' ? 'វគ្គសិក្សា' : 'Courses' }}
                    </div>
                    <div class="space-y-0.5">
                      <Link
                        v-for="c in globalSearchResults.courses"
                        :key="c.id"
                        :href="c.url"
                        @click="closeAllDropdowns"
                        class="flex items-center justify-between p-2 rounded-xl hover:bg-blue-50 dark:hover:bg-blue-900/30 text-slate-800 dark:text-slate-100 transition-colors group cursor-pointer"
                      >
                        <div class="min-w-0">
                          <p class="text-xs font-bold truncate group-hover:text-blue-600 dark:group-hover:text-blue-400">{{ c.title }}</p>
                          <p class="text-[10px] text-slate-400 font-mono">{{ c.code }}</p>
                        </div>
                        <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform">→</span>
                      </Link>
                    </div>
                  </div>

                  <!-- Students Section -->
                  <div v-if="globalSearchResults.students && globalSearchResults.students.length > 0">
                    <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                      <span>🎓</span> {{ currentLang === 'km' ? 'និស្សិត / សិស្ស' : 'Students' }}
                    </div>
                    <div class="space-y-0.5">
                      <Link
                        v-for="s in globalSearchResults.students"
                        :key="s.id"
                        :href="s.url"
                        @click="closeAllDropdowns"
                        class="flex items-center justify-between p-2 rounded-xl hover:bg-emerald-50 dark:hover:bg-emerald-900/30 text-slate-800 dark:text-slate-100 transition-colors group cursor-pointer"
                      >
                        <div class="min-w-0">
                          <p class="text-xs font-bold truncate group-hover:text-emerald-600 dark:group-hover:text-emerald-400">{{ s.name }}</p>
                          <p class="text-[10px] text-slate-400 truncate">{{ s.subtitle }}</p>
                        </div>
                        <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform">→</span>
                      </Link>
                    </div>
                  </div>

                  <!-- Teachers Section -->
                  <div v-if="globalSearchResults.teachers && globalSearchResults.teachers.length > 0">
                    <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                      <span>👨‍🏫</span> {{ currentLang === 'km' ? 'សាស្ត្រាចារ្យ / គ្រូ' : 'Faculty / Teachers' }}
                    </div>
                    <div class="space-y-0.5">
                      <Link
                        v-for="t in globalSearchResults.teachers"
                        :key="t.id"
                        :href="t.url"
                        @click="closeAllDropdowns"
                        class="flex items-center justify-between p-2 rounded-xl hover:bg-amber-50 dark:hover:bg-amber-900/30 text-slate-800 dark:text-slate-100 transition-colors group cursor-pointer"
                      >
                        <div class="min-w-0">
                          <p class="text-xs font-bold truncate group-hover:text-amber-600 dark:group-hover:text-amber-400">{{ t.name }}</p>
                          <p class="text-[10px] text-slate-400 truncate">{{ t.subtitle }}</p>
                        </div>
                        <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform">→</span>
                      </Link>
                    </div>
                  </div>

                  <!-- Navigation Modules -->
                  <div v-if="globalSearchResults.pages && globalSearchResults.pages.length > 0">
                    <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400 flex items-center gap-1.5">
                      <span>⚡</span> {{ currentLang === 'km' ? 'ទំព័រ & ម៉ូឌុល' : 'Navigation & Modules' }}
                    </div>
                    <div class="grid grid-cols-2 gap-1">
                      <Link
                        v-for="p in globalSearchResults.pages"
                        :key="p.url"
                        :href="p.url"
                        @click="closeAllDropdowns"
                        class="p-2 rounded-xl bg-slate-50/70 dark:bg-slate-800/60 hover:bg-purple-50 dark:hover:bg-purple-900/30 text-slate-800 dark:text-slate-100 transition-colors group cursor-pointer truncate"
                      >
                        <p class="text-xs font-bold truncate group-hover:text-purple-600 dark:group-hover:text-purple-400">
                          {{ currentLang === 'km' && p.title_km ? p.title_km : p.title }}
                        </p>
                        <p class="text-[9px] text-slate-400 uppercase tracking-tight truncate">{{ p.category }}</p>
                      </Link>
                    </div>
                  </div>

                  <!-- Empty result -->
                  <div v-if="(!globalSearchResults.courses?.length && !globalSearchResults.students?.length && !globalSearchResults.teachers?.length && !globalSearchResults.pages?.length)" class="py-6 text-center text-xs text-slate-400">
                    <p class="font-semibold text-slate-500">{{ currentLang === 'km' ? 'មិនមានទិន្នន័យត្រូវគ្នានឹង' : 'No matches found for' }} "{{ searchQuery }}"</p>
                    <p class="text-[11px] text-slate-400 mt-1">{{ currentLang === 'km' ? 'ចុច Enter ដើម្បីស្វែងរកក្នុងតារាងវគ្គសិក្សា' : 'Press Enter to search all courses' }}</p>
                  </div>
                </div>

                <!-- Footer with Command Palette trigger -->
                <div class="mt-2 pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[10px] text-slate-400">
                  <span class="flex items-center gap-1">
                    <kbd class="px-1 py-0.5 bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700">Enter</kbd> {{ currentLang === 'km' ? 'ជ្រើសរើស' : 'Select' }}
                  </span>
                  <button
                    type="button"
                    @click="isTopSearchDropdownOpen = false; isSearchOpen = true"
                    class="text-blue-600 dark:text-blue-400 font-bold hover:underline cursor-pointer"
                  >
                    {{ currentLang === 'km' ? 'បើកផ្ទាំងពេញលេញ (Ctrl+K) →' : 'Full Command Palette (Ctrl+K) →' }}
                  </button>
                </div>
              </div>
            </Transition>
          </div>
        </div>

        <!-- Right Side: Date Pill, Fullscreen, Bell, Settings Gear, Theme/Lang, Admin Profile Avatar -->
        <div class="flex items-center gap-1.5 sm:gap-2">

          <!-- Date Dropdown Pill (Fully Interactive with Presets & Picker) -->
          <div class="relative nav-dropdown-scope">
            <button
              @click.stop="toggleDropdown('date')"
              type="button"
              class="hidden sm:flex items-center gap-1.5 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 px-3.5 py-1.5 rounded-full text-xs font-semibold border border-slate-200 dark:border-slate-700 select-none mr-1 cursor-pointer transition-all active:scale-95 focus:outline-none"
              :title="currentLang === 'km' ? 'ជ្រើសរើសកាលបរិច្ឆេទ / ឆមាសសិក្សា' : 'Select Date / Academic Term'"
            >
              <span class="text-blue-500 text-xs">📅</span>
              <span class="font-bold text-slate-900 dark:text-slate-100">{{ dateDisplayLabel }}</span>
              <span class="text-slate-400 text-[10px] ml-0.5 transition-transform duration-200" :class="isDateOpen ? 'rotate-180 text-blue-600' : ''">⌄</span>
            </button>

            <!-- Date Dropdown Menu -->
            <Transition
              enter-active-class="transition duration-150 ease-out"
              enter-from-class="opacity-0 -translate-y-1 scale-95"
              enter-to-class="opacity-100 translate-y-0 scale-100"
              leave-active-class="transition duration-100 ease-in"
              leave-from-class="opacity-100 translate-y-0 scale-100"
              leave-to-class="opacity-0 -translate-y-1 scale-95"
            >
              <div
                v-if="isDateOpen"
                @click.stop
                class="absolute right-0 mt-2 w-72 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-3 z-50 overflow-hidden"
              >
                <div class="px-2 pb-2 mb-2 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                  <span class="text-xs font-bold text-slate-800 dark:text-white flex items-center gap-1.5">
                    <span>📅</span> {{ currentLang === 'km' ? 'កាលបរិច្ឆេទ & ឆមាសសិក្សា' : 'Date & Academic Term' }}
                  </span>
                  <span class="text-[10px] font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 px-2 py-0.5 rounded-md">Live</span>
                </div>

                <!-- Quick Preset Filter Buttons -->
                <div class="grid grid-cols-2 gap-1.5 mb-3">
                  <button
                    v-for="preset in datePresets"
                    :key="preset.id"
                    @click="selectDatePreset(preset)"
                    type="button"
                    :class="[
                      activeDatePreset === preset.id
                        ? 'bg-blue-600 text-white font-bold shadow-xs'
                        : 'bg-slate-50 dark:bg-slate-800/80 hover:bg-slate-100 dark:hover:bg-slate-700/80 text-slate-700 dark:text-slate-300 font-medium',
                      'px-2.5 py-1.5 rounded-xl text-xs text-left transition-all cursor-pointer truncate'
                    ]"
                  >
                    {{ currentLang === 'km' ? preset.label_km : preset.label_en }}
                  </button>
                </div>

                <!-- Direct Date Picker Input -->
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 space-y-1.5">
                  <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                    {{ currentLang === 'km' ? 'ជ្រើសរើសថ្ងៃជាក់លាក់' : 'Pick Specific Date' }}
                  </label>
                  <div class="flex items-center gap-2">
                    <input
                      type="date"
                      v-model="customDateInput"
                      @change="applyCustomDate"
                      class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-blue-500"
                    />
                    <button
                      @click="applyCustomDate"
                      type="button"
                      class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg cursor-pointer transition-colors shrink-0"
                    >
                      {{ currentLang === 'km' ? 'អនុវត្ត' : 'Apply' }}
                    </button>
                  </div>
                </div>
              </div>
            </Transition>
          </div>

          <!-- Mobile Search Button (Mobile Only) -->
          <button
            @click="toggleDropdown('search')"
            type="button"
            class="p-1.5 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white rounded-lg md:hidden focus:outline-none transition-colors cursor-pointer"
            :title="currentLang === 'km' ? 'ស្វែងរក' : 'Search'"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          </button>

          <!-- Language Switcher (Direct 1-Click Toggle: Khmer / English) -->
          <button
            type="button"
            @click="toggleLanguage"
            class="p-1 h-8 w-8 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all border border-slate-200 dark:border-slate-700 shadow-xs flex items-center justify-center cursor-pointer select-none active:scale-95 group focus:outline-none"
            :title="currentLang === 'km' ? 'Switch to English (ប្តូរទៅ English)' : 'ប្តូរទៅភាសាខ្មែរ (Switch to Khmer)'"
          >
            <img
              :src="currentLang === 'km' ? '/images/flags/km.svg' : '/images/flags/en.svg'"
              :alt="currentLang"
              class="w-4 h-3 object-cover rounded-[2px]"
            />
          </button>

          <!-- Theme Switcher (Crisp SVG Sun/Moon Icons) -->
          <button
            type="button"
            @click="toggleTheme($event)"
            class="h-8 w-8 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all border border-slate-200 dark:border-slate-700 shadow-xs flex items-center justify-center cursor-pointer select-none active:scale-95 group focus:outline-none"
            :title="isDark ? (currentLang === 'km' ? 'ប្តូរទៅ Light Mode' : 'Switch to Light Mode') : (currentLang === 'km' ? 'ប្តូរទៅ Dark Mode' : 'Switch to Dark Mode')"
          >
            <svg v-if="isDark" class="w-4 h-4 text-amber-400 group-hover:rotate-45 transition-transform duration-300" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/>
            </svg>
            <svg v-else class="w-4 h-4 text-indigo-400 group-hover:-rotate-12 transition-transform duration-300" fill="currentColor" viewBox="0 0 20 20">
              <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
            </svg>
          </button>

          <!-- Notifications Bell (White Circle with Red Badge Matching Image) -->
          <div class="relative nav-dropdown-scope">
            <button
              @click.stop="handleNotificationToggle"
              type="button"
              class="relative p-1.5 w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all shadow-xs flex items-center justify-center cursor-pointer select-none active:scale-95 group focus:outline-none"
              :title="currentLang === 'km' ? 'ការជូនដំណឹង' : 'Notifications'"
            >
              <svg class="w-4 h-4 text-slate-700 dark:text-slate-200 transition-transform duration-300 group-hover:rotate-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
              </svg>
              <!-- Notification Count Badge with Number -->
              <span
                v-if="unreadNotificationsCount > 0"
                class="absolute -top-1 -right-1 min-w-[17px] h-[17px] px-1 flex items-center justify-center rounded-full bg-[#f43f5e] text-white text-[9.5px] font-black leading-none ring-2 ring-white dark:ring-slate-900 shadow-sm select-none"
              >
                {{ unreadNotificationsCount > 99 ? '99+' : unreadNotificationsCount }}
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
                        notif.type === 'payments' ? 'bg-emerald-500/20 text-emerald-500 dark:text-emerald-400' :
                        notif.type === 'courses' ? 'bg-indigo-500/20 text-indigo-500 dark:text-indigo-400' :
                        notif.type === 'tickets' ? 'bg-amber-500/20 text-amber-500 dark:text-amber-400' : 'bg-cyan-500/20 text-cyan-500 dark:text-cyan-400',
                        'p-2 rounded-xl shrink-0 mt-0.5'
                      ]">
                        <svg v-if="notif.type === 'payments'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V6m0 12v-2m0 0c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <svg v-else-if="notif.type === 'courses'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <svg v-else-if="notif.type === 'tickets'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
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

                <div v-if="adminPages.some(entry => entry.href === '/admin/notifications')" class="p-2 border-t border-slate-100 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 text-center">
                  <Link
                    href="/admin/notifications"
                    @click="isNotificationOpen = false; playClickSound()"
                    class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 transition-colors"
                  >
                    {{ currentLang === 'km' ? 'មើលការជូនដំណឹងទាំងអស់ →' : 'View All Notifications →' }}
                  </Link>
                </div>
              </div>
            </transition>
          </div>

          <!-- Admin Profile Dropdown Menu (Avatar + Name ⌄) -->
          <div class="relative ml-1 nav-dropdown-scope">
            <button
              @click.stop="toggleDropdown('profile')"
              type="button"
              class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer"
            >
              <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-blue-600 text-sm font-bold shadow-xs shrink-0 overflow-hidden ring-1 ring-slate-200 dark:ring-slate-700">
                <img
                  v-if="user.avatar"
                  :src="user.avatar"
                  alt="Admin Profile"
                  class="w-full h-full object-cover"
                />
                <span v-else>👤</span>
              </div>
              <div class="hidden md:flex items-center gap-1 text-left">
                <span class="text-xs font-bold text-slate-900 dark:text-white">{{ user.name || 'Admin' }}</span>
                <span class="text-slate-400 text-[10px] transition-transform duration-200" :class="isProfileOpen ? 'rotate-180 text-blue-400' : ''">⌄</span>
              </div>
            </button>

            <!-- Profile Account Dropdown with Multi-Account Switcher -->
            <ProfileAccountDropdown
              :user="user"
              :is-open="isProfileOpen"
              :locale="currentLang"
              role="admin"
              @close="isProfileOpen = false"
              @logout="logout"
              @trigger-avatar-upload="triggerAvatarUpload(); isProfileOpen = false"
              @manage-profile="isAdminProfileModalOpen = true; isProfileOpen = false"
            />
          </div>

        </div>

      </div>
    </header>

    <!-- Global Command Palette Modal (Search Dialog) -->
    <div v-if="isSearchOpen" class="fixed inset-0 z-50 flex items-start justify-center pt-16 sm:pt-24 px-4">
      <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity" @click="isSearchOpen = false"></div>
      <div class="relative w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 rounded-2xl shadow-2xl overflow-hidden z-50">
        <!-- Search Input Header -->
        <div class="flex items-center px-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/90">
          <svg class="w-5 h-5 text-indigo-500 dark:text-indigo-400 shrink-0 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          <input
            v-model="searchQuery"
            @input="performGlobalSearch(searchQuery)"
            @keydown.enter="handleSearchEnter"
            @keydown.esc="isSearchOpen = false"
            type="text"
            :placeholder="currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា និស្សិត គ្រូ ឬម៉ូឌុលប្រព័ន្ធ...' : 'Search courses, students, teachers, or modules...'"
            class="w-full bg-transparent py-4 text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none"
            autofocus
          />
          <button @click="isSearchOpen = false" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-white rounded-lg cursor-pointer">
            <kbd class="px-2 py-0.5 text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 rounded border border-slate-200 dark:border-slate-700">ESC</kbd>
          </button>
        </div>

        <!-- Search Results List -->
        <div class="max-h-96 overflow-y-auto p-3 custom-scrollbar">
          <!-- Loading State -->
          <div v-if="isSearching" class="p-8 text-center text-slate-400 text-xs flex items-center justify-center gap-2">
            <svg class="animate-spin w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <span>{{ currentLang === 'km' ? 'កំពុងស្វែងរកក្នុងមូលដ្ឋានទិន្នន័យ E-LMS...' : 'Searching E-LMS database...' }}</span>
          </div>

          <div v-else-if="filteredSearchResults.length === 0 && (!globalSearchResults.courses?.length && !globalSearchResults.students?.length && !globalSearchResults.teachers?.length)" class="p-8 text-center text-slate-500 dark:text-slate-400 text-sm">
            {{ currentLang === 'km' ? 'មិនរកឃើញទិន្នន័យស្វែងរកឡើយ' : 'No results found' }}
          </div>

          <div v-else class="space-y-3">
            <!-- Global Courses Section -->
            <div v-if="globalSearchResults.courses && globalSearchResults.courses.length > 0">
              <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 flex items-center gap-1.5">
                <span>📚</span> {{ currentLang === 'km' ? 'វគ្គសិក្សា' : 'Courses' }}
              </div>
              <div class="space-y-1">
                <Link
                  v-for="c in globalSearchResults.courses"
                  :key="'cmd-c-' + c.id"
                  :href="c.url"
                  @click="isSearchOpen = false"
                  class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-blue-50 dark:hover:bg-blue-900/30 border border-transparent hover:border-blue-200 dark:hover:border-blue-800 transition-all cursor-pointer"
                >
                  <div class="min-w-0">
                    <h4 class="text-xs font-semibold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-300 truncate">{{ c.title }}</h4>
                    <p class="text-[10px] text-slate-400 font-mono">{{ c.code }}</p>
                  </div>
                  <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform shrink-0">→</span>
                </Link>
              </div>
            </div>

            <!-- Global Students Section -->
            <div v-if="globalSearchResults.students && globalSearchResults.students.length > 0">
              <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                <span>🎓</span> {{ currentLang === 'km' ? 'និស្សិត / សិស្ស' : 'Students' }}
              </div>
              <div class="space-y-1">
                <Link
                  v-for="s in globalSearchResults.students"
                  :key="'cmd-s-' + s.id"
                  :href="s.url"
                  @click="isSearchOpen = false"
                  class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-emerald-50 dark:hover:bg-emerald-900/30 border border-transparent hover:border-emerald-200 dark:hover:border-emerald-800 transition-all cursor-pointer"
                >
                  <div class="min-w-0">
                    <h4 class="text-xs font-semibold text-slate-800 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-300 truncate">{{ s.name }}</h4>
                    <p class="text-[10px] text-slate-400 truncate">{{ s.subtitle }}</p>
                  </div>
                  <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform shrink-0">→</span>
                </Link>
              </div>
            </div>

            <!-- Global Teachers Section -->
            <div v-if="globalSearchResults.teachers && globalSearchResults.teachers.length > 0">
              <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                <span>👨‍🏫</span> {{ currentLang === 'km' ? 'សាស្ត្រាចារ្យ / គ្រូបង្រៀន' : 'Teachers' }}
              </div>
              <div class="space-y-1">
                <Link
                  v-for="t in globalSearchResults.teachers"
                  :key="'cmd-t-' + t.id"
                  :href="t.url"
                  @click="isSearchOpen = false"
                  class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-amber-50 dark:hover:bg-amber-900/30 border border-transparent hover:border-amber-200 dark:hover:border-amber-800 transition-all cursor-pointer"
                >
                  <div class="min-w-0">
                    <h4 class="text-xs font-semibold text-slate-800 dark:text-white group-hover:text-amber-600 dark:group-hover:text-amber-300 truncate">{{ t.name }}</h4>
                    <p class="text-[10px] text-slate-400 truncate">{{ t.subtitle }}</p>
                  </div>
                  <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform shrink-0">→</span>
                </Link>
              </div>
            </div>

            <!-- System Modules and Navigation -->
            <div v-if="filteredSearchResults.length > 0">
              <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                <span>⚡</span> {{ currentLang === 'km' ? 'ទំព័រ & មុខងារគ្រប់គ្រងប្រព័ន្ធ' : 'Pages & Admin Features' }}
              </div>
              <div class="space-y-1">
                <Link
                  v-for="res in filteredSearchResults"
                  :key="res.href"
                  :href="res.href"
                  @click="isSearchOpen = false"
                  class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-600/15 border border-transparent hover:border-indigo-200 dark:hover:border-indigo-500/30 transition-all cursor-pointer"
                >
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-500/20 text-slate-500 dark:text-slate-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors shrink-0 flex items-center justify-center">
                      <Search class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                      <h4 class="text-xs font-semibold text-slate-800 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-200 transition-colors truncate">{{ res.name }}</h4>
                      <p class="text-[10px] text-slate-500 dark:text-slate-400 uppercase tracking-wide truncate">{{ res.category }}</p>
                    </div>
                  </div>
                  <svg class="w-4 h-4 text-slate-400 dark:text-slate-600 group-hover:text-indigo-500 dark:group-hover:text-indigo-400 transition-colors shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Command Palette Footer -->
        <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-900/90 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
          <div class="flex items-center gap-3">
            <span><kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded text-[10px]">Ctrl K</kbd> {{ currentLang === 'km' ? 'ដើម្បីបើក/បិទ' : 'to toggle' }}</span>
            <span><kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded text-[10px]">ESC</kbd> {{ currentLang === 'km' ? 'ដើម្បីចាកចេញ' : 'to close' }}</span>
            <span><kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded text-[10px]">Enter</kbd> {{ currentLang === 'km' ? 'ជ្រើសរើស' : 'to select' }}</span>
          </div>
          <span class="text-indigo-600 dark:text-indigo-400 font-medium">E-LMS Command Palette</span>
        </div>
      </div>
    </div>

    <!-- Main Content Area -->
    <main :class="[isSidebarCollapsed ? 'lg:pl-[72px]' : 'lg:pl-[272px]', 'pt-20 pb-12 transition-[padding] duration-300 ease-out']">
      <div class="px-4 sm:px-6 lg:px-8">
        <!-- Pages of the same menu -->
        <nav
          v-if="siblingPages.length"
          ref="siblingRow"
          :aria-label="currentLang === 'km' ? 'ទំព័រពាក់ព័ន្ធ' : 'Related pages'"
          data-related
          class="relative mb-4 flex gap-1.5 overflow-x-auto [scrollbar-width:none]"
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
              'inline-flex shrink-0 items-center gap-2 h-9 px-4 rounded-full text-[13px] font-medium transition-colors'
            ]"
          >
            {{ rowText(entry) }}
            <span v-if="entry.badge && inboxCounts[entry.badge]" class="min-w-5 h-5 px-1.5 rounded-full bg-rose-600 text-white text-[11.5px] font-semibold leading-5 text-center tabular-nums">{{ badgeOf(inboxCounts[entry.badge]!) }}</span>
          </Link>
        </nav>
        <!-- Page Header (Suppressed on Admin Dashboard and Auth Module to Match Clean Reference UI) -->
        <header class="mb-5" v-if="!plain && ($slots.header || title) && $page.url !== '/admin/dashboard' && !$page.url.startsWith('/admin/auth')">
          <slot name="header">
            <h2 class="text-2xl font-black leading-relaxed bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-800 dark:from-white dark:via-slate-100 dark:to-slate-300 bg-clip-text text-transparent sm:truncate sm:text-3xl tracking-normal font-sans">{{ title }}</h2>
          </slot>
        </header>

        <!-- Page Content Slot -->
        <slot />
      </div>
    </main>

    <!-- Hidden Avatar File Input -->
    <input
      ref="avatarInput"
      type="file"
      accept="image/*"
      class="hidden"
      @change="handleAvatarChange"
    />

    <!-- Admin Personal Profile & Security Modal -->
    <AdminProfileModal
      :show="isAdminProfileModalOpen"
      :user="user"
      @close="isAdminProfileModalOpen = false"
      @trigger-avatar-upload="triggerAvatarUpload"
    />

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

