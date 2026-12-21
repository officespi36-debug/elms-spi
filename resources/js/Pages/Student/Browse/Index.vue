<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'

interface CatalogInstructor {
  name?: string | null
  name_kh?: string | null
  avatar?: string | null
  role?: string | null
}

interface CatalogCourse {
  id: number
  slug: string
  code?: string | null
  title: string
  titleKh?: string | null
  description?: string | null
  descriptionKh?: string | null
  thumbnail?: string | null
  majorId?: number | null
  category?: string | null
  categoryKh?: string | null
  level?: 'beginner' | 'intermediate' | 'advanced' | null
  levelLabel?: string | null
  lessonsCount: number
  lessonsDoneCount?: number
  durationSeconds: number
  duration?: string | null
  enrollmentsCount: number
  price: number
  priceDisplay: string
  isFree: boolean
  rating?: number | null
  reviewsCount: number
  isWishlisted: boolean
  isComingSoon: boolean
  isOpen?: boolean
  maxStudents?: number | null
  cardState: 'not_enrolled' | 'enrolled' | 'completed' | 'coming_soon' | 'pending_payment' | 'closed'
  enrollmentStatus: string
  instructor: CatalogInstructor
  overviewHref: string
  courseDetailsHref?: string
  browseShowHref: string
  continueHref: string
  enrollHref: string
  checkoutHref: string
}

interface PaginatedCourses {
  data: CatalogCourse[]
  from: number | null
  to: number | null
  total: number
  current_page: number
  last_page: number
  per_page: number
  links: Array<{ url: string | null; label: string; active: boolean }>
}

interface CategoryFacet {
  id: number
  name: string
  name_kh?: string | null
  count: number
}

interface LevelFacet {
  key: 'beginner' | 'intermediate' | 'advanced'
  count: number
}

const props = defineProps<{
  courses: PaginatedCourses
  facets: {
    categories: CategoryFacet[]
    levels: LevelFacet[]
    prices: { all: number; free: number; paid: number }
    totalPublished: number
  }
  totalPublished: number
  filters: {
    q?: string
    category?: number[]
    level?: string[]
    price?: 'all' | 'free' | 'paid'
    sort?: 'popular' | 'newest' | 'title' | 'duration'
    view?: 'grid' | 'list'
    page?: number
  }
}>()

const { t, currentLang } = useLanguage()

// Filter states synchronized from server props
const searchQuery = ref(props.filters?.q || '')
const selectedCategories = ref<number[]>([...(props.filters?.category || [])].map(Number))
const selectedLevels = ref<string[]>([...(props.filters?.level || [])])
const selectedPrice = ref<'all' | 'free' | 'paid'>(props.filters?.price || 'all')
const selectedSort = ref<'popular' | 'newest' | 'title' | 'duration'>(props.filters?.sort || 'popular')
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

watch(() => props.filters, (f) => {
  if (!f) return
  searchQuery.value = f.q || ''
  selectedCategories.value = [...(f.category || [])].map(Number)
  selectedLevels.value = [...(f.level || [])]
  selectedPrice.value = f.price || 'all'
  selectedSort.value = f.sort || 'popular'
  if (typeof window !== 'undefined') {
    const urlView = new URLSearchParams(window.location.search).get('view')
    if (urlView === 'grid' || urlView === 'list') {
      if (urlView !== viewMode.value) viewMode.value = urlView
      try { localStorage.setItem('elms_courses_view', urlView) } catch (e) {}
      return
    }
  }
  if ((f.view === 'grid' || f.view === 'list') && f.view !== viewMode.value) {
    viewMode.value = f.view
    if (typeof window !== 'undefined') {
      try { localStorage.setItem('elms_courses_view', f.view) } catch (e) {}
    }
  }
}, { deep: true })

// UI & interaction state
const isLoading = ref(false)
const fetchError = ref(false)
const navigatingKey = ref<string | null>(null)
const enrollingCourseId = ref<number | null>(null)
const enrolledOverrides = ref<Record<number, CatalogCourse['cardState']>>({})
const wishlistPending = ref<Record<number, boolean>>({})
const wishlistOverrides = ref<Record<number, boolean>>({})
const wishlistErrorMsg = ref<string | null>(null)
const successMessage = ref<string | null>(null)
const thumbErrors = ref<Record<number, boolean>>({})
const thumbLoaded = ref<Record<number, boolean>>({})
const avatarErrors = ref<Record<number, boolean>>({})

watch(() => props.courses?.data, () => {
  wishlistOverrides.value = {}
  enrolledOverrides.value = {}
})

// ── Shared look ──────────────────────────────────────────────────────────────
// One quiet system for the whole page: white surfaces with a hairline border,
// navy (#132247, the sidebar colour) for "selected", and purple (#6a3df0) only for
// actions. No glow shadows, gradients or glass. `nav-motion` keeps hover changes
// smooth even when Windows animation effects are off (see app.css).
const chipBase = 'nav-motion h-9 px-4 rounded-full border text-[13px] font-medium inline-flex items-center gap-2 shrink-0 whitespace-nowrap transition-[background-color,border-color,color] duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#162033]'
const chipActive = 'bg-[#132247] border-[#132247] text-white dark:bg-white dark:border-white dark:text-[#132247]'
const chipIdle = 'bg-white dark:bg-student-panel border-slate-200 dark:border-student-line text-slate-700 dark:text-slate-300 hover:bg-slate-50 hover:border-slate-300 dark:hover:bg-student-raised dark:hover:border-[#3b4a66]'
const chipCountActive = 'text-white/65 dark:text-[#132247]/60'
const chipCountIdle = 'text-slate-400 dark:text-slate-400'

const filterChip = 'nav-motion inline-flex items-center gap-1.5 h-8 pl-3 pr-2 rounded-full text-[12px] font-medium bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line text-slate-700 dark:text-slate-200 hover:border-slate-300 dark:hover:border-[#3b4a66] transition-colors duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50'

const filterRow = 'nav-motion flex items-center gap-3 px-2 h-9 rounded-lg text-[13px] text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-student-raised transition-colors duration-150 cursor-pointer select-none'
const filterInput = 'w-4 h-4 shrink-0 accent-[#6a3df0] dark:accent-[#8b6cf6] dark:[color-scheme:dark] cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50 focus-visible:ring-offset-1 rounded-[4px]'
const filterCount = 'ml-auto text-[12px] text-slate-400 dark:text-slate-400 tabular-nums'
const filterLegend = 'px-2 mb-1 text-[12px] font-semibold text-slate-500 dark:text-slate-400'

const surface = 'bg-white dark:bg-student-panel border border-slate-200/90 dark:border-student-line shadow-[0_1px_2px_rgba(15,23,42,0.04)] dark:shadow-none'

const ctaBase = 'nav-motion inline-flex items-center justify-center gap-1.5 h-9 px-4 rounded-full text-[13px] font-semibold whitespace-nowrap transition-[background-color,border-color,color] duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#1e293b]'
const ctaTone: Record<'primary' | 'secondary' | 'warning' | 'disabled', string> = {
  primary: 'bg-[#6a3df0] hover:bg-[#5b30de] active:bg-[#4f27c8] text-white focus-visible:ring-[#6a3df0] cursor-pointer disabled:opacity-60 disabled:cursor-wait',
  secondary: 'bg-white dark:bg-transparent border border-slate-200 dark:border-student-line hover:bg-slate-50 hover:border-slate-300 dark:hover:bg-student-raised dark:hover:border-[#4b5b78] text-slate-700 dark:text-slate-200 focus-visible:ring-slate-400 cursor-pointer',
  warning: 'bg-amber-600 hover:bg-amber-500 text-white focus-visible:ring-amber-500 cursor-pointer',
  disabled: 'bg-slate-100 dark:bg-student-raised text-slate-400 dark:text-slate-400 cursor-not-allowed',
}

interface CardCta {
  key: string
  label: string
  tone: keyof typeof ctaTone
  href?: string
}

// The one action a card offers; the card itself opens the course details.
const cardCta = (course: CatalogCourse): CardCta => {
  switch (course.cardState) {
    case 'closed':
      return { key: 'closed', label: currentLang.value === 'km' ? 'មិនអាចចុះឈ្មោះ' : 'Enrollment Closed', tone: 'disabled' }
    case 'coming_soon':
      return { key: 'soon', label: t('browse_cta_coming_soon'), tone: 'disabled' }
    case 'completed':
      return { key: 'review', label: t('browse_cta_review'), tone: 'secondary', href: course.overviewHref }
    case 'enrolled':
      return {
        key: 'continue',
        label: (course.lessonsDoneCount || 0) > 0
          ? t('browse_cta_continue')
          : (currentLang.value === 'km' ? 'ចូលរៀន' : 'Start Learning'),
        tone: 'primary',
        href: course.continueHref,
      }
    case 'pending_payment':
      return { key: 'checkout', label: t('browse_cta_complete_payment'), tone: 'warning', href: course.checkoutHref }
    default:
      return {
        key: 'enroll',
        label: enrollingCourseId.value === course.id ? t('browse_cta_enrolling') : t('browse_cta_enroll'),
        tone: 'primary',
      }
  }
}

