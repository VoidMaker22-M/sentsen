/**
 * Composant : Barre de filtres générique
 * Version améliorée avec design SENT SEN
 */

import { ReactNode } from 'react';
import { Card } from './Card';
import { Filter } from 'lucide-react';

interface FilterBarProps {
  children: ReactNode;
}

export function FilterBar({ children }: FilterBarProps) {
  return (
    <div style={{ marginBottom: 'var(--spacing-lg)' }}>
      <Card padding className="filter-bar">
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-md)' }}>
          <Filter size={18} style={{ color: 'var(--color-gray-500)' }} />
          <h3 style={{ margin: 0, fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em' }}>
            Filtres
          </h3>
        </div>
        <div
          style={{
            display: 'flex',
            gap: 'var(--spacing-md)',
            flexWrap: 'wrap',
            alignItems: 'flex-end',
          }}
        >
          {children}
        </div>
      </Card>
    </div>
  );
}

interface FilterFieldProps {
  label: string;
  children: ReactNode;
  fullWidth?: boolean;
}

export function FilterField({ label, children, fullWidth = false }: FilterFieldProps) {
  return (
    <div style={{ display: 'flex', flexDirection: 'column', minWidth: fullWidth ? '100%' : '150px', flex: fullWidth ? '1 1 100%' : '0 1 auto' }}>
      <label
        style={{
          marginBottom: 'var(--spacing-xs)',
          fontSize: 'var(--font-size-xs)',
          fontWeight: '600',
          color: 'var(--color-gray-600)',
          textTransform: 'uppercase',
          letterSpacing: '0.05em',
        }}
      >
        {label}
      </label>
      {children}
    </div>
  );
}
