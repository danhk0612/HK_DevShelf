# 설치 및 운영

## 요구사항

- PHP 8.2 이상. 현재 검증은 8.4.28. 확장: PDO/pdo_mysql, mbstring, curl, DOM/XML, GD(WebP 지원), fileinfo, session, openssl, ctype, iconv.
- MariaDB 10.11 이상 권장, utf8mb4. 격리 검증은 11.8.10. 일반 CRUD 계정과 마이그레이션용 CREATE/ALTER/INDEX 권한이 필요합니다.
- Apache 2.4 + mod_rewrite/mod_headers 또는 Nginx + PHP-FPM.
- 소스 빌드 시 Node >=22.17 (권장 24), npm, Composer 2. 배포 ZIP 실행 시 불필요.

새 DB와 전용 계정을 만들고 `config/local.php` 또는 환경 변수로 접속합니다. 기존 서비스 DB를 재사용하거나 초기화하지 마세요. migration은 버전 테이블에 적용 기록을 남기며 기존 자료를 지우지 않습니다.

## Web Station

1. 설치 ZIP을 풀고 전체 `devshelf/` 폴더를 웹 문서 루트 밖에 놓습니다.
2. Web Station 웹 포털의 문서 루트를 **devshelf/public**으로 지정합니다. 프로젝트 상위 폴더를 문서 루트로 지정하면 안 됩니다.
3. PHP 8.2+ 프로필에서 필요한 확장을 켭니다. `deploy/php.ini`의 제한을 해당 프로필에 반영합니다. CLI PHP와 웹 PHP 프로필은 별개이므로 둘 다 확인하세요.
4. `config/example.php`를 `config/local.php`로 복사합니다. 실제 URL(서브경로 포함), DB, 저장 경로를 설정합니다. 환경 변수가 있으면 PHP 설정 파일보다 우선합니다.
5. PHP 실행 계정이 `storage/`에 쓰도록 권한을 부여합니다. config는 실행 계정이 읽을 수 있게 하되 다른 사용자에게 공개하지 않습니다. 777 권한을 사용하지 마세요.
6. 해당 PHP 실행 파일로 `php backend/bin/console.php migrate`, `php backend/bin/console.php admin`을 실행합니다. 관리자 생성은 비밀번호를 stdin으로 받습니다. 비밀번호는 12자 이상, UTF-8 72바이트 이하입니다. 터미널 입력을 숨기는 방법은 README를 참고하세요. 관리자 재설정은 기존 웹 세션을 무효화합니다.
7. Apache는 포함된 `.htaccess`에 `AllowOverride All`이 필요합니다. Nginx는 `deploy/nginx.conf.example`을 해당 PHP-FPM 소켓에 맞게 반영합니다. Authorization 및 Host 헤더를 PHP까지 전달하세요.
8. 로그인 → 자료 등록 → 토큰 생성 → MCP 조회를 실제 서비스 주소에서 점검합니다.

## 설정

| 환경 변수 | 의미 |
| --- | --- |
| DEVSHELF_NAME | 서비스 이름, 기본 DevShelf |
| DEVSHELF_URL | 브라우저에서 접속하는 정확한 URL, 끝 슬래시 없이 |
| DEVSHELF_DB_DSN | PDO MySQL DSN, `charset=utf8mb4` 포함 |
| DEVSHELF_DB_USER / DEVSHELF_DB_PASSWORD | 전용 DB 계정 |
| DEVSHELF_STORAGE | 문서 루트 밖 영속 저장 경로 |
| BASE_PATH | 빌드 시 설치 서브경로, 기본 빈 문자열 |

서비스 이름은 런타임 설정입니다. API/MCP는 같은 출처와 설치 경로를 사용합니다. CORS 전체 허용 기능은 제공하지 않습니다. 호스트·Origin은 DEVSHELF_URL과 일치해야 합니다. 리버스 프록시는 원래 Host를 유지합니다. Secure 쿠키 여부는 신뢰할 수 없는 전달 헤더가 아닌 설정 URL의 HTTPS 여부로 결정합니다.

## 서브디렉터리

예: `https://nas.example/devshelf`:

```sh
BASE_PATH=/devshelf npm run build --prefix frontend
```

