/**
 * Composant : Card stylisée SENT SEN
 */

import { ReactNode } from 'react';

interface CardProps {
  children: ReactNode;
  title?: string;
  className?: string;
  padding?: boolean;
}

export function Card({ children, title, className = '', padding = true }: CardProps) {
  return (
    <div
      className={`sent-sen-card ${className}`}
      style={{
        backgroundColor: 'var(--color-white)',
        borderRadius: 'var(--radius-lg)',
        boxShadow: 'var(--shadow-md)',
        padding: padding ? 'var(--spacing-lg)' : 0,
        transition: 'box-shadow var(--transition-base)',
      }}
    >
      {title && (
        <h3
          style={{
            marginBottom: 'var(--spacing-md)',
            fontSize: 'var(--font-size-lg)',
            fontWeight: '600',
            color: 'var(--color-gray-900)',
          }}
        >
          {title}
        </h3>
      )}
      {children}
    </div>
  );
}
