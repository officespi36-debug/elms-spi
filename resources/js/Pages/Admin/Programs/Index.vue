<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { card, field, t, td, th } from '@/Components/Attendance/attendance'
import { programOf } from '@/Components/Student/Lab/work'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ownWords } from '@/lab/api'
import { i18n } from '@/Services/i18n'

interface Text { km: string; en: string }
interface Program extends Text { key: string; on: boolean; labs: number; open: number; students: number; courses: number; teachers: number }
interface Teacher extends Text { id: number; email: string; programs: string[]; given: boolean }
interface Question extends Text { key: string; options: (Text & { key: string; shown: boolean })[] }
type Role = 'student' | 'teacher' | 'admin'
const props = defineProps<{ programs: Program[]; features: string[]; setupDone: boolean; withoutProgram: number; teachers: Teacher[]; questions: Record<Role, Question[]>; answered: Record<'student' | 'teacher', number> }>()

const say = (text: Text) => t(text.km, text.en)
const quiet = 'text-sm leading-relaxed text-slate-600 dark:text-slate-300'
const h2 = 'text-base font-semibold text-slate-900 dark:text-white'
const button = 'min-h-10 cursor-pointer rounded-full border border-slate-300 px-4 text-sm font-semibold text-slate-800 hover:bg-slate-100 disabled:cursor-default disabled:opacity-50 dark:border-slate-600 dark:text-slate-100 dark:hover:bg-slate-800'
const labs = computed(() => props.programs.reduce((sum, row) => sum + row.labs, 0))
const open = computed(() => props.programs.reduce((sum, row) => sum + row.open, 0))

const busy = ref('')
const error = ref<{ part: string; text: string } | null>(null)
const send = (part: string, method: 'post' | 'put', url: string, data: Record<string, any>) => {
  busy.value = part
  error.value = null
  router[method](url, data, {
    preserveScroll: true, preserveState: true,
    onError: errors => { error.value = { part, text: ownWords(Object.values(errors)[0] as string, i18n.locale.value === 'km') } },
    onFinish: () => { busy.value = '' },
  })
}

// ---- What the school uses
const flip = (list: string[], key: string) => (list.includes(key) ? list.filter(item => item !== key) : [...list, key])
const using = computed(() => props.programs.filter(row => row.on).map(row => row.key))
const setup = (programs: string[], features: string[]) => send('setup', 'post', '/admin/programs', { programs, features })
const flipProgram = (row: Program) => {
  if (row.on && !confirm(t(`បិទ ${row.km}? និស្សិតនឹងបើកបន្ទប់អនុវត្តទាំង ${row.labs} មិនបាន តែការងារចាស់នៅដដែល។`, `Close ${row.en}? Students cannot open its ${row.labs} labs, but their work is kept.`))) return
  setup(flip(using.value, row.key), props.features)
}
const features = computed(() => [
  { key: 'labs', name: t('បន្ទប់អនុវត្ត', 'Practice labs') },
  { key: 'ai_learning', name: t('AI សម្រាប់និស្សិត', 'AI for students') },
  { key: 'ai_teaching', name: t('AI សម្រាប់គ្រូ', 'AI for teachers') },
])
const flipFeature = (key: string, name: string) => {
  if (props.features.includes(key) && !confirm(t(`បិទ «${name}» សម្រាប់អ្នកប្រើទាំងអស់?`, `Switch off “${name}” for everyone?`))) return
  setup(using.value, flip(props.features, key))
}

// ---- Teachers
const find = ref('')
const teachers = computed(() => props.teachers.filter(row => `${row.km} ${row.en} ${row.email}`.toLowerCase().includes(find.value.trim().toLowerCase())))
const assign = (row: Teacher, key: string) => send(`teacher-${row.id}`, 'put', `/admin/programs/teachers/${row.id}`, { programs: flip(row.programs, key) })

// ---- First questions
const role = ref<Role>('student')
const roles = computed<{ key: Role; name: string }[]>(() => [{ key: 'student', name: t('និស្សិត', 'Students') }, { key: 'teacher', name: t('គ្រូ', 'Teachers') }, { key: 'admin', name: t('អ្នកគ្រប់គ្រង', 'Administrators') }])
const editing = ref<{ key: string; km: string; en: string; hidden: string[] } | null>(null)
const edit = (row: Question) => { error.value = null; editing.value = { key: row.key, km: row.km, en: row.en, hidden: row.options.filter(option => !option.shown).map(option => option.key) } }
const saveQuestion = () => {
  const row = editing.value!
  busy.value = 'question'
  error.value = null
  router.put(`/admin/programs/questions/${role.value}/${row.key}`, { km: row.km, en: row.en, hidden: row.hidden }, {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { editing.value = null },
    onError: errors => { error.value = { part: 'question', text: ownWords(Object.values(errors)[0] as string, i18n.locale.value === 'km') } },
    onFinish: () => { busy.value = '' },
  })
}
</script>

