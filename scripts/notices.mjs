import { readFile, readdir, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
const root=fileURLToPath(new URL('../',import.meta.url));
const lock=JSON.parse(await readFile(root+'frontend/package-lock.json','utf8'));
let text='DevShelf third-party notices\n\nDevShelf is MIT. Dependencies retain their own licenses. PHP dependency notices are preserved in vendor/. Impeccable documentation retains Apache-2.0 in .agents/skills/devshelf-design/LICENSE.\n';
for(const [dir,pkg]of Object.entries(lock.packages)){if(!dir)continue;const full=root+'frontend/'+dir;let entries=[];try{entries=await readdir(full);}catch{continue;}const licenses=entries.filter(f=>/^(license|licence|notice|copyright)(\.|$|-)/i.test(f));text+='\n'+'='.repeat(72)+'\n'+dir.replace('node_modules/','')+' '+pkg.version+' ('+(pkg.license||'see license')+')\n';for(const f of licenses){try{text+='\n'+f+'\n'+await readFile(full+'/'+f,'utf8')+'\n';}catch{}}}
await writeFile(root+'THIRD_PARTY_NOTICES.txt',text);
