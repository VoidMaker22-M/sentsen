/**
 * Guard : Requiert ROLE_ADMIN
 * Redirige vers /login si non authentifié
 * Note: La vérification du rôle est faite côté backend (toutes les routes /api/admin/*)
 * Ici on vérifie juste l'authentification
 */

import { Navigate, Outlet } from 'react-router-dom';
import { authService } from '@/services/auth.service';

export function AdminRoute() {
  const isAuthenticated = authService.isAuthenticated();

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  // Pour l'instant, on vérifie seulement l'authentification
  // La vérification du rôle ADMIN est faite côté backend
  return <Outlet />;
}
