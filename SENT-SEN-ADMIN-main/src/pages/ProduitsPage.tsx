/**
 * Page : Gestion des produits
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminProduitsApi } from '@/api/admin.api';
import { Produit, ProduitListFilters, AdminToggleActiveRequest } from '@/types';
import { DataTable } from '@/components/DataTable';
import { ActionModal } from '@/components/ActionModal';
import { ErrorDisplay } from '@/components/ErrorDisplay';
import { FilterBar, FilterField } from '@/components/FilterBar';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { SearchInput } from '@/components/SearchInput';
import { Select } from '@/components/Select';

export function ProduitsPage() {
  const queryClient = useQueryClient();
  const [page, setPage] = useState(1);
  const [limit, setLimit] = useState(20);
  const [filters, setFilters] = useState<ProduitListFilters>({});
  const [selectedProduit, setSelectedProduit] = useState<Produit | null>(null);
  const [showToggleModal, setShowToggleModal] = useState(false);

  const { data, isLoading, error } = useQuery({
    queryKey: ['produits', page, limit, filters],
    queryFn: () => adminProduitsApi.list({ ...filters, page, limit }).then((res) => res.data),
  });

  const toggleActiveMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminToggleActiveRequest }) =>
      adminProduitsApi.toggleActive(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['produits'] });
      setShowToggleModal(false);
      setSelectedProduit(null);
    },
  });

  const handleToggle = (produit: Produit) => {
    setSelectedProduit(produit);
    setShowToggleModal(true);
  };

  const handleModalConfirm = async (motif: string) => {
    if (!selectedProduit) return;
    // ⚠️ Request utilise "isActive" mais backend mappe sur "isAvailable"
    const newIsActive = !selectedProduit.isAvailable;
    await toggleActiveMutation.mutateAsync({
      id: selectedProduit.id,
      data: { isActive: newIsActive, motif },
    });
  };

  if (error) {
    return <ErrorDisplay error={error} title="Erreur lors du chargement des produits" />;
  }

  return (
    <div style={{ padding: '2rem' }}>
      <h1 style={{ marginBottom: '1.5rem' }}>Produits</h1>

      <FilterBar>
        <FilterField label="Recherche">
          <SearchInput
            value={filters.q || ''}
            onChange={(v) => setFilters({ ...filters, q: v || undefined })}
            placeholder="Nom ou description"
            debounceMs={300}
            size="md"
            fullWidth
          />
        </FilterField>

        <FilterField label="Enseigne ID">
          <input
            type="number"
            value={filters.enseigneId || ''}
            onChange={(e) =>
              setFilters({ ...filters, enseigneId: e.target.value ? Number(e.target.value) : undefined })
            }
            placeholder="ID enseigne"
            style={{ padding: '0.5rem', border: '1px solid #ddd', borderRadius: '4px' }}
          />
        </FilterField>

        <FilterField label="Disponibilité">
          <Select
            options={[
              { value: '', label: 'Tous' },
              { value: 'true', label: 'Disponibles' },
              { value: 'false', label: 'Indisponibles' },
            ]}
            value={filters.isActive === undefined ? '' : filters.isActive ? 'true' : 'false'}
            onChange={(e) => {
              const value = e.target.value;
              setFilters({
                ...filters,
                isActive: value === '' ? undefined : value === 'true',
              });
            }}
            selectSize="md"
            fullWidth
          />
        </FilterField>
      </FilterBar>

      {isLoading ? (
        <LoadingSpinner />
      ) : (
        <DataTable
          data={data}
          isLoading={isLoading}
          currentPage={page}
          currentLimit={limit}
          onPageChange={setPage}
          onLimitChange={setLimit}
          renderHeader={() => (
            <>
              <th style={{ padding: '0.75rem', textAlign: 'left' }}>ID</th>
              <th style={{ padding: '0.75rem', textAlign: 'left' }}>Nom</th>
              <th style={{ padding: '0.75rem', textAlign: 'left' }}>Enseigne</th>
              <th style={{ padding: '0.75rem', textAlign: 'left' }}>Prix</th>
              <th style={{ padding: '0.75rem', textAlign: 'left' }}>Stock</th>
              <th style={{ padding: '0.75rem', textAlign: 'left' }}>Disponibilité</th>
              <th style={{ padding: '0.75rem', textAlign: 'left' }}>Actions</th>
            </>
          )}
          renderRow={(produit: Produit) => (
            <>
              <td style={{ padding: '0.75rem' }}>{produit.id}</td>
              <td style={{ padding: '0.75rem' }}>{produit.name}</td>
              <td style={{ padding: '0.75rem' }}>{produit.enseigne.tradeName}</td>
              <td style={{ padding: '0.75rem' }}>{produit.price.toFixed(2)} XOF</td>
              <td style={{ padding: '0.75rem' }}>{produit.stock}</td>
              <td style={{ padding: '0.75rem' }}>
                <span
                  style={{
                    padding: '0.25rem 0.5rem',
                    borderRadius: '4px',
                    backgroundColor: produit.isAvailable ? '#d4edda' : '#f8d7da',
                    color: produit.isAvailable ? '#155724' : '#721c24',
                  }}
                >
                  {produit.isAvailable ? 'Disponible' : 'Indisponible'}
                </span>
              </td>
              <td style={{ padding: '0.75rem' }}>
                <button
                  onClick={() => handleToggle(produit)}
                  style={{
                    padding: '0.25rem 0.5rem',
                    border: 'none',
                    borderRadius: '4px',
                    backgroundColor: produit.isAvailable ? '#dc3545' : '#28a745',
                    color: 'white',
                    cursor: 'pointer',
                    fontSize: '0.875rem',
                  }}
                >
                  {produit.isAvailable ? 'Désactiver' : 'Activer'}
                </button>
              </td>
            </>
          )}
        />
      )}

      {showToggleModal && selectedProduit && (
        <ActionModal
          isOpen={true}
          onClose={() => {
            setShowToggleModal(false);
            setSelectedProduit(null);
          }}
          onConfirm={handleModalConfirm}
          title={selectedProduit.isAvailable ? 'Désactiver le produit' : 'Activer le produit'}
          message={`Êtes-vous sûr de vouloir ${selectedProduit.isAvailable ? 'désactiver' : 'activer'} le produit "${selectedProduit.name}" ?`}
          isLoading={toggleActiveMutation.isPending}
          actionLabel={selectedProduit.isAvailable ? 'Désactiver' : 'Activer'}
        />
      )}
    </div>
  );
}
