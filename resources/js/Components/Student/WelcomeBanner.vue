<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Bell, CalendarDays } from 'lucide-vue-next'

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
  <section class="student-welcome" :class="currentLang === 'km' ? 'font-khmer' : 'font-sans'">
    <!-- Loading skeleton -->
    <div v-if="isLoading" class="flex items-center gap-3.5 animate-pulse" aria-busy="true">
      <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-slate-200 dark:bg-white/10 shrink-0"></div>
      <div class="space-y-2">
        <div class="h-3 w-40 bg-slate-200 dark:bg-white/10 rounded"></div>
        <div class="h-6 w-56 bg-slate-200 dark:bg-white/10 rounded-lg"></div>
      </div>
    </div>

    <!-- One row only from xl: at lg (tablet landscape) the sidebar leaves too little room and the
         greeting and term pill were cut off, so the actions sit on their own line until then. -->
    <div v-else class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 xl:gap-4">
      <!-- Avatar, greeting, name, ID and major -->
      <div class="flex items-center gap-3.5 min-w-0">
        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full overflow-hidden flex items-center justify-center shrink-0" :class="avatarUrl && !avatarImgError ? 'bg-slate-200 dark:bg-white/10' : 'bg-[#6a3df0]'">
          <img
            v-if="avatarUrl && !avatarImgError"
            :src="avatarUrl"
            :alt="safeName"
            class="w-full h-full object-cover"
            @error="avatarImgError = true"
          />
          <span v-else class="text-white font-semibold text-base sm:text-lg select-none font-inter">
            {{ getInitials(safeName) }}
          </span>
        </div>
        <div class="min-w-0">
          <p class="text-xs sm:text-[13px] text-slate-500 dark:text-slate-400 leading-normal line-clamp-1">
            {{ personalizedGreeting || greetingTitle }}
          </p>
          <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight leading-normal truncate">
            {{ safeName }}
          </h1>
          <p class="flex flex-wrap items-center gap-x-2 text-xs sm:text-[13px] text-slate-500 dark:text-slate-400">
            <span v-if="studentId" class="font-inter text-slate-600 dark:text-slate-300">{{ studentId }}</span>
            <template v-if="major || majorEn">
              <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
              <span>{{ currentLang === 'km' ? (major || majorEn) : (majorEn || major) }}</span>
            </template>
          </p>
        </div>
      </div>

      <!-- Term, notices and page actions -->
      <div class="flex items-center gap-2 min-w-0">
        <Link
          v-if="academicTerm || academicTermKm"
          href="/student/calendar/academic-events"
          prefetch="hover"
          cache-for="3m"
          class="min-w-0 inline-flex items-center gap-2 h-10 px-3.5 rounded-full bg-white dark:bg-student-panel hover:bg-slate-50 dark:hover:bg-student-raised border border-slate-200 dark:border-white/10 shadow-[0_1px_2px_rgba(15,23,42,0.05)] dark:shadow-none hover:border-[#7045F5]/40 text-[13px] font-medium text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
          :title="currentLang === 'km' ? 'មើលប្រតិទិនឆ្នាំសិក្សា និងឆមាស' : 'View academic calendar'"
        >
          <CalendarDays class="w-4 h-4 text-[#7045F5] dark:text-purple-300 shrink-0" />
          <span class="truncate">{{ currentLang === 'km' ? (academicTermKm || academicTerm) : (academicTerm || academicTermKm) }}</span>
        </Link>
        <button
          v-if="(unreadAnnouncementsCount ?? 0) > 0"
          @click="handleOpenAnnouncements"
          type="button"
          :aria-label="`${unreadAnnouncementsCount} ${currentLang === 'km' ? 'សេចក្តីប្រកាសថ្មី' : 'new notices'}`"
          class="shrink-0 inline-flex items-center gap-2 h-10 px-3 sm:px-3.5 rounded-full bg-white dark:bg-student-panel hover:bg-slate-50 dark:hover:bg-student-raised border border-slate-200 dark:border-white/10 shadow-[0_1px_2px_rgba(15,23,42,0.05)] dark:shadow-none hover:border-[#7045F5]/40 text-[13px] font-medium text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
        >
          <Bell class="w-4 h-4 shrink-0 text-[#7045F5] dark:text-purple-300" />
          <span class="font-inter font-semibold text-slate-900 dark:text-white">{{ unreadAnnouncementsCount }}</span>
          <span class="hidden sm:inline -ml-1">{{ currentLang === 'km' ? 'សេចក្តីប្រកាសថ្មី' : 'new notices' }}</span>
        </button>
        <slot name="actions" />
      </div>
    </div>
  </section>
</template>

<style scoped>
html.dark .student-welcome {
  padding: clamp(14px, 1.5vw, 22px);
  border-radius: 20px;
  background:
    radial-gradient(ellipse 50% 180% at 100% 0%, #3297ca26, transparent),
    radial-gradient(ellipse 55% 200% at 0 100%, #8056ef33, transparent),
    linear-gradient(115deg, #202b47, #18243b);
  box-shadow: inset 0 0 0 1px #abc2ff29, inset 0 1px #ffffff08;
}
html.dark .student-welcome .rounded-full.overflow-hidden {
  box-shadow: 0 0 0 3px #202a44, 0 0 0 5px #b79cff99;
}
html.dark .student-welcome :is(a, button) {
  background-color: #0d172b70;
  border-color: #adbeef40;
}
html.dark .student-welcome :is(a, button):hover { background-color: #493c80; }
</style>
