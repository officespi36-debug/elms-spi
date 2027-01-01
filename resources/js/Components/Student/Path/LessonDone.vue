<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowRight, X } from 'lucide-vue-next'
import { glyph, t, when } from '@/Components/Student/Lab/work'
import { useDialog } from '@/composables/useDialog'
import { request } from '@/lab/api'
import { play } from '@/sound'
import DoneMark from './DoneMark.vue'
import PathSteps from './PathSteps.vue'
import PathWork from './PathWork.vue'
import type { CoursePath } from './path'

// The moment a lesson ends: what was done and the next lesson. After the last lesson: the whole course and what the certificate still asks for.
const props = defineProps<{
  open: boolean
  courseId: number | string
  course: string
  lesson: string
  number: number
  done: number
  total: number
  finished: boolean
  next: { title: string; href: string } | null
  work: { title: string; href: string } | null
}>()
const emit = defineEmits<{ close: [] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => props.open), panel, () => emit('close'))

watch(() => props.open, open => { if (open) play(props.finished ? 'welcome' : 'done', props.finished ? 'course' : 'lesson') })
const path = ref<CoursePath | null>(null)
const failed = ref(false)
const load = async () => {
  failed.value = false
  try { path.value = await request<CoursePath>(`/student/courses/${props.courseId}/path`) } catch { failed.value = true }
}
const leaving = ref(false)
watch(() => props.open, open => {
  leaving.value = false
  if (open && props.finished) load()
  if (open && props.next) router.prefetch(props.next.href, { method: 'get' }, { cacheFor: '1m' })
})

const left = computed(() => Math.max(0, props.total - props.done))
const pieces = computed(() => (props.total <= 24 ? props.total : 0))
const undone = computed(() => path.value?.work.filter(item => !item.passed) ?? [])
// Work that is handed in waits for the teacher, so it is not the next thing to do.
const first = computed(() => undone.value.find(item => item.state !== 'waiting'))
const days = computed(() => {
  if (!path.value?.started_at || !path.value.finished_at) return 0
  return Math.max(1, Math.ceil((Date.parse(path.value.finished_at) - Date.parse(path.value.started_at)) / 86400000))
})
const rest = computed(() => {
  const p = path.value
  if (!p) return ''
  if (p.state === 'issued') return t('វិញ្ញាបនបត្ររបស់អ្នករួចរាល់ហើយ។', 'Your certificate is ready.')
  if (p.state === 'nominated') return t('គ្រូបានស្នើហើយ។ ឥឡូវរង់ចាំរដ្ឋបាលអនុម័ត។', 'Your teacher nominated you. The school decides next.')
  if (first.value) return t(`នៅសល់កិច្ចការ ${undone.value.length} ទៀត មុនគ្រូស្នើវិញ្ញាបនបត្រឲ្យអ្នក។`, `${undone.value.length} more to pass before your teacher can nominate you.`)
  if (undone.value.length) return t('អ្នកបានប្រគល់កិច្ចការគ្រប់ហើយ។ ឥឡូវរង់ចាំគ្រូដាក់ពិន្ទុ។', 'Everything is handed in. Your teacher marks it next.')
  if (p.needs.some(need => !need.done)) return t(`មធ្យមភាគត្រូវបានចាប់ពី ${p.pass_mark}%។`, `Your average must reach ${p.pass_mark}%.`)
  return t('អ្នកបំពេញលក្ខខណ្ឌគ្រប់ហើយ។ ឥឡូវរង់ចាំគ្រូស្នើ។', 'You have met every requirement. Your teacher nominates you next.')
})
// Paper pieces on both sides of the title: they fall into place, or simply lie there when motion is switched off.
const COLORS = ['var(--d-accent-fill)', 'var(--d-done)', '#f5b301', '#3d8bfd']
const paper = Array.from({ length: 36 }, (_, i) => ({
  low: i % 18 > 8,
  style: {
    [i < 18 ? 'left' : 'right']: `${(i * 7 + 2) % 13}%`, top: `${(i < 18 ? 3 : 14) + (i % 18) * 4.7}%`, width: i % 3 ? '7px' : '9px', height: i % 3 ? '13px' : '9px', background: COLORS[i % 4],
    borderRadius: i % 3 ? '2px' : '50%', '--turn': `${(i * 67) % 180}deg`, animationDelay: `${(i % 9) * 0.09}s`,
  },
}))
</script>

