<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowRight, LoaderCircle, Save, Send, X } from 'lucide-vue-next'
import { bad, field, label } from './Tools/ui'
import { say, t, type Course } from './work'

const props = defineProps<{ courses: Course[]; send: (course: number, note: string) => Promise<unknown>; save: () => Promise<boolean> }>()
const box = useTemplateRef<HTMLDialogElement>('box')
const course = ref<number | ''>('')
const note = ref('')
const busy = ref(false)
const problem = ref('')
const name = ref('')
const open = async (title: string, before?: number | null) => {
  name.value = title
  problem.value = ''
  note.value = ''
  course.value = props.courses.some(row => row.id === before) ? before! : props.courses.length === 1 ? props.courses[0].id : ''
  await nextTick()
  box.value?.showModal()
}
const go = async () => {
  if (busy.value || course.value === '') return
  busy.value = true
  problem.value = ''
  try {
    await props.send(course.value, note.value.trim())
    box.value?.close()
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = false }
}
// Without a course there is nobody to hand in to, so the work is kept and the student goes on to find one.
const keep = async (browse: boolean) => {
  if (busy.value) return
  busy.value = true
  problem.value = ''
  const saved = await props.save()
  busy.value = false
  if (!saved) { problem.value = t('មិនអាចរក្សាទុកបានទេ សូមព្យាយាមម្តងទៀត', 'Could not save. Please try again.'); return }
  box.value?.close()
  if (browse) router.visit('/student/browse')
}
defineExpose({ open })
</script>

<template>
  <dialog ref="box" class="m-auto w-[min(520px,calc(100vw-32px))] rounded-[20px] border border-(--d-line) bg-(--d-panel) p-0 text-(color:--d-ink) backdrop:bg-black/50" aria-labelledby="hand-in" data-submit-dialog @click="$event.target === box && box?.close()">
    <form class="p-6" @submit.prevent="go">
      <div class="flex items-start justify-between gap-4"><div class="min-w-0"><h2 id="hand-in" class="text-xl font-medium leading-relaxed">{{ t('ប្រគល់ជូនគ្រូ', 'Hand in to your teacher') }}</h2><p class="truncate text-[15px] leading-relaxed text-(color:--d-muted)">{{ name }}</p></div><button type="button" class="-mr-2 -mt-1 grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="box?.close()"><X class="size-5" aria-hidden="true" /></button></div>
      <template v-if="courses.length">
        <label for="hand-course" :class="[label, 'mt-5']">{{ t('វគ្គសិក្សា', 'Course') }}</label>
        <select id="hand-course" v-model="course" required :class="field"><option value="" disabled>{{ t('ជ្រើសវគ្គ', 'Choose a course') }}</option><option v-for="row in courses" :key="row.id" :value="row.id">{{ say(row) }}{{ row.teacher ? ` — ${say(row.teacher)}` : '' }}</option></select>
        <label for="hand-note" :class="[label, 'mt-4']">{{ t('សារជូនគ្រូ (មិនចាំបាច់)', 'Note to your teacher (optional)') }}</label>
        <textarea id="hand-note" v-model="note" rows="4" maxlength="1000" :class="field"></textarea>
        <p v-if="problem" role="alert" :class="['mt-3 text-sm leading-relaxed', bad]">{{ problem }}</p>
        <div class="mt-6 flex justify-end"><button type="submit" class="dash-solid h-11 cursor-pointer px-6 text-sm disabled:opacity-50" :disabled="busy || course === ''" data-send><LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" /><Send v-else class="size-4" aria-hidden="true" />{{ t('ប្រគល់', 'Hand in') }}</button></div>
      </template>
      <div v-else data-no-course>
        <p class="mt-5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សាដែលមានគ្រូទេ។ សូមរក្សាទុកការងារនេះសិន ចុះឈ្មោះក្នុងវគ្គមួយ រួចត្រឡប់មកប្រគល់។', 'You are not in a course with a teacher yet. Save this work, enrol in a course, then come back to hand it in.') }}</p>
        <p v-if="problem" role="alert" :class="['mt-3 text-sm leading-relaxed', bad]">{{ problem }}</p>
        <div class="mt-6 flex flex-wrap justify-end gap-2.5"><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm disabled:opacity-50 max-sm:w-full" :disabled="busy" data-keep @click="keep(false)"><Save class="size-4" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button><button type="button" class="dash-solid h-11 cursor-pointer px-5 text-sm disabled:opacity-50 max-sm:w-full" :disabled="busy" data-keep-browse @click="keep(true)">{{ t('រក្សាទុក ហើយរកវគ្គសិក្សា', 'Save and find a course') }}<LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" /><ArrowRight v-else class="size-4" aria-hidden="true" /></button></div>
      </div>
    </form>
  </dialog>
</template>
