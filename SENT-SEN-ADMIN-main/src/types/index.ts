/**
 * Types DTO basés sur le backend Symfony réel
 * Ne pas inventer de champs - strictement conforme au backend
 */

// ============ AUTH ============

export interface LoginRequest {
  email: string;
  password: string;
}

export interface LoginResponse {
  token: string;
  refresh_token: string;
}

export interface RefreshTokenRequest {
  refresh_token: string;
}

export interface RefreshTokenResponse {
  token: string;
  refresh_token: string;
}

// ============ COMMON ============

export interface PaginatedResponse<T> {
  items: T[];
  page: number;
  limit: number;
  total: number;
  totalPages: number;
}

export interface ApiError {
  error: string;
  details?: Record<string, string[]>;
}

export interface ApiSuccess<T = unknown> {
  success: boolean;
  message?: string;
  data?: T;
}

// ============ USER ============

export type UserRole = 'ROLE_CLIENT' | 'ROLE_ENSEIGNE' | 'ROLE_LIVREUR' | 'ROLE_ADMIN' | 'ROLE_USER';

export interface User {
  id: number;
  email: string;
  telephone: string;
  roles: UserRole[];
  isActive: boolean;
  createdAt: string; // ISO8601
  fcmToken: string | null;
  // Relations (détail uniquement)
  client?: {
    id: number;
    fullName: string;
    loyaltyPoints: number;
    avatarUrl: string | null;
  };
  enseigne?: {
    id: number;
    tradeName: string;
    isOpen: boolean;
    address: string;
  };
  livreur?: {
    id: number;
    vehiculeType: string;
    isAvailable: boolean;
    licenseId: string | null;
  };
  administrateur?: {
    id: number;
    fullName: string;
    level: number;
  };
}

export interface UserListFilters extends Record<string, unknown> {
  role?: UserRole;
  q?: string; // email ou téléphone
  isActive?: boolean;
  page?: number;
  limit?: number;
}

// ============ COMMANDE ============

export type CommandeStatut =
  | 'BROUILLON'
  | 'A_VALIDER'
  | 'VALIDEE'
  | 'PAYEE'
  | 'EN_PREPARATION'
  | 'EN_LIVRAISON'
  | 'REMISE_LIVREUR'
  | 'LIVREE'
  | 'ANNULEE';

export interface Commande {
  id: number;
  statut: CommandeStatut;
  total: number;
  totalProduits: number;
  totalLivraison: number;
  deliveryAddress: string | null;
  deliveryCoordinates: {
    lat: number;
    lng: number;
  } | null;
  createdAt: string; // ISO8601
  paidAt: string | null; // ISO8601
  canceledAt: string | null; // ISO8601
  client: {
    id: number;
    fullName: string;
    email: string;
  };
  paiement: {
    id: number;
    methode: PaiementMethode;
    statut: PaiementStatut;
    reference: string;
  } | null;
  // Relations (détail uniquement)
  sousCommandes?: SousCommande[];
}

export interface SousCommande {
  id: number;
  statut: SousCommandeStatut;
  prepEtaMinutes: number | null;
  enseigne: {
    id: number;
    tradeName: string;
  };
  livraison: {
    id: number;
    statut: LivraisonStatut;
  } | null;
  lignes: {
    id: number;
    produit: {
      id: number;
      name: string;
    };
    quantity: number;
    unitPrice: number;
    totalLigne: number;
  }[];
}

export type SousCommandeStatut =
  | 'A_VALIDER'
  | 'VALIDEE'
  | 'EN_PREPARATION'
  | 'PRETE'
  | 'REMISE_LIVREUR'
  | 'RECUPEREE'
  | 'LIVREE'
  | 'ANNULEE';

export interface CommandeListFilters extends Record<string, unknown> {
  statut?: CommandeStatut;
  dateFrom?: string; // ISO8601
  dateTo?: string; // ISO8601
  clientId?: number;
  enseigneId?: number;
  q?: string; // Search query
  page?: number;
  limit?: number;
}

