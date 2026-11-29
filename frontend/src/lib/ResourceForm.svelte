<script lang="ts">
  import { tick } from 'svelte';
  import { api, ApiError, errors, types, statuses, labels, type Resource } from './api';
  import { Download, ImagePlus, Trash2 } from '@lucide/svelte';
  export let resource: Resource | null = null;
  export let locale: 'ko'|'en';
  export let tags: {id:number;name:string}[];
  export let onsaved: (r: Resource) => Promise<void>;
  export let oncancel: () => void;
  export let onbusy: (value: boolean) => void;
  export let ondirty: (value: boolean) => void;
  export let onexisting: (id: number) => void;
  $: t = (ko:string,en:string) => locale === 'ko' ? ko : en;
  $: label = (key:string) => labels[key]?.[locale === 'ko' ? 0 : 1] || key;
  let draft = { title: resource?.title || '', type: resource?.type || 'reference', url: resource?.url || '', description: resource?.description || '', notes: resource?.notes || '', body: resource?.body || '', status: resource?.status || 'unreviewed', ai_allowed: resource?.ai_allowed || false, favorite: resource?.favorite || false, source_version: resource?.source_version || '', provenance: resource?.provenance || 'authored', rating: resource?.rating ?? '', opinion: resource?.opinion || '' };
  let tagText = resource?.tags.map(t=>t.name).join(', ') || '';
  let tagQuery = '';
  let file: File | null = null, remoteImage = '', removeImage = false;
  let saving=false, fetching=false, error='', existing:number|null=null;
  $: onbusy(saving || fetching);
  let errorBox: HTMLDivElement | undefined;
  async function revealError() {
    await tick();
    if(error && errorBox && errorBox.closest('dialog')===[...document.querySelectorAll('dialog[open]')].at(-1)) { errorBox.focus();errorBox.scrollIntoView({block:'nearest'}); }
  }
  function message(e:unknown) { return e instanceof ApiError ? errors[e.code]?.[locale==='ko'?0:1] || e.code : t('처리하지 못했습니다. 다시 시도하세요.','Could not finish. Try again.'); }
  async function metadata() { fetching=true;error='';try { const data=await api('/metadata','POST',{url:draft.url}); if(data.title)draft.title=data.title;if(data.description)draft.description=data.description;remoteImage=data.image_url || '';ondirty(true); }catch(e){error=message(e);}finally{fetching=false;await revealError();} }
  async function save(event: SubmitEvent) {
    event.preventDefault();saving=true;error='';existing=null;
    try {
      const saved=await api(resource?`/resources/${resource.id}`:'/resources',resource?'PUT':'POST',{...draft,...(resource?{revision:resource.revision}:{}),rating:draft.rating===''?null:Number(draft.rating),tags:tagText.split(',').map(t=>t.trim()).filter(Boolean)});
      // Retain created identity if an image operation fails: retry must update, not create a duplicate.
      resource=saved;
      if(removeImage){await api(`/resources/${saved.id}/thumbnail`,'DELETE');removeImage=false;}
      if(file){const form=new FormData();form.append('image',file);await api(`/resources/${saved.id}/thumbnail`,'POST',form);file=null;remoteImage='';}
      else if(remoteImage){await api(`/resources/${saved.id}/thumbnail`,'POST',{url:remoteImage});remoteImage='';}
      ondirty(false);await onsaved(await api(`/resources/${saved.id}`));
    }catch(e){error=message(e);if(e instanceof ApiError)existing=e.details?.existing?.id || null;}finally{saving=false;await revealError();}
  }
