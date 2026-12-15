import { useMemo, useState } from 'react';
import type { DiffRow, ReasonCode, RowAction } from '../types/import';

interface PreviewTableProps {
  rows: DiffRow[];
}

const ACTIONS: Array<RowAction | 'all'> = [
  'all',
  'create',
  'update',
  'unchanged',
  'skip',
  'conflict',
];

const REASONS: Array<ReasonCode | 'all'> = [
  'all',
  'ok',
  'invalid_email',
  'missing_field',
  'bad_date',
  'ends_before_start',
  'role_conflict_in_file',
  'stale_source',
  'duplicate_in_file',
];

const PAGE_SIZE = 100;

export function PreviewTable({ rows }: PreviewTableProps) {
  const [actionFilter, setActionFilter] = useState<RowAction | 'all'>('all');
  const [reasonFilter, setReasonFilter] = useState<ReasonCode | 'all'>('all');
  const [lineSearch, setLineSearch] = useState('');
  const [page, setPage] = useState(1);

  const filteredRows = useMemo(() => {
    const trimmedLine = lineSearch.trim();
    return rows.filter((row) => {
      if (actionFilter !== 'all' && row.action !== actionFilter) {
        return false;
      }
      if (reasonFilter !== 'all' && row.reason !== reasonFilter) {
        return false;
      }
      if (trimmedLine !== '' && !String(row.line).includes(trimmedLine)) {
        return false;
      }
      return true;
    });
  }, [rows, actionFilter, reasonFilter, lineSearch]);

  const totalPages = Math.max(1, Math.ceil(filteredRows.length / PAGE_SIZE));
  const safePage = Math.min(page, totalPages);
  const pageRows = filteredRows.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);

  return (
    <section className="panel">
      <div className="panel-header">
        <h2>Diff Rows ({filteredRows.length})</h2>
        <div className="filters">
          <label>
            Action
            <select
              value={actionFilter}
              onChange={(e) => {
                setActionFilter(e.target.value as RowAction | 'all');
                setPage(1);
              }}
            >
              {ACTIONS.map((action) => (
                <option key={action} value={action}>
                  {action}
                </option>
              ))}
            </select>
          </label>

          <label>
            Reason
            <select
              value={reasonFilter}
              onChange={(e) => {
                setReasonFilter(e.target.value as ReasonCode | 'all');
                setPage(1);
              }}
            >
              {REASONS.map((reason) => (
                <option key={reason} value={reason}>
                  {reason}
                </option>
              ))}
            </select>
          </label>

          <label>
            Line
            <input
              type="text"
              placeholder="e.g. 15"
              value={lineSearch}
              onChange={(e) => {
                setLineSearch(e.target.value);
                setPage(1);
              }}
            />
          </label>
        </div>
      </div>

      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Line</th>
              <th>Action</th>
              <th>Reason</th>
            </tr>
          </thead>
          <tbody>
            {pageRows.length === 0 ? (
              <tr>
                <td colSpan={3} className="empty-cell">
                  No matching rows.
                </td>
              </tr>
            ) : (
              pageRows.map((row) => (
                <tr key={`${row.line}-${row.action}-${row.reason}`}>
                  <td>{row.line}</td>
                  <td>
                    <span className={`badge tone-${row.action}`}>{row.action}</span>
                  </td>
                  <td>
                    <code>{row.reason}</code>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {totalPages > 1 && (
        <div className="pagination">
          <button
            type="button"
            disabled={safePage <= 1}
            onClick={() => setPage((p) => Math.max(1, p - 1))}
          >
            Previous
          </button>
          <span>
            Page {safePage} of {totalPages}
          </span>
          <button
            type="button"
            disabled={safePage >= totalPages}
            onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
          >
            Next
          </button>
        </div>
      )}
    </section>
  );
}
