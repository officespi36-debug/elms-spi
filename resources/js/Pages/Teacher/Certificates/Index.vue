<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Check, LoaderCircle, MessageCircle, Send } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import RowsWait from '@/Components/Student/Awards/RowsWait.vue'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { needImage, needName, needValue, stateName, type AwardRow, type AwardState } from '@/Components/Student/Awards/awards'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when } from '@/Components/Student/Lab/work'
import { useLater } from '@/composables/useLater'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import { ownWords } from '@/lab/api'

const props = defineProps<{ rows?: AwardRow[] }>()
const { rows: all, waiting } = useLater(() => props.rows)

type Tab = 'ready' | 'nominated' | 'issued' | 'learning'
const OF: Record<Tab, AwardState[]> = { ready: ['ready', 'returned'], nominated: ['nominated'], issued: ['issued', 'revoked'], learning: ['learning'] }
const tab = ref<Tab>('ready')
const course = ref(0)
const inTab = (key: Tab) => all.value.filter(row => OF[key].includes(row.state) && (!course.value || row.course_id === course.value))
const tabs = computed(() => [
  { key: 'ready' as const, name: t('អាចស្នើបាន', 'Ready to nominate') }, { key: 'nominated' as const, name: t('រង់ចាំរដ្ឋបាល', 'Waiting for approval') },
  { key: 'issued' as const, name: t('បានចេញ', 'Issued') }, { key: 'learning' as const, name: t('មិនទាន់គ្រប់លក្ខខណ្ឌ', 'Not ready yet') },
].map(row => ({ ...row, count: inTab(row.key).length })))
const courses = computed(() => [...new Map(all.value.map(row => [row.course_id, row.course])).entries()])
const groups = computed(() => {
  const rows = inTab(tab.value).sort((a, b) => a.left - b.left || b.progress - a.progress)
  return courses.value.map(([id, name]) => ({ id, name, rows: rows.filter(row => row.course_id === id) })).filter(group => group.rows.length)
})

const chosen = reactive<Record<string, boolean>>({})
const keyOf = (row: AwardRow) => `${row.course_id}:${row.student_id}`
const picked = (rows: AwardRow[]) => rows.filter(row => chosen[keyOf(row)])
const toggleAll = (rows: AwardRow[]) => { const on = picked(rows).length < rows.length; rows.forEach(row => { chosen[keyOf(row)] = on }) }

