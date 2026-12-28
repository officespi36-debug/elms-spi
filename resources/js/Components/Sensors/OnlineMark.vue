<script setup lang="ts">
import { t } from '@/Components/Student/Lab/work'

defineProps<{ online: boolean; note?: string }>()
</script>

<template>
  <span class="inline-flex min-w-0 items-center gap-2 text-[14px] leading-relaxed text-(color:--d-muted)" :data-online="online"><span class="size-2 shrink-0 rounded-full" :class="online ? 'bg-(--d-done)' : 'bg-(--d-muted)'" aria-hidden="true"></span><span class="truncate">{{ online ? t('កំពុងភ្ជាប់', 'Online') : t('ដាច់ការតភ្ជាប់', 'Offline') }}<template v-if="note"> · {{ note }}</template></span></span>
</template>
