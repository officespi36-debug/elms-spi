<script setup lang="ts">
import { computed, ref } from 'vue'
import { say, t } from '@/Components/Student/Skill/skill'
import ItemList from './ItemList.vue'
import LabFilter from './LabFilter.vue'
import { passed, share, type Track } from './lab'

const props = defineProps<{ tracks: Track[] }>()
const chosen = defineModel<string>({ required: true })
const only = ref(false)
const track = computed(() => props.tracks.find(row => row.key === chosen.value)!)
const items = computed(() => track.value.items.filter(row => !only.value || row.kind === 'lab'))
</script>

<template>
  <div class="grid items-start gap-5 lg:grid-cols-[340px_minmax(0,1fr)]">
    <nav class="rounded-[28px] border border-(--d-line) bg-(--d-panel) p-2.5" :aria-label="t('វគ្គទាំងអស់', 'All courses')">
      <button v-for="row in tracks" :key="row.key" type="button" class="track" :class="chosen === row.key && 'is-on'" :aria-pressed="chosen === row.key" :data-track="row.key" @click="chosen = row.key">
        <img :src="row.icon" alt="" width="32" height="32" class="size-8 shrink-0" />
        <span class="min-w-0 flex-1 text-left">
          <span class="block truncate text-[15.5px] leading-relaxed" :title="say(row.name)">{{ say(row.name) }}</span>
          <span class="mt-1 flex items-center gap-3 text-[13px] leading-none tabular-nums text-(color:--d-muted)"><span class="h-1 flex-1 overflow-hidden rounded-full bg-(--d-line)"><span class="block h-full rounded-full bg-(--d-done)" :style="{ width: `${share(row.items)}%` }" /></span>{{ passed(row.items) }}/{{ row.items.length }}</span>
        </span>
      </button>
    </nav>

    <section class="min-w-0 overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)" :aria-label="say(track.name)">
      <div class="border-b border-(--d-line) px-5 py-5 sm:px-7">
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
          <div class="min-w-0"><h2 class="truncate text-[20px] font-medium leading-relaxed">{{ say(track.name) }}</h2><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ say(track.about) }}</p></div>
          <LabFilter v-model="only" />
        </div>
        <div class="mt-4 flex items-center gap-4 text-[14px] tabular-nums"><span class="h-1.5 flex-1 overflow-hidden rounded-full bg-(--d-line)"><span class="block h-full rounded-full bg-(--d-done)" :style="{ width: `${share(track.items)}%` }" /></span><span data-share>{{ share(track.items) }}%</span></div>
      </div>
      <ItemList :items="items" />
    </section>
  </div>
</template>

<style scoped>
.track { display: flex; width: 100%; min-width: 0; align-items: center; gap: 14px; border-radius: 22px; padding: 9px 12px; cursor: pointer; }
.track:hover { background: color-mix(in srgb, var(--d-ink) 5%, transparent); }
.track.is-on { background: color-mix(in srgb, var(--d-accent) 12%, var(--d-panel)); box-shadow: inset 0 0 0 1px var(--d-accent); }
</style>
