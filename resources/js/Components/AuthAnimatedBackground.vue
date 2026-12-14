<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

/**
 * Auth backdrop — real SPI campus photo with cinematic grading.
 *  Light Mode: sunny tropical day (warm sun glow, soft god-rays, drifting light motes).
 *  Dark Mode : same campus at dusk (indigo/brand-purple sky, twinkling stars,
 *              occasional shooting star, warm fireflies over the gardens).
 * A soft focus halo keeps the centered Login / Register form crisp in both themes.
 */

const containerRef = ref<HTMLDivElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)
const photoRef = ref<HTMLImageElement | null>(null)
const campusUrl = '/images/spi-campus-live.jpg?v=3'

const isDarkMode = ref(false)
const photoLoaded = ref(false)

let isDark = false
let rafId: number | null = null
let width = 0
let height = 0
let dpr = 1
let ctx: CanvasRenderingContext2D | null = null
let lastTime = 0
let reducedMotion = false
let themeObserver: MutationObserver | null = null

const FRAME_MS = 1000 / 30
const mouse = { x: 0.5, y: 0.5, tx: 0.5, ty: 0.5 }

interface Star { x: number; y: number; r: number; phase: number; speed: number; base: number }
interface Firefly { x: number; y: number; r: number; phase: number; blink: number; ampX: number; ampY: number; freq: number }
interface Mote { x: number; y: number; r: number; vx: number; vy: number; phase: number; alpha: number }
interface Meteor { x: number; y: number; vx: number; vy: number; life: number; ttl: number }

let stars: Star[] = []
let fireflies: Firefly[] = []
let motes: Mote[] = []
let meteor: Meteor | null = null
let nextMeteorAt = 0

const rand = (min: number, max: number) => min + Math.random() * (max - min)

const updateTheme = () => {
  isDark = document.documentElement.classList.contains('dark')
  isDarkMode.value = isDark
}

const buildParticles = () => {
  const compact = width < 640
  stars = Array.from({ length: compact ? 30 : 64 }, () => ({
    x: Math.random() * width,
    y: Math.pow(Math.random(), 1.4) * height * 0.36,
    r: rand(0.45, 1.25),
    phase: Math.random() * Math.PI * 2,
    speed: rand(0.5, 1.8),
    base: rand(0.45, 0.95),
  }))
  fireflies = Array.from({ length: compact ? 8 : 16 }, () => ({
    x: Math.random() * width,
    y: rand(height * 0.6, height * 0.96),
    r: rand(1.1, 2.1),
    phase: Math.random() * Math.PI * 2,
    blink: rand(0.35, 0.9),
    ampX: rand(18, 46),
    ampY: rand(8, 22),
    freq: rand(0.08, 0.2),
  }))
  motes = Array.from({ length: compact ? 10 : 22 }, () => ({
    x: rand(width * 0.3, width),
    y: Math.random() * height * 0.85,
    r: rand(1, 2.6),
    vx: rand(-6, 4),
    vy: rand(-9, -3),
    phase: Math.random() * Math.PI * 2,
    alpha: rand(0.22, 0.55),
  }))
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
  buildParticles()
  if (reducedMotion) draw(performance.now(), 0)
}

const glowDot = (c: CanvasRenderingContext2D, x: number, y: number, radius: number, rgb: string, alpha: number) => {
  const g = c.createRadialGradient(x, y, 0, x, y, radius)
  g.addColorStop(0, `rgba(${rgb}, ${alpha.toFixed(3)})`)
  g.addColorStop(0.3, `rgba(${rgb}, ${(alpha * 0.38).toFixed(3)})`)
  g.addColorStop(1, `rgba(${rgb}, 0)`)
  c.fillStyle = g
  c.beginPath()
  c.arc(x, y, radius, 0, Math.PI * 2)
  c.fill()
}