// ============ LIVRAISON ============

export type LivraisonStatut =
  | 'A_AFFECTER'
  | 'ASSIGNEE'
  | 'RECUPEREE'
  | 'EN_COURS'
  | 'EN_ROUTE_CLIENT'
  | 'EN_ATTENTE_CLIENT'
  | 'LIVREE'
  | 'ECHEC';

export interface Livraison {
  id: number;
  statut: LivraisonStatut;
  pickupAt: string | null; // ISO8601
  deliveredAt: string | null; // ISO8601
  createdAt: string | null; // ISO8601
  vehiculeRequis: string | null;
  distanceTotaleKm: number | null;
  commande: {
    id: number;
    statut: CommandeStatut;
    total: number;
  };
  livreur: {
    id: number;
    vehiculeType: string;
    isAvailable: boolean;
  } | null;
}

export interface LivraisonListFilters extends Record<string, unknown> {
  statut?: LivraisonStatut;
  dateFrom?: string; // ISO8601
  dateTo?: string; // ISO8601
  livreurId?: number;
  q?: string; // Search query
  page?: number;
  limit?: number;
}

// ============ PAIEMENT ============

export type PaiementStatut = 'INITIE' | 'EN_ATTENTE' | 'SUCCES' | 'ECHEC';

export type PaiementMethode = 'OM' | 'WAVE' | 'FREE' | 'CASH';

export interface Paiement {
  id: number;
  methode: PaiementMethode;
  statut: PaiementStatut;
  reference: string;
  updatedAt: string; // ISO8601
  commande: {
    id: number;
    statut: CommandeStatut;
    total: number;
  };
  payload?: Record<string, unknown>; // JSON metadata (détail uniquement)
}

export interface PaiementListFilters extends Record<string, unknown> {
  statut?: PaiementStatut;
  methode?: PaiementMethode;
  dateFrom?: string; // ISO8601
  dateTo?: string; // ISO8601
  page?: number;
  limit?: number;
}

// ============ ENSEIGNE ============

export interface Enseigne {
  id: number;
  tradeName: string;
  isOpen: boolean; // ⚠️ Response contient "isOpen", pas "isActive"
  address: string;
  latitude: number | null;
  longitude: number | null;
  avgPreparationsMinutes: number | null;
  user: {
    id: number;
    email: string;
  };
  category: {
    id: number;
    name: string;
  } | null;
}

export interface EnseigneListFilters extends Record<string, unknown> {
  q?: string; // nom ou adresse
  isActive?: boolean; // ⚠️ Request utilise "isActive", mais mappe sur "isOpen"
  page?: number;
  limit?: number;
}

// ============ PRODUIT ============

export interface Produit {
  id: number;
  name: string;
  description: string | null;
  price: number;
  stock: number;
  isAvailable: boolean; // ⚠️ Response contient "isAvailable", pas "isActive"
  imageUrl: string | null;
  enseigne: {
    id: number;
    tradeName: string;
  };
  category: {
    id: number;
    name: string;
  } | null;
}

export interface ProduitListFilters extends Record<string, unknown> {
  q?: string; // nom ou description
  enseigneId?: number;
  isActive?: boolean; // ⚠️ Request utilise "isActive", mais mappe sur "isAvailable"
  page?: number;
  limit?: number;
}

// ============ ACTIONS ADMIN ============

export interface AdminActionRequest {
  motif: string; // 10-500 caractères
  force?: boolean; // pour suspend/cancel uniquement
}

export interface AdminToggleActiveRequest {
  isActive: boolean;
  motif: string; // 10-500 caractères
}

export interface AdminReassignRequest {
  livreurId: number;
  motif: string; // 10-500 caractères
}

export interface AdminRefundRequest {
  motif: string; // 10-500 caractères
  amount?: number; // optionnel
}

export interface AdminActionResponse {
  success: boolean;
  message: string;
  [key: string]: unknown; // user, enseigne, produit, commande, livraison, paiement selon l'action
}
