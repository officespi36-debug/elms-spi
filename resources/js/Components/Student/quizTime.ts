import { onUnmounted, ref } from 'vue'

/** 9:05 or 1:09:05 */
export const clock = (seconds: number) => {
  const pad = (n: number) => String(n).padStart(2, '0')
  const minutes = Math.floor(seconds / 60)
  return seconds >= 3600 ? `${Math.floor(minutes / 60)}:${pad(minutes % 60)}:${pad(seconds % 60)}` : `${minutes}:${pad(seconds % 60)}`
}

/** "2 days 3 hours", and a running clock during the last day. */
export const until = (seconds: number, km: boolean) => {
  if (seconds < 86400) return clock(seconds)
  const days = Math.floor(seconds / 86400)
  const hours = Math.floor((seconds % 86400) / 3600)
  return km ? `${days} ថ្ងៃ${hours ? ` ${hours} ម៉ោង` : ''}` : `${days} ${days === 1 ? 'day' : 'days'}${hours ? ` ${hours} h` : ''}`
}

/** Whole seconds since the page got its numbers. It does not read the device's clock, which may be wrong. */
export function useElapsed() {
  const elapsed = ref(0)
  let start = performance.now()
  const timer = setInterval(() => { elapsed.value = Math.floor((performance.now() - start) / 1000) }, 500)
  onUnmounted(() => clearInterval(timer))
  return { elapsed, restart: () => { start = performance.now(); elapsed.value = 0 } }
}
