# AUDIT BACKEND SYMFONY - ORIENTÉ ADMIN WEB
## Projet SENT-SEN

---

## A) CARTOGRAPHIE TECHNIQUE

### 1. LISTE DES ENTITÉS PRINCIPALES + RELATIONS

#### **User** (Entité centrale)
- **Relations OneToOne** :
  - `→ Enseigne` (mappedBy: 'user')
  - `→ Client` (mappedBy: 'user')
  - `→ Livreur` (mappedBy: 'user')
  - `→ Administrateur` (mappedBy: 'user')
- **Champs** : `id`, `email`, `password`, `telephone`, `roles` (JSON), `isActive`, `createdAt`, `fcmToken`

#### **Client**
- **Relations** :
  - `→ User` (OneToOne, owning side)
  - `→ Panier` (OneToOne, inversedBy)
- **Champs** : `id`, `fullName`, `loyaltyPoints`, `avatarUrl`

#### **Enseigne**
- **Relations** :
  - `→ User` (OneToOne, inversedBy)
  - `→ Produit[]` (OneToMany, mappedBy: 'enseigne')
  - `→ Category` (ManyToOne) : catégorie principale
- **Champs** : `id`, `tradeName`, `isOpen`, `avgPreparationsMinutes`, `address`, `latitude`, `longitude`, `logoUrl`, `coverImageUrl`

#### **Livreur**
- **Relations** :
  - `→ User` (OneToOne, inversedBy)
- **Champs** : `id`, `vehiculeType`, `licenseId`, `isAvailable`, `avatarUrl`, `fullName`

#### **Administrateur**
- **Relations** :
  - `→ User` (OneToOne, inversedBy)
- **Champs** : `id`, `level`, `fullName`

#### **Produit**
- **Relations** :
  - `→ Enseigne` (ManyToOne, owning side)
  - `→ Category` (ManyToOne)
- **Champs** : `id`, `name`, `description`, `price` (DECIMAL), `imageUrl`, `stock`, `isAvailable`, `createdAt`

#### **Category**
- **Relations** :
  - `→ Category` (ManyToOne self) : parent
  - `→ Category[]` (OneToMany self) : children
  - `→ Enseigne[]` (OneToMany) : enseignes
  - `→ Enseigne` (ManyToOne, nullable) : propriétaire (catégories personnalisées)
- **Champs** : `id`, `name`, `description`, `slug`, `position`, `isActive`, `iconUrl`, `type` ('primary' | 'secondary')

#### **Commande**
- **Relations** :
  - `→ Client` (ManyToOne, owning side)
  - `→ Paiement` (OneToOne, inversedBy)
  - `→ SousCommande[]` (OneToMany, mappedBy: 'commande')
- **Champs** : `id`, `totalProduits` (DECIMAL), `totalLivraison` (DECIMAL), `total` (DECIMAL), `statut`, `qrCode`, `pinCode`, `deliveryAddress`, `deliveryLat`, `deliveryLng`, `createdAt`, `paidAt`, `canceledAt`

#### **SousCommande**
- **Relations** :
  - `→ Commande` (ManyToOne, inversedBy)
  - `→ Enseigne` (ManyToOne)
  - `→ Livraison` (ManyToOne, nullable)
  - `→ LigneCommande[]` (OneToMany, mappedBy: 'sousCommande')
- **Champs** : `id`, `statut`, `prepEtaMinutes`, `ordreCollecte`, `isRecuperee`, `recupereeAt`, `updatedAt`

#### **LigneCommande**
- **Relations** :
  - `→ SousCommande` (ManyToOne, inversedBy)
  - `→ Produit` (ManyToOne)
- **Champs** : `id`, `quantity`, `unitPrice` (DECIMAL), `totalLigne` (DECIMAL)

#### **Livraison**
- **Relations** :
  - `→ Commande` (ManyToOne, owning side)
  - `→ Livreur` (ManyToOne, nullable)
- **Champs** : `id`, `statut`, `pickupAt`, `deliveredAt`, `lastLat`, `lastLng`, `createdAt`, `updatedAt`, `pickupQrCode`, `pickupPinCode`, `pickupCodeExpiresAt`, `pickupRequestedAt`, `pickupVerifiedAt`, `pickupMethod`, `pickupAttempts`, `pickupVerifiedByUserId`, `vehiculeRequis`, `distanceTotaleKm`

