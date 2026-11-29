# REST API v1

Base: `/api/v1` (설치 서브경로가 있다면 그 뒤에 붙입니다). JSON UTF-8. 성공은 `{ "data": ... }`, 오류는 `{ "error": { "code": "not_found", "details": {} } }`입니다. 400 입력 형식, 401 인증, 403 권한/CSRF/Origin, 404 없음, 409 중복/수정 충돌, 413 크기, 422 필드/수집 오류, 429 로그인 제한, 500 내부 오류를 구분합니다.

## 인증

브라우저는 `GET /session`에서 CSRF 토큰을 받고 `POST /login`에 `{username,password}` 및 `X-CSRF-Token`을 보냅니다. 로그인 후 새 CSRF 값을 사용합니다. Secure(HTTPS 설정 시), HttpOnly, SameSite=Strict 세션 쿠키와 12시간 제한을 사용합니다. 로그인 포함 모든 브라우저 쓰기 요청에 CSRF가 필요합니다. 비밀번호는 UTF-8 72바이트 이하이며 NUL을 허용하지 않습니다.

AI/외부 클라이언트는 `Authorization: Bearer ds_...`를 사용합니다. 이 자격증명은 읽기 전용이며 AI 허용 자료만 반환합니다. 인증 헤더가 있으면 세션보다 우선하고 잘못된 토큰을 세션으로 우회하지 않습니다. 토큰으로 관리자 메타데이터 수집이나 이미지 업로드를 실행할 수 없습니다. 토큰은 생성 시에만 반환되고 SHA-256 검증 해시만 DB에 저장됩니다.

```sh
curl -H "Authorization: Bearer $DEVSHELF_MCP_TOKEN" \
  'https://your-host.example/api/v1/resources?q=PHP&type=instruction&limit=20'
```

## 조회

| Method / path | 내용 |
| --- | --- |
| GET /health | 비민감 생존 정보. DB 준비 상태를 의미하지 않음 |
| GET /session | 로그인 상태, CSRF, 이름, URL, 관리자 설정 필요 여부 |
| GET /resources | 자료 요약 페이지 |
| GET /resources/{id} | 상세. AI는 include_notes=1/include_body=1을 명시 |
| GET /resources/{id}/thumbnail | 인증된 WebP 이미지; AI 가시성 적용 |
| GET /tags | 태그와 접근 가능한 자료 수. AI에는 0건 태그 제외 |
| GET /collections | page/limit 기반 목록; AI 기준 자료 수 |
| GET /collections/{id} | 순서 있는 자료 요약, omitted 제외 개수 |
| GET /collections/{id}/export | format=markdown 또는 json, include_notes/include_body, locale=ko/en |
| POST /prompts | DB를 변경하지 않는 지시문 생성. AI 토큰도 가능 |

검색 파라미터: `q`(최대 200자), `type`(skill/instruction/reference/prompt), `status`(unreviewed/reviewed/recommended/on_hold), `favorite=0|1`, `ai_allowed=0|1`, `tags=1,2`, `sort=created|updated|title`, `page`(1부터), `limit`(기본20 최대100). 태그는 **AND** 조건입니다. 제목·설명·태그명·URL·메모·본문을 utf8mb4 일반 LIKE로 검색합니다. `%`와 `_`는 와일드카드가 아니라 문자 그대로 검색합니다.

```json
{"data":{"items":[{"id":1,"title":"PHP 지침","type":"instruction","url":"","description":"코드 검토 기준","tags":[],"status":"unreviewed","favorite":false,"ai_allowed":true,"source_version":"","thumbnail":null,"created_at":"2026-11-29 00:00:00","updated_at":"2026-11-29 00:00:00"}],"total":1,"page":1,"limit":20,"next_page":null,"tag_match":"all"}}
```

날짜는 UTC, 화면에서 사용자 현지 시간으로 표시합니다. 목록에는 긴 본문과 메모를 담지 않습니다. 일부 DB ID/count는 JSON에서 숫자 문자열로 나올 수 있으므로 클라이언트는 정수로 정규화하세요.

## 관리자 쓰기

