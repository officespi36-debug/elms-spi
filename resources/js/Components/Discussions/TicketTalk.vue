<script setup lang="ts">
import { formatMoment } from '@/composables/cambodiaTime'
import { isKm, looks, t, type Look, type TicketRow } from './desk'

defineProps<{ row: TicketRow; look: Look; mine: 'student' | 'staff' }>()
</script>

<template>
  <ol class="max-w-3xl space-y-3">
    <li v-for="(m, i) in row.messages" :key="i" data-message class="flex" :class="m.by === mine ? 'justify-end' : 'justify-start'">
      <div class="max-w-[88%] rounded-2xl px-4 py-3" :class="m.by === mine ? [look === 'staff' ? 'bg-blue-600 text-white' : 'bg-violet-600 text-white', 'rounded-br-sm'] : 'rounded-bl-sm bg-slate-100 text-slate-900 dark:bg-white/[0.07] dark:text-slate-100'">
        <p class="text-[13px] leading-relaxed">{{ m.by === mine ? t('អ្នក', 'You') : m.by === 'staff' ? t('ការិយាល័យជំនួយ', 'Support office') : m.name || row.student }}<template v-if="m.at"> · {{ formatMoment(m.at, isKm()) }}</template></p>
        <p class="mt-0.5 whitespace-pre-line break-words text-[15px] leading-relaxed">{{ m.text }}</p>
        <a v-if="!i && row.picture" :href="row.picture" target="_blank" rel="noopener" class="mt-2.5 block"><img :src="row.picture" :alt="t('រូបភាពភ្ជាប់', 'Attached picture')" class="max-h-72 rounded-lg" loading="lazy" /></a>
      </div>
    </li>
  </ol>
</template>
