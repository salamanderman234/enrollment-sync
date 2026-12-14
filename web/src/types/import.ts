export type RowAction = 'create' | 'update' | 'unchanged' | 'skip' | 'conflict';

export type ReasonCode =
  | 'ok'
  | 'invalid_email'
  | 'missing_field'
  | 'bad_date'
  | 'ends_before_start'
  | 'role_conflict_in_file'
  | 'stale_source'
  | 'duplicate_in_file';

export interface DiffRow {
  line: number;
  action: RowAction;
  reason: ReasonCode;
}

export interface PreviewResponse {
  rows: DiffRow[];
}
