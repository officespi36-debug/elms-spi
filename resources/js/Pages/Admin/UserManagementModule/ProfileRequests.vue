<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowRight, Check, ChevronRight, LoaderCircle, Search, X } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when, type Text } from '@/Components/Student/Lab/work'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ownWords } from '@/lab/api'

interface Row { id: number; field: string; state: 'pending' | 'approved' | 'rejected'; reason: string | null; answer: string | null; from: string; to: string; student: Text; code: string | null; photo: string | null; at: string | null; decided_at: string | null; by: string | null }
const props = defineProps<{ open: number | null; rows: Row[] }>()

const waiting = computed(() => props.rows.filter(row => row.state === 'pending'))
const tab = ref<'waiting' | 'done'>(props.rows.find(row => row.id === props.open && row.state !== 'pending') || !waiting.value.length ? 'done' : 'waiting')
const tabs = computed(() => [
  { key: 'waiting' as const, name: t('រង់ចាំពិនិត្យ', 'To check'), count: waiting.value.length },
  { key: 'done' as const, name: t('បានសម្រេច', 'Decided'), count: props.rows.length - waiting.value.length },
])
const words = ref('')
const shown = computed(() => {
  const w = words.value.trim().toLowerCase()
  return props.rows.filter(row => (row.state === 'pending') === (tab.value === 'waiting') && (!w || [row.student.km, row.student.en, row.code, row.from, row.to].some(text => text?.toLowerCase().includes(w))))
})
const fieldName = (key: string) => ({ name: t('ឈ្មោះពេញ', 'Full name'), student_code: t('លេខនិស្សិត', 'Student ID'), major: t('ជំនាញ', 'Program'), class_name: t('ថ្នាក់', 'Class'), id_card: t('កាតនិស្សិតថ្មី', 'New student card') } as Record<string, string>)[key] ?? key
const stateName = (state: Row['state']) => ({ pending: t('រង់ចាំ', 'Waiting'), approved: t('បានអនុម័ត', 'Approved'), rejected: t('បានបដិសេធ', 'Refused') })[state]
const tone = (state: Row['state']) => (state === 'pending' ? 'text-(color:--d-accent)' : state === 'approved' ? 'text-(color:--d-done)' : 'text-(color:--d-muted)')

const openId = ref(props.open ?? 0)
const opened = computed(() => props.rows.find(row => row.id === openId.value) ?? null)
const answer = ref('')
const busy = ref('')
const problem = ref('')
watch(() => props.open, id => { if (id) openId.value = id })
watch(openId, () => { answer.value = ''; problem.value = '' })
const decide = (approve: boolean) => {
  if (!approve && !answer.value.trim()) { problem.value = t('សូមសរសេរមូលហេតុ ដើម្បីឲ្យនិស្សិតដឹង។', 'Write the reason, so the student knows it.'); document.getElementById('ask-answer')?.focus(); return }
  busy.value = approve ? 'yes' : 'no'
  problem.value = ''
  router.post(`/admin/user-management/requests/${openId.value}`, { approve, answer: answer.value }, { preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' },
    onSuccess: () => { openId.value = 0 }, onError: errors => { problem.value = ownWords(String(Object.values(errors)[0]), isKm()) }, onFinish: () => { busy.value = '' } })
}
</script>

