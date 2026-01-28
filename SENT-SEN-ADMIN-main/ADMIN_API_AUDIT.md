# ADMIN API AUDIT - SENT SEN

**Date:** 2026-01-12
**Version Admin:** 1.0.0
**Objectif:** Inventaire complet des endpoints utilisés par l'interface d'administration

---

## Section 0: Contexte Technique

### Configuration
- **Base URL:** `VITE_API_BASE_URL` (variable d'environnement)
- **URL locale par défaut:** `http://localhost:3000`
- **Authentification:** JWT Bearer Token
- **Format:** JSON (Content-Type: application/json)
- **CORS:** À configurer côté backend pour autoriser l'origine admin

### Client HTTP
- **Librairie:** Axios via `src/api/client.ts`
- **Intercepteurs:**
  - Request: Injection automatique du token Bearer depuis localStorage
  - Response: Gestion centralisée des erreurs 401 (redirection login)

### Pagination Standard
Format attendu pour toutes les listes paginées:
```typescript
{
  items: T[],
  total: number,
  page: number,
  limit: number,
  totalPages?: number
}
```

---

## Section 1: Endpoints EXISTANTS (Implémentés et utilisés)

### 1.1 AUTH

#### POST /api/auth/login
- **Page:** LoginPage
- **Utilité:** Authentification admin
- **Request:**
  ```json
  {
    "email": "string",
    "password": "string"
  }
  ```
- **Response:**
  ```json
  {
    "access_token": "string",
    "user": {
      "id": number,
      "email": "string",
      "role": "ADMIN" | "SUPER_ADMIN",
      "firstName": "string",
      "lastName": "string"
    }
  }
  ```
- **Source:** `src/api/auth.api.ts`, `src/pages/LoginPage.tsx`
- **Notes:** Token stocké dans localStorage, pas de refresh token pour l'instant

---

### 1.2 UTILISATEURS

#### GET /api/admin/users
- **Page:** UsersPage (liste + filtres)
- **Utilité:** Liste paginée des utilisateurs avec filtres
- **Query Params:**
  - `page`: number (défaut: 1)
  - `limit`: number (défaut: 20)
  - `q`: string (recherche nom/email)
  - `role`: "CLIENT" | "ENSEIGNE" | "LIVREUR" | "ADMIN"
  - `isActive`: boolean
  - `isBlocked`: boolean
- **Response:** PaginatedResponse<User>
- **Source:** `src/api/admin.api.ts:adminUsersApi.list()`, `src/pages/UsersPage.tsx`
- **Notes:** Filtrage côté backend attendu pour tous les query params

#### GET /api/admin/users/:id
- **Page:** UsersPage (détails)
- **Utilité:** Détails complets d'un utilisateur
- **Response:** User (avec relations complètes)
- **Source:** `src/api/admin.api.ts:adminUsersApi.getById()`
- **Notes:** Inclut commandes, livraisons, paiements selon le rôle

---

### 1.3 ENSEIGNES

#### GET /api/admin/enseignes
- **Page:** EnseignesPage (liste + filtres)
- **Utilité:** Liste paginée des enseignes
- **Query Params:**
  - `page`: number
  - `limit`: number
  - `q`: string (recherche tradeName/legalName/email)
  - `isActive`: boolean
  - `isBlocked`: boolean
  - `verificationStatus`: "PENDING" | "APPROVED" | "REJECTED"
- **Response:** PaginatedResponse<Enseigne>
- **Source:** `src/api/admin.api.ts:adminEnseignesApi.list()`, `src/pages/EnseignesPage.tsx`

#### GET /api/admin/enseignes/:id
- **Page:** EnseignesPage (drawer détails)
- **Utilité:** Détails complets enseigne
- **Response:** Enseigne (avec produits, stats, documents)
- **Source:** `src/api/admin.api.ts:adminEnseignesApi.getById()`

#### PATCH /api/admin/enseignes/:id/toggle-active
- **Page:** EnseignesPage (actions)
- **Utilité:** Activer/Désactiver une enseigne
- **Request:**
  ```json
  {
    "isActive": boolean,
    "motif": "string"
  }
  ```
- **Response:** Enseigne mise à jour
- **Source:** `src/api/admin.api.ts:adminEnseignesApi.toggleActive()`

#### PATCH /api/admin/enseignes/:id/toggle-block
- **Page:** EnseignesPage (actions)
- **Utilité:** Bloquer/Débloquer une enseigne
- **Request:**
  ```json
  {
    "isBlocked": boolean,
    "motif": "string"
  }
  ```
- **Response:** Enseigne mise à jour
- **Source:** `src/api/admin.api.ts:adminEnseignesApi.toggleBlock()`

---

### 1.4 PRODUITS/CATALOGUE

#### GET /api/admin/produits
- **Page:** CataloguePage (onglet Produits)
- **Utilité:** Liste paginée des produits multi-enseignes
- **Query Params:**
  - `page`: number
  - `limit`: number
  - `q`: string (recherche nom/description)
  - `enseigneId`: number
  - `categorieId`: number
  - `isActive`: boolean (isAvailable côté modèle)
- **Response:** PaginatedResponse<Produit>
- **Source:** `src/api/admin.api.ts:adminProduitsApi.list()`, `src/pages/CataloguePage.tsx`
- **Notes:** `isActive` dans request mais `isAvailable` dans modèle (mapping requis)

#### PATCH /api/admin/produits/:id/toggle-active
- **Page:** CataloguePage (actions produit), ProduitsPage
- **Utilité:** Activer/Désactiver un produit
- **Request:**
  ```json
  {
    "isActive": boolean,
    "motif": "string"
  }
  ```
- **Response:** Produit mis à jour
- **Source:** `src/api/admin.api.ts:adminProduitsApi.toggleActive()`, `src/pages/ProduitsPage.tsx`
- **Notes:** Backend doit mapper `isActive` → `isAvailable`

#### GET /api/categories
- **Page:** CataloguePage (dropdown catégories)
- **Utilité:** Liste des catégories globales
- **Response:** Category[]
- **Source:** CataloguePage.tsx (fetch direct), `src/api/admin.api.ts` (adminCategoriesApi défini mais non utilisé)
- **Notes:** Endpoint public, pas de pagination

---

### 1.5 COMMANDES

#### GET /api/admin/commandes
- **Page:** CommandesPage (liste + filtres)
- **Utilité:** Liste paginée des commandes
- **Query Params:**
  - `page`: number
  - `limit`: number
  - `q`: string (recherche ID, client, enseigne)
  - `status`: "PENDING" | "CONFIRMED" | "PREPARING" | "READY" | "IN_DELIVERY" | "DELIVERED" | "CANCELLED"
  - `dateFrom`: ISO date
  - `dateTo`: ISO date
- **Response:** PaginatedResponse<Commande>
- **Source:** `src/api/admin.api.ts:adminCommandesApi.list()`, `src/pages/CommandesPage.tsx`

#### GET /api/admin/commandes/:id
- **Page:** CommandesPage (drawer détails)
- **Utilité:** Détails complets d'une commande
- **Response:** Commande (avec items, client, enseigne, livreur, paiement, livraison)
- **Source:** `src/api/admin.api.ts:adminCommandesApi.getById()`

---

### 1.6 LIVRAISONS

#### GET /api/admin/livraisons
- **Page:** LivraisonsPage (liste + filtres)
- **Utilité:** Liste paginée des livraisons
- **Query Params:**
  - `page`: number
  - `limit`: number
  - `status`: "PENDING" | "ASSIGNED" | "IN_PROGRESS" | "DELIVERED" | "FAILED"
  - `livreurId`: number
  - `dateFrom`: ISO date
  - `dateTo`: ISO date
- **Response:** PaginatedResponse<Livraison>
- **Source:** `src/api/admin.api.ts:adminLivraisonsApi.list()`, `src/pages/LivraisonsPage.tsx`

#### GET /api/admin/livraisons/:id
- **Page:** LivraisonsPage (drawer détails)
- **Utilité:** Détails complets d'une livraison
- **Response:** Livraison (avec commande, livreur, tracking)
- **Source:** `src/api/admin.api.ts:adminLivraisonsApi.getById()`

---

### 1.7 PAIEMENTS

#### GET /api/admin/paiements
- **Page:** PaiementsPage (onglet Transactions)
- **Utilité:** Liste paginée des transactions
- **Query Params:**
  - `page`: number
  - `limit`: number
  - `method`: "WAVE" | "OM" | "CARD" | "CASH"
  - `status`: "PENDING" | "COMPLETED" | "FAILED" | "REFUNDED"
  - `dateFrom`: ISO date
  - `dateTo`: ISO date
- **Response:** PaginatedResponse<Paiement>
- **Source:** `src/api/admin.api.ts:adminPaiementsApi.list()`, `src/pages/PaiementsPage.tsx`

---

## Section 2: Endpoints MANQUANTS (Nécessaires pour admin 100% fonctionnel)

### 2.1 DASHBOARD (P1 - Pilotage)

#### GET /api/admin/dashboard/overview
- **Priorité:** P1
- **Page:** DashboardPage
- **Utilité:** KPIs globaux temps réel
- **Response attendu:**
  ```json
  {
    "totalRevenue": number,
    "totalOrders": number,
    "activeUsers": number,
    "pendingOrders": number,
    "revenueGrowth": number,
    "ordersGrowth": number
  }
  ```
- **Notes:** Calculs côté backend avec cache, refresh toutes les 5-10 min

#### GET /api/admin/dashboard/revenue-chart
- **Priorité:** P1
- **Page:** DashboardPage (graphique CA)
- **Query Params:** `period`: "7d" | "30d" | "90d" | "custom", `from`, `to`
- **Response:**
  ```json
  {
    "data": [
      { "date": "2026-01-01", "amount": 125000 },
      ...
    ]
  }
  ```

#### GET /api/admin/dashboard/orders-distribution
- **Priorité:** P1
- **Page:** DashboardPage (répartition statuts)
- **Response:**
  ```json
  {
    "PENDING": 12,
    "CONFIRMED": 45,
    "IN_DELIVERY": 23,
    "DELIVERED": 189,
    "CANCELLED": 8
  }
  ```

---

### 2.2 UTILISATEURS (P0/P1)

#### PATCH /api/admin/users/:id/toggle-active (P0)
- **Priorité:** P0 (action critique)
- **Page:** UsersPage
- **Request:**
  ```json
  {
    "isActive": boolean,
    "motif": "string"
  }
  ```
- **Response:** User mis à jour

#### PATCH /api/admin/users/:id/toggle-block (P0)
- **Priorité:** P0
- **Page:** UsersPage
- **Request:**
  ```json
  {
    "isBlocked": boolean,
    "motif": "string"
  }
  ```
- **Response:** User mis à jour

#### GET /api/admin/users/:id/orders (P1)
- **Priorité:** P1
- **Page:** UsersPage (drawer détails)
- **Query Params:** `page`, `limit`, `status`
- **Response:** PaginatedResponse<Commande>

#### GET /api/admin/users/:id/stats (P1)
- **Priorité:** P1
- **Page:** UsersPage (drawer détails)
- **Response:**
  ```json
  {
    "totalOrders": number,
    "totalSpent": number,
    "averageOrderValue": number,
    "lastOrderDate": "ISO date"
  }
  ```

---

### 2.3 ENSEIGNES (P1)

#### GET /api/admin/enseignes/:id/stats (P1)
- **Priorité:** P1
- **Page:** EnseignesPage (drawer détails)
- **Response:**
  ```json
  {
    "totalProducts": number,
    "totalOrders": number,
    "totalRevenue": number,
    "averageRating": number,
    "commissionRate": number
  }
  ```

#### PATCH /api/admin/enseignes/:id/verify (P0)
- **Priorité:** P0 (onboarding critique)
- **Page:** EnseignesPage
- **Request:**
  ```json
  {
    "verificationStatus": "APPROVED" | "REJECTED",
    "motif": "string"
  }
  ```
- **Response:** Enseigne mise à jour

---

### 2.4 CATALOGUE (P1/P2)

#### GET /api/admin/catalogue/overview (P1)
- **Priorité:** P1
- **Page:** CataloguePage (KPIs)
- **Response:**
  ```json
  {
    "total": number,
    "disponibles": number,
    "indisponibles": number,
    "bloques": number,
    "sansImage": number
  }
  ```
- **Notes:** Actuellement calculé côté client depuis liste produits (inefficace)

#### DELETE /api/admin/produits/:id (P2)
- **Priorité:** P2
- **Page:** CataloguePage (action supprimer)
- **Notes:** Soft delete recommandé

#### POST /api/admin/categories (P2)
- **Priorité:** P2
- **Page:** CataloguePage (onglet Catégories)
- **Request:**
  ```json
  {
    "name": "string",
    "description": "string",
    "parentId": number | null
  }
  ```

#### PATCH /api/admin/categories/:id (P2)
#### DELETE /api/admin/categories/:id (P2)

#### GET /api/admin/enseignes/categories (P2)
- **Priorité:** P2
- **Page:** CataloguePage (onglet Catégories enseignes)
- **Utilité:** Catégories custom par enseigne
- **Response:**
  ```json
  [
    {
      "id": number,
      "enseigneId": number,
      "enseigneName": "string",
      "categoryName": "string",
      "produitCount": number
    }
  ]
  ```
- **Notes:** Mock actuellement

---

### 2.5 COMMANDES (P0/P1)

#### PATCH /api/admin/commandes/:id/assign-livreur (P0)
- **Priorité:** P0 (opération critique)
- **Page:** CommandesPage (action)
- **Request:**
  ```json
  {
    "livreurId": number
  }
  ```
- **Response:** Commande mise à jour

#### PATCH /api/admin/commandes/:id/cancel (P0)
- **Priorité:** P0
- **Page:** CommandesPage (action)
- **Request:**
  ```json
  {
    "motif": "string",
    "cancelledBy": "ADMIN"
  }
  ```
- **Response:** Commande mise à jour

#### GET /api/admin/commandes/:id/timeline (P1)
- **Priorité:** P1
- **Page:** CommandesPage (drawer détails)
- **Response:**
  ```json
  [
    {
      "timestamp": "ISO date",
      "event": "CREATED" | "CONFIRMED" | "ASSIGNED" | ...,
      "actor": "string",
      "details": "string"
    }
  ]
  ```

---

### 2.6 LIVRAISONS (P0/P1)

#### PATCH /api/admin/livraisons/:id/reassign (P0)
- **Priorité:** P0
- **Page:** LivraisonsPage (action)
- **Request:**
  ```json
  {
    "newLivreurId": number,
    "motif": "string"
  }
  ```
- **Response:** Livraison mise à jour

#### GET /api/admin/livraisons/:id/tracking (P1)
- **Priorité:** P1
- **Page:** LivraisonsPage (carte tracking)
- **Response:**
  ```json
  {
    "currentPosition": { "lat": number, "lng": number },
    "positions": [
      { "lat": number, "lng": number, "timestamp": "ISO date" }
    ],
    "estimatedArrival": "ISO date"
  }
  ```
- **Notes:** Nécessite WebSocket ou polling pour temps réel

#### GET /api/admin/livreurs/available (P0)
- **Priorité:** P0 (assignation commandes)
- **Page:** CommandesPage (sélection livreur)
- **Query Params:** `zone`, `vehicleType`
- **Response:**
  ```json
  [
    {
      "id": number,
      "name": "string",
      "currentOrders": number,
      "distance": number,
      "rating": number
    }
  ]
  ```

---

### 2.7 PAIEMENTS (P0/P1)

#### GET /api/admin/paiements/overview (P1)
- **Priorité:** P1
- **Page:** PaiementsPage (KPIs)
- **Response:**
  ```json
  {
    "totalProcessed": number,
    "totalPending": number,
    "totalFailed": number,
    "refunded": number,
    "availableToPay": number,
    "cashPendingDeposits": number
  }
  ```

#### GET /api/admin/payouts (P0)
- **Priorité:** P0
- **Page:** PaiementsPage (onglet Payouts)
- **Query Params:** `status`, `period`, `partnerType`: "ENSEIGNE" | "LIVREUR"
- **Response:**
  ```json
  [
    {
      "id": number,
      "partnerId": number,
      "partnerName": "string",
      "partnerType": "ENSEIGNE" | "LIVREUR",
      "amount": number,
      "status": "PENDING" | "SENT" | "COMPLETED" | "FAILED",
      "createdAt": "ISO date",
      "sentAt": "ISO date" | null
    }
  ]
  ```
- **Notes:** Mock actuellement

#### POST /api/admin/payouts/prepare (P0)
#### POST /api/admin/payouts/:id/send (P0)

#### GET /api/admin/ledger (P0)
- **Priorité:** P0
- **Page:** PaiementsPage (onglet Ledger)
- **Query Params:** `userId`, `status`, `from`, `to`, `partnerType`: "ENSEIGNE" | "LIVREUR"
- **Response:**
  ```json
  [
    {
      "id": number,
      "userId": number,
      "userName": "string",
      "partnerType": "ENSEIGNE" | "LIVREUR",
      "commandeId": number,
      "amount": number,
      "status": "PENDING" | "AVAILABLE" | "BLOCKED" | "PAID",
      "type": "CREDIT" | "DEBIT",
      "createdAt": "ISO date",
      "missionsSuspended": boolean
    }
  ]
  ```
- **Notes:** Mock actuellement, `missionsSuspended` uniquement pour livreurs

#### POST /api/admin/ledger/:entryId/block (P0)
- **Priorité:** P0
- **Page:** PaiementsPage (action Ledger)
- **Request:**
  ```json
  {
    "motif": "string"
  }
  ```

#### POST /api/admin/ledger/:entryId/unblock (P0)

#### POST /api/admin/livreurs/:userId/suspend (P0)
- **Priorité:** P0 (blocage missions livreur)
- **Page:** PaiementsPage (action Ledger pour livreurs)
- **Request:**
  ```json
  {
    "motif": "string"
  }
  ```

#### POST /api/admin/livreurs/:userId/unsuspend (P0)

#### GET /api/admin/cash-deposits (P1)
- **Priorité:** P1
- **Page:** PaiementsPage (onglet Cash Deposits)
- **Query Params:** `status`, `livreurId`, `from`, `to`
- **Response:**
  ```json
  [
    {
      "id": number,
      "commandeId": number,
      "livreurId": number,
      "livreurName": "string",
      "amount": number,
      "status": "PENDING" | "DEPOSITED" | "CONFIRMED",
      "createdAt": "ISO date"
    }
  ]
  ```
- **Notes:** Mock actuellement

#### POST /api/admin/cash-deposits/:id/confirm (P1)

#### POST /api/admin/paiements/:id/mark-disputed (P0)
- **Priorité:** P0
- **Page:** PaiementsPage (action transaction)
- **Request:**
  ```json
  {
    "motif": "string"
  }
  ```

#### POST /api/admin/paiements/:id/request-refund (P0)
- **Priorité:** P0
- **Request:**
  ```json
  {
    "amount": number,
    "motif": "string"
  }
  ```

---

### 2.8 TRÉSORERIE (P1)

#### GET /api/admin/treasury/overview (P1)
- **Priorité:** P1
- **Page:** TreasuryPage (KPIs)
- **Response:**
  ```json
  {
    "totalBalance": number,
    "availableBalance": number,
    "blockedFunds": number,
    "pendingPayouts": number
  }
  ```

#### GET /api/admin/treasury/movements (P1)
- **Priorité:** P1
- **Page:** TreasuryPage (historique mouvements)
- **Query Params:** `from`, `to`, `type`: "IN" | "OUT"
- **Response:**
  ```json
  [
    {
      "id": number,
      "type": "IN" | "OUT",
      "amount": number,
      "description": "string",
      "balance": number,
      "createdAt": "ISO date"
    }
  ]
  ```

---

### 2.9 COMMUNICATION (P1)

#### GET /api/admin/support/conversations (P1)
- **Priorité:** P1
- **Page:** CommunicationPage (onglet Support)
- **Query Params:** `status`: "OUVERT" | "EN_COURS" | "RESOLU" | "FERME", `q`
- **Response:**
  ```json
  [
    {
      "id": number,
      "userId": number,
      "userName": "string",
      "userType": "CLIENT" | "ENSEIGNE" | "LIVREUR",
      "subject": "string",
      "status": "OUVERT" | "EN_COURS" | "RESOLU" | "FERME",
      "priority": "BASSE" | "NORMALE" | "HAUTE",
      "lastMessageAt": "ISO date",
      "unreadCount": number
    }
  ]
  ```
- **Notes:** Mock actuellement

#### GET /api/admin/support/conversations/:id/messages (P1)
- **Response:**
  ```json
  [
    {
      "id": number,
      "conversationId": number,
      "senderId": number,
      "senderName": "string",
      "senderRole": "USER" | "ADMIN",
      "content": "string",
      "createdAt": "ISO date"
    }
  ]
  ```

#### POST /api/admin/support/conversations/:id/messages (P1)
- **Request:**
  ```json
  {
    "content": "string"
  }
  ```

#### PATCH /api/admin/support/conversations/:id/status (P1)
- **Request:**
  ```json
  {
    "status": "OUVERT" | "EN_COURS" | "RESOLU" | "FERME"
  }
  ```

#### POST /api/admin/notifications/broadcast (P1)
- **Priorité:** P1
- **Page:** CommunicationPage (onglet Notifications)
- **Request:**
  ```json
  {
    "title": "string",
    "message": "string",
    "targetAudience": "ALL" | "CLIENTS" | "ENSEIGNES" | "LIVREURS"
  }
  ```
- **Response:**
  ```json
  {
    "id": number,
    "recipientCount": number,
    "status": "ENVOYE",
    "sentAt": "ISO date"
  }
  ```

#### GET /api/admin/notifications/broadcast (P1)
- **Utilité:** Historique des notifications envoyées
- **Response:**
  ```json
  [
    {
      "id": number,
      "title": "string",
      "message": "string",
      "targetAudience": "string",
      "status": "BROUILLON" | "ENVOYE",
      "sentAt": "ISO date",
      "sentBy": "string",
      "recipientCount": number
    }
  ]
  ```

---

### 2.10 ALERTES & INCIDENTS (P1)

#### GET /api/admin/alerts/overview (P1)
- **Priorité:** P1
- **Page:** AlertesPage (KPIs)
- **Response:**
  ```json
  {
    "totalOpen": number,
    "critical": number,
    "today": number,
    "resolved": number
  }
  ```

#### GET /api/admin/alerts (P1)
- **Priorité:** P1
- **Page:** AlertesPage (liste)
- **Query Params:** `status`, `severity`: "INFO" | "WARNING" | "CRITICAL", `entityType`: "CLIENT" | "ENSEIGNE" | "LIVREUR" | "SYSTEME", `q`
- **Response:**
  ```json
  [
    {
      "id": number,
      "type": "COMMANDE" | "LIVRAISON" | "PAIEMENT" | "TECHNIQUE" | "CONFORMITE",
      "title": "string",
      "description": "string",
      "severity": "INFO" | "WARNING" | "CRITICAL",
      "status": "OUVERT" | "EN_COURS" | "RESOLU",
      "entityType": "CLIENT" | "ENSEIGNE" | "LIVREUR" | "SYSTEME",
      "entityId": number,
      "entityName": "string",
      "createdAt": "ISO date",
      "resolvedAt": "ISO date" | null,
      "assignedTo": "string"
    }
  ]
  ```

#### GET /api/admin/alerts/:id (P1)
- **Utilité:** Détails alerte avec notes

#### PATCH /api/admin/alerts/:id/resolve (P1)
- **Request:**
  ```json
  {
    "motif": "string"
  }
  ```

#### POST /api/admin/alerts/:id/notes (P1)
- **Request:**
  ```json
  {
    "content": "string"
  }
  ```

#### POST /api/admin/alerts/:id/escalate (P2)

---

## Section 3: Mapping par PAGE

### Dashboard (/)
- **Existants:** Aucun (mock pur)
- **Manquants P1:**
  - GET /api/admin/dashboard/overview
  - GET /api/admin/dashboard/revenue-chart
  - GET /api/admin/dashboard/orders-distribution

### Utilisateurs (/users)
- **Existants:**
  - GET /api/admin/users (liste + filtres)
  - GET /api/admin/users/:id (détails)
- **Manquants P0:**
  - PATCH /api/admin/users/:id/toggle-active
  - PATCH /api/admin/users/:id/toggle-block
- **Manquants P1:**
  - GET /api/admin/users/:id/orders
  - GET /api/admin/users/:id/stats

### Enseignes (/enseignes)
- **Existants:**
  - GET /api/admin/enseignes (liste + filtres)
  - GET /api/admin/enseignes/:id (détails)
  - PATCH /api/admin/enseignes/:id/toggle-active
  - PATCH /api/admin/enseignes/:id/toggle-block
- **Manquants P0:**
  - PATCH /api/admin/enseignes/:id/verify
- **Manquants P1:**
  - GET /api/admin/enseignes/:id/stats

### Catalogue (/catalogue)
- **Existants:**
  - GET /api/admin/produits (liste + filtres)
  - PATCH /api/admin/produits/:id/toggle-active
  - GET /api/categories (public)
- **Manquants P1:**
  - GET /api/admin/catalogue/overview (KPIs)
- **Manquants P2:**
  - DELETE /api/admin/produits/:id
  - POST /api/admin/categories
  - PATCH /api/admin/categories/:id
  - DELETE /api/admin/categories/:id
  - GET /api/admin/enseignes/categories (custom)

### Commandes (/commandes)
- **Existants:**
  - GET /api/admin/commandes (liste + filtres)
  - GET /api/admin/commandes/:id (détails)
- **Manquants P0:**
  - PATCH /api/admin/commandes/:id/assign-livreur
  - PATCH /api/admin/commandes/:id/cancel
  - GET /api/admin/livreurs/available (pour assignation)
- **Manquants P1:**
  - GET /api/admin/commandes/:id/timeline

### Livraisons (/livraisons)
- **Existants:**
  - GET /api/admin/livraisons (liste + filtres)
  - GET /api/admin/livraisons/:id (détails)
- **Manquants P0:**
  - PATCH /api/admin/livraisons/:id/reassign
- **Manquants P1:**
  - GET /api/admin/livraisons/:id/tracking (positions)

### Paiements (/paiements)
- **Onglet Transactions:**
  - **Existants:**
    - GET /api/admin/paiements (liste + filtres)
  - **Manquants P0:**
    - POST /api/admin/paiements/:id/mark-disputed
    - POST /api/admin/paiements/:id/request-refund
  - **Manquants P1:**
    - GET /api/admin/paiements/overview (KPIs)

- **Onglet Payouts:**
  - **Manquants P0 (tout en mock):**
    - GET /api/admin/payouts
    - POST /api/admin/payouts/prepare
    - POST /api/admin/payouts/:id/send

- **Onglet Ledger:**
  - **Manquants P0 (tout en mock):**
    - GET /api/admin/ledger
    - POST /api/admin/ledger/:entryId/block
    - POST /api/admin/ledger/:entryId/unblock
    - POST /api/admin/livreurs/:userId/suspend
    - POST /api/admin/livreurs/:userId/unsuspend

- **Onglet Cash Deposits:**
  - **Manquants P1 (tout en mock):**
    - GET /api/admin/cash-deposits
    - POST /api/admin/cash-deposits/:id/confirm

### Trésorerie (/treasury)
- **Manquants P1 (tout en mock):**
  - GET /api/admin/treasury/overview
  - GET /api/admin/treasury/movements

### Communication (/communication)
- **Onglet Support:**
  - **Manquants P1 (tout en mock):**
    - GET /api/admin/support/conversations
    - GET /api/admin/support/conversations/:id/messages
    - POST /api/admin/support/conversations/:id/messages
    - PATCH /api/admin/support/conversations/:id/status

- **Onglet Notifications:**
  - **Manquants P1 (tout en mock):**
    - POST /api/admin/notifications/broadcast
    - GET /api/admin/notifications/broadcast

### Alertes (/alertes)
- **Manquants P1 (tout en mock):**
  - GET /api/admin/alerts/overview
  - GET /api/admin/alerts
  - GET /api/admin/alerts/:id
  - PATCH /api/admin/alerts/:id/resolve
  - POST /api/admin/alerts/:id/notes
  - POST /api/admin/alerts/:id/escalate

---

## Section 4: Résumé par Priorité

### P0 - Critique (Opérations quotidiennes)
**Total: 17 endpoints**

1. PATCH /api/admin/users/:id/toggle-active
2. PATCH /api/admin/users/:id/toggle-block
3. PATCH /api/admin/enseignes/:id/verify
4. PATCH /api/admin/commandes/:id/assign-livreur
5. PATCH /api/admin/commandes/:id/cancel
6. GET /api/admin/livreurs/available
7. PATCH /api/admin/livraisons/:id/reassign
8. GET /api/admin/payouts
9. POST /api/admin/payouts/prepare
10. POST /api/admin/payouts/:id/send
11. GET /api/admin/ledger
12. POST /api/admin/ledger/:entryId/block
13. POST /api/admin/ledger/:entryId/unblock
14. POST /api/admin/livreurs/:userId/suspend
15. POST /api/admin/livreurs/:userId/unsuspend
16. POST /api/admin/paiements/:id/mark-disputed
17. POST /api/admin/paiements/:id/request-refund

### P1 - Pilotage (KPIs, stats, support)
**Total: 24 endpoints**

1. GET /api/admin/dashboard/overview
2. GET /api/admin/dashboard/revenue-chart
3. GET /api/admin/dashboard/orders-distribution
4. GET /api/admin/users/:id/orders
5. GET /api/admin/users/:id/stats
6. GET /api/admin/enseignes/:id/stats
7. GET /api/admin/catalogue/overview
8. GET /api/admin/commandes/:id/timeline
9. GET /api/admin/livraisons/:id/tracking
10. GET /api/admin/paiements/overview
11. GET /api/admin/cash-deposits
12. POST /api/admin/cash-deposits/:id/confirm
13. GET /api/admin/treasury/overview
14. GET /api/admin/treasury/movements
15. GET /api/admin/support/conversations
16. GET /api/admin/support/conversations/:id/messages
17. POST /api/admin/support/conversations/:id/messages
18. PATCH /api/admin/support/conversations/:id/status
19. POST /api/admin/notifications/broadcast
20. GET /api/admin/notifications/broadcast
21. GET /api/admin/alerts/overview
22. GET /api/admin/alerts
23. GET /api/admin/alerts/:id
24. PATCH /api/admin/alerts/:id/resolve
25. POST /api/admin/alerts/:id/notes

### P2 - Confort (Optimisations, features avancées)
**Total: 7 endpoints**

1. DELETE /api/admin/produits/:id
2. POST /api/admin/categories
3. PATCH /api/admin/categories/:id
4. DELETE /api/admin/categories/:id
5. GET /api/admin/enseignes/categories
6. POST /api/admin/alerts/:id/escalate

---

## Section 5: Recommandations d'implémentation

### Phase 1 (Urgent - P0)
Implémenter tous les endpoints P0 pour rendre l'admin opérationnel:
- Actions utilisateurs (blocage, activation)
- Vérification enseignes
- Assignation/annulation commandes
- Réassignation livraisons
- Gestion complète Payouts & Ledger
- Actions paiements (litige, remboursement)

**Estimation:** 2-3 sprints

### Phase 2 (Important - P1)
Implémenter Dashboard + KPIs + Support:
- Dashboard complet avec graphiques
- Stats détaillées par entité
- Support client (conversations)
- Notifications broadcast
- Système d'alertes
- Trésorerie

**Estimation:** 2-3 sprints

### Phase 3 (Nice-to-have - P2)
Features avancées:
- Gestion catégories
- Suppression produits
- Escalade alertes

**Estimation:** 1 sprint

### Améliorations transverses
1. **Pagination:** Uniformiser format {items, total, page, limit}
2. **Erreurs:** Standardiser {error, message, details}
3. **Filtrage:** Supporter tous les query params côté backend (éviter filtrage client-side)
4. **Audit:** Ajouter logging automatique des actions admin sensibles
5. **RBAC:** Implémenter rôles (superadmin, support, finance)
6. **Rate limiting:** Protéger endpoints sensibles (payout, refund, block)

---

**Dernière mise à jour:** 2026-01-12
**Contributeurs:** Claude Code Analysis
**Status:** Version 1.0 - Inventaire complet
