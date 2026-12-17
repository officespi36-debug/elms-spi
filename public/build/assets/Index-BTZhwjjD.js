import{D as x,E as a,F as M,N as i,O as m,Q as L,V as C,X as p,_t as t,a as N,at as b,et as E,ft as V,k as v,ot as F,s as _,vt as P,x as R,xt as f}from"./vendor-vue-7rWXA6Qz.js";import{et as B,r as q}from"./toasteventbus-BzBkgbJe.js";import{n as G,t as H}from"./toast-Epxx9Z55.js";import{c as Q}from"./app-CJHpDUgV.js";import{t as W}from"./AdminLayout-D5y4ejua.js";import{a as T,s as X}from"./focustrap-DJTF6BBV.js";import{n as Y,t as h}from"./column-DDMSpKaH.js";import{t as g}from"./button-VtA7rlr0.js";import{t as J}from"./inputnumber-D5SYdjYH.js";import{t as K}from"./dialog-DB0T5_Z-.js";import{n as Z,t as w}from"./dropdown-IMAUetGi.js";var ee=q.extend({name:"togglebutton",theme:function(s){var e=s.dt;return`
.p-togglebutton {
    display: inline-flex;
    cursor: pointer;
    user-select: none;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
    color: `.concat(e("togglebutton.color"),`;
    background: `).concat(e("togglebutton.background"),`;
    border: 1px solid `).concat(e("togglebutton.border.color"),`;
    padding: `).concat(e("togglebutton.padding"),`;
    font-size: 1rem;
    font-family: inherit;
    font-feature-settings: inherit;
    transition: background `).concat(e("togglebutton.transition.duration"),", color ").concat(e("togglebutton.transition.duration"),", border-color ").concat(e("togglebutton.transition.duration"),`,
        outline-color `).concat(e("togglebutton.transition.duration"),", box-shadow ").concat(e("togglebutton.transition.duration"),`;
    border-radius: `).concat(e("togglebutton.border.radius"),`;
    outline-color: transparent;
    font-weight: `).concat(e("togglebutton.font.weight"),`;
}

.p-togglebutton-content {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: `).concat(e("togglebutton.gap"),`;
}

.p-togglebutton-label,
.p-togglebutton-icon {
    position: relative;
    transition: none;
}

.p-togglebutton::before {
    content: "";
    background: transparent;
    transition: background `).concat(e("togglebutton.transition.duration"),", color ").concat(e("togglebutton.transition.duration"),", border-color ").concat(e("togglebutton.transition.duration"),`,
            outline-color `).concat(e("togglebutton.transition.duration"),", box-shadow ").concat(e("togglebutton.transition.duration"),`;
    position: absolute;
    inset-inline-start: `).concat(e("togglebutton.content.left"),`;
    inset-block-start: `).concat(e("togglebutton.content.top"),`;
    width: calc(100% - calc(2 * `).concat(e("togglebutton.content.left"),`));
    height: calc(100% - calc(2 * `).concat(e("togglebutton.content.top"),`));
    border-radius: `).concat(e("togglebutton.border.radius"),`;
}

.p-togglebutton.p-togglebutton-checked::before {
    background: `).concat(e("togglebutton.content.checked.background"),`;
    box-shadow: `).concat(e("togglebutton.content.checked.shadow"),`;
}

.p-togglebutton:not(:disabled):not(.p-togglebutton-checked):hover {
    background: `).concat(e("togglebutton.hover.background"),`;
    color: `).concat(e("togglebutton.hover.color"),`;
}

.p-togglebutton.p-togglebutton-checked {
    background: `).concat(e("togglebutton.checked.background"),`;
    border-color: `).concat(e("togglebutton.checked.border.color"),`;
    color: `).concat(e("togglebutton.checked.color"),`;
}

.p-togglebutton:focus-visible {
    box-shadow: `).concat(e("togglebutton.focus.ring.shadow"),`;
    outline: `).concat(e("togglebutton.focus.ring.width")," ").concat(e("togglebutton.focus.ring.style")," ").concat(e("togglebutton.focus.ring.color"),`;
    outline-offset: `).concat(e("togglebutton.focus.ring.offset"),`;
}

.p-togglebutton.p-invalid {
    border-color: `).concat(e("togglebutton.invalid.border.color"),`;
}

.p-togglebutton:disabled {
    opacity: 1;
    cursor: default;
    background: `).concat(e("togglebutton.disabled.background"),`;
    border-color: `).concat(e("togglebutton.disabled.border.color"),`;
    color: `).concat(e("togglebutton.disabled.color"),`;
}

.p-togglebutton-icon {
    color: `).concat(e("togglebutton.icon.color"),`;
}

.p-togglebutton:not(:disabled):not(.p-togglebutton-checked):hover .p-togglebutton-icon {
    color: `).concat(e("togglebutton.icon.hover.color"),`;
}

.p-togglebutton.p-togglebutton-checked .p-togglebutton-icon {
    color: `).concat(e("togglebutton.icon.checked.color"),`;
}

.p-togglebutton:disabled .p-togglebutton-icon {
    color: `).concat(e("togglebutton.icon.disabled.color"),`;
}

.p-togglebutton-sm {
    padding: `).concat(e("togglebutton.sm.padding"),`;
    font-size: `).concat(e("togglebutton.sm.font.size"),`;
}

.p-togglebutton-lg {
    padding: `).concat(e("togglebutton.lg.padding"),`;
    font-size: `).concat(e("togglebutton.lg.font.size"),`;
}
`)},classes:{root:function(s){var e=s.instance,c=s.props;return["p-togglebutton p-component",{"p-togglebutton-checked":e.active,"p-invalid":e.$invalid,"p-togglebutton-sm p-inputfield-sm":c.size==="small","p-togglebutton-lg p-inputfield-lg":c.size==="large"}]},content:"p-togglebutton-content",icon:"p-togglebutton-icon",label:"p-togglebutton-label"}}),U={name:"ToggleButton",extends:{name:"BaseToggleButton",extends:X,props:{onIcon:String,offIcon:String,onLabel:{type:String,default:"Yes"},offLabel:{type:String,default:"No"},iconPos:{type:String,default:"left"},readonly:{type:Boolean,default:!1},tabindex:{type:Number,default:null},ariaLabelledby:{type:String,default:null},ariaLabel:{type:String,default:null},size:{type:String,default:null}},style:ee,provide:function(){return{$pcToggleButton:this,$parentInstance:this}}},inheritAttrs:!1,emits:["change"],methods:{getPTOptions:function(s){return(s==="root"?this.ptmi:this.ptm)(s,{context:{active:this.active,disabled:this.disabled}})},onChange:function(s){!this.disabled&&!this.readonly&&(this.writeValue(!this.d_value,s),this.$emit("change",s))},onBlur:function(s){var e,c;(e=(c=this.formField).onBlur)===null||e===void 0||e.call(c,s)}},computed:{active:function(){return this.d_value===!0},hasLabel:function(){return B(this.onLabel)&&B(this.offLabel)},label:function(){return this.hasLabel?this.d_value?this.onLabel:this.offLabel:"&nbsp;"}},directives:{ripple:G}},te=["tabindex","disabled","aria-pressed","aria-labelledby","data-p-checked","data-p-disabled"];function oe(r,s,e,c,y,d){var S=E("ripple");return F((p(),v("button",C({type:"button",class:r.cx("root"),tabindex:r.tabindex,disabled:r.disabled,"aria-pressed":r.d_value,onClick:s[0]||(s[0]=function(){return d.onChange&&d.onChange.apply(d,arguments)}),onBlur:s[1]||(s[1]=function(){return d.onBlur&&d.onBlur.apply(d,arguments)})},d.getPTOptions("root"),{"aria-labelledby":r.ariaLabelledby,"data-p-checked":d.active,"data-p-disabled":r.disabled}),[a("span",C({class:r.cx("content")},d.getPTOptions("content")),[L(r.$slots,"default",{},function(){return[L(r.$slots,"icon",{value:r.d_value,class:P(r.cx("icon"))},function(){return[r.onIcon||r.offIcon?(p(),v("span",C({key:0,class:[r.cx("icon"),r.d_value?r.onIcon:r.offIcon]},d.getPTOptions("icon")),null,16)):m("",!0)]}),a("span",C({class:r.cx("label")},d.getPTOptions("label")),f(d.label),17)]})],16)],16,te)),[[S]])}U.render=oe;var ne={class:"p-6 space-y-4"},le={class:"flex items-center justify-between"},ae={class:"font-medium text-gray-700"},re={class:"text-gray-600"},se={key:0,class:"font-semibold text-emerald-600"},ie={key:1,class:"text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-bold"},ue={class:"flex gap-1 items-center"},de={key:0,class:"text-xs text-red-500 mt-1"},ce={class:"grid grid-cols-2 gap-4"},pe={class:"grid grid-cols-2 gap-4"},ge={key:0,class:"text-xs text-red-500 mt-1"},be={class:"grid grid-cols-2 gap-4 items-center bg-gray-50 dark:bg-gray-700/50 p-3 rounded-lg border"},me={class:"flex items-center justify-between"},fe={key:0},ve={class:"flex justify-end gap-2 pt-4 border-t dark:border-gray-700"},ye=M({__name:"Index",props:{courses:{},teachers:{},majors:{}},setup(r){const s=r,e=Q(),c=V(!1),y=V(!1),d=V(null),S=[{label:"Self Paced",value:"self_paced"},{label:"Instructor Led",value:"instructor_led"},{label:"Hybrid",value:"hybrid"}],A=[{label:"Draft",value:"draft"},{label:"Pending Approval",value:"pending_approval"},{label:"Published",value:"published"},{label:"Rejected",value:"rejected"}],l=N({title:"",code:"",description:"",teacher_id:null,major_id:null,learning_mode:"self_paced",is_paid:!1,price:0,status:"published"}),I=()=>{y.value=!1,d.value=null,l.reset(),s.teachers.length>0&&(l.teacher_id=s.teachers[0].id),c.value=!0},z=u=>{y.value=!0,d.value=u,l.title=u.title,l.code=u.code||"",l.description=u.description||"",l.teacher_id=u.teacher_id,l.major_id=u.major_id,l.learning_mode=u.learning_mode||"self_paced",l.is_paid=!!u.is_paid,l.price=Number(u.price)||0,l.status=u.status,c.value=!0},D=()=>{y.value&&d.value?l.put(route("admin.courses.update",d.value.id),{preserveScroll:!0,onSuccess:()=>{c.value=!1,e.add({severity:"success",summary:"Success",detail:"Course updated successfully"})}}):l.post(route("admin.courses.store"),{preserveScroll:!0,onSuccess:()=>{c.value=!1,e.add({severity:"success",summary:"Success",detail:"Course created successfully"})}})},j=u=>{confirm(`Are you sure you want to approve "${u.title}"?`)&&_.post(route("admin.courses.approve",u.id),{},{preserveScroll:!0,onSuccess:()=>e.add({severity:"success",summary:"Success",detail:"Course Approved"})})},$=u=>{confirm(`Are you sure you want to reject "${u.title}"?`)&&_.post(route("admin.courses.reject",u.id),{},{preserveScroll:!0,onSuccess:()=>e.add({severity:"warn",summary:"Success",detail:"Course Rejected"})})},O=u=>{confirm(`Are you sure you want to permanently delete "${u.title}"?`)&&_.delete(route("admin.courses.destroy",u.id),{preserveScroll:!0,onSuccess:()=>e.add({severity:"success",summary:"Success",detail:"Course Deleted"})})};return(u,n)=>(p(),x(W,{title:"Course Approvals & Management"},{default:b(()=>[a("div",ne,[i(t(H)),a("div",le,[n[11]||(n[11]=a("div",null,[a("h1",{class:"text-2xl font-bold"},"Course Management"),a("p",{class:"text-sm text-gray-500"},"Create, edit, approve, or delete system courses.")],-1)),i(t(g),{label:"+ Add New Course",icon:"pi pi-plus",severity:"primary",onClick:I})]),i(t(Y),{value:s.courses,rows:10,stripedRows:"",paginator:""},{default:b(()=>[i(t(h),{field:"title",header:"Course Title",sortable:""}),i(t(h),{header:"Teacher"},{body:b(({data:o})=>[a("span",ae,f(o.teacher?.name||"Unknown"),1)]),_:1}),i(t(h),{header:"Major"},{body:b(({data:o})=>[a("span",re,f(o.major?.name||"General"),1)]),_:1}),i(t(h),{header:"Type / Price"},{body:b(({data:o})=>[o.is_paid?(p(),v("span",se,"$"+f(o.price),1)):(p(),v("span",ie,"FREE"))]),_:1}),i(t(h),{header:"Status"},{body:b(({data:o})=>[a("span",{class:P(["px-2.5 py-1 rounded text-xs capitalize font-bold",{"bg-yellow-100 text-yellow-800":o.status==="pending_approval","bg-emerald-100 text-emerald-800":o.status==="published","bg-gray-100 text-gray-600":o.status==="draft","bg-red-100 text-red-800":o.status==="rejected"}])},f(o.status.replace("_"," ")),3)]),_:1}),i(t(h),{header:"Actions",style:{"min-width":"180px"}},{body:b(({data:o})=>[a("div",ue,[i(t(g),{icon:"pi pi-pencil",severity:"info",text:"",rounded:"",onClick:k=>z(o),tooltip:"Edit"},null,8,["onClick"]),o.status==="pending_approval"?(p(),x(t(g),{key:0,icon:"pi pi-check",severity:"success",text:"",rounded:"",onClick:k=>j(o),tooltip:"Approve"},null,8,["onClick"])):m("",!0),o.status==="pending_approval"?(p(),x(t(g),{key:1,icon:"pi pi-times",severity:"warning",text:"",rounded:"",onClick:k=>$(o),tooltip:"Reject"},null,8,["onClick"])):m("",!0),o.status==="published"?(p(),x(t(g),{key:2,icon:"pi pi-ban",severity:"warning",text:"",rounded:"",onClick:k=>$(o),tooltip:"Unpublish"},null,8,["onClick"])):m("",!0),o.status==="rejected"?(p(),x(t(g),{key:3,icon:"pi pi-check",severity:"success",text:"",rounded:"",onClick:k=>j(o),tooltip:"Approve"},null,8,["onClick"])):m("",!0),i(t(g),{icon:"pi pi-trash",severity:"danger",text:"",rounded:"",onClick:k=>O(o),tooltip:"Delete"},null,8,["onClick"])])]),_:1})]),_:1},8,["value"]),i(t(K),{visible:c.value,"onUpdate:visible":n[10]||(n[10]=o=>c.value=o),modal:"",header:y.value?"Edit Course":"Create Course",style:{width:"32rem"}},{default:b(()=>[a("form",{onSubmit:R(D,["prevent"]),class:"space-y-4 pt-2"},[a("div",null,[n[12]||(n[12]=a("label",{class:"block text-sm font-medium mb-1"},"Course Title *",-1)),i(t(T),{modelValue:t(l).title,"onUpdate:modelValue":n[0]||(n[0]=o=>t(l).title=o),class:"w-full",placeholder:"e.g. Web Development 101",required:""},null,8,["modelValue"]),t(l).errors.title?(p(),v("p",de,f(t(l).errors.title),1)):m("",!0)]),a("div",ce,[a("div",null,[n[13]||(n[13]=a("label",{class:"block text-sm font-medium mb-1"},"Course Code",-1)),i(t(T),{modelValue:t(l).code,"onUpdate:modelValue":n[1]||(n[1]=o=>t(l).code=o),class:"w-full",placeholder:"e.g. CS-101"},null,8,["modelValue"])]),a("div",null,[n[14]||(n[14]=a("label",{class:"block text-sm font-medium mb-1"},"Learning Mode",-1)),i(t(w),{modelValue:t(l).learning_mode,"onUpdate:modelValue":n[2]||(n[2]=o=>t(l).learning_mode=o),options:S,optionLabel:"label",optionValue:"value",class:"w-full"},null,8,["modelValue"])])]),a("div",pe,[a("div",null,[n[15]||(n[15]=a("label",{class:"block text-sm font-medium mb-1"},"Teacher *",-1)),i(t(w),{modelValue:t(l).teacher_id,"onUpdate:modelValue":n[3]||(n[3]=o=>t(l).teacher_id=o),options:s.teachers,optionLabel:"name",optionValue:"id",placeholder:"Select Teacher",class:"w-full",required:""},null,8,["modelValue","options"]),t(l).errors.teacher_id?(p(),v("p",ge,f(t(l).errors.teacher_id),1)):m("",!0)]),a("div",null,[n[16]||(n[16]=a("label",{class:"block text-sm font-medium mb-1"},"Major",-1)),i(t(w),{modelValue:t(l).major_id,"onUpdate:modelValue":n[4]||(n[4]=o=>t(l).major_id=o),options:s.majors,optionLabel:"name",optionValue:"id",placeholder:"Select Major (Optional)",class:"w-full"},null,8,["modelValue","options"])])]),a("div",null,[n[17]||(n[17]=a("label",{class:"block text-sm font-medium mb-1"},"Description",-1)),i(t(Z),{modelValue:t(l).description,"onUpdate:modelValue":n[5]||(n[5]=o=>t(l).description=o),rows:"3",class:"w-full",placeholder:"Course outline & summary..."},null,8,["modelValue"])]),a("div",be,[a("div",me,[n[18]||(n[18]=a("span",{class:"text-sm font-medium"},"Paid Course?",-1)),i(t(U),{modelValue:t(l).is_paid,"onUpdate:modelValue":n[6]||(n[6]=o=>t(l).is_paid=o),onLabel:"Paid",offLabel:"Free"},null,8,["modelValue"])]),t(l).is_paid?(p(),v("div",fe,[n[19]||(n[19]=a("label",{class:"block text-xs font-medium mb-1"},"Price ($)",-1)),i(t(J),{modelValue:t(l).price,"onUpdate:modelValue":n[7]||(n[7]=o=>t(l).price=o),mode:"currency",currency:"USD",locale:"en-US",class:"w-full"},null,8,["modelValue"])])):m("",!0)]),a("div",null,[n[20]||(n[20]=a("label",{class:"block text-sm font-medium mb-1"},"Status",-1)),i(t(w),{modelValue:t(l).status,"onUpdate:modelValue":n[8]||(n[8]=o=>t(l).status=o),options:A,optionLabel:"label",optionValue:"value",class:"w-full"},null,8,["modelValue"])]),a("div",ve,[i(t(g),{type:"button",label:"Cancel",severity:"secondary",outlined:"",onClick:n[9]||(n[9]=o=>c.value=!1)}),i(t(g),{type:"submit",label:y.value?"Update Course":"Create Course",icon:"pi pi-check",loading:t(l).processing},null,8,["label","loading"])])],32)]),_:1},8,["visible","header"])])]),_:1}))}}),Be=ye;export{Be as default};
