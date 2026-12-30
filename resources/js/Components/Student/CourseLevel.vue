<script setup lang="ts">
import { computed } from 'vue'
import { useLanguage } from '@/Services/i18n'

const props = defineProps<{ level?: string | null }>()
const { t } = useLanguage()
const STEPS: Record<string, number> = { beginner: 1, intermediate: 2, advanced: 3 }
const key = computed(() => (props.level || '').toLowerCase())
const step = computed(() => STEPS[key.value] || 0)
</script>

<template>
  <span v-if="step" class="inline-flex items-center gap-1.5">
    <span class="inline-flex h-3.5 items-end gap-0.5" aria-hidden="true"><i v-for="n in 3" :key="n" class="w-1 rounded-[1px]" :class="n <= step ? 'bg-(--d-accent)' : 'bg-(--d-line-strong)'" :style="{ height: `${2 + n * 4}px` }"></i></span>{{ t(`browse_level_${key}`) }}
  </span>
</template>
