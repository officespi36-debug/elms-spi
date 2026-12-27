<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue'
import { useLearningSession } from '@/Services/useLearningSession'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import ContentToolbar from '@/Components/Student/Content/ContentToolbar.vue'
import FileTypeChips from '@/Components/Student/Content/FileTypeChips.vue'
import CourseGroup from '@/Components/Student/Content/CourseGroup.vue'
import PreviewModal from '@/Components/Student/Content/PreviewModal.vue'
import EmptyState from '@/Components/Student/Content/EmptyState.vue'
import {
  toKhmerNumber,
  type ContentApiPayload,
  type ContentDocumentItem,
  type ContentSortOption,
  type ContentTypeFilter,
} from '@/Components/Student/Content/types'

import { LibraryBig } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
const km = computed(() => i18n.locale.value === 'km')
const title = computed(() => km.value ? 'បណ្ណាល័យឌីជីថល' : 'Digital Library')

const props = withDefaults(defineProps<{
  initialPayload?: ContentApiPayload
  initialFilters?: {
    subject?: string
    program?: string
    course?: string
    type?: string
    q?: string
    sort?: string
  }
}>(), {
  initialPayload: () => ({
    total: 0,
    filteredTotal: 0,
    countsByType: { all: 0, book: 0, pdf: 0, word: 0, powerpoint: 0, video: 0, link: 0, bookmarked: 0 },
    courses: [],
    items: [],
  }),
  initialFilters: () => ({ course: '', type: 'all', q: '', sort: 'newest' }),
})

// Reactive filter states
const searchQuery = ref(props.initialFilters?.q || '')
const subject = ref(props.initialFilters?.subject || '')
const program = ref(props.initialFilters?.program || '')
const selectedCourse = ref(props.initialFilters?.course || '')
const selectedType = ref<ContentTypeFilter>(
  (['all', 'book', 'pdf', 'word', 'powerpoint', 'video', 'link', 'bookmarked'].includes(props.initialFilters?.type || '')
    ? props.initialFilters?.type
    : 'all') as ContentTypeFilter
)
const selectedSort = ref<ContentSortOption>(
  props.initialFilters?.sort === 'alpha' ? 'alpha' : 'newest'
)

// API payload & UI states
const payload = ref<ContentApiPayload>({
  total: props.initialPayload.total ?? 0,
  filteredTotal: props.initialPayload.filteredTotal ?? 0,
  countsByType: {
    all: 0, book: 0,
    pdf: 0,
    word: 0,
    powerpoint: 0,
    video: 0,
    link: 0,
    bookmarked: 0,
    ...(props.initialPayload.countsByType || {}),
  },
  courses: [...(props.initialPayload.courses || [])],
  items: [...(props.initialPayload.items || [])],
})

const categories = (key: 'subject' | 'program') => computed(() => {
  const options = new Map<number, string>()
  for (const course of payload.value.courses) {
    if (key === 'subject' && program.value && String(course.program?.id) !== program.value) continue
    const item = course[key]
    if (item) options.set(item.id, (km.value && item.name_kh) || item.name)
  }
  return Array.from(options).sort((a, b) => a[1].localeCompare(b[1]))
})
const programs = categories('program')
const subjects = categories('subject')
const courses = computed(() => payload.value.courses.filter(c =>
  (!program.value || String(c.program?.id) === program.value) &&
  (!subject.value || String(c.subject?.id) === subject.value)
))
watch(program, () => { subject.value = ''; selectedCourse.value = '' })
watch(subject, () => { selectedCourse.value = '' })

const isLoading = ref(false)
const errorMessage = ref<string | null>(null)
const previewItem = ref<ContentDocumentItem | null>(null)
useLearningSession({
  courseId: () => previewItem.value?.courseId ?? null,
  activityType: 'document',
  enabled: computed(() => Boolean(previewItem.value)),
})
const bookmarkPendingIds = ref<Record<string, boolean>>({})

let activeAbortController: AbortController | null = null

const getCsrfToken = (): string => {
  if (typeof document === 'undefined') return ''
  return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
}

const fetchContent = async () => {
  if (activeAbortController) {
    activeAbortController.abort()
  }
  activeAbortController = new AbortController()
  isLoading.value = true
  errorMessage.value = null

  try {
    const params = new URLSearchParams()
    if (program.value) params.set('program', program.value)
    if (subject.value) params.set('subject', subject.value)
    if (selectedCourse.value) params.set('course', selectedCourse.value)
    if (selectedType.value && selectedType.value !== 'all') params.set('type', selectedType.value)
    if (searchQuery.value) params.set('q', searchQuery.value)
    if (selectedSort.value) params.set('sort', selectedSort.value)

    const res = await fetch(`/api/student/content?${params.toString()}`, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
      signal: activeAbortController.signal,
    })

    if (!res.ok) {
      throw new Error(`HTTP ${res.status}`)
    }

    const data: ContentApiPayload = await res.json()
    payload.value = {
      total: data.total ?? 0,
      filteredTotal: data.filteredTotal ?? 0,
      countsByType: {
        all: 0, book: 0,
        pdf: 0,
        word: 0,
        powerpoint: 0,
        video: 0,
        link: 0,
        bookmarked: 0,
        ...(data.countsByType || {}),
      },
      courses: data.courses || [],
      items: data.items || [],
    }
  } catch (err: any) {
    if (err?.name === 'AbortError') return
    errorMessage.value = 'មិនអាចផ្ទុកបញ្ជីឯកសារមេរៀនបានទេ។ សូមពិនិត្យការតភ្ជាប់អ៊ីនធឺណិត រួចព្យាយាមម្តងទៀត។'
  } finally {
    isLoading.value = false
  }
}

