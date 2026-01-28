# ENTITY DOCUMENTATION COMPLETE
Dans ce fichier vous trouverez les explications des différentes classes qui composent notre système. Toute les classes se trouvent dans le package des entités se trouvant dans "/src/Entity/". En première partie les explications de chaque classes, puis en deuxième les détails de attributs qui les composent.

**WARNING**: Ne modifier aucune classe sans la permission d'un responsable au préalable car elles sont toutes rattachée entre elles et ont déjà des fonctionnalités implémentés dans les différents services et controllers.

**NOMBRE TOTAL D'ENTITE** : 19
**ENTITE UTILISATEUR**: 5

--

## A) Description de chaque entité

### 1. User
L'entité principale qui est la base de toute les entités utilisateurs. Elle contient les champs principaux qui seront retrouvé dans chaque utilisateurs (numero , email, fcmtoken)

### 2. Client
L'entité client représente tous les clients (utilisateurs lambda de l'application). Elle  hérite de l'entité User et rajoute quelques propriétés spécifiques au client comme les points de fidélité et les adresses.

### 3. Enseigne
L'entité enseigne représente tous les comptes marchand de l'application. Elle hiérite de l'entité User et rajoute ses propres propriétés qui l'aideront à mieux gérer sa boutique et ses produit.

### 4. Livreur 
L'entité Livreur représente tous les comptes livreur de l'application. Elle hérite de l'entité User et rajoute ses propres propriétés comme le type de véhicule et d'autre pour pouvoir permettre le bon déroulement des livraisons.

### 5. Administrateur 
L'entité administrateur représente les comptes administrateur de l'application. Elle hérite de l'entité User et possède certaines propriété lui permettant la gestion interne de l'application. 

### 6. Produit 
L'entité produit représente tous les produits que chaque enseigne vend sur l'application. 

### 7. Adresse 
L'entité adresse représente les différentes adresses des clients. Un client peut posseder plusieurs adresses.

### 8. Notification
L'entité notification représente les notifications que reçoivent chaque utilisateurs de nombreuses notifications sont automatiques mais peuvent aussi être envoyé par un administrateur.

### 9. Panier
L'entité panier représente le panier de chaque client. Il n'est pas directement rattaché au produit, il y a une entité annexe qui est là pour ça.

### 10. PanierItem
L'entité panierItem représente les éléments que contienne un panier. Elle sert de rattachement entre le panier et les produits des enseignes. 

### 11. Commande
L'entité commande est le centre de l'application, il représente les commandes passées par le client sur l'application. 

### 12. SousCommande
L'entité sousCommande est rattachée à l'entité commande. Elle représente les sous-commandes d'une commande. Chaque sousCommande est rattachée à son enseigne spécifique.

### 13. LigneCommande
L'entité ligneCommande est rattaché à l'entité sousCommande. Elle représente les lignes de commande d'une sous-commande. Une ligne de commande contient un des produit qui a été commandé.

### 15. Livraison
L'entité livraison représente une mission de livraison de commande. Ell est généré automatiquement mais peut être attribué manuellement.Une commande, mais plusieurs sous-commandes peuvent pointer vers la même livraison

### 14. RefreshToken 
L'entité RefreshToken a été mis en place pour contenir et permettre le rafraîchissement automatique tu token utilisateur. 

### 16. Paiement 
L'entité paiement représente tous les paiements effectué sur l'application.

### 17. Category
L'entité category représente toutes les catégories de l'application. Les catégories sont rattachées à chaque enseigne et produit.

### 18. EventLog
L'entité eventlog représente tous les évènements de l'application.

### 19. WebhookEventDedup
L'entité n'a pas encore de but et ces fonctionnalités n'ont pas encore été mise en place.


## B) Descriptions de chaque propriété 

### 1. Users
- id (int) : **identifiant de l'utilisateur**;
- email (string): **adresse électronique unique pour chaque utilisateur**;
- roles (array):**contient les différents rôles utilisateur (client, enseigne, livreur, administrateur)**;
- password (string): **mot de passe hachés pour authentification** ;
- telephone (string): **numéro de téléphone pour chaque utilisateur**;
- isActive (boolean): **état du compte utilisateur (actif ou non)**;
- createdAt (datetime_immutable): **date de création du compte**;
- Enseigne (relation): **relation OneToOne avec l'entité Enseigne**;
- Client (relation): **relation OneToOne avec l'entité Client**;
- Livreur (relation): **relation OneToOne avec l'entité Livreur**;
- Administrateur (relation): **relation OneToOne avec l'entité Administrateur**;
- fcmToken (string): **token fourni par firebase cloud messaging pour les notifications automatique**. 

### 2. Client
- id (int): **identifiant du compte client**;
- fullName (string): **nom complet du client**;
- loyaltyPoints (int): **points de fidélité du client. Il augmente à chaque vente (fonctionnalité pas**
    **encore implémentée)**;
- avatarUrl (string): **avatar pour chaque client**;
- user (relation): **relation OneToOne avec l'entité User (Client hérite de User)**;
- panier (relation): **relation OneToOne avec l'entité Panier (le client ne possède qu'un panier)**;

