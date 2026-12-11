<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

const containerRef = ref<HTMLDivElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)

let animationFrameId: number | null = null
let isAnimating = false
let width = 0
let height = 0
let dpr = 1

// Dark Mode State
let isDark = true
let themeObserver: MutationObserver | null = null

const updateTheme = () => {
  if (typeof document !== 'undefined') {
    isDark = document.documentElement.classList.contains('dark')
  }
}

// Simple static grid dots - no animation, no colors, no interaction
interface SimpleDot {
  x: number
  y: number
  radius: number
  alpha: number
}

let dots: SimpleDot[] = []
let canvasContext: CanvasRenderingContext2D | null = null

const spacing = 32 // Larger spacing for cleaner look

const buildGrid = () => {
  dots = []
  const cols = Math.ceil(width / spacing) + 1
  const rows = Math.ceil(height / spacing) + 1
  const offsetX = (width % spacing) / 2
  const offsetY = (height % spacing) / 2

  for (let r = 0; r < rows; r++) {
    const y = r * spacing + offsetY
    for (let c = 0; c < cols; c++) {
      const x = c * spacing + offsetX

      // Extremely subtle dots - nearly invisible, just a texture hint
      const isDarkMode = isDark
      const alpha = isDarkMode ? 0.02 : 0.015
      const radius = isDarkMode ? 0.3 : 0.2

      dots.push({ x, y, radius, alpha })
    }
  }
}

const resize = () => {
  if (!containerRef.value || !canvasRef.value) return
  width = containerRef.value.clientWidth || window.innerWidth
  height = containerRef.value.clientHeight || window.innerHeight
  dpr = Math.min(window.devicePixelRatio || 1, 2)

  canvasRef.value.width = width * dpr
  canvasRef.value.height = height * dpr
  canvasRef.value.style.width = `${width}px`
  canvasRef.value.style.height = `${height}px`

  buildGrid()
}

// Single render - no animation loop needed for static background
const render = () => {
  if (!canvasRef.value) return

  const ctx = canvasContext
  if (!ctx) return

  ctx.save()
  ctx.scale(dpr, dpr)
  ctx.clearRect(0, 0, width, height)

  // Draw simple dots
  for (const dot of dots) {
    ctx.beginPath()
    ctx.arc(dot.x, dot.y, dot.radius, 0, Math.PI * 2)

    if (isDark) {
      ctx.fillStyle = `rgba(255, 255, 255, ${dot.alpha})`
    } else {
      ctx.fillStyle = `rgba(100, 116, 139, ${dot.alpha})` // slate-500
    }
    ctx.fill()
  }

  ctx.restore()
}

const startAnimation = () => {
  if (isAnimating) return
  isAnimating = true
  render() // Render once, no loop
}

const stopAnimation = () => {
  if (animationFrameId !== null) {
    cancelAnimationFrame(animationFrameId)
    animationFrameId = null
  }
  isAnimating = false
}

const handleVisibilityChange = () => {
  // No-op for static background
}

onMounted(() => {
  updateTheme()
  resize()
  canvasContext = canvasRef.value?.getContext('2d', { alpha: true }) || null

  themeObserver = new MutationObserver(() => {
    updateTheme()
    buildGrid()
    render()
  })
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })

  window.addEventListener('resize', resize, { passive: true })
  document.addEventListener('visibilitychange', handleVisibilityChange)

  startAnimation()
})

onUnmounted(() => {
  stopAnimation()
  canvasContext = null
  if (themeObserver) {
    themeObserver.disconnect()
    themeObserver = null
  }
  window.removeEventListener('resize', resize)
  document.removeEventListener('visibilitychange', handleVisibilityChange)
})
</script>

<template>
  <div ref="containerRef" class="absolute inset-0 w-full h-full pointer-events-none z-0 overflow-hidden select-none bg-transparent">
    <canvas ref="canvasRef" class="w-full h-full block"></canvas>
  </div>
</template>