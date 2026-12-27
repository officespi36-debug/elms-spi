<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ChevronRight } from 'lucide-vue-next'
import { formatMoment } from '@/composables/cambodiaTime'
import { exerciseGlyph, say, spent, t, type Try } from './skill'

defineProps<{ rows: Try[]; named?: boolean; current?: number }>()
</script>

<template>
  <ul class="divide-y divide-(--d-line) rounded-[18px] border border-(--d-line) bg-(--d-panel)" data-history>
    <li v-for="row in rows" :key="row.id">
      <Link :href="`/student/skill-practice/${row.slug}?try=${row.id}`" class="row" :class="row.id === current && 'is-on'" :aria-current="row.id === current || undefined" :data-try="row.id">
        <img v-if="named" :src="exerciseGlyph(row)" alt="" width="32" height="32" class="size-8 shrink-0" />
        <span class="min-w-0 flex-1">
          <span class="block truncate text-[15px] leading-relaxed">{{ named ? say(row.title) : t(`លើកទី ${row.number}`, `Try ${row.number}`) }}</span>
          <span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)"><template v-if="named">{{ t(`លើកទី ${row.number}`, `Try ${row.number}`) }} · </template>{{ formatMoment(row.at, t('km', 'en') === 'km') }}</span>
        </span>
        <span v-if="named" class="hidden w-20 shrink-0 text-right text-sm text-(color:--d-muted) md:block">{{ spent(row.seconds) }}</span>
        <span v-if="named" class="hidden w-20 shrink-0 text-right text-sm tabular-nums text-(color:--d-muted) sm:block">+{{ row.xp }} XP</span>
        <span class="w-20 shrink-0 text-right"><span class="block text-lg font-light leading-snug tabular-nums">{{ row.percent }}%</span><span class="block text-[13px]" :class="row.passed ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'">{{ row.passed ? t('ជាប់', 'Passed') : t('មិនទាន់ជាប់', 'Not yet') }}</span></span>
        <ChevronRight class="size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
      </Link>
    </li>
  </ul>
</template>

<style scoped>
.row { display: flex; min-height: 68px; align-items: center; gap: 14px; padding: 10px 18px; }
.row:hover, .row.is-on { background: color-mix(in srgb, var(--d-raised) 55%, transparent); }
li:first-child .row { border-radius: 17px 17px 0 0; }
li:last-child .row { border-radius: 0 0 17px 17px; }
li:only-child .row { border-radius: 17px; }
</style>
