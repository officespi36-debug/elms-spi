<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Check, ChevronRight, Lock } from 'lucide-vue-next'
import { glyph, t } from '@/Components/Student/Lab/work'
import { kindName, workNote, type WorkItem } from './path'

// The quizzes and assignments of the course. Before enrolling they can be seen, not opened.
defineProps<{ items: WorkItem[]; open: boolean }>()
</script>

<template>
  <ul>
    <li v-for="item in items" :key="item.id">
      <component :is="open ? Link : 'div'" v-bind="open ? { href: item.href } : {}" class="nav-motion flex min-h-[52px] items-center gap-3.5 rounded-[16px] px-4 py-2 text-[15px] leading-relaxed transition-colors" :class="open ? 'text-(color:--d-ink) hover:bg-(--d-raised)' : 'text-(color:--d-muted)'" :data-work="item.id">
        <Check v-if="item.passed" class="size-5 shrink-0 text-(color:--d-done)" aria-hidden="true" />
        <img v-else :src="glyph(item.kind === 'assignment' ? 'assignment' : 'quiz')" alt="" width="22" height="22" class="size-[22px] shrink-0" />
        <span class="min-w-0 flex-1">{{ item.title }}<span class="block text-sm leading-relaxed" :class="item.passed ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'">{{ kindName(item) }}<template v-if="open">, {{ workNote(item) }}</template></span></span>
        <ChevronRight v-if="open" class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
        <template v-else><Lock class="size-[18px] shrink-0" aria-hidden="true" /><span class="sr-only">{{ t('ជាប់សោ', 'Locked') }}</span></template>
      </component>
    </li>
  </ul>
</template>
