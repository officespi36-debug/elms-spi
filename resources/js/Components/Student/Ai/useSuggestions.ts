import { computed, onBeforeUnmount, ref, watch, type Ref } from 'vue'
import { request } from '@/lab/api'

// The grey words in the question box, taken with Tab: the next question after an answer, or the rest of the one being typed.
// Questions already known answer at once; the AI is asked only when none fits and the student pauses.
export const useSuggestions = (words: Ref<string>, known: () => string[], body: () => { lang: string; mode: string; conversation: number | null }, on: () => boolean) => {
  const next = ref<string[]>([])
  const rest = ref('')
  const hidden = ref(false)
  let timer = 0
  let turn = 0
  const same = (text: string) => text.toLocaleLowerCase()

  watch(words, typed => {
    window.clearTimeout(timer)
    turn++
    hidden.value = false
    // Typing the offered letters keeps the offer.
    const text = typed.trimStart()
    rest.value = ''
    if (!on() || text.trim().length < 2 || text.includes('\n')) return
    const found = [...next.value, ...known()].find(row => row.length > text.length && same(row).startsWith(same(text)))
    if (found) { rest.value = found.slice(text.length); return }
    if (text.trim().length < 6 || text.length > 300 || /[?？។!]\s*$/.test(text)) return
    const mine = turn
    timer = window.setTimeout(async () => {
      try {
        const done = await request<{ rest: string }>('/student/ai/finish', 'POST', { text, ...body() })
        if (mine === turn) rest.value = done.rest
      } catch { /* An offer that does not come is not a problem to show. */ }
    }, 700)
  })
  onBeforeUnmount(() => window.clearTimeout(timer))

  const ghost = computed(() => (!on() || hidden.value ? '' : words.value ? rest.value : next.value[0] ?? ''))
  const take = () => { if (!ghost.value) return false; words.value = (words.value + ghost.value).slice(0, 1000); return true }
  const hide = () => { if (!ghost.value) return false; hidden.value = true; return true }

  // After an answer: what to ask next.
  let asked = 0
  const loadNext = async (conversation: number, lang: string) => {
    const mine = ++asked
    next.value = []
    if (!on()) return
    try {
      const done = await request<{ questions: string[] }>(`/student/ai/conversations/${conversation}/next`, 'POST', { lang })
      if (mine === asked) { next.value = done.questions; if (!words.value) hidden.value = false }
    } catch { /* Same as above. */ }
  }
  const clearNext = () => { asked++; next.value = [] }

  return { next, ghost, take, hide, loadNext, clearNext }
}
