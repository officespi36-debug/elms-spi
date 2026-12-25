export type WorkerMessage =
  | { type: 'ready' }
  | { type: 'output'; text: string; error: boolean }
  | { type: 'exit'; code: number }

// Collects what a program prints and sends it in batches. An endless loop that prints is cut off at the limit.
// sandbox.ts also puts this function into its workers as text, so it must not use anything outside itself.
export function createOutput(post: (message: WorkerMessage) => void) {
  const LIMIT = 200_000
  let sent = 0
  let sentAt = 0
  let buffer = ''
  let bufferIsError = false
  const flush = () => {
    if (buffer) post({ type: 'output', text: buffer, error: bufferIsError })
    buffer = ''
    sentAt = Date.now()
  }
  return {
    write(text: string, error = false) {
      if (sent >= LIMIT) return
      if (error !== bufferIsError) {
        flush()
        bufferIsError = error
      }
      const part = text.slice(0, LIMIT - sent)
      sent += part.length
      buffer += part
      if (sent >= LIMIT) buffer += '\n[Output is too long; the rest is not shown.]\n'
      if (sent >= LIMIT || buffer.length > 8192 || Date.now() - sentAt > 60) flush()
    },
    end(code: number) {
      flush()
      post({ type: 'exit', code })
    },
  }
}
