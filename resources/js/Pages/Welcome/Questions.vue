<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { ArrowRight, Check, LoaderCircle } from 'lucide-vue-next'
import { ownWords } from '@/lab/api'
import { edgeOfProgram, programOf } from '@/Components/Student/Lab/work'
import { i18n } from '@/Services/i18n'

interface Text { km: string; en: string }
interface Option extends Text { key: string; image: string; about: Text | null }
interface Step extends Text { key: string; help: Text; many: boolean; optional: boolean; options: Option[] }
type Answers = Record<string, string | string[] | null>
const props = defineProps<{ role: 'student' | 'teacher' | 'admin'; steps: Step[]; answers: Answers; answered: boolean; major: { name: string; name_kh: string | null } | null }>()

const km = computed(() => i18n.locale.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const user = usePage<any>().props.auth?.user
const name = computed(() => (km.value ? user?.name_kh || user?.name : user?.name) ?? '')
const say = (text: Text) => t(text.km, text.en)

const EDGE = ['#a78bff', '#46c2b6', '#ff8a3d', '#ffb733', '#4d9bff']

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
  <div class="dashboard-shell round-ui flex min-h-screen flex-col bg-(--d-canvas) text-(color:--d-ink) notranslate" translate="no" data-welcome>
    <header class="mx-auto flex w-full max-w-[1040px] items-center justify-between gap-4 px-4 py-4 sm:px-6">
      <span class="flex min-w-0 items-center gap-3"><img :src="'/images/elms-logo.svg'" alt="" width="40" height="40" class="size-10 shrink-0 rounded-full object-contain" /><span class="truncate text-[15px] font-medium">SPI-LMS</span></span>
      <div role="group" :aria-label="t('ភាសា', 'Language')" class="flex shrink-0 gap-1"><button v-for="row in [{ key: 'km' as const, name: 'ខ្មែរ' }, { key: 'en' as const, name: 'English' }]" :key="row.key" type="button" :aria-pressed="km === (row.key === 'km')" :data-lang="row.key" class="h-11 cursor-pointer rounded-full px-4 text-sm" :class="km === (row.key === 'km') ? 'bg-(--d-raised) text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="setLanguage(row.key)">{{ row.name }}</button></div>
    </header>

    <main class="mx-auto flex w-full max-w-[1040px] flex-1 flex-col px-4 pb-10 sm:px-6 sm:pt-6">
      <div class="flex items-end justify-between gap-4 text-sm text-(color:--d-muted)">
        <p class="min-w-0 text-[17px] font-light leading-relaxed text-(color:--d-ink) [overflow-wrap:anywhere]">{{ t('សួស្តី', 'Hello') }} <span class="text-(color:--d-accent)">{{ name }}</span><span class="block text-sm font-normal text-(color:--d-muted)">{{ title }}</span></p>
        <p class="tabular-nums" aria-live="polite" data-step>{{ at + 1 }}/{{ steps.length }}</p>
      </div>
      <div class="mt-2.5 flex gap-1.5" aria-hidden="true"><span v-for="(row, index) in steps" :key="row.key" class="h-1 flex-1 rounded-full" :class="index <= at ? 'bg-(--d-accent)' : 'bg-(--d-raised)'"></span></div>

      <form class="mt-8 flex flex-1 flex-col" @submit.prevent="next">
        <h1 ref="heading" tabindex="-1" class="text-[24px] font-light leading-[1.5] outline-none sm:text-[30px]">{{ say(step) }}</h1>
        <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ say(step.help) }}</p>

        <fieldset class="mt-6 min-w-0">
          <legend class="sr-only">{{ say(step) }}</legend>
          <div class="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
            <label v-for="(option, index) in step.options" :key="option.key" class="edge-light dash-glow dash-edge flex min-h-[92px] cursor-pointer items-center gap-4 rounded-[24px] px-4 py-3.5 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-(--d-accent)" :class="isOn(option.key) && 'ring-2 ring-(--d-accent)'" :style="{ '--edge': isOn(option.key) ? 'var(--d-accent)' : programOf(option.key) ? edgeOfProgram(option.key) : EDGE[index % EDGE.length] }" :data-option="option.key">
              <input v-model="form[step.key]" :type="step.many ? 'checkbox' : 'radio'" :name="step.key" :value="option.key" class="sr-only" @change="form.clearErrors(step.key)" />
              <img :src="`/images/duo/${option.image}.svg`" alt="" width="44" height="44" class="size-11 shrink-0" />
              <span class="min-w-0 flex-1"><span class="block text-[16px] leading-relaxed">{{ say(option) }}</span><span v-if="option.about" class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ say(option.about) }}</span></span>
              <span class="grid size-6 shrink-0 place-items-center border" :class="[step.many ? 'rounded-lg' : 'rounded-full', isOn(option.key) ? 'border-(--d-accent-fill) bg-(--d-accent-fill) text-(color:--d-on-accent)' : 'border-(--d-line-strong)']" aria-hidden="true"><Check v-if="isOn(option.key)" class="size-4" :stroke-width="3" /></span>
            </label>
          </div>
        </fieldset>
        <p v-if="step.key === 'program' && major" class="mt-4 text-sm leading-relaxed text-(color:--d-muted)" data-major>{{ t(`កំណត់ត្រាសាលា៖ ${major.name_kh || major.name}។ ចង់ប្តូរជំនាញ សូមផ្ញើសំណើទៅការិយាល័យ។`, `School record: ${major.name}. To change it, send a request to the office.`) }} <Link href="/student/profile?tab=official" class="text-(color:--d-ink) underline underline-offset-4">{{ t('ផ្ញើសំណើ', 'Send a request') }}</Link></p>
        <p v-if="form.errors[step.key]" role="alert" class="mt-4 text-sm text-[#c22744] dark:text-[#ff8b9c]">{{ ownWords(form.errors[step.key]!, km) }}</p>

        <div class="mt-8 flex flex-wrap items-center gap-3">
          <button v-if="at" type="button" class="dash-outline h-12 cursor-pointer px-6 text-[15px]" data-back @click="go(at - 1)">{{ t('ថយក្រោយ', 'Back') }}</button>
          <button type="submit" class="dash-solid h-12 cursor-pointer px-8 text-[15px] disabled:cursor-default" :disabled="!answeredStep || form.processing" data-next><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />{{ last ? (answered ? t('រក្សាទុក', 'Save') : t('រួចរាល់', 'Finish')) : t('បន្ត', 'Continue') }}<ArrowRight v-if="!form.processing" class="size-4" aria-hidden="true" /></button>
          <Link v-if="answered" :href="`/${role}/dashboard`" class="ml-auto inline-flex h-12 items-center px-3 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" data-cancel>{{ t('បោះបង់', 'Cancel') }}</Link>
          <button v-else type="button" class="ml-auto h-12 cursor-pointer px-3 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" :disabled="leaving" data-later @click="later">{{ t('ពេលក្រោយ', 'Later') }}</button>
        </div>
      </form>
    </main>
  </div>
</template>
