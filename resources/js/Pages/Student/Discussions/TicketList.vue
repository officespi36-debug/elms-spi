<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { CheckCheck, ChevronDown } from 'lucide-vue-next'
import { formatMoment } from '@/composables/cambodiaTime'
import MessageBox from '@/Components/Discussions/MessageBox.vue'
import StatusMark from '@/Components/Discussions/StatusMark.vue'
import TicketTalk from '@/Components/Discussions/TicketTalk.vue'
import { categoryName, isKm, looks, quiet, t, type TicketRow } from '@/Components/Discussions/desk'

const props = defineProps<{ rows: TicketRow[]; openId: number | null }>()
const opened = ref<number | null>(props.openId)
const text = ref('')
const busy = ref(false)
const error = ref('')
const send = (row: TicketRow, data: { message?: string; done?: boolean }) => {
  busy.value = true
  error.value = ''
  router.post(`/student/discussions/tickets/${row.id}/reply`, data, {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { text.value = '' },
    onError: errors => { error.value = Object.values(errors)[0] as string },
    onFinish: () => { busy.value = false },
  })
}
const toggle = (id: number) => { opened.value = opened.value === id ? null : id; text.value = '' }
</script>

<template>
  <ul :class="[looks.student.card, 'divide-y divide-slate-200 overflow-hidden dark:divide-white/[0.08]']">
    <li v-for="row in rows" :key="row.id" data-ticket>
      <button type="button" class="flex w-full cursor-pointer items-start gap-4 px-4 py-4 text-left transition-colors hover:bg-slate-50 sm:px-6 dark:hover:bg-white/[0.03]" :aria-expanded="opened === row.id" @click="toggle(row.id)">
        <span class="min-w-0 flex-1"><span class="block break-words text-base font-medium leading-relaxed text-slate-900 dark:text-white">{{ row.subject }}</span><span class="mt-0.5 block text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ row.code }} · {{ categoryName(row.category) }}<template v-if="row.at"> · {{ formatMoment(row.at, isKm()) }}</template></span></span>
        <StatusMark class="mt-0.5" :state="row.state === 'open' ? 'waiting' : row.state" />
        <ChevronDown class="mt-1 size-5 shrink-0 text-slate-500 transition-transform dark:text-slate-400" :class="{ 'rotate-180': opened === row.id }" aria-hidden="true" />
      </button>
      <div v-if="opened === row.id" class="px-4 pb-5 sm:px-6">
        <TicketTalk :row="row" look="student" mine="student" />
        <MessageBox v-model="text" class="mt-4 max-w-3xl" :name="row.state === 'done' ? t('នៅមានបញ្ហា? សរសេរដើម្បីបើកឡើងវិញ', 'Still a problem? Write to reopen') : t('សរសេរសារ', 'Write a message')" :busy="busy" :error="error" @send="send(row, { message: text.trim() })" />
        <button v-if="row.state !== 'done'" type="button" :disabled="busy" :class="[quiet, '-ml-2.5 mt-2']" @click="send(row, { done: true })"><CheckCheck class="size-4" aria-hidden="true" />{{ t('បញ្ហាដោះស្រាយរួច', 'My problem is solved') }}</button>
      </div>
    </li>
  </ul>
</template>
