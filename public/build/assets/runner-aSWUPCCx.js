import{n as f}from"./rolldown-runtime-hkqqN4Xu.js";import{d as n}from"./vendor-vue-BbsFUtv8.js";function m(t){let e=0,i=0,s="",o=!1;const u=()=>{s&&t({type:"output",text:s,error:o}),s="",i=Date.now()};return{write(a,c=!1){if(e>=2e5)return;c!==o&&(u(),o=c);const l=a.slice(0,2e5-e);e+=l.length,s+=l,e>=2e5&&(s+=`
[Output is too long; the rest is not shown.]
`),(e>=2e5||s.length>8192||Date.now()-i>60)&&u()},end(a){u(),t({type:"exit",code:a})}}}var p="https://cdn.jsdelivr.net/pyodide/v0.28.3/full/",w="https://cdn.jsdelivr.net/npm/php-wasm@0.0.8/PhpWorker.mjs",g=`
CREATE TABLE students (id INTEGER PRIMARY KEY, name TEXT, major TEXT, year INTEGER);
CREATE TABLE courses (id INTEGER PRIMARY KEY, title TEXT, credits INTEGER);
CREATE TABLE enrollments (student_id INTEGER REFERENCES students(id), course_id INTEGER REFERENCES courses(id), score REAL);
INSERT INTO students VALUES (1,'Dara','IT',2),(2,'Sophea','IT',3),(3,'Vannak','Tourism',1),(4,'Srey Leak','English',2),(5,'Rithy','Agronomy',4);
INSERT INTO courses VALUES (1,'Database Systems',3),(2,'C Programming',4),(3,'English Writing',2);
INSERT INTO enrollments VALUES (1,1,88),(1,2,74.5),(2,1,93),(2,2,81),(3,3,67),(4,3,95),(5,3,NULL);
`,d=`
let run
const start = (async () => {
  importScripts('${p}pyodide.js')
  const python = await loadPyodide({ indexURL: '${p}' })
  const decoder = () => { const d = new TextDecoder(); return bytes => d.decode(bytes, { stream: true }) }
  const connect = (output, input) => {
    const out = decoder(), err = decoder()
    python.setStdout({ write: b => (output.write(out(b)), b.length) })
    python.setStderr({ write: b => (output.write(err(b), true), b.length) })
    const lines = input ? input.replace(/\\n$/, '').split('\\n') : []
    python.setStdin({ stdin: () => lines.shift() })
  }
`,y={python:`${d}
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
})()`,sql:`${d}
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
    return runSql(${JSON.stringify(g)}, code)
  }
})()`,php:`
let run
const start = (async () => {
  const { PhpWorker } = await import('${w}')
  let output
  const php = new PhpWorker({ autoTransaction: false })
  await php.binary
  php.addEventListener('output', e => output.write([].concat(e.detail).join('')))
  php.addEventListener('error', e => output.write([].concat(e.detail).join(''), true))
  run = async (code, input, o) => { output = o; return php.run(code) }
})()`,javascript:`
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
})()`},E=t=>`
const createOutput = ${m.toString()}
const post = message => postMessage(message)
${y[t]}
start.then(() => post({ type: 'ready' }), error => post({ type: 'failed', message: String(error) }))
onmessage = async ({ data }) => {
  await start
  const output = createOutput(post)
  try { output.end(await run(data.code, data.input, output) || 0) }
  catch (error) { output.write(String(error && error.message || error) + '\\n', true); output.end(1) }
}`;function T(t){const r=document.createElement("iframe");r.setAttribute("sandbox","allow-scripts"),r.hidden=!0,r.title="Code sandbox",r.srcdoc=`<script>
const worker = new Worker(URL.createObjectURL(new Blob([${JSON.stringify(E(t)).replace(/</g,"\\u003c")}], { type: 'text/javascript' })))
worker.onmessage = e => parent.postMessage(e.data, '*')
worker.onerror = e => parent.postMessage({ type: 'failed', message: e.message || 'The worker stopped.' }, '*')
onmessage = e => worker.postMessage(e.data)
<\/script>`;const e=[],i=s=>{s.source===r.contentWindow&&e.forEach(o=>o(s))};return window.addEventListener("message",i),document.body.append(r),{postMessage:s=>r.contentWindow?.postMessage(s,"*"),addEventListener:(s,o)=>{e.push(o)},terminate:()=>{window.removeEventListener("message",i),r.remove()}}}var x=f({CodeRunner:()=>S}),h=1e4,b=45e3,v=3e5,k=3e5,S=class{constructor(){n(this,"onBegin",()=>{}),n(this,"onDownload",()=>{}),n(this,"worker",null),n(this,"language",null),n(this,"ready",Promise.resolve(!1)),n(this,"settleReady",()=>{}),n(this,"onOutput",()=>{}),n(this,"startedAt",0),n(this,"timer",0),n(this,"packages","waiting"),n(this,"finish",null)}get running(){return this.finish!==null}async run(t,r,e,i,s=!1){this.running&&this.stop(),this.onOutput=i,this.startedAt=performance.now(),this.packages="waiting";const o=new Promise(c=>{this.finish=c});this.open(t),this.limit("load-failed",v);const u=this.worker;this.ready.then(c=>{if(!(this.worker!==u||!this.finish)){if(!c)return this.abort("load-failed");this.begin(),u?.postMessage({code:r,input:e,trace:s})}});const a=await o;return window.clearTimeout(this.timer),(t==="php"||t==="javascript")&&this.close(),a.reason==="exit"?{...a,ms:Math.round(performance.now()-this.startedAt)}:a}warm(t){this.running||this.open(t)}stop(){this.abort("stopped")}dispose(){this.stop(),this.close()}limit(t,r){window.clearTimeout(this.timer),this.timer=window.setTimeout(()=>this.abort(t),r)}begin(t=h){this.startedAt=performance.now(),this.limit("timeout",t),this.onBegin()}abort(t){this.finish&&(this.close(),this.end({reason:t}))}end(t){const r=this.finish;this.finish=null,r?.(t)}open(t){if(this.worker&&this.language===t)return;this.close(),this.language=t,this.ready=new Promise(e=>{this.settleReady=e});const r=t==="c"?new Worker(new URL("/build/assets/c.worker-Dbf6J8kZ.js",""+import.meta.url),{type:"module"}):T(t);this.worker=r,r.addEventListener("message",({data:e})=>{this.worker===r&&(e?.type==="ready"?this.settleReady(!0):e?.type==="failed"?(this.settleReady(!1),this.finish?this.abort("load-failed"):this.close()):e?.type==="loading"&&this.finish&&this.packages==="waiting"?(this.packages="loading",this.onDownload(),this.limit("load-failed",k)):e?.type==="loaded"&&this.finish&&this.packages==="loading"?(this.packages="done",this.begin(e.added?b:h)):e?.type==="output"?this.onOutput(String(e.text),!!e.error):e?.type==="exit"&&this.end({reason:"exit",code:Number(e.code),ms:0}))})}close(){this.worker?.terminate(),this.worker=null,this.language=null}};export{x as n,S as t};
