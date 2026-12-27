<script setup lang="ts">
import ResultTable from './ResultTable.vue'
import { t, type Question } from './skill'
// What a code question gives: the tables of a query, or the input and output of a program.
defineProps<{ question: Question }>()
</script>

<template>
  <div v-if="question.tables" class="space-y-4" data-tables>
    <ResultTable v-for="table in question.tables" :key="table.name" code :caption="table.name" :columns="table.columns" :rows="table.rows" />
  </div>
  <dl v-else class="grid gap-3">
    <div v-if="question.inputs?.[0]" class="rounded-xl bg-(--d-raised) px-4 py-3"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('ឧទាហរណ៍ទិន្នន័យចូល', 'Example input') }}</dt><dd class="whitespace-pre-wrap font-mono text-sm leading-relaxed">{{ question.inputs[0].trim() }}</dd></div>
    <div class="rounded-xl bg-(--d-raised) px-4 py-3"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('លទ្ធផលត្រូវបង្ហាញ', 'Expected output') }}</dt><dd class="whitespace-pre-wrap font-mono text-sm leading-relaxed">{{ question.example }}</dd></div>
  </dl>
</template>
