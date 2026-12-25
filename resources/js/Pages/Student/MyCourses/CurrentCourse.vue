<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import LessonHeader from '@/Components/LessonPlayer/LessonHeader.vue'
import LessonHero from '@/Components/LessonPlayer/LessonHero.vue'
import LessonTabs from '@/Components/LessonPlayer/LessonTabs.vue'
import CourseContentSidebar from '@/Components/LessonPlayer/CourseContentSidebar.vue'
import StickyActionBar from '@/Components/LessonPlayer/StickyActionBar.vue'
import LessonSkeleton from '@/Components/LessonPlayer/LessonSkeleton.vue'
import MessengerPillInput from '@/Components/Common/MessengerPillInput.vue'
import { useLanguage } from '@/Services/i18n'
import { useLearningSession } from '@/Services/useLearningSession'
import {
  AlertCircle,
  ArrowRight,
  Bookmark,
  BookmarkPlus,
  BookOpen,
  CheckCircle2,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Clock,
  Download,
  FileText,
  Flag,
  FolderOpen,
  GraduationCap,
  ImagePlus,
  Lightbulb,
  Link2,
  Maximize,
  MessageSquare,
  Minimize,
  MoreHorizontal,
  Pause,
  Pencil,
  PictureInPicture2,
  Play,
  RectangleHorizontal,
  RefreshCw,
  RotateCcw,
  RotateCw,
  Send,
  Share2,
  Sparkles,
  ThumbsUp,
  Trash2,
  Upload,
  Volume1,
  Volume2,
  VolumeX,
  X,
  ArrowLeft,
} from 'lucide-vue-next'
import { marked } from 'marked'
import hljs from 'highlight.js'
import 'highlight.js/styles/github-dark.css'

interface LessonItem {
  id: number | string
  module_id?: number
  course_id?: number
  title: string
  kh_title?: string
  type?: string
  video_url?: string | null
  file_url?: string | null
  duration_seconds: number
  duration_formatted?: string
  order?: number
  global_index?: number
  watched_seconds: number
  percent: number
  is_completed: boolean
  is_locked: boolean
  completed_at?: string | null
  summary?: string | null
  objectives?: string[] | null
  content?: string | null
  thumbnail?: string | null
  preview_url?: string | null
  video_provider?: string | null
}

interface ChapterItem {
  id: number
  title: string
  kh_title?: string
  progress: string
  completed_count?: number
  total_count?: number
  is_locked?: boolean
  expanded?: boolean
  lessons: LessonItem[]
}

const props = defineProps<{
  course: {
    id: number
    title: string
    title_kh?: string
    code?: string
    description?: string
    thumbnail?: string
    teacher_id?: number
    major?: string | null
    major_kh?: string | null
    subject?: string | null
    subject_kh?: string | null
    total_duration_seconds?: number
  }
  currentLesson: LessonItem
  chapters: ChapterItem[]
  breadcrumbs?: Array<{ label: string; href?: string }>
  studentFirstName?: string
  teacherName?: string
  teacherNameKh?: string
  overallProgress?: number
  completedLessonsCount?: number
  totalLessonsCount?: number
  resources?: Array<any>
  assessments?: Array<{
    id: number
    title: string
    title_kh?: string
    type: string
    time_limit_minutes?: number | null
    passing_score?: number | null
    href: string
  }>
  comments?: Array<any>
  discussionCounts?: {
    all: number
    unanswered: number
    answered: number
    mine: number
  }
  courseTeacherId?: number
  completionAction?: {
    type: string
    label: string
    can_complete: boolean
    reason_key?: string | null
    reason?: string
    next_url?: string
  }
  completionRequirements?: {
    has_video: boolean
    duration_seconds: number
    watched_seconds: number
    watched_percent: number
    watch_required_percent: number
    required_seconds: number
    watch_satisfied: boolean
    assessments: Array<{
      id: number
      quiz_id: number
      title: string
      type: string
      is_assignment: boolean
      passing_score: number
      satisfied: boolean
      href: string
    }>
    assessments_satisfied: boolean
    can_complete: boolean
    reason_key?: string | null
    reason?: string | null
  }
  lessonEngagement?: {
    likes_count: number
    liked_by_me: boolean
    bookmarked_by_me: boolean
    enrolled_count: number
    instructor_avatar?: string | null
  }
  canManageThumbnail?: boolean
  currentUserId?: number
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const localizedBreadcrumbs = computed(() => {
  const courseTitle = isKm.value
    ? (props.course.title_kh || props.course.title)
    : props.course.title
  return [
    { label: isKm.value ? 'ការសិក្សារបស់ខ្ញុំ' : 'My Learning', href: '/student/my-courses/enrolled' },
    { label: isKm.value ? 'វគ្គសិក្សាបច្ចុប្បន្ន' : 'Current Courses', href: '/student/my-courses/enrolled' },
    { label: courseTitle, href: `/student/courses/${props.course.id}/overview` },
  ]
})

const prefetchLessonById = (lessonId?: number | string | null) => {
  if (!lessonId || !props.course?.id) return
  try {
    router.prefetch(`/student/my-courses/${props.course.id}/lessons/${lessonId}`, { method: 'get' }, { cacheFor: '3m' })
  } catch {
    // ignore if prefetch unavailable
  }
}

// Active tab state (respects initial ?tab= query parameter; defaults to 'content' so students see lesson content first)
const getInitialTab = (): 'overview' | 'content' | 'resources' | 'assessments' | 'discussion' => {
  if (typeof window !== 'undefined') {
    const p = new URLSearchParams(window.location.search).get('tab')
    if (p && ['overview', 'content', 'resources', 'assessments', 'discussion'].includes(p)) {
      return p as any
    }
  }
  return 'content'
}
const activeTab = ref<'overview' | 'content' | 'resources' | 'assessments' | 'discussion'>(getInitialTab())
const showStickyBar = ref(false)
const inlineActionBarRef = ref<HTMLElement | null>(null)
const isInlineBarVisible = ref(false)
const readingPercent = ref(0)
const justCompleted = ref(false)
const isSwitchingLesson = ref(false)
let inlineBarObserver: IntersectionObserver | null = null

const scrollToLessonContent = () => {
  if (typeof document === 'undefined') return
  const el = document.getElementById('lesson-content-section')
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

const handlePageScroll = () => {
  if (typeof window === 'undefined' || typeof document === 'undefined') return
  const docHeight = document.documentElement.scrollHeight - window.innerHeight
  if (docHeight <= 120) {
    readingPercent.value = 100
    showStickyBar.value = false
    return
  }
  const pct = Math.min(100, Math.max(0, (window.scrollY / docHeight) * 100))
  readingPercent.value = pct
  // Never show sticky bar when the inline bottom action bar is already visible on screen
  showStickyBar.value = !isInlineBarVisible.value && window.scrollY > 300
}

let removeInertiaStart: (() => void) | null = null
let removeInertiaFinish: (() => void) | null = null

onMounted(() => {
  if (typeof window !== 'undefined') {
    window.addEventListener('scroll', handlePageScroll, { passive: true })
    if ('IntersectionObserver' in window && inlineActionBarRef.value) {
      inlineBarObserver = new IntersectionObserver(
        (entries) => {
          isInlineBarVisible.value = Boolean(entries[0]?.isIntersecting)
          handlePageScroll()
        },
        { threshold: 0.05 }
      )
      inlineBarObserver.observe(inlineActionBarRef.value)
    }
    handlePageScroll()
    removeInertiaStart = router.on('start', (e: any) => {
      if (!e?.detail?.visit?.prefetch && String(e?.detail?.visit?.url || '').includes('/lessons/')) {
        isSwitchingLesson.value = true
      }
    })
    removeInertiaFinish = router.on('finish', () => {
      isSwitchingLesson.value = false
    })
    router.on('error', () => { isSwitchingLesson.value = false })
    router.on('cancel', () => { isSwitchingLesson.value = false })

    // Proactively warm up adjacent unlocked lessons so Previous/Next feels instant (0ms)
    window.setTimeout(() => {
      if (previousLessonItem.value) {
        prefetchLessonById(previousLessonItem.value.id)
      }
      if (nextLessonItem.value && !nextLessonItem.value.is_locked) {
        prefetchLessonById(nextLessonItem.value.id)
      }
    }, 180)
  }
})

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('scroll', handlePageScroll)
  }
  if (inlineBarObserver) {
    inlineBarObserver.disconnect()
    inlineBarObserver = null
  }
  if (removeInertiaStart) removeInertiaStart()
  if (removeInertiaFinish) removeInertiaFinish()
})
const isVideoPlaying = ref(false)
const videoSpeed = ref<'0.5x' | '0.75x' | '1x' | '1.25x' | '1.5x' | '1.75x' | '2x'>('1x')
const speedOptions: Array<'0.5x' | '0.75x' | '1x' | '1.25x' | '1.5x' | '1.75x' | '2x'> = ['0.5x', '0.75x', '1x', '1.25x', '1.5x', '1.75x', '2x']
const showSpeedMenu = ref(false)
const isMuted = ref(false)
const videoVolume = ref(1)
const isFullscreen = ref(false)
const isTheaterMode = ref(false)
const isPipActive = ref(false)
const isMiniPlayer = ref(false)
const isBuffering = ref(false)
const bufferedPercent = ref(0)
const showControlsOverlay = ref(true)
const centerFeedbackText = ref<string | null>(null)
let controlsHideTimer: any = null
let centerFeedbackTimer: any = null
const videoPlayerContainer = ref<HTMLElement | null>(null)
const html5VideoRef = ref<HTMLVideoElement | null>(null)

const triggerCenterFeedback = (label: string) => {
  centerFeedbackText.value = label
  if (centerFeedbackTimer) clearTimeout(centerFeedbackTimer)
  centerFeedbackTimer = setTimeout(() => {
    centerFeedbackText.value = null
  }, 700)
}

const revealControlsTemporarily = () => {
  showControlsOverlay.value = true
  if (controlsHideTimer) clearTimeout(controlsHideTimer)
  if (isVideoPlaying.value) {
    controlsHideTimer = setTimeout(() => {
      if (isVideoPlaying.value && !showSpeedMenu.value) {
        showControlsOverlay.value = false
      }
    }, 2600)
  }
}

const skipBySeconds = (delta: number) => {
  const el = html5VideoRef.value
  const dur = currentDuration.value || (el?.duration && Number.isFinite(el.duration) ? el.duration : 0)
  const base = el ? el.currentTime : currentSeconds.value
  const target = Math.max(0, Math.min(dur || base + delta, base + delta))
  hasMediaActivity.value = true
  currentSeconds.value = target
  if (el) el.currentTime = target
  if (target > maxWatchedSeconds.value) maxWatchedSeconds.value = target
  saveVideoProgress(target)
  triggerCenterFeedback(delta > 0 ? `+${delta}s` : `${delta}s`)
  revealControlsTemporarily()
}

const setVideoVolume = (val: number) => {
  const clamped = Math.max(0, Math.min(1, val))
  videoVolume.value = clamped
  isMuted.value = clamped === 0
  if (html5VideoRef.value) {
    html5VideoRef.value.volume = clamped
    html5VideoRef.value.muted = clamped === 0
  }
}

const toggleMute = () => {
  if (isMuted.value || videoVolume.value === 0) {
    isMuted.value = false
    if (videoVolume.value === 0) videoVolume.value = 0.8
    if (html5VideoRef.value) {
      html5VideoRef.value.muted = false
      html5VideoRef.value.volume = videoVolume.value
    }
    triggerCenterFeedback(isKm.value ? 'បើកសំឡេង' : 'Unmuted')
  } else {
    isMuted.value = true
    if (html5VideoRef.value) html5VideoRef.value.muted = true
    triggerCenterFeedback(isKm.value ? 'បិទសំឡេង' : 'Muted')
  }
}

const selectPlaybackSpeed = (spd: '0.5x' | '0.75x' | '1x' | '1.25x' | '1.5x' | '1.75x' | '2x') => {
  videoSpeed.value = spd
  showSpeedMenu.value = false
  triggerCenterFeedback(spd)
}

const dockFromMiniPlayer = () => {
  isMiniPlayer.value = false
  if (typeof document !== 'undefined' && !(document as any).pictureInPictureElement) {
    isPipActive.value = false
  }
}

const togglePictureInPicture = async () => {
  if (typeof document === 'undefined') return

  // 1. If floating in-page Mini-Player is active, dock it back cleanly
  if (isMiniPlayer.value) {
    dockFromMiniPlayer()
    triggerCenterFeedback(isKm.value ? 'អេក្រង់ធំ' : 'Docked')
    return
  }

  const el = html5VideoRef.value as any

  // 2. If native browser PiP is already active, exit it
  try {
    if ((document as any).pictureInPictureElement) {
      await (document as any).exitPictureInPicture()
      isPipActive.value = false
      return
    }
    if (el && el.webkitPresentationMode === 'picture-in-picture' && typeof el.webkitSetPresentationMode === 'function') {
      el.webkitSetPresentationMode('inline')
      isPipActive.value = false
      return
    }
  } catch {
    isPipActive.value = false
  }

  // 3. Try native OS Picture-in-Picture first (Chrome / Edge / Safari / Brave)
  if (el && videoProvider.value === 'mp4') {
    try {
      el.disablePictureInPicture = false
      // Ensure metadata is loaded before requesting native PiP (avoids InvalidStateError)
      if (el.readyState < 1) {
        await el.play().catch(() => {})
      }
      if ((document as any).pictureInPictureEnabled && typeof el.requestPictureInPicture === 'function') {
        await el.requestPictureInPicture()
        isPipActive.value = true
        isMiniPlayer.value = false
        triggerCenterFeedback('PiP')
        return
      }
      if (typeof el.webkitSetPresentationMode === 'function') {
        el.webkitSetPresentationMode('picture-in-picture')
        isPipActive.value = true
        isMiniPlayer.value = false
        triggerCenterFeedback('PiP')
        return
      }
    } catch {
      // Native PiP blocked/unavailable in this browser — fall through to guaranteed Mini-Player
    }
  }

  // 4. Guaranteed universal fallback: YouTube-style Floating Mini-Player (works in EVERY browser)
  isMiniPlayer.value = true
  isPipActive.value = true
  triggerQuickToast(isKm.value ? 'បានបើកអេក្រង់តូច (Mini-Player)' : 'Mini-Player active')
}

const toggleFullscreenPlayer = async () => {
  const container = videoPlayerContainer.value as any
  if (!container || typeof document === 'undefined') return
  try {
    if (!document.fullscreenElement) {
      await (container.requestFullscreen?.() || html5VideoRef.value?.requestFullscreen?.())
      isFullscreen.value = true
    } else {
      await document.exitFullscreen()
      isFullscreen.value = false
    }
  } catch {
    // ignore
  }
}

const jumpToNoteAtCurrentTime = () => {
  activeTab.value = 'discussion'
  nextTick(() => {
    insertCurrentVideoTime()
    focusComposer()
  })
}

const updateBufferedRange = () => {
  const el = html5VideoRef.value
  if (!el || !el.duration || !Number.isFinite(el.duration) || el.buffered.length === 0) return
  try {
    const end = el.buffered.end(el.buffered.length - 1)
    bufferedPercent.value = Math.min(100, Math.round((end / el.duration) * 100))
  } catch {
    // ignore
  }
}

const watchedMilestonePercent = computed(() => {
  const dur = currentDuration.value || 1
  const watched = Math.max(currentSeconds.value, maxWatchedSeconds.value, props.currentLesson?.watched_seconds || 0)
  return Math.min(100, Math.round((watched / dur) * 100))
})

// ─── YouTube-Style Action Bar & Custom Lesson Thumbnail State ───
const localLikesCount = ref(props.lessonEngagement?.likes_count ?? 0)
const localLikedByMe = ref(Boolean(props.lessonEngagement?.liked_by_me))
const localBookmarkedByMe = ref(Boolean(props.lessonEngagement?.bookmarked_by_me))
const isTogglingLike = ref(false)
const isTogglingBookmark = ref(false)
const showMoreActionsMenu = ref(false)
const hasStartedVideoOnce = ref(false)

const localLessonThumbnail = ref<string | null>(props.currentLesson?.thumbnail || null)
const showThumbnailModal = ref(false)
const thumbnailInputMode = ref<'upload' | 'url'>('upload')
const thumbnailUrlInput = ref('')
const thumbnailPreviewData = ref<string | null>(null)
const isSavingThumbnail = ref(false)
const thumbnailError = ref<string | null>(null)
const thumbnailFileInputRef = ref<HTMLInputElement | null>(null)

const activePosterUrl = computed(() => localLessonThumbnail.value || props.course.thumbnail || null)

const instructorInitials = computed(() => {
  const name = (isKm.value ? (props.teacherNameKh || teacherDisplay.value) : teacherDisplay.value) || 'SP'
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  return name.slice(0, 2).toUpperCase()
})

watch(() => props.lessonEngagement, (next) => {
  if (!next) return
  localLikesCount.value = next.likes_count ?? 0
  localLikedByMe.value = Boolean(next.liked_by_me)
  localBookmarkedByMe.value = Boolean(next.bookmarked_by_me)
})

const triggerQuickToast = (msg: string, type: 'success' | 'warning' | 'error' = 'success') => {
  toastType.value = type
  toastMessage.value = msg
  showToast.value = true
  setTimeout(() => { showToast.value = false }, 3200)
}

const toggleLessonLike = async () => {
  if (!props.currentLesson?.id || isTogglingLike.value) return
  const prevLiked = localLikedByMe.value
  const prevCount = localLikesCount.value
  localLikedByMe.value = !prevLiked
  localLikesCount.value = Math.max(0, prevCount + (prevLiked ? -1 : 1))
  isTogglingLike.value = true

  try {
    const res = await fetch(`/student/lessons/${props.currentLesson.id}/like`, {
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
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const data = await res.json()
    if (data.ok) {
      localLikedByMe.value = Boolean(data.liked)
      localLikesCount.value = Number(data.likes_count ?? localLikesCount.value)
    }
  } catch {
    localLikedByMe.value = prevLiked
    localLikesCount.value = prevCount
  } finally {
    isTogglingLike.value = false
  }
}

const toggleLessonBookmark = async () => {
  if (!props.currentLesson?.id || isTogglingBookmark.value) return
  const prev = localBookmarkedByMe.value
  localBookmarkedByMe.value = !prev
  isTogglingBookmark.value = true

  try {
    const res = await fetch(`/student/lessons/${props.currentLesson.id}/bookmark`, {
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
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const data = await res.json()
    if (data.ok) {
      localBookmarkedByMe.value = Boolean(data.bookmarked)
      triggerQuickToast(
        localBookmarkedByMe.value
          ? (isKm.value ? 'បានរក្សាទុកមេរៀននេះ!' : 'Lesson saved to bookmarks!')
          : (isKm.value ? 'បានដកចេញពីបញ្ជីរក្សាទុក' : 'Removed from bookmarks')
      )
    }
  } catch {
    localBookmarkedByMe.value = prev
  } finally {
    isTogglingBookmark.value = false
  }
}

const shareCurrentLesson = async () => {
  if (typeof window === 'undefined') return
  const url = window.location.href
  const title = isKm.value ? (props.currentLesson?.kh_title || props.currentLesson?.title || '') : (props.currentLesson?.title || '')
  try {
    if (navigator.share) {
      await navigator.share({ title, url })
      return
    }
    await navigator.clipboard.writeText(url)
    triggerQuickToast(isKm.value ? 'បានចម្លងតំណមេរៀនរួចរាល់!' : 'Lesson link copied!')
  } catch {
    triggerQuickToast(isKm.value ? 'បានចម្លងតំណមេរៀន!' : 'Link copied!')
  }
}

const openThumbnailModal = () => {
  thumbnailError.value = null
  thumbnailPreviewData.value = localLessonThumbnail.value
  thumbnailUrlInput.value = localLessonThumbnail.value && !localLessonThumbnail.value.startsWith('data:')
    ? localLessonThumbnail.value
    : ''
  showThumbnailModal.value = true
}

const compressImageFileToDataUri = (file: File): Promise<string> => {
  return new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.onerror = () => reject(new Error('Failed to read image file'))
    reader.onload = () => {
      const img = new Image()
      img.onerror = () => reject(new Error('Invalid image'))
      img.onload = () => {
        const maxW = 1280
        const maxH = 720
        let { width, height } = img
        const ratio = Math.min(maxW / width, maxH / height, 1)
        width = Math.round(width * ratio)
        height = Math.round(height * ratio)
        const canvas = document.createElement('canvas')
        canvas.width = width
        canvas.height = height
        const ctx = canvas.getContext('2d')
        if (!ctx) return reject(new Error('Canvas unavailable'))
        ctx.drawImage(img, 0, 0, width, height)
        resolve(canvas.toDataURL('image/jpeg', 0.84))
      }
      img.src = String(reader.result || '')
    }
    reader.readAsDataURL(file)
  })
}

const handleThumbnailFileChange = async (e: Event) => {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  thumbnailError.value = null
  if (!file.type.startsWith('image/')) {
    thumbnailError.value = isKm.value ? 'សូមជ្រើសរើសឯកសាររូបភាព (JPG, PNG, WEBP)។' : 'Please select an image file (JPG, PNG, WEBP).'
    return
  }
  try {
    thumbnailPreviewData.value = await compressImageFileToDataUri(file)
  } catch {
    thumbnailError.value = isKm.value ? 'មិនអាចអានរូបភាពនេះបានទេ។' : 'Could not process this image.'
  }
}

const saveLessonThumbnail = async (remove = false) => {
  if (!props.currentLesson?.id || isSavingThumbnail.value) return
  thumbnailError.value = null
  const bodyPayload: Record<string, any> = {}

  if (remove) {
    bodyPayload.remove = true
  } else if (thumbnailInputMode.value === 'url') {
    const u = thumbnailUrlInput.value.trim()
    if (!u || (!u.startsWith('http://') && !u.startsWith('https://'))) {
      thumbnailError.value = isKm.value ? 'សូមបញ្ចូលតំណរូបភាព https:// ត្រឹមត្រូវ។' : 'Please enter a valid https:// image URL.'
      return
    }
    bodyPayload.thumbnail_url = u
  } else {
    if (!thumbnailPreviewData.value) {
      thumbnailError.value = isKm.value ? 'សូមជ្រើសរើសរូបភាពជាមុនសិន។' : 'Please select an image first.'
      return
    }
    if (thumbnailPreviewData.value.startsWith('data:image/')) {
      bodyPayload.thumbnail_data = thumbnailPreviewData.value
    } else {
      bodyPayload.thumbnail_url = thumbnailPreviewData.value
    }
  }

  isSavingThumbnail.value = true
  try {
    const res = await fetch(`/student/lessons/${props.currentLesson.id}/thumbnail`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: JSON.stringify(bodyPayload),
    })
    const data = await res.json().catch(() => ({}))
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Failed to save thumbnail')
    }
    localLessonThumbnail.value = data.thumbnail || null
    showThumbnailModal.value = false
    triggerQuickToast(
      remove
        ? (isKm.value ? 'បានត្រឡប់ទៅរូបភាពដើមវិញ!' : 'Thumbnail reset to default!')
        : (isKm.value ? 'បានរក្សាទុករូបភាព Thumbnail ដោយជោគជ័យ!' : 'Lesson thumbnail updated!')
    )
  } catch (err: any) {
    thumbnailError.value = err?.message || (isKm.value ? 'រក្សាទុកមិនបានជោគជ័យទេ។' : 'Could not save thumbnail.')
  } finally {
    isSavingThumbnail.value = false
  }
}

