# Documentation API - Sent-Sen Commerce Multi-Enseignes

## Vue d'ensemble

Cette API REST permet la gestion complète d'une plateforme de commerce multi-enseignes avec livraison et paiements sécurisés.

## Architecture

### Entités principales
- **User** : Utilisateurs du système (Client, Enseigne, Livreur, Administrateur)
- **Commande** : Commandes principales des clients
- **SousCommande** : Commandes par enseigne
- **LigneCommande** : Détail des produits commandés
- **Livraison** : Gestion des livraisons
- **Paiement** : Traitement des paiements
- **Panier** : Panier d'achat des clients

### Workflow des statuts

#### Commande
- `BROUILLON` → `PAYEE` → `LIVREE` / `ANNULEE`

#### SousCommande
- `A_VALIDER` → `VALIDEE` → `EN_PREPARATION` → `PRETE` → `REMISE_LIVREUR`

#### Livraison
- `A_AFFECTER` → `ASSIGNEE` → `EN_COURS` → `EN_ATTENTE_CLIENT` → `LIVREE` / `ECHEC`

#### Paiement
- `INITIE` → `EN_ATTENTE` → `SUCCES` / `ECHEC`

## Endpoints API

### 1. Checkout / Commandes

#### POST /api/commandes
Créer une commande à partir du panier

**Headers :**
```
Authorization: Bearer {jwt_token}
Content-Type: application/json
```

**Réponse 201 :**
```json
{
  "success": true,
  "data": {
    "id": 123,
    "statut": "BROUILLON",
    "qrCode": "abc123...",
    "pinCode": "123456",
    "totaux": {
      "produits": "2500.00",
      "livraison": "500.00",
      "total": "3000.00"
    },
    "sousCommandes": [
      {
        "id": 456,
        "statut": "A_VALIDER",
        "prepEtaMinutes": 30,
        "enseigne": {
          "id": 1,
          "tradeName": "Super Marché Test",
          "address": "123 Avenue de la République"
        }
      }
    ]
  }
}
```

#### GET /api/commandes
Lister les commandes du client

#### GET /api/commandes/{id}
Détails d'une commande

#### POST /api/commandes/{id}/annuler
Annuler une commande

### 2. Workflow Enseigne (ROLE_ENSEIGNE)

#### GET /api/sous-commandes?statut=A_VALIDER
Lister les sous-commandes de l'enseigne

#### POST /api/sous-commandes/{id}/accepter
Accepter une sous-commande

#### POST /api/sous-commandes/{id}/preparer
Démarrer la préparation

**Body :**
```json
{
  "prepEtaMinutes": 45
}
```

#### POST /api/sous-commandes/{id}/pretes
Marquer comme prêtes

#### POST /api/sous-commandes/{id}/remise-livreur
Remettre au livreur

### 3. Dispatch & Livraison

#### POST /api/dispatch/attribuer (ROLE_ADMIN)
Attribuer une livraison à un livreur

**Body :**
```json
{
  "sousCommandeId": 456,
  "livreurId": 789
}
```

#### GET /api/livreur/assignations (ROLE_LIVREUR)
Mes assignations de livraison

#### POST /api/livraisons/{id}/pickup (ROLE_LIVREUR)
Récupérer la commande

#### POST /api/livraisons/{id}/position (ROLE_LIVREUR)
Mettre à jour la position GPS

**Body :**
```json
{
  "lat": 14.7167,
  "lng": -17.4677
}
```

#### POST /api/livraisons/{id}/prelivraison (ROLE_LIVREUR)
Arrivée chez le client

#### POST /api/livraisons/{id}/cloturer (ROLE_LIVREUR)
Clôturer la livraison avec validation QR/PIN

**Body :**
```json
{
  "qrCode": "abc123...",
  "pinCode": "123456"
}
```

#### POST /api/livraisons/{id}/echec (ROLE_LIVREUR)
Marquer comme échec

**Body :**
```json
{
  "reason": "Client injoignable"
}
```

### 4. Webhooks Paiement

#### POST /webhooks/paiement/{provider}
Webhook de paiement (OM, WAVE, FREE, CASH)

**Headers :**
```
X-Signature: {signature}
Content-Type: application/json
```

**Body :**
```json
{
  "reference": "PAY_123456",
  "status": "SUCCESS",
  "amount": 3000.00,
  "currency": "XOF",
  "metadata": {
    "transaction_id": "TXN_789",
    "provider_reference": "PROV_456"
  }
}
```

#### GET /webhooks/paiement/test
Test du endpoint webhook

## Sécurité

### Rôles
- `ROLE_CLIENT` : Accès aux commandes personnelles
- `ROLE_ENSEIGNE` : Gestion des sous-commandes de l'enseigne
- `ROLE_LIVREUR` : Gestion des livraisons assignées
- `ROLE_ADMIN` : Accès complet au système

### Voters
- **CommandeVoter** : Contrôle l'accès aux commandes
- **SousCommandeVoter** : Contrôle l'accès aux sous-commandes
- **LivraisonVoter** : Contrôle l'accès aux livraisons

### Authentification
JWT Bearer token dans le header Authorization

## Codes de réponse

- `200` : Succès
- `201` : Créé avec succès
- `400` : Données invalides
- `401` : Non authentifié
- `403` : Accès refusé
- `404` : Ressource introuvable
- `409` : Conflit (ex: stock insuffisant)
- `422` : Erreur de validation
- `500` : Erreur serveur

## Format des réponses

### Succès
```json
{
  "success": true,
  "data": { ... },
  "message": "Message optionnel"
}
```

### Erreur
```json
{
  "success": false,
  "error": "Message d'erreur",
  "details": { ... }
}
```

## Audit & Notifications

### EventLog
Toutes les actions importantes sont loggées :
- Création de commandes
- Changements de statut
- Paiements
- Livraisons

### Notifications
Notifications automatiques pour :
- Clients : statut commande, livraison
- Enseignes : nouvelles commandes
- Livreurs : nouvelles assignations

## Tests

### Fixtures
```bash
php bin/console doctrine:fixtures:load
```

### Tests unitaires
```bash
php bin/phpunit tests/Service/CheckoutServiceTest.php
php bin/phpunit tests/Controller/
```

### Validation du schéma
```bash
php bin/console doctrine:schema:validate
```

## Exemples d'utilisation

### 1. Processus complet de commande

1. **Ajouter au panier** : `POST /api/panier/items`
2. **Créer commande** : `POST /api/commandes`
3. **Paiement** : Webhook automatique
4. **Enseigne accepte** : `POST /api/sous-commandes/{id}/accepter`
5. **Préparation** : `POST /api/sous-commandes/{id}/preparer`
6. **Prêt** : `POST /api/sous-commandes/{id}/pretes`
7. **Remise livreur** : `POST /api/sous-commandes/{id}/remise-livreur`
8. **Dispatch** : `POST /api/dispatch/attribuer`
9. **Livraison** : Pickup → Position → Pré-livraison → Clôture

### 2. Gestion des erreurs

- **Stock insuffisant** : 409 Conflict
- **Codes QR/PIN incorrects** : 400 Bad Request
- **Statut invalide** : 400 Bad Request
- **Accès non autorisé** : 403 Forbidden

## Support

Pour toute question ou problème, consulter :
- Les logs d'audit : `EventLog`
- Les notifications : `Notification`
- Les tests unitaires pour les exemples d'usage
