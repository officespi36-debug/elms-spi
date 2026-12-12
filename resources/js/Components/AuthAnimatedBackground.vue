<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

const containerRef = ref<HTMLDivElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)

let rafId: number | null = null
let width = 0
let height = 0
let dpr = 1
let ctx: CanvasRenderingContext2D | null = null
let lastTime = 0

let isDark = true
let themeObserver: MutationObserver | null = null

const mouse = { x: -9999, y: -9999, tx: -9999, ty: -9999, active: false }

type Zone = 'teal' | 'amber' | 'violet' | 'white'
interface Dot {
  x: number
  y: number
  phase: number
  speed: number
  star: boolean
  zone: Zone
  jitter: number
}
let dots: Dot[] = []

const SPACING = 22
const FRAME_MS = 1000 / 30

const updateTheme = () => {
  isDark = document.documentElement.classList.contains('dark')
}

const buildGrid = () => {
  dots = []
  const cols = Math.ceil(width / SPACING) + 1
  const rows = Math.ceil(height / SPACING) + 1
  const ox = (width % SPACING) / 2
  const oy = (height % SPACING) / 2
  for (let r = 0; r < rows; r++) {
    for (let c = 0; c < cols; c++) {
      const x = c * SPACING + ox
      const y = r * SPACING + oy
      const nx = width ? x / width : 0.5
      const ny = height ? y / height : 0.5
      const dTopCentre = Math.hypot((nx - 0.5) * 1.6, ny)
      let zone: Zone = 'white'
      if (dTopCentre < 0.42) zone = 'white'
      else if (nx < 0.38) zone = 'teal'
      else if (nx > 0.62) zone = 'amber'
      else zone = 'violet'
      const star = Math.random() < 0.07
      dots.push({
        x, y,
        phase: Math.random() * Math.PI * 2,
        speed: 0.4 + Math.random() * 0.9,
        star,
        zone,
        jitter: 0.75 + Math.random() * 0.5,
      })
    }
  }
}

const resize = () => {
  if (!containerRef.value || !canvasRef.value) return
  width = containerRef.value.clientWidth || window.innerWidth
  height = containerRef.value.clientHeight || window.innerHeight
  dpr = Math.min(window.devicePixelRatio || 1, 2)
  canvasRef.value.width = Math.floor(width * dpr)
  canvasRef.value.height = Math.floor(height * dpr)
  canvasRef.value.style.width = `${width}px`
  canvasRef.value.style.height = `${height}px`
  buildGrid()
}

const zoneColor = (zone: Zone): [number, number, number] => {
  if (!isDark) {
    switch (zone) {
      case 'teal': return [13, 148, 136]
      case 'amber': return [217, 119, 6]
      case 'violet': return [112, 69, 245]
      default: return [100, 116, 139]
    }
  }
  switch (zone) {
    case 'teal': return [45, 212, 191]
    case 'amber': return [255, 184, 50]
    case 'violet': return [167, 139, 250]
    default: return [255, 255, 255]
  }
}

const draw = (now: number) => {
  if (!ctx || !width || !height) return
  const t = now / 1000

  // ease mouse toward target
  mouse.x += (mouse.tx - mouse.x) * 0.12
  mouse.y += (mouse.ty - mouse.y) * 0.12

  ctx.save()
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  ctx.clearRect(0, 0, width, height)

  // soft calm-zone glow where the form sits (centre-bottom), theme-aware
  const calmCx = 0.5
  const calmCy = 0.65
  const g = ctx.createRadialGradient(
    calmCx * width, calmCy * height, width * 0.05,
    calmCx * width, calmCy * height, width * 0.42
  )
  g.addColorStop(0, isDark ? 'rgba(255,255,255,0.07)' : 'rgba(255,255,255,0.04)')
  g.addColorStop(1, 'rgba(255,255,255,0)')
  ctx.fillStyle = g
  ctx.fillRect(0, 0, width, height)

  for (const d of dots) {
    const nx = d.x / width
    const ny = d.y / height
    // centre-top glow factor (brightest white cluster)
    const dTopCentre = Math.hypot((nx - 0.5) * 1.7, ny - 0.08)
    const centreGlow = Math.max(0, 1 - dTopCentre / 0.55)

    // calm factor: fade dots near form center
    const dCalm = Math.hypot((nx - calmCx) * 1.3, (ny - calmCy) * 1.1)
    const calmFactor = Math.min(1, dCalm / 0.45) // 0 at center, 1 at edge

    const twinkle = d.star ? (0.55 + 0.45 * Math.sin(t * d.speed * 2.2 + d.phase)) : (0.82 + 0.18 * Math.sin(t * d.speed + d.phase))
    const wave = 0.9 + 0.1 * Math.sin((d.x + d.y) * 0.012 - t * 0.7 + d.phase * 0.3)

    // mouse proximity flare
    let flare = 0
    if (mouse.active) {
      const md = Math.hypot(d.x - mouse.x, d.y - mouse.y)
      flare = Math.max(0, 1 - md / 170)
      flare *= flare
    }

    const baseAlpha = isDark ? 0.16 : 0.13
    let alpha = baseAlpha * (0.55 + 0.45 * twinkle) * wave
    alpha += centreGlow * (isDark ? 0.5 : 0.22) * twinkle
    alpha += flare * 0.55

    // apply calm factor to alpha and radius
    alpha *= 0.25 + 0.75 * calmFactor

    let radius = (d.star ? 1.5 : 1.05) * d.jitter
    radius *= 0.85 + centreGlow * 0.7 + flare * 0.9
    radius *= 0.4 + 0.6 * calmFactor // smaller dots near form

    const [r, g, b] = zoneColor(d.zone)
    ctx.beginPath()
    ctx.arc(d.x, d.y, radius, 0, Math.PI * 2)
    ctx.fillStyle = `rgba(${r},${g},${b},${Math.min(0.95, alpha).toFixed(3)})`
    ctx.fill()
  }
  ctx.restore()
}

