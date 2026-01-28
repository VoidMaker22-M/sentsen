/**
 * Composant SegmentedControl SENT SEN - Alternative moderne aux selects
 */

export interface SegmentedOption {
  value: string;
  label: string;
}

interface SegmentedControlProps {
  options: SegmentedOption[];
  value: string;
  onChange: (value: string) => void;
  size?: 'sm' | 'md';
}

export function SegmentedControl({ options, value, onChange, size = 'md' }: SegmentedControlProps) {
  const sizeStyles = {
    sm: {
      padding: 'var(--spacing-xs) var(--spacing-md)',
      fontSize: 'var(--font-size-sm)',
    },
    md: {
      padding: 'var(--spacing-sm) var(--spacing-lg)',
      fontSize: 'var(--font-size-base)',
    },
  };

  return (
    <div
      style={{
        display: 'inline-flex',
        backgroundColor: 'var(--color-gray-100)',
        borderRadius: 'var(--radius-md)',
        padding: '4px',
        gap: '4px',
      }}
    >
      {options.map((option) => {
        const isActive = option.value === value;
        return (
          <button
            key={option.value}
            onClick={() => onChange(option.value)}
            style={{
              ...sizeStyles[size],
              backgroundColor: isActive ? 'var(--color-white)' : 'transparent',
              color: isActive ? 'var(--color-gray-900)' : 'var(--color-gray-600)',
              fontWeight: isActive ? '600' : '500',
              border: 'none',
              borderRadius: 'var(--radius-sm)',
              cursor: 'pointer',
              transition: 'all var(--transition-base)',
              boxShadow: isActive ? 'var(--shadow-sm)' : 'none',
              whiteSpace: 'nowrap',
            }}
            onMouseEnter={(e) => {
              if (!isActive) {
                e.currentTarget.style.backgroundColor = 'rgba(0, 0, 0, 0.05)';
              }
            }}
            onMouseLeave={(e) => {
              if (!isActive) {
                e.currentTarget.style.backgroundColor = 'transparent';
              }
            }}
          >
            {option.label}
          </button>
        );
      })}
    </div>
  );
}
