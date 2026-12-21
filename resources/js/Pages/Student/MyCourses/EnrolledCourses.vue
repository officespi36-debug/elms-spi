<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import {
  Info,
  Play,
  Award,
  Link2,
  BookOpen,
  Layers,
  Clock,
  RefreshCw,
  Check,
  CheckCircle2,
  ChevronDown,
  Compass,
  Search,
  X,
} from 'lucide-vue-next'

const { t, currentLang } = useLanguage()

interface EnrolledCourseItem {
  id: number
  enrollment_id?: number
  is_new?: boolean
  enrolled_by?: {
    name: string
    name_kh?: string | null
    role?: string
    avatar?: string
  } | null
  enrolled_relative?: string
  enrolled_relative_km?: string
  source?: string
  slug: string
  title: string
  titleKh?: string
  thumbnail?: string | null
  category: string
  categoryKh?: string
  subject?: string | null
  subjectKh?: string | null
  status: 'in_progress' | 'not_started' | 'completed' | 'coming_soon' | 'no_content'
  statusLabel: string
  progress: number
  progress_percentage?: number
  teacher: {
    name: string
    name_kh?: string
    avatar?: string | null
    role?: string
  }
  currentChapter: string
  currentChapterKh?: string
  currentModuleIndex?: number
  totalChapters: number
  completedChapters: number
  currentLesson: string
  currentLessonKh?: string
  completedLessons: number
  totalLessons: number
  remainingTime: string
  remainingTimeKh?: string
  last_accessed_at?: string | null
  last_accessed_km?: string | null
  lastAccessed?: string | null
  lastAccessedTimeMs: number
  enrolledTimestampMs?: number
  enrolledDate: string
  enrolledDateKh?: string
  overviewHref: string
  learningHref: string
  has_certificate?: boolean
  certificateHref?: string | null
  themeColor: string
  accentGradient: string
  illustrationType: 'web' | 'database' | 'python' | 'uiux'
}

const props = defineProps<{
  enrollments?: EnrolledCourseItem[]
  counts?: {
    all: number
    in_progress: number
    not_started: number
    completed: number
    coming_soon?: number
  }
  summary?: {
    overallProgress: number
    totalLessonsDone: number
    totalLessonsAll: number
    certificatesCount: number
  }
  categories?: string[]
  categoryOptions?: Array<{
    value: string
    label_en: string
    label_km: string
  }>
  subjectOptions?: Array<{
    value: string
    label_en: string
    label_km: string
  }>
  pagination?: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
  filters?: {
    status?: string
    category?: string
    subject?: string
    sort?: string
    q?: string
    view?: string
    page?: number
  }
}>()

const activeTab = ref<'all' | 'in_progress' | 'not_started' | 'completed' | 'coming_soon'>(
  (props.filters?.status as any) || 'all'
)
const searchQuery = ref(props.filters?.q || '')
const selectedCategory = ref(props.filters?.category || 'all')
const selectedSubject = ref(props.filters?.subject || 'all')
const selectedSort = ref(props.filters?.sort || 'newest')
const isLoading = ref(false)
const loadError = ref<string | null>(null)
const currentPage = ref(props.pagination?.current_page || props.filters?.page || 1)
const resolveInitialViewMode = (): 'grid' | 'list' => {
  if (typeof window !== 'undefined') {
    const urlView = new URLSearchParams(window.location.search).get('view')
    if (urlView === 'grid' || urlView === 'list') {
      try { localStorage.setItem('elms_courses_view', urlView) } catch (e) {}
      return urlView
    }
  }
  if (props.filters?.view === 'grid' || props.filters?.view === 'list') {
    if (typeof window !== 'undefined') {
      try { localStorage.setItem('elms_courses_view', props.filters.view) } catch (e) {}
    }
    return props.filters.view
  }
  if (typeof window !== 'undefined') {
    try {
      const savedLocal = localStorage.getItem('elms_courses_view')
      if (savedLocal === 'grid' || savedLocal === 'list') return savedLocal
    } catch (e) {}
  }
  return 'grid'
}

const viewMode = ref<'grid' | 'list'>(resolveInitialViewMode())

watch(() => props.filters?.view, (v) => {
  if (typeof window !== 'undefined') {
    const urlView = new URLSearchParams(window.location.search).get('view')
    if (urlView === 'grid' || urlView === 'list') {
      if (urlView !== viewMode.value) viewMode.value = urlView
      try { localStorage.setItem('elms_courses_view', urlView) } catch (e) {}
      return
    }
  }
  if ((v === 'grid' || v === 'list') && v !== viewMode.value) {
    viewMode.value = v
    if (typeof window !== 'undefined') {
      try { localStorage.setItem('elms_courses_view', v) } catch (e) {}
    }
  }
})
watch(() => props.filters?.status, (s) => {
  if (s) {
    activeTab.value = s as any
  }
})
watch(() => props.pagination?.current_page, (p) => {
  if (p) {
    currentPage.value = p
  }
})

const activeDropdownId = ref<number | null>(null)
const searchInputRef = ref<HTMLInputElement | null>(null)
const copyLinkSuccessId = ref<number | null>(null)
let debounceTimer: ReturnType<typeof setTimeout> | null = null

const getInitials = (name?: string) => {
  if (!name) return 'SP'
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) {
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
}

// Server-filtered, server-sorted, server-paginated enrolled courses from Database API
const courses = computed<EnrolledCourseItem[]>(() => {
  return props.enrollments ?? []
})

const allCourses = courses

const totalFiltered = computed(() => props.pagination?.total ?? courses.value.length)
const totalPages = computed(() => Math.max(1, props.pagination?.last_page ?? 1))
const paginatedCourses = courses

const pageNumbers = computed<number[]>(() => {
  return Array.from({ length: totalPages.value }, (_, idx) => idx + 1)
})

const counts = computed(() => {
  if (props.counts) {
    return {
      all: props.counts.all ?? 0,
      in_progress: props.counts.in_progress ?? 0,
      not_started: props.counts.not_started ?? 0,
      completed: props.counts.completed ?? 0,
      coming_soon: props.counts.coming_soon ?? 0,
    }
  }
  const in_progress = allCourses.value.filter(c => c.status === 'in_progress').length
  const not_started = allCourses.value.filter(c => c.status === 'not_started').length
  const completed = allCourses.value.filter(c => c.status === 'completed').length
  const coming_soon = allCourses.value.filter(c => c.status === 'coming_soon' || c.status === 'no_content').length
  const all = in_progress + not_started + completed + coming_soon
  return { all, in_progress, not_started, completed, coming_soon }
})

const categoryKhMap = computed<Record<string, string>>(() => {
  const map: Record<string, string> = {}
  for (const opt of props.categoryOptions || []) {
    if (opt.value && opt.label_km) {
      map[opt.value] = opt.label_km
    }
  }
  for (const c of courses.value) {
    if (c.category && c.categoryKh) {
      map[c.category] = c.categoryKh
    }
  }
  return map
})

const availableCategoryOptions = computed(() => {
  if (props.categoryOptions && props.categoryOptions.length > 0) {
    return props.categoryOptions
  }
  const list = props.categories && props.categories.length > 0
    ? props.categories
    : Array.from(new Set(courses.value.map(c => c.category).filter(Boolean)))
  return list.map(cat => ({
    value: cat,
    label_en: cat,
    label_km: categoryKhMap.value[cat] || (cat === 'Academic Studies' ? 'ការសិក្សាទូទៅ' : cat),
  }))
})

const localizedCategory = (category: string) => {
  if (currentLang.value === 'km') {
    return categoryKhMap.value[category] || (category === 'Academic Studies' ? 'ការសិក្សាទូទៅ' : category)
  }
  return category
}

const localizedCourseCategory = (course: EnrolledCourseItem) => {
  if (currentLang.value === 'km') {
    return course.categoryKh || localizedCategory(course.category)
  }
  return course.category
}

const availableSubjectOptions = computed(() => {
  if (props.subjectOptions && props.subjectOptions.length > 0) {
    return props.subjectOptions
  }
  const map = new Map<string, { value: string; label_en: string; label_km: string }>()
  for (const c of allCourses.value) {
    if (c.subject && !map.has(c.subject)) {
      map.set(c.subject, {
        value: c.subject,
        label_en: c.subject,
        label_km: c.subjectKh || c.subject,
      })
    }
  }
  return Array.from(map.values())
})

