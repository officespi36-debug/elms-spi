<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { Check, LoaderCircle } from 'lucide-vue-next'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import { ownWords } from '@/lab/api'
import { i18n } from '@/Services/i18n'

interface Text { km: string; en: string }
interface Option extends Text { key: string; image: string; about: Text | null }
interface Step extends Text { key: string; help: Text; many: boolean; optional: boolean; options: Option[] }
type Answers = Record<string, string | string[] | null>
const props = defineProps<{ role: 'student' | 'teacher' | 'admin'; steps: Step[]; answers: Answers; answered: boolean; major: { name: string; name_kh: string | null } | null; person: { name: string; name_kh: string; photo: string | null; username?: string | null } | null }>()

const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const name = computed(() => (props.person ? t(props.person.name_kh, props.person.name) : ''))
const say = (text: Text) => t(text.km, text.en)

// Hours are drawn as a dial: the part of ten hours that is chosen, with the number inside.
const hours = (key: string) => (step.value.key === 'hours' ? Number(key) || 0 : 0)
const label = (option: Option) => (hours(option.key) ? say(option).replace(/^\d+\s*/, '') : say(option))
// The tiles always fill one row on a computer.
const width = computed(() => (step.value.options.length > 4 ? 'sm:w-[196px]' : 'sm:w-[228px]'))

// A question without anything to choose (no program is open yet) is not asked.
const steps = props.steps.filter(step => step.options.length)
const form = useForm<Answers>(Object.fromEntries(steps.map(step => {
  const known = step.options.map(option => option.key)
  const given = [props.answers[step.key] ?? []].flat().filter(key => known.includes(key))
  return [step.key, step.many ? given : given[0] ?? (known.length === 1 ? known[0] : null)]
})))
const at = ref(0)
const step = computed(() => steps[at.value])
const last = computed(() => at.value === steps.length - 1)
const isOn = (key: string) => [form[step.value.key] ?? []].flat().includes(key)
const answeredStep = computed(() => step.value.optional || [form[step.value.key] ?? []].flat().length > 0)
const heading = ref<HTMLElement | null>(null)
const go = async (to: number) => {
  at.value = to
  await nextTick()
  heading.value?.focus()
}
const next = () => {
  if (!answeredStep.value || form.processing) return
  if (!last.value) return go(at.value + 1)
  form.post('/welcome', {
    // Pages fetched ahead still hold the old program.
    onSuccess: () => router.flushAll(),
    onError: errors => { const wrong = steps.findIndex(row => errors[row.key]); if (wrong >= 0) go(wrong) },
  })
}
const leaving = ref(false)
const later = () => {
  leaving.value = true
  router.post('/welcome/later', {}, { onSuccess: () => router.flushAll(), onFinish: () => { leaving.value = false } })
}
const title = computed(() => ({
  student: t('រៀបចំការសិក្សារបស់អ្នក', 'Set up your learning'),
  teacher: t('រៀបចំការបង្រៀនរបស់អ្នក', 'Set up your teaching'),
  admin: t('រៀបចំស្ថាប័ន', 'Set up the school'),
})[props.role])
const setLanguage = (lang: 'km' | 'en') => { i18n.setLanguage(lang); i18n.chosen = true }
</script>

