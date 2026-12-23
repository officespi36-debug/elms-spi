<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Sparkles } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { useAppToast } from '@/composables/useAppToast'
import { useNotificationRead } from '@/composables/useNotificationRead'
import NotificationSection from '@/Components/Student/Notifications/NotificationSection.vue'
import NotificationCard from '@/Components/Student/Notifications/NotificationCard.vue'

interface AiAlert {
  id: number
  notification_key: string
  is_read: boolean
  type: string
  reason: string
  lesson_title?: string | null
  lesson_title_kh?: string | null
  course_title?: string | null
  course_title_kh?: string | null
  action_href: string
  time_en: string
  time_km: string
}

withDefaults(defineProps<{ aiAlerts?: AiAlert[]; embedded?: boolean }>(), { aiAlerts: () => [] })

const toast = useAppToast()
const { isRead, setRead } = useNotificationRead()
const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)

const titleOf = (alert: AiAlert) => {
  const lesson = km.value ? alert.lesson_title_kh : alert.lesson_title
  if (alert.type === 're_engage') return t('ត្រឡប់មករៀនបន្ត', 'Come back to your lessons')
  if (alert.type === 'weak_topic') return lesson ? t(`រំលឹកមេរៀន៖ ${lesson}`, `Review: ${lesson}`) : t('ប្រធានបទដែលត្រូវរំលឹក', 'A topic to review')
  if (alert.type === 'next_module') return t('ត្រៀមរួចសម្រាប់មេរៀនបន្ទាប់', 'Ready for the next module')
  if (alert.type === 'review') return t('រំលឹកម៉ូឌុលបច្ចុប្បន្ន', 'Review the current module')
  if (alert.type === 'remedial') return t('មេរៀនជំនួយបន្ថែម', 'Extra help suggested')
  return lesson || t('ការណែនាំសិក្សា', 'Study recommendation')
}

const dismissing = ref<number | null>(null)
const dismiss = (alert: AiAlert) => {
  dismissing.value = alert.id
  router.post(`/student/api/notifications/ai-alerts/${alert.id}/dismiss`, {}, {
    preserveScroll: true,
    preserveState: true,
    onError: () => { toast.error(t('មិនអាចលុបបានទេ សូមព្យាយាមម្ដងទៀត។', 'Could not dismiss. Please try again.'), t('ការជូនដំណឹង', 'Notifications')) },
    onFinish: () => { dismissing.value = null },
  })
}
</script>

<template>
  <NotificationSection
    :embedded="embedded"
    :icon="Sparkles"
    :title="t('ការណែនាំសិក្សា AI', 'AI study alerts')"
    :subtitle="t('ការណែនាំផ្អែកលើការសិក្សា និងលទ្ធផលរបស់អ្នក', 'Suggestions based on your study and results')"
    :count="aiAlerts.length"
    :empty-text="t('មិនមានការណែនាំថ្មីទេ។', 'No AI study alerts.')"
  >
    <NotificationCard
      v-for="alert in aiAlerts"
      :key="alert.id"
      :title="titleOf(alert)"
      :time="km ? alert.time_km : alert.time_en"
      :read="isRead(alert)"
      :action-label="t('បើកមើល', 'Open')"
      :action-href="alert.action_href"
      @toggle-read="setRead(alert, !isRead(alert))"
      @open="setRead(alert)"
    >
      <p v-if="alert.reason">{{ alert.reason }}</p>
      <p v-if="alert.course_title" class="text-slate-600 dark:text-slate-300">{{ km ? alert.course_title_kh : alert.course_title }}</p>
      <template #actions>
        <button
          type="button"
          :disabled="dismissing === alert.id"
          class="h-9 px-3.5 rounded-full border border-slate-300 dark:border-student-line text-[13px] font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/5 disabled:opacity-50 transition-colors cursor-pointer"
          @click="dismiss(alert)"
        >{{ t('លុបចេញ', 'Dismiss') }}</button>
      </template>
    </NotificationCard>
  </NotificationSection>
</template>