const loop = (now: number) => {
  rafId = requestAnimationFrame(loop)
  if (now - lastTime < FRAME_MS) return
  lastTime = now
  draw(now)
}

const onMove = (e: MouseEvent) => {
  if (!containerRef.value) return
  const rect = containerRef.value.getBoundingClientRect()
  mouse.tx = e.clientX - rect.left
  mouse.ty = e.clientY - rect.top
  mouse.active = true
}
const onLeave = () => { mouse.active = false; mouse.tx = -9999; mouse.ty = -9999 }
const onVis = () => {
  if (document.hidden) { if (rafId) cancelAnimationFrame(rafId); rafId = null }
  else if (!rafId) { lastTime = 0; rafId = requestAnimationFrame(loop) }
}

onMounted(() => {
  updateTheme()
  ctx = canvasRef.value?.getContext('2d', { alpha: true }) || null
  resize()
  themeObserver = new MutationObserver(() => { updateTheme(); buildGrid() })
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
  window.addEventListener('resize', resize, { passive: true })
  window.addEventListener('mousemove', onMove, { passive: true })
  document.addEventListener('mouseleave', onLeave)
  document.addEventListener('visibilitychange', onVis)
  rafId = requestAnimationFrame(loop)
})

onUnmounted(() => {
  if (rafId) cancelAnimationFrame(rafId)
  rafId = null
  ctx = null
  themeObserver?.disconnect()
  window.removeEventListener('resize', resize)
  window.removeEventListener('mousemove', onMove)
  document.removeEventListener('mouseleave', onLeave)
  document.removeEventListener('visibilitychange', onVis)
})
</script>

<template>
  <div
    ref="containerRef"
    class="absolute inset-0 w-full h-full pointer-events-none z-0 overflow-hidden select-none"
    aria-hidden="true"
  >
    <div class="bg-base absolute inset-0 pointer-events-none" />
    <div class="orb orb-teal pointer-events-none" />
    <div class="orb orb-violet pointer-events-none" />
    <div class="orb orb-amber pointer-events-none" />
    <canvas ref="canvasRef" class="w-full h-full block relative" />
  </div>
</template>

<style scoped>
.bg-base {
  background-color: #f8fafc;
  background-image: radial-gradient(circle at 20% 15%%, rgba(13,148,136,0.14), transparent 45%), radial-gradient(circle at 80% 10%, rgba(112,69,245,0.14), transparent 45%), radial-gradient(circle at 50% 90%, rgba(217,119,6,0.10), transparent 45%), linear-gradient(180deg, #f8fafc 0%, #eef2f7 100%);
}
.dark .bg-base {
  background-color: #0b0f14;
  background-image: radial-gradient(circle at 20% 15%, rgba(45,212,191,0.18), transparent 45%), radial-gradient(circle at 80% 10%, rgba(167,139,250,0.22), transparent 45%), radial-gradient(circle at 50% 90%, rgba(245,158,11,0.14), transparent 45%), linear-gradient(180deg, #0b0f14 0%, #10141b 100%);
}
.orb {
  position: absolute;
  border-radius: 9999px;
  filter: blur(60px);
  opacity: 0.5;
  will-change: transform;
  pointer-events: none;
}
.orb-teal {
  width: 34vw; height: 34vw;
  left: -8vw; top: 8vh;
  background: radial-gradient(circle, rgba(13,148,136,0.35), transparent 70%);
  animation: orbFloatA 26s ease-in-out infinite alternate;
}
.orb-violet {
  width: 40vw; height: 40vw;
  right: -12vw; top: 18vh;
  background: radial-gradient(circle, rgba(112,69,245,0.35), transparent 70%);
  animation: orbFloatB 32s ease-in-out infinite alternate;
}
.orb-amber {
  width: 36vw; height: 36vw;
  left: 28vw; bottom: -14vw;
  background: radial-gradient(circle, rgba(217,119,6,0.28), transparent 70%);
  animation: orbFloatC 24s ease-in-out infinite alternate;
}
.dark .orb {
  opacity: 0.7;
}
@keyframes orbFloatA {
  from { transform: translate3d(0,0,0) scale(1); }
  to { transform: translate3d(6vw, -4vh, 0) scale(1.12); }
}
@keyframes orbFloatB {
  from { transform: translate3d(0,0,0) scale(1); }
  to { transform: translate3d(-6vw, 5vh, 0) scale(1.08); }
}
@keyframes orbFloatC {
  from { transform: translate3d(0,0,0) scale(1); }
  to { transform: translate3d(4vw, -6vh, 0) scale(1.15); }
}
</style>