const localizedCourseSubject = (course: EnrolledCourseItem) => {
  if (!course.subject) return ''
  return currentLang.value === 'km' ? (course.subjectKh || course.subject) : course.subject
}

const localizedCourseTitle = (course: EnrolledCourseItem): string => {
  if (currentLang.value === 'km') {
    return course.titleKh || course.title
  }
  return course.title
}

const localizedTeacherName = (teacher?: { name: string; name_kh?: string } | null): string => {
  if (!teacher) return ''
  if (currentLang.value === 'km') {
    return teacher.name_kh || teacher.name
  }
  return teacher.name
}

const khLessonTitleMap: Record<string, string> = {
  'Unit 1: Introduction & Principles': 'មេរៀនទី១៖ ការណែនាំ និងគោលការណ៍គ្រឹះ',
  'Unit 2: Core Methodologies': 'មេរៀនទី២៖ វិធីសាស្ត្រស្នូល',
  'Unit 3: Practical Laboratory Case': 'មេរៀនទី៣៖ ករណីសិក្សាអនុវត្តជាក់ស្តែង',
  'Lesson 1': 'មេរៀនទី១',
}

const localizedCurrentLesson = (course: EnrolledCourseItem): string => {
  if (currentLang.value !== 'km') return course.currentLesson
  const kh = course.currentLessonKh
  if (kh && kh !== course.currentLesson) return kh
  return khLessonTitleMap[course.currentLesson] || kh || course.currentLesson
}

const khMonthMap: Record<string, string> = {
  Jan: 'មករា',
  Feb: 'កុម្ភៈ',
  Mar: 'មីនា',
  Apr: 'មេសា',
  May: 'ឧសភា',
  Jun: 'មិថុនា',
  Jul: 'កក្កដា',
  Aug: 'សីហា',
  Sep: 'កញ្ញា',
  Oct: 'តុលា',
  Nov: 'វិច្ឆិកា',
  Dec: 'ធ្នូ',
}

const localizedEnrolledDate = (course: EnrolledCourseItem): string => {
  if (currentLang.value !== 'km') return course.enrolledDate || ''
  if (course.enrolledDateKh) return course.enrolledDateKh
  return (course.enrolledDate || '').replace(/\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\b/g, (m) => khMonthMap[m] || m)
}

const localizedStatusLabel = (course: EnrolledCourseItem) => {
  if (course.status === 'coming_soon' || course.status === 'no_content') return t('នឹងមកដល់ឆាប់ៗ', 'Coming soon')
  if (course.status === 'not_started') return t('មិនទាន់ចាប់ផ្តើម', 'Not Started')
  if (course.status === 'in_progress') return t('កំពុងសិក្សា', 'In Progress')
  if (course.status === 'completed') return t('បានបញ្ចប់', 'Completed')
  return course.statusLabel
}

const localizedLastAccessed = (course: EnrolledCourseItem) => {
  const val = currentLang.value === 'km'
    ? (course.last_accessed_km || course.last_accessed_at || course.lastAccessed)
    : (course.last_accessed_at || course.lastAccessed)
  if (!val || val === 'Not started yet') {
    return t('មិនទាន់ចាប់ផ្តើមនៅឡើយ', 'Not started yet')
  }
  return val
}

const isRefreshing = ref(false)
const justSynced = ref(false)
let syncedTimer: ReturnType<typeof setTimeout> | null = null

const refreshEnrolled = () => {
  if (isRefreshing.value) return
  isRefreshing.value = true
  justSynced.value = false
  const params: Record<string, string | number> = {
    status: activeTab.value,
    category: selectedCategory.value,
    subject: selectedSubject.value,
    sort: selectedSort.value,
    view: viewMode.value,
    page: currentPage.value,
    refresh: 1,
  }
  if (searchQuery.value.trim()) {
    params.q = searchQuery.value.trim()
  }
  router.get('/student/my-courses/enrolled', params, {
    only: ['enrollments', 'counts', 'summary', 'categoryOptions', 'subjectOptions', 'pagination', 'filters'],
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onSuccess: () => {
      justSynced.value = true
      if (syncedTimer) clearTimeout(syncedTimer)
      syncedTimer = setTimeout(() => {
        justSynced.value = false
      }, 2200)
    },
    onFinish: () => {
      isRefreshing.value = false
    },
  })
}

const hasActiveFilters = computed(() => {
  return activeTab.value !== 'all' || selectedCategory.value !== 'all' || selectedSubject.value !== 'all' || searchQuery.value.trim().length > 0
})

const triggerServerFilter = (targetPage = 1) => {
  currentPage.value = targetPage
  loadError.value = null
  const params: Record<string, string | number> = {
    status: activeTab.value,
    category: selectedCategory.value,
    subject: selectedSubject.value,
    sort: selectedSort.value,
    view: viewMode.value,
    page: targetPage,
  }
  if (searchQuery.value.trim()) {
    params.q = searchQuery.value.trim()
  }
  router.get('/student/my-courses/enrolled', params, {
    only: ['enrollments', 'counts', 'pagination', 'filters'],
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onError: () => {
      loadError.value = t('មានបញ្ហាក្នុងការទាញយកទិន្នន័យវគ្គសិក្សា។ សូមព្យាយាមម្តងទៀត។', 'Unable to load your courses. Please try again.')
    },
  })
}

const prefetchTab = (tab: 'all' | 'in_progress' | 'not_started' | 'completed' | 'coming_soon') => {
  if (activeTab.value === tab) return
  const params: Record<string, string | number> = {
    status: tab,
    category: selectedCategory.value,
    subject: selectedSubject.value,
    sort: selectedSort.value,
    view: viewMode.value,
    page: 1,
  }
  if (searchQuery.value.trim()) {
    params.q = searchQuery.value.trim()
  }
  try {
    router.prefetch('/student/my-courses/enrolled', {
      data: params,
      only: ['enrollments', 'counts', 'pagination', 'filters'],
    }, { cacheFor: '2m' })
  } catch (e) {}
}

const goToPage = (page: number) => {
  if (page < 1 || page > totalPages.value || page === currentPage.value) return
  triggerServerFilter(page)
}

const onSearchInput = () => {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    triggerServerFilter(1)
  }, 250)
}

const prefetchedCourseHrefs = new Set<string>()
const prefetchHref = (href?: string | null) => {
  if (!href || href.includes('/continue') || prefetchedCourseHrefs.has(href)) return
  prefetchedCourseHrefs.add(href)
  try {
    router.prefetch(href, {}, { cacheFor: '3m' })
  } catch (e) {}
}

const prefetchCourse = (course: EnrolledCourseItem) => {
  prefetchHref(course?.learningHref)
  prefetchHref(course?.overviewHref)
  if (course?.has_certificate && course?.certificateHref) {
    prefetchHref(course.certificateHref)
  }
}

const warmupVisibleCourses = () => {
  // Proactively warm the first 3 visible courses (both Continue Learning & Details) so clicking is instant (0ms)
  const top = paginatedCourses.value.slice(0, 3)
  top.forEach((course, idx) => {
    setTimeout(() => prefetchHref(course.learningHref), 120 + idx * 140)
    setTimeout(() => prefetchHref(course.overviewHref), 220 + idx * 160)
  })
}

const changeTab = (tab: 'all' | 'in_progress' | 'not_started' | 'completed' | 'coming_soon') => {
  activeTab.value = tab
  triggerServerFilter(1)
}

const onCategoryChange = () => {
  triggerServerFilter(1)
}

const onSubjectChange = () => {
  triggerServerFilter(1)
}

const onSortChange = () => {
  triggerServerFilter(1)
}

const retryLoad = () => {
  loadError.value = null
  isLoading.value = true
  router.reload({
    onError: () => {
      loadError.value = t('មានបញ្ហាក្នុងការទាញយកទិន្នន័យវគ្គសិក្សា។ សូមព្យាយាមម្តងទៀត។', 'Unable to load your courses. Please try again.')
    },
    onFinish: () => {
      isLoading.value = false
    },
  })
}

