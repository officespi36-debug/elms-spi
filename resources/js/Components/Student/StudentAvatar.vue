<script setup lang="ts">
import { computed, ref, watch } from 'vue'

// Photo, or neutral initials when there is none (or it fails to load). Set the size with a class.
const props = defineProps<{ src?: string | null; name: string }>()

const failed = ref(false)
watch(() => props.src, () => { failed.value = false })

const url = computed(() => {
  const src = props.src?.trim()
  if (!src || src.includes('ui-avatars.com')) return null
  if (/^(https?:|data:|\/)/.test(src)) return src
  return /^(uploads|images|storage)\//.test(src) ? `/${src}` : `/storage/${src}`
})
const initials = computed(() => {
  const parts = props.name.trim().split(/\s+/).filter(Boolean)
  if (!parts.length) return 'S'
  return (parts.length > 1 ? parts[0][0] + parts[parts.length - 1][0] : parts[0].slice(0, 2)).toUpperCase()
})
</script>

<template>
  <img v-if="url && !failed" :src="url" alt="" class="shrink-0 rounded-full object-cover" @error="failed = true" />
  <span v-else class="flex shrink-0 select-none items-center justify-center rounded-full bg-fill-strong text-caption font-semibold text-ink-soft" aria-hidden="true">{{ initials }}</span>
</template>
