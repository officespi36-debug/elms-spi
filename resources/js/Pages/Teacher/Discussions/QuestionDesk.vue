<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { ChevronDown, TriangleAlert } from 'lucide-vue-next'
import { formatMoment } from '@/composables/cambodiaTime'
import StatusMark from '@/Components/Discussions/StatusMark.vue'
import { field, isKm, label, looks, problem, solid, t, type QuestionRow } from '@/Components/Discussions/desk'

const props = defineProps<{ rows: QuestionRow[]; openId: number | null }>()
const look = looks.staff
const opened = ref<number | null>(null)
const form = useForm({ answer: '', share: false })
const toggle = (row: QuestionRow) => {
  opened.value = opened.value === row.id ? null : row.id
  form.clearErrors()
  form.answer = row.answer ?? ''
  form.share = row.shared
}
const first = props.rows.find(row => row.id === props.openId)
if (first) toggle(first)
const save = (row: QuestionRow) => form.post(`/teacher/discussions/answer/${row.id}`, { preserveScroll: true, preserveState: true, onSuccess: () => { opened.value = null } })
</script>

<template>
  <ul :class="[look.card, 'divide-y divide-slate-200 overflow-hidden dark:divide-slate-700']">
    <li v-for="row in rows" :key="row.id" data-question>
      <button type="button" class="flex w-full cursor-pointer items-start gap-4 px-4 py-4 text-left hover:bg-slate-50 sm:px-6 dark:hover:bg-white/[0.03]" :aria-expanded="opened === row.id" @click="toggle(row)">
        <span class="min-w-0 flex-1">
          <span class="block break-words text-base font-medium leading-relaxed text-slate-900 dark:text-white">{{ row.title }}</span>
          <span class="mt-0.5 block text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ isKm() ? row.student_kh : row.student }} · {{ isKm() ? row.course_kh : row.course }}<template v-if="row.lesson"> · {{ isKm() ? row.lesson_kh : row.lesson }}</template><template v-if="row.asked_at"> · {{ formatMoment(row.asked_at, isKm()) }}</template></span>
        </span>
        <span v-if="row.urgent && !row.answer" class="mt-0.5 inline-flex shrink-0 items-center gap-1.5 text-sm text-rose-700 dark:text-rose-300"><TriangleAlert class="size-4" aria-hidden="true" />{{ t('បន្ទាន់', 'Urgent') }}</span>
        <StatusMark class="mt-0.5" :state="row.state === 'solved' ? 'done' : row.state" />
        <ChevronDown class="mt-1 size-5 shrink-0 text-slate-500 transition-transform dark:text-slate-400" :class="{ 'rotate-180': opened === row.id }" aria-hidden="true" />
      </button>
      <form v-if="opened === row.id" class="space-y-3 px-4 pb-5 sm:px-6" novalidate @submit.prevent="save(row)">
        <p v-if="row.detail" class="max-w-3xl whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">{{ row.detail }}</p>
        <div class="max-w-3xl"><label :for="`answer-${row.id}`" :class="label">{{ t('ចម្លើយរបស់អ្នក', 'Your answer') }}</label><textarea :id="`answer-${row.id}`" v-model="form.answer" rows="4" maxlength="5000" :class="[field, look.focus]"></textarea><p v-if="form.errors.answer" role="alert" :class="problem">{{ form.errors.answer }}</p></div>
        <label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100"><input v-model="form.share" type="checkbox" class="size-5 accent-blue-600" />{{ t('ចែករំលែកជាមួយនិស្សិតទាំងអស់ក្នុងវគ្គ (មិនបង្ហាញឈ្មោះអ្នកសួរ)', 'Share with everyone in the course (without the name of who asked)') }}</label>
        <button type="submit" :disabled="form.processing" :class="[solid, look.solid]">{{ row.answer ? t('រក្សាទុកចម្លើយ', 'Save answer') : t('ផ្ញើចម្លើយ', 'Send answer') }}</button>
      </form>
    </li>
  </ul>
</template>
