<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Check, Lock } from 'lucide-vue-next'
import LevelMark from '@/Components/Student/Skill/LevelMark.vue'
import { glyph, say, t } from '@/Components/Student/Skill/skill'
import { LAB, type TaskRow } from './lab'

// The lessons and labs of a course. "small" is the list beside a terminal.
defineProps<{ items: TaskRow[]; small?: boolean; current?: string }>()
const action = (row: TaskRow) => ({ new: row.kind === 'lesson' ? t('អាន', 'Read') : t('ចាប់ផ្តើម', 'Start'), open: t('បន្ត', 'Continue'), passed: row.kind === 'lesson' ? t('អានម្តងទៀត', 'Read again') : t('ធ្វើម្តងទៀត', 'Practise again'), locked: '' })[row.state]
</script>

<template>
  <ol :class="small && 'is-small'" data-days>
    <li v-for="row in items" :key="row.slug" class="day" :class="{ 'is-locked': row.state === 'locked', 'is-here': row.slug === current }" :data-item="row.slug" :data-kind="row.kind" :data-day="row.day || null" :data-state="row.state">
      <img :src="glyph(row.kind === 'lesson' ? 'lesson' : 'terminal')" alt="" width="30" height="30" class="pic shrink-0" />
      <div class="min-w-0 flex-1">
        <h3 class="truncate leading-relaxed" :class="small ? 'text-[15px]' : 'text-[16px]'" :title="say(row.title)"><Link v-if="row.state !== 'locked'" :href="`${LAB}/${row.slug}`" class="day-link" :aria-current="row.slug === current ? 'page' : undefined">{{ say(row.title) }}</Link><template v-else>{{ say(row.title) }}</template></h3>
        <p class="flex flex-wrap items-center gap-x-3 text-[13.5px] leading-relaxed text-(color:--d-muted)">
          <span>{{ row.kind === 'lesson' ? t('មេរៀន', 'Lesson') : `Lab ${row.day}` }}</span><span>{{ t(`${row.minutes} នាទី`, `${row.minutes} min`) }}</span>
          <template v-if="row.kind === 'lab' && !small"><LevelMark :level="row.level" /><span :class="row.state === 'passed' && 'text-(color:--d-done)'">{{ row.state === 'passed' ? t(`ទទួលបាន ${row.earned} XP`, `${row.earned} XP earned`) : `${row.xp} XP` }}</span></template>
        </p>
      </div>
      <span v-if="row.state === 'locked'" class="inline-flex shrink-0 items-center gap-2 text-[13.5px] text-(color:--d-muted)"><span v-if="!small" class="hidden sm:inline">{{ t(`បើកក្រោយ Lab ${row.day - 1}`, `Opens after lab ${row.day - 1}`) }}</span><Lock class="size-4" aria-hidden="true" /><span class="sr-only" :class="!small && 'sm:hidden'">{{ t('ជាប់សោ', 'Locked') }}</span></span>
      <template v-else>
        <span v-if="!small" class="go max-sm:hidden" :class="row.state !== 'passed' && 'is-main'" aria-hidden="true">{{ action(row) }}</span>
        <span class="tick" :class="row.state === 'passed' && 'is-done'"><Check v-if="row.state === 'passed'" class="size-3.5" stroke-width="3" aria-hidden="true" /><span class="sr-only">{{ row.state === 'passed' ? t('រួចហើយ', 'Done') : t('មិនទាន់រួច', 'Not done yet') }}</span></span>
      </template>
    </li>
  </ol>
</template>

<style scoped>
.day { position: relative; display: flex; align-items: center; gap: 16px; padding: 13px 20px; }
.day + .day { border-top: 1px solid var(--d-line); }
.pic { width: 30px; height: 30px; }
.day:not(.is-locked):hover { background: color-mix(in srgb, var(--d-ink) 4%, transparent); }
.day.is-locked h3 { color: var(--d-muted); }
.day.is-locked .pic { opacity: .45; }
.day.is-here { background: color-mix(in srgb, var(--d-accent) 12%, var(--d-panel)); box-shadow: inset 3px 0 0 var(--d-accent); }
.tick { display: grid; width: 22px; height: 22px; flex-shrink: 0; place-items: center; border: 1.5px solid var(--d-line-strong); border-radius: 999px; }
.tick.is-done { border-color: var(--d-done); color: var(--d-done); }
.day-link::after { content: ''; position: absolute; inset: 0; }
.day-link:focus-visible { outline: none; }
.day:has(.day-link:focus-visible) { outline: 2px solid var(--d-accent); outline-offset: -2px; }
.go { flex-shrink: 0; border: 1px solid var(--d-line-strong); border-radius: 999px; padding: 5px 18px; font-size: 14px; line-height: 1.7; white-space: nowrap; }
.go.is-main { border-color: transparent; background: var(--d-ink); color: var(--d-canvas); }
.is-small .day { gap: 13px; padding: 10px 20px; }
.is-small .pic { width: 24px; height: 24px; }
@media (min-width: 640px) { .day { padding: 13px 28px; } .is-small .day { padding: 10px 24px; } }
</style>
