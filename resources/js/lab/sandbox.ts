import { createOutput } from './output'

// Python, SQL, PHP and JavaScript run for real, in a worker inside a sandboxed frame. The frame has no origin of
// its own, so a program cannot read the student's session, the page or the site's storage. Nothing runs on the server.
const PYODIDE = 'https://cdn.jsdelivr.net/pyodide/v0.28.3/full/'
const PHP = 'https://cdn.jsdelivr.net/npm/php-wasm@0.0.8/PhpWorker.mjs'

const SQL_TABLES = `
CREATE TABLE students (id INTEGER PRIMARY KEY, name TEXT, major TEXT, year INTEGER);
CREATE TABLE courses (id INTEGER PRIMARY KEY, title TEXT, credits INTEGER);
CREATE TABLE enrollments (student_id INTEGER REFERENCES students(id), course_id INTEGER REFERENCES courses(id), score REAL);
INSERT INTO students VALUES (1,'Dara','IT',2),(2,'Sophea','IT',3),(3,'Vannak','Tourism',1),(4,'Srey Leak','English',2),(5,'Rithy','Agronomy',4);
INSERT INTO courses VALUES (1,'Database Systems',3),(2,'C Programming',4),(3,'English Writing',2);
INSERT INTO enrollments VALUES (1,1,88),(1,2,74.5),(2,1,93),(2,2,81),(3,3,67),(4,3,95),(5,3,NULL);
`

const PYTHON_START = `
let run
const start = (async () => {
  importScripts('${PYODIDE}pyodide.js')
  const python = await loadPyodide({ indexURL: '${PYODIDE}' })
  const decoder = () => { const d = new TextDecoder(); return bytes => d.decode(bytes, { stream: true }) }
  const connect = (output, input) => {
    const out = decoder(), err = decoder()
    python.setStdout({ write: b => (output.write(out(b)), b.length) })
    python.setStderr({ write: b => (output.write(err(b), true), b.length) })
    const lines = input ? input.replace(/\\n$/, '').split('\\n') : []
    python.setStdin({ stdin: () => lines.shift() })
  }
`

const START: Record<string, string> = {
  python: `${PYTHON_START}
  run = async (code, input, output) => {
    connect(output, input)
    // Downloading pandas and the like does not count as running time.
    self.postMessage({ type: 'loading' })
    const added = await python.loadPackagesFromImports(code, { messageCallback: () => {} })
    self.postMessage({ type: 'loaded', added: added?.length > 0 })
    const names = python.toPy({ __name__: '__main__' })
    try { await python.runPythonAsync(code, { globals: names, filename: 'main.py' }) }
    catch (error) {
      // Only the student's part of the traceback, without the runtime's own files.
      const text = String(error.message)
      const from = text.indexOf('  File "main.py"')
      output.write(from > 0 ? 'Traceback (most recent call last):\\n' + text.slice(from) : text, true)
      return 1
    }
    return 0
  }
})()`,
  sql: `${PYTHON_START}
  await python.loadPackage('sqlite3', { messageCallback: () => {} })
  python.runPython(${JSON.stringify(`
import sqlite3
def run_sql(tables, code):
    db = sqlite3.connect(':memory:')
    db.executescript(tables)
    statement = ''
    def show(sql):
        cursor = db.execute(sql)
        if cursor.description is None:
            print(f'OK ({max(cursor.rowcount, 0)} rows changed)\\n')
            return
        rows = cursor.fetchmany(501)
        names = [d[0] for d in cursor.description]
        cells = [['NULL' if v is None else str(v) for v in r] for r in rows[:500]]
        widths = [max(len(x) for x in column) for column in zip(names, *cells)]
        print(' | '.join(n.ljust(w) for n, w in zip(names, widths)))
        print('-+-'.join('-' * w for w in widths))
        for row in cells:
            print(' | '.join(v.ljust(w) for v, w in zip(row, widths)))
        print(f'({len(cells)} rows' + (', more not shown)' if len(rows) > 500 else ')') + '\\n')
    try:
        for part in code.splitlines(keepends=True):
            for piece in part.split(';')[:-1]:
                statement += piece + ';'
                if sqlite3.complete_statement(statement):
                    show(statement)
                    statement = ''
            statement += part.split(';')[-1]
        if statement.strip():
            show(statement)
        return 0
    except sqlite3.Error as error:
        import sys
        print(f'SQL error: {error}', file=sys.stderr)
        return 1
`)})
  const runSql = python.globals.get('run_sql')
  run = async (code, input, output) => {
    connect(output, '')
    return runSql(${JSON.stringify(SQL_TABLES)}, code)
  }
})()`,
  php: `
let run
const start = (async () => {
  const { PhpWorker } = await import('${PHP}')
  let output
  const php = new PhpWorker({ autoTransaction: false })
  await php.binary
  php.addEventListener('output', e => output.write([].concat(e.detail).join('')))
  php.addEventListener('error', e => output.write([].concat(e.detail).join(''), true))
  run = async (code, input, o) => { output = o; return php.run(code) }
})()`,
  javascript: `
let run
const start = (async () => {
  const text = v => {
    if (typeof v === 'string') return v
    if (v instanceof Error) return v.name + ': ' + v.message
    try { return JSON.stringify(v, (k, x) => typeof x === 'bigint' ? x + 'n' : typeof x === 'function' ? '[function]' : x) ?? String(v) } catch { return String(v) }
  }
  const Program = Object.getPrototypeOf(async () => {}).constructor
  run = async (code, input, output) => {
    const line = error => (...values) => output.write(values.map(text).join(' ') + '\\n', error)
    const console = { log: line(false), info: line(false), table: line(false), warn: line(true), error: line(true) }
    try { await new Program('console', code)(console); return 0 }
    catch (error) { output.write(text(error) + '\\n', true); return 1 }
  }
})()`,
}

const workerSource = (language: string) => `
const createOutput = ${createOutput.toString()}
const post = message => postMessage(message)
${START[language]}
start.then(() => post({ type: 'ready' }), error => post({ type: 'failed', message: String(error) }))
onmessage = async ({ data }) => {
  await start
  const output = createOutput(post)
  try { output.end(await run(data.code, data.input, output) || 0) }
  catch (error) { output.write(String(error && error.message || error) + '\\n', true); output.end(1) }
}`

// A stand-in for Worker that lives in the sandboxed frame.
export function createSandboxWorker(language: string) {
  const frame = document.createElement('iframe')
  frame.setAttribute('sandbox', 'allow-scripts')
  frame.hidden = true
  frame.title = 'Code sandbox'
  const source = JSON.stringify(workerSource(language)).replace(/</g, '\\u003c')
  frame.srcdoc = `<script>
const worker = new Worker(URL.createObjectURL(new Blob([${source}], { type: 'text/javascript' })))
worker.onmessage = e => parent.postMessage(e.data, '*')
worker.onerror = e => parent.postMessage({ type: 'failed', message: e.message || 'The worker stopped.' }, '*')
onmessage = e => worker.postMessage(e.data)
<\/script>`

  const listeners: ((event: MessageEvent) => void)[] = []
  const receive = (event: MessageEvent) => {
    if (event.source === frame.contentWindow) listeners.forEach(listener => listener(event))
  }
  window.addEventListener('message', receive)
  document.body.append(frame)

  return {
    postMessage: (message: unknown) => frame.contentWindow?.postMessage(message, '*'),
    addEventListener: (_: 'message', listener: (event: MessageEvent) => void) => { listeners.push(listener) },
    terminate: () => {
      window.removeEventListener('message', receive)
      frame.remove()
    },
  }
}
