/**
 * Composant : État vide SENT SEN
 */

import { Inbox } from 'lucide-react';

interface EmptyStateProps {
  message?: string;
  icon?: React.ReactNode;
}

export function EmptyState({ message = 'Aucun élément trouvé', icon }: EmptyStateProps) {
  return (
    <div
      style={{
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        padding: 'var(--spacing-2xl)',
        textAlign: 'center',
        backgroundColor: 'var(--color-white)',
        borderRadius: 'var(--radius-lg)',
        boxShadow: 'var(--shadow-sm)',
      }}
    >
      <div
        style={{
          width: '64px',
          height: '64px',
          borderRadius: 'var(--radius-full)',
          backgroundColor: 'var(--color-gray-100)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          marginBottom: 'var(--spacing-lg)',
          color: 'var(--color-gray-400)',
        }}
      >
        {icon || <Inbox size={32} />}
      </div>
      <p style={{ fontSize: 'var(--font-size-lg)', color: 'var(--color-gray-600)', margin: 0, fontWeight: '500' }}>
        {message}
      </p>
    </div>
  );
}
