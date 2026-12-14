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

type Zone = 'sky' | 'violet' | 'teal' | 'amber' | 'white'

interface Dot {
  x: number
  y: number
  phase: number
  speed: number
  star: boolean
  zone: Zone
  jitter: number
}

interface ShootingStar {
  x: number
  y: number
  vx: number
  vy: number
  length: number
  life: number
  maxLife: number
  delay: number
  color: [number, number, number]
}

let dots: Dot[] = []
let stars: ShootingStar[] = []

const SPACING = 28
const FRAME_MS = 1000 / 36

const updateTheme = () => {
  isDark = document.documentElement.classList.contains('dark')
}

const pickStarColor = (): [number, number, number] => {
  const palette: [number, number, number][] = isDark
    ? [
        [125, 211, 252], // sky-300
        [167, 139, 250], // violet-400
        [112, 69, 245],  // SPILMS purple
        [253, 186, 116], // warm amber highlight
      ]
    : [
        [59, 130, 246],
        [112, 69, 245],
        [14, 165, 233],
      ]
  return palette[Math.floor(Math.random() * palette.length)]
}

const spawnShootingStar = (initial = false): ShootingStar => {
  const fromLeft = Math.random() < 0.65
  const angle = fromLeft
    ? (Math.PI * 0.14 + Math.random() * 0.14)
    : (Math.PI * 0.72 + Math.random() * 0.14)
  const speed = 220 + Math.random() * 140
  return {
    x: fromLeft ? Math.random() * width * 0.65 : width * (0.35 + Math.random() * 0.65),
    y: Math.random() * height * 0.42,
    vx: Math.cos(angle) * speed,
    vy: Math.sin(angle) * speed,
    length: 90 + Math.random() * 90,
    life: 0,
    maxLife: 1.5 + Math.random() * 1.2,
    delay: initial ? (0.8 + Math.random() * 4.5) : (2.2 + Math.random() * 5.0),
    color: pickStarColor(),
  }
}

const buildScene = () => {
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
      const dTopCentre = Math.hypot((nx - 0.5) * 1.55, ny - 0.06)

      let zone: Zone = 'white'
      if (dTopCentre < 0.36) zone = 'white'
      else if (nx < 0.34) zone = ny < 0.55 ? 'sky' : 'teal'
      else if (nx > 0.66) zone = ny < 0.55 ? 'violet' : 'amber'
      else zone = 'violet'

      dots.push({
        x,
        y,
        phase: Math.random() * Math.PI * 2,
        speed: 0.45 + Math.random() * 0.95,
        star: Math.random() < 0.055,
        zone,
        jitter: 0.8 + Math.random() * 0.45,
      })
    }
  }

  const starCount = width < 640 ? 2 : 3
  stars = Array.from({ length: starCount }, () => spawnShootingStar(true))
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
  buildScene()
  if (reducedMotion) draw(performance.now(), 0)
}

const zoneColor = (zone: Zone): [number, number, number] => {
  if (!isDark) {
    switch (zone) {
      case 'sky': return [37, 99, 235]
      case 'teal': return [13, 148, 136]
      case 'amber': return [124, 58, 237]
      case 'violet': return [112, 69, 245]
      default: return [79, 70, 229]
    }
  }
  switch (zone) {
    case 'sky': return [56, 189, 248]
    case 'teal': return [45, 212, 191]
    case 'amber': return [251, 146, 60]
    case 'violet': return [167, 139, 250]
    default: return [226, 232, 240]
  }
}

