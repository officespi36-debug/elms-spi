<script setup lang="ts">
import { computed, useId } from 'vue'
import { NAV_PICTURES } from '@/Components/Student/navPictures'

const props = defineProps<{ name: string }>()

const picture = computed(() => NAV_PICTURES[props.name])
// The menu is on the page twice (rail and drawer), so every icon names its own gradient and masks.
const id = useId()
const own = (markup: string) => markup.replace(/(url\(#|id=")([a-z])(?=[)"])/g, `$1${id}-$2`)
const drawing = computed(() => {
  const { from, to, grid, art, cut } = picture.value
  const k = grid / 32
  return own(
    `<defs><linearGradient id="g" x1="${5 * k}" y1="${3 * k}" x2="${26 * k}" y2="${29 * k}" gradientUnits="userSpaceOnUse"><stop stop-color="${from}"/><stop offset="1" stop-color="${to}"/></linearGradient>`
    + (cut ? `<mask id="m" maskUnits="userSpaceOnUse" x="0" y="0" width="32" height="32"><path fill="#fff" d="M0 0H32V32H0Z"/><g fill="#000">${cut}</g></mask>` : '')
    + `</defs><g fill="url(#g)"${cut ? ' mask="url(#m)"' : ''}>${art}</g>`,
  )
})
</script>

<template>
  <svg :viewBox="`0 0 ${picture.grid} ${picture.grid}`" aria-hidden="true" focusable="false" v-html="drawing" />
</template>
