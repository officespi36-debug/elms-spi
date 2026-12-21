<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import {
  ArrowLeft,
  BookOpen,
  CheckCircle2,
  ChevronDown,
  ChevronRight,
  Circle,
  Clock,
  Download,
  Eye,
  FileText,
  GraduationCap,
  Heart,
  Layers,
  Lock,
  Play,
  PlayCircle,
  Send,
  Sparkles,
  Star,
} from 'lucide-vue-next'

interface OverviewLesson {
  id: number
  title: string
  titleKh?: string
  type?: string
  duration: string
  durationSeconds?: number
  completed?: boolean
  isFreePreview?: boolean
  lessonHref?: string
}

interface OverviewChapter {
  id: number
  title: string
  titleKh?: string
  lessonsCount: number
  duration: string
  completed?: boolean
  lessons: OverviewLesson[]
}

interface OverviewVideo {
  id: string
  lessonId?: number | null
  title: string
  titleKh?: string
  duration: string
  durationSeconds?: number
  status?: string
  completed?: boolean
  url?: string | null
  lessonHref?: string | null
  source?: string
}

interface OverviewMaterial {
  id: string
  title: string
  type: string
  fileName?: string | null
  fileSize?: string | null
  downloadCount?: number
  downloadUrl?: string | null
  source?: string
}

interface OverviewReview {
  id: number
  userId: number
  userName: string
  userNameKh?: string
  userAvatar?: string | null
  rating: number
  body?: string | null
  createdAt: string
  isMine?: boolean
}

interface CourseOverviewPayload {
  id: number
  slug: string
  title: string
  titleKh?: string
  subtitle?: string | null
  subtitleKh?: string | null
  bannerUrl?: string | null
  category?: string | null
  categoryKh?: string | null
  level?: string | null
  levelLabel?: string | null
  mode: string
  duration?: string | null
  progress: number
  status: 'not_enrolled' | 'not_started' | 'in_progress' | 'completed' | 'coming_soon'
  isEnrolled: boolean
  isPendingPayment?: boolean
  isWishlisted?: boolean
  totalLessons: number
  completedLessons: number
  continueHref: string
  enrollHref: string
  checkoutHref: string
  reviewsHref?: string
  price: number
  priceDisplay: string
  isFree: boolean
  rating?: number | null
  reviewsCount: number
  instructor: {
    name?: string | null
    name_kh?: string | null
    role?: string | null
    avatar?: string | null
    bio?: string | null
  }
  chapters: OverviewChapter[]
  videos?: OverviewVideo[]
  materials?: OverviewMaterial[]
  reviews?: OverviewReview[]
  myReview?: OverviewReview | null
}

const props = defineProps<{
  courseId?: string | number
  courseData?: CourseOverviewPayload | null
}>()

const { t, currentLang } = useLanguage()

const activeSectionTab = ref<'chapters' | 'videos' | 'materials' | 'reviews'>('chapters')
const expandedChapter = ref<number | null>(props.courseData?.chapters?.[0]?.id ?? null)
const enrolling = ref(false)
const avatarFailed = ref(false)
const wishlistedState = ref(Boolean(props.courseData?.isWishlisted))
const wishlistPending = ref(false)
const enrolledOptimistic = ref(false)

// Review Form State
const reviewRating = ref<number>(props.courseData?.myReview?.rating || 5)
const hoverRating = ref<number>(0)
const reviewBody = ref<string>(props.courseData?.myReview?.body || '')
const reviewSubmitting = ref(false)
const reviewFeedback = ref<string | null>(null)

watch(() => props.courseData, (next) => {
  if (!next) return
  wishlistedState.value = Boolean(next.isWishlisted)
  if (next.chapters?.length && expandedChapter.value === null) {
    expandedChapter.value = next.chapters[0].id
  }
  if (next.myReview) {
    reviewRating.value = next.myReview.rating || 5
    reviewBody.value = next.myReview.body || ''
  }
  if (next.isEnrolled) {
    enrolledOptimistic.value = false
  }
})

const course = computed(() => props.courseData || null)
const isEnrolledComputed = computed(() => Boolean(course.value?.isEnrolled || enrolledOptimistic.value))

const backHref = computed(() => (isEnrolledComputed.value ? '/student/my-courses/enrolled' : '/student/browse'))
const backLabel = computed(() => {
  if (isEnrolledComputed.value) {
    return currentLang.value === 'km' ? 'វគ្គសិក្សាបច្ចុប្បន្ន' : 'Enrolled Courses'
  }
  return t('overview_back_browse')
})

const toggleChapter = (id: number) => {
  expandedChapter.value = expandedChapter.value === id ? null : id
}

const getCsrfToken = (): string => {
  if (typeof document === 'undefined') return ''
  return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
}

const getInitials = (name?: string | null): string => {
  if (!name) return 'SP'
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  return name.slice(0, 2).toUpperCase()
}

const localizedCourseTitle = computed(() => {
  if (!course.value) return ''
  return currentLang.value === 'km'
    ? (course.value.titleKh || course.value.title)
    : course.value.title
})

const localizedCourseSubtitle = computed(() => {
  if (!course.value) return ''
  return currentLang.value === 'km'
    ? (course.value.subtitleKh || course.value.subtitle || '')
    : (course.value.subtitle || '')
})

const localizedCategory = computed(() => {
  if (!course.value) return ''
  return currentLang.value === 'km'
    ? (course.value.categoryKh || course.value.category || '')
    : (course.value.category || '')
})

