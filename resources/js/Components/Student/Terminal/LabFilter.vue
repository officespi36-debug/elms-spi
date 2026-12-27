<script setup lang="ts">
import { t } from '@/Components/Student/Skill/skill'
// Every lesson and lab of a course, or only the labs.
const only = defineModel<boolean>({ required: true })
</script>

<template>
  <div class="inline-flex shrink-0 rounded-full border border-(--d-line-strong) p-[3px]" role="group" :aria-label="t('បង្ហាញ', 'Show')" data-filter>
    <button v-for="row in ([[false, t('ទាំងអស់', 'All')], [true, t('តែ lab', 'Labs only')]] as const)" :key="String(row[0])" type="button" class="h-9 cursor-pointer whitespace-nowrap rounded-full px-4 text-[14px]" :class="only === row[0] ? 'bg-(--d-ink) text-(color:--d-canvas)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" :aria-pressed="only === row[0]" :data-only="row[0] ? 'labs' : 'all'" @click="only = row[0]">{{ row[1] }}</button>
  </div>
</template>
