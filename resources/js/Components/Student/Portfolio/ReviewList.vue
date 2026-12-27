<script setup lang="ts">
import { say, t, when } from '@/Components/Student/Lab/work'
import ProjectStatus from './ProjectStatus.vue'
import type { Review } from './project'

defineProps<{ reviews: Review[] }>()
</script>

<template>
  <section v-if="reviews.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5" data-reviews>
    <h2 class="text-[17px] font-medium leading-relaxed">{{ t('មតិពីគ្រូ', 'Teacher review') }}</h2>
    <ol class="mt-3 space-y-4"><li v-for="review in reviews" :key="review.id" class="border-t border-(--d-line) pt-4"><ProjectStatus :status="review.decision" /><p v-if="review.comment" class="mt-1.5 whitespace-pre-wrap text-[15px] leading-relaxed [overflow-wrap:anywhere]">{{ review.comment }}</p><p class="mt-1 text-[13px] leading-relaxed text-(color:--d-muted)">{{ [say(review.by), when(review.at)].filter(Boolean).join(' · ') }}</p></li></ol>
  </section>
</template>
