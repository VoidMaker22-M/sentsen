/**
 * Composant : Carte de statistique SENT SEN
 */

import { LucideIcon } from 'lucide-react';

interface StatsCardProps {
  title: string;
  value: string | number;
  icon: LucideIcon;
  description?: string;
  trend?: {
    value: number;
    isPositive: boolean;
  };
  color?: 'primary' | 'success' | 'warning' | 'info';
}

export function StatsCard({ title, value, icon: Icon, description, trend, color = 'primary' }: StatsCardProps) {
  const colorMap = {
    primary: { bg: 'rgba(225, 25, 45, 0.1)', color: 'var(--color-primary)' },
    success: { bg: 'var(--color-success-light)', color: 'var(--color-success)' },
    warning: { bg: 'var(--color-warning-light)', color: 'var(--color-warning)' },
    info: { bg: 'var(--color-info-light)', color: 'var(--color-info)' },
  };

  return (
    <div
      style={{
        backgroundColor: 'var(--color-white)',
        borderRadius: 'var(--radius-lg)',
        padding: 'var(--spacing-lg)',
        boxShadow: 'var(--shadow-md)',
        transition: 'all var(--transition-base)',
        cursor: 'default',
      }}
      onMouseEnter={(e) => {
        e.currentTarget.style.boxShadow = 'var(--shadow-lg)';
        e.currentTarget.style.transform = 'translateY(-2px)';
      }}
      onMouseLeave={(e) => {
        e.currentTarget.style.boxShadow = 'var(--shadow-md)';
        e.currentTarget.style.transform = 'translateY(0)';
      }}
    >
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--spacing-md)' }}>
        <div>
          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '500' }}>
            {title}
          </p>
          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-3xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
            {value}
          </p>
        </div>
        <div
          style={{
            padding: 'var(--spacing-md)',
            borderRadius: 'var(--radius-md)',
            backgroundColor: colorMap[color].bg,
            color: colorMap[color].color,
          }}
        >
          <Icon size={24} />
        </div>
      </div>

      {(description || trend) && (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
          {trend && (
            <span
              style={{
                fontSize: 'var(--font-size-sm)',
                fontWeight: '600',
                color: trend.isPositive ? 'var(--color-success)' : 'var(--color-error)',
              }}
            >
              {trend.isPositive ? '+' : ''}{trend.value}%
            </span>
          )}
          {description && (
            <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
              {description}
            </span>
          )}
        </div>
      )}
    </div>
  );
}
