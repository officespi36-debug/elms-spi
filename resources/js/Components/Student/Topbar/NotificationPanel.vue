<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, CheckCheck } from 'lucide-vue-next'
import NotificationList, { type NotificationItem } from './NotificationList.vue'

// The list under the bell: unread first in the eye, grouped by day, one line saying what kind it is.
const props = defineProps<{ items: NotificationItem[]; lang: string }>()
const emit = defineEmits<{ open: [item: NotificationItem]; readAll: []; close: [] }>()

const km = computed(() => props.lang === 'km')
type Tab = 'all' | 'unread' | 'work' | 'news'
const NEWS: Array<NotificationItem['type']> = ['announcement', 'discussion', 'ai', 'payment', 'message', 'certificate', 'badge', 'info']
const tab = ref<Tab>('all')
const lists = computed<Record<Tab, NotificationItem[]>>(() => ({
  all: props.items,
  unread: props.items.filter(n => !n.read),
  work: props.items.filter(n => !NEWS.includes(n.type)),
  news: props.items.filter(n => NEWS.includes(n.type)),
}))
const tabs = computed<Array<[Tab, string]>>(() => (km.value
  ? [['all', 'ទាំងអស់'], ['unread', 'មិនទាន់អាន'], ['work', 'ការសិក្សា'], ['news', 'សារ']]
  : [['all', 'All'], ['unread', 'Unread'], ['work', 'Study'], ['news', 'Messages']]))
</script>

<template>
  <section data-topbar="notifications-panel" class="flex max-h-[calc(100dvh-90px)] flex-col sm:h-[min(44rem,calc(100dvh-90px))] sm:max-h-none" :aria-label="km ? 'ការជូនដំណឹង' : 'Notifications'" @click.stop>
    <header class="flex shrink-0 items-center justify-between gap-3 px-5 pb-2 pt-4">
      <h3 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ km ? 'ការជូនដំណឹង' : 'Notifications' }}</h3>
      <button v-if="lists.unread.length" type="button" class="-mr-2 inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg px-2 text-[13px] font-medium text-violet-600 transition-colors hover:bg-slate-100 dark:text-violet-300 dark:hover:bg-white/[0.06]" @click="emit('readAll')">
        <CheckCheck class="size-4" aria-hidden="true" />{{ km ? 'សម្គាល់ថាអានទាំងអស់' : 'Mark all as read' }}
      </button>
    </header>

    <div class="flex shrink-0 gap-1 overflow-x-auto px-3 pb-3 [scrollbar-width:none]" role="group" :aria-label="km ? 'ប្រភេទ' : 'Type'">
      <button
        v-for="[id, name] in tabs"
        :key="id"
        type="button"
        :aria-pressed="tab === id"
        class="h-9 shrink-0 cursor-pointer whitespace-nowrap rounded-lg px-2.5 text-sm transition-colors"
        :class="tab === id ? 'bg-slate-100 font-medium text-slate-900 dark:bg-white/[0.1] dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'"
        @click="tab = id"
      >{{ name }} <span class="ml-1 font-normal tabular-nums text-slate-500 dark:text-slate-400">{{ lists[id].length }}</span></button>
    </div>

    <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-2 pb-2">
      <NotificationList v-if="lists[tab].length" :items="lists[tab]" :lang="lang" @open="emit('open', $event)" />
      <div v-else class="flex h-full min-h-56 flex-col items-center justify-center px-6 text-center">
        <img :src="'/images/glyphs/ai.svg'" alt="" class="size-9" />
        <p class="mt-3 text-[15px] leading-relaxed text-slate-700 dark:text-slate-200">{{ tab === 'unread' && items.length ? (km ? 'អ្នកបានអានអស់ហើយ' : 'You’re all caught up') : (km ? 'មិនទាន់មានការជូនដំណឹងនៅទីនេះទេ' : 'Nothing here yet') }}</p>
      </div>
    </div>

    <Link href="/student/notifications" class="flex h-12 shrink-0 items-center justify-center border-t border-slate-200 text-sm font-medium text-violet-600 transition-colors hover:bg-slate-100 dark:border-white/[0.08] dark:text-violet-300 dark:hover:bg-white/[0.06]" @click="emit('close')">{{ km ? 'មើលការជូនដំណឹងទាំងអស់' : 'View all notifications' }}<ArrowRight class="ml-2 size-4" aria-hidden="true" /></Link>
  </section>
</template>
