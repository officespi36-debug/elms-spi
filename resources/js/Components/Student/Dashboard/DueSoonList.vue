<script setup lang="ts">
// Upcoming quizzes and assignments, nearest deadline first. Urgency is said in words and with
// an icon as well as colour. The server marks <= 24 h "urgent" and <= 72 h "due_soon".
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { AlertTriangle, CalendarCheck, CalendarDays, Clock, ClipboardList, FileText, Radio } from 'lucide-vue-next'
import UiCard from '@/Components/UI/UiCard.vue'
import UiBadge from '@/Components/UI/UiBadge.vue'
import UiSkeleton from '@/Components/UI/UiSkeleton.vue'
import UiEmptyState from '@/Components/UI/UiEmptyState.vue'
import { latinDigits } from '@/utils/format'
import { tr } from '@/utils/tr'

type Event = {
  id: string | number
  type: string
  title: string
  title_km?: string
  course: string
  course_km?: string
  date: string
  time: string
  status?: string
  href: string
}

const props = withDefaults(defineProps<{
  events?: Event[]
  lang: string
  loading?: boolean
  max?: number
}>(), { events: () => [], max: 4 })

const km = computed(() => props.lang === 'km')
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']

// "Dec 23, 2026" + "02:30 PM" (Cambodia time, from the server) -> parts. Parsed by hand: Safari
// does not read that format with new Date().
const parse = (date?: string, time?: string) => {
  const d = (date || '').match(/^([A-Za-z]{3})\s+(\d{1,2}),\s*(\d{4})$/)
  if (!d) return null
  const month = MONTHS.indexOf(d[1])
  if (month < 0) return null
  const t = (time || '').match(/^(\d{1,2}):(\d{2})\s*([AP])M$/i)
  const hour = t ? (Number(t[1]) % 12) + (t[3].toUpperCase() === 'P' ? 12 : 0) : 23
  const minute = t ? Number(t[2]) : 59
  return { y: Number(d[3]), m: month, d: Number(d[2]), hour, minute, hasTime: !!t, key: Date.UTC(Number(d[3]), month, Number(d[2]), hour, minute) }
}

// Today's date in Cambodia, whatever the device's time zone.
const todayKey = (() => {
  const [y, m, d] = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Phnom_Penh' }).format(new Date()).split('-').map(Number)
  return Date.UTC(y, m - 1, d)
})()

const rows = computed(() =>
  props.events
    .map((e) => ({ e, p: parse(e.date, e.time) }))
    .sort((a, b) => (a.p?.key ?? Number.MAX_SAFE_INTEGER) - (b.p?.key ?? Number.MAX_SAFE_INTEGER))
    .slice(0, props.max)
    .map(({ e, p }) => {
      const days = p ? Math.round((Date.UTC(p.y, p.m, p.d) - todayKey) / 86400000) : null
      const time = p?.hasTime ? `${String(p.hour).padStart(2, '0')}:${String(p.minute).padStart(2, '0')}` : ''
      const overdue = days !== null && days < 0
      // Past dates are named by date ("was due 15 Dec"), future ones by distance ("in 3 days").
      const day = !p
        ? ''
        : overdue
          ? (km.value ? `${p.d} ${KM_MONTHS[p.m]}` : `${MONTHS[p.m]} ${p.d}`)
          : days === 0 ? tr('dash.due.today') : days === 1 ? tr('dash.due.tomorrow') : tr('dash.due.inDays', { n: days })
      const at = time ? `${day}, ${time}` : day
      const when = !p
        ? tr('dash.due.openNow')
        : overdue
          ? tr('dash.due.wasDue', { when: at })
          : e.type === 'live' ? tr('dash.due.starts', { when: at }) : tr('dash.due.due', { when: at })
      // No deadline (a quiz open any time): no urgency badge, the row just says "Open now".
      const urgency = !p ? null : overdue ? 'overdue' : e.status === 'urgent' ? 'urgent' : e.status === 'due_soon' ? 'due_soon' : 'upcoming'
      return {
        id: e.id,
        href: e.href,
        title: latinDigits(km.value ? e.title_km || e.title : e.title),
        course: latinDigits(km.value ? e.course_km || e.course : e.course),
        type: e.type === 'quiz' ? tr('dash.due.quiz') : e.type === 'live' ? tr('dash.due.live') : tr('dash.due.assignment'),
        icon: e.type === 'quiz' ? ClipboardList : e.type === 'live' ? Radio : FileText,
        leaf: p ? { day: p.d, month: km.value ? KM_MONTHS[p.m] : MONTHS[p.m] } : null,
        when,
        urgency,
      }
    }),
)

const badge = {
  overdue: { tone: 'danger' as const, icon: AlertTriangle, key: 'dash.due.overdue' },
  urgent: { tone: 'danger' as const, icon: AlertTriangle, key: 'dash.due.urgent' },
  due_soon: { tone: 'warning' as const, icon: Clock, key: 'dash.due.soon' },
  upcoming: { tone: 'neutral' as const, icon: CalendarDays, key: 'dash.due.upcoming' },
}
</script>

<template>
  <UiCard
    :title="tr('dash.due.title')"
    :action-label="tr('dash.due.calendar')"
    action-href="/student/calendar"
    :aria-busy="loading || undefined"
    data-dash="due"
  >
    <div v-if="loading" class="space-y-3">
      <div v-for="n in 3" :key="n" class="flex gap-3">
        <UiSkeleton class="w-14 h-12 rounded-control shrink-0" />
        <div class="flex-1"><UiSkeleton :lines="2" /></div>
      </div>
    </div>

    <UiEmptyState
      v-else-if="rows.length === 0"
      compact
      :icon="CalendarCheck"
      :title="tr('dash.due.emptyTitle')"
      :description="tr('dash.due.emptyText')"
      :action-label="tr('dash.due.openCalendar')"
      action-href="/student/calendar"
    />

    <ul v-else class="-mx-2 divide-y divide-border" role="list">
      <li v-for="row in rows" :key="row.id">
        <Link
          :href="row.href"
          class="flex items-start gap-3 px-2 py-2.5 rounded-control hover:bg-hover focus-visible:outline-2 focus-visible:outline-primary focus-visible:-outline-offset-2"
        >
          <span
            v-if="row.leaf"
            class="flex flex-col items-center justify-center w-14 h-12 shrink-0 rounded-control border border-border bg-surface leading-none"
          >
            <span class="text-label font-semibold text-fg tabular-nums leading-[1.3]">{{ row.leaf.day }}</span>
            <span class="max-w-full px-0.5 text-caption text-fg-muted leading-[1.5] truncate">{{ row.leaf.month }}</span>
          </span>
          <span v-else class="flex items-center justify-center w-14 h-12 shrink-0 rounded-control bg-surface-2 text-fg-secondary" aria-hidden="true">
            <component :is="row.icon" class="w-5 h-5" />
          </span>
          <span class="flex-1 min-w-0">
            <span class="block text-label font-semibold text-fg line-clamp-2">{{ row.title }}</span>
            <span class="block text-caption text-fg-muted truncate">{{ row.type }} · {{ row.course }}</span>
            <span class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1">
              <UiBadge v-if="row.urgency" :tone="badge[row.urgency as keyof typeof badge].tone" :icon="badge[row.urgency as keyof typeof badge].icon">
                {{ tr(badge[row.urgency as keyof typeof badge].key) }}
              </UiBadge>
              <span class="text-caption text-fg-secondary tabular-nums">{{ row.when }}</span>
            </span>
          </span>
        </Link>
      </li>
    </ul>
  </UiCard>
</template>
