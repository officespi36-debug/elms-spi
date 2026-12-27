<script setup lang="ts">
import { points, statusName, type SentStatus } from './work'

defineProps<{ status: SentStatus; score?: number | null }>()
const colour = { submitted: 'bg-[#3d8bff]', returned: 'bg-(--d-accent)', graded: 'bg-(--d-done)' }
</script>

<template>
  <span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap text-sm" :data-status="status"><span class="size-2 rounded-full" :class="colour[status]" aria-hidden="true" />{{ statusName(status) }}<b v-if="status === 'graded'" class="font-medium tabular-nums">{{ points(score ?? null) }}/100</b></span>
</template>
