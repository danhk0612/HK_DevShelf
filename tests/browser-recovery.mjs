import { chromium } from '../frontend/node_modules/playwright/index.mjs';
import AxeBuilder from '../frontend/node_modules/@axe-core/playwright/dist/index.mjs';
import assert from 'node:assert/strict';
import { readFile, writeFile } from 'node:fs/promises';
const base=process.env.DEVSHELF_URL||'http://127.0.0.1:8080';
if(!/dbname=devshelf_test(?:;|$|_)/.test(process.env.DEVSHELF_DB_DSN||'')||!process.env.DEVSHELF_TEST_PASSWORD||!process.env.DEVSHELF_STORAGE)throw new Error('Isolated test configuration required');
const browser=await chromium.launch({executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH||undefined,headless:true,args:['--no-sandbox','--disable-dev-shm-usage']});
const context=await browser.newContext({viewport:{width:1440,height:1000}});
const page=await context.newPage();const issues=[];page.on('pageerror',e=>issues.push(e.message));
const ids=[],collectionIds=[];const stamp=Date.now();let csrf='';
async function api(path,method='GET',data){const response=await context.request.fetch(base+'/api/v1'+path,{method,headers:{'X-CSRF-Token':csrf},data});const result=await response.json();assert.ok(response.ok(),JSON.stringify(result));return result.data;}
async function openEdit(title){await page.getByRole('button',{name:title,exact:true}).click();await page.getByRole('button',{name:'수정',exact:true}).click();await page.getByRole('dialog',{name:'자료 수정',exact:true}).waitFor();}
try {
 await page.goto(base);await page.getByLabel('아이디',{exact:true}).fill('admin');await page.getByLabel('비밀번호',{exact:true}).fill(process.env.DEVSHELF_TEST_PASSWORD);await page.getByRole('button',{name:'로그인',exact:true}).click();await page.getByRole('heading',{name:'전체 자료',exact:true}).waitFor();
 csrf=(await api('/session')).csrf;
 const r=await api('/resources','POST',{title:'복구 검증 '+stamp,type:'instruction',ai_allowed:true});ids.push(r.id);
 await page.reload();await openEdit(r.title);await page.getByLabel('제목 *',{exact:true}).fill('보존할 초안 '+stamp);
 await api('/resources/'+r.id,'PATCH',{revision:r.revision,ai_allowed:false});
 await page.getByRole('button',{name:'자료 저장',exact:true}).click();await page.getByRole('alert').filter({hasText:'다른 창에서 변경된 자료입니다.'}).waitFor();
 assert.equal(await page.evaluate(()=>document.activeElement?.getAttribute('role')),'alert');
 assert.equal(await page.getByLabel('제목 *',{exact:true}).inputValue(),'보존할 초안 '+stamp);assert.equal((await api('/resources/'+r.id)).ai_allowed,false);
 await page.screenshot({path:'test-results/recovery-conflict.png'});
 console.log('PASS stale editor conflict preserves draft and revoked AI access');
 page.once('dialog',d=>d.accept());await page.getByRole('button',{name:'취소',exact:true}).click();await openEdit(r.title);assert.equal(await page.getByLabel('AI 조회 허용',{exact:true}).isChecked(),false);
 await page.getByLabel('개인 메모',{exact:true}).fill('만료 후에도 유지할 내용');
 const cookie=(await context.cookies()).find(c=>c.name==='devshelf_session');assert.ok(cookie);
 const sessionPath=process.env.DEVSHELF_STORAGE+'/sessions/sess_'+cookie.value;
 const session=await readFile(sessionPath,'utf8');assert.match(session,/at\|i:\d+;/);
 await writeFile(sessionPath,session.replace(/at\|i:\d+;/,'at|i:'+(Math.floor(Date.now()/1000)-43201)+';'));
 await page.getByRole('button',{name:'자료 저장',exact:true}).click();const reauth=page.getByRole('dialog',{name:'다시 로그인',exact:true});await reauth.waitFor();
 assert.equal(await page.getByLabel('개인 메모',{exact:true}).inputValue(),'만료 후에도 유지할 내용');
 const axe=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();assert.deepEqual(axe.violations.map(v=>v.id),[]);
 await page.screenshot({path:'test-results/recovery-sign-in.png'});
 await reauth.getByLabel('비밀번호',{exact:true}).fill(process.env.DEVSHELF_TEST_PASSWORD);await reauth.getByRole('button',{name:'로그인',exact:true}).click();await reauth.waitFor({state:'hidden'});
 assert.equal(await page.getByLabel('개인 메모',{exact:true}).inputValue(),'만료 후에도 유지할 내용');
 // A retry is explicit; reauthentication must never replay a write by itself.
 csrf=(await api('/session')).csrf;assert.equal((await api('/resources/'+r.id)).notes,'');
 await page.getByRole('button',{name:'자료 저장',exact:true}).click();await page.getByRole('dialog',{name:'자료 수정',exact:true}).waitFor({state:'hidden'});
 assert.equal((await api('/resources/'+r.id)).notes,'만료 후에도 유지할 내용');assert.equal((await api('/resources/'+r.id)).ai_allowed,false);
 console.log('PASS real session expiry, accessible reauthentication and explicit draft retry');
 const collection=await api('/collections','POST',{name:'조합 충돌 '+stamp,resource_ids:[r.id]});collectionIds.push(collection.id);
 await page.getByRole('button',{name:'저장된 조합',exact:true}).click();await page.getByRole('button',{name:collection.name,exact:true}).click();
 await page.getByLabel('추가 지시문',{exact:true}).fill('보존할 조합 초안');
 await api('/collections/'+collection.id,'PUT',{revision:collection.revision,name:collection.name,instructions:'다른 창의 지시문',resource_ids:[r.id]});
 await page.getByRole('button',{name:'조합 변경 저장',exact:true}).click();await page.getByRole('dialog').getByRole('alert').filter({hasText:'다른 창에서 변경된 자료입니다.'}).waitFor();
 assert.equal(await page.getByLabel('추가 지시문',{exact:true}).inputValue(),'보존할 조합 초안');
 page.once('dialog',d=>d.dismiss());await page.keyboard.press('Escape');assert.equal(await page.getByRole('dialog').count(),1);
 page.once('dialog',d=>d.accept());await page.keyboard.press('Escape');await page.getByRole('dialog').waitFor({state:'hidden'});
 await page.getByRole('button',{name:collection.name,exact:true}).click();assert.equal(await page.getByLabel('추가 지시문',{exact:true}).inputValue(),'다른 창의 지시문');await page.keyboard.press('Escape');
 console.log('PASS collection conflicts preserve drafts and closing confirms unsaved changes');
 await page.getByRole('button',{name:'전체 자료',exact:true}).click();
 await page.getByRole('button',{name:'자료 추가',exact:true}).first().click();const title='이미지 저장 재시도 '+stamp;await page.getByLabel('제목 *',{exact:true}).fill(title);
 await page.getByLabel('이미지 업로드',{exact:true}).setInputFiles({name:'invalid.png',mimeType:'image/png',buffer:Buffer.from('not an image')});
 await page.getByRole('button',{name:'자료 저장',exact:true}).click();await page.getByRole('alert').filter({hasText:'PNG, JPEG, WebP'}).waitFor();
 const created=(await api('/resources?q='+encodeURIComponent(title))).items;assert.equal(created.length,1);ids.push(created[0].id);
 assert.equal(await page.getByLabel('제목 *',{exact:true}).inputValue(),title);
 await page.getByLabel('이미지 업로드',{exact:true}).setInputFiles([]);await page.getByRole('button',{name:'자료 저장',exact:true}).click();await page.getByRole('dialog').waitFor({state:'hidden'});
 assert.equal((await api('/resources?q='+encodeURIComponent(title))).items.length,1);
 console.log('PASS partial image failure retries the saved resource without duplication');
 assert.deepEqual(issues,[]);await page.screenshot({path:'test-results/recovery-library.png'});console.log('PASS recovery flows have no browser runtime errors');
} finally {
 for(const id of collectionIds){try{await api('/collections/'+id,'DELETE');}catch{}}
 for(const id of ids){try{await api('/resources/'+id,'DELETE');}catch{/* Keep failed fixtures inspectable. */}}
 await browser.close();
}