const localizedInstructorName = computed(() => {
  if (!course.value?.instructor) return ''
  return currentLang.value === 'km'
    ? (course.value.instructor.name_kh || course.value.instructor.name || '')
    : (course.value.instructor.name || '')
})

const localizedLevelLabel = computed(() => {
  const lvl = course.value?.level?.toLowerCase()
  if (!lvl) return ''
  if (lvl === 'beginner') return t('browse_level_beginner')
  if (lvl === 'intermediate') return t('browse_level_intermediate')
  if (lvl === 'advanced') return t('browse_level_advanced')
  return course.value?.levelLabel || lvl
})

const activeStarDisplay = computed(() => hoverRating.value || reviewRating.value)

const ratingDescriptor = computed(() => {
  const r = activeStarDisplay.value
  if (currentLang.value === 'km') {
    if (r === 5) return 'ល្អឥតខ្ចោះ'
    if (r === 4) return 'ល្អណាស់'
    if (r === 3) return 'មធ្យម'
    if (r === 2) return 'គួរកែលម្អ'
    return 'មិនពេញចិត្ត'
  }
  if (r === 5) return 'Excellent'
  if (r === 4) return 'Very Good'
  if (r === 3) return 'Good'
  if (r === 2) return 'Fair'
  return 'Poor'
})

const chapterCompletedCount = (chap: OverviewChapter) =>
  chap.lessons.filter((l) => Boolean(l.completed)).length

const toggleWishlist = async () => {
  if (!course.value || wishlistPending.value) return
  const prev = wishlistedState.value
  const next = !prev
  wishlistedState.value = next
  wishlistPending.value = true

  try {
    const res = await fetch(`/student/courses/${course.value.id}/wishlist`, {
      method: next ? 'POST' : 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'Accept': 'application/json',
      },
      body: next ? JSON.stringify({}) : undefined,
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const payload = await res.json().catch(() => null)
    if (payload && typeof payload.wishlisted === 'boolean') {
      wishlistedState.value = payload.wishlisted
    }
  } catch (e) {
    wishlistedState.value = prev
  } finally {
    wishlistPending.value = false
  }
}

const handleEnroll = () => {
  if (!course.value || course.value.status === 'coming_soon' || enrolling.value) return
  if (!course.value.isFree && course.value.price > 0) {
    router.visit(course.value.checkoutHref)
    return
  }
  enrolling.value = true
  router.post(course.value.enrollHref, {}, {
    preserveScroll: true,
    onSuccess: () => {
      enrolledOptimistic.value = true
    },
    onFinish: () => {
      enrolling.value = false
    },
  })
}

const submitReview = () => {
  if (!course.value || !isEnrolledComputed.value || reviewSubmitting.value) return
  reviewSubmitting.value = true
  reviewFeedback.value = null
  router.post(
    course.value.reviewsHref || `/student/courses/${course.value.id}/reviews`,
    {
      rating: reviewRating.value,
      body: reviewBody.value.trim(),
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        reviewFeedback.value = currentLang.value === 'km'
          ? 'បានរក្សាទុកការវាយតម្លៃរបស់អ្នកដោយជោគជ័យ!'
          : 'Your review has been saved!'
      },
      onFinish: () => {
        reviewSubmitting.value = false
      },
    }
  )
}

// Proactively warm up the Continue Learning destination in background for 0ms click feel
onMounted(() => {
  if (!course.value || !isEnrolledComputed.value || !course.value.continueHref) return
  const target = course.value.continueHref
  window.setTimeout(() => {
    try {
      router.prefetch(target, { method: 'get' }, { cacheFor: '3m' })
    } catch {
      // ignore if prefetch unavailable
    }
  }, 150)
})
</script>

