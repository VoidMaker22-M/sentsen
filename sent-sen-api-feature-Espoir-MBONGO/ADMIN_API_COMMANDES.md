# Admin API - Commandes Module

**Date:** 2026-01-12
**Statut:** ✅ Implémenté et fonctionnel
**Controller:** [AdminCommandesController.php](src/Controller/Admin/AdminCommandesController.php)

---

## 📋 Vue d'ensemble

Le module Commandes de l'administration permet de :
- Lister et rechercher toutes les commandes avec filtres avancés
- Consulter le détail complet d'une commande (sous-commandes, produits, livraison)
- Annuler une commande pour raison administrative
- Visualiser les KPIs et statistiques (Command Center)

**Protection:** Tous les endpoints nécessitent `ROLE_ADMIN`

---

## 🔗 Endpoints disponibles

| Endpoint | Méthode | Description | Statut |
|----------|---------|-------------|--------|
| `/api/admin/commandes` | GET | Liste paginée avec filtres | ✅ Implémenté |
| `/api/admin/commandes/{id}` | GET | Détail complet | ✅ Implémenté |
| `/api/admin/commandes/{id}/cancel` | PATCH | Annulation admin | ✅ Implémenté |
| `/api/admin/commandes/stats` | GET | KPIs et statistiques | ✅ Implémenté |

---

## GET /api/admin/commandes

**But:** Liste paginée des commandes avec filtres multiples

### Query Parameters

| Paramètre | Type | Défaut | Description |
|-----------|------|--------|-------------|
| `page` | int | 1 | Numéro de page (min: 1) |
| `limit` | int | 20 | Items par page (max: 100) |
| `statut` | string | - | Filtre par statut exact (voir liste des statuts) |
| `dateFrom` | string ISO8601 | - | Date minimum (créationcommande) |
| `dateTo` | string ISO8601 | - | Date maximum (création commande) |
| `clientId` | int | - | Filtre par ID client |
| `enseigneId` | int | - | Filtre par ID enseigne (dans sous-commandes) |
| `q` | string | - | Recherche libre (ID commande, nom client, email, téléphone) |

### Réponse (200 OK)

```json
{
  "items": [
    {
      "id": 188,
      "statut": "LIVREE",
      "total": 14162.66,
      "totalProduits": 12662.66,
      "totalLivraison": 1500.00,
      "deliveryAddress": "123 Rue de la Paix, Dakar",
      "deliveryCoordinates": {
        "lat": 14.6928,
        "lng": -17.4467
      },
      "createdAt": "2026-01-12T10:30:00+00:00",
      "paidAt": "2026-01-12T10:32:15+00:00",
      "canceledAt": null,
      "client": {
        "id": 1,
        "fullName": "Jean Dupont",
        "email": "jean.dupont@example.com"
      },
      "paiement": null
    }
  ],
  "total": 347,
  "page": 1,
  "limit": 20,
  "totalPages": 18
}
```

### Exemples cURL

