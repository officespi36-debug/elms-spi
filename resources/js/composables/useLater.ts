import { computed, ref, watch } from 'vue'

/** A list that arrives after the page itself. The last known one stays while a newer one is on its way. */
export function useLater<T>(read: () => T[] | undefined) {
  const last = ref<T[] | undefined>(read())
  watch(read, value => { if (value) last.value = value })
  return { rows: computed(() => (last.value ?? []) as T[]), waiting: computed(() => last.value === undefined) }
}
