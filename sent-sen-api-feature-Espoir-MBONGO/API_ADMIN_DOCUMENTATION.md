# API ADMIN - DOCUMENTATION COMPLÈTE
## Back-Office SENT-SEN

**Base URL** : `/api/admin/*`  
**Authentification** : JWT Token (ROLE_ADMIN requis)  
**Headers requis** : `Authorization: Bearer {token}`

---

## A) ENDPOINTS READ (Listes/Détails)

### 1. UTILISATEURS

#### GET /api/admin/users
Liste tous les utilisateurs avec pagination et filtres.

**Query Parameters** :
- `role` (string, optionnel) : Filtrer par rôle (ex: ROLE_CLIENT, ROLE_ENSEIGNE)
- `q` (string, optionnel) : Recherche par email ou téléphone
- `isActive` (boolean, optionnel) : Filtrer par statut actif/inactif
- `page` (int, défaut: 1) : Numéro de page
- `limit` (int, défaut: 20, max: 100) : Nombre d'éléments par page

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/users?role=ROLE_CLIENT&isActive=true&page=1&limit=20" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**Réponse** :
```json
{
  "items": [
    {
      "id": 1,
      "email": "client@example.com",
      "telephone": "+221771234567",
      "roles": ["ROLE_CLIENT"],
      "isActive": true,
      "createdAt": "2025-01-01T00:00:00+00:00"
    }
  ],
  "page": 1,
  "limit": 20,
  "total": 150,
  "totalPages": 8
}
```

#### GET /api/admin/users/{id}
Détail complet d'un utilisateur.

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/users/123" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

### 2. COMMANDES

#### GET /api/admin/commandes
Liste toutes les commandes avec pagination et filtres.

**Query Parameters** :
- `statut` (string, optionnel) : Filtrer par statut (BROUILLON, VALIDEE, LIVREE, etc.)
- `dateFrom` (string, optionnel) : Date de début (format ISO8601)
- `dateTo` (string, optionnel) : Date de fin (format ISO8601)
- `clientId` (int, optionnel) : Filtrer par client
- `enseigneId` (int, optionnel) : Filtrer par enseigne
- `page` (int, défaut: 1)
- `limit` (int, défaut: 20, max: 100)

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/commandes?statut=LIVREE&dateFrom=2025-01-01T00:00:00Z&page=1" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

#### GET /api/admin/commandes/{id}
Détail complet d'une commande avec sous-commandes et lignes.

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/commandes/456" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

### 3. LIVRAISONS

#### GET /api/admin/livraisons
Liste toutes les livraisons avec pagination et filtres.

**Query Parameters** :
- `statut` (string, optionnel) : Filtrer par statut (A_AFFECTER, ASSIGNEE, LIVREE, etc.)
- `dateFrom` (string, optionnel)
- `dateTo` (string, optionnel)
- `livreurId` (int, optionnel) : Filtrer par livreur
- `page` (int, défaut: 1)
- `limit` (int, défaut: 20, max: 100)

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/livraisons?statut=A_AFFECTER&page=1" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

#### GET /api/admin/livraisons/{id}
Détail d'une livraison.

---

### 4. PAIEMENTS

#### GET /api/admin/paiements
Liste tous les paiements avec pagination et filtres.

**Query Parameters** :
- `statut` (string, optionnel) : INITIE, EN_ATTENTE, SUCCES, ECHEC
- `methode` (string, optionnel) : OM, WAVE, FREE, CASH
- `dateFrom` (string, optionnel)
- `dateTo` (string, optionnel)
- `page` (int, défaut: 1)
- `limit` (int, défaut: 20, max: 100)

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/paiements?methode=CASH&statut=SUCCES" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

#### GET /api/admin/paiements/{id}
Détail d'un paiement avec payload complet.

---

### 5. ENSEIGNES

#### GET /api/admin/enseignes
Liste toutes les enseignes avec pagination et filtres.

**Query Parameters** :
- `q` (string, optionnel) : Recherche par nom ou adresse
- `isActive` (boolean, optionnel) : Filtrer par enseigne ouverte/fermée
- `page` (int, défaut: 1)
- `limit` (int, défaut: 20, max: 100)

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/enseignes?isActive=true&q=restaurant" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

### 6. PRODUITS

#### GET /api/admin/produits
Liste tous les produits avec pagination et filtres.

**Query Parameters** :
- `q` (string, optionnel) : Recherche par nom ou description
- `enseigneId` (int, optionnel) : Filtrer par enseigne
- `isActive` (boolean, optionnel) : Filtrer par disponibilité
- `page` (int, défaut: 1)
- `limit` (int, défaut: 20, max: 100)

