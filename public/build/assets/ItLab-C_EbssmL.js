const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["assets/CodeEditor-BPuMyHgq.js","assets/vendor-vue-1uz2OmGx.js","assets/app-DfDlKlkH.js","assets/classPrivateFieldGet2-CXpakVwf.js","assets/toasteventbus-mM05biYo.js","assets/app-7n2clpoz.css","assets/app-9hE3IqPD.css","assets/editor.api-drnocGJe.js","assets/editor-DK0p5gm_.css","assets/CodeEditor-B8qvNj6Q.css","assets/LabTerminal-B6C8vHsK.js","assets/LabTerminal-BdKlxYby.css","assets/DiagramPreview-BaxJFwNy.js","assets/units-D8jc1D3s.js","assets/limits-hKWvbe_w.js","assets/diagnostics-CQQIPAZ7.js","assets/word-space-B-ZEWhvm.js","assets/errors-D3ndaE14.js","assets/positions-NK12bDoM.js","assets/fonts-hf2mFuId.js","assets/table-CC4DlNmL.js","assets/base-scales-8HiyppuN.js","assets/layered-BmiX-2aX.js","assets/escape--tmtevo9.js","assets/url-policy-BhDTnem-.js","assets/writer-yKmlixTC.js","assets/path-DZOSDFDA.js","assets/style-B9QS4tQ-.js","assets/inline-CM4dsFSc.js","assets/preprocess-DOG9TeYe.js","assets/frontmatter-FB2WLyG1.js","assets/char-codes-Cn2Kzq5S.js","assets/vocabulary-0Q4NT8dZ.js","assets/palette-source-Mns9qZpQ.js","assets/registry-DkaCY4U-.js","assets/diagram-start-DbAccjsK.js","assets/detect-text-osJOJNc_.js","assets/cell-layout-HXi1c4kb.js","assets/config-snapshot-ee7b87rM.js","assets/inert-BugKwwaD.js","assets/analysis-cache-ooRKjleg.js","assets/redux-CcvBXVdu.js","assets/geometry-CpZHix47.js","assets/download-CCvV4lK8.js","assets/createLucideIcon-D4SVW1GR.js","assets/_plugin-vue_export-helper-K9rsuiWd.js","assets/DiagramPreview-DZChXijk.css"])))=>i.map(i=>d[i]);
import{A,C as I,D as i,E as y,K as ce,M as oe,N as Ce,T as pe,W as Ie,X as K,Y as n,_ as me,_t as b,at as je,b as Pe,c as ne,ct as X,et as Ne,ft as f,i as Oe,it as Ae,j as T,l as M,o as De,p as $e,st as ve,ut as Me,v as Ue,vt as c,w as r,x as D,xt as o}from"./vendor-vue-1uz2OmGx.js";import{t as qe}from"./app-DfDlKlkH.js";import{t as ye}from"./createLucideIcon-D4SVW1GR.js";import{t as Ve}from"./arrow-left-x2cD7cHG.js";import{f as Fe,n as Be,t as We}from"./StudentLayout-Be_eCUSW.js";import{t as Ke}from"./play-BwK7ecxT.js";import{t as Ge}from"./save-CcbNGEB5.js";import{t as Je}from"./sparkles-B30cG3y-.js";import{t as Ye}from"./trash-2-gFnz-Rx1.js";import{t as G}from"./api-DdBDeVvM.js";var ze=ye("file-plus-corner",[["path",{d:"M11.35 22H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.706.706l3.588 3.588A2.4 2.4 0 0 1 20 8v5.35",key:"17jvcc"}],["path",{d:"M14 2v5a1 1 0 0 0 1 1h5",key:"wfsgrz"}],["path",{d:"M14 19h6",key:"bvotb8"}],["path",{d:"M17 16v6",key:"18yu1i"}]]),He=ye("square",[["rect",{width:"18",height:"18",x:"3",y:"3",rx:"2",key:"afitv7"}]]);function Qe(d){let u=0,S=0,m="",x=!1;const s=()=>{m&&d({type:"output",text:m,error:x}),m="",S=Date.now()};return{write(k,g=!1){if(u>=2e5)return;g!==x&&(s(),x=g);const l=k.slice(0,2e5-u);u+=l.length,m+=l,u>=2e5&&(m+=`
[Output is too long; the rest is not shown.]
`),(u>=2e5||m.length>8192||Date.now()-S>60)&&s()},end(k){s(),d({type:"exit",code:k})}}}var he="https://cdn.jsdelivr.net/pyodide/v0.28.3/full/",Xe="https://cdn.jsdelivr.net/npm/php-wasm@0.0.8/PhpWorker.mjs",Ze=`
CREATE TABLE students (id INTEGER PRIMARY KEY, name TEXT, major TEXT, year INTEGER);
CREATE TABLE courses (id INTEGER PRIMARY KEY, title TEXT, credits INTEGER);
CREATE TABLE enrollments (student_id INTEGER REFERENCES students(id), course_id INTEGER REFERENCES courses(id), score REAL);
INSERT INTO students VALUES (1,'Dara','IT',2),(2,'Sophea','IT',3),(3,'Vannak','Tourism',1),(4,'Srey Leak','English',2),(5,'Rithy','Agronomy',4);
INSERT INTO courses VALUES (1,'Database Systems',3),(2,'C Programming',4),(3,'English Writing',2);
INSERT INTO enrollments VALUES (1,1,88),(1,2,74.5),(2,1,93),(2,2,81),(3,3,67),(4,3,95),(5,3,NULL);
`,fe=`
let run
const start = (async () => {
  importScripts('${he}pyodide.js')
  const python = await loadPyodide({ indexURL: '${he}' })
  const decoder = () => { const d = new TextDecoder(); return bytes => d.decode(bytes, { stream: true }) }
  const connect = (output, input) => {
    const out = decoder(), err = decoder()
    python.setStdout({ write: b => (output.write(out(b)), b.length) })
    python.setStderr({ write: b => (output.write(err(b), true), b.length) })
    const lines = input ? input.replace(/\\n$/, '').split('\\n') : []
    python.setStdin({ stdin: () => lines.shift() })
  }
`,et={python:`${fe}
  run = async (code, input, output) => {
    connect(output, input)
    await python.loadPackagesFromImports(code, { messageCallback: () => {} })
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
})()`,sql:`${fe}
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
    return runSql(${JSON.stringify(Ze)}, code)
  }
})()`,php:`
let run
const start = (async () => {
  const { PhpWorker } = await import('${Xe}')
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
})()`},tt=d=>`
const createOutput = ${Qe.toString()}
const post = message => postMessage(message)
${et[d]}
start.then(() => post({ type: 'ready' }), error => post({ type: 'failed', message: String(error) }))
onmessage = async ({ data }) => {
  await start
  const output = createOutput(post)
  try { output.end(await run(data.code, data.input, output) || 0) }
  catch (error) { output.write(String(error && error.message || error) + '\\n', true); output.end(1) }
}`;function st(d){const p=document.createElement("iframe");p.setAttribute("sandbox","allow-scripts"),p.hidden=!0,p.title="Code sandbox",p.srcdoc=`<script>
const worker = new Worker(URL.createObjectURL(new Blob([${JSON.stringify(tt(d)).replace(/</g,"\\u003c")}], { type: 'text/javascript' })))
worker.onmessage = e => parent.postMessage(e.data, '*')
worker.onerror = e => parent.postMessage({ type: 'failed', message: e.message || 'The worker stopped.' }, '*')
onmessage = e => worker.postMessage(e.data)
<\/script>`;const u=[],S=m=>{m.source===p.contentWindow&&u.forEach(x=>x(m))};return window.addEventListener("message",S),document.body.append(p),{postMessage:m=>p.contentWindow?.postMessage(m,"*"),addEventListener:(m,x)=>{u.push(x)},terminate:()=>{window.removeEventListener("message",S),p.remove()}}}var at=1e4,rt=9e4,ot=class{constructor(){M(this,"worker",null),M(this,"language",null),M(this,"ready",Promise.resolve(!1)),M(this,"settleReady",()=>{}),M(this,"onOutput",()=>{}),M(this,"finish",null)}get running(){return this.finish!==null}async run(d,p,u,S){this.running&&this.stop(),this.onOutput=S;let m=performance.now();const x=new Promise(l=>{this.finish=l});this.open(d);let s=window.setTimeout(()=>this.abort("load-failed"),rt);const k=this.worker;this.ready.then(l=>{if(!(this.worker!==k||!this.finish)){if(window.clearTimeout(s),!l)return this.abort("load-failed");m=performance.now(),s=window.setTimeout(()=>this.abort("timeout"),at),k?.postMessage({code:p,input:u})}});const g=await x;return window.clearTimeout(s),(d==="php"||d==="javascript")&&this.close(),g.reason==="exit"?{...g,ms:Math.round(performance.now()-m)}:g}stop(){this.abort("stopped")}dispose(){this.stop(),this.close()}abort(d){this.finish&&(this.close(),this.end({reason:d}))}end(d){const p=this.finish;this.finish=null,p?.(d)}open(d){if(this.worker&&this.language===d)return;this.close(),this.language=d,this.ready=new Promise(u=>{this.settleReady=u});const p=d==="c"?new Worker(new URL("/build/assets/c.worker-DQOEjEeW.js",""+import.meta.url),{type:"module"}):st(d);this.worker=p,p.addEventListener("message",({data:u})=>{this.worker===p&&(u?.type==="ready"?this.settleReady(!0):u?.type==="failed"?(this.settleReady(!1),this.abort("load-failed")):u?.type==="output"?this.onOutput(String(u.text),!!u.error):u?.type==="exit"&&this.end({reason:"exit",code:Number(u.code),ms:0}))})}close(){this.worker?.terminate(),this.worker=null,this.language=null}},be={python:`scores = [85, 92, 78, 95, 88]

total = sum(scores)
print("Total:", total)
print("Average:", total / len(scores))
`,c:`#include <stdio.h>

int main() {
    int scores[] = {85, 92, 78, 95, 88};
    int n = sizeof(scores) / sizeof(scores[0]);
    int sum = 0;

    for (int i = 0; i < n; i++) {
        sum += scores[i];
    }

    printf("Total: %d\\n", sum);
    printf("Average: %.2f\\n", (double)sum / n);
    return 0;
}
`,php:`<?php

function average(array $scores): float
{
    return round(array_sum($scores) / count($scores), 2);
}

echo "Average: ", average([85, 92, 78, 95, 88]), "\\n";
`,javascript:`const scores = [85, 92, 78, 95, 88]
const total = scores.reduce((sum, score) => sum + score, 0)

console.log('Total:', total)
console.log('Average:', total / scores.length)
`,sql:`-- Tables: students(id, name, major, year), courses(id, title, credits),
--         enrollments(student_id, course_id, score)
SELECT s.name, c.title, e.score
FROM enrollments e
JOIN students s ON s.id = e.student_id
JOIN courses c ON c.id = e.course_id
ORDER BY e.score DESC;
`},ie=[{id:"erd",name:"ERD",source:`erDiagram
    STUDENT ||--o{ ENROLLMENT : has
    COURSE ||--o{ ENROLLMENT : has
    STUDENT {
        int id PK
        string name
        string major
    }
    COURSE {
        int id PK
        string title
        int credits
    }
    ENROLLMENT {
        int student_id FK
        int course_id FK
        float score
    }
`},{id:"uml",name:"UML",source:`classDiagram
    class User {
        +int id
        +string name
        +login()
    }
    class Student {
        +string major
        +enroll(course)
    }
    class Teacher {
        +grade(submission)
    }
    User <|-- Student
    User <|-- Teacher
`},{id:"dfd",name:"DFD",source:`flowchart LR
    student[Student]
    teacher[Teacher]
    submit((1.0 Submit assignment))
    grade((2.0 Grade assignment))
    store[(Submissions)]

    student -- file --> submit
    submit -- submission --> store
    store -- submission --> grade
    teacher -- score --> grade
    grade -- result --> student
`},{id:"flowchart",name:"Flowchart",source:`flowchart TD
    start([Start]) --> input[/Enter score/]
    input --> check{Score >= 50?}
    check -- Yes --> pass[Passed]
    check -- No --> review[Review the lesson]
    pass --> finish([End])
    review --> finish
`}],nt={class:"space-y-5 pb-8"},it={class:"flex flex-wrap items-start justify-between gap-4"},lt={class:"text-xl md:text-2xl font-bold text-slate-900 dark:text-white"},ut={class:"mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300"},dt=["aria-label"],ct=["aria-pressed","onClick"],pt={class:"flex flex-wrap items-center gap-2"},mt=["onClick"],vt=["disabled"],ht={class:"grid gap-4 xl:grid-cols-2"},ft=["aria-label"],bt={class:"h-[460px] overflow-hidden rounded-2xl border border-slate-200 dark:border-student-line bg-slate-900","aria-label":"Terminal"},gt={id:"lab-output",class:"text-sm font-semibold text-slate-900 dark:text-white"},wt={class:"mt-2 max-h-72 overflow-auto whitespace-pre-wrap font-sans text-sm leading-relaxed text-slate-700 dark:text-slate-200"},yt={key:1,class:"max-w-2xl"},xt={for:"lab-input",class:"mb-1 block text-sm font-medium text-slate-900 dark:text-white"},kt={key:2,class:"text-sm text-slate-600 dark:text-slate-300"},_t={class:"text-base font-semibold text-slate-900 dark:text-white"},Et={key:0,class:"mt-2 text-sm text-red-700 dark:text-red-300"},Tt={class:"mt-2 text-sm leading-relaxed text-slate-700 dark:text-slate-200"},St={class:"mt-4 grid gap-5 md:grid-cols-2"},Lt={key:0},Rt={class:"text-sm font-semibold text-slate-900 dark:text-white"},Ct={class:"mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"},It={key:1},jt={class:"text-sm font-semibold text-slate-900 dark:text-white"},Pt={class:"mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"},Nt={class:"mt-4 text-xs text-slate-600 dark:text-slate-400"},Ot={class:"flex flex-wrap items-center justify-between gap-3"},At={id:"lab-projects",class:"text-base font-semibold text-slate-900 dark:text-white"},Dt={class:"min-w-56 flex-1"},$t={for:"lab-title",class:"mb-1 block text-sm font-medium text-slate-900 dark:text-white"},Mt={class:"flex h-11 items-center gap-2 text-sm text-slate-700 dark:text-slate-200"},Ut=["disabled"],qt={key:1,role:"list",class:"mt-4 divide-y divide-slate-200 dark:divide-student-line"},Vt=["aria-current","onClick"],Ft={class:"block truncate font-medium text-slate-900 dark:text-white hover:underline"},Bt={class:"text-sm text-slate-600 dark:text-slate-300"},Wt={key:0,class:"flex items-center gap-2"},Kt=["onClick"],Gt=["aria-label","onClick"],Jt={key:2,class:"mt-4 text-sm text-slate-600 dark:text-slate-300"},ge="elms_lab_drafts",J="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel",Z="inline-flex h-11 items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60",we="w-full rounded-xl border border-slate-300 dark:border-student-line bg-white dark:bg-student-canvas px-3 py-2 text-sm text-slate-900 dark:text-white",Yt=Ce({__name:"ItLab",props:{projects:{}},setup(d){const p=oe(()=>ne(()=>import("./CodeEditor-BPuMyHgq.js"),__vite__mapDeps([0,1,2,3,4,5,6,7,8,9]))),u=oe(()=>ne(()=>import("./LabTerminal-B6C8vHsK.js"),__vite__mapDeps([10,1,11]))),S=oe(()=>ne(()=>import("./DiagramPreview-BaxJFwNy.js"),__vite__mapDeps([12,1,2,3,4,5,6,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,36,37,38,39,40,41,42,43,44,45,46]))),m=d,x=I(()=>qe.locale.value==="km"),s=(a,e)=>x.value?a:e,k=I(()=>s("មន្ទីរអនុវត្ត IT","IT Practice Lab")),g=[{id:"python",name:"Python",monaco:"python"},{id:"c",name:"C / C++",monaco:"cpp"},{id:"php",name:"PHP",monaco:"php"},{id:"javascript",name:"JavaScript",monaco:"javascript"},{id:"sql",name:"SQL",monaco:"sql"},{id:"mermaid",name:"ERD / UML / DFD",monaco:"plaintext"}],l=f("python"),Y=I(()=>l.value==="mermaid"),le=I(()=>g.find(a=>a.id===l.value)),j=Me({...be,mermaid:ie[0].source}),L=I({get:()=>j[l.value],set:a=>{j[l.value]=a}}),ee=f(""),xe=I(()=>l.value==="python"||l.value==="c");ce(()=>{try{const a=JSON.parse(sessionStorage.getItem(ge)||"null");if(a)for(const{id:e}of g)typeof a[e]=="string"&&(j[e]=a[e])}catch{}}),je(j,()=>{try{sessionStorage.setItem(ge,JSON.stringify(j))}catch{}});const z=Ae("terminal"),U=new ot,q=f(!1);Ie(()=>U.dispose());const P=f(null),V=f(""),ue=I(()=>/[\u1780-\u17ff]/.test(V.value)?V.value:""),te=async()=>{if(q.value||l.value==="mermaid"||!z.value)return;q.value=!0,V.value="";const a=z.value,{name:e}=le.value;a.begin(`Running ${e}...`),P.value={text:s(`កំពុងដំណើរការ ${e}… លើកដំបូងត្រូវទាញយកភាសាសិន។`,`Running ${e}… The first run downloads the language.`),ok:!0};const t=await U.run(l.value,L.value,ee.value,(v,O)=>{V.value+=v,a.write(v,O)});if(q.value=!1,t.reason==="exit"){const v=t.code===0;a.end(`Finished (exit code ${t.code}, ${(t.ms/1e3).toFixed(2)} s)`,v),P.value={text:v?s("បានបញ្ចប់","Finished"):s("កម្មវិធីមានកំហុស។ សូមមើលក្នុង terminal។","The program has an error. See the terminal."),ok:v};return}const[h,W]={timeout:["Stopped: the program ran longer than 10 seconds.",s("បានបញ្ឈប់៖ កម្មវិធីដំណើរការលើស ១០ វិនាទី។ ពិនិត្យមើល loop ដែលមិនចប់។","Stopped: the program ran longer than 10 seconds. Check for an endless loop.")],stopped:["Stopped",s("បានបញ្ឈប់","Stopped")],"load-failed":[`${e} could not be loaded.`,s(`មិនអាចផ្ទុក ${e} បានទេ។ ពិនិត្យអ៊ីនធឺណិត ហើយសាកល្បងម្ដងទៀត។`,`${e} could not be loaded. Check your internet and try again.`)]}[t.reason];a.end(h,!1),P.value={text:W,ok:!1}},se=a=>{q.value&&U.stop(),a!==l.value&&w.value&&w.value.language!==a&&(w.value=null),a!==l.value&&(P.value=null,V.value=""),l.value=a,E.value=null,$.value=""},ke=a=>{const e=z.value,[t,...h]=a.split(/\s+/),W=h.join(" ");if(t==="stop")return U.stop();if(t==="run")return void te();if(t==="clear")return e.clear();if(t==="ls")e.write(_.value.map(v=>`${String(v.id).padEnd(6)}${v.language.padEnd(12)}${v.title}
`).join("")||`No saved projects
`);else if(t==="cat")e.write(`${L.value}
`);else if(t==="use"){const v=g.find(O=>O.id===W&&O.id!=="mermaid");v?se(v.id):e.write(`use python | c | php | javascript | sql
`,!0)}else if(t==="open"){const v=_.value.find(O=>String(O.id)===W||O.title===W);v?re(v):e.write(`Project not found. Type ls to see the list.
`,!0)}else t==="help"?e.write(["run          run the code (Ctrl+Enter)","use <lang>   change the language: python, c, php, javascript, sql","ls           saved projects","open <id>    open a project","cat          show the code","clear        clear the screen","Ctrl+C       stop the program"].join(`
`)+`
`):e.write(`Unknown command: ${t}. Type help.
`,!0);e.end()},_=f([...m.projects]),w=f(null),C=f(""),F=f(!1),H=f(!1),R=f(null),Q=f(null),ae=a=>{R.value={text:a.message,ok:!1}},_e=()=>{w.value=null,C.value="",F.value=!1,R.value=null,j[l.value]=l.value==="mermaid"?ie[0].source:be[l.value]},re=async a=>{R.value=null;try{const{project:e}=await G(`/projects/${a.id}`);se(e.language),j[e.language]=e.content,w.value=e,C.value=e.title,F.value=e.in_portfolio}catch(e){ae(e)}},Ee=async()=>{if(!H.value){if(!C.value.trim()){R.value={text:s("សូមដាក់ឈ្មោះគម្រោងជាមុនសិន។","Give the project a name first."),ok:!1};return}H.value=!0;try{const a={title:C.value.trim(),language:l.value,content:L.value,in_portfolio:F.value},{project:e}=w.value?await G(`/projects/${w.value.id}`,"PUT",a):await G("/projects","POST",a);_.value=[e,..._.value.filter(t=>t.id!==e.id)],w.value=e,R.value={text:s("បានរក្សាទុក","Saved"),ok:!0}}catch(a){ae(a)}finally{H.value=!1}}},Te=async a=>{Q.value=null;try{await G(`/projects/${a.id}`,"DELETE"),_.value=_.value.filter(e=>e.id!==a.id),w.value?.id===a.id&&(w.value=null),R.value={text:s("បានលុប","Deleted"),ok:!0}}catch(e){ae(e)}};ce(()=>{const a=Number(new URLSearchParams(window.location.search).get("project")),e=_.value.find(t=>t.id===a);e&&re(e)});const Se=De(),Le=I(()=>Be("/student/ai-tutor/chat",Se.props.student_permissions??null)),E=f(null),$=f(""),N=f(!1),Re=async()=>{if(N.value)return;N.value=!0,E.value=null,$.value="";const a=l.value;try{const e=await G("/ai/code","POST",{code:L.value,language:a==="mermaid"?"mermaid diagram":a,task:C.value.trim()||"IT practice lab"});l.value===a&&(E.value=e.review)}catch(e){$.value=e.message}finally{N.value=!1}},de=`${Z} bg-blue-600 text-white hover:bg-blue-700`,B=`${Z} border border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5`;return(a,e)=>(n(),pe(We,{title:k.value,breadcrumbs:[{label:"Dashboard",href:"/student/dashboard"},{label:s("មជ្ឈមណ្ឌលអនុវត្ត","Virtual Practice Hub"),href:"/student/practice-lab"},{label:k.value}]},{default:ve(()=>[r("div",nt,[r("header",it,[r("div",null,[r("h1",lt,o(k.value),1),r("p",ut,o(s("សរសេរកូដ ហើយដំណើរការវាដោយផ្ទាល់ក្នុង browser របស់អ្នក ឬគូរដ្យាក្រាម ERD, UML និង DFD។","Write code and run it right in your browser, or draw ERD, UML and DFD diagrams.")),1)]),T(b(Oe),{href:"/student/practice-lab",class:c(B)},{default:ve(()=>[T(b(Ve),{class:"h-4 w-4","aria-hidden":"true"}),A(o(s("មន្ទីរទាំងអស់","All labs")),1)]),_:1})]),r("div",{class:"flex flex-wrap gap-2",role:"group","aria-label":s("ភាសា ឬឧបករណ៍","Language or tool")},[(n(),i(D,null,K(g,t=>r("button",{key:t.id,type:"button","aria-pressed":l.value===t.id,class:c(["h-10 rounded-full border px-4 text-sm font-medium transition-colors",l.value===t.id?"border-blue-600 bg-blue-600 text-white":"border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5"]),onClick:h=>se(t.id)},o(t.name),11,ct)),64))],8,dt),r("div",pt,[Y.value?(n(!0),i(D,{key:1},K(b(ie),t=>(n(),i("button",{key:t.id,type:"button",class:c(B),onClick:h=>L.value=t.source},o(t.name),9,mt))),128)):(n(),i(D,{key:0},[q.value?(n(),i("button",{key:1,type:"button",class:c([Z,"bg-red-600 text-white hover:bg-red-700"]),onClick:e[0]||(e[0]=t=>b(U).stop())},[T(b(He),{class:"h-4 w-4","aria-hidden":"true"}),A(o(s("បញ្ឈប់","Stop")),1)],2)):(n(),i("button",{key:0,type:"button",class:c(de),onClick:te},[T(b(Ke),{class:"h-4 w-4","aria-hidden":"true"}),A(o(s("ដំណើរការ","Run")),1)]))],64)),Le.value?(n(),i("button",{key:2,type:"button",class:c(B),disabled:N.value||!L.value.trim(),onClick:Re},[(n(),pe(Ne(N.value?b(Fe):b(Je)),{class:c(["h-4 w-4",N.value&&"animate-spin"]),"aria-hidden":"true"},null,8,["class"])),A(" "+o(N.value?s("AI កំពុងពិនិត្យ…","AI is checking…"):s("ឱ្យ AI ពិនិត្យ","Review with AI")),1)],8,vt)):y("",!0),Y.value?y("",!0):(n(),i("span",{key:3,role:"status",class:c(["text-sm",P.value&&!P.value.ok?"text-red-700 dark:text-red-300":"text-slate-600 dark:text-slate-300"])},o(P.value?.text??"Ctrl + Enter"),3))]),r("div",ht,[r("section",{class:c([J,"h-[460px] overflow-hidden"]),"aria-label":s("កម្មវិធីសរសេរកូដ","Code editor")},[T(b(p),{modelValue:L.value,"onUpdate:modelValue":e[1]||(e[1]=t=>L.value=t),language:le.value.monaco,label:s("កម្មវិធីសរសេរកូដ","Code editor"),onRun:te},null,8,["modelValue","language","label"])],10,ft),X(r("section",bt,[T(b(u),{ref_key:"terminal",ref:z,onCommand:ke},null,512)],512),[[Ue,!Y.value]]),Y.value?(n(),i("section",{key:0,class:c([J,"h-[460px] overflow-hidden"])},[T(b(S),{source:L.value,name:C.value||"diagram",t:s},null,8,["source","name"])],2)):y("",!0)]),ue.value?(n(),i("section",{key:0,class:c([J,"p-5"]),"aria-labelledby":"lab-output"},[r("h2",gt,o(s("លទ្ធផលជាអក្សរខ្មែរ","Output in Khmer script")),1),r("pre",wt,o(ue.value),1)],2)):y("",!0),xe.value?(n(),i("div",yt,[r("label",xt,o(s("ទិន្នន័យបញ្ចូល (input / scanf) មួយបន្ទាត់ម្ដង","Program input (input / scanf), one line each")),1),X(r("textarea",{id:"lab-input","onUpdate:modelValue":e[2]||(e[2]=t=>ee.value=t),rows:"2",class:c([we,"font-mono"])},null,2),[[me,ee.value]])])):y("",!0),l.value==="c"?(n(),i("p",kt,o(s("មន្ទីរនេះគាំទ្រមូលដ្ឋាន C/C++ (អថេរ loop អនុគមន៍ array pointer)។ struct និង class មិនទាន់គាំទ្រទេ។","This lab covers the basics of C/C++ (variables, loops, functions, arrays, pointers). struct and class are not supported.")),1)):y("",!0),E.value||$.value?(n(),i("section",{key:3,class:c([J,"p-5"]),"aria-live":"polite"},[r("h2",_t,o(s("មតិពី AI","AI review")),1),$.value?(n(),i("p",Et,o($.value),1)):y("",!0),E.value?(n(),i(D,{key:1},[r("p",Tt,o(E.value.summary),1),r("div",St,[E.value.bugs?.length?(n(),i("div",Lt,[r("h3",Rt,o(s("កំហុសដែលត្រូវកែ","Problems to fix")),1),r("ul",Ct,[(n(!0),i(D,null,K(E.value.bugs,(t,h)=>(n(),i("li",{key:h},o(t),1))),128))])])):y("",!0),E.value.best_practices?.length?(n(),i("div",It,[r("h3",jt,o(s("ការណែនាំ","Suggestions")),1),r("ul",Pt,[(n(!0),i(D,null,K(E.value.best_practices,(t,h)=>(n(),i("li",{key:h},o(t),1))),128))])])):y("",!0)]),r("p",Nt,o(s("AI អាចខុស។ សូមពិនិត្យដោយខ្លួនឯងផង។","AI can be wrong. Check the answer yourself.")),1)],64)):y("",!0)],2)):y("",!0),r("section",{class:c([J,"p-5"]),"aria-labelledby":"lab-projects"},[r("div",Ot,[r("h2",At,o(s("គម្រោងរបស់ខ្ញុំ","My projects"))+" ("+o(_.value.length)+")",1),r("button",{type:"button",class:c(B),onClick:_e},[T(b(ze),{class:"h-4 w-4","aria-hidden":"true"}),A(o(s("គម្រោងថ្មី","New project")),1)])]),r("form",{class:"mt-4 flex flex-wrap items-end gap-3",onSubmit:Pe(Ee,["prevent"])},[r("div",Dt,[r("label",$t,o(s("ឈ្មោះគម្រោង","Project name")),1),X(r("input",{id:"lab-title","onUpdate:modelValue":e[3]||(e[3]=t=>C.value=t),maxlength:"120",class:c([we,"h-11"])},null,2),[[me,C.value]])]),r("label",Mt,[X(r("input",{"onUpdate:modelValue":e[4]||(e[4]=t=>F.value=t),type:"checkbox",class:"h-4 w-4 accent-blue-600"},null,512),[[$e,F.value]]),A(o(s("បង្ហាញក្នុងសំណុំស្នាដៃ","Show in my portfolio")),1)]),r("button",{type:"submit",class:c(de),disabled:H.value},[T(b(Ge),{class:"h-4 w-4","aria-hidden":"true"}),A(o(w.value?s("រក្សាទុកការកែ","Save changes"):s("រក្សាទុក","Save")),1)],8,Ut)],32),R.value?(n(),i("p",{key:0,role:"status",class:c(["mt-3 text-sm",R.value.ok?"text-emerald-700 dark:text-emerald-300":"text-red-700 dark:text-red-300"])},o(R.value.text),3)):y("",!0),_.value.length?(n(),i("ul",qt,[(n(!0),i(D,null,K(_.value,t=>(n(),i("li",{key:t.id,class:"flex items-center justify-between gap-3 py-2"},[r("button",{type:"button",class:"min-w-0 flex-1 py-2 text-left","aria-current":w.value?.id===t.id||void 0,onClick:h=>re(t)},[r("span",Ft,o(t.title),1),r("span",Bt,o(g.find(h=>h.id===t.language)?.name)+o(t.in_portfolio?` · ${s("ក្នុងសំណុំស្នាដៃ","In portfolio")}`:""),1)],8,Vt),Q.value===t.id?(n(),i("div",Wt,[r("button",{type:"button",class:c([Z,"bg-red-600 text-white hover:bg-red-700"]),onClick:h=>Te(t)},o(s("លុប","Delete")),11,Kt),r("button",{type:"button",class:c(B),onClick:e[5]||(e[5]=h=>Q.value=null)},o(s("បោះបង់","Cancel")),1)])):(n(),i("button",{key:1,type:"button",class:"grid h-11 w-11 shrink-0 place-items-center rounded-full text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5","aria-label":`${s("លុប","Delete")} ${t.title}`,onClick:h=>Q.value=t.id},[T(b(Ye),{class:"h-4 w-4","aria-hidden":"true"})],8,Gt))]))),128))])):(n(),i("p",Jt,o(s("មិនទាន់មានគម្រោងរក្សាទុកទេ។","No saved projects yet.")),1))],2)])]),_:1},8,["title","breadcrumbs"]))}}),os=Yt;export{os as default};
