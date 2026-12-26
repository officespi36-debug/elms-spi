import { nextTick, onUnmounted, watch, type Ref } from 'vue'

// Keyboard behaviour of a dialog: Escape closes it, Tab stays inside, the page behind does not
// scroll, and focus returns to where it was.
export function useDialog(isOpen: Ref<boolean>, panel: Ref<HTMLElement | null>, close: () => void) {
  let before: HTMLElement | null = null
  let overflow = ''

  const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') return close()
    if (e.key !== 'Tab' || !panel.value) return
    const items = Array.from(panel.value.querySelectorAll<HTMLElement>('a[href], button:not(:disabled), input:not(:disabled)')).filter(el => el.offsetParent)
    const edge = e.shiftKey ? items[0] : items[items.length - 1]
    if (items.length && (document.activeElement === edge || !panel.value.contains(document.activeElement))) {
      e.preventDefault()
      ;(e.shiftKey ? items[items.length - 1] : items[0]).focus()
    }
  }
  const release = () => {
    window.removeEventListener('keydown', onKeydown)
    document.body.style.overflow = overflow
  }

  watch(isOpen, async open => {
    if (!open) {
      release()
      before?.focus()
      return
    }
    before = document.activeElement as HTMLElement | null
    overflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', onKeydown)
    await nextTick()
    const first = panel.value?.querySelector<HTMLElement>('[data-autofocus]') ?? panel.value
    first?.focus()
  })
  onUnmounted(() => { if (isOpen.value) release() })
}
