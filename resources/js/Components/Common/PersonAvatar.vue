<script setup lang="ts">
import { computed, ref, watch } from 'vue'

// Picture of a person, or their first letters when there is none. Names never leave this site.
const props = defineProps<{ name?: string | null; src?: string | null }>()
const broken = ref(false)
watch(() => props.src, () => (broken.value = false))
const url = computed(() => {
  const path = (props.src || '').trim()
  if (!path || /ui-avatars\.com/.test(path)) return ''
  if (/^https?:\/\//.test(path)) return path
  return /^\/?(user|uploads|storage)\//.test(path) ? `/${path.replace(/^\//, '')}` : `/storage/${path.replace(/^\//, '')}`
})
// "Dr. Mengly Chea" is MC, not DM.
const letters = computed(() => (props.name || '?').trim().replace(/^(?:(?:dr|mr|mrs|ms|prof)\.?|លោកគ្រូ|អ្នកគ្រូ|លោក|បណ្ឌិត)\s+(?=\S)/i, '').split(/\s+/).slice(0, 2).map(word => Array.from(word)[0]).join('').toUpperCase())
</script>

<template>
  <img v-if="url && !broken" :src="url" alt="" loading="lazy" class="shrink-0 rounded-full border border-(--d-line) object-cover" @error="broken = true" />
  <span v-else aria-hidden="true" class="grid shrink-0 place-items-center rounded-full border border-(--d-line-strong) bg-(--d-raised) text-[13px] text-(color:--d-ink)">{{ letters }}</span>
</template>
