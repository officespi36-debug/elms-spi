<script setup lang="ts">
// Sugar palms against a sunset, drawn here so nothing has to be downloaded.
const PALMS = [
  { x: 118, h: 300, r: 62 }, { x: 238, h: 318, r: 58 }, { x: 304, h: 205, r: 42 },
  { x: 1300, h: 232, r: 44 }, { x: 1368, h: 335, r: 60 }, { x: 1490, h: 290, r: 62 },
]
const GROUND = 400
// A sugar palm's crown is a ball of stiff fan leaves: spikes of uneven length around one point.
const crown = (x: number, y: number, r: number) => {
  const n = 34
  let d = ''
  for (let i = 0; i < n; i++) {
    const a = (i / n) * Math.PI * 2 + 0.05
    const long = r * (0.82 + 0.18 * Math.sin(i * 2.7 + x))
    const p = (ang: number, len: number) => `${(x + Math.cos(ang) * len).toFixed(1)} ${(y + Math.sin(ang) * len * 0.92).toFixed(1)}`
    d += `${i ? 'L' : 'M'}${p(a, long)}L${p(a + Math.PI / n, r * 0.55)}`
  }
  return d + 'Z'
}
const palms = PALMS.map((p) => {
  const top = GROUND - p.h
  return { trunk: `M${p.x - 5} ${GROUND}Q${p.x + 5} ${GROUND - p.h / 2} ${p.x - 3} ${top}h6Q${p.x + 13} ${GROUND - p.h / 2} ${p.x + 6} ${GROUND}Z`, crown: crown(p.x, top, p.r) }
})
</script>

<template>
  <svg viewBox="0 0 1600 620" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <defs>
      <linearGradient id="dusk-sky" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#1d1622" /><stop offset=".45" stop-color="#5a2a2c" /><stop offset=".8" stop-color="#b9472a" /><stop offset="1" stop-color="#e8743a" />
      </linearGradient>
      <linearGradient id="dusk-water" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#a8452a" /><stop offset="1" stop-color="#2a1519" />
      </linearGradient>
      <g id="dusk-shore" fill="#140d10">
        <template v-for="(p, i) in palms" :key="i"><path :d="p.trunk" /><path :d="p.crown" /></template>
        <path d="M0 400V384Q260 372 520 390T1080 388T1600 380V400Z" />
      </g>
      <clipPath id="dusk-below"><rect y="400" width="1600" height="220" /></clipPath>
    </defs>
    <rect width="1600" height="400" fill="url(#dusk-sky)" />
    <circle cx="1236" cy="372" r="42" fill="#ffc27a" />
    <rect y="400" width="1600" height="220" fill="url(#dusk-water)" />
    <use href="#dusk-shore" />
    <g clip-path="url(#dusk-below)">
      <use href="#dusk-shore" transform="matrix(1 0 0 -.6 0 640)" opacity=".55" />
      <g fill="#ffc27a" opacity=".5">
        <rect x="1198" y="412" width="76" height="4" rx="2" /><rect x="1208" y="428" width="58" height="4" rx="2" /><rect x="1192" y="446" width="84" height="3" rx="1.5" /><rect x="1216" y="466" width="44" height="3" rx="1.5" />
      </g>
    </g>
  </svg>
</template>
