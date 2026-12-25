<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Bell, CheckCheck } from 'lucide-vue-next'
import NotificationList, { type NotificationItem } from './NotificationList.vue'

// The list under the bell: unread first in the eye, grouped by day, one line saying what kind it is.
const props = defineProps<{ items: NotificationItem[]; lang: string }>()
const emit = defineEmits<{ open: [item: NotificationItem]; readAll: []; close: [] }>()

const km = computed(() => props.lang === 'km')
const tab = ref<'all' | 'unread'>('all')
const unread = computed(() => props.items.filter(n => !n.read).length)
const shown = computed(() => (tab.value === 'unread' ? props.items.filter(n => !n.read) : props.items))

</script>

<template>
  <section data-topbar="notifications-panel" class="flex max-h-[calc(100dvh-90px)] flex-col sm:max-h-[min(38rem,calc(100dvh-90px))]" :aria-label="km ? 'ការជូនដំណឹង' : 'Notifications'" @click.stop>
    <header class="flex shrink-0 items-center justify-between gap-3 px-5 pb-3 pt-4">
      <h3 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ km ? 'ការជូនដំណឹង' : 'Notifications' }}</h3>
      <button v-if="unread" type="button" class="-mr-2 inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg px-2 text-[13px] font-medium text-violet-600 transition-colors hover:bg-slate-100 dark:text-violet-300 dark:hover:bg-white/[0.06]" @click="emit('readAll')">
        <CheckCheck class="size-4" aria-hidden="true" />{{ km ? 'សម្គាល់ថាអានទាំងអស់' : 'Mark all as read' }}
      </button>
    </header>

    <div class="flex shrink-0 gap-6 border-b border-slate-200 px-5 dark:border-white/[0.08]">
      <button
        v-for="t in (['all', 'unread'] as const)"
        :key="t"
        type="button"
        :aria-pressed="tab === t"
        class="-mb-px h-10 cursor-pointer border-b-2 text-sm transition-colors"
        :class="tab === t ? 'border-violet-600 font-medium text-slate-900 dark:border-violet-400 dark:text-white' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'"
        @click="tab = t"
      >{{ t === 'all' ? (km ? 'ទាំងអស់' : 'All') : (km ? 'មិនទាន់អាន' : 'Unread') }} <span class="ml-0.5 tabular-nums">{{ t === 'all' ? items.length : unread }}</span></button>
    </div>

    <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-2 pb-2">
      <NotificationList :items="shown" :lang="lang" @open="emit('open', $event)" />
      <div v-if="!shown.length" class="flex flex-col items-center px-6 py-12 text-center">
        <Bell class="size-7 text-slate-400" :stroke-width="1.5" aria-hidden="true" />
        <p class="mt-3 text-[15px] leading-relaxed text-slate-900 dark:text-white">{{ tab === 'unread' ? (km ? 'អ្នកបានអានទាំងអស់ហើយ' : 'You have read everything') : (km ? 'មិនទាន់មានការជូនដំណឹង' : 'No notifications yet') }}</p>
        <p class="mt-1 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400">{{ km ? 'កិច្ចការ ពិន្ទុ និងសេចក្តីប្រកាសថ្មីនឹងបង្ហាញនៅទីនេះ។' : 'New tasks, marks and notices appear here.' }}</p>
      </div>
    </div>

    <Link href="/student/notifications" class="flex h-12 shrink-0 items-center justify-center border-t border-slate-200 text-sm font-medium text-violet-600 transition-colors hover:bg-slate-100 dark:border-white/[0.08] dark:text-violet-300 dark:hover:bg-white/[0.06]" @click="emit('close')">{{ km ? 'មើលការជូនដំណឹងទាំងអស់' : 'View all notifications' }}</Link>
  </section>
</template>
