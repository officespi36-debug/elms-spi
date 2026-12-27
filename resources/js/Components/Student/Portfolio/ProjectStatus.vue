<script setup lang="ts">
import { statusDot, statusName, type ProjectStatus } from './project'

defineProps<{ status: ProjectStatus }>()
</script>

<template><span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap text-sm" :data-status="status"><span class="size-2 rounded-full" :class="statusDot[status]" aria-hidden="true" />{{ statusName(status) }}</span></template>
