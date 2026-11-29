# 배포 상태와 운영 인계

DevShelf는 MIT 라이선스의 범용 자체 호스팅 프로젝트입니다. 소스 저장소는 `danhk0612/HK_DevShelf`, 공개 이미지 경로는 `ghcr.io/danhk0612/hk_devshelf`입니다. 저장소 공개, GHCR 게시, 이미지 공개 설정, NAS 설치는 각각 결과를 확인해야 합니다.

## 배포 방식

- 일반 사용자: GitHub Release의 `compose.image.yaml`, 선택적 `compose.database.yaml`, `.env.example`을 받아 설치합니다. 도메인·DB·비밀번호는 각자의 환경에서 설정합니다.
- 공개 이미지: Linux amd64·루트 경로. 사용자 데이터와 특정 운영 도메인은 포함하지 않습니다.
- 하위 경로/다른 CPU: 소스와 Dockerfile로 빌드합니다.
- 일반 PHP/Web Station: install ZIP을 사용합니다.

NAS에서 소스 빌드한 이미지의 루트/하위 경로·MCP·영속성 재검증은 PASS입니다. 공개 GHCR 이미지의 실제 pull과 운영 HTTPS 경로·백업 복구는 해당 환경에서 별도 확인합니다. [검증 기록](VALIDATION.md), [릴리스 절차](RELEASE.md), [설치](INSTALL.md)를 참고하세요.

업데이트는 코드·UI와 additive migration을 함께 적용합니다. 운영 DB에서 테스트 스위트를 실행하지 마세요. 백업 없이 볼륨을 삭제하거나 DB를 초기화하지 않습니다. 기존 운영 서비스와 사용자 라이브러리 자료는 설치자의 관리 대상입니다.


2026-11-29 v0.1.0 소스·GitHub Release·GHCR 게시 완료. 릴리스 CI 전체 성공과 이미지의 익명 registry 접근, 공개 ZIP 체크섬을 확인했습니다. NAS는 Release의 IMAGE_DIGEST.txt 값으로 설치하세요. 이 공개 이미지의 NAS pull/실행·운영 HTTPS·백업 복구는 아직 별도 확인 대상입니다.
