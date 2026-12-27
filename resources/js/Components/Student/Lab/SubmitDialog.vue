<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from 'vue'
import { LoaderCircle, Send, X } from 'lucide-vue-next'
import { bad, field, label } from './Tools/ui'
import { say, t, type Course } from './work'

const props = defineProps<{ courses: Course[]; send: (course: number, note: string) => Promise<unknown> }>()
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
      <p v-else class="mt-5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('អ្នកត្រូវចុះឈ្មោះក្នុងវគ្គសិក្សាដែលមានគ្រូ ទើបអាចប្រគល់បាន។ ការងាររបស់អ្នកនៅតែត្រូវបានរក្សាទុក។', 'You need to be enrolled in a course with a teacher to hand in work. Your work stays saved.') }}</p>
    </form>
  </dialog>
</template>
