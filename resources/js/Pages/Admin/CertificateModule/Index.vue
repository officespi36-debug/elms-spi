<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { Check, ChevronRight, Download, LoaderCircle, RotateCcw, Search, Undo2 } from 'lucide-vue-next'
import CertificateSheet from '@/Components/Student/Awards/CertificateSheet.vue'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import VerifyBox from '@/Components/Student/Awards/VerifyBox.vue'
import { needName, needValue, type Need, type Sheet, type Verified } from '@/Components/Student/Awards/awards'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when, type Text } from '@/Components/Student/Lab/work'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ownWords, request } from '@/lab/api'

type Tab = 'nominations' | 'issued' | 'checks'
interface Nomination { id: number; student: Text; code: string | null; teacher: Text | null; course: Text; score: number | null; needs: Need[]; note: string | null; status: 'pending' | 'approved' | 'rejected'; answer: string | null; at: string | null; reviewed_at: string | null }
interface Issued extends Sheet { why: string | null; trail: { action: string; by: string; timestamp: string; details: string | null }[] }
interface CheckRow { id: number; number: string; result: string; source: string | null; at: string }
const props = defineProps<{ tab: Tab; open: number | null; nominations: Nomination[]; certificates: Issued[]; checks: CheckRow[] }>()

const tab = ref<Tab>(props.tab)
watch(() => props.tab, value => { tab.value = value })
const words = ref('')
const show = (key: Tab) => { tab.value = key; words.value = ''; window.history.replaceState(window.history.state, '', `/admin/certificates?tab=${key}`) }
const pending = computed(() => props.nominations.filter(row => row.status === 'pending'))
const tabs = computed(() => [
  { key: 'nominations' as const, name: t('សំណើពីគ្រូ', 'Nominations'), count: pending.value.length },
  { key: 'issued' as const, name: t('បានចេញ', 'Issued'), count: props.certificates.length },
  { key: 'checks' as const, name: t('ការផ្ទៀងផ្ទាត់', 'Verification'), count: null },
])
const fits = (...texts: (string | null | undefined)[]) => { const w = words.value.trim().toLowerCase(); return !w || texts.some(text => text?.toLowerCase().includes(w)) }
const nominations = computed(() => props.nominations.filter(row => fits(row.student.km, row.student.en, row.code, row.course.km, row.course.en, row.teacher?.km, row.teacher?.en)))
const certificates = computed(() => props.certificates.filter(row => fits(row.student.km, row.student.en, row.code, row.course.km, row.course.en, row.number)))
const statusName = (row: Nomination) => ({ pending: t('រង់ចាំ', 'Waiting'), approved: t('បានអនុម័ត', 'Approved'), rejected: t('បានបញ្ជូនត្រឡប់', 'Sent back') })[row.status]

const busy = ref('')
const problem = ref('')
const said = ref('')
const options = (done: () => void) => ({
  preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' }, onFinish: () => { busy.value = '' },
  onSuccess: (page: any) => { done(); said.value = page.props.flash?.success ? ownWords(page.props.flash.success, isKm()) : '' },
  onError: (errors: Record<string, string>) => { problem.value = ownWords(String(Object.values(errors)[0]), isKm()) },
})

// ---- One nomination
const openId = ref(props.tab === 'nominations' ? props.open ?? 0 : 0)
const opened = computed(() => props.nominations.find(row => row.id === openId.value) ?? null)
const answer = ref('')
watch(openId, () => { answer.value = ''; problem.value = '' })
const decide = (decision: 'approve' | 'reject') => {
  if (decision === 'reject' && !answer.value.trim()) { problem.value = t('សូមសរសេរមូលហេតុ ដើម្បីឲ្យគ្រូ និងនិស្សិតដឹង។', 'Write the reason, so the teacher and the student know it.'); return }
  busy.value = decision
  problem.value = ''
  router.post(`/admin/certificates/nominations/${openId.value}`, { decision, answer: answer.value }, options(() => { openId.value = 0 }))
}

// ---- One certificate
const sheetId = ref(props.tab === 'issued' ? props.open ?? 0 : 0)
const sheet = computed(() => props.certificates.find(row => row.id === sheetId.value) ?? null)
const revoking = ref(false)
const reason = ref('')
watch(sheetId, () => { revoking.value = false; reason.value = ''; problem.value = '' })
const revoke = () => {
  if (!reason.value.trim()) { problem.value = t('សូមសរសេរមូលហេតុ។', 'Write the reason.'); return }
  busy.value = 'revoke'
  router.post(`/admin/certificates/revoke/${sheetId.value}`, { reason: reason.value }, options(() => { sheetId.value = 0 }))
}
const restore = () => { busy.value = 'restore'; router.post(`/admin/certificates/restore/${sheetId.value}`, {}, options(() => { sheetId.value = 0 })) }
const actionName = (action: string) => ({ issued: t('បានចេញ', 'Issued'), revoked: t('បានដកហូត', 'Revoked'), restored: t('មានសុពលភាពវិញ', 'Made valid again') } as Record<string, string>)[action.toLowerCase()] ?? action