### 3. Enseigne
- id (int): **identifiant du compte enseigne**;
- tradeName (string): **Nom officiel de l'enseigne**;
- isOpen (boolean): **Statut de la boutique (ouvert / fermé)**;
- avgPreparationsMinutes (int): **Temps de préparation moyen d'une commande**;
- address (string) : **Adresse officiellle de l'enseigne**;
- latitude (float): **Coordonnées GPS de l'enseigne**;
- longitude (float): **Coordonnées GPS de l'enseigne**;
- logoUrl (string): **Logo de l'enseigne**;
- coverImageUrl (string): **Image de couverture de l'enseigne**;
- user (relation): **Relation OneToOne avec l'entité User (Enseigne hérite de User)**;
- produit (relation): **Relation OneToMany avec l'entité Produit (Enseigne possède plusieurs produits)**;
- category (relation): **Relation ManyToOne avec l'entité Category (Categorie de l'enseigne)**;

### 4. Livreur
- id (int): **Identifiant du compte livreur**;
- fullName (string): **Nom complet du livreur**;
- vehiculeType (string): **Type de véhicule du livreur**;
- licenseId (string): **Matricule du véhicule du livreur**;
- isAvailable (boolean): **Etat de visibilité du livreur**;
- avatarUrl (string): **Avatar du livreur**
- user (relation): **Relation OneToOne avec l'entité User (Livreur hérite de User)**.

### 5. Administrateur
- id (int): **Identifiant du compte administrateur**;
- level (int): **Niveau du compte administrateur (en fonction du niveau il y a des restrictions)**;
- fullName (string): **Nom complet de l'administrateur**;
- user (relation): **Relation OneToOne avec l'entité User (Administrateur hérite de User)**;

### 6. Produit
- id (int):  **Identifiant du produit**;
- name (string): **Nom du produit**;
- description (string): **Description du produit**;
- price (decimal): **Prix unitaire du produit**;
- imageUrl (string): **Image du produit**;
- stock (int): **Stock complet du produit**;
- isAvailable (boolean): **Disponibilité du produit**;
- createdAt (datetime_immutable): **Date de création du produit**;
- enseigne (relation): **Relation ManyToOne avec l'entité Enseigne (Produits appartient à enseigne)**;
- category (relation): **Relation ManyToOne avec l'entité Category**.

### 7. Adresse
- id (int): **Identifiant de l'adresse**;
- label (string): **Nom
- fullAdress (string): **Adresse complete**;
- latitude (float): **Coordonnées GPS de l'adresse**;
- longitude (float): **Coordonnées GPS de l'adresse**;
- isDefault (boolean): **Adresse par défaut ou non**;
- createdAt (datetime_immutable): **Date de création de l'adresse**;
- client (relation): **Relation ManyToOne avec l'entité Client (Client possède plusieurs adresses)**.

### 8. Notification
- id (int): **Identifiant de la notification**;
- type (string): **Type de notification**;
- title (string): **Titre de la notification**;
- message (string): **Contenu de la notification**;
- payload (array): **...............**;
- isRead (boolean): **Confirmation de lecture**;
- createdAt (datetime_immutable): **Date de création de la notification**;
- user (relation): **Relation ManyToOne avec l'entité User (L'utilisateur reçoit plusieurs notifications)**.

### 9. Panier
- id (int): **Identifiant du panier**;
- updateAt (datetime_immutable): **Date de mise à jour du panier**;
- client (relation): **Relation OneToOne avec l'entité Client (Un panier n'est attaché qu'à un Client)**;
- items (relation): **Relation OneToMany avec l'entité PanierItem (Un panier contient plusieurs items)**.

### 10. PanierItem
- id (int): **Identifiant de l'item**;
- quantity (int): **Quantité de l'item**;
- unitPrice (decimal): **Prix unitaire (une méthode est implémentée pour calculer le total)**;
- panier (relation): **Relation ManyToOne avec l'entité Panier**;
- produit (relation): **Relation ManyToOne avec l'entité produit (un item correspond qu'à un produit)**;

### 11. Commande
- id (int): **Identifiant de la commande**;
- totalProduits (string): **Prix total des produits de la commande**;
- totalLivraison (string): **Prix total de la livraison**;
- total (string): **Prix total de la commande (Produit + Livraison)**;
- statut (string): **Statut de la commande**;
- qrCode (string): **Qr Code généré pour la commande**;
- pinCode (string): **Code PIN généré pour la commande**;
- deliveryAddress (string): **Adresse de livraison du client**
- deliveryLat (float): **Coordonnées GPS de l'adresse de livraison**;
- deliveryLng (float): **Coordonnées GPS de l'adresse de livraison**;
- createdAt (datetime_immutable): **Date de création de la commande**;
- paidAt (datetime_immutable): **Date de paiement de la commande**;
- canceledAt (datetime_immutable): **Date d'annulation de la commande**;
- client (relation): **Relation ManyToOne avec l'entité Client (Client passe plusieurs commandes)**;
- paiement (relation): **Relation OneToOne avec l'entité Paiement (Commande rattaché qu'à un paiement)**;
- sousCommande (relation): **Relation OneToMany avec l'entité SousCommande**;

