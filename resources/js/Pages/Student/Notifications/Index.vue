<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { CheckCheck, Search } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { i18n } from '@/Services/i18n'
import { useNotificationRead, type Readable } from '@/composables/useNotificationRead'
import NotificationList, { type NotificationItem } from '@/Components/Student/Topbar/NotificationList.vue'
import Announcements from './Announcements.vue'
import AiAlerts from './AiAlerts.vue'
import TeacherFeedback from './TeacherFeedback.vue'
import PaymentAlerts from './PaymentAlerts.vue'

type Row = Readable & Record<string, any>
type Tab = 'all' | 'study' | 'announcements' | 'ai-alerts' | 'feedback' | 'payments'

const props = withDefaults(defineProps<{
  activeTab?: string
  announcements?: Row[]
  notificationPrefs?: Record<string, boolean>
  aiAlerts?: Row[]
  feedbackItems?: Row[]
  paymentAlerts?: Row[]
}>(), { activeTab: 'all', announcements: () => [], aiAlerts: () => [], feedbackItems: () => [], paymentAlerts: () => [] })

const { isRead, setRead, markAll } = useNotificationRead()
const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)

// Everything the bell lists that has no section of its own below: tasks, quizzes, lessons, due dates.
const page = usePage<any>()
const studyItems = computed<Row[]>(() => {
  const listed = new Set([props.announcements, props.aiAlerts, props.feedbackItems, props.paymentAlerts].flat().map(row => row.notification_key))
  return ((page.props.student_notifications?.items ?? []) as NotificationItem[])
    .filter(item => item.key && !listed.has(item.key))
    .map(item => ({ ...item, notification_key: item.key as string, is_read: item.read }))
})
const studyShown = computed(() => visible(studyItems.value).map(row => ({ ...row, read: isRead(row) })) as unknown as NotificationItem[])
const openStudy = async (item: NotificationItem) => {
  await setRead(item as unknown as Row)
  if (item.link) router.visit(item.link)
}

const tabs = computed<Array<{ key: Tab; label: string; rows: Row[] }>>(() => {
  const kinds: Array<{ key: Tab; label: string; rows: Row[] }> = [
    { key: 'study', label: t('កិច្ចការ និងមេរៀន', 'Tasks and lessons'), rows: studyItems.value },
    { key: 'announcements', label: t('សេចក្ដីប្រកាស', 'Announcements'), rows: props.announcements },
    { key: 'ai-alerts', label: t('ការណែនាំ AI', 'AI alerts'), rows: props.aiAlerts },
    { key: 'feedback', label: t('មតិយោបល់ពីគ្រូ', 'Teacher feedback'), rows: props.feedbackItems },
    { key: 'payments', label: t('ការទូទាត់', 'Payments'), rows: props.paymentAlerts },
  ]
  return [{ key: 'all', label: t('ទាំងអស់', 'All'), rows: kinds.flatMap(kind => kind.rows) }, ...kinds]
})

const toTab = (value?: string): Tab => tabs.value.find(tab => tab.key === value)?.key ?? 'all'
const currentTab = ref<Tab>(toTab(props.activeTab))
watch(() => props.activeTab, value => { currentTab.value = toTab(value) })
const shows = (key: Tab) => currentTab.value === 'all' || currentTab.value === key

const search = ref('')
const unreadOnly = ref(false)
const SEARCHED = ['title_km', 'desc_km', 'desc_en', 'title', 'title_en', 'title_kh', 'body_en', 'body_kh', 'reason', 'feedback', 'question', 'lesson_title', 'lesson_title_kh', 'course_title', 'course_title_kh', 'course_name', 'teacher_name', 'teacher_name_kh', 'formatted_amount', 'aba_transaction_id']
const visible = (rows: Row[]) => {
  const words = search.value.trim().toLowerCase()
  return rows.filter(row => (!unreadOnly.value || !isRead(row))
    && (!words || SEARCHED.some(field => String(row[field] ?? '').toLowerCase().includes(words))))
}

const unread = computed(() => tabs.value[0].rows.filter(row => !isRead(row)).length)
const saving = ref(false)
const markAllRead = async () => {
  saving.value = true
  await markAll(tabs.value[0].rows, true)
  saving.value = false
}
</script>

