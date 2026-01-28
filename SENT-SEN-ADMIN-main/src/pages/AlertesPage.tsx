/**
 * Page : Alertes & Incidents SENT SEN
 * Suivi centralisé des alertes opérationnelles
 */

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Card } from '@/components/Card';
import { Badge } from '@/components/Badge';
import { Button } from '@/components/Button';
import { SearchInput } from '@/components/SearchInput';
import { Select } from '@/components/Select';
import { Drawer } from '@/components/Drawer';
import { SegmentedControl } from '@/components/SegmentedControl';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import {
  AlertTriangle,
  Bell,
  CheckCircle,
  Clock,
  AlertCircle,
  Filter,
  RotateCcw,
  X,
  MessageSquare,
  ArrowUpCircle,
  User,
  Store,
  Truck,
} from 'lucide-react';

interface Alert {
  id: number;
  type: 'COMMANDE' | 'LIVRAISON' | 'PAIEMENT' | 'TECHNIQUE' | 'CONFORMITE';
  title: string;
  description: string;
  severity: 'INFO' | 'WARNING' | 'CRITICAL';
  status: 'OUVERT' | 'EN_COURS' | 'RESOLU';
  entityType: 'CLIENT' | 'ENSEIGNE' | 'LIVREUR' | 'SYSTEME';
  entityId?: number;
  entityName?: string;
  createdAt: string;
  resolvedAt?: string;
  assignedTo?: string;
  notes?: AlertNote[];
}

interface AlertNote {
  id: number;
  alertId: number;
  author: string;
  content: string;
  createdAt: string;
}

interface AlertsOverview {
  totalOpen: number;
  critical: number;
  today: number;
  resolved: number;
}

