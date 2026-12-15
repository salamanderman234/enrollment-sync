# AI Usage

Document where AI tools helped during development, and at least one concrete example where AI output was wrong or needed correcting and how you noticed.

## Where AI Helped
- Initial project scaffolding (Docker Compose, PHP 8.4 + PostgreSQL 16 setup, React + TypeScript + Vite configuration, and CLI wiring). Coming from frameworks like Laravel and WordPress where this setup is handled out of the box, AI guidance helped set up the multi-service Docker environment, database initialization, and custom CLI structure.
- Designing and implementing `TransactionManager` (`src/Database/TransactionManager.php`), using PostgreSQL `pg_advisory_xact_lock` inside a database transaction so concurrent imports serialize cleanly without corrupting data and automatically roll back on failure.
- Building the stdio MCP server (`bin/mcp`, `src/Interfaces/Mcp/`), including JSON-RPC 2.0 request handling and `PreviewTokenStore` so `apply_import` refuses to run without a valid one-time token issued by `preview_import` for the same file.

## Where AI Output Needed Correcting
- **Initial scaffolding lacked modular separation:** The initial structure placed API handlers, routing, and database access too close together without clear boundaries. I noticed this while planning the HTTP endpoints and redesigned the flow around cleaner layering (`Interfaces/{Api,Cli,Mcp}` → `Services` → `Repositories` + `Lib` + `Database`) so business logic and database queries stay separated.
- **Over-consolidation into single large files:** When implementing features (such as `McpServer`, `CliApplication`, and the initial `Repository`/`ImportService`), AI tended to stack routing, argument parsing, token/state handling, and SQL/business logic into one file, making it harder to read and maintain. I had to review and ask for them to be split into single-responsibility classes (e.g. `PreviewTokenStore` + `Tools/*`, `CliCommand` + `Commands/*`, `UserRepository`/`EnrolmentRepository`/`ImportRunRepository`).