// ---- Checking a number
const code = ref('')
const checking = ref(false)
const checkProblem = ref('')
const result = ref<Verified | null>(null)
const check = async () => {
  if (!code.value.trim() || checking.value) return
  checking.value = true
  checkProblem.value = ''
  result.value = null
  try { result.value = await request<Verified>('/admin/certificates/quick-verify', 'POST', { code: code.value.trim() }); router.reload({ only: ['checks'], showProgress: false } as any) } catch (e) { checkProblem.value = (e as Error).message }
  checking.value = false
}
const resultName = (value: string) => ({ valid: t('ត្រឹមត្រូវ', 'Genuine'), revoked: t('ដកហូត', 'Revoked'), not_found: t('រកមិនឃើញ', 'Not found') } as Record<string, string>)[value] ?? value
const sourceName = (value: string | null) => ({ qr_scan: t('ស្កេន QR', 'QR scan'), manual_id: t('ទំព័រសាធារណៈ', 'Public page'), student_panel: t('ទំព័រនិស្សិត', 'Student page'), admin_tool: t('រដ្ឋបាល', 'Administration'), student_id_scan: t('លេខនិស្សិត', 'Student ID') } as Record<string, string>)[value ?? ''] ?? ''
</script>

<template>
  <AdminLayout plain :title="t('វិញ្ញាបនបត្រ', 'Certificates')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-admin-certificates>
      <header class="flex items-center gap-4 pb-5"><img :src="glyph('certificate')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('វិញ្ញាបនបត្រ', 'Certificates') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('គ្រូស្នើ អ្នកអនុម័ត រួចប្រព័ន្ធចេញវិញ្ញាបនបត្រ', 'Teachers nominate, you approve, and the certificate is issued') }}</p></div></header>

      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="show(row.key)">{{ row.name }} <span v-if="row.count !== null" class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>
      <p v-if="said" role="status" class="sr-only" data-said>{{ said }}</p>
      <label v-if="tab !== 'checks' && (tab === 'issued' ? props.certificates : props.nominations).length > 6" class="relative mt-5 block max-w-xl"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" :class="[field, 'pl-10!']" :placeholder="t('ស្វែងរកឈ្មោះ វគ្គ ឬលេខ', 'Search by name, course or number')" /></label>

      <section v-if="tab === 'nominations'" class="panel mt-5 p-3 sm:p-4" data-nominations>
        <ul v-if="nominations.length" class="divide-y divide-(--d-line)"><li v-for="row in nominations" :key="row.id"><button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-nomination="row.id" @click="openId = row.id">
          <PersonAvatar :name="row.student.en" class="size-11" /><span class="grid min-w-0 flex-1 gap-x-6 gap-y-1.5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_8rem_9rem] lg:items-center"><span class="min-w-0"><span class="block truncate text-[15px] font-medium leading-relaxed">{{ say(row.student) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.code, when(row.at)].filter(Boolean).join(' · ') }}</span></span><span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ say(row.course) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('ស្នើដោយ', 'Nominated by') }} {{ say(row.teacher) }}</span></span><span class="text-[15px] tabular-nums">{{ row.score === null ? '' : `${row.score}%` }}</span><span class="text-sm" :class="row.status === 'pending' ? 'text-(color:--d-accent)' : row.status === 'approved' ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'">{{ statusName(row) }}</span></span>
          <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
        <p v-else class="px-3 py-12 text-center text-[15px] leading-relaxed text-(color:--d-muted)" data-none>{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : t('មិនទាន់មានសំណើពីគ្រូ។ ពេលគ្រូស្នើ វានឹងបង្ហាញនៅទីនេះ។', 'No nominations yet. They appear here when a teacher sends one.') }}</p>
      </section>

      <section v-else-if="tab === 'issued'" class="panel mt-5 p-3 sm:p-4" data-issued>
        <ul v-if="certificates.length" class="divide-y divide-(--d-line)"><li v-for="row in certificates.slice(0, 200)" :key="row.id"><button type="button" class="nav-motion flex w-full cursor-pointer items-center gap-4 rounded-xl px-3 py-3.5 text-left transition-colors hover:bg-(--d-raised)/60" :data-certificate="row.id" @click="sheetId = row.id">
          <PersonAvatar :name="row.student.en" class="size-11" /><span class="grid min-w-0 flex-1 gap-x-6 gap-y-1.5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_12rem_7rem] lg:items-center"><span class="min-w-0"><span class="block truncate text-[15px] font-medium leading-relaxed">{{ say(row.student) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.code }}</span></span><span class="block min-w-0 truncate text-[15px] leading-relaxed">{{ say(row.course) }}</span><span class="text-[13px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ row.number }}<br />{{ when(row.issued_at, false) }}</span><span class="text-sm" :class="row.status === 'valid' ? 'text-(color:--d-done)' : bad">{{ row.status === 'valid' ? t('មានសុពលភាព', 'Valid') : t('ដកហូត', 'Revoked') }}</span></span>
          <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></button></li></ul>
        <p v-if="certificates.length > 200" class="px-3 py-3 text-sm text-(color:--d-muted)">{{ t('បង្ហាញ 200 ដំបូង។ សូមស្វែងរក ដើម្បីឃើញផ្សេងទៀត។', 'Showing the first 200. Search to find others.') }}</p>
        <p v-else-if="!certificates.length" class="px-3 py-12 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ words ? t('រកមិនឃើញទេ', 'Nothing found') : t('មិនទាន់មានវិញ្ញាបនបត្រណាត្រូវបានចេញទេ។', 'No certificate has been issued yet.') }}</p>
      </section>

      <div v-else class="mt-5 grid items-start gap-5 lg:grid-cols-2">
        <div class="space-y-5"><form class="panel p-5 sm:p-7" @submit.prevent="check"><h2 class="text-lg font-medium leading-relaxed">{{ t('ពិនិត្យលេខវិញ្ញាបនបត្រ', 'Check a certificate number') }}</h2><label for="check-code" class="sr-only">{{ t('លេខវិញ្ញាបនបត្រ', 'Certificate number') }}</label><div class="mt-3 flex flex-wrap gap-2.5"><input id="check-code" v-model="code" :class="[field, 'flex-1 basis-60']" maxlength="300" placeholder="ELMS-2026-000012" autocomplete="off" /><button type="submit" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="checking || !code.trim()"><LoaderCircle v-if="checking" class="size-4 animate-spin" aria-hidden="true" />{{ t('ពិនិត្យ', 'Check') }}</button></div><p v-if="checkProblem" role="alert" class="mt-2.5 text-sm" :class="bad">{{ checkProblem }}</p></form><VerifyBox v-if="result" :result="result" /></div>
        <section class="panel p-3 sm:p-4" data-checks><h2 class="flex items-center gap-2.5 px-3 py-1.5 text-lg font-medium leading-relaxed"><img :src="glyph('history')" alt="" width="26" height="26" class="size-[26px]" />{{ t('ការពិនិត្យចុងក្រោយ', 'Latest checks') }}</h2>
          <ul v-if="checks.length" class="divide-y divide-(--d-line)"><li v-for="row in checks" :key="row.id" class="flex items-center justify-between gap-4 px-3 py-3"><span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed tabular-nums">{{ row.number }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ [sourceName(row.source), when(row.at)].filter(Boolean).join(' · ') }}</span></span><span class="shrink-0 text-sm" :class="row.result === 'valid' ? 'text-(color:--d-done)' : row.result === 'revoked' ? bad : 'text-(color:--d-muted)'">{{ resultName(row.result) }}</span></li></ul>
          <p v-else class="px-3 py-8 text-center text-[15px] text-(color:--d-muted)">{{ t('មិនទាន់មានការពិនិត្យ', 'Nothing checked yet') }}</p></section>
      </div>

      <PanelDialog :open="!!opened" :title="opened ? say(opened.student) : ''" :note="opened ? say(opened.course) : ''" :image="glyph('certificate')" @close="openId = 0">
        <template v-if="opened">
          <ul class="space-y-2.5"><li v-for="need in opened.needs" :key="need.key" class="flex items-center justify-between gap-4 text-[15px] leading-relaxed"><span class="flex items-center gap-2"><Check v-if="need.done" class="size-4 text-(color:--d-done)" :stroke-width="2.6" aria-hidden="true" />{{ needName(need.key) }}</span><span class="tabular-nums text-(color:--d-muted)">{{ needValue(need) }}</span></li></ul>
          <p class="mt-5 border-t border-(--d-line) pt-4 text-[15px] leading-relaxed">{{ t('ស្នើដោយ', 'Nominated by') }} {{ say(opened.teacher) }} · {{ when(opened.at) }}</p>
          <p v-if="opened.note" class="mt-2.5 whitespace-pre-line rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ opened.note }}</p>
          <template v-if="opened.status === 'pending'"><label for="nom-answer" class="mb-1.5 mt-5 block text-[14px] text-(color:--d-muted)">{{ t('មូលហេតុ (ចាំបាច់ពេលបញ្ជូនត្រឡប់)', 'Reason (needed when sending back)') }}</label><textarea id="nom-answer" v-model="answer" rows="2" maxlength="500" :class="field"></textarea></template>
          <p v-else class="mt-4 text-[15px] leading-relaxed"><span class="font-medium">{{ statusName(opened) }}</span> · {{ when(opened.reviewed_at) }}<span v-if="opened.answer" class="block [overflow-wrap:anywhere]">{{ opened.answer }}</span></p>
          <p v-if="problem" role="alert" class="mt-2.5 text-sm leading-relaxed" :class="bad">{{ problem }}</p>
        </template>
        <template v-if="opened?.status === 'pending'" #actions><button type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="!!busy" data-approve @click="decide('approve')"><LoaderCircle v-if="busy === 'approve'" class="size-4 animate-spin" aria-hidden="true" /><Check v-else class="size-4" aria-hidden="true" />{{ t('អនុម័ត និងចេញវិញ្ញាបនបត្រ', 'Approve and issue') }}</button><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-60" :disabled="!!busy" data-reject @click="decide('reject')"><LoaderCircle v-if="busy === 'reject'" class="size-4 animate-spin" aria-hidden="true" /><Undo2 v-else class="size-4" aria-hidden="true" />{{ t('បញ្ជូនត្រឡប់ទៅគ្រូ', 'Send back to the teacher') }}</button></template>
      </PanelDialog>

      <PanelDialog :open="!!sheet" wide :title="sheet ? say(sheet.student) : ''" :note="sheet ? `${sheet.number} · ${say(sheet.course)}` : ''" :image="glyph('certificate')" @close="sheetId = 0">
        <template v-if="sheet">
          <CertificateSheet :sheet="sheet" class="rounded-lg border border-(--d-line)" />
          <p v-if="sheet.why" class="mt-4 text-[15px] leading-relaxed" :class="bad">{{ sheet.why }}</p>
          <ol v-if="sheet.trail.length" class="mt-4 space-y-1.5 text-[14px] leading-relaxed text-(color:--d-muted)"><li v-for="(step, i) in sheet.trail" :key="i"><span class="text-(color:--d-ink)">{{ actionName(step.action) }}</span> · {{ step.by }} · {{ when(step.timestamp) }}<template v-if="step.details"> · {{ step.details }}</template></li></ol>
          <div v-if="revoking" class="mt-4"><label for="revoke-reason" class="mb-1.5 block text-[14px] text-(color:--d-muted)">{{ t('មូលហេតុដកហូត (និស្សិត និងអ្នកពិនិត្យនឹងឃើញ)', 'Reason for revoking (the student and anyone who checks will see it)') }}</label><textarea id="revoke-reason" v-model="reason" rows="2" maxlength="250" :class="field"></textarea></div>
          <p v-if="problem" role="alert" class="mt-2.5 text-sm leading-relaxed" :class="bad">{{ problem }}</p>
        </template>
        <template v-if="sheet" #actions><template v-if="sheet.status === 'valid'"><a v-if="!revoking" :href="`/certificate/download/${sheet.id}`" class="dash-solid h-11 px-6 text-sm"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក PDF', 'Download PDF') }}</a><button v-if="!revoking" type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" data-revoke @click="revoking = true">{{ t('ដកហូត', 'Revoke') }}</button><template v-else><button type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="!!busy" data-revoke-now @click="revoke"><LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" />{{ t('បញ្ជាក់ការដកហូត', 'Revoke now') }}</button><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" @click="revoking = false">{{ t('បោះបង់', 'Cancel') }}</button></template></template><button v-else type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="!!busy" data-restore @click="restore"><RotateCcw class="size-4" aria-hidden="true" />{{ t('ធ្វើឲ្យមានសុពលភាពវិញ', 'Make valid again') }}</button></template>
      </PanelDialog>
    </div>
  </AdminLayout>
</template>

<style scoped>
.panel { min-width: 0; border: 1px solid var(--d-line); border-radius: 18px; background: var(--d-panel); }
</style>