// YouTube-style Hover to Play Preview State
const isHoveringVideo = ref(false)
const isPreviewMode = ref(false)
const isLockedPlay = ref(false)
const scrubHoverPercent = ref<number | null>(null)
const scrubHoverTime = ref('')
const codeSnippetStep = ref(0)
let codeAnimationTimer: any = null

// Current Playback State
const currentDuration = ref(props.currentLesson?.duration_seconds || 0)
const currentSeconds = ref(props.currentLesson?.watched_seconds || 0)
const maxWatchedSeconds = ref(props.currentLesson?.watched_seconds || 0)

// Progress & Completion State
const localProgressPercent = ref(props.overallProgress ?? 0)
const localCompletedCount = ref(props.completedLessonsCount ?? 0)
const isLessonCompletedLocally = ref(props.currentLesson?.is_completed || false)
const localRequirements = ref(props.completionRequirements || null)
const completionError = ref<string | null>(null)
const hasMediaActivity = ref(false)

// Toast & Error State
const showToast = ref(false)
const toastMessage = ref('')
const toastType = ref<'success' | 'warning' | 'error'>('success')
const showRetryProgress = ref(false)
const isSavingProgress = ref(false)
const isCompleting = ref(false)
const videoPlaybackError = ref(false)

const actualDurationSeconds = ref(0)

const normalizedPrimaryVideoUrl = computed(() => {
  const raw = (props.currentLesson?.video_url || '').trim()
  if (!raw) return ''
  if (raw.startsWith('http://') && typeof window !== 'undefined' && window.location.protocol === 'https:') {
    return raw.replace(/^http:\/\//i, 'https://')
  }
  if (raw.startsWith('http') || raw.startsWith('data:') || raw.startsWith('/')) {
    return raw
  }
  if (raw.startsWith('uploads/') || raw.startsWith('storage/')) {
    return `/${raw}`
  }
  return `/storage/${raw}`
})

const activeMp4Url = computed(() => normalizedPrimaryVideoUrl.value)

const handleVideoError = () => {
  videoPlaybackError.value = true
}

const retryVideoPlayback = () => {
  videoPlaybackError.value = false
  nextTick(() => {
    if (html5VideoRef.value && activeMp4Url.value) {
      html5VideoRef.value.load()
      html5VideoRef.value.play().catch(() => {})
    }
  })
}

// Teacher Display Name
const teacherDisplay = computed(() => {
  const t = (props.teacherName || '').trim()
  if (!t || t.toLowerCase().includes('@')) {
    return 'Instructor'
  }
  return t
})

// Chapters local reactive state (with auto-expand for active chapter)
const buildLocalChapters = (incoming: ChapterItem[], previous: ChapterItem[] = []): ChapterItem[] => {
  const expandedMap = new Map(previous.map(c => [c.id, c.expanded]))
  return (incoming || []).map(c => ({
    ...c,
    lessons: c.lessons || [],
    expanded: expandedMap.has(c.id)
      ? Boolean(expandedMap.get(c.id))
      : (Array.isArray(c.lessons) && !!props.currentLesson && c.lessons.some(l => l.id === props.currentLesson?.id))
  }))
}

const localChapters = ref<ChapterItem[]>(buildLocalChapters(props.chapters || []))

watch(() => props.chapters, (newChapters) => {
  localChapters.value = buildLocalChapters(newChapters || [], localChapters.value)
  if (props.currentLesson) {
    const activeChapter = localChapters.value.find(c => (c.lessons || []).some(l => l.id === props.currentLesson?.id))
    if (activeChapter) activeChapter.expanded = true
  }
}, { deep: false })

watch(() => props.overallProgress, (val) => {
  if (typeof val === 'number') localProgressPercent.value = val
})

watch(() => props.completedLessonsCount, (val) => {
  if (typeof val === 'number') localCompletedCount.value = val
})

watch(() => props.completionRequirements, (val) => {
  localRequirements.value = val || null
}, { deep: false })

// Watch for prop updates when switching lessons via Inertia
watch(() => props.currentLesson, (newLesson) => {
  if (newLesson) {
    currentDuration.value = newLesson.duration_seconds || 0
    currentSeconds.value = newLesson.watched_seconds || 0
    maxWatchedSeconds.value = newLesson.watched_seconds || 0
    actualDurationSeconds.value = 0
    isLessonCompletedLocally.value = newLesson.is_completed || false
    localRequirements.value = props.completionRequirements || null
    completionError.value = null
    hasMediaActivity.value = false
    justCompleted.value = false
    isVideoPlaying.value = false
    isLockedPlay.value = false
    isPreviewMode.value = false
    videoPlaybackError.value = false
    hasStartedVideoOnce.value = false
    localLessonThumbnail.value = newLesson.thumbnail || null

    // Auto expand the chapter containing this lesson
    localChapters.value.forEach(c => {
      if (Array.isArray(c.lessons) && c.lessons.some(l => l.id === newLesson.id)) {
        c.expanded = true
      }
    })

    nextTick(() => {
      const el = document.getElementById(`sidebar-lesson-${newLesson.id}`)
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
      }
    })
  }
}, { immediate: true })

// Time formatting helpers (Clamped to avoid exceeding duration e.g. 60:00 / 10:00)
const formatSeconds = (sec: number) => {
  const s = Math.floor(Math.max(0, sec))
  const m = Math.floor(s / 60)
  const remainder = s % 60
  return `${m.toString().padStart(2, '0')}:${remainder.toString().padStart(2, '0')}`
}

const currentWatchedFormatted = computed(() => {
  const safeSec = Math.min(currentSeconds.value, currentDuration.value)
  return formatSeconds(safeSec)
})
const currentDurationFormatted = computed(() => formatSeconds(currentDuration.value))

const displayDurationSeconds = computed(() => {
  if (actualDurationSeconds.value > 0) return actualDurationSeconds.value
  return Number(props.currentLesson?.duration_seconds || 0)
})

const displayDurationFormatted = computed(() => {
  if (displayDurationSeconds.value > 0) return formatSeconds(displayDurationSeconds.value)
  return props.currentLesson?.duration_formatted || ''
})

const progressFillPercentage = computed(() => {
  if (currentDuration.value <= 0) return 0
  const safeSec = Math.min(currentSeconds.value, currentDuration.value)
  return Math.min(100, Math.round((safeSec / currentDuration.value) * 100))
})

// Video Provider Detection
const videoProvider = computed<'youtube' | 'vimeo' | 'mp4' | 'none'>(() => {
  const url = props.currentLesson?.video_url?.trim()
  if (!url) return 'none'
  if (props.currentLesson?.video_provider) {
    return props.currentLesson.video_provider as any
  }
  if (url.includes('youtube.com') || url.includes('youtu.be')) return 'youtube'
  if (url.includes('vimeo.com')) return 'vimeo'
  return 'mp4'
})

const learningActivityType = computed(() => {
  const lessonType = String(props.currentLesson?.type || '').toLowerCase()
  return /pdf|document/.test(lessonType) ? 'document' as const : 'lesson' as const
})
const learningSessionEnabled = computed(() => activeTab.value !== 'discussion')
const learningSessionPlaying = computed(() => videoProvider.value !== 'none' && isVideoPlaying.value && !isBuffering.value)
const learningSession = useLearningSession({
  courseId: () => props.course.id,
  lessonId: () => Number(props.currentLesson?.id || 0) || null,
  activityType: learningActivityType,
  enabled: learningSessionEnabled,
  playing: learningSessionPlaying,
  requiresPlayback: computed(() => videoProvider.value !== 'none'),
})

const youtubeEmbedUrl = computed(() => {
  const url = props.currentLesson?.video_url || ''
  let videoId = ''
  if (url.includes('v=')) {
    videoId = url.split('v=')[1]?.split('&')[0]
  } else if (url.includes('youtu.be/')) {
    videoId = url.split('youtu.be/')[1]?.split('?')[0]
  }
  return videoId ? `https://www.youtube.com/embed/${videoId}?enablejsapi=1&start=${Math.floor(currentSeconds.value)}` : url
})

// ─── YouTube-Style Hover to Play Preview Handlers ───
const handleVideoMouseEnter = () => {
  isHoveringVideo.value = true
  revealControlsTemporarily()
}

const handleVideoMouseLeave = () => {
  isHoveringVideo.value = false
  scrubHoverPercent.value = null
  showSpeedMenu.value = false
  if (isVideoPlaying.value) {
    showControlsOverlay.value = false
  }
}

const handleScrubberMouseMove = (e: MouseEvent) => {
  const scrubBar = e.currentTarget as HTMLElement
  if (!scrubBar) return
  const rect = scrubBar.getBoundingClientRect()
  const clickX = e.clientX - rect.left
  const pct = Math.max(0, Math.min(1, clickX / rect.width))
  scrubHoverPercent.value = pct * 100
  scrubHoverTime.value = formatSeconds(pct * currentDuration.value)
}

watch(isVideoPlaying, (playing) => {
  if (playing) {
    if (codeAnimationTimer) clearInterval(codeAnimationTimer)
    codeAnimationTimer = setInterval(() => {
      codeSnippetStep.value = (codeSnippetStep.value + 1) % 5
    }, 1200)
  } else {
    if (codeAnimationTimer) clearInterval(codeAnimationTimer)
  }
})

// ─── Video Progress Tracking API (Monotonic, Backoff Retry, CSRF Handled) ───
let progressTimer: any = null
let retryTimer: any = null
const consecutiveFailures = ref(0)
const lastFailedPayload = ref<{ seconds: number; duration: number } | null>(null)

const getCsrfToken = () => {
  return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
}

const saveVideoProgress = async (secondsToSend: number, isBeacon = false, isRetry = false) => {
  if (!props.currentLesson?.id) return

  // If lesson has no video or already completed & ended, suppress errors
  const isAlreadyCompleted = isLessonCompletedLocally.value && currentSeconds.value >= currentDuration.value

  const safeDuration = Math.max(1, Math.floor(currentDuration.value || 600))
  // Client clamp position to [0, duration]
  const safeSeconds = Math.max(0, Math.min(Math.floor(secondsToSend), safeDuration))

  // Merely opening a lesson must not create/update progress on the server.
  if (!hasMediaActivity.value && safeSeconds <= Math.floor(Number(props.currentLesson?.watched_seconds || 0))) {
    return
  }

  if (safeSeconds > maxWatchedSeconds.value) {
    maxWatchedSeconds.value = safeSeconds
  }

  const endpoint = `/api/student/lessons/${props.currentLesson.id}/progress`
  const payload = {
    seconds: safeSeconds,
    duration: safeDuration,
  }

  // sendBeacon handling: pass _token in FormData for CSRF verification
  if (isBeacon && typeof navigator !== 'undefined' && navigator.sendBeacon) {
    try {
      const formData = new FormData()
      formData.append('_token', getCsrfToken())
      formData.append('seconds', String(payload.seconds))
      formData.append('duration', String(payload.duration))
      navigator.sendBeacon(endpoint, formData)
      return
    } catch {
      return
    }
  }

  try {
    isSavingProgress.value = true
    let token = getCsrfToken()

    let response = await fetch(endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      body: JSON.stringify(payload)
    })

    // If HTTP 419 (CSRF token expired): read token and retry once
    if (response.status === 419) {
      try {
        const freshMeta = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
        if (freshMeta) token = freshMeta
      } catch {}

      response = await fetch(endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token,
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      })
    }

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    // Sync sidebar lesson percentage directly with DB response
    try {
      const saved = await response.json()
      if (saved && typeof saved.percent === 'number') {
        localChapters.value.forEach(chap => {
          const match = chap.lessons.find(l => l.id === props.currentLesson.id)
          if (match) {
            match.percent = Math.max(match.percent || 0, saved.percent)
          }
        })
      }
    } catch {}

    // Success: reset failure count & hide retry toast
    consecutiveFailures.value = 0
    showRetryProgress.value = false
    lastFailedPayload.value = null
    if (retryTimer) clearTimeout(retryTimer)

  } catch (err) {
    console.warn('Progress save failed:', err)

    if (isAlreadyCompleted) {
      return
    }

    lastFailedPayload.value = payload
    consecutiveFailures.value += 1

    // Show toast only after 3 consecutive failures
    if (consecutiveFailures.value >= 3) {
      showRetryProgress.value = true
    }

    // Auto retry with backoff 2s / 5s / 15s
    const backoffs = [2000, 5000, 15000]
    const delay = backoffs[Math.min(consecutiveFailures.value - 1, backoffs.length - 1)]

    if (retryTimer) clearTimeout(retryTimer)
    retryTimer = setTimeout(() => {
      if (lastFailedPayload.value && typeof navigator !== 'undefined' && navigator.onLine !== false) {
        saveVideoProgress(lastFailedPayload.value.seconds, false, true)
      }
    }, delay)

  } finally {
    isSavingProgress.value = false
  }
}

// Resume HTML5 video from saved position (or restart from 0 if at/near the end)
const handleVideoLoadedMetadata = () => {
  const el = html5VideoRef.value
  if (!el) return
  if (el.duration && Number.isFinite(el.duration)) {
    const actualDuration = Math.max(1, Math.round(el.duration))
    currentDuration.value = actualDuration
    actualDurationSeconds.value = actualDuration
    const currentItem = localChapters.value.flatMap(c => c.lessons || []).find(l => l.id === props.currentLesson?.id)
    if (currentItem) {
      currentItem.duration_formatted = formatSeconds(actualDuration)
    }
  }
  const savedPos = Number(props.currentLesson?.watched_seconds || 0)
  const dur = currentDuration.value || Math.round(el.duration || 0)
  if (savedPos > 0 && dur > 0 && savedPos < Math.max(1, dur - 5)) {
    el.currentTime = savedPos
    currentSeconds.value = savedPos
  } else if (savedPos >= Math.max(1, dur - 5) && dur > 5) {
    el.currentTime = 0
    currentSeconds.value = 0
  }
}

let lastProgressSaveAt = 0
const handleHtml5TimeUpdate = () => {
  const el = html5VideoRef.value
  if (!el) return
  const pos = el.currentTime || 0
  if (pos > 0) hasMediaActivity.value = true
  currentSeconds.value = pos
  if (pos > maxWatchedSeconds.value) {
    maxWatchedSeconds.value = pos
  }
  updateBufferedRange()
  const nowMs = Date.now()
  if (nowMs - lastProgressSaveAt >= 15000) {
    lastProgressSaveAt = nowMs
    saveVideoProgress(pos)
  }
}

// Fallback timer only for non-HTML5 providers where native timeupdate is unavailable
const startPlaybackSimulation = () => {
  if (progressTimer) clearInterval(progressTimer)
  if (videoProvider.value === 'none' || videoProvider.value === 'mp4') return

  progressTimer = setInterval(() => {
    if (isVideoPlaying.value) {
      if (currentSeconds.value < currentDuration.value) {
        hasMediaActivity.value = true
        currentSeconds.value += 1
        if (currentSeconds.value > maxWatchedSeconds.value) {
          maxWatchedSeconds.value = currentSeconds.value
        }

        // Post progress every 15 seconds
        if (Math.floor(currentSeconds.value) % 15 === 0) {
          saveVideoProgress(currentSeconds.value)
        }
      } else {
        isVideoPlaying.value = false
        saveVideoProgress(currentSeconds.value)
      }
    }
  }, 1000)
}

const togglePlayPause = () => {
  if (!isVideoPlaying.value) {
    hasStartedVideoOnce.value = true
    hasMediaActivity.value = true
    isVideoPlaying.value = true
    isLockedPlay.value = true
    isPreviewMode.value = false
    if (html5VideoRef.value) {
      html5VideoRef.value.volume = videoVolume.value
      html5VideoRef.value.muted = isMuted.value
      html5VideoRef.value.play().catch(() => {})
    }
  } else {
    isVideoPlaying.value = false
    isLockedPlay.value = false
    isPreviewMode.value = false
    videoPlaybackError.value = false
    if (html5VideoRef.value) {
      html5VideoRef.value.pause()
    }
    saveVideoProgress(currentSeconds.value)
  }
}

const seekVideo = (event: MouseEvent) => {
  const scrubBar = event.currentTarget as HTMLElement
  if (!scrubBar) return
  const rect = scrubBar.getBoundingClientRect()
  const clickX = event.clientX - rect.left
  const percentage = Math.max(0, Math.min(1, clickX / rect.width))
  hasMediaActivity.value = true
  currentSeconds.value = Math.floor(percentage * currentDuration.value)
  if (html5VideoRef.value) {
    html5VideoRef.value.currentTime = currentSeconds.value
  }
  if (currentSeconds.value > maxWatchedSeconds.value) {
    maxWatchedSeconds.value = currentSeconds.value
  }
  saveVideoProgress(currentSeconds.value)
}

watch(videoSpeed, (spd) => {
  if (html5VideoRef.value) {
    html5VideoRef.value.playbackRate = parseFloat(spd) || 1
  }
})

watch(isMuted, (muted) => {
  if (html5VideoRef.value) {
    html5VideoRef.value.muted = muted
  }
})

// ─── Complete & Next Lesson (Server-authoritative) ───
const handleCompleteAndNext = async () => {
  if (isCompleting.value || !props.currentLesson?.id) return
  isCompleting.value = true
  completionError.value = null
  hasMediaActivity.value = true

  const endpoint = `/api/student/lessons/${props.currentLesson.id}/complete`
  const payload = {
    seconds: videoProvider.value === 'none'
      ? Math.max(Math.floor(maxWatchedSeconds.value), currentDuration.value || 100)
      : Math.floor(Math.max(currentSeconds.value, maxWatchedSeconds.value)),
    duration: Math.max(1, Math.floor(currentDuration.value || props.currentLesson?.duration_seconds || 100)),
  }

  try {
    let response = await fetch(endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      body: JSON.stringify(payload)
    })

    if (response.status === 419) {
      const freshMeta = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
      if (freshMeta) {
        response = await fetch(endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': freshMeta,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          body: JSON.stringify(payload)
        })
      }
    }

    let data: any = {}
    try {
      data = await response.json()
    } catch {
      data = {}
    }

    if (response.status === 422) {
      if (data.requirements) {
        localRequirements.value = data.requirements
      }
      toastType.value = 'warning'
      toastMessage.value = data.error || (isKm.value
        ? 'សូមបំពេញលក្ខខណ្ឌបញ្ចប់មេរៀនជាមុនសិន។'
        : 'Please satisfy the lesson completion requirements first.')
      showToast.value = true
      setTimeout(() => { showToast.value = false }, 5000)
      return
    }

    if (!response.ok || !data.ok) {
      throw new Error(data.error || `HTTP ${response.status}`)
    }

    // Success confirmed by server: update local state & chapter progress
    isLessonCompletedLocally.value = true
    justCompleted.value = true
    completionError.value = null
    if (localRequirements.value) {
      localRequirements.value = {
        ...localRequirements.value,
        watch_satisfied: true,
        watched_percent: 100,
        assessments_satisfied: true,
        can_complete: true,
        reason_key: null,
        reason: null,
      }
    }
    const newCourseProgress = data.course_progress ?? data.course_progress_percent
    if (newCourseProgress !== undefined) {
      localProgressPercent.value = newCourseProgress
    }
    if (data.completed_lessons_count !== undefined) {
      localCompletedCount.value = data.completed_lessons_count
    }

    // Update in chapter list
    localChapters.value.forEach(chap => {
      const match = chap.lessons.find(l => l.id === props.currentLesson.id)
      if (match) {
        match.is_completed = true
        match.percent = 100
        match.watched_seconds = Math.max(match.watched_seconds || 0, currentDuration.value || 0)
        match.completed_at = data.completed_at || new Date().toISOString()
      }
      const done = chap.lessons.filter(l => l.is_completed).length
      chap.progress = `${done}/${chap.lessons.length}`
    })

    // Unlock the next lesson locally so navigation is immediate
    const orderedAfterComplete = localChapters.value.flatMap(c => c.lessons || [])
    const completedIdx = orderedAfterComplete.findIndex(l => l.id === props.currentLesson.id)
    if (completedIdx >= 0 && completedIdx + 1 < orderedAfterComplete.length) {
      orderedAfterComplete[completedIdx + 1].is_locked = false
    }

    toastType.value = 'success'
    toastMessage.value = data.is_course_completed
      ? (isKm.value
        ? '🎉 អបអរសាទរ! អ្នកបានបញ្ចប់វគ្គសិក្សាទាំងមូលដោយជោគជ័យ!'
        : '🎉 Congratulations! You completed the entire course!')
      : (isKm.value
        ? '✅ មេរៀនត្រូវបានបញ្ចប់! កំពុងប្តូរទៅមេរៀនបន្ទាប់...'
        : '✅ Lesson completed! Moving to the next lesson...')
    showToast.value = true

    // Navigate to next lesson, or to certificates when the whole course is finished
    setTimeout(() => {
      showToast.value = false
      if (data.is_course_completed) {
        router.visit('/student/certificates/my-certificates')
      } else if (data.next_lesson_url) {
        router.visit(data.next_lesson_url)
      } else if (props.completionAction?.next_url) {
        router.visit(props.completionAction.next_url)
      }
    }, 1200)

  } catch (error) {
    // Network/API failure: never navigate next; show persistent retry state.
    completionError.value = isKm.value ? 'សូមព្យាយាមម្តងទៀត។' : 'Please try again.'
    toastType.value = 'error'
    toastMessage.value = isKm.value
      ? 'មិនអាចរក្សាទុកបាន — សូមព្យាយាមម្តងទៀត។'
      : 'Could not save — please try again.'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 4000)
  } finally {
    isCompleting.value = false
  }
}

