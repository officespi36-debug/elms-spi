<script setup lang="ts">
import { computed } from 'vue'
import { courseIcon, courseIconFromText, courseLogo } from './courseIcons'

// The real logo of the technology a course teaches; other subjects get a line icon.
const props = defineProps<{ title: string; type?: string | null; major?: string | null }>()
const logo = computed(() => courseLogo(props.title))
const icon = computed(() => (props.type ? courseIcon(props.type) : courseIconFromText(`${props.title} ${props.major || ''}`)))
</script>

<template>
  <img v-if="logo" :src="logo" alt="" decoding="async" class="object-contain" />
  <component v-else :is="icon" :stroke-width="1.5" aria-hidden="true" />
</template>
