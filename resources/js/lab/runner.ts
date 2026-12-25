import { createSandboxWorker } from './sandbox'

export type LabLanguage = 'python' | 'c' | 'php' | 'javascript' | 'sql'

interface LabWorker {
  postMessage(message: unknown): void
  addEventListener(type: 'message', listener: (event: MessageEvent) => void): void
  terminate(): void
}
export type RunEnd = { reason: 'exit'; code: number; ms: number } | { reason: 'timeout' | 'stopped' | 'load-failed' }

const RUN_LIMIT_MS = 10_000
const LOAD_LIMIT_MS = 90_000 // the first use downloads the language, up to about 10 MB

// Runs one program at a time. The worker is kept for the next run of the same language; a program that
// does not end is stopped together with its worker.
export class CodeRunner {
  private worker: LabWorker | null = null
  private language: LabLanguage | null = null
  private ready: Promise<boolean> = Promise.resolve(false)
  private settleReady: (ok: boolean) => void = () => {}
  private onOutput: (text: string, error: boolean) => void = () => {}
  private finish: ((end: RunEnd) => void) | null = null

  get running() {
    return this.finish !== null
  }

  async run(language: LabLanguage, code: string, input: string, onOutput: (text: string, error: boolean) => void): Promise<RunEnd> {
    if (this.running) this.stop()
    this.onOutput = onOutput
    let startedAt = performance.now()
    const end = new Promise<RunEnd>(resolve => { this.finish = resolve })

    this.open(language)
    let timer = window.setTimeout(() => this.abort('load-failed'), LOAD_LIMIT_MS)
    const current = this.worker
    void this.ready.then(ok => {
      if (this.worker !== current || !this.finish) return
      window.clearTimeout(timer)
      if (!ok) return this.abort('load-failed')
      startedAt = performance.now()
      timer = window.setTimeout(() => this.abort('timeout'), RUN_LIMIT_MS)
      current?.postMessage({ code, input })
    })

    const result = await end
    window.clearTimeout(timer)
    // PHP keeps functions and classes between runs, and JavaScript keeps timers, so these start afresh.
    if (language === 'php' || language === 'javascript') this.close()
    return result.reason === 'exit' ? { ...result, ms: Math.round(performance.now() - startedAt) } : result
  }

  stop() {
    this.abort('stopped')
  }

  dispose() {
    this.stop()
    this.close()
  }

  private abort(reason: 'timeout' | 'stopped' | 'load-failed') {
    if (!this.finish) return
    this.close()
    this.end({ reason })
  }

  private end(result: RunEnd) {
    const finish = this.finish
    this.finish = null
    finish?.(result)
  }

  private open(language: LabLanguage) {
    if (this.worker && this.language === language) return
    this.close()
    this.language = language
    this.ready = new Promise(resolve => { this.settleReady = resolve })
    const worker: LabWorker = language === 'c'
      ? new Worker(new URL('./c.worker.ts', import.meta.url), { type: 'module' })
      : createSandboxWorker(language)
    this.worker = worker
    worker.addEventListener('message', ({ data }) => {
      if (this.worker !== worker) return
      if (data?.type === 'ready') this.settleReady(true)
      else if (data?.type === 'failed') {
        this.settleReady(false)
        this.abort('load-failed')
      } else if (data?.type === 'output') this.onOutput(String(data.text), Boolean(data.error))
      else if (data?.type === 'exit') this.end({ reason: 'exit', code: Number(data.code), ms: 0 })
    })
  }

  private close() {
    this.worker?.terminate()
    this.worker = null
    this.language = null
  }
}