<template>
  <AdminLayout plain :title="t('ជំនាញ និងបន្ទប់អនុវត្ត', 'Programs and labs')">
    <div class="space-y-6 pb-8" data-programs>
      <div>
        <h1 class="text-xl font-bold text-slate-900 md:text-2xl dark:text-white">{{ t('ជំនាញ និងបន្ទប់អនុវត្ត', 'Programs and labs') }}</h1>
        <p class="mt-1" :class="quiet" data-total>{{ t(`បន្ទប់អនុវត្តបើក ${open} ក្នុង ${labs}`, `${open} of ${labs} labs are open`) }}<template v-if="withoutProgram"> · {{ t(`និស្សិត ${withoutProgram} នាក់មិនទាន់មានជំនាញ`, `${withoutProgram} student(s) have no program yet`) }}</template></p>
      </div>
      <p v-if="error?.part === 'setup'" role="alert" class="text-sm text-rose-700 dark:text-rose-400">{{ error.text }}</p>

      <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <li v-for="row in programs" :key="row.key" :class="[card, 'flex flex-col p-4']" :data-program="row.key">
          <div class="flex items-center gap-3"><img :src="programOf(row.key)?.image" alt="" width="36" height="36" class="size-9 shrink-0" /><h2 :class="h2">{{ say(row) }}</h2></div>
          <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3"><div v-for="fact in [{ name: t('បន្ទប់អនុវត្ត', 'Labs'), value: row.open === row.labs ? row.labs : `${row.open}/${row.labs}` }, { name: t('និស្សិត', 'Students'), value: row.students }, { name: t('វគ្គសិក្សា', 'Courses'), value: row.courses }, { name: t('គ្រូ', 'Teachers'), value: row.teachers }]" :key="fact.name"><dd class="text-xl tabular-nums text-slate-900 dark:text-white">{{ fact.value }}</dd><dt class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ fact.name }}</dt></div></dl>
          <button type="button" role="switch" :aria-checked="row.on" :aria-label="t(`ប្រើ ${row.km}`, `Use ${row.en}`)" :disabled="!!busy" class="mt-3 flex min-h-11 w-full cursor-pointer items-center justify-between border-t border-slate-200 pt-3 disabled:opacity-50 dark:border-slate-700" @click="flipProgram(row)">
            <span class="text-sm text-slate-700 dark:text-slate-200">{{ row.on ? t('កំពុងប្រើ', 'In use') : t('បានបិទ', 'Closed') }}</span>
            <span class="flex h-6 w-11 rounded-full p-0.5" :class="row.on ? 'justify-end bg-blue-600' : 'bg-slate-400 dark:bg-slate-600'"><span class="size-5 rounded-full bg-white"></span></span>
          </button>
        </li>
      </ul>
      <Link href="/admin/labs" class="inline-flex min-h-11 items-center text-sm text-blue-700 underline underline-offset-4 dark:text-blue-300">{{ t('បើក ឬបិទបន្ទប់អនុវត្តនីមួយៗ', 'Open or close single labs') }}</Link>

      <section :class="[card, 'p-4']">
        <h2 :class="h2">{{ t('មុខងារសម្រាប់សាលាទាំងមូល', 'Features of the whole school') }}</h2>
        <ul class="mt-2 divide-y divide-slate-200 dark:divide-slate-700"><li v-for="row in features" :key="row.key"><button type="button" role="switch" :aria-checked="props.features.includes(row.key)" :data-feature="row.key" :disabled="!!busy" class="flex min-h-12 w-full cursor-pointer items-center justify-between gap-4 text-left disabled:opacity-50" @click="flipFeature(row.key, row.name)"><span class="text-sm text-slate-900 dark:text-white">{{ row.name }}</span><span class="flex h-6 w-11 shrink-0 rounded-full p-0.5" :class="props.features.includes(row.key) ? 'justify-end bg-blue-600' : 'bg-slate-400 dark:bg-slate-600'"><span class="size-5 rounded-full bg-white"></span></span></button></li></ul>
      </section>

      <section :class="card">
        <div class="flex flex-wrap items-end justify-between gap-3 p-4"><div><h2 :class="h2">{{ t('ជំនាញរបស់គ្រូ', 'Programs of each teacher') }}</h2><p :class="quiet">{{ t('គ្រូឃើញបន្ទប់អនុវត្តនៃជំនាញដែលបានចាត់តាំង។ បើមិនទាន់ចាត់តាំង យើងប្រើជំនាញនៃវគ្គរបស់គ្រូ។', 'A teacher sees the labs of these programs. Until you choose, those of the teacher’s courses count.') }}</p></div><div class="w-full sm:w-72"><label for="teacher-find" class="sr-only">{{ t('ស្វែងរកគ្រូ', 'Find a teacher') }}</label><input id="teacher-find" v-model="find" type="search" :placeholder="t('ស្វែងរកគ្រូ', 'Find a teacher')" :class="field" /></div></div>
        <p v-if="error?.part.startsWith('teacher')" role="alert" class="px-4 pb-3 text-sm text-rose-700 dark:text-rose-400">{{ error.text }}</p>
        <div class="max-h-[480px] overflow-auto"><table class="w-full min-w-[720px]"><thead class="sticky top-0 bg-slate-50 dark:bg-slate-800"><tr><th scope="col" :class="th">{{ t('គ្រូ', 'Teacher') }}</th><th v-for="row in programs" :key="row.key" scope="col" :class="[th, 'text-center!']">{{ say(row) }}</th></tr></thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-700"><tr v-for="row in teachers" :key="row.id" :data-teacher="row.id"><th scope="row" :class="[td, 'text-left font-normal']"><span class="block">{{ say(row) }}</span><span class="block text-xs text-slate-600 dark:text-slate-300">{{ row.email }}<template v-if="!row.given && row.programs.length"> · {{ t('តាមវគ្គសិក្សា', 'from courses') }}</template></span></th>
            <td v-for="item in programs" :key="item.key" :class="[td, 'text-center']"><label class="inline-grid size-11 cursor-pointer place-items-center"><input type="checkbox" :checked="row.programs.includes(item.key)" :disabled="!!busy" :aria-label="`${say(row)}: ${say(item)}`" class="size-[18px] cursor-pointer accent-blue-600" @change="assign(row, item.key)" /></label></td></tr>
            <tr v-if="!teachers.length"><td :colspan="programs.length + 1" :class="[td, 'py-8 text-center']">{{ t('រកមិនឃើញគ្រូទេ', 'No teacher found') }}</td></tr></tbody></table></div>
      </section>

      <section :class="[card, 'p-4']" data-questions>
        <h2 :class="h2">{{ t('សំណួរដំបូង', 'First questions') }}</h2>
        <p :class="quiet">{{ t(`បានឆ្លើយ៖ និស្សិត ${answered.student} នាក់ គ្រូ ${answered.teacher} នាក់`, `Answered by ${answered.student} student(s) and ${answered.teacher} teacher(s)`) }}</p>
        <div role="group" :aria-label="t('តួនាទី', 'Role')" class="mt-3 flex flex-wrap gap-2"><button v-for="row in roles" :key="row.key" type="button" :aria-pressed="role === row.key" :class="[button, role === row.key && 'border-blue-600! text-blue-700! dark:border-blue-400! dark:text-blue-300!']" @click="role = row.key; editing = null">{{ row.name }}</button></div>
        <ol class="mt-3 divide-y divide-slate-200 dark:divide-slate-700">
          <li v-for="(row, index) in questions[role]" :key="row.key" class="py-4" :data-question="row.key">
            <form v-if="editing?.key === row.key" class="space-y-3" @submit.prevent="saveQuestion">
              <div class="grid gap-3 md:grid-cols-2"><label class="block text-sm text-slate-700 dark:text-slate-200">{{ t('ភាសាខ្មែរ', 'Khmer') }}<input v-model="editing.km" maxlength="120" :class="[field, 'mt-1']" /></label><label class="block text-sm text-slate-700 dark:text-slate-200">{{ t('ភាសាអង់គ្លេស', 'English') }}<input v-model="editing.en" maxlength="120" :class="[field, 'mt-1']" /></label></div>
              <fieldset v-if="row.options.length"><legend class="text-sm text-slate-700 dark:text-slate-200">{{ t('ចម្លើយដែលបង្ហាញ', 'Answers shown') }}</legend><div class="mt-1 flex flex-wrap gap-x-5"><label v-for="option in row.options" :key="option.key" class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-900 dark:text-white"><input type="checkbox" :checked="!editing.hidden.includes(option.key)" class="size-[18px] accent-blue-600" @change="editing.hidden = flip(editing.hidden, option.key)" />{{ say(option) }}</label></div></fieldset>
              <p v-if="error?.part === 'question'" role="alert" class="text-sm text-rose-700 dark:text-rose-400">{{ error.text }}</p>
              <div class="flex gap-2"><button type="submit" :disabled="!!busy || !editing.km.trim() || !editing.en.trim()" class="min-h-10 cursor-pointer rounded-full bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-default disabled:opacity-50">{{ t('រក្សាទុក', 'Save') }}</button><button type="button" :class="button" @click="editing = null">{{ t('បោះបង់', 'Cancel') }}</button></div>
            </form>
            <div v-else class="flex flex-wrap items-start justify-between gap-3"><div class="min-w-0 flex-1"><p class="text-[15px] leading-relaxed text-slate-900 dark:text-white">{{ index + 1 }}. {{ say(row) }}</p><p :class="quiet">{{ row.options.length ? row.options.filter(option => option.shown).map(say).join(' · ') : programs.filter(item => item.on).map(say).join(' · ') }}</p></div><button type="button" :class="button" @click="edit(row)">{{ t('កែ', 'Edit') }}</button></div>
          </li>
        </ol>
      </section>
    </div>
  </AdminLayout>
</template>
