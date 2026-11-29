import { resolve } from '$app/paths';
  const base = resolve('/').replace(/\/$/, '');
export let csrf = '';
export function setCsrf(value: string) { csrf = value; }
export class ApiError extends Error { constructor(public code: string, public details: Record<string, any> = {}, public status = 0) { super(code); } }
export async function api(path: string, method = 'GET', data?: unknown): Promise<any> {
  let response: Response;
  try { response = await fetch(`${base}/api/v1${path}`, { method, credentials: 'same-origin', headers: { ...(data instanceof FormData ? {} : {'Content-Type': 'application/json'}), ...(method !== 'GET' ? {'X-CSRF-Token': csrf} : {}) }, body: data === undefined ? undefined : data instanceof FormData ? data : JSON.stringify(data) }); }
  catch { throw new ApiError('network_error'); }
  let json;
  try { json = await response.json(); } catch { throw new ApiError('server_error', {}, response.status); }
  if (!response.ok) {
    const code = json.error?.code || 'server_error';
    if (code === 'unauthorized' || code === 'csrf_failed') window.dispatchEvent(new Event('devshelf:reauthenticate'));
    throw new ApiError(code, json.error?.details, response.status);
  }
  return json.data;
}
export type Resource = {id:number;revision:number;title:string;type:string;url:string;description:string;tags:{id:number;name:string}[];status:string;favorite:boolean;ai_allowed:boolean;thumbnail:string|null;notes?:string;body?:string;body_html?:string;provenance?:string;source_version:string;rating?:number|null;opinion?:string;created_at:string;updated_at:string};
export const types = ['skill','instruction','reference','prompt'];
export const statuses = ['unreviewed','reviewed','recommended','on_hold'];
export const labels:Record<string,[string,string]> = {skill:['스킬','Skill'],instruction:['지침','Instruction'],reference:['참고 자료','Reference'],prompt:['프롬프트','Prompt'],unreviewed:['미검토','Unreviewed'],reviewed:['검토 완료','Reviewed'],recommended:['추천','Recommended'],on_hold:['보류','On hold']};
export const errors:Record<string,[string,string]> = {
  edit_conflict:['다른 창에서 변경된 자료입니다. 작성한 내용을 복사해 두고, 창을 닫아 최신 자료를 다시 여세요.','Changed in another window. Copy your draft, close this dialog, and reopen the latest version.'],storage_failed:['파일을 저장하지 못했습니다. 저장 공간과 쓰기 권한을 확인한 뒤 다시 시도하세요.','Could not save the file. Check storage space and write permissions, then retry.'],
  unauthorized:['세션이 만료되었거나 인증할 수 없습니다. 다시 로그인하세요.','Your session expired. Sign in again.'],invalid_credentials:['아이디 또는 비밀번호를 확인하세요.','Check your username and password.'],csrf_failed:['보안 확인이 만료되었습니다. 다시 로그인한 뒤 저장을 재시도하세요.','Sign in again, then retry saving.'],invalid_input:['입력값과 글자 수를 확인하세요.','Check the values and field lengths.'],invalid_url:['사용자 정보가 없는 HTTP 또는 HTTPS 주소를 입력하세요.','Enter an HTTP or HTTPS URL without embedded credentials.'],duplicate_url:['이미 등록된 주소입니다. 기존 자료를 확인하세요.','This URL already exists. Open the existing resource.'],duplicate_tag:['같은 이름의 태그가 있습니다.','A tag with this name already exists.'],not_found:['자료를 찾을 수 없습니다. 목록을 새로고침하세요.','Resource not found. Refresh the list.'],read_only:['이 토큰은 읽기 전용입니다.','This token is read-only.'],unsafe_url:['내부 주소는 자동 수집할 수 없습니다. 직접 입력해 저장하세요.','Private addresses cannot be fetched. Enter details manually.'],fetch_failed:['원본을 가져오지 못했습니다. 직접 입력하거나 다시 시도하세요.','Could not fetch the source. Enter details manually or retry.'],unsupported_content:['HTML 페이지를 가져올 수 없습니다. 직접 입력하세요.','The source is not an HTML page. Enter details manually.'],invalid_image:['5MB 이하 PNG, JPEG, WebP 이미지를 선택하세요. 최대 2천만 화소입니다.','Choose a PNG, JPEG or WebP under 5 MB and 20 megapixels.'],image_too_large:['이미지는 5MB 이하여야 합니다.','Image must be under 5 MB.'],rate_limited:['로그인 시도가 많습니다. 15분 후 다시 시도하세요.','Too many sign-in attempts. Try again in 15 minutes.'],network_error:['서버에 연결할 수 없습니다. 연결 상태를 확인하고 다시 시도하세요.','Cannot reach the server. Check your connection and retry.'],server_error:['서버 설정 또는 DB 연결을 확인한 뒤 다시 시도하세요.','Check server configuration and database connection, then retry.'],selection_limit:['한 조합에는 자료를 100개까지 넣을 수 있습니다.','A collection supports up to 100 resources.'],export_too_large:['본문 포함을 끄거나 선택 자료 수를 줄여 주세요.','Exclude bodies or select fewer resources.'],origin_denied:['설정된 서비스 주소로 접속하세요.','Use the configured service URL.'],host_denied:['설정된 서비스 주소로 접속하세요.','Use the configured service URL.'],token_limit:['사용하지 않는 토큰을 폐기한 후 다시 만드세요.','Revoke an unused token before creating another.']
};