watch([program, subject, searchQuery, selectedCourse, selectedType, selectedSort], () => {
  fetchContent()
})

// Group filtered documents by course
const groupedCourses = computed(() => {
  const map = new Map<number, { courseId: number; courseName: string; items: ContentDocumentItem[] }>()
  for (const item of payload.value.items) {
    let group = map.get(item.courseId)
    if (!group) {
      group = {
        courseId: item.courseId,
        courseName: item.courseName,
        items: [],
      }
      map.set(item.courseId, group)
    }
    group.items.push(item)
  }
  return Array.from(map.values())
})

const hasActiveFilters = computed(() =>
  Boolean(program.value || subject.value || searchQuery.value || selectedCourse.value || selectedType.value !== 'all')
)

const clearFilters = () => {
  program.value = ''
  subject.value = ''
  searchQuery.value = ''
  selectedCourse.value = ''
  selectedType.value = 'all'
  selectedSort.value = 'newest'
}

// Mark item as viewed in DB and immediately clear "ថ្មី" badge
const markViewed = async (item: ContentDocumentItem) => {
  if (!item.isNew) return
  item.isNew = false
  try {
    await fetch(`/api/student/content/${encodeURIComponent(item.id)}/view`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        Accept: 'application/json',
      },
      body: JSON.stringify({}),
    })
  } catch {
    // Non-blocking
  }
}

const handlePreview = (item: ContentDocumentItem) => {
  previewItem.value = item
  markViewed(item)
}

const handleDownload = (item: ContentDocumentItem) => {
  markViewed(item)
}

const handleOpenLink = (item: ContentDocumentItem) => {
  markViewed(item)
}

// Toggle bookmark with optimistic update + rollback on failure
const handleToggleBookmark = async (item: ContentDocumentItem) => {
  if (bookmarkPendingIds.value[item.id]) return
  const prev = item.isBookmarked
  item.isBookmarked = !prev
  payload.value.countsByType.bookmarked = Math.max(
    0,
    (payload.value.countsByType.bookmarked || 0) + (item.isBookmarked ? 1 : -1)
  )
  bookmarkPendingIds.value[item.id] = true

  try {
    const res = await fetch(`/api/student/content/${encodeURIComponent(item.id)}/bookmark`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        Accept: 'application/json',
      },
      body: JSON.stringify({}),
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const data = await res.json().catch(() => null)
    if (data && typeof data.isBookmarked === 'boolean') {
      item.isBookmarked = data.isBookmarked
    }
    if (selectedType.value === 'bookmarked' && !item.isBookmarked) {
      payload.value.items = payload.value.items.filter((i) => i.id !== item.id)
      payload.value.filteredTotal = payload.value.items.length
    }
  } catch {
    item.isBookmarked = prev
    payload.value.countsByType.bookmarked = Math.max(
      0,
      (payload.value.countsByType.bookmarked || 0) + (prev ? 1 : -1)
    )
  } finally {
    bookmarkPendingIds.value[item.id] = false
  }
}

onUnmounted(() => {
  if (activeAbortController) activeAbortController.abort()
})
</script>

