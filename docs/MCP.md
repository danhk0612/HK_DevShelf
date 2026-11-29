# MCP 및 Codex

공식 `mcp/sdk` **0.10.0**(Apache-2.0)을 Composer lock으로 고정합니다. 단일 `/mcp` Streamable HTTP 엔드포인트, Bearer 인증, 읽기 전용 도구입니다. PHP 요청 단위 sessionless transport를 사용해 별도 Node/이벤트 루프/상주 데몬 없이 Web Station 또는 Apache/PHP-FPM에서 실행합니다. REST와 같은 Library 서비스가 검색과 가시성을 처리합니다.

## 토큰과 등록

웹 설정에서 토큰을 생성하고 Codex가 실행되는 환경에 등록합니다. Git에 넣지 않습니다.

Bash (입력을 터미널 기록에 남기지 않음):

```bash
read -rsp 'DevShelf MCP token: ' DEVSHELF_MCP_TOKEN; echo
export DEVSHELF_MCP_TOKEN
codex mcp add devshelf --url https://your-host.example/mcp --bearer-token-env-var DEVSHELF_MCP_TOKEN
codex mcp list
codex mcp get devshelf
```

PowerShell:

```powershell
$secret = Read-Host 'DevShelf MCP token' -AsSecureString
$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secret)
try { $env:DEVSHELF_MCP_TOKEN = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) }
finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr); Remove-Variable secret,ptr }
codex mcp add devshelf --url https://your-host.example/mcp --bearer-token-env-var DEVSHELF_MCP_TOKEN
codex mcp list
```

설정 파일을 사용하는 경우:

```toml
[mcp_servers.devshelf]
url = "https://your-host.example/mcp"
bearer_token_env_var = "DEVSHELF_MCP_TOKEN"
```

데스크톱 앱은 환경 변수를 설정한 셸과 별개 프로세스일 수 있습니다. 변수를 상속하도록 앱을 시작하거나 환경을 설정한 뒤 다시 실행하세요. 연결 상태와 도구 노출은 Codex의 MCP 화면에서 확인합니다. `mcp list/get`만으로 서버 통신이 검증되는 것은 아닙니다. 본 작업 환경의 CLI **0.163.0**에서 `mcp add --url --bearer-token-env-var` 옵션은 실제 도움말로 확인했습니다. 사용자 Codex 설정을 변경하거나 모델을 실행하지 않았으므로 **사용자 Codex에서의 실제 도구 사용은 배포 후 확인 항목**입니다. 공식 JS SDK 클라이언트의 HTTP 연결/초기화/도구 발견·호출은 격리 환경에서 검증했습니다.

## 도구

| 이름 | 입력 / 용도 |
| --- | --- |
| search_resources | q, type, tags(정수 ID 배열, AND), status, favorite, page, limit. 본문 제외 요약 |
| get_resource | id, include_notes/include_body(기본 false) |
| list_tags | AI 공개 자료 수가 있는 태그만 |
| list_collections | page, limit |
| get_collection | id; 순서, 공개 자료, omitted |
| export_collection | id, format(markdown/json), include_notes, include_body, locale |
| build_reference_prompt | resource_ids, instructions, include_notes, include_body, locale; 저장하지 않음 |

도구는 readOnly/idempotent 힌트를 제공하며 네트워크 수집, SQL, 파일시스템, 실행, 설치 및 쓰기 도구를 노출하지 않습니다. 서버 지침에는 검색→필요한 상세→실제 원문 확인→기존 지침과 비교→적용/참고/보류 흐름과 비신뢰 데이터 취급을 명시했습니다.

사용 예: “DevShelf에서 PHP 보안 지침을 검색하고 필요한 자료만 상세 조회해 줘. 원본에 접근하지 못했다면 그렇게 표시하고 기존 프로젝트와 충돌하는 지침은 보류해 줘.” / “저장된 조합을 조회해 이번 작업에 쓸 참고 지시문을 만들어 줘.”

## 프로토콜과 네트워크

SDK 0.10.0이 지원하는 초기화 방식은 2024-11-05 / 2025-03-26 / 2025-06-18 / 2025-11-25입니다. HTTP 동작은 SDK에 위임합니다. 검증에서는 2025-11-25 initialize 및 도구 호출과 2026-07-28의 per-request metadata 기반 server/discover를 실행했습니다. 최신 규격을 자체 구현하거나 알 수 없는 버전을 허용하지 않습니다. 미지원 버전은 400입니다. 일반 조회는 세션 없이 JSON 응답을 사용합니다.

MCP는 매 요청에서 토큰과 Host/Origin을 확인합니다. 토큰 폐기 또는 AI 공개 해제는 다음 요청부터 적용합니다. 브라우저 로그인 쿠키만으로 MCP를 호출할 수 없습니다. CORS의 모든 Origin을 허용하지 않습니다. 내부망 서버를 쓰는 로컬 Codex가 기본 대상이며 클라우드 클라이언트에는 별도의 접근 경로가 필요할 수 있습니다. 인터넷 공개, 터널, OAuth는 자동으로 구성하지 않습니다.

참고: [공식 PHP SDK](https://php.sdk.modelcontextprotocol.io/), [SDK 소스](https://github.com/modelcontextprotocol/php-sdk/tree/v0.10.0), [Codex MCP](https://learn.chatgpt.com/docs/extend/mcp?surface=cli). 실제 검증 수치는 [VALIDATION.md](VALIDATION.md)를 확인하세요.
