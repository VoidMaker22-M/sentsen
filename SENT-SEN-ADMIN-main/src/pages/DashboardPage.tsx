/**
 * Dashboard SENT SEN - Vue opérationnelle
 * KPIs critiques, alertes, activité récente, accès rapides
 */

import { Link } from 'react-router-dom';
import { Card } from '@/components/Card';
import {
  ShoppingCart,
  Truck,
  AlertTriangle,
  CreditCard,
  Clock,
  TrendingUp,
  Activity
} from 'lucide-react';
import { Badge } from '@/components/Badge';

export function DashboardPage() {
  // Note: Données mockées en attendant l'endpoint /api/admin/metrics
  const kpis = [
    {
      title: 'Commandes aujourd\'hui',
      value: '—',
      icon: ShoppingCart,
      color: 'var(--color-primary)',
      bgColor: 'rgba(225, 25, 45, 0.1)',
      link: '/commandes',
      note: 'Backend non connecté'
    },
    {
      title: 'Livraisons en cours',
      value: '—',
      icon: Truck,
      color: 'var(--color-warning)',
      bgColor: 'var(--color-warning-light)',
      link: '/livraisons',
      note: 'Backend non connecté'
    },
    {
      title: 'Commandes en échec',
      value: '—',
      icon: AlertTriangle,
      color: 'var(--color-error)',
      bgColor: 'var(--color-error-light)',
      link: '/commandes',
      note: 'Backend non connecté'
    },
    {
      title: 'Paiements en attente',
      value: '—',
      icon: CreditCard,
      color: 'var(--color-info)',
      bgColor: 'var(--color-info-light)',
      link: '/paiements',
      note: 'Backend non connecté'
    },
  ];

  const alertes: never[] = [
    // Placeholder : exemples d'alertes critiques
    // À remplacer par vraies données backend
  ];

  const activiteRecente: never[] = [
    // Placeholder : dernières actions admin
    // À remplacer par endpoint /api/admin/activity ou similaire
  ];

  return (
    <div style={{ animation: 'fadeIn var(--transition-base)' }}>
      {/* KPIs CRITIQUES (ligne du haut, sans scroll) */}
      <div style={{ marginBottom: 'var(--spacing-2xl)' }}>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: 'var(--spacing-lg)' }}>
          {kpis.map((kpi, index) => {
            const Icon = kpi.icon;
            return (
              <Link
                key={index}
                to={kpi.link}
                style={{
                  textDecoration: 'none',
                  display: 'block',
                  transition: 'all var(--transition-base)',
                }}
                onMouseEnter={(e) => {
                  e.currentTarget.style.transform = 'translateY(-4px)';
                }}
                onMouseLeave={(e) => {
                  e.currentTarget.style.transform = 'translateY(0)';
                }}
              >
                <div
                  style={{
                    backgroundColor: 'var(--color-white)',
                    borderRadius: 'var(--radius-lg)',
                    padding: 'var(--spacing-lg)',
                    boxShadow: 'var(--shadow-md)',
                    transition: 'all var(--transition-base)',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--spacing-md)' }}>
                    <div style={{ flex: 1 }}>
                      <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', fontWeight: '500' }}>
                        {kpi.title}
                      </p>
                      <p style={{ margin: 'var(--spacing-sm) 0 0 0', fontSize: 'var(--font-size-3xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
                        {kpi.value}
                      </p>
                    </div>
                    <div
                      style={{
                        padding: 'var(--spacing-md)',
                        borderRadius: 'var(--radius-md)',
                        backgroundColor: kpi.bgColor,
                        color: kpi.color,
                      }}
                    >
                      <Icon size={24} />
                    </div>
                  </div>
                  <p style={{ margin: 0, fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                    {kpi.note}
                  </p>
                </div>
              </Link>
            );
          })}
        </div>
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--spacing-2xl)', marginBottom: 'var(--spacing-2xl)' }}>
        {/* ALERTES / ANOMALIES */}
        <Card title="Alertes critiques">
          {alertes.length === 0 ? (
            <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
              <AlertTriangle size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.3, color: 'var(--color-success)' }} />
              <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '500', color: 'var(--color-success)' }}>
                Aucune alerte critique
              </p>
              <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-500)' }}>
                Tout fonctionne normalement
              </p>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
              {/* Placeholder pour alertes réelles */}
            </div>
          )}
        </Card>

        {/* GRAPHIQUE SYNTHÉTIQUE (placeholder) */}
        <Card title="Commandes 7 derniers jours">
          <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
            <TrendingUp size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
            <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '500' }}>
              Graphique non disponible
            </p>
            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
              En attente de l'endpoint metrics
            </p>
          </div>
        </Card>
      </div>

      {/* ACTIVITÉ RÉCENTE */}
      <Card title="Activité récente">
        {activiteRecente.length === 0 ? (
          <div style={{ textAlign: 'center', padding: 'var(--spacing-2xl)', color: 'var(--color-gray-500)' }}>
            <Activity size={48} style={{ margin: '0 auto var(--spacing-md)', opacity: 0.5 }} />
            <p style={{ margin: 0, fontSize: 'var(--font-size-base)', fontWeight: '500' }}>
              Aucune activité récente
            </p>
            <p style={{ margin: 'var(--spacing-xs) 0 0 0', fontSize: 'var(--font-size-sm)' }}>
              Les dernières actions apparaîtront ici
            </p>
          </div>
        ) : (
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-sm)' }}>
            {/* Placeholder pour activités réelles */}
          </div>
        )}
      </Card>

      {/* ACCÈS RAPIDES (secondaires) */}
      <div style={{ marginTop: 'var(--spacing-2xl)' }}>
        <Card title="Accès rapides">
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))', gap: 'var(--spacing-md)' }}>
            {[
              { label: 'Commandes en échec', link: '/commandes', icon: AlertTriangle, badge: '—' },
              { label: 'Paiements en litige', link: '/paiements', icon: CreditCard, badge: '—' },
              { label: 'Livraisons bloquées', link: '/livraisons', icon: Clock, badge: '—' },
            ].map((item, index) => {
              const Icon = item.icon;
              return (
                <Link
                  key={index}
                  to={item.link}
                  style={{
                    textDecoration: 'none',
                    padding: 'var(--spacing-md)',
                    borderRadius: 'var(--radius-md)',
                    border: '1px solid var(--color-gray-200)',
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--spacing-md)',
                    transition: 'all var(--transition-base)',
                  }}
                  onMouseEnter={(e) => {
                    e.currentTarget.style.borderColor = 'var(--color-primary)';
                    e.currentTarget.style.backgroundColor = 'var(--color-gray-50)';
                  }}
                  onMouseLeave={(e) => {
                    e.currentTarget.style.borderColor = 'var(--color-gray-200)';
                    e.currentTarget.style.backgroundColor = 'transparent';
                  }}
                >
                  <Icon size={20} style={{ color: 'var(--color-gray-600)' }} />
                  <div style={{ flex: 1 }}>
                    <p style={{ margin: 0, fontSize: 'var(--font-size-sm)', fontWeight: '500', color: 'var(--color-gray-900)' }}>
                      {item.label}
                    </p>
                  </div>
                  <Badge variant="default">{item.badge}</Badge>
                </Link>
              );
            })}
          </div>
        </Card>
      </div>
    </div>
  );
}
