# Architecture - Interface Admin SENT SEN

## Structure des dossiers

```
sent-sen-admin/
├── src/
│   ├── api/                    # Client API + interceptors
│   │   ├── client.ts          # Instance Axios + interceptors refresh token
│   │   └── admin.api.ts       # Endpoints Admin (types stricts)
│   │
│   ├── services/              # Services métier
│   │   └── auth.service.ts   # Authentification (login, logout, refresh)
│   │
│   ├── hooks/                 # Custom hooks React
│   │   └── useAuth.ts        # Hook d'authentification
│   │
│   ├── guards/                # Protection de routes
│   │   ├── RequireAuth.tsx   # Guard authentification
│   │   └── AdminRoute.tsx    # Guard admin (futur: vérification rôle)
│   │
│   ├── router/                # Configuration React Router
│   │   └── index.tsx         # Routes publiques/protégées
│   │
│   ├── types/                 # Types TypeScript (DTOs)
│   │   └── index.ts          # Tous les types backend (strictement conforme)
│   │
│   ├── utils/                 # Utilitaires
│   │   └── storage.ts        # Gestion localStorage (tokens)
│   │
│   ├── components/            # Composants réutilisables (à créer)
│   ├── pages/                 # Pages de l'application (à créer)
│   │
│   ├── main.tsx              # Point d'entrée (React Query + Router)
│   └── index.css             # Styles de base
│
├── package.json
├── tsconfig.json
├── vite.config.ts
└── README.md
```

---

## Mécanisme de Refresh Token

### Flux automatique (géré par interceptors)

1. **Requête API** avec token expiré → **401 Unauthorized**
2. **Interceptor détecte 401** → met en queue les requêtes en attente
3. **Tente le refresh** via `/api/token/refresh`
4. **Si succès** :
   - Stocke le nouveau token
   - Retry toutes les requêtes en queue avec le nouveau token
5. **Si échec** :
   - Nettoie les tokens (logout)
   - Redirige vers `/login`

### Code clé : `src/api/client.ts`

```typescript
// Interceptor Response
apiClient.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    if (error.response?.status === 401 && !originalRequest._retry) {
      // Queue des requêtes en attente
      // Refresh token
      // Retry avec nouveau token
    }
  }
);
```

### Protection contre les boucles infinies

- Flag `isRefreshing` pour éviter les refresh multiples simultanés
- Queue `failedQueue` pour retry toutes les requêtes après refresh
- Flag `_retry` sur la requête originale pour éviter les réessais infinis

---

## Types DTO (strictement conforme backend)

### Conventions

- **Pas d'invention** : Tous les types correspondent exactement aux réponses backend
- **Statuts en union types** : `CommandeStatut`, `LivraisonStatut`, etc.
- **Relations optionnelles** : `client?`, `enseigne?` (présents uniquement en détail)

### Mapping Request/Response

⚠️ **Incohérences détectées** (documentées dans les types) :

1. **Enseigne** :
   - Request : `isActive` (boolean)
   - Response : `isOpen` (boolean)
   - Backend mappe correctement

2. **Produit** :
   - Request : `isActive` (boolean)
   - Response : `isAvailable` (boolean)
   - Backend mappe correctement

3. **Commande/Livraison/Paiement** :
   - Request/Response : `statut` (cohérent)

---

## Client API

### Organisation

- **`api/client.ts`** : Instance Axios + interceptors
- **`api/admin.api.ts`** : Endpoints Admin groupés par ressource

### Exemple d'utilisation

```typescript
import { adminUsersApi } from '@/api/admin.api';

// Liste avec filtres
const response = await adminUsersApi.list({
  role: 'ROLE_CLIENT',
  isActive: true,
  page: 1,
  limit: 20,
});

// Détail
const user = await adminUsersApi.getById(123);

// Action
await adminUsersApi.suspend(123, {
  motif: 'Violation des CGU',
  force: false,
});
```

### Pagination générique

Tous les endpoints `list()` retournent `PaginatedResponse<T>` :

```typescript
interface PaginatedResponse<T> {
  items: T[];
  page: number;
  limit: number;
  total: number;
  totalPages: number;
}
```

---

## Authentification

### Service : `auth.service.ts`

- `login(credentials)` : Connexion + stockage tokens
- `logout()` : Nettoyage tokens
- `refreshToken()` : Refresh automatique (appelé par interceptor)
- `isAuthenticated()` : Vérification présence tokens

### Hook : `useAuth()`

```typescript
const { login, logout, isAuthenticated, isLoading, error } = useAuth();
```

### Stockage : `storage.ts`

Tokens stockés dans `localStorage` :
- `sent_sen_admin_access_token`
- `sent_sen_admin_refresh_token`

---

## Protection de routes

### Guard : `RequireAuth`

Vérifie `authService.isAuthenticated()`. Si non authentifié, redirige vers `/login`.

### Guard : `AdminRoute`

Actuellement identique à `RequireAuth`. Futur : décoder JWT et vérifier `ROLE_ADMIN` dans les roles.

### Utilisation dans router

