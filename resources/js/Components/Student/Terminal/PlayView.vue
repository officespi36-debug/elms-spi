<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Search } from 'lucide-vue-next'
import { say, t, type Text } from '@/Components/Student/Skill/skill'
import { LAB, type OtherLab, type Playground, type PlayType } from './lab'

const props = defineProps<{ playgrounds: Playground[]; labs: OtherLab[] }>()
const words = ref('')
const type = ref<'' | PlayType>('')
const types = computed(() => [['', t('ទាំងអស់', 'All')], ['system', t('ប្រព័ន្ធ', 'Systems')], ['network', t('បណ្តាញ', 'Networks')], ['container', 'Container'], ['code', t('កូដ', 'Code')]] as const)
const fits = (...texts: Text[]) => {
  const all = texts.map(row => `${row.km} ${row.en ?? ''}`).join(' ').toLowerCase()
  return words.value.trim().toLowerCase().split(/\s+/).every(word => all.includes(word))
}
const places = computed(() => props.playgrounds.filter(row => (!type.value || row.type === type.value) && fits(row.title, row.about)))
const others = computed(() => (type.value && type.value !== 'code' ? [] : props.labs.filter(row => fits(row.title))))
</script>

<template>
  <div class="flex flex-wrap items-center gap-3">
    <label class="relative min-w-0 flex-1 basis-[260px] sm:max-w-[360px]"><span class="sr-only">{{ t('ស្វែងរកកន្លែងសាក', 'Search the playgrounds') }}</span><Search class="pointer-events-none absolute left-4 top-1/2 size-[18px] -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" /><input v-model="words" type="search" maxlength="60" autocomplete="off" :placeholder="t('ស្វែងរក', 'Search')" class="h-11 w-full rounded-full border border-(--d-line-strong) bg-(--d-panel) pl-11 pr-4 text-[15px] outline-none placeholder:text-(color:--d-muted) focus:border-(--d-accent)" data-search></label>
    <div class="flex flex-wrap gap-2" role="group" :aria-label="t('ប្រភេទ', 'Type')"><button v-for="row in types" :key="row[0]" type="button" class="h-11 cursor-pointer rounded-full border px-4 text-[14.5px]" :class="type === row[0] ? 'border-transparent bg-(--d-ink) text-(color:--d-canvas)' : 'border-(--d-line-strong) hover:border-(--d-ink)'" :aria-pressed="type === row[0]" :data-type="row[0] || 'all'" @click="type = row[0]">{{ row[1] }}</button></div>
  </div>

  <section v-if="places.length" class="mt-6" aria-labelledby="play-title">
    <h2 id="play-title" class="text-[20px] font-light leading-[1.6]">{{ t('ម៉ាស៊ីនត្រៀមរួច', 'Machines that are ready') }}</h2>
    <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('គ្មានភារកិច្ច គ្មានម៉ោងកំណត់', 'No task and no time limit') }}</p>
    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" data-playgrounds>
      <li v-for="row in places" :key="row.slug"><Link :href="`${LAB}/${row.slug}`" class="play edge-light nav-motion" :data-play="row.slug"><img :src="row.icon" alt="" width="36" height="36" class="size-9 shrink-0" /><span class="min-w-0 flex-1"><span class="edge-title block truncate text-[16px] font-medium leading-relaxed">{{ say(row.title) }}</span><span class="about text-[13.5px] leading-[1.7] text-(color:--d-muted)">{{ say(row.about) }}</span></span></Link></li>
    </ul>
  </section>

  <section v-if="others.length" class="mt-9" aria-labelledby="labs-title">
    <h2 id="labs-title" class="text-[20px] font-light leading-[1.6]">{{ t('បន្ទប់ពិសោធន៍ IT ផ្សេងទៀត', 'Other IT labs') }}</h2>
    <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សរសេរកូដ និងដំណើរការវាភ្លាមៗ', 'Write code and run it at once') }}</p>
    <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" data-labs>
      <li v-for="row in others" :key="row.href"><Link :href="row.href" class="play is-small edge-light nav-motion"><img :src="row.icon" alt="" width="28" height="28" class="size-7 shrink-0" /><span class="edge-title min-w-0 flex-1 truncate text-[15px] leading-relaxed" :title="say(row.title)">{{ say(row.title) }}</span><ArrowRight class="edge-arrow size-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /></Link></li>
    </ul>
  </section>
  <p v-if="!places.length && !others.length" class="mt-10 text-center text-[15.5px] leading-relaxed text-(color:--d-muted)" role="status" data-none>{{ t('រកមិនឃើញទេ។ សាកពាក្យផ្សេង ឬប្រភេទផ្សេង។', 'Nothing was found. Try another word or another type.') }}</p>
</template>

<style scoped>
.play { position: relative; display: flex; height: 100%; min-width: 0; align-items: center; gap: 14px; border: 1px solid var(--d-line); border-radius: 24px; background: var(--d-panel); padding: 16px 18px; }
.play.is-small { padding: 12px 16px; }
.about { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
</style>
