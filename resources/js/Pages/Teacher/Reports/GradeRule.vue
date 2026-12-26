<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { SlidersHorizontal, X } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { partName, type GradeWeights } from '@/Components/courseResult'
import { card, dialogBox, field, primary, quiet, round, soft, wrong } from '../Quizzes/styles'

// How this course works out its result. Nothing is assumed: without weights the page shows a plain average.
const props = defineProps<{ courseId: number; weights: GradeWeights | null }>()
const km = computed(() => i18n.locale.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const parts = ['quizzes', 'exams', 'assignments', 'attendance'] as const

const dialog = ref<HTMLDialogElement>()
const form = useForm<GradeWeights & { remove: boolean }>({ quizzes: 0, exams: 0, assignments: 0, attendance: 0, pass_mark: 50, remove: false })
const total = computed(() => parts.reduce((sum, part) => sum + (Number(form[part]) || 0), 0))
const open = () => {
  form.clearErrors()
  Object.assign(form, props.weights ?? { quizzes: 0, exams: 0, assignments: 0, attendance: 0, pass_mark: 50 }, { remove: false })
  dialog.value?.showModal()
}
const save = (remove = false) => {
  if (!remove && total.value !== 100) return
  form.remove = remove
  form.put(`/teacher/reports/courses/${props.courseId}/rule`, { preserveScroll: true, onSuccess: () => dialog.value?.close() })
}
</script>

<template>
  <section :class="[card, 'flex flex-wrap items-center justify-between gap-4 p-5']" data-rule>
    <div class="min-w-0">
      <h3 class="font-bold text-slate-900 dark:text-white">{{ t('លក្ខខណ្ឌគណនាលទ្ធផល', 'How the result is worked out') }}</h3>
      <p v-if="weights" :class="['mt-1', soft]"><template v-for="p in parts.filter(p => weights![p])" :key="p">{{ partName(p, km) }} {{ weights[p] }}% · </template>{{ t(`ពិន្ទុជាប់ ${weights.pass_mark}%`, `Pass mark ${weights.pass_mark}%`) }}</p>
      <p v-else :class="['mt-1', soft]">{{ t('មិនទាន់កំណត់។ ឥឡូវគិតជាមធ្យមធម្មតា ហើយមិនទាន់បង្ហាញជាប់ ឬធ្លាក់ទេ។', 'Not set yet. The page shows a plain average, without pass or fail.') }}</p>
    </div>
    <button type="button" :class="quiet" data-rule-open @click="open"><SlidersHorizontal class="h-4 w-4" aria-hidden="true" />{{ weights ? t('កែលក្ខខណ្ឌ', 'Edit') : t('កំណត់លក្ខខណ្ឌ', 'Set it') }}</button>

    <dialog ref="dialog" :class="[dialogBox, 'max-w-lg']" aria-labelledby="rule-title">
      <form class="space-y-5 p-5 sm:p-6" @submit.prevent="save()">
        <div class="flex items-start justify-between gap-3">
          <div><h2 id="rule-title" class="text-lg font-bold">{{ t('លក្ខខណ្ឌគណនាលទ្ធផល', 'How the result is worked out') }}</h2><p :class="['mt-1', soft]">{{ t('ដាក់ភាគរយនៃផ្នែកនីមួយៗ ឲ្យសរុបស្មើ 100', 'Give each part its share, 100 in all') }}</p></div>
          <button type="button" :class="round" :aria-label="t('បិទ', 'Close')" @click="dialog?.close()"><X class="h-5 w-5" aria-hidden="true" /></button>
        </div>
        <div class="space-y-3">
          <label v-for="p in parts" :key="p" class="flex items-center justify-between gap-4 text-sm font-semibold">{{ partName(p, km) }}<span class="flex items-center gap-2"><input v-model.number="form[p]" :name="p" type="number" inputmode="numeric" min="0" max="100" required :class="[field, '!w-24 text-right tabular-nums']" />%</span></label>
          <p class="flex items-center justify-between gap-4 border-t border-slate-200 pt-3 text-sm font-semibold dark:border-slate-800" aria-live="polite"><span>{{ t('សរុប', 'Total') }}</span><span data-rule-total class="tabular-nums" :class="total === 100 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300'">{{ total }}%</span></p>
          <label class="flex items-center justify-between gap-4 text-sm font-semibold">{{ t('ពិន្ទុជាប់', 'Pass mark') }}<span class="flex items-center gap-2"><input v-model.number="form.pass_mark" name="pass_mark" type="number" inputmode="numeric" min="1" max="100" required :class="[field, '!w-24 text-right tabular-nums']" />%</span></label>
        </div>
        <p v-if="total !== 100" :class="wrong">{{ total < 100 ? t(`នៅខ្វះ ${100 - total}%`, `${100 - total}% still to share out`) : t(`លើស ${total - 100}%`, `${total - 100}% too much`) }}</p>
        <p v-if="form.hasErrors" role="alert" :class="wrong">{{ t('រក្សាទុកមិនបាន សូមពិនិត្យលេខម្តងទៀត', 'Could not save. Please check the numbers.') }}</p>
        <div class="flex flex-wrap justify-end gap-2">
          <button v-if="weights" type="button" :class="[quiet, 'sm:mr-auto']" :disabled="form.processing" data-rule-remove @click="save(true)">{{ t('ប្រើមធ្យមធម្មតាវិញ', 'Back to the plain average') }}</button>
          <button type="submit" :class="primary" :disabled="form.processing || total !== 100" data-rule-save>{{ t('រក្សាទុក', 'Save') }}</button>
        </div>
      </form>
    </dialog>
  </section>
</template>
