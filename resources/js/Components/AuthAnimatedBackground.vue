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

type Zone = 'sky' | 'purple' | 'amber' | 'white'

interface Dot {
  x: number
  y: number
  phase: number
  speed: number
  star: boolean
  zone: Zone
  jitter: number
}

interface GridBeam {
  axis: 'h' | 'v'
  linePos: number
  pos: number
  dir: 1 | -1
  speed: number
  length: number
  color: [number, number, number]
  alpha: number
  cooldown: number
}

interface Particle {
  x: number
  y: number
  vx: number
  vy: number
  size: number
  phase: number
  speed: number
  color: [number, number, number]
}

let dots: Dot[] = []
let beams: GridBeam[] = []
let particles: Particle[] = []

const GRID_STEP = 48
const DOT_SPACING = 36
const FRAME_MS = 1000 / 36

const updateTheme = () => {
  isDark = document.documentElement.classList.contains('dark')
}

const pickBeamColor = (): [number, number, number] => {
  const palette: [number, number, number][] = isDark
    ? [
        [56, 189, 248],  // sky-400
        [112, 69, 245],  // SPILMS purple
        [168, 85, 247],  // violet-500
        [249, 115, 22],  // orange-500 (matches Login border-beam)
        [52, 211, 153],  // emerald-400
      ]
    : [
        [37, 99, 235],   // blue-600
        [112, 69, 245],  // SPILMS purple
        [14, 165, 233],  // sky-500
        [99, 102, 241],  // indigo-500
      ]
  return palette[Math.floor(Math.random() * palette.length)]
}

const spawnBeam = (initial = false): GridBeam => {
  const axis: 'h' | 'v' = Math.random() < 0.5 ? 'h' : 'v'
  const dir: 1 | -1 = Math.random() < 0.5 ? 1 : -1
  const maxLines = axis === 'h'
    ? Math.max(2, Math.floor(height / GRID_STEP))
    : Math.max(2, Math.floor(width / GRID_STEP))
  const lineIndex = Math.max(1, Math.floor(Math.random() * maxLines))
  const linePos = lineIndex * GRID_STEP
  const length = 110 + Math.random() * 140
  const span = axis === 'h' ? width : height
  const startPos = initial
    ? Math.random() * span
    : (dir === 1 ? -length : span + length)

  return {
    axis,
    linePos,
    pos: startPos,
    dir,
    speed: 120 + Math.random() * 135,
    length,
    color: pickBeamColor(),
    alpha: isDark ? (0.42 + Math.random() * 0.32) : (0.28 + Math.random() * 0.22),
    cooldown: initial ? Math.random() * 1.6 : 0.4 + Math.random() * 2.2,
  }
}

