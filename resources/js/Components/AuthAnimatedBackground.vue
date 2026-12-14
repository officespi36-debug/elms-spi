<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

const containerRef = ref<HTMLDivElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)
const campusBgUrl = '/images/spi-campus-live.jpg?v=3'

let rafId: number | null = null
let clockTimer: ReturnType<typeof setInterval> | null = null
let width = 0
let height = 0
let dpr = 1
let ctx: CanvasRenderingContext2D | null = null
let lastTime = 0
let reducedMotion = false

type TimePhase = 'morning' | 'day' | 'evening' | 'night'

let isDark = true
const isDarkMode = ref(true)
const timePhase = ref<TimePhase>('day')
let themeObserver: MutationObserver | null = null

const mouse = { x: 0.5, y: 0.5, tx: 0.5, ty: 0.5, active: false }

interface ArcPulse {
  ringIndex: number
  angle: number
  speed: number
  span: number
  alpha: number
  isCyan: boolean
}

interface SkyStar {
  x: number
  y: number
  r: number
  phase: number
  speed: number
}

let pulses: ArcPulse[] = []
let skyStars: SkyStar[] = []

const FRAME_MS = 1000 / 36
const RING_COUNT = 22

const detectTimePhase = (): TimePhase => {
  const hour = new Date().getHours()
  if (hour >= 5 && hour < 11) return 'morning'
  if (hour >= 11 && hour < 17) return 'day'
  if (hour >= 17 && hour < 19) return 'evening'
  return 'night'
}

const updateTimePhase = () => {
  timePhase.value = detectTimePhase()
}

const updateTheme = () => {
  isDark = document.documentElement.classList.contains('dark')
  isDarkMode.value = isDark
}

const initPulses = () => {
  pulses = [
    { ringIndex: 3, angle: -Math.PI * 0.65, speed: 0.16, span: 0.34, alpha: 0.78, isCyan: true },
    { ringIndex: 6, angle: -Math.PI * 0.25, speed: -0.13, span: 0.28, alpha: 0.70, isCyan: false },
    { ringIndex: 9, angle: -Math.PI * 0.8, speed: 0.11, span: 0.32, alpha: 0.74, isCyan: true },
    { ringIndex: 12, angle: -Math.PI * 0.4, speed: -0.1, span: 0.26, alpha: 0.64, isCyan: false },
    { ringIndex: 15, angle: -Math.PI * 0.55, speed: 0.09, span: 0.24, alpha: 0.58, isCyan: true },
  ]
}

