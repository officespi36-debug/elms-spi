import{t as n}from"./marked.esm-iH-wCaye.js";import{a as p}from"./modes-RTsxxXjW.js";var t=e=>e.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;"),s=new n({gfm:!0,breaks:!0,async:!1,renderer:{html:()=>"",image:({text:e})=>t(e),link({href:e,tokens:r}){const a=this.parser.parseInline(r);return/^(?:https?:\/\/|mailto:|\/(?!\/))/i.test(e)?`<a href="${t(e)}">${a}</a>`:a}}}),l=e=>e.replace(/^(?:> ?)?(ផ្ទៀងផ្ទាត់|គេឲ្យ|គេឱ្យ|រក|ចម្លើយ)៖/gm,"**$1៖**").replace(/([^\n])\n(?=\*\*(?:ជំហានទី|ផ្ទៀងផ្ទាត់|គេឲ្យ|គេឱ្យ|រក៖|Given|Find:|Step \d|Check))/g,`$1

`).replace(/\n+(?:> ?)?(?=\*\*(?:ចម្លើយ|Answer)[៖:])/g,`

> `),c=e=>p(l(e),r=>s.parse(r));export{c as markdown};