const buildScene = () => {
  dots = []
  const cols = Math.ceil(width / DOT_SPACING) + 1
  const rows = Math.ceil(height / DOT_SPACING) + 1
  const ox = (width % DOT_SPACING) / 2
  const oy = (height % DOT_SPACING) / 2

  for (let r = 0; r < rows; r++) {
    for (let c = 0; c < cols; c++) {
      const x = c * DOT_SPACING + ox
      const y = r * DOT_SPACING + oy
      const nx = width ? x / width : 0.5
      const ny = height ? y / height : 0.5
      const dTopCentre = Math.hypot((nx - 0.5) * 1.5, ny - 0.1)
      let zone: Zone = 'white'
      if (dTopCentre < 0.38) zone = 'white'
      else if (nx < 0.36) zone = 'sky'
      else if (nx > 0.64) zone = 'amber'
      else zone = 'purple'

      dots.push({
        x,
        y,
        phase: Math.random() * Math.PI * 2,
        speed: 0.5 + Math.random() * 1.1,
        star: Math.random() < 0.06,
        zone,
        jitter: 0.8 + Math.random() * 0.45,
      })
    }
  }

  // Shooting grid beams
  const beamCount = width < 640 ? 4 : 7
  beams = Array.from({ length: beamCount }, () => spawnBeam(true))

  // Floating luminous motes
  const particleCount = width < 640 ? 16 : 28
  particles = Array.from({ length: particleCount }, () => ({
    x: Math.random() * width,
    y: Math.random() * height,
    vx: (Math.random() - 0.5) * 8,
    vy: -(6 + Math.random() * 14),
    size: 1 + Math.random() * 1.8,
    phase: Math.random() * Math.PI * 2,
    speed: 0.9 + Math.random() * 1.4,
    color: pickBeamColor(),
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
  buildScene()
  if (reducedMotion) draw(performance.now(), 0)
}

const zoneColor = (zone: Zone): [number, number, number] => {
  if (!isDark) {
    switch (zone) {
      case 'sky': return [37, 99, 235]
      case 'amber': return [112, 69, 245]
      case 'purple': return [99, 102, 241]
      default: return [59, 130, 246]
    }
  }
  switch (zone) {
    case 'sky': return [56, 189, 248]
    case 'amber': return [251, 146, 60]
    case 'purple': return [167, 139, 250]
    default: return [226, 232, 240]
  }
}

const draw = (now: number, dt: number) => {
  if (!ctx || !width || !height) return
  const t = now / 1000

  mouse.x += (mouse.tx - mouse.x) * 0.14
  mouse.y += (mouse.ty - mouse.y) * 0.14

  ctx.save()
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  ctx.clearRect(0, 0, width, height)

  const calmCx = 0.5
  const calmCy = 0.56

  // 1. Interactive cursor spotlight glow
  if (mouse.active) {
    const mg = ctx.createRadialGradient(mouse.x, mouse.y, 0, mouse.x, mouse.y, 260)
    if (isDark) {
      mg.addColorStop(0, 'rgba(112, 69, 245, 0.14)')
      mg.addColorStop(0.45, 'rgba(56, 189, 248, 0.06)')
      mg.addColorStop(1, 'rgba(56, 189, 248, 0)')
    } else {
      mg.addColorStop(0, 'rgba(112, 69, 245, 0.08)')
      mg.addColorStop(0.5, 'rgba(37, 99, 235, 0.04)')
      mg.addColorStop(1, 'rgba(37, 99, 235, 0)')
    }
    ctx.fillStyle = mg
    ctx.fillRect(0, 0, width, height)
  }

  // 2. Shooting light beams along the architectural grid
  if (!reducedMotion) {
    for (let i = 0; i < beams.length; i++) {
      const b = beams[i]
      if (b.cooldown > 0) {
        b.cooldown -= dt
        continue
      }
      b.pos += b.dir * b.speed * dt
      const span = b.axis === 'h' ? width : height
      if ((b.dir === 1 && b.pos - b.length > span) || (b.dir === -1 && b.pos + b.length < 0)) {
        beams[i] = spawnBeam(false)
        continue
      }

      const [r, g, bl] = b.color
      const tailPos = b.pos - b.dir * b.length
      const grad = b.axis === 'h'
        ? ctx.createLinearGradient(tailPos, b.linePos, b.pos, b.linePos)
        : ctx.createLinearGradient(b.linePos, tailPos, b.linePos, b.pos)

      grad.addColorStop(0, `rgba(${r},${g},${bl},0)`)
      grad.addColorStop(0.7, `rgba(${r},${g},${bl},${(b.alpha * 0.45).toFixed(3)})`)
      grad.addColorStop(0.95, `rgba(${r},${g},${bl},${b.alpha.toFixed(3)})`)
      grad.addColorStop(1, isDark ? `rgba(255,255,255,${Math.min(0.95, b.alpha + 0.25).toFixed(3)})` : `rgba(${r},${g},${bl},${Math.min(0.85, b.alpha + 0.2).toFixed(3)})`)

      ctx.beginPath()
      ctx.strokeStyle = grad
      ctx.lineWidth = 1.4
      if (b.axis === 'h') {
        ctx.moveTo(tailPos, b.linePos)
        ctx.lineTo(b.pos, b.linePos)
      } else {
        ctx.moveTo(b.linePos, tailPos)
        ctx.lineTo(b.linePos, b.pos)
      }
      ctx.stroke()

      // Glowing head spark
      ctx.beginPath()
      if (b.axis === 'h') ctx.arc(b.pos, b.linePos, 2.2, 0, Math.PI * 2)
      else ctx.arc(b.linePos, b.pos, 2.2, 0, Math.PI * 2)
      ctx.fillStyle = isDark
        ? `rgba(255,255,255,${Math.min(0.9, b.alpha + 0.2).toFixed(3)})`
        : `rgba(${r},${g},${bl},${b.alpha.toFixed(3)})`
      ctx.fill()
    }
  }

  // 3. Luminous Dot Matrix + Cursor Constellation Links
  const litDots: { x: number; y: number; flare: number }[] = []

  for (const d of dots) {
    const nx = d.x / width
    const ny = d.y / height
    const dTopCentre = Math.hypot((nx - 0.5) * 1.5, ny - 0.14)
    const centreGlow = Math.max(0, 1 - dTopCentre / 0.52)

    const dCalm = Math.hypot((nx - calmCx) * 1.35, (ny - calmCy) * 1.15)
    const calmFactor = Math.min(1, dCalm / 0.42)

    const twinkle = d.star
      ? (0.5 + 0.5 * Math.sin(t * d.speed * 2.4 + d.phase))
      : (0.82 + 0.18 * Math.sin(t * d.speed + d.phase))
    const wave = 0.88 + 0.12 * Math.sin((d.x + d.y) * 0.011 - t * 0.9 + d.phase * 0.3)

    let flare = 0
    if (mouse.active) {
      const md = Math.hypot(d.x - mouse.x, d.y - mouse.y)
      if (md < 185) {
        flare = 1 - md / 185
        flare *= flare
        if (flare > 0.22 && litDots.length < 24) {
          litDots.push({ x: d.x, y: d.y, flare })
        }
      }
    }

    const baseAlpha = isDark ? 0.095 : 0.11
    let alpha = baseAlpha * (0.55 + 0.45 * twinkle) * wave
    alpha += centreGlow * (isDark ? 0.22 : 0.16) * twinkle
    alpha += flare * (isDark ? 0.55 : 0.42)
    alpha *= 0.24 + 0.76 * calmFactor

    let radius = (d.star ? 1.55 : 1.05) * d.jitter
    radius *= 0.85 + centreGlow * 0.55 + flare * 1.15
    radius *= 0.45 + 0.55 * calmFactor

    const [r, g, b] = zoneColor(d.zone)
    ctx.beginPath()
    ctx.arc(d.x, d.y, radius, 0, Math.PI * 2)
    ctx.fillStyle = `rgba(${r},${g},${b},${Math.min(0.92, alpha).toFixed(3)})`
    ctx.fill()
  }

  // Subtle constellation micro-lines near mouse
  if (litDots.length > 1) {
    ctx.lineWidth = 0.75
    for (let i = 0; i < litDots.length; i++) {
      for (let j = i + 1; j < litDots.length; j++) {
        const dist = Math.hypot(litDots[i].x - litDots[j].x, litDots[i].y - litDots[j].y)
        if (dist < 62) {
          const lineAlpha = (1 - dist / 62) * Math.min(litDots[i].flare, litDots[j].flare) * (isDark ? 0.38 : 0.25)
          ctx.beginPath()
          ctx.moveTo(litDots[i].x, litDots[i].y)
          ctx.lineTo(litDots[j].x, litDots[j].y)
          ctx.strokeStyle = isDark
            ? `rgba(125, 211, 252, ${lineAlpha.toFixed(3)})`
            : `rgba(112, 69, 245, ${lineAlpha.toFixed(3)})`
          ctx.stroke()
        }
      }
    }
  }

  // 4. Drifting stardust motes
  for (const p of particles) {
    if (!reducedMotion) {
      p.x += p.vx * dt
      p.y += p.vy * dt
      if (p.y < -10) {
        p.y = height + 10
        p.x = Math.random() * width
      }
      if (p.x < -10) p.x = width + 10
      if (p.x > width + 10) p.x = -10
    }
    const pulse = 0.45 + 0.55 * Math.sin(t * p.speed + p.phase)
    const [r, g, b] = p.color
    ctx.beginPath()
    ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2)
    ctx.fillStyle = `rgba(${r},${g},${b},${(pulse * (isDark ? 0.55 : 0.32)).toFixed(3)})`
    ctx.fill()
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
    <!-- Deep atmospheric gradient base -->
    <div class="aab-base absolute inset-0 pointer-events-none" />

    <!-- Top-center luminous spotlight beam behind logo -->
    <div class="aab-spotlight absolute pointer-events-none" />

    <!-- Flowing multi-color aurora orbs -->
    <div class="aab-orb aab-orb-sky pointer-events-none" />
    <div class="aab-orb aab-orb-purple pointer-events-none" />
    <div class="aab-orb aab-orb-amber pointer-events-none" />

    <!-- Fine architectural grid with soft radial fade -->
    <div class="aab-grid absolute inset-0 pointer-events-none" />

    <!-- Interactive canvas: shooting beams, dot matrix, constellation & stardust -->
    <canvas ref="canvasRef" class="w-full h-full block relative z-[2]" />

    <!-- Soft edge vignette to keep focus on the center card/form -->
    <div class="aab-vignette absolute inset-0 pointer-events-none z-[3]" />
  </div>
</template>

<style scoped>
.aab-base {
  background-color: #f6f8fc;
  background-image:
    radial-gradient(ellipse 80% 55% at 50% -10%, rgba(112, 69, 245, 0.14), transparent 62%),
    radial-gradient(circle at 14% 24%, rgba(14, 165, 233, 0.12), transparent 46%),
    radial-gradient(circle at 86% 20%, rgba(139, 92, 246, 0.12), transparent 46%),
    radial-gradient(circle at 50% 100%, rgba(56, 189, 248, 0.08), transparent 50%),
    linear-gradient(180deg, #f8faff 0%, #eef2fa 100%);
}

:global(.dark) .aab-base {
  background-color: #090b10;
  background-image:
    radial-gradient(ellipse 80% 55% at 50% -8%, rgba(112, 69, 245, 0.24), transparent 62%),
    radial-gradient(circle at 14% 22%, rgba(14, 165, 233, 0.18), transparent 45%),
    radial-gradient(circle at 86% 24%, rgba(249, 115, 22, 0.13), transparent 44%),
    radial-gradient(circle at 50% 96%, rgba(99, 102, 241, 0.14), transparent 52%),
    linear-gradient(180deg, #0b0e16 0%, #090b10 55%, #07080d 100%);
}

/* Top-center Aurora Spotlight Halo */
.aab-spotlight {
  top: -18vh;
  left: 50%;
  width: min(880px, 110vw);
  height: 52vh;
  transform: translateX(-50%);
  border-radius: 9999px;
  background: radial-gradient(
    ellipse at center,
    rgba(56, 189, 248, 0.22) 0%,
    rgba(112, 69, 245, 0.14) 40%,
    transparent 72%
  );
  filter: blur(64px);
  animation: aabPulse 9s ease-in-out infinite alternate;
}

:global(.dark) .aab-spotlight {
  background: radial-gradient(
    ellipse at center,
    rgba(56, 189, 248, 0.28) 0%,
    rgba(112, 69, 245, 0.24) 38%,
    rgba(249, 115, 22, 0.06) 62%,
    transparent 75%
  );
}

/* Architectural Grid */
.aab-grid {
  background-size: 48px 48px;
  background-image:
    linear-gradient(to right, rgba(15, 23, 42, 0.045) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(15, 23, 42, 0.045) 1px, transparent 1px);
  mask-image: radial-gradient(ellipse 78% 72% at 50% 44%, #000 32%, transparent 92%);
  -webkit-mask-image: radial-gradient(ellipse 78% 72% at 50% 44%, #000 32%, transparent 92%);
}

:global(.dark) .aab-grid {
  background-image:
    linear-gradient(to right, rgba(255, 255, 255, 0.045) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
}

/* Flowing Aurora Orbs */
.aab-orb {
  position: absolute;
  border-radius: 9999px;
  filter: blur(88px);
  opacity: 0.42;
  will-change: transform;
  pointer-events: none;
}

:global(.dark) .aab-orb {
  opacity: 0.56;
}

.aab-orb-sky {
  width: 34vw;
  height: 34vw;
  min-width: 280px;
  min-height: 280px;
  left: -8vw;
  top: 8vh;
  background: radial-gradient(circle, rgba(14, 165, 233, 0.34), rgba(45, 212, 191, 0.14) 45%, transparent 72%);
  animation: aabFloatA 24s ease-in-out infinite alternate;
}

.aab-orb-purple {
  width: 38vw;
  height: 38vw;
  min-width: 320px;
  min-height: 320px;
  right: -10vw;
  top: 6vh;
  background: radial-gradient(circle, rgba(112, 69, 245, 0.36), rgba(168, 85, 247, 0.16) 48%, transparent 72%);
  animation: aabFloatB 28s ease-in-out infinite alternate;
}

.aab-orb-amber {
  width: 34vw;
  height: 34vw;
  min-width: 280px;
  min-height: 280px;
  left: 26vw;
  bottom: -14vw;
  background: radial-gradient(circle, rgba(249, 115, 22, 0.22), rgba(112, 69, 245, 0.14) 50%, transparent 72%);
  animation: aabFloatC 26s ease-in-out infinite alternate;
}

/* Vignette for clean center contrast */
.aab-vignette {
  background: radial-gradient(ellipse 82% 78% at 50% 48%, transparent 52%, rgba(15, 23, 42, 0.07) 100%);
}

:global(.dark) .aab-vignette {
  background: radial-gradient(ellipse 82% 78% at 50% 48%, transparent 44%, rgba(3, 5, 10, 0.65) 100%);
}

@keyframes aabPulse {
  from { opacity: 0.75; transform: translateX(-50%) scale(0.96); }
  to { opacity: 1; transform: translateX(-50%) scale(1.08); }
}

@keyframes aabFloatA {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to { transform: translate3d(6vw, 4vh, 0) scale(1.12); }
}

@keyframes aabFloatB {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to { transform: translate3d(-6vw, 5vh, 0) scale(1.1); }
}

@keyframes aabFloatC {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to { transform: translate3d(5vw, -6vh, 0) scale(1.14); }
}

@media (prefers-reduced-motion: reduce) {
  .aab-spotlight,
  .aab-orb {
    animation: none !important;
  }
}
</style>
