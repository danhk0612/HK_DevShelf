# Contributing

한국어 또는 영어로 이슈와 PR을 작성할 수 있습니다. / Issues and pull requests are welcome in Korean or English.

먼저 [PRODUCT.md](PRODUCT.md)와 [AGENTS.md](AGENTS.md)를 읽고 작은 범위의 변경을 제안해 주세요. 테스트는 `devshelf_test`로 시작하는 폐기 가능한 DB와 별도 저장소에서만 실행합니다. [tests/README.md](tests/README.md)에 실행 방법이 있습니다.

Read PRODUCT.md and AGENTS.md before changing scope. Use a disposable database prefixed `devshelf_test` and separate storage. Describe the behavior changed and the checks actually run. Keep Korean and English UI text aligned. Never commit `.env`, local configuration, database dumps, tokens or user data.

보안 제보는 [SECURITY.md](SECURITY.md)를 따릅니다. 코드 기여는 프로젝트의 MIT 라이선스로 제공하며 외부 자료의 기존 라이선스를 유지합니다.
