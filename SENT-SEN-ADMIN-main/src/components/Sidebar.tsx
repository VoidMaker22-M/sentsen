/**
 * Sidebar Admin SENT SEN - Professionnelle
 * Fond sombre, accent rouge uniquement sur élément actif
 */

import { NavLink } from 'react-router-dom';
import {
  LayoutDashboard,
  Users,
  ShoppingCart,
  Truck,
  CreditCard,
  Wallet,
  Store,
  Package,
  MessageSquare,
  Bell,
  LogOut
} from 'lucide-react';
import { useAuth } from '@/hooks/useAuth';

interface NavItem {
  path: string;
  label: string;
  icon: React.ComponentType<{ size?: number | string }>;
}

const navItems: NavItem[] = [
  { path: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { path: '/users', label: 'Utilisateurs', icon: Users },
  { path: '/commandes', label: 'Commandes', icon: ShoppingCart },
  { path: '/livraisons', label: 'Livraisons', icon: Truck },
  { path: '/paiements', label: 'Paiements', icon: CreditCard },
  { path: '/treasury', label: 'Trésorerie', icon: Wallet },
  { path: '/enseignes', label: 'Enseignes', icon: Store },
  { path: '/catalogue', label: 'Catalogue', icon: Package },
  { path: '/communication', label: 'Communication', icon: MessageSquare },
  { path: '/alertes', label: 'Alertes', icon: Bell },
];

export function Sidebar() {
  const { logout } = useAuth();

  return (
    <aside
      style={{
        position: 'fixed',
        left: 0,
        top: 0,
        bottom: 0,
        width: 'var(--sidebar-width)',
        backgroundColor: '#111827', // Gris très foncé
        display: 'flex',
        flexDirection: 'column',
        zIndex: 999,
        boxShadow: '2px 0 8px rgba(0, 0, 0, 0.1)',
      }}
    >
      {/* Logo / Header */}
      <div
        style={{
          padding: 'var(--spacing-xl) var(--spacing-lg)',
          borderBottom: '1px solid rgba(255, 255, 255, 0.1)',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-md)' }}>
          <div
            style={{
              width: '40px',
              height: '40px',
              backgroundColor: 'var(--color-primary)',
              borderRadius: 'var(--radius-md)',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: 'var(--color-white)',
              fontWeight: 'bold',
              fontSize: 'var(--font-size-xl)',
            }}
          >
            S
          </div>
          <div>
            <div style={{ fontWeight: '700', fontSize: 'var(--font-size-lg)', color: 'var(--color-white)' }}>
              SENT SEN
            </div>
            <div style={{ fontSize: 'var(--font-size-xs)', color: 'rgba(255, 255, 255, 0.5)' }}>
              Administration
            </div>
          </div>
        </div>
      </div>

      {/* Navigation */}
      <nav style={{ flex: 1, padding: 'var(--spacing-lg) var(--spacing-md)', overflowY: 'auto' }}>
        {navItems.map((item) => {
          const Icon = item.icon;
          return (
            <NavLink
              key={item.path}
              to={item.path}
              style={({ isActive }) => ({
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--spacing-md)',
                padding: 'var(--spacing-md)',
                borderRadius: 'var(--radius-md)',
                marginBottom: 'var(--spacing-xs)',
                textDecoration: 'none',
                color: isActive ? 'var(--color-white)' : 'rgba(255, 255, 255, 0.7)',
                backgroundColor: isActive ? 'var(--color-primary)' : 'transparent',
                fontWeight: isActive ? '600' : '500',
                fontSize: 'var(--font-size-sm)',
                transition: 'all var(--transition-base)',
                position: 'relative',
              })}
              onMouseEnter={(e) => {
                const isActive = e.currentTarget.getAttribute('aria-current') === 'page';
                if (!isActive) {
                  e.currentTarget.style.backgroundColor = 'rgba(255, 255, 255, 0.05)';
                  e.currentTarget.style.color = 'var(--color-white)';
                }
              }}
              onMouseLeave={(e) => {
                const isActive = e.currentTarget.getAttribute('aria-current') === 'page';
                if (!isActive) {
                  e.currentTarget.style.backgroundColor = 'transparent';
                  e.currentTarget.style.color = 'rgba(255, 255, 255, 0.7)';
                }
              }}
            >
              <Icon size={20} />
              <span>{item.label}</span>
            </NavLink>
          );
        })}
      </nav>

      {/* Logout */}
      <div style={{ padding: 'var(--spacing-md)', borderTop: '1px solid rgba(255, 255, 255, 0.1)' }}>
        <button
          onClick={logout}
          style={{
            width: '100%',
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--spacing-md)',
            padding: 'var(--spacing-md)',
            borderRadius: 'var(--radius-md)',
            border: 'none',
            backgroundColor: 'transparent',
            color: 'rgba(255, 255, 255, 0.7)',
            fontWeight: '500',
            fontSize: 'var(--font-size-sm)',
            cursor: 'pointer',
            transition: 'all var(--transition-base)',
          }}
          onMouseEnter={(e) => {
            e.currentTarget.style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
            e.currentTarget.style.color = 'var(--color-error)';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.backgroundColor = 'transparent';
            e.currentTarget.style.color = 'rgba(255, 255, 255, 0.7)';
          }}
        >
          <LogOut size={20} />
          <span>Déconnexion</span>
        </button>
      </div>
    </aside>
  );
}