const setViewMode = (mode: 'grid' | 'list') => {
  if (viewMode.value === mode) return
  viewMode.value = mode

  if (typeof window !== 'undefined') {
    try {
      localStorage.setItem('elms_courses_view', mode)
    } catch (e) {}
    try {
      const url = new URL(window.location.href)
      url.searchParams.set('view', mode)
      window.history.replaceState(window.history.state, '', url.toString())
    } catch (e) {}
  }

  // Save view preference to database via PATCH /student/preferences
  try {
    const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
    fetch('/student/preferences', {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
      },
      body: JSON.stringify({ courses_view: mode }),
    }).catch(() => {})
  } catch (e) {}
}

const resetFilters = () => {
  activeTab.value = 'all'
  searchQuery.value = ''
  selectedCategory.value = 'all'
  selectedSubject.value = 'all'
  selectedSort.value = 'newest'
  triggerServerFilter(1)
}

const toggleDropdown = (id: number, e: Event) => {
  e.stopPropagation()
  activeDropdownId.value = activeDropdownId.value === id ? null : id
}

const closeAllDropdowns = () => {
  activeDropdownId.value = null
}

const copyCourseLink = (course: EnrolledCourseItem) => {
  const url = `${window.location.origin}${course.overviewHref}`
  navigator.clipboard.writeText(url).then(() => {
    copyLinkSuccessId.value = course.id
    setTimeout(() => {
      copyLinkSuccessId.value = null
      activeDropdownId.value = null
    }, 1500)
  }).catch(() => {
    activeDropdownId.value = null
  })
}

// The card is a real link to the course details; a click on it only has to mark a
// NEW enrolment as seen (fire-and-forget) before Inertia navigates.
const markCourseSeen = (course: EnrolledCourseItem) => {
  if (!course.is_new || !course.enrollment_id) return
  try {
    const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
    fetch(`/student/enrollments/${course.enrollment_id}/seen`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
      },
    }).catch(() => {})
  } catch (e) {}
}

// ── Shared look (same system as the Browse page) ─────────────────────────────
// White surfaces with a hairline border, navy (#132247, the sidebar colour) for
// "selected", purple (#6a3df0) only for actions. No gradients, glow or glass.
// `nav-motion` keeps hover changes smooth when Windows animation effects are off.
type CourseTab = 'all' | 'in_progress' | 'not_started' | 'completed' | 'coming_soon'

const chipBase = 'nav-motion h-9 px-3.5 rounded-full border text-[13px] font-medium inline-flex items-center gap-2 shrink-0 whitespace-nowrap transition-[background-color,border-color,color] duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#162033]'
const chipActive = 'bg-[#132247] border-[#132247] text-white dark:bg-white dark:border-white dark:text-[#132247]'
const chipIdle = 'bg-white dark:bg-student-panel border-slate-200 dark:border-student-line text-slate-700 dark:text-slate-300 hover:bg-slate-50 hover:border-slate-300 dark:hover:bg-student-raised dark:hover:border-[#3b4a66]'
const chipCountActive = 'text-white/65 dark:text-[#132247]/60'
const chipCountIdle = 'text-slate-400 dark:text-slate-400'

const surface = 'bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line shadow-[0_1px_2px_rgba(15,23,42,0.035)] dark:shadow-none'
const selectBase = 'nav-motion appearance-none h-10 pl-4 pr-10 rounded-full bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:border-slate-300 dark:hover:border-[#3b4a66] text-[13px] font-medium text-slate-800 dark:text-slate-200 transition-[background-color,border-color,box-shadow] duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/40 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#162033]'
const toolBtn = 'nav-motion inline-flex items-center justify-center gap-2 h-10 px-4 rounded-full bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:bg-slate-50 hover:border-slate-300 dark:hover:bg-student-raised dark:hover:border-[#3b4a66] text-[13px] font-medium text-slate-700 dark:text-slate-200 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition-[background-color,border-color,color,box-shadow] duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#162033] disabled:opacity-60 disabled:cursor-wait whitespace-nowrap shrink-0'

const ctaBase = 'nav-motion inline-flex items-center justify-center gap-1.5 h-10 px-5 rounded-full text-[13px] font-semibold whitespace-nowrap transition-[background-color,border-color,color,box-shadow] duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#1e293b]'
const ctaTone: Record<'primary' | 'secondary' | 'disabled', string> = {
  primary: 'bg-[#6a3df0] hover:bg-[#5b30de] active:bg-[#4f27c8] text-white focus-visible:ring-[#6a3df0] cursor-pointer',
  secondary: 'bg-white dark:bg-transparent border border-slate-200 dark:border-student-line hover:bg-slate-50 hover:border-slate-300 dark:hover:bg-student-raised dark:hover:border-[#4b5b78] text-slate-700 dark:text-slate-200 focus-visible:ring-slate-400 cursor-pointer',
  disabled: 'bg-slate-100 dark:bg-student-raised text-slate-400 dark:text-slate-400 cursor-not-allowed',
}

const menuItem = 'nav-motion w-full flex items-center gap-2.5 h-10 px-3 rounded-xl text-[13px] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-student-raised transition-colors duration-150 text-left cursor-pointer focus:outline-none focus-visible:bg-slate-50 dark:focus-visible:bg-[#263449]'

const courseTabs = computed(() => {
  const list: Array<{ key: CourseTab; label: string; count: number }> = [
    { key: 'all', label: t('វគ្គសិក្សាទាំងអស់', 'All Courses'), count: counts.value.all },
    { key: 'in_progress', label: t('កំពុងសិក្សា', 'In Progress'), count: counts.value.in_progress },
    { key: 'not_started', label: t('មិនទាន់ចាប់ផ្តើម', 'Not Started'), count: counts.value.not_started },
    { key: 'completed', label: t('បានបញ្ចប់', 'Completed'), count: counts.value.completed },
  ]
  if ((counts.value.coming_soon || 0) > 0) {
    list.push({ key: 'coming_soon', label: t('នឹងមកដល់ឆាប់ៗ', 'Coming Soon'), count: counts.value.coming_soon || 0 })
  }
  return list
})

const hasNoLessons = (course: EnrolledCourseItem) =>
  course.totalLessons === 0 || course.status === 'coming_soon' || course.status === 'no_content'

const coursePct = (course: EnrolledCourseItem) =>
  Math.max(0, Math.min(100, Math.round(Number(course.progress_percentage ?? course.progress) || 0)))

// Small white status label on the picture, with a coloured dot.
const statusDot = (course: EnrolledCourseItem) => {
  if (course.status === 'completed') return 'bg-emerald-500'
  if (course.status === 'in_progress') return 'bg-[#6a3df0]'
  if (course.status === 'coming_soon' || course.status === 'no_content') return 'bg-amber-500'
  return 'bg-slate-400'
}

// The one action a card offers; the card itself opens the course details.
const courseCta = (course: EnrolledCourseItem): { key: string; label: string; tone: keyof typeof ctaTone; href?: string } => {
  if (hasNoLessons(course)) return { key: 'none', label: t('មិនទាន់មានមេរៀន', 'No lessons yet'), tone: 'disabled' }
  if (course.status === 'completed') return { key: 'review', label: t('ពិនិត្យឡើងវិញ', 'Review'), tone: 'secondary', href: course.learningHref }
  if (course.status === 'not_started') return { key: 'start', label: t('ចូលរៀន', 'Start'), tone: 'primary', href: course.learningHref }
  return { key: 'continue', label: t('បន្តការសិក្សា', 'Continue'), tone: 'primary', href: course.learningHref }
}

const progressLabel = (course: EnrolledCourseItem) =>
  currentLang.value === 'km'
    ? `បានរៀន ${course.completedLessons}/${course.totalLessons} មេរៀន`
    : `${course.completedLessons} of ${course.totalLessons} lessons done`

const thumbErrors = ref<Record<number, boolean>>({})
const avatarErrors = ref<Record<number, boolean>>({})

