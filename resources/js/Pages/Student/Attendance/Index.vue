<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { CalendarDays, ChevronRight, X } from 'lucide-vue-next'
import RecordDetail from '@/Components/Attendance/RecordDetail.vue'
import { correctionName, field, rate, statusColour, statusGlyph, statusName, STATUSES, t, titleOf, type Status, type Summary } from '@/Components/Attendance/attendance'
import type { AttendanceEntry } from '@/Components/Attendance/types'
import { dayName, dayOf, monthTitle, shortDate, weekday } from '@/Components/Calendar/dates'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface Course extends Summary { id: number; title: string; title_kh: string | null; classes: number }
const props = defineProps<{ courses: Course[]; total: Summary; records: AttendanceEntry[]; maxRequests: number }>()

const STEP = 30
const course = ref(0)
const status = ref<Status | ''>('')
const limit = ref(STEP)
watch([course, status], () => { limit.value = STEP })

const numbers = computed<Summary>(() => props.courses.find(item => item.id === course.value) ?? props.total)
const classes = computed(() => STATUSES.reduce((sum, item) => sum + numbers.value[item], 0))
const shown = computed(() => props.records.filter(item => (!course.value || item.course_id === course.value) && (!status.value || item.status === status.value)))
const months = computed(() => {
  const list: { name: string; items: AttendanceEntry[] }[] = []
  for (const item of shown.value.slice(0, limit.value)) {
    const name = monthTitle(item.date)
    if (list.at(-1)?.name !== name) list.push({ name, items: [] })
    list.at(-1)!.items.push(item)
  }
  return list
})
const asked = computed(() => props.records.flatMap(item => item.requests.slice(0, 1).map(request => ({ item, request }))).sort((a, b) => b.request.id - a.request.id))

// Kept by its number, so the dialog shows the new state after a request was sent.
const openId = ref(0)
const opened = computed(() => props.records.find(item => item.id === openId.value) ?? null)
const page = usePage()
watch(() => page.url, url => { const id = Number(new URLSearchParams(url.split('?')[1]).get('open')); if (id) openId.value = id }, { immediate: true })
</script>

