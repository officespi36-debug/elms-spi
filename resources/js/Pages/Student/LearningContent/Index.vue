<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import {
  FolderOpen,
  PlayCircle,
  FileText,
  Presentation,
  Link2,
  StickyNote,
  Download,
  ExternalLink,
  Search,
  Filter,
  ChevronDown,
  Clock,
  CheckCircle2,
  Plus,
  Trash2,
  Eye,
  X,
  ArrowUpRight,
  BookOpen,
  Loader2,
  AlertCircle,
} from 'lucide-vue-next'

interface EnrolledCourseItem {
  id: number
  title: string
  title_kh?: string | null
  code?: string | null
}

interface LessonItem {
  id: number
  course_id: number
  course_title: string
  course_title_kh?: string | null
  module_title?: string | null
  title: string
  type: string
  video_url?: string | null
  duration?: string | null
  duration_seconds: number
  is_completed?: boolean
  lesson_href?: string | null
}

interface VideoItem {
  id: string | number
  course_id: number
  course_title: string
  course_title_kh?: string | null
  lesson_id?: number | null
  title: string
  video_url?: string | null
  duration?: string | null
  duration_seconds?: number
  file_size?: string | null
  status?: string | null
  is_completed?: boolean
  lesson_href?: string | null
}

interface MaterialItem {
  id: number
  course_id: number
  course_title: string
  course_title_kh?: string | null
  lesson_id?: number | null
  lesson_title?: string | null
  title: string
  type: string
  file_url?: string | null
  file_name?: string | null
  file_size?: string | null
  slide_count?: number
  download_count?: number
  status?: string | null
  lesson_href?: string | null
}

interface ResourceItem {
  id: number
  lesson_id: number
  lesson_title?: string | null
  course_id: number
  course_title?: string | null
  course_title_kh?: string | null
  title: string
  original_name?: string | null
  file_extension?: string | null
  formatted_size?: string | null
  download_url: string
  lesson_href?: string | null
}

interface NoteItem {
  id: number
  lesson_id?: number | null
  lesson_title?: string | null
  course_id?: number | null
  course_title?: string | null
  course_title_kh?: string | null
  lesson_href?: string | null
  body: string
  text?: string
  video_seconds?: number
  timestamp?: string
  saved_at?: string
}

const props = withDefaults(defineProps<{
  activeTab?: string
  enrolledCourses?: EnrolledCourseItem[]
  lessons?: LessonItem[]
  videos?: VideoItem[]
  pdfs?: MaterialItem[]
  slides?: MaterialItem[]
  materials?: MaterialItem[]
  resources?: ResourceItem[]
  notes?: NoteItem[]
  links?: MaterialItem[]
}>(), {
  activeTab: 'all',
  enrolledCourses: () => [],
  lessons: () => [],
  videos: () => [],
  pdfs: () => [],
  slides: () => [],
  materials: () => [],
  resources: () => [],
  notes: () => [],
  links: () => [],
})

const { currentLang } = useLanguage()
const isKhmer = computed(() => currentLang.value === 'km')

const normalizeTab = (raw?: string): 'all' | 'videos' | 'documents' | 'links' | 'notes' => {
  if (raw === 'videos') return 'videos'
  if (raw === 'pdfs' || raw === 'slides' || raw === 'documents') return 'documents'
  if (raw === 'links') return 'links'
  if (raw === 'notes') return 'notes'
  return 'all'
}

const activeTab = ref<'all' | 'videos' | 'documents' | 'links' | 'notes'>(
  props.activeTab && props.activeTab !== 'videos' ? normalizeTab(props.activeTab) : 'all'
)
const selectedCourseId = ref<string>('all')
const searchQuery = ref<string>('')

// Local reactive notes list synced with DB mutations
const localNotes = ref<NoteItem[]>([...(props.notes || [])])
watch(() => props.notes, (val) => {
  localNotes.value = [...(val || [])]
}, { deep: true })

// Add Note state
const showNoteForm = ref(false)
const noteCourseId = ref<string>(props.enrolledCourses[0] ? String(props.enrolledCourses[0].id) : '')
const noteLessonId = ref<string>('')
const noteTimestamp = ref<string>('00:00')
const noteBody = ref<string>('')
const isSavingNote = ref(false)
const deletingNoteId = ref<number | null>(null)
const noteFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null)

// Preview Modal state
const previewItem = ref<{
  title: string
  subtitle: string
  url: string | null
  downloadUrl: string | null
  lessonHref: string | null
  kind: 'pdf' | 'file'
} | null>(null)

const getCsrfToken = (): string => {
  if (typeof document === 'undefined') return ''
  return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
}

const courseName = (title?: string | null, titleKh?: string | null) => {
  if (isKhmer.value && titleKh) return titleKh
  return title || ''
}

const matchesCourse = (cid?: number | null) => {
  if (selectedCourseId.value === 'all') return true
  return Number(cid) === Number(selectedCourseId.value)
}