const formatEnrollmentMeta = (course: any) => {
  const source = course.source
  const enrolledBy = course.enrolled_by
  const relative = currentLang.value === 'km'
    ? (course.enrolled_relative_km || course.enrolled_relative || 'ថ្មីៗនេះ')
    : (course.enrolled_relative || 'Recently')
  const date = localizedEnrolledDate(course) || relative

  if (source === 'teacher' || source === 'admin') {
    if (enrolledBy?.name) {
      const actorName = currentLang.value === 'km'
        ? (enrolledBy.name_kh || enrolledBy.name)
        : enrolledBy.name
      return currentLang.value === 'km'
        ? `បញ្ចូលដោយ ${actorName} · ${relative}`
        : `Added by ${actorName} · ${relative}`
    }
    const actorRole = source === 'teacher' ? t('គ្រូបង្រៀន', 'Instructor') : t('អ្នកគ្រប់គ្រង', 'Admin')
    return currentLang.value === 'km'
      ? `បញ្ចូលដោយ ${actorRole} · ${relative}`
      : `Added by ${actorRole} · ${relative}`
  }

  if (source === 'self') {
    return currentLang.value === 'km'
      ? `អ្នកបានចុះឈ្មោះ · ${relative}`
      : `You enrolled · ${relative}`
  }

  if (source === 'payment') {
    return t('បានចុះឈ្មោះក្រោយការបង់ប្រាក់', 'Enrolled after payment')
  }

  // Legacy or manual enrollment
  return currentLang.value === 'km'
    ? `បានចុះឈ្មោះ · ${date}`
    : `Enrolled · ${date}`
}

const handleGlobalKeyDown = (e: KeyboardEvent) => {
  // Focus search on '/' key press
  if (e.key === '/' && !['INPUT', 'TEXTAREA'].includes((e.target as HTMLElement)?.tagName)) {
    e.preventDefault()
    searchInputRef.value?.focus()
  }
  // Close dropdown on Esc
  if (e.key === 'Escape' && activeDropdownId.value !== null) {
    activeDropdownId.value = null
  }
}

let removeStartListener: (() => void) | null = null
let removeFinishListener: (() => void) | null = null
let removeErrorListener: (() => void) | null = null
let loadingDelayTimer: ReturnType<typeof setTimeout> | null = null

onMounted(() => {
  window.addEventListener('click', closeAllDropdowns)
  window.addEventListener('keydown', handleGlobalKeyDown)
  warmupVisibleCourses()
  removeStartListener = router.on('start', (event) => {
    if (event.detail.visit.url.pathname.includes('/my-courses/enrolled') && !event.detail.visit.prefetch) {
      loadError.value = null
      if (loadingDelayTimer) clearTimeout(loadingDelayTimer)
      loadingDelayTimer = setTimeout(() => {
        isLoading.value = true
      }, 180)
    }
  })
  removeFinishListener = router.on('finish', () => {
    if (loadingDelayTimer) {
      clearTimeout(loadingDelayTimer)
      loadingDelayTimer = null
    }
    isLoading.value = false
  })
  removeErrorListener = router.on('exception', () => {
    if (loadingDelayTimer) {
      clearTimeout(loadingDelayTimer)
      loadingDelayTimer = null
    }
    isLoading.value = false
    loadError.value = t('មានបញ្ហាក្នុងការទាញយកទិន្នន័យវគ្គសិក្សា។ សូមព្យាយាមម្តងទៀត។', 'Unable to load your courses. Please try again.')
  })
})

onUnmounted(() => {
  window.removeEventListener('click', closeAllDropdowns)
  window.removeEventListener('keydown', handleGlobalKeyDown)
  if (debounceTimer) clearTimeout(debounceTimer)
  if (loadingDelayTimer) clearTimeout(loadingDelayTimer)
  if (removeStartListener) removeStartListener()
  if (removeFinishListener) removeFinishListener()
  if (removeErrorListener) removeErrorListener()
})
</script>

