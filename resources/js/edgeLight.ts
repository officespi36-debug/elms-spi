// Clickable cards (.edge-light in app.css) get a light on their edge that follows the pointer.
// One listener for the whole page; it only tells the card under the pointer where that pointer is.
let started = false

export const startEdgeLight = () => {
  if (started || typeof window === 'undefined' || !window.matchMedia('(hover: hover)').matches) return
  started = true
  let frame = 0
  let last: PointerEvent | null = null
  document.addEventListener('pointermove', (event) => {
    last = event
    if (frame) return
    frame = requestAnimationFrame(() => {
      frame = 0
      const card = (last?.target as Element | null)?.closest?.<HTMLElement>('.edge-light')
      if (!card || !last) return
      const box = card.getBoundingClientRect()
      card.style.setProperty('--edge-x', `${Math.round(last.clientX - box.left)}px`)
      card.style.setProperty('--edge-y', `${Math.round(last.clientY - box.top)}px`)
    })
  }, { passive: true })
}
