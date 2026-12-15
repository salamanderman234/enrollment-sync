import type { DataResponse, EnrolmentRow, ImportResponse } from '../types/import';

async function parseJsonOrThrow<T>(response: Response, fallbackMessage: string): Promise<T> {
  const text = await response.text();
  let parsed: unknown = null;

  if (text !== '') {
    try {
      parsed = JSON.parse(text);
    } catch {
      parsed = null;
    }
  }

  if (!response.ok) {
    const errorMessage =
      parsed !== null &&
      typeof parsed === 'object' &&
      'error' in parsed &&
      typeof (parsed as { error: unknown }).error === 'string'
        ? (parsed as { error: string }).error
        : `${fallbackMessage} (${response.status})`;
    throw new Error(errorMessage);
  }

  return parsed as T;
}

export async function checkHealth(): Promise<{ status: string }> {
  const response = await fetch('/api/health');
  return parseJsonOrThrow<{ status: string }>(response, 'API health check failed');
}

export async function getData(page = 1, limit = 50): Promise<DataResponse> {
  const params = new URLSearchParams({
    page: String(page),
    limit: String(limit),
  });

  const response = await fetch(`/api/data?${params.toString()}`);
  return parseJsonOrThrow<DataResponse>(response, 'Failed to fetch enrolments');
}

export async function previewImport(file: File): Promise<ImportResponse> {
  const form = new FormData();
  form.append('file', file);

  const response = await fetch('/api/import?dry_run=1', {
    method: 'POST',
    body: form,
  });

  return parseJsonOrThrow<ImportResponse>(response, 'Preview failed');
}

export async function applyImport(file: File): Promise<ImportResponse> {
  const form = new FormData();
  form.append('file', file);

  const response = await fetch('/api/import', {
    method: 'POST',
    body: form,
  });

  return parseJsonOrThrow<ImportResponse>(response, 'Import failed');
}

export async function downloadRejectsCsv(file: File): Promise<Blob> {
  const form = new FormData();
  form.append('file', file);

  const response = await fetch('/api/import?format=rejects', {
    method: 'POST',
    body: form,
  });

  if (!response.ok) {
    await parseJsonOrThrow<never>(response, 'Failed to download rejects.csv');
  }

  return response.blob();
}

export type { EnrolmentRow };
