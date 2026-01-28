/**
 * Composant : Badge stylisé SENT SEN
 */

import { ReactNode } from 'react';

interface BadgeProps {
  variant?: 'success' | 'error' | 'warning' | 'info' | 'default';
  children: ReactNode;
  className?: string;
}

export function Badge({ variant = 'default', children, className = '' }: BadgeProps) {
  const variants = {
    success: {
      backgroundColor: 'var(--color-success-light)',
      color: 'var(--color-success)',
    },
    error: {
      backgroundColor: 'var(--color-error-light)',
      color: 'var(--color-error)',
    },
    warning: {
      backgroundColor: 'var(--color-warning-light)',
      color: 'var(--color-warning)',
    },
    info: {
      backgroundColor: 'var(--color-info-light)',
      color: 'var(--color-info)',
    },
    default: {
      backgroundColor: 'var(--color-gray-100)',
      color: 'var(--color-gray-700)',
    },
  };

  return (
    <span
      className={`sent-sen-badge sent-sen-badge-${variant} ${className}`}
      style={{
        display: 'inline-flex',
        alignItems: 'center',
        padding: '0.25rem 0.5rem',
        fontSize: 'var(--font-size-xs)',
        fontWeight: '500',
        borderRadius: 'var(--radius-sm)',
        ...variants[variant],
      }}
    >
      {children}
    </span>
  );
}
