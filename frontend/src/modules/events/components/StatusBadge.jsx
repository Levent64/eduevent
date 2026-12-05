const LABELS = {
  draft: 'Draft',
  published: 'Published',
  cancelled: 'Cancelled',
  archived: 'Archived',
};

export default function StatusBadge({ status }) {
  return <span className={`m2-badge m2-badge--${status}`}>{LABELS[status] ?? status}</span>;
}
