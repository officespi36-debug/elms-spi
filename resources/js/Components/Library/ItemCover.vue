<script setup lang="ts">
import { ref, watch } from 'vue'
import { categoryColour, categoryGlyph, formatName, type Category, type Format } from './library'

// The cover picture of a book, or a bound one in the colour of its shelf with the title on it.
const props = defineProps<{ cover?: string | null; title?: string; category: Category; format: Format; small?: boolean }>()
const broken = ref(false)
watch(() => props.cover, () => { broken.value = false })
</script>

<template>
  <span class="cover relative block aspect-[3/4] overflow-hidden" :class="small ? 'rounded-md' : 'rounded-l-[5px] rounded-r-xl'" :style="{ '--c': categoryColour[category] }" aria-hidden="true">
    <template v-if="cover && !broken">
      <img :src="cover" alt="" loading="lazy" decoding="async" class="size-full object-cover" @error="broken = true" />
      <span v-if="!small" class="absolute bottom-2 right-2 rounded-md bg-[#fbf7ee] px-2 text-[12px] font-medium leading-[1.8] text-[#2a2620]">{{ formatName(format) }}</span>
    </template>
    <span v-else-if="small" class="grid size-full place-items-center bg-[#fbf7ee]"><img :src="categoryGlyph(category)" alt="" width="24" height="24" class="size-6" /></span>
    <span v-else class="bound flex size-full flex-col">
      <span class="flex min-h-0 flex-1 items-center py-[7cqw] pl-[15cqw] pr-[8cqw]"><span class="title line-clamp-4 font-medium [overflow-wrap:anywhere]">{{ title }}</span></span>
      <span class="flex h-[34%] shrink-0 items-center justify-between bg-[#fbf7ee] pl-[15cqw] pr-[8cqw]"><img :src="categoryGlyph(category)" alt="" width="48" height="48" class="size-[25cqw]" /><span class="text-[max(12px,7cqw)] font-medium text-[#2a2620]">{{ formatName(format) }}</span></span>
    </span>
    <span v-if="!small" class="hinge absolute inset-y-0 left-0 w-[7%]"></span>
  </span>
</template>

<style scoped>
.cover { container-type: inline-size; }
.bound { background: color-mix(in srgb, var(--c) 52%, #10131a); }
.title { font-size: clamp(13px, 10cqw, 26px); line-height: 1.5; color: #fff; }
.hinge { background: #0000002e; border-right: 1px solid #ffffff38; }
</style>