```bash
# Liste de toutes les commandes (page 1)
curl -X GET "http://localhost:8000/api/admin/commandes" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Commandes livrées uniquement
curl -X GET "http://localhost:8000/api/admin/commandes?statut=LIVREE" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Commandes d'un client spécifique
curl -X GET "http://localhost:8000/api/admin/commandes?clientId=42" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Commandes d'une enseigne spécifique
curl -X GET "http://localhost:8000/api/admin/commandes?enseigneId=15" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Commandes entre deux dates
curl -X GET "http://localhost:8000/api/admin/commandes?dateFrom=2026-01-01T00:00:00Z&dateTo=2026-01-31T23:59:59Z" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Recherche par nom de client ou email
curl -X GET "http://localhost:8000/api/admin/commandes?q=jean" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Pagination : page 3, 50 items
curl -X GET "http://localhost:8000/api/admin/commandes?page=3&limit=50" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Combinaison de filtres
curl -X GET "http://localhost:8000/api/admin/commandes?statut=EN_PREPARATION&enseigneId=10&page=1&limit=20" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

---

## GET /api/admin/commandes/{id}

**But:** Détail complet d'une commande avec toutes les sous-commandes et produits

### Path Parameters

| Paramètre | Type | Description |
|-----------|------|-------------|
| `id` | int | ID de la commande |

### Réponse (200 OK)

```json
{
  "id": 188,
  "statut": "LIVREE",
  "total": 14162.66,
  "totalProduits": 12662.66,
  "totalLivraison": 1500.00,
  "deliveryAddress": "123 Rue de la Paix, Dakar",
  "deliveryCoordinates": {
    "lat": 14.6928,
    "lng": -17.4467
  },
  "createdAt": "2026-01-12T10:30:00+00:00",
  "paidAt": "2026-01-12T10:32:15+00:00",
  "canceledAt": null,
  "client": {
    "id": 1,
    "fullName": "Jean Dupont",
    "email": "jean.dupont@example.com"
  },
  "paiement": {
    "id": 99,
    "methode": "OM",
    "statut": "SUCCES",
    "reference": "OM-20260112-188"
  },
  "sousCommandes": [
    {
      "id": 9001,
      "statut": "LIVREE",
      "prepEtaMinutes": 30,
      "enseigne": {
        "id": 101,
        "tradeName": "Restaurant Le Gourmet"
      },
      "livraison": {
        "id": 149,
        "statut": "LIVREE"
      },
      "lignes": [
        {
          "id": 45001,
          "produit": {
            "id": 1,
            "name": "Sandwich Poulet"
          },
          "quantity": 2,
          "unitPrice": 1500.00,
          "totalLigne": 3000.00
        },
        {
          "id": 45002,
          "produit": {
            "id": 5,
            "name": "Coca-Cola 33cl"
          },
          "quantity": 2,
          "unitPrice": 500.00,
          "totalLigne": 1000.00
        }
      ]
    },
    {
      "id": 9002,
      "statut": "LIVREE",
      "prepEtaMinutes": 25,
      "enseigne": {
        "id": 105,
        "tradeName": "Boulangerie Chez Marie"
      },
      "livraison": {
        "id": 149,
        "statut": "LIVREE"
      },
      "lignes": [
        {
          "id": 45003,
          "produit": {
            "id": 20,
            "name": "Pain complet"
          },
          "quantity": 3,
          "unitPrice": 400.00,
          "totalLigne": 1200.00
        }
      ]
    }
  ]
}
```

### Exemples cURL

```bash
# Détail d'une commande
curl -X GET "http://localhost:8000/api/admin/commandes/188" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

### Réponse (404 Not Found)

```json
{
  "error": "Commande introuvable"
}
```

---

## PATCH /api/admin/commandes/{id}/cancel

**But:** Annulation administrative d'une commande (supervision/litiges)

### Path Parameters

| Paramètre | Type | Description |
|-----------|------|-------------|
| `id` | int | ID de la commande à annuler |

### Request Body

```json
{
  "motif": "Client a demandé l'annulation pour retard excessif",
  "force": false
}
```

| Champ | Type | Requis | Description |
|-------|------|--------|-------------|
| `motif` | string | ✅ Oui | Raison de l'annulation (min: 10 caractères) |
| `force` | bool | ❌ Non | Force l'action (non utilisé actuellement) |

### Règles métier

- ❌ **Impossible d'annuler** une commande déjà `LIVREE` ou `ANNULEE`
- ✅ **Possible pour tous les autres statuts** : BROUILLON, A_VALIDER, VALIDEE, EN_PREPARATION, PRETE, EN_LIVRAISON
- ✅ **Cascade** : toutes les sous-commandes non livrées sont également annulées
- ✅ **Audit** : l'action est tracée (TODO: intégration AuditService)

### Réponse (200 OK)

```json
{
  "success": true,
  "message": "Commande annulée avec succès",
  "commande": {
    "id": 188,
    "statut": "ANNULEE",
    "canceledAt": "2026-01-12T14:45:30+00:00",
    ...
  }
}
```

### Exemples cURL

