/**
 * Composant : Input stylisé SENT SEN
 */

import { InputHTMLAttributes } from 'react';

interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  label?: string;
  error?: string;
  fullWidth?: boolean;
}

export function Input({ label, error, fullWidth = false, className = '', ...props }: InputProps) {
  return (
    <div style={{ width: fullWidth ? '100%' : 'auto', marginBottom: '1rem' }}>
      {label && (
        <label
          style={{
            display: 'block',
            marginBottom: '0.5rem',
            fontSize: 'var(--font-size-sm)',
            fontWeight: '500',
            color: 'var(--color-gray-700)',
          }}
        >
          {label}
          {props.required && <span style={{ color: 'var(--color-error)', marginLeft: '0.25rem' }}>*</span>}
        </label>
      )}
      <input
        className={`sent-sen-input ${className}`}
        style={{
          width: '100%',
          padding: '0.625rem 0.75rem',
          fontSize: 'var(--font-size-base)',
          border: `1px solid ${error ? 'var(--color-error)' : 'var(--color-gray-300)'}`,
          borderRadius: 'var(--radius-md)',
          backgroundColor: 'var(--color-white)',
          color: 'var(--color-gray-900)',
          transition: 'all var(--transition-base)',
          outline: 'none',
        }}
        onFocus={(e) => {
          e.target.style.borderColor = error ? 'var(--color-error)' : 'var(--color-primary)';
          e.target.style.boxShadow = error
            ? '0 0 0 3px rgba(239, 68, 68, 0.1)'
            : '0 0 0 3px rgba(225, 25, 45, 0.1)';
        }}
        onBlur={(e) => {
          e.target.style.borderColor = error ? 'var(--color-error)' : 'var(--color-gray-300)';
          e.target.style.boxShadow = 'none';
        }}
        {...props}
      />
      {error && (
        <div style={{ marginTop: '0.25rem', fontSize: 'var(--font-size-xs)', color: 'var(--color-error)' }}>
          {error}
        </div>
      )}
    </div>
  );
}