const matchesSearch = (...fields: Array<string | null | undefined>) => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return true
  return fields.some(f => (f || '').toLowerCase().includes(q))
}

// Unified Videos list (from CourseVideo / video lessons)
const filteredVideos = computed(() => {
  return (props.videos || []).filter(v =>
    matchesCourse(v.course_id) &&
    matchesSearch(v.title, v.course_title, v.course_title_kh)
  )
})

// Unified Documents list (CourseMaterial non-links + LessonResource downloads)
interface UnifiedDocument {
  key: string
  title: string
  subtitle: string
  course_id: number
  course_title: string
  course_title_kh?: string | null
  badge: string
  kind: 'pdf' | 'slide' | 'file'
  sizeLabel: string
  url: string | null
  downloadUrl: string | null
  lessonHref: string | null
}

const allDocuments = computed<UnifiedDocument[]>(() => {
  const linkIds = new Set((props.links || []).map(l => l.id))
  const list: UnifiedDocument[] = []

  for (const m of props.materials || []) {
    if (linkIds.has(m.id)) continue
    const t = (m.type || '').toLowerCase()
    const fn = (m.file_name || m.file_url || '').toLowerCase()
    const isPdf = t === 'pdf' || fn.endsWith('.pdf')
    const isSlide = ['slide', 'slides', 'presentation', 'ppt', 'pptx'].includes(t) || fn.endsWith('.ppt') || fn.endsWith('.pptx')
    list.push({
      key: `mat-${m.id}`,
      title: m.title,
      subtitle: m.lesson_title || m.file_name || '',
      course_id: m.course_id,
      course_title: m.course_title,
      course_title_kh: m.course_title_kh,
      badge: isPdf ? 'PDF' : (isSlide ? 'SLIDE' : (m.type || 'FILE').toUpperCase()),
      kind: isPdf ? 'pdf' : (isSlide ? 'slide' : 'file'),
      sizeLabel: m.file_size || (m.slide_count ? `${m.slide_count} slides` : ''),
      url: m.file_url || null,
      downloadUrl: m.file_url || null,
      lessonHref: m.lesson_href || null,
    })
  }

  for (const r of props.resources || []) {
    const ext = (r.file_extension || 'FILE').toUpperCase()
    const isPdf = ext === 'PDF'
    const isSlide = ext === 'PPT' || ext === 'PPTX'
    list.push({
      key: `res-${r.id}`,
      title: r.title || r.original_name || 'Resource',
      subtitle: r.lesson_title || r.original_name || '',
      course_id: r.course_id,
      course_title: r.course_title || '',
      course_title_kh: r.course_title_kh,
      badge: ext,
      kind: isPdf ? 'pdf' : (isSlide ? 'slide' : 'file'),
      sizeLabel: r.formatted_size || '',
      url: r.download_url,
      downloadUrl: r.download_url,
      lessonHref: r.lesson_href || null,
    })
  }

  return list
})

const filteredDocuments = computed(() => {
  return allDocuments.value.filter(d =>
    matchesCourse(d.course_id) &&
    matchesSearch(d.title, d.subtitle, d.course_title, d.course_title_kh, d.badge)
  )
})

const filteredLinks = computed(() => {
  return (props.links || []).filter(l =>
    matchesCourse(l.course_id) &&
    matchesSearch(l.title, l.lesson_title, l.course_title, l.course_title_kh, l.file_url)
  )
})

const filteredNotes = computed(() => {
  return localNotes.value.filter(n =>
    matchesCourse(n.course_id) &&
    matchesSearch(n.body, n.lesson_title, n.course_title, n.course_title_kh)
  )
})

// Lessons available for the selected course in the "Add Note" form
const noteCourseLessons = computed(() => {
  if (!noteCourseId.value) return props.lessons || []
  return (props.lessons || []).filter(l => Number(l.course_id) === Number(noteCourseId.value))
})

watch(noteCourseLessons, (list) => {
  if (!list.length) {
    noteLessonId.value = ''
    return
  }
  if (!list.some(l => String(l.id) === noteLessonId.value)) {
    noteLessonId.value = String(list[0].id)
  }
}, { immediate: true })

watch(selectedCourseId, (cid) => {
  if (cid !== 'all') {
    noteCourseId.value = cid
  }
})

const totalMaterialsCount = computed(() =>
  filteredVideos.value.length + filteredDocuments.value.length + filteredLinks.value.length
)