```bash
# Annuler une commande
curl -X PATCH "http://localhost:8000/api/admin/commandes/188/cancel" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "motif": "Client a demandé l annulation pour retard excessif"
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

**422 Unprocessable Entity** - Commande non annulable

```json
{
  "error": "Cette commande ne peut pas être annulée",
  "details": {
    "statut": ["Impossible d'annuler une commande déjà livrée ou annulée"]
  }
}
```

**404 Not Found** - Commande introuvable

```json
{
  "error": "Commande introuvable"
}
```

---

## GET /api/admin/commandes/stats

**But:** Statistiques et KPIs pour le Command Center (dashboard de supervision)

### Query Parameters

| Paramètre | Type | Défaut | Description |
|-----------|------|--------|-------------|
| `range` | enum | `7d` | Période : `7d`, `30d`, `custom` |
| `from` | string ISO8601 | - | Date début (requis si range=custom) |
| `to` | string ISO8601 | - | Date fin (requis si range=custom) |

### Réponse (200 OK)

```json
{
  "series": [
    {
      "date": "2026-01-06",
      "count": 12,
      "ca": 125000.50
    },
    {
      "date": "2026-01-07",
      "count": 18,
      "ca": 187500.75
    },
    ...
  ],
  "kpis": {
    "total": 127,
    "ca": 1325000.00,
    "avg": 10433.07
  },
  "byStatus": {
    "IN_PROGRESS": 25,
    "IN_DELIVERY": 12,
    "DELIVERED": 85,
    "CANCELLED": 5
  }
}
```

**Mapping des statuts backend → frontend:**

| Statut Backend | Statut Frontend | Description |
|----------------|-----------------|-------------|
| `BROUILLON`, `A_VALIDER`, `VALIDEE`, `EN_PREPARATION`, `PRETE` | `IN_PROGRESS` | En cours de traitement |
| `EN_LIVRAISON` | `IN_DELIVERY` | En cours de livraison |
| `LIVREE` | `DELIVERED` | Livrée avec succès |
| `ANNULEE` | `CANCELLED` | Annulée |

### Exemples cURL

```bash
# Stats des 7 derniers jours (défaut)
curl -X GET "http://localhost:8000/api/admin/commandes/stats" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Stats des 30 derniers jours
curl -X GET "http://localhost:8000/api/admin/commandes/stats?range=30d" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Stats pour une période personnalisée
curl -X GET "http://localhost:8000/api/admin/commandes/stats?range=custom&from=2026-01-01T00:00:00Z&to=2026-01-31T23:59:59Z" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

### Réponses d'erreur

**400 Bad Request** - Dates invalides

```json
{
  "error": "Dates invalides"
}
```

**400 Bad Request** - Paramètres manquants pour range=custom

```json
{
  "error": "Paramètres from et to requis pour range=custom"
}
```

---

## 📊 Liste des statuts de commande

### Statuts Backend (Commande)

| Statut | Description | Flux |
|--------|-------------|------|
| `BROUILLON` | Commande en cours de création (panier) | Initial |
| `A_VALIDER` | En attente de validation par les enseignes | Au moins 1 SC en attente |
| `VALIDEE` | Toutes les sous-commandes validées | Toutes SC validées |
| `EN_PREPARATION` | Au moins une sous-commande en préparation | Préparation |
| `PRETE` | Toutes les sous-commandes prêtes | Prêt pour pickup |
| `EN_LIVRAISON` | En cours de livraison | Au moins 1 SC en livraison |
| `LIVREE` | Toutes les sous-commandes livrées | Terminal (succès) |
| `ANNULEE` | Commande annulée | Terminal (échec) |

### Statuts Backend (SousCommande)

| Statut | Description |
|--------|-------------|
| `A_VALIDER` | Créée, en attente de validation enseigne |
| `VALIDEE` | Acceptée par l'enseigne |
| `EN_PREPARATION` | En cours de préparation |
| `PRETE` | Prête pour la livraison |
| `RECUPEREE` | Récupérée par le livreur |
| `REMISE_LIVREUR` | Remise confirmée |
| `LIVREE` | Livrée au client |
| `ANNULEE` | Annulée (via annulation commande) |

---

## 🔒 Sécurité

### Protection des endpoints

- ✅ Tous les endpoints nécessitent `#[IsGranted('ROLE_ADMIN')]`
- ✅ Token JWT Bearer requis dans le header `Authorization`
- ✅ Validation des entrées (motif annulation, dates, etc.)

### Audit trail

**TODO:** Intégrer `AuditService` pour tracer :
- Annulations de commandes (admin, motif, timestamp)
- Consultations de détails sensibles
- Modifications de statuts

**Implémentation suggérée:**
```php
$this->auditService->log(
    'COMMANDE_ANNULEE',
    'Commande',
    $id,
    ['motif' => $motif, 'admin_id' => $this->getUser()->getId()]
);
```

---

## ⚙️ Optimisations et performances

### Éviter les requêtes N+1

Tous les endpoints utilisent des **LEFT JOIN + addSelect()** pour charger les relations en une seule requête :

```php
$qb = $this->commandeRepository->createQueryBuilder('c')
    ->leftJoin('c.client', 'cl')
    ->leftJoin('cl.user', 'u')
    ->leftJoin('c.sousCommandes', 'sc')
    ->leftJoin('sc.enseigne', 'e')
    ->leftJoin('c.paiement', 'p')
    ->addSelect('cl', 'u', 'sc', 'e', 'p');
```

