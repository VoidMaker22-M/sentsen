# Admin API - Audit et Documentation

## Statut de l'implémentation

### ✅ Module Utilisateurs - IMPLÉMENTÉ

#### Endpoints de liste et détail

| Endpoint | Méthode | Statut | Description |
|----------|---------|--------|-------------|
| `/api/admin/users` | GET | ✅ Implémenté | Liste paginée des utilisateurs avec filtres |
| `/api/admin/users/{id}` | GET | ✅ Implémenté | Détail d'un utilisateur avec profils complets |

#### Endpoints d'actions

| Endpoint | Méthode | Statut | Description |
|----------|---------|--------|-------------|
| `/api/admin/users/{id}/suspend` | PATCH | ✅ Implémenté | Suspendre un utilisateur (motif requis) |
| `/api/admin/users/{id}/restore` | PATCH | ✅ Implémenté | Restaurer un utilisateur (motif requis) |

---

## GET /api/admin/users

**Protection:** ROLE_ADMIN requis

### Query Parameters

| Paramètre | Type | Défaut | Description |
|-----------|------|--------|-------------|
| `page` | int | 1 | Numéro de page (min: 1) |
| `limit` | int | 20 | Nombre d'items par page (max: 100) |
| `q` | string | - | Recherche libre (email, téléphone, fullName dans tous les profils) |
| `type` | enum | - | Filtre par type: `CLIENT`, `ENSEIGNE`, `LIVREUR`, `ADMIN` |
| `isActive` | bool | - | Filtre par statut actif (`true`/`false`) |
| `role` | string | - | Filtre par rôle Symfony (ex: `ROLE_CLIENT`, `ROLE_ADMIN`) |

### Réponse (200 OK)

```json
{
  "items": [
    {
      "id": 123,
      "email": "client@example.com",
      "fullName": "Jean Dupont",
      "phone": "+221771234567",
      "type": "CLIENT",
      "isActive": true,
      "createdAt": "2025-01-12T10:30:00+00:00",
      "lastLoginAt": null,
      "flags": {
        "isSuspended": false
      }
    },
    {
      "id": 456,
      "email": "restaurant@example.com",
      "fullName": "Restaurant Le Bon Coin",
      "phone": "+221771234568",
      "type": "ENSEIGNE",
      "isActive": true,
      "createdAt": "2025-01-10T08:15:00+00:00",
      "lastLoginAt": null,
      "flags": {
        "isSuspended": false
      }
    }
  ],
  "page": 1,
  "limit": 20,
  "total": 127,
  "totalPages": 7
}
```

### Exemples cURL

```bash
# Liste de tous les utilisateurs (page 1)
curl -X GET "http://localhost:8000/api/admin/users" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Recherche par email/téléphone/nom
curl -X GET "http://localhost:8000/api/admin/users?q=jean" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Filtre par type CLIENT
curl -X GET "http://localhost:8000/api/admin/users?type=CLIENT" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Filtre par utilisateurs suspendus (inactifs)
curl -X GET "http://localhost:8000/api/admin/users?isActive=false" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Pagination : page 2, 50 items
curl -X GET "http://localhost:8000/api/admin/users?page=2&limit=50" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Combinaison de filtres : livreurs actifs contenant "Ali"
curl -X GET "http://localhost:8000/api/admin/users?type=LIVREUR&isActive=true&q=Ali" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

---

## GET /api/admin/users/{id}

**Protection:** ROLE_ADMIN requis

### Path Parameters

| Paramètre | Type | Description |
|-----------|------|-------------|
| `id` | int | ID de l'utilisateur |

### Réponse (200 OK)

```json
{
  "id": 123,
  "email": "client@example.com",
  "fullName": "Jean Dupont",
  "phone": "+221771234567",
  "type": "CLIENT",
  "roles": ["ROLE_CLIENT"],
  "isActive": true,
  "createdAt": "2025-01-12T10:30:00+00:00",
  "lastLoginAt": null,
  "flags": {
    "isSuspended": false
  },
  "client": {
    "id": 89,
    "fullName": "Jean Dupont",
    "loyaltyPoints": 150,
    "avatarUrl": "https://example.com/avatar.jpg"
  },
  "fcmToken": "***"
}
```

**Note:** Les profils (`client`, `enseigne`, `livreur`, `administrateur`) ne sont présents que si l'utilisateur possède ce type de profil.

### Exemples cURL

```bash
# Détail d'un utilisateur
curl -X GET "http://localhost:8000/api/admin/users/123" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

### Réponse (404 Not Found)

```json
{
  "error": "Utilisateur introuvable"
}
```

---

## PATCH /api/admin/users/{id}/suspend

**Protection:** ROLE_ADMIN requis

Suspend un utilisateur (met `isActive = false`). Une trace d'audit est automatiquement créée.

### Path Parameters

