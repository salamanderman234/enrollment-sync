import { useEffect, useState } from 'react';
import { getData, type EnrolmentRow } from './api/client';

export function App() {
  const [rows, setRows] = useState<EnrolmentRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;

    async function load(): Promise<void> {
      try {
        const data = await getData();
        if (!cancelled) {
          setRows(data);
          setError(null);
        }
      } catch (err) {
        if (!cancelled) {
          setError(err instanceof Error ? err.message : 'Failed to load data');
        }
      } finally {
        if (!cancelled) {
          setLoading(false);
        }
      }
    }

    void load();

    return () => {
      cancelled = true;
    };
  }, []);

  return (
    <main>
      <h1>Enrolment Sync</h1>
      <p>Upload an enrolment CSV to preview and apply changes.</p>

      {loading && <p>Loading...</p>}
      {error && <p role="alert">{error}</p>}
      {!loading && !error && <p>Loaded {rows.length} enrolment(s).</p>}
    </main>
  );
}
