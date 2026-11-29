# Test execution

Use a **disposable database whose name begins `devshelf_test`**, with a separately configured storage path. Never point tests at a production database. Fixture passwords are local/CI-only, not shipped administrator credentials.

```sh
export DEVSHELF_URL=http://127.0.0.1:8080
export DEVSHELF_DB_DSN='mysql:host=127.0.0.1;dbname=devshelf_test;charset=utf8mb4'
export DEVSHELF_DB_USER=your_test_user
export DEVSHELF_DB_PASSWORD=your_test_password
export DEVSHELF_STORAGE=/tmp/devshelf-test-storage
export DEVSHELF_TEST_PASSWORD=choose-a-test-only-password
composer install
npm ci --prefix frontend
npm run check --prefix frontend
npm run build --prefix frontend
php backend/bin/console.php migrate
printf '%s\n' "$DEVSHELF_TEST_PASSWORD" | php backend/bin/console.php admin
php -S 127.0.0.1:8080 -t public public/router.php
```

From another shell with the same environment:

```sh
find backend public -name '*.php' -exec php -l {} \;
php tests/deployment.php
php tests/integration.php
php tests/audit.php
node tests/mcp-client.mjs
npx --prefix frontend playwright install chromium
node tests/browser.mjs
node tests/browser-recovery.mjs
php tests/performance.php
# Optional external network checks (GitHub metadata/image, redirect service):
php tests/network.php
composer audit
npm audit --prefix frontend
python3 scripts/package.py
```

An existing Chromium can be selected using `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH`. Linux CI uses `playwright install --with-deps chromium`. The browser test leaves labeled synthetic resources/collections/tags in the disposable test database for screenshot inspection; do not ship that database. Integration fixtures clean their resources on successful completion, while a failing test may leave inspectable test rows. Performance fixtures are cleaned in `finally`.

Coverage: session and CSRF, URL duplication, Korean notes search, filters, safe Markdown, relation order/cascades, hashed and revoked tokens, AI visibility across routes, SSRF denial, image re-encoding/cleanup, MCP versions and all tools. The official JS SDK provides an independent client handshake/tool test. Browser coverage includes login, creation, detail, selection persistence, collection save, export, token management, localization, themes, mobile layout and axe WCAG-targeted checks. Performance samples 500/5000 generated resources with warmed repeated queries; figures are not live NAS capacity claims.

`docs/VALIDATION.md` records what was actually run. CI configuration being present does not mean a GitHub Actions run has occurred.

`audit.php` starts separate PHP processes/DB connections to contend over resource edits, opposite collection orders, image replacement/deletion and the token cap. It also injects an image DB update failure using a test-only trigger, tests unwritable storage, expires its own session file and temporarily changes/restores the disposable administrator hash. It requires `proc_open`, CREATE/DROP TRIGGER privileges and permission to kill another connection of the same test user and a Unix `/proc` filesystem for the unwritable-storage case. Run it **before browser tests, not concurrently**, because the password-reset check invalidates other administrator sessions. It guards the database name and cleans its own fixtures; a failed injected-trigger setup may require inspection of the disposable test DB.

`browser-recovery.mjs` requires the same disposable DB/storage environment and access to its session files. It verifies stale-edit/AI visibility protection, actual session expiry with draft retention and explicit retry, collection conflicts/unsaved confirmation, and partial image failure without duplicate creation. It must not be pointed at an installed production instance.

`deployment.php` reproduces the Nyholm no-port duplicate Host with the installed SDK middleware and checks local HTTP health responses at root/subpaths, including failure cases. It needs no DB. Docker CI builds both paths from a disposable checkout with selected mode-000 source files and waits for the image healthcheck; this configuration is not evidence of a completed Docker run.
