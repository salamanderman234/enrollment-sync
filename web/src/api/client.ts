export async function checkHealth(): Promise<{ status: string }> {
  const response = await fetch('/api/health');
  if (!response.ok) {
    throw new Error(`API health check failed (${response.status})`);
  }
  return (await response.json()) as { status: string };
}
