<script setup lang="ts">
import { computed } from 'vue'
import { CheckCheck, Clock, MessageCircleReply } from 'lucide-vue-next'
import { t } from './desk'

// waiting = nobody answered yet, answered = there is a reply, done = finished
const props = defineProps<{ state: 'waiting' | 'answered' | 'done'; text?: string }>()
const mark = computed(() => ({
  waiting: { icon: Clock, name: t('រង់ចាំចម្លើយ', 'Waiting'), tone: 'text-amber-800 dark:text-amber-300' },
  answered: { icon: MessageCircleReply, name: t('បានឆ្លើយ', 'Answered'), tone: 'text-emerald-700 dark:text-emerald-300' },
  done: { icon: CheckCheck, name: t('ដោះស្រាយរួច', 'Solved'), tone: 'text-slate-600 dark:text-slate-300' },
}[props.state]))
</script>

<template>
  <span class="inline-flex shrink-0 items-center gap-1.5 text-sm leading-relaxed" :class="mark.tone"><component :is="mark.icon" class="size-4" aria-hidden="true" />{{ text || mark.name }}</span>
</template>
