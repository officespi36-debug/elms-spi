<script lang="ts">
export interface NotificationItem {
  id: number
  key?: string
  label_km?: string
  label_en?: string
  title_km: string
  title_en: string
  desc_km: string
  desc_en: string
  time_km: string
  time_en: string
  type: 'quiz' | 'assignment' | 'lesson' | 'ai' | 'announcement' | 'discussion' | 'feedback' | 'payment' | 'calendar' | 'attendance' | 'message' | 'certificate' | 'badge' | 'info'
  read: boolean
  link: string
  created_at?: string
  // Only on the Notifications page, for rows that are read there.
  body_km?: string
  body_en?: string
  from?: string | null
  files?: Array<string | { name?: string; file_name?: string; size?: string; type?: string; url?: string }>
}
</script>

<script setup lang="ts">
import { computed } from 'vue'
import { Bell } from 'lucide-vue-next'
import { toInputParts } from '@/composables/cambodiaTime'

// Notification rows grouped by day; under the bell and on the Notifications page.
const props = defineProps<{ items: NotificationItem[]; lang: string }>()
const emit = defineEmits<{ open: [item: NotificationItem] }>()

const km = computed(() => props.lang === 'km')
const groups = computed(() => {
  const today = toInputParts(Date.now()).date
  const yesterday = toInputParts(Date.now() - 86_400_000).date
  const list = [
    { name: km.value ? 'ថ្ងៃនេះ' : 'Today', items: [] as NotificationItem[] },
    { name: km.value ? 'ម្សិលមិញ' : 'Yesterday', items: [] as NotificationItem[] },
    { name: km.value ? 'មុននេះ' : 'Earlier', items: [] as NotificationItem[] },
  ]
  for (const n of props.items) {
    const date = n.created_at ? toInputParts(n.created_at).date : ''
    // Work that is due soon matters today, whenever the reminder began.
    list[date === today || n.key?.startsWith('deadline:') ? 0 : date === yesterday ? 1 : 2].items.push(n)
  }
  return list.filter(g => g.items.length)
})

const IMAGES: Record<NotificationItem['type'], string> = {
  quiz: '/images/glyphs/quiz.svg', assignment: '/images/glyphs/assignment.svg', lesson: '/images/glyphs/lesson.svg', feedback: '/images/glyphs/score.svg', ai: '/images/ai-robot-avatar.png',
  announcement: '/images/glyphs/announcement.svg', discussion: '/images/glyphs/discussion.svg', payment: '/images/glyphs/payment.svg', calendar: '/images/glyphs/calendar.svg', attendance: '/images/glyphs/attendance.svg',
  message: '/images/glyphs/message.svg', certificate: '/images/glyphs/certificate.svg', badge: '/images/glyphs/badge.svg', info: '/images/glyphs/bell.svg',
}
const isUrgent = (n: NotificationItem) => !!n.key?.startsWith('deadline:')
</script>

<template>
  <div>
    <div v-for="group in groups" :key="group.name">
      <h4 class="px-3 pb-1 pt-4 text-[13px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">{{ group.name }}</h4>
      <ul>
        <li v-for="n in group.items" :key="n.key || n.id">
          <button type="button" class="flex w-full cursor-pointer items-start gap-3.5 rounded-xl px-3 py-3 text-left transition-colors hover:bg-slate-100 dark:hover:bg-white/[0.06]" @click="emit('open', n)">
            <span class="grid size-9 shrink-0 place-items-center text-slate-700 dark:text-slate-200">
              <img v-if="IMAGES[n.type]" :src="IMAGES[n.type]" alt="" class="size-7 object-contain" :class="{ 'rounded-full': n.type === 'ai' }" />
              <Bell v-else class="size-5" :stroke-width="1.8" aria-hidden="true" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="flex items-baseline justify-between gap-3 text-[13px] leading-relaxed">
                <span class="truncate" :class="isUrgent(n) ? 'font-medium text-violet-600 dark:text-violet-300' : 'text-slate-600 dark:text-slate-300'">{{ km ? n.label_km : n.label_en }}</span>
                <span class="shrink-0" :class="isUrgent(n) ? 'text-violet-600 dark:text-violet-300' : 'text-slate-500 dark:text-slate-400'">{{ km ? n.time_km : n.time_en }}</span>
              </span>
              <span class="mt-0.5 block text-[15px] leading-relaxed line-clamp-2" :class="n.read ? 'text-slate-600 dark:text-slate-300' : 'font-medium text-slate-900 dark:text-white'">{{ km ? n.title_km : n.title_en }}</span>
              <span class="mt-0.5 block text-[13px] leading-relaxed text-slate-500 line-clamp-2 dark:text-slate-400">{{ km ? n.desc_km : n.desc_en }}</span>
            </span>
            <span class="mt-2 size-2 shrink-0 rounded-full" :class="n.read ? '' : 'bg-violet-600 dark:bg-violet-400'"><span v-if="!n.read" class="sr-only">{{ km ? 'មិនទាន់អាន' : 'Unread' }}</span></span>
          </button>
        </li>
      </ul>
    </div>
  </div>
</template>