</script>
<form onsubmit={save} oninput={()=>ondirty(true)} class="resource-form" aria-busy={saving}>
  <fieldset disabled={saving || fetching} class="form-fields">
  {#if error}<div class="notice error" role="alert" tabindex="-1" bind:this={errorBox}>{error}{#if existing}<button type="button" onclick={()=>onexisting(existing!)}>{t('기존 자료 열기','Open existing resource')}</button>{/if}</div>{/if}
  <div class="url-entry"><label for="source-url">{t('원본 URL','Source URL')}<input id="source-url" name="url" type="url" maxlength="4096" bind:value={draft.url} placeholder="https://github.com/…" autocomplete="off"/></label><button type="button" disabled={fetching || !draft.url} onclick={metadata}><Download size={17}/>{fetching?t('가져오는 중…','Fetching…'):t('정보 가져오기','Fetch details')}</button></div>
  <p class="hint">{t('URL 없이 직접 작성할 수도 있습니다. 가져온 정보는 저장 전에 확인하세요.','You can write without a URL. Review fetched information before saving.')}</p>
  <label for="resource-title">{t('제목 *','Title *')}<input id="resource-title" name="title" required maxlength="300" bind:value={draft.title} autocomplete="off"/></label>
  <div class="form-grid"><label for="resource-type">{t('자료 유형 *','Type *')}<select id="resource-type" name="type" bind:value={draft.type}>{#each types as type}<option value={type}>{label(type)}</option>{/each}</select></label><label for="resource-status">{t('검토 상태','Review status')}<select id="resource-status" name="status" bind:value={draft.status}>{#each statuses as status}<option value={status}>{label(status)}</option>{/each}</select></label></div>
  <label for="description">{t('설명','Description')}<textarea id="description" name="description" rows="2" maxlength="2000" bind:value={draft.description}></textarea></label>
  <label for="resource-tags">{t('태그 · 쉼표로 구분','Tags · separate with commas')}<input id="resource-tags" name="tags" bind:value={tagText} autocomplete="off" placeholder={t('웹, PHP, 테스트…','Web, PHP, Testing…')}/></label>
  <label for="existing-tags">{t('기존 태그 찾기','Find existing tags')}<input id="existing-tags" name="tag_query" bind:value={tagQuery} autocomplete="off" placeholder={t('태그 이름 검색…','Search tag names…')}/></label>
  <div class="tag-suggestions">{#each tags.filter(tag=>tag.name.toLocaleLowerCase().includes(tagQuery.toLocaleLowerCase())&&!tagText.split(',').map(v=>v.trim()).includes(tag.name)).slice(0,12) as tag}<button type="button" class="tag" onclick={()=>{tagText+=(tagText?', ':'')+tag.name;ondirty(true);}}>{tag.name}</button>{/each}</div>
  <label for="notes">{t('개인 메모','Personal notes')}<textarea id="notes" name="notes" rows="3" maxlength="10000" bind:value={draft.notes}></textarea></label>
  <div class="form-grid"><label for="provenance">{t('본문 출처','Body provenance')}<select id="provenance" name="provenance" bind:value={draft.provenance}><option value="authored">{t('직접 작성','Authored by you')}</option><option value="excerpt">{t('원본에서 보관한 내용','Saved source excerpt')}</option></select></label><label for="source-version">{t('원본 버전 / 커밋','Source version / commit')}<input id="source-version" name="source_version" maxlength="300" bind:value={draft.source_version} autocomplete="off"/></label></div>
  <label for="body">{t('Markdown 본문','Markdown body')}<textarea id="body" name="body" class="code" rows="8" maxlength="50000" bind:value={draft.body} spellcheck="false"></textarea></label>
  <details><summary>{t('평가 및 의견','Rating and opinion')}</summary><label for="rating">{t('개인 평가','Personal rating')}<select id="rating" name="rating" bind:value={draft.rating}><option value="">{t('평가 없음','Not rated')}</option>{#each [1,2,3,4,5] as value}<option value={value}>{value} / 5</option>{/each}</select></label><label for="opinion">{t('의견','Opinion')}<textarea id="opinion" name="opinion" maxlength="2000" bind:value={draft.opinion}></textarea></label></details>
  <fieldset><legend>{t('섬네일','Thumbnail')}</legend>{#if resource?.thumbnail&&!removeImage}<img class="edit-thumbnail" src={resource.thumbnail} alt={t('현재 섬네일','Current thumbnail')} width="160" height="90"/>{/if}
    <label for="thumbnail"><ImagePlus size={18}/>{t('이미지 업로드','Upload image')}<input id="thumbnail" name="image" type="file" accept="image/png,image/jpeg,image/webp" onchange={(e)=>{file=e.currentTarget.files?.[0]||null;removeImage=false;ondirty(true);}}/></label>
    {#if remoteImage}<p class="hint">{t('가져온 이미지를 저장할 예정입니다.','The fetched image will be saved.')} <button type="button" onclick={()=>remoteImage=''}>{t('이미지 제외','Skip image')}</button></p>{/if}
    {#if resource?.thumbnail||file||remoteImage}<button type="button" onclick={()=>{removeImage=true;file=null;remoteImage='';ondirty(true);}}><Trash2 size={16}/>{t('섬네일 제거','Remove thumbnail')}</button>{/if}
    <p class="hint">PNG / JPEG / WebP · 5 MB · {t('최대 2천만 화소','up to 20 megapixels')}</p>
  </fieldset>
  <div class="checks"><label><input name="favorite" type="checkbox" bind:checked={draft.favorite}/>{t('즐겨찾기','Favorite')}</label><label><input name="ai_allowed" type="checkbox" bind:checked={draft.ai_allowed}/>{t('AI 조회 허용','Allow AI access')}</label></div>
  <p class="hint">{t('AI 조회를 허용하면 읽기 전용 토큰으로 본문과 메모까지 조회할 수 있습니다.','Allowing AI access lets read-only tokens retrieve the body and personal notes.')}</p>
  <footer class="form-actions"><button type="button" onclick={oncancel}>{t('취소','Cancel')}</button><button class="primary" disabled={saving}>{saving?t('저장하는 중…','Saving…'):t('자료 저장','Save resource')}</button></footer>
  </fieldset>
</form>
