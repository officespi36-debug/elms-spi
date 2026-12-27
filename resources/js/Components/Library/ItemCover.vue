<script setup lang="ts">
import { ref, watch } from 'vue'
import { categoryColour, categoryGlyph, formatName, type Category, type Format } from './library'

// The cover picture of a book, or a plain one in the colour of its shelf.
const props = defineProps<{ cover?: string | null; category: Category; format: Format; small?: boolean }>()
const broken = ref(false)
watch(() => props.cover, () => { broken.value = false })
</script>

<template>
  <span class="cover relative block aspect-[3/4] overflow-hidden" :class="small ? 'rounded-md' : 'rounded-xl'" :style="{ '--c': categoryColour[category] }">
    <img v-if="cover && !broken" :src="cover" alt="" loading="lazy" decoding="async" class="size-full object-cover" @error="broken = true" />
    <template v-else>
      <span class="absolute inset-y-0 left-0" :class="small ? 'w-[3px]' : 'w-2'" :style="{ background: 'var(--c)' }"></span>
      <span class="grid size-full place-items-center pl-1.5"><img :src="categoryGlyph(category)" alt="" width="72" height="72" :class="small ? 'size-5' : 'size-14 sm:size-[72px]'" /></span>
    </template>
    <span v-if="!small" class="absolute bottom-2.5 right-2.5 rounded-md bg-(--d-canvas) px-2 py-0.5 text-[12px] leading-relaxed text-(color:--d-ink)">{{ formatName(format) }}</span>
  </span>
</template>

<style scoped>
.cover { background: color-mix(in srgb, var(--c) 13%, var(--d-panel)); }
</style>
