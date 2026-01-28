/**
 * Composant OrderFiltersBar - Barre de filtres moderne pour les commandes
 */

import { useState } from 'react';
import { CommandeListFilters, CommandeStatut } from '@/types';
import { SegmentedControl, SegmentedOption } from '@/components/SegmentedControl';
import { SearchInput } from '@/components/SearchInput';
import { Input } from '@/components/Input';
import { Button } from '@/components/Button';
import { X, Calendar } from 'lucide-react';

interface OrderFiltersBarProps {
  filters: CommandeListFilters;
  onFiltersChange: (filters: CommandeListFilters) => void;
}

// Options pour statut global
const statusOptions: SegmentedOption[] = [
  { value: '', label: 'Tous' },
  { value: 'EN_COURS', label: 'En cours' },
  { value: 'LIVREE', label: 'Terminées' },
  { value: 'ANNULEE', label: 'Annulées' },
];

// Options pour période
const periodOptions: SegmentedOption[] = [
  { value: 'today', label: "Aujourd'hui" },
  { value: '7d', label: '7 jours' },
  { value: '30d', label: '30 jours' },
  { value: 'custom', label: 'Personnalisé' },
];

export function OrderFiltersBar({ filters, onFiltersChange }: OrderFiltersBarProps) {
  const [searchQuery, setSearchQuery] = useState<string>(filters.q || '');
  const [selectedPeriod, setSelectedPeriod] = useState<string>('');
  const [showCustomDates, setShowCustomDates] = useState(false);

  const handleSearchChange = (value: string) => {
    setSearchQuery(value);
    onFiltersChange({ ...filters, q: value || undefined });
  };

  const handleStatusChange = (value: string) => {
    // Mapper les valeurs simplifiées aux statuts réels
    let statut: CommandeStatut | undefined;
    if (value === 'EN_COURS') {
      // Pour "en cours", on pourrait filtrer sur plusieurs statuts
      // Mais comme l'API ne supporte qu'un seul statut, on utilise EN_PREPARATION
      statut = 'EN_PREPARATION' as CommandeStatut;
    } else if (value === 'LIVREE') {
      statut = 'LIVREE' as CommandeStatut;
    } else if (value === 'ANNULEE') {
      statut = 'ANNULEE' as CommandeStatut;
    }
    onFiltersChange({ ...filters, statut });
  };

  const handlePeriodChange = (value: string) => {
    setSelectedPeriod(value);
    const now = new Date();
    let dateFrom: string | undefined;
    let dateTo: string | undefined;

    if (value === 'today') {
      dateFrom = new Date(now.setHours(0, 0, 0, 0)).toISOString();
      dateTo = new Date(now.setHours(23, 59, 59, 999)).toISOString();
      setShowCustomDates(false);
    } else if (value === '7d') {
      dateFrom = new Date(now.setDate(now.getDate() - 7)).toISOString();
      dateTo = new Date().toISOString();
      setShowCustomDates(false);
    } else if (value === '30d') {
      dateFrom = new Date(now.setDate(now.getDate() - 30)).toISOString();
      dateTo = new Date().toISOString();
      setShowCustomDates(false);
    } else if (value === 'custom') {
      setShowCustomDates(true);
      return;
    } else {
      dateFrom = undefined;
      dateTo = undefined;
      setShowCustomDates(false);
    }

    onFiltersChange({ ...filters, dateFrom, dateTo });
  };

  const handleResetFilters = () => {
    setSearchQuery('');
    setSelectedPeriod('');
    setShowCustomDates(false);
    onFiltersChange({} as CommandeListFilters);
  };

  const removeFilter = (key: keyof CommandeListFilters) => {
    const newFilters = { ...filters };
    delete newFilters[key];
    if (key === 'dateFrom' || key === 'dateTo') {
      delete newFilters.dateFrom;
      delete newFilters.dateTo;
      setSelectedPeriod('');
      setShowCustomDates(false);
    }
    if (key === 'q') {
      setSearchQuery('');
    }
    onFiltersChange(newFilters);
  };

  const hasActiveFilters = filters.statut || filters.dateFrom || filters.dateTo || filters.q;

  // Déterminer le statut pour le SegmentedControl
  const statusValue = (() => {
    if (!filters.statut) return '';
    if (filters.statut === 'LIVREE') return 'LIVREE';
    if (filters.statut === 'ANNULEE') return 'ANNULEE';
    if (filters.statut === 'EN_PREPARATION' || filters.statut === 'EN_LIVRAISON') return 'EN_COURS';
    return '';
  })();

  return (
    <div
      style={{
        backgroundColor: 'var(--color-white)',
        borderRadius: 'var(--radius-lg)',
        padding: 'var(--spacing-lg)',
        marginBottom: 'var(--spacing-xl)',
        boxShadow: 'var(--shadow-sm)',
      }}
    >
      {/* Ligne 1: Contrôles principaux */}
      <div style={{ display: 'flex', gap: 'var(--spacing-md)', alignItems: 'center', flexWrap: 'wrap', marginBottom: (hasActiveFilters || showCustomDates) ? 'var(--spacing-md)' : '0' }}>
        {/* Recherche */}
        <div style={{ flex: '1 1 300px' }}>
          <SearchInput
            value={searchQuery}
            onChange={handleSearchChange}
            placeholder="Rechercher par #ID, client, enseigne..."
            debounceMs={300}
            size="md"
            fullWidth
          />
        </div>

        {/* Statut */}
        <div>
          <SegmentedControl
            options={statusOptions}
            value={statusValue}
            onChange={handleStatusChange}
            size="sm"
          />
        </div>

        {/* Période */}
        <div>
          <SegmentedControl
            options={periodOptions}
            value={selectedPeriod}
            onChange={handlePeriodChange}
            size="sm"
          />
        </div>

        {/* Reset */}
        {hasActiveFilters ? (
          <Button variant="ghost" size="sm" onClick={handleResetFilters}>
            Réinitialiser
          </Button>
        ) : null}
      </div>

      {/* Ligne 2: Dates personnalisées */}
      {showCustomDates ? (
        <div style={{ display: 'flex', gap: 'var(--spacing-md)', alignItems: 'center', marginBottom: hasActiveFilters ? 'var(--spacing-md)' : '0' }}>
          <div style={{ flex: 1 }}>
            <label style={{ display: 'block', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', marginBottom: 'var(--spacing-xs)' }}>
              Du
            </label>
            <div>
              <Input
                type="date"
                value={filters.dateFrom?.split('T')[0] || ''}
                onChange={(e) => onFiltersChange({ ...filters, dateFrom: e.target.value ? `${e.target.value}T00:00:00Z` : undefined })}
                style={{ marginBottom: 0 }}
              />
            </div>
          </div>
          <div style={{ flex: 1 }}>
            <label style={{ display: 'block', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', marginBottom: 'var(--spacing-xs)' }}>
              Au
            </label>
            <div>
              <Input
                type="date"
                value={filters.dateTo?.split('T')[0] || ''}
                onChange={(e) => onFiltersChange({ ...filters, dateTo: e.target.value ? `${e.target.value}T23:59:59Z` : undefined })}
                style={{ marginBottom: 0 }}
              />
            </div>
          </div>
        </div>
      ) : null}

      {/* Ligne 3: Chips de filtres actifs */}
      {hasActiveFilters ? (
        <div style={{ display: 'flex', gap: 'var(--spacing-xs)', flexWrap: 'wrap' }}>
          {filters.statut ? (
            <div
              style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: 'var(--spacing-xs)',
                padding: 'var(--spacing-xs) var(--spacing-sm)',
                backgroundColor: 'var(--color-gray-100)',
                borderRadius: 'var(--radius-sm)',
                fontSize: 'var(--font-size-sm)',
                color: 'var(--color-gray-700)',
              }}
            >
              Statut: {statusOptions.find(o => o.value === statusValue)?.label}
              <button
                onClick={() => removeFilter('statut')}
                style={{
                  background: 'none',
                  border: 'none',
                  padding: 0,
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'center',
                  color: 'var(--color-gray-500)',
                }}
              >
                <X size={14} />
              </button>
            </div>
          ) : null}
          {(filters.dateFrom || filters.dateTo) ? (
            <div
              style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: 'var(--spacing-xs)',
                padding: 'var(--spacing-xs) var(--spacing-sm)',
                backgroundColor: 'var(--color-gray-100)',
                borderRadius: 'var(--radius-sm)',
                fontSize: 'var(--font-size-sm)',
                color: 'var(--color-gray-700)',
              }}
            >
              <Calendar size={14} />
              Période: {selectedPeriod ? periodOptions.find(o => o.value === selectedPeriod)?.label : 'Personnalisée'}
              <button
                onClick={() => removeFilter('dateFrom')}
                style={{
                  background: 'none',
                  border: 'none',
                  padding: 0,
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'center',
                  color: 'var(--color-gray-500)',
                }}
              >
                <X size={14} />
              </button>
            </div>
          ) : null}
          {filters.q ? (
            <div
              style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: 'var(--spacing-xs)',
                padding: 'var(--spacing-xs) var(--spacing-sm)',
                backgroundColor: 'var(--color-gray-100)',
                borderRadius: 'var(--radius-sm)',
                fontSize: 'var(--font-size-sm)',
                color: 'var(--color-gray-700)',
              }}
            >
              Recherche: "{String(filters.q || '')}"
              <button
                onClick={() => removeFilter('q')}
                style={{
                  background: 'none',
                  border: 'none',
                  padding: 0,
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'center',
                  color: 'var(--color-gray-500)',
                }}
              >
                <X size={14} />
              </button>
            </div>
          ) : null}
        </div>
      ) : null}
    </div>
  );
}