| Paramètre | Type | Description |
|-----------|------|-------------|
| `id` | int | ID de l'utilisateur à suspendre |

### Request Body

```json
{
  "motif": "Violation des CGU - spam répété",
  "force": false
}
```

| Champ | Type | Requis | Description |
|-------|------|--------|-------------|
| `motif` | string | ✅ Oui | Raison de la suspension (min: 10 caractères) |
| `force` | bool | ❌ Non | Force l'action même si conditions non remplies |

### Réponse (200 OK)

```json
{
  "success": true,
  "message": "Utilisateur suspendu avec succès",
  "user": {
    "id": 123,
    "isActive": false
  }
}
```

### Exemples cURL

```bash
# Suspendre un utilisateur
curl -X PATCH "http://localhost:8000/api/admin/users/123/suspend" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "motif": "Comportement abusif - spam et fraude détectée"
  }'
```

### Réponses d'erreur

**422 Unprocessable Entity** - Validation échouée
```json
{
  "error": "Validation échouée",
  "details": {
    "motif": ["Le motif doit contenir au moins 10 caractères"]
  }
}
```

**404 Not Found** - Utilisateur introuvable
```json
{
  "error": "Utilisateur introuvable"
}
```

---

## PATCH /api/admin/users/{id}/restore

**Protection:** ROLE_ADMIN requis

Restaure un utilisateur suspendu (met `isActive = true`). Une trace d'audit est automatiquement créée.

### Path Parameters

| Paramètre | Type | Description |
|-----------|------|-------------|
| `id` | int | ID de l'utilisateur à restaurer |

### Request Body

```json
{
  "motif": "Vérification effectuée - faux positif confirmé"
}
```

| Champ | Type | Requis | Description |
|-------|------|--------|-------------|
| `motif` | string | ✅ Oui | Raison de la restauration (min: 10 caractères) |

### Réponse (200 OK)

```json
{
  "success": true,
  "message": "Utilisateur restauré avec succès",
  "user": {
    "id": 123,
    "isActive": true
  }
}
```

### Exemples cURL

```bash
# Restaurer un utilisateur
curl -X PATCH "http://localhost:8000/api/admin/users/123/restore" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "motif": "Malentendu résolu - utilisateur légitime vérifié"
  }'
```

---

## Notes d'implémentation

### Éviter les requêtes N+1

Les requêtes utilisent des **LEFT JOIN** avec `addSelect()` pour charger tous les profils en une seule requête :

```php
$qb = $this->userRepository->createQueryBuilder('u')
    ->leftJoin('u.client', 'c')
    ->leftJoin('u.enseigne', 'e')
    ->leftJoin('u.livreur', 'l')
    ->leftJoin('u.administrateur', 'a')
    ->addSelect('c', 'e', 'l', 'a');
```

### Détermination du type utilisateur

Le type est déterminé par la présence d'un profil :
- `CLIENT` si `$user->getClient()` existe
- `ENSEIGNE` si `$user->getEnseigne()` existe
- `LIVREUR` si `$user->getLivreur()` existe
- `ADMIN` si `$user->getAdministrateur()` existe

**Ordre de priorité:** Client < Enseigne < Livreur < Admin

### Champ `lastLoginAt`

**Status:** Non implémenté actuellement (retourne `null`)

**Raison:** L'entité `User` ne possède pas de champ `lastLoginAt`. Les connexions sont tracées dans `EventLog` avec `action = 'LOGIN'`.

**Solution future:** Si nécessaire, ajouter une requête à `EventLog` pour récupérer la dernière connexion :

```sql
SELECT MAX(created_at) FROM event_log
WHERE actor_id = ? AND action = 'LOGIN'
```

### Audit automatique

Toutes les actions critiques (suspend/restore) sont tracées via `AuditService` qui enregistre :
- L'administrateur qui a effectué l'action
- Le type d'action
- Les métadonnées (motif, before/after states)
- L'IP de l'administrateur
- Le timestamp

### Sécurité

- Tous les endpoints nécessitent `ROLE_ADMIN` via `#[IsGranted('ROLE_ADMIN')]`
- Le token FCM est masqué (`***`) dans les réponses détaillées
- Les mots de passe ne sont jamais retournés
- Les transactions Doctrine garantissent la cohérence des données

---

## TODO / Améliorations futures

- [ ] Implémenter `lastLoginAt` via requête sur `EventLog`
- [ ] Ajouter endpoint `GET /api/admin/users/stats` pour KPIs globaux
- [ ] Ajouter export CSV/Excel de la liste des utilisateurs
- [ ] Implémenter filtres avancés (date de création, plage de loyalty points, etc.)
- [ ] Ajouter tri personnalisé (par date, par nom, par type, etc.)
- [ ] Implémenter recherche full-text avec Elasticsearch si performance nécessaire