<template>
  <StudentLayout
    :title="title"
    :breadcrumbs="[
      { label: km ? 'ផ្ទាំងគ្រប់គ្រង' : 'Dashboard', href: '/student/dashboard' },
      { label: km ? 'ការសិក្សារបស់ខ្ញុំ' : 'My learning', href: '/student/my-courses/enrolled' },
      { label: title }
    ]"
  >
    <div class="w-full space-y-5 pb-16 font-['Noto_Sans_Khmer','Kantumruy_Pro','Inter',sans-serif]">

      <!-- 1. HEADER -->
      <header class="flex flex-wrap items-center gap-4 rounded-3xl bg-linear-to-br from-indigo-950 via-violet-800 to-[#7045F5] p-5 sm:p-7 text-white shadow-sm">
        <LibraryBig class="size-14 rounded-2xl bg-white/15 p-3" aria-hidden="true" />
        <div class="flex-1 min-w-48">
          <h1 class="text-2xl font-bold leading-relaxed">{{ title }}</h1>
          <p class="text-sm text-violet-100">{{ km ? 'សៀវភៅ និងឯកសារសិក្សាពីវគ្គរបស់អ្នក' : 'Books and resources from your courses' }}</p>
        </div>
        <span aria-live="polite" class="rounded-full bg-white/15 px-4 py-2 text-sm font-semibold">
          {{ km ? toKhmerNumber(payload.filteredTotal) : payload.filteredTotal }} / {{ km ? toKhmerNumber(payload.total) : payload.total }} {{ km ? 'ធនធាន' : 'resources' }}
        </span>
      </header>

      <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 dark:bg-[#1e1f20] dark:border-[#2d2f31]">
      <div class="grid gap-3 sm:grid-cols-2 text-sm text-slate-800 dark:text-slate-100">
        <label class="space-y-2 font-semibold">{{ km ? 'កម្មវិធីសិក្សា' : 'Program' }}
          <select v-model="program" class="block w-full rounded-xl border border-slate-200 bg-slate-50 p-3 font-normal focus:ring-2 focus:ring-violet-500 dark:border-slate-700 dark:bg-[#2d2f31]">
            <option value="">{{ km ? 'គ្រប់កម្មវិធីសិក្សា' : 'All programs' }}</option>
            <option v-for="[id, name] in programs" :key="id" :value="String(id)">{{ name }}</option>
          </select>
        </label>
        <label class="space-y-2 font-semibold">{{ km ? 'មុខវិជ្ជា' : 'Subject' }}
          <select v-model="subject" class="block w-full rounded-xl border border-slate-200 bg-slate-50 p-3 font-normal focus:ring-2 focus:ring-violet-500 dark:border-slate-700 dark:bg-[#2d2f31]">
            <option value="">{{ km ? 'គ្រប់មុខវិជ្ជា' : 'All subjects' }}</option>
            <option v-for="[id, name] in subjects" :key="id" :value="String(id)">{{ name }}</option>
          </select>
        </label>
      </div>
      <ContentToolbar
        :search="searchQuery"
        :course="selectedCourse"
        :sort="selectedSort"
        :courses="courses"
        @update:search="searchQuery = $event"
        @update:course="selectedCourse = $event"
        @update:sort="selectedSort = $event"
      />

      <!-- 3. FILE TYPE FILTER CHIPS -->
      <FileTypeChips
        v-model="selectedType"
         :counts="payload.countsByType"
      />
      <button v-if="hasActiveFilters" class="text-sm font-semibold text-violet-700 dark:text-violet-300" @click="clearFilters">{{ km ? 'សម្អាតតម្រង' : 'Clear filters' }}</button>
      </section>

      <!-- 4. STATES: LOADING / ERROR / EMPTY / ACCORDION GROUPS -->
      <!-- Loading Skeleton Rows -->
      <div
        v-if="isLoading"
        aria-busy="true"
        aria-label="កំពុងផ្ទុកឯកសារមេរៀន..."
        class="space-y-3 pt-1 animate-pulse"
      >
        <div class="h-5 w-48 rounded-lg bg-slate-200 dark:bg-student-raised"></div>
        <div
          v-for="n in 4"
          :key="n"
          class="rounded-2xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line p-4 flex items-center justify-between gap-4"
        >
          <div class="flex items-center gap-3.5 flex-1 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-slate-200 dark:bg-student-raised shrink-0"></div>
            <div class="space-y-2 flex-1 max-w-md">
              <div class="h-4 w-3/4 rounded bg-slate-200 dark:bg-student-raised"></div>
              <div class="h-3 w-1/2 rounded bg-slate-100 dark:bg-student-raised"></div>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-student-raised"></div>
            <div class="w-20 h-9 rounded-xl bg-slate-200 dark:bg-student-raised"></div>
          </div>
        </div>
      </div>

      <!-- Error State -->
      <EmptyState
        v-else-if="errorMessage"
        variant="error"
        :error-message="errorMessage"
        @retry="fetchContent"
      />

      <!-- Empty State (Zero documents across all enrolled courses) -->
      <EmptyState
        v-else-if="payload.total === 0"
        variant="empty"
      />

      <!-- Empty State (No matching results for search / filter) -->
      <EmptyState
        v-else-if="groupedCourses.length === 0"
        variant="no-results"
        @clear-filters="clearFilters"
      />

      <!-- Course Accordion Groups -->
      <div v-else class="space-y-6 pt-1">
        <CourseGroup
          v-for="(group, idx) in groupedCourses"
          :key="group.courseId"
          :course-id="group.courseId"
          :course-name="group.courseName"
          :items="group.items"
          :default-open="idx === 0 || groupedCourses.length <= 3 || hasActiveFilters"
          :bookmark-pending-ids="bookmarkPendingIds"
          @preview="handlePreview"
          @download="handleDownload"
          @open-link="handleOpenLink"
          @toggle-bookmark="handleToggleBookmark"
        />
      </div>
    </div>

    <!-- Preview Modal -->
    <PreviewModal
      :item="previewItem"
      @close="previewItem = null"
      @download="handleDownload"
    />
  </StudentLayout>
</template>
