import{t as n}from"./marked.esm-sHiQmA7v.js";import{a as p}from"./modes-BCt4Ot4Z.js";var t=e=>e.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;"),s=new n({gfm:!0,breaks:!0,async:!1,renderer:{html:()=>"",image:({text:e})=>t(e),link({href:e,tokens:r}){const a=this.parser.parseInline(r);return/^(?:https?:\/\/|mailto:|\/(?!\/))/i.test(e)?`<a href="${t(e)}">${a}</a>`:a}}}),l=e=>e.replace(/^\*\*((?:ជំហានទី|របៀបទី|Step|Method)\s*[0-9០-៩]+\s*[៖:])[ \t]*(\S[^\n]*?)\*\*[ \t]*$/gm,"**$1** $2").replace(/^\*\*((?:[ក-អ]|[a-z]|\d{1,2})[.)] [^\n]+?)\*\*[ \t]*$(?=\s*\*\*(?:ជំហានទី|របៀបទី|គេឲ្យ|គេឱ្យ|Step|Method|Given))/gm,"### $1").replace(/^(?:> ?)?(ផ្ទៀងផ្ទាត់|គេឲ្យ|គេឱ្យ|រក|ចម្លើយ)៖/gm,"**$1៖**").replace(/([^\n])\n(?=\*\*(?:ជំហានទី|របៀបទី|Method \d|ផ្ទៀងផ្ទាត់|គេឲ្យ|គេឱ្យ|រក៖|Given|Find:|Step \d|Check))/g,`$1

`).replace(/\n+(?:> ?)?(?=\*\*(?:ចម្លើយ|Answer)[៖:])/g,`

> `),c=e=>p(l(e),r=>s.parse(r));export{c as markdown};