<template>
  <AdminLayout plain :title="t('សំណើកែព័ត៌មាន', 'Record corrections')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-corrections>
      <header class="flex items-center gap-4 pb-5"><img :src="glyph('correction')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('សំណើកែព័ត៌មាន', 'Record corrections') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('និស្សិតស្នើកែឈ្មោះ លេខ ជំនាញ ថ្នាក់ ឬសុំកាតថ្មី។ ពេលអ្នកអនុម័ត ប្រព័ន្ធកែភ្លាម។', 'Students ask to correct their name, ID, program or class, or for a new card. Approving changes the record at once.') }}</p></div></header>
      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>
      <label v-if="rows.length > 6" class="relative mt-5 block max-w-xl"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="t('ស្វែងរកឈ្មោះ ឬលេខនិស្សិត', 'Search by name or student ID')" /></label>

      <section class="mt-5 min-w-0 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4">
        <ul v-if="shown.length" class="divide-y divide-(--d-line)"><li v-for="row in shown" :key="row.id"><button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-ask="row.id" @click="openId = row.id">
          <PersonAvatar :name="row.student.en" :src="row.photo" class="size-11" /><span class="grid min-w-0 flex-1 gap-x-6 gap-y-1.5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)_8rem] lg:items-center"><span class="min-w-0"><span class="block truncate text-[15px] font-medium leading-relaxed">{{ say(row.student) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.code, when(row.at)].filter(Boolean).join(' · ') }}</span></span><span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ fieldName(row.field) }}</span><span v-if="row.field !== 'id_card'" class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.from || t('ទទេ', 'empty') }} → {{ row.to }}</span></span><span class="text-sm" :class="tone(row.state)">{{ stateName(row.state) }}</span></span>
          <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
        <p v-else class="px-3 py-12 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : tab === 'waiting' ? t('គ្មានសំណើរង់ចាំទេ', 'Nothing is waiting') : t('មិនទាន់មានសំណើ', 'No requests yet') }}</p>
      </section>

      <PanelDialog :open="!!opened" :title="opened ? fieldName(opened.field) : ''" :note="opened ? [say(opened.student), opened.code].filter(Boolean).join(' · ') : ''" :image="glyph(opened?.field === 'id_card' ? 'id-card' : 'correction')" @close="openId = 0">
        <template v-if="opened">
          <div v-if="opened.field !== 'id_card'" class="grid items-center gap-3 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]"><div class="rounded-xl bg-(--d-raised)/60 px-4 py-3"><p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ opened.state === 'approved' ? t('មុន', 'Before') : t('ឥឡូវនេះ', 'Now') }}</p><p class="text-[16px] leading-relaxed [overflow-wrap:anywhere]">{{ opened.from || t('ទទេ', 'empty') }}</p></div><ArrowRight class="mx-auto size-5 text-(color:--d-muted) max-sm:rotate-90" aria-hidden="true" /><div class="rounded-xl border border-(--d-line-strong) px-4 py-3"><p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('ស្នើឲ្យទៅជា', 'Asked for') }}</p><p class="text-[16px] font-medium leading-relaxed [overflow-wrap:anywhere]">{{ opened.to }}</p></div></div>
          <p v-else class="text-[15px] leading-relaxed">{{ t('កាតចាស់ត្រូវបានរាយការណ៍ថាបាត់ ហើយបានបិទ។ ពេលអនុម័ត ប្រព័ន្ធចេញលេខកាត និង QR ថ្មី។', 'The old card was reported lost and is closed. Approving gives the student a new card number and QR code.') }}</p>
          <template v-if="opened.reason"><p class="mt-5 text-[14px] text-(color:--d-muted)">{{ t('មូលហេតុរបស់និស្សិត', 'The student’s reason') }}</p><p class="mt-1 whitespace-pre-line text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ opened.field === 'id_card' ? ownWords(opened.reason, isKm()) : opened.reason }}</p></template>
          <template v-if="opened.state === 'pending'"><label for="ask-answer" class="mb-1.5 mt-5 block text-[14px] text-(color:--d-muted)">{{ t('សារទៅនិស្សិត (ចាំបាច់ពេលបដិសេធ)', 'Message to the student (needed when refusing)') }}</label><textarea id="ask-answer" v-model="answer" rows="2" maxlength="500" :class="field"></textarea></template>
          <p v-else class="mt-5 border-t border-(--d-line) pt-4 text-[15px] leading-relaxed"><span :class="tone(opened.state)">{{ stateName(opened.state) }}</span> · {{ [opened.by, opened.decided_at && when(opened.decided_at)].filter(Boolean).join(' · ') }}<span v-if="opened.answer" class="block [overflow-wrap:anywhere]">{{ opened.answer }}</span></p>
          <p v-if="problem" role="alert" class="mt-2.5 text-sm leading-relaxed" :class="bad">{{ problem }}</p>
        </template>
        <template v-if="opened?.state === 'pending'" #actions><button type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="!!busy" data-approve @click="decide(true)"><LoaderCircle v-if="busy === 'yes'" class="size-4 animate-spin" aria-hidden="true" /><Check v-else class="size-4" aria-hidden="true" />{{ opened.field === 'id_card' ? t('អនុម័ត និងចេញកាតថ្មី', 'Approve and issue a card') : t('អនុម័ត និងកែ', 'Approve and correct') }}</button><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :disabled="!!busy" data-refuse @click="decide(false)"><LoaderCircle v-if="busy === 'no'" class="size-4 animate-spin" aria-hidden="true" /><X v-else class="size-4" aria-hidden="true" />{{ t('បដិសេធ', 'Refuse') }}</button></template>
      </PanelDialog>
    </div>
  </AdminLayout>
</template>
