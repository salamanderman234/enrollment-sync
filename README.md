# Enrolment Sync

A tool for loading SIS enrolment CSV exports into PostgreSQL 16 via a shared PHP 8.4 import core, exposed through a CLI, HTTP API, and React + TypeScript (Vite) Web UI.

## Project Structure

```text
├── bin/sync               # CLI entrypoint (PHP 8.4)
├── database/schema.sql    # PostgreSQL 16 schema
├── docker/php/Dockerfile  # PHP 8.4 CLI image with pdo_pgsql, intl, Composer, 128M limit
├── public/index.php       # HTTP API front controller
├── src/
│   ├── Api/               # HTTP API handlers
│   ├── Cli/               # CLI commands
│   ├── Config/            # Environment-driven configuration
│   ├── Database/          # PDO connection & schema management
│   ├── Domain/            # Shared enums and value objects
│   ├── Import/            # Shared CSV parser, validator, normaliser, diff & apply engine
│   └── Mcp/               # Optional MCP stdio server
├── tests/
│   ├── Unit/
│   └── Integration/
└── web/                   # React + TypeScript + Vite Web UI
```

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

## Setup & Usage

> Commands below will work once dependencies are installed and services are started.

```bash
# Start PostgreSQL, PHP API, and Vite Web UI
docker compose up --build

# Install PHP dependencies (inside api container)
docker compose exec api composer install

# Create database schema
docker compose exec api php bin/sync create-schema

# Dry-run import
docker compose exec api php bin/sync import --file sample/enrolments_sample.csv --dry-run --format=json

# Run tests
docker compose exec api composer test
```

## Documentation

- [DECISIONS.md](DECISIONS.md) — design choices and resolved ambiguities
- [AI_USAGE.md](AI_USAGE.md) — notes on AI assistance during development