PowerShell: `$env:BASE_PATH='/devshelf'; npm run build --prefix frontend`.

`DEVSHELF_URL`도 같은 서브경로를 포함해야 합니다. Apache는 `Alias /devshelf /path/to/devshelf/public` 및 해당 Directory 허용 설정을 추가합니다. Docker는 BASE_PATH로 빌드하고 runtime URL의 경로가 일치하면 시작 시 Alias를 구성합니다. Nginx는 `/devshelf/api/v1/...` 및 `/devshelf/mcp`를 **고정된** api.php에 전달하고 `/devshelf/` 정적 경로를 public 디렉터리에 매핑합니다. 임의 URL을 SCRIPT_FILENAME에 연결하지 마세요. 루트용 ZIP은 서브경로 설치 전에 재빌드해야 합니다.

## Docker

기본 compose.yaml은 기존 MariaDB를 사용합니다. 컨테이너의 `127.0.0.1`은 NAS나 호스트 DB가 아닙니다. 컨테이너에서 접근 가능한 DB 주소와 DB 측 허용 계정을 지정하세요. 외부 네트워크 개방은 자동으로 수행하지 않습니다.

신규 DB가 필요한 설치에만 `compose.database.yaml`을 함께 사용합니다. 앱 데이터 볼륨에는 썸네일과 세션만 있으며 DB는 별도 영속 저장소입니다. **`docker compose down -v`는 데이터를 지웁니다.** 일반 종료는 `docker compose down`을 사용하세요.

비밀번호에 `$` 등이 있으면 Compose `.env` 구문에 맞게 작은따옴표로 감싸세요. DB 비밀번호 및 토큰을 이미지 빌드 인수로 전달하지 않습니다.

## Windows 개발

PHP/Composer, Node 24, MariaDB 또는 Docker Desktop을 준비합니다. `composer install`, `npm ci --prefix frontend`, `npm run build --prefix frontend`은 Windows에서도 동일합니다. 배포 패키징은 Python 3을 사용합니다.

PowerShell의 관리자 비밀번호 입력 예:

```powershell
$secure = Read-Host 'Administrator password' -AsSecureString
$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
try {
  [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) | docker compose exec -T --user www-data app php backend/bin/console.php admin
} finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr); Remove-Variable secure,ptr }
```

## 백업·복구·업데이트

DB와 `storage/thumbnails/`를 같은 시점으로 백업하세요. 별도 비공개 설정 파일도 암호화된 저장소에 보관합니다. 웹 세션은 복구할 필요가 없습니다.

- 잠시 웹 쓰기를 중단하고 `mariadb-dump --single-transaction --default-character-set=utf8mb4 -u devshelf -p devshelf > devshelf.sql` 실행. 비밀번호는 프롬프트로 입력합니다.
- 썸네일 폴더를 tar 등으로 보관합니다. Docker는 저장 볼륨에서 백업합니다.
- 복구는 빈 전용 DB에 SQL을 넣고 같은 썸네일을 복원합니다. 소유권과 권한을 맞춥니다. 정상 로그인·상세·이미지·조합·MCP 조회까지 검증합니다.
- 업데이트 전 백업. 새 배포본으로 소스/정적 UI/vendor를 교체하고 `config/local.php`, `.env`, `storage`는 유지합니다. 마이그레이션 실행 후 PHP opcache/FPM을 갱신합니다.
- 실패 시 코드와 DB·이미지 백업을 같은 버전으로 복원합니다. 다운 마이그레이션이나 운영 DB 자동 삭제는 제공하지 않습니다.

개발용 `public/router.php`는 배포 ZIP에서 제외합니다. PHP 개발 서버, 브라우저 자동화, 테스트 DB는 운영에 필요하지 않습니다.

`002_edit_revisions.sql`은 기존 자료·조합에 revision 열을 추가합니다. 이전 개발본에서 업데이트할 때 웹 쓰기를 잠시 중단하고, 마이그레이션과 PHP·정적 UI 교체를 함께 진행하세요. 이전 UI에는 revision 전송이 없어 갱신 요청이 거절됩니다. 이전 형식의 로그인 세션은 재로그인이 필요합니다. 마이그레이션을 반복 실행해도 자료를 초기화하지 않습니다.