const asking = ref<{ id: number; rows: AwardRow[] } | null>(null)
const note = ref('')
const busy = ref('')
const problem = ref('')
const said = ref('')
const after = (page: any) => { const flash = page.props.flash ?? {}; said.value = flash.success ? ownWords(flash.success, isKm()) : ''; problem.value = flash.error ? ownWords(flash.error, isKm()) : '' }
const ask = (id: number, rows: AwardRow[]) => { asking.value = { id, rows }; note.value = ''; problem.value = '' }
const nominate = () => {
  if (!asking.value) return
  busy.value = 'nominate'
  router.post(`/teacher/certificates/${asking.value.id}`, { students: asking.value.rows.map(row => row.student_id), note: note.value }, {
    preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' }, onFinish: () => { busy.value = '' },
    onSuccess: page => { asking.value?.rows.forEach(row => { delete chosen[keyOf(row)] }); asking.value = null; after(page) },
    onError: errors => { problem.value = ownWords(String(Object.values(errors)[0]), isKm()) },
  })
}
const withdraw = (row: AwardRow) => {
  busy.value = keyOf(row)
  router.delete(`/teacher/certificates/${row.course_id}/${row.student_id}`, { preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' }, onSuccess: after, onFinish: () => { busy.value = '' } })
}
</script>

<template>
  <TeacherLayout :title="t('វិញ្ញាបនបត្រ', 'Certificates')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-teacher-certificates>
      <header class="flex flex-wrap items-center justify-between gap-4 pb-5">
        <div class="flex min-w-0 items-center gap-4"><img :src="glyph('certificate')" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" /><div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('វិញ្ញាបនបត្រ', 'Certificates') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ស្នើនិស្សិតដែលបំពេញលក្ខខណ្ឌ។ រដ្ឋបាលអនុម័ត រួចវិញ្ញាបនបត្រចេញ។', 'Nominate students who met the requirements. The school approves, then the certificate is issued.') }}</p></div></div>
        <div v-if="courses.length > 1" class="w-full sm:w-80"><label for="cert-course" class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</label><select id="cert-course" v-model="course" :class="field"><option :value="0">{{ t('គ្រប់វគ្គសិក្សា', 'All courses') }}</option><option v-for="[id, name] in courses" :key="id" :value="id">{{ say(name) }}</option></select></div>
      </header>

      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="tab = row.key">{{ row.name }} <span v-if="!waiting" class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>
      <p v-if="problem && !asking" role="alert" class="mt-4 text-sm leading-relaxed" :class="bad">{{ problem }}</p>
      <p v-else-if="said" role="status" class="sr-only" data-said>{{ said }}</p>

      <section v-for="group in groups" :key="group.id" class="mt-5 min-w-0 rounded-[18px] border border-(--d-line) bg-(--d-panel) p-3 sm:p-4" :data-course="group.id">
        <div class="flex flex-wrap items-center justify-between gap-3 px-3 py-1.5"><h2 class="min-w-0 text-lg font-medium leading-relaxed">{{ say(group.name) }}</h2>
          <div v-if="tab === 'ready'" class="flex flex-wrap gap-2.5"><button type="button" class="dash-outline h-10 cursor-pointer px-4 text-sm" @click="toggleAll(group.rows)">{{ picked(group.rows).length < group.rows.length ? t('ជ្រើសទាំងអស់', 'Select all') : t('ឈប់ជ្រើស', 'Clear') }}</button><button type="button" class="dash-solid h-10 cursor-pointer px-4 text-sm disabled:cursor-default disabled:opacity-50" :disabled="!picked(group.rows).length" data-nominate @click="ask(group.id, picked(group.rows))"><Send class="size-4" aria-hidden="true" />{{ t(`ស្នើ ${picked(group.rows).length} នាក់`, `Nominate ${picked(group.rows).length}`) }}</button></div>
        </div>
        <ul class="mt-1 divide-y divide-(--d-line)">
          <li v-for="row in group.rows" :key="row.student_id" class="flex min-w-0 flex-wrap items-center gap-x-5 gap-y-3 px-3 py-4" :data-student="row.student_id">
            <label class="flex min-w-0 flex-1 basis-56 items-center gap-3.5" :class="tab === 'ready' && 'cursor-pointer'"><input v-if="tab === 'ready'" v-model="chosen[keyOf(row)]" type="checkbox" class="size-5 shrink-0 accent-(--d-accent-fill)" /><PersonAvatar :name="row.student.en" class="size-10" /><span class="min-w-0"><span class="block truncate text-[15px] font-medium leading-relaxed">{{ say(row.student) }}</span><span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [row.code, row.state === 'nominated' ? t(`ស្នើ ${when(row.nominated_at, false)}`, `nominated ${when(row.nominated_at, false)}`) : stateName(row.state)].filter(Boolean).join(' · ') }}</span></span></label>
            <ul class="flex min-w-0 flex-[2] basis-72 flex-wrap gap-x-5 gap-y-1.5 text-[13px] leading-relaxed"><li v-for="need in row.needs" :key="need.key" class="flex items-center gap-1.5" :class="need.done ? 'text-(color:--d-ink)' : 'text-(color:--d-muted)'"><Check v-if="need.done" class="size-4 text-(color:--d-done)" :stroke-width="2.6" :aria-label="t('រួចរាល់', 'Done')" /><img v-else :src="glyph(needImage(need.key))" alt="" width="18" height="18" class="size-[18px]" />{{ needName(need.key) }} <span class="tabular-nums">{{ needValue(need) }}</span></li></ul>
            <button v-if="row.state === 'nominated'" type="button" class="dash-outline h-10 cursor-pointer px-4 text-sm disabled:opacity-60" :disabled="!!busy" data-withdraw @click="withdraw(row)"><LoaderCircle v-if="busy === keyOf(row)" class="size-4 animate-spin" aria-hidden="true" />{{ t('ដកសំណើ', 'Withdraw') }}</button>
            <Link v-else-if="row.state === 'learning'" :href="`/teacher/messages?with=${row.student_id}`" class="dash-outline h-10 px-4 text-sm"><MessageCircle class="size-4" aria-hidden="true" />{{ t('ផ្ញើសារ', 'Message') }}</Link>
            <p v-if="row.answer" class="basis-full rounded-xl bg-(--d-raised)/60 px-4 py-2.5 text-[14px] leading-relaxed [overflow-wrap:anywhere]"><span class="text-(color:--d-muted)">{{ t('រដ្ឋបាលបញ្ជូនត្រឡប់៖', 'Sent back by the school:') }}</span> {{ row.answer }}</p>
          </li>
        </ul>
      </section>
      <RowsWait v-if="waiting" class="mt-5" />
      <section v-else-if="!groups.length" class="mt-5 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-6 py-14 text-center" data-none><img :src="glyph('certificate')" alt="" width="56" height="56" class="mx-auto size-14" /><p class="mt-4 text-[17px] leading-relaxed">{{ all.length ? (tab === 'ready' ? t('មិនទាន់មាននិស្សិតបំពេញលក្ខខណ្ឌគ្រប់ទេ', 'No student has met every requirement yet') : t('មិនមាននិស្សិតនៅទីនេះទេ', 'No students here')) : t('វគ្គរបស់អ្នកមិនទាន់មាននិស្សិត', 'Your courses have no students yet') }}</p><button v-if="all.length && tab === 'ready'" type="button" class="dash-outline mt-5 h-11 cursor-pointer px-5 text-sm" @click="tab = 'learning'">{{ t('មើលអ្វីដែលនៅខ្វះ', 'See what is missing') }}</button></section>
    
      <PanelDialog :open="!!asking" :title="t(`ស្នើវិញ្ញាបនបត្រ ${asking?.rows.length ?? 0} នាក់`, `Nominate ${asking?.rows.length ?? 0} for a certificate`)" :note="asking ? say(asking.rows[0]?.course) : ''" :image="glyph('certificate')" @close="asking = null">
        <ul v-if="asking" class="divide-y divide-(--d-line)"><li v-for="row in asking.rows" :key="row.student_id" class="flex justify-between gap-4 py-2.5 text-[15px] leading-relaxed"><span class="min-w-0 truncate">{{ say(row.student) }}</span><span class="shrink-0 tabular-nums text-(color:--d-muted)">{{ row.average === null ? '' : `${row.average}%` }}</span></li></ul>
        <label for="cert-note" class="mb-1.5 mt-4 block text-[14px] text-(color:--d-muted)">{{ t('ចំណាំទៅរដ្ឋបាល (មិនចាំបាច់)', 'Note to the school (optional)') }}</label><textarea id="cert-note" v-model="note" rows="3" maxlength="500" :class="field"></textarea>
        <p v-if="problem" role="alert" class="mt-2.5 text-sm leading-relaxed" :class="bad">{{ problem }}</p>
        <template #actions><button type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="!!busy" data-confirm @click="nominate"><LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" /><Send v-else class="size-4" aria-hidden="true" />{{ t('ផ្ញើទៅរដ្ឋបាល', 'Send to the school') }}</button></template>
      </PanelDialog>
    </div>
  </TeacherLayout>
</template>
