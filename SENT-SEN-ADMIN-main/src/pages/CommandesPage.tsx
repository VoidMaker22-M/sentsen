/**
 * Page : Commandes - Command Center (Dashboard de supervision)
 * Vue opérationnelle centralisée pour marketplace multi-enseignes
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminCommandesApi } from '@/api/admin.api';
import { Commande, CommandeListFilters, AdminActionRequest } from '@/types';
import { OrderCard } from '@/components/OrderCard';
import { OrderFiltersBar } from '@/components/OrderFiltersBar';
import { OrderDrawer } from '@/components/OrderDrawer';
import { ActionModal } from '@/components/ActionModal';
import { ErrorDisplay } from '@/components/ErrorDisplay';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { ShoppingCart, TrendingUp, Clock, XCircle, BarChart3 } from 'lucide-react';

export function CommandesPage() {
  const queryClient = useQueryClient();
  const [page, setPage] = useState(1);
  const limit = 12; // 12 cartes par page pour une grille 3x4
  const [filters, setFilters] = useState<CommandeListFilters>({});
  const [selectedCommande, setSelectedCommande] = useState<Commande | null>(null);
  const [showCancelModal, setShowCancelModal] = useState(false);
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [selectedCommandeId, setSelectedCommandeId] = useState<number | null>(null);

  // Charger les commandes
  const { data, isLoading, error } = useQuery({
    queryKey: ['commandes', page, limit, filters],
    queryFn: () => adminCommandesApi.list({ ...filters, page, limit }).then((res) => res.data),
  });

  // Mutation pour annuler une commande
  const cancelMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminActionRequest }) =>
      adminCommandesApi.cancel(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['commandes'] });
      setShowCancelModal(false);
      setSelectedCommande(null);
    },
  });

  const handleViewDetails = (commande: Commande) => {
    setSelectedCommandeId(commande.id);
    setDrawerOpen(true);
  };

  const handleCancel = (commande: Commande) => {
    setSelectedCommande(commande);
    setShowCancelModal(true);
  };

  const handleAssignLivreur = (commande: Commande) => {
    // TODO: Ouvrir modal d'assignation livreur
    alert(`Assignation livreur pour commande #${commande.id} - UI à implémenter`);
  };

  const handleModalConfirm = async (motif: string, force?: boolean) => {
    if (!selectedCommande) return;
    await cancelMutation.mutateAsync({ id: selectedCommande.id, data: { motif, force } });
  };

  const handleKpiClick = (filterStatut?: string) => {
    if (filterStatut) {
      setFilters({ ...filters, statut: filterStatut as any });
    } else {
      // Réinitialiser les filtres pour "Tout voir"
      setFilters({});
    }
    setPage(1);
  };

  if (error) {
    return <ErrorDisplay error={error} title="Erreur lors du chargement des commandes" />;
  }

  // Calculs KPIs (placeholders car stats endpoint manquant)
  const commandesDuJour = '—';
  const caDuJour = '—';
  const enCours = data?.items.filter(c => c.statut !== 'LIVREE' && c.statut !== 'ANNULEE').length || 0;
  const annuleesDuJour = '—';

  // Répartition par statut (calculée sur les données actuelles, pas global)
  const enCoursTotal = data?.items.filter(c => c.statut !== 'LIVREE' && c.statut !== 'ANNULEE').length || 0;
  const termineesTotal = data?.items.filter(c => c.statut === 'LIVREE').length || 0;
  const annuleesTotal = data?.items.filter(c => c.statut === 'ANNULEE').length || 0;

  return (
    <div style={{ animation: 'fadeIn var(--transition-base)' }}>
      {/* A) BANDEAU KPI */}
      <div style={{ marginBottom: 'var(--spacing-2xl)' }}>
        <h2 style={{ fontSize: 'var(--font-size-xl)', fontWeight: '600', color: 'var(--color-gray-900)', margin: '0 0 var(--spacing-xs) 0' }}>
          Command Center
        </h2>
        <p style={{ margin: '0 0 var(--spacing-xl) 0', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)' }}>
          Supervision et pilotage des commandes multi-enseignes
        </p>

        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: 'var(--spacing-md)' }}>
          {[
            {
              label: 'Commandes du jour',
              value: commandesDuJour,
              icon: ShoppingCart,
              color: 'var(--color-primary)',
              bgColor: 'rgba(225, 25, 45, 0.1)',
              note: commandesDuJour === '—' ? 'Stats endpoint manquant' : null,
              onClick: () => handleKpiClick(),
            },
            {
              label: 'CA du jour',
              value: caDuJour === '—' ? '—' : `${caDuJour} FCFA`,
              icon: TrendingUp,
              color: 'var(--color-success)',
              bgColor: 'var(--color-success-light)',
              note: caDuJour === '—' ? 'Stats endpoint manquant' : null,
              onClick: () => handleKpiClick(),
            },
            {
              label: 'En cours',
              value: enCours,
              icon: Clock,
              color: 'var(--color-warning)',
              bgColor: 'var(--color-warning-light)',
              onClick: () => handleKpiClick('EN_PREPARATION'),
            },
            {
              label: 'Annulées du jour',
              value: annuleesDuJour,
              icon: XCircle,
              color: 'var(--color-error)',
              bgColor: 'var(--color-error-light)',
              note: annuleesDuJour === '—' ? 'Stats endpoint manquant' : null,
              onClick: () => handleKpiClick('ANNULEE'),
            },
          ].map((kpi, index) => {
            const Icon = kpi.icon;
            return (
              <button
                key={index}
                onClick={kpi.onClick}
                style={{
                  backgroundColor: 'var(--color-white)',
                  borderRadius: 'var(--radius-lg)',
                  padding: 'var(--spacing-lg)',
                  border: '1px solid var(--color-gray-200)',
                  cursor: 'pointer',
                  transition: 'all var(--transition-base)',
                  textAlign: 'left',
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
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--spacing-md)' }}>
                  <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                    {kpi.label}
                  </span>
                  <div
                    style={{
                      padding: 'var(--spacing-sm)',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: kpi.bgColor,
                      color: kpi.color,
                    }}
                  >
                    <Icon size={18} />
                  </div>
                </div>
                <div style={{ fontSize: 'var(--font-size-2xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                  {kpi.value}
                </div>
                {kpi.note && (
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)', marginTop: 'var(--spacing-xs)' }}>
                    {kpi.note}
                  </div>
                )}
              </button>
            );
          })}
        </div>
      </div>

      {/* B) GRAPHIQUE "Commandes de la semaine" */}
      <div
        style={{
          backgroundColor: 'var(--color-white)',
          borderRadius: 'var(--radius-lg)',
          padding: 'var(--spacing-xl)',
          marginBottom: 'var(--spacing-2xl)',
          boxShadow: 'var(--shadow-sm)',
          border: '1px solid var(--color-gray-200)',
        }}
      >
        <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', color: 'var(--color-gray-900)', margin: '0 0 var(--spacing-md) 0' }}>
          Commandes de la semaine
        </h3>
        <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
          <BarChart3 size={64} style={{ margin: '0 auto var(--spacing-lg)', opacity: 0.3 }} />
          <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
            Graphique non disponible
          </p>
          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
            Endpoint à ajouter : GET /api/admin/commandes/stats?range=7d
          </p>
          <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-400)' }}>
            Retour attendu: {'{'} series: [{'{'} date, count, ca {'}'}], kpis: {'{'} total, ca, avg {'}'} {'}'}
          </p>
        </div>
      </div>

      {/* C) CARTES "Répartition par statut global" */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-2xl)' }}>
        {[
          {
            label: 'En cours',
            value: enCoursTotal,
            description: 'Commandes en préparation ou en livraison',
            color: 'var(--color-warning)',
            bgColor: 'var(--color-warning-light)',
            onClick: () => handleKpiClick('EN_PREPARATION'),
          },
          {
            label: 'Terminées',
            value: termineesTotal,
            description: 'Commandes livrées avec succès',
            color: 'var(--color-success)',
            bgColor: 'var(--color-success-light)',
            onClick: () => handleKpiClick('LIVREE'),
          },
          {
            label: 'Annulées',
            value: annuleesTotal,
            description: 'Commandes annulées ou en échec',
            color: 'var(--color-error)',
            bgColor: 'var(--color-error-light)',
            onClick: () => handleKpiClick('ANNULEE'),
          },
        ].map((card, index) => (
          <button
            key={index}
            onClick={card.onClick}
            style={{
              backgroundColor: 'var(--color-white)',
              borderRadius: 'var(--radius-lg)',
              padding: 'var(--spacing-xl)',
              border: '2px solid var(--color-gray-200)',
              cursor: 'pointer',
              transition: 'all var(--transition-base)',
              textAlign: 'left',
            }}
            onMouseEnter={(e) => {
              e.currentTarget.style.borderColor = card.color;
              e.currentTarget.style.boxShadow = 'var(--shadow-lg)';
              e.currentTarget.style.transform = 'translateY(-4px)';
            }}
            onMouseLeave={(e) => {
              e.currentTarget.style.borderColor = 'var(--color-gray-200)';
              e.currentTarget.style.boxShadow = 'none';
              e.currentTarget.style.transform = 'translateY(0)';
            }}
          >
            <div style={{ fontSize: 'var(--font-size-3xl)', fontWeight: '700', color: card.color, marginBottom: 'var(--spacing-sm)' }}>
              {card.value}
            </div>
            <h4 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', color: 'var(--color-gray-900)', margin: '0 0 var(--spacing-xs) 0' }}>
              {card.label}
            </h4>
            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
              {card.description}
            </p>
          </button>
        ))}
      </div>

      {/* Filtres */}
      <OrderFiltersBar filters={filters} onFiltersChange={setFilters} />

      {/* D) MUR DE COMMANDES (CARDS) */}
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--spacing-lg)' }}>
          <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', color: 'var(--color-gray-900)', margin: 0 }}>
            Commandes récentes
          </h3>
          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
            {data?.total || 0} commande{data && data.total > 1 ? 's' : ''} au total
          </p>
        </div>

        {isLoading ? (
          <LoadingSpinner />
        ) : data && data.items.length > 0 ? (
          <>
            <div
              style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fill, minmax(320px, 1fr))',
                gap: 'var(--spacing-lg)',
              }}
            >
              {data.items.map((commande) => (
                <OrderCard
                  key={commande.id}
                  commande={commande}
                  onViewDetails={handleViewDetails}
                  onAssignLivreur={handleAssignLivreur}
                  onCancel={handleCancel}
                />
              ))}
            </div>

            {/* Pagination */}
            {data.totalPages > 1 && (
              <div style={{ display: 'flex', justifyContent: 'center', gap: 'var(--spacing-sm)', marginTop: 'var(--spacing-xl)' }}>
                <button
                  onClick={() => setPage(p => Math.max(1, p - 1))}
                  disabled={page === 1}
                  style={{
                    padding: 'var(--spacing-sm) var(--spacing-lg)',
                    backgroundColor: page === 1 ? 'var(--color-gray-100)' : 'var(--color-white)',
                    border: '1px solid var(--color-gray-300)',
                    borderRadius: 'var(--radius-md)',
                    cursor: page === 1 ? 'not-allowed' : 'pointer',
                    fontSize: 'var(--font-size-sm)',
                    fontWeight: '600',
                    color: page === 1 ? 'var(--color-gray-400)' : 'var(--color-gray-700)',
                  }}
                >
                  Précédent
                </button>
                <span style={{ display: 'flex', alignItems: 'center', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                  Page {page} sur {data.totalPages}
                </span>
                <button
                  onClick={() => setPage(p => Math.min(data.totalPages, p + 1))}
                  disabled={page === data.totalPages}
                  style={{
                    padding: 'var(--spacing-sm) var(--spacing-lg)',
                    backgroundColor: page === data.totalPages ? 'var(--color-gray-100)' : 'var(--color-white)',
                    border: '1px solid var(--color-gray-300)',
                    borderRadius: 'var(--radius-md)',
                    cursor: page === data.totalPages ? 'not-allowed' : 'pointer',
                    fontSize: 'var(--font-size-sm)',
                    fontWeight: '600',
                    color: page === data.totalPages ? 'var(--color-gray-400)' : 'var(--color-gray-700)',
                  }}
                >
                  Suivant
                </button>
              </div>
            )}
          </>
        ) : (
          <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', backgroundColor: 'var(--color-white)', borderRadius: 'var(--radius-lg)', border: '1px solid var(--color-gray-200)' }}>
            <ShoppingCart size={64} style={{ margin: '0 auto var(--spacing-lg)', opacity: 0.3, color: 'var(--color-gray-400)' }} />
            <p style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
              Aucune commande trouvée
            </p>
            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-500)' }}>
              Essayez de modifier vos filtres ou de revenir plus tard
            </p>
          </div>
        )}
      </div>

      {/* Drawer détails */}
      <OrderDrawer
        isOpen={drawerOpen}
        onClose={() => {
          setDrawerOpen(false);
          setSelectedCommandeId(null);
        }}
        commandeId={selectedCommandeId}
        onCancel={handleCancel}
        onAssignLivreur={handleAssignLivreur}
      />

      {/* Modal de confirmation d'annulation */}
      {showCancelModal && selectedCommande && (
        <ActionModal
          isOpen={true}
          onClose={() => {
            setShowCancelModal(false);
            setSelectedCommande(null);
          }}
          onConfirm={handleModalConfirm}
          title="Annuler la commande"
          message={`Êtes-vous sûr de vouloir annuler la commande #${selectedCommande.id} ?`}
          requireForce={selectedCommande.statut === 'LIVREE'}
          isLoading={cancelMutation.isPending}
          actionLabel="Annuler la commande"
          variant="danger"
        />
      )}
    </div>
  );
}