const drawNight = (c: CanvasRenderingContext2D, t: number, dt: number, px: number, py: number) => {
  // Twinkling stars in the upper sky
  for (const s of stars) {
    const tw = reducedMotion ? 0.85 : 0.55 + 0.45 * Math.sin(t * s.speed + s.phase)
    const fade = 1 - s.y / (height * 0.42)
    const a = s.base * tw * fade
    if (a <= 0.03) continue
    c.beginPath()
    c.arc(s.x + px * 0.3, s.y + py * 0.3, s.r, 0, Math.PI * 2)
    c.fillStyle = `rgba(236, 240, 255, ${a.toFixed(3)})`
    c.fill()
  }

  // Occasional shooting star
  if (!reducedMotion) {
    if (!meteor && t > nextMeteorAt) {
      const speed = rand(520, 760)
      const angle = rand(Math.PI * 0.82, Math.PI * 0.9)
      meteor = {
        x: rand(width * 0.45, width * 0.95),
        y: rand(height * 0.02, height * 0.16),
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed,
        life: 0,
        ttl: rand(0.7, 1.1),
      }
    }
    if (meteor) {
      meteor.life += dt
      meteor.x += meteor.vx * dt
      meteor.y += meteor.vy * dt
      const p = meteor.life / meteor.ttl
      const a = Math.sin(Math.min(1, p) * Math.PI) * 0.85
      const len = 120
      const norm = Math.hypot(meteor.vx, meteor.vy) || 1
      const tx = meteor.x - (meteor.vx / norm) * len
      const ty = meteor.y - (meteor.vy / norm) * len
      const g = c.createLinearGradient(meteor.x, meteor.y, tx, ty)
      g.addColorStop(0, `rgba(255, 255, 255, ${a.toFixed(3)})`)
      g.addColorStop(1, 'rgba(255, 255, 255, 0)')
      c.strokeStyle = g
      c.lineWidth = 1.3
      c.lineCap = 'round'
      c.beginPath()
      c.moveTo(meteor.x, meteor.y)
      c.lineTo(tx, ty)
      c.stroke()
      if (p >= 1) {
        meteor = null
        nextMeteorAt = t + rand(6, 13)
      }
    }
  }

  // Warm fireflies drifting over the campus gardens
  for (const f of fireflies) {
    const fx = f.x + (reducedMotion ? 0 : Math.sin(t * f.freq * 2 + f.phase) * f.ampX) + px
    const fy = f.y + (reducedMotion ? 0 : Math.cos(t * f.freq * 3 + f.phase) * f.ampY) + py
    const pulse = reducedMotion ? 0.8 : Math.max(0, Math.sin(t * f.blink + f.phase)) * 0.75 + 0.18
    glowDot(c, fx, fy, f.r * 7, '255, 214, 120', pulse)
  }
}

const drawDay = (c: CanvasRenderingContext2D, t: number, dt: number, px: number, py: number) => {
  // Sunlit dust motes floating gently upward
  for (const m of motes) {
    if (!reducedMotion) {
      m.x += (m.vx + Math.sin(t * 0.6 + m.phase) * 4) * dt
      m.y += m.vy * dt
      if (m.y < -12) { m.y = height * 0.88; m.x = rand(width * 0.3, width) }
      if (m.x < -12) m.x = width + 10
      if (m.x > width + 12) m.x = -10
    }
    const flicker = reducedMotion ? 1 : 0.7 + 0.3 * Math.sin(t * 1.3 + m.phase)
    glowDot(c, m.x + px * 0.6, m.y + py * 0.6, m.r * 3.2, '255, 250, 232', m.alpha * flicker)
  }
}

const draw = (now: number, dt: number) => {
  if (!ctx || !width || !height) return
  const t = now / 1000

  mouse.x += (mouse.tx - mouse.x) * 0.05
  mouse.y += (mouse.ty - mouse.y) * 0.05
  const px = (mouse.x - 0.5) * 14
  const py = (mouse.y - 0.5) * 10

  ctx.save()
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  ctx.clearRect(0, 0, width, height)
  if (isDark) drawNight(ctx, t, dt, px, py)
  else drawDay(ctx, t, dt, px, py)
  ctx.restore()
}

const loop = (now: number) => {
  rafId = requestAnimationFrame(loop)
  const delta = now - lastTime
  if (delta < FRAME_MS) return
  const dt = Math.min(0.08, delta / 1000)
  lastTime = now
  draw(now, dt)
}

const onMove = (e: MouseEvent) => {
  if (!containerRef.value) return
  const rect = containerRef.value.getBoundingClientRect()
  if (!rect.width || !rect.height) return
  mouse.tx = (e.clientX - rect.left) / rect.width
  mouse.ty = (e.clientY - rect.top) / rect.height
}

const onLeave = () => {
  mouse.tx = 0.5
  mouse.ty = 0.5
}

