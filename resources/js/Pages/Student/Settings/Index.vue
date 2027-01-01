<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Deferred, Link, router, useForm } from '@inertiajs/vue3'
import { Check, Eye, EyeOff, LoaderCircle, LogOut } from 'lucide-vue-next'
import PanelDialog from '@/Components/Student/Awards/PanelDialog.vue'
import { bad, field, label, plain, primary, text as quiet } from '@/Components/Student/Lab/Tools/ui'
import { glyph, isKm, say, t, when } from '@/Components/Student/Lab/work'
import { useTheme } from '@/composables/useTheme'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { ownWords, request } from '@/lab/api'
import { i18n } from '@/Services/i18n'

interface Machine { system: string; browser: string; phone: boolean }
interface Device { key: string; here: boolean; device: Machine; place: string; at: string }
interface Login { id: number; ok: boolean; device: Machine; place: string; at: string }
type Notice = 'lessons' | 'work' | 'marks' | 'talk' | 'ai' | 'badges'
const props = defineProps<{ learning?: { key: 'program' | 'goal' | 'level' | 'hours'; answer: { km: string; en: string } | null }[]; notices: Record<Notice, boolean>; social: boolean; email: string; devices?: Device[]; logins?: Login[] }>()
const quietly = { preserveScroll: true, preserveState: true, headers: { 'X-Silent-Load': 'true' } }

// ---- Saved at once, one after another. When saving fails the switch goes back.
const saved = ref('')
const problem = ref<{ part: string; text: string } | null>(null)
let line: Promise<unknown> = Promise.resolve()
let hide = 0
const keep = (part: string, change: Record<string, unknown>, undo: () => void) => {
  problem.value = null
  line = line.then(() => request('/student/preferences', 'PATCH', change)).then(() => { saved.value = part; clearTimeout(hide); hide = window.setTimeout(() => { saved.value = '' }, 2500) })
    .catch(e => { undo(); problem.value = { part, text: (e as Error).message } })
}
const setLanguage = (lang: 'km' | 'en') => {
  const old = i18n.locale.value
  if (lang === old) return
  i18n.setLanguage(lang)
  i18n.chosen = true
  keep('language', { locale: lang }, () => i18n.setLanguage(old))
}
const { isDark, setTheme } = useTheme()
const chooseTheme = (theme: 'light' | 'dark') => {
  const old = isDark.value ? 'dark' : 'light'
  if (theme === old) return
  setTheme(theme)
  keep('theme', { theme }, () => setTheme(old))
}
const notices = ref({ ...props.notices })
watch(() => props.notices, value => { notices.value = { ...value } })
const flip = (key: Notice) => {
  const value = !notices.value[key]
  notices.value[key] = value
  keep('notices', { notices: { [key]: value } }, () => { notices.value[key] = !value })
}
const kinds = computed<{ key: Notice; icon: string; name: string; about: string }[]>(() => [
  { key: 'lessons', icon: 'lesson', name: t('មេរៀនថ្មី', 'New lessons'), about: t('ពេលគ្រូបន្ថែមមេរៀន', 'When a teacher adds a lesson') },
  { key: 'work', icon: 'assignment', name: t('កិច្ចការ និងកម្រងសំណួរ', 'Assignments and quizzes'), about: t('កិច្ចការថ្មី និងថ្ងៃផុតកំណត់', 'New work and deadlines') },
  { key: 'marks', icon: 'score', name: t('ពិន្ទុ និងមតិគ្រូ', 'Marks and feedback'), about: t('ពេលគ្រូដាក់ពិន្ទុ', 'When your work is marked') },
  { key: 'talk', icon: 'discussion', name: t('សារ និងការពិភាក្សា', 'Messages and discussions'), about: t('ពេលមានគេឆ្លើយអ្នក', 'When someone answers you') },
  { key: 'ai', icon: 'ai', name: t('ការណែនាំពី AI', 'AI recommendations'), about: t('អ្វីដែលគួររៀនបន្ទាប់', 'What to study next') },
  { key: 'badges', icon: 'badge', name: t('មេដាយ', 'Badges'), about: t('ពេលអ្នកទទួលបានមេដាយ', 'When you earn one') },
])

