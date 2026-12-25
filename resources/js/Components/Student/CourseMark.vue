<script setup lang="ts">
import { computed } from 'vue'
import { courseLogo, coursePicture } from './courseIcons'

// The real logo of the technology a course teaches; other subjects get a colour icon.
const props = defineProps<{ title: string; type?: string | null; major?: string | null }>()
const src = computed(() => courseLogo(props.title) || coursePicture(props.type, `${props.title} ${props.major || ''}`))
</script>

<template>
  <img :src="src" alt="" decoding="async" class="object-contain" />
</template>
