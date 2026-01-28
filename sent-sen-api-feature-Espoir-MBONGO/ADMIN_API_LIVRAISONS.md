# API Admin - Module Livraisons

Documentation complète des endpoints d'administration pour la gestion des livraisons.

---

## Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [Endpoints](#endpoints)
   - [GET /api/admin/livraisons](#get-apiadminlivraisons)
   - [GET /api/admin/livraisons/{id}](#get-apiadminlivraisonsid)
   - [PATCH /api/admin/livraisons/{id}/reassign](#patch-apiadminlivraisonsidreassign)
   - [GET /api/admin/livraisons/{id}/tracking](#get-apiadminlivraisonsidtracking)
3. [Mapping des statuts](#mapping-des-statuts)
4. [Codes d'erreur](#codes-derreur)
5. [Notes d'implémentation](#notes-dimplémentation)

---

## Vue d'ensemble

Le module Livraisons permet aux administrateurs de :
- Visualiser toutes les livraisons avec filtrage et recherche
- Consulter les détails complets d'une livraison (points de collecte, client, livreur)
- Réassigner une livraison à un autre livreur
- Suivre la position GPS en temps réel

**Sécurité** : Tous les endpoints nécessitent `ROLE_ADMIN`.

**Format des réponses** : Statuts simplifiés pour l'interface admin (`PENDING`, `ASSIGNED`, `IN_PROGRESS`, `DELIVERED`, `FAILED`).

---

## Endpoints

### GET /api/admin/livraisons

Liste paginée des livraisons avec filtres.

#### Paramètres Query

| Paramètre | Type   | Requis | Description                                    |
|-----------|--------|--------|------------------------------------------------|
| page      | int    | Non    | Numéro de page (défaut: 1)                     |
| limit     | int    | Non    | Items par page (défaut: 20, max: 100)          |
| statut    | string | Non    | Filtre: `PENDING`, `ASSIGNED`, `IN_PROGRESS`, `DELIVERED`, `FAILED` |
| livreurId | int    | Non    | ID du livreur                                  |
| dateFrom  | string | Non    | Date de début (ISO 8601)                       |
| dateTo    | string | Non    | Date de fin (ISO 8601)                         |
| q         | string | Non    | Recherche (ID commande, nom client, nom livreur)|

#### Exemple de requête

```bash
# Liste simple
curl -X GET "http://localhost:8000/api/admin/livraisons" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Avec filtres
curl -X GET "http://localhost:8000/api/admin/livraisons?statut=IN_PROGRESS&livreurId=5&page=1&limit=20" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Avec recherche
curl -X GET "http://localhost:8000/api/admin/livraisons?q=Medhi" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Avec période
curl -X GET "http://localhost:8000/api/admin/livraisons?dateFrom=2026-01-01T00:00:00Z&dateTo=2026-01-31T23:59:59Z" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

#### Réponse 200 OK

```json
{
  "items": [
    {
      "id": 42,
      "statut": "IN_PROGRESS",
      "commandeId": 127,
      "client": {
        "id": 15,
        "fullName": "MANKELE Medhi",
        "phone": "77 123 45 67"
      },
      "livreur": {
        "id": 5,
        "fullName": "Amadou Diallo",
        "vehiculeType": "MOTO"
      },
      "deliveryAddress": "Sacré Coeur 3, Dakar",
      "distanceKm": 8.5,
      "vehiculeRequis": "MOTO",
      "createdAt": "2026-01-13T10:30:00+00:00",
      "pickupAt": "2026-01-13T10:45:00+00:00",
      "deliveredAt": null
    }
  ],
  "total": 127,
  "page": 1,
  "limit": 20,
  "totalPages": 7
}
```

#### Notes

- Les statuts retournés sont **simplifiés** pour l'admin (voir [Mapping des statuts](#mapping-des-statuts))
- La recherche (`q`) utilise un `LIKE` sur `commande.id`, `client.fullName`, `livreur.fullName`
- Pas de N+1 queries : utilise `LEFT JOIN` + `addSelect()` pour eager loading
- QueryBuilder séparé pour le comptage (évite `NonUniqueResultException`)

---

### GET /api/admin/livraisons/{id}

Détail complet d'une livraison.

#### Paramètres

| Paramètre | Type | Requis | Description      |
|-----------|------|--------|------------------|
| id        | int  | Oui    | ID de la livraison|

#### Exemple de requête

```bash
curl -X GET "http://localhost:8000/api/admin/livraisons/42" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

#### Réponse 200 OK

```json
{
  "id": 42,
  "statut": "IN_PROGRESS",
  "vehiculeRequis": "MOTO",
  "distanceTotaleKm": 8.5,
  "pickupAt": "2026-01-13T10:45:00+00:00",
  "deliveredAt": null,
  "createdAt": "2026-01-13T10:30:00+00:00",
  "updatedAt": "2026-01-13T10:50:00+00:00",

  "position": {
    "latitude": 14.7145,
    "longitude": -17.4676
  },

  "pickupCodes": {
    "qrCode": "a1b2c3d4e5f6..._1705142700",
    "pinCode": "123456",
    "expiresAt": "2026-01-13T11:45:00+00:00",
    "attempts": 0
  },

  "commande": {
    "id": 127,
    "statut": "EN_LIVRAISON",
    "total": 15000,
    "totalProduits": 12500,
    "totalLivraison": 2500,
    "deliveryAddress": "Sacré Coeur 3, Dakar",
    "deliveryLat": 14.7145,
    "deliveryLng": -17.4676,
    "createdAt": "2026-01-13T10:30:00+00:00"
  },

  "client": {
    "id": 15,
    "fullName": "MANKELE Medhi",
    "phone": "77 123 45 67",
    "email": "medhi@example.com"
  },

  "livreur": {
    "id": 5,
    "fullName": "Amadou Diallo",
    "phone": "77 987 65 43",
    "email": "amadou@example.com",
    "vehiculeType": "MOTO",
    "isAvailable": false
  },

  "pickupPoints": [
    {
      "id": 201,
      "statut": "RECUPEREE",
      "ordreCollecte": 1,
      "isRecuperee": true,
      "recupereeAt": "2026-01-13T10:50:00+00:00",
      "enseigne": {
        "id": 8,
        "tradeName": "Restaurant Le Palais",
        "address": "Plateau, Dakar",
        "latitude": 14.6928,
        "longitude": -17.4467,
        "phone": "33 821 12 34"
      }
    },
    {
      "id": 202,
      "statut": "PRETE",
      "ordreCollecte": 2,
      "isRecuperee": false,
      "recupereeAt": null,
      "enseigne": {
        "id": 12,
        "tradeName": "Boulangerie Dakar",
        "address": "Mermoz, Dakar",
        "latitude": 14.7205,
        "longitude": -17.4703,
        "phone": "33 825 67 89"
      }
    }
  ]
}
```

#### Réponse 404 Not Found

```json
{
  "error": "Livraison introuvable"
}
```

#### Notes

- Contient **tous les détails** nécessaires pour l'administration
- `pickupPoints` est trié par `ordreCollecte` (ordre de passage du livreur)
- `position` contient la **dernière position GPS connue** du livreur
- `pickupCodes` : codes QR/PIN pour vérification par les marchands

---

### PATCH /api/admin/livraisons/{id}/reassign

Réassigner une livraison à un autre livreur.

#### Paramètres

| Paramètre | Type | Requis | Description      |
|-----------|------|--------|------------------|
| id        | int  | Oui    | ID de la livraison|

#### Body JSON

```json
{
  "livreurId": 7,
  "motif": "Indisponibilité du livreur initial - réassignation urgente"
}
```

| Champ     | Type   | Requis | Description                 |
|-----------|--------|--------|-----------------------------|
| livreurId | int    | Oui    | ID du nouveau livreur       |
| motif     | string | Non    | Raison de la réassignation  |

#### Exemple de requête

```bash
curl -X PATCH "http://localhost:8000/api/admin/livraisons/42/reassign" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "livreurId": 7,
    "motif": "Livreur en panne - réassignation urgente"
  }'
```

#### Réponse 200 OK

```json
{
  "success": true,
  "message": "Livraison réassignée avec succès",
  "livraison": {
    "id": 42,
    "statut": "ASSIGNED",
    "livreur": {
      "id": 7,
      "fullName": "Ibrahima Sarr",
      "phone": "77 555 66 77",
      "email": "ibrahima@example.com",
      "vehiculeType": "MOTO",
      "isAvailable": false
    }
  }
}
```

#### Réponse 404 Not Found

```json
{
  "error": "Livraison introuvable"
}
```

ou

```json
{
  "error": "Livreur introuvable"
}
```

#### Réponse 422 Unprocessable Entity

```json
{
  "error": "livreurId requis"
}
```

ou

```json
{
  "error": "Impossible de réassigner une livraison terminée ou en échec"
}
```

ou

```json
{
  "error": "Ce livreur n'est pas actif"
}
```

ou

```json
{
  "error": "Cet utilisateur n'a pas le rôle LIVREUR"
}
```

#### Validations

1. ✅ Livraison existe
2. ✅ Livraison **n'est pas** en statut `LIVREE` ou `ECHEC`
3. ✅ Nouveau livreur existe
4. ✅ Nouveau livreur a `user.isActive = true`
5. ✅ Nouveau livreur a `ROLE_LIVREUR` dans ses rôles
6. ✅ Si livraison était `A_AFFECTER`, elle passe à `ASSIGNEE`

#### Notes

- Permet de **réassigner** (changer de livreur) ou **assigner** (première assignation)
- TODO: Ajouter l'audit trail via `AuditService` (commenté dans le code)
- TODO: Envoyer notifications push au nouveau livreur et à l'ancien

---

### GET /api/admin/livraisons/{id}/tracking

Suivi GPS d'une livraison (position du livreur).

#### Paramètres

| Paramètre | Type | Requis | Description      |
|-----------|------|--------|------------------|
| id        | int  | Oui    | ID de la livraison|

#### Exemple de requête

```bash
curl -X GET "http://localhost:8000/api/admin/livraisons/42/tracking" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

#### Réponse 200 OK

```json
{
  "livraison_id": 42,
  "statut": "IN_PROGRESS",
  "current_position": {
    "latitude": 14.7145,
    "longitude": -17.4676,
    "updated_at": "2026-01-13T10:55:00+00:00"
  },
  "livreur": {
    "id": 5,
    "fullName": "Amadou Diallo",
    "vehiculeType": "MOTO"
  },
  "destination": {
    "address": "Sacré Coeur 3, Dakar",
    "latitude": 14.7145,
    "longitude": -17.4676
  }
}
```

#### Réponse 404 Not Found

```json
{
  "error": "Livraison introuvable"
}
```

#### Notes

- Retourne la **dernière position GPS connue** (`livraison.lastLat`, `livraison.lastLng`)
- TODO: Si un système de stockage d'historique GPS existe (table `tracking_points`), ajouter un champ `history` avec toutes les positions
- La position est mise à jour par le livreur via `POST /api/livraisons/{id}/position` (endpoint business)

---

## Mapping des statuts

L'API admin utilise des statuts **simplifiés** pour faciliter l'interface utilisateur.

### Statuts Backend → Admin

| Backend (DB)        | Admin (API)  | Description                              |
|---------------------|--------------|------------------------------------------|
| `A_AFFECTER`        | `PENDING`    | En attente d'assignation à un livreur    |
| `ASSIGNEE`          | `ASSIGNED`   | Assignée à un livreur, pas encore démarrée|
| `EN_COURS`          | `IN_PROGRESS`| Livreur a récupéré les produits          |
| `RECUPEREE`         | `IN_PROGRESS`| Livreur a récupéré les produits (alias)  |
| `EN_ROUTE_CLIENT`   | `IN_PROGRESS`| Livreur en route vers le client          |
| `EN_ATTENTE_CLIENT` | `IN_PROGRESS`| Livreur attend le client                 |
| `LIVREE`            | `DELIVERED`  | Livraison terminée avec succès           |
| `ECHEC`             | `FAILED`     | Livraison en échec                       |

### Filtrage par statut admin

Quand vous filtrez par `statut=IN_PROGRESS`, le backend convertit automatiquement vers :

```sql
WHERE livraison.statut IN ('EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT')
```

---

## Codes d'erreur

| Code | Message                                                      | Signification                          |
|------|--------------------------------------------------------------|----------------------------------------|
| 200  | OK                                                           | Succès                                 |
| 401  | Unauthorized                                                 | Token manquant ou invalide             |
| 403  | Access Denied                                                | Rôle ROLE_ADMIN requis                 |
| 404  | Livraison introuvable / Livreur introuvable                  | Ressource n'existe pas                 |
| 422  | Validation errors                                            | Données invalides (voir message)       |
| 500  | Internal Server Error                                        | Erreur serveur                         |

---

## Notes d'implémentation

### Performance

1. **Pagination** : Limitée à 100 items max par page
2. **Eager Loading** : Utilise `LEFT JOIN` + `addSelect()` pour éviter les N+1 queries
3. **Comptage** : QueryBuilder séparé pour le `COUNT(DISTINCT)` (évite les conflits avec `GROUP BY`)

### Sécurité

1. ✅ Tous les endpoints protégés par `#[IsGranted('ROLE_ADMIN')]`
2. ✅ Validation des IDs (regex `\d+` dans les routes)
3. ✅ Vérification des statuts avant réassignation
4. ✅ Vérification que le livreur est actif et a ROLE_LIVREUR

### Évolutions futures

#### 1. Historique GPS complet

Actuellement, seule la **dernière position** est stockée (`lastLat`, `lastLng`).

Pour un tracking complet, créer une table `tracking_point` :

```sql
CREATE TABLE tracking_point (
    id SERIAL PRIMARY KEY,
    livraison_id INT NOT NULL REFERENCES livraison(id) ON DELETE CASCADE,
    latitude FLOAT NOT NULL,
    longitude FLOAT NOT NULL,
    recorded_at TIMESTAMP NOT NULL DEFAULT NOW(),
    INDEX idx_tracking_livraison (livraison_id, recorded_at)
);
```

Modifier `GET /api/admin/livraisons/{id}/tracking` :

```json
{
  "current_position": { ... },
  "history": [
    {
      "latitude": 14.6928,
      "longitude": -17.4467,
      "timestamp": "2026-01-13T10:45:00+00:00"
    },
    {
      "latitude": 14.7050,
      "longitude": -17.4550,
      "timestamp": "2026-01-13T10:50:00+00:00"
    }
  ]
}
```

#### 2. Audit Trail

Actuellement commenté dans le code, à implémenter via `AuditService` :

```php
$this->auditService->log('livraison.reassign', [
    'livraison_id' => $livraison->getId(),
    'old_livreur_id' => $oldLivreur?->getId(),
    'new_livreur_id' => $newLivreur->getId(),
    'admin_id' => $this->getUser()->getId(),
    'motif' => $motif,
]);
```

#### 3. Statistiques globales

Ajouter `GET /api/admin/livraisons/stats` pour des KPIs globaux :

```json
{
  "today": {
    "pending": 15,
    "assigned": 8,
    "in_progress": 12,
    "delivered": 45,
    "failed": 2
  },
  "week": { ... },
  "month": { ... }
}
```

#### 4. Notifications push

Lors de la réassignation, notifier :
- Nouveau livreur : "Nouvelle mission assignée #42"
- Ancien livreur (si existait) : "Mission #42 réassignée à un autre livreur"
- Client : "Un nouveau livreur a été assigné à votre commande"

---

## Checklist de test

### GET /api/admin/livraisons

- [ ] Liste sans filtre retourne HTTP 200 avec pagination
- [ ] Filtre par `statut=PENDING` fonctionne
- [ ] Filtre par `statut=IN_PROGRESS` retourne toutes les livraisons en cours
- [ ] Filtre par `livreurId` fonctionne
- [ ] Filtre par date (`dateFrom`, `dateTo`) fonctionne
- [ ] Recherche `q` trouve par ID commande, nom client, nom livreur
- [ ] Pagination fonctionne (page 2, 3, etc.)
- [ ] Limite respectée (max 100)
- [ ] Pas de N+1 queries (vérifier les logs SQL)

### GET /api/admin/livraisons/{id}

- [ ] Détail retourne HTTP 200 avec toutes les données
- [ ] Retourne 404 si ID inexistant
- [ ] `pickupPoints` est trié par `ordreCollecte`
- [ ] Position GPS présente si livreur a mis à jour
- [ ] Codes pickup présents si générés

### PATCH /api/admin/livraisons/{id}/reassign

- [ ] Réassignation fonctionne (HTTP 200)
- [ ] Retourne 404 si livraison inexistante
- [ ] Retourne 404 si livreur inexistant
- [ ] Retourne 422 si `livreurId` manquant
- [ ] Retourne 422 si livraison déjà `LIVREE`
- [ ] Retourne 422 si livraison déjà `ECHEC`
- [ ] Retourne 422 si livreur non actif
- [ ] Retourne 422 si livreur sans `ROLE_LIVREUR`
- [ ] Statut passe à `ASSIGNED` si était `A_AFFECTER`

### GET /api/admin/livraisons/{id}/tracking

- [ ] Retourne HTTP 200 avec position actuelle
- [ ] Retourne 404 si livraison inexistante
- [ ] Position correspond à `lastLat`/`lastLng` de la livraison

---

## Exemples cURL complets

### Scénario complet

```bash
# 1. Liste des livraisons en cours
curl -X GET "http://localhost:8000/api/admin/livraisons?statut=IN_PROGRESS" \
  -H "Authorization: Bearer YOUR_TOKEN"

# 2. Détail d'une livraison
curl -X GET "http://localhost:8000/api/admin/livraisons/42" \
  -H "Authorization: Bearer YOUR_TOKEN"

# 3. Réassigner à un nouveau livreur
curl -X PATCH "http://localhost:8000/api/admin/livraisons/42/reassign" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "livreurId": 7,
    "motif": "Livreur initial en panne"
  }'

# 4. Vérifier le tracking GPS
curl -X GET "http://localhost:8000/api/admin/livraisons/42/tracking" \
  -H "Authorization: Bearer YOUR_TOKEN"

# 5. Rechercher par nom de client
curl -X GET "http://localhost:8000/api/admin/livraisons?q=Medhi" \
  -H "Authorization: Bearer YOUR_TOKEN"

# 6. Filtrer par livreur et période
curl -X GET "http://localhost:8000/api/admin/livraisons?livreurId=5&dateFrom=2026-01-01T00:00:00Z&dateTo=2026-01-31T23:59:59Z" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## Contact / Support

Pour toute question ou amélioration, contacter l'équipe de développement.

**Version** : 1.0.0
**Dernière mise à jour** : 2026-01-13
