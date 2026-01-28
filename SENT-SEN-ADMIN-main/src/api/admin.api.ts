/**
 * Client API pour les endpoints Admin
 * Tous les endpoints nécessitent ROLE_ADMIN (géré par le backend)
 */

import { apiClient, buildQueryParams } from './client';
import {
  PaginatedResponse,
  User,
  UserListFilters,
  Commande,
  CommandeListFilters,
  Livraison,
  LivraisonListFilters,
  Paiement,
  PaiementListFilters,
  Enseigne,
  EnseigneListFilters,
  Produit,
  ProduitListFilters,
  AdminActionRequest,
  AdminActionResponse,
  AdminToggleActiveRequest,
  AdminReassignRequest,
  AdminRefundRequest,
} from '@/types';

// ============ USERS ============

export const adminUsersApi = {
  list: (filters?: UserListFilters) => {
    const query = buildQueryParams(filters || {});
    return apiClient.get<PaginatedResponse<User>>(`/api/admin/users?${query}`);
  },

  getById: (id: number) => {
    return apiClient.get<User>(`/api/admin/users/${id}`);
  },

  suspend: (id: number, data: AdminActionRequest) => {
    return apiClient.patch<AdminActionResponse>(`/api/admin/users/${id}/suspend`, data);
  },

  restore: (id: number, data: AdminActionRequest) => {
    return apiClient.patch<AdminActionResponse>(`/api/admin/users/${id}/restore`, data);
  },
};

// ============ COMMANDES ============

export const adminCommandesApi = {
  list: (filters?: CommandeListFilters) => {
    const query = buildQueryParams(filters || {});
    return apiClient.get<PaginatedResponse<Commande>>(`/api/admin/commandes?${query}`);
  },

  getById: (id: number) => {
    return apiClient.get<Commande>(`/api/admin/commandes/${id}`);
  },

  cancel: (id: number, data: AdminActionRequest) => {
    return apiClient.patch<AdminActionResponse>(`/api/admin/commandes/${id}/cancel`, data);
  },
};

// ============ LIVRAISONS ============

export const adminLivraisonsApi = {
  list: (filters?: LivraisonListFilters) => {
    const query = buildQueryParams(filters || {});
    return apiClient.get<PaginatedResponse<Livraison>>(`/api/admin/livraisons?${query}`);
  },

  getById: (id: number) => {
    return apiClient.get<Livraison>(`/api/admin/livraisons/${id}`);
  },

  reassign: (id: number, data: AdminReassignRequest) => {
    return apiClient.patch<AdminActionResponse>(`/api/admin/livraisons/${id}/reassign`, data);
  },

  markFailed: (id: number, data: AdminActionRequest) => {
    return apiClient.patch<AdminActionResponse>(`/api/admin/livraisons/${id}/mark-failed`, data);
  },

  manualValidate: (id: number, data: AdminActionRequest) => {
    return apiClient.patch<AdminActionResponse>(`/api/admin/livraisons/${id}/manual-validate`, data);
  },
};

// ============ PAIEMENTS ============

export const adminPaiementsApi = {
  list: (filters?: PaiementListFilters) => {
    const query = buildQueryParams(filters || {});
    return apiClient.get<PaginatedResponse<Paiement>>(`/api/admin/paiements?${query}`);
  },

  getById: (id: number) => {
    return apiClient.get<Paiement>(`/api/admin/paiements/${id}`);
  },

  markDisputed: (id: number, data: AdminActionRequest) => {
    return apiClient.patch<AdminActionResponse>(`/api/admin/paiements/${id}/mark-disputed`, data);
  },

  requestRefund: (id: number, data: AdminRefundRequest) => {
    return apiClient.post<AdminActionResponse>(`/api/admin/paiements/${id}/refund-request`, data);
  },
};

// ============ ENSEIGNES ============

export const adminEnseignesApi = {
  list: (filters?: EnseigneListFilters) => {
    const query = buildQueryParams(filters || {});
    return apiClient.get<PaginatedResponse<Enseigne>>(`/api/admin/enseignes?${query}`);
  },

  toggleActive: (id: number, data: AdminToggleActiveRequest) => {
    // ⚠️ Request utilise "isActive" mais backend mappe sur "isOpen"
    return apiClient.patch<AdminActionResponse>(`/api/admin/enseignes/${id}/toggle-active`, data);
  },
};

// ============ PRODUITS ============

export const adminProduitsApi = {
  list: (filters?: ProduitListFilters) => {
    const query = buildQueryParams(filters || {});
    return apiClient.get<PaginatedResponse<Produit>>(`/api/admin/produits?${query}`);
  },

  toggleActive: (id: number, data: AdminToggleActiveRequest) => {
    // ⚠️ Request utilise "isActive" mais backend mappe sur "isAvailable"
    return apiClient.patch<AdminActionResponse>(`/api/admin/produits/${id}/toggle-active`, data);
  },
};

// ============ CATÉGORIES ============

export const adminCategoriesApi = {
  list: () => {
    return apiClient.get<any[]>(`/api/categories`);
  },

  create: (data: any) => {
    return apiClient.post<any>(`/api/admin/categories`, data);
  },

  update: (id: number, data: any) => {
    return apiClient.patch<any>(`/api/admin/categories/${id}`, data);
  },

  delete: (id: number) => {
    return apiClient.delete<void>(`/api/admin/categories/${id}`);
  },
};
