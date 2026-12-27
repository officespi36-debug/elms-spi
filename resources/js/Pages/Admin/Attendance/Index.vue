<script setup lang="ts">
import { computed, ref } from 'vue'
import { ArrowRight, ChevronRight } from 'lucide-vue-next'
import ReviewDialog from '@/Components/Attendance/ReviewDialog.vue'
import { correctionName, day, rate, statusColour, statusGlyph, statusName, STATUSES, t, titleOf, type Summary } from '@/Components/Attendance/attendance'
import type { ReviewRow } from '@/Components/Attendance/types'
import { formatMoment } from '@/composables/cambodiaTime'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { i18n } from '@/Services/i18n'

interface Course extends Summary { id: number; title: string; title_kh: string | null; teacher: string | null; classes: number; latest: string }
const props = defineProps<{ requests: ReviewRow[]; mayDecide: boolean; total: Summary; limit: number; courses: Course[]; unmarked: { id: number; title: string; title_kh: string | null; teacher: string | null; students: number }[]; low: { key: string; name: string; name_kh: string | null; code: string | null; course: string; course_kh: string | null; absent: number; rate: number }[] }>()

const waiting = computed(() => props.requests.filter(row => row.status === 'pending'))
const decided = computed(() => props.requests.filter(row => row.status !== 'pending'))
const tab = ref<'waiting' | 'decided'>('waiting')
const rows = computed(() => (tab.value === 'waiting' ? waiting.value : decided.value))
const openId = ref(0)
const opened = computed(() => props.requests.find(row => row.id === openId.value) ?? null)
const nameOf = (row: ReviewRow) => t(row.student_kh || row.student || '', row.student || '')
const when = (value: string | null) => (value ? formatMoment(value, i18n.locale.value === 'km') : '')
const isLow = (value: number | null) => value !== null && value < props.limit
</script>

