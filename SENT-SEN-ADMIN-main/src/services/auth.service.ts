/**
 * Service d'authentification
 * Gère login, logout, refresh token, et stockage
 */

import { LoginRequest, LoginResponse, RefreshTokenRequest, RefreshTokenResponse } from '@/types';
import { apiClient } from '@/api/client';
import { storage } from '@/utils/storage';

class AuthService {
  /**
   * Connexion admin
   */
  async login(credentials: LoginRequest): Promise<LoginResponse> {
    const response = await apiClient.post<LoginResponse>('/api/auth/login', credentials);
    const { token, refresh_token } = response.data;

    // Stocker les tokens
    storage.setAccessToken(token);
    storage.setRefreshToken(refresh_token);

    return response.data;
  }

  /**
   * Déconnexion
   */
  logout(): void {
    storage.clearTokens();
    // Redirection gérée par le composant/guard
  }

  /**
   * Refresh token
   * @returns Nouveau access token
   * @throws Error si le refresh échoue
   */
  async refreshToken(): Promise<string> {
    const refreshToken = storage.getRefreshToken();
    if (!refreshToken) {
      throw new Error('No refresh token available');
    }

    try {
      const response = await apiClient.post<RefreshTokenResponse>(
        '/api/token/refresh',
        { refresh_token: refreshToken } as RefreshTokenRequest,
      );

      const { token, refresh_token } = response.data;

      // Mettre à jour les tokens
      storage.setAccessToken(token);
      if (refresh_token) {
        storage.setRefreshToken(refresh_token);
      }

      return token;
    } catch (error) {
      // Si le refresh échoue, nettoyer et lancer l'erreur
      storage.clearTokens();
      throw error;
    }
  }

  /**
   * Vérifie si l'utilisateur est authentifié
   */
  isAuthenticated(): boolean {
    return storage.hasTokens();
  }

  /**
   * Récupère le token actuel (sans refresh)
   */
  getAccessToken(): string | null {
    return storage.getAccessToken();
  }
}

export const authService = new AuthService();