/**
 * ENDPOINTS MANQUANTS / À AJOUTER :
 *
 * 1. GET /api/admin/commandes/stats?range=today|7d|30d
 *    - Retour attendu: {
 *        kpis: {
 *          commandesDuJour: number,
 *          caDuJour: number,
 *          enCours: number,
 *          annuleesDuJour: number,
 *          commandesTotales: number,
 *          caTotal: number
 *        },
 *        series: [
 *          { date: '2024-01-01', count: 45, ca: 125000 },
 *          { date: '2024-01-02', count: 52, ca: 145000 },
 *          ...
 *        ],
 *        byStatus: {
 *          EN_COURS: number,
 *          LIVREE: number,
 *          ANNULEE: number
 *        }
 *      }
 *    - Objectif: Alimenter les KPIs du bandeau et le graphique de la semaine
 *
 * 2. GET /api/admin/commandes/{id} (amélioration)
 *    - Actuellement retourne la commande avec sousCommandes
 *    - Amélioration souhaitée: inclure plus de détails sur la livraison
 *      * livreur assigné (nom, phone, vehicule)
 *      * pickup_points (liste des enseignes avec statuts ready/recovered)
 *      * timestamps détaillés (validatedAt, preparedAt, etc.)
 *    - Objectif: Enrichir l'onglet "Livraison" du drawer
 *
 * 3. GET /api/admin/commandes/{id}/audit
 *    - Retour attendu: Array<{
 *        id: number,
 *        timestamp: string,
 *        event: string,
 *        actor: { id: number, name: string, role: string },
 *        metadata: Record<string, any>
 *      }>
 *    - Objectif: Alimenter l'onglet "Journal" avec l'historique complet
 *    - Événements types: creation, payment, validation, preparation, pickup, delivery, cancellation
 *
 * 4. POST /api/admin/livraisons/{id}/assign-livreur
 *    - Body: { livreurId: number, motif: string }
 *    - Retour: AdminActionResponse
 *    - Objectif: Permettre l'assignation/réassignation d'un livreur depuis la page commandes
 *
 * 5. GET /api/admin/livreurs?isAvailable=true (optionnel)
 *    - Retour: PaginatedResponse<Livreur> avec { id, fullName, phone, vehicule, isAvailable }
 *    - Objectif: Alimenter un select/autocomplete pour l'assignation de livreur
 *
 * 6. GET /api/admin/livraisons/{id} (amélioration)
 *    - Ajouter les détails du livreur assigné
 *    - Ajouter la liste des pickup_points avec statuts
 *    - Objectif: Vue complète de la mission de livraison
 *
 * NOTE: Les endpoints actuellement utilisés :
 * - GET /api/admin/commandes (liste paginée avec filtres)
 * - GET /api/admin/commandes/{id} (détail avec sousCommandes)
 * - PATCH /api/admin/commandes/{id}/cancel (annulation avec motif + force)
 */
