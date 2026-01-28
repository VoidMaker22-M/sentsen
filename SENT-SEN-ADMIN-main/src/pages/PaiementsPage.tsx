/**
 * Page : Centre de contrôle financier SENT SEN
 * KPIs + Graphiques + Tabs (Transactions / Payouts / Ledger / Cash Deposits)
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminPaiementsApi } from '@/api/admin.api';
import { Paiement, PaiementListFilters, AdminActionRequest, AdminRefundRequest } from '@/types';
import { Badge } from '@/components/Badge';
import { Button } from '@/components/Button';
import { SearchInput } from '@/components/SearchInput';
import { Select } from '@/components/Select';
import { Input } from '@/components/Input';
import { Card } from '@/components/Card';
import { Tabs } from '@/components/Tabs';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { ErrorDisplay } from '@/components/ErrorDisplay';
import { ActionModal } from '@/components/ActionModal';
import { SegmentedControl, SegmentedOption } from '@/components/SegmentedControl';
import {
  TrendingUp,
  DollarSign,
  Wallet,
  RefreshCw,
  Coins,
  Banknote,
  BarChart3,
  AlertCircle,
  Package,
  Clock,
  Eye,
  Ban,
  Check,
} from 'lucide-react';
import { format } from 'date-fns';
import { fr } from 'date-fns/locale';

// Types pour les nouveaux endpoints (à créer côté backend)
interface FinanceOverview {
  gmv: number; // Gross Merchandise Value
  platformRevenue: number;
  deliveryFees: number;
  refunded: number;
  availableToPay: number;
  cashPendingDeposits: number;
  chartData: {
    date: string;
    revenue: number;
    refunds: number;
  }[];
}

interface Payout {
  id: number;
  partnerId: number;
  partnerName: string;
  amount: number;
  status: 'PENDING' | 'SENT' | 'COMPLETED' | 'FAILED';
  createdAt: string;
  sentAt?: string;
  partnerType?: 'ENSEIGNE' | 'LIVREUR'; // Type de partenaire
}

interface LedgerEntry {
  id: number;
  userId: number;
  userName: string;
  commandeId: number;
  amount: number;
  status: 'PENDING' | 'AVAILABLE' | 'BLOCKED' | 'PAID';
  type: 'CREDIT' | 'DEBIT';
  createdAt: string;
  partnerType?: 'ENSEIGNE' | 'LIVREUR'; // Type de partenaire
  missionsSuspended?: boolean; // Si livreur bloqué missions
}

interface CashDeposit {
  id: number;
  commandeId: number;
  livreurId: number;
  livreurName: string;
  amount: number;
  age: number; // en heures
  status: 'PENDING' | 'CONFIRMED';
  createdAt: string;
}

const periodOptions: SegmentedOption[] = [
  { value: '7d', label: '7 jours' },
  { value: '30d', label: '30 jours' },
  { value: 'custom', label: 'Personnalisé' },
];

const partnerTypeOptions: SegmentedOption[] = [
  { value: 'all', label: 'Tous' },
  { value: 'ENSEIGNE', label: 'Enseignes' },
  { value: 'LIVREUR', label: 'Livreurs' },
];

export function PaiementsPage() {
  const queryClient = useQueryClient();
  const [activeTab, setActiveTab] = useState('transactions');
  const [selectedPeriod, setSelectedPeriod] = useState('7d');
  const [customDateFrom, setCustomDateFrom] = useState('');
  const [customDateTo, setCustomDateTo] = useState('');
  const [showCustomDates, setShowCustomDates] = useState(false);

  // Payouts filter
  const [partnerTypeFilter, setPartnerTypeFilter] = useState<string>('all');

  // Ledger filter
  const [ledgerPartnerTypeFilter, setLedgerPartnerTypeFilter] = useState<string>('all');

  // Transactions filters
  const [page, setPage] = useState(1);
  const limit = 15;
  const [transactionFilters, setTransactionFilters] = useState<PaiementListFilters>({});
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedPaiement, setSelectedPaiement] = useState<Paiement | null>(null);
  const [modalAction, setModalAction] = useState<'mark-disputed' | 'refund-request' | null>(null);
  const [refundAmount, setRefundAmount] = useState('');

  // Finance overview (KPIs + charts)
  const { data: overview, isLoading: overviewLoading } = useQuery({
    queryKey: ['finance-overview', selectedPeriod, customDateFrom, customDateTo],
    queryFn: async () => {
      // ENDPOINT MANQUANT: GET /api/admin/finance/overview?from&to
      // Retourner mock data pour l'instant
      await new Promise((resolve) => setTimeout(resolve, 500));
      return {
        gmv: 15420000,
        platformRevenue: 1542000,
        deliveryFees: 462600,
        refunded: 125000,
        availableToPay: 890000,
        cashPendingDeposits: 45000,
        chartData: Array.from({ length: 7 }, (_, i) => ({
          date: new Date(Date.now() - (6 - i) * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
          revenue: Math.floor(Math.random() * 500000) + 1000000,
          refunds: Math.floor(Math.random() * 50000),
        })),
      } as FinanceOverview;
    },
  });

  // Transactions list
  const { data: transactionsData, isLoading: transactionsLoading, error: transactionsError } = useQuery({
    queryKey: ['paiements', page, limit, transactionFilters],
    queryFn: () => adminPaiementsApi.list({ ...transactionFilters, page, limit }).then((res) => res.data),
  });

  // Payouts (mock)
  const { data: payoutsData, isLoading: payoutsLoading } = useQuery({
    queryKey: ['payouts'],
    queryFn: async () => {
      // ENDPOINT MANQUANT: GET /api/admin/payouts?status&period&partnerType
      // NOTE: Si l'API ne renvoie pas partnerType, fallback sur partner.type ou partner.roles
      await new Promise((resolve) => setTimeout(resolve, 500));
      return [
        { id: 1, partnerId: 101, partnerName: 'Restaurant Le Gourmet', amount: 125000, status: 'PENDING', createdAt: new Date().toISOString(), partnerType: 'ENSEIGNE' },
        { id: 2, partnerId: 102, partnerName: 'Boulangerie Moderne', amount: 89000, status: 'SENT', createdAt: new Date(Date.now() - 86400000).toISOString(), sentAt: new Date(Date.now() - 3600000).toISOString(), partnerType: 'ENSEIGNE' },
        { id: 3, partnerId: 201, partnerName: 'Mamadou Diallo', amount: 45000, status: 'COMPLETED', createdAt: new Date(Date.now() - 172800000).toISOString(), partnerType: 'LIVREUR' },
        { id: 4, partnerId: 202, partnerName: 'Fatou Sall', amount: 67000, status: 'PENDING', createdAt: new Date(Date.now() - 7200000).toISOString(), partnerType: 'LIVREUR' },
        { id: 5, partnerId: 103, partnerName: 'Pizzeria Bella', amount: 156000, status: 'SENT', createdAt: new Date(Date.now() - 259200000).toISOString(), partnerType: 'ENSEIGNE' },
      ] as Payout[];
    },
  });

  // Ledger (mock)
  const { data: ledgerData, isLoading: ledgerLoading } = useQuery({
    queryKey: ['ledger'],
    queryFn: async () => {
      // ENDPOINT MANQUANT: GET /api/admin/ledger?userId&status&from&to&partnerType
      // NOTE: Si l'API ne renvoie pas partnerType, fallback sur partner.type ou partner.roles
      await new Promise((resolve) => setTimeout(resolve, 500));
      return [
        { id: 1, userId: 101, userName: 'Restaurant Le Gourmet', commandeId: 5001, amount: 45000, status: 'AVAILABLE', type: 'CREDIT', createdAt: new Date().toISOString(), partnerType: 'ENSEIGNE' },
        { id: 2, userId: 102, userName: 'Boulangerie Moderne', commandeId: 5002, amount: 23000, status: 'BLOCKED', type: 'CREDIT', createdAt: new Date(Date.now() - 3600000).toISOString(), partnerType: 'ENSEIGNE' },
        { id: 3, userId: 201, userName: 'Mamadou Diallo', commandeId: 5003, amount: 12000, status: 'AVAILABLE', type: 'CREDIT', createdAt: new Date(Date.now() - 7200000).toISOString(), partnerType: 'LIVREUR', missionsSuspended: false },
        { id: 4, userId: 202, userName: 'Fatou Sall', commandeId: 5004, amount: 8500, status: 'BLOCKED', type: 'CREDIT', createdAt: new Date(Date.now() - 10800000).toISOString(), partnerType: 'LIVREUR', missionsSuspended: true },
        { id: 5, userId: 103, userName: 'Pizzeria Bella', commandeId: 5005, amount: 67000, status: 'PAID', type: 'CREDIT', createdAt: new Date(Date.now() - 86400000).toISOString(), partnerType: 'ENSEIGNE' },
      ] as LedgerEntry[];
    },
  });

  // Cash deposits (mock)
  const { data: cashDepositsData, isLoading: cashDepositsLoading } = useQuery({
    queryKey: ['cash-deposits'],
    queryFn: async () => {
      // ENDPOINT MANQUANT: GET /api/admin/cash-deposits?status&from&to
      await new Promise((resolve) => setTimeout(resolve, 500));
      return [
        { id: 1, commandeId: 5010, livreurId: 201, livreurName: 'Mamadou Diallo', amount: 15000, age: 4, status: 'PENDING', createdAt: new Date(Date.now() - 4 * 3600000).toISOString() },
        { id: 2, commandeId: 5011, livreurId: 202, livreurName: 'Fatou Sall', amount: 28000, age: 12, status: 'PENDING', createdAt: new Date(Date.now() - 12 * 3600000).toISOString() },
      ] as CashDeposit[];
    },
  });

  // Mutations
  const markDisputedMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminActionRequest }) =>
      adminPaiementsApi.markDisputed(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['paiements'] });
      setModalAction(null);
      setSelectedPaiement(null);
    },
  });

  const refundRequestMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: AdminRefundRequest }) =>
      adminPaiementsApi.requestRefund(id, data).then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['paiements'] });
      setModalAction(null);
      setSelectedPaiement(null);
      setRefundAmount('');
    },
  });

  const handleAction = (paiement: Paiement, action: 'mark-disputed' | 'refund-request') => {
    setSelectedPaiement(paiement);
    setModalAction(action);
  };

  const handleModalConfirm = async (motif: string) => {
    if (!selectedPaiement) return;

    if (modalAction === 'mark-disputed') {
      await markDisputedMutation.mutateAsync({ id: selectedPaiement.id, data: { motif } });
    } else if (modalAction === 'refund-request') {
      await refundRequestMutation.mutateAsync({
        id: selectedPaiement.id,
        data: {
          motif,
          amount: refundAmount ? Number(refundAmount) : undefined,
        },
      });
    }
  };

  const handlePeriodChange = (value: string) => {
    setSelectedPeriod(value);
    setShowCustomDates(value === 'custom');
  };

  const getStatusVariant = (statut: string): 'default' | 'success' | 'warning' | 'error' | 'info' => {
    if (statut === 'SUCCES' || statut === 'COMPLETED' || statut === 'CONFIRMED' || statut === 'AVAILABLE') return 'success';
    if (statut === 'ECHEC' || statut === 'FAILED' || statut === 'BLOCKED') return 'error';
    if (statut === 'EN_ATTENTE' || statut === 'PENDING') return 'warning';
    if (statut === 'SENT' || statut === 'INITIE') return 'info';
    return 'default';
  };

  if (transactionsError) {
    return <ErrorDisplay error={transactionsError} title="Erreur lors du chargement des paiements" />;
  }

  const kpiCards = [
    {
      icon: TrendingUp,
      label: 'GMV Total',
      value: `${(overview?.gmv || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-primary)',
    },
    {
      icon: DollarSign,
      label: 'Revenus plateforme',
      value: `${(overview?.platformRevenue || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-success)',
    },
    {
      icon: Wallet,
      label: 'Frais livraison',
      value: `${(overview?.deliveryFees || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-info)',
    },
    {
      icon: RefreshCw,
      label: 'Remboursé',
      value: `${(overview?.refunded || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-error)',
    },
    {
      icon: Coins,
      label: 'À verser partenaires',
      value: `${(overview?.availableToPay || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-warning)',
    },
    {
      icon: Banknote,
      label: 'Cash en attente',
      value: `${(overview?.cashPendingDeposits || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-gray-700)',
    },
  ];

  // Filtrage des payouts par type de partenaire (client-side)
  const filteredPayouts = payoutsData?.filter((payout) => {
    if (partnerTypeFilter === 'all') return true;
    // Si partnerType n'existe pas, on inclut dans "Tous" uniquement
    if (!payout.partnerType) return false;
    return payout.partnerType === partnerTypeFilter;
  }) || [];

  // Filtrage du ledger par type de partenaire (client-side)
  const filteredLedger = ledgerData?.filter((entry) => {
    if (ledgerPartnerTypeFilter === 'all') return true;
    // Si partnerType n'existe pas, on inclut dans "Tous" uniquement
    if (!entry.partnerType) return false;
    return entry.partnerType === ledgerPartnerTypeFilter;
  }) || [];

  const tabs = [
    {
      id: 'transactions',
      label: 'Transactions',
      content: (
        <div>
          {/* Filtres */}
          <div
            style={{
              backgroundColor: 'var(--color-white)',
              padding: 'var(--spacing-lg)',
              borderRadius: 'var(--radius-lg)',
              border: '1px solid var(--color-gray-200)',
              marginBottom: 'var(--spacing-lg)',
            }}
          >
            <div style={{ display: 'flex', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-md)', flexWrap: 'wrap' }}>
              <div style={{ flex: '1 1 300px' }}>
                <SearchInput
                  value={searchQuery}
                  onChange={setSearchQuery}
                  placeholder="Rechercher par référence, #commande..."
                  debounceMs={300}
                  size="md"
                  fullWidth
                />
              </div>
              <Select
                options={[
                  { value: '', label: 'Tous statuts' },
                  { value: 'INITIE', label: 'Initié' },
                  { value: 'EN_ATTENTE', label: 'En attente' },
                  { value: 'SUCCES', label: 'Succès' },
                  { value: 'ECHEC', label: 'Échec' },
                ]}
                value={transactionFilters.statut || ''}
                onChange={(e) => setTransactionFilters({ ...transactionFilters, statut: e.target.value as any || undefined })}
                selectSize="md"
              />
              <Select
                options={[
                  { value: '', label: 'Toutes méthodes' },
                  { value: 'OM', label: 'Orange Money' },
                  { value: 'WAVE', label: 'Wave' },
                  { value: 'FREE', label: 'Free Money' },
                  { value: 'CASH', label: 'Espèces' },
                ]}
                value={transactionFilters.methode || ''}
                onChange={(e) => setTransactionFilters({ ...transactionFilters, methode: e.target.value as any || undefined })}
                selectSize="md"
              />
            </div>
          </div>

          {/* Table */}
          {transactionsLoading ? (
            <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
              <LoadingSpinner />
            </div>
          ) : (
            <div style={{ backgroundColor: 'var(--color-white)', borderRadius: 'var(--radius-lg)', border: '1px solid var(--color-gray-200)', overflow: 'hidden' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead style={{ backgroundColor: 'var(--color-gray-50)', borderBottom: '2px solid var(--color-gray-200)' }}>
                  <tr>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>ID</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Commande</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600)' }}>Méthode</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Statut</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Référence</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Date</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {transactionsData?.items.map((paiement) => (
                    <tr key={paiement.id} style={{ borderBottom: '1px solid var(--color-gray-200)' }}>
                      <td style={{ padding: 'var(--spacing-md)' }}>#{paiement.id}</td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <span style={{ color: 'var(--color-primary)', fontWeight: '600' }}>#{paiement.commande.id}</span>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>{paiement.methode}</td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <Badge variant={getStatusVariant(paiement.statut)}>{paiement.statut}</Badge>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                        {paiement.reference}
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                        {format(new Date(paiement.updatedAt), 'd MMM yyyy', { locale: fr })}
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <div style={{ display: 'flex', gap: 'var(--spacing-xs)' }}>
                          <Button variant="secondary" size="sm">
                            <Eye size={14} style={{ marginRight: '4px' }} />
                            Voir
                          </Button>
                          {paiement.statut === 'SUCCES' ? (
                            <>
                              <Button variant="warning" size="sm" onClick={() => handleAction(paiement, 'mark-disputed')}>
                                Dispute
                              </Button>
                              <Button variant="danger" size="sm" onClick={() => handleAction(paiement, 'refund-request')}>
                                Rembourser
                              </Button>
                            </>
                          ) : null}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>

              {/* Pagination */}
              {transactionsData && transactionsData.total > limit ? (
                <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: 'var(--spacing-md)', padding: 'var(--spacing-lg)', borderTop: '1px solid var(--color-gray-200)' }}>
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
                    Page {page} sur {Math.ceil(transactionsData.total / limit)}
                  </span>
                  <button
                    onClick={() => setPage(page + 1)}
                    disabled={page >= Math.ceil(transactionsData.total / limit)}
                    style={{
                      padding: 'var(--spacing-sm) var(--spacing-md)',
                      border: '1px solid var(--color-gray-300)',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: 'var(--color-white)',
                      cursor: page >= Math.ceil(transactionsData.total / limit) ? 'not-allowed' : 'pointer',
                      opacity: page >= Math.ceil(transactionsData.total / limit) ? 0.5 : 1,
                    }}
                  >
                    Suivant
                  </button>
                </div>
              ) : null}
            </div>
          )}
        </div>
      ),
    },
    {
      id: 'payouts',
      label: 'Payouts',
      content: (
        <div>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--spacing-lg)' }}>
            <div>
              <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                Versements partenaires
              </h3>
              <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', margin: 0 }}>
                {filteredPayouts.length} payout{filteredPayouts.length > 1 ? 's' : ''}
              </p>
            </div>
            <Button variant="primary" disabled>
              <Coins size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
              Préparer batch
            </Button>
          </div>

          {/* Filtre type de partenaire */}
          <div
            style={{
              backgroundColor: 'var(--color-white)',
              padding: 'var(--spacing-lg)',
              borderRadius: 'var(--radius-lg)',
              border: '1px solid var(--color-gray-200)',
              marginBottom: 'var(--spacing-lg)',
            }}
          >
            <div style={{ marginBottom: 'var(--spacing-xs)' }}>
              <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                Type de partenaire
              </span>
            </div>
            <SegmentedControl
              options={partnerTypeOptions}
              value={partnerTypeFilter}
              onChange={setPartnerTypeFilter}
            />
          </div>

          {payoutsLoading ? (
            <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
              <LoadingSpinner />
            </div>
          ) : filteredPayouts.length === 0 ? (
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
              <p style={{ fontSize: 'var(--font-size-base)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                Aucun payout trouvé
              </p>
              <p style={{ fontSize: 'var(--font-size-sm)' }}>
                {partnerTypeFilter !== 'all'
                  ? `Aucun versement pour les ${partnerTypeFilter === 'ENSEIGNE' ? 'enseignes' : 'livreurs'}`
                  : 'Aucun versement en attente'}
              </p>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
              {filteredPayouts.map((payout) => (
                <div
                  key={payout.id}
                  style={{
                    backgroundColor: 'var(--color-white)',
                    padding: 'var(--spacing-lg)',
                    borderRadius: 'var(--radius-lg)',
                    border: '1px solid var(--color-gray-200)',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'start', marginBottom: 'var(--spacing-sm)' }}>
                    <div style={{ flex: 1 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginBottom: 'var(--spacing-xs)' }}>
                        <span style={{ fontWeight: '600' }}>{payout.partnerName}</span>
                        {payout.partnerType && (
                          <Badge variant={payout.partnerType === 'ENSEIGNE' ? 'info' : 'default'}>
                            {payout.partnerType === 'ENSEIGNE' ? 'Enseigne' : 'Livreur'}
                          </Badge>
                        )}
                      </div>
                      <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                        Partenaire #{payout.partnerId} • Payout #{payout.id}
                      </div>
                    </div>
                    <Badge variant={getStatusVariant(payout.status)}>{payout.status}</Badge>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <div style={{ fontSize: 'var(--font-size-lg)', fontWeight: '700', color: 'var(--color-primary)' }}>
                      {payout.amount.toLocaleString('fr-FR')} FCFA
                    </div>
                    <div style={{ display: 'flex', gap: 'var(--spacing-sm)' }}>
                      <Button variant="secondary" size="sm" disabled>
                        <Eye size={14} style={{ marginRight: '4px' }} />
                        Détails
                      </Button>
                      {payout.status === 'PENDING' ? (
                        <Button variant="primary" size="sm" disabled>
                          Envoyer
                        </Button>
                      ) : null}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}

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
            <strong>Endpoints à ajouter:</strong>
            <br />
            • GET /api/admin/payouts?status&period&partnerType (ENSEIGNE|LIVREUR)
            <br />
            • POST /api/admin/payouts/prepare, POST /api/admin/payouts/{'{id}'}/send
            <br />
            <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginTop: 'var(--spacing-xs)', display: 'inline-block' }}>
              Note: Si partnerType manquant dans API, fallback sur partner.type ou partner.roles
            </span>
          </div>
        </div>
      ),
    },
    {
      id: 'ledger',
      label: 'Ledger',
      content: (
        <div>
          <div style={{ marginBottom: 'var(--spacing-lg)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <div>
                <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                  Écritures comptables partenaires
                </h3>
                <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', margin: 0 }}>
                  {filteredLedger.length} écriture{filteredLedger.length > 1 ? 's' : ''}
                </p>
              </div>
            </div>
          </div>

          {/* Filtre type de partenaire */}
          <div
            style={{
              backgroundColor: 'var(--color-white)',
              padding: 'var(--spacing-lg)',
              borderRadius: 'var(--radius-lg)',
              border: '1px solid var(--color-gray-200)',
              marginBottom: 'var(--spacing-lg)',
            }}
          >
            <div style={{ marginBottom: 'var(--spacing-xs)' }}>
              <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                Type de partenaire
              </span>
            </div>
            <SegmentedControl
              options={partnerTypeOptions}
              value={ledgerPartnerTypeFilter}
              onChange={setLedgerPartnerTypeFilter}
            />
          </div>

          {ledgerLoading ? (
            <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
              <LoadingSpinner />
            </div>
          ) : filteredLedger.length === 0 ? (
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
              <p style={{ fontSize: 'var(--font-size-base)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                Aucune écriture trouvée
              </p>
              <p style={{ fontSize: 'var(--font-size-sm)' }}>
                {ledgerPartnerTypeFilter !== 'all'
                  ? `Aucune écriture pour les ${ledgerPartnerTypeFilter === 'ENSEIGNE' ? 'enseignes' : 'livreurs'}`
                  : 'Aucune écriture comptable'}
              </p>
            </div>
          ) : (
            <div style={{ backgroundColor: 'var(--color-white)', borderRadius: 'var(--radius-lg)', border: '1px solid var(--color-gray-200)', overflow: 'hidden' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead style={{ backgroundColor: 'var(--color-gray-50)', borderBottom: '2px solid var(--color-gray-200)' }}>
                  <tr>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Partenaire</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Commande</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Montant</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Type</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Statut</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Date</th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600' }}>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {filteredLedger.map((entry) => (
                    <tr key={entry.id} style={{ borderBottom: '1px solid var(--color-gray-200)' }}>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                          <div>
                            <div style={{ fontWeight: '600' }}>{entry.userName}</div>
                            <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                              ID: {entry.userId}
                            </div>
                          </div>
                          {entry.partnerType && (
                            <div style={{ marginLeft: 'var(--spacing-xs)' }}>
                              <Badge variant={entry.partnerType === 'ENSEIGNE' ? 'info' : 'default'}>
                                {entry.partnerType === 'ENSEIGNE' ? 'Enseigne' : 'Livreur'}
                              </Badge>
                            </div>
                          )}
                        </div>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <span style={{ color: 'var(--color-primary)', fontWeight: '600' }}>#{entry.commandeId}</span>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontWeight: '600' }}>
                        {entry.amount.toLocaleString('fr-FR')} FCFA
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <Badge variant={entry.type === 'CREDIT' ? 'success' : 'error'}>{entry.type}</Badge>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <Badge variant={getStatusVariant(entry.status)}>{entry.status}</Badge>
                      </td>
                      <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                        {format(new Date(entry.createdAt), 'd MMM yyyy', { locale: fr })}
                      </td>
                      <td style={{ padding: 'var(--spacing-md)' }}>
                        <div style={{ display: 'flex', gap: 'var(--spacing-xs)', flexWrap: 'wrap' }}>
                          {/* Action blocage versement (tous partenaires) */}
                          {entry.status === 'AVAILABLE' ? (
                            <Button variant="danger" size="sm" disabled title="Endpoint requis: POST /api/admin/ledger/{entryId}/block">
                              <Ban size={14} style={{ marginRight: '4px' }} />
                              Bloquer
                            </Button>
                          ) : entry.status === 'BLOCKED' ? (
                            <Button variant="success" size="sm" disabled title="Endpoint requis: POST /api/admin/ledger/{entryId}/unblock">
                              <Check size={14} style={{ marginRight: '4px' }} />
                              Débloquer
                            </Button>
                          ) : null}

                          {/* Action blocage missions (livreurs uniquement) */}
                          {entry.partnerType === 'LIVREUR' && entry.status !== 'PAID' && (
                            entry.missionsSuspended ? (
                              <Button variant="success" size="sm" disabled title="Endpoint requis: POST /api/admin/livreurs/{userId}/unsuspend">
                                <Check size={14} style={{ marginRight: '4px' }} />
                                Activer missions
                              </Button>
                            ) : (
                              <Button variant="warning" size="sm" disabled title="Endpoint requis: POST /api/admin/livreurs/{userId}/suspend">
                                <Ban size={14} style={{ marginRight: '4px' }} />
                                Bloquer missions
                              </Button>
                            )
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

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
            <strong>Endpoints à ajouter:</strong>
            <br />
            • GET /api/admin/ledger?userId&status&from&to&partnerType (ENSEIGNE|LIVREUR)
            <br />
            • POST /api/admin/ledger/{'{entryId}'}/block (bloquer versement)
            <br />
            • POST /api/admin/ledger/{'{entryId}'}/unblock (débloquer versement)
            <br />
            • POST /api/admin/livreurs/{'{userId}'}/suspend (bloquer missions livreur)
            <br />
            • POST /api/admin/livreurs/{'{userId}'}/unsuspend (réactiver missions livreur)
            <br />
            <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginTop: 'var(--spacing-xs)', display: 'inline-block' }}>
              Note: Si partnerType manquant dans API, fallback sur partner.type ou partner.roles
            </span>
          </div>
        </div>
      ),
    },
    {
      id: 'cash',
      label: 'Cash Deposits',
      content: (
        <div>
          <div style={{ marginBottom: 'var(--spacing-lg)' }}>
            <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', marginBottom: 'var(--spacing-sm)' }}>
              Dépôts cash en attente
            </h3>
            <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
              Commandes cash dont le livreur doit déposer l'argent
            </p>
          </div>

          {cashDepositsLoading ? (
            <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
              <LoadingSpinner />
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
              {cashDepositsData?.map((deposit) => (
                <div
                  key={deposit.id}
                  style={{
                    backgroundColor: 'var(--color-white)',
                    padding: 'var(--spacing-lg)',
                    borderRadius: 'var(--radius-lg)',
                    border: `2px solid ${deposit.age > 24 ? 'var(--color-error)' : 'var(--color-warning)'}`,
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'start', marginBottom: 'var(--spacing-md)' }}>
                    <div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xs)' }}>
                        <Package size={18} style={{ color: 'var(--color-primary)' }} />
                        <span style={{ fontWeight: '600' }}>Commande #{deposit.commandeId}</span>
                      </div>
                      <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                        Livreur: {deposit.livreurName} (#{deposit.livreurId})
                      </div>
                    </div>
                    <div style={{ textAlign: 'right' }}>
                      <div style={{ fontSize: 'var(--font-size-lg)', fontWeight: '700', color: 'var(--color-primary)' }}>
                        {deposit.amount.toLocaleString('fr-FR')} FCFA
                      </div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', fontSize: 'var(--font-size-sm)', color: deposit.age > 24 ? 'var(--color-error)' : 'var(--color-warning)' }}>
                        <Clock size={14} />
                        {deposit.age}h
                      </div>
                    </div>
                  </div>
                  <div style={{ display: 'flex', gap: 'var(--spacing-sm)' }}>
                    <Button variant="secondary" size="sm" disabled style={{ flex: 1 }}>
                      <Eye size={14} style={{ marginRight: '4px' }} />
                      Voir commande
                    </Button>
                    <Button variant="danger" size="sm" disabled style={{ flex: 1 }}>
                      <Ban size={14} style={{ marginRight: '4px' }} />
                      Bloquer livreur
                    </Button>
                    <Button variant="success" size="sm" disabled style={{ flex: 1 }}>
                      <Check size={14} style={{ marginRight: '4px' }} />
                      Confirmer dépôt
                    </Button>
                  </div>
                </div>
              ))}
            </div>
          )}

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
            <strong>Endpoints à ajouter:</strong> GET /api/admin/cash-deposits, POST /api/admin/cash-deposits/{'{id}'}/confirm, POST /api/admin/cash-deposits/{'{id}'}/block-livreur
          </div>
        </div>
      ),
    },
  ];

  return (
    <div style={{ padding: 'var(--spacing-xl)', backgroundColor: 'var(--color-gray-50)', minHeight: '100vh' }}>
      {/* HEADER */}
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <h1 style={{ fontSize: 'var(--font-size-2xl)', fontWeight: '700', marginBottom: 'var(--spacing-xs)' }}>
          Paiements & Finance
        </h1>
        <p style={{ fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)' }}>
          Centre de contrôle financier - Vue d'ensemble et gestion
        </p>
      </div>

      {/* PÉRIODE SELECTOR */}
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <div style={{ marginBottom: 'var(--spacing-md)' }}>
          <SegmentedControl options={periodOptions} value={selectedPeriod} onChange={handlePeriodChange} />
        </div>
        {showCustomDates ? (
          <div style={{ display: 'flex', gap: 'var(--spacing-md)' }}>
            <Input
              type="date"
              value={customDateFrom}
              onChange={(e) => setCustomDateFrom(e.target.value)}
              label="Date début"
            />
            <Input
              type="date"
              value={customDateTo}
              onChange={(e) => setCustomDateTo(e.target.value)}
              label="Date fin"
            />
          </div>
        ) : null}
      </div>

      {/* KPI CARDS */}
      {overviewLoading ? (
        <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
          <LoadingSpinner />
        </div>
      ) : (
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
            gap: 'var(--spacing-md)',
            marginBottom: 'var(--spacing-xl)',
          }}
        >
          {kpiCards.map((kpi, index) => {
            const Icon = kpi.icon;
            return (
              <div
                key={index}
                style={{
                  backgroundColor: 'var(--color-white)',
                  padding: 'var(--spacing-lg)',
                  borderRadius: 'var(--radius-lg)',
                  border: '1px solid var(--color-gray-200)',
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
                  <div
                    style={{
                      width: '40px',
                      height: '40px',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: `${kpi.color}15`,
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                    }}
                  >
                    <Icon size={20} style={{ color: kpi.color }} />
                  </div>
                </div>
                <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: 'var(--spacing-xs)' }}>
                  {kpi.label}
                </div>
                <div style={{ fontSize: 'var(--font-size-lg)', fontWeight: '700', color: kpi.color }}>
                  {kpi.value}
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* GRAPHIQUES */}
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <Card title="Évolution sur la période">
          <div
            style={{
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              justifyContent: 'center',
              padding: 'var(--spacing-xl)',
              minHeight: '250px',
              backgroundColor: 'var(--color-gray-50)',
              borderRadius: 'var(--radius-md)',
            }}
          >
            <BarChart3 size={48} style={{ color: 'var(--color-gray-400)', marginBottom: 'var(--spacing-md)' }} />
            <p style={{ fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)', marginBottom: 'var(--spacing-sm)' }}>
              Graphiques encaissements / remboursements
            </p>
            <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-500)' }}>
              Intégration Chart.js ou Recharts à venir
            </p>
          </div>
        </Card>
      </div>

      {/* Notice endpoint overview */}
      <div
        style={{
          marginBottom: 'var(--spacing-xl)',
          padding: 'var(--spacing-md)',
          backgroundColor: 'var(--color-info-light)',
          border: '1px solid var(--color-info)',
          borderRadius: 'var(--radius-md)',
          fontSize: 'var(--font-size-sm)',
        }}
      >
        <AlertCircle size={16} style={{ display: 'inline', marginRight: 'var(--spacing-xs)' }} />
        <strong>Données mock</strong> - KPIs et graphiques nécessitent: <strong>GET /api/admin/finance/overview?from=...&to=...</strong>
      </div>

      {/* TABS */}
      <Tabs tabs={tabs} activeTab={activeTab} onChange={setActiveTab} />

      {/* MODAL ACTIONS */}
      {modalAction && selectedPaiement ? (
        <ActionModal
          isOpen={true}
          onClose={() => {
            setModalAction(null);
            setSelectedPaiement(null);
            setRefundAmount('');
          }}
          onConfirm={handleModalConfirm}
          title={modalAction === 'mark-disputed' ? 'Marquer comme disputé' : 'Demander un remboursement'}
          message={
            modalAction === 'mark-disputed'
              ? `Marquer le paiement #${selectedPaiement.id} comme disputé ?`
              : `Demander un remboursement pour le paiement #${selectedPaiement.id} ?`
          }
          isLoading={markDisputedMutation.isPending || refundRequestMutation.isPending}
          actionLabel={modalAction === 'mark-disputed' ? 'Marquer comme disputé' : 'Demander le remboursement'}
        >
          {modalAction === 'refund-request' ? (
            <div style={{ marginBottom: 'var(--spacing-md)' }}>
              <Input
                type="number"
                value={refundAmount}
                onChange={(e) => setRefundAmount(e.target.value)}
                label="Montant du remboursement (optionnel)"
                placeholder="Laisser vide pour le montant total"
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
 * ENDPOINTS MANQUANTS / RECOMMANDÉS
 * ============================================================================
 *
 * 1. GET /api/admin/finance/overview?from=YYYY-MM-DD&to=YYYY-MM-DD
 *    Retour: {
 *      gmv: number,
 *      platformRevenue: number,
 *      deliveryFees: number,
 *      refunded: number,
 *      availableToPay: number,
 *      cashPendingDeposits: number,
 *      chartData: Array<{ date: string, revenue: number, refunds: number }>
 *    }
 *    Objectif: KPIs + données graphiques pour la période sélectionnée
 *
 * 2. GET /api/admin/payouts?status=PENDING|SENT|COMPLETED|FAILED&period=7d|30d
 *    Retour: Array<{
 *      id: number,
 *      partnerId: number,
 *      partnerName: string,
 *      amount: number,
 *      status: string,
 *      createdAt: string,
 *      sentAt?: string
 *    }>
 *    Objectif: Liste des versements partenaires par batch
 *
 * 3. POST /api/admin/payouts/prepare
 *    Body: { partnerIds?: number[], excludeBlocked: boolean }
 *    Retour: { payoutId: number, totalAmount: number, partnersCount: number }
 *    Objectif: Préparer un batch de payout (calcul automatique sur ledger AVAILABLE)
 *
 * 4. POST /api/admin/payouts/{id}/send
 *    Body: { motif: string }
 *    Retour: { success: boolean, transactionRef: string }
 *    Objectif: Envoyer le payout via PayTech
 *
 * 5. GET /api/admin/ledger?userId=...&status=AVAILABLE|BLOCKED|PAID&from=...&to=...
 *    Retour: Array<{
 *      id: number,
 *      userId: number,
 *      userName: string,
 *      commandeId: number,
 *      amount: number,
 *      status: string,
 *      type: 'CREDIT' | 'DEBIT',
 *      createdAt: string
 *    }>
 *    Objectif: Liste des écritures ledger avec filtrage
 *
 * 6. POST /api/admin/ledger/{entryId}/block
 *    Body: { motif: string }
 *    Retour: { success: boolean }
 *    Objectif: Bloquer une écriture AVAILABLE (empêche payout)
 *
 * 7. POST /api/admin/ledger/{entryId}/unblock
 *    Body: { motif: string }
 *    Retour: { success: boolean }
 *    Objectif: Débloquer une écriture BLOCKED
 *
 * 8. GET /api/admin/cash-deposits?status=PENDING|CONFIRMED&from=...&to=...
 *    Retour: Array<{
 *      id: number,
 *      commandeId: number,
 *      livreurId: number,
 *      livreurName: string,
 *      amount: number,
 *      age: number, // heures
 *      status: string,
 *      createdAt: string
 *    }>
 *    Objectif: Suivi des dépôts cash en attente
 *
 * 9. POST /api/admin/cash-deposits/{id}/confirm
 *    Body: { motif: string, depositRef?: string }
 *    Retour: { success: boolean }
 *    Objectif: Marquer cash déposé (libère ledger entry)
 *
 * 10. POST /api/admin/cash-deposits/{id}/block-livreur
 *     Body: { motif: string }
 *     Retour: { success: boolean }
 *     Objectif: Bloquer payout livreur si problème dépôt
 *
 * 11. GET /api/admin/paiements/{id} (amélioration)
 *     Ajouter: transaction_ref PayTech, metadata PayTech, historique statuts
 *
 * 12. Intégration graphiques:
 *     Ajouter Chart.js ou Recharts pour visualiser les données chartData
 *
 * ============================================================================
 */
