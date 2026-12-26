import{t as r}from"./app-B9_A2qIU.js";var i=e=>e?typeof e=="string"?e:e[r.locale.value==="km"?0:1]:"",u=e=>{const n=Number(e);return Number.isFinite(n)?n:0},c=(e,n=1)=>Number(e.toFixed(n)),m=e=>`$${e.toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2})}`,d=(e,n)=>e.reduce((t,a)=>t+n(a),0),l=e=>{switch(e.kind){case"model":return{v:Object.fromEntries(e.inputs.map(n=>[n.id,n.value])),kept:null};case"quiz":return{picked:e.items.map(()=>null),reflection:"",left:null};case"sheet":return{f:Object.fromEntries((e.fields??[]).map(n=>[n.id,n.value??""])),t:Object.fromEntries((e.tables??[]).map(n=>[n.id,n.rows.map(t=>({...t}))])),done:(e.checks??[]).map(()=>!1)};case"shell":return{lines:[]};case"code":return{cells:e.cells.map(n=>n.code),output:""};case"cards":return{recall:{}};case"speak":return{rated:e.prompts.map(()=>0),notes:""};case"web":return{html:`<h1>Saint Paul Institute</h1>
<p id="count">0</p>
<button onclick="add()">Add</button>`,css:`body { font-family: sans-serif; padding: 24px }
button { padding: 10px 20px }`,js:`let n = 0
function add() {
  n += 1
  document.getElementById('count').textContent = n
}`,width:"full"};case"algorithm":return{method:"bubble",numbers:"42, 17, 8, 99, 23, 56, 4, 71",target:23}}};export{l as a,i,u as n,d as o,c as r,m as t};
