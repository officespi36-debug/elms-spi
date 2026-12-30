<script setup lang="ts">
// A ring that closes and a tick that is drawn. With motion switched off it still draws once, without moving across the screen.
defineProps<{ big?: boolean }>()
</script>

<template>
  <svg viewBox="0 0 100 100" fill="none" :class="big ? 'size-28' : 'size-24'" aria-hidden="true">
    <circle cx="50" cy="50" r="45" fill="var(--d-done)" class="fill nav-motion" />
    <circle cx="50" cy="50" r="45" stroke="var(--d-done)" stroke-width="5" pathLength="1" transform="rotate(-90 50 50)" class="ring nav-motion" />
    <path d="M31 51.5 44.5 65 70 37.5" stroke="var(--d-done)" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" pathLength="1" class="tick nav-motion" />
  </svg>
</template>

<style scoped>
.fill { opacity: .12; animation: show .5s ease-out .35s backwards; }
.ring, .tick { stroke-dasharray: 1.01; }
.ring { animation: draw .6s cubic-bezier(.4, 0, .2, 1) backwards; }
.tick { animation: draw .35s ease-out .55s backwards; }
@keyframes draw { from { stroke-dashoffset: 1.01; opacity: 0; } 10% { opacity: 1; } }
@keyframes show { from { opacity: 0; } }
</style>