#### **Paiement**
- **Relations** :
  - `→ Commande` (OneToOne, owning side)
- **Champs** : `id`, `methode` ('OM' | 'WAVE' | 'FREE' | 'CASH'), `reference`, `statut`, `payload` (JSON), `updatedAt`

#### **Panier**
- **Relations** :
  - `→ Client` (OneToOne, inversedBy)
  - `→ PanierItem[]` (OneToMany, mappedBy: 'panier')
- **Champs** : `id`, `updatedAt`

#### **PanierItem**
- **Relations** :
  - `→ Panier` (ManyToOne, inversedBy)
  - `→ Produit` (ManyToOne)
- **Champs** : `id`, `quantity`, `unitPrice` (DECIMAL)

#### **Adresse** (address)
- **Relations** :
  - `→ Client` (ManyToOne)
- **Champs** : `id`, `label`, `fullAddress`, `latitude`, `longitude`, `isDefault`, `createdAt`

#### **Notification**
- **Relations** :
  - `→ User` (ManyToOne)
- **Champs** : `id`, `type`, `title`, `message`, `payload` (JSON), `isRead`, `createdAt`

#### **Autres entités identifiées** (non détaillées pour l'admin MVP)
- `EventLog` : logs d'audit
- `RefreshToken` : tokens de rafraîchissement
- `WebhookEventDedup` : déduplication webhooks

---

### 2. STATUTS POSSIBLES ET TRANSITIONS

#### **Commande**
- **Statuts trouvés** :
  - `BROUILLON` (initial)
  - `A_VALIDER`
  - `VALIDEE`
  - `PAYEE`
  - `EN_PREPARATION`
  - `EN_LIVRAISON`
  - `REMISE_LIVREUR`
  - `LIVREE`
  - `ANNULEE`

- **Transitions observées dans le code** :
  - `BROUILLON` → `A_VALIDER` (CheckoutService::processCheckout)
  - `A_VALIDER` → `VALIDEE` (PaymentWebhookService::handleSuccessPayment)
  - `VALIDEE` → `LIVREE` (LivraisonController::completeWithPayment)
  - `BROUILLON` → `ANNULEE` (CommandeController::cancel)
  - **Note** : Les transitions via SousCommandeService semblent mettre à jour le statut parent automatiquement

#### **SousCommande**
- **Statuts trouvés** :
  - `A_VALIDER` (initial)
  - `VALIDEE`
  - `EN_PREPARATION`
  - `PRETE`
  - `REMISE_LIVREUR`
  - `RECUPEREE`
  - `LIVREE`
  - `ANNULEE`

- **Transitions observées** :
  - `A_VALIDER` → `VALIDEE` (SousCommandeService::accepter)
  - `VALIDEE` → `EN_PREPARATION` (SousCommandeService::preparer)
  - `EN_PREPARATION` → `PRETE` (SousCommandeService::marquerPretes)
  - `PRETE` → `REMISE_LIVREUR` (DriverVerificationService)
  - `REMISE_LIVREUR` → `RECUPEREE` (DriverVerificationService)
  - `→ LIVREE` (LivraisonController::completeWithPayment)
  - `→ ANNULEE` (fixtures)

#### **Livraison**
- **Statuts trouvés** :
  - `A_AFFECTER` (initial)
  - `ASSIGNEE`
  - `RECUPEREE`
  - `EN_COURS`
  - `EN_ROUTE_CLIENT`
  - `EN_ATTENTE_CLIENT`
  - `LIVREE`
  - `ECHEC`

- **Transitions observées** :
  - `A_AFFECTER` → `ASSIGNEE` (LivraisonController::accepter)
  - `ASSIGNEE` → `RECUPEREE` (DriverVerificationService)
  - `RECUPEREE` → `EN_ROUTE_CLIENT` (DriverVerificationService::startDeliveryToClient)
  - `EN_ROUTE_CLIENT` → `EN_ATTENTE_CLIENT` (LivraisonController::prelivraison)
  - `EN_ATTENTE_CLIENT` → `LIVREE` (LivraisonController::completeWithPayment)
  - `→ ECHEC` (LivraisonController::echec)

