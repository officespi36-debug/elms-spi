import{D as l,E as f,M as i,O as a,P as y,Q as d,T as s,V as r,X as n,ct as o,j as c,yt as p}from"./vendor-vue-Bj1smpbY.js";import{t as b}from"./AdminLayout-B4z6jqDl.js";import{t as v}from"./button-CBAB96oB.js";import{s as g}from"./toast-BnLFUxB1.js";import{d as $}from"./app-DYUeqfwu.js";var x=`
    .p-card {
        background: dt('card.background');
        color: dt('card.color');
        box-shadow: dt('card.shadow');
        border-radius: dt('card.border.radius');
        display: flex;
        flex-direction: column;
    }

    .p-card-caption {
        display: flex;
        flex-direction: column;
        gap: dt('card.caption.gap');
    }

    .p-card-body {
        padding: dt('card.body.padding');
        display: flex;
        flex-direction: column;
        gap: dt('card.body.gap');
    }

    .p-card-title {
        font-size: dt('card.title.font.size');
        font-weight: dt('card.title.font.weight');
    }

    .p-card-subtitle {
        color: dt('card.subtitle.color');
    }
`,w=$.extend({name:"card",style:x,classes:{root:"p-card p-component",header:"p-card-header",body:"p-card-body",caption:"p-card-caption",title:"p-card-title",subtitle:"p-card-subtitle",content:"p-card-content",footer:"p-card-footer"}}),u={name:"Card",extends:{name:"BaseCard",extends:g,style:w,provide:function(){return{$pcCard:this,$parentInstance:this}}},inheritAttrs:!1};function k(t,m,e,B,I,D){return n(),a("div",r({class:t.cx("root")},t.ptmi("root")),[t.$slots.header?(n(),a("div",r({key:0,class:t.cx("header")},t.ptm("header")),[d(t.$slots,"header")],16)):l("",!0),s("div",r({class:t.cx("body")},t.ptm("body")),[t.$slots.title||t.$slots.subtitle?(n(),a("div",r({key:0,class:t.cx("caption")},t.ptm("caption")),[t.$slots.title?(n(),a("div",r({key:0,class:t.cx("title")},t.ptm("title")),[d(t.$slots,"title")],16)):l("",!0),t.$slots.subtitle?(n(),a("div",r({key:1,class:t.cx("subtitle")},t.ptm("subtitle")),[d(t.$slots,"subtitle")],16)):l("",!0)],16)):l("",!0),s("div",r({class:t.cx("content")},t.ptm("content")),[d(t.$slots,"content")],16),t.$slots.footer?(n(),a("div",r({key:1,class:t.cx("footer")},t.ptm("footer")),[d(t.$slots,"footer")],16)):l("",!0)],16)],16)}u.render=k;var C={class:"p-6 space-y-6"},E={class:"grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"},S=["href"],h=["href"],V=y({__name:"Index",setup(t){return(m,e)=>(n(),f(b,{title:"System Reports"},{default:o(()=>[s("div",C,[e[8]||(e[8]=s("div",null,[s("h1",{class:"text-2xl font-bold"},"System Reports & Exports"),s("p",{class:"text-sm text-gray-500"},"Generate analytics and download system data.")],-1)),s("div",E,[i(p(u),null,{title:o(()=>[...e[0]||(e[0]=[c("Financial Report",-1)])]),content:o(()=>[e[2]||(e[2]=s("p",{class:"text-sm text-gray-600 mb-4"},"Export all approved payments and revenue.",-1)),s("a",{href:m.route("admin.reports.financials"),class:"p-button p-component p-button-outlined w-full flex justify-center text-primary border-primary"},[...e[1]||(e[1]=[s("span",{class:"pi pi-download mr-2 mt-1"},null,-1),s("span",{class:"font-bold"},"Export CSV",-1)])],8,S)]),_:1}),i(p(u),null,{title:o(()=>[...e[3]||(e[3]=[c("Enrollment Data",-1)])]),content:o(()=>[e[5]||(e[5]=s("p",{class:"text-sm text-gray-600 mb-4"},"Download a complete list of students and enrollments.",-1)),s("a",{href:m.route("admin.reports.enrollments"),class:"p-button p-component p-button-success p-button-outlined w-full flex justify-center text-green-600 border-green-600"},[...e[4]||(e[4]=[s("span",{class:"pi pi-file-excel mr-2 mt-1"},null,-1),s("span",{class:"font-bold"},"Export CSV",-1)])],8,h)]),_:1}),i(p(u),null,{title:o(()=>[...e[6]||(e[6]=[c("System Logs",-1)])]),content:o(()=>[e[7]||(e[7]=s("p",{class:"text-sm text-gray-600 mb-4"},"Export raw system logs for auditing and security review.",-1)),i(p(v),{label:"Download ZIP",icon:"pi pi-file-zip",severity:"secondary",outlined:"",class:"w-full"})]),_:1})])])]),_:1}))}}),A=V;export{A as default};
