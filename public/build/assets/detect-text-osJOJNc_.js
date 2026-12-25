function d(i,s,f,l={}){let e="",n=s;for(const{range:t}of f.directives)t.end<=n||(e+=i.slice(n,Math.max(n,t.start)),n=t.end);e+=i.slice(n);let c="",o=0;for(let t=e.indexOf("%%");t>=0;t=e.indexOf("%%",o)){const r=e.indexOf(`
`,t);if(r<0&&l.keepLastLineComment)break;const a=e.lastIndexOf(`
`,t)+1;c+=e.slice(o,a)+e.slice(a,t).trimEnd(),o=r<0?e.length:r}return o===0?e:c+e.slice(o)}function m(i,s,f){const l=i.slice(s),e=l.includes("%%");let n;return c=>c(l)||e&&c(n??(n=d(i,s,f,{keepLastLineComment:!0})))}export{m as n,d as t};
