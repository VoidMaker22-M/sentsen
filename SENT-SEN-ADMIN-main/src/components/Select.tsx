/**
 * Composant : Select stylisé SENT SEN
 */

import { SelectHTMLAttributes, ReactNode } from 'react';
import { ChevronDown } from 'lucide-react';

interface SelectProps extends Omit<SelectHTMLAttributes<HTMLSelectElement>, 'size'> {
  label?: string;
  error?: string;
  options: { value: string | number; label: string; disabled?: boolean }[];
  fullWidth?: boolean;
  selectSize?: 'sm' | 'md';
  leftIcon?: ReactNode;
  placeholder?: string;
}

export function Select({
  label,
  error,
  options,
  fullWidth = false,
  selectSize = 'md',
  leftIcon,
  placeholder,
  className = '',
  ...props
}: SelectProps) {
  const sizeStyles = {
    sm: {
      height: '36px',
      fontSize: 'var(--font-size-sm)',
      padding: '0 2rem 0 0.625rem',
      iconRight: '8px',
      iconSize: 14,
    },
    md: {
      height: '40px',
      fontSize: 'var(--font-size-base)',
      padding: '0 2.5rem 0 0.75rem',
      iconRight: '10px',
      iconSize: 16,
    },
  };

  const styles = sizeStyles[selectSize];
  const hasLeftIcon = !!leftIcon;
  const paddingLeft = hasLeftIcon ? (selectSize === 'sm' ? '2rem' : '2.5rem') : (selectSize === 'sm' ? '0.625rem' : '0.75rem');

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
      <div style={{ position: 'relative' }}>
        {leftIcon && (
          <div
            style={{
              position: 'absolute',
              left: selectSize === 'sm' ? '8px' : '10px',
              top: '50%',
              transform: 'translateY(-50%)',
              color: 'var(--color-gray-400)',
              pointerEvents: 'none',
              display: 'flex',
              alignItems: 'center',
            }}
          >
            {leftIcon}
          </div>
        )}
        <select
          className={`sent-sen-select ${className}`}
          style={{
            width: '100%',
            height: styles.height,
            paddingLeft,
            paddingRight: styles.padding.split(' ')[1],
            fontSize: styles.fontSize,
            border: `1px solid ${error ? 'var(--color-error)' : 'var(--color-gray-300)'}`,
            borderRadius: 'var(--radius-md)',
            backgroundColor: 'var(--color-white)',
            color: props.value === '' ? 'var(--color-gray-400)' : 'var(--color-gray-900)',
            transition: 'all var(--transition-base)',
            outline: 'none',
            cursor: 'pointer',
            appearance: 'none',
            WebkitAppearance: 'none',
            MozAppearance: 'none',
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
        >
          {placeholder && (
            <option value="" disabled>
              {placeholder}
            </option>
          )}
          {options.map((option) => (
            <option
              key={option.value}
              value={option.value}
              disabled={option.disabled}
            >
              {option.label}
            </option>
          ))}
        </select>
        <ChevronDown
          size={styles.iconSize}
          style={{
            position: 'absolute',
            right: styles.iconRight,
            top: '50%',
            transform: 'translateY(-50%)',
            color: 'var(--color-gray-400)',
            pointerEvents: 'none',
          }}
        />
      </div>
      {error && (
        <div style={{ marginTop: '0.25rem', fontSize: 'var(--font-size-xs)', color: 'var(--color-error)' }}>
          {error}
        </div>
      )}
    </div>
  );
}
