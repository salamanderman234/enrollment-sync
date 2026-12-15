import type { EnrolmentRow } from '../types/import';

interface EnrolmentsTableProps {
  rows: EnrolmentRow[];
  page: number;
  loading: boolean;
  error: string | null;
  onPageChange: (nextPage: number) => void;
  onRefresh: () => void;
}

export function EnrolmentsTable({
  rows,
  page,
  loading,
  error,
  onPageChange,
  onRefresh,
}: EnrolmentsTableProps) {
  return (
    <section className="panel">
      <div className="panel-header">
        <h2>Database Enrolments (UTC)</h2>
        <div className="actions">
          <button type="button" onClick={onRefresh} disabled={loading}>
            Refresh
          </button>
        </div>
      </div>

      {error && (
        <p className="alert error" role="alert">
          {error}
        </p>
      )}

      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Email</th>
              <th>Name</th>
              <th>Course</th>
              <th>Role</th>
              <th>Status</th>
              <th>Starts (UTC)</th>
              <th>Ends (UTC)</th>
              <th>Source Updated (UTC)</th>
            </tr>
          </thead>
          <tbody>
            {loading ? (
              <tr>
                <td colSpan={9} className="empty-cell">
                  Loading...
                </td>
              </tr>
            ) : rows.length === 0 ? (
              <tr>
                <td colSpan={9} className="empty-cell">
                  No enrolments in database yet.
                </td>
              </tr>
            ) : (
              rows.map((row) => (
                <tr key={row.id}>
                  <td>{row.id}</td>
                  <td>{row.email}</td>
                  <td>
                    {row.first_name} {row.last_name}
                  </td>
                  <td>{row.course_code}</td>
                  <td>{row.role}</td>
                  <td>
                    <span className={`badge status-${row.status}`}>{row.status}</span>
                  </td>
                  <td>{row.starts_at}</td>
                  <td>{row.ends_at}</td>
                  <td>{row.source_updated_at}</td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      <div className="pagination">
        <button
          type="button"
          disabled={page <= 1 || loading}
          onClick={() => onPageChange(Math.max(1, page - 1))}
        >
          Previous
        </button>
        <span>Page {page}</span>
        <button
          type="button"
          disabled={rows.length < 50 || loading}
          onClick={() => onPageChange(page + 1)}
        >
          Next
        </button>
      </div>
    </section>
  );
}
