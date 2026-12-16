<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { GraduationCap, CalendarDays, IdCard, Bell } from 'lucide-vue-next'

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

const goalsPercent = computed(() =>
  props.goalsTotal > 0 ? Math.min(100, Math.round((props.goalsDone / props.goalsTotal) * 100)) : 0
)

const goalsLeftText = computed(() => {
  const left = Math.max(0, props.goalsTotal - props.goalsDone)
  if (left === 0) return props.currentLang === 'km' ? 'បានសម្រេចគោលដៅថ្ងៃនេះ!' : 'All of today\'s goals done!'
  return props.currentLang === 'km' ? `នៅសល់ ${left} ទៀតសម្រាប់ថ្ងៃនេះ` : `${left} left for today`
})

const emit = defineEmits<{
  (e: 'browse-courses'): void
  (e: 'open-announcements'): void
}>()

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
    ? 'ស្វាគមន៍មកកាន់ SPI E-Learning,'
    : 'Welcome to SPI E-Learning,'
})

const motivationalText = computed(() => {
  return props.currentLang === 'km'
    ? 'បន្តការសិក្សារបស់អ្នក និងឈានឆ្ពោះទៅរកគោលដៅថ្ងៃនេះ!'
    : 'Continue your learning journey and achieve your goals today!'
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
</script>

<template>
  <div
    class="welcome-banner relative overflow-hidden rounded-[22px] bg-white dark:bg-[#1e1f20] border border-[#E2E8F0] dark:border-[#2d2f31] shadow-xs transition-all"
    :class="currentLang === 'km' ? 'font-khmer' : 'font-sans'"
  >
    <!-- Soft accent circle in the corner -->
    <div class="hidden sm:block absolute -top-44 -right-28 w-96 h-96 rounded-full bg-[#7045F5]/[0.06] dark:bg-[#7045F5]/10 pointer-events-none"></div>

    <!-- Loading Skeleton State -->
    <div
      v-if="isLoading"
      class="relative z-10 p-5 sm:p-6 flex items-center justify-between gap-6 animate-pulse"
      aria-busy="true"
    >
      <div class="flex items-center gap-4">
        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-200 dark:bg-slate-700 shrink-0"></div>
        <div class="space-y-2.5">
          <div class="h-4 w-40 bg-slate-200 dark:bg-slate-700 rounded"></div>
          <div class="h-7 w-56 bg-slate-200 dark:bg-slate-700 rounded-lg"></div>
          <div class="h-3.5 w-64 bg-slate-100 dark:bg-slate-800 rounded"></div>
        </div>
      </div>
      <div class="hidden md:block w-72 h-24 bg-slate-100 dark:bg-slate-800 rounded-xl"></div>
    </div>

    <!-- Active Welcome Banner matching Reference Design -->
    <div v-else class="relative z-10 p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
      <!-- Left: Student Avatar + Greeting Text -->
      <div class="flex items-center gap-4 sm:gap-5 min-w-0">
        <!-- Student Avatar Circle (unclipped online status dot) -->
        <div class="relative w-16 h-16 sm:w-20 sm:h-20 shrink-0">
          <div class="w-full h-full rounded-full overflow-hidden ring-4 ring-white dark:ring-[#1e1f20] shadow-[0_0_0_6px_rgba(112,69,245,0.35)] bg-[#7045F5] flex items-center justify-center">
            <img
              v-if="avatarUrl && !avatarImgError"
              :src="avatarUrl"
              :alt="safeName"
              class="w-full h-full object-cover"
              @error="avatarImgError = true"
            />
            <span v-else class="text-white font-black text-xl sm:text-2xl tracking-wider select-none">
              {{ getInitials(safeName) }}
            </span>
          </div>
          <span
            class="absolute bottom-0.5 right-0.5 flex h-3.5 w-3.5"
            aria-label="Online"
          >
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-60"></span>
            <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-emerald-500 ring-2 ring-white dark:ring-[#1e1f20] shadow-xs"></span>
          </span>
        </div>

        <!-- Greeting Headings -->
        <div class="min-w-0 space-y-1.5">
          <p class="text-xs sm:text-sm font-semibold text-[#7045F5] dark:text-purple-300 leading-snug">
            {{ personalizedGreeting || greetingTitle }}
          </p>
          <h1 class="text-xl sm:text-[28px] font-bold text-slate-900 dark:text-white tracking-tight leading-snug">
            <span class="block truncate">{{ safeName }}</span>
          </h1>

          <!-- Student ID, Major & Academic Term Badges -->
          <div class="flex items-center gap-2 flex-wrap pt-1">
            <span
              v-if="studentId"
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 dark:bg-white/[0.06] dark:text-slate-200 border border-slate-200 dark:border-[#2d2f31]"
            >
              <IdCard class="w-3.5 h-3.5 shrink-0 text-[#7045F5] dark:text-purple-300" />
              <span>ID: {{ studentId }}</span>
            </span>
            <span
              v-if="major || majorEn"
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 dark:bg-white/[0.06] dark:text-slate-200 border border-slate-200 dark:border-[#2d2f31]"
            >
              <GraduationCap class="w-3.5 h-3.5 shrink-0 text-blue-600 dark:text-blue-300" />
              <span>{{ currentLang === 'km' ? (major || majorEn) : (majorEn || major) }}</span>
            </span>
            <span
              v-if="academicTerm || academicTermKm"
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 dark:bg-white/[0.06] dark:text-slate-200 border border-slate-200 dark:border-[#2d2f31]"
            >
              <CalendarDays class="w-3.5 h-3.5 shrink-0 text-emerald-600 dark:text-emerald-300" />
              <span>{{ currentLang === 'km' ? (academicTermKm || academicTerm) : (academicTerm || academicTermKm) }}</span>
            </span>
            <button
              v-if="(unreadAnnouncementsCount ?? 0) > 0"
              @click="handleOpenAnnouncements"
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-500/10 dark:hover:bg-rose-500/20 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 transition-colors cursor-pointer"
            >
              <Bell class="w-3.5 h-3.5 shrink-0" />
              <span>{{ unreadAnnouncementsCount }} {{ currentLang === 'km' ? 'សេចក្តីប្រកាសថ្មី' : 'New Notice' }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Right: today's goals ring (falls back to the SPI building artwork when there are no goals) -->
      <div
        v-if="goalsTotal > 0"
        class="relative flex items-center gap-4 p-4 pr-5 rounded-2xl bg-slate-50 dark:bg-[#232427] border border-slate-200/80 dark:border-[#2d2f31] shrink-0 md:max-w-[300px]"
      >
        <div
          class="w-16 h-16 rounded-full flex items-center justify-center shrink-0 [--ring-track:#e2e8f0] dark:[--ring-track:#34363a]"
          :style="{ background: `conic-gradient(#7045F5 0 ${goalsPercent}%, var(--ring-track) ${goalsPercent}% 100%)` }"
          role="img"
          :aria-label="currentLang === 'km' ? `គោលដៅថ្ងៃនេះ ${goalsPercent}%` : `Today's goals ${goalsPercent}%`"
        >
          <div class="w-[52px] h-[52px] rounded-full bg-slate-50 dark:bg-[#232427] flex items-center justify-center text-sm font-black text-slate-900 dark:text-white tabular-nums">
            {{ goalsPercent }}%
          </div>
        </div>
        <div class="min-w-0 space-y-0.5">
          <div class="text-xs text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'គោលដៅថ្ងៃនេះ' : "Today's goals" }}</div>
          <div class="text-base font-bold text-slate-900 dark:text-white tabular-nums">{{ currentLang === 'km' ? 'រួចរាល់' : 'Done' }} {{ goalsDone }} / {{ goalsTotal }}</div>
          <div class="text-xs font-semibold text-[#7045F5] dark:text-purple-300">{{ goalsLeftText }}</div>
        </div>
      </div>
      <div v-else class="hidden md:flex items-center justify-end shrink-0 max-w-[400px] pointer-events-none select-none pr-2">
        <img
          :src="'/images/dashboard/spi-building-banner.svg'"
          alt="Saint Paul Institute"
          class="w-72 lg:w-84 xl:w-96 h-auto max-h-24 object-contain drop-shadow-sm opacity-95 transition-opacity duration-300"
        />
      </div>
    </div>
  </div>
</template>

<style scoped>
.welcome-banner {
  box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px -1px rgba(0, 0, 0, 0.05);
}
</style>