// Small white status label on the picture, with a coloured dot.
const statusBadge = (course: CatalogCourse): { label: string; dot: string } | null => {
  switch (course.cardState) {
    case 'closed':
      return {
        label: currentLang.value === 'km' ? 'បិទការចុះឈ្មោះ' : 'Enrollment Closed',
        dot: 'bg-slate-500',
      }
    case 'enrolled':
      return { label: currentLang.value === 'km' ? 'បានចុះឈ្មោះរួច' : 'Enrolled', dot: 'bg-[#6a3df0]' }
    case 'completed':
      return { label: t('browse_badge_completed'), dot: 'bg-emerald-500' }
    case 'coming_soon':
      return { label: t('browse_badge_coming_soon'), dot: 'bg-amber-500' }
    case 'pending_payment':
      return { label: t('browse_badge_pending_payment'), dot: 'bg-amber-500' }
    default:
      return null
  }
}

// Real lesson progress for courses the student is taking.
const courseProgress = (course: CatalogCourse) => {
  const total = Math.max(0, Number(course.lessonsCount) || 0)
  const done = course.cardState === 'completed'
    ? total
    : Math.min(total, Math.max(0, Number(course.lessonsDoneCount) || 0))
  const pct = total > 0 ? Math.round((done / total) * 100) : (course.cardState === 'completed' ? 100 : 0)
  return { done, total, pct }
}

const showsProgress = (course: CatalogCourse) =>
  course.cardState === 'enrolled' || course.cardState === 'completed'

const progressLabel = (course: CatalogCourse) => {
  const { done, total } = courseProgress(course)
  return currentLang.value === 'km'
    ? `បានរៀន ${done}/${total} មេរៀន`
    : `${done} of ${total} lessons done`
}

const searchInputRef = ref<HTMLInputElement | null>(null)
const filterDrawerRef = ref<HTMLDialogElement | null>(null)
const filterDrawerSheetRef = ref<HTMLDivElement | null>(null)
const filterTriggerRef = ref<HTMLButtonElement | null>(null)
const isDrawerOpen = ref(false)

let debounceTimer: ReturnType<typeof setTimeout> | null = null
let activeCancelToken: { cancel?: () => void } | null = null

const cancelActiveCatalogRequest = () => {
  if (typeof activeCancelToken?.cancel === 'function') {
    activeCancelToken.cancel()
  }
  activeCancelToken = null
}

const catalogItems = computed<CatalogCourse[]>(() => {
  const raw = props.courses?.data || []
  // `in` (not Object.prototype.hasOwnProperty.call) so Vue tracks the key: a heart
  // click or enrolment adds a new key and the cards must re-render right away.
  const enrolled = enrolledOverrides.value
  const wished = wishlistOverrides.value
  return raw.map((c) => {
    const resolvedState = c.id in enrolled ? enrolled[c.id] : c.cardState
    return {
      ...c,
      cardState: resolvedState,
      isWishlisted: c.id in wished ? wished[c.id] : Boolean(c.isWishlisted),
    }
  })
})

const categoriesList = computed(() => props.facets?.categories || [])
const levelsList = computed(() => props.facets?.levels || [])
const priceCounts = computed(() => props.facets?.prices || { all: 0, free: 0, paid: 0 })

const activeFilterCount = computed(() => {
  let count = 0
  if (searchQuery.value.trim()) count += 1
  count += selectedCategories.value.length
  count += selectedLevels.value.length
  if (selectedPrice.value !== 'all') count += 1
  return count
})

const hasActiveFilters = computed(() => activeFilterCount.value > 0)

const getCsrfToken = (): string => {
  if (typeof document === 'undefined') return ''
  return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
}

const getInitials = (name?: string | null): string => {
  if (!name) return 'SP'
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) {
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
}

const localizedCategoryName = (cat?: { name?: string | null; name_kh?: string | null } | null): string => {
  if (!cat) return ''
  return currentLang.value === 'km' ? (cat.name_kh || cat.name || '') : (cat.name || '')
}

const localizedCourseCategory = (course: CatalogCourse): string => {
  if (currentLang.value === 'km') {
    return course.categoryKh || course.category || ''
  }
  return course.category || ''
}

const localizedCourseTitle = (course: CatalogCourse): string => {
  if (currentLang.value === 'km') {
    return course.titleKh || course.title
  }
  return course.title
}

const localizedCourseDescription = (course: CatalogCourse): string => {
  if (currentLang.value === 'km') {
    return course.descriptionKh || course.description || ''
  }
  return course.description || ''
}

const localizedInstructorName = (instructor?: CatalogInstructor | null): string => {
  if (!instructor) return ''
  if (currentLang.value === 'km') {
    return instructor.name_kh || instructor.name || ''
  }
  return instructor.name || ''
}

const localizedDuration = (duration?: string | null): string => {
  if (!duration) return ''
  if (currentLang.value !== 'km') return duration
  return duration
    .replace(/(\d+)\s*h/g, '$1 ម៉ោង')
    .replace(/(\d+)\s*m/g, '$1 នាទី')
    .trim()
}

const localizedLevelLabel = (lvlKey?: string | null): string => {
  if (!lvlKey) return ''
  const key = lvlKey.toLowerCase()
  if (key === 'beginner') return t('browse_level_beginner')
  if (key === 'intermediate') return t('browse_level_intermediate')
  if (key === 'advanced') return t('browse_level_advanced')
  return lvlKey
}

const formatLessonsCount = (count: number): string => {
  return count === 1
    ? `1 ${t('browse_lessons_singular')}`
    : `${count} ${t('browse_lessons_plural')}`
}

// Navigation / Server filtering (resets page to 1 by default)
// A click and its prefetch must send the same url, data, `only` and headers, or Inertia will
// not reuse the prefetched response, so both are built here.
const CATALOG_URL = '/student/browse'
const CATALOG_ONLY = ['courses', 'facets', 'totalPublished', 'filters']
// A new object each time: Inertia writes `Purpose: prefetch` into the headers object it is given,
// so a shared object would mark every later click as a prefetch too.
const catalogHeaders = (): Record<string, string> => ({ 'X-Silent-Load': 'true' })

type CatalogDraft = {
  q?: string
  categories?: number[]
  levels?: string[]
  price?: string
  page?: number | null
}

const buildCatalogParams = (draft: CatalogDraft = {}): Record<string, any> => {
  const q = (draft.q ?? searchQuery.value).trim()
  const categories = draft.categories ?? selectedCategories.value
  const levels = draft.levels ?? selectedLevels.value
  const price = draft.price ?? selectedPrice.value
  const page = draft.page === undefined ? 1 : draft.page

  const params: Record<string, any> = {
    view: viewMode.value,
    sort: selectedSort.value,
  }
  if (q) params.q = q
  if (categories.length > 0) params.category = [...categories]
  if (levels.length > 0) params.level = [...levels]
  if (price !== 'all') params.price = price
  if (page && page > 1) params.page = page
  return params
}

// The skeleton only appears when an answer is slow; a prefetched answer swaps the cards in place.
const showSkeleton = ref(false)
let skeletonTimer: ReturnType<typeof setTimeout> | null = null
let catalogSeq = 0

const beginCatalogLoad = (): number => {
  catalogSeq += 1
  isLoading.value = true
  if (skeletonTimer) clearTimeout(skeletonTimer)
  skeletonTimer = setTimeout(() => {
    if (isLoading.value) showSkeleton.value = true
  }, 160)
  return catalogSeq
}

const endCatalogLoad = (seq: number) => {
  if (seq !== catalogSeq) return
  isLoading.value = false
  if (skeletonTimer) {
    clearTimeout(skeletonTimer)
    skeletonTimer = null
  }
  showSkeleton.value = false
}

const fetchCatalog = (targetPage: number | null = 1, customUrl?: string) => {
  fetchError.value = false
  cancelActiveCatalogRequest()
  const seq = beginCatalogLoad()

  const options = {
    preserveState: true,
    preserveScroll: true,
    only: CATALOG_ONLY,
    headers: catalogHeaders(),
    onCancelToken: (token: { cancel: () => void }) => { activeCancelToken = token },
    onFinish: () => endCatalogLoad(seq),
    onError: () => { fetchError.value = true },
  }

  if (customUrl) {
    router.visit(customUrl, options)
    return
  }

  router.get(CATALOG_URL, buildCatalogParams({ page: targetPage }), { ...options, replace: true })
}

// Intent prefetch: hovering, focusing or touching a filter loads its result before the click.
const prefetchCatalogVisit = (url: string, data?: Record<string, any>) => {
  try {
    router.prefetch(
      url,
      data ? { method: 'get', data, only: CATALOG_ONLY, headers: catalogHeaders() } : { method: 'get', only: CATALOG_ONLY, headers: catalogHeaders() },
      { cacheFor: '30s' },
    )
  } catch (e) {}
}