```typescript
{
  element: <RequireAuth />,
  children: [
    { path: '/dashboard', element: <DashboardPage /> },
    // ... routes protégées
  ],
}
```

---

## React Query

### Configuration

```typescript
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      refetchOnWindowFocus: false,
      retry: 1,
      staleTime: 5 * 60 * 1000, // 5 minutes
    },
  },
});
```

### Exemple d'utilisation (à implémenter dans les pages)

```typescript
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminUsersApi } from '@/api/admin.api';

// Liste
const { data, isLoading, error } = useQuery({
  queryKey: ['users', filters],
  queryFn: () => adminUsersApi.list(filters).then(res => res.data),
});

// Action (mutation)
const queryClient = useQueryClient();
const mutation = useMutation({
  mutationFn: (data: AdminActionRequest) => 
    adminUsersApi.suspend(userId, data).then(res => res.data),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['users'] });
  },
});
```

---

## Conventions de code

### Imports avec alias

```typescript
import { User } from '@/types';
import { adminUsersApi } from '@/api/admin.api';
import { authService } from '@/services/auth.service';
```

### Nommage

- **Types** : PascalCase (`User`, `CommandeStatut`)
- **Fonctions** : camelCase (`getById`, `toggleActive`)
- **Constantes** : SCREAMING_SNAKE_CASE (`API_BASE_URL`)
- **Composants** : PascalCase (`RequireAuth`, `DashboardPage`)

### Gestion d'erreurs

Toutes les erreurs API sont typées `ApiError` :

```typescript
interface ApiError {
  error: string;
  details?: Record<string, string[]>;
}
```

---

## Endpoints disponibles

### ✅ Implémentés dans `admin.api.ts`

**READ** :
- `GET /api/admin/users` + filtres
- `GET /api/admin/users/{id}`
- `GET /api/admin/commandes` + filtres
- `GET /api/admin/commandes/{id}`
- `GET /api/admin/livraisons` + filtres
- `GET /api/admin/livraisons/{id}`
- `GET /api/admin/paiements` + filtres
- `GET /api/admin/paiements/{id}`
- `GET /api/admin/enseignes` + filtres
- `GET /api/admin/produits` + filtres

**ACTIONS** :
- `PATCH /api/admin/users/{id}/suspend`
- `PATCH /api/admin/users/{id}/restore`
- `PATCH /api/admin/enseignes/{id}/toggle-active`
- `PATCH /api/admin/produits/{id}/toggle-active`
- `PATCH /api/admin/commandes/{id}/cancel`
- `PATCH /api/admin/livraisons/{id}/reassign`
- `PATCH /api/admin/livraisons/{id}/mark-failed`
- `PATCH /api/admin/livraisons/{id}/manual-validate`
- `PATCH /api/admin/paiements/{id}/mark-disputed`
- `POST /api/admin/paiements/{id}/refund-request`

---

## Prochaines étapes

### Pages à implémenter

1. **LoginPage** (`/login`)
   - Formulaire email/password
   - Appel `useAuth().login()`
   - Gestion erreurs

2. **DashboardPage** (`/dashboard`)
   - KPIs (à créer endpoint backend si besoin)
   - Statistiques

3. **UsersPage** (`/users`)
   - Liste paginée avec filtres (role, q, isActive)
   - Actions suspend/restore avec modal confirmation
   - Détail utilisateur

4. **CommandesPage** (`/commandes`)
   - Liste paginée avec filtres (statut, dates, clientId, enseigneId)
   - Action cancel avec modal confirmation
   - Détail commande avec sous-commandes

5. **LivraisonsPage** (`/livraisons`)
   - Liste paginée avec filtres
   - Actions reassign, mark-failed, manual-validate
   - Détail livraison

6. **PaiementsPage** (`/paiements`)
   - Liste paginée avec filtres
   - Actions mark-disputed, request-refund
   - Détail paiement avec payload

7. **EnseignesPage** (`/enseignes`)
   - Liste paginée avec filtres
   - Action toggle-active

8. **ProduitsPage** (`/produits`)
   - Liste paginée avec filtres
   - Action toggle-active

### Composants réutilisables à créer

- `DataTable` : Tableau paginé avec filtres
- `ActionModal` : Modal de confirmation avec champ motif
- `LoadingSpinner` : Indicateur de chargement
- `ErrorDisplay` : Affichage d'erreurs
- `EmptyState` : État vide
- `FilterBar` : Barre de filtres réutilisable

---

## Tests du refresh token

### Scénario 1 : Token expiré

1. Lancer une requête avec token expiré
2. Interceptor détecte 401
3. Refresh token automatique
4. Retry de la requête originale
5. ✅ Succès

### Scénario 2 : Refresh token invalide

1. Lancer une requête avec token expiré
2. Refresh token aussi invalide
3. Logout automatique
4. Redirection vers `/login`
5. ✅ Logout propre

### Scénario 3 : Requêtes multiples simultanées

1. Lancer 5 requêtes simultanées avec token expiré
2. Une seule tentative de refresh
3. Toutes les requêtes retry après refresh
4. ✅ Pas de refresh multiples

---

**Version** : 1.0  
**Date** : 2025-01-27