**Exemple curl** :
```bash
curl -X GET "https://api.example.com/api/admin/produits?enseigneId=5&isActive=true" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

## B) ENDPOINTS ACTIONS (MVP)

### 1. UTILISATEURS

#### PATCH /api/admin/users/{id}/suspend
Suspendre un utilisateur (désactive son compte).

**Body** :
```json
{
  "motif": "Comportement inapproprié - Article X des CGU"
}
```

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/users/123/suspend" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"motif": "Violation des CGU"}'
```

**Réponse** :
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

**EventLog créé** : `admin_user_suspended` avec metadata (motif, before/after)

---

#### PATCH /api/admin/users/{id}/restore
Restaurer un utilisateur (réactive son compte).

**Body** :
```json
{
  "motif": "Erreur corrigée après vérification"
}
```

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/users/123/restore" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"motif": "Vérification effectuée, compte restauré"}'
```

**EventLog créé** : `admin_user_restored`

---

### 2. ENSEIGNES / PRODUITS

#### PATCH /api/admin/enseignes/{id}/toggle-active
Activer/désactiver une enseigne.

**Body** :
```json
{
  "isActive": false,
  "motif": "Fermeture temporaire pour travaux"
}
```

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/enseignes/10/toggle-active" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"isActive": false, "motif": "Fermeture temporaire"}'
```

**EventLog créé** : `admin_enseigne_toggle_active`

---

#### PATCH /api/admin/produits/{id}/toggle-active
Activer/désactiver un produit.

**Body** :
```json
{
  "isActive": false,
  "motif": "Rupture de stock - réapprovisionnement prévu demain"
}
```

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/produits/789/toggle-active" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"isActive": false, "motif": "Produit temporairement indisponible"}'
```

**EventLog créé** : `admin_produit_toggle_active`

---

### 3. COMMANDES / LIVRAISONS

#### PATCH /api/admin/commandes/{id}/cancel
Annuler une commande (admin).

**Body** :
```json
{
  "motif": "Problème de paiement - remboursement nécessaire",
  "force": false
}
```

**Règles** :
- Ne peut pas annuler une commande LIVREE sans `force: true`
- Annule automatiquement toutes les sous-commandes non-livrées
- Transactionnelle avec EventLog

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/commandes/456/cancel" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"motif": "Demande client - paiement échoué", "force": false}'
```

**EventLog créé** : `admin_commande_cancelled`

---

#### PATCH /api/admin/livraisons/{id}/reassign
Réassigner une livraison à un autre livreur.

**Body** :
```json
{
  "livreurId": 42,
  "motif": "Livreur initial indisponible - réassignation urgente"
}
```

**Règles** :
- Vérifie que le nouveau livreur est disponible
- Vérifie la compatibilité du véhicule si nécessaire
- Remet la livraison à `A_AFFECTER` si elle était déjà assignée
- Transactionnelle avec EventLog

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/livraisons/789/reassign" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"livreurId": 42, "motif": "Réassignation nécessaire"}'
```

**EventLog créé** : `admin_livraison_reassigned`

---

#### PATCH /api/admin/livraisons/{id}/mark-failed
Marquer une livraison comme échouée.

**Body** :
```json
{
  "motif": "Client injoignable après 3 tentatives"
}
```

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/livraisons/789/mark-failed" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"motif": "Impossible de livrer"}'
```

**EventLog créé** : `admin_livraison_marked_failed`

---

#### PATCH /api/admin/livraisons/{id}/manual-validate
Validation manuelle d'une livraison (ACTION CRITIQUE - très encadrée).

**Body** :
```json
{
  "motif": "Validation manuelle après appel client - livraison confirmée"
}
```

