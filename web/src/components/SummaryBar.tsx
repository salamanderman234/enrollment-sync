import type { ImportSummary } from '../types/import';

interface SummaryBarProps {
  summary: ImportSummary;
  mode: 'preview' | 'applied';
}

export function SummaryBar({ summary, mode }: SummaryBarProps) {
  const items: Array<{ label: string; value: number; tone: string }> = [
    { label: 'Total', value: summary.total, tone: 'neutral' },
    { label: 'Create', value: summary.create, tone: 'create' },
    { label: 'Update', value: summary.update, tone: 'update' },
    { label: 'Unchanged', value: summary.unchanged, tone: 'unchanged' },
    { label: 'Skip', value: summary.skip, tone: 'skip' },
    { label: 'Conflict', value: summary.conflict, tone: 'conflict' },
  ];

  if (mode === 'applied') {
    items.push({ label: 'Removed', value: summary.removed, tone: 'skip' });
  }

  return (
    <div className="summary-grid" aria-label="Import summary">
      {items.map((item) => (
        <div key={item.label} className={`summary-card tone-${item.tone}`}>
          <span className="summary-label">{item.label}</span>
          <strong className="summary-value">{item.value}</strong>
        </div>
      ))}
    </div>
  );
}
