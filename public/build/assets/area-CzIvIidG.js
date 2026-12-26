var a=()=>window.location.pathname.startsWith("/admin"),e=()=>a()?"/admin/quizzes/manage":"/teacher",n=s=>`${a()?"/admin/quizzes":"/teacher/assessment"}?${s}`;export{n,e as t};
