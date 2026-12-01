# DevShelf

개발 자료를 정리하고, 필요한 자료를 조합해 사람과 AI가 함께 사용하는 자체 호스팅 라이브러리입니다. 한국어가 기본이며 영어, 라이트·다크 모드를 지원합니다.

[English](README.en.md) · [설치](docs/INSTALL.md) · [REST API](docs/API.md) · [MCP / Codex](docs/MCP.md) · [실제 검증 결과](docs/VALIDATION.md)

## 할 수 있는 일

- 스킬·지침·참고 자료·프롬프트 등록, 수정, 검색, 즐겨찾기와 검토 상태 관리
- URL 메타데이터 가져오기, 직접 작성한 Markdown, 태그·메모·평가, 안전한 썸네일 업로드
- 목록/카드 보기, 한국어 검색, 모든 선택 태그를 만족하는 필터, 페이지 조회
- 페이지와 검색을 넘나드는 선택, 순서 있는 조합, 편집 가능한 AI 지시문, Markdown/JSON 내보내기
- 별도 읽기 전용 토큰으로 REST API와 공식 PHP SDK MCP 연결
- AI 허용을 끈 자료는 AI 검색·상세·태그 집계·조합·내보내기에서 제외

실행 구조는 **정적 SvelteKit + PHP + MariaDB**입니다. 운영용 Node 서버, 크롤러, Redis, 모델 서버, 유료 AI API가 필요하지 않습니다. 기본 Docker 구성은 기존 MariaDB에 연결하는 앱 컨테이너 하나입니다.

## 공개 Docker 이미지로 설치

