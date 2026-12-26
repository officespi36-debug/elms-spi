<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import DashSection from '@/Components/Student/DashSection.vue'
import CourseStage from '@/Components/Student/CourseStage.vue'
import SunsetScene from '@/Components/Student/SunsetScene.vue'
import LessonDeck from '@/Components/Student/LessonDeck.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import {
  ArrowLeft,
  CheckCircle2,
  Download,
  FileText,
  GraduationCap,
  Heart,
  Lock,
  PlayCircle,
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

const enrolling = ref(false)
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
const heroMeta = computed(() => {
  const c = course.value
  if (!c) return ''
  return [
    localizedCategory.value,
    localizedLevelLabel.value,
    `${c.totalLessons} ${c.totalLessons === 1 ? t('browse_lessons_singular') : t('browse_lessons_plural')}`,
    c.duration,
  ].filter(Boolean).join(' · ')
})

// Lesson window: one flat list with filters and a search box.
type LessonRow = { module: number; key: string; title: string; duration: string; completed: boolean; preview: boolean; href: string | null; chapter: string }
type LessonFilter = 'all' | 'preview' | 'done' | 'todo' | 'videos' | `m${number}`
const lessonFilter = ref<LessonFilter>('all')
const lessonSearch = ref('')
const pick = (kh?: string, en?: string) => (km.value ? kh || en : en) || ''
const lessonRows = computed<LessonRow[]>(() => {
  // Lessons open one after the other, as in the lesson player.
  let open = true
  return listLessons().map((r) => {
    const row = isEnrolledComputed.value && !r.completed && !open ? { ...r, href: null } : r
    open = r.completed
    return row
  })
})
const listLessons = (): LessonRow[] =>
  (course.value?.chapters || []).flatMap((chap, i) =>
    chap.lessons.map((l) => ({
      module: i,
      key: `l${l.id}`,
      title: pick(l.titleKh, l.title),
      duration: l.duration,
      completed: Boolean(l.completed),
      preview: Boolean(l.isFreePreview) && !isEnrolledComputed.value,
      href: ((isEnrolledComputed.value || l.isFreePreview) && l.lessonHref) || null,
      chapter: pick(chap.titleKh, chap.title),
    }))
  )
