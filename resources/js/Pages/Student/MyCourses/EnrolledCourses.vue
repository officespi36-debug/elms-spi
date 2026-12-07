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
  Eye,
  Pause,
  CheckCircle2,
  CircleDashed,
  ChevronDown,
  Compass,
  Search,
  X,
} from 'lucide-vue-next'

const { t, currentLang } = useLanguage()
const emptySearchImgUrl = '/images/search-empty-3d.png'

interface EnrolledCourseItem {
  id: number
  enrollment_id?: number
  is_new?: boolean
  enrolled_by?: {
    name: string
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
  currentModuleIndex?: number
  totalChapters: number
  completedChapters: number
  currentLesson: string
  currentLessonKh?: string
  completedLessons: number
  totalLessons: number
  remainingTime: string
  last_accessed_at?: string | null
  last_accessed_km?: string | null
  lastAccessed?: string | null
  lastAccessedTimeMs: number
  enrolledTimestampMs?: number
  enrolledDate: string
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
const prefetchCourse = (course: EnrolledCourseItem) => {
  const targets = [course?.overviewHref, course?.learningHref].filter(
    (h): h is string => Boolean(h) && !h.includes('/continue')
  )
  for (const href of targets) {
    if (prefetchedCourseHrefs.has(href)) continue
    prefetchedCourseHrefs.add(href)
    try {
      router.prefetch(href, {}, { cacheFor: '3m' })
    } catch (e) {}
  }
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

const navigateToCourseOverview = (course: EnrolledCourseItem) => {
  if (course.is_new && course.enrollment_id) {
    try {
      const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
      fetch(`/student/enrollments/${course.enrollment_id}/seen`, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json',
        },
      }).catch(() => {})
    } catch (e) {}
  }
  router.visit(course.overviewHref)
}

const formatEnrollmentMeta = (course: any) => {
  const source = course.source
  const enrolledBy = course.enrolled_by
  const relative = currentLang.value === 'km'
    ? (course.enrolled_relative_km || course.enrolled_relative || 'ថ្មីៗនេះ')
    : (course.enrolled_relative || 'Recently')
  const date = course.enrolledDate || relative

  if (source === 'teacher' || source === 'admin') {
    if (enrolledBy?.name) {
      return currentLang.value === 'km'
        ? `បញ្ចូលដោយ ${enrolledBy.name} · ${relative}`
        : `Added by ${enrolledBy.name} · ${relative}`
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
    :title="t('វគ្គសិក្សាបច្ចុប្បន្ន', 'Current Courses')"
    :breadcrumbs="[
      { label: t('ផ្ទាំងគ្រប់គ្រង', 'Dashboard'), href: '/student/dashboard' },
      { label: t('ការសិក្សារបស់ខ្ញុំ', 'My Learning'), href: '/student/my-courses/enrolled' },
      { label: t('វគ្គសិក្សាបច្ចុប្បន្ន', 'Current Courses') }
    ]"
  >
    <div class="space-y-6 pb-32 pr-0 sm:pr-6 lg:pr-14 font-['Inter','Kantumruy_Pro',sans-serif]">

      <!-- 1. SOFT HERO HEADER (Title, Real DB Overall Progress, Search & Actions) -->
      <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-indigo-50/35 to-purple-50/45 dark:from-[#1e1f20] dark:via-[#1f2029] dark:to-[#1d1c27] border border-slate-200/75 dark:border-white/[0.08] p-5 sm:p-6 shadow-xs">
        <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-indigo-200/20 dark:bg-indigo-500/10 blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
          <div class="space-y-1.5 min-w-0">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-200/70 dark:border-indigo-500/30 text-[11px] font-bold text-indigo-600 dark:text-indigo-300">
              <BookOpen class="w-3 h-3 shrink-0" />
              <span>{{ t('ការសិក្សារបស់ខ្ញុំ', 'My Learning') }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight leading-snug">
              {{ t('វគ្គសិក្សាបច្ចុប្បន្ន', 'Current Courses') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-['Kantumruy_Pro',sans-serif]">
              {{ t('ចូលប្រើវគ្គសិក្សាដែលអ្នកបានចុះឈ្មោះ តាមដានវឌ្ឍនភាព និងបន្តការសិក្សារបស់អ្នក។', 'Access your enrolled courses, track your learning progress, and continue learning.') }}
            </p>
            <div v-if="props.summary && counts.all > 0" class="flex flex-wrap items-center gap-3 pt-1 text-xs">
              <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/85 dark:bg-white/[0.06] border border-slate-200/70 dark:border-white/10 shadow-2xs">
                <span class="text-slate-500 dark:text-slate-400 font-medium">{{ t('វឌ្ឍនភាពសរុប៖', 'Overall:') }}</span>
                <span class="font-black text-indigo-600 dark:text-indigo-300 tabular-nums">{{ props.summary.overallProgress }}%</span>
                <span class="w-16 h-1.5 rounded-full bg-slate-200/80 dark:bg-white/10 overflow-hidden">
                  <span
                    class="block h-full rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] transition-all duration-500"
                    :style="{ width: `${props.summary.overallProgress}%` }"
                  ></span>
                </span>
              </div>
              <span class="inline-flex items-center gap-1.5 text-slate-500 dark:text-slate-400 font-medium tabular-nums">
                <Layers class="w-3.5 h-3.5 text-indigo-400 shrink-0" />
                <span>{{ props.summary.totalLessonsDone }} / {{ props.summary.totalLessonsAll }} {{ t('មេរៀនបានបញ្ចប់', 'lessons done') }}</span>
              </span>
            </div>
          </div>

          <!-- Search Box, Browse & Live DB Refresh -->
          <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full lg:w-auto">
            <div class="relative flex-1 sm:w-64 lg:w-72">
              <div class="relative flex items-center">
                <Search class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" />
                <input
                  ref="searchInputRef"
                  v-model="searchQuery"
                  @input="onSearchInput"
                  type="text"
                  :placeholder="t('ស្វែងរកវគ្គសិក្សា...', 'Search courses...')"
                  class="w-full pl-10 pr-11 py-2 rounded-full bg-white/95 dark:bg-[#131314] border border-slate-200/90 dark:border-white/10 focus:border-indigo-400 text-xs text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 shadow-2xs transition-all"
                />
                <div class="absolute right-2.5 flex items-center gap-1">
                  <button
                    v-if="searchQuery"
                    @click="searchQuery = ''; triggerServerFilter()"
                    type="button"
                    class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-0.5 cursor-pointer"
                    :title="t('លុបការស្វែងរក', 'Clear Search')"
                  >
                    <X class="w-3.5 h-3.5" />
                  </button>
                  <kbd class="hidden sm:inline-flex items-center justify-center w-5 h-5 text-[10px] font-mono font-bold text-slate-400 dark:text-slate-500 bg-slate-100/90 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-full" :title="t('ចុច \'/\' ដើម្បីស្វែងរក', 'Press \'/\' to search')">/</kbd>
                </div>
              </div>
            </div>

            <Link
              href="/student/browse"
              prefetch="hover"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white/95 dark:bg-[#131314] border border-slate-200/90 dark:border-white/10 hover:border-indigo-300 text-slate-700 dark:text-slate-200 hover:text-indigo-600 text-xs font-semibold shadow-2xs active:scale-[0.97] transition-all whitespace-nowrap shrink-0"
            >
              <Compass class="w-3.5 h-3.5 text-indigo-500 shrink-0" />
              <span class="hidden sm:inline">{{ t('ស្វែងរកវគ្គថ្មី', 'Browse') }}</span>
            </Link>

            <button
              @click="refreshEnrolled"
              :disabled="isRefreshing"
              type="button"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full border text-xs font-semibold shadow-2xs active:scale-[0.97] transition-all cursor-pointer disabled:opacity-60 shrink-0"
              :class="justSynced
                ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/50 text-emerald-700 dark:text-emerald-300'
                : 'bg-white/95 dark:bg-[#131314] border-slate-200/90 dark:border-white/10 hover:border-indigo-300 text-slate-600 dark:text-slate-300 hover:text-indigo-600'"
              :title="t('ផ្ទុកទិន្នន័យថ្មីពី Database', 'Sync live data from Database')"
            >
              <Check v-if="justSynced && !isRefreshing" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
              <RefreshCw v-else class="w-3.5 h-3.5" :class="{ 'animate-spin text-indigo-600': isRefreshing }" />
              <span class="hidden sm:inline">{{ isRefreshing ? t('កំពុងផ្ទុក...', 'Syncing...') : justSynced ? t('រួចរាល់', 'Synced') : t('ផ្ទុកឡើងវិញ', 'Refresh') }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- SUMMARY INFORMATION (Soft Pastel KPI Cards - Real Database Stats) -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <button
          type="button"
          @mouseenter="prefetchTab('all')"
          @click="changeTab('all')"
          :class="[
            activeTab === 'all'
              ? 'border-indigo-300/90 dark:border-indigo-500/50 bg-indigo-50/40 dark:bg-indigo-950/20 ring-1 ring-indigo-200/70 dark:ring-indigo-500/20 shadow-sm'
              : 'border-slate-200/80 dark:border-[#2d2f31] bg-white/95 dark:bg-[#1e1f20] hover:border-indigo-200 dark:hover:border-indigo-500/30 hover:shadow-sm',
            'text-left rounded-2xl border p-4 transition-all duration-200 hover:-translate-y-0.5 flex items-center justify-between gap-3 cursor-pointer'
          ]"
        >
          <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
              {{ t('វគ្គសិក្សាបានចុះឈ្មោះសរុប', 'Total Enrolled Courses') }}
            </p>
            <p class="text-2xl font-black text-slate-900 dark:text-white tabular-nums mt-0.5">
              {{ counts.all }}
            </p>
          </div>
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-50 to-purple-50 dark:from-indigo-500/15 dark:to-purple-500/15 text-indigo-600 dark:text-indigo-300 border border-indigo-100/80 dark:border-indigo-500/20 flex items-center justify-center shrink-0">
            <BookOpen class="w-5 h-5" />
          </div>
        </button>

        <button
          type="button"
          @mouseenter="prefetchTab('in_progress')"
          @click="changeTab('in_progress')"
          :class="[
            activeTab === 'in_progress'
              ? 'border-violet-300/90 dark:border-violet-500/50 bg-violet-50/40 dark:bg-violet-950/20 ring-1 ring-violet-200/70 dark:ring-violet-500/20 shadow-sm'
              : 'border-slate-200/80 dark:border-[#2d2f31] bg-white/95 dark:bg-[#1e1f20] hover:border-violet-200 dark:hover:border-violet-500/30 hover:shadow-sm',
            'text-left rounded-2xl border p-4 transition-all duration-200 hover:-translate-y-0.5 flex items-center justify-between gap-3 cursor-pointer'
          ]"
        >
          <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
              {{ t('វគ្គសិក្សាកំពុងសិក្សា', 'In Progress Courses') }}
            </p>
            <p class="text-2xl font-black text-indigo-600 dark:text-indigo-400 tabular-nums mt-0.5">
              {{ counts.in_progress }}
            </p>
          </div>
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-violet-50 to-indigo-50 dark:from-violet-500/15 dark:to-indigo-500/15 text-violet-600 dark:text-violet-300 border border-violet-100/80 dark:border-violet-500/20 flex items-center justify-center shrink-0">
            <Play class="w-5 h-5 ml-0.5" />
          </div>
        </button>

        <button
          type="button"
          @mouseenter="prefetchTab('completed')"
          @click="changeTab('completed')"
          :class="[
            activeTab === 'completed'
              ? 'border-emerald-300/90 dark:border-emerald-500/50 bg-emerald-50/40 dark:bg-emerald-950/20 ring-1 ring-emerald-200/70 dark:ring-emerald-500/20 shadow-sm'
              : 'border-slate-200/80 dark:border-[#2d2f31] bg-white/95 dark:bg-[#1e1f20] hover:border-emerald-200 dark:hover:border-emerald-500/30 hover:shadow-sm',
            'text-left rounded-2xl border p-4 transition-all duration-200 hover:-translate-y-0.5 flex items-center justify-between gap-3 cursor-pointer'
          ]"
        >
          <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
              {{ t('វគ្គសិក្សាបានបញ្ចប់', 'Completed Courses') }}
            </p>
            <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">
              {{ counts.completed }}
            </p>
          </div>
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-50 to-teal-50 dark:from-emerald-500/15 dark:to-teal-500/15 text-emerald-600 dark:text-emerald-300 border border-emerald-100/80 dark:border-emerald-500/20 flex items-center justify-center shrink-0">
            <CheckCircle2 class="w-5 h-5" />
          </div>
        </button>
      </div>

      <!-- 2. SOFT UNIFIED FILTER TOOLBAR -->
      <div class="bg-white/90 dark:bg-[#1e1f20]/90 backdrop-blur-md border border-slate-200/75 dark:border-white/[0.08] rounded-2xl p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">

        <!-- Filter Tabs (Cohesive Soft Pill Style) -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 sm:pb-0">
          <button
            @mouseenter="prefetchTab('all')"
            @click="changeTab('all')"
            type="button"
            :class="[
              activeTab === 'all'
                ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-sm shadow-indigo-500/20 border-transparent'
                : 'bg-white dark:bg-[#1e1f20] text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-[#282a2c] border-slate-200/80 dark:border-[#2d2f31]',
              'px-3.5 py-1.5 rounded-full text-xs flex items-center gap-2 border transition-all duration-150 active:scale-[0.97] cursor-pointer shrink-0'
            ]"
          >
            <span>{{ t('វគ្គសិក្សាទាំងអស់', 'All Courses') }}</span>
            <span :class="[activeTab === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300', 'px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums']">
              {{ counts.all }}
            </span>
          </button>

          <button
            @mouseenter="prefetchTab('in_progress')"
            @click="changeTab('in_progress')"
            type="button"
            :class="[
              activeTab === 'in_progress'
                ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-sm shadow-indigo-500/20 border-transparent'
                : 'bg-white dark:bg-[#1e1f20] text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-[#282a2c] border-slate-200/80 dark:border-[#2d2f31]',
              'px-3.5 py-1.5 rounded-full text-xs flex items-center gap-2 border transition-all duration-150 active:scale-[0.97] cursor-pointer shrink-0'
            ]"
          >
            <span>{{ t('កំពុងសិក្សា', 'In Progress') }}</span>
            <span :class="[activeTab === 'in_progress' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300', 'px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums']">
              {{ counts.in_progress }}
            </span>
          </button>

          <button
            @mouseenter="prefetchTab('not_started')"
            @click="changeTab('not_started')"
            type="button"
            :class="[
              activeTab === 'not_started'
                ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-sm shadow-indigo-500/20 border-transparent'
                : 'bg-white dark:bg-[#1e1f20] text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-[#282a2c] border-slate-200/80 dark:border-[#2d2f31]',
              'px-3.5 py-1.5 rounded-full text-xs flex items-center gap-2 border transition-all duration-150 active:scale-[0.97] cursor-pointer shrink-0'
            ]"
          >
            <span>{{ t('មិនទាន់ចាប់ផ្តើម', 'Not Started') }}</span>
            <span :class="[activeTab === 'not_started' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300', 'px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums']">
              {{ counts.not_started }}
            </span>
          </button>

          <button
            @mouseenter="prefetchTab('completed')"
            @click="changeTab('completed')"
            type="button"
            :class="[
              activeTab === 'completed'
                ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-sm shadow-indigo-500/20 border-transparent'
                : 'bg-white dark:bg-[#1e1f20] text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-[#282a2c] border-slate-200/80 dark:border-[#2d2f31]',
              'px-3.5 py-1.5 rounded-full text-xs flex items-center gap-2 border transition-all duration-150 active:scale-[0.97] cursor-pointer shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500'
            ]"
          >
            <span>{{ t('បានបញ្ចប់', 'Completed') }}</span>
            <span :class="[activeTab === 'completed' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300', 'px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums']">
              {{ counts.completed }}
            </span>
          </button>

          <button
            v-if="(counts.coming_soon || 0) > 0"
            @click="changeTab('coming_soon')"
            type="button"
            :class="[
              activeTab === 'coming_soon'
                ? 'bg-amber-600 text-white font-bold shadow-md shadow-amber-600/20'
                : 'bg-white dark:bg-[#1e1f20] text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-[#282a2c] border border-[#dfe3e7] dark:border-[#2d2f31]',
              'px-3.5 py-1.5 rounded-full text-xs flex items-center gap-2 transition-all cursor-pointer shadow-xs shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500'
            ]"
          >
            <span>{{ t('នឹងមកដល់ឆាប់ៗ', 'Coming Soon') }}</span>
            <span :class="[activeTab === 'coming_soon' ? 'bg-white/20 text-white' : 'bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200', 'px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums']">
              {{ counts.coming_soon }}
            </span>
          </button>
        </div>