#### **Paiement**
- **Statuts trouvés** :
  - `INITIE` (initial)
  - `EN_ATTENTE`
  - `SUCCES`
  - `ECHEC`

- **Transitions observées** :
  - `INITIE` → `EN_ATTENTE` (PaymentWebhookService::handlePendingPayment)
  - `INITIE` / `EN_ATTENTE` → `SUCCES` (PaymentWebhookService::handleSuccessPayment, LivraisonController::completeWithPayment pour CASH)
  - `INITIE` / `EN_ATTENTE` → `ECHEC` (PaymentWebhookService::handleFailedPayment)

#### **⚠️ RISQUES IDENTIFIÉS**
- **Incohérences de statuts** : Le code utilise parfois `statut` et parfois `status` dans les réponses (doublons)
- **Transitions non documentées** : Aucune validation stricte des transitions dans les entités
- **Statuts Commande non synchronisés** : Le statut de Commande est calculé dynamiquement à partir des SousCommandes, mais certaines transitions peuvent créer des incohérences

---

### 3. RÔLES / PERMISSIONS

#### **Rôles identifiés**
- `ROLE_USER` : Rôle de base (attribué automatiquement si pas ROLE_CLIENT/ROLE_ADMIN)
- `ROLE_CLIENT` : Client
- `ROLE_ENSEIGNE` : Enseigne/commerçant
- `ROLE_LIVREUR` : Livreur
- `ROLE_ADMIN` : Administrateur

#### **Hiérarchie des rôles** (security.yaml)
```
ROLE_ADMIN hérite de : [ROLE_ENSEIGNE, ROLE_LIVREUR, ROLE_USER]
ROLE_ENSEIGNE hérite de : [ROLE_USER]
ROLE_LIVREUR hérite de : [ROLE_USER]
```

#### **Routes protégées** (security.yaml)

**Routes publiques** :
- `POST /api/auth/register`
- `POST /api/auth/login`
- `POST /api/token/refresh`
- `POST /api/paiement/success`
- `POST /api/paiement/cancel`
- `POST /webhooks/*`
- `GET /api/categories`
- `GET /api/produits`
- `GET /api/enseignes`
- `GET /api/produits/{id}`

**Routes protégées par rôle** :
- `^/api/admin` → **ROLE_ADMIN** requis
- `^/api/enseignes` (POST/PATCH/DELETE) → **ROLE_COMMERCANT** (non trouvé dans le code, probablement erreur)
- `^/api` (autres) → **IS_AUTHENTICATED_FULLY**

#### **Authentification**
- **JWT** : Tokens stateless via LexikJWTAuthenticationBundle
- **Refresh Token** : Support via GesdinetJWTRefreshTokenBundle
- **Firewall** : `api` pattern `^/api`, stateless: true, jwt: ~

#### **⚠️ RISQUES IDENTIFIÉS**
- **ROLE_COMMERCANT non défini** : La configuration security.yaml mentionne `ROLE_COMMERCANT` mais ce rôle n'existe pas dans le code
- **Protection par rôle dans les contrôleurs** : Certains contrôleurs utilisent `#[IsGranted('ROLE_ENSEIGNE')]` ou `denyAccessUnlessGranted('ROLE_ADMIN')`, mais pas de protection systématique
- **Absence de vérification de propriété** : Certains endpoints vérifient la propriété (ex: ClientController), mais pas tous

---

## B) CARTOGRAPHIE API EXPLOITABLE ADMIN

### 1. AUTH ADMIN

#### ✅ **POST /api/auth/login**
- **Méthode** : POST
- **Auth requise** : NON (publique)
- **Rôle requis** : AUCUN
- **Payload Request** :
  ```json
  {
    "email": "string",
    "password": "string"
  }
  ```
- **Payload Response** :
  ```json
  {
    "token": "jwt_token",
    "refresh_token": "refresh_token"
  }
  ```
- **Note** : Utilise json_login du firewall

#### ❌ **POST /api/auth/register (Admin)**
- **NON TROUVÉ** : Aucun endpoint spécifique pour créer un administrateur
- **Risque** : Impossible de créer un admin via API

#### ✅ **POST /api/token/refresh**
- **Méthode** : POST
- **Auth requise** : NON (refresh token)
- **Rôle requis** : AUCUN
- **Payload Request** :
  ```json
  {
    "refresh_token": "string"
  }
  ```
