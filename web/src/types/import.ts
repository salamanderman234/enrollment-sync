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

export interface ImportSummary {
  total: number;
  create: number;
  update: number;
  unchanged: number;
  skip: number;
  conflict: number;
  removed: number;
}

export interface ImportResponse {
  summary: ImportSummary;
  rows: DiffRow[];
}

export interface EnrolmentRow {
  id: number;
  email: string;
  first_name: string;
  last_name: string;
  course_code: string;
  role: 'student' | 'teacher' | 'assistant';
  starts_at: string;
  ends_at: string;
  status: 'active' | 'suspended';
  source_updated_at: string;
}

export interface DataResponse {
  page: number;
  limit: number;
  count: number;
  data: EnrolmentRow[];
}
