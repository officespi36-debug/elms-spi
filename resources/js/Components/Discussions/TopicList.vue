<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { CheckCheck, ChevronDown, Heart, Lock, LockOpen, MessageSquare, Pin, Trash2 } from 'lucide-vue-next'
import { formatMoment } from '@/composables/cambodiaTime'
import { recordThreadView, toggleThreadLike } from '@/Services/discussionApi'
import { useAppToast } from '@/composables/useAppToast'
import MessageBox from './MessageBox.vue'
import StatusMark from './StatusMark.vue'
import { isKm, looks, quiet, t, type Look, type TopicRow } from './desk'

// Topics of the courses, for students and for their teacher. `base` is where changes are sent.
const props = defineProps<{ rows: TopicRow[]; look: Look; base: string; openId?: number | null }>()
const toast = useAppToast()
const teacher = computed(() => props.look === 'staff')
const opened = ref<number | null>(props.openId ?? null)
const reply = ref('')
const busy = ref(false)
const error = ref('')
const viewed = new Set<number>()

const patch = (id: number, change: Partial<TopicRow>) =>
  router.replaceProp('rows', (old: unknown) => (old as TopicRow[]).map(row => (row.id === id ? { ...row, ...change } : row)))
const nameOf = (person: { name: string; name_kh: string; me: boolean }) => (person.me ? t('អ្នក', 'You') : isKm() ? person.name_kh : person.name)

const seen = (row: TopicRow) => {
  if (teacher.value || viewed.has(row.id)) return
  viewed.add(row.id)
  recordThreadView(row.id).then(res => { if (res.views !== row.views) patch(row.id, { views: res.views }) }).catch(() => viewed.delete(row.id))
}
const toggle = (row: TopicRow) => {
  opened.value = opened.value === row.id ? null : row.id
  reply.value = ''
  error.value = ''
  if (opened.value) seen(row)
}
onMounted(async () => {
  const row = props.rows.find(item => item.id === opened.value)
  if (!row) return
  seen(row)
  await nextTick()
  document.getElementById(`topic-${row.id}`)?.scrollIntoView({ block: 'center' })
})

const send = (row: TopicRow) => {
  busy.value = true
  error.value = ''
  router.post(`${props.base}/${row.id}/comments`, { content: reply.value.trim() }, {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { reply.value = '' },
    onError: errors => { error.value = Object.values(errors)[0] as string },
    onFinish: () => { busy.value = false },
  })
}
const like = async (row: TopicRow) => {
  try {
    const res = await toggleThreadLike(row.id)
    patch(row.id, { liked: res.liked, likes: res.likes_count })
  } catch {
    toast.error(t('រក្សាទុកមិនបាន សូមសាកម្តងទៀត។', 'Could not save. Try again.'))
  }
}
const change = (row: TopicRow, data: Record<string, boolean>) => router.patch(`${props.base}/${row.id}`, data, { preserveScroll: true, preserveState: true })
const solve = (row: TopicRow) => (teacher.value ? change(row, { solved: !row.solved }) : router.post(`${props.base}/${row.id}/solve`, {}, { preserveScroll: true, preserveState: true }))
const remove = (row: TopicRow) => {
  if (confirm(t(`លុបប្រធានបទ «${row.title}»?`, `Delete the topic "${row.title}"?`))) router.delete(`${props.base}/${row.id}`, { preserveScroll: true })
}
</script>

