import { useCallback, useEffect, useState } from 'react';
import {
  applyImport,
  downloadRejectsCsv,
  getData,
  previewImport,
  type EnrolmentRow,
} from './api/client';
import { EnrolmentsTable } from './components/EnrolmentsTable';
import { PreviewTable } from './components/PreviewTable';
import { SummaryBar } from './components/SummaryBar';
import type { ImportResponse } from './types/import';
import './App.css';

export function App() {
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [importResult, setImportResult] = useState<ImportResponse | null>(null);
  const [resultMode, setResultMode] = useState<'preview' | 'applied'>('preview');
  const [submitting, setSubmitting] = useState(false);
  const [importError, setImportError] = useState<string | null>(null);

  const [dbRows, setDbRows] = useState<EnrolmentRow[]>([]);
  const [dbPage, setDbPage] = useState(1);
  const [dbLoading, setDbLoading] = useState(true);
  const [dbError, setDbError] = useState<string | null>(null);

  const loadDbRows = useCallback(async (page: number): Promise<void> => {
    setDbLoading(true);
    try {
      const response = await getData(page, 50);
      setDbRows(response.data);
      setDbError(null);
    } catch (err) {
      setDbError(err instanceof Error ? err.message : 'Failed to load database enrolments');
    } finally {
      setDbLoading(false);
    }
  }, []);

  useEffect(() => {
    void loadDbRows(dbPage);
  }, [dbPage, loadDbRows]);

  const handleFileChange = (file: File | null): void => {
    setSelectedFile(file);
    setImportResult(null);
    setImportError(null);
  };

  const handlePreview = async (): Promise<void> => {
    if (!selectedFile) {
      return;
    }

    setSubmitting(true);
    setImportError(null);
    try {
      const result = await previewImport(selectedFile);
      setImportResult(result);
      setResultMode('preview');
    } catch (err) {
      setImportError(err instanceof Error ? err.message : 'Preview failed');
    } finally {
      setSubmitting(false);
    }
  };

  const handleApply = async (): Promise<void> => {
    if (!selectedFile) {
      return;
    }

    setSubmitting(true);
    setImportError(null);
    try {
      const result = await applyImport(selectedFile);
      setImportResult(result);
      setResultMode('applied');
      setDbPage(1);
      await loadDbRows(1);
    } catch (err) {
      setImportError(err instanceof Error ? err.message : 'Apply failed');
    } finally {
      setSubmitting(false);
    }
  };

  const handleDownloadRejects = async (): Promise<void> => {
    if (!selectedFile) {
      return;
    }

    setSubmitting(true);
    setImportError(null);
    try {
      const blob = await downloadRejectsCsv(selectedFile);
      const url = URL.createObjectURL(blob);
      const anchor = document.createElement('a');
      anchor.href = url;
      anchor.download = 'rejects.csv';
      document.body.appendChild(anchor);
      anchor.click();
      anchor.remove();
      URL.revokeObjectURL(url);
    } catch (err) {
      setImportError(err instanceof Error ? err.message : 'Failed to download rejects.csv');
    } finally {
      setSubmitting(false);
    }
  };

  const hasRejects =
    importResult !== null &&
    importResult.summary.skip + importResult.summary.conflict > 0;

  return (
    <main className="container">
      <header className="page-header">
        <h1>Enrolment Sync</h1>
        <p>Upload a CSV export to preview diffs, apply changes, or download rejected rows.</p>
      </header>

      <section className="panel">
        <div className="upload-row">
          <input
            type="file"
            accept=".csv,text/csv"
            disabled={submitting}
            onChange={(e) => handleFileChange(e.target.files?.[0] ?? null)}
          />

          <div className="actions">
            <button
              type="button"
              disabled={!selectedFile || submitting}
              onClick={() => void handlePreview()}
            >
              {submitting ? 'Working...' : 'Preview Import'}
            </button>

            <button
              type="button"
              className="primary"
              disabled={!selectedFile || submitting}
              onClick={() => void handleApply()}
            >
              Apply Import
            </button>

            <button
              type="button"
              disabled={!selectedFile || !hasRejects || submitting}
              onClick={() => void handleDownloadRejects()}
            >
              Download rejects.csv
            </button>
          </div>
        </div>
      </section>

      {importError && (
        <p className="alert error" role="alert">
          {importError}
        </p>
      )}

      {importResult && resultMode === 'applied' && (
        <p className="alert success" role="status">
          Import applied successfully. Created: {importResult.summary.create}, Updated:{' '}
          {importResult.summary.update}, Unchanged: {importResult.summary.unchanged}, Skipped:{' '}
          {importResult.summary.skip}, Conflicts: {importResult.summary.conflict}, Removed:{' '}
          {importResult.summary.removed}.
        </p>
      )}

      {importResult && (
        <>
          <SummaryBar summary={importResult.summary} mode={resultMode} />
          <PreviewTable rows={importResult.rows} />
        </>
      )}

      <EnrolmentsTable
        rows={dbRows}
        page={dbPage}
        loading={dbLoading}
        error={dbError}
        onPageChange={setDbPage}
        onRefresh={() => void loadDbRows(dbPage)}
      />
    </main>
  );
}