// Navigation helpers
const allOrderedLessons = computed(() => {
  return localChapters.value.flatMap(c => c.lessons || [])
})

const currentLessonIndex = computed(() => {
  return allOrderedLessons.value.findIndex(l => l.id === props.currentLesson?.id)
})

const previousLessonItem = computed(() => {
  if (currentLessonIndex.value > 0) {
    return allOrderedLessons.value[currentLessonIndex.value - 1]
  }
  return null
})

const nextLessonItem = computed(() => {
  if (currentLessonIndex.value >= 0 && currentLessonIndex.value < allOrderedLessons.value.length - 1) {
    return allOrderedLessons.value[currentLessonIndex.value + 1]
  }
  return null
})

const goToLesson = async (lessonId?: number | string) => {
  if (!lessonId) return
  if (!isLessonCompletedLocally.value && !videoPlaybackError.value && currentSeconds.value > 0) {
    try {
      await saveVideoProgress(currentSeconds.value)
    } catch {}
  }
  router.visit(`/student/my-courses/${props.course.id}/lessons/${lessonId}`)
}

const handlePreviousNav = () => {
  if (previousLessonItem.value) {
    goToLesson(previousLessonItem.value.id)
  }
}

const handleNextNav = () => {
  if (nextLessonItem.value) {
    if (nextLessonItem.value.is_locked) {
      toastType.value = 'warning'
      toastMessage.value = 'មេរៀននេះត្រូវបានចាក់សោ! សូមបញ្ចប់មេរៀនបច្ចុប្បន្នជាមុនសិន។'
      showToast.value = true
      setTimeout(() => { showToast.value = false }, 4000)
      return
    }
    goToLesson(nextLessonItem.value.id)
  }
}

// Chapter accordion controls
const toggleChapter = (chapter: ChapterItem) => {
  chapter.expanded = !chapter.expanded
}

const toggleExpandAll = () => {
  const allOpen = localChapters.value.every(c => c.expanded)
  localChapters.value.forEach(c => {
    c.expanded = !allOpen
  })
}

// Open AI Tutor FAB Panel
const openAiAssistant = (promptText = '') => {
  const defaultPrompt = promptText || `Could you explain key points of "${props.currentLesson.title}" in course "${props.course.title}"?`
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('open-ai-tutor', { detail: { prompt: defaultPrompt } }))
  }
}

// ─── Reactive Resources & Discussion Comments ───
const localResources = ref<any[]>(props.resources || [])
watch(() => props.resources, (newRes) => {
  localResources.value = newRes || []
})

const localComments = ref<any[]>(props.comments || [])
watch(() => props.comments, (newComms) => {
  localComments.value = newComms || []
})

// ─── Discussion: State, Filter & Sort ───
const discussionSort = ref<'newest' | 'oldest' | 'helpful'>('newest')
const discussionFilter = ref<'all' | 'unanswered' | 'answered' | 'mine'>('all')
const discussionCounts = ref({
  all: props.discussionCounts?.all ?? props.comments?.length ?? 0,
  unanswered: props.discussionCounts?.unanswered ?? 0,
  answered: props.discussionCounts?.answered ?? 0,
  mine: props.discussionCounts?.mine ?? 0,
})

const isFetchingComments = ref(false)
const currentCommentsPage = ref(1)
const hasMoreComments = ref(false)
const isLoadingMoreComments = ref(false)

const newCommentText = ref('')
const newCommentVideoSeconds = ref<number | null>(null)
const isPostingComment = ref(false)
const commentTextareaRef = ref<InstanceType<typeof MessengerPillInput> | null>(null)

const replyText = ref('')
const replyingToId = ref<number | null>(null)
const isPostingReply = ref(false)

const editingCommentId = ref<number | null>(null)
const editCommentText = ref('')
const isSavingEdit = ref(false)

const deletingCommentId = ref<number | null>(null)
const expandedReplies = ref<Record<number, boolean>>({})
const highlightedCommentId = ref<number | null>(null)
const activeMenuCommentId = ref<number | null>(null)
const newCommentsPillCount = ref(0)

// Report modal state
const reportModalOpen = ref(false)
const reportingComment = ref<any>(null)
const reportReason = ref('')
const isSubmittingReport = ref(false)

// ─── Discussion: Helper Actions ───
const focusComposer = () => {
  commentTextareaRef.value?.focus()
  const el = (commentTextareaRef.value as any)?.$el as HTMLElement | undefined
  el?.scrollIntoView?.({ behavior: 'smooth', block: 'center' })
}

