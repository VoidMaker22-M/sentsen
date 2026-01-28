/**
 * Page : Gestion des enseignes - Version Professionnelle
 * Vue opérationnelle orientée contrôle + pilotage
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminEnseignesApi, adminProduitsApi } from '@/api/admin.api';
import { publicApi } from '@/api/public.api';
import { Enseigne, EnseigneListFilters, AdminToggleActiveRequest } from '@/types';
import { DataTable } from '@/components/DataTable';
import { ActionModal } from '@/components/ActionModal';
import { Drawer } from '@/components/Drawer';
import { Tabs } from '@/components/Tabs';
import { SegmentedControl, SegmentedOption } from '@/components/SegmentedControl';
import { ErrorDisplay } from '@/components/ErrorDisplay';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { Button } from '@/components/Button';
import { Badge } from '@/components/Badge';
import { SearchInput } from '@/components/SearchInput';
import { Card } from '@/components/Card';
import {
  Eye,
  Store,
  MapPin,
  Clock,
  CheckCircle,
  XCircle,
  X,
  Package,
  ShoppingCart,
  CreditCard,
  Image as ImageIcon
} from 'lucide-react';

// Options pour les contrôles segmentés
const statusOptions: SegmentedOption[] = [
  { value: '', label: 'Toutes' },
  { value: 'true', label: 'Ouvertes' },
  { value: 'false', label: 'Fermées' },
];

export function EnseignesPage() {
  const queryClient = useQueryClient();
  const [page, setPage] = useState(1);
  const [limit, setLimit] = useState(20);
  const [filters, setFilters] = useState<EnseigneListFilters>({});
  const [categoryFilter, setCategoryFilter] = useState<number | null>(null);
  const [selectedEnseigne, setSelectedEnseigne] = useState<Enseigne | null>(null);
  const [showToggleModal, setShowToggleModal] = useState(false);
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [activeTab, setActiveTab] = useState('profil');

  // Charger les catégories globales
  const { data: categories = [], isLoading: categoriesLoading } = useQuery({
    queryKey: ['categories'],
    queryFn: () => publicApi.categories.list({ type: 'primary' }).then((res) => res.data.items || []),
  });

  // Charger les enseignes
  const { data, isLoading, error } = useQuery({
    queryKey: ['enseignes', page, limit, filters, categoryFilter],
    queryFn: () => {
      const finalFilters = { ...filters };
      // Note: categoryId filter might not be supported by backend, we'll filter client-side if needed
      return adminEnseignesApi.list({ ...finalFilters, page, limit }).then((res) => res.data);
    },
  });

  // Charger les produits de l'enseigne sélectionnée
  const { data: enseigneProduits, isLoading: produitsLoading } = useQuery({
    queryKey: ['produits', selectedEnseigne?.id],
    queryFn: () => adminProduitsApi.list({ enseigneId: selectedEnseigne?.id, limit: 100 }).then((res) => res.data),
    enabled: !!selectedEnseigne && activeTab === 'catalogue',
  });

  const toggleActiveMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminToggleActiveRequest }) =>
      adminEnseignesApi.toggleActive(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['enseignes'] });
      setShowToggleModal(false);
      setSelectedEnseigne(null);
    },
  });

  const handleToggle = (enseigne: Enseigne) => {
    setSelectedEnseigne(enseigne);
    setShowToggleModal(true);
  };

  const handleViewDetails = (enseigne: Enseigne) => {
    setSelectedEnseigne(enseigne);
    setActiveTab('profil');
    setDrawerOpen(true);
  };

  const handleRowClick = (enseigne: Enseigne) => {
    handleViewDetails(enseigne);
  };

  const handleModalConfirm = async (motif: string) => {
    if (!selectedEnseigne) return;
    const newIsActive = !selectedEnseigne.isOpen;
    await toggleActiveMutation.mutateAsync({
      id: selectedEnseigne.id,
      data: { isActive: newIsActive, motif },
    });
  };

  const handleCategoryFilter = (categoryId: number | null) => {
    setCategoryFilter(categoryId);
    setPage(1);
  };

  const handleResetFilters = () => {
    setFilters({});
    setCategoryFilter(null);
    setPage(1);
  };

  const removeFilter = (key: keyof EnseigneListFilters | 'category') => {
    if (key === 'category') {
      setCategoryFilter(null);
    } else {
      const newFilters = { ...filters };
      delete newFilters[key];
      setFilters(newFilters);
    }
  };

  const hasActiveFilters = filters.isActive !== undefined || filters.q || categoryFilter !== null;

  if (error) {
    return <ErrorDisplay error={error} title="Erreur lors du chargement des enseignes" />;
  }

  // Filtrer par catégorie côté client si nécessaire (backend ne supporte peut-être pas categoryId)
  const filteredData = data && categoryFilter !== null
    ? {
        ...data,
        items: data.items.filter((e) => e.category?.id === categoryFilter),
        total: data.items.filter((e) => e.category?.id === categoryFilter).length,
      }
    : data;

  // Calculs pour les cartes de synthèse
  const totalEnseignes = filteredData?.total || 0;
  const enseignesOuvertes = filteredData?.items.filter((e) => e.isOpen).length || 0;
  const enseignesFermees = filteredData?.items.filter((e) => !e.isOpen).length || 0;

  // Répartition par catégorie (client-side counting)
  const categoryCounts: Record<number, number> = {};
  data?.items.forEach((e) => {
    if (e.category) {
      categoryCounts[e.category.id] = (categoryCounts[e.category.id] || 0) + 1;
    }
  });

  return (
    <div style={{ animation: 'fadeIn var(--transition-base)' }}>
      {/* A) EN-TÊTE + VUE D'ENSEMBLE */}
      <div style={{ marginBottom: 'var(--spacing-2xl)' }}>
        <h2 style={{ fontSize: 'var(--font-size-xl)', fontWeight: '600', color: 'var(--color-gray-900)', margin: '0 0 var(--spacing-xs) 0' }}>
          Enseignes
        </h2>
        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)' }}>
          Gestion des établissements et contrôle conformité
        </p>
      </div>

      {/* CARTES DE SYNTHÈSE */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-2xl)' }}>
        {[
          { label: 'Total enseignes', icon: Store, color: 'var(--color-primary)', bgColor: 'rgba(225, 25, 45, 0.1)', value: totalEnseignes },
          { label: 'Ouvertes', icon: CheckCircle, color: 'var(--color-success)', bgColor: 'var(--color-success-light)', value: enseignesOuvertes },
          { label: 'Fermées', icon: XCircle, color: 'var(--color-error)', bgColor: 'var(--color-error-light)', value: enseignesFermees },
          { label: 'Désactivées', icon: XCircle, color: 'var(--color-gray-500)', bgColor: 'var(--color-gray-100)', value: '—', note: 'Endpoint manquant' },
        ].map((card, index) => {
          const Icon = card.icon;
          return (
            <div
              key={index}
              style={{
                backgroundColor: 'var(--color-white)',
                borderRadius: 'var(--radius-lg)',
                padding: 'var(--spacing-lg)',
                border: '1px solid var(--color-gray-200)',
                display: 'flex',
                flexDirection: 'column',
                gap: 'var(--spacing-md)',
              }}
            >
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                  {card.label}
                </span>
                <div
                  style={{
                    padding: 'var(--spacing-sm)',
                    borderRadius: 'var(--radius-md)',
                    backgroundColor: card.bgColor,
                    color: card.color,
                  }}
                >
                  <Icon size={18} />
                </div>
              </div>
              <div style={{ fontSize: 'var(--font-size-2xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                {card.value}
              </div>
              {card.note && (
                <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                  {card.note}
                </div>
              )}
            </div>
          );
        })}
      </div>

      {/* RÉPARTITION PAR CATÉGORIE */}
      <div style={{ marginBottom: 'var(--spacing-2xl)' }}>
        <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', color: 'var(--color-gray-900)', margin: '0 0 var(--spacing-md) 0' }}>
          Répartition par catégorie
        </h3>
        {categoriesLoading ? (
          <LoadingSpinner />
        ) : (
          <div style={{ display: 'flex', gap: 'var(--spacing-sm)', flexWrap: 'wrap' }}>
            {categories.map((category) => {
              const count = categoryCounts[category.id] || 0;
              const isActive = categoryFilter === category.id;
              return (
                <button
                  key={category.id}
                  onClick={() => handleCategoryFilter(isActive ? null : category.id)}
                  style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: 'var(--spacing-xs)',
                    padding: 'var(--spacing-sm) var(--spacing-md)',
                    backgroundColor: isActive ? 'var(--color-primary)' : 'var(--color-white)',
                    color: isActive ? 'var(--color-white)' : 'var(--color-gray-700)',
                    border: isActive ? 'none' : '1px solid var(--color-gray-300)',
                    borderRadius: 'var(--radius-full)',
                    fontSize: 'var(--font-size-sm)',
                    fontWeight: '600',
                    cursor: 'pointer',
                    transition: 'all var(--transition-base)',
                  }}
                  onMouseEnter={(e) => {
                    if (!isActive) {
                      e.currentTarget.style.backgroundColor = 'var(--color-gray-100)';
                    }
                  }}
                  onMouseLeave={(e) => {
                    if (!isActive) {
                      e.currentTarget.style.backgroundColor = 'var(--color-white)';
                    }
                  }}
                >
                  {category.name}
                  <span
                    style={{
                      padding: '2px 8px',
                      borderRadius: 'var(--radius-full)',
                      backgroundColor: isActive ? 'rgba(255, 255, 255, 0.2)' : 'var(--color-gray-200)',
                      color: isActive ? 'var(--color-white)' : 'var(--color-gray-700)',
                      fontSize: 'var(--font-size-xs)',
                      fontWeight: '700',
                    }}
                  >
                    {count}
                  </span>
                </button>
              );
            })}
          </div>
        )}
      </div>

      {/* B) FILTRES MODERNES HORIZONTAUX */}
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
        <div style={{ display: 'flex', gap: 'var(--spacing-md)', alignItems: 'center', flexWrap: 'wrap', marginBottom: hasActiveFilters ? 'var(--spacing-md)' : 0 }}>
          {/* Recherche */}
          <div style={{ flex: '1 1 300px' }}>
            <SearchInput
              value={filters.q || ''}
              onChange={(v) => setFilters({ ...filters, q: v || undefined })}
              placeholder="Rechercher par nom, adresse..."
              debounceMs={300}
              size="md"
              fullWidth
            />
          </div>

          {/* Statut (SegmentedControl) */}
          <div>
            <SegmentedControl
              options={statusOptions}
              value={filters.isActive === undefined ? '' : filters.isActive ? 'true' : 'false'}
              onChange={(value) => setFilters({ ...filters, isActive: value === '' ? undefined : value === 'true' })}
              size="sm"
            />
          </div>

          {/* Reset */}
          {hasActiveFilters && (
            <Button variant="ghost" size="sm" onClick={handleResetFilters}>
              Réinitialiser
            </Button>
          )}
        </div>

        {/* Ligne 2: Chips de filtres actifs */}
        {hasActiveFilters && (
          <div style={{ display: 'flex', gap: 'var(--spacing-xs)', flexWrap: 'wrap' }}>
            {filters.isActive !== undefined && (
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
                Statut: {filters.isActive ? 'Ouvertes' : 'Fermées'}
                <button
                  onClick={() => removeFilter('isActive')}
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
            )}
            {filters.q && (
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
                Recherche: "{filters.q}"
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
            )}
            {categoryFilter !== null && (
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
                Catégorie: {categories.find((c) => c.id === categoryFilter)?.name}
                <button
                  onClick={() => removeFilter('category')}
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
            )}
          </div>
        )}
      </div>

      {/* C) TABLE ENSEIGNES MODERNISÉE */}
      {isLoading ? (
        <LoadingSpinner />
      ) : (
        <div
          style={{
            backgroundColor: 'var(--color-white)',
            borderRadius: 'var(--radius-lg)',
            boxShadow: 'var(--shadow-sm)',
            overflow: 'hidden',
          }}
        >
          <DataTable
            data={filteredData}
            isLoading={isLoading}
            currentPage={page}
            currentLimit={limit}
            onPageChange={setPage}
            onLimitChange={setLimit}
            renderHeader={() => (
              <>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>ID</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Nom</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Catégorie</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Adresse</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Statut</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Temps prépa.</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Actions</th>
              </>
            )}
            renderRow={(enseigne: Enseigne) => (
              <>
                <td
                  onClick={() => handleRowClick(enseigne)}
                  style={{ padding: 'var(--spacing-md)', color: 'var(--color-gray-900)', fontWeight: '600', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  #{enseigne.id}
                </td>
                <td
                  onClick={() => handleRowClick(enseigne)}
                  style={{ padding: 'var(--spacing-md)', color: 'var(--color-gray-900)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  {enseigne.tradeName}
                </td>
                <td
                  onClick={() => handleRowClick(enseigne)}
                  style={{ padding: 'var(--spacing-md)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  {enseigne.category ? (
                    <Badge variant="info">{enseigne.category.name}</Badge>
                  ) : (
                    <span style={{ color: 'var(--color-gray-400)', fontSize: 'var(--font-size-sm)' }}>—</span>
                  )}
                </td>
                <td
                  onClick={() => handleRowClick(enseigne)}
                  style={{ padding: 'var(--spacing-md)', color: 'var(--color-gray-700)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)', maxWidth: '200px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}
                >
                  {enseigne.address}
                </td>
                <td
                  onClick={() => handleRowClick(enseigne)}
                  style={{ padding: 'var(--spacing-md)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  <Badge variant={enseigne.isOpen ? 'success' : 'error'}>
                    {enseigne.isOpen ? 'Ouverte' : 'Fermée'}
                  </Badge>
                </td>
                <td
                  onClick={() => handleRowClick(enseigne)}
                  style={{ padding: 'var(--spacing-md)', color: 'var(--color-gray-700)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  {enseigne.avgPreparationsMinutes ? (
                    <span style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                      <Clock size={14} />
                      {enseigne.avgPreparationsMinutes} min
                    </span>
                  ) : (
                    <span style={{ color: 'var(--color-gray-400)' }}>—</span>
                  )}
                </td>
                <td style={{ padding: 'var(--spacing-md)', borderBottom: '1px solid var(--color-gray-100)' }}>
                  <div style={{ display: 'flex', gap: 'var(--spacing-xs)' }}>
                    <Button variant="ghost" size="sm" onClick={(e) => { e.stopPropagation(); handleViewDetails(enseigne); }}>
                      <Eye size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                      Voir
                    </Button>
                    <Button
                      variant={enseigne.isOpen ? 'danger' : 'success'}
                      size="sm"
                      onClick={(e) => { e.stopPropagation(); handleToggle(enseigne); }}
                    >
                      {enseigne.isOpen ? 'Fermer' : 'Ouvrir'}
                    </Button>
                  </div>
                </td>
              </>
            )}
          />
        </div>
      )}

      {/* D) DRAWER DÉTAILS AVEC ONGLETS */}
      <Drawer
        isOpen={drawerOpen}
        onClose={() => setDrawerOpen(false)}
        title={selectedEnseigne ? `Enseigne #${selectedEnseigne.id} - ${selectedEnseigne.tradeName}` : 'Détails'}
        size="lg"
      >
        {selectedEnseigne && (
          <Tabs
            activeTab={activeTab}
            onChange={setActiveTab}
            tabs={[
              {
                id: 'profil',
                label: 'Profil',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    {/* Informations générales */}
                    <Card title="Informations générales">
                      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)' }}>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Nom commercial</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedEnseigne.tradeName}</p>
                        </div>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Catégorie</p>
                          <div style={{ marginTop: 'var(--spacing-xs)' }}>
                            {selectedEnseigne.category ? (
                              <Badge variant="info">{selectedEnseigne.category.name}</Badge>
                            ) : (
                              <span style={{ color: 'var(--color-gray-400)' }}>Non définie</span>
                            )}
                          </div>
                        </div>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Statut</p>
                          <div style={{ marginTop: 'var(--spacing-xs)' }}>
                            <Badge variant={selectedEnseigne.isOpen ? 'success' : 'error'}>
                              {selectedEnseigne.isOpen ? 'Ouverte' : 'Fermée'}
                            </Badge>
                          </div>
                        </div>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Temps préparation moyen</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>
                            {selectedEnseigne.avgPreparationsMinutes ? `${selectedEnseigne.avgPreparationsMinutes} min` : '—'}
                          </p>
                        </div>
                        <div style={{ gridColumn: '1 / -1' }}>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Adresse</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)', display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                            <MapPin size={16} />
                            {selectedEnseigne.address}
                          </p>
                        </div>
                        {(selectedEnseigne.latitude && selectedEnseigne.longitude) && (
                          <div style={{ gridColumn: '1 / -1' }}>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Coordonnées GPS</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', fontFamily: 'monospace' }}>
                              Lat: {selectedEnseigne.latitude}, Lng: {selectedEnseigne.longitude}
                            </p>
                          </div>
                        )}
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Email contact</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedEnseigne.user.email}</p>
                        </div>
                      </div>
                    </Card>

                    {/* Placeholder: Logo et Cover */}
                    <Card title="Visuels">
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <ImageIcon size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Données non disponibles
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Logo, cover et galerie photos non fournis par l'API
                        </p>
                      </div>
                    </Card>
                  </div>
                ),
              },
              {
                id: 'catalogue',
                label: 'Catalogue',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    <Card title="Produits de l'enseigne">
                      {produitsLoading ? (
                        <LoadingSpinner />
                      ) : enseigneProduits && enseigneProduits.items.length > 0 ? (
                        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
                          {enseigneProduits.items.map((produit) => (
                            <div
                              key={produit.id}
                              style={{
                                padding: 'var(--spacing-md)',
                                border: '1px solid var(--color-gray-200)',
                                borderRadius: 'var(--radius-md)',
                                display: 'flex',
                                justifyContent: 'space-between',
                                alignItems: 'center',
                              }}
                            >
                              <div style={{ flex: 1 }}>
                                <p style={{ margin: 0, fontWeight: '600', color: 'var(--color-gray-900)' }}>{produit.name}</p>
                                <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                                  {produit.description || 'Pas de description'}
                                </p>
                                <div style={{ display: 'flex', gap: 'var(--spacing-sm)', marginTop: 'var(--spacing-xs)', alignItems: 'center' }}>
                                  <Badge variant={produit.isAvailable ? 'success' : 'error'}>
                                    {produit.isAvailable ? 'Disponible' : 'Indisponible'}
                                  </Badge>
                                  <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                                    Stock: {produit.stock}
                                  </span>
                                  {produit.category && (
                                    <Badge variant="default">{produit.category.name}</Badge>
                                  )}
                                </div>
                              </div>
                              <div style={{ textAlign: 'right' }}>
                                <p style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '700', color: 'var(--color-primary)' }}>
                                  {produit.price.toLocaleString()} FCFA
                                </p>
                              </div>
                            </div>
                          ))}
                        </div>
                      ) : (
                        <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                          <Package size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                          <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                            Aucun produit
                          </p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                            Cette enseigne n'a pas encore de produits dans son catalogue
                          </p>
                        </div>
                      )}
                    </Card>
                  </div>
                ),
              },
              {
                id: 'commandes',
                label: 'Commandes & Ventes',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    {/* KPIs Placeholder */}
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: 'var(--spacing-md)' }}>
                      {[
                        { label: 'Commandes jour', value: '—' },
                        { label: 'Commandes mois', value: '—' },
                        { label: 'Taux annulation', value: '—' },
                        { label: 'CA mensuel', value: '—' },
                      ].map((kpi, index) => (
                        <div
                          key={index}
                          style={{
                            padding: 'var(--spacing-md)',
                            backgroundColor: 'var(--color-gray-50)',
                            borderRadius: 'var(--radius-md)',
                            textAlign: 'center',
                          }}
                        >
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>{kpi.label}</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                            {kpi.value}
                          </p>
                        </div>
                      ))}
                    </div>

                    <Card title="Commandes récentes">
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <ShoppingCart size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Données non disponibles
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Endpoint à ajouter : GET /api/admin/enseignes/{'{'}id{'}'}/metrics
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Filtrage commandes par enseigne disponible via enseigneId
                        </p>
                      </div>
                    </Card>
                  </div>
                ),
              },
              {
                id: 'paiements',
                label: 'Paiements',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    {/* KPIs Placeholder */}
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: 'var(--spacing-md)' }}>
                      {[
                        { label: 'Total paiements', value: '—' },
                        { label: 'Litiges', value: '—' },
                        { label: 'Remboursements', value: '—' },
                        { label: 'Taux succès', value: '—' },
                      ].map((kpi, index) => (
                        <div
                          key={index}
                          style={{
                            padding: 'var(--spacing-md)',
                            backgroundColor: 'var(--color-gray-50)',
                            borderRadius: 'var(--radius-md)',
                            textAlign: 'center',
                          }}
                        >
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>{kpi.label}</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                            {kpi.value}
                          </p>
                        </div>
                      ))}
                    </div>

                    <Card title="Paiements récents">
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <CreditCard size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Données non disponibles
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Endpoint à ajouter : GET /api/admin/enseignes/{'{'}id{'}'}/paiements
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Ou filtrage via commande liée à l'enseigne
                        </p>
                      </div>
                    </Card>
                  </div>
                ),
              },
            ]}
          />
        )}
      </Drawer>

      {/* Modal de confirmation d'action */}
      {showToggleModal && selectedEnseigne && (
        <ActionModal
          isOpen={true}
          onClose={() => {
            setShowToggleModal(false);
            setSelectedEnseigne(null);
          }}
          onConfirm={handleModalConfirm}
          title={selectedEnseigne.isOpen ? 'Fermer l\'enseigne' : 'Ouvrir l\'enseigne'}
          message={`Êtes-vous sûr de vouloir ${selectedEnseigne.isOpen ? 'fermer' : 'ouvrir'} l'enseigne "${selectedEnseigne.tradeName}" ?`}
          isLoading={toggleActiveMutation.isPending}
          actionLabel={selectedEnseigne.isOpen ? 'Fermer' : 'Ouvrir'}
          variant={selectedEnseigne.isOpen ? 'danger' : 'info'}
        />
      )}
    </div>
  );
}