export function AlertesPage() {
  const [statusFilter, setStatusFilter] = useState<string>('all');
  const [severityFilter, setSeverityFilter] = useState<string>('all');
  const [entityTypeFilter, setEntityTypeFilter] = useState<string>('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedAlert, setSelectedAlert] = useState<Alert | null>(null);
  const [showDetailsDrawer, setShowDetailsDrawer] = useState(false);
  const [newNote, setNewNote] = useState('');

  // ENDPOINT MANQUANT: GET /api/admin/alerts/overview
  const { data: overview } = useQuery({
    queryKey: ['alerts-overview'],
    queryFn: async () => {
      await new Promise((resolve) => setTimeout(resolve, 300));
      return {
        totalOpen: 12,
        critical: 3,
        today: 5,
        resolved: 45,
      } as AlertsOverview;
    },
  });

  // ENDPOINT MANQUANT: GET /api/admin/alerts
  const { data: alerts, isLoading: alertsLoading } = useQuery({
    queryKey: ['alerts', statusFilter, severityFilter, entityTypeFilter, searchQuery],
    queryFn: async () => {
      await new Promise((resolve) => setTimeout(resolve, 500));
      return [
        {
          id: 1,
          type: 'COMMANDE' as const,
          title: 'Commande bloquée #12345',
          description: 'Paiement en attente depuis plus de 24h',
          severity: 'CRITICAL' as const,
          status: 'OUVERT' as const,
          entityType: 'CLIENT' as const,
          entityId: 101,
          entityName: 'Jean Dupont',
          createdAt: new Date().toISOString(),
        },
        {
          id: 2,
          type: 'LIVRAISON' as const,
          title: 'Retard de livraison',
          description: 'Livreur en retard de 45 minutes',
          severity: 'WARNING' as const,
          status: 'EN_COURS' as const,
          entityType: 'LIVREUR' as const,
          entityId: 201,
          entityName: 'Mamadou Diallo',
          createdAt: new Date(Date.now() - 3600000).toISOString(),
          assignedTo: 'Admin',
        },
        {
          id: 3,
          type: 'PAIEMENT' as const,
          title: 'Échec de transaction',
          description: 'Transaction Wave échouée',
          severity: 'CRITICAL' as const,
          status: 'OUVERT' as const,
          entityType: 'ENSEIGNE' as const,
          entityId: 301,
          entityName: 'Restaurant Le Gourmet',
          createdAt: new Date(Date.now() - 7200000).toISOString(),
        },
        {
          id: 4,
          type: 'TECHNIQUE' as const,
          title: 'API lente',
          description: 'Temps de réponse > 2s',
          severity: 'WARNING' as const,
          status: 'RESOLU' as const,
          entityType: 'SYSTEME' as const,
          createdAt: new Date(Date.now() - 86400000).toISOString(),
          resolvedAt: new Date(Date.now() - 43200000).toISOString(),
        },
        {
          id: 5,
          type: 'CONFORMITE' as const,
          title: 'Document manquant',
          description: 'Licence hygiène expirée',
          severity: 'INFO' as const,
          status: 'OUVERT' as const,
          entityType: 'ENSEIGNE' as const,
          entityId: 302,
          entityName: 'Boulangerie Moderne',
          createdAt: new Date(Date.now() - 172800000).toISOString(),
        },
      ] as Alert[];
    },
  });

  const handleStatusFilterChange = (value: string) => {
    setStatusFilter(value);
  };

  const handleSeverityFilterChange = (value: string) => {
    setSeverityFilter(value);
  };

  const removeFilter = (key: 'status' | 'severity' | 'entityType' | 'search') => {
    if (key === 'status') {
      setStatusFilter('all');
    } else if (key === 'severity') {
      setSeverityFilter('all');
    } else if (key === 'entityType') {
      setEntityTypeFilter('all');
    } else if (key === 'search') {
      setSearchQuery('');
    }
  };

  const resetFilters = () => {
    setStatusFilter('all');
    setSeverityFilter('all');
    setEntityTypeFilter('all');
    setSearchQuery('');
  };

  const hasActiveFilters = Boolean(
    statusFilter !== 'all' || severityFilter !== 'all' || entityTypeFilter !== 'all' || searchQuery
  );

  const handleViewDetails = (alert: Alert) => {
    setSelectedAlert(alert);
    setShowDetailsDrawer(true);
  };

  const handleResolve = (alertId: number) => {
    // ENDPOINT MANQUANT: PATCH /api/admin/alerts/:id/resolve
    console.log('Resolving alert:', alertId);
  };

  const handleAddNote = () => {
    // ENDPOINT MANQUANT: POST /api/admin/alerts/:id/notes
    console.log('Adding note:', newNote);
    setNewNote('');
  };

  const handleEscalate = (alertId: number) => {
    // ENDPOINT MANQUANT: POST /api/admin/alerts/:id/escalate
    console.log('Escalating alert:', alertId);
  };

  const getSeverityColor = (severity: string) => {
    switch (severity) {
      case 'CRITICAL':
        return 'var(--color-error)';
      case 'WARNING':
        return 'var(--color-warning)';
      case 'INFO':
        return 'var(--color-info)';
      default:
        return 'var(--color-gray-500)';
    }
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'OUVERT':
        return 'var(--color-error)';
      case 'EN_COURS':
        return 'var(--color-warning)';
      case 'RESOLU':
        return 'var(--color-success)';
      default:
        return 'var(--color-gray-500)';
    }
  };

  const getEntityIcon = (entityType: string) => {
    switch (entityType) {
      case 'CLIENT':
        return User;
      case 'ENSEIGNE':
        return Store;
      case 'LIVREUR':
        return Truck;
      case 'SYSTEME':
        return AlertCircle;
      default:
        return AlertCircle;
    }
  };

  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) return 'À l\'instant';
    if (diffMins < 60) return `Il y a ${diffMins} min`;
    if (diffHours < 24) return `Il y a ${diffHours}h`;
    if (diffDays < 7) return `Il y a ${diffDays}j`;
    return date.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
  };

  const filteredAlerts = alerts?.filter((alert) => {
    const matchesStatus = statusFilter === 'all' || alert.status === statusFilter;
    const matchesSeverity = severityFilter === 'all' || alert.severity === severityFilter;
    const matchesEntityType = entityTypeFilter === 'all' || alert.entityType === entityTypeFilter;
    const matchesSearch =
      !searchQuery ||
      alert.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
      alert.description.toLowerCase().includes(searchQuery.toLowerCase()) ||
      (alert.entityName && alert.entityName.toLowerCase().includes(searchQuery.toLowerCase()));
    return matchesStatus && matchesSeverity && matchesEntityType && matchesSearch;
  });

  const kpiCards = [
    {
      icon: AlertTriangle,
      label: 'Alertes ouvertes',
      value: overview?.totalOpen || 0,
      color: 'var(--color-error)',
    },
    {
      icon: AlertCircle,
      label: 'Critiques',
      value: overview?.critical || 0,
      color: 'var(--color-error)',
    },
    {
      icon: Clock,
      label: 'Aujourd\'hui',
      value: overview?.today || 0,
      color: 'var(--color-warning)',
    },
    {
      icon: CheckCircle,
      label: 'Résolues',
      value: overview?.resolved || 0,
      color: 'var(--color-success)',
    },
  ];

  return (
    <div style={{ padding: 'var(--spacing-lg)' }}>
      <div style={{ marginBottom: 'var(--spacing-lg)' }}>
        <h1 style={{ margin: '0 0 var(--spacing-xs) 0', fontSize: 'var(--font-size-2xl)', fontWeight: '700' }}>
          Alertes & Incidents
        </h1>
        <p style={{ margin: 0, color: 'var(--color-gray-600)', fontSize: 'var(--font-size-sm)' }}>
          Suivi centralisé des alertes opérationnelles
        </p>
      </div>

      {/* Bannière endpoint manquant */}
      <div
        style={{
          backgroundColor: '#FFF3CD',
          border: '1px solid #FFC107',
          borderRadius: 'var(--radius-md)',
          padding: 'var(--spacing-md)',
          marginBottom: 'var(--spacing-lg)',
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--spacing-sm)',
        }}
      >
        <AlertCircle size={20} style={{ color: '#856404' }} />
        <div style={{ fontSize: 'var(--font-size-sm)', color: '#856404' }}>
          <strong>Endpoints manquants:</strong>
          <ul style={{ margin: '0.5rem 0 0 1.5rem', padding: 0 }}>
            <li>GET /api/admin/alerts/overview (KPIs)</li>
            <li>GET /api/admin/alerts (liste alertes avec filtres)</li>
            <li>GET /api/admin/alerts/:id (détails alerte)</li>
            <li>PATCH /api/admin/alerts/:id/resolve (marquer résolu)</li>
            <li>POST /api/admin/alerts/:id/notes (ajouter note)</li>
            <li>POST /api/admin/alerts/:id/escalate (escalader)</li>
          </ul>
        </div>
      </div>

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

        {/* Ligne 1: Recherche + Type entité */}
        <div style={{ display: 'flex', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-md)', flexWrap: 'wrap' }}>
          <div style={{ flex: '1 1 250px' }}>
            <SearchInput
              value={searchQuery}
              onChange={setSearchQuery}
              placeholder="Rechercher titre, description..."
              debounceMs={300}
              size="md"
              fullWidth
            />
          </div>

          <Select
            value={entityTypeFilter}
            onChange={(e) => setEntityTypeFilter(e.target.value)}
            label="Type d'entité"
            options={[
              { value: 'all', label: 'Toutes entités' },
              { value: 'CLIENT', label: 'Clients' },
              { value: 'ENSEIGNE', label: 'Enseignes' },
              { value: 'LIVREUR', label: 'Livreurs' },
              { value: 'SYSTEME', label: 'Système' },
            ]}
            style={{ marginBottom: '0', flex: '0 1 200px' }}
          />
        </div>

        {/* Ligne 2: SegmentedControl Statut */}
        <div style={{ marginBottom: 'var(--spacing-md)' }}>
          <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)', marginBottom: 'var(--spacing-xs)' }}>
            Statut
          </div>
          <SegmentedControl
            options={[
              { value: 'all', label: 'Tous' },
              { value: 'OUVERT', label: 'Ouverts' },
              { value: 'EN_COURS', label: 'En cours' },
              { value: 'RESOLU', label: 'Résolus' },
            ]}
            value={statusFilter}
            onChange={handleStatusFilterChange}
          />
        </div>

        {/* Ligne 3: SegmentedControl Criticité */}
        <div style={{ marginBottom: hasActiveFilters ? 'var(--spacing-md)' : '0' }}>
          <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)', marginBottom: 'var(--spacing-xs)' }}>
            Criticité
          </div>
          <SegmentedControl
            options={[
              { value: 'all', label: 'Toutes' },
              { value: 'CRITICAL', label: 'Critiques' },
              { value: 'WARNING', label: 'Attention' },
              { value: 'INFO', label: 'Info' },
            ]}
            value={severityFilter}
            onChange={handleSeverityFilterChange}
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
                  onClick={() => removeFilter('search')}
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
                Statut: {statusFilter}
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
            {severityFilter !== 'all' && (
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
                Criticité: {severityFilter}
                <button
                  onClick={() => removeFilter('severity')}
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
            {entityTypeFilter !== 'all' && (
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
                Entité: {entityTypeFilter}
                <button
                  onClick={() => removeFilter('entityType')}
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

      {/* Liste des alertes */}
      {alertsLoading ? (
        <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
          <LoadingSpinner />
        </div>
      ) : filteredAlerts && filteredAlerts.length > 0 ? (
        <div style={{ display: 'grid', gap: 'var(--spacing-md)' }}>
          {filteredAlerts.map((alert) => {
            const EntityIcon = getEntityIcon(alert.entityType);
            return (
              <Card key={alert.id}>
                <div style={{ padding: 'var(--spacing-lg)' }}>
                  <div style={{ display: 'flex', alignItems: 'start', justifyContent: 'space-between', marginBottom: 'var(--spacing-md)' }}>
                    <div style={{ flex: 1 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xs)' }}>
                        <div
                          style={{
                            width: '8px',
                            height: '8px',
                            borderRadius: '50%',
                            backgroundColor: getSeverityColor(alert.severity),
                          }}
                        />
                        <h3 style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '600' }}>
                          {alert.title}
                        </h3>
                        <Badge variant={alert.severity === 'CRITICAL' ? 'error' : alert.severity === 'WARNING' ? 'warning' : 'default'}>
                          {alert.severity}
                        </Badge>
                      </div>
                      <p style={{ margin: '0 0 var(--spacing-md) 0', color: 'var(--color-gray-600)', fontSize: 'var(--font-size-sm)' }}>
                        {alert.description}
                      </p>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-md)', flexWrap: 'wrap' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                          <Badge variant="default">{alert.type}</Badge>
                        </div>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                          <div
                            style={{
                              width: '8px',
                              height: '8px',
                              borderRadius: '50%',
                              backgroundColor: getStatusColor(alert.status),
                            }}
                          />
                          <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                            {alert.status}
                          </span>
                        </div>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                          <EntityIcon size={14} style={{ color: 'var(--color-gray-500)' }} />
                          <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                            {alert.entityName || alert.entityType}
                          </span>
                        </div>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                          <Clock size={14} style={{ color: 'var(--color-gray-500)' }} />
                          <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                            {formatDate(alert.createdAt)}
                          </span>
                        </div>
                        {alert.assignedTo && (
                          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                            <User size={14} style={{ color: 'var(--color-gray-500)' }} />
                            <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                              {alert.assignedTo}
                            </span>
                          </div>
                        )}
                      </div>
                    </div>
                    <div style={{ display: 'flex', gap: 'var(--spacing-xs)' }}>
                      <Button variant="secondary" size="sm" onClick={() => handleViewDetails(alert)}>
                        Voir
                      </Button>
                      {alert.status !== 'RESOLU' && (
                        <Button variant="primary" size="sm" onClick={() => handleResolve(alert.id)}>
                          <CheckCircle size={14} style={{ marginRight: 'var(--spacing-xs)' }} />
                          Résoudre
                        </Button>
                      )}
                    </div>
                  </div>
                </div>
              </Card>
            );
          })}
        </div>
      ) : (
        <Card>
          <div
            style={{
              padding: 'var(--spacing-xl)',
              textAlign: 'center',
              color: 'var(--color-gray-600)',
            }}
          >
            <Bell size={48} style={{ color: 'var(--color-gray-300)', marginBottom: 'var(--spacing-md)' }} />
            <p style={{ margin: 0 }}>Aucune alerte trouvée</p>
          </div>
        </Card>
      )}

      {/* Drawer détails */}
      <Drawer
        isOpen={showDetailsDrawer}
        onClose={() => {
          setShowDetailsDrawer(false);
          setSelectedAlert(null);
        }}
        title="Détails de l'alerte"
      >
        {selectedAlert && (
          <div style={{ padding: 'var(--spacing-lg)' }}>
            <div style={{ marginBottom: 'var(--spacing-lg)' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-md)' }}>
                <div
                  style={{
                    width: '12px',
                    height: '12px',
                    borderRadius: '50%',
                    backgroundColor: getSeverityColor(selectedAlert.severity),
                  }}
                />
                <h2 style={{ margin: 0, fontSize: 'var(--font-size-xl)', fontWeight: '600' }}>
                  {selectedAlert.title}
                </h2>
              </div>
              <p style={{ margin: '0 0 var(--spacing-md) 0', color: 'var(--color-gray-700)', lineHeight: '1.6' }}>
                {selectedAlert.description}
              </p>

              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-lg)' }}>
                <div>
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                    Type
                  </div>
                  <Badge variant="default">{selectedAlert.type}</Badge>
                </div>
                <div>
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                    Criticité
                  </div>
                  <Badge variant={selectedAlert.severity === 'CRITICAL' ? 'error' : selectedAlert.severity === 'WARNING' ? 'warning' : 'default'}>
                    {selectedAlert.severity}
                  </Badge>
                </div>
                <div>
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                    Statut
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                    <div
                      style={{
                        width: '8px',
                        height: '8px',
                        borderRadius: '50%',
                        backgroundColor: getStatusColor(selectedAlert.status),
                      }}
                    />
                    <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '500' }}>
                      {selectedAlert.status}
                    </span>
                  </div>
                </div>
                <div>
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                    Entité
                  </div>
                  <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '500' }}>
                    {selectedAlert.entityName || selectedAlert.entityType}
                  </div>
                </div>
                <div>
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                    Créée le
                  </div>
                  <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '500' }}>
                    {formatDate(selectedAlert.createdAt)}
                  </div>
                </div>
                {selectedAlert.resolvedAt && (
                  <div>
                    <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                      Résolue le
                    </div>
                    <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '500' }}>
                      {formatDate(selectedAlert.resolvedAt)}
                    </div>
                  </div>
                )}
              </div>
            </div>

            {/* Actions */}
            <div style={{ display: 'flex', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xl)', paddingBottom: 'var(--spacing-lg)', borderBottom: '1px solid var(--color-gray-200)' }}>
              {selectedAlert.status !== 'RESOLU' && (
                <Button variant="primary" onClick={() => handleResolve(selectedAlert.id)}>
                  <CheckCircle size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                  Marquer résolu
                </Button>
              )}
              <Button variant="secondary" onClick={() => handleEscalate(selectedAlert.id)}>
                <ArrowUpCircle size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                Escalader
              </Button>
            </div>

            {/* Notes */}
            <div>
              <h3 style={{ margin: '0 0 var(--spacing-md) 0', fontSize: 'var(--font-size-lg)', fontWeight: '600', display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                <MessageSquare size={18} />
                Notes internes
              </h3>

              {selectedAlert.notes && selectedAlert.notes.length > 0 ? (
                <div style={{ marginBottom: 'var(--spacing-lg)' }}>
                  {selectedAlert.notes.map((note) => (
                    <div
                      key={note.id}
                      style={{
                        backgroundColor: 'var(--color-gray-50)',
                        border: '1px solid var(--color-gray-200)',
                        borderRadius: 'var(--radius-md)',
                        padding: 'var(--spacing-md)',
                        marginBottom: 'var(--spacing-sm)',
                      }}
                    >
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginBottom: '4px' }}>
                        <span style={{ fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>{note.author}</span>
                        <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                          {formatDate(note.createdAt)}
                        </span>
                      </div>
                      <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', lineHeight: '1.5' }}>{note.content}</p>
                    </div>
                  ))}
                </div>
              ) : (
                <p style={{ color: 'var(--color-gray-600)', fontSize: 'var(--font-size-sm)', marginBottom: 'var(--spacing-md)' }}>
                  Aucune note
                </p>
              )}

              {/* Ajouter une note */}
              <div>
                <textarea
                  value={newNote}
                  onChange={(e) => setNewNote(e.target.value)}
                  placeholder="Ajouter une note interne..."
                  rows={3}
                  style={{
                    width: '100%',
                    padding: 'var(--spacing-md)',
                    border: '1px solid var(--color-gray-300)',
                    borderRadius: 'var(--radius-md)',
                    fontSize: 'var(--font-size-sm)',
                    fontFamily: 'inherit',
                    resize: 'vertical',
                    marginBottom: 'var(--spacing-sm)',
                  }}
                />
                <Button onClick={handleAddNote} disabled={!newNote.trim()} size="sm">
                  Ajouter note
                </Button>
              </div>
            </div>
          </div>
        )}
      </Drawer>
    </div>
  );
}