const seekToTimestamp = (seconds: number) => {
  const safeSec = Math.max(0, Math.floor(seconds))
  if (html5VideoRef.value) {
    html5VideoRef.value.currentTime = safeSec
    currentSeconds.value = safeSec
    html5VideoRef.value.play().catch(() => {})
    isVideoPlaying.value = true
  }
  videoPlayerContainer.value?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

const insertCurrentVideoTime = () => {
  const sec = Math.floor(currentSeconds.value || 0)
  const formatted = formatSeconds(sec)
  if (!newCommentText.value.includes(formatted)) {
    newCommentText.value = newCommentText.value ? `${newCommentText.value} ${formatted}` : formatted
  }
  newCommentVideoSeconds.value = sec
  commentTextareaRef.value?.focus()
}

const canEditComment = (comm: any) => {
  if (!comm || comm.user_id !== props.currentUserId) return false
  if (!comm.created_at) return false
  const created = new Date(comm.created_at).getTime()
  return (Date.now() - created) <= (15 * 60 * 1000)
}

const toggleReplies = (commId: number) => {
  expandedReplies.value[commId] = !expandedReplies.value[commId]
}

const toggleCommentMenu = (id: number) => {
  activeMenuCommentId.value = activeMenuCommentId.value === id ? null : id
}

const closeCommentMenu = () => {
  activeMenuCommentId.value = null
}

const renderCommentBodyHtml = (body: string) => {
  if (!body) return ''
  // 1. Escape HTML entities to prevent XSS
  const escaped = body
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;')

  // 2. Linkify safe URLs
  const urlPattern = /(https?:\/\/[^\s<]+)/g
  const linkified = escaped.replace(urlPattern, (url) => {
    return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="text-purple-600 dark:text-purple-400 font-semibold underline hover:opacity-80">${url}</a>`
  })

  // 3. Highlight timestamps (e.g. 07:40, 1:02:15) as interactive jump chips
  const timePattern = /\b(?:(\d{1,2}):)?([0-5]?\d):([0-5]\d)\b/g
  return linkified.replace(timePattern, (match) => {
    return `<button type="button" data-timestamp="${match}" class="inline-flex items-center gap-1 px-1.5 py-0.5 mx-0.5 rounded-md bg-purple-100 hover:bg-purple-200 dark:bg-purple-900/40 dark:hover:bg-purple-800/60 text-purple-700 dark:text-purple-300 font-mono text-[11px] font-bold transition-all cursor-pointer select-none">⏱️ ${match}</button>`
  })
}

const handleCommentBodyClick = (e: MouseEvent) => {
  const target = (e.target as HTMLElement).closest('[data-timestamp]')
  if (target) {
    const ts = target.getAttribute('data-timestamp')
    if (ts) {
      e.preventDefault()
      const parts = ts.split(':').map(Number)
      let seconds = 0
      if (parts.length === 3) {
        seconds = parts[0] * 3600 + parts[1] * 60 + parts[2]
      } else if (parts.length === 2) {
        seconds = parts[0] * 60 + parts[1]
      }
      seekToTimestamp(seconds)
    }
  }
}

// ─── Discussion: API Fetching ───
const fetchComments = async (page = 1, append = false) => {
  if (!props.currentLesson?.id) return
  try {
    if (append) {
      isLoadingMoreComments.value = true
    } else {
      isFetchingComments.value = true
    }
    const url = `/student/lessons/${props.currentLesson.id}/comments?sort=${discussionSort.value}&filter=${discussionFilter.value}&page=${page}`
    const res = await fetch(url, {
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
      }
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const data = await res.json()

    if (append) {
      localComments.value = [...localComments.value, ...(data.data || [])]
    } else {
      localComments.value = data.data || []
    }
    currentCommentsPage.value = data.current_page || page
    hasMoreComments.value = !!data.has_more
    if (data.counts) {
      discussionCounts.value = data.counts
    }
    newCommentsPillCount.value = 0
  } catch (err) {
    console.error('Failed to fetch comments', err)
  } finally {
    isFetchingComments.value = false
    isLoadingMoreComments.value = false
  }
}

watch([discussionSort, discussionFilter], () => {
  fetchComments(1, false)
})

// ─── Discussion: Post Question / Reply (Optimistic UI) ───
const postComment = async (parentId: number | null = null) => {
  const text = (parentId ? replyText.value : newCommentText.value).trim()
  if (text.length < 2 || isPostingComment.value || !props.currentLesson?.id) return

  const tempId = Date.now()
  const videoSec = parentId ? null : newCommentVideoSeconds.value

  const optimisticComment: any = {
    id: tempId,
    lesson_id: props.currentLesson.id,
    user_id: props.currentUserId || 0,
    parent_id: parentId,
    body: text,
    video_seconds: videoSec,
    video_timestamp_formatted: videoSec !== null ? formatSeconds(videoSec) : null,
    created_at: new Date().toISOString(),
    relative_time: 'Just now',
    likes_count: 0,
    liked_by_me: false,
    is_answered: false,
    role_label: (props.currentUserId === (props.courseTeacherId || props.course?.teacher_id)) ? 'instructor' : 'student',
    user: {
      id: props.currentUserId || 0,
      name: props.studentFirstName ? `${props.studentFirstName} (You)` : 'You',
      avatar: null,
      role: 'student',
    },
    replies: [],
    _isOptimistic: true,
  }

  // Optimistic insert
  if (parentId) {
    const parent = localComments.value.find(c => c.id === parentId)
    if (parent) {
      if (!parent.replies) parent.replies = []
      parent.replies.push(optimisticComment)
      expandedReplies.value[parentId] = true
    }
    replyText.value = ''
    replyingToId.value = null
  } else {
    localComments.value.unshift(optimisticComment)
    newCommentText.value = ''
    newCommentVideoSeconds.value = null
    discussionCounts.value.all++
    discussionCounts.value.unanswered++
    discussionCounts.value.mine++
  }

  try {
    isPostingComment.value = true
    const res = await fetch(`/student/lessons/${props.currentLesson.id}/comments`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        body: text,
        parent_id: parentId,
        video_seconds: videoSec,
      }),
    })

    if (!res.ok) {
      const errData = await res.json().catch(() => ({}))
      throw new Error(errData.message || errData.error || `HTTP ${res.status}`)
    }

    const data = await res.json()
    const saved = data.comment

    if (parentId) {
      const parent = localComments.value.find(c => c.id === parentId)
      if (parent && parent.replies) {
        const idx = parent.replies.findIndex(r => r.id === tempId)
        if (idx !== -1) parent.replies[idx] = saved
      }
    } else {
      const idx = localComments.value.findIndex(c => c.id === tempId)
      if (idx !== -1) localComments.value[idx] = saved
    }
  } catch (err: any) {
    // Rollback
    if (parentId) {
      const parent = localComments.value.find(c => c.id === parentId)
      if (parent && parent.replies) {
        parent.replies = parent.replies.filter(r => r.id !== tempId)
      }
    } else {
      localComments.value = localComments.value.filter(c => c.id !== tempId)
      discussionCounts.value.all = Math.max(0, discussionCounts.value.all - 1)
      discussionCounts.value.unanswered = Math.max(0, discussionCounts.value.unanswered - 1)
      discussionCounts.value.mine = Math.max(0, discussionCounts.value.mine - 1)
    }
    toastType.value = 'warning'
    toastMessage.value = err.message || 'Failed to post comment'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 4000)
  } finally {
    isPostingComment.value = false
  }
}

// ─── Discussion: Edit Comment ───
const startEditComment = (comm: any) => {
  editingCommentId.value = comm.id
  editCommentText.value = comm.body
  activeMenuCommentId.value = null
}

const cancelEditComment = () => {
  editingCommentId.value = null
  editCommentText.value = ''
}

const saveEditComment = async (comm: any) => {
  const text = editCommentText.value.trim()
  if (text.length < 2 || isSavingEdit.value) return
  try {
    isSavingEdit.value = true
    const res = await fetch(`/student/comments/${comm.id}`, {
      method: 'PATCH',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: JSON.stringify({ body: text }),
    })
    if (!res.ok) {
      const errData = await res.json().catch(() => ({}))
      throw new Error(errData.message || errData.error || `HTTP ${res.status}`)
    }
    const data = await res.json()
    comm.body = data.comment.body
    comm.edited_at = data.comment.edited_at
    comm.video_seconds = data.comment.video_seconds
    comm.video_timestamp_formatted = data.comment.video_timestamp_formatted
    editingCommentId.value = null
    editCommentText.value = ''
    toastType.value = 'success'
    toastMessage.value = 'Comment updated successfully'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 3000)
  } catch (err: any) {
    toastType.value = 'warning'
    toastMessage.value = err.message || 'Failed to update comment'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 4000)
  } finally {
    isSavingEdit.value = false
  }
}

// ─── Discussion: Delete Comment ───
const deleteComment = async (commentId: number, parentId: number | null = null) => {
  if (!confirm('Are you sure you want to delete this comment?')) return
  activeMenuCommentId.value = null
  try {
    deletingCommentId.value = commentId
    const res = await fetch(`/student/comments/${commentId}`, {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
    })

    if (!res.ok) throw new Error(`HTTP ${res.status}`)

    if (parentId) {
      const parent = localComments.value.find(c => c.id === parentId)
      if (parent && parent.replies) {
        parent.replies = parent.replies.filter(r => r.id !== commentId)
      }
    } else {
      const comm = localComments.value.find(c => c.id === commentId)
      if (comm && comm.replies && comm.replies.length > 0) {
        comm.body = '[Deleted comment]'
        comm.is_deleted = true
      } else {
        localComments.value = localComments.value.filter(c => c.id !== commentId)
        discussionCounts.value.all = Math.max(0, discussionCounts.value.all - 1)
      }
    }
    toastType.value = 'success'
    toastMessage.value = 'Comment deleted'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 3000)
  } catch (err: any) {
    toastType.value = 'warning'
    toastMessage.value = err.message || 'Failed to delete comment'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 4000)
  } finally {
    deletingCommentId.value = null
  }
}

// ─── Discussion: Toggle Like ───
const toggleLike = async (comm: any) => {
  const previousLiked = !!comm.liked_by_me
  const previousCount = comm.likes_count || 0

  comm.liked_by_me = !previousLiked
  comm.likes_count = previousLiked ? Math.max(0, previousCount - 1) : previousCount + 1

  try {
    const res = await fetch(`/student/comments/${comm.id}/like`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const data = await res.json()
    comm.liked_by_me = data.liked
    comm.likes_count = data.likes_count
  } catch {
    comm.liked_by_me = previousLiked
    comm.likes_count = previousCount
  }
}

// ─── Discussion: Toggle Accepted Answer ───
const toggleAnswer = async (parentQuestion: any, replyComm: any) => {
  try {
    const res = await fetch(`/student/comments/${replyComm.id}/answer`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
    })
    if (!res.ok) {
      const err = await res.json().catch(() => ({}))
      throw new Error(err.message || err.error || 'Failed to mark answer')
    }
    const data = await res.json()
    parentQuestion.is_answered = data.is_answered
    parentQuestion.answered_comment_id = data.answered_comment_id

    if (data.is_answered) {
      discussionCounts.value.answered++
      discussionCounts.value.unanswered = Math.max(0, discussionCounts.value.unanswered - 1)
    } else {
      discussionCounts.value.unanswered++
      discussionCounts.value.answered = Math.max(0, discussionCounts.value.answered - 1)
    }
  } catch (err: any) {
    toastType.value = 'warning'
    toastMessage.value = err.message || 'Failed to mark answer'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 3500)
  }
}

// ─── Discussion: Report Comment ───
const openReportModal = (comm: any) => {
  reportingComment.value = comm
  reportReason.value = ''
  reportModalOpen.value = true
  activeMenuCommentId.value = null
}

const submitReport = async () => {
  if (!reportingComment.value || !reportReason.value.trim() || isSubmittingReport.value) return
  try {
    isSubmittingReport.value = true
    const res = await fetch(`/student/comments/${reportingComment.value.id}/report`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: JSON.stringify({ reason: reportReason.value.trim() }),
    })
    if (!res.ok) throw new Error('Failed to submit report')
    reportModalOpen.value = false
    toastType.value = 'success'
    toastMessage.value = 'Report submitted to moderators'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 3500)
  } catch (err: any) {
    toastType.value = 'warning'
    toastMessage.value = err.message || 'Failed to report comment'
    showToast.value = true
    setTimeout(() => { showToast.value = false }, 3500)
  } finally {
    isSubmittingReport.value = false
  }
}

// ─── Discussion: Hash Navigation (#comment-123) ───
const checkHashAndHighlight = () => {
  if (typeof window === 'undefined') return
  const hash = window.location.hash
  if (hash && hash.startsWith('#comment-')) {
    const id = parseInt(hash.replace('#comment-', ''), 10)
    if (!isNaN(id)) {
      activeTab.value = 'discussion'
      highlightedCommentId.value = id
      setTimeout(() => {
        const el = document.getElementById(`comment-${id}`)
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'center' })
        }
      }, 400)
      setTimeout(() => {
        highlightedCommentId.value = null
      }, 3500)
    }
  }
}

// ─── Discussion: Polling (30s) ───
let discussionPollTimer: any = null
const pollForNewComments = async () => {
  if (activeTab.value !== 'discussion' || !props.currentLesson?.id) return
  try {
    const res = await fetch(`/student/lessons/${props.currentLesson.id}/comments?sort=newest&filter=all&page=1`, {
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    })
    if (res.ok) {
      const data = await res.json()
      const serverTotal = data.total_questions_count || 0
      const localTotal = discussionCounts.value.all || 0
      if (serverTotal > localTotal) {
        newCommentsPillCount.value = serverTotal - localTotal
      }
    }
  } catch {}
}

// ─── Tab State & Keyboard Accessibility ───
const tabList = ['overview', 'content', 'resources', 'discussion'] as const
const setTab = (tab: 'overview' | 'content' | 'resources' | 'discussion') => {
  activeTab.value = tab
  if (typeof window !== 'undefined') {
    const url = new URL(window.location.href)
    url.searchParams.set('tab', tab)
    window.history.replaceState({}, '', url.toString())
  }
}

const handleTabKeydown = (e: KeyboardEvent, current: typeof tabList[number]) => {
  const currentIndex = tabList.indexOf(current)
  if (e.key === 'ArrowRight') {
    e.preventDefault()
    const nextTab = tabList[(currentIndex + 1) % tabList.length]
    setTab(nextTab)
    document.getElementById(`tab-${nextTab}`)?.focus()
  } else if (e.key === 'ArrowLeft') {
    e.preventDefault()
    const prevTab = tabList[(currentIndex - 1 + tabList.length) % tabList.length]
    setTab(prevTab)
    document.getElementById(`tab-${prevTab}`)?.focus()
  } else if (e.key === 'Home') {
    e.preventDefault()
    setTab(tabList[0])
    document.getElementById(`tab-${tabList[0]}`)?.focus()
  } else if (e.key === 'End') {
    e.preventDefault()
    setTab(tabList[tabList.length - 1])
    document.getElementById(`tab-${tabList[tabList.length - 1]}`)?.focus()
  }
}

// ─── Safe Markdown Renderer with Syntax Highlighting & Copy Button ───
const markdownRenderer = {
  link({ href, title, text }: { href: string; title?: string | null; text: string }) {
    const cleanHref = href && href.startsWith('javascript:') ? '#' : href
    return `<a href="${cleanHref}" target="_blank" rel="noopener nofollow" class="text-purple-600 dark:text-purple-400 hover:underline font-semibold inline-flex items-center gap-1">${text}</a>`
  },
  heading({ tokens, depth }: { tokens: any[]; depth: number }) {
    const text = tokens.map((t: any) => t.raw || t.text).join('')
    const classes = [
      '',
      'text-base sm:text-lg font-extrabold text-slate-900 dark:text-white mt-6 mb-3 tracking-tight pb-2 border-b border-slate-200 dark:border-student-line',
      'text-sm sm:text-base font-bold text-slate-900 dark:text-white mt-5 mb-2.5',
      'text-xs sm:text-sm font-bold text-slate-900 dark:text-white mt-4 mb-2',
      'text-xs font-semibold text-slate-800 dark:text-slate-200 mt-3 mb-1.5',
      'text-xs font-semibold text-slate-800 dark:text-slate-200 mt-2 mb-1',
      'text-xs font-semibold text-slate-700 dark:text-slate-300 mt-2 mb-1'
    ][depth] || 'text-xs sm:text-sm font-bold text-slate-900 dark:text-white mt-4 mb-2'
    return `<h${depth} class="${classes}">${text}</h${depth}>`
  },
  list({ items, ordered }: { items: any[]; ordered: boolean }) {
    const tag = ordered ? 'ol' : 'ul'
    const listClass = ordered ? 'list-decimal list-inside space-y-1.5 my-3' : 'list-disc list-inside space-y-1.5 my-3'
    const content = items.map((i: any) => `<li class="text-xs text-slate-700 dark:text-slate-300">${i.tokens ? i.tokens.map((t: any) => t.raw || t.text).join('') : i.text}</li>`).join('')
    return `<${tag} class="${listClass}">${content}</${tag}>`
  },
  blockquote({ tokens }: { tokens: any[] }) {
    const text = tokens.map((t: any) => t.raw || t.text).join('')
    return `<blockquote class="border-l-4 border-purple-500 pl-4 py-2 my-3 bg-purple-50/50 dark:bg-purple-950/20 text-slate-700 dark:text-slate-300 italic text-xs rounded-r-xl">${text}</blockquote>`
  },
  table({ header, rows }: { header: any[]; rows: any[][] }) {
    let headerHtml = '<tr>'
    for (const h of header) {
      headerHtml += `<th class="p-2.5 text-left text-xs font-bold bg-slate-100 dark:bg-student-raised/80 border-b border-slate-200 dark:border-student-line text-slate-900 dark:text-white">${h.tokens?.map((t: any) => t.raw || t.text).join('') || h.text}</th>`
    }
    headerHtml += '</tr>'

    let rowsHtml = ''
    for (const r of rows) {
      rowsHtml += '<tr class="border-b border-slate-100 dark:border-student-line/60 hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors">'
      for (const cell of r) {
        rowsHtml += `<td class="p-2.5 text-xs text-slate-700 dark:text-slate-300">${cell.tokens?.map((t: any) => t.raw || t.text).join('') || cell.text}</td>`
      }
      rowsHtml += '</tr>'
    }

    return `<div class="overflow-x-auto my-4 rounded-xl border border-slate-200 dark:border-student-line shadow-2xs"><table class="w-full text-left border-collapse"><thead>${headerHtml}</thead><tbody>${rowsHtml}</tbody></table></div>`
  },
  codespan({ text }: { text: string }) {
    return `<code class="px-1.5 py-0.5 rounded-md bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800/40 font-mono text-[11px] font-semibold">${text}</code>`
  },
  code({ text, lang }: { text: string; lang?: string }) {
    const rawTrimmed = (text || '').trim()
    if (!rawTrimmed) {
      return `
<div class="my-4 rounded-2xl overflow-hidden border border-slate-800 bg-slate-950 shadow-xl">
  <div class="flex items-center justify-between px-4 py-2 bg-slate-900 border-b border-slate-800 text-xs">
    <span class="font-mono font-bold text-[11px] text-purple-400 uppercase tracking-wider">${(lang || 'code').toUpperCase()}</span>
  </div>
  <div class="p-4 text-xs font-mono text-slate-500 italic">Code snippet is empty</div>
</div>`
    }

    const cleanLang = (lang || '').toLowerCase().trim()
    const validLang = cleanLang && hljs.getLanguage(cleanLang) ? cleanLang : null
    let highlighted = ''
    try {
      highlighted = validLang ? hljs.highlight(text, { language: validLang }).value : hljs.highlightAuto(text).value
    } catch {
      highlighted = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
    }
    const displayLang = (cleanLang || 'code').toUpperCase()
    const encoded = encodeURIComponent(text)

    return `
<div class="my-4 rounded-2xl overflow-hidden border border-slate-800 bg-slate-950 shadow-xl group">
  <div class="flex items-center justify-between px-4 py-2 bg-slate-900/95 border-b border-slate-800 text-xs">
    <div class="flex items-center gap-2">
      <span class="inline-block w-2.5 h-2.5 rounded-full bg-rose-500/80"></span>
      <span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-500/80"></span>
      <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500/80"></span>
      <span class="font-mono font-bold text-[11px] text-purple-400 uppercase tracking-wider ml-1.5">${displayLang}</span>
    </div>
    <button type="button" class="lesson-copy-code-btn flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition-colors text-[11px] font-semibold cursor-pointer" data-code="${encoded}">
      <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
      <span class="copy-label">Copy</span>
    </button>
  </div>
  <pre class="p-4 text-[13px] font-mono leading-relaxed overflow-x-auto text-slate-200 max-w-full"><code>${highlighted}</code></pre>
</div>`
  }
}

marked.use({ renderer: markdownRenderer })

const parsedContent = computed(() => {
  const raw = props.currentLesson?.content || ''
  if (!raw.trim()) return ''
  try {
    const html = marked.parse(raw) as string
    return html.replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
  } catch {
    return `<div class="text-rose-500 text-xs">Error parsing content</div>`
  }
})

// Event delegation handler for Copy Code button inside rendered markdown
const handleContentClick = (e: MouseEvent) => {
  const target = (e.target as HTMLElement).closest('.lesson-copy-code-btn') as HTMLButtonElement | null
  if (!target) return
  const rawCode = target.getAttribute('data-code')
  if (!rawCode) return
  const decoded = decodeURIComponent(rawCode)
  navigator.clipboard.writeText(decoded).then(() => {
    const label = target.querySelector('.copy-label')
    if (label) {
      const orig = label.textContent
      label.textContent = 'Copied!'
      target.classList.add('bg-emerald-600', 'text-white')
      setTimeout(() => {
        label.textContent = orig || 'Copy'
        target.classList.remove('bg-emerald-600', 'text-white')
      }, 1500)
    }
  }).catch(() => {})
}

// ─── Real-Time Completion Eligibility Computed Properties ───
const reqHasVideo = computed(() => {
  if (localRequirements.value) return Boolean(localRequirements.value.has_video)
  return videoProvider.value !== 'none'
})

const reqWatchRequiredPercent = computed(() => {
  return Number(localRequirements.value?.watch_required_percent || 90)
})

const reqAssessments = computed(() => localRequirements.value?.assessments || [])

const reqAssessmentsSatisfied = computed(() => {
  if (localRequirements.value?.assessments_satisfied === false) return false
  return reqAssessments.value.every(a => Boolean(a.satisfied))
})

const reqEffectiveDuration = computed(() => {
  const dbDur = Number(
    localRequirements.value?.duration_seconds ||
    props.currentLesson?.duration_seconds ||
    currentDuration.value ||
    0
  )
  const clientDur = Math.max(1, Math.floor(currentDuration.value || dbDur || 100))
  return (clientDur > 0 && (dbDur <= 0 || clientDur < dbDur)) ? clientDur : dbDur
})

const reqWatchedSeconds = computed(() => {
  return Math.max(
    currentSeconds.value,
    maxWatchedSeconds.value,
    Number(props.currentLesson?.watched_seconds || 0),
    Number(localRequirements.value?.watched_seconds || 0)
  )
})

const reqWatchedPercent = computed(() => {
  if (isLessonCompletedLocally.value) return 100
  if (!reqHasVideo.value) return 100
  if (localRequirements.value?.watch_satisfied) return 100
  const dur = reqEffectiveDuration.value
  if (!dur || dur <= 0) return 100
  return Math.min(100, Math.floor((reqWatchedSeconds.value / dur) * 100))
})

const reqWatchSatisfied = computed(() => {
  if (isLessonCompletedLocally.value) return true
  if (!reqHasVideo.value) return true
  if (localRequirements.value?.watch_satisfied) return true
  const dur = reqEffectiveDuration.value
  if (!dur || dur <= 0) return true
  const requiredPct = reqWatchRequiredPercent.value
  const requiredSec = Math.round(dur * (requiredPct / 100))
  return reqWatchedSeconds.value >= requiredSec || reqWatchedPercent.value >= requiredPct
})

const reqWatchRemainingPercent = computed(() => {
  return Math.max(0, reqWatchRequiredPercent.value - Math.min(reqWatchedPercent.value, reqWatchRequiredPercent.value))
})

const isEligibleToComplete = computed(() => {
  if (isLessonCompletedLocally.value) return true
  if (!reqAssessmentsSatisfied.value) return false
  return reqWatchSatisfied.value
})

const requirementReasonText = computed(() => {
  if (isLessonCompletedLocally.value) return ''
  if (!reqAssessmentsSatisfied.value) {
    const pending = reqAssessments.value.filter(a => !a.satisfied).map(a => a.title).filter(Boolean)
    if (isKm.value) {
      return pending.length
        ? `សូមបញ្ចប់ ឬដាក់ស្នើ ${pending.join(', ')} ជាមុនសិន។`
        : 'សូមបញ្ចប់ ឬដាក់ស្នើ Quiz/Assignment ដែលត្រូវការជាមុនសិន។'
    }
    return pending.length
      ? `Please submit or pass ${pending.join(', ')} first.`
      : 'Please submit or pass the required quiz/assignment first.'
  }
  if (!reqWatchSatisfied.value) {
    const pct = reqWatchRequiredPercent.value
    return isKm.value
      ? `ត្រូវមើលវីដេអូឱ្យចប់ ${pct}% ទើបអាចបញ្ចប់មេរៀននេះ`
      : `Watch at least ${pct}% of the video to complete this lesson.`
  }
  return ''
})

const smartActionLabel = computed(() => {
  if (isCompleting.value) return isKm.value ? 'កំពុងបញ្ចប់...' : 'Completing...'
  if (isLessonCompletedLocally.value) {
    if (justCompleted.value) {
      return isKm.value ? 'បានបញ្ចប់' : 'Completed'
    }
    if (nextLessonItem.value) {
      return isKm.value ? 'មេរៀនបន្ទាប់' : 'Next Lesson'
    }
    return isKm.value ? 'មើលវិញ្ញាបនបត្រ' : 'View Certificate'
  }
  if (!reqAssessmentsSatisfied.value) {
    return isKm.value ? 'បំពេញ Quiz/Assignment ជាមុន' : 'Complete Quiz/Assignment first'
  }
  if (!reqWatchSatisfied.value) {
    const requiredPct = reqWatchRequiredPercent.value
    const pct = Math.min(100, Math.max(0, reqWatchedPercent.value))
    return isKm.value
      ? `ទស្សនា ${requiredPct}% ដើម្បីបន្ត (${pct}% / ${requiredPct}%)`
      : `Watch ${requiredPct}% to continue (${pct}% / ${requiredPct}%)`
  }
  if (nextLessonItem.value) {
    return isKm.value ? 'បញ្ចប់មេរៀន និងបន្ត' : 'Complete Lesson & Continue'
  }
  return isKm.value ? 'បញ្ចប់ Course' : 'Complete Course'
})

const completionNotice = computed(() => {
  return requirementReasonText.value
})

// ─── Smart Completion Action Handler ───
const handleSmartAction = () => {
  if (isCompleting.value || justCompleted.value) return
  if (isLessonCompletedLocally.value) {
    if (nextLessonItem.value) {
      handleNextNav()
    } else if (!props.currentLesson?.completed_at) {
      // Ensure final lesson explicitly persists completed_at, enrollment status, and certificate in DB
      handleCompleteAndNext()
    } else {
      router.visit('/student/certificates/my-certificates')
    }
  } else {
    if (!isEligibleToComplete.value) {
      toastType.value = 'warning'
      toastMessage.value = completionNotice.value || (isKm.value
        ? 'សូមបំពេញលក្ខខណ្ឌបញ្ចប់មេរៀនជាមុនសិន។'
        : 'Please satisfy the lesson completion requirements first.')
      showToast.value = true
      setTimeout(() => { showToast.value = false }, 4000)
      return
    }
    handleCompleteAndNext()
  }
}

// Keyboard shortcuts (Space, Left/Right, F, N)
const handleKeydown = (e: KeyboardEvent) => {
  // Ignore when typing inside input / textarea
  const target = e.target as HTMLElement
  if (target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return

  if (e.code === 'Space' || e.key === 'k' || e.key === 'K') {
    e.preventDefault()
    togglePlayPause()
  } else if (e.code === 'ArrowLeft') {
    e.preventDefault()
    currentSeconds.value = Math.max(0, currentSeconds.value - 10)
    if (html5VideoRef.value) {
      html5VideoRef.value.currentTime = currentSeconds.value
    }
  } else if (e.code === 'ArrowRight') {
    e.preventDefault()
    currentSeconds.value = Math.min(currentDuration.value, currentSeconds.value + 10)
    if (html5VideoRef.value) {
      html5VideoRef.value.currentTime = currentSeconds.value
    }
    if (currentSeconds.value > maxWatchedSeconds.value) {
      maxWatchedSeconds.value = currentSeconds.value
    }
  } else if (e.key === 'm' || e.key === 'M') {
    e.preventDefault()
    isMuted.value = !isMuted.value
  } else if (e.key === 'f' || e.key === 'F') {
    e.preventDefault()
    if (!document.fullscreenElement) {
      videoPlayerContainer.value?.requestFullscreen().catch(() => {})
      isFullscreen.value = true
    } else {
      document.exitFullscreen().catch(() => {})
      isFullscreen.value = false
    }
  } else if (e.key === 'i' || e.key === 'I') {
    e.preventDefault()
    togglePictureInPicture()
  } else if (e.key === 'Escape' && isMiniPlayer.value) {
    dockFromMiniPlayer()
  } else if (e.key === 'n' || e.key === 'N') {
    e.preventDefault()
    handleNextNav()
  }
}

// Online status event handler for auto-retry
const handleOnline = () => {
  if (lastFailedPayload.value) {
    saveVideoProgress(lastFailedPayload.value.seconds, false, true)
  }
}

// Unload / pagehide / visibilitychange sendBeacon handler
const handleBeforeUnload = () => {
  saveVideoProgress(currentSeconds.value, true)
}

const handleVisibilityChange = () => {
  if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
    saveVideoProgress(currentSeconds.value, true)
  }
}

onMounted(() => {
  if (typeof window !== 'undefined') {
    const params = new URLSearchParams(window.location.search)
    const tabParam = params.get('tab')
    if (tabParam && ['overview', 'content', 'resources', 'assessments', 'discussion'].includes(tabParam)) {
      activeTab.value = tabParam as any
    }
    checkHashAndHighlight()
    window.addEventListener('keydown', handleKeydown)
    window.addEventListener('beforeunload', handleBeforeUnload)
    window.addEventListener('pagehide', handleBeforeUnload)
    document.addEventListener('visibilitychange', handleVisibilityChange)
    window.addEventListener('online', handleOnline)
    window.addEventListener('click', closeCommentMenu)
    discussionPollTimer = setInterval(pollForNewComments, 30000)
  }
  startPlaybackSimulation()
})

onUnmounted(() => {
  if (progressTimer) clearInterval(progressTimer)
  if (codeAnimationTimer) clearInterval(codeAnimationTimer)
  if (retryTimer) clearTimeout(retryTimer)
  if (discussionPollTimer) clearInterval(discussionPollTimer)
  saveVideoProgress(currentSeconds.value, true)
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', handleKeydown)
    window.removeEventListener('beforeunload', handleBeforeUnload)
    window.removeEventListener('pagehide', handleBeforeUnload)
    document.removeEventListener('visibilitychange', handleVisibilityChange)
    window.removeEventListener('online', handleOnline)
    window.removeEventListener('click', closeCommentMenu)
  }
})
</script>

<template>
  <StudentLayout
    :title="`${(isKm ? (currentLesson?.kh_title || currentLesson?.title) : currentLesson?.title) || (isKm ? 'បន្ទប់រៀន' : 'Lesson Player')} — ${isKm ? (course.title_kh || course.title) : course.title}`"
    :breadcrumbs="localizedBreadcrumbs"
  >
    <div class="space-y-5 pb-24 relative">

      <!-- Toast Notification -->
      <transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="transform -translate-y-4 opacity-0"
        enter-to-class="transform translate-y-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="transform translate-y-0 opacity-100"
        leave-to-class="transform -translate-y-4 opacity-0"
      >
        <div
          v-if="showToast"
          :class="[
            toastType === 'success' ? 'bg-emerald-600 text-white border-emerald-400' :
            toastType === 'warning' ? 'bg-amber-600 text-white border-amber-400' :
            'bg-rose-600 text-white border-rose-400',
            'fixed top-20 right-6 z-50 p-4 rounded-2xl font-bold text-xs shadow-2xl flex items-center gap-3 border animate-in'
          ]"
        >
          <span class="text-base">{{ toastType === 'success' ? '🎉' : toastType === 'warning' ? '⚠️' : '❌' }}</span>
          <span>{{ toastMessage }}</span>
        </div>
      </transition>

      <!-- Retry Progress Toast (Top-right positioned, away from FAB button) -->
      <transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="transform -translate-y-2 opacity-0"
        enter-to-class="transform translate-y-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="transform translate-y-0 opacity-100"
        leave-to-class="transform -translate-y-2 opacity-0"
      >
        <div
          v-if="showRetryProgress"
          class="fixed top-24 right-6 z-50 p-3.5 rounded-2xl bg-slate-900/95 text-white border border-slate-700 shadow-2xl flex items-center gap-3 text-xs backdrop-blur-md"
        >
          <span class="text-amber-400">⚠️ Failed to sync progress</span>
          <button
            @click="saveVideoProgress(currentSeconds)"
            class="px-2.5 py-1 rounded-lg bg-purple-600 hover:bg-purple-500 text-white font-semibold transition-colors cursor-pointer"
          >
            Retry
          </button>
        </div>
      </transition>

      <!-- Skeleton loader during lesson switch -->
      <LessonSkeleton v-if="isSwitchingLesson" />

      <!-- MAIN GRID: Left 8 cols (~68%) Video/Hero & Tabs, Right 4 cols (~32%) Course Progress & Accordion -->
      <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT COLUMNS: Lesson Header, Pro Cinema Video Player / Study Stage, Unified Tabs, Bottom Actions -->
        <div :class="isTheaterMode ? 'lg:col-span-12' : 'lg:col-span-8'" class="space-y-5 min-w-0 transition-all duration-300">

          <Link :href="`/student/courses/${course.id}/overview`" prefetch="hover" cache-for="3m" class="nav-motion inline-flex max-w-full items-center gap-2 rounded-md text-sm leading-relaxed text-(color:--d-muted) transition-colors hover:text-(color:--d-ink)">
            <ArrowLeft class="size-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ isKm ? (course.title_kh || course.title) : course.title }}</span>
          </Link>

          <!-- 2. PRO CINEMA EDTECH VIDEO PLAYER (ONLY when real video exists) -->
          <div v-if="videoProvider !== 'none'" class="relative">
            <!-- Placeholder shown in main stage while Floating Mini-Player is active -->
            <div
              v-if="isMiniPlayer"
              :class="isTheaterMode ? 'aspect-[21/9] max-h-[72vh]' : 'aspect-video'"
              class="w-full rounded-[22px] bg-slate-900/95 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line flex flex-col items-center justify-center gap-3 text-center p-6"
            >
              <div class="w-12 h-12 rounded-2xl bg-indigo-500/15 border border-indigo-400/30 text-indigo-400 flex items-center justify-center">
                <PictureInPicture2 class="w-6 h-6" />
              </div>
              <p class="text-sm font-bold text-white">
                {{ isKm ? 'វីដេអូកំពុងលេងក្នុងអេក្រង់តូច (Mini-Player)' : 'Playing in Mini-Player' }}
              </p>
              <button
                type="button"
                @click="dockFromMiniPlayer"
                class="px-4 py-2 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) text-white text-xs font-bold shadow-md transition-all active:scale-95 cursor-pointer"
              >
                {{ isKm ? 'ត្រឡប់ទៅអេក្រង់ធំ' : 'Return to main player' }}
              </button>
            </div>

            <div
              ref="videoPlayerContainer"
              @mouseenter="handleVideoMouseEnter"
              @mousemove="revealControlsTemporarily"
              @mouseleave="handleVideoMouseLeave"
              :class="[
                isMiniPlayer
                  ? 'fixed bottom-5 right-5 z-50 w-[300px] sm:w-[390px] aspect-video rounded-2xl shadow-[0_18px_50px_rgba(0,0,0,0.55)] ring-1 ring-indigo-400/50'
                  : (isTheaterMode ? 'relative w-full aspect-[21/9] max-h-[72vh] rounded-[22px] border border-slate-200/80 dark:border-student-line shadow-[0_12px_40px_rgba(15,23,42,0.14)]' : 'relative w-full aspect-video rounded-[22px] border border-slate-200/80 dark:border-student-line shadow-[0_12px_40px_rgba(15,23,42,0.14)]'),
                'overflow-hidden bg-[#0c0e14] group select-none'
              ]"
            >
              <!-- Quick Dock/Close Button when in Floating Mini-Player -->
              <button
                v-if="isMiniPlayer"
                type="button"
                @click.stop="dockFromMiniPlayer"
                :title="isKm ? 'ត្រឡប់ទៅអេក្រង់ធំ (Esc)' : 'Return to main player (Esc)'"
                class="absolute top-2.5 right-2.5 z-40 w-7 h-7 rounded-full bg-black/70 hover:bg-indigo-600 text-white border border-white/20 flex items-center justify-center transition-colors cursor-pointer"
              >
                <X class="w-3.5 h-3.5" />
              </button>
            <!-- Video Playback Error State with Retry Button -->
            <div
              v-if="videoPlaybackError"
              class="absolute inset-0 flex flex-col items-center justify-center p-8 text-center bg-slate-950 text-white space-y-3 z-30"
            >
              <div class="w-14 h-14 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
              </div>
              <p class="text-sm font-semibold text-rose-300">
                {{ isKm ? 'មិនអាចផ្ទុកវីដេអូបានទេ' : 'Unable to load video' }}
              </p>
              <p class="text-xs text-slate-400 max-w-sm">
                {{ isKm ? 'សូមពិនិត្យមើលការភ្ជាប់អ៊ីនធឺណិត ឬចុចប៊ូតុងខាងក្រោមដើម្បីព្យាយាមម្តងទៀត។' : 'Please check your internet connection or click retry below.' }}
              </p>
              <button
                @click="retryVideoPlayback"
                type="button"
                class="px-5 py-2 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) text-white text-xs font-bold transition-all shadow-md inline-flex items-center gap-2 cursor-pointer"
              >
                <RefreshCw class="w-3.5 h-3.5" />
                <span>{{ isKm ? 'ព្យាយាមម្តងទៀត' : 'Retry' }}</span>
              </button>
            </div>

            <!-- 1. Native HTML5 Video Element (Direct MP4) -->
            <template v-else-if="videoProvider === 'mp4'">
              <video
                ref="html5VideoRef"
                :src="activeMp4Url"
                :poster="activePosterUrl || undefined"
                class="w-full h-full object-cover cursor-pointer"
                playsinline
                preload="metadata"
                @click="togglePlayPause"
                @dblclick="toggleFullscreenPlayer"
                @loadedmetadata="handleVideoLoadedMetadata"
                @progress="updateBufferedRange"
                @waiting="isBuffering = true"
                @playing="isBuffering = false; hasStartedVideoOnce = true; isVideoPlaying = true; revealControlsTemporarily()"
                @canplay="isBuffering = false"
                @play="hasStartedVideoOnce = true; isVideoPlaying = true; revealControlsTemporarily()"
                @pause="isVideoPlaying = false; showControlsOverlay = true; saveVideoProgress(html5VideoRef?.currentTime || currentSeconds)"
                @seeked="saveVideoProgress(html5VideoRef?.currentTime || currentSeconds)"
                @ended="isVideoPlaying = false; showControlsOverlay = true; saveVideoProgress(currentDuration)"
                @timeupdate="handleHtml5TimeUpdate"
                @enterpictureinpicture="isPipActive = true; isMiniPlayer = false"
                @leavepictureinpicture="isPipActive = false"
                @error="handleVideoError"
              ></video>

              <!-- Crisp Custom Thumbnail Poster Overlay (Before First Play) -->
              <img
                v-if="!hasStartedVideoOnce && activePosterUrl"
                :src="activePosterUrl"
                :alt="isKm ? (currentLesson.kh_title || currentLesson.title) : currentLesson.title"
                class="absolute inset-0 w-full h-full object-cover z-10 pointer-events-none"
              />

              <!-- Subtle Buffering Spinner -->
              <div
                v-if="isBuffering && isVideoPlaying"
                class="absolute inset-0 z-20 flex items-center justify-center pointer-events-none"
              >
                <div class="w-12 h-12 rounded-full bg-black/55 backdrop-blur-md flex items-center justify-center">
                  <div class="w-6 h-6 rounded-full border-2 border-indigo-400 border-t-transparent animate-spin"></div>
                </div>
              </div>

              <!-- Animated Center Action Feedback Pill (-10s, +10s, 1.5x, Muted) -->
              <transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 scale-90"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
              >
                <div
                  v-if="centerFeedbackText"
                  class="absolute inset-0 z-25 flex items-center justify-center pointer-events-none"
                >
                  <span class="px-4 py-2 rounded-full bg-black/75 backdrop-blur-md border border-white/15 text-white text-xs font-bold tracking-wide shadow-2xl">
                    {{ centerFeedbackText }}
                  </span>
                </div>
              </transition>

              <!-- Cinema Top Subtle Badge (Shows only when controls visible) -->
              <div
                class="absolute top-0 inset-x-0 z-20 px-4 pt-3.5 pb-8 bg-gradient-to-b from-black/65 via-black/25 to-transparent flex items-center justify-between gap-2 transition-opacity duration-300 pointer-events-none"
                :class="showControlsOverlay || !isVideoPlaying ? 'opacity-100' : 'opacity-0'"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <span class="px-2.5 py-1 rounded-full bg-black/45 backdrop-blur-md border border-white/15 text-white/95 text-[11px] font-semibold truncate max-w-[260px] sm:max-w-md">
                    {{ isKm ? (currentLesson.kh_title || currentLesson.title) : currentLesson.title }}
                  </span>
                </div>
                <span
                  :class="watchedMilestonePercent >= 100 || isLessonCompletedLocally
                    ? 'bg-emerald-500/85 text-white border-emerald-300/40'
                    : 'bg-black/45 text-white/90 border-white/15'"
                  class="px-2.5 py-1 rounded-full backdrop-blur-md border text-[11px] font-bold tabular-nums shrink-0 inline-flex items-center gap-1"
                >
                  <CheckCircle2 v-if="watchedMilestonePercent >= 100 || isLessonCompletedLocally" class="w-3 h-3" />
                  <span>{{ watchedMilestonePercent >= 100 || isLessonCompletedLocally
                    ? (isKm ? 'បានទស្សនាគ្រប់' : 'Watched')
                    : `${watchedMilestonePercent}%` }}</span>
                </span>
              </div>

              <!-- Gorgeous Central Play Button Overlay (When Paused) -->
              <transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
              >
                <div
                  v-if="!isVideoPlaying"
                  @click="togglePlayPause"
                  class="absolute inset-0 z-15 flex flex-col items-center justify-center bg-black/30 backdrop-blur-[1.5px] cursor-pointer group/overlay transition-all"
                >
                  <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-black/70 group-hover/overlay:bg-(--d-accent-fill) text-white flex items-center justify-center  ring-4 ring-white/20 group-hover/overlay:scale-110 group-hover/overlay:ring-white/35 transition-all duration-200">
                    <Play class="w-7 h-7 sm:w-8 sm:h-8 fill-white ml-1" />
                  </div>
                </div>
              </transition>
            </template>

            <!-- 2. YouTube Iframe Player (If YouTube URL) -->
            <div v-else-if="videoProvider === 'youtube'" class="w-full h-full bg-black">
              <iframe
                :src="youtubeEmbedUrl"
                class="w-full h-full border-0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
              ></iframe>
            </div>

            <!-- 3. FLOATING GLASSMORPHIC PRO CONTROL BAR (MP4) -->
            <div
              v-if="videoProvider === 'mp4' && !videoPlaybackError"
              class="absolute bottom-0 inset-x-0 z-25 px-4 pb-3.5 pt-10 bg-gradient-to-t from-black/90 via-black/55 to-transparent space-y-2.5 transition-opacity duration-300"
              :class="showControlsOverlay || !isVideoPlaying ? 'opacity-100' : 'opacity-0 pointer-events-none'"
            >
              <!-- Interactive Scrubber Bar with Buffer Track, Hover Dot & Time Tooltip -->
              <div
                @click="seekVideo"
                @mousemove="handleScrubberMouseMove"
                @mouseleave="scrubHoverPercent = null"
                :aria-label="isKm ? 'របាររំកិលវីដេអូ' : 'Seek progress bar'"
                class="relative w-full h-4 flex items-center cursor-pointer group/bar"
              >
                <!-- Floating Timestamp Preview Tooltip -->
                <div
                  v-if="scrubHoverPercent !== null"
                  class="absolute -top-7 transform -translate-x-1/2 px-2 py-0.5 rounded-md bg-slate-900/95 border border-white/15 text-white text-[10px] font-mono font-bold shadow-lg pointer-events-none z-30 tabular-nums"
                  :style="{ left: `clamp(24px, ${scrubHoverPercent}%, calc(100% - 24px))` }"
                >
                  {{ scrubHoverTime }}
                </div>

                <!-- Track Background -->
                <div class="w-full h-1.5 group-hover/bar:h-2 rounded-full bg-white/20 overflow-hidden relative transition-all">
                  <!-- Buffered Range -->
                  <div
                    class="absolute inset-y-0 left-0 bg-white/30 rounded-full transition-all duration-300"
                    :style="{ width: bufferedPercent + '%' }"
                  ></div>
                  <!-- Played Progress -->
                  <div
                    class="h-full bg-gradient-to-r from-(--d-accent-fill) via-(--d-accent-fill) to-(--d-accent-fill) rounded-full transition-all duration-100 relative"
                    :style="{ width: progressFillPercentage + '%' }"
                  ></div>
                </div>

                <!-- Glowing Scrubber Handle Dot -->
                <span
                  class="absolute w-3.5 h-3.5 rounded-full bg-white  ring-2 ring-indigo-500 transform -translate-x-1/2 scale-0 group-hover/bar:scale-100 transition-transform pointer-events-none"
                  :style="{ left: progressFillPercentage + '%' }"
                ></span>
              </div>

              <!-- Pro Controls Row -->
              <div class="flex items-center justify-between gap-2 text-white">
                <!-- Left Controls: Play, -10s, +10s, Volume Slider, Timestamp -->
                <div class="flex items-center gap-1.5 sm:gap-2">
                  <button
                    type="button"
                    @click="togglePlayPause"
                    :title="isVideoPlaying ? (isKm ? 'ផ្អាក (Space)' : 'Pause (Space)') : (isKm ? 'ចាក់វីដេអូ (Space)' : 'Play (Space)')"
                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-indigo-500 text-white flex items-center justify-center transition-all active:scale-95 cursor-pointer"
                  >
                    <Play v-if="!isVideoPlaying" class="w-3.5 h-3.5 fill-white ml-0.5" />
                    <Pause v-else class="w-3.5 h-3.5 fill-white" />
                  </button>

                  <button
                    type="button"
                    @click="skipBySeconds(-10)"
                    :title="isKm ? 'ថយក្រោយ 10 វិនាទី' : 'Rewind 10s'"
                    class="w-8 h-8 rounded-full hover:bg-white/15 text-white/90 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer"
                  >
                    <RotateCcw class="w-4 h-4" />
                  </button>

                  <button
                    type="button"
                    @click="skipBySeconds(10)"
                    :title="isKm ? 'ទៅមុខ 10 វិនាទី' : 'Forward 10s'"
                    class="w-8 h-8 rounded-full hover:bg-white/15 text-white/90 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer"
                  >
                    <RotateCw class="w-4 h-4" />
                  </button>

                  <!-- Mute + Smooth Expandable Volume Slider -->
                  <div class="flex items-center group/vol">
                    <button
                      type="button"
                      @click="toggleMute"
                      :title="isMuted ? (isKm ? 'បើកសំឡេង (M)' : 'Unmute (M)') : (isKm ? 'បិទសំឡេង (M)' : 'Mute (M)')"
                      class="w-8 h-8 rounded-full hover:bg-white/15 text-white/90 hover:text-white flex items-center justify-center transition-colors cursor-pointer"
                    >
                      <VolumeX v-if="isMuted || videoVolume === 0" class="w-4 h-4 text-rose-400" />
                      <Volume1 v-else-if="videoVolume < 0.5" class="w-4 h-4" />
                      <Volume2 v-else class="w-4 h-4" />
                    </button>
                    <div class="w-0 overflow-hidden group-hover/vol:w-16 focus-within:w-16 transition-all duration-200 flex items-center">
                      <input
                        type="range"
                        min="0"
                        max="1"
                        step="0.05"
                        :value="isMuted ? 0 : videoVolume"
                        @input="setVideoVolume(Number(($event.target as HTMLInputElement).value))"
                        :aria-label="isKm ? 'កម្រិតសំឡេង' : 'Volume'"
                        class="w-14 h-1 accent-indigo-400 cursor-pointer ml-1"
                      />
                    </div>
                  </div>

                  <span class="text-[11px] font-mono tabular-nums text-white/90 pl-1">
                    {{ currentWatchedFormatted }}
                    <span class="text-white/45 mx-0.5">/</span>
                    <span class="text-white/70">{{ currentDurationFormatted }}</span>
                  </span>
                </div>

                <!-- Right Controls: Note at Time, Speed Menu, PiP, Theater Mode, Fullscreen -->
                <div class="flex items-center gap-1 sm:gap-1.5">
                  <button
                    type="button"
                    @click="jumpToNoteAtCurrentTime"
                    :title="isKm ? 'កត់ត្រា ឬសួរសំណួរនៅនាទីនេះ' : 'Take note / ask at current timestamp'"
                    class="hidden sm:inline-flex items-center gap-1 h-7 px-2.5 rounded-full bg-white/10 hover:bg-indigo-500/80 text-white/90 hover:text-white text-[11px] font-semibold transition-all cursor-pointer"
                  >
                    <BookmarkPlus class="w-3.5 h-3.5" />
                    <span class="hidden md:inline">{{ isKm ? 'កត់ត្រា' : 'Note' }}</span>
                  </button>

                  <!-- Playback Speed Popover Menu -->
                  <div class="relative">
                    <button
                      type="button"
                      @click.stop="showSpeedMenu = !showSpeedMenu"
                      :title="isKm ? 'ល្បឿនវីដេអូ' : 'Playback speed'"
                      class="h-7 px-2.5 rounded-full bg-white/12 hover:bg-white/22 text-[11px] font-bold text-white transition-colors cursor-pointer tabular-nums"
                    >
                      {{ videoSpeed }}
                    </button>

                    <transition
                      enter-active-class="transition duration-150 ease-out"
                      enter-from-class="opacity-0 translate-y-1 scale-95"
                      enter-to-class="opacity-100 translate-y-0 scale-100"
                      leave-active-class="transition duration-100 ease-in"
                      leave-from-class="opacity-100 translate-y-0 scale-100"
                      leave-to-class="opacity-0 translate-y-1 scale-95"
                    >
                      <div
                        v-if="showSpeedMenu"
                        class="absolute bottom-9 right-0 w-24 py-1.5 rounded-xl bg-slate-900/95 backdrop-blur-md border border-white/15 shadow-2xl z-40"
                      >
                        <button
                          v-for="spd in speedOptions"
                          :key="spd"
                          type="button"
                          @click="selectPlaybackSpeed(spd)"
                          class="w-full px-3 py-1.5 text-left text-[11px] font-semibold flex items-center justify-between transition-colors cursor-pointer tabular-nums"
                          :class="videoSpeed === spd ? 'text-indigo-300 bg-indigo-500/20 font-bold' : 'text-slate-200 hover:bg-white/10'"
                        >
                          <span>{{ spd }}</span>
                          <span v-if="videoSpeed === spd" class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                        </button>
                      </div>
                    </transition>
                  </div>

                  <!-- Picture-in-Picture / Mini-Player -->
                  <button
                    type="button"
                    @click.stop="togglePictureInPicture"
                    :title="isPipActive || isMiniPlayer ? (isKm ? 'ចាកចេញពីអេក្រង់តូច (I)' : 'Exit Picture-in-Picture (I)') : (isKm ? 'បង្ហាញអេក្រង់តូច (PiP / I)' : 'Picture-in-Picture (I)')"
                    class="flex w-8 h-8 rounded-full hover:bg-white/15 items-center justify-center transition-colors cursor-pointer"
                    :class="isPipActive || isMiniPlayer ? 'text-indigo-300 bg-indigo-500/25' : 'text-white/90 hover:text-white'"
                  >
                    <PictureInPicture2 class="w-4 h-4" />
                  </button>

                  <!-- Theater / Wide Mode (Desktop) -->
                  <button
                    type="button"
                    @click="isTheaterMode = !isTheaterMode"
                    :title="isTheaterMode ? (isKm ? 'ទំហំធម្មតា' : 'Default view') : (isKm ? 'ទំហំធំ (Theater Mode)' : 'Theater mode')"
                    class="hidden lg:flex w-8 h-8 rounded-full hover:bg-white/15 items-center justify-center transition-colors cursor-pointer"
                    :class="isTheaterMode ? 'text-indigo-300 bg-indigo-500/25' : 'text-white/90 hover:text-white'"
                  >
                    <RectangleHorizontal class="w-4 h-4" />
                  </button>

                  <!-- Fullscreen -->
                  <button
                    type="button"
                    @click="toggleFullscreenPlayer"
                    :title="isFullscreen ? (isKm ? 'ចាកចេញពីពេញអេក្រង់ (F)' : 'Exit fullscreen (F)') : (isKm ? 'ពេញអេក្រង់ (F)' : 'Fullscreen (F)')"
                    class="w-8 h-8 rounded-full hover:bg-white/15 text-white/90 hover:text-white flex items-center justify-center transition-colors cursor-pointer"
                  >
                    <Minimize v-if="isFullscreen" class="w-4 h-4" />
                    <Maximize v-else class="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>
            </div>
          </div>

          <!-- Lesson title and previous / next -->
          <LessonHeader
            :title="isKm ? (currentLesson.kh_title || currentLesson.title) : currentLesson.title"
            :teacher-name="isKm ? (teacherNameKh || teacherDisplay) : teacherDisplay"
            :lesson-number="(currentLessonIndex >= 0 ? currentLessonIndex + 1 : 1)"
            :total-count="allOrderedLessons.length || totalLessonsCount || 1"
            :lesson-duration="displayDurationFormatted || null"
            :has-previous="!!previousLessonItem"
            :has-next="!!nextLessonItem"
            :is-next-locked="!!nextLessonItem?.is_locked"
            @previous="handlePreviousNav"
            @next="handleNextNav"
            @prefetch-previous="prefetchLessonById(previousLessonItem?.id)"
            @prefetch-next="prefetchLessonById(nextLessonItem?.id)"
          />

          <!-- 2b. YOUTUBE-STYLE ACTION BAR (Instructor + Thumbnail + Like + Share + Ask AI + Bookmark + More) -->
          <div
            v-if="videoProvider !== 'none'"
            class="bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-[20px] px-4 sm:px-5 py-3 shadow-[0_2px_14px_rgba(15,23,42,0.03)] flex flex-wrap items-center justify-between gap-3"
          >
            <!-- Left: Instructor Channel Identity + Add Thumbnail Pill -->
            <div class="flex items-center gap-3 min-w-0">
              <img
                v-if="lessonEngagement?.instructor_avatar"
                :src="lessonEngagement.instructor_avatar"
                :alt="isKm ? (teacherNameKh || teacherDisplay) : teacherDisplay"
                class="w-10 h-10 rounded-full object-cover ring-2 ring-indigo-100 dark:ring-indigo-900/50 shrink-0"
              />
              <span
                v-else
                class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs"
              >
                {{ instructorInitials }}
              </span>

              <div class="min-w-0">
                <p class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white truncate">
                  {{ isKm ? (teacherNameKh || teacherDisplay) : teacherDisplay }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums truncate">
                  {{ (lessonEngagement?.enrolled_count ?? 0) > 0
                    ? (isKm ? `និស្សិត ${lessonEngagement?.enrolled_count} នាក់` : `${lessonEngagement?.enrolled_count} students`)
                    : (isKm ? 'គ្រូបង្រៀនវគ្គសិក្សា' : 'Course Instructor') }}
                </p>
              </div>

              <button
                v-if="canManageThumbnail"
                type="button"
                @click="openThumbnailModal"
                class="ml-1 h-9 px-3.5 rounded-full bg-slate-100/90 dark:bg-student-raised hover:bg-indigo-50 dark:hover:bg-indigo-950/50 border border-slate-200/80 dark:border-student-line hover:border-indigo-200 dark:hover:border-indigo-700/60 text-slate-700 dark:text-slate-200 hover:text-indigo-700 dark:hover:text-indigo-300 text-xs font-semibold inline-flex items-center gap-1.5 transition-all active:scale-95 cursor-pointer shrink-0"
              >
                <ImagePlus class="w-3.5 h-3.5 text-indigo-500" />
                <span>{{ isKm ? 'ដាក់ Thumbnail' : 'Thumbnail' }}</span>
              </button>
            </div>

            <!-- Right: YouTube-Style Pill Action Buttons -->
            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
              <!-- Like Button with DB Counter -->
              <button
                type="button"
                @click="toggleLessonLike"
                :disabled="isTogglingLike"
                :aria-pressed="localLikedByMe ? 'true' : 'false'"
                :class="localLikedByMe
                  ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border-indigo-200/80 dark:border-indigo-700/50'
                  : 'bg-slate-100/90 dark:bg-student-raised hover:bg-slate-200/70 dark:hover:bg-student-raised text-slate-700 dark:text-slate-200 border-transparent'"
                class="h-9 px-3.5 rounded-full border text-xs font-bold inline-flex items-center gap-1.5 transition-all active:scale-95 cursor-pointer tabular-nums"
              >
                <ThumbsUp class="w-3.5 h-3.5 transition-transform" :class="localLikedByMe ? 'fill-indigo-600 dark:fill-indigo-400 scale-110' : ''" />
                <span>{{ localLikesCount }}</span>
              </button>

              <!-- Share Button -->
              <button
                type="button"
                @click="shareCurrentLesson"
                :title="isKm ? 'ចែករំលែកមេរៀន' : 'Share lesson'"
                class="h-9 px-3 sm:px-3.5 rounded-full bg-slate-100/90 dark:bg-student-raised hover:bg-slate-200/70 dark:hover:bg-student-raised text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center gap-1.5 transition-all active:scale-95 cursor-pointer"
              >
                <Share2 class="w-3.5 h-3.5" />
                <span class="hidden sm:inline">{{ isKm ? 'ចែករំលែក' : 'Share' }}</span>
              </button>

              <!-- Ask AI Button -->
              <button
                type="button"
                @click="openAiAssistant()"
                :title="isKm ? 'សួរ AI Tutor អំពីវីដេអូនេះ' : 'Ask AI Tutor'"
                class="h-9 w-9 sm:w-auto sm:px-3.5 rounded-full bg-indigo-50/90 dark:bg-indigo-950/50 hover:bg-indigo-100 dark:hover:bg-indigo-950/80 text-indigo-600 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/40 text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-all active:scale-95 cursor-pointer"
              >
                <Sparkles class="w-3.5 h-3.5" />
                <span class="hidden md:inline">{{ isKm ? 'សួរ AI' : 'Ask AI' }}</span>
              </button>

              <!-- Bookmark / Save Button -->
              <button
                type="button"
                @click="toggleLessonBookmark"
                :disabled="isTogglingBookmark"
                :aria-pressed="localBookmarkedByMe ? 'true' : 'false'"
                :title="localBookmarkedByMe ? (isKm ? 'បានរក្សាទុក' : 'Saved') : (isKm ? 'រក្សាទុកមេរៀន' : 'Save lesson')"
                :class="localBookmarkedByMe
                  ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border-indigo-200/80 dark:border-indigo-700/50'
                  : 'bg-slate-100/90 dark:bg-student-raised hover:bg-slate-200/70 dark:hover:bg-student-raised text-slate-700 dark:text-slate-200 border-transparent'"
                class="h-9 w-9 rounded-full border inline-flex items-center justify-center transition-all active:scale-95 cursor-pointer"
              >
                <Bookmark class="w-3.5 h-3.5" :class="localBookmarkedByMe ? 'fill-indigo-600 dark:fill-indigo-400' : ''" />
              </button>

              <!-- More Actions Popover -->
              <div class="relative">
                <button
                  type="button"
                  @click.stop="showMoreActionsMenu = !showMoreActionsMenu"
                  :aria-label="isKm ? 'មុខងារបន្ថែម' : 'More actions'"
                  class="h-9 w-9 rounded-full bg-slate-100/90 dark:bg-student-raised hover:bg-slate-200/70 dark:hover:bg-student-raised text-slate-700 dark:text-slate-200 inline-flex items-center justify-center transition-all active:scale-95 cursor-pointer"
                >
                  <MoreHorizontal class="w-4 h-4" />
                </button>

                <transition
                  enter-active-class="transition duration-150 ease-out"
                  enter-from-class="opacity-0 translate-y-1 scale-95"
                  enter-to-class="opacity-100 translate-y-0 scale-100"
                  leave-active-class="transition duration-100 ease-in"
                  leave-from-class="opacity-100 translate-y-0 scale-100"
                  leave-to-class="opacity-0 translate-y-1 scale-95"
                >
                  <div
                    v-if="showMoreActionsMenu"
                    class="absolute right-0 top-11 w-52 py-1.5 rounded-2xl bg-white dark:bg-student-panel border border-slate-200/90 dark:border-student-line shadow-xl z-40"
                  >
                    <button
                      type="button"
                      @click="showMoreActionsMenu = false; jumpToNoteAtCurrentTime()"
                      class="w-full px-3.5 py-2 text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-student-raised flex items-center gap-2 cursor-pointer"
                    >
                      <BookmarkPlus class="w-3.5 h-3.5 text-indigo-500" />
                      <span>{{ isKm ? 'កត់ត្រានៅនាទីបច្ចុប្បន្ន' : 'Note at current time' }}</span>
                    </button>
                    <button
                      type="button"
                      @click="showMoreActionsMenu = false; activeTab = 'resources'; scrollToLessonContent()"
                      class="w-full px-3.5 py-2 text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-student-raised flex items-center gap-2 cursor-pointer"
                    >
                      <FileText class="w-3.5 h-3.5 text-emerald-500" />
                      <span>{{ isKm ? 'ឯកសារសិក្សា' : 'Study Materials' }}</span>
                    </button>
                    <Link
                      :href="`/student/courses/${course.id}/overview`"
                      prefetch="hover"
                      cache-for="3m"
                      @click="showMoreActionsMenu = false"
                      class="w-full px-3.5 py-2 text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-student-raised flex items-center gap-2"
                    >
                      <BookOpen class="w-3.5 h-3.5 text-violet-500" />
                      <span>{{ isKm ? 'ព័ត៌មានវគ្គសិក្សា' : 'Course Overview' }}</span>
                    </Link>
                  </div>
                </transition>
              </div>
            </div>
          </div>

          <!-- THUMBNAIL UPLOAD / URL MODAL -->
          <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
          >
            <div
              v-if="showThumbnailModal"
              class="fixed inset-0 z-50 bg-black/55 backdrop-blur-xs flex items-center justify-center p-4"
              @click.self="showThumbnailModal = false"
            >
              <div class="w-full max-w-lg rounded-[24px] bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-student-line flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <ImagePlus class="w-4 h-4 text-indigo-500" />
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                      {{ isKm ? 'បន្ថែម ឬប្តូររូបភាព Thumbnail វីដេអូ' : 'Add or Change Video Thumbnail' }}
                    </h3>
                  </div>
                  <button
                    type="button"
                    @click="showThumbnailModal = false"
                    class="w-8 h-8 rounded-full hover:bg-slate-100 dark:hover:bg-student-raised text-slate-500 flex items-center justify-center cursor-pointer"
                  >
                    <X class="w-4 h-4" />
                  </button>
                </div>

                <div class="p-5 space-y-4">
                  <!-- Mode Switcher -->
                  <div class="flex items-center gap-2 p-1 rounded-full bg-slate-100 dark:bg-student-canvas">
                    <button
                      type="button"
                      @click="thumbnailInputMode = 'upload'"
                      :class="thumbnailInputMode === 'upload'
                        ? 'bg-white dark:bg-student-raised text-indigo-600 dark:text-indigo-300 font-bold shadow-xs'
                        : 'text-slate-600 dark:text-slate-400 font-medium'"
                      class="flex-1 py-2 rounded-full text-xs inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer"
                    >
                      <Upload class="w-3.5 h-3.5" />
                      <span>{{ isKm ? 'បញ្ចូលពីម៉ាស៊ីន' : 'Upload Image' }}</span>
                    </button>
                    <button
                      type="button"
                      @click="thumbnailInputMode = 'url'"
                      :class="thumbnailInputMode === 'url'
                        ? 'bg-white dark:bg-student-raised text-indigo-600 dark:text-indigo-300 font-bold shadow-xs'
                        : 'text-slate-600 dark:text-slate-400 font-medium'"
                      class="flex-1 py-2 rounded-full text-xs inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer"
                    >
                      <Link2 class="w-3.5 h-3.5" />
                      <span>{{ isKm ? 'បិទភ្ជាប់តំណ URL' : 'Image URL' }}</span>
                    </button>
                  </div>

                  <!-- Live 16:9 Preview -->
                  <div class="relative aspect-video w-full rounded-2xl overflow-hidden bg-slate-100 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line flex items-center justify-center">
                    <img
                      v-if="(thumbnailInputMode === 'url' ? thumbnailUrlInput : thumbnailPreviewData) || activePosterUrl"
                      :src="(thumbnailInputMode === 'url' ? thumbnailUrlInput : thumbnailPreviewData) || activePosterUrl || ''"
                      alt="Thumbnail Preview"
                      class="w-full h-full object-cover"
                    />
                    <div v-else class="text-center text-xs text-slate-400 space-y-1.5">
                      <ImagePlus class="w-8 h-8 mx-auto opacity-60" />
                      <p>{{ isKm ? 'មិនទាន់មានរូបភាព Thumbnail' : 'No thumbnail selected' }}</p>
                    </div>
                  </div>

                  <!-- Upload Picker -->
                  <div v-if="thumbnailInputMode === 'upload'" class="space-y-2">
                    <input
                      ref="thumbnailFileInputRef"
                      type="file"
                      accept="image/jpeg,image/png,image/webp"
                      class="hidden"
                      @change="handleThumbnailFileChange"
                    />
                    <button
                      type="button"
                      @click="thumbnailFileInputRef?.click()"
                      class="w-full py-3 rounded-xl border border-dashed border-indigo-300 dark:border-indigo-700/60 bg-indigo-50/50 dark:bg-indigo-950/30 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 text-xs font-bold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
                    >
                      <Upload class="w-4 h-4" />
                      <span>{{ isKm ? 'ជ្រើសរើសរូបភាព (JPG, PNG, WEBP)' : 'Choose Image (JPG, PNG, WEBP)' }}</span>
                    </button>
                  </div>

                  <!-- URL Input -->
                  <div v-else class="space-y-1.5">
                    <input
                      v-model="thumbnailUrlInput"
                      type="url"
                      :placeholder="isKm ? 'https://example.com/thumbnail.jpg' : 'https://example.com/thumbnail.jpg'"
                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-student-canvas border border-slate-200 dark:border-student-line text-xs text-slate-900 dark:text-white focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15"
                    />
                  </div>

                  <p v-if="thumbnailError" class="text-xs text-rose-600 dark:text-rose-400 font-medium">
                    {{ thumbnailError }}
                  </p>
                </div>

                <div class="px-5 py-3.5 bg-slate-50/70 dark:bg-student-canvas border-t border-slate-100 dark:border-student-line flex items-center justify-between gap-2">
                  <button
                    v-if="localLessonThumbnail"
                    type="button"
                    @click="saveLessonThumbnail(true)"
                    :disabled="isSavingThumbnail"
                    class="px-3.5 py-2 rounded-full text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                    <span>{{ isKm ? 'លុបរូបភាព' : 'Reset' }}</span>
                  </button>
                  <span v-else></span>

                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      @click="showThumbnailModal = false"
                      class="px-4 py-2 rounded-full text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-student-raised cursor-pointer"
                    >
                      {{ isKm ? 'បោះបង់' : 'Cancel' }}
                    </button>
                    <button
                      type="button"
                      @click="saveLessonThumbnail(false)"
                      :disabled="isSavingThumbnail"
                      class="px-5 py-2 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) text-white text-xs font-bold  cursor-pointer disabled:opacity-60"
                    >
                      {{ isSavingThumbnail ? (isKm ? 'កំពុងរក្សាទុក...' : 'Saving...') : (isKm ? 'រក្សាទុក Thumbnail' : 'Save Thumbnail') }}
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </transition>

          <!-- Soft Study Stage (When no video URL is attached) -->
          <LessonHero
            v-if="videoProvider === 'none'"
            :title="isKm ? (currentLesson.kh_title || currentLesson.title) : currentLesson.title"
            :description="currentLesson.summary || course.description"
            :lesson-type="currentLesson.type === 'lab' ? 'lab' : 'reading'"
            :duration-formatted="displayDurationFormatted || formatSeconds(currentLesson.duration_seconds)"
            :lesson-number="(currentLessonIndex >= 0 ? currentLessonIndex + 1 : 1)"
            :total-lessons="allOrderedLessons.length || totalLessonsCount || 1"
            :resources-count="localResources?.length || 0"
            :objectives="currentLesson.objectives"
            :thumbnail-url="course.thumbnail || null"
            @start-lesson="() => { activeTab = 'content'; scrollToLessonContent() }"
            @read-materials="() => { activeTab = 'resources'; scrollToLessonContent() }"
            @ask-ai="openAiAssistant()"
          />

          <!-- Lesson Completion Requirements (Policy) -->
          <div
            class="relative overflow-hidden rounded-[22px] border border-slate-200/80 dark:border-student-line shadow-[0_4px_24px_rgba(15,23,42,0.03)] transition-colors"
            :class="isLessonCompletedLocally
              ? 'bg-gradient-to-br from-white via-white to-emerald-50/50 dark:from-student-panel dark:via-student-panel dark:to-student-panel'
              : 'bg-gradient-to-br from-white via-white to-indigo-50/50 dark:from-student-panel dark:via-student-panel dark:to-student-panel'"
          >
            <div
              class="absolute inset-x-0 top-0 h-[2px]"
              :class="isLessonCompletedLocally
                ? 'bg-gradient-to-r from-emerald-400/0 via-emerald-400/70 to-emerald-400/0'
                : 'bg-gradient-to-r from-indigo-400/0 via-indigo-500/60 to-violet-400/0'"
            ></div>

            <div class="p-4 sm:p-5 space-y-4">
              <!-- Header -->
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                  <span
                    class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 ring-1"
                    :class="isLessonCompletedLocally
                      ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 ring-emerald-200/70 dark:ring-emerald-800/50'
                      : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 ring-indigo-200/70 dark:ring-indigo-800/50'"
                  >
                    <CheckCircle2 v-if="isLessonCompletedLocally" class="w-[18px] h-[18px]" />
                    <Clock v-else class="w-[18px] h-[18px]" />
                  </span>
                  <div class="min-w-0">
                    <h3 class="text-[13px] sm:text-sm font-bold tracking-tight text-slate-900 dark:text-white font-['Kantumruy_Pro',sans-serif]">
                      {{ isKm ? 'លក្ខខណ្ឌបញ្ចប់មេរៀន' : 'Lesson Completion Requirements' }}
                    </h3>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 leading-snug font-['Kantumruy_Pro',sans-serif]">
                      {{ isKm
                        ? 'បញ្ចប់សកម្មភាពខាងក្រោម រួច Server នឹងបញ្ជាក់ការបញ្ចប់មេរៀន។'
                        : 'Complete the activities below and the server will confirm this lesson.' }}
                    </p>
                  </div>
                </div>
                <span
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold border shrink-0"
                  :class="isLessonCompletedLocally
                    ? 'bg-emerald-50/90 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200/70 dark:border-emerald-800/40'
                    : 'bg-amber-50/90 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border-amber-200/70 dark:border-amber-800/40'"
                >
                  <span
                    class="w-1.5 h-1.5 rounded-full"
                    :class="isLessonCompletedLocally ? 'bg-emerald-500' : 'bg-amber-500'"
                  ></span>
                  <span class="font-['Kantumruy_Pro',sans-serif]">
                    {{ isLessonCompletedLocally ? (isKm ? 'បានបញ្ចប់' : 'Completed') : (isKm ? 'មិនទាន់បញ្ចប់' : 'Not completed') }}
                  </span>
                </span>
              </div>

              <!-- Completed success state with updated progress line -->
              <div
                v-if="isLessonCompletedLocally"
                class="rounded-2xl border border-emerald-200/70 dark:border-emerald-800/40 bg-emerald-50/70 dark:bg-emerald-950/25 p-3.5 sm:p-4 space-y-3"
              >
                <div class="flex flex-wrap items-center justify-between gap-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-[0_4px_12px_rgba(16,185,129,0.3)] shrink-0">
                      <CheckCircle2 class="w-[18px] h-[18px]" />
                    </span>
                    <div class="min-w-0">
                      <p class="text-xs sm:text-[13px] font-bold text-emerald-800 dark:text-emerald-200 font-['Kantumruy_Pro',sans-serif]">
                        ✓ {{ isKm ? 'បានបញ្ចប់មេរៀននេះ' : 'Lesson completed' }}
                      </p>
                      <p class="mt-0.5 text-[11px] text-emerald-600/90 dark:text-emerald-300/80 font-['Kantumruy_Pro',sans-serif]">
                        {{ isKm ? 'វឌ្ឍនភាពវគ្គសិក្សាត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយ Server' : 'Course progress was updated by the server' }}
                      </p>
                    </div>
                  </div>
                  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/80 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-800/40 text-[11px] font-bold text-emerald-700 dark:text-emerald-300 tabular-nums shrink-0">
                    <span>{{ isKm ? 'វគ្គសិក្សា' : 'Course' }}</span>
                    <span class="opacity-40">•</span>
                    <span>{{ localCompletedCount }}/{{ totalLessonsCount || allOrderedLessons.length }} • {{ localProgressPercent }}%</span>
                  </span>
                </div>
                <div class="h-1.5 rounded-full bg-emerald-200/70 dark:bg-emerald-900/50 overflow-hidden">
                  <div
                    class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 transition-all duration-500"
                    :style="{ width: localProgressPercent + '%' }"
                  ></div>
                </div>
              </div>

              <template v-else>
                <div class="rounded-2xl border border-slate-200/80 dark:border-student-line bg-white/70 dark:bg-student-panel overflow-hidden divide-y divide-slate-200/70 dark:divide-student-line">
                  <!-- Video rule -->
                  <div v-if="reqHasVideo" class="p-3.5 sm:p-4 space-y-3">
                    <div class="flex items-start gap-3">
                      <span
                        class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                        :class="reqWatchSatisfied
                          ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400'
                          : 'bg-indigo-100/80 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300'"
                      >
                        <CheckCircle2 v-if="reqWatchSatisfied" class="w-4 h-4" />
                        <Play v-else class="w-4 h-4 fill-current" />
                      </span>
                      <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                          <p class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 leading-relaxed font-['Kantumruy_Pro',sans-serif]">
                            {{ isKm
                              ? `ត្រូវមើលវីដេអូឱ្យចប់ ${reqWatchRequiredPercent}% ទើបអាចបញ្ចប់មេរៀននេះ`
                              : `Watch at least ${reqWatchRequiredPercent}% of the video to complete this lesson.` }}
                          </p>
                          <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold tabular-nums shrink-0"
                            :class="reqWatchSatisfied
                              ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                              : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300'"
                          >
                            {{ reqWatchedPercent }}% <span class="opacity-40">/</span> {{ reqWatchRequiredPercent }}%
                          </span>
                        </div>
                        <p class="mt-1 text-[11px] leading-snug text-slate-500 dark:text-slate-400 font-['Kantumruy_Pro',sans-serif]">
                          {{ reqWatchSatisfied
                            ? (isKm ? 'អ្នកបានមើលគ្រប់គ្រាន់ហើយ អាចចុចបញ្ចប់មេរៀនបាន។' : 'You have watched enough — you can complete the lesson now.')
                            : (isKm
                              ? `មើលរួច ${reqWatchedPercent}% — ត្រូវការបន្ថែម ${reqWatchRemainingPercent}% ទៀត។`
                              : `Watched ${reqWatchedPercent}% — ${reqWatchRemainingPercent}% more needed.`) }}
                        </p>
                      </div>
                    </div>
                    <div class="relative h-2 rounded-full bg-slate-200/80 dark:bg-student-raised overflow-hidden">
                      <div
                        class="h-full rounded-full transition-all duration-500 ease-out"
                        :class="reqWatchSatisfied
                          ? 'bg-gradient-to-r from-emerald-400 to-emerald-500'
                          : 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill)'"
                        :style="{ width: reqWatchedPercent + '%' }"
                      ></div>
                      <span
                        v-if="reqWatchRequiredPercent < 100"
                        class="absolute top-0 bottom-0 w-[2px] -translate-x-full bg-white/90 dark:bg-student-panel"
                        :style="{ left: reqWatchRequiredPercent + '%' }"
                      ></span>
                    </div>
                  </div>

                  <!-- Linked Quiz / Assignment rules -->
                  <div
                    v-for="a in reqAssessments"
                    :key="a.id"
                    class="p-3.5 sm:p-4 flex flex-wrap items-center justify-between gap-3"
                  >
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                      <span
                        class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                        :class="a.satisfied
                          ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400'
                          : 'bg-amber-100/80 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'"
                      >
                        <CheckCircle2 v-if="a.satisfied" class="w-4 h-4" />
                        <FileText v-else class="w-4 h-4" />
                      </span>
                      <div class="min-w-0">
                        <p class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 truncate">{{ a.title }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 font-['Kantumruy_Pro',sans-serif]">
                          <span>{{ a.is_assignment ? (isKm ? 'កិច្ចការ' : 'Assignment') : (isKm ? 'កម្រងសំណួរ' : 'Quiz') }}</span>
                          <template v-if="Number(a.passing_score) > 0">
                            <span class="opacity-40">•</span>
                            <span>{{ isKm ? 'ពិន្ទុជាប់' : 'Pass' }} {{ a.passing_score }}%</span>
                          </template>
                          <span class="opacity-40">•</span>
                          <span
                            class="font-semibold"
                            :class="a.satisfied ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                          >
                            {{ a.satisfied ? (isKm ? 'បានបំពេញ' : 'Satisfied') : (isKm ? 'ត្រូវបំពេញជាមុន' : 'Required first') }}
                          </span>
                        </p>
                      </div>
                    </div>
                    <span
                      v-if="a.satisfied"
                      class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-800/40 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold shrink-0"
                    >
                      <CheckCircle2 class="w-3.5 h-3.5" />
                      {{ isKm ? 'រួចរាល់' : 'Done' }}
                    </span>
                    <Link
                      v-else
                      :href="a.href"
                      class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) text-white text-[11px] font-bold  active:scale-95 transition-all shrink-0"
                    >
                      <span>{{ isKm ? 'បំពេញឥឡូវនេះ' : 'Complete now' }}</span>
                      <ArrowRight class="w-3.5 h-3.5" />
                    </Link>
                  </div>

                  <!-- Default click rule (reading / text lessons) -->
                  <div
                    v-if="!reqHasVideo && reqAssessments.length === 0"
                    class="p-3.5 sm:p-4 flex items-center gap-3"
                  >
                    <span class="w-9 h-9 rounded-xl bg-indigo-100/80 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                      <FileText class="w-4 h-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                      <p class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 leading-relaxed font-['Kantumruy_Pro',sans-serif]">
                        {{ isKm ? 'មេរៀនអាននេះអាចបញ្ចប់បានដោយចុចប៊ូតុងខាងក្រោម។' : 'This reading lesson can be completed by clicking the button below.' }}
                      </p>
                      <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 leading-snug font-['Kantumruy_Pro',sans-serif]">
                        {{ isKm
                          ? 'ចុច «បញ្ចប់មេរៀន និងបន្ត» ឬ «បញ្ចប់ Course» ដើម្បីបញ្ជាក់ការបញ្ចប់។'
                          : 'Click "Complete Lesson & Continue" or "Complete Course" to confirm completion.' }}
                      </p>
                    </div>
                  </div>
                </div>

                <div
                  v-if="reqAssessments.length > 0"
                  class="flex items-start gap-2 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/25 border border-indigo-100 dark:border-indigo-900/40 px-3 py-2 text-[11px] leading-relaxed text-indigo-700 dark:text-indigo-300 font-['Kantumruy_Pro',sans-serif]"
                >
                  <Sparkles class="w-3.5 h-3.5 mt-0.5 shrink-0" />
                  <span>
                    {{ isKm
                      ? 'បន្ទាប់ពីបំពេញ Quiz/Assignment សូមចុច «បញ្ចប់មេរៀន និងបន្ត» ឬ «បញ្ចប់ Course» ដើម្បីបញ្ជាក់ការបញ្ចប់។'
                      : 'After finishing the quiz/assignment, click "Complete Lesson & Continue" or "Complete Course" to confirm completion.' }}
                  </span>
                </div>
              </template>
            </div>
          </div>

          <!-- 3. UNIFIED SEAMLESS TABS + CONTENT CARD (Zero gap between tabs and panels) -->
          <div
            id="lesson-content-section"
            class="scroll-mt-24 rounded-[22px] border border-slate-200/80 dark:border-student-line bg-white dark:bg-student-panel shadow-[0_4px_24px_rgba(15,23,42,0.03)] overflow-hidden"
          >
            <LessonTabs
              v-model="activeTab"
              :resources-count="localResources?.length || 0"
              :assessments-count="assessments?.length || 0"
              :discussion-count="localComments?.length || 0"
            />

          <!-- TAB CONTENT: Overview -->
          <div
            v-show="activeTab === 'overview'"
            id="panel-overview"
            role="tabpanel"
            aria-labelledby="tab-overview"
            class="space-y-5 p-5 sm:p-6"
          >
            <!-- About This Lesson Section (Only show if summary from DB exists) -->
            <div v-if="currentLesson.summary" class="space-y-2">
              <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                {{ isKm ? 'អំពីមេរៀននេះ' : 'About this lesson' }}
              </h3>
              <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-['Kantumruy_Pro',sans-serif]">
                {{ currentLesson.summary }}
              </p>
            </div>

            <!-- What you will learn Section (Only show if objectives from DB exist) -->
            <div v-if="currentLesson.objectives && currentLesson.objectives.length > 0" class="space-y-2.5">
              <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">
                {{ isKm ? 'អ្វីដែលអ្នកនឹងរៀន' : 'What you will learn' }}
              </h4>
              <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-['Kantumruy_Pro',sans-serif]">
                <li v-for="(obj, idx) in currentLesson.objectives" :key="idx" class="flex items-start gap-2.5">
                  <CheckCircle2 class="w-4 h-4 text-emerald-500 mt-0.5 shrink-0" />
                  <span>{{ obj }}</span>
                </li>
              </ul>
            </div>

            <!-- Structured Fallback Overview if lesson summary & objectives are empty -->
            <div
              v-if="!currentLesson.summary && (!currentLesson.objectives || currentLesson.objectives.length === 0)"
              class="p-5 sm:p-6 bg-slate-50/80 dark:bg-student-canvas rounded-2xl border border-slate-200/80 dark:border-student-line space-y-3"
            >
              <div class="flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3">
                  <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                    <BookOpen class="w-4 h-4" />
                  </span>
                  <div>
                    <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">{{ isKm ? (currentLesson.kh_title || currentLesson.title) : currentLesson.title }}</h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                      {{ isKm ? (course.title_kh || course.title) : course.title }}
                      <span v-if="teacherNameKh || teacherName"> • {{ isKm ? (teacherNameKh || teacherName) : teacherName }}</span>
                    </p>
                  </div>
                </div>
                <span v-if="displayDurationFormatted" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line text-[11px] font-semibold text-slate-600 dark:text-slate-300 tabular-nums">
                  <Clock class="w-3.5 h-3.5 text-indigo-500" />
                  {{ displayDurationFormatted }}
                </span>
              </div>
              <p v-if="course.description" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ course.description }}
              </p>
              <p v-else class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                {{ isKm
                  ? 'សិក្សាមេរៀននេះ និងពិនិត្យមើលខ្លឹមសារមេរៀន ឬសួរ AI Assistant ដើម្បីទទួលបានការពន្យល់លម្អិត។'
                  : 'Study this lesson and review the notes or ask the AI Assistant for detailed explanations.' }}
              </p>
            </div>

            <!-- Need help banner with Ask AI Assistant -->
            <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-indigo-50/70 via-white to-violet-50/70 dark:from-indigo-950/40 dark:via-student-panel dark:to-violet-950/30 border border-indigo-200/70 dark:border-indigo-800/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div>
                <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                  {{ isKm ? 'ត្រូវការជំនួយក្នុងការយល់មេរៀននេះមែនទេ?' : 'Need help understanding this lesson?' }}
                </h4>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                  {{ isKm
                    ? 'សួរ AI Assistant ដើម្បីឲ្យជួយពន្យល់ សង្ខេប ឬផ្តល់ឧទាហរណ៍បន្ថែម។'
                    : `${studentFirstName ? `Hello ${studentFirstName}! ` : ''}Ask our AI Assistant to explain or give you examples.` }}
                </p>
              </div>

              <button
                @click="openAiAssistant()"
                :aria-label="isKm ? 'សួរ AI Assistant' : 'Ask AI Assistant'"
                type="button"
                class="px-4 py-2.5 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) text-white font-bold text-xs  flex items-center justify-center gap-1.5 transition-all active:scale-95 cursor-pointer shrink-0"
              >
                <Sparkles class="w-3.5 h-3.5" />
                <span>{{ isKm ? 'សួរ AI Assistant' : 'Ask AI Assistant' }}</span>
                <ChevronRight class="w-3.5 h-3.5" />
              </button>
            </div>
          </div>

          <!-- TAB CONTENT: Lesson Content -->
          <div
            v-show="activeTab === 'content'"
            id="panel-content"
            role="tabpanel"
            aria-labelledby="tab-content"
            class="space-y-4 p-5 sm:p-6"
          >
            <div
              v-if="currentLesson.content && currentLesson.content.trim()"
              class="bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line p-5 sm:p-6 rounded-2xl space-y-4"
            >
              <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-student-line">
                <h4 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                  <BookOpen class="w-4 h-4 text-indigo-500" />
                  <span>{{ isKm ? 'ខ្លឹមសារមេរៀន និងកំណត់ត្រា' : 'Lesson Content & Notes' }}</span>
                </h4>
              </div>
              <div
                @click="handleContentClick"
                class="lesson-markdown-body text-xs sm:text-sm leading-[1.85] text-slate-700 dark:text-slate-300 font-['Kantumruy_Pro',sans-serif] max-w-[75ch] space-y-3"
                v-html="parsedContent"
              ></div>
            </div>

            <div
              v-else
              class="p-5 sm:p-6 bg-slate-50/80 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line rounded-2xl space-y-4"
            >
              <div class="flex items-start justify-between gap-3 flex-wrap">
                <div class="space-y-1.5">
                  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold border border-indigo-200/60 dark:border-indigo-800/40">
                    <BookOpen class="w-3.5 h-3.5" />
                    {{ isKm ? 'មគ្គុទ្ទេសក៍សិក្សា' : 'Study Guide' }}
                  </span>
                  <h4 class="text-base font-bold text-slate-900 dark:text-white leading-snug">
                    {{ isKm ? (currentLesson.kh_title || currentLesson.title) : currentLesson.title }}
                  </h4>
                </div>
                <button
                  type="button"
                  @click="openAiAssistant()"
                  class="min-h-[40px] px-4 py-2 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) text-white text-xs font-bold  hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                >
                  <Sparkles class="w-3.5 h-3.5" />
                  <span>{{ isKm ? 'សួរ AI Tutor សង្ខេបមេរៀន' : 'Ask AI Tutor for Notes' }}</span>
                </button>
              </div>
              <p class="text-sm sm:text-[15px] text-slate-700 dark:text-slate-300 leading-relaxed">
                {{ currentLesson.summary || course.description || (isKm
                  ? 'សូមពិនិត្យមើលឯកសារជំនួយក្នុងផ្ទាំង ឯកសារ ឬប្រើប្រាស់ AI Tutor ដើម្បីទទួលបានការពន្យល់លម្អិតអំពីមេរៀននេះ។'
                  : 'Check the Materials tab for study guides or use AI Tutor for a detailed explanation of this lesson.') }}
              </p>
            </div>
          </div>

          <!-- TAB CONTENT: Resources -->
          <div
            v-show="activeTab === 'resources'"
            id="panel-resources"
            role="tabpanel"
            aria-labelledby="tab-resources"
            class="space-y-3 p-5 sm:p-6"
          >
            <div v-if="localResources && localResources.length > 0" class="space-y-2.5">
              <div
                v-for="res in localResources"
                :key="res.id"
                class="group p-4 bg-slate-50/70 dark:bg-student-canvas hover:bg-emerald-50/35 dark:hover:bg-emerald-950/20 border border-slate-200/80 dark:border-student-line hover:border-emerald-200/80 dark:hover:border-emerald-800/40 rounded-2xl flex items-center justify-between gap-3 text-xs transition-all"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-10 h-10 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex flex-col items-center justify-center shrink-0">
                    <FileText class="w-4 h-4" />
                    <span class="text-[8px] font-black uppercase leading-none mt-0.5">{{ (res.file_extension || 'FILE').slice(0, 4) }}</span>
                  </div>
                  <div class="min-w-0">
                    <p class="font-bold text-slate-900 dark:text-white truncate text-xs sm:text-sm">{{ res.title }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                      {{ res.file_extension || 'FILE' }}
                      <template v-if="res.formatted_size"> • {{ res.formatted_size }}</template>
                    </p>
                  </div>
                </div>
                <a
                  :href="res.download_url || `/student/lessons/${currentLesson.id}/resources/${res.id}`"
                  target="_blank"
                  rel="noopener"
                  class="px-4 py-2 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white text-xs font-bold shadow-[0_3px_10px_rgba(16,185,129,0.24)] transition-all active:scale-95 cursor-pointer flex items-center gap-1.5 shrink-0"
                >
                  <Download class="w-3.5 h-3.5" />
                  <span>{{ isKm ? 'ទាញយក' : 'Download' }}</span>
                </a>
              </div>
            </div>

            <div
              v-else
              class="p-8 text-center text-xs text-slate-500 dark:text-slate-400 bg-slate-50/60 dark:bg-student-canvas border border-dashed border-slate-200 dark:border-student-line rounded-2xl space-y-2"
            >
              <FolderOpen class="w-8 h-8 mx-auto text-slate-300 dark:text-slate-600" />
              <p class="font-semibold text-slate-700 dark:text-slate-200">
                {{ isKm ? 'គ្មានឯកសារទាញយកសម្រាប់មេរៀននេះនៅឡើយទេ។' : 'No downloadable resources for this lesson yet.' }}
              </p>
            </div>
          </div>

          <!-- TAB CONTENT: Test / Assessments (Links to existing Student Assessment pages) -->
          <div
            v-if="assessments && assessments.length > 0"
            v-show="activeTab === 'assessments'"
            id="panel-assessments"
            role="tabpanel"
            aria-labelledby="tab-assessments"
            class="space-y-4 p-5 sm:p-6"
          >
            <div class="grid grid-cols-1 gap-3">
              <Link
                v-for="item in assessments"
                :key="item.id"
                :href="item.href"
                prefetch="hover"
                cache-for="3m"
                class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50/70 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line hover:border-indigo-300 dark:hover:border-indigo-700/60 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/20 transition-all group"
              >
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300">
                      {{ item.type }}
                    </span>
                    <span v-if="item.time_limit_minutes" class="inline-flex items-center gap-1 text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                      <Clock class="w-3 h-3" />
                      {{ item.time_limit_minutes }}{{ isKm ? ' នាទី' : 'm' }}
                    </span>
                  </div>
                  <p class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 mt-1.5 truncate">
                    {{ isKm ? (item.title_kh || item.title) : item.title }}
                  </p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) group-hover:from-(--d-accent-hover) group-hover:to-(--d-accent-hover) text-white text-xs font-bold shrink-0  transition-all">
                  <span>{{ isKm ? 'ចូលធ្វើតេស្ត' : 'Start Test' }}</span>
                  <ArrowRight class="w-3.5 h-3.5" />
                </span>
              </Link>
            </div>
          </div>

          <!-- TAB CONTENT: Discussion -->
          <div
            v-show="activeTab === 'discussion'"
            id="panel-discussion"
            role="tabpanel"
            aria-labelledby="tab-discussion"
            class="space-y-6 p-5 sm:p-6"
          >
            <!-- Floating New Questions Notification Pill -->
            <transition
              enter-active-class="transition duration-200 ease-out"
              enter-from-class="transform -translate-y-2 opacity-0"
              enter-to-class="transform translate-y-0 opacity-100"
              leave-active-class="transition duration-150 ease-in"
              leave-from-class="transform translate-y-0 opacity-100"
              leave-to-class="transform -translate-y-2 opacity-0"
            >
              <div v-if="newCommentsPillCount > 0" class="flex justify-center sticky top-2 z-20">
                <button
                  @click="fetchComments(1, false)"
                  class="px-4 py-1.5 rounded-full bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xl flex items-center gap-2 cursor-pointer transition-all hover:scale-105"
                >
                  <span class="animate-bounce">⬆</span>
                  <span>{{ newCommentsPillCount }} new comment{{ newCommentsPillCount > 1 ? 's' : '' }} · Click to refresh</span>
                </button>
              </div>
            </transition>

            <!-- Discussion Header Toolbar: Filters & Sorting -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-1">
              <!-- Filter Chips -->
              <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 custom-scrollbar">
                <button
                  type="button"
                  @click="discussionFilter = 'all'"
                  :class="[
                    discussionFilter === 'all'
                      ? 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) text-white font-bold '
                      : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-student-raised font-medium',
                    'px-3.5 py-1.5 rounded-full text-xs transition-all cursor-pointer shrink-0 flex items-center gap-1.5'
                  ]"
                >
                  <span>{{ isKm ? 'ទាំងអស់' : 'All' }}</span>
                  <span
                    :class="discussionFilter === 'all' ? 'bg-white/20 text-white' : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                    class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                  >
                    {{ discussionCounts.all }}
                  </span>
                </button>

                <button
                  type="button"
                  @click="discussionFilter = 'unanswered'"
                  :class="[
                    discussionFilter === 'unanswered'
                      ? 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) text-white font-bold '
                      : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-student-raised font-medium',
                    'px-3.5 py-1.5 rounded-full text-xs transition-all cursor-pointer shrink-0 flex items-center gap-1.5'
                  ]"
                >
                  <span>{{ isKm ? 'មិនទាន់ឆ្លើយ' : 'Unanswered' }}</span>
                  <span
                    :class="discussionFilter === 'unanswered' ? 'bg-white/20 text-white' : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                    class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                  >
                    {{ discussionCounts.unanswered }}
                  </span>
                </button>

                <button
                  type="button"
                  @click="discussionFilter = 'answered'"
                  :class="[
                    discussionFilter === 'answered'
                      ? 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) text-white font-bold '
                      : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-student-raised font-medium',
                    'px-3.5 py-1.5 rounded-full text-xs transition-all cursor-pointer shrink-0 flex items-center gap-1.5'
                  ]"
                >
                  <span>{{ isKm ? 'បានឆ្លើយរួច' : 'Answered' }}</span>
                  <span
                    :class="discussionFilter === 'answered' ? 'bg-white/20 text-white' : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                    class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                  >
                    {{ discussionCounts.answered }}
                  </span>
                </button>

                <button
                  type="button"
                  @click="discussionFilter = 'mine'"
                  :class="[
                    discussionFilter === 'mine'
                      ? 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) text-white font-bold '
                      : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-student-raised font-medium',
                    'px-3.5 py-1.5 rounded-full text-xs transition-all cursor-pointer shrink-0 flex items-center gap-1.5'
                  ]"
                >
                  <span>{{ isKm ? 'សំណួររបស់ខ្ញុំ' : 'My Questions' }}</span>
                  <span
                    :class="discussionFilter === 'mine' ? 'bg-white/20 text-white' : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                    class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                  >
                    {{ discussionCounts.mine }}
                  </span>
                </button>
              </div>

              <!-- Sort Dropdown -->
              <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                  {{ isKm ? 'តម្រៀបតាម៖' : 'Sort by:' }}
                </span>
                <div class="relative">
                  <select
                    v-model="discussionSort"
                    class="appearance-none text-xs bg-white dark:bg-student-raised border border-slate-200/90 dark:border-student-line rounded-full pl-3.5 pr-8 py-1.5 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-indigo-400 font-medium cursor-pointer"
                  >
                    <option value="newest">{{ isKm ? 'ថ្មីបំផុត' : 'Newest First' }}</option>
                    <option value="oldest">{{ isKm ? 'ចាស់បំផុត' : 'Oldest First' }}</option>
                    <option value="helpful">{{ isKm ? 'មានប្រយោជន៍បំផុត' : 'Most Helpful' }}</option>
                  </select>
                  <ChevronDown class="w-3.5 h-3.5 text-slate-400 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" />
                </div>
              </div>
            </div>

            <!-- Question Composer Card -->
            <div class="p-4 sm:p-5 bg-slate-50/70 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line rounded-2xl space-y-3 transition-all">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                  <MessageSquare class="w-4 h-4 text-indigo-500" />
                  <span>{{ isKm ? 'សួរសំណួរ ឬចូលរួមពិភាក្សា' : 'Ask a Question or Join Discussion' }}</span>
                </span>
                <span class="text-[10px] text-slate-400 tabular-nums">
                  {{ newCommentText.length }}/1000
                </span>
              </div>

              <div class="space-y-2.5">
                <MessengerPillInput
                  ref="commentTextareaRef"
                  v-model="newCommentText"
                  :placeholder="isKm
                    ? 'Aa  សរសេរសំណួរអំពីមេរៀននេះ... (ឧ. 07:40)'
                    : 'Aa  Ask a question about this lesson... (e.g. 07:40)'"
                  :loading="isPostingComment"
                  :disabled="isPostingComment"
                  :min-length="2"
                  :maxlength="1000"
                  :send-label="isKm ? 'ផ្ញើសំណួរ' : 'Post Question'"
                  @submit="postComment(null)"
                />

                <!-- Composer Action Bar -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                  <!-- Tag Timestamp Button -->
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      @click="insertCurrentVideoTime"
                      :title="isKm ? 'បញ្ចូលនាទីវីដេអូបច្ចុប្បន្ន' : 'Insert current video timestamp'"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold border border-indigo-200/70 dark:border-indigo-800/40 transition-colors cursor-pointer tabular-nums"
                    >
                      <Clock class="w-3.5 h-3.5" />
                      <span>{{ isKm ? '+ នាទីបច្ចុប្បន្ន' : '+ Current Time' }}</span>
                      <span class="opacity-80">({{ formatSeconds(currentSeconds) }})</span>
                    </button>
                    <span class="hidden md:inline-flex items-center gap-1 text-[10px] text-slate-400">
                      <Lightbulb class="w-3 h-3 text-amber-400" />
                      {{ isKm ? 'ចុចលើនាទីដើម្បីលោតទៅកាន់វីដេអូផ្ទាល់' : 'Click timestamp to jump video directly' }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Shimmer Loading Skeletons -->
            <div v-if="isFetchingComments" class="space-y-4">
              <div v-for="i in 3" :key="i" class="p-4 bg-white dark:bg-student-panel/70 border border-slate-200 dark:border-student-line rounded-2xl animate-pulse space-y-3">
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 rounded-full bg-slate-200 dark:bg-student-raised"></div>
                  <div class="space-y-1.5 flex-1">
                    <div class="h-3.5 w-32 bg-slate-200 dark:bg-student-raised rounded"></div>
                    <div class="h-2.5 w-20 bg-slate-100 dark:bg-student-raised/60 rounded"></div>
                  </div>
                </div>
                <div class="h-3 w-3/4 bg-slate-100 dark:bg-student-raised/60 rounded ml-12"></div>
                <div class="h-3 w-1/2 bg-slate-100 dark:bg-student-raised/60 rounded ml-12"></div>
              </div>
            </div>

            <!-- Comment List -->
            <div v-else-if="localComments && localComments.length > 0" class="space-y-4">
              <div
                v-for="comm in localComments"
                :key="comm.id"
                :id="`comment-${comm.id}`"
                :class="[
                  highlightedCommentId === comm.id
                    ? 'ring-2 ring-purple-500 shadow-lg shadow-purple-500/20'
                    : 'border-slate-200 dark:border-student-line',
                  'p-4 sm:p-5 bg-white dark:bg-student-panel/70 border rounded-2xl shadow-2xs space-y-3 transition-all duration-300'
                ]"
              >
                <!-- Question Header -->
                <div class="flex items-start justify-between gap-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <img
                      :src="comm.user?.avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(comm.user?.name || 'User')}&background=8b5cf6&color=fff`"
                      :alt="comm.user?.name"
                      class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-student-line shrink-0"
                    />
                    <div class="min-w-0">
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-bold text-slate-900 dark:text-white truncate">
                          {{ comm.user?.name }}
                        </span>
                        <span v-if="comm.user_id === currentUserId" class="text-[10px] text-slate-400 font-medium">
                          {{ isKm ? '(អ្នក)' : '(You)' }}
                        </span>

                        <!-- Role Badge -->
                        <span
                          v-if="comm.role_label === 'instructor' || comm.user_id === (courseTeacherId || course?.teacher_id)"
                          class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-purple-600 text-white shadow-2xs flex items-center gap-1 shrink-0"
                        >
                          <span>✓ Instructor</span>
                        </span>
                        <span
                          v-else-if="comm.role_label === 'admin' || comm.user?.role === 'admin'"
                          class="px-2 py-0.5 rounded-full text-[9px] font-medium bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 shrink-0"
                        >
                          Admin
                        </span>

                        <!-- Answered Question Badge -->
                        <span
                          v-if="comm.is_answered"
                          class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center gap-1 shrink-0"
                          title="This question has been answered"
                        >
                          <span>✓ Answered</span>
                        </span>
                      </div>

                      <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-[10px] text-slate-400 tabular-nums" :title="comm.created_at">
                          {{ comm.relative_time || 'Recent' }}
                        </span>
                        <span v-if="comm.edited_at" class="text-[9px] text-slate-400 italic">
                          (edited)
                        </span>
                      </div>
                    </div>
                  </div>

                  <!-- 3-Dots Action Dropdown Menu -->
                  <div class="relative shrink-0" @click.stop>
                    <button
                      type="button"
                      @click="toggleCommentMenu(comm.id)"
                      aria-label="Comment options"
                      class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    >
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                      </svg>
                    </button>

                    <!-- Dropdown Content -->
                    <div
                      v-if="activeMenuCommentId === comm.id"
                      class="absolute right-0 mt-1 w-40 rounded-2xl bg-white dark:bg-student-panel border border-slate-200/90 dark:border-student-line shadow-xl py-1.5 z-30 text-xs"
                    >
                      <button
                        v-if="canEditComment(comm)"
                        type="button"
                        @click="startEditComment(comm)"
                        class="w-full px-3.5 py-2 text-left text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-student-raised flex items-center gap-2 cursor-pointer"
                      >
                        <Pencil class="w-3.5 h-3.5 text-indigo-500" />
                        <span>{{ isKm ? 'កែសម្រួល' : 'Edit (15m)' }}</span>
                      </button>

                      <button
                        v-if="comm.user_id === currentUserId || (courseTeacherId && currentUserId === courseTeacherId) || comm.user?.role === 'admin'"
                        type="button"
                        @click="deleteComment(comm.id)"
                        class="w-full px-3.5 py-2 text-left text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 flex items-center gap-2 cursor-pointer"
                      >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>{{ isKm ? 'លុបចោល' : 'Delete' }}</span>
                      </button>

                      <button
                        type="button"
                        @click="openReportModal(comm)"
                        class="w-full px-3.5 py-2 text-left text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/30 flex items-center gap-2 cursor-pointer"
                      >
                        <Flag class="w-3.5 h-3.5" />
                        <span>{{ isKm ? 'រាយការណ៍' : 'Report' }}</span>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Video Timestamp Pill (If tagged explicitly) -->
                <div v-if="comm.video_seconds !== null && comm.video_seconds !== undefined" class="pl-12">
                  <button
                    type="button"
                    @click="seekToTimestamp(comm.video_seconds)"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 font-mono text-[11px] font-bold border border-indigo-200/80 dark:border-indigo-800/40 transition-colors cursor-pointer"
                  >
                    <Play class="w-3 h-3 fill-current" />
                    <span class="font-sans">{{ isKm ? 'លោតទៅនាទី' : 'Jump to' }}</span>
                    <span>{{ comm.video_timestamp_formatted || formatSeconds(comm.video_seconds) }}</span>
                  </button>
                </div>

                <!-- Comment Body / In-place Edit Form (Skip redundant body if it is only the same timestamp) -->
                <div
                  v-if="editingCommentId === comm.id || (comm.body || '').trim() !== (comm.video_timestamp_formatted || formatSeconds(comm.video_seconds ?? -1))"
                  class="pl-12"
                >
                  <!-- In-place Edit Form -->
                  <div v-if="editingCommentId === comm.id" class="space-y-2">
                    <textarea
                      v-model="editCommentText"
                      rows="3"
                      class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-student-canvas border border-indigo-300 dark:border-indigo-700 text-xs text-slate-900 dark:text-white focus:outline-none font-['Kantumruy_Pro',sans-serif]"
                    ></textarea>
                    <div class="flex items-center gap-2 justify-end">
                      <button
                        type="button"
                        @click="cancelEditComment"
                        class="px-3 py-1 rounded-full text-xs text-slate-500 hover:text-slate-800 dark:hover:text-white cursor-pointer"
                      >
                        {{ isKm ? 'បោះបង់' : 'Cancel' }}
                      </button>
                      <button
                        type="button"
                        @click="saveEditComment(comm)"
                        :disabled="isSavingEdit || editCommentText.trim().length < 2"
                        class="px-4 py-1.5 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) text-white font-bold text-xs disabled:opacity-40 cursor-pointer shadow-xs"
                      >
                        <span v-if="isSavingEdit">{{ isKm ? 'កំពុងរក្សាទុក...' : 'Saving...' }}</span>
                        <span v-else>{{ isKm ? 'រក្សាទុក' : 'Save Changes' }}</span>
                      </button>
                    </div>
                  </div>

                  <!-- Normal Body Text with Safe Linkified URLs & Timestamps -->
                  <div
                    v-else
                    class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed font-['Kantumruy_Pro',sans-serif] break-words whitespace-pre-line"
                    @click="handleCommentBodyClick"
                    v-html="renderCommentBodyHtml(comm.body)"
                  ></div>
                </div>

                <!-- Action Row (Like, Reply, Replies count) -->
                <div class="pl-12 flex flex-wrap items-center gap-4 text-xs pt-1">
                  <!-- Like Button (Optimistic) -->
                  <button
                    type="button"
                    @click="toggleLike(comm)"
                    :class="[
                      comm.liked_by_me
                        ? 'text-purple-600 dark:text-purple-400 font-bold'
                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white font-medium',
                      'flex items-center gap-1.5 transition-all cursor-pointer hover:scale-105 active:scale-95'
                    ]"
                  >
                    <svg
                      class="w-4 h-4 transition-transform duration-200"
                      :class="comm.liked_by_me ? 'fill-current scale-110 text-purple-600 dark:text-purple-400' : 'fill-none'"
                      stroke="currentColor"
                      stroke-width="1.8"
                      viewBox="0 0 24 24"
                    >
                      <path stroke-linecap="round" stroke-linejoin="round" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/>
                    </svg>
                    <span class="tabular-nums">{{ comm.likes_count || 0 }}</span>
                  </button>

                  <!-- Reply Toggle Button -->
                  <button
                    type="button"
                    @click="replyingToId = replyingToId === comm.id ? null : comm.id"
                    class="text-slate-600 dark:text-slate-400 hover:text-purple-600 dark:hover:text-purple-400 font-semibold transition-colors cursor-pointer flex items-center gap-1"
                  >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                    </svg>
                    <span>{{ replyingToId === comm.id ? (isKm ? 'បោះបង់' : 'Cancel Reply') : (isKm ? 'ឆ្លើយតប' : 'Reply') }}</span>
                  </button>

                  <!-- Expand/Collapse Replies Button (if has replies) -->
                  <button
                    v-if="comm.replies && comm.replies.length > 0"
                    type="button"
                    @click="toggleReplies(comm.id)"
                    class="text-indigo-600 dark:text-indigo-400 font-bold hover:underline cursor-pointer flex items-center gap-1 ml-auto text-[11px]"
                  >
                    <span>
                      {{ expandedReplies[comm.id]
                        ? (isKm ? `លាក់ចម្លើយ (${comm.replies.length})` : `Hide ${comm.replies.length} repl${comm.replies.length > 1 ? 'ies' : 'y'}`)
                        : (isKm ? `មើលចម្លើយ (${comm.replies.length})` : `View ${comm.replies.length} repl${comm.replies.length > 1 ? 'ies' : 'y'}`) }}
                    </span>
                    <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="expandedReplies[comm.id] ? 'rotate-180' : ''" />
                  </button>
                </div>

                <!-- Inline Reply Form -->
                <div v-if="replyingToId === comm.id" class="pl-12 pt-2">
                  <div class="bg-slate-50/80 dark:bg-student-canvas p-2 rounded-2xl border border-indigo-200/80 dark:border-indigo-800/40">
                    <MessengerPillInput
                      v-model="replyText"
                      :placeholder="isKm ? 'Aa  សរសេរចម្លើយ ឬមតិយោបល់របស់អ្នក...' : 'Aa  Write a clear reply or solution...'"
                      :disabled="isPostingComment"
                      :loading="isPostingComment"
                      :min-length="2"
                      :send-label="isKm ? 'ឆ្លើយតប' : 'Reply'"
                      @submit="postComment(comm.id)"
                    />
                  </div>
                </div>

                <!-- 1-Level Replies Thread (Auto-expanded when reply is posted or toggled) -->
                <div
                  v-if="comm.replies && comm.replies.length > 0 && (expandedReplies[comm.id] ?? true)"
                  class="pl-12 pt-2 space-y-2.5 border-t border-slate-100 dark:border-student-line/60 mt-3"
                >
                  <div
                    v-for="rep in comm.replies"
                    :key="rep.id"
                    :id="`comment-${rep.id}`"
                    :class="[
                      highlightedCommentId === rep.id ? 'ring-2 ring-purple-500' : '',
                      (rep.role_label === 'instructor' || rep.user_id === (courseTeacherId || course?.teacher_id))
                        ? 'border-l-4 border-purple-600 bg-purple-50/60 dark:bg-purple-950/20 rounded-xl p-3.5 space-y-2'
                        : 'bg-slate-50 dark:bg-student-raised/40 border border-slate-100 dark:border-student-line rounded-xl p-3 space-y-2'
                    ]"
                  >
                    <!-- Reply Header -->
                    <div class="flex items-center justify-between">
                      <div class="flex items-center gap-2 min-w-0">
                        <img
                          :src="rep.user?.avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(rep.user?.name || 'User')}&background=8b5cf6&color=fff`"
                          :alt="rep.user?.name"
                          class="w-6 h-6 rounded-full object-cover shrink-0"
                        />
                        <span class="font-bold text-slate-800 dark:text-slate-200 text-xs truncate">
                          {{ rep.user?.name }}
                        </span>

                        <!-- Instructor Badge on Reply -->
                        <span
                          v-if="rep.role_label === 'instructor' || rep.user_id === (courseTeacherId || course?.teacher_id)"
                          class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-purple-600 text-white flex items-center gap-1 shrink-0"
                        >
                          <span>✓ Instructor Answer</span>
                        </span>

                        <!-- Accepted Answer Badge -->
                        <span
                          v-if="comm.answered_comment_id === rep.id"
                          class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-emerald-600 text-white flex items-center gap-1 shrink-0"
                        >
                          <span>✓ Accepted Solution</span>
                        </span>

                        <span class="text-[9px] text-slate-400 tabular-nums">
                          {{ rep.relative_time || 'Recent' }}
                        </span>
                      </div>

                      <!-- Reply Action Options Menu -->
                      <div class="flex items-center gap-2">
                        <!-- Mark as Answer button (For Question Owner or Instructor) -->
                        <button
                          v-if="comm.user_id === currentUserId || currentUserId === (courseTeacherId || course?.teacher_id)"
                          type="button"
                          @click="toggleAnswer(comm, rep)"
                          :class="[
                            comm.answered_comment_id === rep.id
                              ? 'text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300'
                              : 'text-slate-500 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-700/50',
                            'px-2 py-0.5 rounded text-[10px] font-semibold transition-colors cursor-pointer flex items-center gap-1'
                          ]"
                          :title="comm.answered_comment_id === rep.id ? 'Unmark as accepted answer' : 'Mark as accepted answer'"
                        >
                          <span>✓</span>
                          <span>{{ comm.answered_comment_id === rep.id ? 'Accepted' : 'Mark as Answer' }}</span>
                        </button>

                        <button
                          v-if="rep.user_id === currentUserId || (courseTeacherId && currentUserId === courseTeacherId)"
                          type="button"
                          @click="deleteComment(rep.id, comm.id)"
                          :title="isKm ? 'លុបចម្លើយ' : 'Delete reply'"
                          class="text-slate-400 hover:text-rose-500 p-1 rounded-full transition-colors cursor-pointer"
                        >
                          <Trash2 class="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>

                    <!-- Reply Body -->
                    <div
                      class="text-xs text-slate-700 dark:text-slate-300 font-['Kantumruy_Pro',sans-serif] pl-8 break-words whitespace-pre-line"
                      @click="handleCommentBodyClick"
                      v-html="renderCommentBodyHtml(rep.body)"
                    ></div>

                    <!-- Reply Action row (Like) -->
                    <div class="pl-8 flex items-center gap-3 pt-0.5">
                      <button
                        type="button"
                        @click="toggleLike(rep)"
                        :class="[
                          rep.liked_by_me ? 'text-purple-600 font-bold' : 'text-slate-400 hover:text-slate-600',
                          'text-[10px] flex items-center gap-1 cursor-pointer'
                        ]"
                      >
                        <span>👍</span>
                        <span class="tabular-nums">{{ rep.likes_count || 0 }}</span>
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Load More Questions Button -->
              <div v-if="hasMoreComments" class="pt-2 flex justify-center">
                <button
                  type="button"
                  @click="fetchComments(currentCommentsPage + 1, true)"
                  :disabled="isLoadingMoreComments"
                  class="px-5 py-2 rounded-xl bg-slate-100 dark:bg-student-raised hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition-all flex items-center gap-2 cursor-pointer"
                >
                  <svg v-if="isLoadingMoreComments" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                  </svg>
                  <span>{{ isLoadingMoreComments ? 'Loading more...' : 'Load More Questions' }}</span>
                </button>
              </div>
            </div>

            <!-- Empty State for Discussion -->
            <div
              v-else
              class="p-10 text-center text-xs text-slate-500 dark:text-slate-400 bg-slate-50/60 dark:bg-student-canvas border border-dashed border-slate-200 dark:border-student-line rounded-2xl space-y-3"
            >
              <MessageSquare class="w-8 h-8 mx-auto text-slate-300 dark:text-slate-600" />
              <div>
                <p class="font-bold text-slate-800 dark:text-slate-200 text-sm">
                  {{ isKm ? 'មិនទាន់មានសំណួរនៅឡើយទេ' : 'No questions asked yet' }}
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                  {{ isKm
                    ? 'មានចម្ងល់អំពីមេរៀននេះមែនទេ? សូមសួរខាងលើ ដើម្បីឲ្យគ្រូបង្រៀន ឬមិត្តរួមថ្នាក់ជួយឆ្លើយ!'
                    : 'Have a question about this lecture? Ask above and the instructor or peers will help you!' }}
                </p>
              </div>
              <button
                type="button"
                @click="focusComposer"
                class="px-5 py-2 rounded-full bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) text-white font-bold text-xs transition-all  cursor-pointer"
              >
                {{ isKm ? 'សួរសំណួរដំបូង' : 'Ask the First Question' }}
              </button>
            </div>

            <!-- Report Comment Modal -->
            <div
              v-if="reportModalOpen"
              class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 animate-in fade-in"
              @click.self="reportModalOpen = false"
            >
              <div class="bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line rounded-2xl p-5 max-w-md w-full shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                  <h3 class="font-bold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                    <span>🚩</span>
                    <span>Report Comment</span>
                  </h3>
                  <button
                    type="button"
                    @click="reportModalOpen = false"
                    class="text-slate-400 hover:text-slate-600 dark:hover:text-white cursor-pointer"
                  >
                    ✕
                  </button>
                </div>

                <p class="text-xs text-slate-600 dark:text-slate-400">
                  Please let us know why you are reporting this comment. Our moderation team will review it.
                </p>

                <div class="space-y-2">
                  <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Reason</label>
                  <select
                    v-model="reportReason"
                    class="w-full text-xs bg-slate-50 dark:bg-student-canvas border border-slate-200 dark:border-student-line rounded-xl px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-purple-500"
                  >
                    <option value="">Select a reason...</option>
                    <option value="Inappropriate or offensive language">Inappropriate or offensive language</option>
                    <option value="Spam or promotional content">Spam or promotional content</option>
                    <option value="Misinformation or incorrect code">Misinformation or incorrect code</option>
                    <option value="Harassment or abusive behavior">Harassment or abusive behavior</option>
                    <option value="Other">Other</option>
                  </select>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                  <button
                    type="button"
                    @click="reportModalOpen = false"
                    class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                  >
                    Cancel
                  </button>
                  <button
                    type="button"
                    @click="submitReport"
                    :disabled="isSubmittingReport || !reportReason"
                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 disabled:opacity-40 text-white font-bold text-xs transition-all cursor-pointer shadow-xs"
                  >
                    <span v-if="isSubmittingReport">Submitting...</span>
                    <span v-else>Submit Report</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
          </div>

          <!-- API Failure Banner (No navigation until retry succeeds) -->
          <div
            v-if="completionError"
            role="alert"
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl border border-rose-200/80 dark:border-rose-800/50 bg-rose-50/80 dark:bg-rose-950/25"
          >
            <div class="flex items-start gap-3">
              <span class="w-8 h-8 rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                <AlertCircle class="w-4 h-4" />
              </span>
              <div>
                <p class="text-xs sm:text-sm font-bold text-rose-700 dark:text-rose-300 font-['Kantumruy_Pro',sans-serif]">
                  {{ isKm ? 'មិនអាចរក្សាទុកបាន' : 'Could not save' }}
                </p>
                <p class="text-[11px] text-rose-600/90 dark:text-rose-300/80 font-['Kantumruy_Pro',sans-serif]">
                  {{ completionError }}
                </p>
              </div>
            </div>
            <button
              type="button"
              @click="handleCompleteAndNext"
              :disabled="isCompleting"
              class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-rose-600 hover:bg-rose-500 active:scale-95 text-white text-xs font-bold transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed shrink-0"
            >
              <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': isCompleting }" />
              <span>{{ isCompleting ? (isKm ? 'កំពុងព្យាយាម...' : 'Retrying...') : (isKm ? 'ព្យាយាមម្តងទៀត' : 'Try Again') }}</span>
            </button>
          </div>

          <!-- Bottom Action Buttons: Previous Lesson & Smart Completion Action -->
          <div ref="inlineActionBarRef" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-slate-200/80 dark:border-student-line">
            <button
              @click="handlePreviousNav"
              @mouseenter="previousLessonItem && prefetchLessonById(previousLessonItem.id)"
              :disabled="!previousLessonItem"
              :aria-label="isKm ? 'មេរៀនមុន' : 'Previous lesson'"
              type="button"
              :class="[
                !previousLessonItem ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-100 dark:hover:bg-student-raised hover:border-indigo-200 dark:hover:border-indigo-700/50 cursor-pointer active:scale-95',
                'w-full sm:w-auto px-4 py-2.5 rounded-full bg-white dark:bg-student-panel text-slate-700 dark:text-slate-200 font-semibold text-xs border border-slate-200/90 dark:border-student-line flex items-center justify-center gap-1.5 transition-all'
              ]"
            >
              <ChevronLeft class="w-4 h-4" />
              <span>{{ isKm ? 'មេរៀនមុន' : 'Previous Lesson' }}</span>
            </button>

            <!-- Smart Complete & Next Action Button -->
            <div class="flex flex-col items-end gap-1 w-full sm:w-auto">
              <button
                @click="handleSmartAction"
                @mouseenter="nextLessonItem && !nextLessonItem.is_locked && prefetchLessonById(nextLessonItem.id)"
                :disabled="isCompleting || (!isLessonCompletedLocally && !isEligibleToComplete)"
                :aria-label="smartActionLabel"
                type="button"
                :class="[
                  isCompleting || (!isLessonCompletedLocally && !isEligibleToComplete)
                    ? 'cursor-not-allowed bg-(--d-raised) text-(--d-muted)'
                    : 'bg-gradient-to-r from-(--d-accent-fill) to-(--d-accent-fill) hover:from-(--d-accent-hover) hover:to-(--d-accent-hover) hover:-translate-y-0.5 active:scale-95 cursor-pointer text-white',
                  'w-full sm:w-auto px-6 py-2.5 rounded-full font-bold text-xs flex items-center justify-center gap-2 transition-all'
                ]"
              >
                <span v-if="isCompleting" class="w-4 h-4 rounded-full border-2 border-white/40 border-t-white animate-spin"></span>
                <CheckCircle2 v-else-if="isLessonCompletedLocally" class="w-4 h-4 text-emerald-300" />
                <GraduationCap v-else-if="!nextLessonItem" class="w-4 h-4" />
                <Sparkles v-else class="w-4 h-4" />
                <span>{{ smartActionLabel }}</span>
                <ArrowRight v-if="nextLessonItem && !isCompleting && !justCompleted" class="w-3.5 h-3.5" />
              </button>
              <span
                v-if="completionNotice"
                class="text-[13px] leading-relaxed text-(color:--d-muted)"
              >
                {{ completionNotice }}
              </span>
            </div>
          </div>

        </div>

        <!-- RIGHT 4 COLUMNS (~32%): Sticky Circular Progress Ring + Course Content Accordion + Mobile Drawer -->
        <div class="lg:col-span-4">
          <CourseContentSidebar
            :chapters="localChapters"
            :current-lesson-id="currentLesson.id"
            :progress-percent="localProgressPercent"
            :completed-count="localCompletedCount"
            :total-count="totalLessonsCount || allOrderedLessons.length"
            @toggle-chapter="toggleChapter"
            @toggle-expand-all="toggleExpandAll"
            @select-lesson="(lsn) => goToLesson(lsn.id)"
            @prefetch-lesson="(lsn) => prefetchLessonById(lsn.id)"
          />
        </div>

      </div>

      <!-- 4. Floating Glass Lesson Dock (auto-hides when inline bottom bar is visible) -->
      <StickyActionBar
        :visible="showStickyBar"
        :has-previous="!!previousLessonItem"
        :has-next="!!nextLessonItem"
        :lesson-title="isKm ? (currentLesson.kh_title || currentLesson.title) : currentLesson.title"
        :has-video="videoProvider !== 'none'"
        :reading-percent="videoProvider !== 'none' ? watchedMilestonePercent : readingPercent"
        :is-completing="isCompleting"
        :is-eligible="isEligibleToComplete"
        :is-completed="isLessonCompletedLocally"
        :action-label="smartActionLabel"
        :just-completed="justCompleted"
        @previous="handlePreviousNav"
        @prefetch-previous="prefetchLessonById(previousLessonItem?.id)"
        @action="handleSmartAction"
      />

    </div>
  </StudentLayout>
</template>
