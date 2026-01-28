/**
 * Composant OrderCard - Carte de commande pour le mur de commandes
 */

import { Commande } from '@/types';
import { Badge } from '@/components/Badge';
import { Button } from '@/components/Button';
import { Eye, UserCircle, Store, Truck, Clock } from 'lucide-react';
import { formatDistanceToNow } from 'date-fns';
import { fr } from 'date-fns/locale';

interface OrderCardProps {
  commande: Commande;
  onViewDetails: (commande: Commande) => void;
  onAssignLivreur?: (commande: Commande) => void;
  onCancel?: (commande: Commande) => void;
}

export function OrderCard({ commande, onViewDetails, onAssignLivreur, onCancel }: OrderCardProps) {
  // Détermine le variant du badge selon le statut
  const getStatusVariant = (statut: string): 'default' | 'success' | 'warning' | 'error' | 'info' => {
    if (statut === 'LIVREE') return 'success';
    if (statut === 'ANNULEE') return 'error';
    if (statut === 'EN_PREPARATION' || statut === 'EN_LIVRAISON') return 'warning';
    if (statut === 'PAYEE' || statut === 'VALIDEE') return 'info';
    return 'default';
  };

  // Statut de livraison (si disponible)
  const livraisonStatut = commande.sousCommandes?.[0]?.livraison?.statut;
  const livraisonId = commande.sousCommandes?.[0]?.livraison?.id;

  // Nombre d'enseignes
  const nbEnseignes = commande.sousCommandes?.length || 0;

  // Timestamp relatif
  const timeAgo = formatDistanceToNow(new Date(commande.createdAt), { addSuffix: true, locale: fr });

  // Vérifier si on peut annuler
  const canCancel = commande.statut !== 'ANNULEE' && commande.statut !== 'LIVREE';

  // Vérifier si on peut assigner livreur
  const canAssignLivreur = commande.statut === 'PAYEE' || commande.statut === 'EN_PREPARATION';

  return (
    <div
      onClick={() => onViewDetails(commande)}
      style={{
        backgroundColor: 'var(--color-white)',
        borderRadius: 'var(--radius-lg)',
        border: '1px solid var(--color-gray-200)',
        padding: 'var(--spacing-lg)',
        cursor: 'pointer',
        transition: 'all var(--transition-base)',
        display: 'flex',
        flexDirection: 'column',
        gap: 'var(--spacing-md)',
        position: 'relative',
        overflow: 'hidden',
      }}
      onMouseEnter={(e) => {
        e.currentTarget.style.boxShadow = 'var(--shadow-md)';
        e.currentTarget.style.transform = 'translateY(-2px)';
        e.currentTarget.style.borderColor = 'var(--color-primary)';
      }}
      onMouseLeave={(e) => {
        e.currentTarget.style.boxShadow = 'none';
        e.currentTarget.style.transform = 'translateY(0)';
        e.currentTarget.style.borderColor = 'var(--color-gray-200)';
      }}
    >
      {/* En-tête */}
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start' }}>
        <div>
          <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '700', color: 'var(--color-gray-900)', margin: '0 0 var(--spacing-xs) 0' }}>
            Commande #{commande.id}
          </h3>
          <Badge variant={getStatusVariant(commande.statut)}>{commande.statut}</Badge>
        </div>
        <div style={{ fontSize: 'var(--font-size-xl)', fontWeight: '700', color: 'var(--color-primary)' }}>
          {commande.total.toLocaleString()} FCFA
        </div>
      </div>

      {/* Client */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
        <UserCircle size={18} style={{ color: 'var(--color-gray-500)' }} />
        <div>
          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-900)', fontWeight: '600' }}>
            {commande.client.fullName}
          </p>
          <p style={{ margin: 0, fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)' }}>
            {commande.client.email}
          </p>
        </div>
      </div>

      {/* Enseignes */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
        <Store size={18} style={{ color: 'var(--color-gray-500)' }} />
        <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)' }}>
          {nbEnseignes} enseigne{nbEnseignes > 1 ? 's' : ''}
        </span>
      </div>

      {/* Livraison */}
      {livraisonId ? (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
          <Truck size={18} style={{ color: 'var(--color-gray-500)' }} />
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
            <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)' }}>
              Mission #{livraisonId}
            </span>
            {livraisonStatut && (
              <Badge variant={livraisonStatut === 'LIVREE' ? 'success' : livraisonStatut === 'ECHEC' ? 'error' : 'warning'}>
                {livraisonStatut}
              </Badge>
            )}
          </div>
        </div>
      ) : (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
          <Truck size={18} style={{ color: 'var(--color-gray-400)' }} />
          <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-500)' }}>—</span>
        </div>
      )}

      {/* Timestamp */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
        <Clock size={14} />
        {timeAgo}
      </div>

      {/* Actions */}
      <div style={{ display: 'flex', gap: 'var(--spacing-xs)', marginTop: 'var(--spacing-sm)', borderTop: '1px solid var(--color-gray-100)', paddingTop: 'var(--spacing-md)' }}>
        <Button variant="ghost" size="sm" onClick={(e) => { e.stopPropagation(); onViewDetails(commande); }} fullWidth>
          <Eye size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
          Détails
        </Button>
        {canAssignLivreur && onAssignLivreur && (
          <Button variant="secondary" size="sm" onClick={(e) => { e.stopPropagation(); onAssignLivreur(commande); }} fullWidth>
            <Truck size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
            Livreur
          </Button>
        )}
        {canCancel && onCancel && (
          <Button variant="danger" size="sm" onClick={(e) => { e.stopPropagation(); onCancel(commande); }} fullWidth>
            Annuler
          </Button>
        )}
      </div>
    </div>
  );
}