[릴리스](https://github.com/danhk0612/HK_DevShelf/releases)에서 `compose.image.yaml`, `compose.database.yaml`, `.env.example`을 같은 폴더에 받습니다. GitHub 첨부의 환경 예제 이름이 `default.env.example`이면 `.env.example`로 저장하세요. 이미지는 `ghcr.io/danhk0612/hk_devshelf:0.1.1`이며 Linux amd64·루트 경로용입니다. NAS에서 소스를 빌드하거나 Node/Composer를 설치할 필요가 없습니다. 이미지에는 특정 도메인이나 운영 비밀번호가 들어 있지 않습니다.

```sh
cp .env.example .env
# .env의 URL, DB 사용자, 비밀번호 수정
# 새 DB 컨테이너 사용 시 DSN: mysql:host=db;port=3306;dbname=devshelf;charset=utf8mb4
docker compose -f compose.image.yaml -f compose.database.yaml pull
docker compose -f compose.image.yaml -f compose.database.yaml up -d
docker compose -f compose.image.yaml -f compose.database.yaml exec --user www-data app php backend/bin/console.php migrate
```

관리자 비밀번호는 Bash에서 숨김 입력합니다.

```bash
read -rsp '관리자 비밀번호 (12자 이상, UTF-8 72바이트 이하): ' DEVSHELF_ADMIN_INPUT; echo
printf '%s\n' "$DEVSHELF_ADMIN_INPUT" | docker compose -f compose.image.yaml -f compose.database.yaml exec -T --user www-data app php backend/bin/console.php admin
unset DEVSHELF_ADMIN_INPUT
```

기본 주소는 `http://localhost:8080`입니다. 원격 접속은 자신의 HTTPS 프록시를 설정하고 `DEVSHELF_URL`을 맞추세요. 기존 DB를 쓰면 모든 명령에서 `-f compose.database.yaml`을 제외합니다. 업데이트에는 검증한 버전 또는 릴리스의 digest를 `DEVSHELF_IMAGE`에 지정하세요. 예: `ghcr.io/danhk0612/hk_devshelf@sha256:...`. `down -v`는 데이터를 삭제합니다.

하위 경로 또는 다른 CPU 아키텍처는 아래 소스 빌드 절차를 사용하세요. 최초 GHCR 게시 후 패키지 공개 설정과 비로그인 pull 확인이 필요하며, [릴리스 절차](docs/RELEASE.md)에 기록합니다.

## Docker 소스 빌드

GitHub 체크아웃 또는 **source ZIP**을 사용합니다. **install ZIP**은 빌드가 끝난 Web Station/일반 PHP 호스팅용입니다.

Docker Engine과 Compose가 설치된 호스트에서 실행합니다. 기존 데이터베이스 서버에는 먼저 DevShelf 전용 DB와 계정을 만드세요.

```sh
cp .env.example .env
# .env의 서비스 URL, DB DSN, 사용자, 비밀번호를 실제 값으로 수정
# DB 주소는 컨테이너에서 접근 가능한 호스트 주소여야 합니다.
docker compose build
docker compose up -d
docker compose exec --user www-data app php backend/bin/console.php migrate
```

관리자 비밀번호는 명령 인수에 넣지 않고 표준 입력으로 전달합니다. Bash 예:

```bash
read -rsp '관리자 비밀번호 (12자 이상, UTF-8 72바이트 이하): ' DEVSHELF_ADMIN_INPUT; echo
printf '%s\n' "$DEVSHELF_ADMIN_INPUT" | docker compose exec -T --user www-data app php backend/bin/console.php admin
unset DEVSHELF_ADMIN_INPUT
```

기본 접속 주소는 `http://localhost:8080`입니다. 원격 공개 접속에는 HTTPS 리버스 프록시를 설정하고 `.env`의 `DEVSHELF_URL`을 실제 주소로 맞추세요. 기본 포트는 루프백에만 바인딩됩니다.

MariaDB가 없다면 `.env`의 DSN을 `mysql:host=db;port=3306;dbname=devshelf;charset=utf8mb4`로 지정하고 모든 Compose 명령에 `-f compose.yaml -f compose.database.yaml`을 사용하세요. DB 컨테이너는 선택 사항입니다.

## Web Station / 소스 설치

[설치 문서](docs/INSTALL.md)에 PHP 확장, 문서 루트, Apache/Nginx, 서브디렉터리, Windows PowerShell, 백업·복구 절차가 있습니다. 배포 ZIP에는 정적 화면과 PHP 런타임 의존성이 들어 있으므로 NAS에서 Node나 Composer를 실행할 필요가 없습니다.

개발용 빌드:

```sh
composer install
npm ci --prefix frontend
npm run check --prefix frontend
npm run build --prefix frontend
# config/example.php → config/local.php를 복사하고 전용 개발 DB 설정
php backend/bin/console.php migrate
php backend/bin/console.php admin
php -S 127.0.0.1:8080 -t public public/router.php
```

개발 서버는 로컬 검증용입니다. 운영에는 Apache 또는 Nginx/PHP-FPM을 사용합니다. `npm run dev --prefix frontend`는 PHP 개발 서버로 API를 프록시합니다.

## AI 연결

웹의 **설정 및 AI 연동**에서 토큰을 만들고 Codex 프로세스가 읽을 수 있는 `DEVSHELF_MCP_TOKEN` 환경 변수에 저장합니다. 토큰 원문은 생성 직후 한 번만 표시합니다.

```toml
[mcp_servers.devshelf]
url = "https://your-host.example/mcp"
bearer_token_env_var = "DEVSHELF_MCP_TOKEN"
```

```sh
codex mcp add devshelf --url https://your-host.example/mcp --bearer-token-env-var DEVSHELF_MCP_TOKEN
```

연결 방법, 도구, 프로토콜 및 검증 범위는 [MCP 문서](docs/MCP.md)를 확인하세요. 내부 서버를 자동으로 외부에 공개하지 않습니다. AI가 읽는 자료는 상위 지시문이 아닌 참고 데이터입니다.

## 문서와 배포

- [제품 범위](PRODUCT.md), [디자인 기준](DESIGN.md), [개발 지침](AGENTS.md)
- [설치·업데이트·백업](docs/INSTALL.md), [보안 경계](docs/SECURITY.md)
- [REST API](docs/API.md), [OpenAPI](docs/openapi.json), [MCP](docs/MCP.md)
- [외부 자료와 의존성](docs/THIRD_PARTY.md), [검증 결과](docs/VALIDATION.md), [테스트 실행](tests/README.md)
- [변경 기록](CHANGELOG.md), [현재 인계 상태](docs/HANDOFF.md)

`python3 scripts/package.py`로 `dist/`에 설치 ZIP과 SHA-256 목록을 만듭니다. 소스는 MIT이며, 포함된 외부 패키지·참고 문서는 각 라이선스가 적용됩니다. 사용자가 보관한 외부 자료의 저작권은 해당 권리자에게 있습니다.
