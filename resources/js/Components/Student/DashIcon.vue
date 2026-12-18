<script setup lang="ts">
// The dashboard's icons: Phosphor duotone (the menu's family), one hue per topic. Two surfaces:
// - paper: on a white or navy card. The icon sits on a soft tile in its topic's colour.
// - solid: on a coloured KPI card. A white icon; in Dark Mode it takes the topic's bright tint.
// `plain` drops the tile, for places that already frame the icon.
import { DASH_HUES, type DashIconName } from '@/Components/Student/dashIcons'
import { DASH_GLYPHS } from '@/Components/Student/dashGlyphs'

withDefaults(defineProps<{ name: DashIconName; surface?: 'solid' | 'paper'; plain?: boolean }>(), { surface: 'paper', plain: false })
</script>

<template>
  <span
    :class="['dash-icon', `dash-icon-${surface}`, plain ? 'is-plain' : 'is-tile']"
    :style="{ '--hue': DASH_HUES[name].light, '--hue-dark': DASH_HUES[name].dark }"
    aria-hidden="true"
  >
    <svg viewBox="0 0 256 256" fill="currentColor" focusable="false" v-html="DASH_GLYPHS[name]" />
  </span>
</template>

<style scoped>
.dash-icon {
  display: inline-flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
}
.dash-icon svg {
  width: 100%;
  height: 100%;
}
.is-tile {
  border-radius: 28%;
}
.is-tile svg {
  width: 58%;
  height: 58%;
}

.dash-icon-paper {
  color: var(--hue);
}
.dash-icon-paper.is-tile {
  background-color: color-mix(in srgb, var(--hue) 10%, transparent);
}
:global(.dark .dash-icon-paper) {
  color: var(--hue-dark);
}
:global(.dark .dash-icon-paper.is-tile) {
  background-color: color-mix(in srgb, var(--hue-dark) 13%, transparent);
}

.dash-icon-solid {
  color: #fff;
}
.dash-icon-solid.is-tile {
  background-color: rgb(255 255 255 / 0.16);
}
:global(.dark .dash-icon-solid) {
  color: var(--hue-dark);
}
:global(.dark .dash-icon-solid.is-tile) {
  background-color: rgb(255 255 255 / 0.07);
}
</style>
