<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

const containerRef = ref<HTMLDivElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)
const campusBgUrl = '/images/spi-campus-bg.jpg'

let rafId: number | null = null
let width = 0
let height = 0
let dpr = 1
let ctx: CanvasRenderingContext2D | null = null
let lastTime = 0
let reducedMotion = false

let isDark = true
const isDarkMode = ref(true)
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

let pulses: ArcPulse[] = []

const FRAME_MS = 1000 / 36
const RING_COUNT = 22

const updateTheme = () => {
  isDark = document.documentElement.classList.contains('dark')
  isDarkMode.value = isDark
}

const initPulses = () => {
  pulses = [
    { ringIndex: 3, angle: -Math.PI * 0.65, speed: 0.16, span: 0.34, alpha: 0.72, isCyan: true },
    { ringIndex: 6, angle: -Math.PI * 0.25, speed: -0.13, span: 0.28, alpha: 0.65, isCyan: false },
    { ringIndex: 9, angle: -Math.PI * 0.8, speed: 0.11, span: 0.32, alpha: 0.68, isCyan: true },
    { ringIndex: 12, angle: -Math.PI * 0.4, speed: -0.1, span: 0.26, alpha: 0.58, isCyan: false },
    { ringIndex: 15, angle: -Math.PI * 0.55, speed: 0.09, span: 0.24, alpha: 0.52, isCyan: true },
  ]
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
  if (reducedMotion) draw(performance.now(), 0)
}

