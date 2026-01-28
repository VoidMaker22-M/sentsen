/**
 * SearchInput - Composant de recherche moderne avec debounce
 * Design system SENT SEN
 */

import { useState, useEffect } from 'react';
import { Search } from 'lucide-react';

interface SearchInputProps {
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
  debounceMs?: number;
  size?: 'sm' | 'md';
  fullWidth?: boolean;
}

export function SearchInput({
  value,
  onChange,
  placeholder = 'Rechercher...',
  debounceMs = 300,
  size = 'md',
  fullWidth = false,
}: SearchInputProps) {
  const [internalValue, setInternalValue] = useState(value);

  // Sync avec prop externe
  useEffect(() => {
    setInternalValue(value);
  }, [value]);

  // Debounce
  useEffect(() => {
    const timer = setTimeout(() => {
      if (internalValue !== value) {
        onChange(internalValue);
      }
    }, debounceMs);

    return () => clearTimeout(timer);
  }, [internalValue, debounceMs, onChange, value]);

  const sizeStyles = {
    sm: {
      height: '36px',
      fontSize: 'var(--font-size-sm)',
      paddingLeft: '36px',
      paddingRight: 'var(--spacing-md)',
      iconLeft: '12px',
      iconSize: 14,
    },
    md: {
      height: '40px',
      fontSize: 'var(--font-size-base)',
      paddingLeft: '40px',
      paddingRight: 'var(--spacing-md)',
      iconLeft: '12px',
      iconSize: 16,
    },
  };

  const styles = sizeStyles[size];

  return (
    <div
      style={{
        position: 'relative',
        width: fullWidth ? '100%' : 'auto',
        minWidth: '200px',
      }}
    >
      <Search
        size={styles.iconSize}
        style={{
          position: 'absolute',
          left: styles.iconLeft,
          top: '50%',
          transform: 'translateY(-50%)',
          color: 'var(--color-gray-400)',
          pointerEvents: 'none',
        }}
      />
      <input
        type="text"
        value={internalValue}
        onChange={(e) => setInternalValue(e.target.value)}
        placeholder={placeholder}
        style={{
          width: '100%',
          height: styles.height,
          paddingLeft: styles.paddingLeft,
          paddingRight: styles.paddingRight,
          fontSize: styles.fontSize,
          border: '1px solid var(--color-gray-300)',
          borderRadius: 'var(--radius-md)',
          backgroundColor: 'var(--color-white)',
          color: 'var(--color-gray-900)',
          outline: 'none',
          transition: 'all var(--transition-base)',
        }}
        onFocus={(e) => {
          e.currentTarget.style.borderColor = 'var(--color-primary)';
          e.currentTarget.style.boxShadow = '0 0 0 3px rgba(225, 25, 45, 0.1)';
        }}
        onBlur={(e) => {
          e.currentTarget.style.borderColor = 'var(--color-gray-300)';
          e.currentTarget.style.boxShadow = 'none';
        }}
      />
    </div>
  );
}