<template>
  <Head :title="title" />
  <div class="dashboard-shell round-ui flex min-h-screen flex-col bg-(--d-canvas) text-(color:--d-ink) notranslate" style="background-image: none" translate="no" data-welcome>
    <header class="mx-auto flex w-full max-w-[1100px] items-center justify-between gap-4 px-4 py-5 sm:px-6">
      <img :src="'/images/elms-logo.svg'" alt="E-LMS" width="52" height="52" class="size-[52px] shrink-0" />
      <div role="group" :aria-label="t('ភាសា', 'Language')" class="flex shrink-0 gap-1 rounded-full border border-(--d-line) bg-(--d-panel) p-1"><button v-for="row in [{ key: 'km' as const, name: 'ខ្មែរ' }, { key: 'en' as const, name: 'English' }]" :key="row.key" type="button" :aria-pressed="km === (row.key === 'km')" :data-lang="row.key" class="flex h-10 cursor-pointer items-center gap-2 rounded-full pl-2.5 pr-4 text-sm" :class="km === (row.key === 'km') ? 'bg-(--d-raised) text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="setLanguage(row.key)"><img :src="`/images/flags/${row.key}.svg`" alt="" class="size-5 rounded-full object-cover" />{{ row.name }}</button></div>
    </header>

    <main class="mx-auto flex w-full max-w-[1100px] flex-1 flex-col items-center justify-center px-4 pb-14 pt-2 sm:px-6">
      <p v-if="person" class="flex max-w-full items-center gap-3 text-[16px]" data-person><PersonAvatar :name="name" :src="person.photo" class="size-11" /><span class="min-w-0 [overflow-wrap:anywhere]">{{ t('សួស្តី', 'Hello') }} {{ name }}<span v-if="person.username" class="block text-[13px] text-(color:--d-muted)" data-username>@{{ person.username }}</span></span></p>
      <div class="mt-5 flex items-center gap-3 text-sm text-(color:--d-muted)">
        <div class="flex gap-1.5" aria-hidden="true"><span v-for="(row, index) in steps" :key="row.key" class="h-1.5 w-10 rounded-full" :class="index <= at ? 'bg-(--d-accent)' : 'bg-(--d-raised)'"></span></div>
        <p class="tabular-nums" aria-live="polite" data-step>{{ at + 1 }}/{{ steps.length }}</p>
      </div>

      <form class="mt-6 flex w-full flex-col items-center" @submit.prevent="next">
        <h1 ref="heading" tabindex="-1" class="text-center text-[24px] font-medium leading-[1.5] outline-none sm:text-[30px]">{{ say(step) }}</h1>
        <p class="mt-1 text-center text-[15px] leading-relaxed text-(color:--d-muted)">{{ say(step.help) }}</p>

        <fieldset class="mt-8 w-full min-w-0">
          <legend class="sr-only">{{ say(step) }}</legend>
          <div class="flex flex-wrap justify-center gap-3 sm:gap-4">
            <label v-for="option in step.options" :key="option.key" class="welcome-tile relative flex w-full cursor-pointer items-center gap-4 rounded-[24px] border bg-(--d-panel) px-4 py-3.5 sm:min-h-[212px] sm:flex-col sm:justify-start sm:px-4 sm:pb-5 sm:pt-9 sm:text-center" :class="[width, isOn(option.key) ? 'is-on border-(--d-accent)' : 'border-(--d-line) hover:border-(--d-line-strong)']" :data-option="option.key">
              <input v-model="form[step.key]" :type="step.many ? 'checkbox' : 'radio'" :name="step.key" :value="option.key" class="sr-only" @change="form.clearErrors(step.key)" />
              <svg v-if="hours(option.key)" viewBox="0 0 72 72" class="size-12 shrink-0 sm:size-[72px]" aria-hidden="true">
                <circle cx="36" cy="36" r="31" fill="none" stroke="var(--d-raised)" stroke-width="7" />
                <circle cx="36" cy="36" r="31" fill="none" stroke="var(--d-accent)" stroke-width="7" stroke-linecap="round" pathLength="10" :stroke-dasharray="`${Math.min(hours(option.key), 10)} 10`" transform="rotate(-90 36 36)" />
                <text x="36" y="45" text-anchor="middle" font-size="25" font-weight="600" fill="currentColor">{{ option.key }}</text>
              </svg>
              <img v-else :src="`/images/duo/${option.image}.svg`" alt="" width="72" height="72" class="size-12 shrink-0 sm:size-[72px]" />
              <span class="min-w-0 flex-1 sm:mt-1 sm:flex-none"><span class="block text-[16px] font-medium leading-relaxed"><span v-if="hours(option.key)" class="sr-only">{{ option.key }} </span>{{ label(option) }}</span><span v-if="option.about" class="block text-[13px] leading-[1.7] text-(color:--d-muted)">{{ say(option.about) }}</span></span>
              <span class="grid size-6 shrink-0 place-items-center border sm:absolute sm:right-3.5 sm:top-3.5" :class="[step.many ? 'rounded-lg' : 'rounded-full', isOn(option.key) ? 'border-(--d-accent-fill) bg-(--d-accent-fill) text-(color:--d-on-accent)' : 'border-(--d-line-strong)']" aria-hidden="true"><Check v-if="isOn(option.key)" class="size-4" :stroke-width="3" /></span>
            </label>
          </div>
        </fieldset>
        <p v-if="step.key === 'program' && major" class="mt-5 text-center text-sm leading-relaxed text-(color:--d-muted)" data-major>{{ t(`កំណត់ត្រាសាលា៖ ${major.name_kh || major.name}។ ចង់ប្តូរជំនាញ សូមផ្ញើសំណើទៅការិយាល័យ។`, `School record: ${major.name}. To change it, send a request to the office.`) }} <Link href="/student/profile?tab=official" class="text-(color:--d-ink) underline underline-offset-4">{{ t('ផ្ញើសំណើ', 'Send a request') }}</Link></p>
        <p v-if="form.errors[step.key]" role="alert" class="mt-4 text-sm text-[#c22744] dark:text-[#ff8b9c]">{{ ownWords(form.errors[step.key]!, km) }}</p>

        <div class="mt-8 flex w-full max-w-[420px] items-center justify-center gap-3">
          <button v-if="at" type="button" class="dash-outline h-12 flex-1 cursor-pointer px-6 text-[15px]" data-back @click="go(at - 1)">{{ t('ថយក្រោយ', 'Back') }}</button>
          <button type="submit" class="dash-solid welcome-go h-12 flex-1 cursor-pointer px-8 text-[15px] disabled:cursor-default" :disabled="!answeredStep || form.processing" data-next><LoaderCircle v-if="form.processing" class="nav-motion size-4 animate-spin" aria-hidden="true" />{{ last ? (answered ? t('រក្សាទុក', 'Save') : t('រួចរាល់', 'Finish')) : t('បន្ត', 'Continue') }}</button>
        </div>
        <Link v-if="answered" :href="`/${role}/dashboard`" class="mt-3 inline-flex h-11 items-center px-4 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" data-cancel>{{ t('បោះបង់', 'Cancel') }}</Link>
        <button v-else type="button" class="mt-3 h-11 cursor-pointer px-4 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" :disabled="leaving" data-later @click="later">{{ t('ពេលក្រោយ', 'Later') }}</button>
      </form>
    </main>
  </div>
</template>

<style scoped>
.welcome-tile.is-on { background: color-mix(in srgb, var(--d-accent) 9%, var(--d-panel)); box-shadow: inset 0 0 0 1px var(--d-accent); }
.welcome-tile:has(:focus-visible) { outline: 2px solid var(--d-accent); outline-offset: 3px; }
.welcome-go:disabled { background: var(--d-raised); color: var(--d-muted); opacity: 1; }
</style>