- **Payload Response** :
  ```json
  {
    "token": "new_jwt_token"
  }
  ```

#### ✅ **GET /api/users/me**
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : IS_AUTHENTICATED_FULLY
- **Payload Response** : Profil utilisateur complet avec profils Client/Enseigne/Livreur/Administrateur
- **Note** : Retourne le profil complet selon le type d'utilisateur

---

### 2. DASHBOARD / KPI

#### ✅ **GET /api/admin/metrics**
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_ADMIN**
- **Payload Response** :
  ```json
  {
    "commandesJour": 0,
    "tauxSuccesPaiement": 0.0,
    "paniersAbandonnes": 0,
    "totalPaiements": 0,
    "paiementsReussis": 0
  }
  ```
- **Note** : Métriques du jour uniquement (calculées côté serveur)

#### ✅ **GET /api/admin/logs**
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_ADMIN**
- **Payload Response** :
  ```json
  {
    "items": [
      {
        "id": 0,
        "action": "string",
        "entityType": "string",
        "entityId": 0,
        "actor": {
          "id": 0,
          "email": "string"
        },
        "metadata": {},
        "ip": "string",
        "createdAt": "ISO8601"
      }
    ]
  }
  ```
- **Pagination** : ❌ NON (limité à 100 derniers logs, hardcodé)
- **Filtrage** : ❌ NON

---

### 3. UTILISATEURS

#### ❌ **GET /api/admin/users**
- **NON TROUVÉ** : Aucun endpoint pour lister les utilisateurs

#### ❌ **GET /api/admin/users/{id}**
- **NON TROUVÉ** : Aucun endpoint pour voir un utilisateur

#### ❌ **POST /api/admin/users**
- **NON TROUVÉ** : Aucun endpoint pour créer un utilisateur (admin)

#### ❌ **PATCH /api/admin/users/{id}**
- **NON TROUVÉ** : Aucun endpoint pour modifier un utilisateur

#### ❌ **DELETE /api/admin/users/{id}**
- **NON TROUVÉ** : Aucun endpoint pour supprimer/désactiver un utilisateur

#### ❌ **GET /api/admin/clients**
- **NON TROUVÉ** : Aucun endpoint pour lister les clients

#### ❌ **GET /api/admin/enseignes**
- **NON TROUVÉ** : Aucun endpoint admin pour lister les enseignes

#### ❌ **GET /api/admin/livreurs**
- **NON TROUVÉ** : Aucun endpoint pour lister les livreurs

---

### 4. COMMANDES

#### ❌ **GET /api/admin/commandes**
- **NON TROUVÉ** : Aucun endpoint admin pour lister toutes les commandes
- **Note** : `GET /api/commandes` existe mais est limité au client connecté

#### ❌ **GET /api/admin/commandes/{id}**
- **NON TROUVÉ** : Aucun endpoint admin pour voir une commande
- **Note** : `GET /api/commandes/{id}` existe mais vérifie que la commande appartient au client

#### ❌ **PATCH /api/admin/commandes/{id}**
- **NON TROUVÉ** : Aucun endpoint pour modifier une commande (admin)

#### ❌ **POST /api/admin/commandes/{id}/annuler**
- **NON TROUVÉ** : Aucun endpoint admin pour annuler une commande
- **Note** : `POST /api/commandes/{id}/annuler` existe mais vérifie la propriété client

#### ✅ **GET /api/commandes** (via client)
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : IS_AUTHENTICATED_FULLY (mais vérifie Client)
- **Payload Response** : Liste des commandes du client connecté (limite 50)
- **Pagination** : ❌ NON (hardcodé 50)
- **Filtrage** : ❌ NON

#### ✅ **GET /api/commandes/{id}** (via client)
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : IS_AUTHENTICATED_FULLY (mais vérifie Client)
- **Payload Response** : Détail complet de la commande avec sous-commandes, paiement, livraison

---

### 5. LIVRAISONS

#### ❌ **GET /api/admin/livraisons**
- **NON TROUVÉ** : Aucun endpoint admin pour lister toutes les livraisons

