import{t as te}from"./hash-CEskaM7K.js";import{c as H,o as ne}from"./TermPane-1GA5-o9Q.js";var g=class extends Error{},z="(known after apply)",v=e=>e===null?"":typeof e=="object"?JSON.stringify(e):String(e),Y={upper:e=>v(e).toUpperCase(),lower:e=>v(e).toLowerCase(),length:e=>typeof e=="string"||Array.isArray(e)?e.length:Object.keys(e??{}).length,join:(e,w)=>w.map(v).join(v(e)),tostring:e=>v(e),jsonencode:e=>JSON.stringify(e),trimspace:e=>v(e).trim(),list:()=>"list",set:()=>"set",map:()=>"map",object:()=>"object"},K=(e,w)=>{let t=0;const S=()=>e.slice(0,t).split(`
`).length,o=c=>{throw new g(`Error: ${c}

  on ${w} line ${S()}`)},a=(c=!0)=>{for(;;){const f=e.slice(t).match(c?/^(?:\s+|#[^\n]*|\/\/[^\n]*|\/\*[\s\S]*?\*\/)/:/^(?:[ \t]+|#[^\n]*|\/\/[^\n]*)/);if(!f)return;t+=f[0].length}},I=()=>{const c=e.slice(t).match(/^[A-Za-z_][\w-]*/);return c&&(t+=c[0].length),c?.[0]},y=c=>(a(),e.startsWith(c,t)?(t+=c.length,!0):!1),C=()=>{const c=[];let f="";const d=()=>{const s=f;c.push(()=>s),f=""};for(;;){if((t>=e.length||e[t]===`
`)&&o("Unterminated string: the quote is not closed"),e[t]==='"')return t++,d(),s=>c.map(h=>v(h(s))).join("");e[t]==="\\"?(f+={n:`
`,t:"	",'"':'"',"\\":"\\"}[e[t+1]]??e[t+1],t+=2):e.startsWith("${",t)?(t+=2,d(),c.push(j()),y("}")||o("Missing } after ${")):f+=e[t++]}},_=()=>{if(a(),e[t]==='"')return t++,C();const c=e.slice(t).match(/^<<(-?)(\w+)\n([\s\S]*?)\n?[ \t]*\2(?=\n|$)/);if(c){t+=c[0].length;const h=c[3].split(`
`),E=c[1]?Math.min(...h.filter(R=>R.trim()).map(R=>R.match(/^ */)[0].length)):0,O=`"${h.map(R=>R.slice(Number.isFinite(E)?E:0)).join(`
`).replace(/\\/g,"\\\\").replace(/"/g,'\\"').replace(/\n/g,"\\n")}\\n"`,x={source:e,i:t};e=O,t=1;const N=C();return{source:e,i:t}=x,N}const f=e.slice(t).match(/^-?\d+(\.\d+)?/);if(f)return t+=f[0].length,()=>Number(f[0]);if(y("[")){const h=[];for(;!y("]");)t>=e.length&&o("Missing ]"),h.push(j()),y(",");return E=>h.map(O=>O(E))}if(y("{")){const h=[];for(;!y("}");){t>=e.length&&o("Missing }");const E=e[t]==='"'?(t++,v(C()(()=>""))):I()??o("Invalid key in a map");!y("=")&&!y(":")&&o("Missing = in a map"),h.push([E,j()]),y(",")}return E=>Object.fromEntries(h.map(([O,x])=>[O,x(E)]))}if(y("(")){const h=j();return y(")")||o("Missing )"),h}const d=I();if(!d)return o("Invalid expression: a value is expected here");if(d==="true"||d==="false")return()=>d==="true";if(d==="null")return()=>null;if(/^(string|number|bool|any)$/.test(d))return()=>d;if(e[t]==="("){t++;const h=[];for(;!y(")");)t>=e.length&&o("Missing )"),h.push(j()),y(",");return Object.hasOwn(Y,d)||o(`Call to unknown function "${d}" (this simulator has: ${Object.keys(Y).join(", ")})`),E=>Y[d](...h.map(O=>O(E)))}const s=[d];for(;;)if(e[t]===".")t++,s.push(I()??o("Invalid reference"));else if(e[t]==="["){t++;const h=j()(()=>o("Only a number or a text can stand here"));y("]")||o("Missing ]"),s.push(h)}else break;return s.length<2&&o(`Invalid reference: "${d}" alone means nothing. A text needs quotes: "${d}"`),h=>h(s)};function j(){const c=_();a(!1);const f=e.slice(t).match(/^(==|!=|\+|-|\*|\?)/)?.[0];if(!f)return c;if(t+=f.length,f==="?"){const O=j();y(":")||o("Missing : after ?");const x=j();return N=>c(N)?O(N):x(N)}const d=_(),s=O=>{const[x,N]=[c(O),d(O)];return f==="=="?x===N:f==="!="?x!==N:f==="+"?Number(x)+Number(N):f==="-"?Number(x)-Number(N):Number(x)*Number(N)};if(!y("?"))return s;const h=j();y(":")||o("Missing : after ?");const E=j();return O=>s(O)?h(O):E(O)}const J=c=>{const f={attrs:{},blocks:[]};for(;;){if(a(),t>=e.length)return c&&o("Missing }: a block is not closed"),f;if(e[t]==="}")return c||o("A } without its {"),t++,f;const d=S(),s=I()??o(`Invalid character "${e[t]}"`);if(a(!1),e[t]==="="&&e[t+1]!=="="){t++,f.attrs[s]&&o(`The argument "${s}" was already set`),f.attrs[s]=j(),a(!1),t<e.length&&!`
}\r`.includes(e[t])&&o("Missing newline after argument");continue}const h=[];for(a(!1);e[t]==='"'||/[A-Za-z_]/.test(e[t]??"");a(!1))h.push(e[t]==='"'?(t++,v(C()(()=>""))):I());e[t]!=="{"&&o(`Argument or block definition required: write ${s} = VALUE, or ${s} { ... }`),t++,f.blocks.push({type:s,labels:h,body:J(!0),file:w,line:d})}};return J(!1).blocks},L=(e,w="")=>e===z?z:Array.isArray(e)?`[${e.map(t=>L(t)).join(", ")}]`:e&&typeof e=="object"?`{
${Object.entries(e).map(([t,S])=>`${w}  ${t} = ${L(S,`${w}  `)}`).join(`
`)}
${w}}`:typeof e=="string"?JSON.stringify(e):String(e),ce=async e=>{const{host:w}=e,t=e.s.place.cwd,S=n=>`${t==="/"?"":t}/${n}`,o=e.args.map(n=>n.replace(/^--/,"-")),a=n=>e.out(`${n}
`),I={};for(let n=0;n<o.length;){const i=o[n].match(/^-var(?:=(.*))?$/);if(!i){n++;continue}const p=i[1]??o[n+1]??"";o.splice(n,i[1]===void 0?2:1);const[l,$]=p.split(/=(.*)/s);I[l]=($??"").replace(/^"(.*)"$/,"$1")}const y=n=>{const i=o.indexOf(n);return i<0?!1:(o.splice(i,1),!0)},C=y("-auto-approve");y("-no-color");const _=o.shift()??"",j=()=>Object.keys(w.files).filter(n=>H(n)===t&&n.endsWith(".tf")&&!w.files[n].d).sort(),J=()=>{try{return JSON.parse(w.files[S("terraform.tfstate")]?.c??"")}catch{return{version:4,serial:0,outputs:{},resources:[]}}},c=n=>e.write(S("terraform.tfstate"),`${JSON.stringify({...n,serial:n.serial+1},null,2)}
`),f=(n=!0)=>{const i=j();if(!i.length)throw new g(`Error: No configuration files

The directory has no Terraform configuration files (*.tf).`);const p=i.flatMap(r=>K(w.files[r].c??"",ne(r))),l=r=>`

  on ${r.file} line ${r.line}, in ${r.type} ${r.labels.map(u=>`"${u}"`).join(" ")}`,$=(r,u)=>p.filter(M=>M.type===r).map(M=>{if(M.labels.length!==u)throw new g(`Error: Missing name for ${r}: it needs ${u} label${u>1?"s":""} in quotes${l(M)}`);return M});for(const r of p)if(!["terraform","provider","variable","locals","output","resource"].includes(r.type))throw new g(`Error: Unsupported block type

Blocks of type "${r.type}" are not expected here.${l(r)}`);const m={},U=w.files[S("terraform.tfvars")]?.c,b={};if(U)for(const r of K(`x {
${U}
}`,"terraform.tfvars"))Object.assign(b,r.body.attrs);const A=r=>{throw new g(`Error: Variables not allowed: ${r.join(".")} cannot be used here`)},D=$("variable",1);for(const r of Object.keys(I))if(!D.some(u=>u.labels[0]===r))throw new g(`Error: Value for undeclared variable

A variable named "${r}" was given on the command line, but the configuration does not declare it.`);for(const r of D){const u=r.labels[0],M=r.body.attrs.type?.(A),k=Object.hasOwn(I,u)?I[u]:b[u]?b[u](A):r.body.attrs.default?r.body.attrs.default(A):void 0;if(k===void 0&&n)throw new g(`Error: No value for required variable

The variable "${u}" is not set. Give it with -var "${u}=VALUE", or in terraform.tfvars.${l(r)}`);m[u]=k===void 0?"":M==="number"&&typeof k=="string"&&/^-?\d+$/.test(k)?Number(k):k}const V=Object.assign({},...p.filter(r=>r.type==="locals").map(r=>r.body.attrs)),W=[],re=J(),F=(r,u=0)=>M=>{if(u>20)throw new g("Error: Cycle: these values need each other");const[k,q,...B]=M,T=(Z,oe)=>oe.reduce((ae,X)=>{const ee=ae?.[X];if(ee===void 0)throw new g(`Error: Unsupported attribute: "${X}" does not exist in ${M.join(".")}`);return ee},Z);if(k==="var"){if(!Object.hasOwn(m,q))throw new g(`Error: Reference to undeclared input variable

An input variable with the name "${q}" has not been declared.`);return T(m[q],B)}if(k==="local"){if(!Object.hasOwn(V,q))throw new g(`Error: Reference to undeclared local value

A local value with the name "${q}" has not been declared.`);return T(V[q](F(r,u+1)),B)}if(k==="count"&&q==="index"&&r!==null)return r;if(k==="path")return".";const P=W.find(Z=>Z.block.labels[0]===k&&Z.block.labels[1]===q);if(!P)throw new g(`Error: Reference to undeclared resource

A managed resource "${M.slice(0,2).join('" "')}" has not been declared.`);const se=typeof B[0]=="number"?B.shift():null,Q=G(P.block,se,u+1);return String(B[0]??"")==="id"?te(v(Q.content)):T(Q,B)},G=(r,u,M=0)=>{const{count:k,depends_on:q,...B}=r.body.attrs;for(const T of Object.keys(B))if(!["filename","content","file_permission"].includes(T))throw new g(`Error: Unsupported argument

An argument named "${T}" is not expected here.${l(r)}`);for(const T of["filename","content"])if(!B[T])throw new g(`Error: Missing required argument

The argument "${T}" is required, but no definition was found.${l(r)}`);return Object.fromEntries(Object.entries(B).map(([T,P])=>[T,v(P(F(u,M)))]))};for(const r of $("resource",2)){if(r.labels[0]!=="local_file")throw new g(`Error: Invalid resource type

This simulator has only the resource "local_file", not "${r.labels[0]}".${l(r)}`);if(W.some(u=>u.block.labels.join()===r.labels.join()))throw new g(`Error: Duplicate resource "${r.labels[0]}" configuration: "${r.labels[1]}" was already declared${l(r)}`);W.push({block:r,count:null})}return{list:W.flatMap(r=>{if(!r.block.body.attrs.count)return[{type:"local_file",name:r.block.labels[1],values:G(r.block,null)}];const u=Number(r.block.body.attrs.count(F(null)));if(!Number.isInteger(u)||u<0||u>50)throw new g(`Error: Invalid count: use a whole number from 0 to 50${l(r.block)}`);return Array.from({length:u},(M,k)=>({type:"local_file",name:`${r.block.labels[1]}[${k}]`,values:G(r.block,k)}))}),outputs:Object.fromEntries($("output",1).map(r=>{if(!r.body.attrs.value)throw new g(`Error: Missing required argument

The argument "value" is required.${l(r)}`);return[r.labels[0],r.body.attrs.value(F(null))]})),state:re}},d=()=>{if(!w.files[S(".terraform")])throw new g(`Error: Inconsistent dependency lock file

The provider is not installed yet. Run "terraform init" first.`)},s=n=>`${n.type}.${n.name}`,h=n=>w.files[e.path(v(n.values.filename))]?.c,E=(n,i)=>{const p=n.filter(l=>{const $=i.resources.find(m=>s(m)===s(l));return!$||h($)===void 0});return{add:p,swap:n.filter(l=>{const $=i.resources.find(m=>s(m)===s(l));return $&&!p.includes(l)&&(JSON.stringify($.values)!==JSON.stringify(l.values)||h($)!==v(l.values.content))}),gone:i.resources.filter(l=>!n.some($=>s($)===s(l)))}},O=({add:n,swap:i,gone:p},l)=>{if(!n.length&&!i.length&&!p.length)return!1;a(`Terraform will perform the following actions:
`);const $=(m,U,b,A)=>a(`  # ${s(m)} ${b}
${U} resource "${m.type}" "${m.name.replace(/\[.*/,"")}" {
${Object.entries(A).map(([D,V])=>`      ${D} = ${V===z?z:L(V)}`).join(`
`)}
    }
`);return n.forEach(m=>$(m,"\x1B[32m  +\x1B[0m","will be created",{...m.values,id:z})),i.forEach(m=>$(m,"\x1B[31m-\x1B[0m/\x1B[32m+\x1B[0m","must be replaced",{...m.values,id:z})),p.forEach(m=>$(m,"\x1B[31m  -\x1B[0m","will be destroyed",m.values)),a(`Plan: ${n.length+i.length} to add, 0 to change, ${p.length+i.length} to destroy.`),!0},x=async n=>C||(a(`
${n}
  Only 'yes' will be accepted to approve.
`),await e.io.ask("  Enter a value: ")==="yes"),N=n=>Object.entries(n).forEach(([i,p])=>a(`${i} = ${L(p)}`)),R=async()=>{switch(_){case"":case"help":case"-help":return a(`terraform init | validate | plan | apply | destroy
terraform output | state list | show

This simulator has the resource local_file:

resource "local_file" "hello" {
  filename = "hello.txt"
  content  = "Hello ELMS"
}`),0;case"version":case"-version":return a("Terraform (SPILMS simulator)"),0;case"init":return j().length?(j().forEach(n=>K(w.files[n].c??"",ne(n))),a(`Initializing the backend...
Initializing provider plugins...
- Installing hashicorp/local...`),await e.io.wait(400),w.files[S(".terraform")]||e.make(S(".terraform")),a(`
\x1B[32mTerraform has been successfully initialized!\x1B[0m`),0):(a("Terraform initialized in an empty directory!"),0);case"validate":return d(),f(!1),a("\x1B[32mSuccess!\x1B[0m The configuration is valid."),0;case"fmt":return 0;case"plan":case"apply":{d();const{list:n,outputs:i,state:p}=f(),l=E(n,p),$=JSON.stringify(i)!==JSON.stringify(p.outputs);if(!O(l,p)&&!$)return a("\x1B[32mNo changes.\x1B[0m Your infrastructure matches the configuration."),_==="apply"&&a(`
Apply complete! Resources: 0 added, 0 changed, 0 destroyed.`),0;if(_==="plan")return 0;if(!await x("Do you want to perform these actions?"))return a(`
Apply cancelled.`),1;const m=[...p.resources],U=b=>{m.splice(m.findIndex(A=>s(A)===s(b)),1)};for(const b of[...l.gone,...l.swap.map(A=>p.resources.find(D=>s(D)===s(A)))])a(`${s(b)}: Destroying...`),delete w.files[e.path(v(b.values.filename))],U(b),a(`${s(b)}: Destruction complete`);for(const b of[...l.add,...l.swap]){a(`${s(b)}: Creating...`),await e.io.wait(150);const A=e.path(v(b.values.filename));w.files[H(A)]||e.make(H(A),!0),e.write(A,v(b.values.content)),b.values.file_permission&&(w.files[A].m=parseInt(v(b.values.file_permission),8)&511),m.some(D=>s(D)===s(b))&&U(b),m.push(b),a(`${s(b)}: Creation complete [id=${te(v(b.values.content)).slice(0,12)}]`)}return c({...p,resources:m,outputs:i}),a(`
\x1B[32mApply complete! Resources: ${l.add.length+l.swap.length} added, 0 changed, ${l.gone.length+l.swap.length} destroyed.\x1B[0m`),Object.keys(i).length&&(a(`
Outputs:
`),N(i)),0}case"destroy":{d();const n=J();if(!O({add:[],swap:[],gone:n.resources},n))return a("No changes. No objects need to be destroyed."),0;if(!await x("Do you really want to destroy all resources?"))return a(`
Destroy cancelled.`),1;for(const i of n.resources)delete w.files[e.path(v(i.values.filename))],a(`${s(i)}: Destruction complete`);return c({...n,resources:[],outputs:{}}),a(`
\x1B[32mDestroy complete! Resources: ${n.resources.length} destroyed.\x1B[0m`),0}case"output":{const n=y("-raw"),{outputs:i}=J();if(!o[0])return Object.keys(i).length||a("Warning: No outputs found"),N(i),0;if(!Object.hasOwn(i,o[0]))throw new g(`Error: Output "${o[0]}" not found`);return e.out(n?v(i[o[0]]):`${L(i[o[0]])}
`),0}case"state":if(o[0]!=="list")throw new g("usage: terraform state list");return J().resources.forEach(n=>a(s(n))),0;case"show":return J().resources.forEach(n=>a(`# ${s(n)}:
resource "${n.type}" "${n.name}" {
${Object.entries(n.values).map(([i,p])=>`    ${i} = ${L(p)}`).join(`
`)}
}
`)),0;default:throw new g(["workspace","import","taint","graph","console","providers","test"].includes(_)?`terraform ${_}: a real command, but this simulator does not have it. Type terraform help.`:`Terraform has no command named "${_}".`)}};try{return await R()}catch(n){if(!(n instanceof g))throw n;return e.io.write(`${n.message}
`,!0),1}};export{ce as terraform};