const tabs = computed(() => [
  {
    key: 'all' as const,
    label: isKhmer.value ? 'ទាំងអស់' : 'All',
    count: totalMaterialsCount.value + filteredNotes.value.length,
    icon: FolderOpen,
  },
  {
    key: 'videos' as const,
    label: isKhmer.value ? 'វីដេអូមេរៀន' : 'Videos',
    count: filteredVideos.value.length,
    icon: PlayCircle,
  },
  {
    key: 'documents' as const,
    label: isKhmer.value ? 'ឯកសារ & Slides' : 'PDFs & Files',
    count: filteredDocuments.value.length,
    icon: FileText,
  },
  {
    key: 'links' as const,
    label: isKhmer.value ? 'តំណភ្ជាប់' : 'Links',
    count: filteredLinks.value.length,
    icon: Link2,
  },
  {
    key: 'notes' as const,
    label: isKhmer.value ? 'កំណត់ចំណាំ' : 'My Notes',
    count: filteredNotes.value.length,
    icon: StickyNote,
  },
])

const openPreview = (doc: UnifiedDocument) => {
  previewItem.value = {
    title: doc.title,
    subtitle: `${courseName(doc.course_title, doc.course_title_kh)}${doc.subtitle ? ' · ' + doc.subtitle : ''}`,
    url: doc.url,
    downloadUrl: doc.downloadUrl,
    lessonHref: doc.lessonHref,
    kind: doc.kind === 'pdf' ? 'pdf' : 'file',
  }
}

