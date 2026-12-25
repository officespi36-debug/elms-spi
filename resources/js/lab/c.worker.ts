// Runs C and simple C++ with an interpreter written in JavaScript. The program cannot reach the page or the network.
import launcher from 'JSCPP/lib/launcher'
import { createOutput } from './output'

const { run, includes } = (launcher as any).default ?? launcher

self.onmessage = ({ data }: MessageEvent<{ code: string; input: string }>) => {
  const output = createOutput(message => self.postMessage(message))
  try {
    const code = run.call({ includes }, data.code, data.input, {
      stdio: { write: (text: string) => output.write(text) },
      unsigned_overflow: 'warn',
    })
    output.end(code ?? 0)
  } catch (error: any) {
    output.write(`${error?.message ?? error}\n`, true)
    output.end(1)
  }
}
self.postMessage({ type: 'ready' })
