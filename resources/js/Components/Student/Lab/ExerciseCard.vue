<script setup lang="ts">
import { computed } from 'vue'
import { RotateCcw } from 'lucide-vue-next'
import { say, t, type Exercise } from './work'

const props = defineProps<{ exercises: Exercise[]; current: string | null }>()
const emit = defineEmits<{ load: [exercise: Exercise | null] }>()
const now = computed(() => props.exercises.find(row => row.id === props.current))
</script>

<template>
  <section class="rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-6" data-exercises>
    <div class="flex flex-wrap gap-2" role="group" :aria-label="t('ជ្រើសលំហាត់', 'Choose an exercise')">
      <button v-for="row in exercises" :key="row.id" type="button" class="pick" :class="row.id === current && 'is-on'" :aria-pressed="row.id === current" :data-exercise="row.id" @click="row.id !== current && emit('load', row)">{{ say(row.title) }}</button>
      <button type="button" class="pick" :class="!current && 'is-on'" :aria-pressed="!current" data-exercise="free" @click="current && emit('load', null)">{{ t('អនុវត្តសេរី', 'Free practice') }}</button>
    </div>
    <template v-if="now">
      <ol class="mt-5 space-y-2.5">
        <li v-for="(step, i) in now.steps" :key="i" class="flex gap-3 text-[15px] leading-relaxed"><span class="w-4 shrink-0 tabular-nums text-(color:--d-muted)">{{ i + 1 }}.</span><span class="min-w-0">{{ say(step) }}</span></li>
      </ol>
      <button v-if="now.set" type="button" class="mt-4 inline-flex min-h-9 cursor-pointer items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" data-reload @click="emit('load', now)"><RotateCcw class="size-4" aria-hidden="true" />{{ t('ដាក់តម្លៃចាប់ផ្តើមឡើងវិញ', 'Load the starting values again') }}</button>
    </template>
    <p v-else class="mt-4 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('សាកអ្វីក៏បានតាមចិត្ត។ ការដំណើរការនីមួយៗត្រូវបានរក្សាក្នុងប្រវត្តិ។', 'Try anything you like. Every run is kept in the history.') }}</p>
  </section>
</template>

<style scoped>
.pick { min-height: 40px; border: 1px solid var(--d-line-strong); border-radius: 999px; padding: 6px 14px; font-size: 14px; line-height: 1.6; text-align: left; cursor: pointer; transition: border-color .15s; }
.pick:hover { border-color: var(--d-ink); }
.pick.is-on { border-color: transparent; background: var(--d-ink); color: var(--d-canvas); }
</style>
