import { cp, mkdir, rm, readFile, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
const root=fileURLToPath(new URL('../',import.meta.url));
const output=process.env.DEVSHELF_BUILD_PUBLIC||root+'public';
await mkdir(output,{recursive:true});
await rm(output+'/_app',{recursive:true,force:true});
await cp(root+'frontend/build',output,{recursive:true});

// Externalize SvelteKit bootstrap so production CSP never needs unsafe-inline scripts.
let html=await readFile(output+'/index.html','utf8');
let count=0;
html=html.replace(/<script>([\s\S]*?)<\/script>/g,(_,code)=>{
  count++;
  if(count!==1) throw new Error('Unexpected extra inline bootstrap');
  globalThis.bootstrap=code;
  return '<script src="'+(process.env.BASE_PATH||'')+'/boot.js"></script>';
});
if(count!==1) throw new Error('Expected one SvelteKit bootstrap; inspect changed output');
await writeFile(output+'/boot.js',globalThis.bootstrap);
await writeFile(output+'/index.html',html);

await writeFile(output+'/build-info.json',JSON.stringify({base:process.env.BASE_PATH||'',version:'0.1.0'})+'\n');
