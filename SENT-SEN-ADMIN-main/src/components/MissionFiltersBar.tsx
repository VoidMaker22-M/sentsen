/**
 * Composant : MissionFiltersBar
 * Barre de filtres moderne pour les missions de livraison
 */

import { useState } from 'react';
import { LivraisonListFilters, LivraisonStatut } from '@/types';
import { SearchInput } from './SearchInput';
import { Input } from './Input';
import { Button } from './Button';
import { SegmentedControl, SegmentedOption } from './SegmentedControl';
import { X, Calendar, RotateCcw } from 'lucide-react';

interface MissionFiltersBarProps {
  filters: LivraisonListFilters;
  onFiltersChange: (filters: LivraisonListFilters) => void;
}

const statusOptions: SegmentedOption[] = [
  { value: '', label: 'Toutes' },
  { value: 'A_AFFECTER', label: 'À affecter' },
  { value: 'EN_COURS', label: 'En cours' },
  { value: 'PROBLEMES', label: 'Problèmes' },
  { value: 'LIVREE', label: 'Terminées' },
];

export function MissionFiltersBar({ filters, onFiltersChange }: MissionFiltersBarProps) {
  const [searchQuery, setSearchQuery] = useState<string>(filters.q || '');
  const [showDateFilters, setShowDateFilters] = useState(false);

  // Map segment value to actual statut filter
  const getStatusValue = (): string => {
    if (filters.statut === 'A_AFFECTER') return 'A_AFFECTER';
    if (filters.statut === 'LIVREE') return 'LIVREE';
    if (filters.statut === 'ECHEC') return 'PROBLEMES';
    if (
      filters.statut === 'ASSIGNEE' ||
      filters.statut === 'RECUPEREE' ||
      filters.statut === 'EN_ROUTE_CLIENT' ||
      filters.statut === 'EN_ATTENTE_CLIENT'
    ) {
      return 'EN_COURS';
    }
    return '';
  };

  const statusValue = getStatusValue();

  const handleStatusChange = (value: string) => {
    let newStatut: LivraisonStatut | undefined;

    if (value === 'A_AFFECTER') {
      newStatut = 'A_AFFECTER';
    } else if (value === 'EN_COURS') {
      // En cours = tous les statuts actifs
      newStatut = 'ASSIGNEE'; // On met ASSIGNEE comme défaut, le backend devra gérer les autres
    } else if (value === 'PROBLEMES') {
      newStatut = 'ECHEC';
    } else if (value === 'LIVREE') {
      newStatut = 'LIVREE';
    } else {
      newStatut = undefined;
    }

    onFiltersChange({ ...filters, statut: newStatut });
  };

  const handleSearchChange = (value: string) => {
    setSearchQuery(value);
    onFiltersChange({ ...filters, q: value || undefined });
  };

  const handleDateFromChange = (value: string) => {
    onFiltersChange({
      ...filters,
      dateFrom: value ? `${value}T00:00:00Z` : undefined,
    });
  };

  const handleDateToChange = (value: string) => {
    onFiltersChange({
      ...filters,
      dateTo: value ? `${value}T23:59:59Z` : undefined,
    });
  };

  const handleLivreurIdChange = (value: string) => {
    onFiltersChange({
      ...filters,
      livreurId: value ? Number(value) : undefined,
    });
  };

  const hasActiveFilters = Boolean(
    filters.statut || filters.dateFrom || filters.dateTo || filters.livreurId || filters.q
  );

  const resetFilters = () => {
    setSearchQuery('');
    setShowDateFilters(false);
    onFiltersChange({} as LivraisonListFilters);
  };

  const removeFilter = (key: keyof LivraisonListFilters) => {
    const newFilters = { ...filters };
    delete newFilters[key];
    if (key === 'q') setSearchQuery('');
    if (key === 'dateFrom' || key === 'dateTo') {
      delete newFilters.dateFrom;
      delete newFilters.dateTo;
      setShowDateFilters(false);
    }
    onFiltersChange(newFilters);
  };

  return (
    <div
      style={{
        backgroundColor: 'var(--color-white)',
        padding: 'var(--spacing-lg)',
        borderRadius: 'var(--radius-lg)',
        border: '1px solid var(--color-gray-200)',
        marginBottom: 'var(--spacing-lg)',
      }}
    >
      {/* Ligne 1: Recherche + Boutons */}
      <div style={{ display: 'flex', gap: 'var(--spacing-md)', alignItems: 'center', marginBottom: 'var(--spacing-md)' }}>
        {/* Recherche */}
        <div style={{ flex: '1 1 300px' }}>
          <SearchInput
            value={searchQuery}
            onChange={handleSearchChange}
            placeholder="Rechercher #mission, #commande, livreurId..."
            debounceMs={300}
            size="md"
            fullWidth
          />
        </div>

        {/* Boutons */}
        <div style={{ display: 'flex', gap: 'var(--spacing-sm)' }}>
          <Button
            variant="secondary"
            size="sm"
            onClick={() => setShowDateFilters(!showDateFilters)}
          >
            <Calendar size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
            Dates
          </Button>
          {hasActiveFilters ? (
            <Button variant="secondary" size="sm" onClick={resetFilters}>
              <RotateCcw size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
              Réinitialiser
            </Button>
          ) : null}
        </div>
      </div>

      {/* Ligne 2: SegmentedControl Statut */}
      <div style={{ marginBottom: showDateFilters || hasActiveFilters ? 'var(--spacing-md)' : '0' }}>
        <div style={{ width: '100%' }}>
          <SegmentedControl
            options={statusOptions}
            value={statusValue}
            onChange={handleStatusChange}
          />
        </div>
      </div>

      {/* Ligne 3: Filtres de dates (conditionnels) */}
      {showDateFilters ? (
        <div
          style={{
            display: 'flex',
            gap: 'var(--spacing-md)',
            paddingTop: 'var(--spacing-md)',
            borderTop: '1px solid var(--color-gray-200)',
            marginBottom: hasActiveFilters ? 'var(--spacing-md)' : '0',
          }}
        >
          <div style={{ flex: 1 }}>
            <Input
              type="date"
              value={filters.dateFrom?.split('T')[0] || ''}
              onChange={(e) => handleDateFromChange(e.target.value)}
              label="Date début"
              style={{ marginBottom: '0' }}
            />
          </div>
          <div style={{ flex: 1 }}>
            <Input
              type="date"
              value={filters.dateTo?.split('T')[0] || ''}
              onChange={(e) => handleDateToChange(e.target.value)}
              label="Date fin"
              style={{ marginBottom: '0' }}
            />
          </div>
          <div style={{ flex: 1 }}>
            <Input
              type="number"
              value={filters.livreurId?.toString() || ''}
              onChange={(e) => handleLivreurIdChange(e.target.value)}
              placeholder="ID livreur"
              label="Livreur"
              style={{ marginBottom: '0' }}
            />
          </div>
        </div>
      ) : null}

      {/* Ligne 4: Chips de filtres actifs */}
      {hasActiveFilters ? (
        <div
          style={{
            display: 'flex',
            gap: 'var(--spacing-xs)',
            flexWrap: 'wrap',
            paddingTop: 'var(--spacing-md)',
            borderTop: '1px solid var(--color-gray-200)',
          }}
        >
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
              Statut: {statusOptions.find((o) => o.value === statusValue)?.label}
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
              Période personnalisée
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
          {filters.livreurId ? (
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
              Livreur: #{filters.livreurId}
              <button
                onClick={() => removeFilter('livreurId')}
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
              Recherche: "{String(filters.q)}"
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
