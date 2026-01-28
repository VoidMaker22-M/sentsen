/**
 * Composant OrderDrawer - Drawer détaillé pour une commande
 */

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { adminCommandesApi } from '@/api/admin.api';
import { Commande, SousCommande } from '@/types';
import { Drawer } from '@/components/Drawer';
import { Tabs } from '@/components/Tabs';
import { Badge } from '@/components/Badge';
import { Button } from '@/components/Button';
import { Card } from '@/components/Card';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import {
  MapPin,
  CreditCard,
  Truck,
  Store,
  Package,
  Clock,
  Copy,
  ExternalLink,
  FileText,
  User
} from 'lucide-react';
import { format } from 'date-fns';
import { fr } from 'date-fns/locale';

interface OrderDrawerProps {
  isOpen: boolean;
  onClose: () => void;
  commandeId: number | null;
  onCancel?: (commande: Commande) => void;
  onAssignLivreur?: (commande: Commande) => void;
}

export function OrderDrawer({ isOpen, onClose, commandeId, onCancel, onAssignLivreur }: OrderDrawerProps) {
  const [activeTab, setActiveTab] = useState('resume');

  // Charger les détails complets de la commande
  const { data: commande, isLoading } = useQuery({
    queryKey: ['commande', commandeId],
    queryFn: () => adminCommandesApi.getById(commandeId!).then((res) => res.data),
    enabled: !!commandeId && isOpen,
  });

  const handleCopyText = (text: string) => {
    navigator.clipboard.writeText(text);
  };

  const getStatusVariant = (statut: string): 'default' | 'success' | 'warning' | 'error' | 'info' => {
    if (statut === 'LIVREE' || statut === 'PRETE') return 'success';
    if (statut === 'ANNULEE' || statut === 'ECHEC') return 'error';
    if (statut === 'EN_PREPARATION' || statut === 'EN_LIVRAISON' || statut === 'EN_COURS') return 'warning';
    if (statut === 'PAYEE' || statut === 'VALIDEE') return 'info';
    return 'default';
  };

  if (!commande && !isLoading) {
    return null;
  }

  return (
    <Drawer
      isOpen={isOpen}
      onClose={onClose}
      title={commande ? `Commande #${commande.id}` : 'Chargement...'}
      size="lg"
    >
      {isLoading ? (
        <LoadingSpinner />
      ) : commande ? (
        <>
          {/* En-tête du Drawer */}
          <div style={{ marginBottom: 'var(--spacing-xl)', paddingBottom: 'var(--spacing-lg)', borderBottom: '2px solid var(--color-gray-200)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--spacing-md)' }}>
              <div>
                <div style={{ marginBottom: 'var(--spacing-sm)' }}>
                  <Badge variant={getStatusVariant(commande.statut)}>
                    {commande.statut}
                  </Badge>
                </div>
                <h2 style={{ fontSize: 'var(--font-size-xl)', fontWeight: '700', color: 'var(--color-gray-900)', margin: 0 }}>
                  Commande #{commande.id}
                </h2>
              </div>
              <div style={{ textAlign: 'right' }}>
                <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>Total</p>
                <p style={{ margin: 0, fontSize: 'var(--font-size-2xl)', fontWeight: '700', color: 'var(--color-primary)' }}>
                  {commande.total.toLocaleString()} FCFA
                </p>
              </div>
            </div>

            {/* Détails montants */}
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-md)' }}>
              <div>
                <p style={{ margin: 0, fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', textTransform: 'uppercase', letterSpacing: '0.05em' }}>
                  Produits
                </p>
                <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-900)' }}>
                  {commande.totalProduits.toLocaleString()} FCFA
                </p>
              </div>
              <div>
                <p style={{ margin: 0, fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', textTransform: 'uppercase', letterSpacing: '0.05em' }}>
                  Livraison
                </p>
                <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-900)' }}>
                  {commande.totalLivraison.toLocaleString()} FCFA
                </p>
              </div>
              <div>
                <p style={{ margin: 0, fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', textTransform: 'uppercase', letterSpacing: '0.05em' }}>
                  Total final
                </p>
                <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-primary)' }}>
                  {commande.total.toLocaleString()} FCFA
                </p>
              </div>
            </div>

            {/* Actions */}
            <div style={{ display: 'flex', gap: 'var(--spacing-sm)' }}>
              {commande.statut !== 'ANNULEE' && commande.statut !== 'LIVREE' && onCancel && (
                <Button variant="danger" size="sm" onClick={() => onCancel(commande)}>
                  Annuler la commande
                </Button>
              )}
              {(commande.statut === 'PAYEE' || commande.statut === 'EN_PREPARATION') && onAssignLivreur && (
                <Button variant="secondary" size="sm" onClick={() => onAssignLivreur(commande)}>
                  <Truck size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                  Assigner livreur
                </Button>
              )}
            </div>
          </div>

          {/* Onglets */}
          <Tabs
            activeTab={activeTab}
            onChange={setActiveTab}
            tabs={[
              {
                id: 'resume',
                label: 'Résumé',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    {/* Client */}
                    <Card title="Client">
                      <div style={{ display: 'flex', alignItems: 'flex-start', gap: 'var(--spacing-md)' }}>
                        <User size={40} style={{ color: 'var(--color-gray-400)' }} />
                        <div style={{ flex: 1 }}>
                          <p style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '600', color: 'var(--color-gray-900)' }}>
                            {commande.client.fullName}
                          </p>
                          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginTop: 'var(--spacing-xs)' }}>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                              {commande.client.email}
                            </p>
                            <button
                              onClick={() => handleCopyText(commande.client.email)}
                              style={{
                                background: 'none',
                                border: 'none',
                                padding: '4px',
                                cursor: 'pointer',
                                color: 'var(--color-gray-500)',
                              }}
                              title="Copier l'email"
                            >
                              <Copy size={14} />
                            </button>
                          </div>
                        </div>
                      </div>
                    </Card>

                    {/* Adresse livraison */}
                    <Card title="Adresse de livraison">
                      {commande.deliveryAddress ? (
                        <div style={{ display: 'flex', alignItems: 'flex-start', gap: 'var(--spacing-sm)' }}>
                          <MapPin size={20} style={{ color: 'var(--color-primary)', flexShrink: 0, marginTop: '2px' }} />
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)' }}>
                              {commande.deliveryAddress}
                            </p>
                            {commande.deliveryCoordinates && (
                              <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontFamily: 'monospace' }}>
                                GPS: {commande.deliveryCoordinates.lat}, {commande.deliveryCoordinates.lng}
                              </p>
                            )}
                          </div>
                        </div>
                      ) : (
                        <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-500)' }}>
                          Adresse non renseignée
                        </p>
                      )}
                    </Card>

                    {/* Paiement */}
                    <Card title="Paiement">
                      {commande.paiement ? (
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)' }}>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Méthode</p>
                            <div style={{ marginTop: 'var(--spacing-xs)' }}>
                              <Badge variant="info">{commande.paiement.methode}</Badge>
                            </div>
                          </div>
                          <div>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Statut</p>
                            <div style={{ marginTop: 'var(--spacing-xs)' }}>
                              <Badge variant={getStatusVariant(commande.paiement.statut)}>
                                {commande.paiement.statut}
                              </Badge>
                            </div>
                          </div>
                          <div style={{ gridColumn: '1 / -1' }}>
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>Référence</p>
                            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginTop: 'var(--spacing-xs)' }}>
                              <p style={{ margin: 0, fontSize: 'var(--font-size-base)', color: 'var(--color-gray-900)', fontFamily: 'monospace' }}>
                                {commande.paiement.reference}
                              </p>
                              <button
                                onClick={() => handleCopyText(commande.paiement!.reference)}
                                style={{
                                  background: 'none',
                                  border: 'none',
                                  padding: '4px',
                                  cursor: 'pointer',
                                  color: 'var(--color-gray-500)',
                                }}
                                title="Copier la référence"
                              >
                                <Copy size={14} />
                              </button>
                            </div>
                          </div>
                        </div>
                      ) : (
                        <div style={{ textAlign: 'center', padding: 'var(--spacing-lg)', color: 'var(--color-gray-500)' }}>
                          <CreditCard size={32} style={{ margin: '0 auto var(--spacing-sm)', opacity: 0.5 }} />
                          <p style={{ margin: 0, fontSize: 'var(--font-size-sm)' }}>
                            Aucune information de paiement disponible
                          </p>
                        </div>
                      )}
                    </Card>
                  </div>
                ),
              },
              {
                id: 'sous-commandes',
                label: 'Sous-commandes',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    {commande.sousCommandes && commande.sousCommandes.length > 0 ? (
                      commande.sousCommandes.map((sc: SousCommande) => (
                        <Card key={sc.id} title={`Enseigne: ${sc.enseigne.tradeName}`}>
                          <div style={{ marginBottom: 'var(--spacing-md)' }}>
                            <Badge variant={getStatusVariant(sc.statut)}>{sc.statut}</Badge>
                            {sc.prepEtaMinutes && (
                              <span style={{ marginLeft: 'var(--spacing-sm)', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                                <Clock size={14} style={{ display: 'inline', verticalAlign: 'middle', marginRight: '4px' }} />
                                Préparation: ~{sc.prepEtaMinutes} min
                              </span>
                            )}
                          </div>

                          {/* Produits de cette sous-commande */}
                          <div style={{ marginTop: 'var(--spacing-md)' }}>
                            <h4 style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)', margin: '0 0 var(--spacing-sm) 0', textTransform: 'uppercase', letterSpacing: '0.05em' }}>
                              Produits commandés
                            </h4>
                            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-sm)' }}>
                              {sc.lignes.map((ligne) => (
                                <div
                                  key={ligne.id}
                                  style={{
                                    display: 'flex',
                                    justifyContent: 'space-between',
                                    alignItems: 'center',
                                    padding: 'var(--spacing-sm)',
                                    backgroundColor: 'var(--color-gray-50)',
                                    borderRadius: 'var(--radius-md)',
                                  }}
                                >
                                  <div style={{ flex: 1 }}>
                                    <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-900)' }}>
                                      {ligne.produit.name}
                                    </p>
                                    <p style={{ margin: '2px 0 0 0', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                                      {ligne.quantity} × {ligne.unitPrice.toLocaleString()} FCFA
                                    </p>
                                  </div>
                                  <div style={{ textAlign: 'right' }}>
                                    <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                                      {ligne.totalLigne.toLocaleString()} FCFA
                                    </p>
                                  </div>
                                </div>
                              ))}
                            </div>

                            {/* Sous-total */}
                            <div
                              style={{
                                marginTop: 'var(--spacing-md)',
                                paddingTop: 'var(--spacing-md)',
                                borderTop: '1px solid var(--color-gray-200)',
                                display: 'flex',
                                justifyContent: 'space-between',
                                alignItems: 'center',
                              }}
                            >
                              <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                                Sous-total
                              </p>
                              <p style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '700', color: 'var(--color-primary)' }}>
                                {sc.lignes.reduce((sum, l) => sum + l.totalLigne, 0).toLocaleString()} FCFA
                              </p>
                            </div>
                          </div>
                        </Card>
                      ))
                    ) : (
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <Package size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Aucune sous-commande
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Les détails des sous-commandes ne sont pas disponibles
                        </p>
                      </div>
                    )}
                  </div>
                ),
              },
              {
                id: 'livraison',
                label: 'Livraison',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    {commande.sousCommandes?.[0]?.livraison ? (
                      <>
                        <Card title="Mission de livraison">
                          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-md)' }}>
                            <div>
                              <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>
                                Mission
                              </p>
                              <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-lg)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                                Livraison #{commande.sousCommandes[0].livraison.id}
                              </p>
                            </div>
                            <div>
                              <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '600' }}>
                                Statut
                              </p>
                              <div style={{ marginTop: 'var(--spacing-xs)' }}>
                                <Badge variant={getStatusVariant(commande.sousCommandes[0].livraison.statut)}>
                                  {commande.sousCommandes[0].livraison.statut}
                                </Badge>
                              </div>
                            </div>
                          </div>

                          <div style={{ marginTop: 'var(--spacing-md)' }}>
                            <Button variant="secondary" size="sm" onClick={() => window.location.href = `/livraisons?id=${commande.sousCommandes![0].livraison!.id}`}>
                              <ExternalLink size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                              Aller à Livraisons
                            </Button>
                          </div>
                        </Card>

                        {/* Placeholder pour livreur */}
                        <Card title="Livreur assigné">
                          <div style={{ textAlign: 'center', padding: 'var(--spacing-lg)', color: 'var(--color-gray-500)' }}>
                            <Truck size={32} style={{ margin: '0 auto var(--spacing-sm)', opacity: 0.5 }} />
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)' }}>
                              Données livreur non disponibles via cet endpoint
                            </p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-400)' }}>
                              Endpoint à ajouter : GET /api/admin/livraisons/{'{'}id{'}'} avec détails livreur
                            </p>
                          </div>
                        </Card>

                        {/* Placeholder pour points de collecte */}
                        <Card title="Points de collecte">
                          <div style={{ textAlign: 'center', padding: 'var(--spacing-lg)', color: 'var(--color-gray-500)' }}>
                            <Store size={32} style={{ margin: '0 auto var(--spacing-sm)', opacity: 0.5 }} />
                            <p style={{ margin: 0, fontSize: 'var(--font-size-sm)' }}>
                              Liste des points de collecte non disponible
                            </p>
                            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-400)' }}>
                              Endpoint à ajouter : pickup_points avec statuts recovered/ready
                            </p>
                          </div>
                        </Card>
                      </>
                    ) : (
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <Truck size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Aucune livraison associée
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Cette commande n'a pas encore de mission de livraison
                        </p>
                      </div>
                    )}
                  </div>
                ),
              },
              {
                id: 'audit',
                label: 'Journal',
                content: (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-lg)' }}>
                    <Card title="Événements">
                      <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
                        <FileText size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
                        <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '600', color: 'var(--color-gray-700)' }}>
                          Journal non disponible
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
                          Endpoint à ajouter : GET /api/admin/commandes/{'{'}id{'}'}/audit
                        </p>
                        <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-400)' }}>
                          Retour attendu: Array{'<'}{'{'} timestamp, event, actor, metadata {'}'}{'>'}
                        </p>
                      </div>
                    </Card>

                    {/* Fallback: Afficher quelques dates connues */}
                    <Card title="Dates clés">
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: 'var(--spacing-sm)', backgroundColor: 'var(--color-gray-50)', borderRadius: 'var(--radius-sm)' }}>
                          <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)' }}>Création</span>
                          <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-900)' }}>
                            {format(new Date(commande.createdAt), 'PPpp', { locale: fr })}
                          </span>
                        </div>
                        {commande.paidAt && (
                          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: 'var(--spacing-sm)', backgroundColor: 'var(--color-gray-50)', borderRadius: 'var(--radius-sm)' }}>
                            <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)' }}>Paiement</span>
                            <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-900)' }}>
                              {format(new Date(commande.paidAt), 'PPpp', { locale: fr })}
                            </span>
                          </div>
                        )}
                        {commande.canceledAt && (
                          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: 'var(--spacing-sm)', backgroundColor: 'var(--color-error-light)', borderRadius: 'var(--radius-sm)' }}>
                            <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-error)' }}>Annulation</span>
                            <span style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-error)' }}>
                              {format(new Date(commande.canceledAt), 'PPpp', { locale: fr })}
                            </span>
                          </div>
                        )}
                      </div>
                    </Card>
                  </div>
                ),
              },
            ]}
          />
        </>
      ) : null}
    </Drawer>
  );
}
