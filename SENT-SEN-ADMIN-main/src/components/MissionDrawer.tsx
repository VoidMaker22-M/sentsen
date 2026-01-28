/**
 * Composant : MissionDrawer
 * Drawer détaillé pour afficher toutes les informations d'une mission
 * 4 onglets: Résumé, Timeline, Incidents, Actions
 */

import { useQuery } from '@tanstack/react-query';
import { adminLivraisonsApi } from '@/api/admin.api';
import { Livraison } from '@/types';
import { Drawer } from './Drawer';
import { Tabs } from './Tabs';
import { Badge } from './Badge';
import { Button } from './Button';
import { Card } from './Card';
import { LoadingSpinner } from './LoadingSpinner';
import { ErrorDisplay } from './ErrorDisplay';
import {
  Package,
  User,
  Truck,
  MapPin,
  Calendar,
  Clock,
  AlertTriangle,
  CheckCircle,
  XCircle,
  Phone,
  MessageSquare,
  AlertCircle,
} from 'lucide-react';
import { format } from 'date-fns';
import { fr } from 'date-fns/locale';
import { useState } from 'react';

interface MissionDrawerProps {
  isOpen: boolean;
  onClose: () => void;
  missionId: number | null;
  onReassign?: (mission: Livraison) => void;
  onMarkFailed?: (mission: Livraison) => void;
  onManualValidate?: (mission: Livraison) => void;
}

