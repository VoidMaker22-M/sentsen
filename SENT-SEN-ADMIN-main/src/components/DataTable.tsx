/**
 * Composant : Tableau de données paginé générique
 * Version améliorée avec design SENT SEN
 */

import { ReactNode } from 'react';
import { PaginatedResponse } from '@/types';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from './Button';

interface DataTableProps<T> {
  data: PaginatedResponse<T> | undefined;
  isLoading: boolean;
  renderRow: (item: T) => ReactNode;
  renderHeader: () => ReactNode;
  emptyMessage?: string;
  onPageChange: (page: number) => void;
  onLimitChange?: (limit: number) => void;
  currentPage: number;
  currentLimit?: number;
}

export function DataTable<T>({
  data,
  isLoading,
  renderRow,
  renderHeader,
  emptyMessage = 'Aucun élément trouvé',
  onPageChange,
  onLimitChange,
}: DataTableProps<T>) {
  if (isLoading) {
    return (
      <div style={{ padding: 'var(--spacing-2xl)', textAlign: 'center' }}>
        <div style={{ color: 'var(--color-gray-500)' }}>Chargement...</div>
      </div>
    );
  }

  if (!data || data.items.length === 0) {
    return (
      <div
        style={{
          padding: 'var(--spacing-2xl)',
          textAlign: 'center',
          color: 'var(--color-gray-500)',
          backgroundColor: 'var(--color-white)',
          borderRadius: 'var(--radius-lg)',
          boxShadow: 'var(--shadow-sm)',
        }}
      >
        {emptyMessage}
      </div>
    );
  }

  const { items, total, totalPages, page, limit } = data;

  return (
    <div
      style={{
        backgroundColor: 'var(--color-white)',
        borderRadius: 'var(--radius-lg)',
        boxShadow: 'var(--shadow-md)',
        overflow: 'hidden',
        animation: 'fadeIn var(--transition-base)',
      }}
    >
      <div style={{ overflowX: 'auto' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse' }}>
          <thead>
            <tr
              style={{
                backgroundColor: 'var(--color-gray-50)',
                borderBottom: '2px solid var(--color-gray-200)',
              }}
            >
              {renderHeader()}
            </tr>
          </thead>
          <tbody>
            {items.map((item, index) => (
              <tr
                key={index}
                style={{
                  borderBottom: '1px solid var(--color-gray-200)',
                  transition: 'background-color var(--transition-fast)',
                }}
                onMouseEnter={(e) => {
                  e.currentTarget.style.backgroundColor = 'var(--color-gray-50)';
                }}
                onMouseLeave={(e) => {
                  e.currentTarget.style.backgroundColor = 'transparent';
                }}
              >
                {renderRow(item)}
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {/* Pagination */}
      <div
        style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          padding: 'var(--spacing-md)',
          borderTop: '1px solid var(--color-gray-200)',
          backgroundColor: 'var(--color-gray-50)',
          flexWrap: 'wrap',
          gap: 'var(--spacing-md)',
        }}
      >
        <div style={{ color: 'var(--color-gray-600)', fontSize: 'var(--font-size-sm)' }}>
          Affichage de <strong>{items.length}</strong> sur <strong>{total}</strong> élément{total > 1 ? 's' : ''}
        </div>

        <div style={{ display: 'flex', gap: 'var(--spacing-sm)', alignItems: 'center', flexWrap: 'wrap' }}>
          {onLimitChange && (
            <select
              value={limit}
              onChange={(e) => onLimitChange(Number(e.target.value))}
              style={{
                padding: 'var(--spacing-sm) var(--spacing-md)',
                border: '1px solid var(--color-gray-300)',
                borderRadius: 'var(--radius-md)',
                fontSize: 'var(--font-size-sm)',
                backgroundColor: 'var(--color-white)',
                cursor: 'pointer',
                outline: 'none',
                transition: 'all var(--transition-base)',
              }}
              onFocus={(e) => {
                e.target.style.borderColor = 'var(--color-primary)';
                e.target.style.boxShadow = '0 0 0 3px rgba(225, 25, 45, 0.1)';
              }}
              onBlur={(e) => {
                e.target.style.borderColor = 'var(--color-gray-300)';
                e.target.style.boxShadow = 'none';
              }}
            >
              <option value={10}>10</option>
              <option value={20}>20</option>
              <option value={50}>50</option>
              <option value={100}>100</option>
            </select>
          )}

          <div style={{ display: 'flex', gap: 'var(--spacing-xs)', alignItems: 'center' }}>
            <Button
              variant="ghost"
              size="sm"
              onClick={() => onPageChange(page - 1)}
              disabled={page <= 1}
              style={{ padding: 'var(--spacing-xs)' }}
            >
              <ChevronLeft size={16} />
            </Button>

            <span style={{ padding: '0 var(--spacing-md)', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', minWidth: '80px', textAlign: 'center' }}>
              Page {page} / {totalPages}
            </span>

            <Button
              variant="ghost"
              size="sm"
              onClick={() => onPageChange(page + 1)}
              disabled={page >= totalPages}
              style={{ padding: 'var(--spacing-xs)' }}
            >
              <ChevronRight size={16} />
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
}
