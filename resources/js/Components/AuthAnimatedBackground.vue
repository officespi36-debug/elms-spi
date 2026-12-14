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
let reducedMotion = false

let isDark = true
let themeObserver: MutationObserver | null = null

const mouse = { x: -9999, y: -9999, tx: -9999, ty: -9999, active: false }

interface Dot {
  x: number
  y: number
  phase: number
  speed: number
  isRing: boolean
  isBright: boolean
  sizeScale: number
  amberMix: number
}

let dots: Dot[] = []

const SPACING = 26
const FRAME_MS = 1000 / 30

const smoothstep = (edge0: number, edge1: number, x: number) => {
  const t = Math.max(0, Math.min(1, (x - edge0) / (edge1 - edge0)))
  return t * t * (3 - 2 * t)
}

const lerp = (a: number, b: number, t: number) => a + (b - a) * t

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

      // Smooth transition from crisp silver-white (left/top) to warm amber-gold (right/bottom-right)
      const warmCoord = nx * 0.88 + ny * 0.22
      const amberMix = smoothstep(0.45, 0.82, warmCoord)

      const rand = Math.random()
      const isRing = rand < 0.085 && amberMix < 0.55
      const isBright = !isRing && rand < 0.26

      dots.push({
        x,
        y,
        phase: Math.random() * Math.PI * 2,
        speed: 0.35 + Math.random() * 0.75,
        isRing,
        isBright,
        sizeScale: 0.85 + Math.random() * 0.45,
        amberMix,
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
  if (reducedMotion) draw(performance.now())
}

const draw = (now: number) => {
  if (!ctx || !width || !height) return
  const t = now / 1000

  mouse.x += (mouse.tx - mouse.x) * 0.12
  mouse.y += (mouse.ty - mouse.y) * 0.12

  ctx.save()
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  ctx.clearRect(0, 0, width, height)

  const calmCx = 0.5
  const calmCy = 0.58

  // Silver-white & warm amber-gold endpoints per theme
  const coolRgb: [number, number, number] = isDark ? [232, 232, 236] : [88, 92, 102]
  const warmRgb: [number, number, number] = isDark ? [204, 146, 68] : [182, 122, 44]

  for (const d of dots) {
    const nx = d.x / width
    const ny = d.y / height

    // Subtle lift on upper-left / top-center cluster (matching reference)
    const dUpper = Math.hypot((nx - 0.38) * 1.25, (ny - 0.22) * 1.1)
    const upperGlow = Math.max(0, 1 - dUpper / 0.65)

    // Keep the form area slightly calmer so UI stays razor-sharp
    const dCalm = Math.hypot((nx - calmCx) * 1.35, (ny - calmCy) * 1.15)
    const calmFactor = Math.min(1, dCalm / 0.42)

    // Gentle organic breathing twinkle
    const twinkle = d.isBright || d.isRing
      ? 0.58 + 0.42 * Math.sin(t * d.speed * 1.35 + d.phase)
      : 0.78 + 0.22 * Math.sin(t * d.speed * 0.8 + d.phase)

    const wave = 0.9 + 0.1 * Math.sin((d.x * 0.009 + d.y * 0.006) - t * 0.6)

    // Subtle mouse proximity brightening
    let flare = 0
    if (mouse.active) {
      const md = Math.hypot(d.x - mouse.x, d.y - mouse.y)
      if (md < 170) {
        flare = 1 - md / 170
        flare *= flare
      }
    }

    const r = Math.round(lerp(coolRgb[0], warmRgb[0], d.amberMix))
    const g = Math.round(lerp(coolRgb[1], warmRgb[1], d.amberMix))
    const b = Math.round(lerp(coolRgb[2], warmRgb[2], d.amberMix))

    if (d.isRing) {
      let alpha = (isDark ? 0.22 : 0.20) * twinkle * wave
      alpha += upperGlow * (isDark ? 0.16 : 0.10) * twinkle
      alpha += flare * (isDark ? 0.30 : 0.22)
      alpha *= 0.32 + 0.68 * calmFactor

      const radius = (1.85 + upperGlow * 0.35 + flare * 0.55) * (0.75 + 0.25 * calmFactor)
      ctx.beginPath()
      ctx.arc(d.x, d.y, radius, 0, Math.PI * 2)
      ctx.lineWidth = 0.95
      ctx.strokeStyle = `rgba(${r},${g},${b},${Math.min(0.75, alpha).toFixed(3)})`
      ctx.stroke()
    } else {
      const baseAlpha = d.isBright
        ? (isDark ? 0.28 : 0.24)
        : (isDark ? 0.13 : 0.12)

      // Warm right-side dots stay delicate and refined like the reference
      const warmDamp = lerp(1, 0.78, d.amberMix)
      let alpha = baseAlpha * warmDamp * twinkle * wave
      alpha += upperGlow * (isDark ? 0.22 : 0.14) * twinkle
      alpha += flare * (isDark ? 0.38 : 0.26)
      alpha *= 0.3 + 0.7 * calmFactor

      let radius = (d.isBright ? 1.5 : 0.92) * d.sizeScale * lerp(1, 0.85, d.amberMix)
      radius *= 0.85 + upperGlow * 0.32 + flare * 0.65
      radius *= 0.65 + 0.35 * calmFactor

      ctx.beginPath()
      ctx.arc(d.x, d.y, radius, 0, Math.PI * 2)
      ctx.fillStyle = `rgba(${r},${g},${b},${Math.min(0.88, alpha).toFixed(3)})`
      ctx.fill()
    }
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

const onLeave = () => {
  mouse.active = false
  mouse.tx = -9999
  mouse.ty = -9999
}

const onVis = () => {
  if (reducedMotion) return
  if (document.hidden) {
    if (rafId) cancelAnimationFrame(rafId)
    rafId = null
  } else if (!rafId) {
    lastTime = 0
    rafId = requestAnimationFrame(loop)
  }
}

onMounted(() => {
  updateTheme()
  reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
  ctx = canvasRef.value?.getContext('2d', { alpha: true }) || null
  resize()
  themeObserver = new MutationObserver(() => {
    updateTheme()
    buildGrid()
    if (reducedMotion) draw(performance.now())
  })
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
  window.addEventListener('resize', resize, { passive: true })
  window.addEventListener('mousemove', onMove, { passive: true })
  document.addEventListener('mouseleave', onLeave)
  document.addEventListener('visibilitychange', onVis)
  if (!reducedMotion) {
    rafId = requestAnimationFrame(loop)
  }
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
    class="aab-root absolute inset-0 w-full h-full pointer-events-none z-0 overflow-hidden select-none"
    aria-hidden="true"
  >
    <!-- Matte obsidian-charcoal (dark) / clean alabaster (light) base with subtle warm-right sheen -->
    <div class="aab-base absolute inset-0 pointer-events-none" />
    <div class="aab-warm-glow pointer-events-none" />
    <canvas ref="canvasRef" class="w-full h-full block relative z-[1]" />
  </div>
</template>

<style scoped>
.aab-base {
  background-color: #f6f6f7;
  background-image:
    radial-gradient(ellipse 65% 55% at 24% 22%, rgba(255, 255, 255, 0.9), transparent 65%),
    radial-gradient(ellipse 55% 60% at 86% 72%, rgba(204, 146, 68, 0.08), transparent 62%),
    linear-gradient(180deg, #f8f8f9 0%, #f0f1f3 100%);
}

:global(.dark) .aab-base {
  background-color: #111112;
  background-image:
    radial-gradient(ellipse 60% 55% at 20% 24%, rgba(255, 255, 255, 0.042), transparent 62%),
    radial-gradient(ellipse 55% 60% at 88% 74%, rgba(196, 134, 56, 0.075), transparent 62%),
    linear-gradient(180deg, #131315 0%, #101011 55%, #0e0e0f 100%);
}

.aab-warm-glow {
  position: absolute;
  right: -10vw;
  bottom: -12vh;
  width: 46vw;
  height: 46vw;
  min-width: 320px;
  min-height: 320px;
  border-radius: 9999px;
  background: radial-gradient(circle, rgba(204, 146, 68, 0.09), transparent 68%);
  filter: blur(88px);
  opacity: 0.7;
  animation: aabBreath 16s ease-in-out infinite alternate;
}

:global(.dark) .aab-warm-glow {
  background: radial-gradient(circle, rgba(196, 134, 56, 0.11), transparent 68%);
  opacity: 0.8;
}

@keyframes aabBreath {
  from { transform: translate3d(0, 0, 0) scale(1); opacity: 0.65; }
  to { transform: translate3d(-3vw, -3vh, 0) scale(1.08); opacity: 0.9; }
}

@media (prefers-reduced-motion: reduce) {
  .aab-warm-glow {
    animation: none !important;
  }
}
</style>
