<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { ArrowRight, Check, LoaderCircle, X } from 'lucide-vue-next'
import { longDate } from '@/Components/Calendar/dates'
import { formatMoment } from '@/composables/cambodiaTime'
import { useDialog } from '@/composables/useDialog'
import { i18n } from '@/Services/i18n'
import StatusChoice from './StatusChoice.vue'
import { area, correctionName, statusGlyph, statusName, t, titleOf, type Status } from './attendance'
import type { ReviewRow } from './types'

// The administration reads one request and decides it.
const props = defineProps<{ row: ReviewRow | null; mayDecide: boolean }>()
const emit = defineEmits<{ close: [] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => !!props.row), panel, () => emit('close'))

const form = useForm({ approve: true, result: '' as Status | '', answer: '' })
watch(() => props.row?.id, () => {
  form.clearErrors()
  form.answer = ''
  form.result = props.row && props.row.wanted !== props.row.now ? props.row.wanted : ''
}, { immediate: true })
const pending = computed(() => props.row?.status === 'pending')
const facts = computed(() => {
  const r = props.row
  if (!r) return []
  return [
    { name: t('វគ្គសិក្សា', 'Course'), value: titleOf({ title: r.title ?? '', title_kh: r.title_kh }) },
    { name: t('ថ្ងៃ', 'Date'), value: `${longDate(r.date)} · ${t('វេនទី', 'Period')} ${r.period}` },
    { name: t('ស្រង់ដោយ', 'Taken by'), value: r.teacher || '' },
    { name: t('មេរៀន', 'Topic'), value: r.topic || '' },
    { name: t('កំណត់ចំណាំ', 'Note'), value: r.note || '' },
  ].filter(fact => fact.value)
})
const decide = (approve: boolean) => {
  if (!props.row) return
  form.approve = approve
  form.transform(data => (approve ? data : { approve, answer: data.answer })).put(`/admin/attendance/requests/${props.row.id}`, { preserveScroll: true, preserveState: true, onSuccess: () => emit('close') })
}
const when = (value: string | null) => (value ? formatMoment(value, i18n.locale.value === 'km') : '')
</script>

<template>
  <div v-if="row" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6 notranslate" translate="no" @click.self="emit('close')">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="review-title" class="flex max-h-[90dvh] w-full flex-col overflow-hidden rounded-t-[22px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:max-w-[560px] sm:rounded-[22px]">
      <div class="flex items-center gap-3.5 border-b border-(--d-line) py-4 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <img :src="'/images/glyphs/correction.svg'" alt="" width="40" height="40" class="size-10 shrink-0" />
        <div class="min-w-0 flex-1"><h2 id="review-title" class="truncate text-lg font-medium leading-relaxed">{{ t(row.student_kh || row.student || '', row.student || '') }}</h2><p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.code }}</p></div>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
      </div>
      <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 pb-6 pt-5 sm:px-7">
        <p class="flex flex-wrap items-center gap-2.5 text-lg leading-relaxed"><img :src="statusGlyph[row.from_status]" alt="" width="26" height="26" class="size-[26px]" />{{ statusName(row.from_status) }}<ArrowRight class="size-5 text-(color:--d-muted)" aria-hidden="true" /><span class="sr-only">{{ t('ទៅ', 'to') }}</span><img :src="statusGlyph[row.wanted]" alt="" width="26" height="26" class="size-[26px]" />{{ statusName(row.wanted) }}</p>
        <p class="mt-3 whitespace-pre-line rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ row.reason }}<span class="mt-1 block text-[13px] text-(color:--d-muted)">{{ t('ផ្ញើ', 'Sent') }} {{ when(row.asked_at) }}</span></p>
        <dl class="mt-5 grid gap-x-6 gap-y-3.5 sm:grid-cols-2"><div v-for="fact in facts" :key="fact.name" class="min-w-0"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ fact.name }}</dt><dd class="text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ fact.value }}</dd></div></dl>

        <div v-if="!pending" class="mt-5 border-t border-(--d-line) pt-5 text-[15px] leading-relaxed" data-decided>
          <p class="font-medium">{{ correctionName(row.status) }}<template v-if="row.result"> · {{ statusName(row.result) }}</template></p>
          <p v-if="row.answer" class="[overflow-wrap:anywhere]">{{ row.answer }}</p>
          <p class="text-[13px] text-(color:--d-muted)">{{ [row.reviewer, when(row.reviewed_at)].filter(Boolean).join(' · ') }}</p>
        </div>
        <div v-else-if="mayDecide" class="mt-5 border-t border-(--d-line) pt-5">
          <p v-if="row.now !== row.from_status" class="mb-3 text-[14px] leading-relaxed">{{ t(`សាស្ត្រាចារ្យបានប្តូរវាទៅ «${statusName(row.now)}» រួចហើយ។`, `The teacher has since changed it to "${statusName(row.now)}".`) }}</p>
          <h3 class="mb-2.5 text-[15px] font-medium leading-relaxed">{{ t('បើអនុម័ត ប្តូរទៅ', 'If approved, change it to') }}</h3>
          <StatusChoice :key="`${row.id}-${row.now}`" v-model="form.result" name="result" :legend="t('ស្ថានភាពថ្មី', 'New status')" :without="row.now" />
          <label for="review-answer" class="mb-2 mt-5 block text-[15px] font-medium leading-relaxed">{{ t('ចម្លើយទៅនិស្សិត', 'Answer to the student') }} <span class="font-normal text-(color:--d-muted)">{{ t('(ចាំបាច់ពេលបដិសេធ)', '(needed when refusing)') }}</span></label>
          <textarea id="review-answer" v-model="form.answer" rows="2" maxlength="300" :class="area"></textarea>
          <p v-for="error in form.errors" :key="error" role="alert" class="mt-2.5 text-sm leading-relaxed text-[#c22744] dark:text-[#ff8b9c]">{{ error }}</p>
        </div>
        <p v-else class="mt-5 border-t border-(--d-line) pt-5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('គណនីរបស់អ្នកមើលបាន តែមិនអាចសម្រេចសំណើទេ។', 'Your account can read requests but not decide them.') }}</p>
      </div>
      <div v-if="pending && mayDecide" class="flex flex-col gap-2.5 border-t border-(--d-line) px-5 py-4 sm:flex-row sm:px-7">
        <button type="button" class="dash-solid h-12 shrink-0 cursor-pointer px-4 text-sm sm:flex-1" :disabled="form.processing || !form.result" data-approve @click="decide(true)"><LoaderCircle v-if="form.processing && form.approve" class="size-4 animate-spin" aria-hidden="true" /><Check v-else class="size-4" aria-hidden="true" />{{ t('អនុម័ត ហើយកែ', 'Approve and correct') }}</button>
        <button type="button" class="dash-outline h-12 shrink-0 cursor-pointer px-6 text-sm sm:flex-1" :disabled="form.processing" data-refuse @click="decide(false)">{{ t('បដិសេធ', 'Refuse') }}</button>
      </div>
    </div>
  </div>
</template>
