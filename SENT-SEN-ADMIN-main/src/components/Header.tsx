/**
 * Header Admin SENT SEN - Simple et sobre
 */

import { useLocation } from 'react-router-dom';

const pageTitles: Record<string, string> = {
  '/dashboard': 'Dashboard',
  '/users': 'Utilisateurs',
  '/commandes': 'Commandes',
  '/livraisons': 'Livraisons',
  '/paiements': 'Paiements',
  '/enseignes': 'Enseignes',
  '/produits': 'Produits',
};

export function Header() {
  const location = useLocation();
  const pageTitle = pageTitles[location.pathname] || 'Administration';

  return (
    <header
      style={{
        position: 'fixed',
        top: 0,
        left: 'var(--sidebar-width)',
        right: 0,
        height: 'var(--header-height)',
        backgroundColor: 'var(--color-white)',
        borderBottom: '1px solid var(--color-gray-200)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        padding: '0 var(--spacing-2xl)',
        zIndex: 100,
      }}
    >
      <div>
        <h1
          style={{
            fontSize: 'var(--font-size-2xl)',
            fontWeight: '700',
            color: 'var(--color-gray-900)',
            margin: 0,
          }}
        >
          {pageTitle}
        </h1>
      </div>

      {/* Zone actions (vide pour l'instant, peut être étendue) */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-md)' }}>
        {/* Placeholder pour actions futures (notifications, profil, etc.) */}
      </div>
    </header>
  );
}
