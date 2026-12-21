import{A as m,D as a,E as d,J as s,N as f,T as y,X as i,j as p,pt as c,rt as r,w as o,z as n}from"./vendor-vue-PYbJDSBf.js";import{r as b}from"./toasteventbus-vWJf5jjs.js";import{s as v}from"./toast-BCdrCJGN.js";import{t as g}from"./AdminLayout-CfvvtoSV.js";import{t as $}from"./button-Cnr65H8N.js";var x=b.extend({name:"card",theme:function(l){var e=l.dt;return`
.p-card {
    background: `.concat(e("card.background"),`;
    color: `).concat(e("card.color"),`;
    box-shadow: `).concat(e("card.shadow"),`;
    border-radius: `).concat(e("card.border.radius"),`;
    display: flex;
    flex-direction: column;
}

.p-card-caption {
    display: flex;
    flex-direction: column;
    gap: `).concat(e("card.caption.gap"),`;
}

.p-card-body {
    padding: `).concat(e("card.body.padding"),`;
    display: flex;
    flex-direction: column;
    gap: `).concat(e("card.body.gap"),`;
}

.p-card-title {
    font-size: `).concat(e("card.title.font.size"),`;
    font-weight: `).concat(e("card.title.font.weight"),`;
}

.p-card-subtitle {
    color: `).concat(e("card.subtitle.color"),`;
}
`)},classes:{root:"p-card p-component",header:"p-card-header",body:"p-card-body",caption:"p-card-caption",title:"p-card-title",subtitle:"p-card-subtitle",content:"p-card-content",footer:"p-card-footer"}}),u={name:"Card",extends:{name:"BaseCard",extends:v,style:x,provide:function(){return{$pcCard:this,$parentInstance:this}}},inheritAttrs:!1};function w(t,l,e,B,V,I){return s(),a("div",n({class:t.cx("root")},t.ptmi("root")),[t.$slots.header?(s(),a("div",n({key:0,class:t.cx("header")},t.ptm("header")),[i(t.$slots,"header")],16)):d("",!0),o("div",n({class:t.cx("body")},t.ptm("body")),[t.$slots.title||t.$slots.subtitle?(s(),a("div",n({key:0,class:t.cx("caption")},t.ptm("caption")),[t.$slots.title?(s(),a("div",n({key:0,class:t.cx("title")},t.ptm("title")),[i(t.$slots,"title")],16)):d("",!0),t.$slots.subtitle?(s(),a("div",n({key:1,class:t.cx("subtitle")},t.ptm("subtitle")),[i(t.$slots,"subtitle")],16)):d("",!0)],16)):d("",!0),o("div",n({class:t.cx("content")},t.ptm("content")),[i(t.$slots,"content")],16),t.$slots.footer?(s(),a("div",n({key:1,class:t.cx("footer")},t.ptm("footer")),[i(t.$slots,"footer")],16)):d("",!0)],16)],16)}u.render=w;var k={class:"p-6 space-y-6"},h={class:"grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"},C=["href"],E=["href"],S=f({__name:"Index",setup(t){return(l,e)=>(s(),y(g,{title:"System Reports"},{default:r(()=>[o("div",k,[e[8]||(e[8]=o("div",null,[o("h1",{class:"text-2xl font-bold"},"System Reports & Exports"),o("p",{class:"text-sm text-gray-500"},"Generate analytics and download system data.")],-1)),o("div",h,[p(c(u),null,{title:r(()=>[...e[0]||(e[0]=[m("Financial Report",-1)])]),content:r(()=>[e[2]||(e[2]=o("p",{class:"text-sm text-gray-600 mb-4"},"Export all approved payments and revenue.",-1)),o("a",{href:l.route("admin.reports.financials"),class:"p-button p-component p-button-outlined w-full flex justify-center text-primary border-primary"},[...e[1]||(e[1]=[o("span",{class:"pi pi-download mr-2 mt-1"},null,-1),o("span",{class:"font-bold"},"Export CSV",-1)])],8,C)]),_:1}),p(c(u),null,{title:r(()=>[...e[3]||(e[3]=[m("Enrollment Data",-1)])]),content:r(()=>[e[5]||(e[5]=o("p",{class:"text-sm text-gray-600 mb-4"},"Download a complete list of students and enrollments.",-1)),o("a",{href:l.route("admin.reports.enrollments"),class:"p-button p-component p-button-success p-button-outlined w-full flex justify-center text-green-600 border-green-600"},[...e[4]||(e[4]=[o("span",{class:"pi pi-file-excel mr-2 mt-1"},null,-1),o("span",{class:"font-bold"},"Export CSV",-1)])],8,E)]),_:1}),p(c(u),null,{title:r(()=>[...e[6]||(e[6]=[m("System Logs",-1)])]),content:r(()=>[e[7]||(e[7]=o("p",{class:"text-sm text-gray-600 mb-4"},"Export raw system logs for auditing and security review.",-1)),p(c($),{label:"Download ZIP",icon:"pi pi-file-zip",severity:"secondary",outlined:"",class:"w-full"})]),_:1})])])]),_:1}))}}),R=S;export{R as default};
