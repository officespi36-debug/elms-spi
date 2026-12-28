import { createSandboxWorker } from './sandbox'

export type LabLanguage = 'python' | 'c' | 'php' | 'javascript' | 'sql'

interface LabWorker {
  postMessage(message: unknown): void
  addEventListener(type: 'message', listener: (event: MessageEvent) => void): void
  terminate(): void
}
export type RunEnd = { reason: 'exit'; code: number; ms: number } | { reason: 'timeout' | 'stopped' | 'load-failed' }

const RUN_LIMIT_MS = 10_000
const PACKAGE_RUN_LIMIT_MS = 45_000 // the first import of pandas alone takes many seconds on a slow computer
const LOAD_LIMIT_MS = 300_000 // the first use downloads the language, up to about 10 MB, also on a slow connection
const PACKAGE_LIMIT_MS = 300_000 // Python packages, such as pandas

// Runs one program at a time. The worker is kept for the next run of the same language; a program that
// does not end is stopped together with its worker.
export class CodeRunner {
  /** Called when the language is ready and the program starts. */
  onBegin: () => void = () => {}
  /** Called when the program needs packages that are downloaded first. */
  onDownload: () => void = () => {}
  private worker: LabWorker | null = null
  private language: LabLanguage | null = null
  private ready: Promise<boolean> = Promise.resolve(false)
  private settleReady: (ok: boolean) => void = () => {}
  private onOutput: (text: string, error: boolean) => void = () => {}
  private startedAt = 0
  private timer = 0
  private packages: 'waiting' | 'loading' | 'done' = 'waiting'
  private finish: ((end: RunEnd) => void) | null = null

  get running() {
    return this.finish !== null
  }

  async run(language: LabLanguage, code: string, input: string, onOutput: (text: string, error: boolean) => void, trace = false): Promise<RunEnd> {
    if (this.running) this.stop()
    this.onOutput = onOutput
    this.startedAt = performance.now()
    this.packages = 'waiting'
    const end = new Promise<RunEnd>(resolve => { this.finish = resolve })

    this.open(language)
    this.limit('load-failed', LOAD_LIMIT_MS)
    const current = this.worker
    void this.ready.then(ok => {
      if (this.worker !== current || !this.finish) return
      if (!ok) return this.abort('load-failed')
      this.begin()
      current?.postMessage({ code, input, trace })
    })

    const result = await end
    window.clearTimeout(this.timer)
    // PHP keeps functions and classes between runs, and JavaScript keeps timers, so these start afresh.
    if (language === 'php' || language === 'javascript') this.close()
    return result.reason === 'exit' ? { ...result, ms: Math.round(performance.now() - this.startedAt) } : result
  }

  /** Downloads the language while the student is still reading, so that the first run need not wait. */
  warm(language: LabLanguage) {
    if (!this.running) this.open(language)
  }

  stop() {
    this.abort('stopped')
  }

  dispose() {
    this.stop()
    this.close()
  }

  private limit(reason: 'timeout' | 'load-failed', ms: number) {
    window.clearTimeout(this.timer)
    this.timer = window.setTimeout(() => this.abort(reason), ms)
  }

  private begin(limit = RUN_LIMIT_MS) {
    this.startedAt = performance.now()
    this.limit('timeout', limit)
    this.onBegin()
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
        // Nobody waits for it yet: the next run tries again.
        if (this.finish) this.abort('load-failed')
        else this.close()
      } else if (data?.type === 'loading' && this.finish && this.packages === 'waiting') { // once in a run, so a program cannot win time
        this.packages = 'loading'
        this.onDownload()
        this.limit('load-failed', PACKAGE_LIMIT_MS)
      } else if (data?.type === 'loaded' && this.finish && this.packages === 'loading') {
        this.packages = 'done'
        this.begin(data.added ? PACKAGE_RUN_LIMIT_MS : RUN_LIMIT_MS)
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