const draw = (now: number, dt: number) => {
  if (!ctx || !width || !height) return
  const t = now / 1000

  // Smooth subtle mouse parallax
  mouse.x += (mouse.tx - mouse.x) * 0.06
  mouse.y += (mouse.ty - mouse.y) * 0.06

  ctx.save()
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  ctx.clearRect(0, 0, width, height)

  const parallaxX = (mouse.x - 0.5) * 18
  const parallaxY = (mouse.y - 0.5) * 14

  // Primary concentric orbital arc system (matching reference: sweeping curved teal-cyan rings)
  const minDim = Math.min(width, height)
  const maxDim = Math.max(width, height)

  // Origin positioned low-center-left so sweeping concentric arcs gracefully frame the whole screen
  const cx = width * 0.26 + parallaxX
  const cy = height * 1.06 + parallaxY

  const baseRadius = Math.max(190, minDim * 0.3)
  const step = Math.max(24, maxDim * 0.038)

  // 1. Soft teal-cyan atmospheric glow near the inner arc origin
  const glow = ctx.createRadialGradient(cx, cy - baseRadius * 0.55, 20, cx, cy - baseRadius * 0.35, maxDim * 0.65)
  if (isDark) {
    glow.addColorStop(0, 'rgba(14, 165, 233, 0.13)')
    glow.addColorStop(0.35, 'rgba(20, 184, 166, 0.07)')
    glow.addColorStop(0.7, 'rgba(6, 182, 212, 0.02)')
    glow.addColorStop(1, 'rgba(6, 182, 212, 0)')
  } else {
    glow.addColorStop(0, 'rgba(14, 165, 233, 0.10)')
    glow.addColorStop(0.4, 'rgba(20, 184, 166, 0.05)')
    glow.addColorStop(1, 'rgba(14, 165, 233, 0)')
  }
  ctx.fillStyle = glow
  ctx.fillRect(0, 0, width, height)

  // 2. Draw crisp concentric curved teal-cyan arcs
  for (let i = 0; i < RING_COUNT; i++) {
    const ratio = i / (RING_COUNT - 1)
    const breathe = reducedMotion ? 0 : Math.sin(t * 0.55 - i * 0.32) * 3.5
    const r = baseRadius + i * step + breathe

    // Fade gently at innermost & outermost rings, crispest in the middle band
    const bandWeight = Math.sin(ratio * Math.PI * 0.92 + 0.08)
    const waveLum = reducedMotion ? 1 : 0.86 + 0.14 * Math.sin(t * 0.8 - i * 0.45)

    // Create a subtle horizontal-diagonal gradient along each arc so it glows brightest on the sweep and fades smoothly at edges
    const arcGrad = ctx.createLinearGradient(
      cx - r * 0.7,
      cy - r * 0.9,
      cx + r * 0.95,
      cy - r * 0.05
    )

    const baseAlpha = (isDark ? 0.34 : 0.24) * (0.35 + 0.65 * bandWeight) * waveLum
    const peakAlpha = Math.min(0.56, baseAlpha * 1.38)
    const edgeAlpha = baseAlpha * 0.22

    if (isDark) {
      arcGrad.addColorStop(0, `rgba(20, 184, 166, ${edgeAlpha.toFixed(3)})`)
      arcGrad.addColorStop(0.32, `rgba(34, 211, 238, ${peakAlpha.toFixed(3)})`)
      arcGrad.addColorStop(0.65, `rgba(20, 184, 166, ${baseAlpha.toFixed(3)})`)
      arcGrad.addColorStop(1, `rgba(14, 165, 233, ${edgeAlpha.toFixed(3)})`)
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

  // 3. Delicate luminous pulses gliding smoothly along selected concentric arcs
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
      const rgb = p.isCyan
        ? (isDark ? '56, 189, 248' : '2, 132, 199')
        : (isDark ? '45, 212, 191' : '13, 148, 136')
      const a = isDark ? p.alpha : p.alpha * 0.7

      pulseGrad.addColorStop(0, `rgba(${rgb}, 0)`)
      pulseGrad.addColorStop(0.72, `rgba(${rgb}, ${(a * 0.55).toFixed(3)})`)
      pulseGrad.addColorStop(1, isDark ? `rgba(224, 247, 255, ${a.toFixed(3)})` : `rgba(${rgb}, ${a.toFixed(3)})`)

      ctx.beginPath()
      ctx.arc(cx, cy, r, Math.min(tailAngle, headAngle), Math.max(tailAngle, headAngle))
      ctx.strokeStyle = pulseGrad
      ctx.lineWidth = 1.65
      ctx.lineCap = 'round'
      ctx.stroke()

      // Soft glowing bead at leading tip
      ctx.beginPath()
      ctx.arc(hx, hy, 2.0, 0, Math.PI * 2)
      ctx.fillStyle = isDark
        ? `rgba(224, 247, 255, ${(a * 0.9).toFixed(3)})`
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
  initPulses()
  reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
  ctx = canvasRef.value?.getContext('2d', { alpha: true }) || null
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
    <!-- Deep obsidian-teal base (dark) / crisp ice-slate base (light) -->
    <div class="aab-base absolute inset-0 pointer-events-none" />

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

    <!-- Concentric curved teal-cyan orbital arcs canvas -->
    <canvas ref="canvasRef" class="w-full h-full block relative z-[2]" />

    <!-- Soft radial vignette to keep center Login / Loader crisp -->
    <div class="aab-vignette absolute inset-0 pointer-events-none z-[3]" />
  </div>
</template>

<style scoped>
.aab-base {
  background-color: #f4f8fb;
  background-image:
    radial-gradient(ellipse 70% 60% at 24% 85%, rgba(14, 165, 233, 0.11), transparent 62%),
    radial-gradient(ellipse 65% 55% at 78% 16%, rgba(20, 184, 166, 0.08), transparent 60%),
    linear-gradient(180deg, #f7fafd 0%, #edf3f9 100%);
  transition: background-color 0.3s ease;
}

.aab-dark .aab-base {
  background-color: #090c11;
  background-image:
    radial-gradient(ellipse 68% 60% at 20% 84%, rgba(14, 165, 233, 0.14), transparent 58%),
    radial-gradient(ellipse 60% 52% at 74% 18%, rgba(20, 184, 166, 0.10), transparent 58%),
    linear-gradient(180deg, #0b1016 0%, #090c11 58%, #07090d 100%);
}

/* Campus Photo Backdrop Layer */
.aab-campus-wrap {
  z-index: 1;
}

.aab-campus-img {
  opacity: 0.16;
  filter: saturate(0.55) brightness(1.35) contrast(0.95);
  transform-origin: center bottom;
  animation: aabCampusBreath 30s ease-in-out infinite alternate;
  transition: opacity 0.4s ease, filter 0.4s ease;
}

.aab-dark .aab-campus-img {
  opacity: 0.48;
  filter: saturate(0.92) brightness(0.96) contrast(1.06);
}

.aab-campus-veil {
  background:
    radial-gradient(ellipse 56% 58% at 50% 48%, rgba(244, 248, 251, 0.72) 0%, rgba(244, 248, 251, 0.18) 70%, transparent 100%),
    linear-gradient(180deg, rgba(247, 250, 253, 0.88) 0%, rgba(244, 248, 251, 0.48) 52%, rgba(237, 243, 249, 0.25) 100%);
}

.aab-dark .aab-campus-veil {
  background:
    radial-gradient(ellipse 52% 54% at 50% 48%, rgba(9, 12, 17, 0.56) 0%, rgba(9, 12, 17, 0.16) 72%, transparent 100%),
    linear-gradient(180deg, rgba(9, 12, 17, 0.68) 0%, rgba(9, 12, 17, 0.26) 48%, rgba(7, 10, 14, 0.34) 100%);
}

.aab-vignette {
  background: radial-gradient(ellipse 84% 80% at 50% 50%, transparent 52%, rgba(15, 23, 42, 0.06) 100%);
}

.aab-dark .aab-vignette {
  background: radial-gradient(ellipse 84% 80% at 50% 50%, transparent 45%, rgba(4, 7, 11, 0.62) 100%);
}

@keyframes aabCampusBreath {
  from { transform: scale(1.01); }
  to { transform: scale(1.055); }
}

@media (prefers-reduced-motion: reduce) {
  .aab-campus-img {
    animation: none !important;
  }
}
</style>
