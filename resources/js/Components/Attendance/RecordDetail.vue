<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { ArrowRight, LoaderCircle, Send, X } from 'lucide-vue-next'
import { longDate } from '@/Components/Calendar/dates'
import { formatMoment } from '@/composables/cambodiaTime'
import { useDialog } from '@/composables/useDialog'
import { i18n } from '@/Services/i18n'
import StatusChoice from './StatusChoice.vue'
import { area, correctionName, statusColour, statusGlyph, statusName, t, titleOf, type Status } from './attendance'
import type { AttendanceEntry } from './types'

// One class of the student's register, and the way to say that it is wrong.
const props = defineProps<{ record: AttendanceEntry | null; maxRequests: number }>()
const emit = defineEmits<{ close: [] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => !!props.record), panel, () => emit('close'))

const asking = ref(false)
const form = useForm({ wanted: '' as Status | '', reason: '' })
watch(() => props.record?.id, () => { asking.value = false; form.reset(); form.clearErrors() })

const pending = computed(() => props.record?.requests.find(item => item.status === 'pending'))
const mayAsk = computed(() => !!props.record && !pending.value && props.record.requests.length < props.maxRequests)
const facts = computed(() => {
  const r = props.record
  if (!r) return []
  return [
    { name: t('វេន', 'Period'), value: String(r.period) },
    { name: t('សាស្ត្រាចារ្យ', 'Teacher'), value: t(r.teacher_kh || r.teacher || '', r.teacher || '') },
    { name: t('មេរៀន', 'Topic'), value: r.topic || '' },
    { name: t('កំណត់ចំណាំ', 'Note'), value: r.note || '' },
  ].filter(fact => fact.value)
})
const send = () => { if (props.record) form.post(`/student/attendance/${props.record.id}/request`, { preserveScroll: true, preserveState: true, onSuccess: () => { asking.value = false; form.reset() } }) }
const leaving = ref(false)
const withdraw = () => { if (pending.value) router.delete(`/student/attendance/requests/${pending.value.id}`, { preserveScroll: true, preserveState: true, onStart: () => { leaving.value = true }, onFinish: () => { leaving.value = false } }) }
const when = (value: string | null) => (value ? formatMoment(value, i18n.locale.value === 'km') : '')
</script>

