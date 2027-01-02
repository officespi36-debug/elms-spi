<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import { ArrowDownWideNarrow, Bookmark, ChevronDown, LayoutGrid, List, LoaderCircle, Search, SlidersHorizontal, X } from 'lucide-vue-next'
import OtherProgramDialog from '@/Components/Student/OtherProgramDialog.vue'
import CourseCard from '@/Components/Student/CourseCard.vue'
import { learningSide } from '@/Components/Student/learningFull'
import { coursePicture } from '@/Components/Student/courseIcons'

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
  ownMajors?: number[]
  others?: boolean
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
const km = computed(() => currentLang.value === 'km')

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
const navigatingKey = ref<number | null>(null)
const enrollingCourseId = ref<number | null>(null)
const enrolledOverrides = ref<Record<number, CatalogCourse['cardState']>>({})
const wishlistPending = ref<Record<number, boolean>>({})
const wishlistOverrides = ref<Record<number, boolean>>({})
const wishlistErrorMsg = ref<string | null>(null)
const successMessage = ref<string | null>(null)

watch(() => props.courses?.data, () => {
  wishlistOverrides.value = {}
  enrolledOverrides.value = {}
})

// Colours come from the --d-* tokens of .dashboard-shell (app.css).
const GRID = 'grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4'
const VIEW_MODES = [
  { key: 'grid', label: 'browse_grid_view', icon: LayoutGrid },
  { key: 'list', label: 'browse_list_view', icon: List },
] as const
const PRICES = ['all', 'free', 'paid'] as const
const CLEARED = { q: '', categories: [], levels: [], price: 'all' }

const chipBase = 'nav-motion inline-flex h-11 shrink-0 items-center gap-2.5 whitespace-nowrap rounded-full border px-4 text-sm transition-colors'
const chipActive = 'cursor-pointer border-(color:--d-accent) bg-(--d-raised) text-(color:--d-ink)'
const chipIdle = 'cursor-pointer border-(color:--d-line) bg-(--d-panel) text-(color:--d-ink) hover:border-(color:--d-line-strong)'
const filterChip = 'nav-motion inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg border border-(color:--d-line-strong) px-3 text-[13px] text-(color:--d-ink) transition-colors hover:border-(color:--d-ink)'
const filterRow = 'flex min-h-11 cursor-pointer select-none items-center gap-3 rounded-lg px-2 text-[15px] leading-relaxed hover:bg-(--d-raised)'
const filterInput = 'size-[18px] shrink-0 cursor-pointer accent-(--d-accent-fill) dark:[color-scheme:dark]'
const filterCount = 'ml-auto text-[13px] tabular-nums text-(color:--d-muted)'
const filterLegend = 'mb-1 px-2 text-[13px] leading-relaxed text-(color:--d-muted)'
const ctaBase = 'h-10 shrink-0 px-4 text-sm'
const sideRow = 'nav-motion flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-full px-3 text-left text-[15px] leading-relaxed transition-colors'

// The one action a card offers; the card itself opens the course details.
const cardCta = (course: CatalogCourse): { label: string; href?: string; solid?: boolean } => {
  switch (course.cardState) {
    case 'completed':
      return { label: t('browse_cta_review'), href: course.overviewHref }
    case 'enrolled':
      return {
        label: (course.lessonsDoneCount || 0) > 0 ? t('browse_cta_continue') : (km.value ? 'ចូលរៀន' : 'Start learning'),
        href: course.continueHref,
      }
    case 'pending_payment':
      return { label: t('browse_cta_complete_payment'), href: course.checkoutHref, solid: true }
    default:
      return { label: enrollingCourseId.value === course.id ? t('browse_cta_enrolling') : t('browse_cta_enroll') }
  }
}

