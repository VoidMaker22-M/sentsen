/**
 * Composant : DriverList
 * Liste des livreurs disponibles pour assignation manuelle
 * Prêt avec UI complète, affiche mock data si endpoint manquant
 */

import { useState } from 'react';
import { Button } from './Button';
import { Input } from './Input';
import { Badge } from './Badge';
import { Truck, Search, AlertCircle, CheckCircle, User } from 'lucide-react';

interface Driver {
  id: number;
  nom: string;
  vehiculeType: string;
  isAvailable: boolean;
  missionsEnCours?: number;
  distanceFromPickup?: number; // km
}

interface DriverListProps {
  onAssignDriver: (driverId: number) => void;
  selectedMissionId?: number;
}

// Mock data (à remplacer par vraie API)
const MOCK_DRIVERS: Driver[] = [
  { id: 101, nom: 'Mamadou Diallo', vehiculeType: 'MOTO', isAvailable: true, missionsEnCours: 0, distanceFromPickup: 2.3 },
  { id: 102, nom: 'Fatou Sall', vehiculeType: 'VOITURE', isAvailable: true, missionsEnCours: 1, distanceFromPickup: 5.1 },
  { id: 103, nom: 'Ousmane Ba', vehiculeType: 'MOTO', isAvailable: true, missionsEnCours: 0, distanceFromPickup: 1.8 },
  { id: 104, nom: 'Aïssatou Ndiaye', vehiculeType: 'VELO', isAvailable: true, missionsEnCours: 0, distanceFromPickup: 0.7 },
  { id: 105, nom: 'Ibrahima Sarr', vehiculeType: 'VOITURE', isAvailable: false, missionsEnCours: 2 },
];

