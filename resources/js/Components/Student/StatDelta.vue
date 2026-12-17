<script setup lang="ts">
import { TrendingDown, TrendingUp } from 'lucide-vue-next'
import { deltaText, isDown } from '@/Components/Student/stat'

defineProps<{ delta: string }>()
</script>

<template>
  <span :class="['inline-flex items-center gap-1 whitespace-nowrap font-medium', isDown(delta) ? 'text-danger' : 'text-success']">
    <component :is="isDown(delta) ? TrendingDown : TrendingUp" class="size-3.5!" aria-hidden="true" />
    <span class="sr-only">{{ isDown(delta) ? '−' : '+' }}</span>{{ deltaText(delta) }}
  </span>
</template>
