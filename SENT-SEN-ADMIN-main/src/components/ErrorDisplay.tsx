/**
 * Composant : Affichage d'erreurs SENT SEN
 */

import { ApiError } from '@/types';
import { AlertCircle } from 'lucide-react';
import { Card } from './Card';

interface ErrorDisplayProps {
  error: Error | ApiError | unknown;
  title?: string;
}

export function ErrorDisplay({ error, title = 'Erreur' }: ErrorDisplayProps) {
  let message = 'Une erreur est survenue';
  let details: Record<string, string[]> | undefined;

  if (error instanceof Error) {
    message = error.message;
  } else if (typeof error === 'object' && error !== null && 'error' in error) {
    const apiError = error as ApiError;
    message = apiError.error;
    details = apiError.details;
  }

  return (
    <Card padding>
      <div style={{ display: 'flex', alignItems: 'flex-start', gap: 'var(--spacing-md)' }}>
        <div
          style={{
            padding: 'var(--spacing-sm)',
            borderRadius: 'var(--radius-full)',
            backgroundColor: 'var(--color-error-light)',
            color: 'var(--color-error)',
            flexShrink: 0,
          }}
        >
          <AlertCircle size={20} />
        </div>
        <div style={{ flex: 1 }}>
          <strong style={{ display: 'block', marginBottom: 'var(--spacing-xs)', color: 'var(--color-error)', fontSize: 'var(--font-size-lg)' }}>
            {title}
          </strong>
          <p style={{ margin: 0, color: 'var(--color-gray-700)' }}>{message}</p>
          {details && Object.keys(details).length > 0 && (
            <ul style={{ margin: 'var(--spacing-md) 0 0 var(--spacing-lg)', padding: 0, color: 'var(--color-gray-600)' }}>
              {Object.entries(details).map(([field, messages]) => (
                <li key={field} style={{ marginBottom: 'var(--spacing-xs)' }}>
                  <strong style={{ color: 'var(--color-gray-900)' }}>{field}:</strong> {messages.join(', ')}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </Card>
  );
}
