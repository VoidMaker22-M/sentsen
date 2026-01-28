/**
 * Composant : MissionCard
 * Carte représentant une mission de livraison dans la liste
 */

import { Livraison } from '@/types';
import { Badge } from './Badge';
import { Button } from './Button';
import { Package, Truck, MapPin, Calendar } from 'lucide-react';
import { formatDistanceToNow } from 'date-fns';
import { fr } from 'date-fns/locale';

interface MissionCardProps {
  mission: Livraison;
  isSelected?: boolean;
  onViewDetails: (mission: Livraison) => void;
  onAssign: (mission: Livraison) => void;
  onViewCommande?: (commandeId: number) => void;
}

export function MissionCard({
  mission,
  isSelected = false,
  onViewDetails,
  onAssign,
  onViewCommande,
}: MissionCardProps) {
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

  const timeAgo = mission.createdAt
    ? formatDistanceToNow(new Date(mission.createdAt), { addSuffix: true, locale: fr })
    : '—';

  const canAssign = mission.statut === 'A_AFFECTER' || mission.statut === 'ASSIGNEE';

  return (
    <div
      onClick={() => onViewDetails(mission)}
      style={{
        backgroundColor: isSelected ? 'var(--color-gray-50)' : 'var(--color-white)',
        border: `2px solid ${isSelected ? 'var(--color-primary)' : 'var(--color-gray-200)'}`,
        borderRadius: 'var(--radius-lg)',
        padding: 'var(--spacing-lg)',
        cursor: 'pointer',
        transition: 'all var(--transition-base)',
        boxShadow: isSelected ? '0 4px 12px rgba(225, 25, 45, 0.15)' : '0 1px 3px rgba(0, 0, 0, 0.1)',
      }}
      onMouseEnter={(e) => {
        if (!isSelected) {
          e.currentTarget.style.transform = 'translateY(-2px)';
          e.currentTarget.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
        }
      }}
      onMouseLeave={(e) => {
        if (!isSelected) {
          e.currentTarget.style.transform = 'translateY(0)';
          e.currentTarget.style.boxShadow = '0 1px 3px rgba(0, 0, 0, 0.1)';
        }
      }}
    >
      {/* Header: ID + Status */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-md)' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
          <Package size={18} style={{ color: 'var(--color-gray-600)' }} />
          <span style={{ fontWeight: '600', fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>
            Mission #{mission.id}
          </span>
        </div>
        <Badge variant={getStatusVariant(mission.statut)}>{getStatusLabel(mission.statut)}</Badge>
      </div>

      {/* Commande */}
      <div style={{ marginBottom: 'var(--spacing-sm)' }}>
        <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>Commande: </span>
        <span
          style={{
            fontSize: 'var(--font-size-sm)',
            color: 'var(--color-primary)',
            fontWeight: '600',
            cursor: 'pointer',
          }}
          onClick={(e) => {
            e.stopPropagation();
            if (onViewCommande) {
              onViewCommande(mission.commande.id);
            }
          }}
        >
          #{mission.commande.id}
        </span>
        <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', marginLeft: 'var(--spacing-xs)' }}>
          ({mission.commande.total.toFixed(0)} FCFA)
        </span>
      </div>

      {/* Livreur */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginBottom: 'var(--spacing-sm)' }}>
        <Truck size={16} style={{ color: 'var(--color-gray-500)' }} />
        <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)' }}>
          {mission.livreur ? (
            <>
              Livreur #{mission.livreur.id}
              {mission.livreur.vehiculeType && (
                <span style={{ color: 'var(--color-gray-500)', marginLeft: 'var(--spacing-xs)' }}>
                  ({mission.livreur.vehiculeType})
                </span>
              )}
            </>
          ) : (
            <span style={{ color: 'var(--color-warning)', fontWeight: '500' }}>Non assignée</span>
          )}
        </span>
      </div>

      {/* Véhicule requis + Distance */}
      <div style={{ display: 'flex', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-md)' }}>
        {mission.vehiculeRequis && (
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
            <MapPin size={16} style={{ color: 'var(--color-gray-500)' }} />
            <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
              {mission.vehiculeRequis}
            </span>
          </div>
        )}
        {mission.distanceTotaleKm && (
          <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
            {mission.distanceTotaleKm.toFixed(1)} km
          </div>
        )}
      </div>

      {/* Timestamp */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginBottom: 'var(--spacing-md)' }}>
        <Calendar size={16} style={{ color: 'var(--color-gray-400)' }} />
        <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>{timeAgo}</span>
      </div>

      {/* Actions */}
      <div
        style={{ display: 'flex', gap: 'var(--spacing-sm)', paddingTop: 'var(--spacing-md)', borderTop: '1px solid var(--color-gray-200)' }}
        onClick={(e) => e.stopPropagation()}
      >
        <Button
          variant="secondary"
          size="sm"
          onClick={(e) => {
            e.stopPropagation();
            onViewDetails(mission);
          }}
          style={{ flex: 1 }}
        >
          Détails
        </Button>
        {canAssign && (
          <Button
            variant="primary"
            size="sm"
            onClick={(e) => {
              e.stopPropagation();
              onAssign(mission);
            }}
            style={{ flex: 1 }}
          >
            {mission.statut === 'ASSIGNEE' ? 'Réassigner' : 'Assigner'}
          </Button>
        )}
      </div>
    </div>
  );
}
