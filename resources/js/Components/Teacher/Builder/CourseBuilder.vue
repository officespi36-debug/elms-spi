<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { ArrowDown, ArrowUp, BookOpenText, CirclePlay, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import { field, isKm, label, looks, outline, problem, solid, t } from '@/Components/Discussions/desk'
import { parseVideoLink } from '@/composables/videoLink'
import LessonForm from './LessonForm.vue'
import SureBar from './SureBar.vue'
import type { CourseContent, LessonRow, ModuleRow } from './types'

const props = defineProps<{ course: CourseContent }>()
const look = looks.staff
const icon = 'grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 disabled:cursor-default disabled:opacity-30 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white'
const named = (row: { title: string; kh_title: string | null }) => (isKm() && row.kh_title) || row.title

// One thing is open at a time: "new", "module:4", "add:4", "lesson:9", "ask-module:4" or "ask-lesson:9".
const open = ref('')
const busy = ref(false)
const total = computed(() => props.course.modules.reduce((sum, m) => sum + m.lessons.length, 0))

const names = useForm({ title: '', kh_title: '' })
const openNames = (module?: ModuleRow) => {
  names.clearErrors()
  names.title = module?.title ?? ''
  names.kh_title = module?.kh_title ?? ''
  open.value = module ? `module:${module.id}` : 'new'
}
const saveNames = (module?: ModuleRow) => {
  const then = { preserveScroll: true, preserveState: true, onSuccess: () => { open.value = '' } }
  if (module) names.put(`/teacher/modules/${module.id}`, then)
  else names.post(`/teacher/courses/${props.course.id}/modules`, then)
}

const options = { preserveScroll: true, preserveState: true, onStart: () => { busy.value = true }, onFinish: () => { busy.value = false } }
const remove = (address: string) => router.delete(address, { ...options, onSuccess: () => { open.value = '' } })
const swapped = (rows: { id: number }[], at: number, by: number) => {
  const ids = rows.map(row => row.id)
  ;[ids[at], ids[at + by]] = [ids[at + by], ids[at]]
  return ids
}
const moveModule = (at: number, by: number) => router.post(`/teacher/courses/${props.course.id}/modules/reorder`, { modules: swapped(props.course.modules, at, by) }, options)
const moveLesson = (module: ModuleRow, at: number, by: number) => router.post(`/teacher/modules/${module.id}/lessons/reorder`, { lessons: swapped(module.lessons, at, by) }, options)

const facts = (lesson: LessonRow) => {
  const list: string[] = []
  if (lesson.video_url) {
    const link = parseVideoLink(lesson.video_url)
    list.push(link ? (link.provider === 'youtube' ? 'YouTube' : 'Vimeo') : t('វីដេអូ', 'Video'))
    if (lesson.seconds) list.push(`${Math.floor(lesson.seconds / 60)}:${String(lesson.seconds % 60).padStart(2, '0')}`)
  }
  if (lesson.content?.trim()) list.push(t('អត្ថបទ', 'Text'))
  if (lesson.files.length) list.push(t(`${lesson.files.length} ឯកសារ`, `${lesson.files.length} file${lesson.files.length > 1 ? 's' : ''}`))
  if (!list.length) list.push(t('មិនទាន់មានខ្លឹមសារ', 'Empty'))
  if (lesson.finished) list.push(t(`រៀនចប់ ${lesson.finished} នាក់`, `${lesson.finished} finished`))
  return list.join(' · ')
}
const loses = (lessons: LessonRow[]) => {
  const n = Math.max(0, ...lessons.map(lesson => lesson.finished))
  return n ? t(` កំណត់ត្រារៀនចប់របស់និស្សិត ${n} នាក់ក៏នឹងបាត់ដែរ។`, ` The completion records of ${n} student${n > 1 ? 's' : ''} go with it.`) : ''
}
</script>

<template>
  <section class="space-y-4" data-builder>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-[15px] leading-relaxed text-slate-700 dark:text-slate-200">
        {{ t(`${course.modules.length} Module · ${total} មេរៀន`, `${course.modules.length} modules · ${total} lessons`) }}<template v-if="course.status !== 'published'"> · {{ t('និស្សិតមើលឃើញ ពេលវគ្គត្រូវបានអនុម័ត', 'students see it once the course is approved') }}</template>
      </p>
      <button v-if="open !== 'new'" type="button" data-new-module :class="[solid, look.solid]" @click="openNames()"><Plus class="size-5" aria-hidden="true" />{{ t('Module ថ្មី', 'New module') }}</button>
    </div>

    <template v-for="module in [undefined, ...course.modules]" :key="module?.id ?? 'new'">
      <article v-if="module || open === 'new'" :class="[look.card, 'overflow-hidden']" :data-module="module?.id">
        <form v-if="open === (module ? `module:${module.id}` : 'new')" class="space-y-4 px-4 py-5 sm:px-6" novalidate data-module-form @submit.prevent="saveNames(module)">
          <div class="grid gap-4 md:grid-cols-2">
            <div><label for="mod-title" :class="label">{{ t('ឈ្មោះ Module (អង់គ្លេស)', 'Module name') }}</label><input id="mod-title" v-model="names.title" name="title" maxlength="255" autofocus :aria-invalid="!!names.errors.title" :class="[field, look.focus]"><p v-if="names.errors.title" role="alert" :class="problem">{{ names.errors.title }}</p></div>
            <div><label for="mod-kh" :class="label">{{ t('ឈ្មោះខ្មែរ (បើមាន)', 'Khmer name (optional)') }}</label><input id="mod-kh" v-model="names.kh_title" name="kh_title" maxlength="255" lang="km" :class="[field, look.focus]"></div>
          </div>
          <div class="flex flex-wrap gap-3"><button type="submit" :disabled="names.processing" :class="[solid, look.solid]">{{ t('រក្សាទុក', 'Save') }}</button><button type="button" :class="outline" @click="open = ''">{{ t('បោះបង់', 'Cancel') }}</button></div>
        </form>
        <SureBar v-else-if="module && open === `ask-module:${module.id}`" class="m-3" :busy="busy" :text="t(`លុប Module «${named(module)}» និងមេរៀន ${module.lessons.length} ក្នុងវា?`, `Delete “${named(module)}” and its ${module.lessons.length} lessons?`) + loses(module.lessons)" @yes="remove(`/teacher/modules/${module.id}`)" @no="open = ''" />
        <header v-else-if="module" class="flex flex-wrap items-center gap-x-2 gap-y-1 px-4 py-3 sm:px-6">
          <h3 class="min-w-48 flex-1 break-words text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ named(module) }}</h3>
          <div class="flex items-center">
            <button type="button" :class="icon" :disabled="busy || module === course.modules[0]" :aria-label="`${t('ឡើងលើ', 'Move up')}: ${named(module)}`" @click="moveModule(course.modules.indexOf(module), -1)"><ArrowUp class="size-[18px]" aria-hidden="true" /></button>
            <button type="button" :class="icon" :disabled="busy || module === course.modules[course.modules.length - 1]" :aria-label="`${t('ចុះក្រោម', 'Move down')}: ${named(module)}`" @click="moveModule(course.modules.indexOf(module), 1)"><ArrowDown class="size-[18px]" aria-hidden="true" /></button>
            <button type="button" :class="icon" :aria-label="`${t('កែឈ្មោះ', 'Rename')}: ${named(module)}`" @click="openNames(module)"><Pencil class="size-[18px]" aria-hidden="true" /></button>
            <button type="button" :class="icon" :aria-label="`${t('លុប', 'Delete')}: ${named(module)}`" @click="open = `ask-module:${module.id}`"><Trash2 class="size-[18px]" aria-hidden="true" /></button>
          </div>
        </header>

        <template v-if="module">
          <ol v-if="module.lessons.length" class="divide-y divide-slate-200 border-t border-slate-200 dark:divide-slate-700 dark:border-slate-700">
            <li v-for="(lesson, at) in module.lessons" :key="lesson.id" :data-lesson="lesson.id">
              <LessonForm v-if="open === `lesson:${lesson.id}`" :module-id="module.id" :lesson="lesson" @close="open = ''" />
              <SureBar v-else-if="open === `ask-lesson:${lesson.id}`" class="m-3" :busy="busy" :text="t(`លុបមេរៀន «${named(lesson)}»?`, `Delete “${named(lesson)}”?`) + loses([lesson])" @yes="remove(`/teacher/lessons/${lesson.id}`)" @no="open = ''" />
              <div v-else class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 sm:px-6">
                <component :is="lesson.video_url ? CirclePlay : BookOpenText" class="size-5 shrink-0 text-slate-500 dark:text-slate-400" :stroke-width="1.8" aria-hidden="true" />
                <div class="min-w-40 flex-1">
                  <p class="break-words text-base leading-relaxed text-slate-900 dark:text-white">{{ named(lesson) }}</p>
                  <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ facts(lesson) }}</p>
                </div>
                <div class="flex items-center">
                  <button type="button" :class="icon" :disabled="busy || at === 0" :aria-label="`${t('ឡើងលើ', 'Move up')}: ${named(lesson)}`" @click="moveLesson(module, at, -1)"><ArrowUp class="size-[18px]" aria-hidden="true" /></button>
                  <button type="button" :class="icon" :disabled="busy || at === module.lessons.length - 1" :aria-label="`${t('ចុះក្រោម', 'Move down')}: ${named(lesson)}`" @click="moveLesson(module, at, 1)"><ArrowDown class="size-[18px]" aria-hidden="true" /></button>
                  <button type="button" :class="icon" :aria-label="`${t('កែ', 'Edit')}: ${named(lesson)}`" @click="open = `lesson:${lesson.id}`"><Pencil class="size-[18px]" aria-hidden="true" /></button>
                  <button type="button" :class="icon" :aria-label="`${t('លុប', 'Delete')}: ${named(lesson)}`" @click="open = `ask-lesson:${lesson.id}`"><Trash2 class="size-[18px]" aria-hidden="true" /></button>
                </div>
              </div>
            </li>
          </ol>
          <div class="border-t border-slate-200 dark:border-slate-700">
            <LessonForm v-if="open === `add:${module.id}`" :module-id="module.id" @close="open = ''" />
            <button v-else type="button" data-add-lesson class="flex min-h-12 w-full cursor-pointer items-center gap-2 px-4 text-[15px] font-medium hover:bg-slate-50 sm:px-6 dark:hover:bg-white/[0.03]" :class="look.text" @click="open = `add:${module.id}`"><Plus class="size-5" aria-hidden="true" />{{ t('បន្ថែមមេរៀន', 'Add a lesson') }}</button>
          </div>
        </template>
      </article>
    </template>

    <div v-if="!course.modules.length && open !== 'new'" :class="[look.card, 'px-6 py-12 text-center']">
      <p class="text-lg leading-relaxed text-slate-900 dark:text-white">{{ t('វគ្គនេះមិនទាន់មាន Module', 'This course has no modules yet') }}</p>
      <p class="mt-1 text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ t('បង្កើត Module ទីមួយ រួចបន្ថែមមេរៀនក្នុងវា។', 'Create the first module, then add lessons to it.') }}</p>
    </div>
  </section>
</template>