#### ❌ **GET /api/admin/livraisons/{id}**
- **NON TROUVÉ** : Aucun endpoint admin pour voir une livraison
- **Note** : `GET /api/livraisons/{id}` existe mais est limité au livreur propriétaire

#### ❌ **POST /api/admin/livraisons/{id}/assigner**
- **NON TROUVÉ** : Aucun endpoint admin pour assigner une livraison
- **Note** : Les livreurs peuvent accepter via `/api/livraisons/{id}/accepter`

#### ✅ **GET /api/livraisons/available** (livreur)
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_LIVREUR**
- **Query params** : `lat`, `lng`, `radius` (optionnel, défaut 10000m)
- **Payload Response** : Liste des livraisons disponibles à affecter
- **Filtrage** : ✅ OUI (par position, véhicule, statut A_AFFECTER)

#### ✅ **GET /api/livreur/all-missions** (livreur)
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_LIVREUR**
- **Payload Response** : Toutes les missions (assignées + disponibles)
- **Filtrage** : ✅ OUI (par position, véhicule)

---

### 6. ENSEIGNES / CATALOGUE

#### ✅ **GET /api/enseignes**
- **Méthode** : GET
- **Auth requise** : NON (publique)
- **Rôle requis** : AUCUN
- **Payload Response** : Liste de toutes les enseignes avec catégories
- **Pagination** : ❌ NON
- **Filtrage** : ❌ NON

#### ❌ **GET /api/admin/enseignes**
- **NON TROUVÉ** : Aucun endpoint admin pour gérer les enseignes

#### ❌ **POST /api/admin/enseignes**
- **NON TROUVÉ** : Aucun endpoint admin pour créer une enseigne

#### ❌ **PATCH /api/admin/enseignes/{id}**
- **NON TROUVÉ** : Aucun endpoint admin pour modifier une enseigne

#### ❌ **DELETE /api/admin/enseignes/{id}**
- **NON TROUVÉ** : Aucun endpoint admin pour supprimer/désactiver une enseigne

#### ✅ **GET /api/categories**
- **Méthode** : GET
- **Auth requise** : NON (publique)
- **Rôle requis** : AUCUN
- **Query params** : `tree` (bool), `type` ('primary' | 'secondary')
- **Payload Response** : Liste des catégories globales (admin uniquement)
- **Pagination** : ❌ NON
- **Filtrage** : ✅ OUI (par type)

#### ✅ **GET /api/produits**
- **Méthode** : GET
- **Auth requise** : NON (publique)
- **Rôle requis** : AUCUN
- **Query params** : `search`, `cat` (categoryId), `enseigne` (enseigneId), `page`, `limit` (max 5000)
- **Payload Response** : Liste paginée des produits
- **Pagination** : ✅ OUI (page, limit, total, totalPages)
- **Filtrage** : ✅ OUI (recherche, catégorie, enseigne)

#### ✅ **GET /api/produits/{id}**
- **Méthode** : GET
- **Auth requise** : NON (publique)
- **Rôle requis** : AUCUN
- **Payload Response** : Détail complet du produit

---

### 7. PAIEMENTS

#### ❌ **GET /api/admin/paiements**
- **NON TROUVÉ** : Aucun endpoint admin pour lister les paiements

#### ❌ **GET /api/admin/paiements/{id}**
- **NON TROUVÉ** : Aucun endpoint admin pour voir un paiement

#### ✅ **GET /api/admin/metrics** (inclut des stats paiements)
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_ADMIN**
- **Payload Response** : Contient `tauxSuccesPaiement`, `totalPaiements`, `paiementsReussis`

---

### 8. SOUS-COMMANDES (Enseigne)

#### ✅ **GET /api/sous-commandes**
- **Méthode** : GET
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_ENSEIGNE**
- **Query params** : `statut` (optionnel)
- **Payload Response** : Liste des sous-commandes de l'enseigne connectée
- **Pagination** : ❌ NON
- **Filtrage** : ✅ OUI (par statut)

#### ✅ **POST /api/sous-commandes/{id}/accepter**
- **Méthode** : POST
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_ENSEIGNE**
- **Payload Response** : Sous-commande avec statut VALIDEE

#### ✅ **POST /api/sous-commandes/{id}/preparer**
- **Méthode** : POST
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_ENSEIGNE**
- **Payload Request** :
  ```json
  {
    "prepEtaMinutes": 30
  }
  ```
