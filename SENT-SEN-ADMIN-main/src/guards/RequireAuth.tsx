/**
 * Guard : Requiert une authentification valide
 * Redirige vers /login si non authentifié
 */

import { Navigate, Outlet } from 'react-router-dom';
import { authService } from '@/services/auth.service';

export function RequireAuth() {
  const isAuthenticated = authService.isAuthenticated();

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  return <Outlet />;
}
