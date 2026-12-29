// Runs C and simple C++ with an interpreter written in JavaScript. The program cannot reach the page or the network.
import launcher from 'JSCPP/lib/launcher'
import { createOutput } from './output'
import { TRACE_LIMIT } from './trace'
import { fromRunnableC, toRunnableC } from './cSource'

const { run, includes } = (launcher as any).default ?? launcher

// The program one line at a time, with its variables, for the simulator (see trace.ts).
function trace(code: string, input: string) {
  const steps: unknown[] = []
  let output = ''
  let end = 'done'
  let error = ''
  try {
    const program = run.call({ includes }, toRunnableC(code), input, { stdio: { write: (text: string) => { output += fromRunnableC(text) } }, unsigned_overflow: 'warn', debug: true })
    // A loop written on one line goes back inside that line; that is a new step too.
    program.setCondition('goesBack', (last: any, next: any) => last?.sLine === next.sLine && next.sOffset < last.sOffset)
    program.enableCondition('goesBack')
    const note = (line: number) => {
      // Functions have no type here. NaN is a number that has no value yet.
      const names = program.variable()
        .filter((row: any) => row.type && !row.name.startsWith('__'))
        .map((row: any) => [row.name, fromRunnableC(String(row.value)).replace(/\bNaN\b/g, '?').slice(0, 120)])
      const step = [line, '', names.slice(0, 14), output.length]
      if (JSON.stringify(step) !== JSON.stringify(steps.at(-1))) steps.push(step)
    }
    while (program.continue() === false) {
      if (steps.length >= TRACE_LIMIT) { end = 'limit'; break }
      const node = program.nextNode()
      if (node?.sLine > 0) note(node.sLine)
    }
    if (end === 'done') steps.push([0, '', (steps.at(-1) as any)?.[2] ?? [], output.length])
  } catch (problem: any) {
    end = 'error'
    error = String(problem?.message ?? problem)
  }
  return JSON.stringify({ steps, output: output.slice(0, 4000), end, error })
}

self.onmessage = ({ data }: MessageEvent<{ code: string; input: string; trace?: boolean }>) => {
  const output = createOutput(message => self.postMessage(message))
  try {
    if (data.trace) {
      output.write(trace(data.code, data.input))
      return output.end(0)
    }
    const code = run.call({ includes }, toRunnableC(data.code), data.input, {
      stdio: { write: (text: string) => output.write(fromRunnableC(text)) },
      unsigned_overflow: 'warn',
    })
    output.end(code ?? 0)
  } catch (error: any) {
    output.write(`${fromRunnableC(String(error?.message ?? error))}\n`, true)
    output.end(1)
  }
}
self.postMessage({ type: 'ready' })
