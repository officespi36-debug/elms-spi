<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Check, Copy, Download, LoaderCircle, MessageCircle, Search, Share2 } from 'lucide-vue-next'
import AwardSteps from '@/Components/Student/Awards/AwardSteps.vue'
import BadgeArt from '@/Components/Student/Awards/BadgeArt.vue'
import CertificateSheet from '@/Components/Student/Awards/CertificateSheet.vue'
import RowsWait from '@/Components/Student/Awards/RowsWait.vue'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import VerifyBox from '@/Components/Student/Awards/VerifyBox.vue'
import { needImage, needName, needValue, stateName, stepOf, type AwardRow, type Sheet, type Verified } from '@/Components/Student/Awards/awards'
import { BADGES, type Badge } from '@/Components/Student/Awards/badges'
import { bad, field } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t, when } from '@/Components/Student/Lab/work'
import { useLater } from '@/composables/useLater'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { request } from '@/lab/api'

type Tab = 'certificates' | 'eligibility' | 'badges' | 'verify'
const props = defineProps<{ tab: Tab; open: number | null; certificates: Sheet[]; courses?: AwardRow[]; badges?: Badge[] }>()
const { rows: allCourses, waiting: coursesWait } = useLater(() => props.courses)
const { rows: allBadges, waiting: badgesWait } = useLater(() => props.badges)

const tab = ref<Tab>(props.tab)
watch(() => props.tab, value => { tab.value = value })
const show = (key: Tab) => {
  tab.value = key
  window.history.replaceState(window.history.state, '', `${window.location.pathname}${key === 'certificates' ? '' : `?tab=${key}`}`)
}

const earned = computed(() => allBadges.value.filter(row => row.earned_at))
const badges = computed(() => [...earned.value, ...allBadges.value.filter(row => !row.earned_at).sort((a, b) => b.have / b.of - a.have / a.of)])
const ORDER = { returned: 0, ready: 1, nominated: 2, learning: 3, issued: 4, revoked: 5 }
const courses = computed(() => [...allCourses.value].sort((a, b) => ORDER[a.state] - ORDER[b.state] || a.left - b.left || b.progress - a.progress))
const nearest = computed(() => courses.value.find(row => !['issued', 'revoked'].includes(row.state)))
const tabs = computed<{ key: Tab; name: string; count?: string }[]>(() => [
  { key: 'certificates', name: t('វិញ្ញាបនបត្រ', 'Certificates'), count: String(props.certificates.length) },
  { key: 'eligibility', name: t('លក្ខខណ្ឌ', 'Eligibility'), count: coursesWait.value ? undefined : String(allCourses.value.length) },
  { key: 'badges', name: t('មេដាយ', 'Badges'), count: badgesWait.value ? undefined : `${earned.value.length}/${allBadges.value.length}` },
  { key: 'verify', name: t('ផ្ទៀងផ្ទាត់', 'Verification') },
])
const next = (row: AwardRow) => ({
  learning: t(`នៅសល់លក្ខខណ្ឌ ${row.left}។ បំពេញឲ្យគ្រប់ នោះគ្រូអាចស្នើវិញ្ញាបនបត្រឲ្យអ្នក។`, `${row.left} requirement${row.left === 1 ? '' : 's'} left. Meet them all and your teacher can nominate you.`),
  ready: t('អ្នកបានបំពេញលក្ខខណ្ឌគ្រប់ហើយ។ ឥឡូវរង់ចាំគ្រូស្នើ។', 'You have met every requirement. Your teacher nominates you next.'),
  returned: t('រដ្ឋបាលបានបញ្ជូនសំណើត្រឡប់ទៅគ្រូវិញ។', 'The school sent the nomination back to your teacher.'),
  nominated: t(`គ្រូបានស្នើនៅ ${when(row.nominated_at, false)}។ ឥឡូវរង់ចាំរដ្ឋបាលអនុម័ត។`, `Your teacher nominated you on ${when(row.nominated_at, false)}. The school decides next.`),
  issued: t('វិញ្ញាបនបត្ររបស់អ្នករួចរាល់ហើយ។', 'Your certificate is ready.'),
  revoked: t('វិញ្ញាបនបត្រនេះត្រូវបានដកហូត។ សូមទាក់ទងរដ្ឋបាល។', 'This certificate was revoked. Please contact the school.'),
})[row.state]

// ---- Preview
const openId = ref(props.open ?? 0)
watch(() => props.open, id => { if (id) openId.value = id })
const opened = computed(() => props.certificates.find(row => row.id === openId.value) ?? null)
const copied = ref(false)
watch(openId, () => { copied.value = false })
const canShare = typeof navigator !== 'undefined' && !!navigator.share
const copy = async () => {
  try { await navigator.clipboard.writeText(opened.value!.url); copied.value = true } catch { window.prompt(t('ចម្លងតំណនេះ', 'Copy this link'), opened.value!.url) }
}
const share = async () => {
  try { await navigator.share({ title: `${say(opened.value!.course)} · ${opened.value!.number}`, url: opened.value!.url }) } catch {}
}

