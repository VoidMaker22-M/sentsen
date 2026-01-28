/**
 * Client API pour les endpoints publics (non authentifiés)
 */

import { apiClient, buildQueryParams } from './client';

// ============ CATEGORIES ============

export interface Category {
  id: number;
  name: string;
  type: 'primary' | 'secondary';
  parentId: number | null;
  children?: Category[];
}

export interface CategoryListFilters extends Record<string, unknown> {
  type?: 'primary' | 'secondary';
  tree?: 1 | 0;
}

// ✅ AJOUT : Interface pour la réponse de liste
export interface CategoryListResponse {
  items: Category[];
}

export const publicApi = {
  categories: {
    list: (filters?: CategoryListFilters) => {
      const query = buildQueryParams(filters || {});
      // ✅ CORRECTION : Type de retour correspond maintenant à la vraie structure
      return apiClient.get<CategoryListResponse>(`/api/categories?${query}`);
    },
  },
};