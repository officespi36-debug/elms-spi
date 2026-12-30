<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Bookmark } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CourseCard from '@/Components/Student/CourseCard.vue'
import MyCourseTabs from '@/Components/Student/MyCourseTabs.vue'
import { useLanguage } from '@/Services/i18n'

interface WishlistCourse {
  id: number
  title: string
  titleKh?: string | null
  subject?: string | null
  subjectKh?: string | null
  level?: string | null
  thumbnail?: string | null
  category?: string | null
  categoryKh?: string | null
  teacher?: string | null
  teacherKh?: string | null
  mode: string
  price: number
  priceDisplay: string
  isFree: boolean
  lessonsCount: number
  enrollmentsCount: number
  isEnrolled: boolean
  isComingSoon: boolean
  addedDate: string
  overviewHref: string
  continueHref: string
}

const props = defineProps<{
  wishlistedCourses?: WishlistCourse[]
}>()

const { t, currentLang } = useLanguage()
const items = ref<WishlistCourse[]>([...(props.wishlistedCourses || [])])
const removingId = ref<number | null>(null)

const failed = ref(false)
const enrollFailed = ref(false)
const km = computed(() => currentLang.value === 'km')
const pick = (kh?: string | null, en?: string | null) => (km.value ? kh || en : en || kh) || ''
const tagsOf = (c: WishlistCourse) => [...new Set([pick(c.categoryKh, c.category), pick(c.subjectKh, c.subject)].filter(Boolean))]

const getCsrfToken = (): string => {
  if (typeof document === 'undefined') return ''
  return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
}

const removeItem = async (id: number) => {
  if (removingId.value === id) return
  const snapshot = [...items.value]
  items.value = items.value.filter((c) => c.id !== id)
  removingId.value = id
  failed.value = false

  try {
    const res = await fetch(`/student/courses/${id}/wishlist`, {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
        'Accept': 'application/json',
      },
    })
    if (!res.ok) throw new Error('Failed')
  } catch (e) {
    items.value = snapshot
    failed.value = true
  } finally {
    removingId.value = null
  }
}

const enrollCourse = (course: WishlistCourse) => {
  if (course.isComingSoon) return
  if (!course.isFree && course.price > 0) {
    router.visit(`/student/payments/${course.id}/upload`)
    return
  }
  enrollFailed.value = false
  router.post(`/student/courses/${course.id}/enroll`, {}, { preserveScroll: true, onNetworkError: () => { enrollFailed.value = true; return false } })
}
</script>

<template>
  <StudentLayout :title="km ? 'វគ្គដែលបានរក្សាទុក' : 'Saved courses'">
    <div class="student-dashboard mx-auto w-full min-w-0 max-w-[1440px] pb-8">
      <h1 class="text-[24px] font-semibold leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ km ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My courses' }}</h1>
      <MyCourseTabs active="saved" />
      <p v-if="failed" role="alert" class="mt-5 rounded-[22px] border border-(color:--d-line-strong) bg-(--d-panel) px-5 py-4 text-[15px] leading-relaxed text-(color:--d-ink)">{{ t('browse_wishlist_error') }}</p>
      <p v-if="enrollFailed" role="alert" class="mt-5 rounded-[22px] border border-(color:--d-line-strong) bg-(--d-panel) px-5 py-4 text-[15px] leading-relaxed text-(color:--d-ink)">{{ km ? 'ចុះឈ្មោះមិនបាន។ សូមពិនិត្យអ៊ីនធឺណិត រួចព្យាយាមម្តងទៀត។' : 'Could not enroll. Check your internet, then try again.' }}</p>

      <ul v-if="items.length" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        <CourseCard
          v-for="c in items" :key="c.id" :title="c.title" :name="pick(c.titleKh, c.title)" :image="c.thumbnail" :major="c.category" :tags="tagsOf(c)" :teacher="pick(c.teacherKh, c.teacher)"
          :level="c.level" :students="c.enrollmentsCount" :href="c.overviewHref" :note="c.isComingSoon ? t('browse_cta_coming_soon') : c.isEnrolled ? (km ? 'បានចុះឈ្មោះ' : 'Enrolled') : c.isFree ? t('browse_price_free') : c.priceDisplay"
        >
          <template #corner>
            <button type="button" class="nav-motion grid size-11 cursor-pointer place-items-center rounded-full bg-black/60 text-white transition-colors hover:bg-black/85" :disabled="removingId === c.id" :aria-label="`${t('browse_wishlist_remove')}: ${pick(c.titleKh, c.title)}`" :title="t('browse_wishlist_remove')" @click="removeItem(c.id)"><Bookmark class="size-[18px] fill-[#ff5c38] text-[#ff5c38]" aria-hidden="true" /></button>
          </template>
          <Link v-if="c.isEnrolled && !c.isComingSoon" :href="c.continueHref" prefetch="hover" cache-for="30s" class="dash-outline h-10 px-4 text-sm">{{ t('browse_cta_continue') }}</Link>
          <button v-else-if="!c.isComingSoon" type="button" class="dash-solid h-10 cursor-pointer px-4 text-sm" @click="enrollCourse(c)">{{ t('browse_cta_enroll') }}</button>
        </CourseCard>
      </ul>
      <div v-else class="mt-6 rounded-[24px] border border-dashed border-(color:--d-line-strong) px-6 py-14 text-center">
        <p class="text-lg font-medium leading-relaxed text-(color:--d-ink)">{{ km ? 'អ្នកមិនទាន់បានរក្សាទុកវគ្គណាមួយទេ' : 'You have not saved any courses yet' }}</p>
        <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? 'ចុចរូបចំណាំលើវគ្គ ដើម្បីរក្សាទុកមើលពេលក្រោយ។' : 'Use the bookmark on a course to keep it for later.' }}</p>
        <Link href="/student/browse" prefetch="hover" cache-for="30s" class="dash-solid mt-5 h-11 px-6 text-sm">{{ km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' }}</Link>
      </div>
    </div>
  </StudentLayout>
</template>
