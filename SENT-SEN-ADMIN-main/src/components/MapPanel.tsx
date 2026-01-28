/**
 * Composant : MapPanel
 * Placeholder pour la carte de tracking des missions
 * Prêt pour intégration future avec Leaflet/Mapbox
 */

import { Livraison } from '@/types';
import { MapPin, Navigation, Package, AlertCircle } from 'lucide-react';

interface MapPanelProps {
  mission: Livraison | null;
}

export function MapPanel({ mission }: MapPanelProps) {
  if (!mission) {
    return (
      <div
        style={{
          display: 'flex',
          flexDirection: 'column',
          alignItems: 'center',
          justifyContent: 'center',
          height: '100%',
          minHeight: '300px',
          backgroundColor: 'var(--color-gray-50)',
          borderRadius: 'var(--radius-lg)',
          border: '2px dashed var(--color-gray-300)',
          padding: 'var(--spacing-xl)',
        }}
      >
        <MapPin size={48} style={{ color: 'var(--color-gray-400)', marginBottom: 'var(--spacing-md)' }} />
        <p style={{ fontSize: 'var(--font-size-base)', color: 'var(--color-gray-600)', textAlign: 'center' }}>
          Sélectionnez une mission pour voir le tracking
        </p>
      </div>
    );
  }

  // Placeholder avec données de la mission
  return (
    <div
      style={{
        position: 'relative',
        height: '100%',
        minHeight: '300px',
        backgroundColor: 'var(--color-gray-100)',
        borderRadius: 'var(--radius-lg)',
        border: '1px solid var(--color-gray-300)',
        overflow: 'hidden',
      }}
    >
      {/* Simulated map background */}
      <div
        style={{
          position: 'absolute',
          inset: 0,
          backgroundImage: `
            linear-gradient(90deg, var(--color-gray-200) 1px, transparent 1px),
            linear-gradient(var(--color-gray-200) 1px, transparent 1px)
          `,
          backgroundSize: '30px 30px',
          opacity: 0.5,
        }}
      />

      {/* Map content */}
      <div style={{ position: 'relative', padding: 'var(--spacing-lg)', height: '100%' }}>
        {/* Header */}
        <div
          style={{
            backgroundColor: 'var(--color-white)',
            borderRadius: 'var(--radius-md)',
            padding: 'var(--spacing-md)',
            marginBottom: 'var(--spacing-md)',
            boxShadow: '0 2px 8px rgba(0, 0, 0, 0.1)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-sm)' }}>
            <Navigation size={20} style={{ color: 'var(--color-primary)' }} />
            <span style={{ fontWeight: '600', fontSize: 'var(--font-size-base)' }}>
              Tracking Mission #{mission.id}
            </span>
          </div>
          <div style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
            Commande #{mission.commande.id}
            {mission.distanceTotaleKm && ` • ${mission.distanceTotaleKm.toFixed(1)} km`}
          </div>
        </div>

        {/* Map points placeholders */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
          {/* Pickup points */}
          <div
            style={{
              backgroundColor: 'var(--color-white)',
              borderRadius: 'var(--radius-md)',
              padding: 'var(--spacing-md)',
              boxShadow: '0 2px 8px rgba(0, 0, 0, 0.1)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xs)' }}>
              <Package size={16} style={{ color: 'var(--color-success)' }} />
              <span style={{ fontWeight: '500', fontSize: 'var(--font-size-sm)' }}>Points de collecte</span>
            </div>
            <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)', fontStyle: 'italic' }}>
              Données non disponibles
            </div>
          </div>

          {/* Livreur position */}
          {mission.livreur ? (
            <div
              style={{
                backgroundColor: 'var(--color-white)',
                borderRadius: 'var(--radius-md)',
                padding: 'var(--spacing-md)',
                boxShadow: '0 2px 8px rgba(0, 0, 0, 0.1)',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xs)' }}>
                <Navigation size={16} style={{ color: 'var(--color-warning)' }} />
                <span style={{ fontWeight: '500', fontSize: 'var(--font-size-sm)' }}>
                  Livreur #{mission.livreur.id}
                </span>
              </div>
              <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)', fontStyle: 'italic' }}>
                Position en temps réel non disponible
              </div>
            </div>
          ) : null}

          {/* Delivery point */}
          <div
            style={{
              backgroundColor: 'var(--color-white)',
              borderRadius: 'var(--radius-md)',
              padding: 'var(--spacing-md)',
              boxShadow: '0 2px 8px rgba(0, 0, 0, 0.1)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xs)' }}>
              <MapPin size={16} style={{ color: 'var(--color-primary)' }} />
              <span style={{ fontWeight: '500', fontSize: 'var(--font-size-sm)' }}>Point de livraison</span>
            </div>
            <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)', fontStyle: 'italic' }}>
              Adresse non disponible (admin)
            </div>
          </div>
        </div>

        {/* Info box */}
        <div
          style={{
            position: 'absolute',
            bottom: 'var(--spacing-lg)',
            left: 'var(--spacing-lg)',
            right: 'var(--spacing-lg)',
            backgroundColor: 'rgba(255, 255, 255, 0.95)',
            borderRadius: 'var(--radius-md)',
            padding: 'var(--spacing-md)',
            boxShadow: '0 4px 12px rgba(0, 0, 0, 0.15)',
            backdropFilter: 'blur(10px)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'flex-start', gap: 'var(--spacing-sm)' }}>
            <AlertCircle size={18} style={{ color: 'var(--color-info)', marginTop: '2px', flexShrink: 0 }} />
            <div>
              <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', marginBottom: 'var(--spacing-xs)' }}>
                Endpoints manquants
              </div>
              <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', lineHeight: '1.5' }}>
                • GET /api/admin/livraisons/{'{id}'}/track - Historique positions
                <br />
                • GET /api/admin/livraisons/{'{id}'}/last-position - Position temps réel
                <br />
                • Intégration carte: Leaflet ou Mapbox à ajouter
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
