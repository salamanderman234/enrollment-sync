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

export async function checkHealth(): Promise<{ status: string }> {
  const response = await fetch('/api/health');
  if (!response.ok) {
    throw new Error(`API health check failed (${response.status})`);
  }
  return (await response.json()) as { status: string };
}

export async function getData(limit = 50, offset = 0): Promise<EnrolmentRow[]> {
  const params = new URLSearchParams({
    limit: String(limit),
    offset: String(offset),
  });

  const response = await fetch(`/api/data?${params.toString()}`);
  if (!response.ok) {
    throw new Error(`Failed to fetch enrolments (${response.status})`);
  }

  const payload = (await response.json()) as { data: EnrolmentRow[] };
  return payload.data;
}