const submitNote = async () => {
  noteFeedback.value = null
  const text = noteBody.value.trim()
  if (!noteLessonId.value) {
    noteFeedback.value = {
      type: 'error',
      text: isKhmer.value ? 'សូមជ្រើសរើសមេរៀនជាមុនសិន។' : 'Please select a lesson first.',
    }
    return
  }
  if (!text) {
    noteFeedback.value = {
      type: 'error',
      text: isKhmer.value ? 'សូមបញ្ចូលខ្លឹមសារកំណត់ចំណាំ។' : 'Please enter your note text.',
    }
    return
  }

  isSavingNote.value = true
  try {
    const res = await fetch(`/student/learn/notes/${noteLessonId.value}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        text,
        timestamp: noteTimestamp.value.trim() || '00:00',
      }),
    })
    const data = await res.json().catch(() => null)
    if (!res.ok || !data?.success) {
      throw new Error(data?.message || `HTTP ${res.status}`)
    }
    if (data.note) {
      localNotes.value.unshift(data.note)
    }
    noteBody.value = ''
    noteTimestamp.value = '00:00'
    showNoteForm.value = false
    noteFeedback.value = {
      type: 'success',
      text: isKhmer.value ? 'បានរក្សាទុកកំណត់ចំណាំទៅ Database ដោយជោគជ័យ!' : 'Note saved successfully!',
    }
  } catch (e: any) {
    noteFeedback.value = {
      type: 'error',
      text: e?.message || (isKhmer.value ? 'មិនអាចរក្សាទុកកំណត់ចំណាំបានទេ។' : 'Could not save note.'),
    }
  } finally {
    isSavingNote.value = false
  }
}

const removeNote = async (note: NoteItem) => {
  if (deletingNoteId.value === note.id) return
  deletingNoteId.value = note.id
  noteFeedback.value = null
  try {
    const res = await fetch(`/student/learn/notes/${note.id}`, {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
        'Accept': 'application/json',
      },
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    localNotes.value = localNotes.value.filter(n => n.id !== note.id)
    noteFeedback.value = {
      type: 'success',
      text: isKhmer.value ? 'បានលុបកំណត់ចំណាំដោយជោគជ័យ។' : 'Note deleted.',
    }
  } catch {
    noteFeedback.value = {
      type: 'error',
      text: isKhmer.value ? 'មិនអាចលុបកំណត់ចំណាំបានទេ។' : 'Could not delete note.',
    }
  } finally {
    deletingNoteId.value = null
  }
}
</script>

<template>
  <StudentLayout
    :title="isKhmer ? 'ឯកសារមេរៀន — Learning Materials' : 'Learning Materials'"
    :breadcrumbs="[
      { label: isKhmer ? 'ផ្ទាំងគ្រប់គ្រង' : 'Dashboard', href: '/student/dashboard' },
      { label: isKhmer ? 'ការសិក្សារបស់ខ្ញុំ' : 'My Learning', href: '/student/my-courses/enrolled' },
      { label: isKhmer ? 'ឯកសារមេរៀន' : 'Learning Materials' }
    ]"
  >
    <div class="space-y-6 max-w-7xl mx-auto pb-14">

      <!-- ================= 1. HERO HEADER & FILTER BAR ================= -->
      <div class="relative overflow-hidden rounded-[24px] bg-gradient-to-br from-white via-white to-indigo-50/45 dark:from-[#1e1f20] dark:via-[#1e1f20] dark:to-indigo-950/25 border border-slate-200/80 dark:border-[#2d2f31] p-5 sm:p-6 shadow-[0_8px_30px_rgba(15,23,42,0.04)] dark:shadow-[0_8px_30px_rgba(0,0,0,0.28)] space-y-4">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-[#6366f1] via-[#8b5cf6] to-[#10b981] opacity-85"></div>
        <div class="pointer-events-none absolute -top-20 -right-20 w-56 h-56 rounded-full bg-indigo-500/8 dark:bg-indigo-500/12 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div class="flex items-start gap-3.5 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#6366f1] to-[#7c3aed] text-white flex items-center justify-center shadow-[0_8px_22px_rgba(99,102,241,0.34)] ring-4 ring-indigo-500/10 dark:ring-indigo-400/15 shrink-0">
              <FolderOpen class="w-6 h-6" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                {{ isKhmer ? 'ឯកសារមេរៀន និងកំណត់ចំណាំ' : 'Learning Materials & Notes' }}
              </h1>
              <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                {{ isKhmer ? 'ប្រមូលផ្តុំវីដេអូមេរៀន ឯកសារ PDF/Slides តំណភ្ជាប់ និងកំណត់ចំណាំផ្ទាល់ខ្លួនពីវគ្គសិក្សាដែលអ្នកបានចុះឈ្មោះ។' : 'All lesson videos, PDFs, slides, reference links, and personal notes from your enrolled courses.' }}
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/70 dark:border-indigo-800/50 text-xs font-bold text-indigo-700 dark:text-indigo-300 tabular-nums">
              <BookOpen class="w-3.5 h-3.5" />
              <span>{{ enrolledCourses.length }} {{ isKhmer ? 'វគ្គសិក្សា' : 'Courses' }}</span>
            </span>
            <button
              v-if="lessons.length > 0"
              type="button"
              @click="activeTab = 'notes'; showNoteForm = true"
              class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs font-bold shadow-[0_4px_14px_rgba(99,102,241,0.3)] transition-all active:scale-95 cursor-pointer"
            >
              <Plus class="w-3.5 h-3.5" />
              <span>{{ isKhmer ? 'កត់ចំណាំថ្មី' : 'New Note' }}</span>
            </button>
          </div>
        </div>

        <!-- Filter & Search Row -->
        <div class="relative pt-3.5 border-t border-slate-100 dark:border-[#2d2f31] flex flex-col md:flex-row md:items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2.5 flex-1">
            <!-- Course Select -->
            <div class="flex items-center gap-2">
              <span class="w-7 h-7 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <Filter class="w-3.5 h-3.5" />
              </span>
              <div class="relative min-w-[210px] max-w-xs">
                <select
                  v-model="selectedCourseId"
                  :aria-label="isKhmer ? 'ជ្រើសរើសវគ្គសិក្សា' : 'Filter by course'"
                  class="w-full appearance-none pl-3.5 pr-9 py-1.5 rounded-full bg-slate-50 dark:bg-[#151618] border border-slate-200/80 dark:border-[#34373a] hover:border-indigo-300 dark:hover:border-indigo-500/60 text-xs font-semibold text-slate-700 dark:text-slate-100 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15 transition-all cursor-pointer"
                >
                  <option value="all" class="bg-white dark:bg-[#1e1f20]">{{ isKhmer ? 'គ្រប់វគ្គសិក្សាទាំងអស់' : 'All Enrolled Courses' }}</option>
                  <option
                    v-for="c in enrolledCourses"
                    :key="c.id"
                    :value="String(c.id)"
                    class="bg-white dark:bg-[#1e1f20]"
                  >
                    {{ courseName(c.title, c.title_kh) }}
                  </option>
                </select>
                <ChevronDown class="w-3.5 h-3.5 text-slate-500 dark:text-slate-300 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              </div>
            </div>

            <!-- Search Input -->
            <div class="relative flex-1 min-w-[200px] max-w-sm">
              <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                v-model="searchQuery"
                type="search"
                :placeholder="isKhmer ? 'ស្វែងរកវីដេអូ ឯកសារ ឬកំណត់ចំណាំ...' : 'Search videos, files, or notes...'"
                class="w-full pl-9 pr-8 py-1.5 rounded-full bg-slate-50 dark:bg-[#151618] border border-slate-200/80 dark:border-[#34373a] focus:border-indigo-400 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 transition-all"
              />
              <button
                v-if="searchQuery"
                type="button"
                @click="searchQuery = ''"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
              >
                <X class="w-3.5 h-3.5" />
              </button>
            </div>
          </div>

          <!-- Category Tabs -->
          <div class="inline-flex flex-wrap items-center gap-1 bg-slate-100/90 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] rounded-2xl p-1">
            <button
              v-for="tab in tabs"
              :key="tab.key"
              type="button"
              @click="activeTab = tab.key"
              :class="[
                activeTab === tab.key
                  ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white shadow-[0_2px_10px_rgba(99,102,241,0.3)]'
                  : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white',
                'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all active:scale-95 cursor-pointer'
              ]"
            >
              <component :is="tab.icon" class="w-3.5 h-3.5 shrink-0" />
              <span>{{ tab.label }}</span>
              <span
                class="px-1.5 py-0.5 rounded-full text-[10px] font-mono tabular-nums"
                :class="activeTab === tab.key ? 'bg-white/20 text-white' : 'bg-slate-200/80 dark:bg-[#25272a] text-slate-600 dark:text-slate-300'"
              >
                {{ tab.count }}
              </span>
            </button>
          </div>
        </div>
      </div>

      <!-- ================= FEEDBACK BANNER ================= -->
      <div
        v-if="noteFeedback"
        role="status"
        class="rounded-2xl px-4 py-3 border flex items-center justify-between gap-3 text-xs font-semibold"
        :class="noteFeedback.type === 'success'
          ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300'
          : 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300'"
      >
        <div class="flex items-center gap-2">
          <CheckCircle2 v-if="noteFeedback.type === 'success'" class="w-4 h-4 shrink-0" />
          <AlertCircle v-else class="w-4 h-4 shrink-0" />
          <span>{{ noteFeedback.text }}</span>
        </div>
        <button type="button" @click="noteFeedback = null" class="opacity-70 hover:opacity-100 cursor-pointer">
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- ================= NO ENROLLED COURSES EMPTY STATE ================= -->
      <div
        v-if="enrolledCourses.length === 0 && localNotes.length === 0"
        class="bg-white dark:bg-[#1e1f20] border border-dashed border-slate-300 dark:border-[#34373a] rounded-[24px] p-12 text-center space-y-4"
      >
        <div class="w-14 h-14 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto">
          <FolderOpen class="w-7 h-7" />
        </div>
        <div class="space-y-1">
          <h2 class="text-base font-bold text-slate-900 dark:text-white">
            {{ isKhmer ? 'មិនទាន់មានឯកសារមេរៀននៅឡើយទេ' : 'No learning materials yet' }}
          </h2>
          <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
            {{ isKhmer ? 'សូមចុះឈ្មោះចូលរៀនវគ្គសិក្សាណាមួយ ដើម្បីមើលវីដេអូ ឯកសារ PDF/Slides និងកត់ត្រាចំណាំផ្ទាល់ខ្លួន។' : 'Enroll in a course to access lesson videos, PDFs, slides, and personal study notes.' }}
          </p>
        </div>
        <Link
          href="/student/browse"
          prefetch
          cache-for="30s"
          class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white text-xs font-bold shadow-sm hover:opacity-95 transition-all"
        >
          <span>{{ isKhmer ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' }}</span>
          <ArrowUpRight class="w-4 h-4" />
        </Link>
      </div>

      <template v-else>
        <!-- ================= 2. VIDEOS SECTION ================= -->
        <section
          v-if="activeTab === 'all' || activeTab === 'videos'"
          class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 sm:p-6 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4"
        >
          <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
            <div class="flex items-center gap-2.5 min-w-0">
              <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <PlayCircle class="w-4 h-4" />
              </span>
              <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'វីដេអូមេរៀន' : 'Lesson Videos' }}
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ isKhmer ? 'ចុចលើមេរៀនណាមួយដើម្បីចូលមើលក្នុងបន្ទប់រៀនភ្លាមៗ' : 'Click any lesson to open it directly in the course player' }}
                </p>
              </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-[#25272a] text-slate-600 dark:text-slate-300 font-mono tabular-nums">
              {{ filteredVideos.length }}
            </span>
          </div>

          <div v-if="filteredVideos.length === 0" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
            {{ isKhmer ? 'មិនមានវីដេអូមេរៀនត្រូវនឹងការស្វែងរកទេ។' : 'No matching lesson videos found.' }}
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <Link
              v-for="v in (activeTab === 'all' ? filteredVideos.slice(0, 6) : filteredVideos)"
              :key="v.id"
              :href="v.lesson_href || `/student/my-courses/${v.course_id}/continue`"
              prefetch
              cache-for="30s"
              class="group rounded-2xl bg-slate-50/70 dark:bg-[#151618] hover:bg-white dark:hover:bg-[#25272a] border border-slate-200/70 dark:border-[#2d2f31] hover:border-indigo-300 dark:hover:border-indigo-500/50 p-4 transition-all hover:shadow-md flex flex-col justify-between gap-3"
            >
              <div class="flex items-start gap-3">
                <div
                  class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                  :class="v.is_completed
                    ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-800/50'
                    : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/70 dark:border-indigo-800/50'"
                >
                  <CheckCircle2 v-if="v.is_completed" class="w-5 h-5" />
                  <PlayCircle v-else class="w-5 h-5" />
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 truncate">
                    {{ courseName(v.course_title, v.course_title_kh) }}
                  </p>
                  <h3 class="text-xs sm:text-[13px] font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 line-clamp-2 mt-0.5 transition-colors">
                    {{ v.title }}
                  </h3>
                </div>
              </div>

              <div class="flex items-center justify-between pt-2.5 border-t border-slate-200/60 dark:border-[#2d2f31] text-[11px]">
                <span class="inline-flex items-center gap-1 text-slate-500 dark:text-slate-400 font-mono tabular-nums">
                  <Clock class="w-3.5 h-3.5" />
                  <span>{{ v.duration || '—' }}</span>
                </span>
                <span
                  class="inline-flex items-center gap-1 font-bold"
                  :class="v.is_completed ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400'"
                >
                  <span>{{ v.is_completed ? (isKhmer ? 'បានបញ្ចប់' : 'Completed') : (isKhmer ? 'ចូលមើល' : 'Watch') }}</span>
                  <ArrowUpRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                </span>
              </div>
            </Link>
          </div>

          <div v-if="activeTab === 'all' && filteredVideos.length > 6" class="text-center pt-1">
            <button
              type="button"
              @click="activeTab = 'videos'"
              class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer"
            >
              {{ isKhmer ? `មើលវីដេអូទាំងអស់ (${filteredVideos.length})` : `View all ${filteredVideos.length} videos` }}
            </button>
          </div>
        </section>

        <!-- ================= 3. DOCUMENTS (PDFs, SLIDES & LESSON RESOURCES) ================= -->
        <section
          v-if="activeTab === 'all' || activeTab === 'documents'"
          class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 sm:p-6 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4"
        >
          <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
            <div class="flex items-center gap-2.5 min-w-0">
              <span class="w-8 h-8 rounded-xl bg-violet-50 dark:bg-violet-950/60 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0">
                <FileText class="w-4 h-4" />
              </span>
              <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'ឯកសារ PDF, Slides និងឯកសារទាញយក' : 'PDFs, Slides & Downloadable Files' }}
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ isKhmer ? 'មើលផ្ទាល់ ឬទាញយកឯកសារមេរៀនពីគ្រូបង្រៀន' : 'Preview or download lecture handouts and resources' }}
                </p>
              </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-[#25272a] text-slate-600 dark:text-slate-300 font-mono tabular-nums">
              {{ filteredDocuments.length }}
            </span>
          </div>

          <div v-if="filteredDocuments.length === 0" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
            {{ isKhmer ? 'មិនទាន់មានឯកសារ PDF ឬ Slides សម្រាប់វគ្គសិក្សាទាំងនេះទេ។' : 'No PDFs, slides, or downloadable files uploaded for these courses yet.' }}
          </div>

          <div v-else class="divide-y divide-slate-100 dark:divide-[#2d2f31]">
            <div
              v-for="doc in filteredDocuments"
              :key="doc.key"
              class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-[#25272a]/50 px-2.5 -mx-2.5 rounded-xl transition-colors"
            >
              <div class="flex items-center gap-3 min-w-0">
                <div
                  class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border"
                  :class="doc.kind === 'pdf'
                    ? 'bg-rose-50 dark:bg-rose-950/50 border-rose-200/70 dark:border-rose-800/50 text-rose-600 dark:text-rose-400'
                    : (doc.kind === 'slide'
                      ? 'bg-amber-50 dark:bg-amber-950/50 border-amber-200/70 dark:border-amber-800/50 text-amber-600 dark:text-amber-400'
                      : 'bg-blue-50 dark:bg-blue-950/50 border-blue-200/70 dark:border-blue-800/50 text-blue-600 dark:text-blue-400')"
                >
                  <Presentation v-if="doc.kind === 'slide'" class="w-5 h-5" />
                  <FileText v-else class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <h3 class="text-xs sm:text-[13px] font-bold text-slate-900 dark:text-white truncate">
                      {{ doc.title }}
                    </h3>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 shrink-0">
                      {{ doc.badge }}
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                    {{ courseName(doc.course_title, doc.course_title_kh) }}
                    <span v-if="doc.subtitle"> · {{ doc.subtitle }}</span>
                    <span v-if="doc.sizeLabel" class="font-mono"> · {{ doc.sizeLabel }}</span>
                  </p>
                </div>
              </div>

              <div class="flex items-center gap-2 shrink-0">
                <button
                  v-if="doc.url"
                  type="button"
                  @click="openPreview(doc)"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-[#25272a] hover:bg-slate-200 dark:hover:bg-[#323539] text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors cursor-pointer"
                >
                  <Eye class="w-3.5 h-3.5" />
                  <span>{{ isKhmer ? 'មើល' : 'Preview' }}</span>
                </button>
                <a
                  v-if="doc.downloadUrl"
                  :href="doc.downloadUrl"
                  download
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition-colors"
                >
                  <Download class="w-3.5 h-3.5" />
                  <span>{{ isKhmer ? 'ទាញយក' : 'Download' }}</span>
                </a>
              </div>
            </div>
          </div>
        </section>

        <!-- ================= 4. EXTERNAL LINKS SECTION ================= -->
        <section
          v-if="(activeTab === 'all' && filteredLinks.length > 0) || activeTab === 'links'"
          class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 sm:p-6 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4"
        >
          <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
            <div class="flex items-center gap-2.5">
              <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <Link2 class="w-4 h-4" />
              </span>
              <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'តំណភ្ជាប់ឯកសារយោង' : 'Reference Links' }}
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ isKhmer ? 'ធនធានសិក្សាបន្ថែមពីគេហទំព័រខាងក្រៅ' : 'Curated external reading and reference links' }}
                </p>
              </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-[#25272a] text-slate-600 dark:text-slate-300 font-mono tabular-nums">
              {{ filteredLinks.length }}
            </span>
          </div>

          <div v-if="filteredLinks.length === 0" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
            {{ isKhmer ? 'មិនទាន់មានតំណភ្ជាប់ឯកសារយោងនៅឡើយទេ។' : 'No external reference links available yet.' }}
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            <a
              v-for="lnk in filteredLinks"
              :key="lnk.id"
              :href="lnk.file_url || '#'"
              target="_blank"
              rel="noopener noreferrer"
              class="group rounded-2xl bg-slate-50/70 dark:bg-[#151618] hover:bg-white dark:hover:bg-[#25272a] border border-slate-200/70 dark:border-[#2d2f31] hover:border-emerald-300 dark:hover:border-emerald-500/50 p-4 transition-all flex items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <p class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 truncate">
                  {{ courseName(lnk.course_title, lnk.course_title_kh) }}
                </p>
                <h3 class="text-xs sm:text-[13px] font-bold text-slate-900 dark:text-white truncate mt-0.5">
                  {{ lnk.title }}
                </h3>
                <p class="text-[11px] text-slate-400 truncate mt-0.5">{{ lnk.file_url }}</p>
              </div>
              <ExternalLink class="w-4 h-4 text-slate-400 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 shrink-0" />
            </a>
          </div>
        </section>

        <!-- ================= 5. PERSONAL NOTES SECTION (CRUD WITH DB) ================= -->
        <section
          v-if="activeTab === 'all' || activeTab === 'notes'"
          class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 sm:p-6 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4"
        >
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
            <div class="flex items-center gap-2.5">
              <span class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                <StickyNote class="w-4 h-4" />
              </span>
              <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'កំណត់ចំណាំផ្ទាល់ខ្លួន' : 'My Study Notes' }}
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ isKhmer ? 'កំណត់ចំណាំដែលរក្សាទុកផ្ទាល់ក្នុង Database សម្រាប់រំលឹកមេរៀនឡើងវិញ' : 'Personal lesson notes synced directly to your database' }}
                </p>
              </div>
            </div>

            <button
              v-if="lessons.length > 0"
              type="button"
              @click="showNoteForm = !showNoteForm"
              class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-xs font-bold transition-all cursor-pointer"
              :class="showNoteForm
                ? 'bg-slate-100 dark:bg-[#25272a] border-slate-200 dark:border-[#34373a] text-slate-700 dark:text-slate-200'
                : 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-200/80 dark:border-indigo-700/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50'"
            >
              <X v-if="showNoteForm" class="w-3.5 h-3.5" />
              <Plus v-else class="w-3.5 h-3.5" />
              <span>{{ showNoteForm ? (isKhmer ? 'បិទ' : 'Close') : (isKhmer ? 'បន្ថែមកំណត់ចំណាំ' : 'Add Note') }}</span>
            </button>
          </div>

          <!-- Inline Add Note Form -->
          <form
            v-if="showNoteForm"
            @submit.prevent="submitNote"
            class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] p-4 space-y-3"
          >
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                  {{ isKhmer ? 'វគ្គសិក្សា' : 'Course' }}
                </label>
                <select
                  v-model="noteCourseId"
                  class="w-full px-3 py-2 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#34373a] text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:border-indigo-500"
                >
                  <option v-for="c in enrolledCourses" :key="c.id" :value="String(c.id)">
                    {{ courseName(c.title, c.title_kh) }}
                  </option>
                </select>
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                  {{ isKhmer ? 'មេរៀន' : 'Lesson' }}
                </label>
                <select
                  v-model="noteLessonId"
                  class="w-full px-3 py-2 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#34373a] text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:border-indigo-500"
                >
                  <option v-for="l in noteCourseLessons" :key="l.id" :value="String(l.id)">
                    {{ l.title }}
                  </option>
                </select>
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                  {{ isKhmer ? 'នាទីវីដេអូ (ស្រេចចិត្ត)' : 'Timestamp (optional)' }}
                </label>
                <input
                  v-model="noteTimestamp"
                  type="text"
                  placeholder="00:00"
                  class="w-full px-3 py-2 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#34373a] text-xs font-mono text-slate-800 dark:text-slate-100 focus:outline-none focus:border-indigo-500"
                />
              </div>
            </div>

            <div>
              <textarea
                v-model="noteBody"
                rows="3"
                maxlength="3000"
                :placeholder="isKhmer ? 'សរសេរកំណត់ចំណាំសំខាន់ៗសម្រាប់មេរៀននេះ...' : 'Write your key takeaways for this lesson...'"
                class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#34373a] text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-indigo-500 resize-none"
              ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2">
              <button
                type="button"
                @click="showNoteForm = false"
                class="px-3.5 py-1.5 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-[#25272a] cursor-pointer"
              >
                {{ isKhmer ? 'បោះបង់' : 'Cancel' }}
              </button>
              <button
                type="submit"
                :disabled="isSavingNote"
                class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white text-xs font-bold shadow-xs disabled:opacity-60 cursor-pointer"
              >
                <Loader2 v-if="isSavingNote" class="w-3.5 h-3.5 animate-spin" />
                <span>{{ isKhmer ? 'រក្សាទុកកំណត់ចំណាំ' : 'Save Note' }}</span>
              </button>
            </div>
          </form>

          <!-- Notes Grid -->
          <div v-if="filteredNotes.length === 0" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
            {{ isKhmer ? 'មិនទាន់មានកំណត់ចំណាំនៅឡើយទេ។ ចុច «បន្ថែមកំណត់ចំណាំ» ដើម្បីចាប់ផ្តើម។' : 'No personal notes yet. Click "Add Note" to create your first note.' }}
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <article
              v-for="n in filteredNotes"
              :key="n.id"
              class="rounded-2xl bg-slate-50/70 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-4 flex flex-col justify-between gap-3"
            >
              <div class="space-y-2">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 truncate">
                      {{ courseName(n.course_title, n.course_title_kh) }}
                    </p>
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white truncate">
                      {{ n.lesson_title || (isKhmer ? 'មេរៀន' : 'Lesson') }}
                    </h3>
                  </div>
                  <span
                    v-if="n.timestamp"
                    class="px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 text-[10px] font-mono font-bold shrink-0"
                  >
                    {{ n.timestamp }}
                  </span>
                </div>
                <p class="text-xs text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">
                  {{ n.body }}
                </p>
              </div>

              <div class="flex items-center justify-between pt-2.5 border-t border-slate-200/60 dark:border-[#2d2f31] text-[11px]">
                <span class="text-slate-400 font-mono">{{ n.saved_at }}</span>
                <div class="flex items-center gap-2">
                  <Link
                    v-if="n.lesson_href"
                    :href="n.lesson_href"
                    prefetch
                    cache-for="30s"
                    class="inline-flex items-center gap-1 font-bold text-indigo-600 dark:text-indigo-400 hover:underline"
                  >
                    <span>{{ isKhmer ? 'បើកមេរៀន' : 'Open Lesson' }}</span>
                    <ArrowUpRight class="w-3.5 h-3.5" />
                  </Link>
                  <button
                    type="button"
                    @click="removeNote(n)"
                    :disabled="deletingNoteId === n.id"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition-colors cursor-pointer disabled:opacity-50"
                    :title="isKhmer ? 'លុបកំណត់ចំណាំ' : 'Delete note'"
                  >
                    <Loader2 v-if="deletingNoteId === n.id" class="w-3.5 h-3.5 animate-spin" />
                    <Trash2 v-else class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            </article>
          </div>
        </section>
      </template>

      <!-- ================= PREVIEW MODAL ================= -->
      <div
        v-if="previewItem"
        class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4"
        @click.self="previewItem = null"
      >
        <div class="w-full max-w-4xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] rounded-[24px] shadow-2xl overflow-hidden flex flex-col max-h-[88vh]">
          <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-100 dark:border-[#2d2f31]">
            <div class="min-w-0">
              <h3 class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ previewItem.title }}</h3>
              <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ previewItem.subtitle }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <a
                v-if="previewItem.downloadUrl"
                :href="previewItem.downloadUrl"
                download
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold"
              >
                <Download class="w-3.5 h-3.5" />
                <span>{{ isKhmer ? 'ទាញយក' : 'Download' }}</span>
              </a>
              <button
                type="button"
                @click="previewItem = null"
                class="w-8 h-8 rounded-full bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 flex items-center justify-center hover:bg-slate-200 dark:hover:bg-[#323539] cursor-pointer"
              >
                <X class="w-4 h-4" />
              </button>
            </div>
          </div>
          <div class="flex-1 bg-slate-100 dark:bg-[#131314] min-h-[60vh]">
            <iframe
              v-if="previewItem.url && previewItem.kind === 'pdf'"
              :src="previewItem.url"
              class="w-full h-[68vh] border-0"
              :title="previewItem.title"
            ></iframe>
            <div v-else class="h-[40vh] flex flex-col items-center justify-center text-center p-8 space-y-3">
              <FileText class="w-10 h-10 text-indigo-500" />
              <p class="text-xs text-slate-600 dark:text-slate-300">
                {{ isKhmer ? 'ឯកសារនេះមិនអាចបង្ហាញផ្ទាល់ក្នុងផ្ទាំងនេះបានទេ សូមចុចប៊ូតុងទាញយកខាងលើ។' : 'This file format cannot be previewed inline. Use the Download button above.' }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
