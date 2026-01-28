/**
 * Composant : Bouton stylisé SENT SEN
 */

import { ButtonHTMLAttributes, ReactNode } from 'react';

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: 'primary' | 'secondary' | 'danger' | 'success' | 'ghost' | 'warning' | 'info';
  size?: 'sm' | 'md' | 'lg';
  fullWidth?: boolean;
  children: ReactNode;
}

export function Button({
  variant = 'primary',
  size = 'md',
  fullWidth = false,
  children,
  className = '',
  disabled,
  ...props
}: ButtonProps) {
  const baseStyles: React.CSSProperties = {
    display: 'inline-flex',
    alignItems: 'center',
    justifyContent: 'center',
    fontWeight: '500',
    border: 'none',
    borderRadius: 'var(--radius-md)',
    cursor: disabled ? 'not-allowed' : 'pointer',
    transition: 'all var(--transition-base)',
    outline: 'none',
    width: fullWidth ? '100%' : 'auto',
    opacity: disabled ? 0.6 : 1,
  };

  const variants: Record<string, Record<string, string>> = {
    primary: {
      backgroundColor: 'var(--color-primary)',
      color: 'var(--color-white)',
      hoverBg: 'var(--color-primary-hover)',
      focusShadow: '0 0 0 3px rgba(225, 25, 45, 0.2)',
    },
    secondary: {
      backgroundColor: 'var(--color-gray-200)',
      color: 'var(--color-gray-900)',
      hoverBg: 'var(--color-gray-300)',
      focusShadow: '0 0 0 3px rgba(107, 114, 128, 0.2)',
    },
    danger: {
      backgroundColor: 'var(--color-error)',
      color: 'var(--color-white)',
      hoverBg: '#DC2626',
      focusShadow: '0 0 0 3px rgba(239, 68, 68, 0.2)',
    },
    success: {
      backgroundColor: 'var(--color-success)',
      color: 'var(--color-white)',
      hoverBg: '#059669',
      focusShadow: '0 0 0 3px rgba(16, 185, 129, 0.2)',
    },
    ghost: {
      backgroundColor: 'transparent',
      color: 'var(--color-gray-700)',
      hoverBg: 'var(--color-gray-100)',
      focusShadow: '0 0 0 3px rgba(107, 114, 128, 0.1)',
    },
    warning: {
      backgroundColor: 'var(--color-warning)',
      color: 'var(--color-white)',
      hoverBg: '#D97706',
      focusShadow: '0 0 0 3px rgba(245, 158, 11, 0.2)',
    },
    info: {
      backgroundColor: 'var(--color-info)',
      color: 'var(--color-white)',
      hoverBg: '#2563EB',
      focusShadow: '0 0 0 3px rgba(59, 130, 246, 0.2)',
    },
  };

  const sizes = {
    sm: {
      padding: '0.375rem 0.75rem',
      fontSize: 'var(--font-size-sm)',
    },
    md: {
      padding: '0.5rem 1rem',
      fontSize: 'var(--font-size-base)',
    },
    lg: {
      padding: '0.75rem 1.5rem',
      fontSize: 'var(--font-size-lg)',
    },
  };

  const styles = {
    ...baseStyles,
    ...variants[variant],
    ...sizes[size],
  };

  return (
    <button
      className={`sent-sen-button sent-sen-button-${variant} sent-sen-button-${size} ${className}`}
      disabled={disabled}
      style={styles}
      {...props}
    >
      {children}
    </button>
  );
}
