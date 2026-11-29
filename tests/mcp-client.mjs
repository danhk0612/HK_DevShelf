import { Client } from '../frontend/node_modules/@modelcontextprotocol/sdk/dist/esm/client/index.js';
import { StreamableHTTPClientTransport } from '../frontend/node_modules/@modelcontextprotocol/sdk/dist/esm/client/streamableHttp.js';
import assert from 'node:assert/strict';
const url=process.env.DEVSHELF_URL||'http://127.0.0.1:8080';
let cookie='',csrf='';
async function api(path,method='GET',data){const r=await fetch(url+'/api/v1'+path,{method,headers:{'Content-Type':'application/json',Cookie:cookie,'X-CSRF-Token':csrf},body:data?JSON.stringify(data):undefined});const set=r.headers.getSetCookie();if(set.length)cookie=set.map(s=>s.split(';')[0]).join('; ');const j=await r.json();assert.ok(r.ok,JSON.stringify(j));return j.data;}
csrf=(await api('/session')).csrf;csrf=(await api('/login','POST',{username:'admin',password:process.env.DEVSHELF_TEST_PASSWORD})).csrf;
const token=await api('/tokens','POST',{name:'SDK client test'});const client=new Client({name:'devshelf-official-sdk-test',version:'1.0'});
try{
 await client.connect(new StreamableHTTPClientTransport(new URL(url+'/mcp'),{requestInit:{headers:{Authorization:'Bearer '+token.token}}}));
 assert.equal((await client.listTools()).tools.length,7);
 for(const [name,args] of [['search_resources',{q:'',limit:1}],['list_tags',{}],['list_collections',{}],['build_reference_prompt',{resource_ids:[]}]]){const result=await client.callTool({name,arguments:args});assert.ok(!result.isError,JSON.stringify(result));console.log('PASS official JS SDK '+name);}
 console.log('PASS official JS SDK initialize / tool discovery / disconnect');
}finally{await client.close();await api('/tokens/'+token.id,'DELETE');}
