# Documentation des Services - SENT-SEN API

## Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [AdminActionService](#1-adminactionservice)
3. [ApiResponseService](#2-apiresponseservice)
4. [AuditService](#3-auditservice)
5. [CheckoutService](#4-checkoutservice)
6. [CloudinaryService](#5-cloudinaryservice)
7. [DeliveryPricingService](#6-deliverypricingservice)
8. [DistanceCalculatorService](#7-distancecalculatorservice)
9. [DriverVerificationService](#8-driververificationservice)
10. [FcmService](#9-fcmservice)
11. [GeocodingService](#10-geocodingservice)
12. [NotificationService](#11-notificationservice)
13. [PaymentWebhookService](#12-paymentwebhookservice)
14. [PayTechService](#13-paytechservice)
15. [SecurityCodeGenerator](#14-securitycodegenerator)
16. [SousCommandeService](#15-souscommandeservice)
17. [ValidationService](#16-validationservice)
18. [VehiculeCalculatorService](#17-vehiculecalculatorservice)
19. [Flux de données principaux](#flux-de-données-principaux)
20. [Diagramme des relations](#diagramme-des-relations)

---

## Vue d'ensemble

L'API SENT-SEN est une plateforme de livraison de repas multi-enseignes. Les services constituent la couche métier de l'application et gèrent toute la logique complexe : création de commandes, calcul des tarifs de livraison, optimisation des itinéraires, gestion des paiements et notifications en temps réel.

### Architecture globale

```
┌─────────────────────────────────────────────────────────────────────┐
│                         CONTROLLERS                                  │
│  (AuthController, CommandeController, LivraisonController, etc.)    │
└───────────────────────────────┬─────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────────┐
│                          SERVICES                                    │
│  ┌─────────────────┐  ┌──────────────────┐  ┌───────────────────┐  │
│  │ CheckoutService │  │ SousCommandeServ │  │ DriverVerification│  │
│  └─────────────────┘  └──────────────────┘  └───────────────────┘  │
│  ┌─────────────────┐  ┌──────────────────┐  ┌───────────────────┐  │
│  │ NotificationServ│  │ PayTechService   │  │ DeliveryPricing   │  │
│  └─────────────────┘  └──────────────────┘  └───────────────────┘  │
│  ┌─────────────────┐  ┌──────────────────┐  ┌───────────────────┐  │
│  │ AuditService    │  │ CloudinaryServ   │  │ DistanceCalculator│  │
│  └─────────────────┘  └──────────────────┘  └───────────────────┘  │
└───────────────────────────────┬─────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────────┐
│                     ENTITÉS (Doctrine ORM)                          │
│  User, Commande, SousCommande, Livraison, Paiement, Enseigne, etc. │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 1. AdminActionService

### Description
Service dédié aux opérations administratives critiques. Toutes les actions sont exécutées dans des transactions pour garantir l'intégrité des données et sont automatiquement tracées dans les logs d'audit.

### Méthodes

#### `suspendUser(User $admin, int $userId, AdminActionRequest $request): User`
Suspend un compte utilisateur (client, livreur ou enseigne).

**Fonctionnement :**
1. Récupère l'utilisateur par son ID
2. Vérifie qu'il n'est pas déjà suspendu
3. Désactive le compte (`isActive = false`)
4. Enregistre l'action dans les logs d'audit avec la raison

**Exemple d'utilisation :**
```php
$suspendedUser = $adminActionService->suspendUser($admin, 42, $request);
// L'utilisateur 42 est maintenant désactivé
```

---

#### `restoreUser(User $admin, int $userId, AdminActionRequest $request): User`
Réactive un compte utilisateur précédemment suspendu.

**Fonctionnement :**
1. Récupère l'utilisateur par son ID
2. Vérifie qu'il est bien suspendu
3. Réactive le compte (`isActive = true`)
4. Enregistre l'action dans les logs d'audit

---

#### `toggleEnseigneActive(User $admin, int $enseigneId, AdminToggleActiveRequest $request): Enseigne`
Active ou désactive une enseigne (restaurant/magasin).

**Fonctionnement :**
1. Récupère l'enseigne par son ID
2. Inverse l'état actif (`isActive = !isActive`)
3. Si désactivation : ferme automatiquement l'enseigne (`isOpen = false`)
4. Enregistre l'action dans les logs d'audit

**Impact :** Une enseigne désactivée n'apparaît plus dans le catalogue et ne peut plus recevoir de commandes.

---

#### `toggleProduitActive(User $admin, int $produitId, AdminToggleActiveRequest $request): Produit`
Active ou désactive un produit spécifique.

**Fonctionnement :**
1. Récupère le produit par son ID
2. Vérifie que l'enseigne parente est active
3. Inverse l'état actif du produit
4. Enregistre l'action dans les logs d'audit

---

#### `cancelCommande(User $admin, int $commandeId, AdminActionRequest $request): Commande`
Annule une commande avec option de forçage.

**Fonctionnement :**
1. Récupère la commande par son ID
2. Vérifie que la commande peut être annulée (pas déjà livrée/annulée)
3. Si option `force = true` : annule même si en cours de livraison
4. Passe la commande et toutes les sous-commandes au statut `ANNULEE`
5. Annule la livraison associée si elle existe
6. Enregistre l'action dans les logs d'audit

**Statuts concernés :**
- Commande : `ANNULEE`
- Sous-commandes : `ANNULEE`
- Livraison : `ECHEC`

---

#### `reassignLivraison(User $admin, int $livraisonId, AdminReassignRequest $request): Livraison`
Réassigne une livraison à un autre livreur.

**Fonctionnement :**
1. Récupère la livraison par son ID
2. Vérifie que la livraison n'est pas terminée
3. Vérifie que le nouveau livreur existe et est disponible
4. Vérifie la compatibilité du véhicule avec la mission
5. Change le livreur assigné
6. Notifie l'ancien et le nouveau livreur
7. Enregistre l'action dans les logs d'audit

---

#### `markLivraisonFailed(User $admin, int $livraisonId, AdminActionRequest $request): Livraison`
Marque une livraison comme échouée.

**Fonctionnement :**
1. Récupère la livraison par son ID
2. Vérifie que la livraison n'est pas déjà terminée
3. Passe le statut à `ECHEC`
4. Met à jour la commande parente
5. Enregistre l'action dans les logs d'audit

---

#### `manualValidateLivraison(User $admin, int $livraisonId, AdminActionRequest $request): Livraison`
Valide manuellement une livraison (cas exceptionnels).

**Fonctionnement :**
1. Récupère la livraison par son ID
2. Passe la livraison au statut `LIVREE`
3. Met à jour toutes les sous-commandes au statut `LIVREE`
4. Met à jour la commande au statut `LIVREE`
5. Si paiement en espèces : marque le paiement comme reçu
6. Enregistre l'action dans les logs d'audit

**Cas d'usage :** Problème technique empêchant la validation normale, confirmation manuelle du client.

---

#### `markPaiementDisputed(User $admin, int $paiementId, AdminActionRequest $request): Paiement`
Marque un paiement comme litigieux.

**Fonctionnement :**
1. Récupère le paiement par son ID
2. Ajoute le flag `disputed = true` dans les métadonnées
3. Enregistre la raison du litige
4. Enregistre l'action dans les logs d'audit

---

#### `requestRefund(User $admin, int $paiementId, AdminRefundRequest $request): Paiement`
Demande un remboursement auprès de PayTech.

**Fonctionnement :**
1. Récupère le paiement par son ID
2. Vérifie que le paiement est éligible au remboursement (statut `SUCCES`)
3. Appelle l'API PayTech pour initier le remboursement
4. Met à jour le statut du paiement
5. Annule la commande associée si demandé
6. Enregistre l'action dans les logs d'audit

---

## 2. ApiResponseService

### Description
Service utilitaire qui standardise toutes les réponses JSON de l'API. Garantit un format cohérent pour le frontend et facilite la gestion des erreurs.

### Format standard des réponses

**Succès :**
```json
{
    "success": true,
    "message": "Message optionnel",
    "data": { ... }
}
```

**Erreur :**
```json
{
    "success": false,
    "error": "Description de l'erreur",
    "details": { ... }
}
```

### Méthodes

#### `success(mixed $data, int $statusCode = 200, ?string $message = null): JsonResponse`
Retourne une réponse de succès.

```php
return $apiResponse->success(['user' => $userData], 200, 'Utilisateur créé');
```

---

#### `error(string $error, int $statusCode = 400, mixed $details = null): JsonResponse`
Retourne une réponse d'erreur générique.

```php
return $apiResponse->error('Données invalides', 400, ['field' => 'email']);
```

---

#### `validationError(array $errors): JsonResponse`
Retourne une erreur de validation (code 422).

```php
return $apiResponse->validationError([
    'email' => ['L\'email est invalide'],
    'password' => ['Le mot de passe est trop court']
]);
```

---

#### `notFound(string $resource): JsonResponse`
Retourne une erreur 404.

```php
return $apiResponse->notFound('Commande');
// {"success": false, "error": "Commande non trouvé(e)"}
```

---

#### `forbidden(string $message): JsonResponse`
Retourne une erreur 403 (accès interdit).

---

#### `unauthorized(): JsonResponse`
Retourne une erreur 401 (non authentifié).

---

#### `conflict(string $message): JsonResponse`
Retourne une erreur 409 (conflit de données).

---

#### `created(mixed $data, string $message): JsonResponse`
Retourne une réponse 201 (ressource créée).

---

#### `updated(mixed $data, string $message): JsonResponse`
Retourne une réponse de mise à jour réussie.

---

#### `deleted(string $message): JsonResponse`
Retourne une réponse de suppression réussie.

---

#### `paginated(array $items, int $page, int $limit, int $total): JsonResponse`
Retourne une réponse paginée avec métadonnées.

```php
return $apiResponse->paginated($commandes, 1, 20, 150);
```

**Réponse :**
```json
{
    "success": true,
    "data": [...],
    "meta": {
        "page": 1,
        "limit": 20,
        "total": 150,
        "totalPages": 8
    }
}
```

---

## 3. AuditService

### Description
Service de journalisation des événements pour la traçabilité et la conformité. Chaque action importante est enregistrée avec l'acteur, l'action effectuée et les métadonnées associées.

### Méthodes

#### `log(User $actor, string $action, string $entityType, int $entityId, array $metadata = []): EventLog`
Méthode principale de journalisation.

**Paramètres :**
- `$actor` : L'utilisateur effectuant l'action (admin, client, livreur)
- `$action` : Description de l'action (ex: "COMMANDE_CREATED", "LIVRAISON_ASSIGNED")
- `$entityType` : Type d'entité concernée (ex: "Commande", "Livraison")
- `$entityId` : ID de l'entité
- `$metadata` : Données supplémentaires (état avant/après, raison, etc.)

**Exemple :**
```php
$auditService->log(
    $admin,
    'USER_SUSPENDED',
    'User',
    42,
    ['reason' => 'Fraude détectée', 'previous_status' => 'active']
);
```

---

#### Méthodes spécialisées

| Méthode | Événement loggé |
|---------|-----------------|
| `logCommandeCreated(Commande $commande, Client $client)` | Création d'une commande |
| `logSousCommandeStatusChanged(SousCommande $sc, string $oldStatus, string $newStatus)` | Changement de statut d'une sous-commande |
| `logLivraisonAssigned(Livraison $livraison, Livreur $livreur)` | Assignation d'une livraison |
| `logLivraisonStatusChanged(Livraison $livraison, string $oldStatus, string $newStatus)` | Changement de statut de livraison |
| `logPaiementProcessed(Paiement $paiement)` | Paiement réussi |
| `logPaiementFailed(Paiement $paiement, string $reason)` | Échec de paiement |
| `logCancellation(string $entityType, int $entityId, User $actor, string $reason)` | Annulation |
| `logQrPinValidation(Commande $commande, bool $success, string $method)` | Validation QR/PIN |

---

## 4. CheckoutService

### Description
Service central de la création de commandes. Orchestre tout le processus de checkout : validation du panier, création de la commande et des sous-commandes, calcul des totaux, génération des codes de sécurité et notifications.

### Méthode principale

#### `processCheckout(Client $client, string $deliveryAddress, ?float $deliveryLat, ?float $deliveryLng): array`

**Processus complet :**

```
┌──────────────────────────────────────────────────────────────────┐
│                    PROCESSUS DE CHECKOUT                          │
├──────────────────────────────────────────────────────────────────┤
│                                                                   │
│  1. CHARGEMENT DU PANIER                                         │
│     └─> Vérifie que le panier existe et n'est pas vide           │
│                                                                   │
│  2. CRÉATION DE LA COMMANDE                                      │
│     └─> Crée la commande avec l'adresse de livraison             │
│     └─> Crée un paiement par défaut (CASH, statut INITIE)        │
│                                                                   │
│  3. VALIDATION ET DÉCRÉMENTATION DES STOCKS                      │
│     └─> Vérifie le stock de chaque produit                       │
│     └─> Décrémente les quantités                                 │
│     └─> Échec si stock insuffisant                               │
│                                                                   │
│  4. CRÉATION DES SOUS-COMMANDES                                  │
│     └─> Groupe les articles par enseigne                         │
│     └─> Crée une SousCommande par enseigne                       │
│     └─> Crée les LigneCommande pour chaque produit               │
│                                                                   │
│  5. CALCUL DES TOTAUX                                            │
│     └─> Total des produits                                       │
│     └─> Frais de livraison (via DeliveryPricingService)          │
│     └─> Total général                                            │
│                                                                   │
│  6. GÉNÉRATION DES CODES DE SÉCURITÉ                             │
│     └─> Code QR unique (64 caractères)                           │
│     └─> Code PIN à 6 chiffres                                    │
│                                                                   │
│  7. NOTIFICATIONS ET LOGS                                        │
│     └─> Notification au client                                   │
│     └─> Notification à chaque enseigne                           │
│     └─> Log d'audit de création                                  │
│                                                                   │
│  8. VIDAGE DU PANIER                                             │
│     └─> Supprime tous les articles du panier                     │
│                                                                   │
└──────────────────────────────────────────────────────────────────┘
```

**Retour :**
```php
[
    'commande' => [
        'id' => 123,
        'reference' => 'CMD-123-1705123456',
        'statut' => 'A_VALIDER',
        'total' => 15500,
        'totalProduits' => 12000,
        'totalLivraison' => 3500,
        'adresseLivraison' => 'Dakar, Almadies',
        'qrCode' => 'abc123...',
        'pinCode' => '847293',
        'sousCommandes' => [...]
    ]
]
```

**Gestion des erreurs :**
- Panier vide : Exception avec message "Votre panier est vide"
- Stock insuffisant : Exception avec détail du produit concerné
- Enseigne fermée : Exception "L'enseigne X est actuellement fermée"

---

## 5. CloudinaryService

### Description
Service de gestion des images via Cloudinary (CDN). Gère l'upload, la suppression et la transformation des images (produits, enseignes, profils).

### Configuration
- **Production (Railway)** : Credentials en base64 dans la variable d'environnement `CLOUDINARY_CREDENTIALS_BASE64`
- **Développement local** : Fichier JSON `config/cloudinary_credentials.json`

### Méthodes

#### `uploadImage(string $base64Image, string $folder = 'uploads'): string`
Upload une image encodée en base64.

**Paramètres :**
- `$base64Image` : Image au format base64 (avec ou sans préfixe data:image)
- `$folder` : Dossier de destination sur Cloudinary

**Retour :** URL sécurisée de l'image

```php
$imageUrl = $cloudinaryService->uploadImage($base64Data, 'produits');
// https://res.cloudinary.com/xxx/image/upload/v123/produits/abc123.jpg
```

---

#### `uploadFile(string $filePath, string $folder = 'uploads'): string`
Upload un fichier depuis le disque.

---

#### `deleteImage(string $publicId): bool`
Supprime une image par son identifiant public.

```php
$deleted = $cloudinaryService->deleteImage('produits/abc123');
```

---

#### `extractPublicId(string $cloudinaryUrl): string`
Extrait l'identifiant public d'une URL Cloudinary.

```php
$publicId = $cloudinaryService->extractPublicId(
    'https://res.cloudinary.com/xxx/image/upload/v123/produits/abc123.jpg'
);
// Retourne: 'produits/abc123'
```

---

#### `getTransformedUrl(string $url, array $transformations): string`
Génère une URL avec des transformations (redimensionnement, qualité, format).

```php
$optimizedUrl = $cloudinaryService->getTransformedUrl($url, [
    'width' => 800,
    'height' => 600,
    'crop' => 'fill',
    'quality' => 'auto'
]);
```

---

#### `getThumbnailUrl(string $url): string`
Génère une miniature 300x300 pixels.

---

#### `isCloudinaryUrl(string $url): bool`
Vérifie si une URL provient de Cloudinary.

---

## 6. DeliveryPricingService

### Description
Service de calcul des frais de livraison. Utilise une formule basée sur la distance et le nombre d'enseignes pour déterminer le coût.

### Formule de calcul

```
Frais = BASE + (Distance × TARIF_KM) + ((Nb_Enseignes - 1) × TARIF_ENSEIGNE_SUPP)
```

**Paramètres actuels :**
| Paramètre | Valeur | Description |
|-----------|--------|-------------|
| BASE | 600 XOF | Frais fixes de base |
| TARIF_KM | 220 XOF | Coût par kilomètre |
| TARIF_ENSEIGNE_SUPP | 450 XOF | Coût par enseigne supplémentaire |

### Méthodes

#### `calculateDeliveryFee(Commande $commande): float`
Calcule les frais de livraison pour une commande existante.

**Fonctionnement :**
1. Récupère toutes les enseignes des sous-commandes
2. Calcule la distance totale optimisée (via DistanceCalculatorService)
3. Applique la formule de tarification

**Exemple :**
```php
// Commande avec 2 enseignes, distance totale 8 km
$frais = $deliveryPricingService->calculateDeliveryFee($commande);
// 600 + (8 × 220) + (1 × 450) = 600 + 1760 + 450 = 2810 XOF
```

---

#### `estimateDeliveryFee(float $lat, float $lng, array $enseigneIds): array`
Estime les frais avant validation du panier (aperçu pour le client).

**Paramètres :**
- `$lat`, `$lng` : Coordonnées de livraison
- `$enseigneIds` : IDs des enseignes dans le panier

**Retour :**
```php
[
    'fraisLivraison' => 2810,
    'distanceKm' => 8.5,
    'nombreEnseignes' => 2,
    'details' => [
        'base' => 600,
        'distance' => 1870,
        'enseignesSupp' => 450
    ]
]
```

---

#### `getPricingConfig(): array`
Retourne la configuration actuelle des tarifs.

```php
[
    'base' => 600,
    'perKm' => 220,
    'perAdditionalMerchant' => 450,
    'currency' => 'XOF'
]
```

---

## 7. DistanceCalculatorService

### Description
Service de calcul de distances GPS et d'optimisation des itinéraires de collecte. Utilise la formule de Haversine pour les distances et un algorithme de plus proche voisin pour l'optimisation.

### Méthodes

#### `calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float`
Calcule la distance en kilomètres entre deux points GPS.

**Algorithme :** Formule de Haversine (précision ~0.5% pour courtes distances)

```php
$distance = $distanceService->calculateDistance(
    14.6937, -17.4441,  // Point A (Dakar)
    14.7167, -17.4677   // Point B (Almadies)
);
// Retourne: 3.2 (km)
```

---

#### `calculateEstimatedTotalDistance(Commande $commande): float`
Calcule la distance totale estimée pour une commande multi-enseignes.

**Fonctionnement :**
1. Collecte les coordonnées de toutes les enseignes
2. Optimise l'ordre de collecte
3. Calcule la distance de chaque segment
4. Ajoute la distance jusqu'au point de livraison

**Important :** Cette distance est calculée une seule fois à la création de la livraison et reste fixe.

---

#### `optimizeInitialOrder(array $points, int $fixedFirstId): array`
Optimise l'ordre de collecte avec le premier point fixé.

**Règle métier importante :** Le premier point de collecte est TOUJOURS fixe (première enseigne à avoir marqué sa commande "prête"). Seuls les points suivants sont optimisés.

**Paramètres :**
- `$points` : Tableau de points `[['id' => X, 'lat' => Y, 'lng' => Z], ...]`
- `$fixedFirstId` : ID du point qui doit rester en première position

**Retour :** Tableau d'IDs dans l'ordre optimisé

```php
$orderedIds = $distanceService->optimizeInitialOrder(
    [
        ['id' => 1, 'lat' => 14.69, 'lng' => -17.44],
        ['id' => 2, 'lat' => 14.71, 'lng' => -17.46],
        ['id' => 3, 'lat' => 14.70, 'lng' => -17.45]
    ],
    1  // ID 1 reste en première position
);
// Retourne: [1, 3, 2] (ordre optimisé)
```

---

#### `optimizeRouteFromPosition(float $currentLat, float $currentLng, array $remainingPoints): array`
Ré-optimise l'itinéraire depuis la position actuelle du livreur.

**Cas d'usage :** Quand une nouvelle enseigne marque sa commande "prête" pendant que le livreur est en route.

---

#### `optimizePointsByProximity(array $points): array`
Optimise un ensemble de points par proximité (algorithme du plus proche voisin).

---

#### `calculateDistanceToFirstPickup(Livreur $livreur, Commande $commande): float`
Calcule la distance entre le livreur et le premier point de collecte.

---

#### `applyCollectionOrder(Commande $commande, array $orderedIds): void`
Applique l'ordre de collecte calculé aux sous-commandes.

**Met à jour :** Le champ `ordreCollecte` de chaque SousCommande (1, 2, 3, etc.)

---

## 8. DriverVerificationService

### Description
Service de vérification de la remise des commandes par les enseignes aux livreurs. Gère la validation des codes QR et PIN, la mise à jour des statuts et la ré-optimisation des itinéraires.

### Sécurité
- **Maximum 5 tentatives** de vérification par livraison
- **Expiration des codes** après 60 minutes
- **Comparaison sécurisée** contre les attaques timing (hash_equals)

### Méthodes principales

#### `verifyAndHandover(SousCommande $sousCommande, ?string $qrCode, ?string $pinCode, User $merchant): array`
Vérifie les codes et effectue la remise au livreur.

**Processus :**

```
┌────────────────────────────────────────────────────────────────┐
│              PROCESSUS DE REMISE AU LIVREUR                    │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  1. VÉRIFICATIONS PRÉLIMINAIRES                               │
│     └─> La sous-commande est au statut PRETE                  │
│     └─> L'enseigne est autorisée à effectuer la remise        │
│     └─> Un code (QR ou PIN) est fourni                        │
│                                                                │
│  2. RECHERCHE DE LA LIVRAISON                                 │
│     └─> Trouve la livraison active pour cette commande        │
│     └─> Vérifie que le livreur est assigné                    │
│                                                                │
│  3. VALIDATION DES CODES                                      │
│     └─> Vérifie expiration (< 60 min)                         │
│     └─> Vérifie nombre de tentatives (< 5)                    │
│     └─> Compare le code fourni (QR ou PIN)                    │
│     └─> Incrémente le compteur de tentatives si échec         │
│                                                                │
│  4. MISE À JOUR DES STATUTS (si succès)                       │
│     └─> SousCommande: PRETE → REMISE_LIVREUR                  │
│     └─> SousCommande.isRecuperee = true                       │
│     └─> SousCommande.recupereeAt = maintenant                 │
│                                                                │
│  5. RÉ-OPTIMISATION DE L'ITINÉRAIRE                           │
│     └─> Recalcule l'ordre des points restants                 │
│     └─> Met à jour ordreCollecte des sous-commandes           │
│                                                                │
│  6. VÉRIFICATION TOUTES RÉCUPÉRÉES                            │
│     └─> Si oui: Livraison → RECUPEREE                         │
│     └─> Prêt pour livraison au client                         │
│                                                                │
│  7. NOTIFICATIONS                                             │
│     └─> Enseigne: confirmation de remise                      │
│     └─> Livreur: confirmation + prochain point                │
│     └─> Client: mise à jour du suivi                          │
│                                                                │
└────────────────────────────────────────────────────────────────┘
```

**Retour succès :**
```php
[
    'success' => true,
    'message' => 'Commande remise au livreur',
    'method' => 'QR', // ou 'PIN'
    'sousCommande' => [
        'id' => 45,
        'statut' => 'REMISE_LIVREUR',
        'recupereeAt' => '2024-01-15T14:30:00Z'
    ],
    'allRecovered' => false,
    'remainingPickups' => 2
]
```

**Retour erreur :**
```php
[
    'success' => false,
    'error' => 'Code PIN invalide',
    'attemptsRemaining' => 3
]
```

---

#### `findLivraisonByQrCode(string $qrCode): ?Livraison`
Recherche une livraison par son code QR.

---

#### `findLivraisonByPinCode(string $pinCode): ?Livraison`
Recherche une livraison par son code PIN.

---

#### `canMerchantHandover(SousCommande $sousCommande, User $merchant): bool`
Vérifie si un marchand peut effectuer la remise d'une sous-commande.

**Conditions :**
- L'utilisateur est bien l'enseigne de la sous-commande
- La sous-commande est au statut PRETE
- Une livraison est assignée

---

#### `checkAllSubOrdersRecovered(int $commandeId): array`
Vérifie si toutes les sous-commandes sont récupérées.

**Retour :**
```php
[
    'allRecovered' => false,
    'total' => 3,
    'recovered' => 2,
    'pending' => 1,
    'pendingEnseignes' => ['Restaurant ABC']
]
```

---

#### `startDeliveryToClient(int $commandeId, int $livreurId): array`
Démarre la livraison vers le client après récupération complète.

**Prérequis :** Toutes les sous-commandes doivent être récupérées.

**Actions :**
1. Passe la livraison au statut `EN_ROUTE_CLIENT`
2. Notifie le client que le livreur est en route
3. Active le suivi GPS en temps réel

---

## 9. FcmService

### Description
Service d'envoi de notifications push via Firebase Cloud Messaging (FCM). Gère les notifications vers les applications mobiles (client, livreur, enseigne).

### Configuration
- **Production (Railway)** : Credentials en base64 dans `FIREBASE_CREDENTIALS_BASE64`
- **Développement local** : Fichier `config/firebase_credentials.json`

### Méthodes

#### `isEnabled(): bool`
Vérifie si Firebase est correctement configuré et activé.

---

#### `sendNotification(string $fcmToken, string $title, string $body, array $data = []): bool`
Envoie une notification à un appareil spécifique.

**Paramètres :**
- `$fcmToken` : Token FCM de l'appareil cible
- `$title` : Titre de la notification
- `$body` : Corps du message
- `$data` : Données additionnelles (passées à l'application)

**Exemple :**
```php
$fcmService->sendNotification(
    $user->getFcmToken(),
    'Commande en préparation',
    'Votre commande #123 est en cours de préparation',
    [
        'type' => 'ORDER_STATUS',
        'commandeId' => '123',
        'status' => 'EN_PREPARATION'
    ]
);
```

---

#### `sendMulticast(array $fcmTokens, string $title, string $body, array $data = []): array`
Envoie une notification à plusieurs appareils simultanément.

**Retour :**
```php
[
    'successCount' => 45,
    'failureCount' => 3,
    'failedTokens' => ['token1', 'token2', 'token3']
]
```

**Cas d'usage :** Notification à tous les livreurs disponibles pour une nouvelle mission.

---

## 10. GeocodingService

### Description
Service de géocodage utilisant l'API OpenStreetMap Nominatim. Convertit les adresses en coordonnées GPS et vice-versa.

### Limitations
- Limité au **Sénégal** pour les recherches
- Respect des quotas Nominatim (1 requête/seconde)

### Méthodes

#### `geocode(string $address): ?array`
Convertit une adresse textuelle en coordonnées GPS.

**Paramètres :**
- `$address` : Adresse à géocoder (ex: "Almadies, Dakar")

**Retour :**
```php
[
    'lat' => 14.7167,
    'lng' => -17.4677,
    'displayName' => 'Almadies, Dakar, Sénégal'
]
```

---

#### `reverseGeocode(float $lat, float $lng): ?string`
Convertit des coordonnées GPS en adresse lisible.

```php
$address = $geocodingService->reverseGeocode(14.7167, -17.4677);
// "Almadies, Ngor, Dakar, Sénégal"
```

---

#### `searchPlaces(string $query): array`
Recherche des lieux correspondant à une requête.

**Retour :** Tableau de résultats avec coordonnées et noms.

---

## 11. NotificationService

### Description
Service central de gestion des notifications. Crée les notifications en base de données et envoie les push notifications via FCM. Gère les notifications pour les trois types d'applications : client, livreur et enseigne.

### Types de notifications
| Type | Description |
|------|-------------|
| `ORDER` | Notifications liées aux commandes |
| `DELIVERY` | Notifications de livraison |
| `PAYMENT` | Notifications de paiement |
| `PROMOTION` | Offres promotionnelles |
| `SYSTEM` | Messages système |
| `MISSION` | Missions pour les livreurs |
| `PICKUP` | Collecte chez les enseignes |

### Méthode principale

#### `createNotification(User $user, string $title, string $message, string $type, array $data = []): Notification`
Crée une notification et envoie le push.

**Fonctionnement :**
1. Crée l'entité Notification en base
2. Si l'utilisateur a un token FCM : envoie le push
3. Retourne la notification créée

---

### Notifications Client (10 méthodes)

| Méthode | Déclencheur | Message type |
|---------|-------------|--------------|
| `notifyClientPreparationStarted($commande)` | Enseigne commence préparation | "Votre commande est en préparation" |
| `notifyClientOrderReady($commande)` | Toutes les enseignes ont terminé | "Votre commande est prête" |
| `notifyClientDriverAssigned($commande, $livreur)` | Livreur assigné | "Un livreur a été assigné" |
| `notifyClientPickedUp($commande)` | Première collecte effectuée | "Votre commande a été récupérée" |
| `notifyClientDriverEnRoute($commande)` | Livreur en route vers client | "Le livreur est en route" |
| `notifyClientDriverWaiting($commande)` | Livreur arrivé | "Le livreur vous attend" |
| `notifyClientOrderDelivered($commande)` | Livraison effectuée | "Votre commande a été livrée" |
| `notifyClientPaymentReceived($commande)` | Paiement confirmé | "Paiement reçu" |
| `notifyOrderCreated($commande)` | Commande créée | "Commande créée avec succès" |
| `notifyOrderStatusChanged($commande, $status)` | Changement de statut | Variable selon statut |

---

### Notifications Livreur (9 méthodes)

| Méthode | Déclencheur | Message type |
|---------|-------------|--------------|
| `notifyDriverNewMissionAvailable($livreur, $commande)` | Nouvelle mission disponible | "Nouvelle mission disponible" |
| `notifyDriverMissionAssigned($livraison)` | Mission acceptée/assignée | "Mission assignée" |
| `notifyDriverOrderReady($sousCommande)` | Enseigne prête | "Commande prête chez X" |
| `notifyDriverNewPickupPoint($livraison, $enseigne)` | Nouveau point ajouté | "Nouveau point de collecte" |
| `notifyDriverRouteUpdated($livraison)` | Itinéraire modifié | "Itinéraire mis à jour" |
| `notifyDriverPickupConfirmed($sousCommande)` | Collecte confirmée | "Collecte confirmée" |
| `notifyDriverAllPickedUpGoToClient($livraison)` | Toutes collectes faites | "Direction client" |
| `notifyDriverDeliveryConfirmed($livraison)` | Livraison confirmée | "Livraison terminée" |
| `notifyDriverCashPaymentToDeposit($livraison, $amount)` | Espèces à déposer | "X XOF à déposer" |

---

### Notifications Enseigne (6 méthodes)

| Méthode | Déclencheur | Message type |
|---------|-------------|--------------|
| `notifyMerchantNewOrder($sousCommande)` | Nouvelle commande reçue | "Nouvelle commande" |
| `notifyMerchantDriverEnRoute($sousCommande)` | Livreur en route | "Livreur en route" |
| `notifyMerchantDriverArrivedForPickup($sousCommande)` | Livreur arrivé | "Livreur arrivé" |
| `notifyMerchantHandoverConfirmed($sousCommande)` | Remise confirmée | "Remise confirmée" |
| `notifyMerchantDeliveryCompleted($sousCommande)` | Livraison terminée | "Commande livrée" |
| `notifyMerchantTransferCompleted($enseigne, $amount)` | Virement effectué | "Virement de X XOF" |

---

### Méthodes utilitaires

#### `markAllAsRead(User $user): int`
Marque toutes les notifications d'un utilisateur comme lues.

**Retour :** Nombre de notifications marquées.

---

#### `cleanOldNotifications(int $daysOld = 30): int`
Supprime les notifications non lues de plus de X jours.

**Retour :** Nombre de notifications supprimées.

---

## 12. PaymentWebhookService

### Description
Service de traitement des webhooks de paiement. Gère les callbacks des différentes passerelles de paiement (PayTech principalement) et met à jour les statuts des commandes en conséquence.

### Statuts normalisés
| Statut reçu | Statut normalisé | Action |
|-------------|------------------|--------|
| SUCCESS, success, COMPLETED | SUCCES | Valide la commande |
| FAILED, failed, CANCELLED, EXPIRED | ECHEC | Marque comme échoué |
| PENDING, pending, PROCESSING | EN_ATTENTE | Attente de confirmation |

### Méthode principale

#### `handle(string $provider, array $payload): array`
Point d'entrée principal pour tous les webhooks.

**Paramètres :**
- `$provider` : Nom du fournisseur ('paytech', 'wave', 'orange_money')
- `$payload` : Données du webhook

**Processus :**

```
┌────────────────────────────────────────────────────────────────┐
│               TRAITEMENT DU WEBHOOK                            │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  1. PARSING DES DONNÉES                                       │
│     └─> Extrait référence, statut, montant                    │
│     └─> Normalise le statut                                   │
│                                                                │
│  2. RECHERCHE DU PAIEMENT                                     │
│     └─> Trouve le paiement par référence                      │
│     └─> Vérifie que le paiement existe                        │
│                                                                │
│  3. TRAITEMENT SELON STATUT                                   │
│     ├─> SUCCES: handleSuccessPayment()                        │
│     ├─> ECHEC: handleFailedPayment()                          │
│     └─> EN_ATTENTE: handlePendingPayment()                    │
│                                                                │
│  4. MISE À JOUR ET NOTIFICATIONS                              │
│     └─> Met à jour Paiement et Commande                       │
│     └─> Enregistre dans les logs d'audit                      │
│     └─> Envoie les notifications                              │
│                                                                │
└────────────────────────────────────────────────────────────────┘
```

**Retour :**
```php
[
    'success' => true,
    'message' => 'Paiement traité avec succès',
    'paiement' => [
        'id' => 78,
        'statut' => 'SUCCES',
        'montant' => 15500
    ]
]
```

---

### Méthodes privées

#### `handleSuccessPayment(Paiement $paiement, array $data): void`
Traite un paiement réussi.

**Actions :**
1. Met à jour le statut du paiement à `SUCCES`
2. Enregistre les métadonnées de la transaction
3. Met à jour `paidAt` sur la commande
4. Passe la commande au statut `VALIDEE` si elle était en attente de paiement
5. Log et notification

---

#### `handleFailedPayment(Paiement $paiement, array $data): void`
Traite un paiement échoué.

**Actions :**
1. Met à jour le statut du paiement à `ECHEC`
2. Enregistre la raison de l'échec
3. Log et notification au client

---

#### `handlePendingPayment(Paiement $paiement, array $data): void`
Traite un paiement en attente.

**Actions :**
1. Met à jour le statut du paiement à `EN_ATTENTE`
2. Planifie une vérification ultérieure

---

## 13. PayTechService

### Description
Service d'intégration avec la passerelle de paiement PayTech (Sénégal). Gère l'initialisation des paiements, la vérification des statuts et la validation des webhooks.

### Configuration
| Variable d'environnement | Description |
|-------------------------|-------------|
| `PAYTECH_API_KEY` | Clé API PayTech |
| `PAYTECH_API_SECRET` | Secret API PayTech |
| `PAYTECH_ENV` | Environnement ('test' ou 'production') |

### URLs PayTech
- **Initialisation** : `https://paytech.sn/api/payment/request-payment`
- **Vérification** : `https://paytech.sn/api/payment/check/{token}`
- **Checkout** : `https://paytech.sn/payment/checkout/{token}`

### Méthodes

#### `initPayment(array $data): array`
Initialise une demande de paiement.

**Paramètres requis :**
```php
$data = [
    'item_name' => 'Commande #123',
    'item_price' => 15500,
    'currency' => 'XOF',
    'ref_command' => 'CMD-123-1705123456',
    'command_name' => 'Commande SENT-SEN',
    'success_url' => 'https://...',
    'cancel_url' => 'https://...',
    'ipn_url' => 'https://...'  // Webhook URL
];
```

**Retour :**
```php
[
    'success' => true,
    'token' => 'abc123xyz',
    'redirect_url' => 'https://paytech.sn/payment/checkout/abc123xyz'
]
```

---

#### `checkPaymentStatus(string $token): array`
Vérifie le statut d'un paiement via son token.

**Retour :**
```php
[
    'status' => 'SUCCESS',  // ou 'PENDING', 'FAILED'
    'amount' => 15500,
    'currency' => 'XOF',
    'reference' => 'CMD-123-1705123456',
    'transactionId' => 'TXN123456'
]
```

---

#### `verifyWebhookSignature(Request $request): bool`
Vérifie l'authenticité d'un webhook PayTech.

**Méthode :** Validation HMAC-SHA256 avec le secret API.

```php
if (!$payTechService->verifyWebhookSignature($request)) {
    return $apiResponse->forbidden('Signature invalide');
}
```

---

#### `parseWebhookData(array $data): array`
Parse et normalise les données d'un webhook PayTech.

**Données extraites :**
- `reference` : Référence de la commande
- `status` : Statut normalisé
- `amount` : Montant
- `transactionId` : ID de transaction PayTech
- `paymentMethod` : Méthode utilisée (Wave, Orange Money, etc.)

---

#### `generateReference(int $commandeId): string`
Génère une référence unique pour une commande.

**Format :** `CMD-{commandeId}-{timestamp}`

```php
$ref = $payTechService->generateReference(123);
// "CMD-123-1705123456"
```

---

#### `getEnvironment(): string`
Retourne l'environnement actuel ('test' ou 'production').

---

#### `isTestMode(): bool`
Vérifie si le mode test est actif.

---

## 14. SecurityCodeGenerator

### Description
Service de génération des codes de sécurité pour les livraisons. Génère des codes QR uniques et des codes PIN à 6 chiffres pour la validation des remises.

### Méthodes

#### `generateQrCode(): string`
Génère un code QR unique de 64 caractères.

**Algorithme :**
1. Génère 32 octets aléatoires cryptographiquement sûrs
2. Concatène avec un timestamp microtime
3. Hash SHA-256
4. Encode en base64 URL-safe

**Exemple de sortie :**
```
"a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6A7B8C9D0E1F2"
```

---

#### `generatePinCode(): string`
Génère un code PIN à 6 chiffres.

**Sécurité :**
- Évite les séquences faibles (000000, 111111, 123456, 654321)
- Utilise `random_int()` pour la génération cryptographique

**Exemple de sortie :** `"847293"`

---

#### `validatePin(string $provided, string $expected): bool`
Compare un code PIN de manière sécurisée.

**Sécurité :** Utilise `hash_equals()` pour prévenir les attaques timing.

```php
if ($codeGenerator->validatePin($userInput, $storedPin)) {
    // Code valide
}
```

---

#### `validateQrCode(string $provided, string $expected): bool`
Compare un code QR de manière sécurisée.

---

## 15. SousCommandeService

### Description
Service de gestion du cycle de vie des sous-commandes. Gère les transitions d'état (validation, préparation, prêt) et la création/attachement des livraisons.

### Machine à états des sous-commandes

```
┌─────────────┐     accepter()     ┌──────────┐     preparer()     ┌────────────────┐
│  A_VALIDER  │ ──────────────────>│  VALIDEE │ ──────────────────>│ EN_PREPARATION │
└─────────────┘                    └──────────┘                    └────────────────┘
                                                                           │
                                                                           │ marquerPrete()
                                                                           ▼
┌──────────┐    remise livreur     ┌───────────────┐                ┌──────────┐
│  LIVREE  │ <────────────────────│ REMISE_LIVREUR │ <──────────────│   PRETE  │
└──────────┘                       └───────────────┘                └──────────┘
```

### Méthodes

#### `accepter(SousCommande $sousCommande, User $enseigne): SousCommande`
L'enseigne accepte la sous-commande.

**Transition :** `A_VALIDER` → `VALIDEE`

**Actions :**
1. Vérifie que le statut actuel est `A_VALIDER`
2. Vérifie que l'utilisateur est bien l'enseigne concernée
3. Met à jour le statut
4. Met à jour le statut de la commande parente
5. Notifie le client
6. Log l'action

---

#### `preparer(SousCommande $sousCommande, int $estimatedMinutes, User $enseigne): SousCommande`
L'enseigne commence la préparation.

**Transition :** `VALIDEE` → `EN_PREPARATION`

**Paramètres :**
- `$estimatedMinutes` : Temps de préparation estimé (affiché au client)

**Actions :**
1. Vérifie que le statut actuel est `VALIDEE`
2. Met à jour le statut et le temps estimé
3. Met à jour le statut de la commande parente
4. Notifie le client avec le temps estimé
5. Log l'action

---

#### `marquerPrete(SousCommande $sousCommande, User $enseigne): SousCommande`
L'enseigne indique que la commande est prête.

**Transition :** `EN_PREPARATION` → `PRETE`

**Actions importantes :**

```
┌────────────────────────────────────────────────────────────────┐
│           PROCESSUS MARQUER PRÊTE                              │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  1. VÉRIFICATION                                              │
│     └─> Statut actuel = EN_PREPARATION                        │
│     └─> Utilisateur = enseigne de la sous-commande            │
│                                                                │
│  2. MISE À JOUR DU STATUT                                     │
│     └─> Statut → PRETE                                        │
│                                                                │
│  3. GESTION DE LA LIVRAISON                                   │
│     ├─> SI pas de livraison existante:                        │
│     │      └─> Créer nouvelle Livraison                       │
│     │      └─> Calculer distance totale (FIXE)                │
│     │      └─> Calculer véhicule requis (FIXE)                │
│     │      └─> Générer codes QR/PIN                           │
│     │      └─> ordreCollecte = 1                              │
│     │                                                         │
│     └─> SI livraison existante:                               │
│            └─> Attacher la sous-commande                      │
│            └─> Recalculer ORDRE de collecte                   │
│            └─> Distance et véhicule INCHANGÉS                 │
│                                                                │
│  4. NOTIFICATIONS                                             │
│     └─> Client: "Commande prête chez X"                       │
│     └─> Livreur: "Nouveau point de collecte" (si existant)   │
│                                                                │
└────────────────────────────────────────────────────────────────┘
```

**Règle métier importante :**
- La **distance totale** et le **véhicule requis** sont calculés une seule fois lors de la création de la livraison
- Seul l'**ordre de collecte** est recalculé quand de nouvelles sous-commandes sont prêtes

---

### Méthodes privées

#### `createOrAttachLivraison(SousCommande $sousCommande): void`
Crée une nouvelle livraison ou attache à une existante.

**Logique :**
1. Cherche une livraison active pour la commande parente
2. Si trouvée : attache la sous-commande et recalcule l'ordre
3. Sinon : crée une nouvelle livraison

---

#### `createNewLivraison(SousCommande $sousCommande): void`
Crée une nouvelle livraison pour la commande.

**Calculs effectués :**
- Distance totale (via DistanceCalculatorService)
- Véhicule requis (via VehiculeCalculatorService)
- Génération des codes QR/PIN (via SecurityCodeGenerator)

---

#### `attachToExistingLivraison(SousCommande $sousCommande, Livraison $livraison): void`
Attache une sous-commande à une livraison existante.

**Actions :**
1. Lie la sous-commande à la livraison
2. Recalcule l'ordre de collecte optimisé
3. Notifie le livreur du nouveau point

---

#### `updateParentCommandeStatus(Commande $commande): void`
Met à jour le statut de la commande parente selon ses sous-commandes.

**Logique de dérivation :**
| Condition | Statut Commande |
|-----------|-----------------|
| Toutes les SC en A_VALIDER | A_VALIDER |
| Au moins une SC VALIDEE, aucune en préparation | VALIDEE |
| Au moins une SC EN_PREPARATION | EN_PREPARATION |
| Toutes les SC PRETE ou REMISE_LIVREUR | PRETE |
| Toutes les SC LIVREE | LIVREE |
| Toutes les SC ANNULEE | ANNULEE |

---

## 16. ValidationService

### Description
Service wrapper autour du validateur Symfony. Simplifie la validation des DTOs et entités avec des méthodes utilitaires pour la gestion des erreurs.

### Méthodes

#### `validate(object $object): ConstraintViolationListInterface`
Valide un objet et retourne les violations.

```php
$violations = $validationService->validate($dto);
if (count($violations) > 0) {
    // Traiter les erreurs
}
```

---

#### `isValid(object $object): bool`
Vérifie rapidement si un objet est valide.

```php
if (!$validationService->isValid($dto)) {
    return $apiResponse->validationError($validationService->getErrorsAsArray($dto));
}
```

---

#### `getErrorsAsArray(object $object): array`
Retourne les erreurs formatées par champ.

**Retour :**
```php
[
    'email' => ['L\'email est invalide', 'L\'email est requis'],
    'password' => ['Le mot de passe doit contenir au moins 8 caractères']
]
```

---

#### `getFirstError(object $object): ?string`
Retourne le premier message d'erreur ou null.

```php
$error = $validationService->getFirstError($dto);
// "L'email est invalide"
```

---

#### `validateOrThrow(object $object): void`
Valide et lance une exception si invalide.

```php
try {
    $validationService->validateOrThrow($dto);
} catch (ValidationException $e) {
    return $apiResponse->validationError($e->getErrors());
}
```

---

## 17. VehiculeCalculatorService

### Description
Service de détermination du type de véhicule requis pour une livraison. Prend en compte la quantité de produits et la distance pour recommander le véhicule approprié.

### Hiérarchie des véhicules

```
┌─────────────────────────────────────────────────────────────────┐
│                    HIÉRARCHIE DES VÉHICULES                     │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│   VELO (niveau 1)                                              │
│   └─> Capacité: 1-10 articles                                  │
│   └─> Distance: 0-6 km                                         │
│                                                                 │
│   SCOOTER / MOTO (niveau 2)                                    │
│   └─> Capacité: 1-20 articles                                  │
│   └─> Distance: 0-20 km                                        │
│                                                                 │
│   VOITURE (niveau 3)                                           │
│   └─> Capacité: illimitée                                      │
│   └─> Distance: illimitée                                      │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

### Règles de sélection

| Nb articles | Distance | Véhicules autorisés | Minimum requis |
|-------------|----------|---------------------|----------------|
| 1-10 | 0-6 km | VELO, MOTO, SCOOTER, VOITURE | VELO |
| 1-10 | 6-20 km | MOTO, SCOOTER, VOITURE | MOTO |
| 1-10 | 20+ km | MOTO, SCOOTER, VOITURE | MOTO |
| 11-20 | 0-6 km | MOTO, SCOOTER, VOITURE | MOTO |
| 11-20 | 6+ km | MOTO, SCOOTER, VOITURE | MOTO |
| 21+ | Toute | VOITURE | VOITURE |

### Méthodes

#### `calculateAllowedVehicles(Commande $commande): array`
Détermine les véhicules autorisés pour une commande.

**Retour :**
```php
[
    'allowed' => ['MOTO', 'SCOOTER', 'VOITURE'],
    'minimum' => 'MOTO',
    'reason' => 'Distance de 8 km - vélo non autorisé',
    'details' => [
        'totalItems' => 5,
        'distanceKm' => 8.2
    ]
]
```

---

#### `canDriverTakeMission(Livreur $livreur, Commande $commande): bool`
Vérifie si un livreur peut prendre une mission.

**Vérification :** Le véhicule du livreur doit être dans la liste des véhicules autorisés.

```php
if (!$vehiculeService->canDriverTakeMission($livreur, $commande)) {
    return $apiResponse->forbidden('Votre véhicule ne peut pas prendre cette mission');
}
```

---

#### `canDriverTakeMissionByHierarchy(Livreur $livreur, Livraison $livraison): bool`
Vérifie par hiérarchie (un véhicule supérieur peut prendre une mission inférieure).

**Exemple :** Une voiture peut prendre une mission vélo, mais pas l'inverse.

---

#### `getThresholds(): array`
Retourne les seuils de configuration actuels.

```php
[
    'itemThresholds' => [
        'bicycle' => 10,
        'moto' => 20
    ],
    'distanceThresholds' => [
        'bicycle' => 6,
        'moto' => 20
    ]
]
```

---

## Flux de données principaux

### 1. Flux de création de commande

```
┌──────────┐    ┌──────────────────┐    ┌─────────────────────┐
│  Client  │───>│  PanierController │───>│   CheckoutService   │
└──────────┘    └──────────────────┘    └─────────────────────┘
                                                   │
                        ┌──────────────────────────┼──────────────────────────┐
                        ▼                          ▼                          ▼
              ┌─────────────────┐      ┌─────────────────────┐    ┌──────────────────┐
              │ ValidationStock │      │ DeliveryPricing     │    │ SecurityCode     │
              │   (Produits)    │      │     Service         │    │   Generator      │
              └─────────────────┘      └─────────────────────┘    └──────────────────┘
                        │                          │                          │
                        └──────────────────────────┼──────────────────────────┘
                                                   ▼
                                        ┌─────────────────────┐
                                        │ NotificationService │
                                        │  (Client + Enseignes)│
                                        └─────────────────────┘
```

### 2. Flux de préparation et livraison

```
┌──────────┐    ┌──────────────────────┐    ┌─────────────────────┐
│ Enseigne │───>│ SousCommandeController│───>│ SousCommandeService │
└──────────┘    └──────────────────────┘    └─────────────────────┘
                                                       │
                                                       ▼
                                            ┌─────────────────────┐
                                            │ Création Livraison  │
                                            ├─────────────────────┤
                                            │ DistanceCalculator  │
                                            │ VehiculeCalculator  │
                                            │ SecurityCodeGen     │
                                            └─────────────────────┘
                                                       │
                                                       ▼
┌──────────┐    ┌──────────────────────┐    ┌─────────────────────┐
│ Livreur  │───>│  LivraisonController │───>│DriverVerification  │
└──────────┘    └──────────────────────┘    └─────────────────────┘
                                                       │
                                                       ▼
                                            ┌─────────────────────┐
                                            │ NotificationService │
                                            │ (Tous les acteurs)  │
                                            └─────────────────────┘
```

### 3. Flux de paiement

```
┌──────────┐    ┌──────────────────┐    ┌─────────────────┐
│  Client  │───>│ PaiementController│───>│  PayTechService │
└──────────┘    └──────────────────┘    └─────────────────┘
                                                │
                                                ▼
                                        ┌───────────────┐
                                        │   PayTech     │
                                        │   (Externe)   │
                                        └───────────────┘
                                                │
                                                ▼
                                        ┌───────────────────────┐
                                        │ WebhookPaiementController│
                                        └───────────────────────┘
                                                │
                                                ▼
                                        ┌───────────────────────┐
                                        │ PaymentWebhookService │
                                        └───────────────────────┘
                                                │
                                    ┌───────────┴───────────┐
                                    ▼                       ▼
                            ┌─────────────┐         ┌─────────────────┐
                            │ AuditService│         │NotificationServ.│
                            └─────────────┘         └─────────────────┘
```

---

## Diagramme des relations entre services

```
                                    ┌─────────────────────┐
                                    │   CheckoutService   │
                                    └─────────────────────┘
                                              │
                    ┌─────────────────────────┼─────────────────────────┐
                    ▼                         ▼                         ▼
          ┌─────────────────┐     ┌─────────────────────┐    ┌──────────────────┐
          │DeliveryPricing  │     │ SecurityCodeGen     │    │NotificationService│
          │    Service      │     │                     │    │                  │
          └─────────────────┘     └─────────────────────┘    └──────────────────┘
                    │                                                  │
                    ▼                                                  ▼
          ┌─────────────────┐                                ┌──────────────────┐
          │DistanceCalculator│                               │   FcmService     │
          │    Service      │                                │                  │
          └─────────────────┘                                └──────────────────┘

                                    ┌─────────────────────┐
                                    │SousCommandeService  │
                                    └─────────────────────┘
                                              │
                    ┌─────────────────────────┼─────────────────────────┐
                    ▼                         ▼                         ▼
          ┌─────────────────┐     ┌─────────────────────┐    ┌──────────────────┐
          │DistanceCalculator│    │VehiculeCalculator   │    │ SecurityCodeGen  │
          │    Service      │     │    Service          │    │                  │
          └─────────────────┘     └─────────────────────┘    └──────────────────┘

                                    ┌─────────────────────┐
                                    │DriverVerification  │
                                    │     Service        │
                                    └─────────────────────┘
                                              │
                    ┌─────────────────────────┼─────────────────────────┐
                    ▼                         ▼                         ▼
          ┌─────────────────┐     ┌─────────────────────┐    ┌──────────────────┐
          │DistanceCalculator│    │NotificationService  │    │  AuditService    │
          │    Service      │     │                     │    │                  │
          └─────────────────┘     └─────────────────────┘    └──────────────────┘

                                    ┌─────────────────────┐
                                    │ AdminActionService  │
                                    └─────────────────────┘
                                              │
                              ┌───────────────┴───────────────┐
                              ▼                               ▼
                    ┌─────────────────┐             ┌──────────────────┐
                    │  AuditService   │             │NotificationService│
                    └─────────────────┘             └──────────────────┘
```

---

## Résumé

Cette documentation couvre les **17 services** de l'API SENT-SEN :

| Service | Responsabilité principale |
|---------|--------------------------|
| AdminActionService | Opérations administratives critiques |
| ApiResponseService | Standardisation des réponses JSON |
| AuditService | Journalisation et traçabilité |
| CheckoutService | Création de commandes |
| CloudinaryService | Gestion des images |
| DeliveryPricingService | Calcul des frais de livraison |
| DistanceCalculatorService | Calcul GPS et optimisation |
| DriverVerificationService | Vérification remise livreur |
| FcmService | Notifications push |
| GeocodingService | Géocodage d'adresses |
| NotificationService | Gestion des notifications |
| PaymentWebhookService | Traitement webhooks paiement |
| PayTechService | Intégration PayTech |
| SecurityCodeGenerator | Génération codes QR/PIN |
| SousCommandeService | Cycle de vie sous-commandes |
| ValidationService | Validation des données |
| VehiculeCalculatorService | Sélection véhicule livraison |

---

*Documentation générée pour SENT-SEN API - Plateforme de livraison multi-enseignes*
