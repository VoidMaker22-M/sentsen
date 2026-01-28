/**
 * Page : Catalogue SENT SEN
 * Supervision globale du catalogue multi-enseignes + gestion catégories
 */

import { useState, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
import { adminProduitsApi, adminEnseignesApi } from '@/api/admin.api';
import { Produit, ProduitListFilters } from '@/types';
import { Card } from '@/components/Card';
import { Badge } from '@/components/Badge';
import { Button } from '@/components/Button';
import { Input } from '@/components/Input';
import { Select } from '@/components/Select';
import { Tabs } from '@/components/Tabs';
import { Drawer } from '@/components/Drawer';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { ErrorDisplay } from '@/components/ErrorDisplay';
import { SegmentedControl } from '@/components/SegmentedControl';
import {
  Package,
  CheckCircle,
  XCircle,
  Ban,
  Image as ImageIcon,
  TrendingUp,
  Search,
  Filter,
  Eye,
  ShieldAlert,
  Trash2,
  Plus,
  Edit,
  AlertCircle,
  Store,
  Layers,
  X,
  RotateCcw,
} from 'lucide-react';

interface CatalogueOverview {
  total: number;
  disponibles: number;
  indisponibles: number;
  bloques: number;
  sansImage: number;
}

export function CataloguePage() {
  const [activeTab, setActiveTab] = useState('produits');
  const [page, setPage] = useState(1);
  const limit = 20;
  const [filters, setFilters] = useState<ProduitListFilters>({});
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedProduit, setSelectedProduit] = useState<Produit | null>(null);
  const [showDetailsDrawer, setShowDetailsDrawer] = useState(false);
  const [detailsTab, setDetailsTab] = useState('profil');
  const [statusFilter, setStatusFilter] = useState<string>('all');

  // Debounce search
  useEffect(() => {
    const timer = setTimeout(() => {
      setFilters((prev) => ({ ...prev, q: searchQuery || undefined }));
    }, 300);
    return () => clearTimeout(timer);
  }, [searchQuery]);

  // Produits
  const { data: produitsData, isLoading: produitsLoading, error: produitsError } = useQuery({
    queryKey: ['produits', page, limit, filters],
    queryFn: () => adminProduitsApi.list({ ...filters, page, limit }).then((res) => res.data),
  });

  // Overview KPIs (mock avec vraies données si possible)
  const { data: overview } = useQuery({
    queryKey: ['catalogue-overview'],
    queryFn: async () => {
      // ENDPOINT MANQUANT: GET /api/admin/catalogue/overview
      // Pour l'instant, on calcule depuis les données produits
      await new Promise((resolve) => setTimeout(resolve, 300));
      const allProducts = produitsData?.items || [];
      return {
        total: produitsData?.total || 0,
        disponibles: allProducts.filter((p: Produit) => p.isAvailable).length,
        indisponibles: allProducts.filter((p: Produit) => !p.isAvailable).length,
        bloques: 0, // Placeholder si champ adminBlocked existe
        sansImage: allProducts.filter((p: Produit) => !(p as any).image).length,
      } as CatalogueOverview;
    },
  });

  // Enseignes
  const { data: enseignesData } = useQuery({
    queryKey: ['enseignes-list'],
    queryFn: () => adminEnseignesApi.list({ page: 1, limit: 100 }).then((res) => res.data),
  });

  // Catégories globales
  const { data: categoriesData, isLoading: categoriesLoading } = useQuery({
    queryKey: ['categories'],
    queryFn: async () => {
      // Endpoint existant: GET /api/categories
      try {
        const response = await fetch('http://localhost:3000/api/categories');
        if (!response.ok) throw new Error('Failed to fetch categories');
        return (await response.json()) as any[];
      } catch (error) {
        console.error('Error fetching categories:', error);
        return [];
      }
    },
  });

  // Catégories custom enseignes (mock)
  const { data: customCategoriesData } = useQuery({
    queryKey: ['custom-categories'],
    queryFn: async () => {
      // ENDPOINT MANQUANT: GET /api/admin/enseignes/categories
      await new Promise((resolve) => setTimeout(resolve, 500));
      return [
        { id: 1, enseigneId: 101, enseigneName: 'Restaurant Le Gourmet', categoryName: 'Plats du jour', produitCount: 12 },
        { id: 2, enseigneId: 102, enseigneName: 'Boulangerie Moderne', categoryName: 'Spécialités maison', produitCount: 8 },
      ];
    },
  });

  const handleSearchChange = (value: string) => {
    setSearchQuery(value);
  };

  const handleStatusChange = (value: string) => {
    setStatusFilter(value);
    if (value === 'all') {
      const { isActive, ...rest } = filters;
      setFilters(rest);
    } else if (value === 'disponible') {
      setFilters({ ...filters, isActive: true });
    } else if (value === 'indisponible') {
      setFilters({ ...filters, isActive: false });
    }
    // Note: 'bloque' n'est pas supporté côté backend pour l'instant
  };

  const handleViewDetails = (produit: Produit) => {
    setSelectedProduit(produit);
    setShowDetailsDrawer(true);
    setDetailsTab('profil');
  };

  const removeFilter = (key: keyof ProduitListFilters | 'status') => {
    if (key === 'status') {
      setStatusFilter('all');
      const { isActive, ...rest } = filters;
      setFilters(rest);
    } else if (key === 'q') {
      setSearchQuery('');
      const { q, ...rest } = filters;
      setFilters(rest);
    } else {
      const newFilters = { ...filters };
      delete newFilters[key];
      setFilters(newFilters);
    }
  };

  const resetFilters = () => {
    setSearchQuery('');
    setStatusFilter('all');
    setFilters({});
  };

  const hasActiveFilters = Boolean(
    searchQuery || filters.enseigneId || filters.categorieId || statusFilter !== 'all'
  );

  const kpiCards = [
    {
      icon: Package,
      label: 'Total produits',
      value: overview?.total || 0,
      color: 'var(--color-primary)',
    },
    {
      icon: CheckCircle,
      label: 'Disponibles',
      value: overview?.disponibles || 0,
      color: 'var(--color-success)',
    },
    {
      icon: XCircle,
      label: 'Indisponibles',
      value: overview?.indisponibles || 0,
      color: 'var(--color-warning)',
    },
    {
      icon: Ban,
      label: 'Bloqués admin',
      value: overview?.bloques || 0,
      color: 'var(--color-error)',
      note: 'Champ adminBlocked manquant',
    },
    {
      icon: ImageIcon,
      label: 'Sans image',
      value: overview?.sansImage || 0,
      color: 'var(--color-gray-600)',
    },
  ];

  if (produitsError) {
    return <ErrorDisplay error={produitsError} title="Erreur lors du chargement du catalogue" />;
  }

  const tabs = [
    {
      id: 'produits',
      label: 'Produits',
      content: (
        <div>
          {/* KPIs */}
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
              gap: 'var(--spacing-md)',
              marginBottom: 'var(--spacing-lg)',
            }}
          >
            {kpiCards.map((kpi, index) => (
              <Card key={index}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-md)' }}>
                  <div
                    style={{
                      padding: 'var(--spacing-md)',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: `${kpi.color}15`,
                    }}
                  >
                    <kpi.icon size={24} style={{ color: kpi.color }} />
                  </div>
                  <div style={{ flex: 1 }}>
                    <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                      {kpi.label}
                      {kpi.note && (
                        <span style={{ marginLeft: 'var(--spacing-xs)', fontSize: 'var(--font-size-xs)', color: 'var(--color-warning)' }}>
                          *
                        </span>
                      )}
                    </div>
                    <div style={{ fontSize: 'var(--font-size-xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                      {typeof kpi.value === 'number' ? kpi.value.toLocaleString('fr-FR') : kpi.value}
                    </div>
                  </div>
                </div>
              </Card>
            ))}
          </div>

          {/* Filtres modernes */}
          <div
            style={{
              backgroundColor: 'var(--color-white)',
              padding: 'var(--spacing-lg)',
              borderRadius: 'var(--radius-lg)',
              border: '1px solid var(--color-gray-200)',
              marginBottom: 'var(--spacing-lg)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-md)' }}>
              <Filter size={18} style={{ color: 'var(--color-gray-600)' }} />
              <span style={{ fontWeight: '600', fontSize: 'var(--font-size-base)' }}>Filtres</span>
              {hasActiveFilters && (
                <Button variant="secondary" size="sm" onClick={resetFilters} style={{ marginLeft: 'auto' }}>
                  <RotateCcw size={14} style={{ marginRight: 'var(--spacing-xs)' }} />
                  Réinitialiser
                </Button>
              )}
            </div>

            {/* Ligne 1: Champs de filtrage */}
            <div style={{ display: 'flex', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-md)', flexWrap: 'wrap' }}>
              {/* Recherche */}
              <div style={{ flex: '1 1 250px', position: 'relative' }}>
                <Search
                  size={16}
                  style={{
                    position: 'absolute',
                    left: 'var(--spacing-md)',
                    top: '50%',
                    transform: 'translateY(-50%)',
                    color: 'var(--color-gray-400)',
                  }}
                />
                <Input
                  type="text"
                  value={searchQuery}
                  onChange={(e) => handleSearchChange(e.target.value)}
                  placeholder="Rechercher nom ou description..."
                  style={{ paddingLeft: '40px', marginBottom: '0' }}
                />
              </div>

              {/* Enseigne */}
              <Select
                value={filters.enseigneId?.toString() || ''}
                onChange={(e) =>
                  setFilters({ ...filters, enseigneId: e.target.value ? Number(e.target.value) : undefined })
                }
                label="Enseigne"
                options={[
                  { value: '', label: 'Toutes enseignes' },
                  ...(enseignesData?.items?.map((enseigne: any) => ({
                    value: enseigne.id.toString(),
                    label: enseigne.tradeName || enseigne.legalName
                  })) || [])
                ]}
                style={{ marginBottom: '0', flex: '0 1 200px' }}
              />

              {/* Catégorie */}
              <Select
                value={filters.categorieId?.toString() || ''}
                onChange={(e) =>
                  setFilters({ ...filters, categorieId: e.target.value ? Number(e.target.value) : undefined })
                }
                label="Catégorie"
                options={[
                  { value: '', label: 'Toutes catégories' },
                  ...(categoriesData?.map((cat: any) => ({ value: cat.id.toString(), label: cat.name })) || [])
                ]}
                style={{ marginBottom: '0', flex: '0 1 200px' }}
              />
            </div>

            {/* Ligne 2: SegmentedControl Statut */}
            <div style={{ marginBottom: hasActiveFilters ? 'var(--spacing-md)' : '0' }}>
              <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)', marginBottom: 'var(--spacing-xs)' }}>
                Statut
              </div>
              <SegmentedControl
                options={[
                  { value: 'all', label: 'Tous' },
                  { value: 'disponible', label: 'Disponibles' },
                  { value: 'indisponible', label: 'Indisponibles' },
                  { value: 'bloque', label: 'Bloqués' }
                ]}
                value={statusFilter}
                onChange={handleStatusChange}
              />
            </div>

            {/* Chips filtres actifs */}
            {hasActiveFilters && (
              <div
                style={{
                  display: 'flex',
                  gap: 'var(--spacing-xs)',
                  flexWrap: 'wrap',
                  paddingTop: 'var(--spacing-md)',
                  borderTop: '1px solid var(--color-gray-200)',
                }}
              >
                {searchQuery && (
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
                    Recherche: "{searchQuery}"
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
                {filters.enseigneId && (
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
                    Enseigne: {enseignesData?.items?.find((e: any) => e.id === filters.enseigneId)?.tradeName || `#${filters.enseigneId}`}
                    <button
                      onClick={() => removeFilter('enseigneId')}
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
                {filters.categorieId ? (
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
                    Catégorie: {(categoriesData as any[])?.find((c: any) => c.id === filters.categorieId)?.name || `#${filters.categorieId}`}
                    <button
                      onClick={() => removeFilter('categorieId')}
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
                {statusFilter !== 'all' && (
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
                    Statut: {statusFilter === 'disponible' ? 'Disponibles' : statusFilter === 'indisponible' ? 'Indisponibles' : 'Bloqués'}
                    <button
                      onClick={() => removeFilter('status')}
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

          {/* Tableau produits */}
          {produitsLoading ? (
            <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
              <LoadingSpinner />
            </div>
          ) : !produitsData?.items || produitsData.items.length === 0 ? (
            <div
              style={{
                backgroundColor: 'var(--color-white)',
                padding: 'var(--spacing-xl)',
                borderRadius: 'var(--radius-lg)',
                border: '1px solid var(--color-gray-200)',
                textAlign: 'center',
                color: 'var(--color-gray-500)',
              }}
            >
              <Package size={48} style={{ margin: '0 auto var(--spacing-md)' }} />
              <p>Aucun produit trouvé</p>
            </div>
          ) : (
            <div style={{ backgroundColor: 'var(--color-white)', borderRadius: 'var(--radius-lg)', border: '1px solid var(--color-gray-200)', overflow: 'hidden' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead style={{ backgroundColor: 'var(--color-gray-50)', borderBottom: '2px solid var(--color-gray-200)' }}>
                  <tr>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Produit</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Enseigne</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Catégorie</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Prix</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Stock</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Statut</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {produitsData.items.map((produit: Produit) => (
                    <tr key={produit.id} style={{ borderBottom: '1px solid var(--color-gray-200)' }}>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
                          {(produit as any).image ? (
                            <img
                              src={(produit as any).image}
                              alt={produit.name}
                              style={{ width: '40px', height: '40px', borderRadius: 'var(--radius-sm)', objectFit: 'cover' }}
                            />
                          ) : (
                            <div
                              style={{
                                width: '40px',
                                height: '40px',
                                borderRadius: 'var(--radius-sm)',
                                backgroundColor: 'var(--color-gray-100)',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                              }}
                            >
                              <ImageIcon size={20} style={{ color: 'var(--color-gray-400)' }} />
                            </div>
                          )}
                          <div>
                            <div style={{ fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>{produit.name}</div>
                            <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                              ID: {produit.id}
                            </div>
                          </div>
                        </div>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                        {produit.enseigne.tradeName}
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                        {produit.category?.name || '—'}
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                        {produit.price.toLocaleString('fr-FR')} FCFA
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                        {produit.stock}
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <Badge variant={produit.isAvailable ? 'success' : 'error'}>
                          {produit.isAvailable ? 'Disponible' : 'Indisponible'}
                        </Badge>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <div style={{ display: 'flex', gap: 'var(--spacing-xs)', flexWrap: 'wrap' }}>
                          <Button variant="secondary" size="sm" onClick={() => handleViewDetails(produit)}>
                            <Eye size={14} style={{ marginRight: '4px' }} />
                            Voir
                          </Button>
                          <Button variant="danger" size="sm" disabled title="Endpoint requis: POST /api/admin/produits/{id}/block">
                            <Ban size={14} style={{ marginRight: '4px' }} />
                            Bloquer
                          </Button>
                          <Button variant="danger" size="sm" disabled title="Endpoint requis: DELETE /api/admin/produits/{id}">
                            <Trash2 size={14} />
                          </Button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {/* Pagination */}
          {produitsData && produitsData.total > limit && (
            <div style={{ display: 'flex', justifyContent: 'center', gap: 'var(--spacing-sm)', marginTop: 'var(--spacing-lg)' }}>
              <Button
                variant="secondary"
                size="sm"
                onClick={() => setPage(Math.max(1, page - 1))}
                disabled={page === 1}
              >
                Précédent
              </Button>
              <span style={{ padding: '0 var(--spacing-md)', lineHeight: '32px' }}>
                Page {page} / {Math.ceil(produitsData.total / limit)}
              </span>
              <Button
                variant="secondary"
                size="sm"
                onClick={() => setPage(page + 1)}
                disabled={page >= Math.ceil(produitsData.total / limit)}
              >
                Suivant
              </Button>
            </div>
          )}

          {/* Notice endpoints */}
          <div
            style={{
              marginTop: 'var(--spacing-lg)',
              padding: 'var(--spacing-md)',
              backgroundColor: 'var(--color-info-light)',
              border: '1px solid var(--color-info)',
              borderRadius: 'var(--radius-md)',
              fontSize: 'var(--font-size-sm)',
            }}
          >
            <AlertCircle size={16} style={{ display: 'inline', marginRight: 'var(--spacing-xs)' }} />
            <strong>Endpoints recommandés:</strong>
            <br />
            • GET /api/admin/catalogue/overview (KPIs)
            <br />
            • POST /api/admin/produits/{'{id}'}/block (bloquer produit admin)
            <br />
            • DELETE /api/admin/produits/{'{id}'} (supprimer produit)
            <br />
            • GET /api/admin/produits/{'{id}'}/stats (statistiques ventes pour drawer)
          </div>
        </div>
      ),
    },
    {
      id: 'categories',
      label: 'Catégories',
      content: (
        <div>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--spacing-lg)' }}>
            <div>
              <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                Catégories globales
              </h3>
              <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', margin: 0 }}>
                {categoriesData?.length || 0} catégorie{(categoriesData?.length || 0) > 1 ? 's' : ''}
              </p>
            </div>
            <Button variant="primary" disabled title="Endpoint: POST /api/admin/categories">
              <Plus size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
              Créer catégorie
            </Button>
          </div>

          {categoriesLoading ? (
            <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
              <LoadingSpinner />
            </div>
          ) : (
            <div
              style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fill, minmax(300px, 1fr))',
                gap: 'var(--spacing-md)',
              }}
            >
              {categoriesData?.map((category) => (
                <Card key={category.id}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-md)' }}>
                    <div
                      style={{
                        padding: 'var(--spacing-md)',
                        borderRadius: 'var(--radius-md)',
                        backgroundColor: 'var(--color-primary-light)',
                      }}
                    >
                      <Layers size={24} style={{ color: 'var(--color-primary)' }} />
                    </div>
                    <div style={{ flex: 1 }}>
                      <div style={{ fontWeight: '600', marginBottom: '4px' }}>{category.name}</div>
                      <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                        ID: {category.id}
                      </div>
                    </div>
                    <Badge variant={category.isActive ? 'success' : 'default'}>
                      {category.isActive ? 'Active' : 'Inactive'}
                    </Badge>
                  </div>
                  <div style={{ display: 'flex', gap: 'var(--spacing-xs)' }}>
                    <Button variant="secondary" size="sm" style={{ flex: 1 }} disabled title="Endpoint: PATCH /api/admin/categories/{id}">
                      <Edit size={14} style={{ marginRight: '4px' }} />
                      Éditer
                    </Button>
                    <Button variant="danger" size="sm" disabled title="Endpoint: DELETE /api/admin/categories/{id}">
                      <Trash2 size={14} />
                    </Button>
                  </div>
                </Card>
              ))}
            </div>
          )}

          {/* Notice endpoints */}
          <div
            style={{
              marginTop: 'var(--spacing-lg)',
              padding: 'var(--spacing-md)',
              backgroundColor: 'var(--color-info-light)',
              border: '1px solid var(--color-info)',
              borderRadius: 'var(--radius-md)',
              fontSize: 'var(--font-size-sm)',
            }}
          >
            <AlertCircle size={16} style={{ display: 'inline', marginRight: 'var(--spacing-xs)' }} />
            <strong>Endpoints disponibles (CategoryController):</strong>
            <br />
            • GET /api/categories (liste publique)
            <br />
            • POST /api/admin/categories (créer)
            <br />
            • PATCH /api/admin/categories/{'{id}'} (modifier)
            <br />
            • DELETE /api/admin/categories/{'{id}'} (supprimer)
          </div>
        </div>
      ),
    },
    {
      id: 'custom-categories',
      label: 'Catégories enseignes',
      content: (
        <div>
          <div style={{ marginBottom: 'var(--spacing-lg)' }}>
            <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
              Catégories custom enseignes
            </h3>
            <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
              Vue read-only des catégories créées par les enseignes
            </p>
          </div>

          <div style={{ backgroundColor: 'var(--color-white)', borderRadius: 'var(--radius-lg)', border: '1px solid var(--color-gray-200)', overflow: 'hidden' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead style={{ backgroundColor: 'var(--color-gray-50)', borderBottom: '2px solid var(--color-gray-200)' }}>
                <tr>
                  <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Enseigne</th>
                  <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Catégorie</th>
                  <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Produits</th>
                  <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Actions</th>
                </tr>
              </thead>
              <tbody>
                {customCategoriesData?.map((cat) => (
                  <tr key={cat.id} style={{ borderBottom: '1px solid var(--color-gray-200)' }}>
                    <td style={{ padding: 'var(--spacing-md)' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                        <Store size={16} style={{ color: 'var(--color-gray-500)' }} />
                        <div>
                          <div style={{ fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>{cat.enseigneName}</div>
                          <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                            ID: {cat.enseigneId}
                          </div>
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--spacing-md)', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      {cat.categoryName}
                    </td>
                    <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                      {cat.produitCount} produit{cat.produitCount > 1 ? 's' : ''}
                    </td>
                    <td style={{ padding: 'var(--spacing-md)' }}>
                      <Button variant="danger" size="sm" disabled title="Endpoint requis">
                        <Ban size={14} style={{ marginRight: '4px' }} />
                        Désactiver
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Notice endpoint */}
          <div
            style={{
              marginTop: 'var(--spacing-lg)',
              padding: 'var(--spacing-md)',
              backgroundColor: 'var(--color-info-light)',
              border: '1px solid var(--color-info)',
              borderRadius: 'var(--radius-md)',
              fontSize: 'var(--font-size-sm)',
            }}
          >
            <AlertCircle size={16} style={{ display: 'inline', marginRight: 'var(--spacing-xs)' }} />
            <strong>Endpoint manquant:</strong> GET /api/admin/enseignes/categories (liste catégories custom)
          </div>
        </div>
      ),
    },
  ];

  return (
    <div style={{ padding: 'var(--spacing-xl)' }}>
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <h1 style={{ fontSize: 'var(--font-size-2xl)', fontWeight: '700', marginBottom: 'var(--spacing-xs)' }}>
          Catalogue
        </h1>
        <p style={{ fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)' }}>
          Supervision du catalogue multi-enseignes et gestion des catégories
        </p>
      </div>

      <Tabs tabs={tabs} activeTab={activeTab} onChange={setActiveTab} />

      {/* Drawer détails produit */}
      {showDetailsDrawer && selectedProduit && (
        <Drawer isOpen={showDetailsDrawer} onClose={() => setShowDetailsDrawer(false)} title={`Produit #${selectedProduit.id}`}>
          <Tabs
            tabs={[
              {
                id: 'profil',
                label: 'Profil',
                content: (
                  <div style={{ padding: 'var(--spacing-md)' }}>
                    {(selectedProduit as any).image && (
                      <img
                        src={(selectedProduit as any).image}
                        alt={selectedProduit.name}
                        style={{ width: '100%', maxHeight: '300px', objectFit: 'cover', borderRadius: 'var(--radius-md)', marginBottom: 'var(--spacing-md)' }}
                      />
                    )}
                    <div style={{ marginBottom: 'var(--spacing-md)' }}>
                      <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>Nom</div>
                      <div style={{ fontWeight: '600' }}>{selectedProduit.name}</div>
                    </div>
                    <div style={{ marginBottom: 'var(--spacing-md)' }}>
                      <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>Description</div>
                      <div>{selectedProduit.description || '—'}</div>
                    </div>
                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-md)' }}>
                      <div>
                        <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>Prix</div>
                        <div style={{ fontWeight: '600', color: 'var(--color-primary)' }}>{selectedProduit.price.toLocaleString('fr-FR')} FCFA</div>
                      </div>
                      <div>
                        <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>Stock</div>
                        <div style={{ fontWeight: '600' }}>{selectedProduit.stock}</div>
                      </div>
                    </div>
                    <div style={{ marginBottom: 'var(--spacing-md)' }}>
                      <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>Enseigne</div>
                      <div style={{ fontWeight: '600' }}>{selectedProduit.enseigne.tradeName}</div>
                    </div>
                    <div style={{ marginBottom: 'var(--spacing-md)' }}>
                      <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>Catégorie</div>
                      <div>{selectedProduit.category?.name || '—'}</div>
                    </div>
                    <div style={{ marginBottom: 'var(--spacing-md)' }}>
                      <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>Statut</div>
                      <Badge variant={selectedProduit.isAvailable ? 'success' : 'error'}>
                        {selectedProduit.isAvailable ? 'Disponible' : 'Indisponible'}
                      </Badge>
                    </div>
                  </div>
                ),
              },
              {
                id: 'conformite',
                label: 'Conformité',
                content: (
                  <div style={{ padding: 'var(--spacing-md)' }}>
                    <div
                      style={{
                        padding: 'var(--spacing-md)',
                        backgroundColor: 'var(--color-info-light)',
                        border: '1px solid var(--color-info)',
                        borderRadius: 'var(--radius-md)',
                        marginBottom: 'var(--spacing-md)',
                      }}
                    >
                      <ShieldAlert size={20} style={{ marginBottom: 'var(--spacing-xs)' }} />
                      <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                        Fonctionnalité à venir
                      </div>
                      <div style={{ fontSize: 'var(--font-size-xs)' }}>
                        • Motif de blocage admin
                        <br />
                        • Historique des actions admin
                        <br />• Signalements utilisateurs
                      </div>
                    </div>
                  </div>
                ),
              },
              {
                id: 'ventes',
                label: 'Ventes',
                content: (
                  <div style={{ padding: 'var(--spacing-md)' }}>
                    <div
                      style={{
                        padding: 'var(--spacing-md)',
                        backgroundColor: 'var(--color-info-light)',
                        border: '1px solid var(--color-info)',
                        borderRadius: 'var(--radius-md)',
                      }}
                    >
                      <TrendingUp size={20} style={{ marginBottom: 'var(--spacing-xs)' }} />
                      <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                        Statistiques de vente
                      </div>
                      <div style={{ fontSize: 'var(--font-size-xs)' }}>
                        Endpoint recommandé:
                        <br />
                        GET /api/admin/produits/{'{id}'}/stats
                        <br />• Nombre de ventes
                        <br />• Revenu total
                        <br />• Évolution temporelle
                      </div>
                    </div>
                  </div>
                ),
              },
            ]}
            activeTab={detailsTab}
            onChange={setDetailsTab}
          />
        </Drawer>
      )}
    </div>
  );
}
