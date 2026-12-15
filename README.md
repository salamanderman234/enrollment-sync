# Enrolment Sync

A tool for loading SIS enrolment CSV exports into PostgreSQL 16 via a shared PHP 8.4 import core, exposed through a CLI, HTTP API, React + TypeScript (Vite) Web UI, and stdio MCP server.

## Configuration

Copy `.env.example` to `.env` and adjust as needed:

- `DB_HOST` (default: `db` in Docker, `127.0.0.1` locally)
- `DB_PORT` (default: `5432`)
- `DB_NAME` (default: `sync`)
- `DB_USER` (default: `sync`)
- `DB_PASSWORD` (default: `sync`)
- `APP_TIMEZONE` (default: `Pacific/Auckland`)
- `API_PORT` (default: `8080`)
- `WEB_PORT` (default: `5173`)

Docker Compose automatically loads `.env` for the services; when running PHP locally outside Docker, values come from OS environment variables (or fall back to the defaults above).

## Setup & Web UI

```bash
# Start PostgreSQL, PHP API, and Vite Web UI
docker compose up --build

# Install PHP dependencies (if not already installed)
docker compose exec api composer install

# Run tests
docker compose exec api composer test

# Check / auto-format PHP code style
docker compose exec api composer cs
docker compose exec api composer cbf

# Type-check frontend
docker compose exec web npm run typecheck
```

- **Web UI:** `http://localhost:5173`
- **HTTP API:** `http://localhost:8080`

## CLI Usage

```bash
# Create database schema
docker compose exec api php bin/sync create-schema

# Dry-run import (JSON output)
docker compose exec api php bin/sync import --file sample/enrolments_sample.csv --dry-run --format=json

# Dry-run import (text output)
docker compose exec api php bin/sync import --file sample/enrolments_sample.csv --dry-run --format=text

# Apply import to PostgreSQL
docker compose exec api php bin/sync import --file sample/enrolments_sample.csv

# Verify 128M memory limit
docker compose exec api php -d memory_limit=128M bin/sync import --file sample/enrolments_sample.csv --dry-run --format=json > /dev/null
```

## MCP Server Usage

The stdio MCP server (`bin/mcp`) exposes `preview_import` and `apply_import`. `apply_import` requires a one-time `preview_token` issued by `preview_import` for the exact same file.

### Client Configuration (stdio)

```json
{
  "mcpServers": {
    "enrolment-sync": {
      "command": "docker",
      "args": ["compose", "exec", "-T", "api", "php", "bin/mcp"]
    }
  }
}
```

### Quick Terminal Test

```bash
printf '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{}}\n{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}\n{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"preview_import","arguments":{"file_path":"sample/enrolments_sample.csv"}}}\n' | docker compose exec -T api php bin/mcp
```
