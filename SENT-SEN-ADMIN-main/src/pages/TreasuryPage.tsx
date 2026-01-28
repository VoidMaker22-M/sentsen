/**
 * Page : Trésorerie SENT SEN
 * Vue d'ensemble des entrées/sorties/net + alertes et risques
 */

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Card } from '@/components/Card';
import { Badge } from '@/components/Badge';
import { Button } from '@/components/Button';
import { Input } from '@/components/Input';
import { SegmentedControl, SegmentedOption } from '@/components/SegmentedControl';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import {
  TrendingUp,
  TrendingDown,
  Activity,
  Wallet,
  Lock,
  Banknote,
  BarChart3,
  Clock,
  XCircle,
  Ban,
  ArrowRight,
  AlertCircle,
} from 'lucide-react';
import { useNavigate } from 'react-router-dom';

// Types pour l'endpoint à créer
interface TreasuryOverview {
  inflows: number; // Entrées totales
  outflows: number; // Sorties totales
  net: number; // Net = inflows - outflows
  availableToPay: number; // Ledger AVAILABLE
  blocked: number; // Ledger BLOCKED
  cashPending: number; // Cash deposits PENDING
  chartData: {
    date: string;
    inflows: number;
    outflows: number;
    net: number;
  }[];
  alerts: {
    cashDepositsOverdue: number; // Nombre de dépôts en retard
    payoutsFailed: number; // Nombre de payouts échoués
    ledgerBlocked: number; // Nombre d'écritures bloquées
  };
}

const periodOptions: SegmentedOption[] = [
  { value: '7d', label: '7 jours' },
  { value: '30d', label: '30 jours' },
  { value: 'custom', label: 'Personnalisé' },
];

