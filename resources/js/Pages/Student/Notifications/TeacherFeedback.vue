<script setup lang="ts">
import { computed } from 'vue'
import { MessageSquareText } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { formatDate, formatTime } from '@/composables/cambodiaTime'
import { useNotificationRead } from '@/composables/useNotificationRead'
import NotificationSection from '@/Components/Student/Notifications/NotificationSection.vue'
import NotificationCard from '@/Components/Student/Notifications/NotificationCard.vue'

interface FeedbackItem {
  id: string
  notification_key: string
  is_read: boolean
  kind: 'assignment' | 'quiz' | 'discussion' | 'question' | 'notification'
  title: string
  course_title?: string | null
  course_title_kh?: string | null
  teacher_name?: string | null
  teacher_name_kh?: string | null
  score?: number | null
  feedback?: string | null
  question?: string | null
  action_href: string
  created_at: string
}

withDefaults(defineProps<{ feedbackItems?: FeedbackItem[]; embedded?: boolean }>(), { feedbackItems: () => [] })

const { isRead, setRead } = useNotificationRead()
const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)

const statusOf = (item: FeedbackItem) => {
  if (item.kind === 'quiz') return t(`ពិន្ទុ ${Math.round(item.score ?? 0)}%`, `Score ${Math.round(item.score ?? 0)}%`)
  if (item.kind === 'assignment') return item.score != null ? t(`ពិន្ទុ ${item.score}`, `Score ${item.score}`) : t('បានវាយតម្លៃ', 'Reviewed')
  if (item.kind === 'notification') return t('មតិយោបល់', 'Feedback')
  return t('បានឆ្លើយ', 'Answered')
}
const byline = (item: FeedbackItem) => [
  km.value ? item.course_title_kh : item.course_title,
  km.value ? item.teacher_name_kh : item.teacher_name,
].filter(Boolean).join(' · ')
</script>

<template>
  <NotificationSection
    :embedded="embedded"
    :icon="MessageSquareText"
    :title="t('មតិយោបល់ពីគ្រូ', 'Teacher feedback')"
    :subtitle="t('ពិន្ទុ មតិយោបល់ និងចម្លើយពីគ្រូរបស់អ្នក', 'Scores, comments and answers from your teachers')"
    :count="feedbackItems.length"
    :empty-text="t('មិនមានមតិយោបល់ពីគ្រូទេ។', 'No teacher feedback.')"
  >
    <NotificationCard
      v-for="item in feedbackItems"
      :key="item.id"
      :title="item.title"
      :time="item.created_at ? `${formatDate(item.created_at)} · ${formatTime(item.created_at)}` : ''"
      :read="isRead(item)"
      :status="statusOf(item)"
      :tone="item.kind === 'assignment' || item.kind === 'quiz' ? 'good' : 'plain'"
      :action-label="item.kind === 'assignment' ? t('មើលកិច្ចការ', 'View assignment') : item.kind === 'quiz' ? t('មើលលទ្ធផល', 'View result') : t('មើលលម្អិត', 'View details')"
      :action-href="item.action_href"
      @toggle-read="setRead(item, !isRead(item))"
      @open="setRead(item)"
    >
      <p v-if="byline(item)" class="text-slate-600 dark:text-slate-300">{{ byline(item) }}</p>
      <p v-if="item.question && (item.kind === 'discussion' || item.kind === 'question')">
        <span class="font-semibold">{{ t('សំណួររបស់អ្នក៖', 'Your question:') }}</span> {{ item.question }}
      </p>
      <p v-if="item.feedback" class="whitespace-pre-line rounded-xl bg-slate-50 dark:bg-student-canvas/50 p-3">{{ item.feedback }}</p>
    </NotificationCard>
  </NotificationSection>
</template>
