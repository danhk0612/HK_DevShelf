# 공개 릴리스

저장소: https://github.com/danhk0612/HK_DevShelf
이미지: `ghcr.io/danhk0612/hk_devshelf`

범용 소스와 Docker 이미지에 특정 운영 URL, 계정, 비밀번호 또는 라이브러리 데이터를 포함하지 않습니다. 사용자는 `.env`와 영속 볼륨을 별도로 관리합니다. 기본 공개 이미지는 Linux amd64·루트 경로용입니다. MIT 라이선스와 외부 라이선스 고지는 이미지와 설치 ZIP에 포함됩니다.

## 게시 흐름

1. PHP/프런트/통합·보안·브라우저 및 Docker 루트/하위 경로 CI가 통과해야 합니다.
2. `main` push에서 frontend/package.json 버전의 GitHub Release가 아직 없으면 CI가 GHCR 이미지와 GitHub Release를 게시합니다. 같은 버전의 Release가 있으면 다시 게시하지 않습니다. 새 릴리스는 버전·변경 기록·`docs/releases/VERSION.md`와 코드에 표기된 버전을 함께 갱신합니다.
3. 이미지 태그는 버전과 전체 commit SHA입니다. OCI source/revision/version/license 라벨로 출처를 연결합니다. 릴리스에는 설치 ZIP, 소스 ZIP, SHA256SUMS, IMAGE_DIGEST.txt, Compose 두 파일과 환경 예제를 올립니다.
4. GitHub의 새 GHCR 패키지는 기본적으로 private일 수 있습니다. 패키지 Settings에서 Public으로 바꾼 뒤 **로그인 없는 별도 환경에서 pull**을 확인해야 공개 이미지 배포가 완료됩니다. 저장소 Public만으로 이미지 공개를 단정하지 않습니다.
5. NAS는 `compose.image.yaml`과 릴리스의 `IMAGE_DIGEST.txt`를 사용합니다. 소스 빌드한 로컬 이미지를 공개 이미지 설치 성공으로 대신하지 않습니다.

공식 안내: [GHCR 공개 및 접근](https://docs.github.com/en/packages/learn-github-packages/configuring-a-packages-access-control-and-visibility), [Actions에서 이미지 게시](https://docs.github.com/en/actions/tutorials/publish-packages/publish-docker-images).

## 운영 설치 확인

`DEVSHELF_URL`은 실제 HTTPS URL이며 기본 공개 이미지는 URL 경로가 비어 있어야 합니다. 프록시는 외부 Host와 Authorization을 앱으로 전달합니다. 루프백 health 성공과 외부 TLS/로그인/MCP 성공은 별개입니다.

외부 HTTPS에서 인증서 검증, 첫 화면·자산, 관리자 로그인·CSRF 쓰기, 읽기 토큰 MCP, 비공개 자료 제외, 썸네일을 확인합니다. 테스트 생성 자료만 정리하고 토큰을 폐기합니다. 테스트 스위트를 운영 DB에서 실행하지 않습니다.

## 백업 및 복구 연습

쓰기 중단 구간에 DB dump와 storage/thumbnails를 함께 백업합니다. 설정과 이미지 digest도 비공개 보관합니다. 운영 데이터의 DB 비밀번호·해시·토큰·본문을 로그나 저장소에 올리지 않습니다.

먼저 `devshelf_test`로 시작하는 새 DB와 별도 볼륨으로 복구를 연습하세요. 복원된 제목·본문·조합 순서·썸네일 해시·토큰 읽기·AI 비공개 범위를 확인합니다. 컨테이너 재생성 성공은 dump/restore 성공의 대체 증거가 아닙니다. 복구 확인 전 원본 백업/볼륨을 삭제하지 않습니다.
