<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Check, ChevronDown } from 'lucide-vue-next'
import { say, t } from '@/Components/Student/Skill/skill'
import ItemList from './ItemList.vue'
import { LAB, passed, share, upNext, type Path, type Track } from './lab'

// Courses in the order in which they are best learned.
const props = defineProps<{ paths: Path[]; tracks: Track[] }>()
const chosen = defineModel<string>({ required: true })
const phasesOf = (path: Path) => path.tracks.map(key => props.tracks.find(row => row.key === key)!)
const itemsOf = (path: Path) => phasesOf(path).flatMap(row => row.items)
const path = computed(() => props.paths.find(row => row.key === chosen.value)!)
const phases = computed(() => phasesOf(path.value))
const items = computed(() => itemsOf(path.value))
const next = computed(() => upNext(items.value))
const facts = computed(() => [
  { name: t('វគ្គ', 'Courses'), value: phases.value.length },
  { name: t('មេរៀន', 'Lessons'), value: items.value.filter(row => row.kind === 'lesson').length },
  { name: t('Lab', 'Labs'), value: items.value.filter(row => row.kind === 'lab').length },
  { name: t('ម៉ោង', 'Hours'), value: Math.round(items.value.reduce((sum, row) => sum + row.minutes, 0) / 60) },
])
const opened = ref<string[]>([])
watch(chosen, () => { opened.value = phases.value.filter(row => passed(row.items) < row.items.length).slice(0, 1).map(row => row.key) }, { immediate: true })
const toggle = (key: string) => { opened.value = opened.value.includes(key) ? opened.value.filter(row => row !== key) : [...opened.value, key] }
</script>

<template>
  <ul class="grid gap-3 md:grid-cols-3" data-paths>
    <li v-for="row in paths" :key="row.key"><button type="button" class="path edge-light nav-motion" :class="chosen === row.key && 'is-on'" :aria-pressed="chosen === row.key" :data-path-key="row.key" @click="chosen = row.key">
      <img :src="row.icon" alt="" width="40" height="40" class="size-10 shrink-0" />
      <span class="min-w-0 flex-1 text-left"><span class="edge-title block truncate text-[17px] font-medium leading-relaxed">{{ say(row.name) }}</span><span class="block text-[13.5px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ t(`${row.tracks.length} វគ្គ`, `${row.tracks.length} courses`) }} · {{ share(itemsOf(row)) }}%</span></span>
    </button></li>
  </ul>

  <section class="mt-5 rounded-[28px] border border-(--d-line) bg-(--d-panel)" :aria-label="say(path.name)" data-path-detail>
    <div class="grid gap-x-12 gap-y-6 border-b border-(--d-line) px-5 py-6 sm:px-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
      <div class="min-w-0">
        <h2 class="text-[24px] font-light leading-[1.6]">{{ say(path.name) }}</h2>
        <p class="mt-1 max-w-[68ch] text-[15.5px] leading-[1.9] text-(color:--d-muted)">{{ say(path.goal) }}</p>
        <Link v-if="next" :href="`${LAB}/${next.slug}`" class="dash-solid mt-5 inline-flex h-12 max-w-full px-6 text-[15px]" data-path-go><span class="truncate">{{ items.some(row => row.state === 'open' || row.state === 'passed') ? t('បន្តរៀន', 'Continue') : t('ចាប់ផ្តើមផ្លូវនេះ', 'Start this path') }}</span><ArrowRight class="size-4 shrink-0" aria-hidden="true" /></Link>
        <p v-else class="mt-5 inline-flex items-center gap-2 text-[15px] text-(color:--d-done)"><Check class="size-5" aria-hidden="true" />{{ t('អ្នកបានបញ្ចប់ផ្លូវនេះ', 'You have finished this path') }}</p>
      </div>
      <dl class="grid grid-cols-4 gap-x-6 sm:gap-x-9"><div v-for="fact in facts" :key="fact.name"><dd class="text-[28px] font-light leading-snug tabular-nums">{{ fact.value }}</dd><dt class="whitespace-nowrap text-[13px] leading-relaxed text-(color:--d-muted)">{{ fact.name }}</dt></div></dl>
    </div>

    <ol class="px-5 py-6 sm:px-7" data-phases>
      <li v-for="(row, i) in phases" :key="row.key" class="phase" :data-phase="row.key">
        <span class="num" :class="passed(row.items) === row.items.length && 'is-done'"><Check v-if="passed(row.items) === row.items.length" class="size-4" aria-hidden="true" /><template v-else>{{ i + 1 }}</template></span>
        <div class="min-w-0 overflow-hidden rounded-2xl border border-(--d-line)">
          <button type="button" class="head" :aria-expanded="opened.includes(row.key)" :aria-controls="`phase-${row.key}`" @click="toggle(row.key)">
            <img :src="row.icon" alt="" width="32" height="32" class="size-8 shrink-0" />
            <span class="min-w-0 flex-1 text-left"><span class="block truncate text-[16px] leading-relaxed">{{ say(row.name) }}</span><span class="block truncate text-[13.5px] leading-relaxed text-(color:--d-muted)">{{ say(row.about) }}</span></span>
            <span class="shrink-0 text-[14px] tabular-nums text-(color:--d-muted)">{{ passed(row.items) }}/{{ row.items.length }}</span>
            <ChevronDown class="nav-motion size-5 shrink-0 text-(color:--d-muted) transition-transform duration-200" :class="opened.includes(row.key) && 'rotate-180'" aria-hidden="true" />
          </button>
          <div v-if="opened.includes(row.key)" :id="`phase-${row.key}`" class="border-t border-(--d-line)"><ItemList :items="row.items" /></div>
        </div>
      </li>
    </ol>
  </section>
</template>

<style scoped>
.path { position: relative; display: flex; width: 100%; min-width: 0; align-items: center; gap: 16px; border: 1px solid var(--d-line); border-radius: 28px; background: var(--d-panel); padding: 16px 18px; cursor: pointer; }
.path.is-on { border-color: var(--d-accent); }
.phase { position: relative; display: grid; grid-template-columns: 34px minmax(0, 1fr); gap: 16px; padding-bottom: 16px; }
.phase:last-child { padding-bottom: 0; }
.phase:not(:last-child)::before { content: ''; position: absolute; top: 52px; bottom: -14px; left: 16.5px; width: 1px; background: var(--d-line-strong); }
.num { display: grid; width: 34px; height: 34px; margin-top: 16px; place-items: center; border: 1px solid var(--d-line-strong); border-radius: 999px; font-size: 14px; font-variant-numeric: tabular-nums; }
.num.is-done { border-color: var(--d-done); color: var(--d-done); }
.head { display: flex; width: 100%; min-width: 0; align-items: center; gap: 14px; padding: 11px 18px; cursor: pointer; }
.head:hover { background: color-mix(in srgb, var(--d-ink) 4%, transparent); }
.head:focus-visible { outline: 2px solid var(--d-accent); outline-offset: -2px; border-radius: 28px; }
@media (max-width: 639px) { .phase { grid-template-columns: minmax(0, 1fr); } .phase::before, .num { display: none !important; } }
</style>
