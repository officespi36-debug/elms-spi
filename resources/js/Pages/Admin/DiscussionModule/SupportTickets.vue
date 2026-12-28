<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { CheckCheck, RotateCcw, Search } from 'lucide-vue-next'
import HelpFaqs, { type Faq } from '@/Components/Admin/HelpFaqs.vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import MessageBox from '@/Components/Discussions/MessageBox.vue'
import StatusMark from '@/Components/Discussions/StatusMark.vue'
import TicketTalk from '@/Components/Discussions/TicketTalk.vue'
import { formatMoment } from '@/composables/cambodiaTime'
import { categoryName, field, isKm, looks, outline, t, type TicketRow } from '@/Components/Discussions/desk'

const props = defineProps<{ tickets: TicketRow[]; open: number | null; faqs: Faq[] }>()
const part = ref<'tickets' | 'faqs'>('tickets')
const look = looks.staff
const states = computed(() => [
  { key: 'open' as const, name: t('ត្រូវឆ្លើយ', 'To answer') },
  { key: 'answered' as const, name: t('រង់ចាំនិស្សិត', 'Waiting for student') },
  { key: 'done' as const, name: t('ដោះស្រាយរួច', 'Solved') },
])
const state = ref<TicketRow['state']>(props.tickets.find(row => row.id === props.open)?.state ?? 'open')
const words = ref('')
const inState = (key: TicketRow['state']) => props.tickets.filter(row => row.state === key)
const shown = computed(() => {
  const w = words.value.trim().toLowerCase()
  return inState(state.value).filter(row => !w || [row.subject, row.student, row.email, row.code].some(text => text.toLowerCase().includes(w)))
})
const picked = ref<number | null>(props.open)
const current = computed(() => props.tickets.find(row => row.id === picked.value) ?? null)
// The student sees that the office is reading the request.
const pick = (row: TicketRow) => {
  picked.value = row.id
  text.value = ''
  error.value = ''
  if (row.seen === false) router.get('/admin/discussions/tickets', { open: row.id }, { preserveState: true, preserveScroll: true, replace: true, only: ['tickets', 'admin_inbox'], showProgress: false, headers: { 'X-Silent-Load': 'true' } } as any)
}
const text = ref('')
const busy = ref(false)
const error = ref('')
const send = (data: { message?: string; status?: string }) => {
  if (!current.value) return
  busy.value = true
  error.value = ''
  router.patch(`/admin/discussions/tickets/${current.value.id}`, data, {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { text.value = ''; if (current.value) state.value = current.value.state },
    onError: errors => { error.value = Object.values(errors)[0] as string },
    onFinish: () => { busy.value = false },
  })
}
</script>

<template>
  <AdminLayout :title="t('សំណើជំនួយ', 'Support requests')">
    <div class="space-y-5 pb-10">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-6 overflow-x-auto border-b border-slate-200 dark:border-slate-700">
          <button v-for="item in states" :key="item.key" type="button" :data-state="item.key" :aria-pressed="part === 'tickets' && state === item.key" class="-mb-px h-12 shrink-0 cursor-pointer border-b-2 text-[15px]" :class="part === 'tickets' && state === item.key ? [look.line, 'font-medium text-slate-900 dark:text-white'] : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'" @click="part = 'tickets'; state = item.key">{{ item.name }} <span class="tabular-nums">{{ inState(item.key).length }}</span></button>
          <button type="button" data-state="faqs" :aria-pressed="part === 'faqs'" class="-mb-px h-12 shrink-0 cursor-pointer border-b-2 text-[15px]" :class="part === 'faqs' ? [look.line, 'font-medium text-slate-900 dark:text-white'] : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'" @click="part = 'faqs'">{{ t('សំណួរញឹកញាប់', 'Common questions') }} <span class="tabular-nums">{{ faqs.length }}</span></button>
        </div>
        <div v-if="part === 'tickets'" class="relative w-full sm:w-72"><Search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" aria-hidden="true" /><input v-model="words" type="search" :aria-label="t('ស្វែងរក', 'Search')" :placeholder="t('ឈ្មោះ លេខ ឬប្រធានបទ', 'Name, number or subject')" :class="[field, look.focus, 'pl-10']" /></div>
      </div>

      <HelpFaqs v-if="part === 'faqs'" :rows="faqs" />
      <div v-else class="grid items-start gap-5 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <ul v-if="shown.length" :class="[look.card, 'divide-y divide-slate-200 overflow-hidden dark:divide-slate-700']">
          <li v-for="row in shown" :key="row.id"><button type="button" data-ticket class="block w-full cursor-pointer px-4 py-3.5 text-left hover:bg-slate-50 dark:hover:bg-white/[0.04]" :class="{ 'bg-blue-50 dark:bg-white/[0.07]': row.id === picked }" :aria-current="row.id === picked" @click="pick(row)"><span class="block break-words text-[15px] font-medium leading-relaxed text-slate-900 dark:text-white">{{ row.subject }}</span><span class="block text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ row.student }} · {{ categoryName(row.category) }}<template v-if="row.at"> · {{ formatMoment(row.at, isKm()) }}</template></span></button></li>
        </ul>
        <p v-else :class="[look.card, 'px-5 py-10 text-center text-[15px] leading-relaxed text-slate-600 dark:text-slate-300']">{{ words ? t('រកមិនឃើញ', 'Nothing found') : state === 'open' ? t('គ្មានសំណើរង់ចាំចម្លើយ', 'Nothing is waiting for an answer') : t('មិនមានសំណើ', 'No requests') }}</p>

        <section v-if="current" :class="[look.card, 'p-4 sm:p-6']" data-current>
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0"><h2 class="break-words text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ current.subject }}</h2><p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ current.code }} · {{ current.student }} · {{ current.email }}</p></div>
            <StatusMark :state="current.state === 'open' ? 'waiting' : current.state" :text="states.find(item => item.key === current!.state)?.name" />
          </div>
          <TicketTalk class="mt-5" :row="current" look="staff" mine="staff" />
          <MessageBox v-model="text" look="staff" class="mt-5 max-w-3xl" :name="t('សរសេរចម្លើយទៅនិស្សិត', 'Write to the student')" :button="t('ផ្ញើចម្លើយ', 'Send')" :busy="busy" :error="error" @send="send({ message: text.trim() })" />
          <button type="button" :disabled="busy" :class="[outline, 'mt-3']" @click="send({ status: current.state === 'done' ? 'open' : 'resolved' })"><component :is="current.state === 'done' ? RotateCcw : CheckCheck" class="size-4" aria-hidden="true" />{{ current.state === 'done' ? t('បើកឡើងវិញ', 'Reopen') : t('ដោះស្រាយរួច', 'Mark as solved') }}</button>
        </section>
      </div>
    </div>
  </AdminLayout>
</template>
