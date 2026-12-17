<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import { useTheme, initTheme } from '@/composables/useTheme'
import { useLoading } from '@/composables/useLoading'
import { useStudentNotifications } from '@/composables/useStudentNotifications'
import GlobalToast from '@/Components/GlobalToast.vue'
import GlobalLoadingOverlay from '@/Components/GlobalLoadingOverlay.vue'
import AiTutorFloatingWidget from '@/Components/AiTutorFloatingWidget.vue'
import LogoutConfirmModal from '@/Components/LogoutConfirmModal.vue'
import AiSupportModal from '@/Components/Student/AiSupportModal.vue'
import CommandPalette from '@/Components/Student/CommandPalette.vue'
import Sidebar from '@/Components/Student/Sidebar.vue'
import Topbar from '@/Components/Student/Topbar.vue'
import TutorialGuideModal from '@/Components/Student/TutorialGuideModal.vue'
import type { NavItem, NavSection, NavSubItem } from '@/Components/Student/studentNav'
import { resizeAvatarFile } from '@/composables/resizeAvatar'

const { isDark, toggleTheme, setTheme } = useTheme()
const { showLoading, hideLoading } = useLoading()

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

// What the sidebar and the account menu show about the student.
const student = computed(() => ({
  name: studentDisplayName.value as string,
  id: String(studentId.value),
  email: user.value?.email as string | undefined,
  avatar: (user.value?.avatar_url || user.value?.avatar || null) as string | null,
}))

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

const currentLang = computed(() => i18n.locale.value)

const toggleLanguage = () => {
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
}

// Search and shortcuts (Ctrl K)
const isPaletteOpen = ref(false)
const openAiSupport = () => window.dispatchEvent(new CustomEvent('open-ai-support'))
const openTutorial = () => window.dispatchEvent(new Event('open-student-tutorial'))
const runPaletteAction = (action: 'refresh' | 'theme' | 'language' | 'support' | 'tutorial') => {
  if (action === 'refresh') refreshPageData()
  else if (action === 'theme') handleThemeToggle()
  else if (action === 'language') toggleLanguage()
  else if (action === 'support') openAiSupport()
  else openTutorial()
}

// Reload the current page's data without a full page load.
const isRefreshingPage = ref(false)
const refreshPageData = () => {
  if (isRefreshingPage.value) return
  isRefreshingPage.value = true
  router.reload({ onFinish: () => { isRefreshingPage.value = false } })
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
  'My Learning': { km: 'ការសិក្សារបស់ខ្ញុំ', en: 'My Learning' },
  'Learning Materials': { km: 'ឯកសារមេរៀន', en: 'Learning Materials' },
  'AI Performance Analysis': { km: 'ការវិភាគលទ្ធផលដោយ AI', en: 'AI Performance Analysis' },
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

// Some pages pass their labels in one language only, so a label is matched in either.
const getBreadcrumbLabel = (label: string): string => {
  const known = breadcrumbTranslations[label] ?? Object.values(breadcrumbTranslations).find(b => b.km === label)
  return known ? (currentLang.value === 'km' ? known.km : known.en) : label
}
const topbarCrumbs = computed(() => dynamicBreadcrumbs.value.map(c => ({ label: getBreadcrumbLabel(c.label), href: c.href })))

const pageTitle = computed(() => {
  if (props.title) return props.title
  const crumbs = dynamicBreadcrumbs.value
  return crumbs.length > 0 ? getBreadcrumbLabel(crumbs[crumbs.length - 1].label) : (currentLang.value === 'km' ? 'ផ្ទាំងសិស្ស' : 'Student Panel')
})

const {
  items: notifications,
  unread: unreadNotificationsCount,
  markRead: markNotificationRead,
  markAllRead: markAllNotificationsRead,
} = useStudentNotifications()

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
  settings: 'account',
}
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

  warmupPrimaryStudentRoutes()
  window.addEventListener('online', updateOnlineStatus)
  window.addEventListener('offline', updateOnlineStatus)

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
  window.removeEventListener('online', updateOnlineStatus)
  window.removeEventListener('offline', updateOnlineStatus)
})
</script>

<template>
  <Head :title="pageTitle" />
  <GlobalToast />
  <GlobalLoadingOverlay />
  <!-- Thin bar while the next page loads -->
  <div v-if="isNavLoading" class="pointer-events-none fixed inset-x-0 top-0 z-[100] h-0.5 overflow-hidden bg-fill-strong">
    <div class="h-full w-1/2 animate-[navShimmer_0.9s_ease-in-out_infinite] bg-accent"></div>
  </div>
  <div class="min-h-screen bg-canvas text-[#1f1f1f] dark:text-[#eef2f9] notranslate" translate="no">
    <Sidebar
      v-model:drawer-open="sidebarOpen"
      :sections="sidebarSections"
      :lang="currentLang"
      :expanded="expandedModules"
      :is-direct-active="isDirectActive"
      :is-sub-active="isSubActive"
      :collapsed="isSidebarCollapsed"
      :student="student"
      @go="pendingNavPath = $event"
      @toggle="toggleModule"
      @peek="prefetchRoute"
      @peek-module="prefetchModuleChildren"
      @logout="logout"
    />

    <Topbar
      :lang="currentLang"
      :crumbs="topbarCrumbs"
      :collapsed="isSidebarCollapsed"
      :dark="isDark"
      :online="isOnline"
      :notifications="notifications"
      :unread="unreadNotificationsCount"
      :student="student"
      :course-count="enrolledCoursesCount"
      :refreshing="isRefreshingPage"
      :uploading="isUploadingAvatar"
      @menu="sidebarOpen = true"
      @collapse="toggleSidebarCollapse"
      @search="isPaletteOpen = true"
      @language="toggleLanguage"
      @theme="handleThemeToggle"
      @read-notification="markNotificationRead"
      @read-all-notifications="markAllNotificationsRead"
      @support="openAiSupport"
      @tutorial="openTutorial"
      @refresh="refreshPageData"
      @photo="triggerAvatarUpload"
      @logout="logout"
    />
    <input ref="avatarInput" type="file" accept="image/*" class="hidden" @change="handleAvatarChange" />

    <CommandPalette v-model:open="isPaletteOpen" :lang="currentLang" @run="runPaletteAction" />

    <main :class="[isSidebarCollapsed ? 'lg:pl-sidebar-rail' : 'lg:pl-sidebar', 'min-h-[calc(100vh-var(--ds-topbar))] pb-24 transition-[padding] duration-drawer ease-ui']">
      <div class="px-4 sm:px-6 lg:px-8 xl:px-10 py-6 max-w-[1600px] mx-auto space-y-6">
        <slot />
      </div>
    </main>

    <!-- 24/7 AI Tutor Assistant Floating Button & Drawer -->
    <AiTutorFloatingWidget v-if="!$page.url.startsWith('/student/ai-tutor') && !$page.url.startsWith('/student/ai-path/next-course') && !$page.url.startsWith('/student/ai-path/weak-topics')" neutral />

    <!-- Opened from the account menu and the command palette -->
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
@keyframes navShimmer {
  0% {
    transform: translateX(-100%);
  }
  100% {
    transform: translateX(300%);
  }
}
</style>
