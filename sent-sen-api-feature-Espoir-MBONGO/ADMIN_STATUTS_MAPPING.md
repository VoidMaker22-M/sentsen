# Mapping des Statuts - Admin API

**Date** : 2026-01-13
**Version** : 1.0.0

---

## Vue d'ensemble

L'API admin utilise des statuts **simplifiés** pour faciliter l'interface utilisateur, tandis que la base de données conserve des statuts **détaillés** pour le tracking précis des livraisons.

---

## Statuts Livraison

### Backend → Admin (Affichage)

| Statut Backend (DB)  | Statut Admin (API) | Description                                      |
|----------------------|--------------------|--------------------------------------------------|
| `A_AFFECTER`         | `PENDING`          | En attente d'assignation à un livreur            |
| `ASSIGNEE`           | `ASSIGNED`         | Assignée à un livreur, pas encore démarrée       |
| `EN_COURS`           | `IN_PROGRESS`      | Livreur a récupéré les produits                  |
| `RECUPEREE`          | `IN_PROGRESS`      | Livreur a récupéré les produits (alias)          |
| `EN_ROUTE_CLIENT`    | `IN_PROGRESS`      | Livreur en route vers le client                  |
| `EN_ATTENTE_CLIENT`  | `IN_PROGRESS`      | Livreur attend le client                         |
| `LIVREE`             | `DELIVERED`        | Livraison terminée avec succès                   |
| `ECHEC`              | `FAILED`           | Livraison en échec                               |

### Admin → Backend (Filtrage)

Quand l'admin filtre par statut, l'API convertit automatiquement :

| Filtre Admin       | Filtre Backend (SQL)                                                      |
|--------------------|---------------------------------------------------------------------------|
| `statut=PENDING`   | `WHERE livraison.statut = 'A_AFFECTER'`                                   |
| `statut=ASSIGNED`  | `WHERE livraison.statut = 'ASSIGNEE'`                                     |
| `statut=IN_PROGRESS` | `WHERE livraison.statut IN ('EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT')` |
| `statut=DELIVERED` | `WHERE livraison.statut = 'LIVREE'`                                       |
| `statut=FAILED`    | `WHERE livraison.statut = 'ECHEC'`                                        |

### Onglets Frontend

| Onglet           | Filtre appliqué      | Description                               |
|------------------|----------------------|-------------------------------------------|
| **Toutes**       | Aucun filtre         | Toutes les livraisons sans restriction    |
| **À affecter**   | `statut=PENDING`     | Livraisons en attente d'assignation       |
| **Assignées**    | `statut=ASSIGNED`    | Livraisons assignées mais pas démarrées   |
| **En cours**     | `statut=IN_PROGRESS` | Livraisons en cours (toutes les étapes)   |
| **Terminées**    | `statut=DELIVERED`   | Livraisons réussies                       |
| **Problèmes**    | `statut=FAILED`      | Livraisons en échec                       |

---

## Statuts Commande

### Backend → Admin (Affichage)

| Statut Backend (DB)  | Statut Admin (API) | Description                                      |
|----------------------|--------------------|--------------------------------------------------|
| `BROUILLON`          | `DRAFT`            | Commande en cours de création                    |
| `A_VALIDER`          | `PENDING`          | En attente de validation                         |
| `VALIDEE`            | `VALIDATED`        | Validée, en attente de paiement                  |
| `PAYEE`              | `PAID`             | Payée, en préparation                            |
| `EN_PREPARATION`     | `PREPARING`        | En cours de préparation par les enseignes        |
| `EN_LIVRAISON`       | `IN_DELIVERY`      | En cours de livraison                            |
| `REMISE_LIVREUR`     | `IN_PROGRESS`      | Remise au livreur en cours                       |
| `LIVREE`             | `DELIVERED`        | Livrée avec succès                               |
| `ANNULEE`            | `CANCELLED`        | Annulée                                          |

---

## Implémentation

### Controller: `AdminLivraisonsController`

```php
/**
 * Convertit le statut admin vers le(s) statut(s) backend
 */
private function mapAdminStatusToBackend(string $adminStatus): string|array|null
{
    return match (strtoupper($adminStatus)) {
        'PENDING' => 'A_AFFECTER',
        'ASSIGNED' => 'ASSIGNEE',
        'IN_PROGRESS' => ['EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT'],
        'DELIVERED' => 'LIVREE',
        'FAILED' => 'ECHEC',
        default => null,
    };
}

/**
 * Convertit le statut backend vers le statut admin
 */
private function mapBackendStatusToAdmin(string $backendStatus): string
{
    return match ($backendStatus) {
        'A_AFFECTER' => 'PENDING',
        'ASSIGNEE' => 'ASSIGNED',
        'EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT' => 'IN_PROGRESS',
        'LIVREE' => 'DELIVERED',
        'ECHEC' => 'FAILED',
        default => 'PENDING',
    };
}
```

