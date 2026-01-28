/**
 * Layout principal Admin SENT SEN
 */

import { Outlet } from 'react-router-dom';
import { Sidebar } from './Sidebar';
import { Header } from './Header';

export function Layout() {
  return (
    <div style={{ display: 'flex', minHeight: '100vh' }}>
      <Sidebar />
      <div
        style={{
          marginLeft: 'var(--sidebar-width)',
          flex: 1,
          display: 'flex',
          flexDirection: 'column',
          minHeight: '100vh',
        }}
      >
        <Header />
        <main
          style={{
            marginTop: 'var(--header-height)',
            padding: 'var(--spacing-xl)',
            flex: 1,
            animation: 'fadeIn var(--transition-base)',
          }}
        >
          <Outlet />
        </main>
      </div>
    </div>
  );
}
