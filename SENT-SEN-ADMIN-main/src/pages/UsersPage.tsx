/**
 * Page : Gestion des utilisateurs - Version Professionnelle
 * Vue opérationnelle orientée "outil admin"
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminUsersApi } from '@/api/admin.api';
import { User, UserListFilters, AdminActionRequest, UserRole } from '@/types';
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
import { Eye, UserX, UserCheck, Users, User as UserIcon, Store, Truck, UserCog, X, Activity } from 'lucide-react';
import { format } from 'date-fns';

// Options pour les contrôles segmentés
const typeOptions: SegmentedOption[] = [
  { value: '', label: 'Tous' },
  { value: 'ROLE_CLIENT', label: 'Clients' },
  { value: 'ROLE_LIVREUR', label: 'Livreurs' },
  { value: 'ROLE_ENSEIGNE', label: 'Enseignes' },
  { value: 'ROLE_ADMIN', label: 'Admins' },
];

const statusOptions: SegmentedOption[] = [
  { value: '', label: 'Tous' },
  { value: 'true', label: 'Actifs' },
  { value: 'false', label: 'Suspendus' },
];

export function UsersPage() {
  const queryClient = useQueryClient();
  const [page, setPage] = useState(1);
  const [limit, setLimit] = useState(20);
  const [filters, setFilters] = useState<UserListFilters>({});
  const [selectedUser, setSelectedUser] = useState<User | null>(null);
  const [modalAction, setModalAction] = useState<'suspend' | 'restore' | null>(null);
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [activeTab, setActiveTab] = useState('profil');

  const { data, isLoading, error } = useQuery({
    queryKey: ['users', page, limit, filters],
    queryFn: () => adminUsersApi.list({ ...filters, page, limit }).then((res) => res.data),
  });

  const suspendMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminActionRequest }) =>
      adminUsersApi.suspend(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] });
      setModalAction(null);
      setSelectedUser(null);
    },
  });

  const restoreMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminActionRequest }) =>
      adminUsersApi.restore(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] });
      setModalAction(null);
      setSelectedUser(null);
    },
  });

  const handleSuspend = (user: User) => {
    setSelectedUser(user);
    setModalAction('suspend');
  };

  const handleRestore = (user: User) => {
    setSelectedUser(user);
    setModalAction('restore');
  };

  const handleViewDetails = (user: User) => {
    setSelectedUser(user);
    setActiveTab('profil');
    setDrawerOpen(true);
  };

  const handleRowClick = (user: User) => {
    handleViewDetails(user);
  };

  const handleModalConfirm = async (motif: string) => {
    if (!selectedUser) return;

    if (modalAction === 'suspend') {
      await suspendMutation.mutateAsync({ id: selectedUser.id, data: { motif } });
    } else if (modalAction === 'restore') {
      await restoreMutation.mutateAsync({ id: selectedUser.id, data: { motif } });
    }
  };

  const handleCardClick = (role?: UserRole, isActive?: boolean) => {
    setFilters({ role, isActive });
    setPage(1);
  };

  const handleResetFilters = () => {
    setFilters({});
    setPage(1);
  };

  const removeFilter = (key: keyof UserListFilters) => {
    const newFilters = { ...filters };
    delete newFilters[key];
    setFilters(newFilters);
  };

  const hasActiveFilters = filters.role || filters.isActive !== undefined || filters.q;

  if (error) {
    return <ErrorDisplay error={error} title="Erreur lors du chargement des utilisateurs" />;
  }

  // Calculs pour les cartes de synthèse (données réelles si disponibles, sinon placeholders)
  const totalUsers = data?.total || 0;
  // Note: Les stats par type ne sont pas fournies par l'API actuelle
  const statsNotAvailable = true;

  return (
    <div style={{ animation: 'fadeIn var(--transition-base)' }}>
      {/* A) HEADER AMÉLIORÉ */}
      <div style={{ marginBottom: 'var(--spacing-2xl)' }}>
        <h2 style={{ fontSize: 'var(--font-size-xl)', fontWeight: '600', color: 'var(--color-gray-900)', margin: '0 0 var(--spacing-xs) 0' }}>
          Gestion des utilisateurs
        </h2>
        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)' }}>
          {totalUsers} utilisateur{totalUsers > 1 ? 's' : ''} au total
        </p>
      </div>

      {/* B) CARTES DE SYNTHÈSE CLIQUABLES */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-2xl)' }}>
        {[
          { label: 'Clients', icon: UserIcon, color: 'var(--color-primary)', bgColor: 'rgba(225, 25, 45, 0.1)', value: '—', role: 'ROLE_CLIENT' as UserRole },
          { label: 'Livreurs', icon: Truck, color: 'var(--color-warning)', bgColor: 'var(--color-warning-light)', value: '—', role: 'ROLE_LIVREUR' as UserRole },
          { label: 'Enseignes', icon: Store, color: 'var(--color-info)', bgColor: 'var(--color-info-light)', value: '—', role: 'ROLE_ENSEIGNE' as UserRole },
          { label: 'Suspendus', icon: UserX, color: 'var(--color-error)', bgColor: 'var(--color-error-light)', value: '—', isActive: false },
          { label: 'Total', icon: Users, color: 'var(--color-success)', bgColor: 'var(--color-success-light)', value: totalUsers, role: undefined, isActive: undefined },
        ].map((card, index) => {
          const Icon = card.icon;
          const isActive =
            (card.role && filters.role === card.role && filters.isActive === undefined) ||
            (card.isActive === false && filters.isActive === false && !filters.role) ||
            (card.role === undefined && card.isActive === undefined && !filters.role && filters.isActive === undefined);

          return (
            <button
              key={index}
              onClick={() => handleCardClick(card.role, card.isActive)}
              style={{
                backgroundColor: isActive ? card.bgColor : 'var(--color-white)',
                borderRadius: 'var(--radius-lg)',
                padding: 'var(--spacing-lg)',
                border: isActive ? `2px solid ${card.color}` : '1px solid var(--color-gray-200)',
                cursor: 'pointer',
                transition: 'all var(--transition-base)',
                textAlign: 'left',
                display: 'flex',
                flexDirection: 'column',
                gap: 'var(--spacing-md)',
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.boxShadow = 'var(--shadow-md)';
                e.currentTarget.style.transform = 'translateY(-2px)';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.boxShadow = 'none';
                e.currentTarget.style.transform = 'translateY(0)';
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
              {statsNotAvailable && card.value === '—' && (
                <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                  Stats non disponibles
                </div>
              )}
            </button>
          );
        })}
      </div>

      {/* C) FILTERBAR MODERNE HORIZONTALE */}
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
              placeholder="Rechercher par email ou téléphone..."
              debounceMs={300}
              size="md"
              fullWidth
            />
          </div>

          {/* Type (SegmentedControl) */}
          <div>
            <SegmentedControl
              options={typeOptions}
              value={filters.role || ''}
              onChange={(value) => setFilters({ ...filters, role: value as UserRole || undefined })}
              size="sm"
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
            {filters.role && (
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
                Type: {typeOptions.find(o => o.value === filters.role)?.label}
                <button
                  onClick={() => removeFilter('role')}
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
                Statut: {filters.isActive ? 'Actifs' : 'Suspendus'}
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
          </div>
        )}
      </div>

      {/* D) DATATABLE MODERNE */}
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
            data={data}
            isLoading={isLoading}
            currentPage={page}
            currentLimit={limit}
            onPageChange={setPage}
            onLimitChange={setLimit}
            renderHeader={() => (
              <>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>ID</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Email</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Téléphone</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Type</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Statut</th>
                <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)', textTransform: 'uppercase', letterSpacing: '0.05em', borderBottom: '2px solid var(--color-gray-200)' }}>Actions</th>
              </>
            )}
            renderRow={(user: User) => (
              <>
                <td
                  onClick={() => handleRowClick(user)}
                  style={{ padding: 'var(--spacing-md)', color: 'var(--color-gray-900)', fontWeight: '600', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  #{user.id}
                </td>
                <td
                  onClick={() => handleRowClick(user)}
                  style={{ padding: 'var(--spacing-md)', color: 'var(--color-gray-900)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  {user.email}
                </td>
                <td
                  onClick={() => handleRowClick(user)}
                  style={{ padding: 'var(--spacing-md)', color: 'var(--color-gray-700)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  {user.telephone}
                </td>
                <td
                  onClick={() => handleRowClick(user)}
                  style={{ padding: 'var(--spacing-md)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  <div style={{ display: 'flex', gap: 'var(--spacing-xs)', flexWrap: 'wrap' }}>
                    {user.roles.map((role) => {
                      let variant: 'default' | 'success' | 'warning' | 'info' | 'error' = 'default';
                      if (role === 'ROLE_CLIENT') variant = 'info';
                      if (role === 'ROLE_LIVREUR') variant = 'warning';
                      if (role === 'ROLE_ENSEIGNE') variant = 'success';
                      return (
                        <Badge key={role} variant={variant}>
                          {role.replace('ROLE_', '')}
                        </Badge>
                      );
                    })}
                  </div>
                </td>
                <td
                  onClick={() => handleRowClick(user)}
                  style={{ padding: 'var(--spacing-md)', cursor: 'pointer', borderBottom: '1px solid var(--color-gray-100)' }}
                >
                  <Badge variant={user.isActive ? 'success' : 'error'}>
                    {user.isActive ? 'Actif' : 'Suspendu'}
                  </Badge>
                </td>
                <td style={{ padding: 'var(--spacing-md)', borderBottom: '1px solid var(--color-gray-100)' }}>
                  <div style={{ display: 'flex', gap: 'var(--spacing-xs)' }}>
                    <Button variant="ghost" size="sm" onClick={(e) => { e.stopPropagation(); handleViewDetails(user); }}>
                      <Eye size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                      Voir
                    </Button>
                    {user.isActive ? (
                      <Button variant="danger" size="sm" onClick={(e) => { e.stopPropagation(); handleSuspend(user); }}>
                        <UserX size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                        Suspendre
                      </Button>
                    ) : (
                      <Button variant="success" size="sm" onClick={(e) => { e.stopPropagation(); handleRestore(user); }}>
                        <UserCheck size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                        Restaurer
                      </Button>
                    )}
                  </div>
                </td>
              </>
            )}
          />
        </div>
      )}

      {/* E) DRAWER DÉTAILS AVEC TABS INTELLIGENTS */}
      <Drawer
        isOpen={drawerOpen}
        onClose={() => setDrawerOpen(false)}
        title={selectedUser ? `Utilisateur #${selectedUser.id}` : 'Détails'}
        size="lg"
      >
        {selectedUser && (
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
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Email</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.email}</p>
                        </div>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Téléphone</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.telephone}</p>
                        </div>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Statut</p>
                          <div style={{ marginTop: 'var(--spacing-xs)' }}>
                            <Badge variant={selectedUser.isActive ? 'success' : 'error'}>
                              {selectedUser.isActive ? 'Actif' : 'Suspendu'}
                            </Badge>
                          </div>
                        </div>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Rôles</p>
                          <div style={{ display: 'flex', gap: 'var(--spacing-xs)', marginTop: 'var(--spacing-xs)', flexWrap: 'wrap' }}>
                            {selectedUser.roles.map((role) => (
                              <Badge key={role} variant="info">
                                {role.replace('ROLE_', '')}
                              </Badge>
                            ))}
                          </div>
                        </div>
                        <div>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Date création</p>
                          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>
                            {format(new Date(selectedUser.createdAt), 'dd/MM/yyyy HH:mm')}
                          </p>
                        </div>
                      </div>
                    </Card>

                    {/* Détails Client */}
                    {selectedUser.client && (
                      <Card title="Détails Client">
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)' }}>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Nom complet</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.client.fullName}</p>
                          </div>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Points fidélité</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-primary)', fontWeight: '600' }}>{selectedUser.client.loyaltyPoints} pts</p>
                          </div>
                        </div>
                      </Card>
                    )}

                    {/* Détails Enseigne */}
                    {selectedUser.enseigne && (
                      <Card title="Détails Enseigne">
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)' }}>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Nom commercial</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.enseigne.tradeName}</p>
                          </div>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>État</p>
                            <div style={{ marginTop: 'var(--spacing-xs)' }}>
                              <Badge variant={selectedUser.enseigne.isOpen ? 'success' : 'error'}>
                                {selectedUser.enseigne.isOpen ? 'Ouvert' : 'Fermé'}
                              </Badge>
                            </div>
                          </div>
                          <div style={{ gridColumn: '1 / -1' }}>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Adresse</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.enseigne.address}</p>
                          </div>
                        </div>
                      </Card>
                    )}

                    {/* Détails Livreur */}
                    {selectedUser.livreur && (
                      <Card title="Détails Livreur">
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)' }}>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Type de véhicule</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.livreur.vehiculeType}</p>
                          </div>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Disponibilité</p>
                            <div style={{ marginTop: 'var(--spacing-xs)' }}>
                              <Badge variant={selectedUser.livreur.isAvailable ? 'success' : 'warning'}>
                                {selectedUser.livreur.isAvailable ? 'Disponible' : 'Occupé'}
                              </Badge>
                            </div>
                          </div>
                          {selectedUser.livreur.licenseId && (
                            <div>
                              <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Permis</p>
                              <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.livreur.licenseId}</p>
                            </div>
                          )}
                        </div>
                      </Card>
                    )}

                    {/* Détails Admin */}
                    {selectedUser.administrateur && (
                      <Card title="Détails Administrateur">
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)' }}>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Nom complet</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>{selectedUser.administrateur.fullName}</p>
                          </div>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Niveau</p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>Niveau {selectedUser.administrateur.level}</p>
                          </div>
                        </div>
                      </Card>
                    )}
                  </div>
                ),
              },
              {
                id: 'activite',
                label: 'Activité',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    {/* Placeholder : Activité récente */}
                    <Card title="Activité récente">
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <Activity size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Données non disponibles
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Endpoint à ajouter : GET /api/admin/users/{'{'}id{'}'}/activity
                        </p>
                      </div>
                    </Card>

                    {/* Placeholder : Historique des actions admin */}
                    <Card title="Actions administratives">
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <UserCog size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Données non disponibles
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Endpoint à ajouter : GET /api/admin/users/{'{'}id{'}'}/admin-actions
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
      {modalAction && selectedUser && (
        <ActionModal
          isOpen={true}
          onClose={() => {
            setModalAction(null);
            setSelectedUser(null);
          }}
          onConfirm={handleModalConfirm}
          title={modalAction === 'suspend' ? 'Suspendre l\'utilisateur' : 'Restaurer l\'utilisateur'}
          message={`Êtes-vous sûr de vouloir ${modalAction === 'suspend' ? 'suspendre' : 'restaurer'} l'utilisateur ${selectedUser.email} ?`}
          isLoading={suspendMutation.isPending || restoreMutation.isPending}
          actionLabel={modalAction === 'suspend' ? 'Suspendre' : 'Restaurer'}
          variant={modalAction === 'suspend' ? 'danger' : 'info'}
        />
      )}
    </div>
  );
}

/**
 * ENDPOINTS MANQUANTS / À AJOUTER :
 *
 * 1. GET /api/admin/users/stats
 *    - Retour attendu: { clients: number, livreurs: number, enseignes: number, admins: number, suspendus: number }
 *    - Objectif: Alimenter les cartes de synthèse en haut de page
 *
 * 2. GET /api/admin/users/{id}/activity
 *    - Retour attendu: Array<{ id: number, type: string, description: string, createdAt: string }>
 *    - Objectif: Afficher l'activité récente de l'utilisateur (commandes, livraisons, etc.)
 *
 * 3. GET /api/admin/users/{id}/admin-actions
 *    - Retour attendu: Array<{ id: number, action: string, motif: string, adminId: number, adminName: string, createdAt: string }>
 *    - Objectif: Afficher l'historique des actions admin sur cet utilisateur (suspensions, restaurations, etc.)
 */