        <!-- Right Side: Category, Sort Dropdown & View Mode Switcher -->
        <div class="flex flex-wrap items-center gap-2.5 self-start lg:self-auto">

          <!-- Category (Major) Filter -->
          <div class="relative">
            <select
              v-model="selectedCategory"
              @change="onCategoryChange"
              class="appearance-none bg-slate-50/80 dark:bg-[#131314] border border-slate-200/80 dark:border-white/10 hover:border-indigo-300 dark:hover:border-indigo-500/40 text-slate-700 dark:text-slate-300 text-xs font-medium rounded-full pl-3.5 pr-8 py-1.5 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 cursor-pointer transition-colors"
            >
              <option value="all">{{ t('គ្រប់ជំនាញ', 'All Majors') }}</option>
              <option v-for="cat in availableCategoryOptions" :key="cat.value" :value="cat.value">
                {{ currentLang === 'km' ? (cat.label_km || cat.label_en) : cat.label_en }}
              </option>
            </select>
            <ChevronDown class="w-3.5 h-3.5 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400" />
          </div>

          <!-- Subject Filter (only when subjects exist in enrolled courses) -->
          <div v-if="availableSubjectOptions.length > 0" class="relative">
            <select
              v-model="selectedSubject"
              @change="onSubjectChange"
              class="appearance-none bg-slate-50/80 dark:bg-[#131314] border border-slate-200/80 dark:border-white/10 hover:border-indigo-300 dark:hover:border-indigo-500/40 text-slate-700 dark:text-slate-300 text-xs font-medium rounded-full pl-3.5 pr-8 py-1.5 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 cursor-pointer transition-colors"
            >
              <option value="all">{{ t('គ្រប់មុខវិជ្ជា', 'All Subjects') }}</option>
              <option v-for="sub in availableSubjectOptions" :key="sub.value" :value="sub.value">
                {{ currentLang === 'km' ? (sub.label_km || sub.label_en) : sub.label_en }}
              </option>
            </select>
            <ChevronDown class="w-3.5 h-3.5 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400" />
          </div>