// Course videos that belong to no lesson; lesson videos are in the list already.
const extraVideos = computed<LessonRow[]>(() =>
  (course.value?.videos || []).filter((v) => !v.lessonId).map((v) => ({
    module: -1,
    key: `v${v.id}`,
    title: pick(v.titleKh, v.title),
    duration: v.duration,
    completed: Boolean(v.completed),
    preview: false,
    href: (isEnrolledComputed.value && v.lessonHref) || null,
    chapter: '',
  }))
)
const rowsFor = (key: LessonFilter) => {
  if (key === 'videos') return extraVideos.value
  if (key === 'preview') return lessonRows.value.filter((r) => r.preview)
  if (key === 'done') return lessonRows.value.filter((r) => r.completed)
  if (key === 'todo') return lessonRows.value.filter((r) => !r.completed)
  if (key.startsWith('m')) return lessonRows.value.filter((r) => `m${r.module}` === key)
  return lessonRows.value
}
const lessonFilters = computed(() => {
  const list: Array<{ key: LessonFilter; label: string }> = [{ key: 'all', label: km.value ? 'មេរៀនទាំងអស់' : 'All lessons' }]
  if (rowsFor('preview').length) list.push({ key: 'preview', label: km.value ? 'មើលសាកល្បង' : 'Free preview' })
  if (isEnrolledComputed.value) {
    list.push({ key: 'done', label: km.value ? 'រៀនចប់' : 'Done' }, { key: 'todo', label: km.value ? 'មិនទាន់រៀន' : 'To do' })
  }
  // One entry per module, when there is more than one.
  const modules = (course.value?.chapters || []).map((c, i) => ({ key: `m${i}` as LessonFilter, label: pick(c.titleKh, c.title) })).filter((m) => rowsFor(m.key).length)
  if (modules.length > 1) list.push(...modules)
  if (extraVideos.value.length) list.push({ key: 'videos', label: km.value ? 'វីដេអូបន្ថែម' : 'More videos' })
  return list.map((f) => ({ ...f, count: rowsFor(f.key).length }))
})
// Enrolling removes the preview filter; fall back to the full list then.
watch(lessonFilters, (list) => {
  if (!list.some((f) => f.key === lessonFilter.value)) lessonFilter.value = 'all'
})
const activeFilterLabel = computed(() => lessonFilters.value.find((f) => f.key === lessonFilter.value)?.label || '')
const activeRows = computed(() => rowsFor(lessonFilter.value))
const visibleRows = computed(() => {
  const q = lessonSearch.value.toLowerCase()
  return q ? activeRows.value.filter((r) => r.title.toLowerCase().includes(q)) : activeRows.value
})
const emptyRowsText = computed(() => {
  if (!lessonRows.value.length && !extraVideos.value.length) return t('overview_no_lessons')
  if (lessonSearch.value) return km.value ? 'រកមិនឃើញមេរៀនដែលត្រូវនឹងពាក្យនេះទេ។' : 'No lesson matches your search.'
  return km.value ? 'មិនមានមេរៀនក្នុងផ្នែកនេះទេ។' : 'No lessons here.'
})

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
    <div v-if="course" class="mx-auto max-w-[1440px] pb-16">
      <Link :href="backHref" prefetch="hover" cache-for="3m" class="nav-motion inline-flex items-center gap-2 rounded-md py-1 text-sm text-(color:--d-muted) transition-colors hover:text-(color:--d-ink)">
        <ArrowLeft class="size-4" aria-hidden="true" />{{ backLabel }}
      </Link>

      <!-- HERO -->
      <section class="grid items-center gap-10 pb-16 pt-6 sm:pb-24 sm:pt-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-14">
        <div class="order-2 min-w-0 lg:order-1">
          <span class="hidden size-[72px] place-items-center rounded-[18px] border border-(color:--d-line-strong) bg-(--d-panel) text-(color:--d-ink) lg:grid">
            <CourseMark :title="course.title" :major="course.category" class="size-9" />
          </span>
          <h1 class="text-[32px] font-light leading-[1.45] text-(color:--d-ink) sm:text-5xl sm:leading-[1.4] lg:mt-8">{{ localizedCourseTitle }}</h1>
          <p v-if="localizedCourseSubtitle" class="mt-4 max-w-xl text-[15px] leading-[1.8] text-(color:--d-muted)">{{ localizedCourseSubtitle }}</p>

          <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-3 text-sm leading-relaxed text-(color:--d-muted)">
            <span v-if="localizedInstructorName" class="inline-flex h-11 items-center gap-2.5 rounded-full border border-(color:--d-line-strong) pl-1.5 pr-4 text-(color:--d-ink)">
              <img v-if="course.instructor.avatar && !avatarFailed" :src="course.instructor.avatar" alt="" class="size-8 rounded-full object-cover" @error="avatarFailed = true" />
              <span v-else class="grid size-8 place-items-center rounded-full bg-(--d-raised)"><GraduationCap class="size-4" aria-hidden="true" /></span>
              {{ localizedInstructorName }}
            </span>
            <span>{{ heroMeta }}</span>
            <span v-if="course.reviewsCount > 0 && course.rating" class="inline-flex items-center gap-1.5 text-(color:--d-ink)">
              <Star class="size-4 fill-amber-400 text-amber-400" aria-hidden="true" />{{ course.rating.toFixed(1) }} <span class="text-(color:--d-muted)">({{ course.reviewsCount }})</span>
            </span>
          </div>

          <div class="mt-8 flex flex-wrap items-center gap-3">
            <button v-if="course.status === 'coming_soon'" type="button" disabled class="dash-outline h-13 px-8 text-base">{{ t('overview_coming_soon') }}</button>
            <Link v-else-if="course.isPendingPayment" :href="course.checkoutHref" class="dash-solid h-13 px-8 text-base">{{ t('overview_complete_payment') }}</Link>
            <Link v-else-if="course.status === 'completed' || isEnrolledComputed" :href="course.continueHref" prefetch="hover" cache-for="3m" class="dash-solid h-13 px-8 text-base">
              {{ course.status === 'completed' ? t('overview_review_course') : course.completedLessons > 0 ? t('overview_continue_learning') : t('overview_start_learning') }}
            </Link>
            <button v-else type="button" :disabled="enrolling" class="dash-solid h-13 cursor-pointer px-8 text-base" @click="handleEnroll">
              {{ enrolling ? t('browse_cta_enrolling') : (course.isFree ? t('overview_enroll_free') : t('overview_enroll_paid')) }}
            </button>
            <span v-if="!isEnrolledComputed" class="px-2 text-lg tabular-nums text-(color:--d-ink)">{{ course.isFree ? t('browse_price_free') : course.priceDisplay }}</span>
            <button
              type="button"
              :disabled="wishlistPending"
              :aria-pressed="wishlistedState"
              :aria-label="wishlistedState ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
              :title="wishlistedState ? t('browse_wishlist_remove') : t('browse_wishlist_add')"
              class="dash-outline size-13 cursor-pointer"
              @click="toggleWishlist"
            ><Heart class="size-5" :class="wishlistedState ? 'fill-(--d-accent) text-(color:--d-accent)' : ''" aria-hidden="true" /></button>
          </div>

          <template v-if="isEnrolledComputed">
            <p class="mt-8 text-sm leading-relaxed text-(color:--d-ink)">{{ km ? `រៀនបាន ${course.completedLessons} នៃ ${course.totalLessons} មេរៀន` : `${course.completedLessons} of ${course.totalLessons} lessons done` }}</p>
            <p v-if="course.progress < 100" class="mt-2 text-sm leading-relaxed text-(color:--d-muted)">{{ km ? 'បញ្ចប់មេរៀនទាំងអស់ ដើម្បីទទួលបានវិញ្ញាបនបត្រ។' : 'Finish every lesson to earn the certificate.' }}</p>
          </template>
        </div>
        <CourseStage class="order-1 lg:order-2" :title="localizedCourseTitle" :image="course.bannerUrl" :href="isEnrolledComputed ? course.continueHref : null" :progress="isEnrolledComputed ? course.progress : 0" :done="isEnrolledComputed ? course.completedLessons : 0" :total="course.totalLessons" :lang="km ? 'km' : 'en'" />
      </section>

      <!-- ONE LESSON AT A TIME -->
      <section v-if="lessonRows.length" class="pb-16 sm:pb-24" aria-labelledby="deck-title">
        <h2 id="deck-title" class="mb-8 text-center text-[28px] font-light leading-[1.5] text-(color:--d-ink) sm:text-4xl">{{ km ? 'រៀន' : 'One lesson' }} <span class="text-(color:--d-accent)">{{ km ? 'ម្តងមួយមេរៀន' : 'at a time' }}</span></h2>
        <LessonDeck :lessons="lessonRows" :enrolled="isEnrolledComputed" :lang="km ? 'km' : 'en'" />
      </section>

      <!-- WHAT YOU WILL LEARN -->
      <section aria-labelledby="learn-title">
        <h2 id="learn-title" class="text-[28px] font-light leading-[1.5] text-(color:--d-ink) sm:text-4xl">{{ km ? 'អ្វីដែលអ្នកនឹងរៀន' : 'What you will learn' }}</h2>
        <div class="relative mt-7 overflow-hidden rounded-[22px] border border-(color:--d-line-strong)">
          <SunsetScene class="absolute inset-0 size-full" />
          <div class="scene-window relative mx-3 my-10 overflow-hidden rounded-2xl border border-white/20 sm:mx-10 sm:my-16 lg:mx-auto lg:my-20 lg:w-[78%]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-4 py-3.5 sm:px-5">
              <p class="flex min-w-0 items-center gap-3 text-sm leading-relaxed text-[#b9bbc0]">
                <span class="h-5 w-1.5 shrink-0 rounded-full bg-[#ff5c38]" aria-hidden="true"></span>
                <span class="truncate">{{ localizedCourseTitle }}</span><span aria-hidden="true">/</span><span class="shrink-0 text-white">{{ activeFilterLabel }}</span>
              </p>
              <input
                v-model.trim="lessonSearch"
                type="search"
                :aria-label="km ? 'ស្វែងរកមេរៀន' : 'Search lessons'"
                :placeholder="km ? 'ស្វែងរកមេរៀន' : 'Search lessons'"
                class="h-11 w-full rounded-[10px] border border-white/20 bg-white/5 px-4 text-sm text-white placeholder:text-[#a4a7ae] sm:w-72"
              />
            </div>
            <div class="flex flex-col md:min-h-72 md:flex-row">
              <div class="flex shrink-0 gap-1.5 overflow-x-auto border-b border-white/10 p-3 md:w-60 md:flex-col md:border-b-0 md:border-r" role="group" :aria-label="km ? 'តម្រងមេរៀន' : 'Lesson filter'">
                <button
                  v-for="f in lessonFilters"
                  :key="f.key"
                  type="button"
                  :aria-pressed="lessonFilter === f.key"
                  class="nav-motion flex shrink-0 cursor-pointer items-center justify-between gap-4 rounded-[10px] px-4 py-3 text-sm leading-relaxed transition-colors"
                  :class="lessonFilter === f.key ? 'bg-[#6b2416] text-white' : 'text-[#d6d7d9] hover:bg-white/8'"
                  @click="lessonFilter = f.key"
                >{{ f.label }}<span class="tabular-nums" :class="lessonFilter === f.key ? 'text-[#ffb7a3]' : 'text-[#a4a7ae]'">{{ f.count }}</span></button>
              </div>
              <div class="max-h-[30rem] min-w-0 flex-1 overflow-y-auto p-3">
                <template v-for="(row, i) in visibleRows" :key="row.key">
                  <p v-if="row.chapter && row.chapter !== visibleRows[i - 1]?.chapter" class="px-4 pb-2 text-[13px] leading-relaxed text-[#a4a7ae]" :class="i ? 'pt-5' : 'pt-2'">{{ row.chapter }}</p>
                  <component
                    :is="row.href ? Link : 'div'"
                    v-bind="row.href ? { href: row.href, prefetch: 'hover', cacheFor: '3m' } : {}"
                    class="nav-motion flex items-center gap-4 rounded-[10px] px-4 py-3.5 transition-colors"
                    :class="row.href ? 'text-white hover:bg-white/10' : 'text-[#a4a7ae]'"
                  >
                    <span class="w-5 shrink-0 text-right text-[13px] tabular-nums text-[#a4a7ae]">{{ i + 1 }}</span>
                    <CheckCircle2 v-if="row.completed" class="size-5 shrink-0 text-[#6fcf9f]" :aria-label="km ? 'រៀនចប់' : 'Done'" />
                    <Lock v-else-if="!row.href" class="size-5 shrink-0" :aria-label="km ? 'ជាប់សោ' : 'Locked'" />
                    <PlayCircle v-else class="size-5 shrink-0 text-[#ff9d85]" aria-hidden="true" />
                    <span class="min-w-0 flex-1 text-[15px] leading-relaxed">{{ row.title }}</span>
                    <span v-if="row.preview" class="shrink-0 text-[13px] text-[#6fcf9f]">{{ km ? 'មើលសាកល្បង' : 'Preview' }}</span>
                    <span class="shrink-0 text-[13px] tabular-nums text-[#a4a7ae]">{{ row.duration }}</span>
                  </component>
                </template>
                <p v-if="!visibleRows.length" class="px-4 py-10 text-[15px] leading-relaxed text-[#b9bbc0]">{{ emptyRowsText }}</p>
              </div>
            </div>
            <p class="border-t border-white/10 px-5 py-3 text-[13px] leading-relaxed text-[#a4a7ae]" aria-live="polite">{{ km ? `បង្ហាញ ${visibleRows.length} នៃ ${activeRows.length}` : `Showing ${visibleRows.length} of ${activeRows.length}` }}</p>
          </div>
        </div>
      </section>

      <div class="mt-6 space-y-5 sm:mt-8 sm:space-y-6">
        <!-- INSTRUCTOR -->
        <section v-if="localizedInstructorName" class="flex flex-col gap-5 rounded-[14px] border border-(color:--d-line) bg-(--d-panel) p-5 sm:flex-row sm:items-center sm:gap-16 sm:p-8">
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
              class="mt-4 w-full rounded-[10px] border border-(color:--d-line-strong) bg-(--d-canvas) px-4 py-3 text-[15px] leading-relaxed text-(color:--d-ink) placeholder:text-(color:--d-muted)"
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

    <div v-else class="flex flex-col items-start gap-6 rounded-[14px] border border-(color:--d-line) bg-(--d-panel) p-8 sm:p-12">
      <h2 class="text-2xl font-light leading-[1.5] text-(color:--d-ink)">{{ t('browse_empty_filtered_title') }}</h2>
      <Link href="/student/browse" class="dash-solid h-12 px-7 text-[15px]">{{ t('overview_back_browse') }}</Link>
    </div>
  </StudentLayout>
</template>

<style scoped>
.scene-window { background: rgb(17 15 19 / .97); }
</style>
