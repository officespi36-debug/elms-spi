<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Deferred, Link, router, useForm } from '@inertiajs/vue3'
import { Check, Download, LoaderCircle, Pencil, Undo2 } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import RowsWait from '@/Components/Student/Awards/RowsWait.vue'
import StudentCard from '@/Components/Student/Account/StudentCard.vue'
import { bad, field, label, plain, primary, text as quiet } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when, type Text } from '@/Components/Student/Lab/work'
import { resizeAvatarFile } from '@/composables/resizeAvatar'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { ownWords } from '@/lab/api'

type Tab = 'personal' | 'official' | 'id-card' | 'academic' | 'history'
type Official = 'name' | 'student_code' | 'major' | 'class_name'
interface Student { name: string; name_kh: string; email: string; phone: string; telegram: string; gender: string; dob: string; bio: string; photo: string | null; code: string | null; class: string | null; major: Text | null; department: Text | null; faculty: Text | null; year: string | null; joined: string | null }
interface Asked { id: number; field: Official | string; from: string; to: string; reason: string; state: 'pending' | 'approved' | 'rejected'; answer: string | null; at: string; decided_at: string | null }
interface Past { id: string; kind: 'lesson' | 'quiz' | 'assignment' | 'payment' | 'certificate'; state: 'done' | 'open' | 'waiting' | 'again'; title: Text; course: Text | null; note: string | null; at: string }
const props = defineProps<{
  tab: Tab; student: Student
  card?: { number: string; link: string; issued_at: string | null; expires_at: string | null; state: 'active' | 'lost'; asked: boolean }
  record?: { gpa: string | null; total_credits: number | null; degree_level: string | null; study_type: string | null } | null
  majors?: { id: number; name: Text }[]; requests?: Asked[]; history?: Past[]
}>()
const quietly = { preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' } }

const tab = ref<Tab>(props.tab)
watch(() => props.tab, value => { tab.value = value })
const show = (key: Tab) => { tab.value = key; history.replaceState(history.state, '', `/student/profile${key === 'personal' ? '' : `?tab=${key}`}`) }
// On a phone the tabs are wider than the screen: keep the open one in sight.
const tabRow = ref<HTMLElement | null>(null)
const reveal = () => nextTick(() => { const row = tabRow.value, on = row?.querySelector<HTMLElement>('[aria-pressed=true]'); if (row && on) row.scrollLeft = on.offsetLeft - row.offsetLeft - (row.clientWidth - on.offsetWidth) / 2 })
onMounted(reveal)
watch(tab, reveal)
const pending = computed(() => (props.requests ?? []).filter(row => row.state === 'pending'))
const tabs = computed(() => [
  { key: 'personal' as const, icon: 'people', name: t('ព័ត៌មានទំនាក់ទំនង', 'Personal & contact') },
  { key: 'official' as const, icon: 'shield', name: t('ព័ត៌មានផ្លូវការ', 'Official record'), count: pending.value.length },
  { key: 'id-card' as const, icon: 'id-card', name: t('កាតនិស្សិត', 'Student card') },
  { key: 'academic' as const, icon: 'class', name: t('ការសិក្សា', 'Academic') },
  { key: 'history' as const, icon: 'history', name: t('ប្រវត្តិ', 'History') },
])

// ---- Photo
const picker = ref<HTMLInputElement | null>(null)
const sendingPhoto = ref(false)
const changePhoto = async (e: Event) => {
  const input = e.target as HTMLInputElement
  if (!input.files?.[0]) return
  sendingPhoto.value = true
  const data = new FormData()
  data.append('avatar', await resizeAvatarFile(input.files[0]))
  router.post('/user/avatar', data, { ...quietly, forceFormData: true,
    onFinish: () => { sendingPhoto.value = false; input.value = '' } })
}

// ---- What the student may change
const keys = ['name_kh', 'phone', 'telegram', 'gender', 'dob', 'bio'] as const
const mine = () => Object.fromEntries(keys.map(key => [key, props.student[key]])) as Record<(typeof keys)[number], string>
const editing = ref(false)
const form = useForm(mine())
const edit = () => { form.defaults(mine()); form.reset(); form.clearErrors(); editing.value = true }
for (const key of keys) watch(() => form[key], () => form.clearErrors(key))
const save = () => form.post('/student/profile', { ...quietly, onSuccess: () => { editing.value = false }, onError: errors => document.getElementById(`p-${Object.keys(errors)[0]}`)?.focus() })
const wrong = (key: string) => (form.errors as Record<string, string>)[key] ? ownWords((form.errors as Record<string, string>)[key], isKm()) : ''
const genderName = (value: string) => ({ male: t('ប្រុស', 'Male'), female: t('ស្រី', 'Female'), other: t('ផ្សេង', 'Other') } as Record<string, string>)[value] ?? ''
const facts = computed(() => [
  { key: 'name_kh', name: t('ឈ្មោះជាភាសាខ្មែរ', 'Name in Khmer'), value: props.student.name_kh },
  { key: 'email', name: t('អ៊ីមែល', 'E-mail'), value: props.student.email },
  { key: 'phone', name: t('លេខទូរស័ព្ទ', 'Phone'), value: props.student.phone },
  { key: 'telegram', name: 'Telegram', value: props.student.telegram && `@${props.student.telegram}` },
  { key: 'gender', name: t('ភេទ', 'Gender'), value: genderName(props.student.gender) },
  { key: 'dob', name: t('ថ្ងៃខែឆ្នាំកំណើត', 'Date of birth'), value: props.student.dob && when(`${props.student.dob}T12:00:00Z`, false) },
  { key: 'bio', name: t('អំពីខ្ញុំ', 'About me'), value: props.student.bio },
])
const empty = computed(() => facts.value.filter(row => !row.value))

// ---- What only the office may change
const official = computed(() => [
  { key: 'name' as const, name: t('ឈ្មោះពេញ', 'Full name'), value: props.student.name },
  { key: 'student_code' as const, name: t('លេខនិស្សិត', 'Student ID'), value: props.student.code ?? '' },
  { key: 'major' as const, name: t('ជំនាញ', 'Program'), value: say(props.student.major) },
  { key: 'class_name' as const, name: t('ថ្នាក់', 'Class'), value: props.student.class ?? '' },
])
const fieldName = (key: string) => official.value.find(row => row.key === key)?.name ?? (key === 'id_card' ? t('កាតនិស្សិតថ្មី', 'New student card') : key)
const stateName = (state: Asked['state']) => ({ pending: t('រង់ចាំការិយាល័យ', 'With the office'), approved: t('បានកែ', 'Corrected'), rejected: t('មិនបានអនុម័ត', 'Not approved') })[state]
const waitsFor = (key: string) => pending.value.some(row => row.field === key)
const asking = ref<Official | null>(null)
const ask = useForm({ field: '' as string, new_value: '', reason: '' })
const openAsk = (key: Official) => { ask.reset(); ask.clearErrors(); ask.field = key; asking.value = key }
const sendAsk = () => ask.post('/student/profile/requests', { ...quietly, onSuccess: () => { asking.value = null } })
const askWrong = (key: 'new_value' | 'reason') => (ask.errors[key] ? ownWords(ask.errors[key]!, isKm()) : '')
const takeBack = (id: number) => router.delete(`/student/profile/requests/${id}`, quietly)

// ---- Card
const copied = ref(false)
const copy = async () => { try { await navigator.clipboard.writeText(props.card!.link); copied.value = true; setTimeout(() => { copied.value = false }, 2500) } catch { window.prompt(t('ចម្លងតំណនេះ', 'Copy this link'), props.card!.link) } }
const confirming = ref<'code' | 'lost' | null>(null)
const working = ref(false)
const act = (what: 'code' | 'lost') => { working.value = true; router.post(`/student/profile/card/${what}`, {}, { ...quietly, onSuccess: () => { confirming.value = null }, onError: () => {}, onFinish: () => { working.value = false } }) }
const print = () => window.print()

// ---- Academic
const academic = computed(() => [
  { name: t('ជំនាញ', 'Program'), value: say(props.student.major) },
  { name: t('ដេប៉ាតឺម៉ង់', 'Department'), value: say(props.student.department) },
  { name: t('មហាវិទ្យាល័យ', 'Faculty'), value: say(props.student.faculty) },
  { name: t('ថ្នាក់', 'Class'), value: props.student.class ?? '' },
  { name: t('ឆ្នាំសិក្សា', 'Academic year'), value: props.student.year ?? '' },
  { name: t('កម្រិតសញ្ញាបត្រ', 'Degree'), value: props.record?.degree_level ?? '' },
  { name: 'GPA', value: props.record?.gpa ?? '' },
  { name: t('ក្រេឌីត', 'Credits'), value: props.record?.total_credits != null ? String(props.record.total_credits) : '' },
])

// ---- History
const KINDS = { lesson: ['lesson', 'មេរៀន', 'Lesson'], quiz: ['quiz', 'កម្រងសំណួរ', 'Quiz'], assignment: ['assignment', 'កិច្ចការ', 'Assignment'], payment: ['payment', 'ការបង់ប្រាក់', 'Payment'], certificate: ['certificate', 'វិញ្ញាបនបត្រ', 'Certificate'] } as const
const pastState = (row: Past) => ({
  lesson: { done: t('បានបញ្ចប់', 'Finished'), open: t('កំពុងរៀន', 'In progress') },
  quiz: { done: t('ជាប់', 'Passed'), again: t('មិនទាន់ជាប់', 'Not passed'), waiting: t('រង់ចាំពិន្ទុ', 'Waiting for a mark') },
  assignment: { done: t('បានដាក់ពិន្ទុ', 'Marked'), waiting: t('បានផ្ញើ', 'Handed in') },
  payment: { done: t('បានបញ្ជាក់', 'Confirmed'), waiting: t('កំពុងពិនិត្យ', 'Being checked'), again: t('មិនបានទទួល', 'Not accepted') },
  certificate: { done: t('បានចេញ', 'Issued') },
} as Record<string, Record<string, string>>)[row.kind][row.state]
const limit = ref(12)
const filter = ref<'' | Past['kind']>('')
const past = computed(() => (props.history ?? []).filter(row => !filter.value || row.kind === filter.value))
const kinds = computed(() => (Object.keys(KINDS) as Past['kind'][]).filter(key => props.history?.some(row => row.kind === key)))
const none = computed(() => t('មិនទាន់មាន', 'Not recorded yet'))
</script>

<template>
  <StudentLayout :title="t('ព័ត៌មានផ្ទាល់ខ្លួន', 'My Profile')">
    <div class="mx-auto w-full max-w-[1200px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-profile>
      <header class="flex flex-wrap items-center gap-x-6 gap-y-4 pb-6 pt-2">
        <button type="button" class="relative size-24 shrink-0 cursor-pointer rounded-full sm:size-28" :disabled="sendingPhoto" :aria-label="t('ប្តូររូបថត', 'Change photo')" data-photo @click="picker?.click()">
          <PersonAvatar :src="student.photo" :name="student.name" class="size-full text-[30px]!" />
          <span class="absolute bottom-0 right-0 grid size-9 place-items-center rounded-full border border-(--d-line-strong) bg-(--d-panel)"><LoaderCircle v-if="sendingPhoto" class="size-4 animate-spin" aria-hidden="true" /><img v-else :src="glyph('camera')" alt="" width="22" height="22" class="size-[22px] shrink-0" /></span>
        </button>
        <input ref="picker" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="changePhoto" />
        <div class="min-w-0 flex-1 basis-56"><h1 class="text-[26px] font-light leading-[1.5] [overflow-wrap:anywhere] sm:text-[38px] sm:leading-[1.45]">{{ (isKm() && student.name_kh) || student.name }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ [student.code, say(student.major), student.class].filter(Boolean).join(' · ') || student.email }}</p></div>
      </header>

      <div ref="tabRow" role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="group -mb-px flex h-12 shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="show(row.key)"><img :src="glyph(row.icon)" alt="" width="22" height="22" class="size-[22px] shrink-0 transition-opacity" :class="tab !== row.key && 'opacity-70 group-hover:opacity-100'" />{{ row.name }}<span v-if="row.count" class="-ml-1 tabular-nums text-(color:--d-accent)">{{ row.count }}</span></button></div>

      <!-- Personal -->
      <section v-if="tab === 'personal'" class="mt-6 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-8" data-personal>
        <div class="flex flex-wrap items-center gap-4"><img :src="glyph('people')" alt="" width="36" height="36" class="size-9 shrink-0" /><div class="min-w-0 flex-1 basis-52"><h2 class="text-[19px] font-medium leading-relaxed">{{ t('ព័ត៌មានទំនាក់ទំនង', 'Personal & contact') }}</h2><p v-if="!editing && empty.length" :class="quiet">{{ t(`នៅខ្វះ៖ ${empty.map(row => row.name).join(', ')}`, `Missing: ${empty.map(row => row.name).join(', ')}`) }}</p></div><button v-if="!editing" type="button" :class="plain" data-edit @click="edit"><Pencil class="size-4" aria-hidden="true" />{{ t('កែ', 'Edit') }}</button></div>
        <dl v-if="!editing" class="mt-6 grid gap-x-10 gap-y-6 sm:grid-cols-2"><div v-for="row in facts" :key="row.key" :class="row.key === 'bio' && 'sm:col-span-2'" :data-fact="row.key"><dt class="text-[14px] leading-relaxed text-(color:--d-muted)">{{ row.name }}</dt><dd class="mt-0.5 whitespace-pre-line text-[16px] leading-relaxed [overflow-wrap:anywhere]" :class="!row.value && 'text-(color:--d-muted)'">{{ row.value || '—' }}</dd></div></dl>
        <form v-else class="mt-6" novalidate @submit.prevent="save">
          <div class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
            <div><label for="p-name_kh" :class="label">{{ t('ឈ្មោះជាភាសាខ្មែរ', 'Name in Khmer') }}</label><input id="p-name_kh" v-model="form.name_kh" lang="km" maxlength="120" autocomplete="off" :class="field" :aria-invalid="!!wrong('name_kh')" /><p v-if="wrong('name_kh')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('name_kh') }}</p></div>
            <div><label for="p-phone" :class="label">{{ t('លេខទូរស័ព្ទ', 'Phone') }}</label><input id="p-phone" v-model="form.phone" type="tel" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="012 345 678" :class="field" :aria-invalid="!!wrong('phone')" /><p v-if="wrong('phone')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('phone') }}</p></div>
            <div><label for="p-telegram" :class="label">{{ t('ឈ្មោះ Telegram', 'Telegram name') }}</label><input id="p-telegram" v-model="form.telegram" maxlength="33" autocomplete="off" autocapitalize="none" placeholder="@username" :class="field" :aria-invalid="!!wrong('telegram')" /><p v-if="wrong('telegram')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('telegram') }}</p></div>
            <div><label for="p-dob" :class="label">{{ t('ថ្ងៃខែឆ្នាំកំណើត', 'Date of birth') }}</label><input id="p-dob" v-model="form.dob" type="date" min="1930-01-02" autocomplete="bday" :class="field" :aria-invalid="!!wrong('dob')" /><p v-if="wrong('dob')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('dob') }}</p></div>
            <div><label for="p-gender" :class="label">{{ t('ភេទ', 'Gender') }}</label><select id="p-gender" v-model="form.gender" :class="field"><option value="">{{ t('មិនបញ្ជាក់', 'Not said') }}</option><option v-for="key in ['male', 'female', 'other']" :key="key" :value="key">{{ genderName(key) }}</option></select></div>
            <div class="sm:col-span-2"><label for="p-bio" :class="label">{{ t('អំពីខ្ញុំ', 'About me') }}</label><textarea id="p-bio" v-model="form.bio" rows="3" maxlength="500" :class="field"></textarea><p v-if="wrong('bio')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('bio') }}</p></div>
          </div>
          <div class="mt-7 flex flex-wrap gap-3"><button type="submit" :class="primary" :disabled="form.processing || !form.isDirty" data-save><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button><button type="button" :class="plain" :disabled="form.processing" @click="editing = false">{{ t('បោះបង់', 'Cancel') }}</button></div>
        </form>
      </section>

      <!-- Official -->
      <div v-else-if="tab === 'official'" class="mt-6 space-y-6" data-official>
        <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-8">
          <div class="flex items-center gap-4"><img :src="glyph('shield')" alt="" width="36" height="36" class="size-9 shrink-0" /><div><h2 class="text-[19px] font-medium leading-relaxed">{{ t('ព័ត៌មានផ្លូវការ', 'Official record') }}</h2><p :class="quiet">{{ t('មានតែការិយាល័យទេដែលអាចកែបាន។ បើខុស សូមស្នើកែ។', 'Only the office can change this. If something is wrong, ask for a correction.') }}</p></div></div>
          <ul class="mt-4 divide-y divide-(--d-line)"><li v-for="row in official" :key="row.key" class="flex flex-wrap items-center gap-x-6 gap-y-2 py-4" :data-field="row.key"><div class="min-w-0 flex-1 basis-52"><p class="text-[14px] leading-relaxed text-(color:--d-muted)">{{ row.name }}</p><p class="text-[16px] leading-relaxed [overflow-wrap:anywhere]" :class="!row.value && 'text-(color:--d-muted)'">{{ row.value || none }}</p></div><span v-if="waitsFor(row.key)" class="text-[14px] text-(color:--d-accent)">{{ stateName('pending') }}</span><button v-else type="button" :class="plain" :data-ask="row.key" @click="openAsk(row.key)">{{ row.value ? t('ស្នើកែ', 'Ask for a correction') : t('ស្នើបញ្ចូល', 'Ask to add it') }}</button></li></ul>
        </section>
        <section v-if="requests?.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-8" data-requests>
          <div class="flex items-center gap-4"><img :src="glyph('correction')" alt="" width="36" height="36" class="size-9 shrink-0" /><h2 class="text-[19px] font-medium leading-relaxed">{{ t('សំណើរបស់ខ្ញុំ', 'My requests') }}</h2></div>
          <ul class="mt-3 divide-y divide-(--d-line)"><li v-for="row in requests" :key="row.id" class="py-4" :data-request="row.id" :data-state="row.state"><div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-1"><p class="min-w-0 text-[16px] leading-relaxed [overflow-wrap:anywhere]">{{ fieldName(row.field) }}<template v-if="row.field !== 'id_card'"><span class="text-(color:--d-muted)"> · {{ row.from || none }} → </span>{{ row.to }}</template></p><p class="text-[14px]" :class="row.state === 'approved' ? 'text-(color:--d-done)' : row.state === 'rejected' ? bad : 'text-(color:--d-accent)'">{{ stateName(row.state) }}</p></div><p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ when(row.at) }}<template v-if="row.decided_at"> · {{ t('សម្រេចនៅ', 'Decided') }} {{ when(row.decided_at) }}</template></p><p v-if="row.answer" class="mt-2 rounded-xl bg-(--d-raised)/70 px-4 py-2.5 text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ row.answer }}</p><button v-if="row.state === 'pending' && row.field !== 'id_card'" type="button" class="-ml-2 mt-1 inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" data-withdraw @click="takeBack(row.id)"><Undo2 class="size-4" aria-hidden="true" />{{ t('ដកសំណើវិញ', 'Take back') }}</button></li></ul>
        </section>
      </div>

      <!-- Card -->
      <div v-else-if="tab === 'id-card'" class="mt-6" data-id-card>
        <Deferred data="card"><template #fallback><div role="status" class="grid gap-5 md:grid-cols-2"><span class="sr-only">{{ t('កំពុងផ្ទុក', 'Loading') }}</span><div v-for="i in 2" :key="i" class="aspect-[85.6/54] rounded-[16px] bg-(--d-raised)" aria-hidden="true"></div></div></template>
          <template v-if="card">
            <p v-if="card.state === 'lost'" class="mb-5 flex flex-wrap items-center gap-4 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 text-[15px] leading-relaxed" data-lost><img :src="glyph('card-lost')" alt="" width="36" height="36" class="size-9" /><span class="min-w-0 flex-1 basis-60">{{ card.asked ? t('កាតនេះត្រូវបានបិទ។ ការិយាល័យកំពុងពិនិត្យសំណើកាតថ្មី ហើយអ្នកនឹងទទួលការជូនដំណឹង។', 'This card is closed. The office is looking at your request for a new one and you will be notified.') : t('កាតនេះត្រូវបានបិទ។', 'This card is closed.') }}</span><button v-if="!card.asked" type="button" :class="primary" :disabled="working" @click="act('lost')">{{ t('ស្នើកាតថ្មី', 'Ask for a new card') }}</button></p>
            <StudentCard :person="student" :card="card" class="print-me" />
            <div v-if="card.state === 'active'" class="mt-6 flex flex-wrap gap-3"><button type="button" :class="primary" @click="print"><img :src="glyph('print-white')" alt="" width="22" height="22" class="size-5 shrink-0" />{{ t('បោះពុម្ព ឬរក្សាទុក PDF', 'Print or save as PDF') }}</button><button type="button" :class="plain" data-copy @click="copy"><Check v-if="copied" class="size-[22px] text-(color:--d-done)" aria-hidden="true" /><img v-else :src="glyph('link')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ copied ? t('បានចម្លង', 'Copied') : t('ចម្លងតំណពិនិត្យ', 'Copy the check link') }}</button><button type="button" :class="plain" data-new-code @click="confirming = 'code'"><img :src="glyph('qr')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('ប្តូរកូដ QR', 'Change the QR code') }}</button><button type="button" :class="plain" data-lost-card @click="confirming = 'lost'"><img :src="glyph('card-lost')" alt="" width="22" height="22" class="size-[22px] shrink-0" />{{ t('បាត់កាត', 'I lost my card') }}</button></div>
            <p class="mt-4 max-w-2xl" :class="quiet">{{ t('អ្នកស្កេនកូដ QR ឃើញតែឈ្មោះ លេខនិស្សិត ជំនាញ និងសុពលភាព។ លេខទូរស័ព្ទ អ៊ីមែល និងថ្ងៃកំណើតមិនបង្ហាញទេ។', 'Whoever scans the QR code sees only your name, student ID, program and the dates: never your phone, e-mail or birthday.') }}</p>
          </template>
        </Deferred>
      </div>

      <!-- Academic -->
      <section v-else-if="tab === 'academic'" class="mt-6 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-8" data-academic>
        <div class="flex flex-wrap items-center gap-4"><img :src="glyph('class')" alt="" width="36" height="36" class="size-9 shrink-0" /><h2 class="min-w-0 flex-1 text-[19px] font-medium leading-relaxed">{{ t('ព័ត៌មានសិក្សា', 'Academic information') }}</h2><Link href="/student/quizzes/scores" :class="plain">{{ t('មើលលទ្ធផល', 'See my results') }}</Link></div>
        <dl class="mt-6 grid gap-x-10 gap-y-6 sm:grid-cols-2 lg:grid-cols-3"><div v-for="row in academic" :key="row.name"><dt class="text-[14px] leading-relaxed text-(color:--d-muted)">{{ row.name }}</dt><dd class="mt-0.5 text-[16px] leading-relaxed" :class="!row.value && 'text-(color:--d-muted)'">{{ row.value || none }}</dd></div></dl>
      </section>

      <!-- History -->
      <Deferred v-else data="history"><template #fallback><RowsWait class="mt-6" /></template>
        <section class="mt-6 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-8" data-history>
          <div class="flex flex-wrap items-center gap-4"><img :src="glyph('history')" alt="" width="36" height="36" class="size-9 shrink-0" /><h2 class="min-w-0 flex-1 basis-40 text-[19px] font-medium leading-relaxed">{{ t('អ្វីដែលអ្នកបានធ្វើថ្មីៗ', 'What you did lately') }}</h2><a v-if="history?.length" href="/student/profile/history.csv" :class="plain" download><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក CSV', 'Download CSV') }}</a></div>
          <div v-if="kinds.length > 1" role="group" :aria-label="t('ប្រភេទ', 'Kind')" class="mt-4 flex flex-wrap gap-2"><button v-for="key in ['' as const, ...kinds]" :key="key" type="button" :aria-pressed="filter === key" class="h-10 cursor-pointer rounded-full border px-4 text-sm transition-colors" :class="filter === key ? 'border-(--d-ink) bg-(--d-raised)' : 'border-(--d-line) text-(color:--d-muted) hover:border-(--d-line-strong)'" @click="filter = key; limit = 12">{{ key ? t(KINDS[key][1], KINDS[key][2]) : t('ទាំងអស់', 'All') }}</button></div>
          <ul v-if="past.length" class="mt-3 divide-y divide-(--d-line)"><li v-for="row in past.slice(0, limit)" :key="row.id" class="flex items-center gap-4 py-3.5"><img :src="glyph(KINDS[row.kind][0])" alt="" width="30" height="30" class="size-[30px] shrink-0" /><span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ say(row.title) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ [say(row.course), when(row.at)].filter(Boolean).join(' · ') }}</span></span><span class="shrink-0 text-right text-[14px] leading-relaxed" :class="row.state === 'done' ? 'text-(color:--d-done)' : row.state === 'again' ? bad : 'text-(color:--d-muted)'">{{ pastState(row) }}<span v-if="row.note && row.kind !== 'certificate'" class="block text-[13px] tabular-nums text-(color:--d-muted)">{{ row.note }}</span></span></li></ul>
          <p v-else class="py-10 text-center" :class="quiet">{{ t('មិនទាន់មានអ្វីទេ។ មេរៀន កម្រងសំណួរ និងកិច្ចការរបស់អ្នកនឹងបង្ហាញនៅទីនេះ។', 'Nothing yet. Your lessons, quizzes and assignments appear here.') }}</p>
          <button v-if="past.length > limit" type="button" class="mt-3" :class="plain" @click="limit += 20">{{ t('បង្ហាញបន្ថែម', 'Show more') }}</button>
        </section>
      </Deferred>

      <PanelDialog :open="!!asking" :title="asking ? t(`ស្នើកែ៖ ${fieldName(asking)}`, `Correction: ${fieldName(asking)}`) : ''" :note="asking ? t(`ឥឡូវ៖ ${official.find(row => row.key === asking)?.value || none}`, `Now: ${official.find(row => row.key === asking)?.value || none}`) : ''" :image="glyph('correction')" @close="asking = null">
        <form id="ask-form" novalidate @submit.prevent="sendAsk">
          <label for="ask-value" :class="label">{{ t('ព័ត៌មានត្រឹមត្រូវ', 'The right information') }}</label>
          <select v-if="asking === 'major'" id="ask-value" v-model="ask.new_value" :class="field"><option value="" disabled>{{ majors ? t('ជ្រើសជំនាញ', 'Choose a program') : t('កំពុងផ្ទុក', 'Loading') }}</option><option v-for="row in majors" :key="row.id" :value="String(row.id)">{{ say(row.name) }}</option></select>
          <input v-else id="ask-value" v-model="ask.new_value" maxlength="120" autocomplete="off" :class="field" :aria-invalid="!!askWrong('new_value')" @input="ask.clearErrors('new_value')" />
          <p v-if="askWrong('new_value')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ askWrong('new_value') }}</p>
          <label for="ask-reason" class="mt-5" :class="label">{{ t('មូលហេតុ', 'Reason') }}</label><textarea id="ask-reason" v-model="ask.reason" rows="3" maxlength="500" :class="field" :placeholder="t('ឧទាហរណ៍៖ ឈ្មោះខុសពីអត្តសញ្ញាណប័ណ្ណ', 'For example: the name differs from my ID document')" :aria-invalid="!!askWrong('reason')" @input="ask.clearErrors('reason')"></textarea>
          <p v-if="askWrong('reason')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ askWrong('reason') }}</p>
        </form>
        <template #actions><button type="submit" form="ask-form" :class="primary" :disabled="ask.processing" data-send-ask><LoaderCircle v-if="ask.processing" class="size-4 animate-spin" aria-hidden="true" />{{ t('ផ្ញើទៅការិយាល័យ', 'Send to the office') }}</button><button type="button" :class="plain" @click="asking = null">{{ t('បោះបង់', 'Cancel') }}</button></template>
      </PanelDialog>
      <PanelDialog :open="!!confirming" :title="confirming === 'lost' ? t('រាយការណ៍ថាបាត់កាត?', 'Report the card as lost?') : t('ប្តូរកូដ QR?', 'Change the QR code?')" :image="glyph(confirming === 'code' ? 'qr' : 'card-lost')" @close="confirming = null">
        <p class="text-[15px] leading-relaxed">{{ confirming === 'lost' ? t('កាតនេះឈប់មានសុពលភាពភ្លាម ហើយការិយាល័យទទួលសំណើកាតថ្មី។ មានតែការិយាល័យទេដែលអាចបើកវិញបាន។', 'The card stops working at once and the office gets a request for a new one. Only the office can open it again.') : t('កូដ QR ចាស់ និងកាតដែលបានបោះពុម្ព ឈប់ដំណើរការភ្លាម។', 'The old QR code and printed cards stop working at once.') }}</p>
        <template #actions><button type="button" :class="primary" :disabled="working" data-confirm @click="act(confirming!)"><LoaderCircle v-if="working" class="size-4 animate-spin" aria-hidden="true" />{{ confirming === 'lost' ? t('បិទកាត និងស្នើកាតថ្មី', 'Close it and ask for a new one') : t('ប្តូរកូដ', 'Change it') }}</button><button type="button" :class="plain" @click="confirming = null">{{ t('បោះបង់', 'Cancel') }}</button></template>
      </PanelDialog>
    </div>
  </StudentLayout>
</template>

<style>
/* Only while the card is on the page: two cards of the real size, on one sheet. */
@media print {
  html:has([data-id-card] .print-me), body:has([data-id-card] .print-me) { height: 100vh !important; min-height: 0 !important; overflow: hidden !important; }
  body:has([data-id-card] .print-me) :is(*, *::before, *::after) { visibility: hidden !important; }
  body:has([data-id-card] .print-me) :is(.print-me, .print-me *) { visibility: visible !important; }
  body:has([data-id-card] .print-me) .print-me { position: fixed; inset: 12mm auto auto 12mm; display: flex; gap: 8mm; }
  body:has([data-id-card] .print-me) .print-me > section { width: 85.6mm; height: 54mm; border-radius: 3mm; }
}
</style>
