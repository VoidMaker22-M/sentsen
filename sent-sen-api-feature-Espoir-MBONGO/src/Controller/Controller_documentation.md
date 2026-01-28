# CONTROLLER DOCUMENTATION COMPLETE

Dans ce fichier vous trouverez la documentation complète de tous les controllers implémentés dans le système. Chaque controller a ses endpoints qui lui sont propres et fait appel à des services spécifiques se trouvant dans le package `/src/Service/`.

**WARNING**: Ne modifiez aucun controller sans accord au préalable d'un responsable. Car une simple modification peut mettre en péril tout le système.

**NOMBRE TOTAL DE CONTROLLERS** : 27
- Controllers principaux : 17
- Controllers Admin : 10

---

## TABLE DES MATIERES

### A) Controllers Principaux

**INFORMATIONS**: Cliquez sur la section blanche du controller concerné pour avoir directement accès à ses informations.

1. [AuthController](#1-authcontroller)
2. [AdminController](#2-admincontroller)
3. [AdresseController](#3-adressecontroller)
4. [CatalogueController](#4-cataloguecontroller)
5. [CategoryController](#5-categorycontroller)
6. [ClientController](#6-clientcontroller)
7. [CommandeController](#7-commandecontroller)
8. [DashboardController](#8-dashboardcontroller)
9. [EnseigneController](#9-enseignecontroller)
10. [FcmController](#10-fcmcontroller)
11. [ImageUploadController](#11-imageuploadcontroller)
12. [LivraisonController](#12-livraisoncontroller)
13. [LivreurController](#13-livreurcontroller)
14. [NotificationController](#14-notificationcontroller)
15. [PaiementController](#15-paiementcontroller)
16. [PaiementCallbackController](#16-paiementcallbackcontroller)
17. [PanierController](#17-paniercontroller)
18. [SousCommandeController](#18-souscommandecontroller)
19. [TestFcmController](#19-testfcmcontroller)
20. [WebhookPaiementController](#20-webhookpaiementcontroller)

### B) Controllers Admin
1. [AdminActionController](#1-adminactioncontroller)
2. [AdminCommandeController](#2-admincommandecontroller)
3. [AdminCommandesController](#3-admincommandescontroller)
4. [AdminEnseigneController](#4-adminenseignecontroller)
5. [AdminLivraisonController](#5-adminlivraisoncontroller)
6. [AdminLivraisonsController](#6-adminlivraisonscontroller)
7. [AdminPaiementController](#7-adminpaiementcontroller)
8. [AdminProduitController](#8-adminproduitcontroller)
9. [AdminUserController](#9-adminusercontroller)

---
# Explications de chaque controller

## A) CONTROLLERS PRINCIPAUX

Ces controllers gèrent les fonctionnalités principales de l'application accessibles par les différents types d'utilisateurs (clients, enseignes, livreurs).

-----------------------------------------

### 1. AuthController

**Fichier** : `src/Controller/AuthController.php`

**Description** : Gère l'authentification et l'inscription des utilisateurs (clients, enseignes, livreurs).

**Préfixe de route** : `/api`

**Services utilisés** :
    - `AuthService` : Gestion de l'authentification et création de comptes
    - `ValidationService` : Validation des données d'entrée
    - `EntityManagerInterface` : Gestion des entités Doctrine

#### Endpoints :

| Méthode |              Route           |            Nom              |    
|---------|------------------------------|-----------------------------|
| POST    |     `/api/auth/register`     |    `api_auth__register`     |  
| POST    | `/api/auth/register/merchant`| `api_auth_register_merchant`|
| POST    | `/api/auth/register/driver`  |  `api_auth_register_driver` | 
| GET     |      `/api/users/me`         |     `api_user_sme`          |

#### Détails des endpoints :

**POST /api/auth/register**: Inscription d'un nouveau client
    - **Corps requis** : `{ "email", "password", "telephone", "fullName" }`
    - **Retourne** : Token JWT + informations utilisateur
    - Crée un compte User avec rôle CLIENT et un profil Client associé

**POST /api/auth/register/enseigne**: Inscription d'une nouvelle enseigne
    - **Corps requis** : `{ "email", "password", "telephone", "tradeName", "address", "latitude", "longitude", "categoryId" }`
    - **Retourne** : Token JWT + informations utilisateur
    - Crée un compte User avec rôle ENSEIGNE et un profil Enseigne associé

**POST /api/auth/register/livreur**: Inscription d'un nouveau livreur
    - **Corps requis** : `{ "email", "password", "telephone", "fullName", "vehiculeType", "licenseId" }`
    - **Retourne** : Token JWT + informations utilisateur
    - Crée un compte User avec rôle LIVREUR et un profil Livreur associé

**GET /api/user/me** : Récupère le profil de l'user connecté
    - Authentification requise
    - Retourne les informations complètes de l'utilisateur connecté avec son profil spécifique

----------------------------------------------------------------------

### 2. AdminController

**Fichier** : `src/Controller/AdminController.php`

**Description** : Fournit des endpoints d'administration générale comme le tableau de bord et la liste des livreurs.

**Préfixe de route** : `/api/admin`

**Rôle requis** : `ROLE_ADMIN`

**Services utilisés** :
    - `EntityManagerInterface`
    - Repositories divers (CommandeRepository, LivreurRepository, etc.)

#### Endpoints :

| Méthode |          Route             |             Nom             |     
|---------|----------------------------|-----------------------------|
|   GET   |    `/api/admin/metrics`    |      `api_admin_metrics`    | 
|   GET   |     `/api/admin/logs`      |        `api_admin_logs`     |        

#### Détails des endpoints :

[WARNING]:  A travailler

--------------------------------------------------------------------

### 3. AdresseController

[WARNING]: Ce controller doit être revu en détaille car il contient des erreurs !

**Fichier** : `src/Controller/AdresseController.php`

**Description** : Gère les adresses de livraison des clients.

**Préfixe de route** : `/api`

**Rôle requis** : Authentification client

**Services utilisés** :
    - `AdresseRepository`
    - `ApiResponseService`
    - `EntityManagerInterface`

#### Endpoints :

| Méthode |             Route                |              Nom           |                 
|---------|----------------------------------|----------------------------|
| GET     |       `/api/addresses`            |     `api_adresses_list`    | 
| GET     |       `/api/addresses/{id}`       |    `api_adresses_show`     | 
| POST    |       `/api/addresses`            |   `api_adresses_create`    |  
| PATCH   |       `/api/addresses/{id}`       |   `api_adresses_update`    |      
| DELETE  |       `/api/addresses/{id}`       |   `api_adresses_delete`    |     
| POST    | `/api/addresses/{id}/set-default` | `api_adresses_set_default` |

#### Détails des endpoints :

**GET /api/addresses**: Liste des adresses du client

**GET /api/addresses/{id}**: Détails d'une adresse client

**POST /api/addresses**: Créer une nouvelle adresse
    - **Corps requis** : `{ "label", "fullAddress", "latitude", "longitude", "isDefault"? }`
    - **Retourne** : L'adresse créée

**PATCH /api/addresses/{id}**: Modifier une adresse 
    - **Corps optionnel** : `{ "label"?, "fullAddress"?, "latitude"?, "longitude"? }`
    - Vérifie que l'adresse appartient au client connecté

**DELETE /api/addresses/{id}**: Supprimer une adresse

**POST /api/addresses/{id}/set-default**: Définir une adresse comme par défaut

-------------------------------------------------------------------

### 4. CatalogueController

**Fichier** : `src/Controller/CatalogueController.php`

**Description** : Gère l'affichage du catalogue de produits et enseignes pour les clients.

**Préfixe de route** : `/api`

**Services utilisés** :
    - `EnseigneRepository`
    - `ProduitRepository`
    - `CategoryRepository`

#### Endpoints :

| Méthode |             Route               |            Nom            |           
|---------|---------------------------------|---------------------------|
| GET     |        `/api/categories`        |     `api_categories`      |    
| GET     |         `/api/produits`         |     `api_produits`        | 
| GET     |       `/api/produits/{id}`      |    `api_produit_show`     |    

#### Détails des endpoints :

**GET /api/categories**: Liste les catégories global

**GET /api/produits**: Recherche globale de produits
    - **Paramètres query** : `enseigneId`, `categoryId`, `q` (recherche), `minPrice`, `maxPrice`
    - **Retourne** : Liste paginée des produits disponibles

**GET /api/produits/{id}**: Détails d'un produit
    - **Paramètres query**: `enseigneIs`, `categoryId`
    - **Retourne**: Retourne les détails complet du projet

--------------------------------------------------------------------

### 5. CategoryController

**Fichier** : `src/Controller/CategoryController.php`

**Description** : Gère les catégories de l'application (pour enseignes et produits).

**Préfixe de route** : `/api`

**Services utilisés** :
    - `CategoryRepository`
    - `ApiResponseService`

#### Endpoints :

| Méthode |              Route              |               Nom               |
|---------|---------------------------------|---------------------------------|
| GET     | `/api/categories`               |       `api_categories_list`     |
| GET     | `/api/categories/{id}`          |      `api_categories_show`      |        
| POST    | `/api/admin/categories/`        |  `api_admin_categories_create`  |
| PATCH   | `/api/admin/categories/(id)`    |  `api_admin_categories_update`  | 
| DELETE  | `/api/admin/categories/{id}`    |  `api_admin_categories_delete`  |
| GET     | `/api/enseignes/categories`     |  `api_enseigne_categories_list` |
| POST    | `/api/enseignes/categories`     | `api_enseigne_categories_create`|
| PATCH   | `/api/enseignes/categories/{id}`| `api_enseigne_categories_update`|
| DELETE  | `/api/enseignes/categories/{id}`| `api_enseigne_categories_delete`|

### Détails des endpoints:

**GET /api/categories**: Liste de toutes les catégories actives
    -**Rôle requis**: PUBLIC
    - **Query Params**:
        - type: primary | secondary;
        - tree: 1 (retourne un arbre hiérarchique);

**GET /api/categories/{id}**: Détail d'une catégorie

**POST /api/admin/categories**: Créer une catégorie globale
    -**Rôle requis**: ADMINISTRATEUR

**PATCH /api/admin/categories/{id}**: Modifier une catégorie globale
    -**Rôlecrequis**: ADMINISTRATEUR

**DELETE /api/admin/categories/{id}**: Suppression d'une catégorie globale
    -**Rôle requis**: ADMINISTRATEUR

**GET /api/enseignes/categories**: Liste les catégories personnalisées de l'enseigne
    -**Rôle requis**: ADMINISTRATEUR, ENSEIGNE

**POST /api/enseignes/categories**: Création d'une catégorie personnalisée pour enseigne
    -**Rôle requis**: ADMINISTRATEUR, ENSEIGNE

**PATCH /api/enseignes/categories/{id}**: Modification d'une catégorie personnalisée pour l'enseigne
    -**Rôle requis**: ADMINISTRATEUR, ENSEIGNE

**DELETE /api/enseines/categories/{id}**: Suppression d'une catégorie personnalisée de l'enseigne
    -**Rôle requis**: ADMINISTRATEUR, ENSEIGNE

-------------------------------------------------------

### 6. ClientController

**Fichier** : `src/Controller/ClientController.php`

**Description** : Gère les fonctionnalités spécifiques aux clients (profil, historique).

**Préfixe de route** : `/api`

**Rôle requis** : `ROLE_CLIENT`

**Services utilisés** :
- `CloudinaryService`
- `ApiResponseService`
- `EntityManagerInterface`

#### Endpoints :

| Méthode |          Route          |            Nom              | 
|---------|-------------------------|-----------------------------|
| GET     | `/api/client/profile`   |    `api_client_profile`     |
| PATCH   | `/api/client/profile`   | `api_client_profile_update` | 
| DELETE  | `/api/client/avatar`    |  `api_client_avatar_delete` | 

#### Détails des endpoints :

**GET /api/client/profile**: Renvoie le profil complet du client
    -**Rôle requis**: CLIENT

**PATCH /api/client/profile**: Modification du profil client
    -**Rôle requis**: CLIENT

**DELETE /api/client/avatar**: Supression de l'avatar du client

--------------------------------------------------------------

### 7. CommandeController

**Fichier** : `src/Controller/CommandeController.php`

**Description** : Gère le cycle de vie complet des commandes (création, suivi, annulation).

**Préfixe de route** : `/api`

**Services utilisés** :
    - `CommandeRepository` 
    - `SousCommandeRepository`
    - `CheckoutService` : Service de création de commande
    - `NotificationService` : Service de notification
    - `logger`
    - `ApiResponseService`

#### Endpoints :

| Méthode |              Route                      |             Nom                  | 
|---------|-----------------------------------------|----------------------------------|
| POST    |           `/api/commandes`              |    `api_commandes_create`        |
| POST    |   `/api/commandes/estimate-delivery`    | `pi_commandes_estimate_delivery` | 
| GET     |           `/api/commandes`              |      `api_commandes_list`        |
| GET     |         `/api/commandes/{id}`           |     `api_commandes_detail`       | 
| POST    |    `/api/commandes/{id}/annuler`        |     `api_commandes_cancel`       | 
| GET     |   `/api/commandes/{id}/tracking`        |     `api_commandes_tracking`     | 

#### Détails des endpoints :

**POST /api/commandes**: Crée la commande à partir du panier
    - **Rôle requis**: CLIENT
    - **Corps requis** : `{ "deliveryAddressId" }` ou `{ "deliveryAddress", "deliveryLat", "deliveryLng" }`
    - Fais appel à CheckoutService qui se charge de la création de la commande et sous-cimmandes
    - **Retourne** : La commande créée avec tous ses détails

**POST /api/commandes/estimate-delivery**: Estime les frais de livraison avant la création de la commande

**GET /api/commandes**: Liste des commandes du client

**GET /api/commandes/{id}**: Détail  d'une commande du client

**POST /api/commandes/{id}/annuler**
    - **Conditions** : Seules les commandes en statut `A_VALIDER` ou `VALIDEE` peuvent être annulées
    - **Actions** : Met à jour le statut, notifie les parties concernées

**GET /api/commande/{id}/tracking**: Suivi en temps réel de la commande

-----------------------------------------------------------------------

### 8. DashboardController 

[WARNING]: A retravailler et à améliorer

**Fichier** : `src/Controller/DashboardController.php`

**Description** : Fournit les données du tableau de bord pour les enseignes.

**Préfixe de route** : `/api`

**Rôle requis**: ENSEIGNE

**Services utilisés** :
    - `SousCommandeRepository`
    - `ProduiRepository` 
    - `ApiResponseService`

#### Endpoints :

| Méthode |        Route           |         Nom           | 
|---------|------------------------|-----------------------|
| GET     | `/api/dashboard/stats` | `api_dashboard_stats` | 

#### Détails des endpoints :

**GET /api/dashboard/stats**: Statistiques du tableau de bord de l'enseigne
    - **Retourne** : CA du jour,Nombre de produit en stock faible, calcule les ventes de la semaine (7 derniers jours)


--------------------------------------------------------------------

### 9. EnseigneController

**Fichier** : `src/Controller/EnseigneController.php`

**Description** : Gère les fonctionnalités spécifiques aux enseignes (profil, produits, commandes).

**Préfixe de route** : `/api/enseigne`

**Rôle requis** : `ROLE_ENSEIGNE`

**Services utilisés** :
    - `ProduitRepository`
    - `GeocodingService`: Service pour la localisation
    - `CloudinaryService`: Service pour les images

#### Endpoints :

| Méthode |            Route              |             Nom                | 
|---------|-------------------------------|--------------------------------|
| GET     | `/api/enseignes`              |     `api_enseignes_list`       | 
| GET     | `/api/enseigne/profile`       |     `api_enseigne_profile`     | 
| PATCH   | `/api/enseigne/profile`       | `api_enseigne_profile_update`  | 
| POST    | `/api/enseigne/addess`        | `api_enseigne_update_address`  | 
| POST    | `/api/enseigne/position`      | `api_enseigne_update_position` | 
| GET     | `/api/enseigne/search-places` | `api_enseigne_search_placese`  | 
| GET     | `/api/enseigne/produits`      |       `api_ens_produits`       | 
| POST    | `/api/enseigne/produits`      |    `api_ens_produits_create`   | 
| PATCH   | `/api/enseigne/produits/{id}` |    `api_ens_produits_update`   | 
| DELETE  | `/api/enseigne/produits/{id}` |   `api_ens_produits_delete`    | 

#### Détails des endpoints :

**GET /api/enseignes**: Renvoie la liste de toute les enseignes

**GET /api/enseigne/profile**: Renvoie le profil de l'enseigne

**PATCH /api/enseigne/profile**: Mise à jour du profil de l'enseigne

**POST /api/enseigne/address**: Mise à jour de l'adresse de l'enseigne avec géocoding automatiquement

**POST /api/enseigne/position**:  Mise à jour de la position manuellement

**GET /api/enseigne/search-place**: Recherche de lieux

**GET /api/enseigne/produits**: Renvoie la liste des produits de l'enseigne

**POST /api/enseigne/produits**: Création d'un nouveau produit de l'enseigne
    - **Corps requis** : `{ "name", "description", "price", "stock", "categoryId", "imageUrl"? }`

**PATCH /api/enseigne/produits/{id}**: Modification d'un produit

**DELETE /api/enseigne/produit/{id}**: Supprression d'un produit

----------------------------------------------------------------------------

### 10. FcmController

**Fichier** : `src/Controller/FcmController.php`

**Description** : Gère l'enregistrement des tokens FCM (Firebase Cloud Messaging) pour les notifications push.

**Préfixe de route** : `/api`

**Services utilisés** :
- `EntityManagerInterface`
- `ApiResponseService`
- `LoggerInterface`

#### Endpoints :

| Méthode |          Route        |          Nom           | 
|---------|-----------------------|------------------------|
| POST    |  `/api/fcm/register`  |   `api_fcm_register`   | 
| POST    | `/api/fcm/unregister` | `api_fcm_token_delete` | 
| GET     |   `/api/fcm/status`   | `api_fcm_token_status` | 

#### Détails des endpoints :

**POST /api/fcm/register**: Enregistre le token fcm de l'utilisateur

**POST /api/fcm/unregister**: Supprime le token fcm de l'utilisateur

**GET /api/fcm/status**: Vérifie si l'utilisateur a un token FCM enregistré

----------------------------------------------------------------------------------

### 11. ImageUploadController

**Fichier** : `src/Controller/ImageUploadController.php`

**Description** : Gère l'upload d'images (avatars, logos, produits).

**Préfixe de route** : `/api`

**Services utilisés** :
- `CloudinaryService` : Service de gestion des uploads vers Cloudinary.

#### Endpoints :

| Méthode |          Route          |         Nom         | 
|---------|-------------------------|---------------------|
| POST    |    `/api/upload/image`  | `api_upload_image`  | 
| POST    |   `/api/upload/images`  | `api_upload_images` | 
| DELETE  |    `/api/upload/image`  | `api_delete_image`  | 
| GET     |  `/api/image/transform` | `api_delete_image`  | 

#### Détails des endpoints :

**POST /api/upload/image**: Upload d'une image vers cloudinary

**POST /api/upload/images**: Uplad de plusieurs images

**DELETE /api/upload/image**: Suppression d'une image de Cloudinary

**GET /api/image/transform**: Obtenir une image transformé (redimensionnée )

---------------------------------------------------------------------------

### 12. LivraisonController

**Fichier** : `src/Controller/LivraisonController.php`

**Description** : Gère les opérations de livraison côté livreur.

**Préfixe de route** : `/api/livreur`

**Rôle requis** : `LIVREUR`

**Services utilisés** :
    - `ApiResponseService`
    - `LivraisonRepository`
    - `DriverVerificationService`: Service de vérification du livreur
    - `NotificationService`: Service de notification 
    - `DistanceCalculatorService`: Service de cacul de distance d'itinéraire
    - `vehiculeCalculatorService`: Service de détermination de véhicule requis
    - `LoggerInterface`

#### Endpoints :
 
| Méthode |                    Route                     |                Nom              | 
|---------|----------------------------------------------|---------------------------------|
| GET     |         `/api/livraisons/available`          |    `api_livraisons_available`   | 
| GET     |          `/api/livreur/all-missions`         |    `api_livreur_all_missions`   | 
| GET     |          `/api/livreur/assignations`         |    `api_livreur_assignations`   | 
| GET     |          `/api/livraisons/{id}`              |    `api_livraisons_show`        | 
| POST    |        `/api/livraisons/{id}/accepter`       |    `api_livraisons_accepter`    | 
| POST    | `/api/livraisons/{id}/generate-pickup-codes` | `api_livraisons_generate_codes` | 
| POST    | `/api/commandes/{id}/check-all-recovered`    |    `api_check_all_recovered`    | 
| POST    |      `/api/commandes/{id}/start-delivery`    |      `api_start_delivery`       | 
| POST    |   `/api/livraisons/{id}/verify-client-code`  |    `api_verify_client_code`     | 
| POST    | `/api/livraisons/{id}/complete-with-payment` |    `api_complete_with_payment`  | 
| POST    |         `/api/livraisons/{id}/position`      |    `api_livraisons_position`    | 
| POST    |      `/api/livraisons/{id}/prelivraison`     |  `api_livraisons_prelivraison`  | 
| POST    |         `/api/livraisons/{id}/echec`         |      `api_livraisons_echec`     | 

#### Détails des endpoints :

**GET /api/livraisons/available**: Retourne la liste des missions que le livreur peut accepter

**GET /api/livreur/all-missions**: Renvoie la liste de toute les missions

**GET /api/livreur/assignations**: Cet endpoint renvoit à `/api/livreur/all-missions` parce qu'il avait été mis en place avant le all-missions qui regroupe juste les deux fonctionnalités. Des controllers appellent encore cet ancien endpoints alors on a juste direiger l'ancien endpoint sur le nouveau. 

**GET /api/livraisons/{id}**: Affiche les détails d'une mission de livraison.

**POST /api/livraisons/{id}/accepter**: Accepter livraison. 

**POST /api/livraisons/{id}/generate-pickup-codes**: Génération du code QR et PIN du livreur.

**POST /api/commandes/{id}/check-all-recovered**: Vérification des points de retraits de livraison

**POST /api/commandes/{id}/start-delivery**: Démarrage de la livraison en direction du client

**POST /api/livraisons/{id}/verify-client-code**: Vérification du code QR/PIN du client

**POST /api/livraisons/{id}/complete-with-payment**: Confirmation de remise de paiement du client au livreur (ne s'active que si le client a sélectionné la méthode de paiement `CASH`)

**POST /api/livraisons/{id}/position**: Itinéraire de livrairon.

**POST /api/livraisons/{id}/prelivraison**: Signalement au client de l'arrivée du livreur.

**POST /api/livraisons/{id}/echec**: Echec de la livraison

----------------------------------------------------------------------------------

### 13. LivreurController

**Fichier** : `src/Controller/LivreurController.php`

**Description** : Gère le profil et la disponibilité du livreur.

**Préfixe de route** : `/api/livreur`

**Rôle requis** : `ROLE_LIVREUR`

**Services utilisés** :
- `EntityManagerInterface`
- `CloudinaryService`

#### Endpoints :

| Méthode |           Route            |                Nom                | 
|---------|----------------------------|-----------------------------------|
| GET     |   `/api/livreur/profile`   |      `api_livreur_profile`        | 
| PATCH   |   `/api/livreur/profile`   |    `api_livreur_profile_update`   |
| DELETE  |   `/api/livreur/avatar`    |    `api_livreur_avatar_delete`    | 
| PATCH   | `api/livreur/availability` | `api_livreur_toggle_availability` | 

#### Détails des endpoints :

**GET /api/livreur/profile**: Retourne le profil du livreur

**PATCH /api/livreur/profile**: Modification du profil du livreur

**DELETE /api/livreur/avatar**: Suppression de l'avatar du livreur

**PATCH /api/livreur/availability**: Modification de la disponibilité du livreur

-----------------------------------------------------------------------------------

### 14. NotificationController

**Fichier** : `src/Controller/NotificationController.php`

**Description** : Gère les notifications in-app de l'utilisateur.

**Préfixe de route** : `/api`

**Services utilisés** :
- `NotificationRepository`
- `ApiResponseService`
- `EntityManagerInterface`

#### Endpoints :

| Méthode |                Route               |                 Nom               |
|---------|------------------------------------|-----------------------------------|
| GET     |         `/api/notifications`       |        `api_notifications`        | 
| GET     |  `/api/notifications/unread-count` |  `api_notifications_unread_count` |
| POST    |   `/api/notifications/{id}/read`   |      `api_notifications_read`     | 
| POST    | `/api/notifications/mark-all-read` | `api_notifications_mark_all_read` | 
| DELETE  |       `/api/notifications/{id}`    |      `api_notifications_delete`   | 

**GET /api/notifications**: Renvoit la liste des notifications de l'utilisateur

**GET /api/notifications/unread-count**: Renvoit le nombre de notifications non lues

**POST /api/notifications/{id}/read**: Marquer une notifications lue

**POST /api/notifications/mark-all-read**: Marquer toutes les notifications comme lu

**DELETE /api/notifications/{id}**: Supprimer une notification.

---------------------------------------------------------------------------------

### 15. PaiementController

[WARNINGS]: Ce controller est à retravailler car les paiements ont un problème

**Fichier** : `src/Controller/PaiementController.php`

**Description** : Gère l'initialisation et le suivi des paiements.

**Préfixe de route** : `/api`

**Services utilisés** :
- `PayTechService` : Intégration PayTech (OM, Wave, Free Money)
- `PaiementRepository`
- `CommandeRepository`
- `LoggerInterface`

#### Endpoints :

| Méthode |              Route             |         Nom           |
|---------|--------------------------------|-----------------------|
| POST    | `/api/commandes/{id}/paiement` |  `api_paiement_init`  | 
| GET     | `/api/commandes/{id}/paiement` | `api_paiement_status` | 

#### Détails des endpoints :

**POST /api/commandes/{id}/paiement**
    - **Corps requis** : `{ "methode": "OM" | "WAVE" | "FREE" | "CASH" }`
    - **Pour CASH** : Crée directement un paiement en statut INITIE
    - **Pour mobile money** : Initialise le paiement via PayTech et retourne l'URL de redirection
    - **Retourne** : `{ "commandeId", "methode", "statut", "paytech"?: { "token", "redirect_url" } }`

**GET /api/commandes/{id}/paiement**
    - Vérifie le statut du paiement auprès de PayTech si nécessaire
    - Met à jour automatiquement le statut si le paiement est confirmé

-------------------------------------------------------------------------------

### 16. PaiementCallbackController

**Fichier** : `src/Controller/PaiementCallbackController.php`

**Description** : Gère les callbacks de retour après paiement (pages de succès/annulation).

**Préfixe de route** : `/api/paiement`

**Services utilisés** :
- `PaiementRepository`
- `LoggerInterface`

#### Endpoints :

| Méthode |          Route          |        Nom         | 
|---------|-------------------------|--------------------|
| GET     | `/api/paiement/success` | `paiement_success` |
| GET     | `/api/paiement/cancel`  | `paiement_cancel`  |

#### Détails des endpoints :

Ces endpoints rendent des pages HTML (Twig) pour informer l'utilisateur du résultat du paiement.

**GET /api/paiement/success**: Page de succès après paiement

**GET /api/paiement/cancel**: Page d'annulation de paiement

------------------------------------------------------------------------

### 17. PanierController

**Fichier** : `src/Controller/PanierController.php`

**Description** : Gère le panier d'achat du client.

**Préfixe de route** : `/api`

**Rôle requis** : `ROLE_CLIENT`

**Services utilisés** :
- `PanierItemRepository`
- `ProduitRepository`
- `ValidationService`
- `EntityManagerInterface`

#### Endpoints :

| Méthode |          Route           |           Nom            | 
|---------|--------------------------|--------------------------|
| GET     |      `/api/panier`       |     `api_panier_get`     | 
| POST    |   `/api/panier/items`    |  `api_panier_add_item`   | 
| PATCH   | `/api/panier/items/{id}` | `api_panier_update_item` |
| DELETE  | `/api/panier/items/{id}` | `api_panier_delete_item` | 

#### Détails des endpoints :

**GET /api/panier**
- Crée automatiquement un panier si le client n'en a pas
- Retourne le panier avec tous les items, prix et totaux

**POST /api/panier/items**
- Corps requis : `{ "produitId": int, "qty": int }`
- Vérifie la disponibilité et le stock du produit
- Si le produit est déjà dans le panier, incrémente la quantité

**PATCH /api/panier/items/{id}**
- Corps requis : `{ "qty": int }`
- Si qty = 0, l'item est supprimé du panier

**DELETE /api/panier/items/{id}**: Supprimer un élément du panier

----------------------------------------------------------------------------

### 18. SousCommandeController

**Fichier** : `src/Controller/SousCommandeController.php`

**Description** : Gère les sous-commandes côté enseigne (préparation, remise au livreur).

**Préfixe de route** : `/api`

**Rôle requis** : `ROLE_ENSEIGNE`

**Services utilisés** :
- `SousCommandeService` : Logique métier des sous-commandes
- `SousCommandeRepository`
- `DriverVerificationService` : Vérification des codes du livreur
- `NotificationService`
- `ApiResponseService`
- `LoggerInterface`

#### Endpoints :

| Méthode |                   Route                   |                Nom                | 
|---------|-------------------------------------------|-----------------------------------|
| GET     |           `/api/sous-commandes`           |     `api_sous_commandes_list`     | 
| POST    |    `/api/sous-commandes/{id}/accepter`    |     `api_sous_commandes_accept`   | 
| POST    |    `/api/sous-commandes/{id}/preparer`    |    `api_sous_commandes_prepare`   | 
| POST    |     `/api/sous-commandes/{id}/pretes`     |     `api_sous_commandes_ready`    | 
| POST    |  `/api/sous-commandes/{id}/verify-driver` | `api_sous_commandes_verify_driver`|
| POST    | `/api/sous-commandes/{id}/remise-livreur` |    `api_sous_commandes_handover`  | 

#### Détails des endpoints :

**GET /api/sous-commandes**
- Paramètres query : `statut` (optionnel)
- Retourne les sous-commandes de l'enseigne connectée

**POST /api/sous-commandes/{id}/preparer**
- Corps requis : `{ "prepEtaMinutes": int }`
- Définit le temps de préparation estimé

**POST /api/sous-commandes/{id}/verify-driver**
- Corps requis : `{ "qrCode"?: string, "pinCode"?: string }`
- Vérifie que le code correspond bien au livreur assigné
- Marque la sous-commande comme récupérée si valide

**POST /api/sous-comma,de/{id}/remis-livreur**: Il a été déprécié mais pas encore supprimé il faut d'abord en discuter.

-----------------------------------------------------------------------------------------

### 19. TestFcmController

**Fichier** : `src/Controller/TestFcmController.php`

**Description** : Endpoint de test pour vérifier la configuration Firebase.

**Préfixe de route** : Aucun (racine)

**Services utilisés** :
- `FcmService`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| GET | `/test-fcm` | `test_fcm` | Teste la configuration FCM |

------------------------------------------------------------------------------------------

### 20. WebhookPaiementController

**Fichier** : `src/Controller/WebhookPaiementController.php`

**Description** : Reçoit et traite les webhooks de confirmation de paiement (PayTech).

**Préfixe de route** : `/webhooks`

**Services utilisés** :
- `PaymentWebhookService` : Traitement des webhooks
- `PayTechService` : Vérification des signatures
- `ApiResponseService`
- `LoggerInterface`

#### Endpoints :

| Méthode  |             Route               |           Nom           | 
|--------- |---------------------------------|-------------------------|
| POST/GET | `/webhooks/paiement/{provider}` |    `webhook_paiement`   | 
| GET      |     `/webhooks/paiement/test`   | `webhook_paiement_test` | 

#### Détails des endpoints :

**POST /webhooks/paiement/{provider}**
- Provider supporté : `paytech`
- Vérifie la signature du webhook
- Met à jour le statut du paiement et de la commande
- Déclenche les notifications appropriées

--------------------------------------------------------------------------------------

## B) CONTROLLERS ADMIN

Ces controllers sont réservés aux administrateurs et permettent la gestion complète de la plateforme.
Ici là les informations ont été généré avec IA donc elles sont erronnées. Y compris les informations dans le fichier .md 

**Rôle requis pour tous** : `ROLE_ADMIN`

---------------------------------------------------------------------------------------------

### 1. AdminActionController

**Fichier** : `src/Controller/Admin/AdminActionController.php`

**Description** : Actions administratives sur les entités (suspension, annulation, remboursement).

**Préfixe de route** : `/api/admin`

**Services utilisés** :
- `AdminActionService` : Logique métier des actions admin
- `ValidationService`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| PATCH | `/api/admin/users/{id}/suspend` | `api_admin_users_suspend` | Suspendre un utilisateur |
| PATCH | `/api/admin/users/{id}/restore` | `api_admin_users_restore` | Restaurer un utilisateur |
| PATCH | `/api/admin/enseignes/{id}/toggle-active` | `api_admin_enseignes_toggle_active` | Activer/Désactiver une enseigne |
| PATCH | `/api/admin/produits/{id}/toggle-active` | `api_admin_produits_toggle_active` | Activer/Désactiver un produit |
| PATCH | `/api/admin/commandes/{id}/cancel` | `api_admin_commandes_cancel` | Annuler une commande |
| PATCH | `/api/admin/livraisons/{id}/reassign` | `api_admin_livraisons_reassign` | Réassigner une livraison |
| PATCH | `/api/admin/livraisons/{id}/mark-failed` | `api_admin_livraisons_mark_failed` | Marquer une livraison comme échouée |
| PATCH | `/api/admin/livraisons/{id}/manual-validate` | `api_admin_livraisons_manual_validate` | Valider manuellement une livraison |
| PATCH | `/api/admin/paiements/{id}/mark-disputed` | `api_admin_paiements_mark_disputed` | Marquer un paiement comme disputé |
| POST | `/api/admin/paiements/{id}/refund-request` | `api_admin_paiements_refund_request` | Demander un remboursement |

#### Détails des endpoints :

Tous ces endpoints requièrent un `motif` dans le corps de la requête pour traçabilité :
- Corps minimum : `{ "motif": "Raison de l'action (min 10 caractères)" }`

**PATCH /api/admin/livraisons/{id}/reassign**
- Corps requis : `{ "livreurId": int, "motif": string }`

**POST /api/admin/paiements/{id}/refund-request**
- Corps requis : `{ "motif": string, "amount"?: float }`
- Note : Le remboursement doit être traité manuellement via PayTech

-----------------------------------------------------------------------------------------

### 2. AdminCommandeController

**Fichier** : `src/Controller/Admin/AdminCommandeController.php`

**Description** : Consultation des commandes (liste et détail).

**Préfixe de route** : `/api/admin/commandes`

**Services utilisés** :
- `CommandeRepository`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| GET | `/api/admin/commandes` | `api_admin_commandes_list` | Liste paginée des commandes |
| GET | `/api/admin/commandes/{id}` | `api_admin_commandes_detail` | Détail d'une commande |

#### Filtres disponibles (query params) :
- `page` : Numéro de page (défaut: 1)
- `limit` : Éléments par page (défaut: 20, max: 100)
- `statut` : Filtrer par statut
- `clientId` : Filtrer par client
- `enseigneId` : Filtrer par enseigne
- `dateFrom` / `dateTo` : Plage de dates

---

### 3. AdminCommandesController

**Fichier** : `src/Controller/Admin/AdminCommandesController.php`

**Description** : Gestion avancée des commandes avec statistiques.

**Préfixe de route** : `/api/admin/commandes`

**Services utilisés** :
- `CommandeRepository`
- `EntityManagerInterface`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| GET | `/api/admin/commandes` | `api_admin_commandes_list` | Liste avec recherche avancée |
| GET | `/api/admin/commandes/{id}` | `api_admin_commandes_detail` | Détail complet |
| PATCH/POST | `/api/admin/commandes/{id}/cancel` | `api_admin_commandes_cancel` | Annulation avec motif |
| GET | `/api/admin/commandes/stats` | `api_admin_commandes_stats` | Statistiques et KPIs |

#### Détails des endpoints :

**GET /api/admin/commandes**
- Paramètre supplémentaire : `q` (recherche libre sur ID, nom/email/téléphone client)

**GET /api/admin/commandes/stats**
- Paramètres query :
  - `range` : `7d`, `30d`, ou `custom`
  - `from` / `to` : Dates ISO8601 (requis si range=custom)
- Retourne :
  - `series` : Données journalières (count, CA)
  - `kpis` : Totaux (commandes, CA, panier moyen)
  - `byStatus` : Répartition par statut

---

### 4. AdminEnseigneController

**Fichier** : `src/Controller/Admin/AdminEnseigneController.php`

**Description** : Gestion des enseignes.

**Préfixe de route** : `/api/admin/enseignes`

**Services utilisés** :
- `EnseigneRepository`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| GET | `/api/admin/enseignes` | `api_admin_enseignes_list` | Liste paginée des enseignes |

#### Filtres disponibles :
- `page`, `limit`
- `isActive` : Filtrer par statut (boolean)
- `q` : Recherche sur nom ou adresse

---

### 5. AdminLivraisonController

**Fichier** : `src/Controller/Admin/AdminLivraisonController.php`

**Description** : Consultation des livraisons.

**Préfixe de route** : `/api/admin/livraisons`

**Services utilisés** :
- `ApiResponseService`
- `LivraisonRepository`
- `DriverVerificationService`: Service de vérification du livreur
- `NotificationService`: Service de notification 
- `DistanceCalculatorService`: Service de cacul de distance d'itinéraire
- `vehiculeCalculatorService`: Service de détermination de véhicule requis
- `LoggerInterface`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| GET | `/api/admin/livraisons` | `api_admin_livraisons_list` | Liste paginée |
| GET | `/api/admin/livraisons/{id}` | `api_admin_livraisons_detail` | Détail d'une livraison |

#### Filtres disponibles :
- `statut` : Filtrer par statut
- `livreurId` : Filtrer par livreur
- `dateFrom` / `dateTo` : Plage de dates

---

### 6. AdminLivraisonsController

**Fichier** : `src/Controller/Admin/AdminLivraisonsController.php`

**Description** : Gestion avancée des livraisons avec tracking GPS.

**Préfixe de route** : `/api/admin/livraisons`

**Services utilisés** :
- `LivraisonRepository`
- `LivreurRepository`
- `EntityManagerInterface`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| GET | `/api/admin/livraisons` | `api_admin_livraisons_list` | Liste avec recherche |
| GET | `/api/admin/livraisons/{id}` | `api_admin_livraisons_show` | Détail complet |
| PATCH | `/api/admin/livraisons/{id}/reassign` | `api_admin_livraisons_reassign` | Réassigner à un autre livreur |
| GET | `/api/admin/livraisons/{id}/tracking` | `api_admin_livraisons_tracking` | Suivi GPS en temps réel |

#### Mapping des statuts Admin <-> Backend :

| Statut Admin | Statut(s) Backend |
|--------------|-------------------|
| PENDING | A_AFFECTER |
| ASSIGNED | ASSIGNEE |
| IN_PROGRESS | EN_COURS, RECUPEREE, EN_ROUTE_CLIENT, EN_ATTENTE_CLIENT |
| DELIVERED | LIVREE |
| FAILED | ECHEC |

---

### 7. AdminPaiementController

**Fichier** : `src/Controller/Admin/AdminPaiementController.php`

**Description** : Gestion des paiements.

**Préfixe de route** : `/api/admin/paiements`

**Services utilisés** :
- `PaiementRepository`

#### Endpoints :

| Méthode | Route | Nom | Description |
|---------|-------|-----|-------------|
| GET | `/api/admin/paiements` | `api_admin_paiements_list` | Liste paginée |
| GET | `/api/admin/paiements/{id}` | `api_admin_paiements_detail` | Détail avec payload |

#### Filtres disponibles :
- `statut` : INITIE, EN_ATTENTE, SUCCES, ECHEC
- `methode` : OM, WAVE, FREE, CASH
- `dateFrom` / `dateTo`

---

### 8. AdminProduitController

**Fichier** : `src/Controller/Admin/AdminProduitController.php`

**Description** : Gestion des produits.

**Préfixe de route** : `/api/admin/produits`

**Services utilisés** :
- `ProduitRepository`

#### Endpoints :

| Méthode |         Route         |             Nom           |  Description  |
|---------|-----------------------|---------------------------|---------------|
| GET     | `/api/admin/produits` | `api_admin_produits_list` | Liste paginée |

#### Filtres disponibles :
- `enseigneId` : Filtrer par enseigne
- `isActive` : Filtrer par disponibilité
- `q` : Recherche sur nom ou description

---

### 9. AdminUserController

**Fichier** : `src/Controller/Admin/AdminUserController.php`

**Description** : Gestion des utilisateurs de tous types.

**Préfixe de route** : `/api/admin/users`

**Services utilisés** :
- `UserRepository`
- `EntityManagerInterface`

#### Endpoints :

| Méthode |         Route           |          Nom             |   Description  |
|---------|-------------------------|--------------------------|----------------|
| GET     | `/api/admin/users`      | `api_admin_users_list`   | Liste paginée  |
| GET     | `/api/admin/users/{id}` | `api_admin_users_detail` | Détail complet |

#### Filtres disponibles :
- `type` : CLIENT, ENSEIGNE, LIVREUR, ADMIN
- `role` : Recherche dans les rôles Symfony
- `isActive` : Filtrer par statut actif
- `q` : Recherche sur email, téléphone, nom

#### Format de réponse :

La liste retourne un format standardisé :
```json
{
  "id": 1,
  "email": "user@example.com",
  "fullName": "Nom Complet",
  "phone": "+221...",
  "type": "CLIENT",
  "isActive": true,
  "createdAt": "2024-01-01T00:00:00+00:00",
  "flags": {
    "isSuspended": false
  }
}
```

Le détail inclut en plus les profils complets (client, enseigne, livreur, administrateur).

---

## C) RESUME DES SERVICES UTILISES

|       Service         |              Description              |               Controllers             |
|-----------------------|---------------------------------------|---------------------------------------|
| `AuthService`         | Authentification, création de comptes |               AuthController          |
| `ValidationService`   |         Validation des DTOs           |                   Tous                |
| `ApiResponseService`  |      Formatage des réponses JSON      |                Plusieurs              |
| `CheckoutService`     |       Logique métier commandes        |            CommandeController         |
| `GeocodingService`    |        Logique métier livraisons      |LivraisonController,CommandeController |
| `SousCommandeService` |      Logique métier sous-commandes    |           SousCommandeController      |
| `NotificationService` |          Envoi de notifications       |                Plusieurs              |
| `FcmService`          |         Firebase Cloud Messaging      |    FcmController, NotificationService |
| `PayTechService`      |  Intégration paiement PayTech | PaiementController, WebhookPaiementController |
| `PaymentWebhookService` |   Traitement webhooks paiement      |          WebhookPaiementController    |
| `DriverVerificationService` |Vérification codes livreur | SousCommandeController, LivraisonController |
| `ImageUploadService`  |            Upload d'images            |            ImageUploadController      |
| `AdminActionService`  |        Actions administratives        |            AdminActionController      |

---

## D) CODES HTTP UTILISES

| Code |    Signification      |       Usage               |
|------|-----------------------|---------------------------|
| 200  | OK                    | Requête réussie           |
| 201  | Created               | Ressource créée           |
| 400  | Bad Request           | Données invalides         |
| 401  | Unauthorized          | Authentification requise  |
| 403  | Forbidden             | Accès refusé              |
| 404  | Not Found             | Ressource non trouvée     |
| 409  | Conflict              | Conflit (ex: double scan) |
| 410  | Gone                  | Endpoint déprécié         |
| 422  | Unprocessable Entity  | Validation échouée        |
| 500  | Internal Server Error | Erreur serveur            |

---

## E) BONNES PRATIQUES

1. **Authentification** : Tous les endpoints (sauf catalogue public) requièrent un token JWT Bearer
2. **Validation** : Utiliser les DTOs avec ValidationService avant toute opération
3. **Logs** : Logger les actions critiques via LoggerInterface
4. **Transactions** : Les opérations complexes sont encapsulées dans des transactions Doctrine
5. **Notifications** : Envoyer des notifications pour les changements de statut importants
6. **Audit** : Les actions admin sont tracées avec motif obligatoire

---

