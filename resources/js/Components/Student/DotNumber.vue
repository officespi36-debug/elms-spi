<script setup lang="ts">
import { computed } from 'vue'

// A lesson number on a board of small lamps (5 × 7 dots a digit).
const props = defineProps<{ value: number; done?: boolean }>()
const DIGITS = [
  '01110100011000110001100011000101110', '00100011000010000100001000010001110', '01110100010000100010001000100011111', '11111000100010000010000011000101110', '00010001100101010010111110001000010',
  '11111100001111000001000011000101110', '00110010001000011110100011000101110', '11111000010001000100010000100001000', '01110100011000101110100011000101110', '01110100011000101111000010001001100',
]
const COLS = 21
const ROWS = 13
const lamps = computed(() => {
  const text = String(props.value).padStart(2, '0')
  const width = text.length * 6 - 1
  const left = Math.floor((COLS - width) / 2)
  return Array.from({ length: COLS * ROWS }, (_, i) => {
    const x = i % COLS
    const y = Math.floor(i / COLS)
    const digit = Math.floor((x - left) / 6)
    const cx = x - left - digit * 6
    const on = y >= 3 && y < 10 && digit >= 0 && digit < text.length && cx < 5 && DIGITS[Number(text[digit])][(y - 3) * 5 + cx] === '1'
    // Lamps near a lit one glow a little; the pattern is fixed, so nothing flickers.
    return { x: x * 10 + 10, y: y * 10 + 10, on, r: on ? 3.9 : 1.5 + ((x * 7 + y * 13) % 5) * 0.12 }
  })
})
</script>

<template>
  <svg viewBox="0 0 220 140" aria-hidden="true" class="lamps" :class="{ 'is-done': done }"><circle v-for="(l, i) in lamps" :key="i" :cx="l.x" :cy="l.y" :r="l.r" :class="{ on: l.on }" /></svg>
</template>

<style scoped>
.lamps circle { fill: #ffffff24; }
.lamps .on { fill: #ff8a66; }
.lamps.is-done .on { fill: #6fcf9f; }
</style>
