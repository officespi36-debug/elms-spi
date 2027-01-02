<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import OtherProgramDialog from '@/Components/Student/OtherProgramDialog.vue'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import DashSection from '@/Components/Student/DashSection.vue'
import CourseCover from '@/Components/Student/CourseCover.vue'
import CourseLevel from '@/Components/Student/CourseLevel.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import LessonBar from '@/Components/Student/LessonBar.vue'
import PathSteps from '@/Components/Student/Path/PathSteps.vue'
import PathWork from '@/Components/Student/Path/PathWork.vue'
import type { CoursePath } from '@/Components/Student/Path/path'
import { request } from '@/lab/api'
import {
  ArrowLeft,
  Bookmark,
  Check,
  ChevronDown,
  Download,
  FileText,
  GraduationCap,
  Lock,
  Play,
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
  otherProgram?: boolean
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

const enrolling = ref(false)
const enrollFailed = ref(false)
const enrollRefused = ref('')
const avatarFailed = ref(false)
const wishlistedState = ref(Boolean(props.courseData?.isWishlisted))
const wishlistPending = ref(false)
const enrolledOptimistic = ref(false)

// Review Form State
const reviewRating = ref<number>(props.courseData?.myReview?.rating || 0)
const hoverRating = ref<number>(0)
const reviewBody = ref<string>(props.courseData?.myReview?.body || '')
const reviewSubmitting = ref(false)
const reviewFeedback = ref<string | null>(null)

watch(() => props.courseData, (next) => {
  if (!next) return
  wishlistedState.value = Boolean(next.isWishlisted)
  if (next.myReview) {
    reviewRating.value = next.myReview.rating || 0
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

const activeStarDisplay = computed(() => hoverRating.value || reviewRating.value)

const ratingDescriptor = computed(() => {
  const r = activeStarDisplay.value
  if (!r) return currentLang.value === 'km' ? 'ជ្រើសចំនួនផ្កាយ' : 'Choose the stars'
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

const km = computed(() => currentLang.value === 'km')
const pick = (kh?: string | null, en?: string | null) => (km.value ? kh || en : en) || ''

// Lessons of every module, then the videos that belong to no lesson.
type LessonRow = { key: string; title: string; completed: boolean; preview: boolean; href: string | null; chapter: string }
const lessonRows = computed<LessonRow[]>(() => {
  const chapters = course.value?.chapters || []
  // Lessons open one after the other, as in the lesson player.
  let open = true
  const rows = chapters.flatMap((chap) => chap.lessons.map((l) => {
    const usable = isEnrolledComputed.value ? l.completed || open : l.isFreePreview
    open = Boolean(l.completed)
    return {
      key: `l${l.id}`, title: pick(l.titleKh, l.title), completed: isEnrolledComputed.value && Boolean(l.completed),
      preview: Boolean(l.isFreePreview) && !isEnrolledComputed.value, href: (usable && l.lessonHref) || null,
      chapter: chapters.length > 1 ? pick(chap.titleKh, chap.title) : '',
    }
  }))
  const extra = (course.value?.videos || []).filter((v) => !v.lessonId).map((v) => ({
    key: `v${v.id}`, title: pick(v.titleKh, v.title), completed: Boolean(v.completed), preview: false,
    href: (isEnrolledComputed.value && v.lessonHref) || null, chapter: km.value ? 'វីដេអូបន្ថែម' : 'More videos',
  }))
  return [...rows, ...extra]
})
const nextKey = computed(() => (isEnrolledComputed.value ? lessonRows.value.find((r) => !r.completed && r.href)?.key : undefined))
// A long course first shows as far as the lesson to study next.
const SHORT = 8
const showAll = ref(false)
const visibleRows = computed(() => {
  const next = lessonRows.value.findIndex((r) => r.key === nextKey.value)
  return showAll.value ? lessonRows.value : lessonRows.value.slice(0, Math.max(SHORT, next + 2))
})
const lessonsLabel = computed(() => {
  const n = course.value?.totalLessons || 0
  return `${n} ${n === 1 ? t('browse_lessons_singular') : t('browse_lessons_plural')}`
})
// What the picture plays: the student's lesson, or a lesson anyone may try.
const playHref = computed(() => {
  const c = course.value
  if (!c || c.status === 'coming_soon' || c.isPendingPayment) return null
  return isEnrolledComputed.value ? c.continueHref : lessonRows.value.find((r) => r.preview && r.href)?.href || null
})
const bannerFailed = ref(false)

// The whole way to the certificate; the page itself does not wait for it.
const path = ref<CoursePath | null>(null)
const pathFailed = ref(false)
const loadPath = async () => {
  if (!course.value?.totalLessons) return
  pathFailed.value = false
  try { path.value = await request<CoursePath>(`/student/courses/${course.value.id}/path`) } catch { pathFailed.value = true }
}
onMounted(loadPath)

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

const askOther = ref<InstanceType<typeof OtherProgramDialog> | null>(null)
const handleEnroll = (sure = false) => {
  if (!course.value || course.value.status === 'coming_soon' || enrolling.value) return
  if (!sure && course.value.otherProgram) {
    askOther.value?.open(() => handleEnroll(true))
    return
  }
  if (!course.value.isFree && course.value.price > 0) {
    router.visit(course.value.checkoutHref)
    return
  }
  enrolling.value = true
  enrollFailed.value = false
  enrollRefused.value = ''
  router.post(course.value.enrollHref, {}, {
    preserveScroll: true,
    onSuccess: () => {
      enrolledOptimistic.value = true
    },
    onError: (errors) => {
      enrollRefused.value = Object.values(errors)[0] ?? ''
    },
    onNetworkError: () => {
      enrollFailed.value = true
      return false
    },
    onFinish: () => {
      enrolling.value = false
    },
  })
}

const submitReview = () => {
  if (!course.value || !isEnrolledComputed.value || !reviewRating.value || reviewSubmitting.value) return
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
    <div v-if="course" class="pb-12">
      <!-- PICTURE AND TITLE -->
      <section class="course-band -mx-3 -mt-4 px-4 pb-8 pt-3 text-[#f4f3f1] sm:-mx-5 sm:-mt-5 sm:px-5 lg:-mx-6 lg:-mt-6 lg:px-6 lg:pb-16 xl:-mx-7 xl:px-7 2xl:-mx-8 2xl:px-8">
        <div class="mx-auto max-w-[1440px]">
          <Link :href="backHref" prefetch="hover" cache-for="3m" class="nav-motion inline-flex min-h-11 items-center gap-2 text-sm text-[#b9bbc0] transition-colors hover:text-white">
            <ArrowLeft class="size-4" aria-hidden="true" />{{ backLabel }}
          </Link>
          <div class="mt-1 grid items-center gap-6 md:grid-cols-2 lg:gap-9 xl:grid-cols-[minmax(0,540px)_minmax(0,1fr)]">
            <component :is="playHref ? Link : 'div'" v-bind="playHref ? { href: playHref, prefetch: 'hover', cacheFor: '3m', 'aria-label': `${km ? 'រៀន' : 'Study'}: ${localizedCourseTitle}` } : {}" class="group relative block aspect-video overflow-hidden rounded-[20px] bg-[#1a1c21]" data-play>
              <img v-if="course.bannerUrl && !bannerFailed" :src="course.bannerUrl" alt="" class="size-full object-cover" @error="bannerFailed = true" />
              <CourseCover v-else :title="course.title" :major="course.category" class="h-full" />
              <span v-if="playHref" class="nav-motion absolute inset-0 m-auto grid size-[72px] place-items-center rounded-full bg-black/75 text-white ring-1 ring-white/40 transition-colors group-hover:bg-(--d-accent-fill)"><Play class="size-7 translate-x-0.5 fill-current" aria-hidden="true" /></span>
            </component>
            <div class="min-w-0">
              <span class="mb-3 hidden size-12 place-items-center rounded-full border border-white/25 xl:grid"><CourseMark :title="course.title" :major="course.category" class="size-6" /></span>
              <h1 class="text-2xl font-semibold leading-[1.55] sm:text-[30px] sm:leading-[1.5]">{{ localizedCourseTitle }}</h1>
              <p v-if="localizedInstructorName" class="mt-1 text-[15px] leading-relaxed">{{ localizedInstructorName }}</p>
              <p v-if="localizedCourseSubtitle" class="mt-2.5 line-clamp-3 text-[15px] leading-[1.75] text-[#b9bbc0]">{{ localizedCourseSubtitle }}</p>
              <p class="mt-3.5 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-sm leading-relaxed text-[#d6d7d9]">
                <CourseLevel :level="course.level" /><span v-if="localizedCategory">{{ localizedCategory }}</span><span class="tabular-nums">{{ lessonsLabel }}</span>
                <span v-if="course.reviewsCount >= 3 && course.rating" class="inline-flex items-center gap-1.5"><Star class="size-4 fill-amber-400 text-amber-400" aria-hidden="true" />{{ course.rating.toFixed(1) }} ({{ course.reviewsCount }})</span>
              </p>
            </div>
          </div>
        </div>
      </section>

      <div class="mx-auto grid max-w-[1440px] items-start gap-x-9 gap-y-7 pt-6 lg:grid-cols-[minmax(0,1fr)_320px] xl:grid-cols-[minmax(0,1fr)_340px]">
        <!-- THE ONE THING TO DO -->
        <aside class="rounded-[24px] border border-(color:--d-line-strong) bg-(--d-panel) p-5 text-center lg:order-2 lg:-mt-[72px] lg:p-6" data-action>
          <template v-if="isEnrolledComputed && course.totalLessons">
            <h2 class="text-lg font-semibold leading-[1.6] text-(color:--d-ink)">{{ km ? `រៀនបាន ${course.completedLessons} នៃ ${course.totalLessons} មេរៀន` : `${course.completedLessons} of ${course.totalLessons} lessons done` }}</h2>
            <LessonBar class="mt-3" :done="course.completedLessons" :total="course.totalLessons" :percent="course.progress" :label="km ? 'វឌ្ឍនភាព' : 'Progress'" />
            <p class="mt-3 text-sm leading-relaxed text-(color:--d-muted)">{{ course.status === 'completed' ? (km ? 'អ្នកបានរៀនចប់វគ្គនេះ' : 'You finished this course') : (km ? 'មេរៀននីមួយៗ នាំអ្នកកាន់តែជិតវិញ្ញាបនបត្រ' : 'Every lesson brings you closer to the certificate') }}</p>
          </template>
          <template v-else>
            <h2 class="text-xl font-semibold tabular-nums leading-[1.6] text-(color:--d-ink)">{{ course.isFree ? t('browse_price_free') : course.priceDisplay }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ course.status === 'coming_soon' ? (km ? 'គ្រូកំពុងរៀបចំមេរៀន' : 'The teacher is preparing the lessons') : (km ? 'ចុះឈ្មោះ ដើម្បីរៀនមេរៀនទាំងអស់' : 'Enroll to study every lesson') }}</p>
          </template>
          <p v-if="enrollFailed" role="alert" class="mt-3 text-sm leading-relaxed text-(color:--d-accent)">{{ km ? 'ចុះឈ្មោះមិនបាន។ សូមពិនិត្យអ៊ីនធឺណិត រួចព្យាយាមម្តងទៀត។' : 'Could not enroll. Check your internet, then try again.' }}</p>
          <p v-if="enrollRefused" role="alert" class="mt-3 text-sm leading-relaxed text-(color:--d-accent)">{{ enrollRefused }}</p>
          <div class="mt-4 grid gap-2.5">
            <button v-if="course.status === 'coming_soon'" type="button" disabled class="dash-outline h-12 text-[15px]">{{ t('overview_coming_soon') }}</button>
            <Link v-else-if="course.isPendingPayment" :href="course.checkoutHref" class="dash-solid h-12 text-[15px]">{{ t('overview_complete_payment') }}</Link>
            <Link v-else-if="course.status === 'completed' || isEnrolledComputed" :href="course.continueHref" prefetch="hover" cache-for="3m" class="dash-solid h-12 text-[15px]"><Play class="size-4 fill-current" aria-hidden="true" />{{ course.status === 'completed' ? t('overview_review_course') : course.completedLessons > 0 ? t('overview_continue_learning') : t('overview_start_learning') }}</Link>
            <button v-else type="button" :disabled="enrolling" class="dash-solid h-12 cursor-pointer text-[15px]" @click="handleEnroll()">{{ enrolling ? t('browse_cta_enrolling') : (course.isFree ? t('overview_enroll_free') : t('overview_enroll_paid')) }}</button>
            <button type="button" :disabled="wishlistPending" :aria-pressed="wishlistedState" class="dash-outline h-12 cursor-pointer text-[15px]" @click="toggleWishlist"><Bookmark class="size-[18px]" :class="wishlistedState && 'fill-(--d-accent) text-(color:--d-accent)'" aria-hidden="true" />{{ wishlistedState ? (km ? 'បានរក្សាទុក' : 'Saved') : (km ? 'រក្សាទុក' : 'Save') }}</button>
          </div>
        </aside>

        <div class="min-w-0 lg:order-1">
        <!-- THE WHOLE WAY -->
        <section v-if="course.totalLessons" class="mb-7 @container" aria-labelledby="path-title" data-path>
          <h2 id="path-title" class="text-lg font-semibold leading-[1.6] text-(color:--d-ink) sm:text-xl">{{ km ? 'ផ្លូវពីមេរៀនដំបូង ដល់វិញ្ញាបនបត្រ' : 'From the first lesson to the certificate' }}</h2>
          <PathSteps v-if="path" class="mt-4" :path="path" />
          <p v-else-if="pathFailed" class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? 'ផ្ទុកផ្លូវរៀនមិនបាន។' : 'The steps could not be loaded.' }} <button type="button" class="min-h-11 cursor-pointer font-medium text-(color:--d-accent) underline underline-offset-4" @click="loadPath">{{ km ? 'ព្យាយាមម្តងទៀត' : 'Try again' }}</button></p>
          <div v-else class="mt-4 h-[284px] animate-pulse rounded-[16px] bg-(--d-raised) @lg:h-[108px]" role="status"><span class="sr-only">{{ km ? 'កំពុងផ្ទុក' : 'Loading' }}</span></div>
        </section>

        <!-- LESSONS -->
        <section aria-labelledby="lessons-title" data-lessons>
          <div class="mb-2 flex items-baseline justify-between gap-4">
            <h2 id="lessons-title" class="text-lg font-semibold leading-[1.6] text-(color:--d-ink) sm:text-xl">{{ km ? 'មេរៀនក្នុងវគ្គនេះ' : 'Lessons in this course' }}</h2>
            <span class="shrink-0 text-sm font-medium tabular-nums text-(color:--d-ink)">{{ lessonsLabel }}</span>
          </div>
          <template v-for="(row, i) in visibleRows" :key="row.key">
            <h3 v-if="row.chapter && row.chapter !== visibleRows[i - 1]?.chapter" class="px-4 pb-1 pt-4 text-sm font-medium leading-relaxed text-(color:--d-muted)">{{ row.chapter }}</h3>
            <component
              :is="row.href ? Link : 'div'"
              v-bind="row.href ? { href: row.href, prefetch: 'hover', cacheFor: '3m' } : {}"
              class="nav-motion flex min-h-[52px] items-center gap-3.5 rounded-[16px] px-4 py-2.5 text-[15px] leading-relaxed transition-colors"
              :class="row.key === nextKey ? 'bg-(--d-raised) font-medium text-(color:--d-ink) ring-1 ring-inset ring-(--d-accent)' : row.href ? 'text-(color:--d-ink) hover:bg-(--d-raised)' : 'text-(color:--d-muted)'"
              :aria-current="row.key === nextKey ? 'step' : undefined"
            >
              <Check v-if="row.completed" class="size-5 shrink-0 text-(color:--d-done)" aria-hidden="true" />
              <Lock v-else-if="!row.href" class="size-[18px] shrink-0" aria-hidden="true" />
              <Play v-else class="size-4 shrink-0 fill-current" aria-hidden="true" />
              <span class="min-w-0 flex-1">{{ row.title }}</span>
              <span class="shrink-0 text-sm" :class="row.completed && 'text-(color:--d-done)'">{{ row.completed ? (km ? 'រៀនចប់' : 'Done') : row.key === nextKey ? (km ? 'មេរៀនបន្ទាប់' : 'Next lesson') : row.preview && row.href ? (km ? 'មើលសាកល្បង' : 'Preview') : '' }}<span v-if="!row.href && !row.completed" class="sr-only">{{ km ? 'ជាប់សោ' : 'Locked' }}</span></span>
            </component>
          </template>
          <button v-if="visibleRows.length < lessonRows.length" type="button" class="mx-auto mt-2 flex h-11 cursor-pointer items-center gap-1.5 px-4 text-sm font-medium text-(color:--d-accent) underline-offset-4 hover:underline" @click="showAll = true">{{ km ? `បង្ហាញមេរៀនទាំង ${lessonRows.length}` : `Show all ${lessonRows.length} lessons` }}<ChevronDown class="size-4" aria-hidden="true" /></button>
          <p v-if="!lessonRows.length" class="px-4 py-6 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('overview_no_lessons') }}</p>
        </section>

        <!-- WORK THAT COUNTS FOR THE CERTIFICATE -->
        <section v-if="path?.work.length" class="mt-7" aria-labelledby="work-title" data-path-work>
          <h2 id="work-title" class="text-lg font-semibold leading-[1.6] text-(color:--d-ink) sm:text-xl">{{ km ? 'កម្រងសំណួរ និងកិច្ចការ' : 'Quizzes and assignments' }}</h2>
          <p class="mb-2 text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? `ត្រូវជាប់ទាំងអស់ ហើយមធ្យមភាគចាប់ពី ${path.pass_mark}% ដើម្បីទទួលវិញ្ញាបនបត្រ` : `Pass them all, with an average of at least ${path.pass_mark}%, for the certificate` }}</p>
          <PathWork :items="path.work" :open="path.enrolled" />
        </section>

        <div class="mt-7 space-y-5">
        <!-- INSTRUCTOR -->
        <section v-if="localizedInstructorName" class="flex flex-col gap-5 rounded-[28px] border border-(color:--d-line) bg-(--d-panel) p-5 sm:flex-row sm:items-center sm:gap-8 sm:p-6 xl:gap-16">
          <h2 class="shrink-0 text-[15px] font-normal leading-relaxed text-(color:--d-muted)">{{ t('overview_instructor') }}</h2>
          <div class="flex min-w-0 items-center gap-4">
            <img v-if="course.instructor.avatar && !avatarFailed" :src="course.instructor.avatar" alt="" class="size-14 shrink-0 rounded-full object-cover" @error="avatarFailed = true" />
            <span v-else class="grid size-14 shrink-0 place-items-center rounded-full bg-(--d-raised) text-(color:--d-ink)"><GraduationCap class="size-6" :stroke-width="1.5" aria-hidden="true" /></span>
            <div class="min-w-0">
              <p class="text-lg font-medium leading-relaxed text-(color:--d-ink)">{{ localizedInstructorName }}</p>
              <p v-if="course.instructor.bio" class="text-sm leading-relaxed text-(color:--d-muted)">{{ course.instructor.bio }}</p>
            </div>
          </div>
        </section>

        <!-- MATERIALS -->
        <DashSection :title="km ? 'ឯកសារសិក្សា' : 'Course materials'">
          <ul v-if="course.materials?.length" class="divide-y divide-(--d-line)">
            <li v-for="mat in course.materials" :key="mat.id" class="flex items-center gap-4 py-4">
              <FileText class="size-6 shrink-0 text-(color:--d-muted)" :stroke-width="1.5" aria-hidden="true" />
              <div class="min-w-0 flex-1">
                <p class="text-[15px] leading-relaxed text-(color:--d-ink)">{{ mat.title }}</p>
                <p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ mat.type }}<template v-if="mat.fileSize">, {{ mat.fileSize }}</template></p>
              </div>
              <a v-if="isEnrolledComputed && mat.downloadUrl" :href="mat.downloadUrl" target="_blank" rel="noopener" class="dash-outline h-10 shrink-0 px-4 text-[13px]"><Download class="size-4" aria-hidden="true" />{{ km ? 'ទាញយក' : 'Download' }}</a>
              <span v-else class="shrink-0 text-[13px] text-(color:--d-muted)">{{ isEnrolledComputed ? (km ? 'មិនមានតំណទាញយក' : 'Unavailable') : (km ? 'ចុះឈ្មោះដើម្បីទាញយក' : 'Enroll to download') }}</span>
            </li>
          </ul>
          <p v-else class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? 'មិនទាន់មានឯកសារសម្រាប់ទាញយកនៅឡើយទេ។' : 'No study materials available for this course yet.' }}</p>
        </DashSection>

        <!-- REVIEWS -->
        <DashSection :title="km ? 'ការវាយតម្លៃពីនិស្សិត' : 'Student reviews'">
          <form v-if="isEnrolledComputed" class="border-b border-(color:--d-line) pb-7" @submit.prevent="submitReview">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
              <p id="rate-label" class="text-[15px] leading-relaxed text-(color:--d-ink)">{{ course.myReview ? (km ? 'កែសម្រួលការវាយតម្លៃរបស់អ្នក' : 'Update your review') : (km ? 'ផ្តល់ពិន្ទុវគ្គនេះ' : 'Rate this course') }}</p>
              <div class="flex items-center" role="group" aria-labelledby="rate-label" @mouseleave="hoverRating = 0">
                <button v-for="star in 5" :key="star" type="button" class="grid size-9 cursor-pointer place-items-center rounded-md" :aria-label="km ? `${star} ផ្កាយ` : `${star} stars`" :aria-pressed="reviewRating === star" @click="reviewRating = star" @mouseenter="hoverRating = star">
                  <Star class="size-6" :class="star <= activeStarDisplay ? 'fill-amber-400 text-amber-400' : 'text-(color:--d-line-strong)'" aria-hidden="true" />
                </button>
              </div>
              <span class="text-sm text-(color:--d-muted)">{{ ratingDescriptor }}</span>
            </div>
            <textarea
              v-model="reviewBody"
              rows="3"
              maxlength="1000"
              :aria-label="km ? 'មតិយោបល់' : 'Your comment'"
              :placeholder="km ? 'សរសេរមតិយោបល់អំពីវគ្គសិក្សានេះ...' : 'Share your experience with this course...'"
              class="mt-4 w-full rounded-full border border-(color:--d-line-strong) bg-(--d-canvas) px-4 py-3 text-[15px] leading-relaxed text-(color:--d-ink) placeholder:text-(color:--d-muted)"
            ></textarea>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
              <span class="text-[13px] leading-relaxed" :class="reviewFeedback ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'" aria-live="polite">{{ reviewFeedback || `${reviewBody.length} / 1000` }}</span>
              <button type="submit" :disabled="reviewSubmitting || !reviewRating" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:cursor-not-allowed disabled:opacity-60">{{ reviewSubmitting ? (km ? 'កំពុងរក្សាទុក...' : 'Saving...') : course.myReview ? (km ? 'ធ្វើបច្ចុប្បន្នភាព' : 'Update review') : (km ? 'ផ្ញើការវាយតម្លៃ' : 'Submit review') }}</button>
            </div>
          </form>
          <ul v-if="course.reviews?.length" class="divide-y divide-(--d-line)">
            <li v-for="rev in course.reviews" :key="rev.id" class="flex gap-4 py-6">
              <img v-if="rev.userAvatar" :src="rev.userAvatar" alt="" class="size-11 shrink-0 rounded-full object-cover" />
              <span v-else class="grid size-11 shrink-0 place-items-center rounded-full bg-(--d-raised) text-sm text-(color:--d-ink)" aria-hidden="true">{{ getInitials(rev.userName) }}</span>
              <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-center gap-x-3 text-[15px] leading-relaxed text-(color:--d-ink)">
                  {{ km ? (rev.userNameKh || rev.userName) : rev.userName }}
                  <span v-if="rev.isMine" class="text-[13px] text-(color:--d-accent)">{{ km ? 'របស់អ្នក' : 'You' }}</span>
                  <span class="text-[13px] text-(color:--d-muted)">{{ rev.createdAt }}</span>
                </p>
                <p class="mt-1 flex" role="img" :aria-label="`${rev.rating} / 5`"><Star v-for="s in 5" :key="s" class="size-4" :class="s <= rev.rating ? 'fill-amber-400 text-amber-400' : 'text-(color:--d-line-strong)'" /></p>
                <p v-if="rev.body" class="mt-2 text-[15px] leading-[1.8] text-(color:--d-muted)">{{ rev.body }}</p>
              </div>
            </li>
          </ul>
          <p v-else class="text-[15px] leading-relaxed text-(color:--d-muted)" :class="{ 'pt-6': isEnrolledComputed }">{{ km ? 'មិនទាន់មានមតិវាយតម្លៃសម្រាប់វគ្គសិក្សានេះទេ។' : 'No student reviews have been posted yet.' }}</p>
        </DashSection>
        </div>
        </div>
      </div>
    </div>

    <div v-else class="flex flex-col items-start gap-6 rounded-[28px] border border-(color:--d-line) bg-(--d-panel) p-8 sm:p-12">
      <h2 class="text-2xl font-light leading-[1.5] text-(color:--d-ink)">{{ t('browse_empty_filtered_title') }}</h2>
      <Link href="/student/browse" class="dash-solid h-12 px-7 text-[15px]">{{ t('overview_back_browse') }}</Link>
    </div>
    <OtherProgramDialog ref="askOther" />
  </StudentLayout>
</template>

<style scoped>
/* The band stays dark in both themes, so the picture and the title read the same. */
.course-band { --d-line-strong: #4b4f57; --d-accent: #ff5c38; background: #0b0d10; }
</style>
