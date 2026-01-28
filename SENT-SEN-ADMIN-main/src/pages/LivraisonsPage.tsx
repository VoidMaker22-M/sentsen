/**
 * Page : Console opérationnelle de supervision des livraisons
 * Vue centre de contrôle avec cartes, tracking, assignation manuelle
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminLivraisonsApi } from '@/api/admin.api';
import { Livraison, LivraisonListFilters, AdminActionRequest, AdminReassignRequest } from '@/types';
import { ErrorDisplay } from '@/components/ErrorDisplay';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { MissionCard } from '@/components/MissionCard';
import { MissionFiltersBar } from '@/components/MissionFiltersBar';
import { MapPanel } from '@/components/MapPanel';
import { DriverList } from '@/components/DriverList';
import { MissionDrawer } from '@/components/MissionDrawer';
import { ActionModal } from '@/components/ActionModal';
import { Badge } from '@/components/Badge';
import { Input } from '@/components/Input';
import {
  Package,
  TrendingUp,
  Clock,
  CheckCircle,
  AlertTriangle,
  AlertCircle,
} from 'lucide-react';

export function LivraisonsPage() {
  const queryClient = useQueryClient();
  const [page, setPage] = useState(1);
  const limit = 12;
  const [filters, setFilters] = useState<LivraisonListFilters>({});
  const [selectedMission, setSelectedMission] = useState<Livraison | null>(null);
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [modalAction, setModalAction] = useState<'reassign' | 'mark-failed' | 'manual-validate' | null>(null);
  const [livreurId, setLivreurId] = useState('');

  const { data, isLoading, error } = useQuery({
    queryKey: ['livraisons', page, limit, filters],
    queryFn: () => adminLivraisonsApi.list({ ...filters, page, limit }).then((res) => res.data),
  });

  const reassignMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminReassignRequest }) =>
      adminLivraisonsApi.reassign(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['livraisons'] });
      queryClient.invalidateQueries({ queryKey: ['livraison', selectedMission?.id] });
      setModalAction(null);
      setSelectedMission(null);
      setLivreurId('');
    },
  });

  const markFailedMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminActionRequest }) =>
      adminLivraisonsApi.markFailed(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['livraisons'] });
      queryClient.invalidateQueries({ queryKey: ['livraison', selectedMission?.id] });
      setModalAction(null);
      setSelectedMission(null);
    },
  });

  const manualValidateMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminActionRequest }) =>
      adminLivraisonsApi.manualValidate(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['livraisons'] });
      queryClient.invalidateQueries({ queryKey: ['livraison', selectedMission?.id] });
      setModalAction(null);
      setSelectedMission(null);
    },
  });

  const handleViewDetails = (mission: Livraison) => {
    setSelectedMission(mission);
    setDrawerOpen(true);
  };

  const handleAssignMission = (mission: Livraison) => {
    setSelectedMission(mission);
    setModalAction('reassign');
  };

  const handleAssignDriver = (driverId: number) => {
    if (!selectedMission) return;
    setLivreurId(String(driverId));
    setModalAction('reassign');
  };

  const handleModalConfirm = async (motif: string) => {
    if (!selectedMission) return;

    if (modalAction === 'reassign') {
      if (!livreurId || Number.isNaN(Number(livreurId))) {
        throw new Error("L'ID du livreur est requis et doit être un nombre");
      }
      await reassignMutation.mutateAsync({
        id: selectedMission.id,
        data: { livreurId: Number(livreurId), motif },
      });
    } else if (modalAction === 'mark-failed') {
      await markFailedMutation.mutateAsync({ id: selectedMission.id, data: { motif } });
    } else if (modalAction === 'manual-validate') {
      await manualValidateMutation.mutateAsync({ id: selectedMission.id, data: { motif } });
    }
  };

  const handleKpiClick = (statutFilter: string | undefined) => {
    setFilters({ ...filters, statut: statutFilter as LivraisonListFilters['statut'] });
    setPage(1);
  };

  if (error) {
    return <ErrorDisplay error={error} title="Erreur lors du chargement des livraisons" />;
  }

  // Calculer les KPIs (client-side sur page courante)
  const missions = data?.items || [];
  const kpis = {
    aAffecter: missions.filter((m) => m.statut === 'A_AFFECTER').length,
    assignees: missions.filter((m) => m.statut === 'ASSIGNEE').length,
    enCours: missions.filter(
      (m) => m.statut === 'RECUPEREE' || m.statut === 'EN_ROUTE_CLIENT' || m.statut === 'EN_ATTENTE_CLIENT'
    ).length,
    terminees: missions.filter((m) => m.statut === 'LIVREE').length,
    problemes: missions.filter((m) => m.statut === 'ECHEC').length,
  };

  const getActionTitle = () => {
    switch (modalAction) {
      case 'reassign':
        return 'Assigner / Réassigner la mission';
      case 'mark-failed':
        return 'Marquer comme échouée';
      case 'manual-validate':
        return 'Valider manuellement';
      default:
        return '';
    }
  };

  const getActionMessage = () => {
    if (!selectedMission) return '';
    switch (modalAction) {
      case 'reassign':
        return `${selectedMission.livreur ? 'Réassigner' : 'Assigner'} la mission #${selectedMission.id} à un livreur ?`;
      case 'mark-failed':
        return `Marquer la mission #${selectedMission.id} comme échouée ?`;
      case 'manual-validate':
        return `Valider manuellement la mission #${selectedMission.id} ? (Action critique)`;
      default:
        return '';
    }
  };

  return (
    <div style={{ padding: 'var(--spacing-xl)', backgroundColor: 'var(--color-gray-50)', minHeight: '100vh' }}>
      {/* HEADER */}
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <h1 style={{ fontSize: 'var(--font-size-2xl)', fontWeight: '700', marginBottom: 'var(--spacing-xs)' }}>
          Livraisons
        </h1>
        <p style={{ fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)' }}>
          Supervision des missions de livraison
        </p>
      </div>

      {/* BANDEAU KPIs */}
      <div
        style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
          gap: 'var(--spacing-md)',
          marginBottom: 'var(--spacing-xl)',
        }}
      >
        {/* À affecter */}
        <div
          onClick={() => handleKpiClick('A_AFFECTER')}
          style={{
            backgroundColor: 'var(--color-white)',
            padding: 'var(--spacing-lg)',
            borderRadius: 'var(--radius-lg)',
            border: '1px solid var(--color-gray-200)',
            cursor: 'pointer',
            transition: 'all var(--transition-base)',
          }}
          onMouseEnter={(e) => {
            e.currentTarget.style.transform = 'translateY(-2px)';
            e.currentTarget.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.transform = 'translateY(0)';
            e.currentTarget.style.boxShadow = 'none';
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-sm)' }}>
            <Package size={24} style={{ color: 'var(--color-gray-600)' }} />
            <Badge variant="default">{kpis.aAffecter}</Badge>
          </div>
          <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>À affecter</div>
        </div>

        {/* Assignées */}
        <div
          onClick={() => handleKpiClick('ASSIGNEE')}
          style={{
            backgroundColor: 'var(--color-white)',
            padding: 'var(--spacing-lg)',
            borderRadius: 'var(--radius-lg)',
            border: '1px solid var(--color-gray-200)',
            cursor: 'pointer',
            transition: 'all var(--transition-base)',
          }}
          onMouseEnter={(e) => {
            e.currentTarget.style.transform = 'translateY(-2px)';
            e.currentTarget.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.transform = 'translateY(0)';
            e.currentTarget.style.boxShadow = 'none';
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-sm)' }}>
            <TrendingUp size={24} style={{ color: 'var(--color-info)' }} />
            <Badge variant="info">{kpis.assignees}</Badge>
          </div>
          <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>Assignées</div>
        </div>

        {/* En cours */}
        <div
          onClick={() => handleKpiClick('RECUPEREE')}
          style={{
            backgroundColor: 'var(--color-white)',
            padding: 'var(--spacing-lg)',
            borderRadius: 'var(--radius-lg)',
            border: '1px solid var(--color-gray-200)',
            cursor: 'pointer',
            transition: 'all var(--transition-base)',
          }}
          onMouseEnter={(e) => {
            e.currentTarget.style.transform = 'translateY(-2px)';
            e.currentTarget.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.transform = 'translateY(0)';
            e.currentTarget.style.boxShadow = 'none';
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-sm)' }}>
            <Clock size={24} style={{ color: 'var(--color-warning)' }} />
            <Badge variant="warning">{kpis.enCours}</Badge>
          </div>
          <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>En cours</div>
        </div>

        {/* Terminées */}
        <div
          onClick={() => handleKpiClick('LIVREE')}
          style={{
            backgroundColor: 'var(--color-white)',
            padding: 'var(--spacing-lg)',
            borderRadius: 'var(--radius-lg)',
            border: '1px solid var(--color-gray-200)',
            cursor: 'pointer',
            transition: 'all var(--transition-base)',
          }}
          onMouseEnter={(e) => {
            e.currentTarget.style.transform = 'translateY(-2px)';
            e.currentTarget.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.transform = 'translateY(0)';
            e.currentTarget.style.boxShadow = 'none';
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-sm)' }}>
            <CheckCircle size={24} style={{ color: 'var(--color-success)' }} />
            <Badge variant="success">{kpis.terminees}</Badge>
          </div>
          <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>Terminées</div>
        </div>

        {/* Problèmes */}
        <div
          onClick={() => handleKpiClick('ECHEC')}
          style={{
            backgroundColor: 'var(--color-white)',
            padding: 'var(--spacing-lg)',
            borderRadius: 'var(--radius-lg)',
            border: '1px solid var(--color-gray-200)',
            cursor: 'pointer',
            transition: 'all var(--transition-base)',
          }}
          onMouseEnter={(e) => {
            e.currentTarget.style.transform = 'translateY(-2px)';
            e.currentTarget.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.transform = 'translateY(0)';
            e.currentTarget.style.boxShadow = 'none';
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-sm)' }}>
            <AlertTriangle size={24} style={{ color: 'var(--color-error)' }} />
            <Badge variant="error">{kpis.problemes}</Badge>
          </div>
          <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>Problèmes</div>
        </div>
      </div>

      {/* Note stats partielles */}
      <div
        style={{
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--spacing-sm)',
          padding: 'var(--spacing-md)',
          backgroundColor: 'var(--color-info-light)',
          border: '1px solid var(--color-info)',
          borderRadius: 'var(--radius-md)',
          marginBottom: 'var(--spacing-xl)',
          fontSize: 'var(--font-size-sm)',
        }}
      >
        <AlertCircle size={18} style={{ color: 'var(--color-info)', flexShrink: 0 }} />
        <div>
          <strong>Stats partielles</strong> - Les KPIs sont calculés sur la page courante ({missions.length} missions).
          Pour des stats globales, ajouter: <strong>GET /api/admin/livraisons/stats</strong>
        </div>
      </div>

      {/* FILTRES */}
      <MissionFiltersBar filters={filters} onFiltersChange={(newFilters) => {
        setFilters(newFilters);
        setPage(1);
      }} />

      {/* LAYOUT 2 COLONNES */}
      <div
        style={{
          display: 'grid',
          gridTemplateColumns: '1fr 400px',
          gap: 'var(--spacing-xl)',
          alignItems: 'start',
        }}
      >
        {/* COLONNE GAUCHE: Liste des missions en cartes */}
        <div>
          {isLoading ? (
            <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
              <LoadingSpinner />
            </div>
          ) : missions.length === 0 ? (
            <div
              style={{
                backgroundColor: 'var(--color-white)',
                padding: 'var(--spacing-xl)',
                borderRadius: 'var(--radius-lg)',
                textAlign: 'center',
                color: 'var(--color-gray-600)',
              }}
            >
              <Package size={48} style={{ marginBottom: 'var(--spacing-md)', opacity: 0.5 }} />
              <p>Aucune mission trouvée</p>
            </div>
          ) : (
            <>
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fill, minmax(320px, 1fr))',
                  gap: 'var(--spacing-lg)',
                }}
              >
                {missions.map((mission) => (
                  <MissionCard
                    key={mission.id}
                    mission={mission}
                    isSelected={selectedMission?.id === mission.id}
                    onViewDetails={handleViewDetails}
                    onAssign={handleAssignMission}
                  />
                ))}
              </div>

              {/* Pagination */}
              {data && data.total > limit ? (
                <div
                  style={{
                    display: 'flex',
                    justifyContent: 'center',
                    alignItems: 'center',
                    gap: 'var(--spacing-md)',
                    marginTop: 'var(--spacing-xl)',
                  }}
                >
                  <button
                    onClick={() => setPage(page - 1)}
                    disabled={page === 1}
                    style={{
                      padding: 'var(--spacing-sm) var(--spacing-md)',
                      border: '1px solid var(--color-gray-300)',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: 'var(--color-white)',
                      cursor: page === 1 ? 'not-allowed' : 'pointer',
                      opacity: page === 1 ? 0.5 : 1,
                    }}
                  >
                    Précédent
                  </button>
                  <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                    Page {page} sur {Math.ceil(data.total / limit)}
                  </span>
                  <button
                    onClick={() => setPage(page + 1)}
                    disabled={page >= Math.ceil(data.total / limit)}
                    style={{
                      padding: 'var(--spacing-sm) var(--spacing-md)',
                      border: '1px solid var(--color-gray-300)',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: 'var(--color-white)',
                      cursor: page >= Math.ceil(data.total / limit) ? 'not-allowed' : 'pointer',
                      opacity: page >= Math.ceil(data.total / limit) ? 0.5 : 1,
                    }}
                  >
                    Suivant
                  </button>
                </div>
              ) : null}
            </>
          )}
        </div>

        {/* COLONNE DROITE: Carte + Livreurs */}
        <div style={{ position: 'sticky', top: 'var(--spacing-xl)', display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
          {/* Carte / Tracking */}
          <div style={{ height: '400px' }}>
            <MapPanel mission={selectedMission} />
          </div>

          {/* Liste des livreurs */}
          <div style={{ height: '500px' }}>
            <DriverList
              selectedMissionId={selectedMission?.id}
              onAssignDriver={handleAssignDriver}
            />
          </div>
        </div>
      </div>

      {/* DRAWER DÉTAILS */}
      <MissionDrawer
        isOpen={drawerOpen}
        onClose={() => {
          setDrawerOpen(false);
          setSelectedMission(null);
        }}
        missionId={selectedMission?.id || null}
        onReassign={handleAssignMission}
        onMarkFailed={(mission) => {
          setSelectedMission(mission);
          setModalAction('mark-failed');
        }}
        onManualValidate={(mission) => {
          setSelectedMission(mission);
          setModalAction('manual-validate');
        }}
      />

      {/* MODAL ACTIONS */}
      {modalAction && selectedMission ? (
        <ActionModal
          isOpen={true}
          onClose={() => {
            setModalAction(null);
            setSelectedMission(null);
            setLivreurId('');
          }}
          onConfirm={handleModalConfirm}
          title={getActionTitle()}
          message={getActionMessage()}
          isLoading={
            reassignMutation.isPending || markFailedMutation.isPending || manualValidateMutation.isPending
          }
          actionLabel={getActionTitle()}
        >
          {modalAction === 'reassign' ? (
            <div style={{ marginBottom: 'var(--spacing-md)' }}>
              <Input
                type="number"
                value={livreurId}
                onChange={(e) => setLivreurId(e.target.value)}
                label="ID du livreur"
                placeholder="Saisissez l'ID du livreur"
                required
              />
            </div>
          ) : null}
        </ActionModal>
      ) : null}
    </div>
  );
}

/**
 * ============================================================================
 * ENDPOINTS MANQUANTS / À AJOUTER
 * ============================================================================
 *
 * 1. GET /api/admin/livraisons/stats
 *    Retour: {
 *      today: { aAffecter, assignees, enCours, terminees, problemes },
 *      week: { ... },
 *      month: { ... }
 *    }
 *    Objectif: KPIs globaux réels (pas juste page courante)
 *
 * 2. GET /api/admin/livraisons/{id}/track
 *    Retour: Array<{ timestamp, lat, lng, status }>
 *    Objectif: Historique positions du livreur
 *
 * 3. GET /api/admin/livraisons/{id}/last-position
 *    Retour: { lat, lng, timestamp, livreurId }
 *    Objectif: Position temps réel du livreur
 *
 * 4. GET /api/admin/livraisons/{id}/timeline
 *    Retour: Array<{ timestamp, event, actor, metadata }>
 *    Objectif: Timeline complète des événements
 *
 * 5. POST /api/admin/livraisons/{id}/incidents
 *    Body: { type, description, severity }
 *    Objectif: Signaler un incident
 *
 * 6. GET /api/admin/livraisons/{id}/incidents
 *    Retour: Array<{ id, type, description, status, createdAt }>
 *    Objectif: Historique des incidents
 *
 * 7. GET /api/admin/livreurs?available=true&vehiculeType=...
 *    Retour: Array<{ id, nom, vehiculeType, isAvailable, missionsEnCours, lastPosition }>
 *    Objectif: Liste des livreurs disponibles pour assignation
 *
 * 8. POST /api/admin/livraisons/{id}/assign
 *    Body: { livreurId, motif }
 *    Objectif: Assigner livreur (si différent de /reassign)
 *
 * 9. Amélioration GET /api/admin/livraisons/{id}
 *    Ajouter: pickup_points (array), delivery_address (object), livreur complet (nom, phone)
 *
 * 10. Intégration carte interactive (Leaflet/Mapbox)
 *     Remplacer MapPanel placeholder par vraie carte
 *
 * ============================================================================
 */
