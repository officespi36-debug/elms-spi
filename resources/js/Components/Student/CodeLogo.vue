<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'

// The E-LMS logo written in small code characters. Every character takes the
// colour of the logo at its place. It is typed in once; with reduced motion it is just there.
const canvas = ref<HTMLCanvasElement | null>(null)
const SIZE = 360
const CELL = 6
const GLYPHS = '01{}<>/;=+*#'
let frame = 0
let gone = false

onMounted(() => {
  const img = new Image()
  img.onload = () => {
    const el = canvas.value
    const ctx = el?.getContext('2d')
    if (gone || !el || !ctx) return
    const n = SIZE / CELL
    const small = document.createElement('canvas')
    small.width = small.height = n
    const s = small.getContext('2d', { willReadFrequently: true })
    if (!s) return
    s.drawImage(img, 0, 0, n, n)
    const px = s.getImageData(0, 0, n, n).data
    const dots: Array<{ x: number; y: number; color: string; glyph: string; at: number }> = []
    for (let y = 0; y < n; y++) {
      for (let x = 0; x < n; x++) {
        const i = (y * n + x) * 4
        const outside = Math.hypot(x + 0.5 - n / 2, y + 0.5 - n / 2) > n / 2 - 0.5
        if (px[i + 3] < 130 || outside) continue
        const lift = (v: number) => Math.min(255, Math.round(v * 1.1 + 18))
        dots.push({
          x: x * CELL, y: y * CELL + CELL,
          color: `rgb(${lift(px[i])} ${lift(px[i + 1])} ${lift(px[i + 2])})`,
          glyph: GLYPHS[(x * 7 + y * 13 + ((x * y) % 5)) % GLYPHS.length],
          at: (y / n) * 700 + ((x * 31 + y * 17) % 100) * 4,
        })
      }
    }
    const ratio = Math.min(2, window.devicePixelRatio || 1)
    el.width = el.height = SIZE * ratio
    ctx.scale(ratio, ratio)
    ctx.font = '600 8px ui-monospace, Consolas, monospace'
    const draw = (t: number) => {
      ctx.clearRect(0, 0, SIZE, SIZE)
      for (const d of dots) {
        if (d.at > t) continue
        ctx.fillStyle = d.color
        ctx.fillText(d.glyph, d.x, d.y)
      }
    }
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return draw(Infinity)
    const start = performance.now()
    const step = (now: number) => {
      draw(now - start)
      if (now - start < 1200) frame = requestAnimationFrame(step)
    }
    frame = requestAnimationFrame(step)
  }
  img.src = '/images/logo.png'
})
onBeforeUnmount(() => {
  gone = true
  cancelAnimationFrame(frame)
})
</script>

<template>
  <canvas ref="canvas" class="block aspect-square" aria-hidden="true"></canvas>
</template>
