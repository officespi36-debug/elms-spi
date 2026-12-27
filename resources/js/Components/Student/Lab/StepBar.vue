<script setup lang="ts">
// Where the student is in a lab: exercise, run, save, submit, grade.
import { computed } from 'vue'
import Steps from './Steps.vue'
import { t } from './work'

const props = defineProps<{ loaded: boolean; ran: boolean; saved: boolean; sent: boolean; graded: boolean }>()
const steps = computed(() => [
  { name: t('លំហាត់', 'Exercise'), done: props.loaded },
  { name: t('ដំណើរការ', 'Run'), done: props.ran },
  { name: t('រក្សាទុក', 'Save'), done: props.saved },
  { name: t('ប្រគល់', 'Submit'), done: props.sent },
  { name: t('ពិន្ទុពីគ្រូ', 'Teacher grade'), done: props.graded },
])
</script>

<template><Steps :steps="steps" /></template>