<template>
  <StudentLayout
    :title="t('វគ្គសិក្សារបស់ខ្ញុំ', 'My Courses')"
    :breadcrumbs="[
      { label: t('ផ្ទាំងគ្រប់គ្រង', 'Dashboard'), href: '/student/dashboard' },
      { label: t('ការសិក្សារបស់ខ្ញុំ', 'My Learning'), href: '/student/my-courses/enrolled' },
      { label: t('វគ្គសិក្សារបស់ខ្ញុំ', 'My Courses') }
    ]"
  >
    <div class="space-y-6 pb-32 font-['Inter','Kantumruy_Pro',sans-serif]">

      <!-- 1. HEADER: title, real overall progress, search and actions -->
      <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="min-w-0">
          <h1 class="text-2xl sm:text-[28px] leading-tight font-bold tracking-[-0.025em] text-slate-900 dark:text-white">
            {{ t('វគ្គសិក្សារបស់ខ្ញុំ', 'My Courses') }}
          </h1>
          <p class="mt-1.5 text-[13px] sm:text-sm text-slate-500 dark:text-slate-400">
            {{ t('ចូលប្រើវគ្គសិក្សាដែលអ្នកបានចុះឈ្មោះ តាមដានវឌ្ឍនភាព និងបន្តការសិក្សារបស់អ្នក។', 'Access your enrolled courses, track your learning progress, and continue learning.') }}
          </p>
          <div v-if="props.summary && counts.all > 0" class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-[13px] tabular-nums">
            <div class="inline-flex items-center gap-2.5">
              <span class="text-slate-500 dark:text-slate-400">{{ t('វឌ្ឍនភាពសរុប', 'Overall progress') }}</span>
              <span
                class="w-24 h-1.5 rounded-full bg-slate-200/80 dark:bg-student-raised overflow-hidden"
                role="progressbar"
                :aria-valuenow="props.summary.overallProgress"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="t('វឌ្ឍនភាពសរុប', 'Overall progress')"
              >
                <span class="block h-full rounded-full bg-[#6a3df0] dark:bg-[#8b6cf6]" :style="{ width: `${props.summary.overallProgress}%` }"></span>
              </span>
              <span class="font-semibold text-slate-900 dark:text-white">{{ props.summary.overallProgress }}%</span>
            </div>
            <span class="inline-flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
              <Layers class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400 shrink-0" />
              <span><span class="font-semibold text-slate-900 dark:text-white">{{ props.summary.totalLessonsDone }}/{{ props.summary.totalLessonsAll }}</span> {{ t('មេរៀនបានបញ្ចប់', 'lessons done') }}</span>
            </span>
          </div>
        </div>

        <!-- Search, browse, refresh -->
        <div class="flex items-center gap-2 w-full lg:w-auto">
          <div class="relative flex-1 lg:w-72 lg:flex-none">
            <label for="enrolled-search" class="sr-only">{{ t('ស្វែងរកវគ្គសិក្សា...', 'Search courses...') }}</label>
            <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
            <input
              id="enrolled-search"
              ref="searchInputRef"
              v-model="searchQuery"
              @input="onSearchInput"
              type="text"
              :placeholder="t('ស្វែងរកវគ្គសិក្សា...', 'Search courses...')"
              class="nav-motion w-full h-10 pl-10 pr-11 rounded-full bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:border-slate-300 dark:hover:border-[#3b4a66] focus:border-[#6a3df0] dark:focus:border-[#8b6cf6] focus:ring-2 focus:ring-[#6a3df0]/15 text-[13px] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition-[border-color,box-shadow] duration-150"
            />
            <button
              v-if="searchQuery"
              @click="searchQuery = ''; triggerServerFilter()"
              type="button"
              class="absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-student-raised cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50"
              :title="t('លុបការស្វែងរក', 'Clear Search')"
              :aria-label="t('លុបការស្វែងរក', 'Clear Search')"
            >
              <X class="w-3.5 h-3.5" />
            </button>
            <kbd
              v-else
              class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 items-center justify-center min-w-[20px] h-5 px-1 text-[11px] font-mono font-medium text-slate-400 dark:text-slate-400 bg-slate-50 dark:bg-student-inset border border-slate-200 dark:border-student-line rounded-[5px] pointer-events-none"
              :title="t('ចុច \'/\' ដើម្បីស្វែងរក', 'Press \'/\' to search')"
            >/</kbd>
          </div>

          <Link href="/student/browse" prefetch="hover" :class="toolBtn" :title="t('ស្វែងរកវគ្គថ្មី', 'Browse')">
            <Compass class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" />
            <span class="hidden sm:inline">{{ t('ស្វែងរកវគ្គថ្មី', 'Browse') }}</span>
          </Link>

          <button
            @click="refreshEnrolled"
            :disabled="isRefreshing"
            type="button"
            :class="[toolBtn, justSynced ? 'text-emerald-700! dark:text-emerald-300! border-emerald-200! dark:border-emerald-500/40!' : '']"
            :title="t('ផ្ទុកទិន្នន័យថ្មីពី Database', 'Sync live data from Database')"
          >
            <Check v-if="justSynced && !isRefreshing" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
            <RefreshCw v-else class="w-4 h-4 text-slate-500 dark:text-slate-400" :class="{ 'animate-spin': isRefreshing }" />
            <span class="hidden sm:inline">{{ isRefreshing ? t('កំពុងផ្ទុក...', 'Syncing...') : justSynced ? t('រួចរាល់', 'Synced') : t('ផ្ទុកឡើងវិញ', 'Refresh') }}</span>
          </button>
        </div>
      </header>

      <!-- 2. STATUS TABS + FILTERS -->
      <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <nav :aria-label="t('ស្ថានភាពវគ្គសិក្សា', 'Course status')" class="flex items-center gap-2 overflow-x-auto no-scrollbar -mx-1 px-1 py-0.5">
          <button
            v-for="tab in courseTabs"
            :key="tab.key"
            @mouseenter="prefetchTab(tab.key)"
            @click="changeTab(tab.key)"
            type="button"
            :aria-pressed="activeTab === tab.key ? 'true' : 'false'"
            :class="[chipBase, activeTab === tab.key ? chipActive : chipIdle]"
          >
            <span>{{ tab.label }}</span>
            <span :class="[activeTab === tab.key ? chipCountActive : chipCountIdle, 'text-[12px] tabular-nums']">{{ tab.count }}</span>
          </button>
        </nav>

        <div class="flex flex-wrap items-center gap-2">
          <div class="relative">
            <select v-model="selectedCategory" @change="onCategoryChange" :class="selectBase" :aria-label="t('គ្រប់ជំនាញ', 'All Majors')">
              <option value="all">{{ t('គ្រប់ជំនាញ', 'All Majors') }}</option>
              <option v-for="cat in availableCategoryOptions" :key="cat.value" :value="cat.value">
                {{ currentLang === 'km' ? (cat.label_km || cat.label_en) : cat.label_en }}
              </option>
            </select>
            <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none" />
          </div>

          <div v-if="availableSubjectOptions.length > 0" class="relative">
            <select v-model="selectedSubject" @change="onSubjectChange" :class="selectBase" :aria-label="t('គ្រប់មុខវិជ្ជា', 'All Subjects')">
              <option value="all">{{ t('គ្រប់មុខវិជ្ជា', 'All Subjects') }}</option>
              <option v-for="sub in availableSubjectOptions" :key="sub.value" :value="sub.value">
                {{ currentLang === 'km' ? (sub.label_km || sub.label_en) : sub.label_en }}
              </option>
            </select>
            <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none" />
          </div>

          <div class="relative">
            <select v-model="selectedSort" @change="onSortChange" :class="selectBase" :aria-label="t('តម្រៀបតាម', 'Sort by')">
              <option value="newest">{{ t('តម្រៀបតាម៖ ថ្មីបំផុត', 'Sort by: Newest') }}</option>
              <option value="oldest">{{ t('តម្រៀបតាម៖ ចាស់បំផុត', 'Sort by: Oldest') }}</option>
              <option value="progress">{{ t('វឌ្ឍនភាពខ្ពស់បំផុត', 'Highest Progress') }}</option>
              <option value="title">{{ t('ឈ្មោះវគ្គសិក្សា (A-Z)', 'Course Name (A-Z)') }}</option>
              <option value="recent">{{ t('ចូលមើលថ្មីៗ', 'Recently Accessed') }}</option>
            </select>
            <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none" />
          </div>

          <!-- Grid / list switch -->
          <div class="inline-flex items-center gap-0.5 p-1 rounded-full bg-slate-100 dark:bg-student-inset border border-slate-200 dark:border-student-line shrink-0">
            <button
              @click="setViewMode('grid')"
              @mouseup="($event.currentTarget as HTMLElement)?.blur()"
              type="button"
              :aria-pressed="viewMode === 'grid' ? 'true' : 'false'"
              :aria-label="t('ទម្រង់ក្រឡា', 'Grid View')"
              :title="t('ទម្រង់ក្រឡា', 'Grid View')"
              :class="[
                viewMode === 'grid'
                  ? 'bg-white dark:bg-student-raised text-slate-900 dark:text-white shadow-[0_1px_2px_rgba(15,23,42,0.12)]'
                  : 'text-slate-400 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200',
                'nav-motion w-8 h-8 rounded-full flex items-center justify-center transition-[background-color,color] duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50'
              ]"
            >
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" /><rect x="13.5" y="3.5" width="7" height="7" rx="1.5" /><rect x="3.5" y="13.5" width="7" height="7" rx="1.5" /><rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
              </svg>
            </button>
            <button
              @click="setViewMode('list')"
              @mouseup="($event.currentTarget as HTMLElement)?.blur()"
              type="button"
              :aria-pressed="viewMode === 'list' ? 'true' : 'false'"
              :aria-label="t('ទម្រង់បញ្ជី', 'List View')"
              :title="t('ទម្រង់បញ្ជី', 'List View')"
              :class="[
                viewMode === 'list'
                  ? 'bg-white dark:bg-student-raised text-slate-900 dark:text-white shadow-[0_1px_2px_rgba(15,23,42,0.12)]'
                  : 'text-slate-400 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200',
                'nav-motion w-8 h-8 rounded-full flex items-center justify-center transition-[background-color,color] duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50'
              ]"
            >
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- ERROR STATE WITH RETRY -->
      <div
        v-if="loadError"
        role="alert"
        class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-500/30 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
      >
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 9v4M12 17h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
            </svg>
          </div>
          <div>
            <p class="text-[14px] font-semibold text-rose-900 dark:text-rose-200">{{ t('មានបញ្ហាបណ្តាញ ឬទិន្នន័យ', 'Failed to load courses') }}</p>
            <p class="text-[13px] text-rose-700 dark:text-rose-300 mt-0.5">{{ loadError }}</p>
          </div>
        </div>
        <button type="button" @click="retryLoad" :class="[ctaBase, 'bg-rose-600 hover:bg-rose-500 text-white focus-visible:ring-rose-500 cursor-pointer shrink-0']">
          {{ t('ព្យាយាមម្តងទៀត', 'Retry') }}
        </button>
      </div>

      <!-- LOADING SKELETON (same shape as the cards) -->
      <div v-else-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" aria-busy="true">
        <div v-for="n in 6" :key="n" :class="[surface, 'rounded-2xl overflow-hidden']">
          <div class="m-2 mb-0 aspect-video rounded-xl bg-slate-100 dark:bg-student-raised animate-pulse"></div>
          <div class="p-5 animate-pulse">
            <div class="h-3 w-24 rounded bg-slate-200 dark:bg-student-raised"></div>
            <div class="mt-3 h-4 w-4/5 rounded bg-slate-200 dark:bg-student-raised"></div>
            <div class="mt-4 h-9 w-full rounded-lg bg-slate-100 dark:bg-student-raised"></div>
            <div class="mt-4 h-1.5 w-full rounded-full bg-slate-100 dark:bg-student-raised"></div>
            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-student-line flex justify-end">
              <div class="h-9 w-32 rounded-lg bg-slate-200 dark:bg-student-raised"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. COURSES -->
      <div v-else-if="courses.length > 0" class="space-y-6">

        <!-- GRID VIEW. The whole card opens the course details; the menu and the one
             action button sit above that link. -->
        <div v-if="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <article
            v-for="(course, idx) in paginatedCourses"
            :key="course.id"
            :style="{ animationDelay: `${Math.min(idx, 6) * 40}ms` }"
            @mouseenter="prefetchCourse(course)"
            :class="[surface, 'course-card nav-motion group relative flex flex-col rounded-2xl transition-[border-color,box-shadow] duration-200 ease-out hover:border-slate-300 dark:hover:border-[#3b4a66] hover:shadow-[0_8px_22px_-14px_rgba(15,23,42,0.24)] dark:hover:shadow-[0_10px_24px_-14px_rgba(0,0,0,0.58)]', activeDropdownId === course.id ? 'z-30' : '']"
          >
            <!-- Picture -->
            <div class="relative m-2 mb-0 aspect-[2/1] rounded-xl bg-slate-100 dark:bg-student-inset overflow-hidden">
              <img
                v-if="course.thumbnail && !thumbErrors[course.id]"
                :src="course.thumbnail"
                :alt="localizedCourseTitle(course)"
                loading="lazy"
                decoding="async"
                class="nav-motion w-full h-full object-cover transition-opacity duration-200 group-hover:opacity-[0.96]"
                @error="thumbErrors[course.id] = true"
              />
              <div v-else class="w-full h-full flex items-center justify-center text-slate-400 dark:text-slate-400 select-none">
                <BookOpen class="w-9 h-9" :stroke-width="1.5" />
              </div>

            </div>

            <!-- Body -->
            <div class="flex flex-col flex-1 p-4">
              <div class="flex items-center justify-between gap-2 min-w-0 min-h-8">
                <p class="text-[12px] font-medium text-slate-500 dark:text-slate-400 truncate min-w-0">
                  {{ localizedCourseCategory(course) }}<span v-if="course.subject"> · {{ localizedCourseSubject(course) }}</span>
                </p>
                <div class="relative z-20 flex items-center gap-2 shrink-0" @click.stop>
                  <span v-if="course.is_new" class="inline-flex items-center h-7 px-2.5 rounded-full bg-violet-50 dark:bg-violet-400/10 text-[11px] font-semibold text-[#6a3df0] dark:text-[#c4b5fd]">{{ t('ថ្មី', 'New') }}</span>
                  <span class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full bg-slate-50 dark:bg-student-inset border border-slate-200/80 dark:border-student-line text-[11px] font-medium text-slate-600 dark:text-slate-300 whitespace-nowrap">
                    <span :class="['w-1.5 h-1.5 rounded-full', statusDot(course)]" aria-hidden="true"></span>
                    {{ localizedStatusLabel(course) }}
                  </span>
                  <button
                    @click="toggleDropdown(course.id, $event)"
                    type="button"
                    class="nav-motion w-8 h-8 rounded-full text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-student-raised hover:text-slate-800 dark:hover:text-white flex items-center justify-center transition-colors duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]"
                    :title="t('ជម្រើសវគ្គសិក្សា', 'Course Options')"
                    :aria-label="t('ជម្រើសវគ្គសិក្សា', 'Course Options')"
                    :aria-expanded="activeDropdownId === course.id ? 'true' : 'false'"
                    aria-haspopup="menu"
                  >
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                      <path d="M10 6a1.6 1.6 0 110-3.2A1.6 1.6 0 0110 6zm0 5.6a1.6 1.6 0 110-3.2 1.6 1.6 0 010 3.2zm0 5.6a1.6 1.6 0 110-3.2 1.6 1.6 0 010 3.2z" />
                    </svg>
                  </button>

                  <div
                    v-show="activeDropdownId === course.id"
                    role="menu"
                    class="absolute right-0 top-full mt-1.5 w-56 rounded-2xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line shadow-[0_10px_28px_-12px_rgba(15,23,42,0.24)] dark:shadow-[0_14px_32px_-12px_rgba(0,0,0,0.6)] p-1.5 z-50"
                  >
                    <Link :href="course.overviewHref" role="menuitem" :class="menuItem" @click="markCourseSeen(course)">
                      <Info class="w-4 h-4 shrink-0 text-slate-400" />
                      <span>{{ t('ព័ត៌មានលម្អិតវគ្គសិក្សា', 'Course Details') }}</span>
                    </Link>
                    <Link v-if="!hasNoLessons(course)" :href="course.learningHref" role="menuitem" :class="menuItem">
                      <Play class="w-4 h-4 shrink-0 text-slate-400" />
                      <span>{{ course.status === 'not_started' ? t('ចាប់ផ្តើមរៀន', 'Start Learning') : (course.status === 'completed' ? t('ពិនិត្យវគ្គសិក្សាឡើងវិញ', 'Review Course') : t('បន្តការសិក្សា', 'Continue Learning')) }}</span>
                    </Link>
                    <Link v-if="course.status === 'completed' && course.has_certificate && course.certificateHref" :href="course.certificateHref" role="menuitem" :class="menuItem">
                      <Award class="w-4 h-4 shrink-0 text-emerald-500" />
                      <span>{{ t('ទាញយកវិញ្ញាបនបត្រ', 'Download Certificate') }}</span>
                    </Link>
                    <div class="my-1 h-px bg-slate-100 dark:bg-student-raised"></div>
                    <button @click="copyCourseLink(course)" type="button" role="menuitem" :class="[menuItem, 'justify-between']">
                      <span class="flex items-center gap-2.5">
                        <Link2 class="w-4 h-4 shrink-0 text-slate-400" />
                        <span>{{ copyLinkSuccessId === course.id ? t('បានចម្លងតំណរួចរាល់!', 'Copied to Clipboard!') : t('ចម្លងតំណវគ្គសិក្សា', 'Copy Course Link') }}</span>
                      </span>
                      <Check v-if="copyLinkSuccessId === course.id" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                    </button>
                  </div>
                </div>
              </div>

              <h3 class="mt-1 text-base leading-snug font-semibold text-slate-900 dark:text-white line-clamp-2">
                <Link
                  :href="course.overviewHref"
                  prefetch="hover"
                  cache-for="3m"
                  @click="markCourseSeen(course)"
                  class="nav-motion transition-colors duration-150 group-hover:text-[#6a3df0] dark:group-hover:text-[#b9a5ff] focus:outline-none focus-visible:outline-none! after:absolute after:inset-0 after:z-[1] after:rounded-2xl focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-[#6a3df0]"
                >
                  {{ localizedCourseTitle(course) }}
                </Link>
              </h3>

              <!-- Teacher + how the student was enrolled -->
              <div class="mt-3 flex items-center gap-2 text-[13px] min-w-0">
                <img
                  v-if="course.teacher.avatar && !avatarErrors[course.id]"
                  :src="course.teacher.avatar"
                  :alt="localizedTeacherName(course.teacher)"
                  loading="lazy"
                  decoding="async"
                  class="w-6 h-6 rounded-full object-cover ring-1 ring-slate-200 dark:ring-[#3b4a66] shrink-0"
                  @error="avatarErrors[course.id] = true"
                />
                <span v-else class="w-6 h-6 rounded-full bg-slate-100 dark:bg-student-raised text-slate-600 dark:text-slate-300 text-[10px] font-semibold flex items-center justify-center shrink-0" aria-hidden="true">
                  {{ getInitials(localizedTeacherName(course.teacher)) }}
                </span>
                <span class="text-slate-700 dark:text-slate-300 truncate">{{ localizedTeacherName(course.teacher) }}</span>
                <span class="ml-auto pl-2 text-[12px] text-slate-400 dark:text-slate-400 truncate max-w-[55%]">{{ formatEnrollmentMeta(course) }}</span>
              </div>

              <!-- Next lesson / all done -->
              <div
                v-if="course.status !== 'completed' && course.totalLessons > 0 && course.currentLesson"
                class="mt-3 flex items-center gap-2 min-h-8 text-[12px] min-w-0"
              >
                <Play class="w-3 h-3 text-[#6a3df0] dark:text-[#b9a5ff] fill-current shrink-0" />
                <span class="text-slate-500 dark:text-slate-400 shrink-0">{{ t('បន្ទាប់៖', 'Next:') }}</span>
                <span class="text-slate-800 dark:text-slate-200 font-medium truncate">
                  {{ localizedCurrentLesson(course) }}
                </span>
              </div>
              <div
                v-else-if="course.status === 'completed'"
                class="mt-3 flex items-center gap-2 min-h-8 text-[12px] min-w-0"
              >
                <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span class="text-slate-700 dark:text-slate-200 font-medium truncate">
                  {{ course.has_certificate ? t('បញ្ចប់គ្រប់មេរៀន • រួចរាល់សម្រាប់វិញ្ញាបនបត្រ', 'All lessons done • Certificate ready') : t('បានបញ្ចប់មេរៀនទាំងអស់ដោយជោគជ័យ', 'All lessons completed successfully') }}
                </span>
              </div>

              <!-- Progress -->
              <div v-if="course.totalLessons > 0" class="mt-3">
                <div class="flex items-center justify-between gap-2 text-[12px] tabular-nums">
                  <span class="text-slate-500 dark:text-slate-400">{{ progressLabel(course) }}</span>
                  <span class="font-semibold text-slate-700 dark:text-slate-200">{{ coursePct(course) }}%</span>
                </div>
                <div
                  class="mt-2 h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden"
                  role="progressbar"
                  :aria-valuenow="coursePct(course)"
                  aria-valuemin="0"
                  aria-valuemax="100"
                  :aria-label="progressLabel(course)"
                >
                  <div
                    :class="['h-full rounded-full', course.status === 'completed' ? 'bg-emerald-500' : 'bg-[#6a3df0] dark:bg-[#8b6cf6]']"
                    :style="{ width: coursePct(course) + '%' }"
                  ></div>
                </div>
              </div>

              <!-- Module · last visit -->
              <ul class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[12px] text-slate-500 dark:text-slate-400 tabular-nums">
                <template v-if="course.totalLessons === 0">
                  <li class="inline-flex items-center gap-1.5"><Layers class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" />{{ t('មិនទាន់មានមេរៀននៅឡើយទេ', 'No lessons yet') }}</li>
                </template>
                <template v-else>
                  <li class="inline-flex items-center gap-1.5">
                    <BookOpen class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" />
                    {{ currentLang === 'km' ? `ជំពូក/ម៉ូឌុល ${course.currentModuleIndex || 1} នៃ ${course.totalChapters}` : `Module ${course.currentModuleIndex || 1} of ${course.totalChapters}` }}
                  </li>
                  <li class="inline-flex items-center gap-1.5">
                    <Clock class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" />
                    {{ t('ចូលរៀនចុងក្រោយ៖', 'Last accessed:') }} {{ localizedLastAccessed(course) }}
                  </li>
                </template>
              </ul>

              <!-- Certificate + the one action -->
              <div class="mt-auto pt-4">
                <div class="flex items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-student-line">
                  <Link
                    v-if="course.status === 'completed' && course.has_certificate && course.certificateHref"
                    :href="course.certificateHref"
                    prefetch="hover"
                    cache-for="3m"
                    @pointerenter="prefetchHref(course.certificateHref)"
                    class="nav-motion relative z-[2] inline-flex items-center gap-1.5 text-[13px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline underline-offset-2 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                  >
                    <Award class="w-4 h-4 shrink-0" />
                    {{ t('វិញ្ញាបនបត្រ', 'Certificate') }}
                  </Link>
                  <span v-else></span>

                  <Link
                    v-if="courseCta(course).href"
                    :href="courseCta(course).href!"
                    prefetch="hover"
                    cache-for="3m"
                    @pointerenter="prefetchHref(course.learningHref)"
                    :class="[ctaBase, ctaTone[courseCta(course).tone], 'relative z-[2]']"
                  >
                    <Play v-if="courseCta(course).tone === 'primary'" class="w-3.5 h-3.5 fill-current shrink-0" />
                    <span>{{ courseCta(course).label }}</span>
                  </Link>
                  <button
                    v-else
                    type="button"
                    disabled
                    :title="t('មិនទាន់មានមេរៀននៅឡើយទេ', 'No lessons available yet')"
                    :class="[ctaBase, ctaTone.disabled, 'relative z-[2]']"
                  >
                    {{ courseCta(course).label }}
                  </button>
                </div>
              </div>
            </div>
          </article>
        </div>

        <!-- LIST VIEW -->
        <div v-else class="space-y-3">
          <article
            v-for="(course, idx) in paginatedCourses"
            :key="course.id"
            :style="{ animationDelay: `${Math.min(idx, 6) * 35}ms` }"
            @mouseenter="prefetchCourse(course)"
            :class="[surface, 'course-card nav-motion group relative flex flex-col sm:flex-row gap-4 sm:gap-5 p-3 sm:p-4 rounded-2xl transition-[box-shadow,border-color] duration-200 hover:border-slate-300 dark:hover:border-[#3b4a66] hover:shadow-[0_8px_22px_-14px_rgba(15,23,42,0.24)] dark:hover:shadow-[0_10px_24px_-14px_rgba(0,0,0,0.58)]']"
          >
            <!-- Picture -->
            <div class="relative w-full sm:w-52 aspect-video rounded-xl overflow-hidden bg-slate-100 dark:bg-student-inset shrink-0">
              <img
                v-if="course.thumbnail && !thumbErrors[course.id]"
                :src="course.thumbnail"
                :alt="localizedCourseTitle(course)"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover"
                @error="thumbErrors[course.id] = true"
              />
              <div v-else class="w-full h-full flex items-center justify-center text-slate-400 dark:text-slate-400">
                <BookOpen class="w-8 h-8" :stroke-width="1.5" />
              </div>
              <div class="absolute top-2 left-2 z-10 flex items-center gap-1.5 pointer-events-none">
                <span v-if="course.is_new" class="inline-flex items-center gap-1.5 h-6 pl-2 pr-2.5 rounded-full bg-white/95 dark:bg-student-inset/90 text-[11px] font-semibold text-[#5b32e0] dark:text-[#c4b5fd] shadow-[0_1px_3px_rgba(15,23,42,0.20)]"><span class="w-1.5 h-1.5 rounded-full bg-[#6a3df0] dark:bg-[#a78bfa]" aria-hidden="true"></span>{{ t('ថ្មី', 'New') }}</span>
                <span class="inline-flex items-center gap-1.5 h-6 pl-2 pr-2.5 rounded-full bg-white/95 dark:bg-student-inset/90 text-[11px] font-semibold text-slate-800 dark:text-slate-100 shadow-[0_1px_3px_rgba(15,23,42,0.20)]">
                  <span :class="['w-1.5 h-1.5 rounded-full', statusDot(course)]" aria-hidden="true"></span>
                  {{ localizedStatusLabel(course) }}
                </span>
              </div>
            </div>

            <!-- Text -->
            <div class="flex-1 min-w-0 flex flex-col py-0.5">
              <p class="text-[12px] font-semibold truncate">
                <span class="text-[#6a3df0] dark:text-[#b9a5ff]">{{ localizedCourseCategory(course) }}</span>
                <span v-if="course.subject" class="text-slate-400 dark:text-slate-400 font-medium"> · {{ localizedCourseSubject(course) }}</span>
              </p>
              <h3 class="mt-1 text-[15px] sm:text-base leading-snug font-semibold text-slate-900 dark:text-white line-clamp-2">
                <Link
                  :href="course.overviewHref"
                  prefetch="hover"
                  cache-for="3m"
                  @click="markCourseSeen(course)"
                  class="nav-motion transition-colors duration-150 group-hover:text-[#6a3df0] dark:group-hover:text-[#b9a5ff] focus:outline-none focus-visible:outline-none! after:absolute after:inset-0 after:z-[1] after:rounded-2xl focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-[#6a3df0]"
                >
                  {{ localizedCourseTitle(course) }}
                </Link>
              </h3>
              <ul class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[12px] text-slate-500 dark:text-slate-400 tabular-nums">
                <li class="inline-flex items-center gap-1.5 text-slate-700 dark:text-slate-300">
                  <img
                    v-if="course.teacher.avatar && !avatarErrors[course.id]"
                    :src="course.teacher.avatar"
                    :alt="localizedTeacherName(course.teacher)"
                    loading="lazy"
                    class="w-5 h-5 rounded-full object-cover ring-1 ring-slate-200 dark:ring-[#3b4a66] shrink-0"
                    @error="avatarErrors[course.id] = true"
                  />
                  <span v-else class="w-5 h-5 rounded-full bg-slate-100 dark:bg-student-raised text-slate-600 dark:text-slate-300 text-[9px] font-semibold flex items-center justify-center shrink-0" aria-hidden="true">
                    {{ getInitials(localizedTeacherName(course.teacher)) }}
                  </span>
                  {{ localizedTeacherName(course.teacher) }}
                </li>
                <li>{{ formatEnrollmentMeta(course) }}</li>
                <li class="inline-flex items-center gap-1.5">
                  <Clock class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" />
                  {{ t('ចូលរៀនចុងក្រោយ៖', 'Last accessed:') }} {{ localizedLastAccessed(course) }}
                </li>
              </ul>

              <div v-if="course.totalLessons > 0" class="mt-3 flex items-center gap-3 max-w-md">
                <div
                  class="flex-1 h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden"
                  role="progressbar"
                  :aria-valuenow="coursePct(course)"
                  aria-valuemin="0"
                  aria-valuemax="100"
                  :aria-label="progressLabel(course)"
                >
                  <div
                    :class="['h-full rounded-full', course.status === 'completed' ? 'bg-emerald-500' : 'bg-[#6a3df0] dark:bg-[#8b6cf6]']"
                    :style="{ width: coursePct(course) + '%' }"
                  ></div>
                </div>
                <span class="text-[12px] text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">{{ course.completedLessons }}/{{ course.totalLessons }} · <span class="font-semibold text-slate-700 dark:text-slate-200">{{ coursePct(course) }}%</span></span>
              </div>
              <p v-else class="mt-3 text-[12px] text-slate-400 dark:text-slate-400">{{ t('មិនទាន់មានមេរៀននៅឡើយទេ', 'No lessons yet') }}</p>
            </div>

            <!-- Actions -->
            <div class="flex sm:flex-col items-center sm:items-end justify-between gap-3 sm:w-44 shrink-0 pt-3 sm:pt-0.5 border-t sm:border-t-0 border-slate-100 dark:border-student-line">
              <Link
                v-if="course.status === 'completed' && course.has_certificate && course.certificateHref"
                :href="course.certificateHref"
                prefetch="hover"
                cache-for="3m"
                class="nav-motion relative z-[2] inline-flex items-center gap-1.5 text-[13px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline underline-offset-2 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
              >
                <Award class="w-4 h-4 shrink-0" />
                {{ t('វិញ្ញាបនបត្រ', 'Certificate') }}
              </Link>
              <span v-else class="hidden sm:block"></span>

              <Link
                v-if="courseCta(course).href"
                :href="courseCta(course).href!"
                prefetch="hover"
                cache-for="3m"
                @pointerenter="prefetchHref(course.learningHref)"
                :class="[ctaBase, ctaTone[courseCta(course).tone], 'relative z-[2] sm:w-full']"
              >
                <Play v-if="courseCta(course).tone === 'primary'" class="w-3.5 h-3.5 fill-current shrink-0" />
                <span>{{ courseCta(course).label }}</span>
              </Link>
              <button
                v-else
                type="button"
                disabled
                :title="t('មិនទាន់មានមេរៀននៅឡើយទេ', 'No lessons available yet')"
                :class="[ctaBase, ctaTone.disabled, 'relative z-[2] sm:w-full']"
              >
                {{ courseCta(course).label }}
              </button>
            </div>
          </article>
        </div>

        <!-- 4. PAGINATION -->
        <nav
          aria-label="Pagination"
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-5 border-t border-slate-200/80 dark:border-student-line text-[13px] text-slate-500 dark:text-slate-400 tabular-nums"
        >
          <p>
            {{ currentLang === 'km' ? `កំពុងបង្ហាញ ${paginatedCourses.length} នៃ ${totalFiltered} វគ្គសិក្សា (សរុប ${counts.all})` : `Showing ${paginatedCourses.length} of ${totalFiltered} courses (${counts.all} total)` }}
          </p>

          <div v-if="totalPages > 1" class="flex items-center gap-1.5 self-center sm:self-auto">
            <button
              type="button"
              :disabled="currentPage <= 1"
              @click="goToPage(currentPage - 1)"
              :class="[chipIdle, 'nav-motion min-w-9 h-9 px-3 rounded-full border text-[13px] font-medium transition-colors duration-150 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50']"
              :aria-label="t('ទំព័រមុន', 'Previous page')"
            >‹</button>
            <button
              v-for="p in pageNumbers"
              :key="p"
              type="button"
              @click="goToPage(p)"
              :aria-current="currentPage === p ? 'page' : undefined"
              :class="[currentPage === p ? chipActive : chipIdle, 'nav-motion min-w-9 h-9 px-3 rounded-full border text-[13px] font-medium transition-colors duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50']"
            >{{ p }}</button>
            <button
              type="button"
              :disabled="currentPage >= totalPages"
              @click="goToPage(currentPage + 1)"
              :class="[chipIdle, 'nav-motion min-w-9 h-9 px-3 rounded-full border text-[13px] font-medium transition-colors duration-150 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50']"
              :aria-label="t('ទំព័របន្ទាប់', 'Next page')"
            >›</button>
          </div>
        </nav>
      </div>

      <!-- EMPTY STATE -->
      <div
        v-else
        class="rounded-2xl border border-dashed border-slate-300/80 dark:border-student-line bg-white/60 dark:bg-student-panel/60 px-6 py-14 text-center"
      >
        <div class="w-11 h-11 rounded-full bg-slate-100 dark:bg-student-raised text-slate-500 dark:text-slate-400 flex items-center justify-center mx-auto">
          <Search v-if="counts.all > 0" class="w-5 h-5" />
          <BookOpen v-else class="w-5 h-5" />
        </div>

        <template v-if="counts.all === 0">
          <h3 class="mt-4 text-[15px] font-semibold text-slate-900 dark:text-white">
            {{ t('មិនទាន់មានវគ្គសិក្សាដែលបានចុះឈ្មោះនៅឡើយទេ', 'No enrolled courses yet') }}
          </h3>
          <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
            {{ t('សូមស្វែងរក និងចុះឈ្មោះវគ្គសិក្សាដែលអ្នកចាប់អារម្មណ៍ដើម្បីចាប់ផ្តើមរៀន។', 'Browse our catalog and enroll in courses to start your learning journey.') }}
          </p>
          <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
            <Link href="/student/browse" prefetch="hover" cache-for="3m" :class="[ctaBase, ctaTone.primary]">
              {{ t('ស្វែងរកវគ្គសិក្សា', 'Browse Courses') }}
            </Link>
            <button v-if="hasActiveFilters" @click="resetFilters" type="button" :class="[ctaBase, ctaTone.secondary]">
              {{ t('កំណត់តម្រងឡើងវិញ', 'Reset All Filters') }}
            </button>
          </div>
        </template>

        <template v-else>
          <h3 class="mt-4 text-[15px] font-semibold text-slate-900 dark:text-white">
            {{ t('រកមិនឃើញវគ្គសិក្សាដែលត្រូវតាមលក្ខខណ្ឌទេ', 'No courses match your criteria') }}
          </h3>
          <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
            {{ t('សូមសាកល្បងកែប្រែពាក្យស្វែងរក ឬលក្ខខណ្ឌតម្រងដើម្បីស្វែងរកវគ្គសិក្សារបស់អ្នក។', 'Try adjusting your search query or filter criteria to find the enrolled course you are looking for.') }}
          </p>
          <button @click="resetFilters" type="button" :class="[ctaBase, ctaTone.secondary, 'mt-5']">
            {{ t('កំណត់តម្រងឡើងវិញ', 'Reset All Filters') }}
          </button>
        </template>
      </div>

    </div>
  </StudentLayout>
</template>

<style scoped>
.course-card {
  animation: courseCardEnter 280ms cubic-bezier(0.16, 1, 0.3, 1) both;
}
@keyframes courseCardEnter {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
@media (prefers-reduced-motion: reduce) {
  .course-card {
    animation-name: courseCardFade;
    animation-duration: 220ms;
  }
}
@keyframes courseCardFade {
  from { opacity: 0; }
  to { opacity: 1; }
}
</style>
