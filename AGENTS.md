# DevShelf contributor instructions

DevShelf is a Korean-first, English-supported private development-resource library shared by a human administrator and read-only AI clients. Read PRODUCT.md before changing scope.

- Stack: static SvelteKit/TypeScript in `frontend/`; PHP 8.2+ in `backend/`; MariaDB 10.11+; public document root `public/`. No production Node process.
- Run: `composer install`; `npm ci --prefix frontend`; `npm run build --prefix frontend`; `php backend/bin/console.php migrate`; configure administrator with the console. See docs/INSTALL.md.
- Keep REST and MCP on the same Library service. AI visibility applies to search, detail, tag counts, collection members, exports, images and generated prompts. AI tokens never authorize mutation or external fetch.
- Prepared queries; strict field bounds; transactions for relations; CSRF for session writes; hash passwords/tokens; never log credentials or commit local config/data.
- Network fetching goes through SafeFetcher only. Pin validated public IPs; validate every redirect. Decode and re-encode thumbnails. Never render raw untrusted HTML.
- UI work: read DESIGN.md, `.agents/skills/devshelf-design/SKILL.md` and `.agents/skills/web-design-guidelines/SKILL.md`. No external automation hooks/Live mode. Project/user rules take priority.
- MCP changes: read docs/MCP.md and the installed SDK transport; run `php tests/integration.php` and `node tests/mcp-client.mjs` (see tests/README.md). Do not implement protocol handling yourself.
- Checks: PHP lint, `npm run check --prefix frontend`, production build, integration/security tests, browser tests. Record actual results in docs/VALIDATION.md; distinguish isolated tests, Docker tests and live NAS deployment.
- Schema migrations are additive and recorded. Never reset a database outside an explicitly disposable test instance. Test DBs must have names beginning `devshelf_test`.
- No production credentials, changes to other /web projects, unrequested external publication, or background collectors. Small cohesive modules; do not add a framework/service without need.