// Bottom left of a card: what stands in the way, or the price. Courses being studied show their lessons instead.
const noteOf = (course: CatalogCourse): string | null => {
  switch (course.cardState) {
    case 'completed':
    case 'enrolled': return null
    case 'pending_payment': return t('browse_badge_pending_payment')
    case 'coming_soon': return t('browse_badge_coming_soon')
    case 'closed': return km.value ? 'បិទការចុះឈ្មោះ' : 'Enrolment closed'
    default: return course.isFree ? t('browse_price_free') : course.priceDisplay
  }
}
const heading = computed(() => {
  const only = selectedCategories.value.length === 1 && categoriesList.value.find((c) => c.id === selectedCategories.value[0])
  return only ? localizedCategoryName(only) : (km.value ? 'វគ្គសិក្សាទាំងអស់' : 'All courses')
})
const listHeading = computed(() => ({
  popular: km.value ? 'វគ្គពេញនិយម' : 'Popular courses', newest: km.value ? 'វគ្គថ្មីៗ' : 'Newest courses',
  title: km.value ? 'វគ្គតាមឈ្មោះ' : 'Courses by name', duration: km.value ? 'វគ្គតាមរយៈពេល' : 'Courses by length',
}[selectedSort.value]))

// Real lesson progress for courses the student is taking.
const courseProgress = (course: CatalogCourse) => {
  const total = Math.max(0, Number(course.lessonsCount) || 0)
  const done = course.cardState === 'completed'
    ? total
    : Math.min(total, Math.max(0, Number(course.lessonsDoneCount) || 0))
  return { done, total, percent: total > 0 ? Math.round((done / total) * 100) : 0 }
}

const showsProgress = (course: CatalogCourse) =>
  course.cardState === 'enrolled' || course.cardState === 'completed'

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

// Without a chosen major the student's own program stands first, apart from the other programs.
const isOwn = (major?: number | null) => major != null && (props.ownMajors ?? []).includes(Number(major))
const sections = computed(() => {
  const all = catalogItems.value
  const own = selectedCategories.value.length ? [] : all.filter((c) => isOwn(c.majorId))
  if (!own.length) return [{ key: 'all', title: listHeading.value, count: props.courses.total as number | null, items: all }]
  const others = all.filter((c) => !isOwn(c.majorId))
  // A long list goes over several pages: then only the whole is known, not each part.
  const count = (items: CatalogCourse[]) => (props.courses.last_page > 1 ? null : items.length)
  return [
    { key: 'own', title: km.value ? 'វគ្គក្នុងជំនាញរបស់អ្នក' : 'Courses of your program', count: count(own), items: own },
    { key: 'others', title: km.value ? 'វគ្គជំនាញផ្សេង' : 'Courses of other programs', count: count(others), items: others },
  ].filter((section) => section.items.length)
})

const categoriesList = computed(() => [...(props.facets?.categories || [])].sort((a, b) => Number(isOwn(b.id)) - Number(isOwn(a.id))))
const levelsList = computed(() => props.facets?.levels || [])
const priceCounts = computed(() => props.facets?.prices || { all: 0, free: 0, paid: 0 })
// Majors without a course stay in the filter panel only.
const chipCategories = computed(() => categoriesList.value.filter((c) => (c.count > 0 && categoriesList.value.some((o) => o.id !== c.id && o.count > 0)) || selectedCategories.value.includes(c.id)))
const allMajorsCount = computed(() => categoriesList.value.reduce((sum, c) => sum + c.count, 0))
const drawerFilterCount = computed(() => selectedCategories.value.length + selectedLevels.value.length + (selectedPrice.value !== 'all' ? 1 : 0))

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

const localizedCategoryName = (cat?: { name?: string | null; name_kh?: string | null } | null): string => {
  if (!cat) return ''
  return currentLang.value === 'km' ? (cat.name_kh || cat.name || '') : (cat.name || '')
}

const localizedCourseTitle = (course: CatalogCourse): string => {
  if (currentLang.value === 'km') {
    return course.titleKh || course.title
  }
  return course.title
}

