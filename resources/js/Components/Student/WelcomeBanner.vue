<script setup lang="ts">
import { computed, onMounted, ref, useSlots } from 'vue'
import { router } from '@inertiajs/vue3'
import { Bell } from 'lucide-vue-next'

const props = withDefaults(
  defineProps<{
    studentName: string
    avatarUrl?: string | null
    studentId?: number | string
    major?: string
    majorEn?: string
    personalizedGreeting?: string
    academicTerm?: string
    academicTermKm?: string
    unreadAnnouncementsCount?: number
    currentLang?: 'km' | 'en'
    isLoading?: boolean
    hasStudiedBefore?: boolean
    browseCoursesRoute?: string
    announcementsRoute?: string
    onBrowseCourses?: () => void
    onOpenAnnouncements?: () => void
    goalsDone?: number
    goalsTotal?: number
  }>(),
  {
    avatarUrl: null,
    studentId: undefined,
    major: '',
    majorEn: '',
    personalizedGreeting: '',
    academicTerm: '',
    academicTermKm: '',
    unreadAnnouncementsCount: 0,
    currentLang: 'en',
    isLoading: false,
    hasStudiedBefore: false,
    browseCoursesRoute: '/student/browse',
    announcementsRoute: '/student/notifications/announcements',
    onBrowseCourses: undefined,
    onOpenAnnouncements: undefined,
    goalsDone: 0,
    goalsTotal: 0,
  }
)

const emit = defineEmits<{
  (e: 'browse-courses'): void
  (e: 'open-announcements'): void
}>()

const slots = useSlots()

const goalsPercent = computed(() =>
  props.goalsTotal > 0 ? Math.min(100, Math.round((props.goalsDone / props.goalsTotal) * 100)) : 0
)

const goalsLeftText = computed(() => {
  const left = Math.max(0, props.goalsTotal - props.goalsDone)
  if (left === 0) return props.currentLang === 'km' ? 'បានសម្រេចគោលដៅថ្ងៃនេះ!' : 'All of today\'s goals done!'
  return props.currentLang === 'km' ? `នៅសល់ ${left} ទៀតសម្រាប់ថ្ងៃនេះ` : `${left} left for today`
})

const avatarImgError = ref(false)

const getInitials = (name?: string) => {
  if (!name) return 'S'
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) {
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
}

const safeName = computed(() => {
  return props.studentName?.trim() || (props.currentLang === 'km' ? 'និស្សិត' : 'Student')
})

const greetingTitle = computed(() => {
  return props.currentLang === 'km'
    ? 'ស្វាគមន៍មកកាន់ SPI E-Learning'
    : 'Welcome to SPI E-Learning'
})

// Today's date is read on the client only, so server-rendered HTML never disagrees with the browser clock.
const now = ref<Date | null>(null)
onMounted(() => {
  now.value = new Date()
})

const KM_DIGITS = '០១២៣៤៥៦៧៨៩'
const toKmDigits = (v: string | number) => String(v).replace(/\d/g, (d) => KM_DIGITS[Number(d)])
const KM_WEEKDAYS = ['អាទិត្យ', 'ចន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហស្បតិ៍', 'សុក្រ', 'សៅរ៍']
const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']

const today = computed(() => {
  const d = now.value
  if (!d) return null
  if (props.currentLang === 'km') {
    return {
      day: toKmDigits(d.getDate()),
      weekday: 'ថ្ងៃ' + KM_WEEKDAYS[d.getDay()],
      monthYear: `ខែ${KM_MONTHS[d.getMonth()]} ${toKmDigits(d.getFullYear())}`,
    }
  }
  return {
    day: String(d.getDate()),
    weekday: d.toLocaleDateString('en-US', { weekday: 'long' }),
    monthYear: d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
  }
})

const handleBrowseCourses = () => {
  if (props.onBrowseCourses) {
    props.onBrowseCourses()
    return
  }
  emit('browse-courses')
  router.visit(props.browseCoursesRoute)
}

const handleOpenAnnouncements = () => {
  if (props.onOpenAnnouncements) {
    props.onOpenAnnouncements()
    return
  }
  emit('open-announcements')
  router.visit(props.announcementsRoute)
}

defineExpose({ handleBrowseCourses })
</script>