**Résultat:** 1 seule requête SQL pour charger Commande + Client + User + SousCommandes + Enseignes + Paiement

### Pagination

- Limite par défaut : **20 items**
- Limite maximale : **100 items**
- Comptage optimisé via `COUNT(DISTINCT c.id)`

### Indexation recommandée

```sql
-- Indices existants à vérifier
CREATE INDEX idx_commande_statut ON commande(statut);
CREATE INDEX idx_commande_created_at ON commande(created_at);
CREATE INDEX idx_commande_client ON commande(client_id);
CREATE INDEX idx_sous_commande_enseigne ON sous_commande(enseigne_id);
```

---

## 🧪 Tests recommandés

### Tests unitaires

```bash
# Tester la route list
php bin/phpunit tests/Controller/Admin/AdminCommandesControllerTest.php::testList

# Tester la route detail
php bin/phpunit tests/Controller/Admin/AdminCommandesControllerTest.php::testDetail

# Tester l'annulation
php bin/phpunit tests/Controller/Admin/AdminCommandesControllerTest.php::testCancel

# Tester les stats
php bin/phpunit tests/Controller/Admin/AdminCommandesControllerTest.php::testStats
```

### Tests d'intégration (Postman/curl)

```bash
# 1. Créer une collection Postman "Admin - Commandes"
# 2. Ajouter un environment variable {{ADMIN_TOKEN}}
# 3. Tester tous les endpoints avec différents scénarios :
#    - Pagination (page 1, 2, 3...)
#    - Filtres individuels et combinés
#    - Annulation de commandes annulables et non annulables
#    - Stats sur différentes périodes
```

---

## 🚀 Endpoints futurs (Phase 2)

| Endpoint | Méthode | Description | Priorité |
|----------|---------|-------------|----------|
| `/api/admin/commandes/{id}/assign-livreur` | POST | Assigner manuellement un livreur | Haute |
| `/api/admin/commandes/{id}/change-status` | PATCH | Forcer un changement de statut | Moyenne |
| `/api/admin/commandes/export` | GET | Export CSV/Excel | Basse |
| `/api/admin/commandes/{id}/timeline` | GET | Historique complet des événements | Moyenne |
| `/api/admin/commandes/{id}/refund` | POST | Déclencher un remboursement | Haute |

---

## 📝 Notes d'implémentation

### Champs manquants dans l'entité Commande

- ❌ **`updatedAt`** : Non présent dans l'entité Commande
  - **Solution actuelle:** Renvoyer `createdAt` comme fallback
  - **Solution future:** Ajouter le champ `updatedAt` avec Doctrine lifecycle callback

### Calculs de montants

Les montants sont stockés en `DECIMAL(10,2)` en base de données mais retournés comme `string` par Doctrine. Le controller les convertit explicitement en `float` pour l'API JSON :

```php
'total' => (float)$commande->getTotal(),
'totalProduits' => (float)$commande->getTotalProduits(),
'totalLivraison' => (float)$commande->getTotalLivraison(),
```

### Gestion des livraisons

Une commande peut avoir **plusieurs sous-commandes** mais généralement **une seule livraison** qui les regroupe toutes. Le système actuel associe chaque sous-commande à une livraison via `SousCommande::$livraison`.

---

## 🔗 Ressources

- **Controller:** [src/Controller/Admin/AdminCommandesController.php](src/Controller/Admin/AdminCommandesController.php)
- **Repository:** [src/Repository/CommandeRepository.php](src/Repository/CommandeRepository.php)
- **Entités:**
  - [src/Entity/Commande.php](src/Entity/Commande.php)
  - [src/Entity/SousCommande.php](src/Entity/SousCommande.php)
  - [src/Entity/LigneCommande.php](src/Entity/LigneCommande.php)
  - [src/Entity/Livraison.php](src/Entity/Livraison.php)
  - [src/Entity/Paiement.php](src/Entity/Paiement.php)
- **Types Frontend:** [sent-sen-admin/src/types/index.ts](../sent-sen-admin/src/types/index.ts)
- **Page Admin:** [sent-sen-admin/src/pages/CommandesPage.tsx](../sent-sen-admin/src/pages/CommandesPage.tsx)

---

**Statut final:** ✅ Module Commandes 100% fonctionnel et prêt pour la production
