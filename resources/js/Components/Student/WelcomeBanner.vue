<script setup lang="ts">
import { computed, onMounted, ref, useSlots } from 'vue'
import { router } from '@inertiajs/vue3'
import { GraduationCap, CalendarDays, IdCard, Bell, Sun, Sunset, Moon } from 'lucide-vue-next'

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

// Goals ring geometry (SVG circle, r = 30).
const RING_C = 2 * Math.PI * 30
const ringOffset = computed(() => RING_C * (1 - goalsPercent.value / 100))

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

// Date and time-of-day are read on the client only, so server-rendered HTML never disagrees with the browser clock.
const now = ref<Date | null>(null)
onMounted(() => {
  now.value = new Date()
})

const dayPartIcon = computed(() => {
  const hour = now.value?.getHours() ?? 9
  if (hour >= 5 && hour < 17) return Sun
  if (hour >= 17 && hour < 19) return Sunset
  return Moon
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
  <section
    class="welcome-hero relative isolate overflow-hidden rounded-[24px] text-white shadow-[0_22px_48px_-26px_rgba(91,47,224,0.7)] dark:shadow-[0_22px_48px_-30px_rgba(0,0,0,0.9)] ring-1 ring-[#4a22c4]/10 dark:ring-white/[0.06]"
    :class="currentLang === 'km' ? 'font-khmer' : 'font-sans'"
  >
    <!-- Backdrop: brand gradient, two soft glows and a faint dot grid fading out to the left -->
    <div class="hero-light absolute inset-0 -z-10 dark:hidden" aria-hidden="true"></div>
    <div class="hero-dark absolute inset-0 -z-10 hidden dark:block" aria-hidden="true"></div>
    <div class="absolute -z-10 -top-36 -right-24 w-[440px] h-[440px] rounded-full bg-fuchsia-400/30 dark:bg-fuchsia-500/15 blur-3xl pointer-events-none" aria-hidden="true"></div>
    <div class="absolute -z-10 -bottom-44 left-[28%] w-[480px] h-[300px] rounded-full bg-indigo-300/30 dark:bg-indigo-500/15 blur-3xl pointer-events-none" aria-hidden="true"></div>
    <div class="hero-dots absolute inset-0 -z-10 pointer-events-none" aria-hidden="true"></div>

    <!-- Loading skeleton -->
    <div v-if="isLoading" class="p-5 sm:p-7 flex items-center justify-between gap-6 animate-pulse" aria-busy="true">
      <div class="flex items-center gap-4">
        <div class="w-[72px] h-[72px] sm:w-[92px] sm:h-[92px] rounded-full bg-white/20 shrink-0"></div>
        <div class="space-y-3">
          <div class="h-3.5 w-44 bg-white/20 rounded"></div>
          <div class="h-8 w-60 bg-white/25 rounded-lg"></div>
          <div class="flex gap-2">
            <div class="h-7 w-24 bg-white/15 rounded-full"></div>
            <div class="h-7 w-32 bg-white/15 rounded-full"></div>
          </div>
        </div>
      </div>
      <div class="hidden lg:block w-64 h-[104px] bg-white/15 rounded-2xl"></div>
    </div>

    <div v-else class="p-5 sm:p-7">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 lg:gap-8">
        <!-- Avatar + greeting -->
        <div class="flex items-center gap-4 sm:gap-5 min-w-0">
          <div class="relative shrink-0">
            <div class="w-[72px] h-[72px] sm:w-[92px] sm:h-[92px] rounded-full p-[3px] bg-gradient-to-br from-white via-white/70 to-white/25 shadow-[0_12px_30px_-12px_rgba(20,0,80,0.7)]">
              <div class="w-full h-full rounded-full overflow-hidden bg-[#5b2fe0] flex items-center justify-center">
                <img
                  v-if="avatarUrl && !avatarImgError"
                  :src="avatarUrl"
                  :alt="safeName"
                  class="w-full h-full object-cover"
                  @error="avatarImgError = true"
                />
                <span v-else class="text-white font-bold text-xl sm:text-2xl tracking-wider select-none font-inter">
                  {{ getInitials(safeName) }}
                </span>
              </div>
            </div>
            <span class="absolute bottom-1 right-1 sm:bottom-1.5 sm:right-1.5 flex h-4 w-4" :aria-label="currentLang === 'km' ? 'កំពុងប្រើប្រាស់' : 'Online'">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-300 opacity-60"></span>
              <span class="relative inline-flex rounded-full h-4 w-4 bg-emerald-400 ring-[3px] ring-white"></span>
            </span>
          </div>

          <div class="min-w-0">
            <p class="flex items-start sm:items-center gap-1.5 text-[13px] sm:text-sm font-medium text-white/80 leading-normal">
              <component :is="dayPartIcon" class="w-4 h-4 shrink-0 mt-0.5 sm:mt-0 text-amber-200" aria-hidden="true" />
              <span class="line-clamp-2 sm:line-clamp-1">{{ personalizedGreeting || greetingTitle }}</span>
            </p>
            <h1 class="mt-0.5 text-[26px] sm:text-[34px] font-bold tracking-tight leading-normal truncate drop-shadow-[0_1px_1px_rgba(30,10,90,0.25)]">
              {{ safeName }}
            </h1>

            <div class="mt-2.5 flex items-center gap-2 flex-wrap">
              <span v-if="studentId" class="hero-chip">
                <IdCard class="w-3.5 h-3.5 shrink-0 text-white/75" />
                <span class="font-inter tracking-wide">{{ studentId }}</span>
              </span>
              <span v-if="major || majorEn" class="hero-chip">
                <GraduationCap class="w-3.5 h-3.5 shrink-0 text-white/75" />
                <span class="truncate max-w-[220px]">{{ currentLang === 'km' ? (major || majorEn) : (majorEn || major) }}</span>
              </span>
              <span v-if="academicTerm || academicTermKm" class="hero-chip">
                <CalendarDays class="w-3.5 h-3.5 shrink-0 text-white/75" />
                <span>{{ currentLang === 'km' ? (academicTermKm || academicTerm) : (academicTerm || academicTermKm) }}</span>
              </span>
              <button
                v-if="(unreadAnnouncementsCount ?? 0) > 0"
                @click="handleOpenAnnouncements"
                type="button"
                class="inline-flex items-center gap-1.5 h-7 px-3 rounded-full text-xs font-semibold bg-white text-rose-600 hover:bg-rose-50 shadow-[0_6px_16px_-8px_rgba(20,0,80,0.6)] transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
              >
                <span class="relative flex h-2 w-2">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-70"></span>
                  <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                </span>
                <Bell class="w-3.5 h-3.5 shrink-0" />
                <span>{{ unreadAnnouncementsCount }} {{ currentLang === 'km' ? 'សេចក្តីប្រកាសថ្មី' : 'New Notice' }}</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Today's goals ring (glass card) -->
        <div
          v-if="goalsTotal > 0"
          class="flex items-center gap-4 p-4 pr-6 rounded-2xl bg-white/[0.12] border border-white/20 backdrop-blur-md shrink-0 lg:min-w-[270px]"
        >
          <div class="relative w-[76px] h-[76px] shrink-0" role="img" :aria-label="currentLang === 'km' ? `គោលដៅថ្ងៃនេះ ${goalsPercent}%` : `Today's goals ${goalsPercent}%`">
            <svg viewBox="0 0 72 72" class="w-full h-full -rotate-90" aria-hidden="true">
              <circle cx="36" cy="36" r="30" fill="none" stroke="currentColor" stroke-width="7" class="text-white/20" />
              <circle
                v-if="goalsPercent > 0"
                cx="36"
                cy="36"
                r="30"
                fill="none"
                stroke="currentColor"
                stroke-width="7"
                stroke-linecap="round"
                :stroke-dasharray="RING_C"
                :stroke-dashoffset="ringOffset"
                :class="goalsPercent === 100 ? 'text-emerald-300' : 'text-white'"
                class="transition-[stroke-dashoffset] duration-700 ease-out"
              />
            </svg>
            <span class="absolute inset-0 flex items-center justify-center text-base font-bold font-inter tabular-nums">{{ goalsPercent }}%</span>
          </div>
          <div class="min-w-0">
            <div class="text-xs text-white/70">{{ currentLang === 'km' ? 'គោលដៅថ្ងៃនេះ' : "Today's goals" }}</div>
            <div class="mt-0.5 text-lg font-bold leading-snug">
              {{ currentLang === 'km' ? 'រួចរាល់' : 'Done' }}
              <span class="font-inter tabular-nums">{{ goalsDone }} / {{ goalsTotal }}</span>
            </div>
            <div class="mt-0.5 text-xs font-medium" :class="goalsPercent === 100 ? 'text-emerald-200' : 'text-white/80'">{{ goalsLeftText }}</div>
          </div>
        </div>

        <!-- No goals yet: today's date -->
        <div
          v-else-if="today"
          class="hidden sm:flex items-center gap-4 p-4 pr-6 rounded-2xl bg-white/[0.12] border border-white/20 backdrop-blur-md shrink-0 self-start lg:self-auto"
        >
          <div class="w-14 h-14 rounded-xl bg-white text-[#5b2fe0] flex items-center justify-center text-2xl font-bold shadow-[0_10px_24px_-10px_rgba(20,0,80,0.7)] tabular-nums">
            {{ today.day }}
          </div>
          <div class="min-w-0">
            <div class="text-base font-bold leading-snug">{{ today.weekday }}</div>
            <div class="text-xs text-white/75">{{ today.monthYear }}</div>
          </div>
        </div>
      </div>

      <!-- Quick actions supplied by the page -->
      <div v-if="slots.actions" class="mt-5 sm:mt-6 pt-4 sm:pt-5 border-t border-white/15">
        <slot name="actions" />
      </div>
    </div>
  </section>
</template>

<style scoped>
.hero-light {
  background:
    radial-gradient(110% 130% at 100% 0%, #9b6bff 0%, rgba(155, 107, 255, 0) 55%),
    radial-gradient(80% 120% at 0% 100%, #4338ca 0%, rgba(67, 56, 202, 0) 60%),
    linear-gradient(135deg, #7045f5 0%, #6136ea 45%, #4c23cc 100%);
}
.hero-dark {
  background:
    radial-gradient(110% 130% at 100% 0%, rgba(124, 77, 255, 0.45) 0%, rgba(124, 77, 255, 0) 55%),
    radial-gradient(80% 120% at 0% 100%, rgba(67, 56, 202, 0.35) 0%, rgba(67, 56, 202, 0) 60%),
    linear-gradient(135deg, #2e1c78 0%, #241764 50%, #1a1349 100%);
}
.hero-dots {
  background-image: radial-gradient(rgba(255, 255, 255, 0.16) 1px, transparent 1.2px);
  background-size: 18px 18px;
  -webkit-mask-image: linear-gradient(to left, #000 0%, rgba(0, 0, 0, 0.5) 30%, transparent 62%);
  mask-image: linear-gradient(to left, #000 0%, rgba(0, 0, 0, 0.5) 30%, transparent 62%);
}
.hero-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  height: 1.75rem;
  padding: 0 0.75rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 500;
  color: #fff;
  background: rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(255, 255, 255, 0.18);
  -webkit-backdrop-filter: blur(6px);
  backdrop-filter: blur(6px);
  white-space: nowrap;
  max-width: 100%;
}
@media (prefers-reduced-motion: reduce) {
  .animate-ping {
    animation: none;
  }
}
</style>
