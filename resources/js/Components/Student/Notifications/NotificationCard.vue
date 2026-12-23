<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'

const props = defineProps<{
  title: string
  time: string
  read: boolean
  status?: string
  tone?: 'good' | 'wait' | 'bad' | 'plain'
  actionLabel?: string
  actionHref?: string
}>()
const emit = defineEmits<{ toggleRead: []; open: [] }>()

const km = computed(() => i18n.locale.value === 'km')
const toneClass = computed(() => ({
  good: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
  wait: 'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
  bad: 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
  plain: 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200',
}[props.tone ?? 'plain']))
</script>

<template>
  <li
    data-notification
    :data-read="read"
    :class="['rounded-2xl border bg-white dark:bg-student-panel p-4 sm:p-5', read ? 'border-slate-200 dark:border-student-line' : 'border-[#7045F5]/45 dark:border-violet-400/50']"
  >
    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
      <div class="min-w-0 flex-1">
        <h3 :class="['text-[15px] text-slate-900 dark:text-white break-words', read ? 'font-semibold' : 'font-bold']">
          <span v-if="!read" class="mr-1.5 inline-block w-2 h-2 rounded-full bg-[#7045F5] dark:bg-violet-300 align-middle" aria-hidden="true"></span>
          <span v-if="!read" class="sr-only">{{ km ? 'មិនទាន់អាន៖' : 'Unread:' }}</span>
          {{ title }}
        </h3>
        <p v-if="time" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ time }}</p>
      </div>
      <span v-if="status" :class="['shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold', toneClass]">{{ status }}</span>
    </div>

    <div class="mt-3 space-y-2 text-sm text-slate-700 dark:text-slate-200 break-words"><slot /></div>

    <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
      <button
        type="button"
        class="h-9 px-3.5 rounded-full text-[13px] font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10 transition-colors cursor-pointer"
        @click="emit('toggleRead')"
      >{{ read ? (km ? 'សម្គាល់ថាមិនទាន់អាន' : 'Mark as unread') : (km ? 'សម្គាល់ថាបានអាន' : 'Mark as read') }}</button>
      <slot name="actions" />
      <Link
        v-if="actionHref"
        :href="actionHref"
        class="inline-flex items-center h-9 px-4 rounded-full bg-[#7045F5] hover:bg-[#5f36e0] text-white text-[13px] font-semibold transition-colors"
        @click="emit('open')"
      >{{ actionLabel }}</Link>
    </div>
  </li>
</template>