let intentTimer: ReturnType<typeof setTimeout> | null = null
const cancelCatalogIntent = () => {
  if (intentTimer) {
    clearTimeout(intentTimer)
    intentTimer = null
  }
}
// Mouse: wait a moment so sweeping across the chips does not fire a request per chip.
const intendCatalog = (draft: CatalogDraft, immediate = false) => {
  cancelCatalogIntent()
  if (immediate) {
    prefetchCatalogVisit(CATALOG_URL, buildCatalogParams(draft))
    return
  }
  intentTimer = setTimeout(() => prefetchCatalogVisit(CATALOG_URL, buildCatalogParams(draft)), 60)
}
const intendCatalogUrl = (url: string | null | undefined, immediate = false) => {
  if (!url) return
  cancelCatalogIntent()
  if (immediate) {
    prefetchCatalogVisit(url)
    return
  }
  intentTimer = setTimeout(() => prefetchCatalogVisit(url), 60)
}

const toggledIds = <T,>(list: T[], value: T): T[] =>
  list.includes(value) ? list.filter((v) => v !== value) : [...list, value]

// v-on objects for the template: mouse hover waits a moment, touch and keyboard go at once.
const catalogIntent = (draft: () => CatalogDraft) => ({
  pointerenter: (e: PointerEvent) => intendCatalog(draft(), e.pointerType !== 'mouse'),
  pointerleave: (e: PointerEvent) => { if (e.pointerType === 'mouse') cancelCatalogIntent() },
  focusin: () => intendCatalog(draft(), true),
})
const catalogUrlIntent = (url: string | null | undefined) => ({
  pointerenter: (e: PointerEvent) => intendCatalogUrl(url, e.pointerType !== 'mouse'),
  pointerleave: (e: PointerEvent) => { if (e.pointerType === 'mouse') cancelCatalogIntent() },
  focusin: () => intendCatalogUrl(url, true),
})

// Warm-up: once the page is idle, fetch the category chips one at a time, so even a phone tap
// (no hover) is answered from memory. Small, sequential, and it stops when the student acts.
let warmupStopped = false
const warmupCategoryChips = async () => {
  const conn = (navigator as any)?.connection
  if (conn?.saveData || /2g/.test(String(conn?.effectiveType || ''))) return
  const drafts: CatalogDraft[] = []
  if (selectedCategories.value.length > 0) drafts.push({ categories: [] })
  for (const cat of categoriesList.value) {
    if (drafts.length >= 5) break
    if (cat.count > 0 && !(selectedCategories.value.length === 1 && selectedCategories.value[0] === cat.id)) {
      drafts.push({ categories: [cat.id] })
    }
  }
  for (const draft of drafts) {
    if (warmupStopped || isLoading.value || document.hidden) return
    await new Promise<void>((resolve) => {
      const fallback = setTimeout(resolve, 4000)
      try {
        router.prefetch(
          CATALOG_URL,
          {
            method: 'get',
            data: buildCatalogParams(draft),
            only: CATALOG_ONLY,
            headers: catalogHeaders(),
            onPrefetched: () => { clearTimeout(fallback); resolve() },
          },
          { cacheFor: '1m' },
        )
      } catch (e) {
        clearTimeout(fallback)
        resolve()
      }
    })
  }
}

const onSearchInput = () => {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    fetchCatalog(1)
  }, 400)
}

const clearSearch = () => {
  searchQuery.value = ''
  if (debounceTimer) clearTimeout(debounceTimer)
  fetchCatalog(1)
}

const toggleTopCategory = (categoryId: number | 'all') => {
  if (categoryId === 'all') {
    selectedCategories.value = []
  } else {
    selectedCategories.value = [categoryId]
  }
  fetchCatalog(1)
}

const onSidebarFilterChange = () => {
  fetchCatalog(1)
}

const removeCategoryChip = (catId: number) => {
  selectedCategories.value = selectedCategories.value.filter((id) => id !== catId)
  fetchCatalog(1)
}

const removeLevelChip = (lvl: string) => {
  selectedLevels.value = selectedLevels.value.filter((l) => l !== lvl)
  fetchCatalog(1)
}

const resetPriceFilter = () => {
  selectedPrice.value = 'all'
  fetchCatalog(1)
}

const clearAllFilters = () => {
  searchQuery.value = ''
  selectedCategories.value = []
  selectedLevels.value = []
  selectedPrice.value = 'all'
  if (debounceTimer) clearTimeout(debounceTimer)
  fetchCatalog(1)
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

  try {
    fetch('/student/preferences', {
      method: 'PATCH',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'Accept': 'application/json',
      },
      body: JSON.stringify({ courses_view: mode }),
    }).catch(() => {})
  } catch (e) {}
}

// Optimistic Wishlist toggle with rollback on failure
const toggleWishlist = async (course: CatalogCourse) => {
  if (wishlistPending.value[course.id]) return
  wishlistErrorMsg.value = null

  const previousState = course.isWishlisted
  const nextState = !previousState

  wishlistOverrides.value[course.id] = nextState
  wishlistPending.value[course.id] = true

  try {
    const res = await fetch(`/student/courses/${course.id}/wishlist`, {
      method: nextState ? 'POST' : 'DELETE',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'Accept': 'application/json',
      },
      body: nextState ? JSON.stringify({}) : undefined,
    })

    if (!res.ok) {
      throw new Error(`HTTP ${res.status}`)
    }
    const payload = await res.json().catch(() => null)
    if (payload && typeof payload.wishlisted === 'boolean') {
      wishlistOverrides.value[course.id] = payload.wishlisted
    }
  } catch (e) {
    wishlistOverrides.value[course.id] = previousState
    wishlistErrorMsg.value = t('browse_wishlist_error')
  } finally {
    wishlistPending.value[course.id] = false
  }
}

// Enroll action (Free -> POST enroll, Paid -> Checkout redirect)
const handleEnroll = async (course: CatalogCourse) => {
  if (course.isComingSoon || enrollingCourseId.value === course.id) return
  if (course.isOpen === false) {
    wishlistErrorMsg.value = currentLang.value === 'km'
      ? 'ការចុះឈ្មោះសម្រាប់វគ្គនេះត្រូវបានបិទ។'
      : 'Enrollment is closed for this course.'
    return
  }

  if (!course.isFree && course.price > 0) {
    router.visit(course.checkoutHref)
    return
  }

  wishlistErrorMsg.value = null
  successMessage.value = null
  enrollingCourseId.value = course.id

  try {
    const res = await fetch(`/api/student/courses/${course.id}/enroll`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: JSON.stringify({}),
    })
    const payload = await res.json().catch(() => null)
    if (!res.ok) throw new Error(payload?.message || 'Could not enroll right now.')
    if (payload?.status === 'pending_payment') {
      router.visit(payload.checkout_href || course.checkoutHref)
      return
    }

    enrolledOverrides.value[course.id] = 'enrolled'
    successMessage.value = currentLang.value === 'km'
      ? 'បានចុះឈ្មោះចូលរៀនដោយជោគជ័យ!'
      : 'Enrolled successfully!'
    setTimeout(() => { successMessage.value = null }, 4000)
    fetchCatalog(1)
  } catch (error: unknown) {
    wishlistErrorMsg.value = error instanceof Error
      ? error.message
      : (currentLang.value === 'km'
        ? 'មិនអាចចុះឈ្មោះចូលរៀនបានទេ សូមព្យាយាមម្តងទៀត។'
        : 'Could not enroll right now. Please try again.')
  } finally {
    enrollingCourseId.value = null
  }
}

// Mobile Filter Drawer (<dialog>.showModal() per modern-web-guidance)
const openFilterDrawer = () => {
  const dlg = filterDrawerRef.value
  if (!dlg) return
  isDrawerOpen.value = true
  if (typeof dlg.showModal === 'function') {
    if (!dlg.open) dlg.showModal()
  } else {
    dlg.setAttribute('open', 'true')
  }
}

const closeFilterDrawer = () => {
  const dlg = filterDrawerRef.value
  isDrawerOpen.value = false
  if (dlg && dlg.open && typeof dlg.close === 'function') {
    dlg.close()
  } else if (dlg) {
    dlg.removeAttribute('open')
  }
  filterTriggerRef.value?.focus()
}

const onDrawerBackdropClick = (e: MouseEvent) => {
  const sheet = filterDrawerSheetRef.value
  if (sheet && !sheet.contains(e.target as Node)) {
    closeFilterDrawer()
  }
}

const onDrawerCancel = (e: Event) => {
  e.preventDefault()
  closeFilterDrawer()
}

const formatPaginationLabel = (label: string): string => {
  if (label.includes('Previous') || label.includes('laquo')) return '‹'
  if (label.includes('Next') || label.includes('raquo')) return '›'
  return label
}