- **Payload Response** : Sous-commande avec statut EN_PREPARATION

#### ✅ **POST /api/sous-commandes/{id}/pretes**
- **Méthode** : POST
- **Auth requise** : OUI (JWT)
- **Rôle requis** : **ROLE_ENSEIGNE**
- **Payload Response** : Sous-commande avec statut PRETE

---

## C) CONCORDANCE AVEC LE BESOIN ADMIN MVP

### ✅ CE QUI EST DÉJÀ POSSIBLE (Backend OK)

1. **Authentification Admin** :
   - ✅ Login JWT fonctionnel
   - ✅ Refresh token supporté
   - ✅ Rôle ROLE_ADMIN défini et hiérarchique

2. **Dashboard / KPI basiques** :
   - ✅ Métriques du jour : commandes, taux succès paiement, paniers abandonnés
   - ✅ Logs d'événements (100 derniers)

3. **Consultation catalogue** :
   - ✅ Liste enseignes (publique)
   - ✅ Liste produits (publique, avec pagination)
   - ✅ Liste catégories (publique)

4. **Accès indirect aux données** :
   - ⚠️ Via endpoints publics (enseignes, produits) ou endpoints client (commandes) mais avec limitations

---

### ❌ CE QUI MANQUE POUR L'ADMIN MVP

#### **CRITIQUE - Utilisateurs**
1. ❌ **GET /api/admin/users** - Liste tous les utilisateurs (clients, enseignes, livreurs, admins)
2. ❌ **GET /api/admin/users/{id}** - Détail utilisateur
3. ❌ **POST /api/admin/users** - Créer un utilisateur (tous types)
4. ❌ **PATCH /api/admin/users/{id}** - Modifier un utilisateur
5. ❌ **DELETE /api/admin/users/{id}** - Désactiver/supprimer un utilisateur
6. ❌ **GET /api/admin/clients** - Liste clients avec filtres (actif/inactif, points fidélité, etc.)
7. ❌ **GET /api/admin/enseignes** - Liste enseignes avec filtres (ouvertes/fermées, etc.)
8. ❌ **GET /api/admin/livreurs** - Liste livreurs avec filtres (disponibles, etc.)

#### **CRITIQUE - Commandes**
1. ❌ **GET /api/admin/commandes** - Liste toutes les commandes avec pagination et filtres (statut, date, client, etc.)
2. ❌ **GET /api/admin/commandes/{id}** - Détail commande (sans vérification de propriété)
3. ❌ **POST /api/admin/commandes/{id}/annuler** - Annuler une commande (admin)
4. ❌ **GET /api/admin/commandes/stats** - Statistiques avancées (par période, par enseigne, par statut)

#### **CRITIQUE - Livraisons**
1. ❌ **GET /api/admin/livraisons** - Liste toutes les livraisons avec pagination et filtres (statut, livreur, date)
2. ❌ **GET /api/admin/livraisons/{id}** - Détail livraison
3. ❌ **POST /api/admin/livraisons/{id}/assigner** - Assigner manuellement une livraison
4. ❌ **POST /api/admin/livraisons/{id}/reassigner** - Réassigner une livraison

#### **IMPORTANT - Enseignes / Catalogue**
1. ❌ **POST /api/admin/enseignes** - Créer une enseigne
2. ❌ **PATCH /api/admin/enseignes/{id}** - Modifier une enseigne
3. ❌ **DELETE /api/admin/enseignes/{id}** - Désactiver une enseigne
4. ❌ **POST /api/admin/categories** - Créer une catégorie
5. ❌ **PATCH /api/admin/categories/{id}** - Modifier une catégorie
6. ❌ **DELETE /api/admin/categories/{id}** - Désactiver une catégorie

#### **IMPORTANT - Paiements**
1. ❌ **GET /api/admin/paiements** - Liste tous les paiements avec pagination et filtres (méthode, statut, date)
2. ❌ **GET /api/admin/paiements/{id}** - Détail paiement
3. ❌ **GET /api/admin/paiements/stats** - Statistiques paiements (par méthode, par période)