const buildSkyStars = () => {
  const count = width < 640 ? 22 : 42
  skyStars = Array.from({ length: count }, () => ({
    x: Math.random() * width,
    y: Math.random() * height * 0.52,
    r: 0.7 + Math.random() * 1.15,
    phase: Math.random() * Math.PI * 2,
    speed: 0.6 + Math.random() * 1.4,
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
  buildSkyStars()
  if (reducedMotion) draw(performance.now(), 0)
}

const draw = (now: number, dt: number) => {
  if (!ctx || !width || !height) return
  const t = now / 1000
  const phase = timePhase.value

  mouse.x += (mouse.tx - mouse.x) * 0.06
  mouse.y += (mouse.ty - mouse.y) * 0.06

  ctx.save()
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  ctx.clearRect(0, 0, width, height)

  const parallaxX = (mouse.x - 0.5) * 18
  const parallaxY = (mouse.y - 0.5) * 14

  const minDim = Math.min(width, height)
  const maxDim = Math.max(width, height)

  const cx = width * 0.26 + parallaxX
  const cy = height * 1.06 + parallaxY

  const baseRadius = Math.max(190, minDim * 0.3)
  const step = Math.max(24, maxDim * 0.038)

  // 1. Subtle twinkling stars in upper sky during night & evening (in Dark Mode)
  if (isDark && (phase === 'night' || phase === 'evening')) {
    const starStrength = phase === 'night' ? 0.52 : 0.28
    for (const s of skyStars) {
      const tw = reducedMotion ? 0.8 : 0.45 + 0.55 * Math.sin(t * s.speed + s.phase)
      const alpha = starStrength * tw * (1 - s.y / (height * 0.62))
      if (alpha <= 0.02) continue
      ctx.beginPath()
      ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2)
      ctx.fillStyle = `rgba(224, 242, 254, ${alpha.toFixed(3)})`
      ctx.fill()
    }
  }

  // 2. Time-aware atmospheric horizon glow near arc origin
  const glow = ctx.createRadialGradient(cx, cy - baseRadius * 0.55, 20, cx, cy - baseRadius * 0.35, maxDim * 0.68)
  if (isDark) {
    if (phase === 'morning') {
      glow.addColorStop(0, 'rgba(56, 189, 248, 0.20)')
      glow.addColorStop(0.35, 'rgba(251, 191, 36, 0.09)')
      glow.addColorStop(0.7, 'rgba(20, 184, 166, 0.04)')
      glow.addColorStop(1, 'rgba(14, 165, 233, 0)')
    } else if (phase === 'day') {
      glow.addColorStop(0, 'rgba(56, 189, 248, 0.22)')
      glow.addColorStop(0.38, 'rgba(20, 184, 166, 0.11)')
      glow.addColorStop(0.72, 'rgba(14, 165, 233, 0.04)')
      glow.addColorStop(1, 'rgba(14, 165, 233, 0)')
    } else if (phase === 'evening') {
      glow.addColorStop(0, 'rgba(249, 115, 22, 0.16)')
      glow.addColorStop(0.38, 'rgba(56, 189, 248, 0.10)')
      glow.addColorStop(0.72, 'rgba(139, 92, 246, 0.04)')
      glow.addColorStop(1, 'rgba(14, 165, 233, 0)')
    } else {
      glow.addColorStop(0, 'rgba(34, 211, 238, 0.17)')
      glow.addColorStop(0.35, 'rgba(20, 184, 166, 0.09)')
      glow.addColorStop(0.7, 'rgba(14, 165, 233, 0.03)')
      glow.addColorStop(1, 'rgba(6, 182, 212, 0)')
    }
  } else {
    if (phase === 'morning' || phase === 'evening') {
      glow.addColorStop(0, 'rgba(245, 158, 11, 0.12)')
      glow.addColorStop(0.42, 'rgba(14, 165, 233, 0.08)')
      glow.addColorStop(1, 'rgba(14, 165, 233, 0)')
    } else {
      glow.addColorStop(0, 'rgba(14, 165, 233, 0.14)')
      glow.addColorStop(0.42, 'rgba(20, 184, 166, 0.07)')
      glow.addColorStop(1, 'rgba(14, 165, 233, 0)')
    }
  }
  ctx.fillStyle = glow
  ctx.fillRect(0, 0, width, height)

  // 3. Draw crisp concentric curved orbital arcs (brighter & time-tinted)
  for (let i = 0; i < RING_COUNT; i++) {
    const ratio = i / (RING_COUNT - 1)
    const breathe = reducedMotion ? 0 : Math.sin(t * 0.55 - i * 0.32) * 3.5
    const r = baseRadius + i * step + breathe

    const bandWeight = Math.sin(ratio * Math.PI * 0.92 + 0.08)
    const waveLum = reducedMotion ? 1 : 0.86 + 0.14 * Math.sin(t * 0.8 - i * 0.45)

    const arcGrad = ctx.createLinearGradient(
      cx - r * 0.7,
      cy - r * 0.9,
      cx + r * 0.95,
      cy - r * 0.05
    )

    const baseAlpha = (isDark ? 0.30 : 0.22) * (0.4 + 0.6 * bandWeight) * waveLum
    const peakAlpha = Math.min(0.52, baseAlpha * 1.45)
    const edgeAlpha = baseAlpha * 0.22

    if (isDark) {
      if (phase === 'evening') {
        arcGrad.addColorStop(0, `rgba(251, 146, 60, ${edgeAlpha.toFixed(3)})`)
        arcGrad.addColorStop(0.32, `rgba(56, 189, 248, ${peakAlpha.toFixed(3)})`)
        arcGrad.addColorStop(0.65, `rgba(251, 191, 36, ${(baseAlpha * 0.9).toFixed(3)})`)
        arcGrad.addColorStop(1, `rgba(20, 184, 166, ${edgeAlpha.toFixed(3)})`)
      } else if (phase === 'morning') {
        arcGrad.addColorStop(0, `rgba(56, 189, 248, ${edgeAlpha.toFixed(3)})`)
        arcGrad.addColorStop(0.32, `rgba(103, 232, 249, ${peakAlpha.toFixed(3)})`)
        arcGrad.addColorStop(0.66, `rgba(253, 224, 71, ${(baseAlpha * 0.75).toFixed(3)})`)
        arcGrad.addColorStop(1, `rgba(45, 212, 191, ${edgeAlpha.toFixed(3)})`)
      } else {
        arcGrad.addColorStop(0, `rgba(20, 184, 166, ${edgeAlpha.toFixed(3)})`)
        arcGrad.addColorStop(0.32, `rgba(56, 189, 248, ${peakAlpha.toFixed(3)})`)
        arcGrad.addColorStop(0.65, `rgba(45, 212, 191, ${baseAlpha.toFixed(3)})`)
        arcGrad.addColorStop(1, `rgba(14, 165, 233, ${edgeAlpha.toFixed(3)})`)
      }
    } else {
      arcGrad.addColorStop(0, `rgba(14, 165, 233, ${edgeAlpha.toFixed(3)})`)
      arcGrad.addColorStop(0.35, `rgba(2, 132, 199, ${peakAlpha.toFixed(3)})`)
      arcGrad.addColorStop(0.7, `rgba(13, 148, 136, ${baseAlpha.toFixed(3)})`)
      arcGrad.addColorStop(1, `rgba(14, 165, 233, ${edgeAlpha.toFixed(3)})`)
    }

    ctx.beginPath()
    ctx.arc(cx, cy, r, -Math.PI * 1.05, Math.PI * 0.12)
    ctx.strokeStyle = arcGrad
    ctx.lineWidth = i % 3 === 0 ? 1.25 : 0.95
    ctx.stroke()
  }

  // 4. Delicate luminous pulses gliding smoothly along selected concentric arcs
  if (!reducedMotion) {
    for (const p of pulses) {
      p.angle += p.speed * dt
      if (p.angle > 0.15) p.angle = -Math.PI * 0.98
      if (p.angle < -Math.PI * 1.02) p.angle = 0.1

      const breathe = Math.sin(t * 0.55 - p.ringIndex * 0.32) * 3.5
      const r = baseRadius + p.ringIndex * step + breathe
      const dir = p.speed >= 0 ? 1 : -1

      const headAngle = p.angle
      const tailAngle = p.angle - dir * p.span

      const hx = cx + Math.cos(headAngle) * r
      const hy = cy + Math.sin(headAngle) * r
      const tx = cx + Math.cos(tailAngle) * r
      const ty = cy + Math.sin(tailAngle) * r

      const pulseGrad = ctx.createLinearGradient(tx, ty, hx, hy)
      const rgb = phase === 'evening' && !p.isCyan
        ? '251, 191, 36'
        : p.isCyan
          ? (isDark ? '103, 232, 249' : '2, 132, 199')
          : (isDark ? '45, 212, 191' : '13, 148, 136')
      const a = isDark ? p.alpha : p.alpha * 0.72

      pulseGrad.addColorStop(0, `rgba(${rgb}, 0)`)
      pulseGrad.addColorStop(0.72, `rgba(${rgb}, ${(a * 0.58).toFixed(3)})`)
      pulseGrad.addColorStop(1, isDark ? `rgba(240, 249, 255, ${a.toFixed(3)})` : `rgba(${rgb}, ${a.toFixed(3)})`)

      ctx.beginPath()
      ctx.arc(cx, cy, r, Math.min(tailAngle, headAngle), Math.max(tailAngle, headAngle))
      ctx.strokeStyle = pulseGrad
      ctx.lineWidth = 1.7
      ctx.lineCap = 'round'
      ctx.stroke()

      ctx.beginPath()
      ctx.arc(hx, hy, 2.1, 0, Math.PI * 2)
      ctx.fillStyle = isDark
        ? `rgba(240, 249, 255, ${(a * 0.92).toFixed(3)})`
        : `rgba(${rgb}, ${a.toFixed(3)})`
      ctx.fill()
    }
  }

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
  mouse.active = true
}

const onLeave = () => {
  mouse.active = false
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

onMounted(() => {
  updateTheme()
  updateTimePhase()
  initPulses()
  reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
  ctx = canvasRef.value?.getContext('2d', { alpha: true }) || null
  resize()
  themeObserver = new MutationObserver(() => {
    updateTheme()
    if (reducedMotion) draw(performance.now(), 0)
  })
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
  clockTimer = setInterval(updateTimePhase, 60_000)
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
  if (clockTimer) clearInterval(clockTimer)
  clockTimer = null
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
    :class="[{ 'aab-dark': isDarkMode }, `aab-phase-${timePhase}`]"
    aria-hidden="true"
  >
    <!-- Time-aware atmospheric sky base -->
    <div class="aab-base absolute inset-0 pointer-events-none" />

    <!-- Subtle celestial sun/moon horizon bloom -->
    <div class="aab-celestial-glow absolute pointer-events-none" />

    <!-- Representative Campus Silhouette Layer (Saint Paul Institute) -->
    <div class="aab-campus-wrap absolute inset-0 pointer-events-none overflow-hidden">
      <img
        :src="campusBgUrl"
        alt=""
        class="aab-campus-img w-full h-full object-cover object-bottom"
        loading="eager"
        decoding="async"
        draggable="false"
      />
      <div class="aab-campus-veil absolute inset-0" />
    </div>

    <!-- Subtle Floating E-Learning & AI Theme Badges on Left/Right Flanks -->
    <div class="aab-edu-badges hidden lg:block absolute inset-0 pointer-events-none z-[2]">
      <!-- Left flank: Smart E-Learning Book Node -->
      <div class="aab-edu-node aab-node-1">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
          <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
        </svg>
      </div>
      <!-- Left-upper flank: Graduation Cap Node -->
      <div class="aab-edu-node aab-node-2">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
          <path d="M6 12v5c3 3 9 3 12 0v-5" />
        </svg>
      </div>
      <!-- Right flank: AI Spark Node -->
      <div class="aab-edu-node aab-node-3">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z" />
        </svg>
      </div>
    </div>

    <!-- Concentric curved orbital arcs + twinkling night stars canvas -->
    <canvas ref="canvasRef" class="w-full h-full block relative z-[2]" />

    <!-- Soft radial vignette to keep center Login / Loader crisp -->
    <div class="aab-vignette absolute inset-0 pointer-events-none z-[3]" />
  </div>
</template>

<style scoped>
/* ── Light Mode Base (Day / Morning / Evening / Night) ─────────── */
.aab-base {
  background-color: #f2f7fc;
  background-image:
    radial-gradient(ellipse 75% 58% at 24% 84%, rgba(14, 165, 233, 0.16), transparent 62%),
    radial-gradient(ellipse 68% 55% at 78% 14%, rgba(56, 189, 248, 0.14), transparent 60%),
    linear-gradient(180deg, #f8fbff 0%, #eaf3fb 100%);
  transition: background-color 0.8s ease, background-image 0.8s ease;
}

.aab-phase-morning .aab-base {
  background-image:
    radial-gradient(ellipse 70% 55% at 78% 18%, rgba(251, 191, 36, 0.18), transparent 60%),
    radial-gradient(ellipse 72% 58% at 22% 84%, rgba(14, 165, 233, 0.14), transparent 62%),
    linear-gradient(180deg, #fffdf7 0%, #eef6fd 55%, #e6f0fa 100%);
}

.aab-phase-evening .aab-base {
  background-image:
    radial-gradient(ellipse 75% 55% at 76% 24%, rgba(249, 115, 22, 0.16), transparent 60%),
    radial-gradient(ellipse 70% 58% at 20% 82%, rgba(99, 102, 241, 0.12), transparent 62%),
    linear-gradient(180deg, #fdf8f4 0%, #f1eef8 58%, #e9edf7 100%);
}

/* ── Dark Mode Base (Brighter, luminous & time-adaptive) ───────── */
.aab-dark .aab-base {
  background-color: #0e1622;
  background-image:
    radial-gradient(ellipse 72% 62% at 20% 82%, rgba(56, 189, 248, 0.24), transparent 58%),
    radial-gradient(ellipse 64% 55% at 78% 16%, rgba(45, 212, 191, 0.18), transparent 58%),
    linear-gradient(180deg, #121e2e 0%, #0e1622 55%, #0a1019 100%);
}

.aab-dark.aab-phase-morning .aab-base {
  background-color: #111b2a;
  background-image:
    radial-gradient(ellipse 68% 54% at 80% 22%, rgba(251, 191, 36, 0.22), transparent 58%),
    radial-gradient(ellipse 72% 60% at 22% 82%, rgba(56, 189, 248, 0.24), transparent 60%),
    linear-gradient(180deg, #162436 0%, #101a28 55%, #0c1420 100%);
}

.aab-dark.aab-phase-day .aab-base {
  background-color: #101c2c;
  background-image:
    radial-gradient(ellipse 75% 60% at 72% 16%, rgba(56, 189, 248, 0.28), transparent 60%),
    radial-gradient(ellipse 70% 60% at 22% 84%, rgba(20, 184, 166, 0.22), transparent 60%),
    linear-gradient(180deg, #16283c 0%, #101d2d 55%, #0c1623 100%);
}

.aab-dark.aab-phase-evening .aab-base {
  background-color: #131624;
  background-image:
    radial-gradient(ellipse 70% 54% at 80% 28%, rgba(249, 115, 22, 0.24), transparent 58%),
    radial-gradient(ellipse 68% 58% at 22% 80%, rgba(139, 92, 246, 0.18), transparent 60%),
    linear-gradient(180deg, #1a1b2e 0%, #131523 55%, #0c0f18 100%);
}

.aab-dark.aab-phase-night .aab-base {
  background-color: #0b111b;
  background-image:
    radial-gradient(ellipse 70% 60% at 20% 84%, rgba(34, 211, 238, 0.20), transparent 58%),
    radial-gradient(ellipse 62% 52% at 76% 16%, rgba(20, 184, 166, 0.15), transparent 58%),
    linear-gradient(180deg, #0f1824 0%, #0b111a 58%, #080d14 100%);
}

/* ── Celestial Sun / Dawn / Moon Glow ─────────────────────────── */
.aab-celestial-glow {
  top: -12vh;
  right: 8vw;
  width: 38vw;
  height: 38vw;
  min-width: 260px;
  min-height: 260px;
  border-radius: 9999px;
  filter: blur(84px);
  opacity: 0.5;
  z-index: 1;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.34), transparent 70%);
  animation: aabCelestial 16s ease-in-out infinite alternate;
}

.aab-phase-morning .aab-celestial-glow {
  background: radial-gradient(circle, rgba(251, 191, 36, 0.36), rgba(56, 189, 248, 0.18) 52%, transparent 72%);
  opacity: 0.65;
}

.aab-phase-day .aab-celestial-glow {
  background: radial-gradient(circle, rgba(125, 211, 252, 0.40), rgba(56, 189, 248, 0.18) 52%, transparent 72%);
  opacity: 0.65;
}

.aab-phase-evening .aab-celestial-glow {
  background: radial-gradient(circle, rgba(249, 115, 22, 0.36), rgba(168, 85, 247, 0.18) 52%, transparent 72%);
  opacity: 0.62;
}

.aab-phase-night .aab-celestial-glow {
  background: radial-gradient(circle, rgba(103, 232, 249, 0.24), rgba(20, 184, 166, 0.12) 52%, transparent 72%);
  opacity: 0.55;
}

/* ── Campus Photo Backdrop Layer (Bright, Clear Real Campus + Students) ── */
.aab-campus-wrap {
  z-index: 1;
}

.aab-campus-img {
  opacity: 0.96;
  filter: saturate(1.08) brightness(1.04) contrast(1.04);
  transform-origin: center bottom;
  animation: aabCampusBreath 34s ease-in-out infinite alternate;
  transition: opacity 0.6s ease, filter 0.6s ease;
}

.aab-phase-morning .aab-campus-img {
  filter: saturate(1.10) brightness(1.06) contrast(1.04) sepia(0.05);
}

.aab-phase-evening .aab-campus-img {
  filter: saturate(1.16) brightness(0.96) contrast(1.06) sepia(0.14);
}

.aab-phase-night .aab-campus-img {
  opacity: 0.92;
  filter: saturate(0.96) brightness(0.90) contrast(1.06);
}

/* Dark Mode: Brighter, crystal-clear campus — never murky */
.aab-dark .aab-campus-img {
  opacity: 0.88;
  filter: saturate(1.05) brightness(0.80) contrast(1.08);
}

.aab-dark.aab-phase-morning .aab-campus-img {
  opacity: 0.90;
  filter: saturate(1.08) brightness(0.86) contrast(1.06);
}

.aab-dark.aab-phase-day .aab-campus-img {
  opacity: 0.92;
  filter: saturate(1.08) brightness(0.88) contrast(1.06);
}

.aab-dark.aab-phase-evening .aab-campus-img {
  opacity: 0.88;
  filter: saturate(1.15) brightness(0.76) contrast(1.10) sepia(0.12);
}

.aab-dark.aab-phase-night .aab-campus-img {
  opacity: 0.82;
  filter: saturate(0.96) brightness(0.68) contrast(1.10);
}

/* Soft center-only feathering so frameless Login text stays readable while campus stays crisp */
.aab-campus-veil {
  background:
    radial-gradient(ellipse 30% 60% at 50% 50%, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.42) 55%, rgba(255, 255, 255, 0) 100%);
  transition: background 0.6s ease;
}

.aab-dark .aab-campus-veil {
  background:
    radial-gradient(ellipse 30% 62% at 50% 50%, rgba(9, 14, 24, 0.76) 0%, rgba(9, 14, 24, 0.40) 56%, rgba(9, 14, 24, 0.02) 100%);
}

.aab-dark.aab-phase-day .aab-campus-veil,
.aab-dark.aab-phase-morning .aab-campus-veil {
  background:
    radial-gradient(ellipse 30% 62% at 50% 50%, rgba(11, 18, 30, 0.72) 0%, rgba(11, 18, 30, 0.36) 56%, rgba(11, 18, 30, 0) 100%);
}

/* Subtle E-Learning Floating Glass Nodes */
.aab-edu-node {
  position: absolute;
  width: 38px;
  height: 38px;
  border-radius: 9999px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.72);
  border: 1px solid rgba(255, 255, 255, 0.85);
  color: #0284c7;
  backdrop-filter: blur(10px);
  box-shadow: 0 8px 24px rgba(14, 165, 233, 0.16);
  animation: aabNodeFloat 7s ease-in-out infinite alternate;
}

.aab-dark .aab-edu-node {
  background: rgba(12, 22, 36, 0.56);
  border: 1px solid rgba(56, 189, 248, 0.32);
  color: #38bdf8;
  box-shadow: 0 0 22px rgba(34, 211, 238, 0.22);
}

.aab-node-1 { left: 10%; top: 34%; animation-delay: 0s; }
.aab-node-2 { left: 22%; top: 18%; animation-delay: -2.4s; }
.aab-node-3 { right: 12%; top: 24%; animation-delay: -4.2s; }

@keyframes aabNodeFloat {
  from { transform: translateY(0px); }
  to { transform: translateY(-9px); }
}

.aab-vignette {
  background: radial-gradient(ellipse 96% 92% at 50% 50%, transparent 72%, rgba(15, 23, 42, 0.08) 100%);
}

.aab-dark .aab-vignette {
  background: radial-gradient(ellipse 96% 92% at 50% 50%, transparent 68%, rgba(4, 8, 14, 0.34) 100%);
}

@keyframes aabCampusBreath {
  from { transform: scale(1.01); }
  to { transform: scale(1.05); }
}

@keyframes aabCelestial {
  from { transform: translate3d(0, 0, 0) scale(0.96); }
  to { transform: translate3d(-3vw, 2vh, 0) scale(1.08); }
}

@media (prefers-reduced-motion: reduce) {
  .aab-campus-img,
  .aab-celestial-glow {
    animation: none !important;
  }
}
</style>
