<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CreditCard } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { formatDate, formatTime } from '@/composables/cambodiaTime'
import { useNotificationRead } from '@/composables/useNotificationRead'
import NotificationSection from '@/Components/Student/Notifications/NotificationSection.vue'
import NotificationCard from '@/Components/Student/Notifications/NotificationCard.vue'

interface PaymentAlert {
  id: number
  notification_key: string
  is_read: boolean
  type: 'confirmed' | 'pending' | 'rejected'
  raw_status: string
  course_id?: number | null
  course_title: string
  course_title_kh: string
  formatted_amount: string
  aba_transaction_id?: string | null
  created_at: string
  learn_href: string
}

withDefaults(defineProps<{ paymentAlerts?: PaymentAlert[]; embedded?: boolean }>(), { paymentAlerts: () => [] })

const { isRead, setRead } = useNotificationRead()
const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)

// The exact status wins: the server counts refunded and expired payments as pending.
const statusOf = (p: PaymentAlert): { label: string; tone: 'good' | 'wait' | 'bad' | 'plain' } => {
  const raw = p.raw_status.toLowerCase()
  if (raw === 'refunded') return { label: t('បានសងប្រាក់វិញ', 'Refunded'), tone: 'plain' }
  if (raw === 'expired') return { label: t('ផុតកំណត់', 'Expired'), tone: 'bad' }
  if (raw === 'verifying') return { label: t('កំពុងផ្ទៀងផ្ទាត់', 'Being verified'), tone: 'wait' }
  if (p.type === 'confirmed') return { label: t('បានបង់', 'Paid'), tone: 'good' }
  if (p.type === 'rejected') return { label: t('បានបដិសេធ', 'Rejected'), tone: 'bad' }
  return { label: t('រង់ចាំការទូទាត់', 'Payment pending'), tone: 'wait' }
}
const actionOf = (p: PaymentAlert) => p.type === 'confirmed'
  ? { label: t('ចូលរៀន', 'Go to course'), href: p.learn_href }
  : { label: t('មើលការទូទាត់', 'View payment'), href: '/student/payments/my-payments' }
</script>

<template>
  <NotificationSection
    :embedded="embedded"
    :icon="CreditCard"
    :title="t('ការទូទាត់ប្រាក់', 'Payment alerts')"
    :subtitle="t('ស្ថានភាពនៃការបង់ប្រាក់សម្រាប់វគ្គសិក្សារបស់អ្នក', 'The status of your course payments')"
    :count="paymentAlerts.length"
    :empty-text="t('មិនមានការជូនដំណឹងអំពីការទូទាត់ទេ។', 'No payment alerts.')"
  >
    <NotificationCard
      v-for="p in paymentAlerts"
      :key="p.id"
      :title="km ? p.course_title_kh : p.course_title"
      :time="p.created_at ? `${formatDate(p.created_at)} · ${formatTime(p.created_at)}` : ''"
      :read="isRead(p)"
      :status="statusOf(p).label"
      :tone="statusOf(p).tone"
      :action-label="actionOf(p).label"
      :action-href="actionOf(p).href"
      @toggle-read="setRead(p, !isRead(p))"
      @open="setRead(p)"
    >
      <p>{{ t('ចំនួនទឹកប្រាក់៖', 'Amount:') }} <strong class="tabular-nums text-slate-900 dark:text-white">{{ p.formatted_amount }}</strong></p>
      <p v-if="p.aba_transaction_id">{{ t('លេខប្រតិបត្តិការ ABA៖', 'ABA transaction:') }} {{ p.aba_transaction_id }}</p>
      <template v-if="p.type === 'confirmed'" #actions>
        <Link href="/student/payments/receipts" class="inline-flex items-center h-9 px-3.5 rounded-full border border-slate-300 dark:border-student-line text-[13px] font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/5 transition-colors">{{ t('មើលបង្កាន់ដៃ', 'View receipt') }}</Link>
      </template>
    </NotificationCard>
  </NotificationSection>
</template>