<template>
  <StudentLayout :title="t('វត្តមានសិក្សា', 'Attendance')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-8 notranslate" translate="no">
      <header class="flex flex-wrap items-end justify-between gap-5 pb-7 pt-2">
        <div class="flex min-w-0 items-center gap-4">
          <img :src="'/images/glyphs/attendance.svg'" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
          <div class="min-w-0">
            <h1 class="text-[30px] font-light leading-[1.5] text-(color:--d-ink) sm:text-[42px] sm:leading-[1.45]">{{ t('វត្តមានសិក្សា', 'Attendance') }}</h1>
            <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('វត្តមានដែលសាស្ត្រាចារ្យបានស្រង់ក្នុងថ្នាក់របស់អ្នក', 'What your teachers recorded in your classes') }}</p>
          </div>
        </div>
        <div v-if="courses.length > 1" class="w-full sm:w-80"><label for="att-course" class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</label><select id="att-course" v-model="course" :class="[field, 'h-11!']"><option :value="0">{{ t('គ្រប់វគ្គសិក្សា', 'All courses') }}</option><option v-for="item in courses" :key="item.id" :value="item.id">{{ titleOf(item) }}</option></select></div>
      </header>

      <section v-if="!records.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) px-6 py-14 text-center sm:py-20" data-empty>
        <ul class="flex justify-center gap-5" aria-hidden="true"><li v-for="item in STATUSES" :key="item"><img :src="statusGlyph[item]" alt="" width="48" height="48" class="size-10 sm:size-12" /></li></ul>
        <h2 class="mt-7 text-[22px] font-normal leading-relaxed text-(color:--d-ink)">{{ t('មិនទាន់មានកំណត់ត្រាវត្តមាន', 'No attendance records yet') }}</h2>
        <p class="mx-auto mt-1.5 max-w-md text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ពេលសាស្ត្រាចារ្យស្រង់វត្តមាន អ្នកនឹងឃើញវានៅទីនេះ ហើយអាចស្នើកែបើវាមិនត្រឹមត្រូវ។', 'Once a teacher takes attendance you see it here, and can ask for a correction if it is not right.') }}</p>
        <Link href="/student/calendar?show=class" class="dash-solid mt-7 h-11 px-5 text-sm"><CalendarDays class="size-4" aria-hidden="true" />{{ t('មើលកាលវិភាគថ្នាក់', 'View class schedule') }}</Link>
      </section>

      <template v-else>
        <div class="grid gap-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,8fr)] sm:gap-5">
          <section class="flex min-w-0 flex-col justify-center rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7" data-rate>
            <h2 class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('អត្រាវត្តមាន', 'Attendance rate') }}</h2>
            <p class="mt-1 text-[52px] font-light leading-[1.2] tabular-nums text-(color:--d-ink) sm:text-[64px]">{{ rate(numbers.rate) }}</p>
            <span class="mt-4 flex h-2.5 gap-1 overflow-hidden rounded-full" aria-hidden="true"><template v-for="item in STATUSES" :key="item"><span v-if="numbers[item]" class="min-w-1.5 rounded-full" :style="{ flexGrow: numbers[item], background: statusColour[item] }"></span></template></span>
            <p class="mt-4 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`ស្រង់វត្តមាន ${classes} លើក។ មកយឺតរាប់ជាបានមក។ មានច្បាប់មិនរាប់ក្នុងអត្រាទេ។`, `${classes} ${classes === 1 ? 'class' : 'classes'} recorded. Late counts as attended. Excused classes are left out of the rate.`) }}</p>
          </section>
          <div class="grid min-w-0 grid-cols-2 gap-3 sm:gap-5">
            <button v-for="item in STATUSES" :key="item" type="button" class="edge-light nav-motion relative flex min-w-0 cursor-pointer items-center gap-3.5 rounded-[18px] border bg-(--d-panel) p-4 text-left sm:gap-5 sm:p-6" :class="status === item ? 'is-on' : 'border-(--d-line)'" :style="{ '--edge': statusColour[item] }" :aria-pressed="status === item" :data-filter="item" @click="status = status === item ? '' : item">
              <img :src="statusGlyph[item]" alt="" width="48" height="48" class="size-9 shrink-0 sm:size-12" />
              <span class="min-w-0"><span class="block text-[28px] font-light leading-[1.25] tabular-nums text-(color:--d-ink) sm:text-[36px]">{{ numbers[item] }}</span><span class="edge-title block truncate text-[15px] leading-relaxed text-(color:--d-muted)">{{ statusName(item) }}</span></span>
            </button>
          </div>
        </div>

        <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
          <section class="min-w-0 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4" data-history>
            <div class="flex min-h-12 flex-wrap items-center justify-between gap-2 px-3">
              <h2 class="text-xl font-normal leading-relaxed text-(color:--d-ink)">{{ t('ប្រវត្តិវត្តមាន', 'Attendance history') }}</h2>
              <button v-if="status" type="button" class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-full bg-(--d-raised) pl-3.5 pr-3 text-sm text-(color:--d-ink)" @click="status = ''">{{ statusName(status) }}<X class="size-4" :aria-label="t('ដកតម្រង', 'Clear the filter')" /></button>
            </div>
            <p v-if="!shown.length" class="px-3 py-10 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('គ្មានថ្នាក់ណាត្រូវនឹងតម្រងនេះទេ។', 'No class fits this filter.') }}</p>
            <div v-for="month in months" :key="month.name">
              <h3 class="px-3 pb-1 pt-5 text-[13px] leading-relaxed text-(color:--d-muted)">{{ month.name }}</h3>
              <ul>
                <li v-for="item in month.items" :key="item.id">
                  <button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-3.5 rounded-xl px-3 py-3 text-left transition-colors hover:bg-(--d-raised)/60 sm:gap-5" :data-record="item.id" @click="openId = item.id">
                    <span class="w-14 shrink-0 text-center"><span class="block text-2xl font-light leading-tight tabular-nums text-(color:--d-ink)">{{ dayOf(item.date) }}</span><span class="block truncate text-[12px] leading-relaxed text-(color:--d-muted)">{{ dayName(weekday(item.date), true) }}</span></span>
                    <span class="min-w-0 flex-1">
                      <span class="block text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2">{{ titleOf(item) }}</span>
                      <span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [t(`វេនទី ${item.period}`, `Period ${item.period}`), item.topic, item.note].filter(Boolean).join(' · ') }}</span>
                      <span v-if="item.requests.length" class="mt-0.5 flex items-center gap-1.5 text-[13px] leading-relaxed text-(color:--d-ink)"><img :src="'/images/glyphs/correction.svg'" alt="" width="16" height="16" class="size-4" />{{ t('សំណើកែ៖', 'Correction:') }} {{ correctionName(item.requests[0].status) }}</span>
                    </span>
                    <span class="flex shrink-0 items-center gap-2.5 text-[15px] text-(color:--d-ink)"><span class="max-sm:sr-only">{{ statusName(item.status) }}</span><img :src="statusGlyph[item.status]" alt="" width="28" height="28" class="size-7" /></span>
                    <ChevronRight class="size-4 shrink-0 text-(color:--d-muted) max-sm:hidden" aria-hidden="true" />
                  </button>
                </li>
              </ul>
            </div>
            <button v-if="shown.length > limit" type="button" class="dash-outline mx-3 mb-2 mt-4 h-11 cursor-pointer px-5 text-sm" @click="limit += STEP">{{ t(`បង្ហាញបន្ថែម (នៅសល់ ${shown.length - limit})`, `Show more (${shown.length - limit} left)`) }}</button>
          </section>

          <aside class="grid min-w-0 gap-5 md:grid-cols-2 xl:grid-cols-1">
            <section class="min-w-0 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4" data-courses>
              <h2 class="px-3 py-2 text-base font-medium leading-relaxed text-(color:--d-ink)">{{ t('តាមវគ្គសិក្សា', 'By course') }}</h2>
              <button v-for="item in courses" :key="item.id" type="button" class="nav-motion block w-full cursor-pointer rounded-xl px-3 py-3 text-left transition-colors hover:bg-(--d-raised)/60" :class="course === item.id && 'bg-(--d-raised)'" :aria-pressed="course === item.id" @click="course = course === item.id ? 0 : item.id">
                <span class="flex items-baseline justify-between gap-3"><span class="min-w-0 text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2">{{ titleOf(item) }}</span><span class="shrink-0 text-lg tabular-nums text-(color:--d-ink)">{{ rate(item.rate) }}</span></span>
                <span class="mt-2 flex h-1.5 gap-0.5 overflow-hidden rounded-full" aria-hidden="true"><template v-for="s in STATUSES" :key="s"><span v-if="item[s]" class="min-w-1 rounded-full" :style="{ flexGrow: item[s], background: statusColour[s] }"></span></template></span>
                <span class="mt-1.5 block text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`${item.classes} លើក · អវត្តមាន ${item.absent}`, `${item.classes} recorded · ${item.absent} absent`) }}</span>
              </button>
            </section>
            <section class="min-w-0 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4" data-asked>
              <h2 class="flex items-center gap-2.5 px-3 py-2 text-base font-medium leading-relaxed text-(color:--d-ink)"><img :src="'/images/glyphs/correction.svg'" alt="" width="24" height="24" class="size-6" />{{ t('សំណើកែវត្តមាន', 'Correction requests') }}</h2>
              <p v-if="!asked.length" class="px-3 pb-3 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('បើវត្តមានណាមួយមិនត្រឹមត្រូវ សូមចុចលើថ្នាក់នោះ ហើយស្នើកែ។ រដ្ឋបាលនឹងពិនិត្យ។', 'If a record is not right, open that class and ask for a correction. The office reviews it.') }}</p>
              <button v-for="{ item, request } in asked.slice(0, 5)" :key="request.id" type="button" class="nav-motion block w-full cursor-pointer rounded-xl px-3 py-3 text-left transition-colors hover:bg-(--d-raised)/60" @click="openId = item.id">
                <span class="flex items-center justify-between gap-3 text-[13px] leading-relaxed text-(color:--d-muted)"><span>{{ shortDate(item.date) }}</span><span :class="request.status === 'approved' && 'text-(color:--d-done)'">{{ correctionName(request.status) }}</span></span>
                <span class="block truncate text-[15px] leading-relaxed text-(color:--d-ink)">{{ titleOf(item) }}</span>
              </button>
            </section>
          </aside>
        </div>
      </template>
    </div>
    <RecordDetail :record="opened" :max-requests="maxRequests" @close="openId = 0" />
  </StudentLayout>
</template>

<style scoped>
.is-on { border-color: var(--edge); background: color-mix(in srgb, var(--edge) 10%, var(--d-panel)); }
</style>
