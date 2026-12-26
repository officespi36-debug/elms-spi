<script setup lang="ts">
import { nextTick, onMounted, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { BookOpen, CheckCheck, ChevronDown, ThumbsUp, Trash2 } from 'lucide-vue-next'
import { formatMoment } from '@/composables/cambodiaTime'
import { useAppToast } from '@/composables/useAppToast'
import { recordQuestionView, toggleHelpful } from '@/Services/discussionApi'
import StatusMark from '@/Components/Discussions/StatusMark.vue'
import { isKm, looks, quiet, t, type QuestionRow } from '@/Components/Discussions/desk'

// The student's own questions, or (`shared`) answers their teachers shared with everyone.
const props = defineProps<{ rows: QuestionRow[]; shared: boolean; openId: number | null }>()
const look = looks.student
const toast = useAppToast()
const opened = ref<number | null>(props.openId)
const viewed = new Set<number>()

const patch = (id: number, change: Partial<QuestionRow>) => router.replaceProp('rows', (old: unknown) => (old as QuestionRow[]).map(row => (row.id === id ? { ...row, ...change } : row)))
const seen = (row: QuestionRow) => {
  if (!props.shared || viewed.has(row.id)) return
  viewed.add(row.id)
  recordQuestionView(row.id).then(res => { if (res.views !== row.views) patch(row.id, { views: res.views }) }).catch(() => viewed.delete(row.id))
}
const toggle = (row: QuestionRow) => {
  opened.value = opened.value === row.id ? null : row.id
  if (opened.value) seen(row)
}
onMounted(async () => {
  const row = props.rows.find(item => item.id === opened.value)
  if (!row) return
  seen(row)
  await nextTick()
  document.getElementById(`question-${row.id}`)?.scrollIntoView({ block: 'center' })
})
const helpful = async (row: QuestionRow) => {
  try {
    const res = await toggleHelpful(row.id)
    patch(row.id, { is_helpful: res.helpful, helpful: res.helpful_votes })
  } catch {
    toast.error(t('រក្សាទុកមិនបាន សូមសាកម្តងទៀត។', 'Could not save. Try again.'))
  }
}
const solve = (row: QuestionRow) => router.post(`/student/discussions/questions/${row.id}/solve`, {}, { preserveScroll: true, preserveState: true })
const remove = (row: QuestionRow) => {
  if (confirm(t('លុបសំណួរនេះ?', 'Delete this question?'))) router.delete(`/student/discussions/questions/${row.id}`, { preserveScroll: true, preserveState: true })
}
</script>

<template>
  <ul :class="[look.card, 'divide-y divide-slate-200 overflow-hidden dark:divide-white/[0.08]']">
    <li v-for="row in rows" :id="`question-${row.id}`" :key="row.id" data-question>
      <button type="button" class="flex w-full cursor-pointer items-start gap-4 px-4 py-4 text-left transition-colors hover:bg-slate-50 sm:px-6 dark:hover:bg-white/[0.03]" :aria-expanded="opened === row.id" @click="toggle(row)">
        <span class="min-w-0 flex-1">
          <span class="block break-words text-base font-medium leading-relaxed text-slate-900 dark:text-white">{{ row.title }}</span>
          <span class="mt-0.5 block text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ isKm() ? row.course_kh : row.course }}<template v-if="row.lesson"> · {{ isKm() ? row.lesson_kh : row.lesson }}</template><template v-if="!shared && row.asked_at"> · {{ formatMoment(row.asked_at, isKm()) }}</template></span>
        </span>
        <StatusMark v-if="!shared" class="mt-0.5" :state="row.state === 'solved' ? 'done' : row.state" />
        <ChevronDown class="mt-1 size-5 shrink-0 text-slate-500 transition-transform dark:text-slate-400" :class="{ 'rotate-180': opened === row.id }" aria-hidden="true" />
      </button>

      <div v-if="opened === row.id" class="px-4 pb-5 sm:px-6">
        <p v-if="row.detail" class="max-w-3xl whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">{{ row.detail }}</p>
        <div v-if="row.answer" data-answer class="mt-3 max-w-3xl rounded-xl bg-slate-100 px-4 py-3.5 dark:bg-white/[0.06]">
          <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300"><span class="font-medium" :class="look.text">{{ row.answered_by || t('គ្រូ', 'Teacher') }}</span><template v-if="row.answered_at"> · {{ formatMoment(row.answered_at, isKm()) }}</template></p>
          <p class="mt-1 whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-900 dark:text-white">{{ row.answer }}</p>
        </div>
        <p v-else class="mt-3 text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ t('គ្រូមិនទាន់ឆ្លើយ។ អ្នកនឹងទទួលការជូនដំណឹងពេលមានចម្លើយ។', 'Not answered yet. You will be notified when there is an answer.') }}</p>
        <div class="-ml-2.5 mt-2 flex flex-wrap items-center gap-1">
          <button v-if="row.answer" type="button" :aria-pressed="row.is_helpful" :class="[quiet, row.is_helpful && look.text]" @click="helpful(row)"><ThumbsUp class="size-4" :fill="row.is_helpful ? 'currentColor' : 'none'" aria-hidden="true" />{{ t('មានប្រយោជន៍', 'Helpful') }} <span class="tabular-nums">{{ row.helpful }}</span></button>
          <button v-if="!shared && row.answer" type="button" :class="quiet" @click="solve(row)"><CheckCheck class="size-4" aria-hidden="true" />{{ row.state === 'solved' ? t('មិនទាន់យល់ទេ', 'Not solved yet') : t('យល់ហើយ', 'Mark as solved') }}</button>
          <Link v-if="row.lesson_href" :href="row.lesson_href" :class="quiet"><BookOpen class="size-4" aria-hidden="true" />{{ t('បើកមេរៀន', 'Open lesson') }}</Link>
          <button v-if="!shared && !row.answer" type="button" :class="quiet" @click="remove(row)"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
          <span v-if="shared" class="ml-2.5 text-sm tabular-nums text-slate-600 dark:text-slate-300">{{ t(`អ្នកមើល ${row.views}`, `${row.views} views`) }}</span>
          <span v-else class="ml-2.5 text-sm tabular-nums text-slate-600 dark:text-slate-300">{{ row.code }}</span>
        </div>
      </div>
    </li>
  </ul>
</template>