<template>
  <StudentLayout :title="t('ការជូនដំណឹង', 'Notifications')">
    <div class="space-y-8 pb-12">
      <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ t('ការជូនដំណឹង', 'Notifications') }}</h1>
            <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">
              {{ unread ? t(`មិនទាន់អាន ${unread}`, `${unread} unread`) : t('អ្នកបានអានទាំងអស់ហើយ', 'You have read everything') }}
            </p>
          </div>
          <button
            type="button"
            :disabled="saving"
            class="inline-flex items-center gap-2 h-10 px-4 rounded-full border border-slate-300 dark:border-student-line bg-white dark:bg-student-panel text-sm font-semibold text-slate-800 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-student-raised disabled:opacity-50 transition-colors cursor-pointer"
            @click="markAllRead"
          >
            <CheckCheck class="w-4 h-4" aria-hidden="true" />
            {{ t('សម្គាល់ថាបានអានទាំងអស់', 'Mark all as read') }}
          </button>
        </div>

        <div class="flex flex-wrap gap-2" role="group" :aria-label="t('ប្រភេទការជូនដំណឹង', 'Notification type')">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            :data-tab="tab.key"
            :aria-pressed="currentTab === tab.key"
            :class="['inline-flex items-center gap-2 h-10 px-4 rounded-full border text-sm font-medium transition-colors cursor-pointer', currentTab === tab.key
              ? 'border-[#7045F5] bg-[#7045F5] text-white'
              : 'border-slate-300 dark:border-student-line bg-white dark:bg-student-panel text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-student-raised']"
            @click="currentTab = tab.key"
          >
            {{ tab.label }} <span class="tabular-nums">{{ tab.rows.length }}</span>
          </button>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <label class="relative flex-1 min-w-[220px]">
            <span class="sr-only">{{ t('ស្វែងរកការជូនដំណឹង', 'Search notifications') }}</span>
            <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500 dark:text-slate-400" aria-hidden="true" />
            <input
              v-model="search"
              type="search"
              :placeholder="t('ស្វែងរកការជូនដំណឹង', 'Search notifications')"
              class="w-full h-10 pl-10 pr-4 rounded-full border border-slate-300 dark:border-student-line bg-white dark:bg-student-panel text-sm text-slate-900 dark:text-white placeholder-slate-500 dark:placeholder-slate-400"
            />
          </label>
          <label class="inline-flex items-center gap-2 h-10 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
            <input v-model="unreadOnly" type="checkbox" class="w-4 h-4 accent-[#7045F5]" />
            {{ t('មិនទាន់អានប៉ុណ្ណោះ', 'Unread only') }}
          </label>
        </div>
      </div>

      <section v-if="shows('study') && (studyShown.length || currentTab === 'study')">
        <h2 class="mb-3 text-lg font-bold text-slate-900 dark:text-white">{{ t('កិច្ចការ និងមេរៀន', 'Tasks and lessons') }}</h2>
        <div class="rounded-2xl border border-slate-200 bg-white p-2 dark:border-student-line dark:bg-student-panel">
          <NotificationList v-if="studyShown.length" :items="studyShown" :lang="km ? 'km' : 'en'" @open="openStudy" />
          <p v-else class="px-4 py-10 text-center text-[15px] text-slate-600 dark:text-slate-300">{{ t('មិនមានកិច្ចការ ឬមេរៀនថ្មី', 'No new tasks or lessons') }}</p>
        </div>
      </section>
      <Announcements v-if="shows('announcements')" embedded :db-announcements="visible(announcements)" :notification-prefs="notificationPrefs" />
      <AiAlerts v-if="shows('ai-alerts')" embedded :ai-alerts="(visible(aiAlerts) as any)" />
      <TeacherFeedback v-if="shows('feedback')" embedded :feedback-items="(visible(feedbackItems) as any)" />
      <PaymentAlerts v-if="shows('payments')" embedded :payment-alerts="(visible(paymentAlerts) as any)" />
    </div>
  </StudentLayout>
</template>