const onVis = () => {
  if (reducedMotion) return
  if (document.hidden) {
    if (rafId) cancelAnimationFrame(rafId)
    rafId = null
  } else if (!rafId) {
    lastTime = performance.now()
    rafId = requestAnimationFrame(loop)
  }
}

const onPhotoLoad = () => {
  photoLoaded.value = true
}

onMounted(() => {
  updateTheme()
  // Cached photo may have finished loading before hydration attached @load
  if (photoRef.value?.complete && photoRef.value.naturalWidth > 0) photoLoaded.value = true

  reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
  ctx = canvasRef.value?.getContext('2d', { alpha: true }) || null
  nextMeteorAt = performance.now() / 1000 + rand(2.5, 5)
  resize()

  themeObserver = new MutationObserver(() => {
    updateTheme()
    if (reducedMotion) draw(performance.now(), 0)
  })
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })

  window.addEventListener('resize', resize, { passive: true })
  window.addEventListener('mousemove', onMove, { passive: true })
  document.addEventListener('mouseleave', onLeave)
  document.addEventListener('visibilitychange', onVis)

  if (!reducedMotion) {
    lastTime = performance.now()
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
    :class="{ 'aab-dark': isDarkMode }"
    aria-hidden="true"
  >
    <!-- Sky fallback while the photo streams in -->
    <div class="aab-base aab-layer" />

    <!-- Real SPI campus photo (same shot in both themes, graded per theme) -->
    <img
      ref="photoRef"
      :src="campusUrl"
      alt=""
      class="aab-photo"
      :class="{ 'is-loaded': photoLoaded }"
      loading="eager"
      decoding="async"
      draggable="false"
      @load="onPhotoLoad"
    />

    <!-- Cinematic colour grade: airy daylight / indigo dusk -->
    <div class="aab-grade aab-layer" />

    <!-- Sun glow (light) · brand-purple aurora + warm lamp glow (dark) -->
    <div class="aab-glow aab-layer" />

    <!-- Soft god-rays through the trees (light only) -->
    <div class="aab-rays aab-layer" />

    <!-- Light motes (day) · stars, shooting star & fireflies (dusk) -->
    <canvas ref="canvasRef" class="aab-canvas" />

    <!-- Focus halo keeps the centered form crisp -->
    <div class="aab-focus aab-layer" />

    <!-- Header & footer readability fades -->
    <div class="aab-edges aab-layer" />
  </div>
</template>

<style scoped>
.aab-layer {
  position: absolute;
  inset: 0;
  pointer-events: none;
  transition: opacity 0.6s ease, background 0.6s ease;
}

/* ── Sky fallback ───────────────────────────────────────────────── */
.aab-base {
  background: linear-gradient(180deg, #dbeafe 0%, #eef5fb 55%, #e6efe4 100%);
}
.aab-dark .aab-base {
  background: linear-gradient(180deg, #0a0f24 0%, #121a33 55%, #0b1120 100%);
}

/* ── Campus photo ───────────────────────────────────────────────── */
.aab-photo {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: 50% 62%;
  filter: saturate(1.1) contrast(1.04) brightness(1.02);
  opacity: 0;
  transition: opacity 0.9s ease, filter 0.6s ease;
  user-select: none;
}
.aab-photo.is-loaded {
  opacity: 1;
}
.aab-dark .aab-photo {
  filter: brightness(0.7) saturate(1.15) contrast(1.1);
}

/* Portrait screens: frame the students & glass building on the right */
@media (max-aspect-ratio: 1/1) {
  .aab-photo {
    object-position: 76% 60%;
  }
}

/* ── Colour grade ───────────────────────────────────────────────── */
.aab-grade {
  background: linear-gradient(180deg, rgba(186, 222, 255, 0.28) 0%, rgba(186, 222, 255, 0) 32%);
}
.aab-dark .aab-grade {
  background: linear-gradient(
    180deg,
    rgba(8, 10, 34, 0.88) 0%,
    rgba(24, 20, 70, 0.58) 24%,
    rgba(22, 24, 58, 0.24) 50%,
    rgba(10, 12, 28, 0.26) 76%,
    rgba(5, 7, 16, 0.72) 100%
  );
}

/* ── Glow: sun (light) / aurora + lamps (dark) ──────────────────── */
.aab-glow {
  background: radial-gradient(circle at 88% 2%, rgba(255, 246, 220, 0.85) 0%, rgba(255, 236, 190, 0.4) 16%, rgba(255, 236, 190, 0) 44%);
  mix-blend-mode: screen;
  animation: aabBreathe 10s ease-in-out infinite alternate;
}
.aab-dark .aab-glow {
  background:
    radial-gradient(ellipse 55% 42% at 16% 6%, rgba(112, 69, 245, 0.42), rgba(112, 69, 245, 0) 70%),
    radial-gradient(ellipse 48% 36% at 84% 10%, rgba(56, 189, 248, 0.22), rgba(56, 189, 248, 0) 70%),
    radial-gradient(ellipse 44% 16% at 52% 72%, rgba(255, 178, 96, 0.18), rgba(255, 178, 96, 0) 72%);
  animation-duration: 14s;
}

/* ── God-rays (light only) ──────────────────────────────────────── */
.aab-rays {
  background: conic-gradient(
    from 0deg at 92% -8%,
    rgba(255, 247, 222, 0) 0deg 194deg,
    rgba(255, 247, 222, 0.3) 198deg,
    rgba(255, 247, 222, 0) 203deg 208deg,
    rgba(255, 247, 222, 0.22) 212deg,
    rgba(255, 247, 222, 0) 219deg 223deg,
    rgba(255, 247, 222, 0.26) 228deg,
    rgba(255, 247, 222, 0) 233deg 239deg,
    rgba(255, 247, 222, 0.18) 244deg,
    rgba(255, 247, 222, 0) 252deg 360deg
  );
  -webkit-mask-image: radial-gradient(ellipse 75% 85% at 92% 0%, #000 0%, rgba(0, 0, 0, 0.5) 45%, transparent 78%);
  mask-image: radial-gradient(ellipse 75% 85% at 92% 0%, #000 0%, rgba(0, 0, 0, 0.5) 45%, transparent 78%);
  mix-blend-mode: screen;
  transform-origin: 92% -8%;
  animation: aabRaySway 16s ease-in-out infinite alternate;
}
.aab-dark .aab-rays {
  opacity: 0;
  animation: none;
}

/* ── Particles canvas ───────────────────────────────────────────── */
.aab-canvas {
  position: absolute;
  inset: 0;
  display: block;
  width: 100%;
  height: 100%;
  pointer-events: none;
}

/* ── Focus halo behind the form ─────────────────────────────────── */
.aab-focus {
  background: radial-gradient(ellipse 36% 64% at 50% 54%, rgba(255, 255, 255, 0.82) 0%, rgba(255, 255, 255, 0.64) 42%, rgba(255, 255, 255, 0.28) 72%, rgba(255, 255, 255, 0) 100%);
}
.aab-dark .aab-focus {
  background: radial-gradient(ellipse 36% 64% at 50% 54%, rgba(8, 9, 26, 0.8) 0%, rgba(8, 9, 26, 0.6) 42%, rgba(8, 9, 26, 0.26) 72%, rgba(8, 9, 26, 0) 100%);
}
@media (max-width: 640px) {
  .aab-focus {
    background: radial-gradient(ellipse 95% 62% at 50% 52%, rgba(255, 255, 255, 0.46) 0%, rgba(255, 255, 255, 0.24) 55%, rgba(255, 255, 255, 0) 100%);
  }
  .aab-dark .aab-focus {
    background: radial-gradient(ellipse 95% 62% at 50% 52%, rgba(8, 9, 26, 0.6) 0%, rgba(8, 9, 26, 0.32) 55%, rgba(8, 9, 26, 0) 100%);
  }
}

/* ── Header / footer readability ────────────────────────────────── */
.aab-edges {
  background:
    linear-gradient(180deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0) 12%),
    linear-gradient(0deg, rgba(255, 255, 255, 0.42) 0%, rgba(255, 255, 255, 0) 10%);
}
.aab-dark .aab-edges {
  background:
    linear-gradient(180deg, rgba(5, 6, 18, 0.5) 0%, rgba(5, 6, 18, 0) 12%),
    linear-gradient(0deg, rgba(5, 6, 18, 0.6) 0%, rgba(5, 6, 18, 0) 12%);
}

@keyframes aabBreathe {
  from { opacity: 0.82; }
  to { opacity: 1; }
}

@keyframes aabRaySway {
  from { opacity: 0.7; transform: rotate(-1.4deg); }
  to { opacity: 1; transform: rotate(1.4deg); }
}

@media (prefers-reduced-motion: reduce) {
  .aab-glow,
  .aab-rays {
    animation: none !important;
  }
}
</style>