#### **IMPORTANT - Dashboard / Analytics**
1. ❌ **GET /api/admin/dashboard** - Dashboard complet avec KPIs multiples périodes
2. ❌ **GET /api/admin/stats/commandes** - Statistiques commandes (période personnalisée)
3. ❌ **GET /api/admin/stats/revenus** - Statistiques revenus
4. ❌ **GET /api/admin/stats/enseignes** - Statistiques par enseigne

---

### ⚠️ RISQUES IDENTIFIÉS

#### **1. Sécurité / Permissions**
- ⚠️ **ROLE_COMMERCANT non défini** : Mentionné dans security.yaml mais n'existe pas
- ⚠️ **Absence de vérification de propriété** : Certains endpoints ne vérifient pas que l'admin peut accéder à toutes les ressources
- ⚠️ **Endpoints trop permissifs** : Pas de distinction entre lecture/écriture pour admin

#### **2. Pagination / Performance**
- ⚠️ **Absence de pagination** : Endpoints existants (`/api/admin/logs`, `/api/sous-commandes`) n'ont pas de pagination (risque performance)
- ⚠️ **Limite hardcodée** : `/api/admin/logs` limité à 100, `/api/commandes` limité à 50
- ⚠️ **Pas de pagination pour enseignes** : `/api/enseignes` retourne toutes les enseignes sans pagination

#### **3. Filtrage / Recherche**
- ⚠️ **Absence de filtres** : Endpoints existants n'ont pas de filtres (date, statut, etc.)
- ⚠️ **Pas de recherche** : Pas de recherche par nom/email pour utilisateurs
- ⚠️ **Pas de tri** : Pas de tri personnalisable dans la plupart des endpoints

#### **4. Incohérences de statuts**
- ⚠️ **Doublons dans réponses** : Certaines réponses contiennent `statut` ET `status` (incohérence)
- ⚠️ **Transitions non validées** : Pas de validation stricte des transitions de statuts dans les entités
- ⚠️ **Statuts Commande calculés** : Le statut de Commande est calculé dynamiquement, risque d'incohérence si SousCommandes sont modifiées manuellement

#### **5. Documentation / Standards**
- ⚠️ **Pas de documentation OpenAPI complète** : Endpoints admin non documentés
- ⚠️ **Format de réponse incohérent** : Certains endpoints retournent `success/data`, d'autres `items`, d'autres directement l'objet

#### **6. Fonctionnalités manquantes**
- ⚠️ **Pas d'export** : Pas d'endpoint pour exporter des données (CSV, Excel)
- ⚠️ **Pas d'historique** : Pas d'historique des modifications (audit trail complet)
- ⚠️ **Pas de notifications admin** : Pas de système de notifications pour l'admin

---

## RÉSUMÉ EXÉCUTIF

### **État actuel**
Le backend Symfony dispose de :
- ✅ Authentification JWT fonctionnelle
- ✅ Rôles/permissions de base (ROLE_ADMIN)
- ✅ Dashboard basique (métriques du jour, logs)
- ✅ Consultation catalogue (produits, enseignes, catégories)

### **Gaps majeurs pour Admin MVP**
1. **Gestion utilisateurs** : Aucun endpoint CRUD pour gérer les utilisateurs (0%)
2. **Gestion commandes** : Aucun endpoint admin pour lister/modifier les commandes (0%)
3. **Gestion livraisons** : Aucun endpoint admin pour lister/assigner les livraisons (0%)
4. **Gestion enseignes** : Pas de CRUD admin pour les enseignes (0%)
5. **Pagination/Filtrage** : Absence généralisée (10%)
6. **Analytics** : Statistiques très limitées (20%)

### **Recommandations prioritaires**
1. **CRITIQUE** : Implémenter les endpoints CRUD utilisateurs (admin)
2. **CRITIQUE** : Implémenter les endpoints liste/modification commandes (admin)
3. **CRITIQUE** : Implémenter les endpoints liste/assignation livraisons (admin)
4. **IMPORTANT** : Ajouter pagination sur tous les endpoints de liste
5. **IMPORTANT** : Ajouter filtres (statut, date, recherche) sur tous les endpoints de liste
6. **IMPORTANT** : Corriger les incohérences de statuts et de sécurité (ROLE_COMMERCANT)

---

**Date de l'audit** : 2025-01-27  
**Version Symfony** : 7.1  
**Base de code analysée** : sent-sen-api/
