# Design Decisions

Ambiguities, unclear points, and inconsistencies found in the challenge brief and how each was resolved.

## 1. Invalid `role` or `status` values have no dedicated JSON reason code
- **Inconsistency**: The brief requires rejecting invalid `role` (`student|teacher|assistant`) and `status` (`active|suspended`) values, yet restricts CLI `--format=json` `reason` values to `ok`, `invalid_email`, `missing_field`, `bad_date`, `ends_before_start`, `role_conflict_in_file`, `stale_source`, and `duplicate_in_file`.
- **Resolution**: Invalid or unrecognized `role` / `status` values are rejected (`action: skip`) with `reason: missing_field` so JSON output strictly stays within the allowed enum.

## 2. `duplicate_in_file` vs `stale_source` precedence when a later row is newer
- **Ambiguity**: The brief states *"The first occurrence wins and the later row is skipped"* for `duplicate_in_file`, and *"as above, but the later row has an older source_updated_at than the earlier row"* for `stale_source`. It is unclear whether a later row with a *newer* `source_updated_at` should replace the earlier row or still be skipped.
- **Resolution**: Followed the literal *"first occurrence wins"* rule — later rows with an older `source_updated_at` get `stale_source`, and later rows with an equal or newer `source_updated_at` get `duplicate_in_file`.

## 3. "The file is the source of truth" vs "Never overwrite stored data with older data"
- **Tension**: Full-file source-of-truth implies removing DB enrolments missing from the file, whereas `stale_source` / `skip` / `conflict` rules mean some rows in the file should not overwrite newer DB data.
- **Resolution**: During `apply()`, valid non-conflict keys present in the file (including `unchanged` and DB-`stale_source` rows) are marked as seen in `TEMP TABLE import_seen_keys (ON COMMIT DROP)`. Enrolments not in `import_seen_keys` are deleted (`removed_count`), while existing DB rows with a newer `source_updated_at` are never overwritten.

## 4. Extra CSV column (`notes`) in sample data
- **Inconsistency**: `sample/enrolments_sample.csv` includes a `notes` column that is not listed in the brief's `Input data` section.
- **Resolution**: Required columns are validated by header name, and any extra columns (such as `notes`) are safely ignored.

## 5. Unspecified normalisation & DST edge cases
- **Unclear**: *"Normalise display names before saving"* does not define handling for apostrophes (`O'Brien`), hyphens, multiple spaces, or Unicode forms, and *"Pacific/Auckland, no offset"* does not specify behaviour for DST spring-forward gaps or fall-back overlaps.
- **Resolution**: Display names are trimmed, Unicode NFC-normalised, whitespace-collapsed, and title-cased per word boundary while preserving apostrophes/hyphens. Local timestamps are parsed strictly without offset in `Pacific/Auckland` using `DateTimeImmutable` (rejecting invalid calendar dates like `2026-02-30`) and converted to UTC.
