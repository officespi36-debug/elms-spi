const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["assets/CodeEditor-CrKKjiyc.js","assets/vendor-vue-1uz2OmGx.js","assets/app-dB42-fNQ.js","assets/classPrivateFieldGet2-CXpakVwf.js","assets/toasteventbus-mM05biYo.js","assets/app-7n2clpoz.css","assets/app-CQXqyTm3.css","assets/editor.api-drnocGJe.js","assets/editor-DK0p5gm_.css","assets/CodeEditor-B8qvNj6Q.css","assets/LabTerminal-Cg0TbK72.js","assets/LabTerminal-BdKlxYby.css","assets/DiagramPreview-CbCjH9hD.js","assets/units-D8jc1D3s.js","assets/limits-hKWvbe_w.js","assets/diagnostics-CQQIPAZ7.js","assets/word-space-B-ZEWhvm.js","assets/errors-D3ndaE14.js","assets/positions-NK12bDoM.js","assets/fonts-hf2mFuId.js","assets/table-CC4DlNmL.js","assets/base-scales-8HiyppuN.js","assets/layered-BmiX-2aX.js","assets/escape--tmtevo9.js","assets/url-policy-BhDTnem-.js","assets/writer-ui3qeDhL.js","assets/path-DZOSDFDA.js","assets/style-B9QS4tQ-.js","assets/inline-CM4dsFSc.js","assets/preprocess-DOG9TeYe.js","assets/frontmatter-FB2WLyG1.js","assets/char-codes-Cn2Kzq5S.js","assets/vocabulary-0Q4NT8dZ.js","assets/palette-source-Mns9qZpQ.js","assets/registry-BhPrUvPG.js","assets/diagram-start-DbAccjsK.js","assets/detect-text-osJOJNc_.js","assets/cell-layout-HXi1c4kb.js","assets/config-snapshot-Klt8M8Oc.js","assets/inert-BugKwwaD.js","assets/analysis-cache-ooRKjleg.js","assets/redux-CcvBXVdu.js","assets/geometry-CpZHix47.js","assets/download-CCvV4lK8.js","assets/createLucideIcon-D4SVW1GR.js","assets/_plugin-vue_export-helper-K9rsuiWd.js","assets/DiagramPreview-DZChXijk.css"])))=>i.map(i=>d[i]);
import{A as L,C,D as n,E as h,K as re,M as Z,N as Se,T as oe,W as Te,X as O,Y as o,_ as ne,_t as v,at as Ee,b as De,c as ee,ct as z,et as Le,ft as m,i as $e,it as je,j as g,o as Re,p as Pe,st as ie,ut as Ne,v as Ae,vt as d,w as l,x as $,xt as r}from"./vendor-vue-1uz2OmGx.js";import{t as Ie}from"./app-dB42-fNQ.js";import{t as Oe}from"./arrow-left-x2cD7cHG.js";import{n as Ue,t as Me}from"./StudentLayout-NAMjHEJc.js";import{t as Fe}from"./file-plus-corner-GuyENnQx.js";import{t as Ve}from"./loader-circle-CeGYNH63.js";import{t as qe}from"./play-BwK7ecxT.js";import{t as Ke}from"./save-CcbNGEB5.js";import{t as Be}from"./sparkles-B30cG3y-.js";import{t as Je}from"./square-Ba8HLfqp.js";import{t as ze}from"./trash-2-gFnz-Rx1.js";import{t as Ge}from"./runner-CLvZAYa-.js";import{t as U}from"./api-B7AhVcjI.js";var ue={python:`scores = [85, 92, 78, 95, 88]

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
`}],Ye={class:"space-y-5 pb-8"},He={class:"flex flex-wrap items-start justify-between gap-4"},We={class:"text-xl md:text-2xl font-bold text-slate-900 dark:text-white"},Qe={class:"mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300"},Xe=["aria-label"],Ze=["aria-pressed","onClick"],et={class:"flex flex-wrap items-center gap-2"},tt=["onClick"],at=["disabled"],st={class:"grid gap-4 xl:grid-cols-2"},lt=["aria-label"],rt={class:"h-[460px] overflow-hidden rounded-2xl border border-slate-200 dark:border-student-line bg-slate-900","aria-label":"Terminal"},ot={id:"lab-output",class:"text-sm font-semibold text-slate-900 dark:text-white"},nt={class:"mt-2 max-h-72 overflow-auto whitespace-pre-wrap font-sans text-sm leading-relaxed text-slate-700 dark:text-slate-200"},it={key:1,class:"max-w-2xl"},ut={for:"lab-input",class:"mb-1 block text-sm font-medium text-slate-900 dark:text-white"},dt={key:2,class:"text-sm text-slate-600 dark:text-slate-300"},ct={class:"text-base font-semibold text-slate-900 dark:text-white"},vt={key:0,class:"mt-2 text-sm text-red-700 dark:text-red-300"},mt={class:"mt-2 text-sm leading-relaxed text-slate-700 dark:text-slate-200"},pt={class:"mt-4 grid gap-5 md:grid-cols-2"},ht={key:0},ft={class:"text-sm font-semibold text-slate-900 dark:text-white"},bt={class:"mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"},gt={key:1},xt={class:"text-sm font-semibold text-slate-900 dark:text-white"},_t={class:"mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-200"},kt={class:"mt-4 text-xs text-slate-600 dark:text-slate-400"},wt={class:"flex flex-wrap items-center justify-between gap-3"},yt={id:"lab-projects",class:"text-base font-semibold text-slate-900 dark:text-white"},Ct={class:"min-w-56 flex-1"},St={for:"lab-title",class:"mb-1 block text-sm font-medium text-slate-900 dark:text-white"},Tt={class:"flex h-11 items-center gap-2 text-sm text-slate-700 dark:text-slate-200"},Et=["disabled"],Dt={key:1,role:"list",class:"mt-4 divide-y divide-slate-200 dark:divide-student-line"},Lt=["aria-current","onClick"],$t={class:"block truncate font-medium text-slate-900 dark:text-white hover:underline"},jt={class:"text-sm text-slate-600 dark:text-slate-300"},Rt={key:0,class:"flex items-center gap-2"},Pt=["onClick"],Nt=["aria-label","onClick"],At={key:2,class:"mt-4 text-sm text-slate-600 dark:text-slate-300"},de="elms_lab_drafts",F="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel",G="inline-flex h-11 items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60",ce="w-full rounded-xl border border-slate-300 dark:border-student-line bg-white dark:bg-student-canvas px-3 py-2 text-sm text-slate-900 dark:text-white",It=Se({__name:"ItLab",props:{projects:{},languages:{}},setup(ve){const me=Z(()=>ee(()=>import("./CodeEditor-CrKKjiyc.js"),__vite__mapDeps([0,1,2,3,4,5,6,7,8,9]))),pe=Z(()=>ee(()=>import("./LabTerminal-Cg0TbK72.js"),__vite__mapDeps([10,1,11]))),he=Z(()=>ee(()=>import("./DiagramPreview-CbCjH9hD.js"),__vite__mapDeps([12,1,2,3,4,5,6,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,36,37,38,39,40,41,42,43,44,45,46]))),te=ve,fe=C(()=>Ie.locale.value==="km"),s=(a,e)=>fe.value?a:e,Y=C(()=>s("មន្ទីរអនុវត្ត IT","IT Practice Lab")),S=[{id:"python",name:"Python",monaco:"python"},{id:"c",name:"C / C++",monaco:"cpp"},{id:"php",name:"PHP",monaco:"php"},{id:"javascript",name:"JavaScript",monaco:"javascript"},{id:"sql",name:"SQL",monaco:"sql"},{id:"mermaid",name:"ERD / UML / DFD",monaco:"plaintext"}].filter(a=>te.languages.includes(a.id)),u=m(S[0].id),V=C(()=>u.value==="mermaid"),ae=C(()=>S.find(a=>a.id===u.value)),x=Ne({...ue,mermaid:M[0].source}),_=C({get:()=>x[u.value],set:a=>{x[u.value]=a}}),H=m(""),be=C(()=>u.value==="python"||u.value==="c");re(()=>{try{const a=JSON.parse(sessionStorage.getItem(de)||"null");if(a)for(const{id:e}of S)typeof a[e]=="string"&&(x[e]=a[e])}catch{}}),Ee(x,()=>{try{sessionStorage.setItem(de,JSON.stringify(x))}catch{}});const q=je("terminal"),R=new Ge,P=m(!1);Te(()=>R.dispose());const T=m(null),N=m(""),se=C(()=>/[\u1780-\u17ff]/.test(N.value)?N.value:""),W=async()=>{if(P.value||u.value==="mermaid"||!q.value)return;P.value=!0,N.value="";const a=q.value,{name:e}=ae.value;a.begin(`Running ${e}...`),T.value={text:s(`កំពុងដំណើរការ ${e}… លើកដំបូងត្រូវទាញយកភាសាសិន។`,`Running ${e}… The first run downloads the language.`),ok:!0};const t=await R.run(u.value,_.value,H.value,(i,D)=>{N.value+=i,a.write(i,D)});if(P.value=!1,t.reason==="exit"){const i=t.code===0;a.end(`Finished (exit code ${t.code}, ${(t.ms/1e3).toFixed(2)} s)`,i),T.value={text:i?s("បានបញ្ចប់","Finished"):s("កម្មវិធីមានកំហុស។ សូមមើលក្នុង terminal។","The program has an error. See the terminal."),ok:i};return}const[c,y]={timeout:["Stopped: the program ran longer than 10 seconds.",s("បានបញ្ឈប់៖ កម្មវិធីដំណើរការលើស ១០ វិនាទី។ ពិនិត្យមើល loop ដែលមិនចប់។","Stopped: the program ran longer than 10 seconds. Check for an endless loop.")],stopped:["Stopped",s("បានបញ្ឈប់","Stopped")],"load-failed":[`${e} could not be loaded.`,s(`មិនអាចផ្ទុក ${e} បានទេ។ ពិនិត្យអ៊ីនធឺណិត ហើយសាកល្បងម្ដងទៀត។`,`${e} could not be loaded. Check your internet and try again.`)]}[t.reason];a.end(c,!1),T.value={text:y,ok:!1}},K=a=>{P.value&&R.stop(),a!==u.value&&p.value&&p.value.language!==a&&(p.value=null),a!==u.value&&(T.value=null,N.value=""),u.value=a,b.value=null,j.value=""},ge=a=>{const e=q.value,[t,...c]=a.split(/\s+/),y=c.join(" ");if(t==="stop")return R.stop();if(t==="run")return void W();if(t==="clear")return e.clear();if(t==="ls")e.write(f.value.map(i=>`${String(i.id).padEnd(6)}${i.language.padEnd(12)}${i.title}
`).join("")||`No saved projects
`);else if(t==="cat")e.write(`${_.value}
`);else if(t==="use"){const i=S.find(D=>D.id===y&&D.id!=="mermaid");i?K(i.id):e.write(`use python | c | php | javascript | sql
`,!0)}else if(t==="open"){const i=f.value.find(D=>String(D.id)===y||D.title===y);i?X(i):e.write(`Project not found. Type ls to see the list.
`,!0)}else t==="help"?e.write(["run          run the code (Ctrl+Enter)","use <lang>   change the language: python, c, php, javascript, sql","ls           saved projects","open <id>    open a project","cat          show the code","clear        clear the screen","Ctrl+C       stop the program"].join(`
`)+`
`):e.write(`Unknown command: ${t}. Type help.
`,!0);e.end()},f=m([...te.projects]),p=m(null),w=m(""),A=m(!1),B=m(!1),k=m(null),J=m(null),Q=a=>{k.value={text:a.message,ok:!1}},xe=()=>{p.value=null,w.value="",A.value=!1,k.value=null,x[u.value]=u.value==="mermaid"?M[0].source:ue[u.value]},X=async a=>{k.value=null;try{const{project:e}=await U(`/projects/${a.id}`);K(e.language),x[e.language]=e.content,p.value=e,w.value=e.title,A.value=e.in_portfolio}catch(e){Q(e)}},_e=async()=>{if(!B.value){if(!w.value.trim()){k.value={text:s("សូមដាក់ឈ្មោះគម្រោងជាមុនសិន។","Give the project a name first."),ok:!1};return}B.value=!0;try{const a={title:w.value.trim(),language:u.value,content:_.value,in_portfolio:A.value},{project:e}=p.value?await U(`/projects/${p.value.id}`,"PUT",a):await U("/projects","POST",a);f.value=[e,...f.value.filter(t=>t.id!==e.id)],p.value=e,k.value={text:s("បានរក្សាទុក","Saved"),ok:!0}}catch(a){Q(a)}finally{B.value=!1}}},ke=async a=>{J.value=null;try{await U(`/projects/${a.id}`,"DELETE"),f.value=f.value.filter(e=>e.id!==a.id),p.value?.id===a.id&&(p.value=null),k.value={text:s("បានលុប","Deleted"),ok:!0}}catch(e){Q(e)}};re(()=>{const a=new URLSearchParams(window.location.search),e=S.find(i=>i.id===a.get("tool"));e&&K(e.id);const t=M[Number(a.get("diagram"))];e?.id==="mermaid"&&t&&M.some(i=>i.source===x.mermaid)&&(x.mermaid=t.source);const c=Number(a.get("project")),y=f.value.find(i=>i.id===c);y&&X(y)});const we=Re(),ye=C(()=>Ue("/student/ai-tutor/chat",we.props.student_permissions??null)),b=m(null),j=m(""),E=m(!1),Ce=async()=>{if(E.value)return;E.value=!0,b.value=null,j.value="";const a=u.value;try{const e=await U("/ai/code","POST",{code:_.value,language:a==="mermaid"?"mermaid diagram":a,task:w.value.trim()||"IT practice lab"});u.value===a&&(b.value=e.review)}catch(e){j.value=e.message}finally{E.value=!1}},le=`${G} bg-blue-600 text-white hover:bg-blue-700`,I=`${G} border border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5`;return(a,e)=>(o(),oe(Me,{title:Y.value,breadcrumbs:[{label:"Dashboard",href:"/student/dashboard"},{label:s("មជ្ឈមណ្ឌលអនុវត្ត","Virtual Practice Hub"),href:"/student/practice-lab"},{label:Y.value}]},{default:ie(()=>[l("div",Ye,[l("header",He,[l("div",null,[l("h1",We,r(Y.value),1),l("p",Qe,r(s("សរសេរកូដ ហើយដំណើរការវាដោយផ្ទាល់ក្នុង browser របស់អ្នក ឬគូរដ្យាក្រាម ERD, UML និង DFD។","Write code and run it right in your browser, or draw ERD, UML and DFD diagrams.")),1)]),g(v($e),{href:"/student/practice-lab",class:d(I)},{default:ie(()=>[g(v(Oe),{class:"h-4 w-4","aria-hidden":"true"}),L(r(s("មន្ទីរទាំងអស់","All labs")),1)]),_:1})]),l("div",{class:"flex flex-wrap gap-2",role:"group","aria-label":s("ភាសា ឬឧបករណ៍","Language or tool")},[(o(!0),n($,null,O(v(S),t=>(o(),n("button",{key:t.id,type:"button","aria-pressed":u.value===t.id,class:d(["h-10 rounded-full border px-4 text-sm font-medium transition-colors",u.value===t.id?"border-blue-600 bg-blue-600 text-white":"border-slate-300 dark:border-student-line text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5"]),onClick:c=>K(t.id)},r(t.name),11,Ze))),128))],8,Xe),l("div",et,[V.value?(o(!0),n($,{key:1},O(v(M),t=>(o(),n("button",{key:t.id,type:"button",class:d(I),onClick:c=>_.value=t.source},r(t.name),9,tt))),128)):(o(),n($,{key:0},[P.value?(o(),n("button",{key:1,type:"button",class:d([G,"bg-red-600 text-white hover:bg-red-700"]),onClick:e[0]||(e[0]=t=>v(R).stop())},[g(v(Je),{class:"h-4 w-4","aria-hidden":"true"}),L(r(s("បញ្ឈប់","Stop")),1)],2)):(o(),n("button",{key:0,type:"button",class:d(le),onClick:W},[g(v(qe),{class:"h-4 w-4","aria-hidden":"true"}),L(r(s("ដំណើរការ","Run")),1)]))],64)),ye.value?(o(),n("button",{key:2,type:"button",class:d(I),disabled:E.value||!_.value.trim(),onClick:Ce},[(o(),oe(Le(E.value?v(Ve):v(Be)),{class:d(["h-4 w-4",E.value&&"animate-spin"]),"aria-hidden":"true"},null,8,["class"])),L(" "+r(E.value?s("AI កំពុងពិនិត្យ…","AI is checking…"):s("ឱ្យ AI ពិនិត្យ","Review with AI")),1)],8,at)):h("",!0),V.value?h("",!0):(o(),n("span",{key:3,role:"status",class:d(["text-sm",T.value&&!T.value.ok?"text-red-700 dark:text-red-300":"text-slate-600 dark:text-slate-300"])},r(T.value?.text??"Ctrl + Enter"),3))]),l("div",st,[l("section",{class:d([F,"h-[460px] overflow-hidden"]),"aria-label":s("កម្មវិធីសរសេរកូដ","Code editor")},[g(v(me),{modelValue:_.value,"onUpdate:modelValue":e[1]||(e[1]=t=>_.value=t),language:ae.value.monaco,label:s("កម្មវិធីសរសេរកូដ","Code editor"),onRun:W},null,8,["modelValue","language","label"])],10,lt),z(l("section",rt,[g(v(pe),{ref_key:"terminal",ref:q,onCommand:ge},null,512)],512),[[Ae,!V.value]]),V.value?(o(),n("section",{key:0,class:d([F,"h-[460px] overflow-hidden"])},[g(v(he),{source:_.value,name:w.value||"diagram",t:s},null,8,["source","name"])],2)):h("",!0)]),se.value?(o(),n("section",{key:0,class:d([F,"p-5"]),"aria-labelledby":"lab-output"},[l("h2",ot,r(s("លទ្ធផលជាអក្សរខ្មែរ","Output in Khmer script")),1),l("pre",nt,r(se.value),1)],2)):h("",!0),be.value?(o(),n("div",it,[l("label",ut,r(s("ទិន្នន័យបញ្ចូល (input / scanf) មួយបន្ទាត់ម្ដង","Program input (input / scanf), one line each")),1),z(l("textarea",{id:"lab-input","onUpdate:modelValue":e[2]||(e[2]=t=>H.value=t),rows:"2",class:d([ce,"font-mono"])},null,2),[[ne,H.value]])])):h("",!0),u.value==="c"?(o(),n("p",dt,r(s("មន្ទីរនេះគាំទ្រមូលដ្ឋាន C/C++ (អថេរ loop អនុគមន៍ array pointer)។ struct និង class មិនទាន់គាំទ្រទេ។","This lab covers the basics of C/C++ (variables, loops, functions, arrays, pointers). struct and class are not supported.")),1)):h("",!0),b.value||j.value?(o(),n("section",{key:3,class:d([F,"p-5"]),"aria-live":"polite"},[l("h2",ct,r(s("មតិពី AI","AI review")),1),j.value?(o(),n("p",vt,r(j.value),1)):h("",!0),b.value?(o(),n($,{key:1},[l("p",mt,r(b.value.summary),1),l("div",pt,[b.value.bugs?.length?(o(),n("div",ht,[l("h3",ft,r(s("កំហុសដែលត្រូវកែ","Problems to fix")),1),l("ul",bt,[(o(!0),n($,null,O(b.value.bugs,(t,c)=>(o(),n("li",{key:c},r(t),1))),128))])])):h("",!0),b.value.best_practices?.length?(o(),n("div",gt,[l("h3",xt,r(s("ការណែនាំ","Suggestions")),1),l("ul",_t,[(o(!0),n($,null,O(b.value.best_practices,(t,c)=>(o(),n("li",{key:c},r(t),1))),128))])])):h("",!0)]),l("p",kt,r(s("AI អាចខុស។ សូមពិនិត្យដោយខ្លួនឯងផង។","AI can be wrong. Check the answer yourself.")),1)],64)):h("",!0)],2)):h("",!0),l("section",{class:d([F,"p-5"]),"aria-labelledby":"lab-projects"},[l("div",wt,[l("h2",yt,r(s("គម្រោងរបស់ខ្ញុំ","My projects"))+" ("+r(f.value.length)+")",1),l("button",{type:"button",class:d(I),onClick:xe},[g(v(Fe),{class:"h-4 w-4","aria-hidden":"true"}),L(r(s("គម្រោងថ្មី","New project")),1)])]),l("form",{class:"mt-4 flex flex-wrap items-end gap-3",onSubmit:De(_e,["prevent"])},[l("div",Ct,[l("label",St,r(s("ឈ្មោះគម្រោង","Project name")),1),z(l("input",{id:"lab-title","onUpdate:modelValue":e[3]||(e[3]=t=>w.value=t),maxlength:"120",class:d([ce,"h-11"])},null,2),[[ne,w.value]])]),l("label",Tt,[z(l("input",{"onUpdate:modelValue":e[4]||(e[4]=t=>A.value=t),type:"checkbox",class:"h-4 w-4 accent-blue-600"},null,512),[[Pe,A.value]]),L(r(s("បង្ហាញក្នុងសំណុំស្នាដៃ","Show in my portfolio")),1)]),l("button",{type:"submit",class:d(le),disabled:B.value},[g(v(Ke),{class:"h-4 w-4","aria-hidden":"true"}),L(r(p.value?s("រក្សាទុកការកែ","Save changes"):s("រក្សាទុក","Save")),1)],8,Et)],32),k.value?(o(),n("p",{key:0,role:"status",class:d(["mt-3 text-sm",k.value.ok?"text-emerald-700 dark:text-emerald-300":"text-red-700 dark:text-red-300"])},r(k.value.text),3)):h("",!0),f.value.length?(o(),n("ul",Dt,[(o(!0),n($,null,O(f.value,t=>(o(),n("li",{key:t.id,class:"flex items-center justify-between gap-3 py-2"},[l("button",{type:"button",class:"min-w-0 flex-1 py-2 text-left","aria-current":p.value?.id===t.id||void 0,onClick:c=>X(t)},[l("span",$t,r(t.title),1),l("span",jt,r(v(S).find(c=>c.id===t.language)?.name)+r(t.in_portfolio?` · ${s("ក្នុងសំណុំស្នាដៃ","In portfolio")}`:""),1)],8,Lt),J.value===t.id?(o(),n("div",Rt,[l("button",{type:"button",class:d([G,"bg-red-600 text-white hover:bg-red-700"]),onClick:c=>ke(t)},r(s("លុប","Delete")),11,Pt),l("button",{type:"button",class:d(I),onClick:e[5]||(e[5]=c=>J.value=null)},r(s("បោះបង់","Cancel")),1)])):(o(),n("button",{key:1,type:"button",class:"grid h-11 w-11 shrink-0 place-items-center rounded-full text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5","aria-label":`${s("លុប","Delete")} ${t.title}`,onClick:c=>J.value=t.id},[g(v(ze),{class:"h-4 w-4","aria-hidden":"true"})],8,Nt))]))),128))])):(o(),n("p",At,r(s("មិនទាន់មានគម្រោងរក្សាទុកទេ។","No saved projects yet.")),1))],2)])]),_:1},8,["title","breadcrumbs"]))}}),Wt=It;export{Wt as default};