const handleGlobalKeyDown = (e: KeyboardEvent) => {
  const tag = (e.target as HTMLElement)?.tagName
  const isTyping = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || Boolean((e.target as HTMLElement)?.isContentEditable)

  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    searchInputRef.value?.focus()
  } else if (e.key === '/' && !isTyping) {
    e.preventDefault()
    searchInputRef.value?.focus()
  }
}

let removeFinishListener: (() => void) | null = null

onMounted(() => {
  window.addEventListener('keydown', handleGlobalKeyDown)
  removeFinishListener = router.on('finish', () => {
    navigatingKey.value = null
  })
  const idle = (window as any).requestIdleCallback as undefined | ((cb: () => void, o?: { timeout: number }) => number)
  setTimeout(() => {
    if (warmupStopped) return
    if (idle) idle(() => { warmupCategoryChips() }, { timeout: 2500 })
    else warmupCategoryChips()
  }, 900)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleGlobalKeyDown)
  if (removeFinishListener) removeFinishListener()
  if (debounceTimer) clearTimeout(debounceTimer)
  if (activeCancelToken?.cancel) activeCancelToken.cancel()
  warmupStopped = true
  cancelCatalogIntent()
  if (skeletonTimer) clearTimeout(skeletonTimer)
})
</script>

<template>
  <StudentLayout
    :title="t('browse_title')"
    :breadcrumbs="[
      { label: t('nav_dashboard'), href: '/student/dashboard' },
      { label: t('nav_my_courses'), href: '/student/my-courses/enrolled' },
      { label: t('browse_title') }
    ]"
  >
    <div class="space-y-6 pb-24 font-['Inter','Kantumruy_Pro',sans-serif]">
      <!-- 1. PAGE HEADER + IN-PAGE SEARCH -->
      <header class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="min-w-0">
          <h1 class="text-2xl sm:text-[28px] leading-tight font-bold text-slate-900 dark:text-white">
            {{ t('browse_title') }}
          </h1>
          <p class="mt-1.5 text-[13px] sm:text-sm text-slate-500 dark:text-slate-400">
            {{ t('browse_subtitle') }}
          </p>
        </div>

        <!-- Search (shortcut '/') -->
        <div class="relative w-full md:w-80 shrink-0">
          <label for="browse-catalog-search" class="sr-only">{{ t('browse_search_placeholder') }}</label>
          <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
          </svg>
          <input
            id="browse-catalog-search"
            ref="searchInputRef"
            v-model="searchQuery"
            @input="onSearchInput"
            type="search"
            maxlength="100"
            :placeholder="t('browse_search_placeholder')"
            class="nav-motion w-full h-10 pl-11 pr-11 rounded-full bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:border-slate-300 dark:hover:border-[#3b4a66] focus:border-[#6a3df0] dark:focus:border-[#8b6cf6] focus:ring-4 focus:ring-[#6a3df0]/10 text-[13px] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition-[border-color,box-shadow] duration-150 [&::-webkit-search-cancel-button]:hidden"
          />
          <button
            v-if="searchQuery"
            @click="clearSearch"
            type="button"
            class="absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-student-raised cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50"
            :aria-label="t('browse_clear_search')"
          >
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
          </button>
          <kbd
            v-else
            class="hidden sm:flex absolute right-3.5 top-1/2 -translate-y-1/2 items-center justify-center min-w-[20px] h-5 px-1 text-[11px] font-mono font-medium text-slate-400 dark:text-slate-400 bg-slate-50 dark:bg-student-inset border border-slate-200 dark:border-student-line rounded-full pointer-events-none"
            :title="t('browse_search_shortcut_title')"
            aria-hidden="true"
          >/</kbd>
        </div>
      </header>

      <!-- 2. CATEGORY CHIPS (real majors from the DB) -->
      <nav aria-label="Course Categories" class="flex items-center gap-2 overflow-x-auto no-scrollbar -mx-1 px-1 py-0.5">
        <button
          @click="toggleTopCategory('all')"
          v-on="catalogIntent(() => ({ categories: [] }))"
          type="button"
          :aria-pressed="selectedCategories.length === 0 ? 'true' : 'false'"
          :class="[chipBase, selectedCategories.length === 0 ? chipActive : chipIdle]"
        >
          <span>{{ t('browse_all_categories') }}</span>
          <span :class="[selectedCategories.length === 0 ? chipCountActive : chipCountIdle, 'text-[12px] tabular-nums']">{{ priceCounts.all }}</span>
        </button>

        <button
          v-for="cat in categoriesList"
          :key="cat.id"
          @click="toggleTopCategory(cat.id)"
          v-on="catalogIntent(() => ({ categories: [cat.id] }))"
          type="button"
          :aria-pressed="selectedCategories.includes(cat.id) ? 'true' : 'false'"
          :class="[chipBase, selectedCategories.includes(cat.id) ? chipActive : chipIdle]"
        >
          <span>{{ localizedCategoryName(cat) }}</span>
          <span :class="[selectedCategories.includes(cat.id) ? chipCountActive : chipCountIdle, 'text-[12px] tabular-nums']">{{ cat.count }}</span>
        </button>
      </nav>

      <!-- Wishlist optimistic rollback error alert -->
      <div
        v-if="wishlistErrorMsg"
        role="alert"
        class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-[13px] font-medium"
      >
        <span>{{ wishlistErrorMsg }}</span>
        <button
          @click="wishlistErrorMsg = null"
          type="button"
          class="w-7 h-7 flex items-center justify-center rounded-md hover:bg-rose-100 dark:hover:bg-rose-900 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
          :aria-label="t('browse_close_filters')"
        >
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
        </button>
      </div>

      <div
        v-if="successMessage"
        role="status"
        class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-200 text-[13px] font-medium"
      >
        <span>{{ successMessage }}</span>
        <button @click="successMessage = null" type="button" class="w-7 h-7 flex items-center justify-center rounded-md hover:bg-emerald-100 dark:hover:bg-emerald-900 cursor-pointer" aria-label="Close">
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
        </button>
      </div>

      <!-- 3. TWO COLUMNS: sticky filter panel (desktop) + catalog -->
      <div class="flex flex-col lg:flex-row gap-6 items-start">
        <!-- DESKTOP FILTER PANEL -->
        <aside
          aria-label="Course filters"
          :class="[surface, 'hidden lg:block w-[264px] shrink-0 sticky top-20 rounded-2xl overflow-hidden']"
        >
          <div class="flex items-center justify-between gap-2 h-14 px-5 border-b border-slate-100 dark:border-student-line">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white">
              <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M7 12h10M10 18h4" /></svg>
              {{ t('browse_filter_courses') }}
            </h2>
            <button
              v-if="hasActiveFilters"
              @click="clearAllFilters" v-on="catalogIntent(() => ({ q: '', categories: [], levels: [], price: 'all' }))"
              type="button"
              class="text-[12px] font-medium text-[#6a3df0] dark:text-[#b9a5ff] hover:underline underline-offset-2 cursor-pointer rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50"
            >
              {{ t('browse_clear_all') }}
            </button>
          </div>

          <div class="px-3 py-2 divide-y divide-slate-100 dark:divide-student-line">
            <!-- Categories -->
            <div class="py-3">
              <fieldset>
                <legend :class="filterLegend">{{ t('browse_categories') }}</legend>
                <div class="max-h-60 overflow-y-auto custom-scrollbar">
                  <label
                    v-for="cat in categoriesList"
                    :key="'desk-cat-' + cat.id"
                    v-on="catalogIntent(() => ({ categories: toggledIds(selectedCategories, cat.id) }))"
                    :class="[filterRow, cat.count === 0 && !selectedCategories.includes(cat.id) ? 'opacity-50' : '']"
                  >
                    <input type="checkbox" :value="cat.id" v-model="selectedCategories" @change="onSidebarFilterChange" :class="filterInput" />
                    <span class="truncate">{{ localizedCategoryName(cat) }}</span>
                    <span :class="filterCount">{{ cat.count }}</span>
                  </label>
                </div>
              </fieldset>
            </div>

            <!-- Level -->
            <div class="py-3">
              <fieldset>
                <legend :class="filterLegend">{{ t('browse_level') }}</legend>
                <label
                  v-for="lvl in levelsList"
                  :key="'desk-lvl-' + lvl.key"
                  v-on="catalogIntent(() => ({ levels: toggledIds(selectedLevels, lvl.key) }))"
                  :class="[filterRow, lvl.count === 0 && !selectedLevels.includes(lvl.key) ? 'opacity-50' : '']"
                >
                  <input type="checkbox" :value="lvl.key" v-model="selectedLevels" @change="onSidebarFilterChange" :class="filterInput" />
                  <span>{{ localizedLevelLabel(lvl.key) }}</span>
                  <span :class="filterCount">{{ lvl.count }}</span>
                </label>
              </fieldset>
            </div>

            <!-- Price -->
            <div class="py-3">
              <fieldset>
                <legend :class="filterLegend">{{ t('browse_price') }}</legend>
                <label :class="filterRow" v-on="catalogIntent(() => ({ price: 'all' }))">
                  <input type="radio" name="desktop_price_filter" value="all" v-model="selectedPrice" @change="onSidebarFilterChange" :class="filterInput" />
                  <span>{{ t('browse_price_all') }}</span>
                  <span :class="filterCount">{{ priceCounts.all }}</span>
                </label>
                <label :class="[filterRow, priceCounts.free === 0 && selectedPrice !== 'free' ? 'opacity-50' : '']" v-on="catalogIntent(() => ({ price: 'free' }))">
                  <input type="radio" name="desktop_price_filter" value="free" v-model="selectedPrice" @change="onSidebarFilterChange" :class="filterInput" />
                  <span>{{ t('browse_price_free') }}</span>
                  <span :class="filterCount">{{ priceCounts.free }}</span>
                </label>
                <label :class="[filterRow, priceCounts.paid === 0 && selectedPrice !== 'paid' ? 'opacity-50' : '']" v-on="catalogIntent(() => ({ price: 'paid' }))">
                  <input type="radio" name="desktop_price_filter" value="paid" v-model="selectedPrice" @change="onSidebarFilterChange" :class="filterInput" />
                  <span>{{ t('browse_price_paid') }}</span>
                  <span :class="filterCount">{{ priceCounts.paid }}</span>
                </label>
              </fieldset>
            </div>
          </div>
        </aside>

        <!-- RIGHT COLUMN: TOOLBAR, CHIPS & COURSES -->
        <main class="flex-1 min-w-0 w-full space-y-5">
          <!-- Toolbar -->
          <div class="flex flex-wrap items-center justify-between gap-3 min-h-10">
            <div class="flex items-center gap-3 min-w-0">
              <!-- Filter drawer trigger (<1024px) -->
              <button
                ref="filterTriggerRef"
                @click="openFilterDrawer"
                type="button"
                aria-controls="browse-filter-drawer"
                :aria-expanded="isDrawerOpen ? 'true' : 'false'"
                class="nav-motion lg:hidden inline-flex items-center gap-2 h-9 px-4 rounded-full bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:border-slate-300 dark:hover:border-[#3b4a66] text-[13px] font-medium text-slate-700 dark:text-slate-200 transition-colors duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50"
              >
                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M7 12h10M10 18h4" /></svg>
                <span>{{ t('browse_filters_btn') }}</span>
                <span v-if="activeFilterCount > 0" class="min-w-[18px] h-[18px] px-1 rounded-full bg-[#132247] dark:bg-white text-white dark:text-[#132247] text-[11px] font-semibold tabular-nums inline-flex items-center justify-center">{{ activeFilterCount }}</span>
              </button>

              <!-- Result count from the real paginator -->
              <p class="text-[13px] text-slate-500 dark:text-slate-400 tabular-nums truncate">
                <template v-if="courses.total > 0">
                  {{ t('browse_showing') }}
                  <span class="font-semibold text-slate-900 dark:text-white">{{ courses.from ?? 1 }}–{{ courses.to ?? catalogItems.length }}</span>
                  {{ t('browse_of') }}
                  <span class="font-semibold text-slate-900 dark:text-white">{{ courses.total }}</span>
                  {{ t('browse_courses_unit') }}
                </template>
                <span v-else class="font-semibold text-slate-900 dark:text-white">{{ t('browse_no_results') }}</span>
              </p>
            </div>

            <div class="flex items-center gap-2">
              <!-- Sort -->
              <label for="browse-sort-select" class="text-[13px] text-slate-500 dark:text-slate-400 hidden sm:inline">
                {{ t('browse_sort_by') }}
              </label>
              <div class="relative">
                <select
                  id="browse-sort-select"
                  v-model="selectedSort"
                  @change="fetchCatalog(1)"
                  class="nav-motion appearance-none h-9 pl-4 pr-9 rounded-full bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line hover:border-slate-300 dark:hover:border-[#3b4a66] text-[13px] font-medium text-slate-800 dark:text-slate-200 transition-colors duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50"
                >
                  <option value="popular">{{ t('browse_sort_popular') }}</option>
                  <option value="newest">{{ t('browse_sort_newest') }}</option>
                  <option value="title">{{ t('browse_sort_title') }}</option>
                  <option value="duration">{{ t('browse_sort_duration') }}</option>
                </select>
                <svg class="absolute right-3.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
              </div>

              <!-- Grid / list switch -->
              <div class="inline-flex items-center gap-0.5 p-0.5 rounded-full bg-slate-100 dark:bg-student-inset border border-slate-200 dark:border-student-line shrink-0">
                <button
                  @click="setViewMode('grid')"
                  @mouseup="($event.currentTarget as HTMLElement)?.blur()"
                  type="button"
                  :aria-pressed="viewMode === 'grid' ? 'true' : 'false'"
                  :aria-label="t('browse_grid_view')"
                  :title="t('browse_grid_view')"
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
                  :aria-label="t('browse_list_view')"
                  :title="t('browse_list_view')"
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

          <!-- Active filter chips -->
          <div v-if="hasActiveFilters" class="flex flex-wrap items-center gap-2">
            <button v-if="searchQuery.trim()" @click="clearSearch" v-on="catalogIntent(() => ({ q: '' }))" type="button" :class="filterChip">
              <span>“{{ searchQuery.trim() }}”</span>
              <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
            </button>
            <button v-for="catId in selectedCategories" :key="'chip-cat-' + catId" @click="removeCategoryChip(catId)" v-on="catalogIntent(() => ({ categories: selectedCategories.filter((id) => id !== catId) }))" type="button" :class="filterChip">
              <span>{{ localizedCategoryName(categoriesList.find(c => c.id === catId) || { name: '#' + catId }) }}</span>
              <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
            </button>
            <button v-for="lvl in selectedLevels" :key="'chip-lvl-' + lvl" @click="removeLevelChip(lvl)" v-on="catalogIntent(() => ({ levels: selectedLevels.filter((l) => l !== lvl) }))" type="button" :class="filterChip">
              <span>{{ localizedLevelLabel(lvl) }}</span>
              <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
            </button>
            <button v-if="selectedPrice !== 'all'" @click="resetPriceFilter" v-on="catalogIntent(() => ({ price: 'all' }))" type="button" :class="filterChip">
              <span>{{ selectedPrice === 'free' ? t('browse_price_free') : t('browse_price_paid') }}</span>
              <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
            </button>
            <button
              @click="clearAllFilters" v-on="catalogIntent(() => ({ q: '', categories: [], levels: [], price: 'all' }))"
              type="button"
              class="h-8 px-2 text-[12px] font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50"
            >
              {{ t('browse_clear_all') }}
            </button>
          </div>

          <!-- ERROR STATE WITH RETRY -->
          <div
            v-if="fetchError"
            role="alert"
            :class="[surface, 'rounded-2xl px-6 py-12 text-center']"
          >
            <div class="w-11 h-11 rounded-full bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-300 flex items-center justify-center mx-auto">
              <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 9v4M12 17h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
              </svg>
            </div>
            <h3 class="mt-4 text-[15px] font-semibold text-slate-900 dark:text-white">{{ t('browse_error_title') }}</h3>
            <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400">{{ t('browse_error_desc') }}</p>
            <button
              @click="fetchCatalog(courses?.current_page || 1)"
              type="button"
              :class="[ctaBase, ctaTone.primary, 'mt-5']"
            >
              {{ t('browse_retry_btn') }}
            </button>
          </div>

          <!-- LOADING SKELETON (same shape as the cards) -->
          <div
            v-if="showSkeleton"
            aria-busy="true"
            class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5"
          >
            <div
              v-for="n in 6"
              :key="'skel-' + n"
              :class="[surface, 'rounded-2xl overflow-hidden']"
            >
              <div class="m-2 mb-0 aspect-video rounded-xl bg-slate-100 dark:bg-student-raised animate-pulse"></div>
              <div class="p-5 animate-pulse">
                <div class="h-3 w-20 rounded bg-slate-200 dark:bg-student-raised"></div>
                <div class="mt-3 h-4 w-4/5 rounded bg-slate-200 dark:bg-student-raised"></div>
                <div class="mt-3 h-3 w-full rounded bg-slate-100 dark:bg-student-raised"></div>
                <div class="mt-2 h-3 w-2/3 rounded bg-slate-100 dark:bg-student-raised"></div>
                <div class="mt-5 pt-4 border-t border-slate-100 dark:border-student-line flex items-center justify-between">
                  <div class="h-4 w-16 rounded bg-slate-200 dark:bg-student-raised"></div>
                  <div class="h-9 w-28 rounded-full bg-slate-200 dark:bg-student-raised"></div>
                </div>
              </div>
            </div>
          </div>

          <!-- COURSES: GRID OR LIST -->
          <template v-else-if="catalogItems.length > 0">
            <!-- GRID VIEW (3 / 2 / 1 columns). The whole card opens the course details;
                 the heart and the one action button sit above that link. -->
            <div v-if="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
              <article
                v-for="(course, idx) in catalogItems"
                :key="course.id"
                :style="{ animationDelay: `${Math.min(idx, 8) * 40}ms` }"
                :class="[surface, 'browse-card-enter nav-motion group relative flex flex-col rounded-2xl overflow-hidden transition-[box-shadow,border-color,transform] duration-200 ease-out hover:-translate-y-0.5 motion-reduce:hover:translate-y-0 hover:border-slate-300 dark:hover:border-[#3b4a66] hover:shadow-[0_14px_30px_-16px_rgba(15,23,42,0.30)] dark:hover:shadow-[0_18px_36px_-20px_rgba(0,0,0,0.75)]']"
              >
                <!-- Picture -->
                <div class="relative m-2 mb-0 aspect-video rounded-xl bg-slate-100 dark:bg-student-inset overflow-hidden">
                  <template v-if="course.thumbnail && !thumbErrors[course.id]">
                    <div v-if="!thumbLoaded[course.id]" class="absolute inset-0 bg-slate-200/70 dark:bg-student-raised animate-pulse"></div>
                    <img
                      :src="course.thumbnail"
                      :alt="localizedCourseTitle(course)"
                      loading="lazy"
                      @load="thumbLoaded[course.id] = true"
                      @error="thumbErrors[course.id] = true"
                      :class="[
                        'nav-motion w-full h-full object-cover transition-[transform,opacity] duration-500 ease-out group-hover:scale-[1.035] motion-reduce:group-hover:scale-100',
                        thumbLoaded[course.id] ? 'opacity-100' : 'opacity-0'
                      ]"
                    />
                  </template>
                  <div v-else class="w-full h-full flex flex-col items-center justify-center gap-2 text-slate-400 dark:text-slate-400 select-none">
                    <svg class="w-9 h-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z" />
                    </svg>
                    <span v-if="course.code" class="text-[11px] font-semibold tracking-wider uppercase">{{ course.code }}</span>
                  </div>

                  <!-- Status -->
                  <span
                    v-if="statusBadge(course)"
                    class="absolute top-3 left-3 z-10 inline-flex items-center gap-1.5 h-6 pl-2 pr-2.5 rounded-full bg-white/95 dark:bg-student-inset/90 text-[11px] font-semibold text-slate-800 dark:text-slate-100 shadow-[0_1px_3px_rgba(15,23,42,0.20)] pointer-events-none"
                  >
                    <span :class="['w-1.5 h-1.5 rounded-full', statusBadge(course)!.dot]" aria-hidden="true"></span>
                    {{ statusBadge(course)!.label }}
                  </span>

                  <!-- Wishlist -->
                  <button
                    @click.stop="toggleWishlist(course)"
                    type="button"
                    :disabled="wishlistPending[course.id]"
                    :aria-pressed="course.isWishlisted ? 'true' : 'false'"
                    :aria-label="course.isWishlisted ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
                    :title="course.isWishlisted ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
                    class="nav-motion absolute top-2.5 right-2.5 z-20 w-8 h-8 rounded-full bg-white/95 dark:bg-student-inset/90 hover:bg-white dark:hover:bg-[#0f172a] shadow-[0_1px_3px_rgba(15,23,42,0.20)] flex items-center justify-center transition-[background-color,transform] duration-150 active:scale-90 motion-reduce:active:scale-100 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]"
                  >
                    <svg
                      :class="['nav-motion w-4 h-4 transition-colors duration-150', course.isWishlisted ? 'text-rose-500 fill-rose-500' : 'text-slate-600 dark:text-slate-300']"
                      viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                    >
                      <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
                    </svg>
                  </button>
                </div>

                <!-- Body -->
                <div class="flex flex-col flex-1 p-4 sm:p-5">
                  <p v-if="localizedCourseCategory(course)" class="text-[12px] font-semibold text-[#6a3df0] dark:text-[#b9a5ff] truncate">
                    {{ localizedCourseCategory(course) }}
                  </p>

                  <h3 class="mt-1.5 text-[15px] leading-snug font-semibold text-slate-900 dark:text-white line-clamp-2">
                    <Link
                      :href="course.overviewHref"
                      prefetch
                      cache-for="30s"
                      class="nav-motion transition-colors duration-150 group-hover:text-[#6a3df0] dark:group-hover:text-[#b9a5ff] focus:outline-none focus-visible:outline-none! after:absolute after:inset-0 after:z-[1] after:rounded-2xl focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-[#6a3df0]"
                    >
                      {{ localizedCourseTitle(course) }}
                    </Link>
                  </h3>

                  <p v-if="localizedCourseDescription(course)" class="mt-1.5 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400 line-clamp-2">
                    {{ localizedCourseDescription(course) }}
                  </p>

                  <!-- Teacher + rating (rating only from 3 reviews) -->
                  <div class="mt-4 flex items-center justify-between gap-3 text-[13px]">
                    <div v-if="localizedInstructorName(course.instructor)" class="flex items-center gap-2 min-w-0">
                      <img
                        v-if="course.instructor.avatar && !avatarErrors[course.id]"
                        :src="course.instructor.avatar"
                        :alt="localizedInstructorName(course.instructor)"
                        @error="avatarErrors[course.id] = true"
                        class="w-6 h-6 rounded-full object-cover ring-1 ring-slate-200 dark:ring-[#3b4a66] shrink-0"
                      />
                      <span
                        v-else
                        class="w-6 h-6 rounded-full bg-slate-100 dark:bg-student-raised text-slate-600 dark:text-slate-300 text-[10px] font-semibold flex items-center justify-center shrink-0"
                        aria-hidden="true"
                      >
                        {{ getInitials(localizedInstructorName(course.instructor)) }}
                      </span>
                      <span class="text-slate-700 dark:text-slate-300 truncate">{{ localizedInstructorName(course.instructor) }}</span>
                    </div>

                    <span v-if="course.reviewsCount >= 3 && course.rating !== null" class="inline-flex items-center gap-1 shrink-0 tabular-nums">
                      <svg class="w-3.5 h-3.5 text-amber-400 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                      </svg>
                      <span class="font-semibold text-slate-900 dark:text-white">{{ course.rating.toFixed(1) }}</span>
                      <span class="text-[12px] text-slate-400">({{ course.reviewsCount }})</span>
                    </span>
                  </div>

                  <!-- Level · lessons · length -->
                  <ul class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[12px] text-slate-500 dark:text-slate-400 tabular-nums">
                    <li v-if="course.level" class="inline-flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 20v-4M12 20v-9M18 20V5" /></svg>
                      {{ localizedLevelLabel(course.level) }}
                    </li>
                    <li class="inline-flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z" /></svg>
                      {{ formatLessonsCount(course.lessonsCount) }}
                    </li>
                    <li v-if="course.duration" class="inline-flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
                      {{ localizedDuration(course.duration) }}
                    </li>
                  </ul>

                  <!-- Progress (courses the student is taking) -->
                  <div v-if="showsProgress(course)" class="mt-4">
                    <div class="flex items-center justify-between gap-2 text-[12px]">
                      <span class="text-slate-500 dark:text-slate-400 tabular-nums">{{ progressLabel(course) }}</span>
                      <span class="font-semibold text-slate-700 dark:text-slate-200 tabular-nums">{{ courseProgress(course).pct }}%</span>
                    </div>
                    <div
                      class="mt-1.5 h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden"
                      role="progressbar"
                      :aria-valuenow="courseProgress(course).pct"
                      aria-valuemin="0"
                      aria-valuemax="100"
                      :aria-label="progressLabel(course)"
                    >
                      <div
                        :class="['h-full rounded-full', course.cardState === 'completed' ? 'bg-emerald-500' : 'bg-[#6a3df0] dark:bg-[#8b6cf6]']"
                        :style="{ width: courseProgress(course).pct + '%' }"
                      ></div>
                    </div>
                  </div>

                  <!-- Price + the one action -->
                  <div class="mt-auto pt-4">
                    <div class="flex items-center justify-between gap-3 pt-4 border-t border-slate-100 dark:border-student-line">
                      <span
                        :class="[course.isFree ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white', 'text-[14px] font-semibold tabular-nums whitespace-nowrap']"
                      >
                        {{ course.isFree ? t('browse_price_free') : course.priceDisplay }}
                      </span>

                      <Link
                        v-if="cardCta(course).href"
                        :href="cardCta(course).href!"
                        prefetch
                        cache-for="30s"
                        @click="navigatingKey = `${course.id}:${cardCta(course).key}`"
                        :class="[ctaBase, ctaTone[cardCta(course).tone], 'relative z-[2]']"
                      >
                        <svg v-if="navigatingKey === `${course.id}:${cardCta(course).key}`" class="w-3.5 h-3.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                        </svg>
                        <span>{{ cardCta(course).label }}</span>
                      </Link>
                      <button
                        v-else
                        type="button"
                        :disabled="cardCta(course).tone === 'disabled' || enrollingCourseId === course.id"
                        @click="handleEnroll(course)"
                        :class="[ctaBase, ctaTone[cardCta(course).tone], 'relative z-[2]']"
                      >
                        <svg v-if="enrollingCourseId === course.id" class="w-3.5 h-3.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                        </svg>
                        <span>{{ cardCta(course).label }}</span>
                      </button>
                    </div>
                  </div>
                </div>
              </article>
            </div>

            <!-- LIST VIEW -->
            <div v-else class="space-y-3">
              <article
                v-for="course in catalogItems"
                :key="'list-' + course.id"
                :class="[surface, 'nav-motion group relative flex flex-col sm:flex-row gap-4 sm:gap-5 p-3 sm:p-4 rounded-2xl transition-[box-shadow,border-color] duration-200 hover:border-slate-300 dark:hover:border-[#3b4a66] hover:shadow-[0_12px_28px_-18px_rgba(15,23,42,0.30)] dark:hover:shadow-[0_16px_32px_-20px_rgba(0,0,0,0.75)]']"
              >
                <!-- Picture -->
                <div class="relative w-full sm:w-52 aspect-video rounded-xl overflow-hidden bg-slate-100 dark:bg-student-inset shrink-0">
                  <template v-if="course.thumbnail && !thumbErrors[course.id]">
                    <div v-if="!thumbLoaded[course.id]" class="absolute inset-0 bg-slate-200/70 dark:bg-student-raised animate-pulse"></div>
                    <img
                      :src="course.thumbnail"
                      :alt="localizedCourseTitle(course)"
                      loading="lazy"
                      @load="thumbLoaded[course.id] = true"
                      @error="thumbErrors[course.id] = true"
                      :class="['nav-motion w-full h-full object-cover transition-opacity duration-300', thumbLoaded[course.id] ? 'opacity-100' : 'opacity-0']"
                    />
                  </template>
                  <div v-else class="w-full h-full flex items-center justify-center text-slate-400 dark:text-slate-400">
                    <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z" />
                    </svg>
                  </div>
                  <span
                    v-if="statusBadge(course)"
                    class="absolute top-2 left-2 z-10 inline-flex items-center gap-1.5 h-6 pl-2 pr-2.5 rounded-full bg-white/95 dark:bg-student-inset/90 text-[11px] font-semibold text-slate-800 dark:text-slate-100 shadow-[0_1px_3px_rgba(15,23,42,0.20)] pointer-events-none"
                  >
                    <span :class="['w-1.5 h-1.5 rounded-full', statusBadge(course)!.dot]" aria-hidden="true"></span>
                    {{ statusBadge(course)!.label }}
                  </span>
                </div>

                <!-- Text -->
                <div class="flex-1 min-w-0 flex flex-col py-0.5">
                  <p v-if="localizedCourseCategory(course)" class="text-[12px] font-semibold text-[#6a3df0] dark:text-[#b9a5ff] truncate">
                    {{ localizedCourseCategory(course) }}
                  </p>
                  <h3 class="mt-1 text-[15px] sm:text-base leading-snug font-semibold text-slate-900 dark:text-white line-clamp-2">
                    <Link
                      :href="course.overviewHref"
                      prefetch
                      cache-for="30s"
                      class="nav-motion transition-colors duration-150 group-hover:text-[#6a3df0] dark:group-hover:text-[#b9a5ff] focus:outline-none focus-visible:outline-none! after:absolute after:inset-0 after:z-[1] after:rounded-2xl focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-[#6a3df0]"
                    >
                      {{ localizedCourseTitle(course) }}
                    </Link>
                  </h3>
                  <p v-if="localizedCourseDescription(course)" class="mt-1 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400 line-clamp-2">
                    {{ localizedCourseDescription(course) }}
                  </p>

                  <ul class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[12px] text-slate-500 dark:text-slate-400 tabular-nums">
                    <li v-if="localizedInstructorName(course.instructor)" class="inline-flex items-center gap-1.5 text-slate-700 dark:text-slate-300">
                      <img
                        v-if="course.instructor.avatar && !avatarErrors[course.id]"
                        :src="course.instructor.avatar"
                        :alt="localizedInstructorName(course.instructor)"
                        @error="avatarErrors[course.id] = true"
                        class="w-5 h-5 rounded-full object-cover ring-1 ring-slate-200 dark:ring-[#3b4a66] shrink-0"
                      />
                      <span v-else class="w-5 h-5 rounded-full bg-slate-100 dark:bg-student-raised text-slate-600 dark:text-slate-300 text-[9px] font-semibold flex items-center justify-center shrink-0" aria-hidden="true">
                        {{ getInitials(localizedInstructorName(course.instructor)) }}
                      </span>
                      {{ localizedInstructorName(course.instructor) }}
                    </li>
                    <li v-if="course.level" class="inline-flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 20v-4M12 20v-9M18 20V5" /></svg>
                      {{ localizedLevelLabel(course.level) }}
                    </li>
                    <li class="inline-flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z" /></svg>
                      {{ formatLessonsCount(course.lessonsCount) }}
                    </li>
                    <li v-if="course.duration" class="inline-flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
                      {{ localizedDuration(course.duration) }}
                    </li>
                    <li v-if="course.reviewsCount >= 3 && course.rating !== null" class="inline-flex items-center gap-1">
                      <svg class="w-3.5 h-3.5 text-amber-400 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                      </svg>
                      <span class="font-semibold text-slate-900 dark:text-white">{{ course.rating.toFixed(1) }}</span>
                      <span class="text-slate-400">({{ course.reviewsCount }})</span>
                    </li>
                  </ul>

                  <div v-if="showsProgress(course)" class="mt-3 flex items-center gap-3 max-w-sm">
                    <div
                      class="flex-1 h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden"
                      role="progressbar"
                      :aria-valuenow="courseProgress(course).pct"
                      aria-valuemin="0"
                      aria-valuemax="100"
                      :aria-label="progressLabel(course)"
                    >
                      <div
                        :class="['h-full rounded-full', course.cardState === 'completed' ? 'bg-emerald-500' : 'bg-[#6a3df0] dark:bg-[#8b6cf6]']"
                        :style="{ width: courseProgress(course).pct + '%' }"
                      ></div>
                    </div>
                    <span class="text-[12px] font-semibold text-slate-700 dark:text-slate-200 tabular-nums">{{ courseProgress(course).pct }}%</span>
                  </div>
                </div>

                <!-- Price, heart, action -->
                <div class="flex sm:flex-col items-center sm:items-end justify-between gap-3 sm:w-44 shrink-0 pt-3 sm:pt-0.5 border-t sm:border-t-0 border-slate-100 dark:border-student-line">
                  <div class="flex items-center gap-2">
                    <span
                      :class="[course.isFree ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white', 'text-[14px] font-semibold tabular-nums whitespace-nowrap']"
                    >
                      {{ course.isFree ? t('browse_price_free') : course.priceDisplay }}
                    </span>
                    <button
                      @click.stop="toggleWishlist(course)"
                      type="button"
                      :disabled="wishlistPending[course.id]"
                      :aria-pressed="course.isWishlisted ? 'true' : 'false'"
                      :aria-label="course.isWishlisted ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
                      :title="course.isWishlisted ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
                      class="nav-motion relative z-[2] w-8 h-8 rounded-full border border-slate-200 dark:border-student-line hover:bg-slate-50 dark:hover:bg-student-raised flex items-center justify-center transition-colors duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]"
                    >
                      <svg
                        :class="['w-4 h-4', course.isWishlisted ? 'text-rose-500 fill-rose-500' : 'text-slate-500 dark:text-slate-300']"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                      >
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
                      </svg>
                    </button>
                  </div>

                  <Link
                    v-if="cardCta(course).href"
                    :href="cardCta(course).href!"
                    prefetch
                    cache-for="30s"
                    @click="navigatingKey = `${course.id}:${cardCta(course).key}`"
                    :class="[ctaBase, ctaTone[cardCta(course).tone], 'relative z-[2] sm:w-full']"
                  >
                    <svg v-if="navigatingKey === `${course.id}:${cardCta(course).key}`" class="w-3.5 h-3.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                    <span>{{ cardCta(course).label }}</span>
                  </Link>
                  <button
                    v-else
                    type="button"
                    :disabled="cardCta(course).tone === 'disabled' || enrollingCourseId === course.id"
                    @click="handleEnroll(course)"
                    :class="[ctaBase, ctaTone[cardCta(course).tone], 'relative z-[2] sm:w-full']"
                  >
                    <svg v-if="enrollingCourseId === course.id" class="w-3.5 h-3.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                    <span>{{ cardCta(course).label }}</span>
                  </button>
                </div>
              </article>
            </div>

            <!-- PAGINATION -->
            <nav
              v-if="courses.last_page > 1"
              aria-label="Pagination"
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-5 border-t border-slate-200/80 dark:border-student-line text-[13px] text-slate-500 dark:text-slate-400 tabular-nums"
            >
              <p>
                {{ t('browse_showing') }}
                <span class="font-semibold text-slate-900 dark:text-white">{{ courses.from }}–{{ courses.to }}</span>
                {{ t('browse_of') }}
                <span class="font-semibold text-slate-900 dark:text-white">{{ courses.total }}</span>
                {{ t('browse_courses_unit') }}
              </p>

              <div class="flex flex-wrap items-center gap-1.5">
                <template v-for="(link, idx) in courses.links" :key="'pg-' + idx">
                  <button
                    v-if="link.url"
                    @click="fetchCatalog(null, link.url)"
                    v-on="catalogUrlIntent(link.url)"
                    type="button"
                    :aria-current="link.active ? 'page' : undefined"
                    :aria-label="link.label.includes('Previous') ? t('browse_pagination_prev') : (link.label.includes('Next') ? t('browse_pagination_next') : link.label)"
                    :class="[
                      link.active ? chipActive : chipIdle,
                      'nav-motion min-w-9 h-9 px-3 rounded-full border text-[13px] font-medium transition-colors duration-150 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50'
                    ]"
                  >
                    {{ formatPaginationLabel(link.label) }}
                  </button>
                  <span
                    v-else
                    class="min-w-9 h-9 px-3 inline-flex items-center justify-center rounded-full border border-slate-200/70 dark:border-student-line text-slate-300 dark:text-slate-600 cursor-not-allowed"
                  >
                    {{ formatPaginationLabel(link.label) }}
                  </span>
                </template>
              </div>
            </nav>
          </template>

          <!-- EMPTY: NO RESULTS FOR THESE FILTERS -->
          <div
            v-else-if="totalPublished > 0"
            class="rounded-2xl border border-dashed border-slate-300/80 dark:border-student-line bg-white/60 dark:bg-student-panel/60 px-6 py-14 text-center"
          >
            <div class="w-11 h-11 rounded-full bg-slate-100 dark:bg-student-raised text-slate-500 dark:text-slate-400 flex items-center justify-center mx-auto">
              <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
            </div>
            <h3 class="mt-4 text-[15px] font-semibold text-slate-900 dark:text-white">{{ t('browse_empty_filtered_title') }}</h3>
            <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
              {{ t('browse_empty_filtered_desc') }}
            </p>
            <button @click="clearAllFilters" v-on="catalogIntent(() => ({ q: '', categories: [], levels: [], price: 'all' }))" type="button" :class="[ctaBase, ctaTone.secondary, 'mt-5']">
              {{ t('browse_clear_filters_btn') }}
            </button>
          </div>

          <!-- EMPTY: NO PUBLISHED COURSES AT ALL -->
          <div
            v-else
            class="rounded-2xl border border-dashed border-slate-300/80 dark:border-student-line bg-white/60 dark:bg-student-panel/60 px-6 py-14 text-center"
          >
            <div class="w-11 h-11 rounded-full bg-slate-100 dark:bg-student-raised text-slate-500 dark:text-slate-400 flex items-center justify-center mx-auto">
              <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z" /></svg>
            </div>
            <h3 class="mt-4 text-[15px] font-semibold text-slate-900 dark:text-white">{{ t('browse_empty_catalog_title') }}</h3>
            <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
              {{ t('browse_empty_catalog_desc') }}
            </p>
          </div>
        </main>
      </div>
    </div>

    <!-- MOBILE/TABLET FILTER DRAWER (<1024px) using native modal <dialog> -->
    <dialog
      ref="filterDrawerRef"
      id="browse-filter-drawer"
      :aria-label="t('browse_filter_courses')"
      @click="onDrawerBackdropClick"
      @cancel="onDrawerCancel"
      class="browse-drawer"
    >
      <div
        ref="filterDrawerSheetRef"
        class="w-[min(22rem,85vw)] h-[100svh] bg-white dark:bg-student-panel text-slate-900 dark:text-white border-r border-slate-200 dark:border-student-line shadow-2xl flex flex-col overflow-y-auto"
      >
        <div class="flex items-center justify-between gap-2 h-14 px-5 border-b border-slate-100 dark:border-student-line shrink-0">
          <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white">
            <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M7 12h10M10 18h4" /></svg>
            {{ t('browse_filter_courses') }}
          </h2>
          <button
            @click="closeFilterDrawer"
            type="button"
            autofocus
            :aria-label="t('browse_close_filters')"
            class="w-9 h-9 rounded-full text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-student-raised flex items-center justify-center cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6a3df0]/50"
          >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
          </button>
        </div>

        <div class="flex-1 px-3 py-2 divide-y divide-slate-100 dark:divide-student-line">
          <!-- Categories -->
          <div class="py-3">
            <fieldset>
              <legend :class="filterLegend">{{ t('browse_categories') }}</legend>
              <label
                v-for="cat in categoriesList"
                :key="'mob-cat-' + cat.id"
                v-on="catalogIntent(() => ({ categories: toggledIds(selectedCategories, cat.id) }))"
                :class="[filterRow, 'h-10', cat.count === 0 && !selectedCategories.includes(cat.id) ? 'opacity-50' : '']"
              >
                <input type="checkbox" :value="cat.id" v-model="selectedCategories" @change="onSidebarFilterChange" :class="filterInput" />
                <span class="truncate">{{ localizedCategoryName(cat) }}</span>
                <span :class="filterCount">{{ cat.count }}</span>
              </label>
            </fieldset>
          </div>

          <!-- Level -->
          <div class="py-3">
            <fieldset>
              <legend :class="filterLegend">{{ t('browse_level') }}</legend>
              <label
                v-for="lvl in levelsList"
                :key="'mob-lvl-' + lvl.key"
                v-on="catalogIntent(() => ({ levels: toggledIds(selectedLevels, lvl.key) }))"
                :class="[filterRow, 'h-10', lvl.count === 0 && !selectedLevels.includes(lvl.key) ? 'opacity-50' : '']"
              >
                <input type="checkbox" :value="lvl.key" v-model="selectedLevels" @change="onSidebarFilterChange" :class="filterInput" />
                <span>{{ localizedLevelLabel(lvl.key) }}</span>
                <span :class="filterCount">{{ lvl.count }}</span>
              </label>
            </fieldset>
          </div>

          <!-- Price -->
          <div class="py-3">
            <fieldset>
              <legend :class="filterLegend">{{ t('browse_price') }}</legend>
              <label :class="[filterRow, 'h-10']" v-on="catalogIntent(() => ({ price: 'all' }))">
                <input type="radio" name="mobile_price_filter" value="all" v-model="selectedPrice" @change="onSidebarFilterChange" :class="filterInput" />
                <span>{{ t('browse_price_all') }}</span>
                <span :class="filterCount">{{ priceCounts.all }}</span>
              </label>
              <label :class="[filterRow, 'h-10', priceCounts.free === 0 && selectedPrice !== 'free' ? 'opacity-50' : '']" v-on="catalogIntent(() => ({ price: 'free' }))">
                <input type="radio" name="mobile_price_filter" value="free" v-model="selectedPrice" @change="onSidebarFilterChange" :class="filterInput" />
                <span>{{ t('browse_price_free') }}</span>
                <span :class="filterCount">{{ priceCounts.free }}</span>
              </label>
              <label :class="[filterRow, 'h-10', priceCounts.paid === 0 && selectedPrice !== 'paid' ? 'opacity-50' : '']" v-on="catalogIntent(() => ({ price: 'paid' }))">
                <input type="radio" name="mobile_price_filter" value="paid" v-model="selectedPrice" @change="onSidebarFilterChange" :class="filterInput" />
                <span>{{ t('browse_price_paid') }}</span>
                <span :class="filterCount">{{ priceCounts.paid }}</span>
              </label>
            </fieldset>
          </div>
        </div>

        <div class="p-4 border-t border-slate-100 dark:border-student-line flex items-center gap-2.5 bg-white dark:bg-student-panel sticky bottom-0">
          <button @click="clearAllFilters" v-on="catalogIntent(() => ({ q: '', categories: [], levels: [], price: 'all' }))" type="button" :class="[ctaBase, ctaTone.secondary, 'flex-1']">
            {{ t('browse_clear_all') }}
          </button>
          <button @click="closeFilterDrawer" type="button" :class="[ctaBase, ctaTone.primary, 'flex-1']">
            {{ t('browse_apply_filters') }}
          </button>
        </div>
      </div>
    </dialog>
  </StudentLayout>
</template>

<style scoped>
.browse-drawer {
  inset: 0;
  width: auto;
  height: auto;
  max-width: none;
  max-height: none;
  margin: 0;
  padding: 0;
  border: 0;
  background: transparent;
}

.browse-drawer::backdrop {
  background: rgba(15, 23, 42, 0.55);
}

/* Cards rise in gently once, in order. With reduced motion they only fade. */
.browse-card-enter {
  animation: browseCardEnter 380ms cubic-bezier(0.16, 1, 0.3, 1) both;
}

@keyframes browseCardEnter {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .browse-card-enter {
    animation-name: browseCardFade;
    animation-duration: 240ms;
  }
}

@keyframes browseCardFade {
  from { opacity: 0; }
  to { opacity: 1; }
}
</style>