// ---- Password
const form = useForm({ current_password: '', password: '', password_confirmation: '' })
const see = ref(false)
for (const key of ['current_password', 'password', 'password_confirmation'] as const) watch(() => form[key], () => form.clearErrors(key, ...(key === 'password_confirmation' ? ['password' as const] : [])))
const rules = computed(() => [
  { ok: form.password.length >= 8, name: t('យ៉ាងតិច 8 តួ', 'At least 8 characters') },
  { ok: /\p{L}/u.test(form.password) && /\d/.test(form.password), name: t('មានអក្សរ និងលេខ', 'A letter and a number') },
  { ok: !!form.password && form.password === form.password_confirmation, name: t('វាយដូចគ្នាពីរដង', 'The same twice') },
])
const wrong = (key: 'current_password' | 'password') => (form.errors[key] ? ownWords(form.errors[key]!, isKm()) : '')
const changePassword = () => form.post('/student/settings/password', { ...quietly, only: ['devices', 'flash', 'errors'], onSuccess: () => { form.reset(); see.value = false }, onError: errors => document.getElementById(`s-${Object.keys(errors)[0]}`)?.focus() })

// ---- Devices
const leaving = ref<Device | 'all' | null>(null)
const working = ref(false)
const others = computed(() => (props.devices ?? []).filter(row => !row.here))
const signOut = () => {
  working.value = true
  router.delete('/student/settings/devices', { ...quietly, only: ['devices', 'flash', 'errors'], data: leaving.value === 'all' ? {} : { device: (leaving.value as Device).key }, onSuccess: () => { leaving.value = null }, onFinish: () => { working.value = false } })
}
const machine = (row: Machine) => [row.browser, row.system].filter(Boolean).join(' · ') || t('ឧបករណ៍មិនស្គាល់', 'Unknown device')
const learningNames = computed(() => ({ program: t('ជំនាញ', 'Program'), goal: t('គោលដៅ', 'Goal'), level: t('កម្រិត', 'Level'), hours: t('ម៉ោងក្នុងមួយសប្តាហ៍', 'Hours each week') }))
const card = 'rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7'
const pick = (on: boolean) => ['nav-motion relative flex min-h-16 cursor-pointer items-center gap-3.5 rounded-[22px] border px-4 text-left text-[15px] transition-colors', on ? 'border-(--d-accent) bg-(--d-raised)/60' : 'border-(--d-line) hover:border-(--d-line-strong)']
</script>