/**
 * ENDPOINTS MANQUANTS / À AJOUTER :
 *
 * 1. GET /api/admin/enseignes/stats
 *    - Retour attendu: { total: number, open: number, closed: number, disabled: number, byCategory: { [categoryId]: number } }
 *    - Objectif: Alimenter les cartes de synthèse (actuellement calculées client-side)
 *    - Permet d'avoir les vrais chiffres incluant les enseignes désactivées
 *
 * 2. GET /api/admin/enseignes/{id}
 *    - Retour attendu: Enseigne complète avec logoUrl, coverUrl, description, horaires, etc.
 *    - Objectif: Afficher les détails complets dans l'onglet Profil
 *    - Actuellement on utilise les données de la liste qui sont limitées
 *
 * 3. GET /api/admin/enseignes/{id}/metrics
 *    - Retour attendu: {
 *        commandesJour: number,
 *        commandesSemaine: number,
 *        commandesMois: number,
 *        tauxAnnulation: number,
 *        caMensuel: number,
 *        commandesRecentes: Commande[]
 *      }
 *    - Objectif: Alimenter l'onglet "Commandes & Ventes" avec des KPIs et historique
 *
 * 4. GET /api/admin/enseignes/{id}/paiements
 *    - Retour attendu: {
 *        total: number,
 *        litiges: number,
 *        remboursements: number,
 *        tauxSucces: number,
 *        paiementsRecents: Paiement[]
 *      }
 *    - Objectif: Alimenter l'onglet "Paiements" avec stats et historique
 *    - Alternative: Utiliser GET /api/admin/paiements avec filtre sur commandes de l'enseigne
 *
 * 5. PATCH /api/admin/enseignes/{id} (optionnel)
 *    - Body: { categoryId?, logoUrl?, coverUrl?, description?, etc. }
 *    - Objectif: Permettre la modification des infos enseigne depuis l'admin
 *    - Actuellement on peut seulement ouvrir/fermer
 *
 * 6. GET /api/admin/enseignes?categoryId=X (amélioration)
 *    - Supporter le filtre categoryId côté backend pour éviter filtrage client-side
 *    - Actuellement implémenté client-side car non supporté par l'API
 *
 * NOTE: Les endpoints publics utilisés :
 * - GET /api/categories (déjà existant, utilisé pour la répartition par catégorie)
 *
 * Les endpoints admin utilisés :
 * - GET /api/admin/enseignes (liste paginée avec filtres q, isActive)
 * - PATCH /api/admin/enseignes/{id}/toggle-active (ouvrir/fermer avec motif)
 * - GET /api/admin/produits?enseigneId=X (liste produits par enseigne, fonctionne)
 */
