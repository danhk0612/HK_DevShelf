# DevShelf

A self-hosted development-resource library for humans and read-only AI clients. Store skills, instructions, references and prompts; search in Korean or English; arrange ordered collections; generate editable reference prompts and Markdown/JSON exports.

Korean is the default UI language. English, light and dark themes are built in. Runtime: static SvelteKit, PHP 8.2+ and MariaDB 10.11+. No production Node process, background crawler, model server or paid AI service.

## Install the published Docker image

Download `compose.image.yaml`, `compose.database.yaml` and `.env.example` from [Releases](https://github.com/danhk0612/HK_DevShelf/releases). If GitHub names the environment attachment `default.env.example`, save it as `.env.example`. The image `ghcr.io/danhk0612/hk_devshelf:0.1.0` targets Linux amd64 and root-path installations. Configure your own domain and credentials at runtime; no source checkout, Node or Composer is needed.

Copy `.env.example` to `.env`. For the optional new DB, set the DSN to `mysql:host=db;port=3306;dbname=devshelf;charset=utf8mb4` and choose a unique database password.

```sh
docker compose -f compose.image.yaml -f compose.database.yaml pull
docker compose -f compose.image.yaml -f compose.database.yaml up -d
docker compose -f compose.image.yaml -f compose.database.yaml exec --user www-data app php backend/bin/console.php migrate
```

Create the administrator using the hidden password prompt below, adding `-f compose.image.yaml -f compose.database.yaml` to the Compose command. For an existing database, omit the database Compose file from every command. The default port is loopback-only; configure your own HTTPS proxy for remote access. Pin `DEVSHELF_IMAGE` to a release version or its digest. Do not use `down -v` on installed data. Subpaths and other architectures require a source build.

The maintainer must make the GHCR package public after its first publication and verify anonymous pulls; see [release procedure](docs/RELEASE.md).

## Build Docker from source

Use a Git checkout or the source ZIP for Docker. The install ZIP is prebuilt for Web Station or ordinary PHP hosting.

Copy `.env.example` to `.env`, configure the public URL and a dedicated MariaDB database/user, then:

```sh
docker compose build
docker compose up -d
docker compose exec --user www-data app php backend/bin/console.php migrate
```

Set the administrator password through stdin (12+ characters, at most 72 UTF-8 bytes), not a command-line argument:

```bash
read -rsp 'Administrator password: ' DEVSHELF_ADMIN_INPUT; echo
printf '%s\n' "$DEVSHELF_ADMIN_INPUT" | docker compose exec -T --user www-data app php backend/bin/console.php admin
unset DEVSHELF_ADMIN_INPUT
```

Open `http://localhost:8080`. Use HTTPS for remote access and match `DEVSHELF_URL` to your actual public URL. The default port binds only to loopback. For an optional new database, use both Compose files and set the DSN hostname to `db`.

For Web Station, point the document root at `public/`, copy `config/example.php` to `config/local.php`, and configure PHP and MariaDB. Release ZIPs contain the static UI and production PHP dependencies. Keep `config`, `vendor`, `backend` and `storage` outside the document root.

## AI access

Create a token in Settings & AI access. Save it as `DEVSHELF_MCP_TOKEN` in the environment inherited by Codex:

```toml
[mcp_servers.devshelf]
url = "https://your-host.example/mcp"
bearer_token_env_var = "DEVSHELF_MCP_TOKEN"
```

Seven read-only tools share the REST query and visibility policy. AI-disabled resources are excluded from every AI retrieval route. Browser-admin exports can include private resources deliberately selected by the human. Review exports before sharing.

[Installation](docs/INSTALL.md) · [API](docs/API.md) · [MCP](docs/MCP.md) · [Validation and limits](docs/VALIDATION.md) · [Tests](tests/README.md) · [Licenses](docs/THIRD_PARTY.md)

MIT for DevShelf code. Third-party code retains its licenses. This repository does not grant rights to material imported by its users.
