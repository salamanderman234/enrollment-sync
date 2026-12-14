# Design Decisions

Document ambiguities found in the brief and how each was resolved.

## Database Schema
- **Normalised `users` + `enrolments` tables**: Email identifies a person (`users.email UNIQUE`), and an enrolment is uniquely identified per `(user_id, course_code)`.
- **Timestamps in UTC**: All `starts_at`, `ends_at`, and `source_updated_at` values are stored as PostgreSQL `TIMESTAMPTZ` in UTC, converted from `Pacific/Auckland` on ingest.
- **Per-entity `source_updated_at`**: Tracked on both `users` and `enrolments` so older rows cannot overwrite newer user display names or newer enrolment records.
- **Extra CSV columns**: Exports may contain additional columns (e.g. `notes` in `sample/enrolments_sample.csv`); unknown columns are safely ignored during import.

## Pending Decisions (to be documented during implementation)
- Source-of-truth deletion/removal semantics for enrolments missing from a later full export vs rows skipped/conflicted in the file.
- Display name normalisation rules (whitespace, Unicode NFC, casing edge cases such as `O'Brien`, hyphens, accents).
- DST ambiguity / non-existent local times in `Pacific/Auckland`.
- Concurrency locking strategy (`pg_advisory_lock`).
- Streaming/batching strategy for 200,000+ rows within `memory_limit=128M`.
