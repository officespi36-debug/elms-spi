import { computed, onBeforeUnmount, ref } from 'vue'
import { ownWords, read, send } from '@/lab/api'
import { isKm, t } from '@/Components/Student/Lab/work'

/** Something the server did before it writes: look at a page, search, read, paint. */
export interface Step { key: string; words?: string[]; count?: number }
type Event<T> = ({ type: 'step' } & Step) | { type: 'start'; looked: number | null } | { type: 'again' } | { type: 'text'; text: string } | { type: 'done'; data: T } | { type: 'error'; status: number; data: { message?: string; error_code?: string } }
export class AnswerError extends Error { constructor(message: string, public kind: 'failed' | 'stopped' | 'lost' | 'spent' | 'soon' = 'failed') { super(message) } }

/** Asks a question and hands over the answer while it is written. Some answers still come in one piece. */
export const askStream = async <T>(url: string, body: Record<string, unknown>, onStart: (looked: number | null) => void, onText: (text: string) => void, onAgain: () => void, onStep: (step: Step) => void = () => {}): Promise<T> => {
  const response = await send(url, 'POST', { ...body, stream: true })
  if (response.status === 422 && (await response.clone().json().catch(() => null))?.error_code === 'coming_soon') throw new AnswerError('', 'soon')
  if (!response.ok || !response.body || !response.headers.get('Content-Type')?.startsWith('text/event-stream')) return read<T>(response)
  const reader = response.body.getReader()
  const decoder = new TextDecoder()
  let left = ''
  const lost = () => new AnswerError(t('ការតភ្ជាប់ដាច់ពេលកំពុងសរសេរ។ ចម្លើយអាចរក្សាទុករួចហើយ។', 'The connection was lost while writing. The answer may already be saved.'), 'lost')
  for (;;) {
    const { done, value } = await reader.read().catch(() => { throw lost() })
    if (done) throw lost()
    left += decoder.decode(value, { stream: true })
    let end: number
    while ((end = left.indexOf('\n\n')) >= 0) {
      const line = left.slice(0, end)
      left = left.slice(end + 2)
      if (!line.startsWith('data: ')) continue
      const event = JSON.parse(line.slice(6)) as Event<T>
      if (event.type === 'text') onText(event.text)
      else if (event.type === 'step') onStep(event)
      else if (event.type === 'start') onStart(event.looked)
      else if (event.type === 'again') onAgain()
      else if (event.type === 'done') return event.data
      else if (event.type === 'error') throw new AnswerError(ownWords(event.data.message || t('មានបញ្ហា សូមសាកល្បងម្ដងទៀត។', 'Something went wrong. Try again.'), isKm()), event.data.error_code === 'stopped' ? 'stopped' : event.data.error_code === 'coming_soon' ? 'soon' : ['school_quota', 'tool_quota'].includes(event.data.error_code ?? '') ? 'spent' : 'failed')
    }
  }
}

// A Khmer letter with its vowels and subscripts is never shown half.
const JOINS = /[\u17b4-\u17d3\u17dd\u200b-\u200d\u0300-\u036f\ufe0f\udc00-\udfff]/
/** Shows text at an even pace, whatever size the pieces come in. */
export const useTyping = () => {
  const text = ref('')
  const shown = ref(0)
  let timer = 0
  let ended: (() => void) | null = null
  const stop = () => { window.clearInterval(timer); timer = 0 }
  const step = () => {
    const rest = text.value.length - shown.value
    if (rest > 0) {
      // Faster the further it is behind; all at once in a tab nobody looks at.
      let to = document.hidden ? text.value.length : Math.min(text.value.length, shown.value + 2 + Math.ceil(rest / 14))
      while (to < text.value.length && (JOINS.test(text.value[to]) || text.value[to - 1] === '\u17d2')) to++
      shown.value = to
    }
    if (shown.value >= text.value.length) { stop(); ended?.(); ended = null }
  }
  const add = (more: string) => { text.value += more; if (!timer) timer = window.setInterval(step, 45) }
  const reset = () => { stop(); text.value = ''; shown.value = 0; ended = null }
  /** Resolves when everything is on the screen. */
  const finish = () => new Promise<void>(resolve => { if (shown.value >= text.value.length) resolve(); else ended = resolve })
  onBeforeUnmount(stop)
  return { typed: computed(() => text.value.slice(0, shown.value)), add, reset, finish, any: computed(() => text.value !== '') }
}