| Method / path | Body |
| --- | --- |
| POST /login | username, password |
| POST /logout | {} |
| POST /resources | 아래 자료 입력 |
| PUT 또는 PATCH /resources/{id} | 조회한 revision 필수, 제공 필드만 갱신 |
| DELETE /resources/{id} | 자료·연결 관계·이미지 삭제 |
| POST /metadata | `{ "url": "https://…" }`, 저장하지 않고 추출 결과만 반환 |
| POST /resources/{id}/thumbnail | multipart `image` 또는 JSON `{url}` |
| DELETE /resources/{id}/thumbnail | 이미지 제거 |
| POST /tags, PUT /tags/{id} | `{name}` |
| DELETE /tags/{id} | 태그 관계 정리, 자료 유지 |
| POST /collections, PUT /collections/{id} | name, description, instructions, resource_ids; PUT은 revision 필수 |
| DELETE /collections/{id} | 조합 삭제, 자료 유지 |
| GET /tokens | 토큰 메타데이터만 |
| POST /tokens | `{name}`; 반환 `{id,token}` |
| DELETE /tokens/{id} | 즉시 폐기 |

자료 입력:

```json
{"title":"공통 개발 기준","type":"instruction","url":"","description":"프로젝트 검토에 사용","tags":["공통","PHP"],"notes":"나의 메모","body":"# 기준\n기존 구조를 먼저 확인한다.","provenance":"authored","status":"unreviewed","favorite":false,"ai_allowed":false,"rating":null,"opinion":"","source_version":""}
```

제목(300자)·유형 필수. URL 4096자, 설명/의견 2000자, 메모 10000자, 본문 50000자, 버전300자, 태그 최대20개/이름80자. rating은 null 또는 정수1–5. provenance는 authored/excerpt. 기본 AI 허용은 false입니다. URL은 정확한 문자열 해시 기준으로 중복 검사하며 URL 추적 파라미터를 자동 제거하지 않습니다. 409의 `details.existing`에 기존 id/title을 제공합니다.

자료·조합 조회 응답에는 `revision`이 포함됩니다. 기존 자료 PUT/PATCH 및 조합 PUT은 마지막으로 읽은 값을 전송해야 합니다. 누락은 422, 다른 저장이나 자료의 태그 이름/관계 변경으로 값이 바뀌었으면 409 `edit_conflict`입니다. 실패한 저장은 기존 필드와 관계를 변경하지 않습니다. 충돌 시 새 revision만 가져와 같은 내용을 자동 재전송하지 말고, 작성 내용을 보관한 뒤 최신 자료와 비교하세요. 새 자료/조합 생성에는 revision이 필요 없습니다. 이미지 작업은 별도 요청으로 처리하며 자료 본문 revision과 독립적입니다.

```json
{"revision":3,"favorite":true}
```

세션 만료 후에는 `/session`에서 새 CSRF를 받고 다시 로그인합니다. UI는 편집 내용을 브라우저 메모리에 유지한 채 재로그인을 안내하며 쓰기를 자동 재실행하지 않습니다. 새로고침하거나 창을 닫으면 미저장 초안은 사라집니다.

조합·지시문은 최대100개 ID. 지시문:

```json
{"resource_ids":[1,2],"instructions":"접근성을 우선 검토","include_notes":false,"include_body":false,"locale":"ko"}
```

`markdown`, `data`, `omitted`가 반환됩니다. JSON 참고 데이터 크기는 최대2MB. 조회할 수 없거나 삭제된 ID는 제외하고 개수만 표시합니다. Markdown에는 기존 프로젝트 지침 우선, 원문 확인, 적용/참고/보류 구분, 외부 스크립트 미실행, 출처 신뢰 경계를 포함합니다. 사람이 직접 만드는 내보내기는 AI 비허용 자료도 포함할 수 있습니다.

태그/조합 이름·설명·추가 지시문은 AI 공유 메타데이터입니다. 민감한 정보를 여기에 쓰지 말고 AI 비허용 자료에 보관하세요. 조합의 비공개 자료 제목/내용은 제외됩니다.

[OpenAPI](openapi.json)는 v1 API의 경로와 인증을 기계 판독할 수 있게 제공합니다. 비호환 변경은 새 버전 경로를 사용합니다.