// ---- Verification
const code = ref('')
const checking = ref(false)
const problem = ref('')
const result = ref<Verified | null>(null)
const verify = async () => {
  if (!code.value.trim() || checking.value) return
  checking.value = true
  problem.value = ''
  result.value = null
  try { result.value = await request<Verified>('/student/certificates/check', 'POST', { code: code.value.trim() }) } catch (e) { problem.value = (e as Error).message }
  checking.value = false
}
</script>

<template>
  <StudentLayout :title="t('សមិទ្ធផល និងវិញ្ញាបនបត្រ', 'Achievements & Certificates')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-awards>
      <header class="flex items-center gap-4 pb-5 pt-2">
        <img :src="glyph('certificate')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" />
        <div class="min-w-0"><h1 class="text-[26px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('សមិទ្ធផល និងវិញ្ញាបនបត្រ', 'Achievements & Certificates') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('គិតពីមេរៀន ពិន្ទុ និងកិច្ចការពិតរបស់អ្នក', 'Counted from your own lessons, scores and work') }}</p></div>
      </header>

      <div role="group" :aria-label="t('បង្ហាញ', 'Show')" class="flex gap-6 overflow-x-auto border-b border-(--d-line) [scrollbar-width:none] sm:gap-8"><button v-for="row in tabs" :key="row.key" type="button" :aria-pressed="tab === row.key" :data-tab="row.key" class="-mb-px h-12 shrink-0 cursor-pointer whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="show(row.key)">{{ row.name }} <span v-if="row.count" class="ml-0.5 tabular-nums" :class="tab === row.key && 'text-(color:--d-accent)'">{{ row.count }}</span></button></div>

      <!-- Certificates -->
      <template v-if="tab === 'certificates'">
        <ul v-if="certificates.length" class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3" data-certificates>
          <li v-for="row in certificates" :key="row.id" class="edge-light nav-motion relative flex min-w-0 flex-col rounded-[18px] border border-(--d-line) bg-(--d-panel) p-4" style="--edge: #8a5cf6">
            <CertificateSheet :sheet="row" class="rounded-lg" />
            <h2 class="edge-title mt-4 text-[17px] font-medium leading-relaxed line-clamp-2"><button type="button" class="card-link cursor-pointer text-left after:absolute after:inset-0 after:z-[2]" :data-open="row.id" @click="openId = row.id">{{ say(row.course) }}</button></h2>
            <p class="text-[13px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ row.number }} · {{ when(row.issued_at, false) }}</p>
            <p v-if="row.status === 'revoked'" class="mt-1 text-sm leading-relaxed" :class="bad">{{ t('ត្រូវបានដកហូត', 'Revoked') }}</p>
            <div v-else class="mt-4 flex gap-2.5"><a :href="`/certificate/download/${row.id}`" class="dash-solid relative z-[4] h-11 flex-1 px-4 text-sm" :data-download="row.id"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក PDF', 'Download PDF') }}</a></div>
          </li>
        </ul>
        <section v-else class="mt-6 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-4 py-10 sm:px-10 sm:py-14" data-none>
          <div class="text-center"><img :src="glyph('certificate')" alt="" width="64" height="64" class="mx-auto size-16" /><h2 class="mt-5 text-[22px] leading-relaxed">{{ t('អ្នកមិនទាន់មានវិញ្ញាបនបត្រទេ', 'You have no certificate yet') }}</h2><p class="mx-auto mt-1 max-w-xl text-balance text-[15px] leading-relaxed text-(color:--d-muted)">{{ coursesWait ? t('កំពុងគណនាលក្ខខណ្ឌរបស់អ្នក', 'Counting your requirements') : nearest ? t(`ជិតបំផុត៖ ${say(nearest.course)}។ ${next(nearest)}`, `Closest: ${say(nearest.course)}. ${next(nearest)}`) : t('ចុះឈ្មោះវគ្គសិក្សា ដើម្បីចាប់ផ្តើម។', 'Enrol in a course to begin.') }}</p></div>
          <div class="mx-auto mt-9 max-w-3xl"><AwardSteps :at="nearest ? stepOf(nearest.state) : 0" /></div>
          <p v-if="!coursesWait" class="mt-9 text-center"><button v-if="nearest" type="button" class="dash-solid h-11 cursor-pointer px-6 text-sm" @click="show('eligibility')">{{ t('មើលលក្ខខណ្ឌ', 'See the requirements') }}</button><Link v-else href="/student/browse" class="dash-solid h-11 px-6 text-sm">{{ t('រកវគ្គសិក្សា', 'Find a course') }}</Link></p>
        </section>
      </template>

      <!-- Eligibility -->
      <template v-else-if="tab === 'eligibility'">
        <RowsWait v-if="coursesWait" class="mt-6" />
        <ul v-else-if="courses.length" class="mt-6 space-y-5" data-eligibility>
          <li v-for="row in courses" :key="row.course_id" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7" :data-course="row.course_id" :data-state="row.state">
            <div class="flex flex-wrap items-start justify-between gap-x-8 gap-y-2"><div class="min-w-0"><h2 class="text-[19px] font-medium leading-relaxed">{{ say(row.course) }}</h2><p class="text-[14px] leading-relaxed text-(color:--d-muted)">{{ say(row.teacher) || t('មិនទាន់មានគ្រូ', 'No teacher yet') }}</p></div><p class="text-[15px] leading-relaxed" :class="row.state === 'issued' ? 'text-(color:--d-done)' : ['returned', 'revoked'].includes(row.state) ? bad : 'text-(color:--d-accent)'">{{ stateName(row.state) }}</p></div>
            <div class="mt-6"><AwardSteps :at="stepOf(row.state)" /></div>
            <ul v-if="row.state !== 'issued'" class="mt-7 grid gap-x-8 gap-y-4 border-t border-(--d-line) pt-5 sm:grid-cols-2" :class="row.needs.length > 2 && 'xl:grid-cols-4'">
              <li v-for="need in row.needs" :key="need.key" class="min-w-0" :data-need="need.key">
                <p class="flex items-center justify-between gap-3 text-[15px] leading-relaxed"><span class="flex min-w-0 items-center gap-2.5"><img :src="glyph(needImage(need.key))" alt="" width="24" height="24" class="size-6 shrink-0" />{{ needName(need.key) }}<Check v-if="need.done" class="size-4 shrink-0 text-(color:--d-done)" :stroke-width="2.6" :aria-label="t('រួចរាល់', 'Done')" /></span><span class="shrink-0 text-[13px] tabular-nums text-(color:--d-muted)">{{ needValue(need) }}</span></p>
                <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true"><span class="block h-full rounded-full" :class="need.done ? 'bg-(--d-done)' : 'bg-(--d-accent-fill)'" :style="{ width: `${need.of ? Math.min(100, (need.have / need.of) * 100) : 0}%` }"></span></span>
              </li>
            </ul>
            <p v-if="row.answer" class="mt-5 rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[15px] leading-relaxed [overflow-wrap:anywhere]"><span class="block text-[13px] text-(color:--d-muted)">{{ t('មូលហេតុពីរដ្ឋបាល', 'Reason from the school') }}</span>{{ row.answer }}</p>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-4"><p class="min-w-0 flex-1 basis-64 text-[15px] leading-relaxed text-(color:--d-muted)">{{ next(row) }}</p>
              <button v-if="row.certificate_id && row.state === 'issued'" type="button" class="dash-solid h-11 cursor-pointer px-5 text-sm" @click="openId = row.certificate_id">{{ t('មើលវិញ្ញាបនបត្រ', 'View certificate') }}</button>
              <Link v-else-if="row.state === 'learning'" :href="`/student/courses/${row.course_id}/overview`" class="dash-solid h-11 px-5 text-sm">{{ t('បន្តរៀន', 'Continue the course') }}<ArrowRight class="size-4" aria-hidden="true" /></Link>
              <Link v-else-if="row.teacher_id && ['ready', 'returned'].includes(row.state)" :href="`/student/messages?with=${row.teacher_id}`" class="dash-outline h-11 px-5 text-sm" data-ask><MessageCircle class="size-4" aria-hidden="true" />{{ t('ផ្ញើសារទៅគ្រូ', 'Message the teacher') }}</Link>
            </div>
          </li>
        </ul>
        <section v-else class="mt-6 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-5 py-14 text-center"><p class="text-lg leading-relaxed">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សា', 'You have no course yet') }}</p><Link href="/student/browse" class="dash-solid mt-5 h-11 px-6 text-sm">{{ t('រកវគ្គសិក្សា', 'Find a course') }}</Link></section>
      </template>

      <!-- Badges -->
      <RowsWait v-else-if="tab === 'badges' && badgesWait" kind="cards" class="mt-6" />
      <ul v-else-if="tab === 'badges'" class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4 xl:grid-cols-5" data-badges>
        <li v-for="row in badges" :key="row.key" class="flex min-w-0" :data-badge="row.key" :data-earned="!!row.earned_at">
          <component :is="row.earned_at ? 'div' : Link" v-bind="row.earned_at ? {} : { href: BADGES[row.key].href }" class="relative flex w-full min-w-0 flex-col items-center rounded-[18px] border border-(--d-line) bg-(--d-panel) px-3 py-6 text-center sm:px-5" :class="!row.earned_at && 'edge-light nav-motion'" :style="{ '--edge': BADGES[row.key].from }">
            <BadgeArt :name="row.key" :earned="!!row.earned_at" class="w-20 sm:w-24" />
            <h2 class="edge-title mt-4 text-[15px] font-medium leading-relaxed sm:text-[16px]">{{ say(BADGES[row.key].name) }}</h2>
            <p class="mb-3 text-[13px] leading-relaxed text-(color:--d-muted)">{{ say(BADGES[row.key].how) }}</p>
            <p v-if="row.earned_at" class="mt-auto text-[13px] leading-relaxed text-(color:--d-done)">{{ t('ទទួលបាន', 'Earned') }} {{ when(row.earned_at, false) }}</p>
            <div v-else class="mt-auto w-full max-w-36"><span class="block h-1.5 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true"><span class="block h-full rounded-full bg-(--d-accent-fill)" :style="{ width: `${(row.have / row.of) * 100}%` }"></span></span><span class="mt-1.5 block text-[13px] tabular-nums text-(color:--d-muted)">{{ row.have }}/{{ row.of }}</span></div>
          </component>
        </li>
      </ul>

      <!-- Verification -->
      <div v-else class="mt-6 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]" data-verify>
        <form class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7" @submit.prevent="verify">
          <h2 class="text-xl leading-relaxed">{{ t('ពិនិត្យថាវិញ្ញាបនបត្រពិតឬអត់', 'Check that a certificate is genuine') }}</h2>
          <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សរសេរលេខ ឬបិទតំណពីវិញ្ញាបនបត្រ។ អ្នកក្រៅសាលាអាចស្កេន QR លើវិញ្ញាបនបត្រ ដោយមិនបាច់ចូលគណនី។', 'Type the number or paste the link. Anyone outside the school can scan the QR code on the certificate, without an account.') }}</p>
          <label for="verify-code" class="mb-1.5 mt-5 block text-[14px] text-(color:--d-muted)">{{ t('លេខវិញ្ញាបនបត្រ', 'Certificate number') }}</label>
          <input id="verify-code" v-model="code" :class="field" maxlength="300" placeholder="ELMS-2026-000012" autocomplete="off" spellcheck="false" />
          <p v-if="problem" role="alert" class="mt-2.5 text-sm leading-relaxed" :class="bad">{{ problem }}</p>
          <div class="mt-4 flex flex-wrap gap-2.5"><button type="submit" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-60" :disabled="checking || !code.trim()" data-check><LoaderCircle v-if="checking" class="size-4 animate-spin" aria-hidden="true" /><Search v-else class="size-4" aria-hidden="true" />{{ t('ពិនិត្យ', 'Check') }}</button><button v-for="row in certificates.slice(0, 1)" :key="row.id" type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" @click="code = row.number; verify()">{{ t('ពិនិត្យរបស់ខ្ញុំ', 'Check mine') }}</button></div>
        </form>
        <VerifyBox v-if="result" :result="result" />
      </div>
    </div>

    <PanelDialog :open="!!opened" wide :title="opened ? say(opened.course) : ''" :note="opened ? `${opened.number} · ${when(opened.issued_at, false)}` : ''" :image="glyph('certificate')" @close="openId = 0">
      <template v-if="opened">
        <CertificateSheet :sheet="opened" class="rounded-lg border border-(--d-line)" />
        <p v-if="opened.status === 'revoked'" class="mt-4 text-[15px] leading-relaxed" :class="bad">{{ t('វិញ្ញាបនបត្រនេះត្រូវបានដកហូត', 'This certificate was revoked') }}{{ opened.reason ? ` — ${opened.reason}` : '' }}</p>
        <p v-else class="mt-4 text-[14px] leading-relaxed text-(color:--d-muted)">{{ t(`ត្រូវបានពិនិត្យ ${opened.checks} ដង · ទាញយក ${opened.downloads} ដង`, `Checked ${opened.checks} times · downloaded ${opened.downloads} times`) }}</p>
      </template>
      <template v-if="opened?.status === 'valid'" #actions>
        <a :href="`/certificate/download/${opened.id}`" class="dash-solid h-11 px-6 text-sm" data-autofocus><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក PDF', 'Download PDF') }}</a>
        <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" data-copy @click="copy"><Check v-if="copied" class="size-4 text-(color:--d-done)" aria-hidden="true" /><Copy v-else class="size-4" aria-hidden="true" />{{ copied ? t('បានចម្លង', 'Copied') : t('ចម្លងតំណផ្ទៀងផ្ទាត់', 'Copy verification link') }}</button>
        <button v-if="canShare" type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" @click="share"><Share2 class="size-4" aria-hidden="true" />{{ t('ចែករំលែក', 'Share') }}</button>
      </template>
    </PanelDialog>
  </StudentLayout>
</template>