export function TreasuryPage() {
  const navigate = useNavigate();
  const [selectedPeriod, setSelectedPeriod] = useState('7d');
  const [customDateFrom, setCustomDateFrom] = useState('');
  const [customDateTo, setCustomDateTo] = useState('');
  const [showCustomDates, setShowCustomDates] = useState(false);

  // Treasury overview
  const { data: overview, isLoading } = useQuery({
    queryKey: ['treasury-overview', selectedPeriod, customDateFrom, customDateTo],
    queryFn: async () => {
      // ENDPOINT MANQUANT: GET /api/admin/treasury/overview?from&to
      // Retourner mock data pour l'instant
      await new Promise((resolve) => setTimeout(resolve, 500));
      return {
        inflows: 18540000,
        outflows: 16890000,
        net: 1650000,
        availableToPay: 890000,
        blocked: 125000,
        cashPending: 45000,
        chartData: Array.from({ length: 7 }, (_, i) => ({
          date: new Date(Date.now() - (6 - i) * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
          inflows: Math.floor(Math.random() * 1000000) + 2000000,
          outflows: Math.floor(Math.random() * 800000) + 1500000,
          net: Math.floor(Math.random() * 500000) - 100000,
        })),
        alerts: {
          cashDepositsOverdue: 3,
          payoutsFailed: 1,
          ledgerBlocked: 5,
        },
      } as TreasuryOverview;
    },
  });

  const handlePeriodChange = (value: string) => {
    setSelectedPeriod(value);
    setShowCustomDates(value === 'custom');
  };

  const kpiCards = [
    {
      icon: TrendingUp,
      label: 'Entrées (Inflows)',
      value: `${(overview?.inflows || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-success)',
      description: 'Paiements clients reçus',
    },
    {
      icon: TrendingDown,
      label: 'Sorties (Outflows)',
      value: `${(overview?.outflows || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-error)',
      description: 'Payouts + remboursements',
    },
    {
      icon: Activity,
      label: 'Net',
      value: `${(overview?.net || 0).toLocaleString('fr-FR')} FCFA`,
      color: (overview?.net || 0) >= 0 ? 'var(--color-success)' : 'var(--color-error)',
      description: 'Entrées - Sorties',
    },
    {
      icon: Wallet,
      label: 'À payer',
      value: `${(overview?.availableToPay || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-warning)',
      description: 'Ledger AVAILABLE',
    },
    {
      icon: Lock,
      label: 'Bloqué',
      value: `${(overview?.blocked || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-gray-700)',
      description: 'Ledger BLOCKED',
    },
    {
      icon: Banknote,
      label: 'Cash en attente',
      value: `${(overview?.cashPending || 0).toLocaleString('fr-FR')} FCFA`,
      color: 'var(--color-info)',
      description: 'Cash deposits PENDING',
    },
  ];

  const alerts = [
    {
      type: 'warning',
      icon: Clock,
      label: 'Dépôts cash en retard',
      count: overview?.alerts.cashDepositsOverdue || 0,
      action: () => navigate('/paiements?tab=cash'),
    },
    {
      type: 'error',
      icon: XCircle,
      label: 'Payouts échoués',
      count: overview?.alerts.payoutsFailed || 0,
      action: () => navigate('/paiements?tab=payouts'),
    },
    {
      type: 'warning',
      icon: Ban,
      label: 'Écritures bloquées',
      count: overview?.alerts.ledgerBlocked || 0,
      action: () => navigate('/paiements?tab=ledger'),
    },
  ];

  const shortcuts = [
    {
      label: 'Transactions',
      description: 'Voir toutes les transactions',
      action: () => navigate('/paiements?tab=transactions'),
    },
    {
      label: 'Payouts',
      description: 'Gérer les versements partenaires',
      action: () => navigate('/paiements?tab=payouts'),
    },
    {
      label: 'Ledger',
      description: 'Écritures comptables',
      action: () => navigate('/paiements?tab=ledger'),
    },
    {
      label: 'Cash Deposits',
      description: 'Dépôts cash en attente',
      action: () => navigate('/paiements?tab=cash'),
    },
  ];

  return (
    <div style={{ padding: 'var(--spacing-xl)', backgroundColor: 'var(--color-gray-50)', minHeight: '100vh' }}>
      {/* HEADER */}
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <h1 style={{ fontSize: 'var(--font-size-2xl)', fontWeight: '700', marginBottom: 'var(--spacing-xs)' }}>
          Trésorerie
        </h1>
        <p style={{ fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)' }}>
          Entrées / Sorties / Net et gestion des risques
        </p>
      </div>

      {/* PÉRIODE SELECTOR */}
      <div style={{ marginBottom: 'var(--spacing-xl)' }}>
        <div style={{ marginBottom: 'var(--spacing-md)' }}>
          <SegmentedControl options={periodOptions} value={selectedPeriod} onChange={handlePeriodChange} />
        </div>
        {showCustomDates ? (
          <div style={{ display: 'flex', gap: 'var(--spacing-md)', maxWidth: '600px' }}>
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
      {isLoading ? (
        <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
          <LoadingSpinner />
        </div>
      ) : (
        <>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))',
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
                  <div
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'space-between',
                      marginBottom: 'var(--spacing-sm)',
                    }}
                  >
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
                  <div
                    style={{
                      fontSize: 'var(--font-size-xs)',
                      color: 'var(--color-gray-600)',
                      marginBottom: 'var(--spacing-xs)',
                    }}
                  >
                    {kpi.label}
                  </div>
                  <div style={{ fontSize: 'var(--font-size-lg)', fontWeight: '700', color: kpi.color, marginBottom: 'var(--spacing-xs)' }}>
                    {kpi.value}
                  </div>
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                    {kpi.description}
                  </div>
                </div>
              );
            })}
          </div>

          {/* GRAPHIQUES */}
          <div style={{ marginBottom: 'var(--spacing-xl)' }}>
            <Card title="Évolution des flux sur la période">
              <div
                style={{
                  display: 'flex',
                  flexDirection: 'column',
                  alignItems: 'center',
                  justifyContent: 'center',
                  padding: 'var(--spacing-xl)',
                  minHeight: '300px',
                  backgroundColor: 'var(--color-gray-50)',
                  borderRadius: 'var(--radius-md)',
                }}
              >
                <BarChart3 size={48} style={{ color: 'var(--color-gray-400)', marginBottom: 'var(--spacing-md)' }} />
                <p
                  style={{
                    fontSize: 'var(--font-size-base)',
                    color: 'var(--color-gray-600)',
                    marginBottom: 'var(--spacing-sm)',
                    textAlign: 'center',
                  }}
                >
                  Graphiques Entrées / Sorties / Net par jour
                </p>
                <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-500)', textAlign: 'center' }}>
                  Intégration Chart.js ou Recharts à venir
                  <br />
                  Données disponibles via <code style={{ backgroundColor: 'var(--color-gray-200)', padding: '2px 6px', borderRadius: '4px' }}>chartData</code>
                </p>
              </div>
            </Card>
          </div>

          {/* LAYOUT 2 COLONNES: Alertes + Raccourcis */}
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(400px, 1fr))',
              gap: 'var(--spacing-xl)',
              marginBottom: 'var(--spacing-xl)',
            }}
          >
            {/* ALERTES */}
            <Card title="Alertes et risques">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
                {alerts.map((alert, index) => {
                  const Icon = alert.icon;
                  const hasAlert = alert.count > 0;
                  return (
                    <div
                      key={index}
                      onClick={alert.action}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        padding: 'var(--spacing-md)',
                        backgroundColor: hasAlert
                          ? alert.type === 'error'
                            ? 'var(--color-error-light)'
                            : 'var(--color-warning-light)'
                          : 'var(--color-gray-50)',
                        border: `1px solid ${hasAlert ? (alert.type === 'error' ? 'var(--color-error)' : 'var(--color-warning)') : 'var(--color-gray-200)'}`,
                        borderRadius: 'var(--radius-md)',
                        cursor: hasAlert ? 'pointer' : 'default',
                        transition: 'all var(--transition-base)',
                      }}
                      onMouseEnter={(e) => {
                        if (hasAlert) {
                          e.currentTarget.style.transform = 'translateX(4px)';
                        }
                      }}
                      onMouseLeave={(e) => {
                        if (hasAlert) {
                          e.currentTarget.style.transform = 'translateX(0)';
                        }
                      }}
                    >
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
                        <Icon
                          size={20}
                          style={{
                            color: hasAlert
                              ? alert.type === 'error'
                                ? 'var(--color-error)'
                                : 'var(--color-warning)'
                              : 'var(--color-gray-400)',
                          }}
                        />
                        <div>
                          <div style={{ fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>{alert.label}</div>
                          <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)' }}>
                            {alert.count} élément{alert.count > 1 ? 's' : ''}
                          </div>
                        </div>
                      </div>
                      {hasAlert ? (
                        <Badge variant={alert.type === 'error' ? 'error' : 'warning'}>{alert.count}</Badge>
                      ) : (
                        <Badge variant="success">OK</Badge>
                      )}
                    </div>
                  );
                })}
              </div>
            </Card>

            {/* RACCOURCIS */}
            <Card title="Accès rapides">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-sm)' }}>
                {shortcuts.map((shortcut, index) => (
                  <Button
                    key={index}
                    variant="secondary"
                    onClick={shortcut.action}
                    style={{
                      justifyContent: 'space-between',
                      width: '100%',
                      padding: 'var(--spacing-md)',
                    }}
                  >
                    <div style={{ textAlign: 'left' }}>
                      <div style={{ fontWeight: '600', marginBottom: '4px' }}>{shortcut.label}</div>
                      <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)' }}>
                        {shortcut.description}
                      </div>
                    </div>
                    <ArrowRight size={18} />
                  </Button>
                ))}
              </div>
            </Card>
          </div>

          {/* Notice endpoint */}
          <div
            style={{
              padding: 'var(--spacing-md)',
              backgroundColor: 'var(--color-info-light)',
              border: '1px solid var(--color-info)',
              borderRadius: 'var(--radius-md)',
              fontSize: 'var(--font-size-sm)',
            }}
          >
            <AlertCircle size={16} style={{ display: 'inline', marginRight: 'var(--spacing-xs)' }} />
            <strong>Données mock</strong> - KPIs et graphiques nécessitent:{' '}
            <strong>GET /api/admin/treasury/overview?from=...&to=...</strong>
          </div>
        </>
      )}
    </div>
  );
}

