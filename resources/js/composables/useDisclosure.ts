import { onBeforeUnmount, onMounted, ref } from 'vue'

// Open state of a dropdown. Put `root` on the element holding both the trigger and the panel:
// a press outside it closes the panel, and so does Escape, which also returns focus to the trigger.
export function useDisclosure() {
  const open = ref(false)
  const root = ref<HTMLElement | null>(null)

  const onPointerDown = (e: PointerEvent) => {
    if (open.value && !root.value?.contains(e.target as Node)) open.value = false
  }
  const onKeydown = (e: KeyboardEvent) => {
    if (!open.value || e.key !== 'Escape') return
    open.value = false
    root.value?.querySelector<HTMLElement>('[aria-expanded]')?.focus()
  }
  onMounted(() => {
    document.addEventListener('pointerdown', onPointerDown, true)
    document.addEventListener('keydown', onKeydown)
  })
  onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onPointerDown, true)
    document.removeEventListener('keydown', onKeydown)
  })

  return { open, root }
}
