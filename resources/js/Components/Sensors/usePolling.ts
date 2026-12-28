import { onBeforeUnmount, onMounted, ref } from 'vue'

/** Asks again and again while the page is in view; "every" may change between two questions. */
export function usePolling(ask: () => Promise<void>, every: () => number) {
  const now = ref(Date.now())
  let timer = 0
  let gone = false
  const next = () => { window.clearTimeout(timer); if (!gone) timer = window.setTimeout(turn, every()) }
  const turn = async () => {
    if (!document.hidden) { try { await ask() } catch { /* the next turn tries again */ } now.value = Date.now() }
    next()
  }
  const seen = () => { if (!document.hidden) void turn() }
  onMounted(() => { document.addEventListener('visibilitychange', seen); next() })
  onBeforeUnmount(() => { gone = true; window.clearTimeout(timer); document.removeEventListener('visibilitychange', seen) })
  return { now, again: next }
}