const draw = (now: number, dt: number) => {
  if (!ctx || !width || !height) return
  const t = now / 1000

  mouse.x += (mouse.tx - mouse.x) * 0.12
  mouse.y += (mouse.ty - mouse.y) * 0.12

  ctx.save()
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  ctx.clearRect(0, 0, width, height)

  const calmCx = 0.5
  const calmCy = 0.56

  // 1. Silky interactive cursor halo
  if (mouse.active) {
    const mg = ctx.createRadialGradient(mouse.x, mouse.y, 0, mouse.x, mouse.y, 240)
    if (isDark) {
      mg.addColorStop(0, 'rgba(112, 69, 245, 0.13)')
      mg.addColorStop(0.45, 'rgba(56, 189, 248, 0.055)')
      mg.addColorStop(1, 'rgba(56, 189, 248, 0)')
    } else {
      mg.addColorStop(0, 'rgba(112, 69, 245, 0.075)')
      mg.addColorStop(0.5, 'rgba(59, 130, 246, 0.03)')
      mg.addColorStop(1, 'rgba(59, 130, 246, 0)')
    }
    ctx.fillStyle = mg
    ctx.fillRect(0, 0, width, height)
  }

  // 2. Refined Micro Dot Matrix with soft diagonal shimmer wave
  for (const d of dots) {
    const nx = d.x / width
    const ny = d.y / height

    const dTopCentre = Math.hypot((nx - 0.5) * 1.55, ny - 0.1)
    const centreGlow = Math.max(0, 1 - dTopCentre / 0.52)

    // Keep the center calm behind the Login form / Loader card
    const dCalm = Math.hypot((nx - calmCx) * 1.38, (ny - calmCy) * 1.15)
    const calmFactor = Math.min(1, dCalm / 0.44)

    const twinkle = d.star
      ? (0.45 + 0.55 * Math.sin(t * d.speed * 2.1 + d.phase))
      : (0.82 + 0.18 * Math.sin(t * d.speed + d.phase))

    // Gentle diagonal moonlight shimmer sweeping across the grid
    const shimmer = 0.85 + 0.15 * Math.sin((d.x * 0.008 + d.y * 0.006) - t * 0.95)

    let flare = 0
    if (mouse.active) {
      const md = Math.hypot(d.x - mouse.x, d.y - mouse.y)
      if (md < 185) {
        flare = 1 - md / 185
        flare *= flare
      }
    }

    const baseAlpha = isDark ? 0.085 : 0.095
    let alpha = baseAlpha * (0.55 + 0.45 * twinkle) * shimmer
    alpha += centreGlow * (isDark ? 0.2 : 0.14) * twinkle
    alpha += flare * (isDark ? 0.48 : 0.34)
    alpha *= 0.22 + 0.78 * calmFactor

    let radius = (d.star ? 1.45 : 1.0) * d.jitter
    radius *= 0.82 + centreGlow * 0.52 + flare * 0.95
    radius *= 0.42 + 0.58 * calmFactor

    const [r, g, b] = zoneColor(d.zone)
    ctx.beginPath()
    ctx.arc(d.x, d.y, radius, 0, Math.PI * 2)
    ctx.fillStyle = `rgba(${r},${g},${b},${Math.min(0.88, alpha).toFixed(3)})`
    ctx.fill()
  }

  // 3. Delicate cinematic shooting stars (soft, infrequent, never distracting)
  if (!reducedMotion) {
    for (let i = 0; i < stars.length; i++) {
      const s = stars[i]
      if (s.delay > 0) {
        s.delay -= dt
        continue
      }
      s.life += dt
      if (s.life >= s.maxLife) {
        stars[i] = spawnShootingStar(false)
        continue
      }

      s.x += s.vx * dt
      s.y += s.vy * dt

      const progress = s.life / s.maxLife
      const fade = Math.sin(progress * Math.PI)
      const mag = Math.hypot(s.vx, s.vy) || 1
      const tx = s.x - (s.vx / mag) * s.length
      const ty = s.y - (s.vy / mag) * s.length

      const [r, g, b] = s.color
      const peakAlpha = fade * (isDark ? 0.55 : 0.35)
      const grad = ctx.createLinearGradient(tx, ty, s.x, s.y)
      grad.addColorStop(0, `rgba(${r},${g},${b},0)`)
      grad.addColorStop(0.75, `rgba(${r},${g},${b},${(peakAlpha * 0.45).toFixed(3)})`)
      grad.addColorStop(1, isDark ? `rgba(255,255,255,${peakAlpha.toFixed(3)})` : `rgba(${r},${g},${b},${peakAlpha.toFixed(3)})`)

      ctx.beginPath()
      ctx.strokeStyle = grad
      ctx.lineWidth = 1.25
      ctx.lineCap = 'round'
      ctx.moveTo(tx, ty)
      ctx.lineTo(s.x, s.y)
      ctx.stroke()

      // Soft glowing head
      ctx.beginPath()
      ctx.arc(s.x, s.y, 1.6, 0, Math.PI * 2)
      ctx.fillStyle = isDark
        ? `rgba(255,255,255,${(peakAlpha * 1.15).toFixed(3)})`
        : `rgba(${r},${g},${b},${peakAlpha.toFixed(3)})`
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
    lastTime = performance.now()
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
    buildScene()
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
    aria-hidden="true"
  >
    <!-- Deep luxurious atmospheric gradient base -->
    <div class="aab-base absolute inset-0 pointer-events-none" />

    <!-- Silky Northern-Lights Aurora Ribbon at Top-Center -->
    <div class="aab-aurora-ribbon absolute pointer-events-none" />

    <!-- Soft Ambient Mesh Orbs -->
    <div class="aab-orb aab-orb-sky pointer-events-none" />
    <div class="aab-orb aab-orb-violet pointer-events-none" />
    <div class="aab-orb aab-orb-warm pointer-events-none" />

    <!-- Luminous Micro Dot Matrix + Cursor Glow + Shooting Stars -->
    <canvas ref="canvasRef" class="w-full h-full block relative z-[2]" />

    <!-- Subtle edge vignette for razor-sharp center readability -->
    <div class="aab-vignette absolute inset-0 pointer-events-none z-[3]" />
  </div>
</template>

<style scoped>
.aab-base {
  background-color: #f6f8fd;
  background-image:
    radial-gradient(ellipse 85% 55% at 50% -12%, rgba(112, 69, 245, 0.13), transparent 64%),
    radial-gradient(circle at 12% 20%, rgba(14, 165, 233, 0.11), transparent 46%),
    radial-gradient(circle at 88% 18%, rgba(139, 92, 246, 0.11), transparent 46%),
    radial-gradient(circle at 50% 100%, rgba(56, 189, 248, 0.07), transparent 50%),
    linear-gradient(180deg, #f8faff 0%, #eef2fb 100%);
}

:global(.dark) .aab-base {
  background-color: #0b0d13;
  background-image:
    radial-gradient(ellipse 85% 58% at 50% -10%, rgba(112, 69, 245, 0.22), transparent 64%),
    radial-gradient(circle at 12% 22%, rgba(14, 165, 233, 0.15), transparent 46%),
    radial-gradient(circle at 88% 22%, rgba(249, 115, 22, 0.10), transparent 44%),
    radial-gradient(circle at 50% 100%, rgba(79, 70, 229, 0.13), transparent 54%),
    linear-gradient(180deg, #0d1018 0%, #0a0c12 58%, #08090e 100%);
}

/* Silky Aurora Curtain behind top logo */
.aab-aurora-ribbon {
  top: -22vh;
  left: 50%;
  width: min(980px, 120vw);
  height: 54vh;
  transform: translateX(-50%) rotate(-3deg);
  border-radius: 9999px;
  background: conic-gradient(
    from 200deg at 50% 50%,
    rgba(14, 165, 233, 0.20) 0deg,
    rgba(112, 69, 245, 0.24) 115deg,
    rgba(56, 189, 248, 0.18) 235deg,
    rgba(14, 165, 233, 0.20) 360deg
  );
  filter: blur(78px);
  opacity: 0.72;
  animation: aabAuroraDrift 14s ease-in-out infinite alternate;
}

:global(.dark) .aab-aurora-ribbon {
  background: conic-gradient(
    from 200deg at 50% 50%,
    rgba(56, 189, 248, 0.26) 0deg,
    rgba(112, 69, 245, 0.30) 110deg,
    rgba(168, 85, 247, 0.20) 210deg,
    rgba(249, 115, 22, 0.10) 290deg,
    rgba(56, 189, 248, 0.26) 360deg
  );
  opacity: 0.85;
}

/* Flowing Ambient Orbs */
.aab-orb {
  position: absolute;
  border-radius: 9999px;
  filter: blur(92px);
  opacity: 0.36;
  will-change: transform;
  pointer-events: none;
}

:global(.dark) .aab-orb {
  opacity: 0.48;
}

.aab-orb-sky {
  width: 34vw;
  height: 34vw;
  min-width: 280px;
  min-height: 280px;
  left: -8vw;
  top: 10vh;
  background: radial-gradient(circle, rgba(14, 165, 233, 0.30), rgba(45, 212, 191, 0.12) 48%, transparent 72%);
  animation: aabFloatA 26s ease-in-out infinite alternate;
}

.aab-orb-violet {
  width: 36vw;
  height: 36vw;
  min-width: 300px;
  min-height: 300px;
  right: -9vw;
  top: 8vh;
  background: radial-gradient(circle, rgba(112, 69, 245, 0.32), rgba(168, 85, 247, 0.14) 50%, transparent 72%);
  animation: aabFloatB 30s ease-in-out infinite alternate;
}

.aab-orb-warm {
  width: 32vw;
  height: 32vw;
  min-width: 260px;
  min-height: 260px;
  left: 28vw;
  bottom: -14vw;
  background: radial-gradient(circle, rgba(249, 115, 22, 0.18), rgba(112, 69, 245, 0.12) 52%, transparent 72%);
  animation: aabFloatC 28s ease-in-out infinite alternate;
}

/* Soft edge vignette */
.aab-vignette {
  background: radial-gradient(ellipse 84% 80% at 50% 48%, transparent 54%, rgba(15, 23, 42, 0.06) 100%);
}

:global(.dark) .aab-vignette {
  background: radial-gradient(ellipse 84% 80% at 50% 48%, transparent 48%, rgba(4, 6, 11, 0.58) 100%);
}

@keyframes aabAuroraDrift {
  0% { transform: translateX(-50%) rotate(-4deg) scale(0.97); opacity: 0.72; }
  50% { transform: translateX(-48%) rotate(2deg) scale(1.04); opacity: 0.9; }
  100% { transform: translateX(-52%) rotate(-2deg) scale(1.01); opacity: 0.78; }
}

@keyframes aabFloatA {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to { transform: translate3d(5vw, 4vh, 0) scale(1.1); }
}

@keyframes aabFloatB {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to { transform: translate3d(-5vw, 5vh, 0) scale(1.08); }
}

@keyframes aabFloatC {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to { transform: translate3d(4vw, -5vh, 0) scale(1.12); }
}

@media (prefers-reduced-motion: reduce) {
  .aab-aurora-ribbon,
  .aab-orb {
    animation: none !important;
  }
}
</style>