<template>
  <div v-if="open" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/70 sm:items-center sm:p-6 notranslate" translate="no" @click.self="emit('close')">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="done-title" class="rise nav-motion relative flex max-h-[94dvh] w-full flex-col overflow-hidden rounded-t-[24px] border border-(--d-line-strong) bg-(--d-panel) text-(color:--d-ink) outline-none sm:rounded-[24px]" :class="finished ? 'sm:max-w-[760px]' : 'sm:max-w-[520px]'" :data-done="finished ? 'course' : 'lesson'">
      <button type="button" class="absolute right-2.5 top-2.5 z-10 grid size-11 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>

      <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto">
        <div class="relative px-6 pb-6 pt-8 text-center" :class="finished && 'sm:pt-9'">
          <div v-if="finished" class="absolute inset-0 overflow-hidden" aria-hidden="true"><span v-for="(piece, i) in paper" :key="i" class="paper absolute" :class="piece.low && 'max-sm:hidden'" :style="piece.style"></span></div>
          <div class="relative">
            <DoneMark class="mx-auto" :big="finished" />
            <h2 id="done-title" class="mt-4 text-balance font-semibold leading-[1.6]" :class="finished ? 'text-[26px] sm:text-[30px]' : 'text-[22px] sm:text-2xl'">{{ finished ? t('អបអរសាទរ! អ្នករៀនចប់វគ្គនេះហើយ', 'Congratulations! You finished the course') : t(`រៀនចប់មេរៀនទី ${number} ហើយ`, `Lesson ${number} is done`) }}</h2>
            <p class="mx-auto mt-1 max-w-[46ch] text-[15px] leading-relaxed text-(color:--d-muted)">{{ finished ? course : lesson }}</p>
            <template v-if="!finished">
              <div class="mt-6 flex gap-1.5" aria-hidden="true">
                <template v-if="pieces"><span v-for="n in pieces" :key="n" class="h-2 flex-1 overflow-hidden rounded-full bg-(--d-line-strong)/60"><span v-if="n <= done" class="block h-full rounded-full bg-(--d-done)" :class="n === done && 'grow nav-motion'"></span></span></template>
                <span v-else class="h-2 flex-1 overflow-hidden rounded-full bg-(--d-line-strong)/60"><span class="grow nav-motion block h-full rounded-full bg-(--d-done)" :style="{ width: `${(done / total) * 100}%` }"></span></span>
              </div>
              <p class="mt-2.5 text-[15px] leading-relaxed tabular-nums">{{ t(`ចប់ ${done} នៃ ${total} មេរៀន`, `${done} of ${total} lessons done`) }}<span class="text-(color:--d-muted)">{{ left ? t(`, នៅសល់ ${left} ទៀត`, `, ${left} to go`) : '' }}</span></p>
            </template>
            <p v-else class="mt-3 flex flex-wrap justify-center gap-x-6 gap-y-1 text-[15px] leading-relaxed tabular-nums">
              <span>{{ t(`${total} មេរៀន`, `${total} lesson${total === 1 ? '' : 's'}`) }}</span>
              <span v-if="days">{{ t(`រៀនក្នុងរយៈពេល ${days} ថ្ងៃ`, `in ${days} day${days === 1 ? '' : 's'}`) }}</span>
              <span v-if="path?.finished_at">{{ t(`ចប់នៅ ${when(path.finished_at, false)}`, `finished ${when(path.finished_at, false)}`) }}</span>
            </p>
          </div>
        </div>

        <div v-if="finished" class="border-t border-(--d-line) px-5 py-6 sm:px-8" aria-live="polite">
          <h3 class="text-lg font-medium leading-relaxed">{{ t('ផ្លូវទៅវិញ្ញាបនបត្រ', 'The way to your certificate') }}</h3>
          <template v-if="path">
            <p class="mb-5 mt-0.5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ rest }}</p>
            <PathSteps :path="path" />
            <PathWork v-if="undone.length" class="-mx-4 mt-5" :items="undone" open />
          </template>
          <p v-else-if="failed" class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ផ្ទុកលក្ខខណ្ឌមិនបាន។', 'The requirements could not be loaded.') }} <button type="button" class="min-h-11 cursor-pointer font-medium text-(color:--d-accent) underline underline-offset-4" @click="load">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></p>
          <div v-else class="mt-4 h-[92px] animate-pulse rounded-[16px] bg-(--d-raised)" role="status"><span class="sr-only">{{ t('កំពុងផ្ទុក', 'Loading') }}</span></div>
        </div>
        <Link v-else-if="work" :href="work.href" class="mx-6 mb-6 flex min-h-[52px] items-center gap-3.5 rounded-[16px] border border-(--d-line-strong) px-4 py-2.5 text-[15px] leading-relaxed hover:bg-(--d-raised)">
          <img :src="glyph('quiz')" alt="" width="22" height="22" class="size-[22px] shrink-0" /><span class="min-w-0 flex-1">{{ work.title }}<span class="block text-sm text-(color:--d-muted)">{{ t('កិច្ចការរបស់មេរៀននេះ', 'Work of this lesson') }}</span></span><ArrowRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
        </Link>
      </div>

      <div class="grid gap-2.5 border-t border-(--d-line) px-5 pb-5 pt-4 sm:px-6">
        <template v-if="!finished">
          <p v-if="next" class="text-center text-[15px] leading-relaxed"><span class="text-(color:--d-muted)">{{ t('មេរៀនបន្ទាប់៖', 'Next lesson:') }}</span> {{ next.title }}</p>
          <Link :href="next?.href ?? `/student/courses/${courseId}/overview`" data-autofocus class="dash-solid h-12 text-base" :aria-busy="leaving" @click="leaving = true">{{ leaving ? t('កំពុងបើក...', 'Opening...') : next ? t('រៀនមេរៀនបន្ទាប់', 'Study the next lesson') : t('មើលមេរៀនដែលនៅសល់', 'See the lessons left') }}<ArrowRight v-if="!leaving" class="size-[18px]" aria-hidden="true" /></Link>
          <button type="button" class="dash-outline h-11 cursor-pointer text-[15px]" @click="emit('close')">{{ t('នៅមេរៀននេះសិន', 'Stay on this lesson') }}</button>
        </template>
        <div v-else class="flex flex-col gap-2.5 sm:flex-row sm:justify-center">
          <Link v-if="first" :href="first.href" data-autofocus class="dash-solid h-12 px-7 text-base">{{ t('ធ្វើកិច្ចការបន្ទាប់', 'Do the next task') }}<ArrowRight class="size-[18px]" aria-hidden="true" /></Link>
          <Link v-else :href="path?.state === 'issued' ? '/student/certificates/my-certificates' : '/student/certificates/my-certificates?tab=eligibility'" data-autofocus class="dash-solid h-12 px-7 text-base">{{ path?.state === 'issued' ? t('មើលវិញ្ញាបនបត្រ', 'See the certificate') : t('មើលលក្ខខណ្ឌវិញ្ញាបនបត្រ', 'See the certificate requirements') }}</Link>
          <Link href="/student/my-courses/enrolled" class="dash-outline h-12 px-7 text-[15px]">{{ t('ទៅវគ្គរបស់ខ្ញុំ', 'Go to my courses') }}</Link>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.rise { animation: rise .28s ease-out; }
.grow { transform-origin: left; animation: grow .6s cubic-bezier(.3, 0, .2, 1) .75s backwards; }
.paper { transform: rotate(var(--turn)); animation: fall 1.5s cubic-bezier(.2, .6, .3, 1) backwards; }
@keyframes rise { from { opacity: 0; transform: translateY(14px); } }
@keyframes grow { from { transform: scaleX(0); } }
@keyframes fall { from { opacity: 0; transform: translateY(-340px) rotate(calc(var(--turn) - 400deg)); } }
</style>
