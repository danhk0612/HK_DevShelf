# 외부 자료 · 패키지 · 라이선스

확인일: 2026-11-29. DevShelf 자체 코드는 MIT. 외부 코드를 MIT로 재라이선스하지 않습니다. Composer/npm lock 파일이 실제 해시·전이 의존성의 기준입니다. `THIRD_PARTY_NOTICES.txt`는 npm 패키지의 라이선스 고지를 포함하고 배포본 `vendor/`에도 PHP 패키지의 원래 LICENSE가 들어갑니다.

## 개발 스킬과 기준

| 자료 | 확인한 기준 | 적용 / 재배포 |
| --- | --- | --- |
| [Impeccable](https://github.com/pbakaus/impeccable) | 4.12.0, `89dd7ea1627fa5a68fc528212293fa9e46ee8972`, Apache-2.0 | 메인 설계 기준, Operate. 문서만 선택하여 프로젝트 스킬로 적용; 원래 Apache LICENSE 유지 |
| [Impeccable 문서](https://impeccable.style/docs/) | init/shape/audit/critique/polish/document/Operate 원문 검토 | 제품·디자인 문서, 화면 흐름, 실제 렌더 검토에 반영. CLI/엔진 실행·자동 훅·Live 설치 안 함 |
| [Vercel web-design-guidelines](https://github.com/vercel-labs/agent-skills/tree/main/skills/web-design-guidelines) | SKILL metadata 1.1.0, 지침 snapshot `434b7f91364665f2f733b310ec54809bf8f37937` | 접근성·포커스·입력·반응형 검토. 저장소 루트 라이선스를 확인하지 못해 원문을 배포하지 않고 자체 체크리스트와 링크만 포함 |
| [Anthropic frontend-design](https://github.com/anthropics/skills/blob/main/skills/frontend-design/SKILL.md) | main의 실제 원문, 파일의 license는 LICENSE.txt 참조 | 보조 설계 참고만. 원문 재배포·전체 스킬 설치 안 함 |
| [WCAG 2.2](https://www.w3.org/TR/WCAG22/) | W3C 2024-12-12 Recommendation | AA 목표. 실제 범위는 VALIDATION; 전체 준수 인증 아님 |
| [Codex skills](https://learn.chatgpt.com/docs/build-skills) | 공식 문서 | `.agents/skills/` 프로젝트 경로 사용. 이 세션에서는 직접 읽어 적용; 이후 세션의 UI 자동 노출은 재시작 후 확인 필요 |
| [Sites](https://chatgpt.com/) | 현재 제공된 1.1.7 로컬 개발 지침 | 기존 폴더·요청 스택으로 로컬 구현, 미게시. 런타임 의존성이나 소스 복제 없음 |

사용자 요구의 기술·디자인 방향이 충분히 구체적이므로 외부 스킬의 선택 질문이나 자동화 설치는 진행하지 않았습니다. `.agents/skills/devshelf-design/`는 문서 기반의 한정된 프로젝트 적응판입니다. Impeccable 전체 배포본 또는 CLI 설치 성공을 주장하지 않습니다. 스킬 원문과 자동 설치 방식(프로젝트/전역 선택, 후크 승인, 별도 엔진 다운로드)을 먼저 확인하고 실행하지 않았습니다.

## 핵심 패키지

| 패키지 | 버전 | 라이선스 |
| --- | --- | --- |
| mcp/sdk | 0.10.0 | Apache-2.0 |
| league/commonmark | composer.lock 참조 | BSD-3-Clause |
| nyholm/psr7 / psr7-server | 1.8.3 / 1.1.0 | MIT |
| @sveltejs/kit | 3.4.1 | MIT |
| @sveltejs/adapter-static | 4.0.1 | MIT |
| svelte | 5.59.2 | MIT |
| vite | 8.4.0 | MIT |
| TypeScript | 6.0.3 | Apache-2.0 |
| @lucide/svelte | 1.83.0 | ISC |
| @modelcontextprotocol/sdk | 1.32.2 | MIT; 테스트용 |
| Playwright | 1.65.1 | Apache-2.0; 테스트용 |
| @axe-core/playwright | 4.14.1 | MPL-2.0; 테스트용, 배포 런타임 제외 |

[SvelteKit 정적 빌드](https://svelte.dev/docs/kit/adapter-static), [SvelteKit 3 설정 변경](https://svelte.dev/docs/kit/migrating-to-sveltekit-3), [PHP MCP SDK](https://php.sdk.modelcontextprotocol.io/) 원문과 설치된 패키지 소스를 확인했습니다. PHP 최소 요구 8.2와 SvelteKit 빌드 Node 최소22.17을 반영했습니다. 운영은 Node를 실행하지 않습니다.

실행 환경 준비용 PHP/Node/MariaDB/Chromium/폰트는 임시 디렉터리에 설치했습니다. 이 바이너리들을 소스나 배포 ZIP에 복사하지 않습니다. Docker 베이스 이미지 라이선스와 운영체제 패키지는 각 배포자의 라이선스가 적용됩니다.

## 보관 자료

프로그램이 MIT라는 사실은 사용자가 가져오는 자료의 재배포 권한을 뜻하지 않습니다. 원본 URL·버전·직접 작성/원본 발췌 표기를 유지하고 해당 자료의 라이선스에 맞게 보관·공유하세요. 프로그램은 스킬을 자동 설치하거나 실행하지 않습니다.
