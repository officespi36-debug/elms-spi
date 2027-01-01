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
// Everyone keeps one colour, so faces without a picture can still be told apart. White reads well on all of them.
const TONES = ['#4f46e5', '#0f766e', '#a8480b', '#be185d', '#1d4ed8', '#7c3aed', '#15803d', '#b91c1c', '#0e7490']
const tone = computed(() => TONES[Array.from(props.name || '?').reduce((sum, letter) => (sum * 31 + letter.codePointAt(0)!) % 9973, 7) % TONES.length])
</script>

<template>
  <img v-if="url && !broken" :src="url" alt="" loading="lazy" referrerpolicy="no-referrer" class="shrink-0 rounded-full border border-(--d-line) object-cover" @error="broken = true" />
  <span v-else aria-hidden="true" class="grid shrink-0 place-items-center rounded-full text-[14px] font-medium text-white" :style="{ backgroundColor: tone }">{{ letters }}</span>
</template>
