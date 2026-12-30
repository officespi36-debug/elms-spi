<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Check } from 'lucide-vue-next'
import { glyph, say, t } from '@/Components/Student/Skill/skill'
import ProgressRing from './ProgressRing.vue'
import { LAB, nextLabel, passed, share, upNext, type Track } from './lab'

// The courses that the student has begun, with the next step of each.
const props = defineProps<{ tracks: Track[]; last: string | null; xp: number }>()
const emit = defineEmits<{ course: [key: string]; all: [] }>()
const all = computed(() => props.tracks.flatMap(row => row.items))
const mine = computed(() => props.tracks.filter(row => row.items.some(item => item.state === 'passed' || item.state === 'open')).map(track => ({ track, next: upNext(track.items) })))
const now = computed(() => {
  const here = mine.value.find(row => row.next && row.track.items.some(item => item.slug === props.last)) ?? mine.value.find(row => row.next)
  if (!here) return null
  const last = here.track.items.find(item => item.slug === props.last)
  return { track: here.track, item: last?.state === 'open' ? last : here.next! }
})
const facts = computed(() => [
  { name: t('Lab ជាប់', 'Labs passed'), value: passed(all.value.filter(row => row.kind === 'lab')) },
  { name: t('មេរៀនបានអាន', 'Lessons read'), value: passed(all.value.filter(row => row.kind === 'lesson')) },
  { name: t('វគ្គបានចប់', 'Courses finished'), value: props.tracks.filter(row => passed(row.items) === row.items.length).length },
  { name: 'XP', value: props.xp },
])
</script>

<template>
  <div class="grid items-stretch gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
    <section v-if="now" class="flex min-w-0 flex-col gap-5 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-6 sm:flex-row sm:items-center sm:px-7" :aria-label="t('បន្តពីកន្លែងដែលឈប់', 'Continue where you stopped')" data-continue>
      <img :src="now.track.icon" alt="" width="56" height="56" class="size-14 shrink-0" />
      <div class="min-w-0 flex-1">
        <p class="truncate text-[14px] leading-relaxed text-(color:--d-muted)">{{ say(now.track.name) }} · {{ nextLabel(now.item) }}</p>
        <h2 class="truncate text-[22px] font-light leading-[1.7]" :title="say(now.item.title)">{{ say(now.item.title) }}</h2>
        <div class="mt-2 flex items-center gap-4 text-[14px] tabular-nums text-(color:--d-muted)"><span class="h-1.5 max-w-[320px] flex-1 overflow-hidden rounded-full bg-(--d-line)"><span class="block h-full rounded-full bg-(--d-done)" :style="{ width: `${share(now.track.items)}%` }" /></span>{{ share(now.track.items) }}%</div>
      </div>
      <Link :href="`${LAB}/${now.item.slug}`" class="dash-solid h-12 shrink-0 px-6 text-[15px]" data-continue-go>{{ t('បន្តរៀន', 'Continue') }}<ArrowRight class="size-4 shrink-0" aria-hidden="true" /></Link>
    </section>
    <section v-else class="flex min-w-0 items-center gap-5 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-5 py-6 sm:px-7">
      <img :src="glyph('present')" alt="" width="48" height="48" class="size-12 shrink-0" /><p class="text-[17px] leading-relaxed">{{ t('អ្នកបានបញ្ចប់វគ្គដែលបានចាប់ផ្តើមទាំងអស់។', 'You have finished every course that you began.') }}</p>
    </section>
    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 rounded-[28px] border border-(--d-line) bg-(--d-panel) px-6 py-5" data-facts><div v-for="fact in facts" :key="fact.name"><dd class="text-[26px] font-light leading-snug tabular-nums">{{ fact.value }}</dd><dt class="truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ fact.name }}</dt></div></dl>
  </div>

  <section class="mt-8" aria-labelledby="mine-title">
    <div class="flex items-center justify-between gap-4"><h2 id="mine-title" class="truncate text-[20px] font-light leading-[1.6]">{{ t('វគ្គដែលកំពុងរៀន', 'Courses you have begun') }}</h2><button type="button" class="min-h-11 shrink-0 cursor-pointer text-[14.5px] text-(color:--d-muted) underline-offset-4 hover:text-(color:--d-ink) hover:underline" @click="emit('all')">{{ t('មើលវគ្គទាំងអស់', 'See all courses') }}</button></div>
    <ul class="mt-3 grid gap-3 md:grid-cols-2" data-mine>
      <li v-for="row in mine" :key="row.track.key"><button type="button" class="card edge-light nav-motion" :data-mine-course="row.track.key" @click="emit('course', row.track.key)">
        <ProgressRing :value="share(row.track.items)" :icon="row.track.icon" />
        <span class="min-w-0 flex-1 text-left"><span class="edge-title block truncate text-[16.5px] font-medium leading-relaxed">{{ say(row.track.name) }}</span><span v-if="row.next" class="block truncate text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('បន្ទាប់៖', 'Next:') }} {{ say(row.next.title) }}</span><span v-else class="flex items-center gap-1.5 text-[14px] leading-relaxed text-(color:--d-done)"><Check class="size-4" aria-hidden="true" />{{ t('ចប់ហើយ', 'Finished') }}</span></span>
        <span class="shrink-0 text-[14.5px] tabular-nums">{{ passed(row.track.items) }}/{{ row.track.items.length }}</span>
      </button></li>
    </ul>
  </section>
</template>

<style scoped>
.card { position: relative; display: flex; width: 100%; min-width: 0; align-items: center; gap: 18px; border: 1px solid var(--d-line); border-radius: 24px; background: var(--d-panel); padding: 16px 20px; cursor: pointer; }
</style>