**Règles strictes** :
- Seulement si statut = `EN_ATTENTE_CLIENT`, `EN_ROUTE_CLIENT`, ou `ECHEC`
- Marque la livraison et la commande comme `LIVREE`
- Marque toutes les sous-commandes comme `LIVREE`
- Si paiement CASH non confirmé, le confirme automatiquement
- **Action très critique** - log avec warning dans EventLog

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/livraisons/789/manual-validate" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"motif": "Validation exceptionnelle après vérification"}'
```

**EventLog créé** : `admin_livraison_manual_validated` avec warning

---

### 4. PAIEMENTS

#### PATCH /api/admin/paiements/{id}/mark-disputed
Marquer un paiement comme disputé.

**Body** :
```json
{
  "motif": "Client déclare ne pas avoir reçu le service - investigation nécessaire"
}
```

**Note** : Le statut "disputé" est stocké dans `payload.metadata` car l'entité Paiement n'a pas de champ `disputed` natif.

**Exemple curl** :
```bash
curl -X PATCH "https://api.example.com/api/admin/paiements/123/mark-disputed" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"motif": "Réclamation client"}'
```

**EventLog créé** : `admin_paiement_marked_disputed`

**Payload modifié** :
```json
{
  "disputed": true,
  "disputed_at": "2025-01-27T10:00:00+00:00",
  "disputed_by_admin": 1,
  "disputed_motif": "..."
}
```

---

#### POST /api/admin/paiements/{id}/refund-request
Demander un remboursement (enregistre la demande).

**Body** :
```json
{
  "motif": "Remboursement demandé par le client - produit défectueux",
  "amount": 5000.00
}
```

**Note importante** : Cette action enregistre uniquement la **demande** de remboursement dans les métadonnées. Le remboursement réel doit être effectué manuellement via PayTech/API externe car le projet actuel ne supporte pas les remboursements automatiques.

**Exemple curl** :
```bash
curl -X POST "https://api.example.com/api/admin/paiements/123/refund-request" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"motif": "Remboursement demandé", "amount": 5000.00}'
```

**Réponse** :
```json
{
  "success": true,
  "message": "Demande de remboursement enregistrée",
  "paiement": {
    "id": 123,
    "payload": {
      "refund_requested": true,
      "refund_requested_at": "2025-01-27T10:00:00+00:00",
      "refund_requested_by_admin": 1,
      "refund_motif": "...",
      "refund_amount": 5000.00
    }
  },
  "note": "Le remboursement doit être traité manuellement via PayTech/API externe"
}
```

**EventLog créé** : `admin_paiement_refund_requested`

---

## ENDPOINTS IMPOSSIBLES SANS MODIFICATIONS DE MODÈLE

### ❌ PATCH /api/admin/users/{id}/reset-pin
**Raison** : L'entité User n'a pas de champ `pin`. Les codes PIN sont liés aux Commandes (qrCode/pinCode), pas aux utilisateurs.

**Solution** : Si besoin, créer une entité UserPin séparée ou modifier le modèle User.

---

### ❌ POST /api/admin/paiements/{id}/refund (réel)
**Raison** : Le projet actuel utilise PayTech pour les paiements, mais n'a pas implémenté d'endpoint de remboursement automatique. PayTech nécessite des appels API spécifiques non intégrés.

**Solution actuelle** : `/api/admin/paiements/{id}/refund-request` enregistre la demande dans metadata. Le remboursement réel doit être fait manuellement.

**Pour implémenter le remboursement réel** :
1. Intégrer l'API PayTech de remboursement
2. Créer un service PayTechRefundService
3. Ajouter un endpoint POST `/api/admin/paiements/{id}/refund` qui appelle PayTech
4. Gérer les cas d'échec et les webhooks de remboursement

---

## GESTION DES ERREURS

Tous les endpoints retournent des erreurs au format standard :

```json
{
  "error": "Message d'erreur",
  "details": {
    "field": ["Message de validation"]
  }
}
```

**Codes HTTP** :
- `200` : Succès
- `400` : Erreur de validation ou logique métier
- `401` : Non authentifié
- `403` : Accès refusé (pas ROLE_ADMIN)
- `404` : Ressource introuvable
- `422` : Erreur de validation des données

---

## EVENTLOG - AUDIT TRAIL

Chaque action admin crée automatiquement un EventLog avec :

- **action** : Nom de l'action (ex: `admin_user_suspended`)
- **entityType** : Type d'entité cible (ex: `User`, `Commande`)
- **entityId** : ID de l'entité cible
- **actor** : Utilisateur admin qui a effectué l'action
- **metadata** : Détails (motif, before/after, etc.)
- **ip** : Adresse IP de l'admin
- **createdAt** : Timestamp

**Consultation des logs** : `GET /api/admin/logs` (existant)

---

## TRANSACTIONS

Toutes les actions critiques utilisent des transactions Doctrine pour garantir la cohérence :

- Suspendre/Restaurer utilisateur
- Annuler commande
- Réassigner livraison
- Validation manuelle livraison
- Marquer paiement disputé
- Demander remboursement

En cas d'erreur, la transaction est rollback et aucune modification n'est persistée.

---

## SÉCURITÉ

- **Toutes les routes** : `/api/admin/*` exigent `ROLE_ADMIN`
- **IsGranted** : Utilisé sur tous les contrôleurs via `#[IsGranted('ROLE_ADMIN')]`
- **Validation** : Tous les DTOs sont validés via ValidationService
- **Audit** : Toutes les actions sont loggées dans EventLog
- **Transactions** : Actions critiques transactionnelles

---

**Version** : 1.0  
**Date** : 2025-01-27  
**Auteur** : Architecture Symfony