<template>
  <ul :class="[looks[look].card, 'divide-y divide-slate-200 overflow-hidden dark:divide-white/[0.08]']">
    <li v-for="row in rows" :id="`topic-${row.id}`" :key="row.id" data-topic-row>
      <button type="button" class="flex w-full cursor-pointer items-start gap-4 px-4 py-4 text-left transition-colors hover:bg-slate-50 sm:px-6 dark:hover:bg-white/[0.03]" :aria-expanded="opened === row.id" @click="toggle(row)">
        <span class="min-w-0 flex-1">
          <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <Pin v-if="row.pinned" class="size-4 shrink-0" :class="looks[look].text" :aria-label="t('ខ្ទាស់', 'Pinned')" />
            <span class="text-base font-medium leading-relaxed text-slate-900 break-words dark:text-white">{{ row.title }}</span>
            <StatusMark v-if="row.solved" state="done" />
            <span v-if="row.locked" class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-300"><Lock class="size-4" aria-hidden="true" />{{ t('បានបិទ', 'Closed') }}</span>
          </span>
          <span class="mt-0.5 block text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ nameOf(row.author) }}<template v-if="row.author.teacher && !row.author.me"> ({{ t('គ្រូ', 'teacher') }})</template> · {{ isKm() ? row.course_kh : row.course }}<template v-if="row.active_at"> · {{ formatMoment(row.active_at, isKm()) }}</template></span>
        </span>
        <span class="mt-1 inline-flex shrink-0 items-center gap-1.5 text-sm tabular-nums text-slate-600 dark:text-slate-300"><MessageSquare class="size-4" aria-hidden="true" /><span class="sr-only">{{ t('ចម្លើយ', 'Replies') }}</span>{{ row.replies.length }}</span>
        <ChevronDown class="mt-1 size-5 shrink-0 text-slate-500 transition-transform dark:text-slate-400" :class="{ 'rotate-180': opened === row.id }" aria-hidden="true" />
      </button>

      <div v-if="opened === row.id" class="px-4 pb-5 sm:px-6">
        <p class="max-w-3xl whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">{{ row.body }}</p>
        <div class="-ml-2.5 mt-2 flex flex-wrap items-center gap-1">
          <button v-if="!teacher" type="button" :aria-pressed="row.liked" :class="[quiet, row.liked && looks[look].text]" @click="like(row)"><Heart class="size-4" :fill="row.liked ? 'currentColor' : 'none'" aria-hidden="true" />{{ t('ចូលចិត្ត', 'Like') }} <span class="tabular-nums">{{ row.likes }}</span></button>
          <button v-if="row.can_solve" type="button" :class="quiet" @click="solve(row)"><CheckCheck class="size-4" aria-hidden="true" />{{ row.solved ? t('បើកឡើងវិញ', 'Reopen') : t('ដោះស្រាយរួច', 'Mark as solved') }}</button>
          <template v-if="teacher">
            <button type="button" :class="quiet" @click="change(row, { pinned: !row.pinned })"><Pin class="size-4" aria-hidden="true" />{{ row.pinned ? t('ដកខ្ទាស់', 'Unpin') : t('ខ្ទាស់', 'Pin') }}</button>
            <button type="button" :class="quiet" @click="change(row, { locked: !row.locked })"><component :is="row.locked ? LockOpen : Lock" class="size-4" aria-hidden="true" />{{ row.locked ? t('បើកទទួលចម្លើយ', 'Allow replies') : t('បិទចម្លើយ', 'Stop replies') }}</button>
          </template>
          <button v-if="row.can_delete" type="button" :class="quiet" @click="remove(row)"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
          <span class="ml-2.5 text-sm tabular-nums text-slate-600 dark:text-slate-300">{{ t(`អ្នកមើល ${row.views}`, `${row.views} views`) }}</span>
        </div>

        <ul v-if="row.replies.length" class="mt-4 max-w-3xl space-y-4 border-l-2 border-slate-200 pl-4 dark:border-white/[0.12]">
          <li v-for="item in row.replies" :key="item.id" data-reply>
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300"><span class="font-medium" :class="item.teacher ? looks[look].text : 'text-slate-900 dark:text-white'">{{ nameOf(item) }}<template v-if="item.teacher && !item.me"> ({{ t('គ្រូ', 'teacher') }})</template></span><template v-if="item.at"> · {{ formatMoment(item.at, isKm()) }}</template></p>
            <p class="mt-0.5 whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">{{ item.text }}</p>
          </li>
        </ul>
        <p v-if="row.locked" class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ t('គ្រូបានបិទប្រធានបទនេះ។', 'The teacher closed this topic.') }}</p>
        <MessageBox v-if="!row.locked || teacher" v-model="reply" :look="look" class="mt-4 max-w-3xl" :name="t('សរសេរចម្លើយ', 'Write a reply')" :button="t('ឆ្លើយ', 'Reply')" :busy="busy" :error="error" :max="3000" @send="send(row)" />
      </div>
    </li>
  </ul>
</template>