<template>
  <StudentLayout
    :title="course ? localizedCourseTitle : t('overview_curriculum')"
    :breadcrumbs="[
      { label: t('nav_dashboard'), href: '/student/dashboard' },
      { label: backLabel, href: backHref },
      { label: course ? localizedCourseTitle : '...' }
    ]"
  >
    <div v-if="course" class="space-y-6 pb-24 font-['Inter','Kantumruy_Pro',sans-serif]">
      <!-- HERO SECTION -->
      <section class="relative rounded-[24px] overflow-hidden bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line shadow-[0_6px_28px_rgba(15,23,42,0.04)]">
        <!-- Soft Banner Backdrop + Frosted Gradient Wash -->
        <div
          v-if="course.bannerUrl"
          class="absolute inset-0 bg-cover bg-center opacity-20 dark:opacity-15 scale-105 pointer-events-none"
          :style="{ backgroundImage: `url(${course.bannerUrl})` }"
        ></div>
        <div
          class="absolute inset-0 bg-gradient-to-r from-white/95 via-white/90 to-indigo-50/75 dark:from-[#18191b]/95 dark:via-[#18191b]/90 dark:to-[#1e1f26]/85 pointer-events-none"
        ></div>

        <div class="relative z-10 p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
          <!-- Left: Course Meta & Intro -->
          <div class="space-y-3.5 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
              <span
                v-if="localizedCategory"
                class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-50/90 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-200 border border-indigo-200/70 dark:border-indigo-800/50"
              >
                {{ localizedCategory }}
              </span>
              <span
                v-if="localizedLevelLabel"
                class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-slate-100/90 dark:bg-student-raised text-slate-600 dark:text-slate-200"
              >
                {{ localizedLevelLabel }}
              </span>
              <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-slate-100/90 dark:bg-student-raised text-slate-600 dark:text-slate-200">
                {{ course.mode }}
              </span>
              <span
                v-if="course.status === 'completed'"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/50"
              >
                <CheckCircle2 class="w-3.5 h-3.5" />
                {{ currentLang === 'km' ? 'បានបញ្ចប់វគ្គសិក្សា' : 'Completed' }}
              </span>
              <span
                v-else-if="isEnrolledComputed"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/50"
              >
                <CheckCircle2 class="w-3.5 h-3.5" />
                {{ currentLang === 'km' ? 'បានចុះឈ្មោះរួច' : 'Enrolled' }}
              </span>
            </div>

            <h1 class="text-2xl sm:text-[28px] font-extrabold text-slate-900 dark:text-white tracking-tight leading-snug">
              {{ localizedCourseTitle }}
            </h1>

            <p v-if="localizedCourseSubtitle" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed max-w-xl">
              {{ localizedCourseSubtitle }}
            </p>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-600 dark:text-slate-300 pt-1 tabular-nums">
              <span
                v-if="course.reviewsCount > 0 && course.rating !== null"
                class="inline-flex items-center gap-1.5 font-semibold text-amber-600 dark:text-amber-400"
              >
                <Star class="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                <span>{{ course.rating.toFixed(1) }}</span>
                <span class="text-slate-500 dark:text-slate-400 font-normal">
                  ({{ course.reviewsCount }} {{ currentLang === 'km' ? 'វាយតម្លៃ' : 'reviews' }})
                </span>
              </span>
              <span v-if="course.duration" class="inline-flex items-center gap-1.5">
                <Clock class="w-3.5 h-3.5 text-indigo-500/80" />
                <span>{{ course.duration }}</span>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <Layers class="w-3.5 h-3.5 text-indigo-500/80" />
                <span>{{ course.totalLessons }} {{ course.totalLessons === 1 ? t('browse_lessons_singular') : t('browse_lessons_plural') }}</span>
              </span>
              <span v-if="course.videos && course.videos.length > 0" class="inline-flex items-center gap-1.5">
                <PlayCircle class="w-3.5 h-3.5 text-indigo-500/80" />
                <span>{{ course.videos.length }} {{ currentLang === 'km' ? 'វីដេអូ' : 'Videos' }}</span>
              </span>
            </div>
          </div>

          <!-- Right: Soft Frosted Action CTA Card -->
          <div class="bg-white/90 dark:bg-[#161719]/90 backdrop-blur-md border border-slate-200/80 dark:border-student-line rounded-2xl p-5 space-y-4 lg:w-80 shrink-0 shadow-[0_10px_30px_rgba(15,23,42,0.06)]">
            <div class="flex items-center justify-between gap-2">
              <span
                :class="course.isFree
                  ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200/70 dark:border-emerald-800/40'
                  : 'text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 border-indigo-200/70 dark:border-indigo-800/40'"
                class="px-3 py-1 rounded-full text-xs font-extrabold border tabular-nums"
              >
                {{ course.isFree ? t('browse_price_free') : course.priceDisplay }}
              </span>

              <div class="flex items-center gap-2">
                <button
                  @click="toggleWishlist"
                  type="button"
                  :disabled="wishlistPending"
                  :aria-pressed="wishlistedState ? 'true' : 'false'"
                  :title="wishlistedState ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
                  class="w-9 h-9 rounded-full bg-slate-50 dark:bg-student-raised hover:bg-rose-50 dark:hover:bg-rose-950/40 border border-slate-200/80 dark:border-student-line flex items-center justify-center cursor-pointer transition-all active:scale-95"
                >
                  <Heart
                    class="w-4 h-4 transition-colors"
                    :class="wishlistedState ? 'text-rose-500 fill-rose-500' : 'text-slate-500 dark:text-slate-300'"
                  />
                </button>
                <Link
                  :href="backHref"
                  prefetch="hover"
                  cache-for="3m"
                  class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-[11px] font-semibold text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-student-raised hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-[#2d2f33] dark:hover:text-indigo-300 border border-slate-200/80 dark:border-student-line transition-colors"
                >
                  <ArrowLeft class="w-3.5 h-3.5" />
                  <span>{{ currentLang === 'km' ? 'ត្រឡប់ក្រោយ' : 'Back' }}</span>
                </Link>
              </div>
            </div>

            <!-- Enrolled Progress Bar -->
            <div v-if="isEnrolledComputed" class="space-y-2 pt-0.5">
              <div class="flex items-center justify-between text-xs font-semibold tabular-nums">
                <span class="text-slate-600 dark:text-slate-300">{{ t('overview_progress') }}</span>
                <span :class="course.progress === 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400'" class="font-bold">
                  {{ course.progress }}%
                </span>
              </div>
              <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden">
                <div
                  class="h-full rounded-full transition-all duration-500 ease-out"
                  :class="course.progress === 100
                    ? 'bg-gradient-to-r from-emerald-400 to-teal-500'
                    : 'bg-gradient-to-r from-[#6366f1] to-[#8b5cf6]'"
                  :style="{ width: course.progress + '%' }"
                ></div>
              </div>
              <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                {{ course.completedLessons }} / {{ course.totalLessons }} {{ t('browse_lessons_plural') }}
              </p>
            </div>

            <!-- Primary CTA -->
            <div class="pt-1">
              <button
                v-if="course.status === 'coming_soon'"
                type="button"
                disabled
                class="w-full py-3 rounded-full bg-slate-100 dark:bg-student-raised text-slate-400 font-bold text-xs cursor-not-allowed"
              >
                {{ t('overview_coming_soon') }}
              </button>
              <Link
                v-else-if="course.isPendingPayment"
                :href="course.checkoutHref"
                class="w-full py-3 rounded-full bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-[0_4px_14px_rgba(245,158,11,0.28)] transition-all active:scale-[0.985]"
              >
                <span>{{ t('overview_complete_payment') }}</span>
              </Link>
              <Link
                v-else-if="course.status === 'completed'"
                :href="course.continueHref"
                prefetch="hover"
                cache-for="3m"
                class="w-full py-3 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-[0_4px_14px_rgba(99,102,241,0.28)] transition-all active:scale-[0.985]"
              >
                <Eye class="w-4 h-4" />
                <span>{{ t('overview_review_course') }}</span>
              </Link>
              <Link
                v-else-if="isEnrolledComputed"
                :href="course.continueHref"
                prefetch="hover"
                cache-for="3m"
                class="w-full py-3 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-[0_4px_14px_rgba(99,102,241,0.28)] transition-all active:scale-[0.985]"
              >
                <Play class="w-3.5 h-3.5 fill-white" />
                <span>{{ course.completedLessons > 0 ? t('overview_continue_learning') : t('overview_start_learning') }}</span>
              </Link>
              <button
                v-else
                @click="handleEnroll"
                type="button"
                :disabled="enrolling"
                class="w-full py-3 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-[0_4px_14px_rgba(99,102,241,0.28)] transition-all active:scale-[0.985] cursor-pointer disabled:opacity-60"
              >
                <Sparkles class="w-4 h-4" />
                <span>{{ enrolling ? t('browse_cta_enrolling') : (course.isFree ? t('overview_enroll_free') : t('overview_enroll_paid')) }}</span>
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- MAIN 2-COLUMN BODY -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- LEFT: 4 DATABASE-BACKED CONTENT TABS -->
        <div class="lg:col-span-8 bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-[24px] p-5 sm:p-6 shadow-[0_4px_20px_rgba(15,23,42,0.03)] space-y-5">
          <!-- Soft Pill Tab Bar -->
          <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 dark:border-student-line pb-4">
            <button
              @click="activeSectionTab = 'chapters'"
              type="button"
              :class="[
                activeSectionTab === 'chapters'
                  ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-[0_3px_10px_rgba(99,102,241,0.28)]'
                  : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-[#323538] font-medium',
                'px-3.5 py-2 rounded-full text-xs inline-flex items-center gap-2 transition-all cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/50'
              ]"
            >
              <BookOpen class="w-3.5 h-3.5" />
              <span>{{ currentLang === 'km' ? 'មាតិកាមេរៀន' : 'Curriculum' }}</span>
              <span
                :class="activeSectionTab === 'chapters'
                  ? 'bg-white/20 text-white'
                  : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums min-w-[20px] text-center"
              >
                {{ course.totalLessons }}
              </span>
            </button>

            <button
              @click="activeSectionTab = 'videos'"
              type="button"
              :class="[
                activeSectionTab === 'videos'
                  ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-[0_3px_10px_rgba(99,102,241,0.28)]'
                  : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-[#323538] font-medium',
                'px-3.5 py-2 rounded-full text-xs inline-flex items-center gap-2 transition-all cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/50'
              ]"
            >
              <PlayCircle class="w-3.5 h-3.5" />
              <span>{{ currentLang === 'km' ? 'វីដេអូ' : 'Videos' }}</span>
              <span
                :class="activeSectionTab === 'videos'
                  ? 'bg-white/20 text-white'
                  : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums min-w-[20px] text-center"
              >
                {{ course.videos?.length || 0 }}
              </span>
            </button>

            <button
              @click="activeSectionTab = 'materials'"
              type="button"
              :class="[
                activeSectionTab === 'materials'
                  ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-[0_3px_10px_rgba(99,102,241,0.28)]'
                  : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-[#323538] font-medium',
                'px-3.5 py-2 rounded-full text-xs inline-flex items-center gap-2 transition-all cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/50'
              ]"
            >
              <FileText class="w-3.5 h-3.5" />
              <span>{{ currentLang === 'km' ? 'ឯកសារ' : 'Materials' }}</span>
              <span
                :class="activeSectionTab === 'materials'
                  ? 'bg-white/20 text-white'
                  : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums min-w-[20px] text-center"
              >
                {{ course.materials?.length || 0 }}
              </span>
            </button>

            <button
              @click="activeSectionTab = 'reviews'"
              type="button"
              :class="[
                activeSectionTab === 'reviews'
                  ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-[0_3px_10px_rgba(99,102,241,0.28)]'
                  : 'bg-slate-100/80 dark:bg-student-raised text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-[#323538] font-medium',
                'px-3.5 py-2 rounded-full text-xs inline-flex items-center gap-2 transition-all cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/50'
              ]"
            >
              <Star class="w-3.5 h-3.5" />
              <span>{{ currentLang === 'km' ? 'ការវាយតម្លៃ' : 'Reviews' }}</span>
              <span
                :class="activeSectionTab === 'reviews'
                  ? 'bg-white/20 text-white'
                  : 'bg-white dark:bg-student-panel text-slate-600 dark:text-slate-300'"
                class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums min-w-[20px] text-center"
              >
                {{ course.reviewsCount || 0 }}
              </span>
            </button>
          </div>

          <Transition name="tab-fade" mode="out-in">
            <!-- TAB 1: CHAPTERS / CURRICULUM -->
            <div v-if="activeSectionTab === 'chapters'" key="chapters" class="space-y-4">
              <div class="flex items-center justify-between">
                <div>
                  <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight">
                    {{ t('overview_curriculum') }}
                  </h2>
                  <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                    {{ course.chapters.length }} {{ currentLang === 'km' ? 'ជំពូក' : 'Chapters' }} · {{ course.totalLessons }} {{ t('browse_lessons_plural') }}
                    <template v-if="course.duration"> · {{ course.duration }}</template>
                  </p>
                </div>
              </div>

              <div v-if="course.chapters.length === 0" class="py-10 text-center text-xs text-slate-500 dark:text-slate-400 border border-dashed border-slate-200 dark:border-student-line rounded-2xl">
                {{ t('overview_no_lessons') }}
              </div>

              <div v-else class="space-y-3">
                <div
                  v-for="chap in course.chapters"
                  :key="chap.id"
                  class="rounded-2xl border border-slate-200/80 dark:border-student-line overflow-hidden transition-colors"
                >
                  <button
                    @click="toggleChapter(chap.id)"
                    type="button"
                    class="w-full p-4 bg-slate-50/80 dark:bg-student-raised/70 hover:bg-slate-100/80 dark:hover:bg-student-raised flex items-center justify-between gap-3 text-left cursor-pointer transition-colors"
                  >
                    <div class="min-w-0">
                      <div class="flex items-center gap-2">
                        <h4 class="font-bold text-slate-900 dark:text-white text-xs sm:text-sm truncate">
                          {{ currentLang === 'km' ? (chap.titleKh || chap.title) : chap.title }}
                        </h4>
                        <span
                          v-if="chap.completed"
                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 shrink-0"
                        >
                          <CheckCircle2 class="w-3 h-3" />
                          {{ currentLang === 'km' ? 'រួចរាល់' : 'Done' }}
                        </span>
                      </div>
                      <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                        <template v-if="isEnrolledComputed">
                          {{ chapterCompletedCount(chap) }} / {{ chap.lessonsCount }} {{ chap.lessonsCount === 1 ? t('browse_lessons_singular') : t('browse_lessons_plural') }}
                        </template>
                        <template v-else>
                          {{ chap.lessonsCount }} {{ chap.lessonsCount === 1 ? t('browse_lessons_singular') : t('browse_lessons_plural') }}
                        </template>
                        <template v-if="chap.duration && chap.duration !== '—'"> · {{ chap.duration }}</template>
                      </p>
                    </div>
                    <ChevronDown
                      class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                      :class="expandedChapter === chap.id ? 'rotate-180 text-indigo-500' : ''"
                    />
                  </button>

                  <div
                    v-show="expandedChapter === chap.id"
                    class="p-2.5 space-y-1.5 bg-white dark:bg-student-panel border-t border-slate-100 dark:border-student-line"
                  >
                    <template v-for="(lsn, idx) in chap.lessons" :key="lsn.id || idx">
                      <Link
                        v-if="(isEnrolledComputed || lsn.isFreePreview) && lsn.lessonHref"
                        :href="lsn.lessonHref"
                        prefetch="hover"
                        cache-for="3m"
                        class="group px-3.5 py-3 rounded-xl bg-slate-50/70 dark:bg-student-canvas hover:bg-indigo-50/70 dark:hover:bg-indigo-950/30 border border-transparent hover:border-indigo-200/70 dark:hover:border-indigo-800/40 flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-200 transition-all"
                      >
                        <div class="flex items-center gap-2.5 min-w-0">
                          <CheckCircle2 v-if="lsn.completed" class="w-4 h-4 text-emerald-500 shrink-0" />
                          <Circle v-else class="w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-indigo-500 shrink-0 transition-colors" />
                          <span class="truncate font-medium group-hover:text-indigo-700 dark:group-hover:text-indigo-300 transition-colors">
                            {{ currentLang === 'km' ? (lsn.titleKh || lsn.title) : lsn.title }}
                          </span>
                          <span
                            v-if="lsn.isFreePreview"
                            class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold shrink-0"
                          >
                            {{ currentLang === 'km' ? 'មើលសាកល្បង' : 'Preview' }}
                          </span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                          <span class="text-[11px] text-slate-500 dark:text-slate-400 font-mono tabular-nums">
                            {{ lsn.duration }}
                          </span>
                          <ChevronRight class="w-3.5 h-3.5 text-slate-300 group-hover:text-indigo-500 group-hover:translate-x-0.5 transition-all" />
                        </div>
                      </Link>

                      <div
                        v-else
                        class="px-3.5 py-3 rounded-xl bg-slate-50/60 dark:bg-student-canvas flex items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400"
                      >
                        <div class="flex items-center gap-2.5 min-w-0">
                          <Lock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                          <span class="truncate">
                            {{ currentLang === 'km' ? (lsn.titleKh || lsn.title) : lsn.title }}
                          </span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-mono tabular-nums shrink-0">{{ lsn.duration }}</span>
                      </div>
                    </template>
                  </div>
                </div>
              </div>
            </div>

            <!-- TAB 2: VIDEOS (course_videos + video lessons) -->
            <div v-else-if="activeSectionTab === 'videos'" key="videos" class="space-y-4">
              <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight">
                  {{ currentLang === 'km' ? 'វីដេអូមេរៀន' : 'Course Videos' }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                  {{ course.videos?.length || 0 }} {{ currentLang === 'km' ? 'វីដេអូសរុប' : 'total videos' }}
                </p>
              </div>

              <div v-if="!course.videos || course.videos.length === 0" class="py-10 text-center text-xs text-slate-500 dark:text-slate-400 border border-dashed border-slate-200 dark:border-student-line rounded-2xl">
                {{ currentLang === 'km' ? 'មិនទាន់មានវីដេអូសម្រាប់វគ្គសិក្សានេះនៅឡើយទេ។' : 'No videos uploaded for this course yet.' }}
              </div>

              <div v-else class="space-y-2.5">
                <div
                  v-for="vid in course.videos"
                  :key="vid.id"
                  class="group p-3.5 rounded-2xl bg-slate-50/70 dark:bg-student-canvas hover:bg-indigo-50/40 dark:hover:bg-indigo-950/20 border border-slate-200/70 dark:border-student-line hover:border-indigo-200/80 dark:hover:border-indigo-800/40 flex items-center justify-between gap-3 transition-all"
                >
                  <div class="flex items-center gap-3 min-w-0">
                    <div
                      :class="vid.completed
                        ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400'
                        : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'"
                      class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                    >
                      <CheckCircle2 v-if="vid.completed" class="w-4 h-4" />
                      <Play v-else class="w-4 h-4 fill-current ml-0.5" />
                    </div>
                    <div class="min-w-0">
                      <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white truncate">
                        {{ currentLang === 'km' ? (vid.titleKh || vid.title) : vid.title }}
                      </h4>
                      <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                        <span class="inline-flex items-center gap-1">
                          <Clock class="w-3 h-3" />
                          {{ vid.duration }}
                        </span>
                        <span
                          v-if="vid.completed"
                          class="text-emerald-600 dark:text-emerald-400 font-semibold"
                        >
                          · {{ currentLang === 'km' ? 'បានទស្សនារួច' : 'Watched' }}
                        </span>
                      </div>
                    </div>
                  </div>

                  <Link
                    v-if="isEnrolledComputed && vid.lessonHref"
                    :href="vid.lessonHref"
                    prefetch="hover"
                    cache-for="3m"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs font-bold shrink-0 shadow-[0_3px_10px_rgba(99,102,241,0.25)] transition-all active:scale-95"
                  >
                    <Play class="w-3 h-3 fill-white" />
                    <span>{{ currentLang === 'km' ? 'ទស្សនាវីដេអូ' : 'Watch' }}</span>
                  </Link>
                  <span v-else class="inline-flex items-center gap-1 text-[11px] text-slate-400 font-medium shrink-0">
                    <Lock v-if="!isEnrolledComputed" class="w-3 h-3" />
                    {{ isEnrolledComputed ? (vid.status || 'Ready') : (currentLang === 'km' ? 'ចុះឈ្មោះដើម្បីមើល' : 'Enroll to watch') }}
                  </span>
                </div>
              </div>
            </div>

            <!-- TAB 3: MATERIALS (course_materials & lesson_resources) -->
            <div v-else-if="activeSectionTab === 'materials'" key="materials" class="space-y-4">
              <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight">
                  {{ currentLang === 'km' ? 'ឯកសារសិក្សា' : 'Course Materials' }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                  {{ course.materials?.length || 0 }} {{ currentLang === 'km' ? 'ឯកសារសម្រាប់ទាញយក' : 'downloadable files' }}
                </p>
              </div>

              <div v-if="!course.materials || course.materials.length === 0" class="py-10 text-center text-xs text-slate-500 dark:text-slate-400 border border-dashed border-slate-200 dark:border-student-line rounded-2xl">
                {{ currentLang === 'km' ? 'មិនទាន់មានឯកសារសម្រាប់ទាញយកនៅឡើយទេ។' : 'No study materials available for this course yet.' }}
              </div>

              <div v-else class="space-y-2.5">
                <div
                  v-for="mat in course.materials"
                  :key="mat.id"
                  class="group p-3.5 rounded-2xl bg-slate-50/70 dark:bg-student-canvas hover:bg-emerald-50/35 dark:hover:bg-emerald-950/20 border border-slate-200/70 dark:border-student-line hover:border-emerald-200/80 dark:hover:border-emerald-800/40 flex items-center justify-between gap-3 transition-all"
                >
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex flex-col items-center justify-center shrink-0">
                      <FileText class="w-4 h-4" />
                      <span class="text-[8px] font-black uppercase leading-none mt-0.5">{{ mat.type.slice(0, 4) }}</span>
                    </div>
                    <div class="min-w-0">
                      <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white truncate">{{ mat.title }}</h4>
                      <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate tabular-nums mt-0.5">
                        {{ mat.fileName }}
                        <template v-if="mat.fileSize"> · {{ mat.fileSize }}</template>
                      </p>
                    </div>
                  </div>

                  <a
                    v-if="isEnrolledComputed && mat.downloadUrl"
                    :href="mat.downloadUrl"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white text-xs font-bold shrink-0 shadow-[0_3px_10px_rgba(16,185,129,0.24)] transition-all active:scale-95"
                  >
                    <Download class="w-3.5 h-3.5" />
                    <span>{{ currentLang === 'km' ? 'ទាញយក' : 'Download' }}</span>
                  </a>
                  <span v-else class="inline-flex items-center gap-1 text-[11px] text-slate-400 font-medium shrink-0">
                    <Lock v-if="!isEnrolledComputed" class="w-3 h-3" />
                    {{ isEnrolledComputed
                      ? (currentLang === 'km' ? 'មិនមានតំណទាញយក' : 'Unavailable')
                      : (currentLang === 'km' ? 'ចុះឈ្មោះដើម្បីទាញយក' : 'Enroll to download') }}
                  </span>
                </div>
              </div>
            </div>

            <!-- TAB 4: REVIEWS (course_reviews) -->
            <div v-else key="reviews" class="space-y-5">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight">
                    {{ currentLang === 'km' ? 'ការវាយតម្លៃពីនិស្សិត' : 'Student Reviews' }}
                  </h2>
                  <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums flex items-center gap-1.5">
                    <template v-if="course.reviewsCount > 0 && course.rating !== null">
                      <Star class="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                      <span class="font-bold text-slate-800 dark:text-slate-200">{{ course.rating.toFixed(1) }} / 5.0</span>
                      <span>({{ course.reviewsCount }} {{ currentLang === 'km' ? 'វាយតម្លៃ' : 'reviews' }})</span>
                    </template>
                    <template v-else>
                      {{ currentLang === 'km' ? 'មិនទាន់មានការវាយតម្លៃនៅឡើយទេ' : 'No reviews yet' }}
                    </template>
                  </p>
                </div>
              </div>

              <!-- Write / Update Review Form for Enrolled Students -->
              <form
                v-if="isEnrolledComputed"
                @submit.prevent="submitReview"
                class="p-4 sm:p-5 rounded-2xl bg-slate-50/80 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line space-y-3.5"
              >
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <label class="text-xs font-bold text-slate-800 dark:text-slate-200">
                    {{ course.myReview
                      ? (currentLang === 'km' ? 'កែសម្រួលការវាយតម្លៃរបស់អ្នក' : 'Update Your Review')
                      : (currentLang === 'km' ? 'ផ្តល់ពិន្ទុ និងមតិយោបល់របស់អ្នក' : 'Your Rating & Review') }}
                  </label>
                  <div class="flex items-center gap-2">
                    <span class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                      {{ ratingDescriptor }}
                    </span>
                    <div class="flex items-center gap-0.5" @mouseleave="hoverRating = 0">
                      <button
                        v-for="star in [1, 2, 3, 4, 5]"
                        :key="star"
                        @click="reviewRating = star"
                        @mouseenter="hoverRating = star"
                        type="button"
                        class="p-0.5 cursor-pointer transition-transform hover:scale-110 focus:outline-none"
                        :aria-label="`${star} stars`"
                      >
                        <Star
                          class="w-4.5 h-4.5 transition-colors"
                          :class="star <= activeStarDisplay
                            ? 'text-amber-400 fill-amber-400'
                            : 'text-slate-300 dark:text-slate-600'"
                        />
                      </button>
                    </div>
                  </div>
                </div>

                <textarea
                  v-model="reviewBody"
                  rows="3"
                  maxlength="1000"
                  :placeholder="currentLang === 'km' ? 'សរសេរមតិយោបល់អំពីវគ្គសិក្សានេះ...' : 'Share your experience with this course...'"
                  class="w-full rounded-xl bg-white dark:bg-student-panel border border-slate-200/90 dark:border-student-line px-3.5 py-2.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15 transition-all"
                ></textarea>

                <div class="flex flex-wrap items-center justify-between gap-3">
                  <span
                    v-if="reviewFeedback"
                    class="inline-flex items-center gap-1.5 text-xs text-emerald-600 dark:text-emerald-400 font-semibold"
                  >
                    <CheckCircle2 class="w-4 h-4" />
                    {{ reviewFeedback }}
                  </span>
                  <span v-else class="text-[11px] text-slate-400 tabular-nums">
                    {{ reviewBody.length }} / 1000
                  </span>

                  <button
                    type="submit"
                    :disabled="reviewSubmitting"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs font-bold shadow-[0_3px_10px_rgba(99,102,241,0.25)] transition-all active:scale-95 cursor-pointer disabled:opacity-60"
                  >
                    <Send class="w-3.5 h-3.5" />
                    <span>
                      {{ reviewSubmitting
                        ? (currentLang === 'km' ? 'កំពុងរក្សាទុក...' : 'Saving...')
                        : (course.myReview
                          ? (currentLang === 'km' ? 'ធ្វើបច្ចុប្បន្នភាព' : 'Update Review')
                          : (currentLang === 'km' ? 'ផ្ញើការវាយតម្លៃ' : 'Submit Review')) }}
                    </span>
                  </button>
                </div>
              </form>

              <!-- Reviews List -->
              <div v-if="!course.reviews || course.reviews.length === 0" class="py-10 text-center text-xs text-slate-500 dark:text-slate-400 border border-dashed border-slate-200 dark:border-student-line rounded-2xl">
                {{ currentLang === 'km' ? 'មិនទាន់មានមតិវាយតម្លៃសម្រាប់វគ្គសិក្សានេះទេ។' : 'No student reviews have been posted yet.' }}
              </div>

              <div v-else class="space-y-3">
                <div
                  v-for="rev in course.reviews"
                  :key="rev.id"
                  class="p-4 rounded-2xl bg-slate-50/70 dark:bg-student-canvas border border-slate-200/70 dark:border-student-line space-y-2.5"
                >
                  <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                      <img
                        v-if="rev.userAvatar"
                        :src="rev.userAvatar"
                        :alt="rev.userName"
                        class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200/80 dark:border-student-line"
                      />
                      <span
                        v-else
                        class="w-8 h-8 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-200 text-[11px] font-bold flex items-center justify-center shrink-0"
                      >
                        {{ getInitials(rev.userName) }}
                      </span>
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                          <p class="text-xs font-bold text-slate-900 dark:text-white truncate">
                            {{ currentLang === 'km' ? (rev.userNameKh || rev.userName) : rev.userName }}
                          </p>
                          <span
                            v-if="rev.isMine"
                            class="px-1.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 text-[10px] font-bold shrink-0"
                          >
                            {{ currentLang === 'km' ? 'របស់អ្នក' : 'You' }}
                          </span>
                        </div>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ rev.createdAt }}</p>
                      </div>
                    </div>

                    <div class="flex items-center gap-0.5 shrink-0">
                      <Star
                        v-for="s in 5"
                        :key="s"
                        class="w-3.5 h-3.5"
                        :class="s <= rev.rating ? 'text-amber-400 fill-amber-400' : 'text-slate-200 dark:text-slate-700'"
                      />
                    </div>
                  </div>
                  <p v-if="rev.body" class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                    {{ rev.body }}
                  </p>
                </div>
              </div>
            </div>
          </Transition>
        </div>

        <!-- RIGHT SIDEBAR: INSTRUCTOR + COURSE HIGHLIGHTS -->
        <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
          <!-- Instructor Card -->
          <div class="bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-[24px] p-5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] space-y-4">
            <h3 class="text-xs font-bold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
              <GraduationCap class="w-4 h-4 text-indigo-500" />
              <span>{{ t('overview_instructor') }}</span>
            </h3>

            <div v-if="localizedInstructorName" class="flex items-center gap-3.5">
              <img
                v-if="course.instructor.avatar && !avatarFailed"
                :src="course.instructor.avatar"
                :alt="localizedInstructorName"
                @error="avatarFailed = true"
                class="w-12 h-12 rounded-full object-cover ring-2 ring-indigo-100 dark:ring-indigo-900/50 shrink-0"
              />
              <span
                v-else
                class="w-12 h-12 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-200 font-bold text-sm flex items-center justify-center ring-2 ring-indigo-100 dark:ring-indigo-900/50 shrink-0"
              >
                {{ getInitials(localizedInstructorName) }}
              </span>
              <div class="min-w-0">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm truncate">{{ localizedInstructorName }}</h4>
                <p v-if="course.instructor.role" class="text-xs text-indigo-600 dark:text-indigo-400 font-medium truncate">
                  {{ course.instructor.role }}
                </p>
              </div>
            </div>

            <p v-if="course.instructor?.bio" class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed pt-1 border-t border-slate-100 dark:border-student-line">
              {{ course.instructor.bio }}
            </p>
          </div>

          <!-- Course Summary Card (Real DB Metadata) -->
          <div class="bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-[24px] p-5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] space-y-3.5">
            <h3 class="text-xs font-bold text-slate-900 dark:text-white tracking-tight">
              {{ currentLang === 'km' ? 'ព័ត៌មានសង្ខេបវគ្គសិក្សា' : 'Course Highlights' }}
            </h3>

            <ul class="space-y-2.5 text-xs">
              <li class="flex items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                <span class="inline-flex items-center gap-2 text-slate-500 dark:text-slate-400">
                  <Layers class="w-3.5 h-3.5 text-indigo-500/80" />
                  {{ currentLang === 'km' ? 'មេរៀនសរុប' : 'Lessons' }}
                </span>
                <span class="font-bold text-slate-900 dark:text-white tabular-nums">
                  <template v-if="isEnrolledComputed">
                    {{ course.completedLessons }} / {{ course.totalLessons }}
                  </template>
                  <template v-else>
                    {{ course.totalLessons }}
                  </template>
                </span>
              </li>

              <li v-if="course.duration" class="flex items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                <span class="inline-flex items-center gap-2 text-slate-500 dark:text-slate-400">
                  <Clock class="w-3.5 h-3.5 text-indigo-500/80" />
                  {{ currentLang === 'km' ? 'រយៈពេលសិក្សា' : 'Duration' }}
                </span>
                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ course.duration }}</span>
              </li>

              <li class="flex items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                <span class="inline-flex items-center gap-2 text-slate-500 dark:text-slate-400">
                  <PlayCircle class="w-3.5 h-3.5 text-indigo-500/80" />
                  {{ currentLang === 'km' ? 'វីដេអូមេរៀន' : 'Videos' }}
                </span>
                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ course.videos?.length || 0 }}</span>
              </li>

              <li class="flex items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                <span class="inline-flex items-center gap-2 text-slate-500 dark:text-slate-400">
                  <FileText class="w-3.5 h-3.5 text-indigo-500/80" />
                  {{ currentLang === 'km' ? 'ឯកសារសិក្សា' : 'Materials' }}
                </span>
                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ course.materials?.length || 0 }}</span>
              </li>

              <li class="flex items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                <span class="inline-flex items-center gap-2 text-slate-500 dark:text-slate-400">
                  <BookOpen class="w-3.5 h-3.5 text-indigo-500/80" />
                  {{ currentLang === 'km' ? 'ទម្រង់សិក្សា' : 'Format' }}
                </span>
                <span class="font-bold text-slate-900 dark:text-white">{{ course.mode }}</span>
              </li>
            </ul>
          </div>
        </aside>
      </div>
    </div>

    <div v-else class="p-12 text-center bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-[24px] space-y-4">
      <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ t('browse_empty_filtered_title') }}</h2>
      <Link
        href="/student/browse"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white text-xs font-bold shadow-[0_3px_10px_rgba(99,102,241,0.25)]"
      >
        <ArrowLeft class="w-3.5 h-3.5" />
        {{ t('overview_back_browse') }}
      </Link>
    </div>
  </StudentLayout>
</template>

<style scoped>
.tab-fade-enter-active,
.tab-fade-leave-active {
  transition: opacity 0.16s ease, transform 0.16s ease;
}
.tab-fade-enter-from {
  opacity: 0;
  transform: translateY(4px);
}
.tab-fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