### 12. SousCommande
- id (int): **Identifiant de la sous commande**;
- statut (string): **Statut de la sous commande**;
- prepEtaMinutes (int): **Temps de préparation de la sous commande**;
- ordreCollecte (int): **Ordre de collecte pour la mission livraison**;
- isRecuperee (boolean): **Statut de récupération de la sous commande**;
- recupereeAt (datetime_immutable): **Date de récupération de la sous commande**;
- updateAt (datetime_immutable): **Mise à jour de la sous commande**;
- commande (relation): **Relation ManyToOne avec l'entité Commande**;
- enseigne (relation): **Relation ManyToOne avec l'entité Enseigne (Enseigne rattachée)**;
- livraison (relation): **Relation ManyToOne avec l'entité Livraison (La livraison assignée)**;
- ligneCommande (relation): **Relation OneToMany avec l'entité LigneCommande**;

### 13. LigneCommande
- id (int): **Identifiant de la ligne de commande**;
- quantity (int): **Quantité du produit**;
- unitPrice (decimal): **Prix unitaire du produit**
- totalLigne (decimal): **Total calculé avec la quantité et le prix unitaire**; 
- sousCommande (relation): **Relation ManyToOne avec l'entité SousCommande**;
- produit (relation): **Relation ManyToOne avec l'entité produit**.

### 14. Livraison
- id (int): **Identifiant de la livraison**
- statut (string): **Statut de la livraison (A_AFFECTER, ASSIGNEE, EN_COURS, EN_ATTENTE_CLIENT, LIVREE, ECHEC)**;
- pickupAt (datetime_immutable): **Date de récupération**;
- deliveredAt (datetime_immutable): **Date de livraison**
- lastLat (float): **Dernière coordonnées GPS sur la carte**; 
- lastLng (float): **Dernière coordonnées GPS sur la carte**;
- createdAt (datetime_immutable): **Date de création de la mission de livraison**;
- updatedAt (datetime_immutable): **Date de mise à jour de la livraison**;
- pickupQrCode (string): **Code QR de la livraison généré par le livreur**
- pickupPinCode (string): **Code PIN de la livraison généré par le livreur**;
- pickupCodeExpiresAt (datetime_immutable): **Date d'expiration des codes généré par livreur**;
- pickupRequestedAt (datetime_immutable): **Date de requête de recupération chez Enseigne**;
- pickupVerifiedAt (datetime_immutable): **Dtae de vérification de livraison chez Enseigne**;
- pickupMethod (string): **Méthode de récupération du livreur (QR code / code PIN)**;
- pickupAttemps (int): **Nombre de tentatives de récupération échouées par le livreur**
- pickupVerifiedByUserId (int): **Identifiant du marchand validant remise de sous commande au livreur**;
- vehiculeRequis (string): **Véhicule requis pour la livraison**
- distanceTotaleKm (float): **Distance totale à parcourir pour la mission de livraison**;
- commande (relation): **Relation ManyToOne avec l'entité Commande**;
- livreur (relation): **Relation ManyToOne avec l'entité Livreur**.

### 15. RefreshToken
Cette table est vide elle permet de stocker le refresh token des utilisateurs. Ca ne sert pas de remplir des informations.

### 16. Paiement
- id (int): **Identifiant du paiement**;
- methode (sring): **Methode de paiement (OM, WAVE, FREE, CASH)**;
- statut (string): **Statut du paiement (INITIE, EN_ATTENTE, SUCCES, ECHEC)**;
- payload (array): **................**;
- updatedAt (datetime_immutable): **Mise à jour du paiement**;
- commande (relation): **Relation OneToOne avec l'entité Commande (1 Commande - 1 Paiement)**.

### 17. Category
- id (int): **Identifiant de la catégorie**;
- name (string): **Nom de la catégorie**;
- description (string): **Description de la catégorie**;
- slug (string): **Mot court représentant la catégorie**;
- position (int): **Postion de la catégorie (sert à voir sa priorité)**;
- isActive (boolean): **Statut de la catégorie (active ou non)**;
- iconUrl (string): **Icon de la catégorie**;
- type (string): **Type de catégorie (primaire ou secondaire)**;
- parent (relation): **Relation ManyToOne avec Category (Catégorie parente et enfant)**;
- children (relation): **Relation ManyToOne avec Category (Catégorie parente et enfant)**;
- enseigne (relation): **Relation OneToMany avec l'entité Enseigne**.

### 18. EventLog
- id (int): **Identifiant de l'évènement**;
- action (string): **Action de l'évènement**
- entityType (string): **Type d'entité rattaché**;
- metadata (array): **Données complètes**;
- ip (string):**Adresse ip**
- createdAt (datetime_immutable): **Date de création de l'évènement**
- actor (relation): **Relation ManyToOne avec l'entité User (User rattaché à l'évènement)**.

### 19. WebhookEventDedup
On doit travailler cette entité. 
