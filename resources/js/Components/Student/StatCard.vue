<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import StatDelta from '@/Components/Student/StatDelta.vue'
import { splitValue, type Stat } from '@/Components/Student/stat'

// One secondary figure, smaller and quieter than the StatStrip above it.
defineProps<{ stat: Stat; loading?: boolean }>()
</script>

<template>
  <div v-if="loading" class="ds rounded-card border border-line bg-surface p-4" aria-busy="true">
    <div class="flex items-center gap-2"><div class="ds-skeleton size-tile"></div><div class="ds-skeleton h-4 w-20"></div></div>
    <div class="ds-skeleton mt-2 h-5 w-12"></div>
    <div class="ds-skeleton mb-0.5 mt-2 h-4 w-24"></div>
  </div>
  <component
    :is="stat.href ? Link : 'div'"
    v-else
    :href="stat.href"
    :class="['ds block min-w-0 rounded-card border border-line bg-surface p-4', stat.href ? 'transition-colors duration-hover ease-ui hover:bg-hover' : '']"
  >
    <p class="flex min-h-tile items-center gap-2 text-label text-ink-muted">
      <span class="flex size-tile shrink-0 items-center justify-center rounded-control bg-fill text-ink-soft"><component :is="stat.icon" aria-hidden="true" /></span>
      <span class="line-clamp-2">{{ stat.label }}</span>
    </p>
    <p class="mt-1 flex flex-wrap items-baseline gap-x-2">
      <span class="whitespace-nowrap text-title">{{ splitValue(stat.value).number }}<span v-if="splitValue(stat.value).unit" class="ml-1 text-label">{{ splitValue(stat.value).unit }}</span></span>
      <StatDelta v-if="stat.delta" :delta="stat.delta" class="text-caption" />
      <span v-if="stat.alert" class="whitespace-nowrap text-caption font-medium text-danger">{{ stat.alert }}</span>
    </p>
    <p class="text-caption text-ink-muted">{{ stat.caption }}</p>
  </component>
</template>