export function DriverList({ onAssignDriver, selectedMissionId }: DriverListProps) {
  const [searchQuery, setSearchQuery] = useState('');
  const [vehiculeFilter, setVehiculeFilter] = useState<string>('');
  const [showOnlyAvailable, setShowOnlyAvailable] = useState(true);

  // Filtrage
  const filteredDrivers = MOCK_DRIVERS.filter((driver) => {
    if (showOnlyAvailable && !driver.isAvailable) return false;
    if (vehiculeFilter && driver.vehiculeType !== vehiculeFilter) return false;
    if (searchQuery) {
      const query = searchQuery.toLowerCase();
      return (
        driver.nom.toLowerCase().includes(query) ||
        driver.id.toString().includes(query) ||
        driver.vehiculeType.toLowerCase().includes(query)
      );
    }
    return true;
  });

  const vehiculeTypes = ['MOTO', 'VOITURE', 'VELO'];

  return (
    <div
      style={{
        backgroundColor: 'var(--color-white)',
        borderRadius: 'var(--radius-lg)',
        border: '1px solid var(--color-gray-200)',
        padding: 'var(--spacing-lg)',
        height: '100%',
        display: 'flex',
        flexDirection: 'column',
      }}
    >
      {/* Header */}
      <div style={{ marginBottom: 'var(--spacing-md)' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xs)' }}>
          <Truck size={20} style={{ color: 'var(--color-primary)' }} />
          <h3 style={{ fontSize: 'var(--font-size-lg)', fontWeight: '600', margin: 0 }}>
            Livreurs disponibles
          </h3>
        </div>
        <p style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)', margin: 0 }}>
          {filteredDrivers.length} livreur{filteredDrivers.length > 1 ? 's' : ''}
        </p>
      </div>

      {/* Warning endpoint manquant */}
      <div
        style={{
          display: 'flex',
          alignItems: 'flex-start',
          gap: 'var(--spacing-sm)',
          padding: 'var(--spacing-sm)',
          backgroundColor: 'var(--color-info-light)',
          border: '1px solid var(--color-info)',
          borderRadius: 'var(--radius-md)',
          marginBottom: 'var(--spacing-md)',
        }}
      >
        <AlertCircle size={16} style={{ color: 'var(--color-info)', marginTop: '2px', flexShrink: 0 }} />
        <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-700)' }}>
          <strong>Données mock</strong> - Endpoint manquant:
          <br />
          GET /api/admin/livreurs?available=true&vehiculeType=...
        </div>
      </div>

      {/* Recherche */}
      <div style={{ position: 'relative', marginBottom: 'var(--spacing-md)' }}>
        <Search size={16} style={{ position: 'absolute', left: 'var(--spacing-md)', top: '50%', transform: 'translateY(-50%)', color: 'var(--color-gray-400)' }} />
        <Input
          type="text"
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          placeholder="Rechercher livreur..."
          style={{ paddingLeft: '36px', marginBottom: '0' }}
        />
      </div>

      {/* Filtres */}
      <div style={{ display: 'flex', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-md)', flexWrap: 'wrap' }}>
        <Button
          variant={showOnlyAvailable ? 'primary' : 'secondary'}
          size="sm"
          onClick={() => setShowOnlyAvailable(!showOnlyAvailable)}
        >
          Disponibles uniquement
        </Button>
        <select
          value={vehiculeFilter}
          onChange={(e) => setVehiculeFilter(e.target.value)}
          style={{
            padding: '0.4rem 0.75rem',
            fontSize: 'var(--font-size-sm)',
            border: '1px solid var(--color-gray-300)',
            borderRadius: 'var(--radius-md)',
            backgroundColor: 'var(--color-white)',
            cursor: 'pointer',
          }}
        >
          <option value="">Tous véhicules</option>
          {vehiculeTypes.map((type) => (
            <option key={type} value={type}>
              {type}
            </option>
          ))}
        </select>
      </div>

      {/* Liste des livreurs */}
      <div style={{ flex: 1, overflowY: 'auto', display: 'flex', flexDirection: 'column', gap: 'var(--spacing-sm)' }}>
        {filteredDrivers.length === 0 ? (
          <div
            style={{
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              justifyContent: 'center',
              padding: 'var(--spacing-xl)',
              color: 'var(--color-gray-500)',
            }}
          >
            <User size={48} style={{ marginBottom: 'var(--spacing-md)', opacity: 0.5 }} />
            <p style={{ fontSize: 'var(--font-size-sm)', textAlign: 'center' }}>
              Aucun livreur trouvé
            </p>
          </div>
        ) : (
          filteredDrivers.map((driver) => (
            <div
              key={driver.id}
              style={{
                padding: 'var(--spacing-md)',
                border: '1px solid var(--color-gray-200)',
                borderRadius: 'var(--radius-md)',
                backgroundColor: driver.isAvailable ? 'var(--color-white)' : 'var(--color-gray-50)',
                transition: 'all var(--transition-base)',
              }}
            >
              {/* Header */}
              <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 'var(--spacing-sm)' }}>
                <div style={{ flex: 1 }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginBottom: 'var(--spacing-xs)' }}>
                    <User size={16} style={{ color: 'var(--color-gray-600)' }} />
                    <span style={{ fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      {driver.nom}
                    </span>
                  </div>
                  <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                    ID: {driver.id}
                  </div>
                </div>
                {driver.isAvailable ? (
                  <Badge variant="success">
                    <CheckCircle size={12} style={{ marginRight: '4px' }} />
                    Disponible
                  </Badge>
                ) : (
                  <Badge variant="default">Occupé</Badge>
                )}
              </div>

              {/* Info */}
              <div style={{ display: 'flex', gap: 'var(--spacing-md)', marginBottom: 'var(--spacing-sm)', fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)' }}>
                <div>
                  <Truck size={12} style={{ display: 'inline', marginRight: '4px' }} />
                  {driver.vehiculeType}
                </div>
                <div>Missions: {driver.missionsEnCours || 0}</div>
                {driver.distanceFromPickup != null && (
                  <div>~{driver.distanceFromPickup} km</div>
                )}
              </div>

              {/* Action */}
              <Button
                variant={driver.isAvailable ? 'primary' : 'secondary'}
                size="sm"
                onClick={() => onAssignDriver(driver.id)}
                disabled={!driver.isAvailable || !selectedMissionId}
                style={{ width: '100%' }}
              >
                {driver.isAvailable ? 'Assigner' : 'Non disponible'}
              </Button>
            </div>
          ))
        )}
      </div>
    </div>
  );
}
