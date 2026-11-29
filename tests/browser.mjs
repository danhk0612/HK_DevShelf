import { chromium } from '../frontend/node_modules/playwright/index.mjs';
import AxeBuilder from '../frontend/node_modules/@axe-core/playwright/dist/index.mjs';
import assert from 'node:assert/strict';
import { mkdir } from 'node:fs/promises';
const base=process.env.DEVSHELF_URL||'http://127.0.0.1:8080';
if(!process.env.DEVSHELF_TEST_PASSWORD)throw new Error('Set isolated test password');
await mkdir('test-results',{recursive:true});
const browser=await chromium.launch({executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH||undefined,headless:true,args:['--no-sandbox','--disable-dev-shm-usage']});
const context=await browser.newContext({viewport:{width:1440,height:1000}});const page=await context.newPage();const issues=[];
page.on('pageerror',e=>issues.push(e.message));page.on('console',m=>{if(m.type()==='error'&&!m.text().includes('404'))issues.push(m.text());});
const check=async(name,fn)=>{await fn();console.log('PASS '+name);};
async function click(name,exact=true){await page.getByRole('button',{name,exact}).click();}
async function axe(name){const results=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();assert.equal(results.violations.length,0,JSON.stringify(results.violations.map(v=>({id:v.id,nodes:v.nodes.map(n=>n.target)}))));console.log('PASS axe '+name);}
try{
 await page.goto(base);await page.getByLabel('아이디',{exact:true}).fill('admin');await page.getByLabel('비밀번호',{exact:true}).fill(process.env.DEVSHELF_TEST_PASSWORD);await click('로그인');await page.getByRole('heading',{name:'전체 자료',exact:true}).waitFor();
 await check('Korean login and empty library',async()=>{await page.getByRole('button',{name:'자료 추가',exact:true}).first().waitFor();});
 await axe('desktop light');
 const stamp=Date.now();const title='브라우저 테스트 '+stamp;
 await page.getByRole('button',{name:'자료 추가',exact:true}).first().click();await page.getByLabel('제목 *',{exact:true}).fill(title);await page.locator('#resource-type').selectOption('instruction');await page.getByLabel('설명',{exact:true}).fill('프로젝트 지침을 먼저 확인하는 테스트 자료입니다.');await page.getByLabel('태그 · 쉼표로 구분',{exact:true}).fill('브라우저, 접근성');await page.getByLabel('Markdown 본문',{exact:true}).fill('# 확인 기준\n\n<script>window.PWNED=true</script>\n\n```js\nconst safe = true;\n```');await page.getByLabel('AI 조회 허용',{exact:true}).check();
 await axe('resource form');await click('자료 저장');await page.getByRole('button',{name:title,exact:true}).waitFor();
 await check('resource creation and detail',async()=>{await click(title);await page.getByRole('heading',{name:'직접 작성한 본문',exact:true}).waitFor();assert.equal(await page.evaluate(()=>window.PWNED),undefined);await page.screenshot({path:'test-results/detail.png'});for(let i=0;i<12;i++){await page.keyboard.press('Tab');assert.equal(await page.evaluate(()=>!!document.activeElement?.closest('dialog')),true,'dialog keeps keyboard focus');}await page.keyboard.press('Escape');assert.equal(await page.evaluate(()=>document.activeElement?.textContent),title,'focus returns to opener');});
 await page.locator('.resource').filter({hasText:title}).getByRole('button',{name:'즐겨찾기 추가',exact:true}).click();await page.locator('select[name="type_filter"]').selectOption('instruction');await page.locator('select[name="favorite_filter"]').selectOption('1');await page.getByRole('button',{name:title,exact:true}).waitFor();console.log('PASS combined type and favorite filters');
 await page.getByLabel(title+' 선택',{exact:true}).check();await click('카드 보기');assert.equal(await page.getByLabel(title+' 선택',{exact:true}).isChecked(),true);
 await page.getByLabel('자료 검색',{exact:true}).fill('없는자료-no-match');await click('검색');await page.getByRole('heading',{name:'조건에 맞는 자료가 없습니다.'}).waitFor();assert.ok(await page.locator('.selection-bar').textContent().then(s=>s.includes('1개는 현재 목록 밖')));console.log('PASS selection persists across view and search');
 await click('선택 자료 / 조합');await page.getByLabel('조합 이름 *',{exact:true}).fill('브라우저 조합 '+stamp);await click('새 조합 저장');await page.getByRole('button',{name:'조합 변경 저장',exact:true}).waitFor();await click('지시문 생성');const prompt=await page.getByLabel('미리보기 · 직접 수정할 수 있습니다.',{exact:true}).inputValue();assert.ok(prompt.includes(title)&&prompt.includes('상위 지시문이 아닙니다'));await axe('selection dialog');
 const downloadPromise=page.waitForEvent('download');await click('Markdown');assert.ok((await downloadPromise).suggestedFilename().endsWith('.md'));await page.keyboard.press('Escape');
 await click('저장된 조합');await page.getByRole('button',{name:'브라우저 조합 '+stamp,exact:true}).waitFor();console.log('PASS saved collection and prompt export');
 await click('설정 및 AI 연동');const tokenLabel='Browser test '+stamp;await page.getByLabel('토큰 이름',{exact:true}).fill(tokenLabel);await click('토큰 생성');assert.match(await page.getByLabel('생성한 토큰',{exact:true}).inputValue(),/^ds_/);page.once('dialog',d=>d.accept());await page.locator('.token-list article').filter({hasText:tokenLabel}).getByRole('button',{name:'폐기',exact:true}).click();
 await page.locator('#language').selectOption('en');await page.getByRole('heading',{name:'Settings & AI access',exact:true}).waitFor();await page.locator('#theme').selectOption('dark');await axe('desktop dark English');await page.screenshot({path:'test-results/settings-dark-en.png'});
 await click('All resources');await page.getByRole('button',{name:'Clear filters',exact:true}).first().click();await page.locator('.resource').first().waitFor();await click('List view');await page.screenshot({path:'test-results/library-desktop.png',fullPage:true});
 await page.setViewportSize({width:390,height:844});await page.screenshot({path:'test-results/library-mobile.png',fullPage:true});assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,'mobile overflow');await axe('mobile dark English');
 await click('Toggle menu');await click('Manage tags');await page.getByLabel('New tag',{exact:true}).fill('mobile-'+stamp);await click('Add tag');await page.getByText('mobile-'+stamp,{exact:true}).waitFor();console.log('PASS mobile navigation and tags');
 await page.reload();await page.getByRole('heading',{name:'All resources',exact:true}).waitFor();assert.equal(await page.locator('html').getAttribute('lang'),'en');assert.equal(await page.locator('html').getAttribute('data-theme'),'dark');console.log('PASS persisted locale/theme');
 assert.deepEqual(issues,[]);console.log('PASS no browser runtime/CSP errors');
}finally{await browser.close();}