<template>
  <StudentLayout :title="t('ការកំណត់', 'Settings')">
    <div class="mx-auto w-full max-w-[1200px] min-w-0 pb-16 text-(color:--d-ink) notranslate" translate="no" data-settings>
      <header class="flex items-center gap-4 pb-6 pt-2"><img :src="glyph('gear')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0"><h1 class="text-[26px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('ការកំណត់', 'Settings') }}</h1><p :class="quiet">{{ t('ការផ្លាស់ប្តូរមានប្រសិទ្ធភាពភ្លាម ហើយរក្សាទុកក្នុងគណនីរបស់អ្នក', 'Changes apply at once and are kept in your account') }}</p></div></header>

      <div class="grid items-start gap-6 lg:grid-cols-2">
        <div class="min-w-0 space-y-6">
          <section :class="card" data-language>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('language')" alt="" width="34" height="34" class="size-[34px]" />{{ t('ភាសា', 'Language') }}<Check v-if="saved === 'language'" class="size-5 text-(color:--d-done)" :aria-label="t('បានរក្សាទុក', 'Saved')" /></h2>
            <div role="radiogroup" :aria-label="t('ភាសា', 'Language')" class="mt-4 grid grid-cols-2 gap-3"><button v-for="row in [{ key: 'km' as const, name: 'ខ្មែរ' }, { key: 'en' as const, name: 'English' }]" :key="row.key" type="button" role="radio" :aria-checked="isKm() === (row.key === 'km')" :data-lang="row.key" :class="pick(isKm() === (row.key === 'km'))" @click="setLanguage(row.key)"><span class="flex-1">{{ row.name }}</span><Check v-if="isKm() === (row.key === 'km')" class="size-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" /></button></div>
            <p v-if="problem?.part === 'language'" role="alert" class="mt-3 text-sm" :class="bad">{{ problem.text }}</p>
          </section>

          <section :class="card" data-theme-choice>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('theme')" alt="" width="34" height="34" class="size-[34px]" />{{ t('ពណ៌ផ្ទៃ', 'Theme') }}<Check v-if="saved === 'theme'" class="size-5 text-(color:--d-done)" :aria-label="t('បានរក្សាទុក', 'Saved')" /></h2>
            <div role="radiogroup" :aria-label="t('ពណ៌ផ្ទៃ', 'Theme')" class="mt-4 grid grid-cols-2 gap-3"><button v-for="row in [{ key: 'light' as const, name: t('ភ្លឺ', 'Light'), page: '#f8f7f4', line: '#d6d2c8' }, { key: 'dark' as const, name: t('ងងឹត', 'Dark'), page: '#0f1013', line: '#3a3d45' }]" :key="row.key" type="button" role="radio" :aria-checked="isDark === (row.key === 'dark')" :data-theme="row.key" :class="pick(isDark === (row.key === 'dark'))" @click="chooseTheme(row.key)"><span class="hidden h-8 w-11 shrink-0 flex-col min-[400px]:flex justify-center gap-1 rounded-md border px-1.5" :style="{ background: row.page, borderColor: row.line }" aria-hidden="true"><span class="h-1 w-6 rounded-full" :style="{ background: row.line }"></span><span class="h-1 w-4 rounded-full" :style="{ background: row.line }"></span></span><span class="flex-1">{{ row.name }}</span><Check v-if="isDark === (row.key === 'dark')" class="size-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" /></button></div>
            <p v-if="problem?.part === 'theme'" role="alert" class="mt-3 text-sm" :class="bad">{{ problem.text }}</p>
          </section>

          <section v-if="learning" :class="card" data-learning>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('target')" alt="" width="34" height="34" class="size-[34px]" />{{ t('គោលដៅសិក្សា', 'Learning goals') }}</h2>
            <dl class="mt-2 divide-y divide-(--d-line)"><div v-for="row in learning" :key="row.key" class="flex min-h-13 items-center justify-between gap-4 py-2.5 text-[15px] leading-relaxed" :data-learning-row="row.key"><dt class="text-(color:--d-muted)">{{ learningNames[row.key] }}</dt><dd class="text-right">{{ row.answer ? say(row.answer) : t('មិនទាន់ជ្រើស', 'Not chosen yet') }}</dd></div></dl>
            <div class="mt-4 flex flex-wrap gap-3"><Link href="/welcome" :class="primary" data-edit-goals>{{ t('កែគោលដៅ', 'Change goals') }}</Link><Link v-if="learning[0]?.answer" href="/student/profile?tab=official" :class="plain" data-ask-major>{{ t('ស្នើប្តូរជំនាញ', 'Ask to change program') }}</Link></div>
          </section>

          <section :class="card" data-notices>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('bell')" alt="" width="34" height="34" class="size-[34px]" />{{ t('ការជូនដំណឹង', 'Notifications') }}<Check v-if="saved === 'notices'" class="size-5 text-(color:--d-done)" :aria-label="t('បានរក្សាទុក', 'Saved')" /></h2>
            <p class="mt-1" :class="quiet">{{ t('សេចក្តីប្រកាស ការបង់ប្រាក់ និងវិញ្ញាបនបត្រ តែងតែបង្ហាញ។', 'Announcements, payments and certificates always arrive.') }}</p>
            <ul class="mt-2 divide-y divide-(--d-line)"><li v-for="row in kinds" :key="row.key"><button type="button" role="switch" :aria-checked="notices[row.key]" :data-notice="row.key" class="flex min-h-16 w-full cursor-pointer items-center gap-4 py-2.5 text-left" @click="flip(row.key)"><img :src="glyph(row.icon)" alt="" width="26" height="26" class="size-[26px] shrink-0" /><span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed">{{ row.name }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.about }}</span></span><span class="relative h-7 w-12 shrink-0 rounded-full border transition-colors" :class="notices[row.key] ? 'border-(--d-done) bg-(--d-done)' : 'border-(--d-line-strong) bg-(--d-raised)'" aria-hidden="true"><span class="nav-motion absolute left-[3px] top-1/2 size-5 -translate-y-1/2 rounded-full transition-transform" :class="notices[row.key] ? 'translate-x-5 bg-(--d-panel)' : 'bg-(--d-muted)'"></span></span></button></li></ul>
            <p v-if="problem?.part === 'notices'" role="alert" class="mt-3 text-sm" :class="bad">{{ problem.text }}</p>
          </section>
        </div>

        <div class="min-w-0 space-y-6">
          <section id="password" :class="card" data-password>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('key')" alt="" width="34" height="34" class="size-[34px]" />{{ t('ពាក្យសម្ងាត់', 'Password') }}</h2>
            <p v-if="social" class="mt-1" :class="quiet">{{ t('បើអ្នកតែងតែចូលតាម Google ឬ Telegram ហើយមិនធ្លាប់កំណត់ពាក្យសម្ងាត់ សូមចាកចេញ រួចជ្រើស «ភ្លេចពាក្យសម្ងាត់» នៅទំព័រចូល។', 'If you always sign in with Google or Telegram and never chose a password, sign out and use “Forgot password” on the sign-in page.') }}</p>
            <form class="mt-5 space-y-4" novalidate @submit.prevent="changePassword">
              <input type="text" name="username" :value="email" autocomplete="username" class="hidden" readonly tabindex="-1" aria-hidden="true" />
              <div><label for="s-current_password" :class="label">{{ t('ពាក្យសម្ងាត់បច្ចុប្បន្ន', 'Current password') }}</label><input id="s-current_password" v-model="form.current_password" :type="see ? 'text' : 'password'" autocomplete="current-password" :class="field" :aria-invalid="!!wrong('current_password')" /><p v-if="wrong('current_password')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('current_password') }}</p></div>
              <div><label for="s-password" :class="label">{{ t('ពាក្យសម្ងាត់ថ្មី', 'New password') }}</label><input id="s-password" v-model="form.password" :type="see ? 'text' : 'password'" autocomplete="new-password" aria-describedby="s-rules" :class="field" :aria-invalid="!!wrong('password')" /><p v-if="wrong('password')" role="alert" class="mt-1.5 text-sm" :class="bad">{{ wrong('password') }}</p></div>
              <div><label for="s-again" :class="label">{{ t('វាយពាក្យសម្ងាត់ថ្មីម្តងទៀត', 'New password again') }}</label><input id="s-again" v-model="form.password_confirmation" :type="see ? 'text' : 'password'" autocomplete="new-password" :class="field" /></div>
              <ul id="s-rules" class="flex flex-wrap gap-x-5 gap-y-1.5 text-[14px] leading-relaxed"><li v-for="rule in rules" :key="rule.name" class="inline-flex items-center gap-2" :class="rule.ok ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'"><Check v-if="rule.ok" class="size-4" :stroke-width="2.6" aria-hidden="true" /><span v-else class="mx-[5px] size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ rule.name }}</li></ul>
              <div class="flex flex-wrap items-center gap-3 pt-1"><button type="submit" :class="primary" :disabled="form.processing || !form.current_password || rules.some(rule => !rule.ok)" data-change-password><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />{{ t('ប្តូរពាក្យសម្ងាត់', 'Change password') }}</button><button type="button" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl px-3 text-[15px] text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-pressed="see" @click="see = !see"><component :is="see ? EyeOff : Eye" class="size-[18px]" aria-hidden="true" />{{ see ? t('លាក់', 'Hide') : t('បង្ហាញ', 'Show') }}</button></div>
              <p :class="quiet">{{ t('ឧបករណ៍ផ្សេងទៀតនឹងត្រូវចាកចេញ។', 'Your other devices will be signed out.') }}</p>
            </form>
          </section>

          <section :class="card" data-devices>
            <div class="flex flex-wrap items-center gap-3.5"><img :src="glyph('computer')" alt="" width="34" height="34" class="size-[34px]" /><h2 class="min-w-0 flex-1 text-[19px] font-medium leading-relaxed">{{ t('ឧបករណ៍ដែលកំពុងប្រើ', 'Signed-in devices') }}</h2></div>
            <Deferred data="devices"><template #fallback><div role="status" class="mt-4 space-y-3"><span class="sr-only">{{ t('កំពុងផ្ទុក', 'Loading') }}</span><span v-for="i in 2" :key="i" class="block h-14 rounded-xl bg-(--d-raised)/60" aria-hidden="true"></span></div></template>
              <ul class="mt-2 divide-y divide-(--d-line)"><li v-for="row in devices" :key="row.key" class="flex items-center gap-4 py-3.5" :data-here="row.here" data-device><img :src="glyph(row.device.phone ? 'phone' : 'computer')" alt="" width="28" height="28" class="size-7 shrink-0" /><span class="min-w-0 flex-1"><span class="block text-[15px] leading-relaxed">{{ machine(row.device) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ row.here ? t('ឧបករណ៍នេះ', 'This device') : when(row.at) }}<template v-if="row.place"> · {{ row.place }}</template></span></span><Check v-if="row.here" class="size-5 text-(color:--d-done)" aria-hidden="true" /><button v-else type="button" class="inline-flex h-10 cursor-pointer items-center rounded-lg px-3 text-sm text-(color:--d-accent) hover:bg-(--d-raised)" @click="leaving = row">{{ t('ចាកចេញ', 'Sign out') }}</button></li></ul>
              <button v-if="others.length > 1" type="button" class="mt-3" :class="plain" data-all-out @click="leaving = 'all'"><LogOut class="size-4" aria-hidden="true" />{{ t('ចាកចេញពីឧបករណ៍ផ្សេងទាំងអស់', 'Sign out all other devices') }}</button>
            </Deferred>
          </section>

          <section :class="card" data-logins>
            <h2 class="flex items-center gap-3.5 text-[19px] font-medium leading-relaxed"><img :src="glyph('history')" alt="" width="34" height="34" class="size-[34px]" />{{ t('ការចូលគណនីចុងក្រោយ', 'Latest sign-ins') }}</h2>
            <Deferred data="logins"><template #fallback><div role="status" class="mt-4 space-y-3"><span class="sr-only">{{ t('កំពុងផ្ទុក', 'Loading') }}</span><span v-for="i in 3" :key="i" class="block h-11 rounded-xl bg-(--d-raised)/60" aria-hidden="true"></span></div></template>
              <ul v-if="logins?.length" class="mt-2 divide-y divide-(--d-line)"><li v-for="row in logins.slice(0, 5)" :key="row.id" class="flex items-center justify-between gap-4 py-3"><span class="min-w-0"><span class="block text-[15px] leading-relaxed">{{ machine(row.device) }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ when(row.at) }}<template v-if="row.place"> · {{ row.place }}</template></span></span><span class="shrink-0 text-[14px]" :class="row.ok ? 'text-(color:--d-done)' : bad">{{ row.ok ? t('ជោគជ័យ', 'Signed in') : t('បរាជ័យ', 'Failed') }}</span></li></ul>
              <p v-else class="mt-3" :class="quiet">{{ t('មិនទាន់មានកំណត់ត្រា', 'Nothing recorded yet') }}</p>
            </Deferred>
          </section>
        </div>
      </div>

      <PanelDialog :open="!!leaving" :title="leaving === 'all' ? t('ចាកចេញពីឧបករណ៍ផ្សេងទាំងអស់?', 'Sign out all other devices?') : t('ចាកចេញពីឧបករណ៍នេះ?', 'Sign out this device?')" :note="leaving && leaving !== 'all' ? machine(leaving.device) : ''" :image="glyph('sign-out')" @close="leaving = null">
        <p class="text-[15px] leading-relaxed">{{ t('អ្នកប្រើឧបករណ៍នោះត្រូវចូលគណនីម្តងទៀត។ បើអ្នកមិនស្គាល់ឧបករណ៍នោះ សូមប្តូរពាក្យសម្ងាត់ផង។', 'Whoever uses it has to sign in again. If you do not know the device, change your password too.') }}</p>
        <template #actions><button type="button" :class="primary" :disabled="working" data-sign-out @click="signOut"><LoaderCircle v-if="working" class="size-4 animate-spin" aria-hidden="true" />{{ t('ចាកចេញ', 'Sign out') }}</button><button type="button" :class="plain" @click="leaving = null">{{ t('បោះបង់', 'Cancel') }}</button></template>
      </PanelDialog>
    </div>
  </StudentLayout>
</template>