<template>
  <section class="welcome-header" :class="currentLang === 'km' ? 'font-khmer' : 'font-sans'">
    <!-- Loading skeleton -->
    <div v-if="isLoading" class="flex items-center gap-4 animate-pulse" aria-busy="true">
      <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-slate-200 dark:bg-white/10 shrink-0"></div>
      <div class="space-y-2.5">
        <div class="h-3.5 w-40 bg-slate-200 dark:bg-white/10 rounded"></div>
        <div class="h-7 w-56 bg-slate-200 dark:bg-white/10 rounded-lg"></div>
        <div class="h-3.5 w-72 bg-slate-100 dark:bg-white/5 rounded"></div>
      </div>
    </div>

    <div v-else class="flex flex-col md:flex-row md:items-end justify-between gap-5">
      <!-- Avatar + name + one line of student details -->
      <div class="flex items-center gap-4 min-w-0">
        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full overflow-hidden bg-[#7045F5] border border-slate-200 dark:border-white/10 flex items-center justify-center shrink-0">
          <img
            v-if="avatarUrl && !avatarImgError"
            :src="avatarUrl"
            :alt="safeName"
            class="w-full h-full object-cover"
            @error="avatarImgError = true"
          />
          <span v-else class="text-white font-semibold text-lg sm:text-xl select-none font-inter">
            {{ getInitials(safeName) }}
          </span>
        </div>

        <div class="min-w-0">
          <p class="text-[13px] sm:text-sm text-slate-500 dark:text-slate-400 leading-normal line-clamp-2 sm:line-clamp-1">
            {{ personalizedGreeting || greetingTitle }}
          </p>
          <h1 class="text-2xl sm:text-[30px] font-bold text-slate-900 dark:text-white tracking-tight leading-normal truncate">
            {{ safeName }}
          </h1>
          <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-slate-500 dark:text-slate-400">
            <span v-if="studentId" class="font-inter text-slate-600 dark:text-slate-300">{{ studentId }}</span>
            <template v-if="major || majorEn">
              <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
              <span>{{ currentLang === 'km' ? (major || majorEn) : (majorEn || major) }}</span>
            </template>
            <template v-if="academicTerm || academicTermKm">
              <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
              <span>{{ currentLang === 'km' ? (academicTermKm || academicTerm) : (academicTerm || academicTermKm) }}</span>
            </template>
            <template v-if="(unreadAnnouncementsCount ?? 0) > 0">
              <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
              <button
                @click="handleOpenAnnouncements"
                type="button"
                class="inline-flex items-center gap-1 font-semibold text-rose-600 dark:text-rose-400 hover:underline underline-offset-2 cursor-pointer"
              >
                <Bell class="w-3.5 h-3.5 shrink-0" />
                <span>{{ unreadAnnouncementsCount }} {{ currentLang === 'km' ? 'សេចក្តីប្រកាសថ្មី' : 'new notices' }}</span>
              </button>
            </template>
          </p>
        </div>
      </div>

      <!-- Today's goals as a plain bar (or today's date when there are no goals) -->
      <div v-if="goalsTotal > 0" class="w-full md:w-60 shrink-0">
        <div class="flex items-baseline justify-between gap-3 text-[13px]">
          <span class="text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'គោលដៅថ្ងៃនេះ' : "Today's goals" }}</span>
          <span class="font-semibold text-slate-900 dark:text-white">
            <span class="font-inter tabular-nums">{{ goalsDone }} / {{ goalsTotal }}</span>
            {{ currentLang === 'km' ? 'រួចរាល់' : 'done' }}
          </span>
        </div>
        <div class="mt-2 h-1.5 rounded-full bg-slate-200/80 dark:bg-white/10 overflow-hidden" role="progressbar" :aria-valuenow="goalsPercent" aria-valuemin="0" aria-valuemax="100">
          <div
            class="h-full rounded-full transition-all duration-500"
            :class="goalsPercent === 100 ? 'bg-emerald-500' : 'bg-[#7045F5]'"
            :style="{ width: goalsPercent + '%' }"
          ></div>
        </div>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ goalsLeftText }}</p>
      </div>
      <div v-else-if="today" class="hidden md:block text-right shrink-0">
        <p class="text-[13px] text-slate-500 dark:text-slate-400">{{ today.weekday }}</p>
        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ today.day }} {{ today.monthYear }}</p>
      </div>
    </div>

    <!-- Quick actions supplied by the page -->
    <div v-if="slots.actions" class="mt-5">
      <slot name="actions" />
    </div>
  </section>
</template>
