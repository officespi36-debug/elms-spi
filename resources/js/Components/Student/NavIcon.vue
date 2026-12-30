<script setup lang="ts">
import { computed, useId } from 'vue'
import { NAV_PICTURES } from '@/Components/Student/navPictures'

const props = defineProps<{ name: string }>()

const picture = computed(() => NAV_PICTURES[props.name])
// The menu is on the page twice (rail and drawer), so every icon names its own gradient.
const id = useId()
const own = (markup: string) => markup.replace(/(url\(#|id=")([a-z])(?=[)"])/g, `$1${id}-$2`)
const drawing = computed(() => {
  const { from, to, art } = picture.value
  return own(`<defs><linearGradient id="g" x1="8" y1="4" x2="40" y2="44" gradientUnits="userSpaceOnUse"><stop stop-color="${from}"/><stop offset="1" stop-color="${to}"/></linearGradient></defs><g fill="url(#g)">${art}</g>`)
})
</script>

<template>
  <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false" v-html="drawing" />
</template>