<template>
  <AdminLayout plain :title="t('វត្តមាន', 'Attendance')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 space-y-5 pb-8 text-(color:--d-ink) notranslate" translate="no">
      <header class="flex items-center gap-4 pb-2">
        <img :src="'/images/glyphs/attendance.svg'" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" />
        <div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('វត្តមាន', 'Attendance') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ពិនិត្យសំណើកែ និងវត្តមានតាមវគ្គសិក្សា', 'Review corrections and attendance by course') }}</p></div>
      </header>

      <section class="panel p-3 sm:p-4" data-requests>
        <div class="flex flex-wrap items-center justify-between gap-3 px-3 py-1.5">
          <h2 class="flex items-center gap-2.5 text-lg font-medium leading-relaxed"><img :src="'/images/glyphs/correction.svg'" alt="" width="28" height="28" class="size-7" />{{ t('សំណើកែវត្តមាន', 'Correction requests') }}</h2>
          <div class="inline-flex rounded-xl border border-(--d-line-strong) p-1 text-sm" role="group" :aria-label="t('តម្រង', 'Filter')">
            <button v-for="item in (['waiting', 'decided'] as const)" :key="item" type="button" class="h-9 cursor-pointer rounded-lg px-3.5 transition-colors" :class="tab === item ? 'bg-(--d-ink) text-(color:--d-canvas)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" :aria-pressed="tab === item" :data-tab="item" @click="tab = item">{{ item === 'waiting' ? t('រង់ចាំ', 'Waiting') : t('បានសម្រេច', 'Decided') }} <span class="tabular-nums">{{ item === 'waiting' ? waiting.length : decided.length }}</span></button>
          </div>
        </div>
        <p v-if="!rows.length" class="px-3 py-8 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ tab === 'waiting' ? t('គ្មានសំណើរង់ចាំពិនិត្យទេ។', 'No request is waiting.') : t('មិនទាន់មានសំណើណាត្រូវបានសម្រេចទេ។', 'No request has been decided yet.') }}</p>
        <ul v-else class="mt-1 divide-y divide-(--d-line)">
          <li v-for="row in rows" :key="row.id">
            <button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-request="row.id" @click="openId = row.id">
              <span class="grid min-w-0 flex-1 gap-x-6 gap-y-1.5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1.5fr)_auto] lg:items-center">
                <span class="min-w-0"><span class="block truncate text-[15px] font-medium leading-relaxed">{{ nameOf(row) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.code, when(row.asked_at)].filter(Boolean).join(' · ') }}</span></span>
                <span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ row.reason }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ day(row.date) }} · {{ titleOf({ title: row.title ?? '', title_kh: row.title_kh }) }}</span></span>
                <span class="flex items-center gap-2 text-sm"><img :src="statusGlyph[row.from_status]" alt="" width="20" height="20" class="size-5" />{{ statusName(row.from_status) }}<ArrowRight class="size-4 text-(color:--d-muted)" aria-hidden="true" /><img :src="statusGlyph[row.result ?? row.wanted]" alt="" width="20" height="20" class="size-5" />{{ statusName(row.result ?? row.wanted) }}<span v-if="row.status !== 'pending'" class="ml-2 text-(color:--d-muted)" :class="row.status === 'approved' && 'text-(color:--d-done)!'">{{ correctionName(row.status) }}</span></span>
              </span>
              <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
            </button>
          </li>
        </ul>
      </section>

      <p v-if="!courses.length" class="panel px-6 py-12 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('មិនទាន់មានសាស្ត្រាចារ្យណាស្រង់វត្តមានទេ។', 'No teacher has taken attendance yet.') }}</p>
      <template v-else>
        <dl class="panel grid grid-cols-2 gap-x-4 gap-y-6 p-5 sm:grid-cols-5 sm:p-7" data-total>
          <div class="max-sm:col-span-2"><dt class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('អត្រាវត្តមាន', 'Attendance rate') }}</dt><dd class="text-[40px] font-light leading-tight tabular-nums">{{ rate(total.rate) }}</dd></div>
          <div v-for="status in STATUSES" :key="status" class="flex items-center gap-3.5"><img :src="statusGlyph[status]" alt="" width="36" height="36" class="size-9 shrink-0" /><div class="min-w-0"><dd class="text-2xl font-light leading-snug tabular-nums">{{ total[status] }}</dd><dt class="truncate text-sm leading-relaxed text-(color:--d-muted)">{{ statusName(status) }}</dt></div></div>
        </dl>
        <div class="grid items-start gap-5 xl:grid-cols-2">
          <section class="panel p-3 sm:p-4" data-courses>
            <h2 class="px-3 py-1.5 text-lg font-medium leading-relaxed">{{ t('តាមវគ្គសិក្សា', 'By course') }}</h2>
            <ul class="divide-y divide-(--d-line)"><li v-for="item in courses" :key="item.id" class="px-3 py-3.5">
              <p class="flex items-baseline justify-between gap-4"><span class="min-w-0 text-[15px] leading-relaxed line-clamp-2">{{ titleOf(item) }}</span><span class="shrink-0 text-lg tabular-nums" :class="isLow(item.rate) && 'text-[#c22744] dark:text-[#ff8b9c]'">{{ rate(item.rate) }}</span></p>
              <span class="mt-1.5 flex h-1.5 gap-0.5 overflow-hidden rounded-full" aria-hidden="true"><template v-for="s in STATUSES" :key="s"><span v-if="item[s]" class="min-w-1 rounded-full" :style="{ flexGrow: item[s], background: statusColour[s] }"></span></template></span>
              <p class="mt-1.5 text-[13px] leading-relaxed text-(color:--d-muted)">{{ [item.teacher, t(`${item.classes} ថ្នាក់`, `${item.classes} classes`), t(`អវត្តមាន ${item.absent}`, `${item.absent} absent`), t(`ចុងក្រោយ ${day(item.latest)}`, `latest ${day(item.latest)}`)].filter(Boolean).join(' · ') }}</p>
            </li></ul>
          </section>
          <section class="panel p-3 sm:p-4" data-low>
            <h2 class="px-3 py-1.5 text-lg font-medium leading-relaxed">{{ t(`និស្សិតក្រោម ${limit}%`, `Students below ${limit}%`) }} <span class="tabular-nums text-(color:--d-muted)">{{ low.length }}</span></h2>
            <p v-if="!low.length" class="px-3 pb-3 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('គ្មាននិស្សិតណាក្រោមកម្រិតនេះទេ។', 'No student is below this level.') }}</p>
            <ul v-else class="divide-y divide-(--d-line)"><li v-for="item in low" :key="item.key" class="flex items-center justify-between gap-4 px-3 py-3.5"><span class="min-w-0"><span class="block text-[15px] leading-relaxed">{{ t(item.name_kh || item.name, item.name) }} <span class="text-[13px] tabular-nums text-(color:--d-muted)">{{ item.code }}</span></span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(item.course_kh || item.course, item.course) }} · {{ t(`អវត្តមាន ${item.absent}`, `${item.absent} absent`) }}</span></span><span class="shrink-0 text-[#c22744] dark:text-[#ff8b9c] text-lg tabular-nums">{{ rate(item.rate) }}</span></li></ul>
          </section>
        </div>
      </template>
      <section v-if="unmarked.length" class="panel p-3 sm:p-4" data-unmarked>
        <h2 class="px-3 py-1.5 text-lg font-medium leading-relaxed">{{ t('វគ្គដែលមិនទាន់ស្រង់វត្តមាន', 'Courses without attendance') }} <span class="tabular-nums text-(color:--d-muted)">{{ unmarked.length }}</span></h2>
        <ul class="divide-y divide-(--d-line)"><li v-for="item in unmarked" :key="item.id" class="flex items-center gap-4 px-3 py-3.5"><img :src="'/images/glyphs/class.svg'" alt="" width="28" height="28" class="size-7 shrink-0" /><span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed">{{ titleOf(item) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ item.teacher || t('មិនទាន់មានសាស្ត្រាចារ្យ', 'No teacher yet') }}</span></span><span class="shrink-0 text-[13px] tabular-nums text-(color:--d-muted)">{{ t(`និស្សិត ${item.students} នាក់`, `${item.students} ${item.students === 1 ? 'student' : 'students'}`) }}</span></li></ul>
      </section>
      <ReviewDialog :row="opened" :may-decide="mayDecide" @close="openId = 0" />
    </div>
  </AdminLayout>
</template>

<style scoped>
.panel { min-width: 0; border: 1px solid var(--d-line); border-radius: 18px; background: var(--d-panel); }
</style>
