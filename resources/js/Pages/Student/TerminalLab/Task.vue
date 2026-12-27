<script setup lang="ts">
import { onMounted, shallowRef } from 'vue'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import LabDesk from '@/Components/Student/Terminal/LabDesk.vue'
import { say, type Text } from '@/Components/Student/Skill/skill'
import type { Run, TaskHead, TaskPage, TaskRow } from '@/Components/Student/Terminal/lab'
import { prepare, type World, type WorldSpec } from '@/lab/shell'

const props = defineProps<{ task: TaskPage; spec: WorldSpec; world: string | null; run: Run; contents: TaskRow[]; next: TaskHead | null; limit: number; solutionAfter: number }>()
const name = (text: Text) => say(text)
// Some machines are set up by commands first, so they are ready a moment after the page.
const machines = shallowRef<World | null>(null)
onMounted(async () => { machines.value = await prepare(props.spec, props.world) })
</script>

<template>
  <StudentLayout :title="name(task.title)"><LabDesk v-if="machines" :key="task.slug" v-bind="$props" :machines="machines" /></StudentLayout>
</template>
