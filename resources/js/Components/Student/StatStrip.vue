<script lang="ts">
// Figures count up once per page load, not on every visit to the dashboard or data refresh.
let hasCounted = false
</script>

<script setup lang="ts">
import { onBeforeMount, onBeforeUnmount, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CircleAlert, RefreshCw } from 'lucide-vue-next'
import AppButton from '@/Components/Student/AppButton.vue'
import StatDelta from '@/Components/Student/StatDelta.vue'
import StateMessage from '@/Components/Student/StateMessage.vue'
import { splitValue, type Stat } from '@/Components/Student/stat'

// The main figures in one surface, set apart by hairlines: four across, two by two when narrow.
const props = defineProps<{
  items: Stat[]
  label: string
  lang: string
  loading?: boolean
  error?: boolean
}>()
const emit = defineEmits<{ retry: [] }>()

const COUNT_MS = 600
const progress = ref(1)
let frame = 0
const countUp = () => {
  if (hasCounted || props.loading || !props.items.length) return
  hasCounted = true
  if (typeof window === 'undefined' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  progress.value = 0
  const started = performance.now()
  const step = (now: number) => {
    const p = Math.min(Math.max(now - started, 0) / COUNT_MS, 1)
    progress.value = 1 - Math.pow(1 - p, 3)
    if (p < 1) frame = requestAnimationFrame(step)
  }
  frame = requestAnimationFrame(step)
}
onBeforeMount(countUp)
watch(() => props.loading, countUp)
onBeforeUnmount(() => cancelAnimationFrame(frame))

const number = (value: string | number) => {
  const text = splitValue(value).number
  return progress.value < 1 ? text.replace(/\d+/g, n => String(Math.round(Number(n) * progress.value))) : text
}
</script>

<template>
  <section class="ds @container overflow-hidden rounded-card border border-line bg-surface" :aria-label="label" :aria-busy="loading || undefined">
    <StateMessage v-if="error" tone="error" :icon="CircleAlert" :text="lang === 'km' ? 'មិនអាចផ្ទុកស្ថិតិបានទេ' : 'Could not load your figures'">
      <AppButton :icon="RefreshCw" @click="emit('retry')">{{ lang === 'km' ? 'ព្យាយាមម្តងទៀត' : 'Try again' }}</AppButton>
    </StateMessage>

    <!-- Cells overlap the frame by 1px, so only the lines between them show. -->
    <ul v-else class="-mb-px -mr-px grid grid-cols-2 @2xl:grid-cols-4">
      <template v-if="loading">
        <li v-for="n in 4" :key="n" class="strip-cell p-4">
          <div class="flex h-tile items-center gap-2"><div class="ds-skeleton size-tile"></div><div class="ds-skeleton h-4 w-20"></div></div>
          <div class="ds-skeleton mt-3 h-7 w-16"></div>
          <div class="ds-skeleton mb-px mt-2 h-4 w-28"></div>
        </li>
      </template>
      <template v-else>
        <li v-for="item in items" :key="item.key" class="strip-cell flex">
          <component
            :is="item.href ? Link : 'div'"
            :href="item.href"
            :class="['block w-full min-w-0 p-4 focus-visible:-outline-offset-2!', item.href ? 'transition-colors duration-hover ease-ui hover:bg-hover' : '']"
          >
            <p class="flex min-h-tile items-center gap-2 text-label text-ink-muted">
              <span class="flex size-tile shrink-0 items-center justify-center rounded-control bg-fill text-ink-soft"><component :is="item.icon" aria-hidden="true" /></span>
              <span class="line-clamp-2">{{ item.label }}</span>
            </p>
            <p class="mt-2 flex items-baseline gap-1 whitespace-nowrap text-metric">
              {{ number(item.value) }}<span v-if="splitValue(item.value).unit" class="text-label">{{ splitValue(item.value).unit }}</span>
            </p>
            <p class="flex flex-wrap items-center gap-x-1 text-caption text-ink-muted">
              <StatDelta v-if="item.delta" :delta="item.delta" />{{ item.caption }}
            </p>
          </component>
        </li>
      </template>
    </ul>
  </section>
</template>

<style scoped>
.strip-cell {
  border-right: 1px solid var(--ds-line);
  border-bottom: 1px solid var(--ds-line);
}
</style>
