<script setup lang="ts">
// Mountain ridges as thin lines, back to front. Each ridge hides the ones behind it.
const W = 1600
const H = 340
const ROWS = 15
let seed = 11
const rnd = () => {
  seed = (seed * 16807) % 2147483647
  return seed / 2147483647
}
const ridges = Array.from({ length: ROWS }, (_, row) => {
  const depth = row / (ROWS - 1)
  const base = 120 + depth * 200
  const peaks = Array.from({ length: 7 }, (_, i) => ({
    x: ((i + rnd()) / 7) * W,
    h: (row < 3 ? 52 : 34) * (0.35 + rnd() * 0.9),
    w: 45 + rnd() * 110,
  }))
  // The far range rises in the middle of the picture.
  if (row < 3) peaks.push({ x: 760 + row * 60, h: 62 - row * 12, w: 260 })
  let line = ''
  for (let x = 0; x <= W; x += 10) {
    let y = base + Math.sin(x / 210 + row * 1.9) * 5
    for (const p of peaks) y -= p.h * Math.exp(-Math.pow(Math.abs(x - p.x) / p.w, 1.35))
    line += `${x ? 'L' : 'M'}${x} ${y.toFixed(1)}`
  }
  return { line, area: `${line}V${H}H0Z`, opacity: 0.35 + depth * 0.5 }
})
</script>

<template>
  <svg :viewBox="`0 0 ${W} ${H}`" preserveAspectRatio="xMidYMin slice" aria-hidden="true">
    <g v-for="(r, i) in ridges" :key="i">
      <path :d="r.area" fill="var(--d-canvas)" />
      <path :d="r.line" fill="none" stroke="var(--d-line-strong)" vector-effect="non-scaling-stroke" :opacity="r.opacity" />
    </g>
  </svg>
</template>
