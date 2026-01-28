/**
 * Composant Tabs SENT SEN - Moderne et professionnel
 */

import { ReactNode } from 'react';

export interface Tab {
  id: string;
  label: string;
  content: ReactNode;
}

interface TabsProps {
  tabs: Tab[];
  activeTab: string;
  onChange: (tabId: string) => void;
}

export function Tabs({ tabs, activeTab, onChange }: TabsProps) {
  return (
    <div>
      {/* Tabs Header */}
      <div
        style={{
          display: 'flex',
          borderBottom: '2px solid var(--color-gray-200)',
          marginBottom: 'var(--spacing-lg)',
        }}
      >
        {tabs.map((tab) => {
          const isActive = tab.id === activeTab;
          return (
            <button
              key={tab.id}
              onClick={() => onChange(tab.id)}
              style={{
                padding: 'var(--spacing-md) var(--spacing-lg)',
                fontSize: 'var(--font-size-base)',
                fontWeight: isActive ? '600' : '500',
                color: isActive ? 'var(--color-primary)' : 'var(--color-gray-600)',
                backgroundColor: 'transparent',
                border: 'none',
                borderBottom: isActive ? '2px solid var(--color-primary)' : '2px solid transparent',
                marginBottom: '-2px',
                cursor: 'pointer',
                transition: 'all var(--transition-base)',
                position: 'relative',
              }}
              onMouseEnter={(e) => {
                if (!isActive) {
                  e.currentTarget.style.color = 'var(--color-gray-900)';
                }
              }}
              onMouseLeave={(e) => {
                if (!isActive) {
                  e.currentTarget.style.color = 'var(--color-gray-600)';
                }
              }}
            >
              {tab.label}
            </button>
          );
        })}
      </div>

      {/* Tabs Content */}
      <div>
        {tabs.map((tab) => {
          if (tab.id !== activeTab) return null;
          return (
            <div key={tab.id} style={{ animation: 'fadeIn var(--transition-base)' }}>
              {tab.content}
            </div>
          );
        })}
      </div>
    </div>
  );
}
