<script setup lang="ts">
import { computed } from 'vue'
// Text in which `this` is shown as code.
const props = defineProps<{ text: string }>()
const parts = computed(() => props.text.split('`').map((text, i) => ({ text, code: i % 2 === 1 })))
</script>

<template><span><template v-for="(part, i) in parts" :key="i"><code v-if="part.code">{{ part.text }}</code><template v-else>{{ part.text }}</template></template></span></template>

<style scoped>
code { border-radius: 6px; background: color-mix(in srgb, var(--d-accent) 13%, transparent); padding: 1px 6px; font-family: Consolas, 'SFMono-Regular', Menlo, monospace; font-size: .92em; overflow-wrap: anywhere; box-decoration-break: clone; -webkit-box-decoration-break: clone; }
</style>