const localizedInstructorName = (instructor?: CatalogInstructor | null): string => {
  if (!instructor) return ''
  if (currentLang.value === 'km') {
    return instructor.name_kh || instructor.name || ''
  }
  return instructor.name || ''
}

const localizedLevelLabel = (lvlKey?: string | null): string => {
  if (!lvlKey) return ''
  const key = lvlKey.toLowerCase()
  if (key === 'beginner') return t('browse_level_beginner')
  if (key === 'intermediate') return t('browse_level_intermediate')
  if (key === 'advanced') return t('browse_level_advanced')
  return lvlKey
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
  if (props.others) params.others = 1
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
const askOther = ref<InstanceType<typeof OtherProgramDialog> | null>(null)
const handleEnroll = async (course: CatalogCourse, sure = false) => {
  if (course.isComingSoon || enrollingCourseId.value === course.id) return
  if (course.isOpen === false) {
    wishlistErrorMsg.value = currentLang.value === 'km'
      ? 'ការចុះឈ្មោះសម្រាប់វគ្គនេះត្រូវបានបិទ។'
      : 'Enrollment is closed for this course.'
    return
  }
  if (!sure && props.ownMajors?.length && !isOwn(course.majorId)) {
    askOther.value?.open(() => handleEnroll(course, true))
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
    <div class="mx-auto grid max-w-[1600px] items-start gap-x-8 pb-10" :class="!learningSide && 'xl:grid-cols-[216px_minmax(0,1fr)]'">
      <!-- MAJORS AND LEVELS, beside the courses on a wide screen, or in the learning menu -->
      <Teleport :key="String(learningSide)" defer to="#learning-side" :disabled="!learningSide">
      <aside :class="learningSide ? 'mt-4 border-t border-(color:--d-line) pt-4' : 'sticky top-20 hidden xl:block'" :aria-label="t('browse_filter_courses')">
        <nav :aria-label="t('browse_categories')" class="space-y-0.5">
          <button type="button" :aria-pressed="selectedCategories.length === 0" :class="[sideRow, selectedCategories.length === 0 ? 'bg-(--d-raised) font-medium text-(color:--d-accent)' : 'text-(color:--d-ink) hover:bg-(--d-raised)']" v-on="catalogIntent(() => ({ categories: [] }))" @click="toggleTopCategory('all')">
            <img :src="'/images/glyphs/courses.svg'" alt="" class="size-5" />{{ km ? 'វគ្គទាំងអស់' : 'All courses' }}<span :class="filterCount">{{ allMajorsCount }}</span>
          </button>
          <button v-for="cat in chipCategories" :key="cat.id" type="button" :aria-pressed="selectedCategories.includes(cat.id)" :class="[sideRow, selectedCategories.includes(cat.id) ? 'bg-(--d-raised) font-medium text-(color:--d-accent)' : 'text-(color:--d-ink) hover:bg-(--d-raised)']" v-on="catalogIntent(() => ({ categories: [cat.id] }))" @click="toggleTopCategory(cat.id)">
            <img :src="coursePicture(null, cat.name)" alt="" class="size-5 shrink-0" /><span class="min-w-0">{{ localizedCategoryName(cat) }}</span><span :class="filterCount">{{ cat.count }}</span>
          </button>
        </nav>
        <fieldset class="mt-6">
          <legend class="mb-1 px-3 text-sm font-medium leading-relaxed text-(color:--d-muted)">{{ t('browse_level') }}</legend>
          <label v-for="lvl in levelsList" :key="lvl.key" :class="[sideRow, 'text-(color:--d-ink) hover:bg-(--d-raised)']" v-on="catalogIntent(() => ({ levels: toggledIds(selectedLevels, lvl.key) }))">
            <input v-model="selectedLevels" type="checkbox" :value="lvl.key" :class="filterInput" @change="onSidebarFilterChange" />{{ localizedLevelLabel(lvl.key) }}<span :class="filterCount">{{ lvl.count }}</span>
          </label>
        </fieldset>
        <fieldset v-if="priceCounts.paid || selectedPrice !== 'all'" class="mt-6">
          <legend class="mb-1 px-3 text-sm font-medium leading-relaxed text-(color:--d-muted)">{{ t('browse_price') }}</legend>
          <label v-for="p in PRICES" :key="p" :class="[sideRow, 'text-(color:--d-ink) hover:bg-(--d-raised)']" v-on="catalogIntent(() => ({ price: p }))">
            <input v-model="selectedPrice" type="radio" name="price_side" :value="p" :class="filterInput" @change="onSidebarFilterChange" />{{ t(`browse_price_${p}`) }}<span :class="filterCount">{{ priceCounts[p] }}</span>
          </label>
        </fieldset>
      </aside>
      </Teleport>

      <div class="min-w-0">
      <h1 class="mb-3 text-[24px] font-semibold leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ heading }}</h1>

      <!-- SEARCH, SORT, MAJORS -->
      <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-3">
          <div class="relative w-full min-w-0 sm:w-auto sm:flex-1">
            <label for="browse-catalog-search" class="sr-only">{{ t('browse_search_placeholder') }}</label>
            <Search class="pointer-events-none absolute left-4 top-1/2 size-[18px] -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            <input
              id="browse-catalog-search"
              ref="searchInputRef"
              v-model="searchQuery"
              type="search"
              maxlength="100"
              :placeholder="t('browse_search_placeholder')"
              class="nav-motion h-11 w-full rounded-full border border-(color:--d-line-strong) bg-(--d-panel) pl-12 pr-12 text-[15px] text-(color:--d-ink) transition-colors placeholder:text-(color:--d-muted) hover:border-(color:--d-muted) [&::-webkit-search-cancel-button]:hidden"
              @input="onSearchInput"
            />
            <button v-if="searchQuery" type="button" :aria-label="t('browse_clear_search')" class="absolute right-2 top-1/2 grid size-9 -translate-y-1/2 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink)" @click="clearSearch">
              <X class="size-4" aria-hidden="true" />
            </button>
          </div>

          <div class="relative min-w-0 flex-1 sm:flex-none">
            <label for="browse-sort-select" class="sr-only">{{ t('browse_sort_by') }}</label>
            <ArrowDownWideNarrow class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            <select
              id="browse-sort-select"
              v-model="selectedSort"
              class="nav-motion h-11 w-full cursor-pointer appearance-none rounded-full border border-(color:--d-line-strong) bg-(--d-panel)! pl-11 pr-10 text-[15px] text-(color:--d-ink) transition-colors hover:border-(color:--d-muted) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--d-accent) dark:[color-scheme:dark]"
              @change="fetchCatalog(1)"
            >
              <option value="popular">{{ t('browse_sort_popular') }}</option>
              <option value="newest">{{ t('browse_sort_newest') }}</option>
              <option value="title">{{ t('browse_sort_title') }}</option>
              <option value="duration">{{ t('browse_sort_duration') }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
          </div>

          <button
            ref="filterTriggerRef"
            type="button"
            aria-haspopup="dialog"
            aria-controls="browse-filter-drawer"
            :aria-expanded="isDrawerOpen ? 'true' : 'false'"
            class="dash-outline h-11 cursor-pointer bg-(--d-panel) px-4 text-[15px] xl:hidden!"
            :class="learningSide && 'hidden!'"
            @click="openFilterDrawer"
          >
            <SlidersHorizontal class="size-4 text-(color:--d-muted)" aria-hidden="true" />
            {{ t('browse_filters_btn') }}
            <span v-if="drawerFilterCount" class="grid h-5 min-w-5 place-items-center rounded-full bg-(--d-accent-fill) px-1 text-xs tabular-nums text-(color:--d-on-accent)">{{ drawerFilterCount }}</span>
          </button>

          <div class="ml-auto hidden rounded-full border border-(color:--d-line-strong) bg-(--d-panel) p-1 sm:flex">
            <button
              v-for="mode in VIEW_MODES"
              :key="mode.key"
              type="button"
              :aria-pressed="viewMode === mode.key ? 'true' : 'false'"
              :aria-label="t(mode.label)"
              :title="t(mode.label)"
              :class="['nav-motion grid size-9 cursor-pointer place-items-center rounded-full transition-colors', viewMode === mode.key ? 'bg-(--d-raised) text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)']"
              @click="setViewMode(mode.key)"
            >
              <component :is="mode.icon" class="size-[18px]" aria-hidden="true" />
            </button>
          </div>
        </div>

        <nav :aria-label="t('browse_categories')" class="-mx-3 flex gap-2.5 overflow-x-auto px-3 py-1 no-scrollbar sm:mx-0 sm:flex-wrap sm:px-0 xl:hidden" :class="learningSide && 'hidden'">
          <button type="button" :aria-pressed="selectedCategories.length === 0 ? 'true' : 'false'" :class="[chipBase, selectedCategories.length === 0 ? chipActive : chipIdle]" v-on="catalogIntent(() => ({ categories: [] }))" @click="toggleTopCategory('all')">
            <img :src="'/images/glyphs/courses.svg'" alt="" class="size-5" />
            {{ t('browse_price_all') }}
            <span class="text-xs tabular-nums text-(color:--d-muted)">{{ allMajorsCount }}</span>
          </button>
          <button v-for="cat in chipCategories" :key="cat.id" type="button" :aria-pressed="selectedCategories.includes(cat.id) ? 'true' : 'false'" :class="[chipBase, selectedCategories.includes(cat.id) ? chipActive : chipIdle]" v-on="catalogIntent(() => ({ categories: [cat.id] }))" @click="toggleTopCategory(cat.id)">
            <img :src="coursePicture(null, cat.name)" alt="" class="size-5" />
            {{ localizedCategoryName(cat) }}
            <span class="text-xs tabular-nums text-(color:--d-muted)">{{ cat.count }}</span>
          </button>
        </nav>

        <!-- Filters in use -->
        <div v-if="hasActiveFilters" class="flex flex-wrap items-center gap-2">
          <p class="mr-1 text-sm tabular-nums text-(color:--d-muted)" role="status">{{ km ? `រកឃើញ ${courses.total} វគ្គ` : `${courses.total} found` }}</p>
          <button v-if="searchQuery.trim()" type="button" :class="filterChip" v-on="catalogIntent(() => ({ q: '' }))" @click="clearSearch">“{{ searchQuery.trim() }}”<X class="size-3.5" aria-hidden="true" /></button>
          <button v-for="catId in selectedCategories" :key="'c' + catId" type="button" :class="filterChip" v-on="catalogIntent(() => ({ categories: selectedCategories.filter((id) => id !== catId) }))" @click="removeCategoryChip(catId)">{{ localizedCategoryName(categoriesList.find(c => c.id === catId) || { name: '#' + catId }) }}<X class="size-3.5" aria-hidden="true" /></button>
          <button v-for="lvl in selectedLevels" :key="'l' + lvl" type="button" :class="filterChip" v-on="catalogIntent(() => ({ levels: selectedLevels.filter((l) => l !== lvl) }))" @click="removeLevelChip(lvl)">{{ localizedLevelLabel(lvl) }}<X class="size-3.5" aria-hidden="true" /></button>
          <button v-if="selectedPrice !== 'all'" type="button" :class="filterChip" v-on="catalogIntent(() => ({ price: 'all' }))" @click="resetPriceFilter">{{ selectedPrice === 'free' ? t('browse_price_free') : t('browse_price_paid') }}<X class="size-3.5" aria-hidden="true" /></button>
          <button type="button" class="h-9 cursor-pointer rounded-lg px-2 text-[13px] text-(color:--d-accent) underline-offset-4 hover:underline" v-on="catalogIntent(() => CLEARED)" @click="clearAllFilters">{{ t('browse_clear_all') }}</button>
        </div>
      </div>

      <p v-if="wishlistErrorMsg" role="alert" class="mt-5 flex items-center justify-between gap-3 rounded-[22px] border border-rose-300 bg-rose-50 px-4 py-2.5 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200">
        {{ wishlistErrorMsg }}
        <button type="button" :aria-label="km ? 'បិទ' : 'Close'" class="grid size-8 shrink-0 cursor-pointer place-items-center" @click="wishlistErrorMsg = null"><X class="size-4" aria-hidden="true" /></button>
      </p>
      <p v-if="successMessage" role="status" class="mt-5 rounded-[22px] border border-(--d-done)/40 bg-(--d-done)/10 px-4 py-3 text-sm text-(color:--d-done)">{{ successMessage }}</p>

      <!-- COURSES -->
      <section class="mt-5" :aria-label="t('browse_title')" :aria-busy="showSkeleton ? 'true' : 'false'">
        <div v-if="fetchError" role="alert" class="rounded-[28px] border border-(color:--d-line) bg-(--d-panel) px-6 py-14 text-center">
          <h2 class="text-xl leading-relaxed text-(color:--d-ink)">{{ t('browse_error_title') }}</h2>
          <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ t('browse_error_desc') }}</p>
          <button type="button" class="dash-solid mt-6 h-11 cursor-pointer px-6 text-sm" @click="fetchCatalog(courses?.current_page || 1)">{{ t('browse_retry_btn') }}</button>
        </div>

        <div v-else-if="showSkeleton" :class="GRID" aria-hidden="true">
          <div v-for="n in 6" :key="n" class="animate-pulse overflow-hidden rounded-[28px] border border-(color:--d-line) bg-(--d-panel)">
            <div class="aspect-video bg-(--d-raised)"></div>
            <div class="px-6 pb-6">
              <div class="-mt-7 size-14 rounded-full border border-(color:--d-line) bg-(--d-canvas)"></div>
              <div class="mt-6 h-5 w-4/5 rounded bg-(--d-raised)"></div>
              <div class="mt-4 h-3.5 w-full rounded bg-(--d-raised)"></div>
              <div class="mt-2 h-3.5 w-2/3 rounded bg-(--d-raised)"></div>
              <div class="mt-8 h-10 rounded-full bg-(--d-raised)"></div>
            </div>
          </div>
        </div>

        <template v-else-if="catalogItems.length">
          <section v-for="section in sections" :key="section.key" class="mb-8 last:mb-0" :data-section="section.key">
          <h2 class="mb-3 flex items-baseline gap-2 text-lg font-semibold leading-[1.6] text-(color:--d-ink)">{{ section.title }}<span v-if="section.count !== null" class="text-sm font-normal tabular-nums text-(color:--d-muted)">{{ section.count }}</span></h2>
          <ul :class="viewMode === 'grid' && GRID">
            <CourseCard
              v-for="course in section.items"
              :key="course.id"
              :row="viewMode === 'list'"
              :title="course.title"
              :name="localizedCourseTitle(course)"
              :image="course.thumbnail"
              :major="course.category"
              :tags="[km ? course.categoryKh || course.category : course.category].filter(Boolean) as string[]"
              :teacher="localizedInstructorName(course.instructor)"
              :level="course.level"
              :students="course.enrollmentsCount"
              :rating="course.reviewsCount >= 3 ? course.rating : null"
              :reviews="course.reviewsCount"
              :href="course.overviewHref"
              :note="noteOf(course)"
              :progress="showsProgress(course) ? courseProgress(course) : null"
            >
              <template #corner="{ row }">
                <button
                  type="button"
                  :disabled="wishlistPending[course.id]"
                  :aria-pressed="course.isWishlisted ? 'true' : 'false'"
                  :aria-label="`${course.isWishlisted ? t('browse_wishlist_remove') : t('browse_wishlist_add')}: ${localizedCourseTitle(course)}`"
                  :title="course.isWishlisted ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
                  :class="['nav-motion grid size-11 cursor-pointer place-items-center rounded-full transition-colors', row ? 'text-(color:--d-ink) hover:bg-(--d-raised)' : 'bg-black/60 text-white hover:bg-black/85']"
                  @click.stop="toggleWishlist(course)"
                >
                  <Bookmark :class="['size-[18px]', course.isWishlisted && 'fill-[#ff5c38] text-[#ff5c38]']" aria-hidden="true" />
                </button>
              </template>
              <Link
                v-if="cardCta(course).href"
                :href="cardCta(course).href!"
                prefetch
                cache-for="30s"
                :class="[cardCta(course).solid ? 'dash-solid' : 'dash-outline', ctaBase]"
                @click="navigatingKey = course.id"
              >
                <LoaderCircle v-if="navigatingKey === course.id" class="size-4 animate-spin" aria-hidden="true" />{{ cardCta(course).label }}
              </Link>
              <button v-else-if="course.cardState === 'not_enrolled'" type="button" :disabled="enrollingCourseId === course.id" :class="['dash-solid cursor-pointer', ctaBase]" @click="handleEnroll(course)">
                <LoaderCircle v-if="enrollingCourseId === course.id" class="size-4 animate-spin" aria-hidden="true" />{{ cardCta(course).label }}
              </button>
            </CourseCard>
          </ul>
          </section>

          <nav v-if="courses.last_page > 1" :aria-label="km ? 'ទំព័រ' : 'Pagination'" class="mt-10 flex flex-wrap items-center justify-center gap-2">
            <template v-for="(link, idx) in courses.links" :key="idx">
              <button
                v-if="link.url"
                type="button"
                :aria-current="link.active ? 'page' : undefined"
                :aria-label="link.label.includes('Previous') ? t('browse_pagination_prev') : (link.label.includes('Next') ? t('browse_pagination_next') : link.label)"
                :class="[chipBase, 'min-w-11 justify-center', link.active ? chipActive : chipIdle]"
                v-on="catalogUrlIntent(link.url)"
                @click="fetchCatalog(null, link.url)"
              >{{ formatPaginationLabel(link.label) }}</button>
              <span v-else :class="[chipBase, 'min-w-11 justify-center border-(color:--d-line) text-(color:--d-muted)']" aria-hidden="true">{{ formatPaginationLabel(link.label) }}</span>
            </template>
          </nav>
        </template>

        <div v-else class="rounded-[28px] border border-(color:--d-line) bg-(--d-panel) px-6 py-16 text-center">
          <h2 class="text-xl leading-relaxed text-(color:--d-ink)">{{ hasActiveFilters ? t('browse_empty_filtered_title') : t('browse_empty_catalog_title') }}</h2>
          <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-(color:--d-muted)">{{ hasActiveFilters ? t('browse_empty_filtered_desc') : t('browse_empty_catalog_desc') }}</p>
          <button v-if="hasActiveFilters" type="button" class="dash-outline mt-6 h-11 cursor-pointer px-6 text-sm" v-on="catalogIntent(() => CLEARED)" @click="clearAllFilters">{{ t('browse_clear_filters_btn') }}</button>
        </div>
        <p v-if="ownMajors?.length" class="mt-8 text-center"><Link :href="others ? '/student/browse' : '/student/browse?others=1'" class="text-sm text-(color:--d-muted) underline-offset-4 hover:text-(color:--d-ink) hover:underline" data-programs>{{ others ? (km ? 'បង្ហាញតែវគ្គក្នុងជំនាញរបស់ខ្ញុំ' : 'Show only courses of my program') : (km ? 'មើលវគ្គជំនាញផ្សេង' : 'See courses of other programs') }}</Link></p>
      </section>
      </div>
    </div>

    <!-- FILTERS -->
    <dialog id="browse-filter-drawer" ref="filterDrawerRef" :aria-label="t('browse_filter_courses')" class="browse-drawer" @click="onDrawerBackdropClick" @cancel="onDrawerCancel">
      <div ref="filterDrawerSheetRef" class="ml-auto flex h-[100svh] w-[min(23rem,88vw)] flex-col border-l border-(color:--d-line) bg-(--d-panel) text-(color:--d-ink)">
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-(color:--d-line) pl-6 pr-4">
          <h2 class="text-lg leading-relaxed">{{ t('browse_filter_courses') }}</h2>
          <button type="button" autofocus :aria-label="t('browse_close_filters')" class="grid size-10 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) hover:bg-(--d-raised) hover:text-(color:--d-ink)" @click="closeFilterDrawer"><X class="size-5" aria-hidden="true" /></button>
        </div>
        <div class="flex-1 space-y-7 overflow-y-auto px-4 py-6">
          <fieldset>
            <legend :class="filterLegend">{{ t('browse_level') }}</legend>
            <label v-for="lvl in levelsList" :key="lvl.key" :class="filterRow" v-on="catalogIntent(() => ({ levels: toggledIds(selectedLevels, lvl.key) }))">
              <input v-model="selectedLevels" type="checkbox" :value="lvl.key" :class="filterInput" @change="onSidebarFilterChange" />
              {{ localizedLevelLabel(lvl.key) }}<span :class="filterCount">{{ lvl.count }}</span>
            </label>
          </fieldset>
          <fieldset>
            <legend :class="filterLegend">{{ t('browse_price') }}</legend>
            <label v-for="p in PRICES" :key="p" :class="filterRow" v-on="catalogIntent(() => ({ price: p }))">
              <input v-model="selectedPrice" type="radio" name="price_filter" :value="p" :class="filterInput" @change="onSidebarFilterChange" />
              {{ t(`browse_price_${p}`) }}<span :class="filterCount">{{ priceCounts[p] }}</span>
            </label>
          </fieldset>
          <fieldset>
            <legend :class="filterLegend">{{ t('browse_categories') }}</legend>
            <label v-for="cat in categoriesList" :key="cat.id" :class="filterRow" v-on="catalogIntent(() => ({ categories: toggledIds(selectedCategories, cat.id) }))">
              <input v-model="selectedCategories" type="checkbox" :value="cat.id" :class="filterInput" @change="onSidebarFilterChange" />
              <span class="min-w-0">{{ localizedCategoryName(cat) }}</span><span :class="filterCount">{{ cat.count }}</span>
            </label>
          </fieldset>
        </div>
        <div class="flex shrink-0 gap-3 border-t border-(color:--d-line) p-4">
          <button type="button" class="dash-outline h-12 flex-1 cursor-pointer text-sm" @click="clearAllFilters">{{ t('browse_clear_all') }}</button>
          <button type="button" class="dash-solid h-12 flex-1 cursor-pointer text-sm" @click="closeFilterDrawer">{{ km ? `បង្ហាញ ${courses.total} វគ្គ` : `Show ${courses.total}` }}</button>
        </div>
      </div>
    </dialog>
    <OtherProgramDialog ref="askOther" />
  </StudentLayout>
</template>

<style scoped>
.browse-drawer {
  inset: 0;
  width: 100%;
  height: 100%;
  max-width: none;
  max-height: none;
  margin: 0;
  padding: 0;
  border: 0;
  background: transparent;
}
.browse-drawer::backdrop { background: rgb(8 9 11 / .65); }
</style>