          <!-- Sort Filter -->
          <div class="relative">
            <select
              v-model="selectedSort"
              @change="onSortChange"
              class="appearance-none bg-slate-50/80 dark:bg-[#131314] border border-slate-200/80 dark:border-white/10 hover:border-indigo-300 dark:hover:border-indigo-500/40 text-slate-700 dark:text-slate-300 text-xs font-medium rounded-full pl-3.5 pr-8 py-1.5 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 cursor-pointer transition-colors"
            >
              <option value="newest">{{ t('តម្រៀបតាម៖ ថ្មីបំផុត', 'Sort by: Newest') }}</option>
              <option value="oldest">{{ t('តម្រៀបតាម៖ ចាស់បំផុត', 'Sort by: Oldest') }}</option>
              <option value="progress">{{ t('វឌ្ឍនភាពខ្ពស់បំផុត', 'Highest Progress') }}</option>
              <option value="title">{{ t('ឈ្មោះវគ្គសិក្សា (A-Z)', 'Course Name (A-Z)') }}</option>
              <option value="recent">{{ t('ចូលមើលថ្មីៗ', 'Recently Accessed') }}</option>
            </select>
            <ChevronDown class="w-3.5 h-3.5 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400" />
          </div>

          <!-- Grid / List Switcher -->
          <div class="inline-flex items-center gap-0.5 rounded-xl bg-slate-100 dark:bg-[#282a2c] border border-slate-200/90 dark:border-[#3c4043] p-1 shadow-2xs shrink-0">
            <button
              @click="setViewMode('grid')"
              @mouseup="($event.currentTarget as HTMLElement)?.blur()"
              type="button"
              :aria-pressed="viewMode === 'grid' ? 'true' : 'false'"
              :aria-label="t('ទម្រង់ក្រឡា', 'Grid View')"
              :class="[
                viewMode === 'grid' ? 'bg-purple-600 text-white shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white',
                'w-8 h-8 rounded-lg flex items-center justify-center transition-all duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500/70'
              ]"
              :title="t('ទម្រង់ក្រឡា', 'Grid View')"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
              </svg>
            </button>
            <button
              @click="setViewMode('list')"
              @mouseup="($event.currentTarget as HTMLElement)?.blur()"
              type="button"
              :aria-pressed="viewMode === 'list' ? 'true' : 'false'"
              :aria-label="t('ទម្រង់បញ្ជី', 'List View')"
              :class="[
                viewMode === 'list' ? 'bg-purple-600 text-white shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white',
                'w-8 h-8 rounded-lg flex items-center justify-center transition-all duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500/70'
              ]"
              :title="t('ទម្រង់បញ្ជី', 'List View')"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
          </div>

        </div>
      </div>

      <!-- ERROR STATE WITH RETRY -->
      <div
        v-if="loadError"
        class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-500/30 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
      >
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-900/50 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.28A1 1 0 004.06 17.5h15.88a1 1 0 00.87-1.36l-7.1-12.28a1 1 0 00-1.72 0z" />
            </svg>
          </div>
          <div>
            <p class="text-sm font-bold text-rose-900 dark:text-rose-200">{{ t('មានបញ្ហាបណ្តាញ ឬទិន្នន័យ', 'Failed to load courses') }}</p>
            <p class="text-xs text-rose-700 dark:text-rose-300 mt-0.5">{{ loadError }}</p>
          </div>
        </div>
        <button
          type="button"
          @click="retryLoad"
          class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-xs transition-all cursor-pointer shrink-0"
        >
          {{ t('ព្យាយាមម្តងទៀត', 'Retry') }}
        </button>
      </div>

      <!-- LOADING SKELETON -->
      <div v-else-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <div
          v-for="n in 6"
          :key="n"
          class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-white/[0.08] rounded-2xl overflow-hidden animate-pulse"
        >
          <div class="h-40 bg-slate-200/80 dark:bg-slate-800"></div>
          <div class="p-5 space-y-3.5">
            <div class="h-4 w-3/4 bg-slate-200 dark:bg-slate-800 rounded"></div>
            <div class="h-3.5 w-1/2 bg-slate-200 dark:bg-slate-800 rounded"></div>
            <div class="h-2 w-full bg-slate-200 dark:bg-slate-800 rounded-full"></div>
            <div class="grid grid-cols-2 gap-2.5 pt-2">
              <div class="h-10 bg-slate-200 dark:bg-slate-800 rounded-xl"></div>
              <div class="h-10 bg-slate-200 dark:bg-slate-800 rounded-xl"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. COURSE CARDS CONTAINER (GRID OR LIST) -->
      <div v-else-if="courses.length > 0">

        <!-- GRID VIEW (Balanced 3-Column Soft Card Grid) -->
        <div v-if="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          <div
            v-for="(course, idx) in paginatedCourses"
            :key="course.id"
            :style="{ animationDelay: `${Math.min(idx, 6) * 40}ms` }"
            @mouseenter="prefetchCourse(course)"
            @click="navigateToCourseOverview(course)"
            class="course-card bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-white/[0.08] hover:border-indigo-300 dark:hover:border-indigo-500/40 rounded-2xl overflow-hidden shadow-xs hover:shadow-lg transition-all duration-200 hover:-translate-y-1 group flex flex-col justify-between cursor-pointer relative"
          >
            <!-- TOP CARD HEADER / THUMBNAIL OR 3D ILLUSTRATION BOX -->
            <div class="relative w-full h-40 border-b border-slate-100/80 dark:border-white/5">

              <!-- Inner visual wrapper with overflow-hidden for image & glow -->
              <div class="absolute inset-0 bg-slate-900 dark:bg-[#131314] flex items-center justify-center overflow-hidden">
                <!-- Real Image Thumbnail if available -->
                <div v-if="course.thumbnail" class="w-full h-full relative overflow-hidden">
                  <img
                    :src="course.thumbnail"
                    :alt="localizedCourseTitle(course)"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    @error="(e: any) => { e.target.style.display = 'none'; (course as any)._thumbError = true }"
                  />
                  <div class="absolute inset-0 bg-gradient-to-b from-black/25 via-transparent to-black/20 pointer-events-none"></div>
                  <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-colors duration-300 flex items-center justify-center pointer-events-none">
                    <span class="w-10 h-10 rounded-full bg-white/95 text-[#6366F1] shadow-lg flex items-center justify-center opacity-0 group-hover:opacity-100 scale-90 group-hover:scale-100 transition-all duration-300">
                      <Play class="w-4 h-4 fill-current ml-0.5" />
                    </span>
                  </div>
                </div>

                <!-- Ambient Glow & Radial Gradient Fallback -->
                <template v-if="!course.thumbnail || (course as any)._thumbError">
                  <div class="absolute inset-0 bg-gradient-to-t from-slate-900/60 dark:from-[#0c1222] via-transparent to-transparent z-10"></div>
                  <div
                    class="absolute -inset-10 opacity-30 blur-2xl transition-all group-hover:opacity-50"
                    :class="[
                      course.illustrationType === 'web' ? 'bg-purple-600' :
                      course.illustrationType === 'database' ? 'bg-indigo-600' :
                      course.illustrationType === 'python' ? 'bg-blue-600' : 'bg-emerald-600'
                    ]"
                  ></div>

                  <!-- 1. Web Development (Laptop with HTML, CSS, JS cubes) -->
                  <div v-if="course.illustrationType === 'web'" class="relative flex items-center justify-center scale-95 group-hover:scale-105 transition-transform duration-300">
                    <div class="w-44 h-28 rounded-lg bg-slate-900 border-2 border-indigo-500/50 shadow-2xl flex flex-col p-2 relative overflow-hidden bg-radial from-slate-900 to-slate-950">
                      <div class="flex items-center gap-1 mb-1 border-b border-slate-800 pb-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span class="text-[8px] text-slate-500 font-mono ml-1">app.js</span>
                      </div>
                      <div class="space-y-1 font-mono text-[8px] text-slate-400">
                        <div class="text-purple-400">const app = Vue.createApp()</div>
                        <div class="text-cyan-400">app.use(router).mount('#app')</div>
                        <div class="text-emerald-400">// Happy Coding!</div>
                      </div>
                      <div class="absolute -right-2 top-3 flex flex-col gap-1.5 z-20">
                        <span class="px-2 py-0.5 bg-orange-600 text-white font-black text-[10px] rounded shadow-lg ring-1 ring-orange-400 transform rotate-6 animate-pulse">HTML</span>
                        <span class="px-2 py-0.5 bg-blue-600 text-white font-black text-[10px] rounded shadow-lg ring-1 ring-blue-400 transform -rotate-3">CSS</span>
                        <span class="px-2 py-0.5 bg-amber-500 text-slate-950 font-black text-[10px] rounded shadow-lg ring-1 ring-amber-300 transform rotate-12">JS</span>
                      </div>
                    </div>
                    <div class="absolute -bottom-2 w-52 h-2.5 bg-slate-800 rounded-b-xl border-t border-slate-700 shadow-md"></div>
                  </div>

                  <!-- 2. Database Systems -->
                  <div v-else-if="course.illustrationType === 'database'" class="relative flex items-center justify-center gap-4 scale-95 group-hover:scale-105 transition-transform duration-300">
                    <div class="flex flex-col gap-1 items-center">
                      <div class="w-16 h-5 rounded-full bg-orange-500/80 border border-orange-400 shadow-lg shadow-orange-500/50 flex items-center justify-center">
                        <span class="w-2 h-1 bg-white/70 rounded-full"></span>
                      </div>
                      <div class="w-16 h-5 rounded-full bg-orange-600/90 border border-orange-500 shadow-md flex items-center justify-center"></div>
                      <div class="w-16 h-5 rounded-full bg-orange-700 border border-orange-600 shadow-sm flex items-center justify-center"></div>
                    </div>
                    <div class="flex flex-col gap-1 items-center">
                      <div class="w-16 h-5 rounded-full bg-purple-500/80 border border-purple-400 shadow-lg shadow-purple-500/50 flex items-center justify-center">
                        <span class="w-2 h-1 bg-white/70 rounded-full"></span>
                      </div>
                      <div class="w-16 h-5 rounded-full bg-purple-600/90 border border-purple-500 shadow-md flex items-center justify-center"></div>
                      <div class="w-16 h-5 rounded-full bg-purple-700 border border-purple-600 shadow-sm flex items-center justify-center"></div>
                    </div>
                    <div class="flex flex-col gap-1 items-center">
                      <div class="w-16 h-5 rounded-full bg-cyan-500/80 border border-cyan-400 shadow-lg shadow-cyan-500/50 flex items-center justify-center">
                        <span class="w-2 h-1 bg-white/70 rounded-full"></span>
                      </div>
                      <div class="w-16 h-5 rounded-full bg-cyan-600/90 border border-cyan-500 shadow-md flex items-center justify-center"></div>
                      <div class="w-16 h-5 rounded-full bg-cyan-700 border border-cyan-600 shadow-sm flex items-center justify-center"></div>
                    </div>
                  </div>

                  <!-- 3. Python / AI Programming -->
                  <div v-else-if="course.illustrationType === 'python'" class="relative flex items-center justify-center scale-100 group-hover:scale-110 transition-transform duration-300">
                    <div class="relative w-24 h-24 flex items-center justify-center">
                      <div class="absolute top-1 left-2 w-14 h-12 bg-gradient-to-br from-blue-500 to-blue-700 rounded-t-2xl rounded-l-2xl shadow-lg shadow-blue-500/40 border border-blue-400/50 flex items-start justify-end p-2">
                        <span class="w-2 h-2 rounded-full bg-white shadow-xs"></span>
                      </div>
                      <div class="absolute bottom-1 right-2 w-14 h-12 bg-gradient-to-br from-amber-400 to-amber-600 rounded-b-2xl rounded-r-2xl shadow-lg shadow-amber-500/40 border border-amber-300/50 flex items-end justify-start p-2">
                        <span class="w-2 h-2 rounded-full bg-slate-900 shadow-xs"></span>
                      </div>
                    </div>
                  </div>

                  <!-- 4. UI/UX & Design -->
                  <div v-else class="relative flex items-center justify-center gap-3 scale-95 group-hover:scale-105 transition-transform duration-300">
                    <div class="w-20 h-28 rounded-xl bg-slate-900 border-2 border-purple-500/60 shadow-xl p-1.5 flex flex-col justify-between">
                      <div class="w-4 h-1 bg-slate-700 rounded-full mx-auto"></div>
                      <div class="w-8 h-8 rounded-full bg-purple-600/30 border border-purple-500 flex items-center justify-center mx-auto text-[9px] text-purple-300 font-bold">
                        ✓
                      </div>
                      <div class="space-y-1">
                        <div class="w-full h-1 bg-slate-700 rounded"></div>
                        <div class="w-2/3 h-1 bg-purple-500/40 rounded"></div>
                      </div>
                    </div>
                    <div class="w-28 h-28 rounded-2xl bg-gradient-to-br from-purple-900/60 to-slate-900 border border-purple-500/50 shadow-2xl flex flex-col items-center justify-center p-2">
                      <span class="text-2xl font-black bg-clip-text text-transparent bg-gradient-to-r from-purple-400 via-pink-400 to-cyan-400">UI/UX</span>
                      <span class="text-[9px] text-purple-300 font-mono mt-1">Design System</span>
                    </div>
                  </div>
                </template>
              </div>

              <!-- Soft Frosted-Glass Status Badges (Top-Left) -->
              <div class="absolute top-3 left-3 z-20 flex items-center gap-1.5">
                <!-- NEW Badge -->
                <span
                  v-if="course.is_new"
                  class="px-2.5 py-1 rounded-full text-[11px] font-black bg-gradient-to-r from-pink-500 to-purple-600 text-white shadow-sm flex items-center gap-1.5 animate-pulse"
                >
                  <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                  {{ t('ថ្មី', 'NEW') }}
                </span>

                <!-- Coming Soon Badge -->
                <span
                  v-if="course.status === 'coming_soon' || course.status === 'no_content'"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/92 dark:bg-slate-900/85 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/30 shadow-xs backdrop-blur-md"
                >
                  <Clock class="w-3 h-3 text-amber-500 shrink-0" />
                  <span>{{ t('នឹងមកដល់ឆាប់ៗ', 'Coming soon') }}</span>
                </span>

                <!-- Not Started Badge -->
                <span
                  v-else-if="course.status === 'not_started'"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/92 dark:bg-slate-900/85 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/15 shadow-xs backdrop-blur-md"
                >
                  <CircleDashed class="w-3 h-3 text-slate-400 shrink-0" />
                  <span>{{ t('មិនទាន់ចាប់ផ្តើម', 'Not Started') }}</span>
                </span>

                <!-- In Progress Badge -->
                <span
                  v-else-if="course.status === 'in_progress'"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/92 dark:bg-slate-900/85 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-500/30 shadow-xs backdrop-blur-md"
                >
                  <BookOpen class="w-3 h-3 text-indigo-600 dark:text-indigo-400 shrink-0" />
                  <span>{{ t('កំពុងសិក្សា', 'In Progress') }}</span>
                </span>

                <!-- Completed Badge -->
                <span
                  v-else-if="course.status === 'completed'"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/92 dark:bg-slate-900/85 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-500/30 shadow-xs backdrop-blur-md"
                >
                  <CheckCircle2 class="w-3 h-3 text-emerald-600 dark:text-emerald-400 shrink-0" />
                  <span>{{ t('បានបញ្ចប់', 'Completed') }}</span>
                </span>
              </div>

              <!-- 3-Dots Context Menu Button (Top-Right) -->
              <div class="absolute top-4 right-4 z-30" @click.stop>
                <button
                  @click="toggleDropdown(course.id, $event)"
                  type="button"
                  class="p-2 rounded-xl bg-slate-900/80 hover:bg-slate-800 text-slate-400 hover:text-white border border-slate-700/50 backdrop-blur-md transition-colors cursor-pointer min-w-[36px] min-h-[36px] flex items-center justify-center"
                  :title="t('ជម្រើសវគ្គសិក្សា', 'Course Options')"
                  :aria-expanded="activeDropdownId === course.id"
                >
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                  </svg>
                </button>

                <!-- Context Dropdown Menu (Z-50, Overflow Safe) -->
                <div
                  v-show="activeDropdownId === course.id"
                  class="absolute right-0 mt-2 w-56 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-1.5 z-50 space-y-1 text-xs"
                >
                  <Link
                    :href="course.overviewHref"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-700 dark:text-slate-300 hover:bg-purple-50 dark:hover:bg-purple-600/20 hover:text-purple-600 dark:hover:text-purple-300 font-medium transition-colors"
                  >
                    <Info class="w-4 h-4 shrink-0 text-slate-400" />
                    <span>{{ t('ព័ត៌មានលម្អិតវគ្គសិក្សា', 'Course Details') }}</span>
                  </Link>

                  <Link
                    v-if="course.status !== 'coming_soon' && course.status !== 'no_content'"
                    :href="course.learningHref"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-700 dark:text-slate-300 hover:bg-purple-50 dark:hover:bg-purple-600/20 hover:text-purple-600 dark:hover:text-purple-300 font-medium transition-colors"
                  >
                    <Play class="w-4 h-4 shrink-0 text-purple-500" />
                    <span>{{ course.status === 'not_started' ? t('ចាប់ផ្តើមរៀន', 'Start Learning') : (course.status === 'completed' ? t('ពិនិត្យវគ្គសិក្សាឡើងវិញ', 'Review Course') : t('បន្តការសិក្សា', 'Continue Learning')) }}</span>
                  </Link>

                  <Link
                    v-if="course.status === 'completed' && course.has_certificate && course.certificateHref"
                    :href="course.certificateHref"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-600/20 font-medium transition-colors"
                  >
                    <Award class="w-4 h-4 shrink-0 text-emerald-500" />
                    <span>{{ t('ទាញយកវិញ្ញាបនបត្រ', 'Download Certificate') }}</span>
                  </Link>

                  <button
                    @click="copyCourseLink(course)"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 font-medium text-left cursor-pointer transition-colors"
                  >
                    <span class="flex items-center gap-2.5">
                      <Link2 class="w-4 h-4 shrink-0 text-slate-400" />
                      <span>{{ copyLinkSuccessId === course.id ? t('បានចម្លងតំណរួចរាល់!', 'Copied to Clipboard!') : t('ចម្លងតំណវគ្គសិក្សា', 'Copy Course Link') }}</span>
                    </span>
                    <Check v-if="copyLinkSuccessId === course.id" class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                  </button>
                </div>
              </div>

            </div>

            <!-- CARD BODY CONTENT -->
            <div class="p-5 space-y-3.5 flex-1 flex flex-col justify-between">

              <div class="space-y-3">
                <!-- Major & Subject Badges -->
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-50 dark:bg-purple-500/15 text-purple-700 dark:text-purple-300 border border-purple-200/70 dark:border-purple-500/30">
                    {{ localizedCourseCategory(course) }}
                  </span>
                  <span
                    v-if="course.subject"
                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700"
                  >
                    {{ localizedCourseSubject(course) }}
                  </span>
                </div>

                <!-- Title & Teacher Row -->
                <div>
                  <h3 class="text-[15px] font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors leading-snug line-clamp-2 min-h-[2.6rem]">
                    {{ localizedCourseTitle(course) }}
                  </h3>

                  <div class="flex items-center gap-2 mt-2">
                    <div class="w-6 h-6 rounded-full overflow-hidden shrink-0 border border-indigo-200/80 dark:border-indigo-500/40 flex items-center justify-center bg-indigo-50 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold">
                      <img
                        v-if="course.teacher.avatar && !(course as any)._avatarError"
                        :src="course.teacher.avatar"
                        :alt="localizedTeacherName(course.teacher)"
                        loading="lazy"
                        decoding="async"
                        class="w-full h-full object-cover"
                        @error="(course as any)._avatarError = true"
                      />
                      <span v-else>{{ getInitials(localizedTeacherName(course.teacher)) }}</span>
                    </div>
                    <Link
                      :href="course.overviewHref"
                      @click.stop
                      class="text-xs text-slate-600 dark:text-slate-300 font-medium hover:text-indigo-600 dark:hover:text-indigo-400 hover:underline transition-colors truncate"
                    >
                      {{ localizedTeacherName(course.teacher) }}
                    </Link>
                    <span
                      class="text-[10.5px] text-slate-400 dark:text-slate-500 font-medium ml-auto shrink-0 font-['Kantumruy_Pro',sans-serif] whitespace-nowrap"
                    >
                      {{ formatEnrollmentMeta(course) }}
                    </span>
                  </div>
                </div>

                <!-- Next Lesson / Completed Milestone Strip (keeps all cards symmetrical) -->
                <div
                  v-if="course.status !== 'completed' && course.totalLessons > 0 && course.currentLesson"
                  class="px-3 py-2 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/25 border border-indigo-100/80 dark:border-indigo-800/30 flex items-center gap-2 text-[11px]"
                >
                  <Play class="w-3 h-3 text-indigo-600 dark:text-indigo-400 fill-current shrink-0" />
                  <span class="font-bold text-indigo-600 dark:text-indigo-300 shrink-0">
                    {{ t('បន្ទាប់៖', 'Next:') }}
                  </span>
                  <span class="text-slate-700 dark:text-slate-200 truncate font-medium">
                    {{ currentLang === 'km' ? (course.currentLessonKh || course.currentLesson) : course.currentLesson }}
                  </span>
                </div>
                <div
                  v-else-if="course.status === 'completed'"
                  class="px-3 py-2 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/25 border border-emerald-100/90 dark:border-emerald-800/30 flex items-center gap-2 text-[11px]"
                >
                  <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                  <span class="text-emerald-700 dark:text-emerald-300 font-semibold truncate">
                    {{ course.has_certificate ? t('បញ្ចប់គ្រប់មេរៀន • រួចរាល់សម្រាប់វិញ្ញាបនបត្រ', 'All lessons done • Certificate ready') : t('បានបញ្ចប់មេរៀនទាំងអស់ដោយជោគជ័យ', 'All lessons completed successfully') }}
                  </span>
                </div>

                <!-- Progress Bar & Percentage -->
                <div class="space-y-1.5 pt-1">
                  <div class="flex items-center justify-between text-xs font-bold">
                    <span class="text-slate-500 dark:text-slate-400 text-[11px]">
                      {{ course.status === 'completed' ? t('បានបញ្ចប់វគ្គសិក្សា', 'Course Completed') : (course.status === 'not_started' ? t('មិនទាន់ចាប់ផ្តើម', 'Not Started') : t('វឌ្ឍនភាពសិក្សា', 'Progress')) }}
                    </span>
                    <span
                      :class="[
                        course.status === 'completed' ? 'text-emerald-600 dark:text-emerald-400 font-black' :
                        course.status === 'in_progress' ? 'text-purple-600 dark:text-purple-400 font-black' :
                        (course.status === 'coming_soon' || course.status === 'no_content') ? 'text-amber-700 dark:text-amber-300 font-bold' :
                        'text-slate-500 dark:text-slate-400 font-bold'
                      ]"
                      class="tabular-nums"
                    >
                      {{ course.progress_percentage ?? course.progress }}%
                    </span>
                  </div>

                  <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800/80 overflow-hidden">
                    <div
                      :class="[
                        course.status === 'completed'
                          ? 'bg-emerald-500'
                          : (course.status === 'in_progress' ? 'bg-gradient-to-r from-purple-600 via-indigo-500 to-purple-400' : 'bg-slate-300 dark:bg-slate-700'),
                        'h-full rounded-full transition-all duration-500'
                      ]"
                      :style="{ width: (course.progress_percentage ?? course.progress) + '%' }"
                    ></div>
                  </div>
                </div>

                <!-- Metadata Row (Chapter, Lessons, Last Activity) -->
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400 pt-1 border-t border-slate-100 dark:border-slate-800/60 mt-2 font-['Kantumruy_Pro',sans-serif] tabular-nums">
                  <template v-if="course.totalLessons === 0">
                    <div class="flex items-center gap-1.5">
                      <BookOpen class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ t('ទិដ្ឋភាពទូទៅវគ្គសិក្សា', 'Course Overview') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                      <Layers class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ t('0 មេរៀន', '0 Lessons') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                      <Clock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ t('មិនទាន់ចាប់ផ្តើមនៅឡើយ', 'Not started yet') }}</span>
                    </div>
                  </template>
                  <template v-else>
                    <div class="flex items-center gap-1.5">
                      <BookOpen class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ currentLang === 'km' ? `ជំពូក/ម៉ូឌុល ${course.currentModuleIndex || 1} នៃ ${course.totalChapters}` : `Chapter/Module ${course.currentModuleIndex || 1} of ${course.totalChapters}` }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                      <Layers class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ course.completedLessons }} / {{ course.totalLessons }} {{ t('មេរៀន', 'Lessons') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                      <Clock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ t('ចូលរៀនចុងក្រោយ៖', 'Last accessed:') }} {{ localizedLastAccessed(course) }}</span>
                    </div>
                  </template>
                </div>
              </div>

              <!-- ACTION BUTTONS ROW -->
              <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-slate-100 dark:border-slate-800/80" @click.stop>

                <!-- Main Action Button -->
                <template v-if="course.totalLessons === 0 || course.status === 'coming_soon' || course.status === 'no_content'">
                  <button
                    type="button"
                    disabled
                    :title="t('មិនទាន់មានមេរៀននៅឡើយទេ', 'No lessons available yet')"
                    class="py-2 px-3 rounded-xl bg-slate-100 dark:bg-slate-800/80 text-slate-400 dark:text-slate-500 font-semibold text-xs border border-slate-200 dark:border-slate-700/70 flex items-center justify-center gap-1.5 text-center cursor-not-allowed opacity-75 min-h-[40px]"
                  >
                    <Pause class="w-3.5 h-3.5 shrink-0" />
                    <span>{{ t('មិនទាន់មានមេរៀន', 'No lessons yet') }}</span>
                  </button>
                  <Link
                    :href="course.overviewHref"
                    class="py-2 px-3 rounded-xl bg-slate-50 dark:bg-[#25272a] hover:bg-slate-100 dark:hover:bg-[#2f3136] text-slate-700 dark:text-slate-200 font-semibold text-xs border border-slate-200/80 dark:border-[#323539] flex items-center justify-center gap-1.5 transition-all text-center cursor-pointer min-h-[40px] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                  >
                    <Info class="w-3.5 h-3.5 shrink-0 text-slate-400" />
                    <span>{{ t('ព័ត៌មានលម្អិត', 'Details') }}</span>
                  </Link>
                </template>

                <Link
                  v-else-if="course.status === 'in_progress'"
                  :href="course.learningHref"
                  class="py-2 px-3 rounded-xl bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#4f46e5] hover:to-[#6d28d9] text-white font-bold text-xs shadow-sm shadow-indigo-500/20 flex items-center justify-center gap-1.5 active:scale-[0.98] transition-all text-center cursor-pointer min-h-[40px] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                  <Play class="w-3.5 h-3.5 fill-current shrink-0" />
                  <span>{{ t('បន្តការសិក្សា', 'Continue') }}</span>
                </Link>

                <Link
                  v-else-if="course.status === 'not_started'"
                  :href="course.learningHref"
                  class="py-2 px-3 rounded-xl bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#4f46e5] hover:to-[#6d28d9] text-white font-bold text-xs shadow-sm shadow-indigo-500/20 flex items-center justify-center gap-1.5 active:scale-[0.98] transition-all text-center cursor-pointer min-h-[40px] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                  <Play class="w-3.5 h-3.5 fill-current shrink-0" />
                  <span>{{ t('ចូលរៀន', 'Start') }}</span>
                </Link>

                <Link
                  v-else-if="course.status === 'completed'"
                  :href="course.learningHref"
                  class="py-2 px-3 rounded-xl bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#4f46e5] hover:to-[#6d28d9] text-white font-bold text-xs shadow-sm shadow-indigo-500/20 flex items-center justify-center gap-1.5 active:scale-[0.98] transition-all text-center cursor-pointer min-h-[40px] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                  <Eye class="w-3.5 h-3.5 shrink-0" />
                  <span>{{ t('ពិនិត្យឡើងវិញ', 'Review') }}</span>
                </Link>

                <!-- Secondary Button (Course Details or Certificate) -->
                <template v-if="course.totalLessons > 0 && course.status !== 'coming_soon' && course.status !== 'no_content'">
                  <Link
                    v-if="course.status === 'completed' && course.has_certificate && course.certificateHref"
                    :href="course.certificateHref"
                    class="py-2 px-3 rounded-xl bg-emerald-50/90 dark:bg-emerald-500/15 hover:bg-emerald-100/90 dark:hover:bg-emerald-500/25 text-emerald-700 dark:text-emerald-300 font-bold text-xs border border-emerald-200/80 dark:border-emerald-500/30 flex items-center justify-center gap-1.5 active:scale-[0.98] transition-all text-center cursor-pointer min-h-[40px]"
                  >
                    <Award class="w-3.5 h-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    <span>{{ t('វិញ្ញាបនបត្រ', 'Certificate') }}</span>
                  </Link>

                  <Link
                    v-else
                    :href="course.overviewHref"
                    class="py-2 px-3 rounded-xl bg-slate-50/90 dark:bg-[#25272a] hover:bg-slate-100 dark:hover:bg-[#2f3136] text-slate-700 dark:text-slate-200 font-semibold text-xs border border-slate-200/80 dark:border-[#323539] flex items-center justify-center gap-1.5 active:scale-[0.98] transition-all text-center cursor-pointer min-h-[40px]"
                  >
                    <Info class="w-3.5 h-3.5 shrink-0 text-slate-400" />
                    <span>{{ t('ព័ត៌មានលម្អិត', 'Details') }}</span>
                  </Link>
                </template>

              </div>

            </div>
          </div>
        </div>

        <!-- LIST VIEW (Soft, Clean, Balanced Rows) -->
        <div v-else class="space-y-3.5">
          <div
            v-for="(course, idx) in paginatedCourses"
            :key="course.id"
            :style="{ animationDelay: `${Math.min(idx, 6) * 35}ms` }"
            @mouseenter="prefetchCourse(course)"
            @click="navigateToCourseOverview(course)"
            class="course-card bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-white/[0.08] hover:border-indigo-300 dark:hover:border-indigo-500/40 rounded-2xl p-4 shadow-xs hover:shadow-md transition-all duration-200 flex flex-col md:flex-row md:items-center justify-between gap-4 cursor-pointer group"
          >
            <!-- Left Info -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 min-w-0 flex-1">
              <div class="w-full sm:w-44 aspect-video rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-center shrink-0 overflow-hidden">
                <img
                  v-if="course.thumbnail && !(course as any)._thumbError"
                  :src="course.thumbnail"
                  :alt="localizedCourseTitle(course)"
                  class="w-full h-full object-cover"
                  @error="(e: any) => { e.target.style.display = 'none'; (course as any)._thumbError = true }"
                />
                <span v-else class="text-2xl">
                  {{ course.illustrationType === 'web' ? '💻' : (course.illustrationType === 'database' ? '🗄' : (course.illustrationType === 'python' ? '🐍' : '🎨')) }}
                </span>
              </div>

              <div class="min-w-0 space-y-1">
                <div class="flex items-center gap-2">
                  <span
                    v-if="course.is_new"
                    class="px-2 py-0.5 rounded-full text-[10px] font-black bg-gradient-to-r from-pink-500 to-purple-600 text-white shadow-xs animate-pulse"
                  >
                    {{ t('ថ្មី', 'NEW') }}
                  </span>
                  <span
                    :class="[
                      course.status === 'completed' ? 'bg-emerald-500/10 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border-emerald-500/30' :
                      (course.status === 'coming_soon' || course.status === 'no_content') ? 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/90 dark:text-amber-200 dark:border-amber-700' :
                      course.status === 'not_started' ? 'bg-slate-500/10 dark:bg-slate-500/20 text-slate-700 dark:text-slate-400 border-slate-500/30' : 'bg-purple-500/10 dark:bg-purple-500/20 text-purple-700 dark:text-purple-300 border-purple-500/30',
                      'px-2 py-0.5 rounded-full text-[10px] font-bold border'
                    ]"
                  >
                    {{ localizedStatusLabel(course) }}
                  </span>
                  <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">• {{ localizedCourseCategory(course) }}</span>
                  <span v-if="course.subject" class="text-xs text-slate-500 dark:text-slate-400 font-medium">• {{ localizedCourseSubject(course) }}</span>
                </div>

                <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white group-hover:text-purple-600 dark:group-hover:text-purple-300 transition-colors truncate">
                  {{ localizedCourseTitle(course) }}
                </h3>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400 font-['Kantumruy_Pro',sans-serif] tabular-nums">
                  <span>{{ t('គ្រូបង្រៀន៖', 'Instructor:') }} <Link :href="course.overviewHref" @click.stop class="hover:text-indigo-600 dark:hover:text-indigo-400 hover:underline font-medium text-slate-700 dark:text-slate-200">{{ localizedTeacherName(course.teacher) }}</Link></span>
                  <span class="text-indigo-600 dark:text-indigo-400 font-medium">
                    {{ formatEnrollmentMeta(course) }}
                  </span>
                  <span class="inline-flex items-center gap-1" v-if="course.totalLessons > 0">
                    <Layers class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>{{ course.completedLessons }} / {{ course.totalLessons }} {{ t('មេរៀន', 'Lessons') }}</span>
                  </span>
                  <span v-else>{{ t('មិនទាន់មានមេរៀននៅឡើយទេ', 'No lessons yet') }}</span>
                  <span class="inline-flex items-center gap-1"><Clock class="w-3.5 h-3.5 text-slate-400 shrink-0" /> {{ t('ចូលរៀនចុងក្រោយ៖', 'Last accessed:') }} {{ localizedLastAccessed(course) }}</span>
                </div>
              </div>
            </div>

            <!-- Right Progress & Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 shrink-0" @click.stop>
              <div class="w-36 space-y-1">
                <div class="flex items-center justify-between text-xs font-bold tabular-nums">
                  <span class="text-slate-500 dark:text-slate-400 text-[10px]">{{ t('វឌ្ឍនភាពសិក្សា', 'Progress') }}</span>
                  <span :class="course.status === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : (course.status === 'in_progress' ? 'text-purple-600 dark:text-purple-400' : 'text-slate-500 dark:text-slate-400')">
                    {{ course.progress_percentage ?? course.progress }}%
                  </span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                  <div
                    :class="course.status === 'completed' ? 'bg-emerald-500' : (course.status === 'in_progress' ? 'bg-purple-600' : 'bg-slate-300 dark:bg-slate-700')"
                    class="h-full rounded-full transition-all duration-300"
                    :style="{ width: (course.progress_percentage ?? course.progress) + '%' }"
                  ></div>
                </div>
              </div>

              <div class="flex items-center justify-end gap-2 sm:min-w-[248px]">
                <button
                  v-if="course.totalLessons === 0 || course.status === 'coming_soon' || course.status === 'no_content'"
                  type="button"
                  disabled
                  :title="t('មិនទាន់មានមេរៀននៅឡើយទេ', 'No lessons available yet')"
                  class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800/80 text-slate-400 dark:text-slate-500 font-semibold text-xs border border-slate-200 dark:border-slate-700/70 cursor-not-allowed opacity-75 min-h-[38px] flex items-center gap-1.5 whitespace-nowrap"
                >
                  <Pause class="w-3.5 h-3.5 shrink-0" />
                  <span>{{ t('មិនទាន់មានមេរៀន', 'No lessons yet') }}</span>
                </button>
                <Link
                  v-else-if="course.status === 'in_progress'"
                  :href="course.learningHref"
                  class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#4f46e5] hover:to-[#6d28d9] text-white font-bold text-xs shadow-sm shadow-indigo-500/20 cursor-pointer min-h-[38px] flex items-center gap-1.5 whitespace-nowrap active:scale-[0.98] transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                  <Play class="w-3.5 h-3.5 fill-current shrink-0" />
                  <span>{{ t('បន្តការសិក្សា', 'Continue') }}</span>
                </Link>
                <Link
                  v-else-if="course.status === 'not_started'"
                  :href="course.learningHref"
                  class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#4f46e5] hover:to-[#6d28d9] text-white font-bold text-xs shadow-sm shadow-indigo-500/20 cursor-pointer min-h-[38px] flex items-center gap-1.5 whitespace-nowrap active:scale-[0.98] transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                  <Play class="w-3.5 h-3.5 fill-current shrink-0" />
                  <span>{{ t('ចូលរៀន', 'Start') }}</span>
                </Link>
                <Link
                  v-else-if="course.status === 'completed'"
                  :href="course.learningHref"
                  class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#4f46e5] hover:to-[#6d28d9] text-white font-bold text-xs shadow-sm shadow-indigo-500/20 cursor-pointer min-h-[38px] flex items-center gap-1.5 whitespace-nowrap active:scale-[0.98] transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                  <Eye class="w-3.5 h-3.5 shrink-0" />
                  <span>{{ t('ពិនិត្យឡើងវិញ', 'Review') }}</span>
                </Link>

                <Link
                  v-if="course.status === 'completed' && course.has_certificate && course.certificateHref"
                  :href="course.certificateHref"
                  class="px-3.5 py-2 rounded-xl bg-emerald-50/90 dark:bg-emerald-500/15 hover:bg-emerald-100/90 dark:hover:bg-emerald-500/25 text-emerald-700 dark:text-emerald-300 font-bold text-xs border border-emerald-200/80 dark:border-emerald-500/30 cursor-pointer min-h-[38px] flex items-center gap-1.5 whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                >
                  <Award class="w-3.5 h-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                  <span>{{ t('វិញ្ញាបនបត្រ', 'Certificate') }}</span>
                </Link>

                <Link
                  :href="course.overviewHref"
                  :aria-label="currentLang === 'km' ? `ព័ត៌មានលម្អិតសម្រាប់ ${localizedCourseTitle(course)}` : `Course details for ${localizedCourseTitle(course)}`"
                  :title="t('ព័ត៌មានលម្អិតវគ្គសិក្សា', 'Course Details')"
                  class="p-2 rounded-xl bg-slate-100 dark:bg-slate-900 hover:bg-slate-200 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 cursor-pointer min-w-[38px] min-h-[38px] flex items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500"
                >
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                  </svg>
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- 4. PAGINATION FOOTER -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-6 border-t border-slate-200 dark:border-slate-800/80 text-xs text-slate-500 dark:text-slate-400 tabular-nums">
          <div>
            {{ currentLang === 'km' ? `កំពុងបង្ហាញ ${paginatedCourses.length} នៃ ${totalFiltered} វគ្គសិក្សា (សរុប ${counts.all})` : `Showing ${paginatedCourses.length} of ${totalFiltered} courses (${counts.all} total)` }}
          </div>

          <div v-if="totalPages > 1" class="flex items-center gap-1.5 self-center sm:self-auto">
            <button
              type="button"
              :disabled="currentPage <= 1"
              @click="goToPage(currentPage - 1)"
              :class="[
                currentPage <= 1
                  ? 'bg-slate-100 dark:bg-slate-900/60 border-slate-200 dark:border-slate-800/60 text-slate-400 dark:text-slate-600 cursor-not-allowed'
                  : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer',
                'px-2.5 py-1.5 rounded-lg border transition-colors'
              ]"
              :aria-label="t('ទំព័រមុន', 'Previous page')"
            >
              ‹
            </button>
            <button
              v-for="p in pageNumbers"
              :key="p"
              type="button"
              @click="goToPage(p)"
              :class="[
                currentPage === p
                  ? 'bg-purple-600 text-white font-bold shadow-xs'
                  : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800',
                'px-3 py-1.5 rounded-lg cursor-pointer transition-colors'
              ]"
            >
              {{ p }}
            </button>
            <button
              type="button"
              :disabled="currentPage >= totalPages"
              @click="goToPage(currentPage + 1)"
              :class="[
                currentPage >= totalPages
                  ? 'bg-slate-100 dark:bg-slate-900/60 border-slate-200 dark:border-slate-800/60 text-slate-400 dark:text-slate-600 cursor-not-allowed'
                  : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer',
                'px-2.5 py-1.5 rounded-lg border transition-colors'
              ]"
              :aria-label="t('ទំព័របន្ទាប់', 'Next page')"
            >
              ›
            </button>
          </div>
        </div>

      </div>

      <!-- EMPTY STATE -->
      <div
        v-else
        class="bg-white dark:bg-slate-900/40 border border-dashed border-slate-200 dark:border-slate-800 rounded-3xl p-10 sm:p-14 text-center space-y-4 shadow-xs relative overflow-hidden"
      >
        <!-- 3D Glowing Glass Magnifying Glass Illustration (Balanced Medium Size) -->
        <div class="relative w-20 h-20 sm:w-24 sm:h-24 mx-auto flex items-center justify-center select-none py-0.5">
          <!-- Ambient Soft Radial Aura Glow -->
          <div class="absolute inset-1 rounded-full bg-gradient-to-tr from-cyan-400/25 via-sky-400/30 to-purple-500/25 dark:from-cyan-400/20 dark:via-sky-500/20 dark:to-purple-500/25 blur-xl pointer-events-none transform scale-105"></div>

          <img
            :src="emptySearchImgUrl"
            alt="Search Empty"
            class="relative z-10 w-full h-full object-contain filter drop-shadow-[0_10px_20px_rgba(56,189,248,0.30)] dark:drop-shadow-[0_10px_24px_rgba(56,189,248,0.22)] transition-transform duration-500 hover:scale-105"
            loading="eager"
          />
        </div>

        <template v-if="counts.all === 0">
          <div class="space-y-1">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">
              {{ t('មិនទាន់មានវគ្គសិក្សាដែលបានចុះឈ្មោះនៅឡើយទេ', 'No enrolled courses yet') }}
            </h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 max-w-sm mx-auto font-['Kantumruy_Pro',sans-serif]">
              {{ t('សូមស្វែងរក និងចុះឈ្មោះវគ្គសិក្សាដែលអ្នកចាប់អារម្មណ៍ដើម្បីចាប់ផ្តើមរៀន។', 'Browse our catalog and enroll in courses to start your learning journey.') }}
            </p>
          </div>
          <div class="flex flex-wrap items-center justify-center gap-3">
            <Link
              href="/student/browse"
              prefetch="hover"
              cache-for="3m"
              class="px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold text-xs shadow-lg shadow-purple-600/20 transition-colors duration-100 active:scale-[0.97] cursor-pointer"
            >
              {{ t('ស្វែងរកវគ្គសិក្សា', 'Browse Courses') }}
            </Link>
            <button
              v-if="hasActiveFilters"
              @click="resetFilters"
              type="button"
              class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition-all cursor-pointer"
            >
              {{ t('កំណត់តម្រងឡើងវិញ', 'Reset All Filters') }}
            </button>
          </div>
        </template>

        <template v-else>
          <div class="space-y-1">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">
              {{ t('រកមិនឃើញវគ្គសិក្សាដែលត្រូវតាមលក្ខខណ្ឌទេ', 'No courses match your criteria') }}
            </h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 max-w-sm mx-auto font-['Kantumruy_Pro',sans-serif]">
              {{ t('សូមសាកល្បងកែប្រែពាក្យស្វែងរក ឬលក្ខខណ្ឌតម្រងដើម្បីស្វែងរកវគ្គសិក្សារបស់អ្នក។', 'Try adjusting your search query or filter criteria to find the enrolled course you are looking for.') }}
            </p>
          </div>
          <button
            @click="resetFilters"
            type="button"
            class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold text-xs shadow-lg shadow-purple-600/20 transition-all cursor-pointer"
          >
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
    animation: none;
  }
}
</style>