### Types TypeScript

```typescript
// Statuts backend (utilisés dans les endpoints business)
export type LivraisonStatutBackend =
  | 'A_AFFECTER'
  | 'ASSIGNEE'
  | 'RECUPEREE'
  | 'EN_COURS'
  | 'EN_ROUTE_CLIENT'
  | 'EN_ATTENTE_CLIENT'
  | 'LIVREE'
  | 'ECHEC';

// Statuts admin (utilisés dans les endpoints admin uniquement)
export type LivraisonStatutAdmin =
  | 'PENDING'      // A_AFFECTER
  | 'ASSIGNED'     // ASSIGNEE
  | 'IN_PROGRESS'  // EN_COURS, RECUPEREE, EN_ROUTE_CLIENT, EN_ATTENTE_CLIENT
  | 'DELIVERED'    // LIVREE
  | 'FAILED';      // ECHEC

// Interface de filtres pour l'admin
export interface LivraisonListFilters extends Record<string, unknown> {
  statut?: LivraisonStatutAdmin; // Utilise les statuts simplifiés
  dateFrom?: string;
  dateTo?: string;
  livreurId?: number;
  q?: string;
  page?: number;
  limit?: number;
}
```

---

## Règles de Gestion

### Transitions de Statuts Autorisées

**Backend (Workflow Business):**
```
A_AFFECTER → ASSIGNEE → RECUPEREE → EN_ROUTE_CLIENT → EN_ATTENTE_CLIENT → LIVREE
                                                                           ↓
                                                                         ECHEC
```

**Admin (Actions Possibles):**
- **Réassignation** : Possible uniquement si statut ≠ `DELIVERED` et ≠ `FAILED`
- **Annulation** : Possible uniquement si statut ≠ `DELIVERED`
- **Validation manuelle** : Possible uniquement en cas de `FAILED` (action exceptionnelle)

### Filtres par Défaut

- **Onglet "Toutes"** : Aucun filtre → affiche TOUTES les livraisons
- **Recherche** : S'applique sur `commande.id`, `client.fullName`, `livreur.fullName`
- **Dates** : Optionnelles, pas de filtre par défaut (affiche historique complet)

---

## Cas d'Usage

### 1. Admin veut voir toutes les livraisons en cours

**Frontend** :
```typescript
setFilters({ statut: 'IN_PROGRESS' });
```

**Backend** :
```sql
WHERE livraison.statut IN ('EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT')
```

### 2. Admin veut voir les livraisons non assignées

**Frontend** :
```typescript
setFilters({ statut: 'PENDING' });
```

**Backend** :
```sql
WHERE livraison.statut = 'A_AFFECTER'
```

### 3. Admin clique sur "Toutes"

**Frontend** :
```typescript
setFilters({}); // Aucun filtre
```

**Backend** :
```sql
SELECT * FROM livraison
ORDER BY created_at DESC
LIMIT 20
```

---

## FAQ

### Pourquoi deux ensembles de statuts ?

**Backend détaillé** : Nécessaire pour le tracking précis et les workflows métier (notifications, KPIs internes).

**Admin simplifié** : Facilite l'UX admin en regroupant les états similaires (un admin n'a pas besoin de distinguer `EN_ROUTE_CLIENT` de `EN_ATTENTE_CLIENT`).

### Que se passe-t-il si un nouveau statut backend est ajouté ?

Ajouter le mapping dans les deux méthodes :
1. `mapAdminStatusToBackend()` - pour les filtres
2. `mapBackendStatusToAdmin()` - pour l'affichage

Exemple : Ajout de `EN_RETOUR_ENSEIGNE` (retour produit défectueux)
```php
'IN_PROGRESS' => ['EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT', 'EN_RETOUR_ENSEIGNE'],

// ...

'EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT', 'EN_RETOUR_ENSEIGNE' => 'IN_PROGRESS',
```

### Comment tester le mapping ?

```bash
# Vérifier qu'une livraison LIVREE apparaît dans "Terminées"
curl -X GET "http://localhost:8000/api/admin/livraisons?statut=DELIVERED" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Vérifier que toutes les livraisons apparaissent dans "Toutes"
curl -X GET "http://localhost:8000/api/admin/livraisons" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## Maintenance

### Checklist avant modification

- [ ] Vérifier que le statut existe dans `Livraison::$statut` (commentaire ligne 20)
- [ ] Ajouter dans `mapAdminStatusToBackend()` si nécessaire
- [ ] Ajouter dans `mapBackendStatusToAdmin()`
- [ ] Mettre à jour `LivraisonStatutBackend` dans `types/index.ts`
- [ ] Tester les filtres frontend
- [ ] Mettre à jour cette documentation

---

**Dernière mise à jour** : 2026-01-13