<template>
  <div v-if="record" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6 notranslate" translate="no" @click.self="emit('close')">
    <form ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="record-title" class="flex max-h-[90dvh] w-full flex-col overflow-hidden rounded-t-[22px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:max-w-[520px] sm:rounded-[22px]" :style="{ '--k': statusColour[record.status] }" @submit.prevent="send">
      <div class="head flex items-center gap-3.5 py-4 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <img :src="statusGlyph[record.status]" alt="" width="40" height="40" class="size-10 shrink-0" />
        <p class="min-w-0 flex-1 text-lg font-medium leading-relaxed" data-status>{{ statusName(record.status) }}</p>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
      </div>

      <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 pb-6 pt-6 sm:px-7">
        <h2 id="record-title" class="text-balance text-[22px] font-medium leading-[1.55]">{{ titleOf(record) }}</h2>
        <p class="mt-1.5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ longDate(record.date) }}</p>
        <dl class="mt-6 grid gap-x-6 gap-y-4 border-t border-(--d-line) pt-5 sm:grid-cols-2">
          <div v-for="fact in facts" :key="fact.name" class="min-w-0"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ fact.name }}</dt><dd class="text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ fact.value }}</dd></div>
        </dl>

        <section v-if="record.requests.length" class="mt-6 border-t border-(--d-line) pt-5" data-requests>
          <h3 class="flex items-center gap-2.5 text-[15px] font-medium leading-relaxed"><img :src="'/images/glyphs/correction.svg'" alt="" width="24" height="24" class="size-6" />{{ t('សំណើកែរបស់អ្នក', 'Your correction request') }}</h3>
          <ol class="mt-3 space-y-5">
            <li v-for="item in record.requests" :key="item.id">
              <p class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[15px] leading-relaxed">
                <img :src="statusGlyph[item.from_status]" alt="" width="20" height="20" class="size-5" />{{ statusName(item.from_status) }}<ArrowRight class="size-4 text-(color:--d-muted)" aria-hidden="true" /><img :src="statusGlyph[item.result ?? item.wanted]" alt="" width="20" height="20" class="size-5" />{{ statusName(item.result ?? item.wanted) }}
                <span class="state ml-auto" :class="[`is-${item.status}`, item.status === 'rejected' ? 'text-[#c22744] dark:text-[#ff8b9c]' : 'text-(color:--d-ink)']">{{ correctionName(item.status) }}</span>
              </p>
              <p class="mt-1.5 whitespace-pre-line text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ item.reason }}</p>
              <p class="mt-1 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('ផ្ញើ', 'Sent') }} {{ when(item.asked_at) }}</p>
              <p v-if="item.reviewed_at" class="mt-3 rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed [overflow-wrap:anywhere]"><span class="block text-[13px] text-(color:--d-muted)">{{ t('ចម្លើយ', 'Answer') }} · {{ when(item.reviewed_at) }}</span>{{ item.answer || correctionName(item.status) }}</p>
            </li>
          </ol>
        </section>

        <section v-if="asking && mayAsk" class="mt-6 border-t border-(--d-line) pt-5" data-ask-form>
          <h3 class="text-[15px] font-medium leading-relaxed">{{ t('ស្ថានភាពត្រឹមត្រូវគួរជា', 'It should say') }}</h3>
          <StatusChoice :key="record.status" v-model="form.wanted" name="wanted" class="mt-2.5" :legend="t('ស្ថានភាពត្រឹមត្រូវ', 'The right status')" :without="record.status" />
          <label for="ask-reason" class="mb-2 mt-5 block text-[15px] font-medium leading-relaxed">{{ t('មូលហេតុ', 'Reason') }}</label>
          <textarea id="ask-reason" v-model="form.reason" rows="3" maxlength="500" required :class="area" :placeholder="t('ឧ. ខ្ញុំបានចូលរៀន តែមកយឺត 5 នាទី', 'e.g. I was in class but 5 minutes late')"></textarea>
          <p v-for="error in form.errors" :key="error" role="alert" class="mt-2.5 text-sm leading-relaxed text-[#c22744] dark:text-[#ff8b9c]">{{ error }}</p>
        </section>
      </div>

      <div v-if="mayAsk || pending" class="flex flex-col gap-2.5 border-t border-(--d-line) px-5 py-4 sm:flex-row sm:px-7">
        <button v-if="pending" type="button" class="dash-outline h-12 w-full cursor-pointer px-4 text-sm" :disabled="leaving" data-withdraw @click="withdraw">{{ t('ដកសំណើវិញ', 'Withdraw the request') }}</button>
        <button v-else-if="!asking" type="button" class="dash-outline h-12 w-full cursor-pointer px-4 text-sm" data-ask @click="asking = true">{{ record.requests.length ? t('ស្នើម្តងទៀត', 'Ask again') : t('វត្តមាននេះមិនត្រឹមត្រូវ? ស្នើកែ', 'Not right? Ask for a correction') }}</button>
        <template v-else>
          <button type="submit" class="dash-solid h-12 shrink-0 cursor-pointer px-4 text-sm sm:flex-1" :disabled="form.processing || !form.wanted || form.reason.trim().length < 5" data-send><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" /><Send v-else class="size-4" aria-hidden="true" />{{ t('ផ្ញើទៅរដ្ឋបាល', 'Send to the office') }}</button>
          <button type="button" class="dash-outline h-12 shrink-0 cursor-pointer px-6 text-sm" @click="asking = false">{{ t('បោះបង់', 'Cancel') }}</button>
        </template>
      </div>
    </form>
  </div>
</template>

<style scoped>
.head { background: color-mix(in srgb, var(--k) 13%, var(--d-panel)); }
.state { white-space: nowrap; border-radius: 999px; padding: 2px 11px; font-size: 13px; line-height: 1.75; background: var(--d-raised); }
.state.is-approved.is-approved { color: var(--d-done); }
</style>
