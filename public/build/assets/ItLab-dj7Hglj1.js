const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["assets/CodeEditor-Dzmd-k1G.js","assets/rolldown-runtime-hkqqN4Xu.js","assets/vendor-vue-B-NYVuDz.js","assets/app-BaA7MASG.js","assets/app-C0zSD9ho.css","assets/app-r3mSRmCu.css","assets/CodeEditor-BH4aQOoP.css","assets/LabTerminal-B5JfpGz3.js","assets/xterm-C5zqYC_i.js","assets/xterm-BdKlxYby.css","assets/DiagramPreview-LJEV4AXi.js","assets/download-DXj_zMmT.js","assets/createLucideIcon-Bwg_-ZmY.js","assets/url-policy-BhDTnem-.js","assets/escape--tmtevo9.js","assets/errors-DEpQB_-J.js","assets/limits-BnCRQNIk.js","assets/diagnostics-ChJ0-dg5.js","assets/word-space-B-ZEWhvm.js","assets/positions-DRbppBP7.js","assets/registry-CvVR9syA.js","assets/cell-layout-HXi1c4kb.js","assets/layered-39iH8fVV.js","assets/units-D8jc1D3s.js","assets/path-BWSJ1Sl8.js","assets/detect-text-osJOJNc_.js","assets/diagram-start-H6Epjmon.js","assets/frontmatter-CvEapnBr.js","assets/char-codes-Cn2Kzq5S.js","assets/writer-BXeH2K74.js","assets/style-CylL-MUq.js","assets/base-scales-i-QV_uCQ.js","assets/vocabulary-0Q4NT8dZ.js","assets/fonts-hf2mFuId.js","assets/redux-DeHMxsTL.js","assets/geometry-CpZHix47.js","assets/inert-Dd8wYFtP.js","assets/_plugin-vue_export-helper-K9rsuiWd.js","assets/DiagramPreview-DZChXijk.css"])))=>i.map(i=>d[i]);
import{D as h,E as re,G as Se,M as g,N as Z,O as n,P as Te,S as L,T as l,X as o,Z as I,at as Ee,bt as v,c as ee,ct as oe,gt as m,i as De,j as $,lt as G,m as Le,mt as $e,o as je,ot as Pe,q as ne,tt as Re,v as ie,w as C,wt as r,x as Ne,xt as d,y as Oe}from"./vendor-vue-B-NYVuDz.js";import{t as Ae}from"./arrow-left-L0zLGC6x.js";import{t as Ie}from"./file-plus-corner-BzMeL0vU.js";import{t as Ue}from"./loader-circle-5a7Y9ygG.js";import{t as Me}from"./play-DoqjzG-T.js";import{t as Fe}from"./save-BU-gnHuS.js";import{t as Ve}from"./sparkles-CFIgIuNC.js";import{t as qe}from"./square-DLhdaYSA.js";import{t as Be}from"./trash-2-CDtTkeqJ.js";import{t as Ke}from"./app-BaA7MASG.js";import{t as U}from"./api-DyGj64Mw.js";import{t as Je}from"./runner-DM_IxZPB.js";import{n as Ge,t as ze}from"./StudentLayout-Uvv6Sm4k.js";var ue={python:`scores = [85, 92, 78, 95, 88]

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
`},M=[{id:"erd",name:"ERD",source:`erDiagram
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
`}],He={class:"space-y-5 pb-8"},Ye={class:"flex flex-wrap items-start justify-between gap-4"},Qe={class:"text-xl md:text-2xl font-bold text-slate-900 dark:text-white"},We={class:"mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300"},Xe=["aria-label"],Ze=["aria-pressed","onClick"],et={class:"flex flex-wrap items-center gap-2"},tt=["onClick"],at=["disabled"],st={class:"grid gap-4 xl:grid-cols-2"},lt=["aria-label"],rt={class:"h-[460px] overflow-hidden rounded-2xl border border-slate-200 dark:border-student-line bg-slate-900","aria-label":"Terminal"},ot={id:"lab-output",class:"text-sm font-semibold text-slate-900 dark:text-white"},nt={class:"mt-2 max-h-72 overflow-auto whitespace-pre-wrap font-sans text-sm leading-relaxed text-slate-700 dark:text-slate-200"},it={key:1,class:"max-w-2xl"},ut={for:"lab-input",class:"mb-1 block text-sm font-medium text-slate-900 dark:text-white"},dt={key:2,class:"text-sm text-slate-600 dark:text-slate-300"},ct={class:"text-base font-semibold text-slate-900 dark:text-white"},vt={key:0,class:"mt-2 text-sm text-red-700 dark:text-red-300"},mt={class:"mt-2 text-sm leading-relaxed text-slate-700 dark:text-slate-200"},pt={class:"mt-4 grid gap-5 md:grid-cols-2"},ht={key:0},ft={class:"text-sm font-semibold text-slate-900 dark:text-white"},bt={class:"mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"},gt={key:1},xt={class:"text-sm font-semibold text-slate-900 dark:text-white"},_t={class:"mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"},kt={class:"mt-4 text-xs text-slate-600 dark:text-slate-400"},wt={class:"flex flex-wrap items-center justify-between gap-3"},yt={id:"lab-projects",class:"text-base font-semibold text-slate-900 dark:text-white"},Ct={class:"min-w-56 flex-1"},St={for:"lab-title",class:"mb-1 block text-sm font-medium text-slate-900 dark:text-white"},Tt={class:"flex h-11 items-center gap-2 text-sm text-slate-700 dark:text-slate-200"},Et=["disabled"],Dt={key:1,role:"list",class:"mt-4 divide-y divide-slate-200 dark:divide-student-line"},Lt=["aria-current","onClick"],$t={class:"block truncate font-medium text-slate-900 dark:text-white hover:underline"},jt={class:"text-sm text-slate-600 dark:text-slate-300"},Pt={key:0,class:"flex items-center gap-2"},Rt=["onClick"],Nt=["aria-label","onClick"],Ot={key:2,class:"mt-4 text-sm text-slate-600 dark:text-slate-300"},de="elms_lab_drafts",F="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel",z="inline-flex h-11 items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60",ce="w-full rounded-xl border border-slate-300 dark:border-student-line bg-white dark:bg-student-canvas px-3 py-2 text-sm text-slate-900 dark:text-white",At=Te({__name:"ItLab",props:{projects:{},languages:{}},setup(ve){const me=Z(()=>ee(()=>import("./CodeEditor-Dzmd-k1G.js").then(a=>a.t),__vite__mapDeps([0,1,2,3,4,5,6]))),pe=Z(()=>ee(()=>import("./LabTerminal-B5JfpGz3.js"),__vite__mapDeps([7,2,8,9]))),he=Z(()=>ee(()=>import("./DiagramPreview-LJEV4AXi.js").then(a=>a.t),__vite__mapDeps([10,1,2,11,12,13,14,15,16,17,18,19,20,21,22,23,24,3,4,5,25,26,27,28,29,30,31,32,33,34,35,36,37,38]))),te=ve,fe=C(()=>Ke.locale.value==="km"),s=(a,e)=>fe.value?a:e,H=C(()=>s("មន្ទីរអនុវត្ត IT","IT Practice Lab")),S=[{id:"python",name:"Python",monaco:"python"},{id:"c",name:"C / C++",monaco:"cpp"},{id:"php",name:"PHP",monaco:"php"},{id:"javascript",name:"JavaScript",monaco:"javascript"},{id:"sql",name:"SQL",monaco:"sql"},{id:"mermaid",name:"ERD / UML / DFD",monaco:"plaintext"}].filter(a=>te.languages.includes(a.id)),u=m(S[0].id),V=C(()=>u.value==="mermaid"),ae=C(()=>S.find(a=>a.id===u.value)),x=$e({...ue,mermaid:M[0].source}),_=C({get:()=>x[u.value],set:a=>{x[u.value]=a}}),Y=m(""),be=C(()=>u.value==="python"||u.value==="c");ne(()=>{try{const a=JSON.parse(sessionStorage.getItem(de)||"null");if(a)for(const{id:e}of S)typeof a[e]=="string"&&(x[e]=a[e])}catch{}}),Pe(x,()=>{try{sessionStorage.setItem(de,JSON.stringify(x))}catch{}});const q=Ee("terminal"),P=new Je,R=m(!1);Se(()=>P.dispose());const T=m(null),N=m(""),se=C(()=>/[\u1780-\u17ff]/.test(N.value)?N.value:""),Q=async()=>{if(R.value||u.value==="mermaid"||!q.value)return;R.value=!0,N.value="";const a=q.value,{name:e}=ae.value;a.begin(`Running ${e}...`),T.value={text:s(`កំពុងដំណើរការ ${e}… លើកដំបូងត្រូវទាញយកភាសាសិន។`,`Running ${e}… The first run downloads the language.`),ok:!0};const t=await P.run(u.value,_.value,Y.value,(i,D)=>{N.value+=i,a.write(i,D)});if(R.value=!1,t.reason==="exit"){const i=t.code===0;a.end(`Finished (exit code ${t.code}, ${(t.ms/1e3).toFixed(2)} s)`,i),T.value={text:i?s("បានបញ្ចប់","Finished"):s("កម្មវិធីមានកំហុស។ សូមមើលក្នុង terminal។","The program has an error. See the terminal."),ok:i};return}const[c,y]={timeout:["Stopped: the program ran longer than 10 seconds.",s("បានបញ្ឈប់៖ កម្មវិធីដំណើរការលើស ១០ វិនាទី។ ពិនិត្យមើល loop ដែលមិនចប់។","Stopped: the program ran longer than 10 seconds. Check for an endless loop.")],stopped:["Stopped",s("បានបញ្ឈប់","Stopped")],"load-failed":[`${e} could not be loaded.`,s(`មិនអាចផ្ទុក ${e} បានទេ។ ពិនិត្យអ៊ីនធឺណិត ហើយសាកល្បងម្ដងទៀត។`,`${e} could not be loaded. Check your internet and try again.`)]}[t.reason];a.end(c,!1),T.value={text:y,ok:!1}},B=a=>{R.value&&P.stop(),a!==u.value&&p.value&&p.value.language!==a&&(p.value=null),a!==u.value&&(T.value=null,N.value=""),u.value=a,b.value=null,j.value=""},ge=a=>{const e=q.value,[t,...c]=a.split(/\s+/),y=c.join(" ");if(t==="stop")return P.stop();if(t==="run")return void Q();if(t==="clear")return e.clear();if(t==="ls")e.write(f.value.map(i=>`${String(i.id).padEnd(6)}${i.language.padEnd(12)}${i.title}
`).join("")||`No saved projects
`);else if(t==="cat")e.write(`${_.value}
`);else if(t==="use"){const i=S.find(D=>D.id===y&&D.id!=="mermaid");i?B(i.id):e.write(`use python | c | php | javascript | sql
`,!0)}else if(t==="open"){const i=f.value.find(D=>String(D.id)===y||D.title===y);i?X(i):e.write(`Project not found. Type ls to see the list.
`,!0)}else t==="help"?e.write(["run          run the code (Ctrl+Enter)","use <lang>   change the language: python, c, php, javascript, sql","ls           saved projects","open <id>    open a project","cat          show the code","clear        clear the screen","Ctrl+C       stop the program"].join(`
`)+`
`):e.write(`Unknown command: ${t}. Type help.
`,!0);e.end()},f=m([...te.projects]),p=m(null),w=m(""),O=m(!1),K=m(!1),k=m(null),J=m(null),W=a=>{k.value={text:a.message,ok:!1}},xe=()=>{p.value=null,w.value="",O.value=!1,k.value=null,x[u.value]=u.value==="mermaid"?M[0].source:ue[u.value]},X=async a=>{k.value=null;try{const{project:e}=await U(`/projects/${a.id}`);B(e.language),x[e.language]=e.content,p.value=e,w.value=e.title,O.value=e.in_portfolio}catch(e){W(e)}},_e=async()=>{if(!K.value){if(!w.value.trim()){k.value={text:s("សូមដាក់ឈ្មោះគម្រោងជាមុនសិន។","Give the project a name first."),ok:!1};return}K.value=!0;try{const a={title:w.value.trim(),language:u.value,content:_.value,in_portfolio:O.value},{project:e}=p.value?await U(`/projects/${p.value.id}`,"PUT",a):await U("/projects","POST",a);f.value=[e,...f.value.filter(t=>t.id!==e.id)],p.value=e,k.value={text:s("បានរក្សាទុក","Saved"),ok:!0}}catch(a){W(a)}finally{K.value=!1}}},ke=async a=>{J.value=null;try{await U(`/projects/${a.id}`,"DELETE"),f.value=f.value.filter(e=>e.id!==a.id),p.value?.id===a.id&&(p.value=null),k.value={text:s("បានលុប","Deleted"),ok:!0}}catch(e){W(e)}};ne(()=>{const a=new URLSearchParams(window.location.search),e=S.find(i=>i.id===a.get("tool"));e&&B(e.id);const t=M[Number(a.get("diagram"))];e?.id==="mermaid"&&t&&M.some(i=>i.source===x.mermaid)&&(x.mermaid=t.source);const c=Number(a.get("project")),y=f.value.find(i=>i.id===c);y&&X(y)});const we=je(),ye=C(()=>Ge("/student/ai-tutor/chat",we.props.student_permissions??null)),b=m(null),j=m(""),E=m(!1),Ce=async()=>{if(E.value)return;E.value=!0,b.value=null,j.value="";const a=u.value;try{const e=await U("/ai/code","POST",{code:_.value,language:a==="mermaid"?"mermaid diagram":a,task:w.value.trim()||"IT practice lab"});u.value===a&&(b.value=e.review)}catch(e){j.value=e.message}finally{E.value=!1}},le=`${z} bg-blue-600 text-white hover:bg-blue-700`,A=`${z} border border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5`;return(a,e)=>(o(),re(ze,{title:H.value,breadcrumbs:[{label:"Dashboard",href:"/student/dashboard"},{label:s("មជ្ឈមណ្ឌលអនុវត្ត","Virtual Practice Hub"),href:"/student/practice-lab"},{label:H.value}]},{default:oe(()=>[l("div",He,[l("header",Ye,[l("div",null,[l("h1",Qe,r(H.value),1),l("p",We,r(s("សរសេរកូដ ហើយដំណើរការវាដោយផ្ទាល់ក្នុង browser របស់អ្នក ឬគូរដ្យាក្រាម ERD, UML និង DFD។","Write code and run it right in your browser, or draw ERD, UML and DFD diagrams.")),1)]),g(v(De),{href:"/student/practice-lab",class:d(A)},{default:oe(()=>[g(v(Ae),{class:"h-4 w-4","aria-hidden":"true"}),$(r(s("មន្ទីរទាំងអស់","All labs")),1)]),_:1})]),l("div",{class:"flex flex-wrap gap-2",role:"group","aria-label":s("ភាសា ឬឧបករណ៍","Language or tool")},[(o(!0),n(L,null,I(v(S),t=>(o(),n("button",{key:t.id,type:"button","aria-pressed":u.value===t.id,class:d(["h-10 rounded-full border px-4 text-sm font-medium transition-colors",u.value===t.id?"border-blue-600 bg-blue-600 text-white":"border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5"]),onClick:c=>B(t.id)},r(t.name),11,Ze))),128))],8,Xe),l("div",et,[V.value?(o(!0),n(L,{key:1},I(v(M),t=>(o(),n("button",{key:t.id,type:"button",class:d(A),onClick:c=>_.value=t.source},r(t.name),9,tt))),128)):(o(),n(L,{key:0},[R.value?(o(),n("button",{key:1,type:"button",class:d([z,"bg-red-600 text-white hover:bg-red-700"]),onClick:e[0]||(e[0]=t=>v(P).stop())},[g(v(qe),{class:"h-4 w-4","aria-hidden":"true"}),$(r(s("បញ្ឈប់","Stop")),1)],2)):(o(),n("button",{key:0,type:"button",class:d(le),onClick:Q},[g(v(Me),{class:"h-4 w-4","aria-hidden":"true"}),$(r(s("ដំណើរការ","Run")),1)]))],64)),ye.value?(o(),n("button",{key:2,type:"button",class:d(A),disabled:E.value||!_.value.trim(),onClick:Ce},[(o(),re(Re(E.value?v(Ue):v(Ve)),{class:d(["h-4 w-4",E.value&&"animate-spin"]),"aria-hidden":"true"},null,8,["class"])),$(" "+r(E.value?s("AI កំពុងពិនិត្យ…","AI is checking…"):s("ឱ្យ AI ពិនិត្យ","Review with AI")),1)],8,at)):h("",!0),V.value?h("",!0):(o(),n("span",{key:3,role:"status",class:d(["text-sm",T.value&&!T.value.ok?"text-red-700 dark:text-red-300":"text-slate-600 dark:text-slate-300"])},r(T.value?.text??"Ctrl + Enter"),3))]),l("div",st,[l("section",{class:d([F,"h-[460px] overflow-hidden"]),"aria-label":s("កម្មវិធីសរសេរកូដ","Code editor")},[g(v(me),{modelValue:_.value,"onUpdate:modelValue":e[1]||(e[1]=t=>_.value=t),language:ae.value.monaco,label:s("កម្មវិធីសរសេរកូដ","Code editor"),onRun:Q},null,8,["modelValue","language","label"])],10,lt),G(l("section",rt,[g(v(pe),{ref_key:"terminal",ref:q,onCommand:ge},null,512)],512),[[Oe,!V.value]]),V.value?(o(),n("section",{key:0,class:d([F,"h-[460px] overflow-hidden"])},[g(v(he),{source:_.value,name:w.value||"diagram",t:s},null,8,["source","name"])],2)):h("",!0)]),se.value?(o(),n("section",{key:0,class:d([F,"p-5"]),"aria-labelledby":"lab-output"},[l("h2",ot,r(s("លទ្ធផលជាអក្សរខ្មែរ","Output in Khmer script")),1),l("pre",nt,r(se.value),1)],2)):h("",!0),be.value?(o(),n("div",it,[l("label",ut,r(s("ទិន្នន័យបញ្ចូល (input / scanf) មួយបន្ទាត់ម្ដង","Program input (input / scanf), one line each")),1),G(l("textarea",{id:"lab-input","onUpdate:modelValue":e[2]||(e[2]=t=>Y.value=t),rows:"2",class:d([ce,"font-mono"])},null,2),[[ie,Y.value]])])):h("",!0),u.value==="c"?(o(),n("p",dt,r(s("មន្ទីរនេះគាំទ្រមូលដ្ឋាន C/C++ (អថេរ loop អនុគមន៍ array pointer)។ struct និង class មិនទាន់គាំទ្រទេ។","This lab covers the basics of C/C++ (variables, loops, functions, arrays, pointers). struct and class are not supported.")),1)):h("",!0),b.value||j.value?(o(),n("section",{key:3,class:d([F,"p-5"]),"aria-live":"polite"},[l("h2",ct,r(s("មតិពី AI","AI review")),1),j.value?(o(),n("p",vt,r(j.value),1)):h("",!0),b.value?(o(),n(L,{key:1},[l("p",mt,r(b.value.summary),1),l("div",pt,[b.value.bugs?.length?(o(),n("div",ht,[l("h3",ft,r(s("កំហុសដែលត្រូវកែ","Problems to fix")),1),l("ul",bt,[(o(!0),n(L,null,I(b.value.bugs,(t,c)=>(o(),n("li",{key:c},r(t),1))),128))])])):h("",!0),b.value.best_practices?.length?(o(),n("div",gt,[l("h3",xt,r(s("ការណែនាំ","Suggestions")),1),l("ul",_t,[(o(!0),n(L,null,I(b.value.best_practices,(t,c)=>(o(),n("li",{key:c},r(t),1))),128))])])):h("",!0)]),l("p",kt,r(s("AI អាចខុស។ សូមពិនិត្យដោយខ្លួនឯងផង។","AI can be wrong. Check the answer yourself.")),1)],64)):h("",!0)],2)):h("",!0),l("section",{class:d([F,"p-5"]),"aria-labelledby":"lab-projects"},[l("div",wt,[l("h2",yt,r(s("គម្រោងរបស់ខ្ញុំ","My projects"))+" ("+r(f.value.length)+")",1),l("button",{type:"button",class:d(A),onClick:xe},[g(v(Ie),{class:"h-4 w-4","aria-hidden":"true"}),$(r(s("គម្រោងថ្មី","New project")),1)])]),l("form",{class:"mt-4 flex flex-wrap items-end gap-3",onSubmit:Ne(_e,["prevent"])},[l("div",Ct,[l("label",St,r(s("ឈ្មោះគម្រោង","Project name")),1),G(l("input",{id:"lab-title","onUpdate:modelValue":e[3]||(e[3]=t=>w.value=t),maxlength:"120",class:d([ce,"h-11"])},null,2),[[ie,w.value]])]),l("label",Tt,[G(l("input",{"onUpdate:modelValue":e[4]||(e[4]=t=>O.value=t),type:"checkbox",class:"h-4 w-4 accent-blue-600"},null,512),[[Le,O.value]]),$(r(s("បង្ហាញក្នុងសំណុំស្នាដៃ","Show in my portfolio")),1)]),l("button",{type:"submit",class:d(le),disabled:K.value},[g(v(Fe),{class:"h-4 w-4","aria-hidden":"true"}),$(r(p.value?s("រក្សាទុកការកែ","Save changes"):s("រក្សាទុក","Save")),1)],8,Et)],32),k.value?(o(),n("p",{key:0,role:"status",class:d(["mt-3 text-sm",k.value.ok?"text-emerald-700 dark:text-emerald-300":"text-red-700 dark:text-red-300"])},r(k.value.text),3)):h("",!0),f.value.length?(o(),n("ul",Dt,[(o(!0),n(L,null,I(f.value,t=>(o(),n("li",{key:t.id,class:"flex items-center justify-between gap-3 py-2"},[l("button",{type:"button",class:"min-w-0 flex-1 py-2 text-left","aria-current":p.value?.id===t.id||void 0,onClick:c=>X(t)},[l("span",$t,r(t.title),1),l("span",jt,r(v(S).find(c=>c.id===t.language)?.name)+r(t.in_portfolio?` · ${s("ក្នុងសំណុំស្នាដៃ","In portfolio")}`:""),1)],8,Lt),J.value===t.id?(o(),n("div",Pt,[l("button",{type:"button",class:d([z,"bg-red-600 text-white hover:bg-red-700"]),onClick:c=>ke(t)},r(s("លុប","Delete")),11,Rt),l("button",{type:"button",class:d(A),onClick:e[5]||(e[5]=c=>J.value=null)},r(s("បោះបង់","Cancel")),1)])):(o(),n("button",{key:1,type:"button",class:"grid h-11 w-11 shrink-0 place-items-center rounded-full text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5","aria-label":`${s("លុប","Delete")} ${t.title}`,onClick:c=>J.value=t.id},[g(v(Be),{class:"h-4 w-4","aria-hidden":"true"})],8,Nt))]))),128))])):(o(),n("p",Ot,r(s("មិនទាន់មានគម្រោងរក្សាទុកទេ។","No saved projects yet.")),1))],2)])]),_:1},8,["title","breadcrumbs"]))}}),Qt=At;export{Qt as default};