/**
 * ============================================================================
 * ENDPOINTS MANQUANTS / RECOMMANDÉS
 * ============================================================================
 *
 * 1. GET /api/admin/treasury/overview?from=YYYY-MM-DD&to=YYYY-MM-DD
 *    Retour: {
 *      inflows: number,              // Total entrées (paiements clients reçus)
 *      outflows: number,              // Total sorties (payouts + remboursements)
 *      net: number,                   // Net = inflows - outflows
 *      availableToPay: number,        // Somme ledger entries AVAILABLE
 *      blocked: number,               // Somme ledger entries BLOCKED
 *      cashPending: number,           // Somme cash deposits PENDING
 *      chartData: Array<{
 *        date: string,
 *        inflows: number,
 *        outflows: number,
 *        net: number
 *      }>,
 *      alerts: {
 *        cashDepositsOverdue: number, // Nombre cash deposits > seuil heures
 *        payoutsFailed: number,       // Nombre payouts statut FAILED
 *        ledgerBlocked: number        // Nombre ledger entries BLOCKED
 *      }
 *    }
 *    Objectif: Vue d'ensemble trésorerie pour la période
 *
 * 2. Calculs backend suggérés:
 *    - inflows = SUM(paiements SUCCES sur période)
 *    - outflows = SUM(payouts COMPLETED) + SUM(remboursements effectués)
 *    - net = inflows - outflows
 *    - availableToPay = SUM(ledger entries status=AVAILABLE)
 *    - blocked = SUM(ledger entries status=BLOCKED)
 *    - cashPending = SUM(cash deposits status=PENDING)
 *    - chartData = GROUP BY date avec SUM par jour
 *    - alerts.cashDepositsOverdue = COUNT(cash deposits WHERE age > 24h)
 *    - alerts.payoutsFailed = COUNT(payouts WHERE status=FAILED)
 *    - alerts.ledgerBlocked = COUNT(ledger entries WHERE status=BLOCKED)
 *
 * 3. Intégration graphiques:
 *    Ajouter Chart.js ou Recharts pour visualiser chartData
 *    - Courbe inflows (vert)
 *    - Courbe outflows (rouge)
 *    - Courbe net (bleu)
 *
 * ============================================================================
 */