export function MissionDrawer({
  isOpen,
  onClose,
  missionId,
  onReassign,
  onMarkFailed,
  onManualValidate,
}: MissionDrawerProps) {
  const [activeTab, setActiveTab] = useState('resume');

  const { data: mission, isLoading, error } = useQuery({
    queryKey: ['livraison', missionId],
    queryFn: () => adminLivraisonsApi.getById(missionId!).then((res) => res.data),
    enabled: !!missionId && isOpen,
  });

  const getStatusVariant = (statut: string): 'default' | 'success' | 'warning' | 'error' | 'info' => {
    if (statut === 'LIVREE') return 'success';
    if (statut === 'ECHEC') return 'error';
    if (statut === 'A_AFFECTER') return 'default';
    if (statut === 'ASSIGNEE') return 'info';
    if (statut === 'RECUPEREE' || statut === 'EN_ROUTE_CLIENT' || statut === 'EN_ATTENTE_CLIENT') return 'warning';
    return 'default';
  };

  const getStatusLabel = (statut: string): string => {
    const labels: Record<string, string> = {
      A_AFFECTER: 'À affecter',
      ASSIGNEE: 'Assignée',
      RECUPEREE: 'Récupérée',
      EN_COURS: 'En cours',
      EN_ROUTE_CLIENT: 'En route',
      EN_ATTENTE_CLIENT: 'En attente',
      LIVREE: 'Livrée',
      ECHEC: 'Échec',
    };
    return labels[statut] || statut;
  };

  const formatDate = (date: string | null): string => {
    if (!date) return '—';
    try {
      return format(new Date(date), "d MMM yyyy 'à' HH:mm", { locale: fr });
    } catch {
      return '—';
    }
  };

  // Générer une timeline basée sur les timestamps disponibles
  const generateTimeline = (mission: Livraison) => {
    const events = [];

    if (mission.createdAt) {
      events.push({
        date: mission.createdAt,
        label: 'Mission créée',
        status: 'completed',
        icon: Package,
      });
    }

    // Inférer des events basés sur le statut actuel
    if (['ASSIGNEE', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT', 'LIVREE', 'ECHEC'].includes(mission.statut)) {
      events.push({
        date: mission.createdAt || '', // On n'a pas la vraie date d'assignation
        label: 'Assignée au livreur',
        status: 'completed',
        icon: User,
      });
    }

    if (mission.pickupAt) {
      events.push({
        date: mission.pickupAt,
        label: 'Marchandise récupérée',
        status: 'completed',
        icon: CheckCircle,
      });
    }

    if (['EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT', 'LIVREE'].includes(mission.statut)) {
      events.push({
        date: mission.pickupAt || mission.createdAt || '',
        label: 'En route vers le client',
        status: 'completed',
        icon: Truck,
      });
    }

    if (mission.deliveredAt) {
      events.push({
        date: mission.deliveredAt,
        label: 'Livraison effectuée',
        status: 'completed',
        icon: CheckCircle,
      });
    }

    if (mission.statut === 'ECHEC') {
      events.push({
        date: mission.createdAt || '',
        label: 'Livraison échouée',
        status: 'failed',
        icon: XCircle,
      });
    }

    return events
      .filter((e) => e.date)
      .sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime());
  };

  if (!mission) {
    return (
      <Drawer isOpen={isOpen} onClose={onClose} title={`Mission #${missionId || '—'}`} size="lg">
        {isLoading ? (
          <div style={{ padding: 'var(--spacing-xl)', display: 'flex', justifyContent: 'center' }}>
            <LoadingSpinner />
          </div>
        ) : error ? (
          <ErrorDisplay error={error} title="Erreur lors du chargement de la mission" />
        ) : null}
      </Drawer>
    );
  }

  const tabs = [
    {
      id: 'resume',
      label: 'Résumé',
      content: (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
          {/* Commande */}
          <Card title="Commande">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-sm)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--color-gray-600)' }}>ID Commande:</span>
                <span style={{ fontWeight: '600', color: 'var(--color-primary)' }}>#{mission.commande.id}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--color-gray-600)' }}>Statut commande:</span>
                <Badge variant="info">{mission.commande.statut}</Badge>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--color-gray-600)' }}>Total:</span>
                <span style={{ fontWeight: '600' }}>{mission.commande.total.toFixed(0)} FCFA</span>
              </div>
            </div>
          </Card>

          {/* Livreur */}
          <Card title="Livreur">
            {mission.livreur ? (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-sm)' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: 'var(--color-gray-600)' }}>ID Livreur:</span>
                  <span style={{ fontWeight: '600' }}>#{mission.livreur.id}</span>
                </div>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: 'var(--color-gray-600)' }}>Véhicule:</span>
                  <span>{mission.livreur.vehiculeType}</span>
                </div>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: 'var(--color-gray-600)' }}>Disponibilité:</span>
                  <Badge variant={mission.livreur.isAvailable ? 'success' : 'default'}>
                    {mission.livreur.isAvailable ? 'Disponible' : 'Occupé'}
                  </Badge>
                </div>
                <div
                  style={{
                    marginTop: 'var(--spacing-sm)',
                    padding: 'var(--spacing-sm)',
                    backgroundColor: 'var(--color-gray-50)',
                    borderRadius: 'var(--radius-md)',
                    fontSize: 'var(--font-size-xs)',
                    color: 'var(--color-gray-600)',
                    fontStyle: 'italic',
                  }}
                >
                  <AlertCircle size={14} style={{ display: 'inline', marginRight: '4px' }} />
                  Infos livreur complètes non disponibles (nom, contact, etc.)
                </div>
              </div>
            ) : (
              <div
                style={{
                  padding: 'var(--spacing-md)',
                  textAlign: 'center',
                  color: 'var(--color-warning)',
                  backgroundColor: 'var(--color-warning-light)',
                  borderRadius: 'var(--radius-md)',
                }}
              >
                <AlertTriangle size={24} style={{ marginBottom: 'var(--spacing-xs)' }} />
                <div style={{ fontWeight: '600' }}>Livreur non assigné</div>
              </div>
            )}
          </Card>

          {/* Détails mission */}
          <Card title="Détails mission">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-sm)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--color-gray-600)' }}>
                  <MapPin size={14} style={{ display: 'inline', marginRight: '4px' }} />
                  Véhicule requis:
                </span>
                <span>{mission.vehiculeRequis || '—'}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--color-gray-600)' }}>Distance totale:</span>
                <span>{mission.distanceTotaleKm ? `${mission.distanceTotaleKm.toFixed(1)} km` : '—'}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--color-gray-600)' }}>
                  <Calendar size={14} style={{ display: 'inline', marginRight: '4px' }} />
                  Créée le:
                </span>
                <span>{formatDate(mission.createdAt)}</span>
              </div>
              {mission.pickupAt ? (
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: 'var(--color-gray-600)' }}>
                    <Clock size={14} style={{ display: 'inline', marginRight: '4px' }} />
                    Récupérée le:
                  </span>
                  <span>{formatDate(mission.pickupAt)}</span>
                </div>
              ) : null}
              {mission.deliveredAt ? (
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: 'var(--color-gray-600)' }}>
                    <CheckCircle size={14} style={{ display: 'inline', marginRight: '4px' }} />
                    Livrée le:
                  </span>
                  <span>{formatDate(mission.deliveredAt)}</span>
                </div>
              ) : null}
            </div>
          </Card>
        </div>
      ),
    },
    {
      id: 'timeline',
      label: 'Timeline',
      content: (
        <div style={{ padding: 'var(--spacing-md)' }}>
          <div style={{ position: 'relative', paddingLeft: 'var(--spacing-xl)' }}>
            {/* Ligne verticale */}
            <div
              style={{
                position: 'absolute',
                left: '10px',
                top: 0,
                bottom: 0,
                width: '2px',
                backgroundColor: 'var(--color-gray-300)',
              }}
            />

            {/* Events */}
            {generateTimeline(mission).map((event, index) => {
              const Icon = event.icon;
              return (
                <div key={index} style={{ position: 'relative', marginBottom: 'var(--spacing-lg)' }}>
                  {/* Dot */}
                  <div
                    style={{
                      position: 'absolute',
                      left: '-23px',
                      width: '24px',
                      height: '24px',
                      borderRadius: '50%',
                      backgroundColor:
                        event.status === 'failed'
                          ? 'var(--color-error)'
                          : event.status === 'completed'
                          ? 'var(--color-success)'
                          : 'var(--color-gray-400)',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      border: '2px solid var(--color-white)',
                    }}
                  >
                    <Icon size={12} color="white" />
                  </div>

                  {/* Content */}
                  <div
                    style={{
                      backgroundColor: 'var(--color-gray-50)',
                      padding: 'var(--spacing-md)',
                      borderRadius: 'var(--radius-md)',
                      border: '1px solid var(--color-gray-200)',
                    }}
                  >
                    <div style={{ fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>{event.label}</div>
                    <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                      {formatDate(event.date)}
                    </div>
                  </div>
                </div>
              );
            })}
          </div>

          {/* Note endpoint manquant */}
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
            Timeline basée sur timestamps disponibles. Pour une timeline complète, ajouter:
            <br />
            <strong>GET /api/admin/livraisons/{'{id}'}/timeline</strong>
          </div>
        </div>
      ),
    },
    {
      id: 'incidents',
      label: 'Incidents',
      content: (
        <div
          style={{
            display: 'flex',
            flexDirection: 'column',
            alignItems: 'center',
            justifyContent: 'center',
            padding: 'var(--spacing-xl)',
            textAlign: 'center',
          }}
        >
          <MessageSquare size={48} style={{ color: 'var(--color-gray-400)', marginBottom: 'var(--spacing-md)' }} />
          <h3 style={{ fontSize: 'var(--font-size-lg)', marginBottom: 'var(--spacing-sm)' }}>Gestion d'incidents</h3>
          <p style={{ color: 'var(--color-gray-600)', marginBottom: 'var(--spacing-lg)', maxWidth: '400px' }}>
            Fonctionnalité prévue pour signaler et suivre les incidents (colis endommagé, retard, client absent, etc.)
          </p>
          <div
            style={{
              padding: 'var(--spacing-md)',
              backgroundColor: 'var(--color-info-light)',
              border: '1px solid var(--color-info)',
              borderRadius: 'var(--radius-md)',
              fontSize: 'var(--font-size-sm)',
              textAlign: 'left',
            }}
          >
            <strong>Endpoints à ajouter:</strong>
            <br />
            • POST /api/admin/livraisons/{'{id}'}/incidents
            <br />
            • GET /api/admin/livraisons/{'{id}'}/incidents
            <br />• PATCH /api/admin/livraisons/incidents/{'{incidentId}'}/resolve
          </div>
        </div>
      ),
    },
    {
      id: 'actions',
      label: 'Actions',
      content: (
        <div style={{ padding: 'var(--spacing-lg)', display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
          <h3 style={{ fontSize: 'var(--font-size-lg)', marginBottom: 'var(--spacing-sm)' }}>Actions rapides</h3>

          {/* Contact livreur */}
          <Button variant="secondary" disabled style={{ justifyContent: 'flex-start' }}>
            <Phone size={18} style={{ marginRight: 'var(--spacing-sm)' }} />
            Contacter le livreur (non disponible)
          </Button>

          {/* Contact client */}
          <Button variant="secondary" disabled style={{ justifyContent: 'flex-start' }}>
            <MessageSquare size={18} style={{ marginRight: 'var(--spacing-sm)' }} />
            Contacter le client (non disponible)
          </Button>

          {/* Voir commande */}
          <Button variant="secondary" style={{ justifyContent: 'flex-start' }}>
            <Package size={18} style={{ marginRight: 'var(--spacing-sm)' }} />
            Voir la commande #{mission.commande.id}
          </Button>

          <div
            style={{
              marginTop: 'var(--spacing-lg)',
              padding: 'var(--spacing-md)',
              backgroundColor: 'var(--color-gray-50)',
              borderRadius: 'var(--radius-md)',
              fontSize: 'var(--font-size-sm)',
              color: 'var(--color-gray-600)',
            }}
          >
            <AlertCircle size={16} style={{ display: 'inline', marginRight: 'var(--spacing-xs)' }} />
            Certaines actions nécessitent des endpoints supplémentaires (contact livreur/client, historique détaillé)
          </div>
        </div>
      ),
    },
  ];

  return (
    <Drawer isOpen={isOpen} onClose={onClose} title={`Mission #${mission.id}`} size="lg">
      {/* Header: Status + Actions */}
      <div
        style={{
          padding: 'var(--spacing-lg)',
          borderBottom: '1px solid var(--color-gray-200)',
          backgroundColor: 'var(--color-gray-50)',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-md)' }}>
          <Badge variant={getStatusVariant(mission.statut)}>{getStatusLabel(mission.statut)}</Badge>
          <div style={{ fontSize: 'var(--font-size-lg)', fontWeight: '700', color: 'var(--color-primary)' }}>
            {mission.commande.total.toFixed(0)} FCFA
          </div>
        </div>

        {/* Action buttons */}
        <div style={{ display: 'flex', gap: 'var(--spacing-sm)' }}>
          {(mission.statut === 'A_AFFECTER' || mission.statut === 'ASSIGNEE') && onReassign ? (
            <Button variant="primary" size="sm" onClick={() => onReassign(mission)}>
              {mission.statut === 'ASSIGNEE' ? 'Réassigner' : 'Assigner'}
            </Button>
          ) : null}
          {!['LIVREE', 'ECHEC'].includes(mission.statut) && onMarkFailed ? (
            <Button variant="secondary" size="sm" onClick={() => onMarkFailed(mission)}>
              <AlertTriangle size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
              Marquer échec
            </Button>
          ) : null}
          {['EN_ATTENTE_CLIENT', 'EN_ROUTE_CLIENT', 'ECHEC'].includes(mission.statut) && onManualValidate ? (
            <Button variant="secondary" size="sm" onClick={() => onManualValidate(mission)}>
              <CheckCircle size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
              Valider
            </Button>
          ) : null}
        </div>
      </div>

      {/* Tabs */}
      <Tabs tabs={tabs} activeTab={activeTab} onChange={setActiveTab} />
    </Drawer>
  );
}
