<script setup lang="ts">
// The E-LMS signature: one line linking completed lessons, the current lesson and the ones
// after it. Used in the dashboard hero and on course pages only.
// Built from counts (done / total). A long course is shown as a window around the current
// lesson, with dashed gaps standing for lessons left out.
import { computed } from 'vue'
import { Check } from 'lucide-vue-next'

const props = withDefaults(defineProps<{
  total: number
  done: number
  /** Full sentence for screen readers, e.g. "Lesson 2 of 3 is next. 1 completed." */
  ariaLabel: string
  /** Short caption under the current lesson, e.g. "Lesson 2" */
  currentCaption?: string
  /** Most nodes drawn before the path is windowed */
  maxNodes?: number
}>(), { maxNodes: 11 })

type State = 'done' | 'current' | 'todo'
type Item = { kind: 'node'; index: number; state: State } | { kind: 'gap'; state: State }

const items = computed<Item[]>(() => {
  const total = Math.max(0, Math.floor(props.total))
  const done = Math.max(0, Math.min(total, Math.floor(props.done)))
  if (total === 0) return []
  const state = (i: number): State => (i < done ? 'done' : i === done ? 'current' : 'todo')

  let indices: number[]
  if (total <= props.maxNodes) {
    indices = Array.from({ length: total }, (_, i) => i)
  } else {
    const cur = Math.min(done, total - 1)
    const set = new Set<number>([0, total - 1])
    for (let i = cur - 2; i <= cur + 3; i++) if (i >= 0 && i < total) set.add(i)
    indices = [...set].sort((a, b) => a - b)
  }

  const out: Item[] = []
  indices.forEach((i, k) => {
    if (k > 0 && i - indices[k - 1] > 1) out.push({ kind: 'gap', state: state(i - 1) })
    out.push({ kind: 'node', index: i, state: state(i) })
  })
  return out
})

// A link is "walked" (primary) when the lesson it leads to is done or current.
const walked = (item: Item) => item.state === 'done' || item.state === 'current'
</script>

<template>
  <div role="img" :aria-label="ariaLabel" class="w-full">
    <div class="relative flex items-center w-full h-7" aria-hidden="true">
      <template v-for="(item, k) in items" :key="k">
        <span
          v-if="k > 0"
          :class="[
            'flex-1 min-w-2',
            item.kind === 'gap' ? 'h-0 border-t-2 border-dashed' : 'h-0.5 rounded-full',
            item.kind === 'gap'
              ? (walked(item) ? 'border-primary' : 'border-border-strong/60')
              : (walked(item) ? 'bg-primary' : 'bg-border'),
          ]"
        ></span>
        <span v-if="item.kind === 'node'" class="relative flex items-center justify-center shrink-0">
          <span
            v-if="item.state === 'done'"
            class="flex items-center justify-center w-5 h-5 rounded-full bg-primary text-on-primary"
          >
            <Check class="w-3 h-3" :stroke-width="3.2" />
          </span>
          <span
            v-else-if="item.state === 'current'"
            class="flex items-center justify-center w-7 h-7 rounded-full border-2 border-primary bg-primary-soft"
          >
            <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
          </span>
          <span v-else class="w-3.5 h-3.5 rounded-full border-2 border-border-strong bg-surface"></span>
        </span>
        <!-- Gaps are links, not nodes: nothing more to draw -->
      </template>
    </div>
    <div v-if="currentCaption" class="relative h-6" aria-hidden="true">
      <template v-for="(item, k) in items" :key="`c${k}`">
        <span
          v-if="item.kind === 'node' && item.state === 'current'"
          class="absolute top-0.5 text-caption font-semibold text-primary whitespace-nowrap"
          :style="
            k === 0 ? { left: '0' }
            : k === items.length - 1 ? { right: '0' }
            : { left: `${(k / (items.length - 1)) * 100}%`, transform: 'translateX(-50%)' }
          "
        >{{ currentCaption }}</span>
      </template>
    </div>
  </div>
</template>
